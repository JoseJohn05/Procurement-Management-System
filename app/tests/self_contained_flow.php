<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();
$pass = 'BuiltPass@2026xy';
$suffix = random_int(1000, 9999);

$createdUsers = [];
function mkUser(string $name, int $roleId, string $pass, int|string $suffix): int {
    $db = App::db();
    $stmt = $db->prepare('INSERT INTO users (name, email, password_hash, role_id, active, activated_at) VALUES (?, ?, ?, ?, 1, NOW())');
    $stmt->execute([
        $name,
        strtolower(str_replace(' ', '-', $name)) . $suffix . '@example.mw',
        password_hash($pass, PASSWORD_DEFAULT),
        $roleId,
    ]);
    return (int)$db->lastInsertId();
}

$requesterId = mkUser('Flow Requester', 2, $pass, $suffix);
$qsId = mkUser('Flow QS', 11, $pass, $suffix);
$officerId = mkUser('Flow Officer', 3, $pass, $suffix);
$accountantId = mkUser('Flow Accountant', 5, $pass, $suffix);
$financeDirId = mkUser('Flow Finance Director', 9, $pass, $suffix);
$pmId = mkUser('Flow PM', 7, $pass, $suffix);
$createdUsers = [$requesterId, $qsId, $officerId, $accountantId, $financeDirId, $pmId];

$db->prepare('INSERT INTO budgets (department_id, financial_year, total_amount, committed_amount) VALUES (2, ?, 50000000, 0)')->execute(['FLOW' . $suffix]);
$budgetId = (int)$db->lastInsertId();
$db->prepare('INSERT INTO projects (code, name, manager_user_id, status) VALUES (?, ?, ?, ?)')->execute(['FLOW-' . $suffix, 'Flow Project', $pmId, 'active']);
$projectId = (int)$db->lastInsertId();

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_flow_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): string { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $b=(string)curl_exec($ch); curl_close($ch); return $b; }
function post(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); $r=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL); curl_close($ch); return [$s,$r,$b]; }
function login(string $email,string $pass,string $cookie): int {
    get($GLOBALS['base'].'index.php?route=logout',$cookie);
    $h = get($GLOBALS['base'].'index.php?route=login',$cookie);
    [$s] = post($GLOBALS['base'].'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$email,'password'=>$pass]);
    return $s;
}
function emailFor(int $id): string { return (string)App::db()->query("SELECT email FROM users WHERE id = {$id}")->fetchColumn(); }

echo 'Requester login: '.login(emailFor($requesterId),$pass,$cookie)."\n";
$h = get($base.'index.php?route=request_create',$cookie);
[$s,$r] = post($base.'index.php?route=request_store',$cookie,[
    'csrf_token'=>token($h),'title'=>'Self-contained flow request','department_id'=>2,'budget_id'=>$budgetId,
    'project_id'=>$projectId,'category_id'=>1,'description'=>'Test','item_description'=>['Materials'],
    'item_quantity'=>[2],'item_uom'=>['units'],'item_price'=>[3000000],
]);
preg_match('/id=(\d+)/',(string)$r,$m); $requestId=(int)($m[1]??0);
echo "Request {$requestId} created: {$s}\n";

$steps = $db->prepare('SELECT a.step, u.role_id, u.id AS approver FROM approvals a JOIN users u ON u.id = a.approver_id WHERE a.request_id = ? ORDER BY a.step');
$steps->execute([$requestId]);
$approvals = $steps->fetchAll();
echo 'Steps: ';
foreach ($approvals as $a) { echo $a['step'].':role'.$a['role_id'].' '; }
echo "\n";

foreach ($approvals as $a) {
    $approverEmail = emailFor((int)$a['approver']);
    $debug = $db->query("SELECT email, LEFT(password_hash,7), active FROM users WHERE id = " . (int)$a['approver'])->fetch();
    echo '  approver '.$a['step'].': '.$approverEmail.' / '.$debug['active'].' / '.$debug['LEFT(password_hash,7)']."\n";
    $loginStatus = login($approverEmail, $pass, $cookie);
    $h = get($base.'index.php?route=request_view&id='.$requestId,$cookie);
    [$s,$r,$b] = post($base.'index.php?route=request_decision_post',$cookie,[
        'csrf_token'=>token($h),'id'=>$requestId,'decision'=>'approved','comment'=>'ok',
    ]);
    echo 'Step '.$a['step'].' login='.$loginStatus.' approved='.$s.($s>=400 ? ' '.strip_tags(substr((string)$b,0,120)) : '')."\n";
}

$status = $db->query("SELECT status FROM procurement_requests WHERE id = {$requestId}")->fetchColumn();
$committed = $db->query("SELECT COUNT(*) FROM budget_commitments WHERE request_id = {$requestId}")->fetchColumn();
echo "Final: {$status}, commitment rows: {$committed}\n";

// Cleanup
$db->prepare('DELETE FROM notifications WHERE link LIKE ?')->execute(['%id='.$requestId]);
$db->prepare('DELETE FROM audit_logs WHERE entity = ? AND entity_id = ?')->execute(['procurement_request',$requestId]);
$db->prepare('DELETE FROM budget_commitments WHERE request_id = ?')->execute([$requestId]);
$db->prepare('DELETE FROM approvals WHERE request_id = ?')->execute([$requestId]);
$db->prepare('DELETE FROM procurement_requests WHERE id = ?')->execute([$requestId]);
$db->prepare('DELETE FROM budgets WHERE id = ?')->execute([$budgetId]);
$db->prepare('DELETE FROM projects WHERE id = ?')->execute([$projectId]);
$placeholders = implode(',', array_fill(0, count($createdUsers), '?'));
$db->prepare("DELETE FROM audit_logs WHERE user_id IN ({$placeholders})")->execute($createdUsers);
$db->prepare("DELETE FROM users WHERE id IN ({$placeholders})")->execute($createdUsers);
echo "Cleaned test data\n";
