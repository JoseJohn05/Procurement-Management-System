<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();

// Temporary director used only to exercise the emergency waiver.
$directorEmail = 'temp-director@example.mw';
$db->prepare('DELETE FROM users WHERE email = :e')->execute([':e' => $directorEmail]);
$dirStmt = $db->prepare('INSERT INTO users (name, email, password_hash, role_id, active) VALUES (?, ?, ?, 8, 1)');
$dirStmt->execute(['Temp Director', $directorEmail, password_hash('TempDirector@123', PASSWORD_DEFAULT)]);
$directorId = (int)$db->lastInsertId();

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_role_updates_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return [$s,$b]; }
function post(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); $r=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL); curl_close($ch); return [$s,$r,$b]; }
function login(string $email,string $pass,string $cookie): int {
    get($GLOBALS['base'].'index.php?route=logout',$cookie);
    $h = get($GLOBALS['base'].'index.php?route=login',$cookie)[1];
    [$s] = post($GLOBALS['base'].'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$email,'password'=>$pass]);
    return $s;
}

echo 'Requester login: '.login('staff@built-environs.mw','Staff@123',$cookie)."\n";
$h = get($base.'index.php?route=request_create',$cookie)[1];
echo 'Category+contract fields: '.(str_contains($h,'category_id') && str_contains($h,'contract_related')?'yes':'no')."\n";
[$s,$r,$body] = post($base.'index.php?route=request_store',$cookie,[
    'csrf_token'=>token($h),'title'=>'ROLE UPDATE TEST - materials','department_id'=>2,'budget_id'=>2,
    'project_id'=>1,'category_id'=>1,'contract_related'=>1,'description'=>'Test',
    'item_description'=>['Cement'],'item_quantity'=>[10],'item_uom'=>['bags'],'item_price'=>[10000],
]);
echo "Create project request: {$s}\n";
preg_match('/id=(\d+)/',(string)$r,$m); $id=(int)($m[1]??0);
echo "Request id: {$id}\n";

$stmt = $db->prepare('SELECT a.step, a.status, u.role_id FROM approvals a JOIN users u ON u.id = a.approver_id WHERE a.request_id = ? ORDER BY a.step');
$stmt->execute([$id]);
echo 'Approval steps: ';
foreach ($stmt->fetchAll() as $row) { echo $row['step'].':role'.$row['role_id'].':'.$row['status'].' '; }
echo "\n";

// Emergency waiver of the Quantity Surveyor step by a director
echo 'Director login: '.login($directorEmail,'TempDirector@123',$cookie)."\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie)[1];
$pending = $db->prepare("SELECT id FROM approvals WHERE request_id = ? AND status = 'pending' AND is_advisory = 0 ORDER BY step LIMIT 1");
$pending->execute([$id]);
$approvalId = (int)$pending->fetchColumn();
[$s] = post($base.'index.php?route=approval_waive_post',$cookie,[
    'csrf_token'=>token($h),'approval_id'=>$approvalId,'reason'=>'Test emergency waiver',
]);
echo "Waive QS step {$approvalId}: {$s}\n";

// Project manager verifies materials and approves the final step
echo 'PM login: '.login('pm@built-environs.mw','Project@123',$cookie)."\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie)[1];
echo 'PM material button: '.(str_contains($h,'Verify material requirements')?'yes':'no')."\n";
[$s] = post($base.'index.php?route=materials_verify_post',$cookie,['csrf_token'=>token($h),'id'=>$id]);
echo "Materials verify: {$s}\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie)[1];
[$s] = post($base.'index.php?route=request_decision_post',$cookie,['csrf_token'=>token($h),'id'=>$id,'decision'=>'approved','comment'=>'materials ok']);
echo "PM approve: {$s}\n";

$financeEmail = $db->query('SELECT email FROM users WHERE role_id = 5 AND active = 1 ORDER BY id LIMIT 1')->fetchColumn();
echo 'Finance login: '.login((string)$financeEmail,'Finance@123',$cookie)."\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie)[1];
echo 'Budget verify button: '.(str_contains($h,'Verify budget availability')?'yes':'no')."\n";
[$s] = post($base.'index.php?route=budget_verify_post',$cookie,['csrf_token'=>token($h),'id'=>$id]);
echo "Budget verify: {$s}\n";
[$s,$b] = get($base.'index.php?route=invoices',$cookie);
echo "Invoices page: {$s}\n";

$check = $db->prepare('SELECT status, budget_verified_at, materials_verified_at FROM procurement_requests WHERE id = ?');
$check->execute([$id]);
$row = $check->fetch();
echo 'Final: '.$row['status'].', budget='.($row['budget_verified_at']?'yes':'no').', materials='.($row['materials_verified_at']?'yes':'no')."\n";

$db->prepare('DELETE FROM notifications WHERE link LIKE ?')->execute(['%id='.$id]);
$db->prepare('DELETE FROM audit_logs WHERE entity = ? AND entity_id = ?')->execute(['procurement_request',$id]);
$db->prepare('DELETE FROM audit_logs WHERE user_id = ?')->execute([$directorId]);
$db->prepare('DELETE FROM users WHERE id = ?')->execute([$directorId]);
$db->prepare('DELETE FROM procurement_requests WHERE id = ?')->execute([$id]);
echo "Cleaned request {$id} and temp director\n";
