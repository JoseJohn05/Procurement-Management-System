<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();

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

// Requester creates a project request
echo 'Requester login: '.login('staff@built-environs.mw','Staff@123',$cookie)."\n";
$h = get($base.'index.php?route=request_create',$cookie)[1];
echo 'Project field present: '.(str_contains($h,'project_id')?'yes':'no')."\n";
[$s,$r,$createBody] = post($base.'index.php?route=request_store',$cookie,[
    'csrf_token'=>token($h),'title'=>'ROLE UPDATE TEST - materials','department_id'=>2,'budget_id'=>2,
    'project_id'=>1,'description'=>'Test','item_description'=>['Cement'],'item_quantity'=>[10],
    'item_uom'=>['bags'],'item_price'=>[10000],
]);
echo "Create project request: {$s} {$r}\n";
if ($s !== 302) { echo strip_tags(substr((string)$createBody, 0, 400))."\n"; }
preg_match('/id=(\d+)/',(string)$r,$m); $id=(int)($m[1]??0);
echo "Request id: {$id}\n";

$stmt = $db->prepare('SELECT a.step, u.role_id FROM approvals a JOIN users u ON u.id = a.approver_id WHERE a.request_id = ? ORDER BY a.step');
$stmt->execute([$id]);
$steps = $stmt->fetchAll();
echo 'Approval steps: ';
foreach ($steps as $row) { echo $row['step'].':role'.$row['role_id'].' '; }
echo "\n";

// Project manager verifies materials and approves step 1
echo 'PM login: '.login('pm@built-environs.mw','Project@123',$cookie)."\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie)[1];
echo 'PM material button: '.(str_contains($h,'Verify material requirements')?'yes':'no')."\n";
[$s] = post($base.'index.php?route=materials_verify_post',$cookie,['csrf_token'=>token($h),'id'=>$id]);
echo "Materials verify: {$s}\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie)[1];
[$s] = post($base.'index.php?route=request_decision_post',$cookie,['csrf_token'=>token($h),'id'=>$id,'decision'=>'approved','comment'=>'materials ok']);
echo "PM approve: {$s}\n";

// Officer approves step 2
echo 'Officer login: '.login('officer@built-environs.mw','Officer@123',$cookie)."\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie)[1];
[$s] = post($base.'index.php?route=request_decision_post',$cookie,['csrf_token'=>token($h),'id'=>$id,'decision'=>'approved','comment'=>'ok']);
echo "Officer approve: {$s}\n";

// Finance verifies budget
$financeEmail = $db->query('SELECT email FROM users WHERE role_id = 5 AND active = 1 ORDER BY id LIMIT 1')->fetchColumn();
echo 'Finance login: '.login((string)$financeEmail,'Finance@123',$cookie)."\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie)[1];
echo 'Budget verify button: '.(str_contains($h,'Verify budget availability')?'yes':'no')."\n";
[$s] = post($base.'index.php?route=budget_verify_post',$cookie,['csrf_token'=>token($h),'id'=>$id]);
echo "Budget verify: {$s}\n";
[$s,$b] = get($base.'index.php?route=invoices',$cookie);
echo "Invoices page: {$s}\n";

// Manager approves final step
echo 'Manager login: '.login('manager@built-environs.mw','Manager@123',$cookie)."\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie)[1];
[$s] = post($base.'index.php?route=request_decision_post',$cookie,['csrf_token'=>token($h),'id'=>$id,'decision'=>'approved','comment'=>'final']);
echo "Manager approve: {$s}\n";

$check = $db->prepare('SELECT status, budget_verified_at, materials_verified_at FROM procurement_requests WHERE id = ?');
$check->execute([$id]);
$row = $check->fetch();
echo 'Final: '.$row['status'].', budget='.($row['budget_verified_at']?'yes':'no').', materials='.($row['materials_verified_at']?'yes':'no')."\n";

// Cleanup test data
$db->prepare('DELETE FROM notifications WHERE link LIKE ?')->execute(['%id='.$id]);
$db->prepare('DELETE FROM audit_logs WHERE entity = ? AND entity_id = ?')->execute(['procurement_request',$id]);
$db->prepare('DELETE FROM procurement_requests WHERE id = ?')->execute([$id]);
echo "Cleaned request {$id}\n";
