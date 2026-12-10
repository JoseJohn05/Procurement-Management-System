<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();

$directorEmail = 'temp-request-director@example.mw';
$db->prepare('DELETE FROM users WHERE email = :e')->execute([':e' => $directorEmail]);
$stmt = $db->prepare('INSERT INTO users (name, email, password_hash, role_id, active) VALUES (?, ?, ?, 8, 1)');
$stmt->execute(['Temp Request Director', $directorEmail, password_hash('RequestDir@123', PASSWORD_DEFAULT)]);
$directorId = (int)$db->lastInsertId();

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_request_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function getPage(string $u, string $c): string { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $h=(string)curl_exec($ch); curl_close($ch); return $h; }
function postForm(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); $r=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL); curl_close($ch); return [$s,$r,$b]; }
function login(string $email,string $pass,string $cookie): int {
    getPage($GLOBALS['base'].'index.php?route=logout',$cookie);
    $h = getPage($GLOBALS['base'].'index.php?route=login',$cookie);
    [$s] = postForm($GLOBALS['base'].'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$email,'password'=>$pass]);
    return $s;
}

echo 'Requester login: '.login('staff@built-environs.mw','Staff@123',$cookie)."\n";
$create = getPage($base.'index.php?route=request_create',$cookie);
[$status,$redirect] = postForm($base.'index.php?route=request_store',$cookie,[
    'csrf_token'=>token($create),'title'=>'Test office chairs','department_id'=>2,'budget_id'=>2,
    'category_id'=>1,'description'=>'Test request','item_description'=>['Office chair'],
    'item_quantity'=>[5],'item_uom'=>['each'],'item_price'=>[20000],
]);
echo "Create: {$status} -> {$redirect}\n";
preg_match('/id=(\d+)/',(string)$redirect,$m); $id=(int)($m[1]??0);
echo "Request id: {$id}\n";
echo 'Requester can view: '.(str_contains(getPage($base.'index.php?route=request_view&id='.$id,$cookie),'Test office chairs')?'yes':'no')."\n";

echo 'Director login: '.login($directorEmail,'RequestDir@123',$cookie)."\n";
$h = getPage($base.'index.php?route=request_view&id='.$id,$cookie);
$pending = $db->prepare("SELECT id FROM approvals WHERE request_id = ? AND status = 'pending' ORDER BY step LIMIT 1");
$pending->execute([$id]);
$approvalId = (int)$pending->fetchColumn();
[$s] = postForm($base.'index.php?route=approval_waive_post',$cookie,[
    'csrf_token'=>token($h),'approval_id'=>$approvalId,'reason'=>'Test waiver',
]);
echo "Waive QS step: {$s}\n";
$view = getPage($base.'index.php?route=request_view&id='.$id,$cookie);
echo 'Final approved: '.(str_contains($view,'>approved<')?'yes':'no')."\n";

$db->prepare('DELETE FROM notifications WHERE link LIKE ?')->execute(['%id='.$id]);
$db->prepare('DELETE FROM audit_logs WHERE entity = ? AND entity_id = ?')->execute(['procurement_request',$id]);
$db->prepare('DELETE FROM audit_logs WHERE user_id = ?')->execute([$directorId]);
$db->prepare('DELETE FROM users WHERE id = ?')->execute([$directorId]);
$db->prepare('DELETE FROM procurement_requests WHERE id = ?')->execute([$id]);
echo "Cleaned request {$id}\n";
