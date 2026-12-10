<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();

$adminEmail = 'temp-console-admin@example.mw';
$newEmail = 'temp-console-user@example.mw';
foreach ([$adminEmail, $newEmail] as $mail) {
    $db->prepare('DELETE FROM users WHERE email = :e')->execute([':e' => $mail]);
}
$stmt = $db->prepare('INSERT INTO users (name, email, password_hash, role_id, active, activated_at) VALUES (?, ?, ?, 1, 1, NOW())');
$stmt->execute(['Temp Console Admin', $adminEmail, password_hash('ConsoleAdmin@123', PASSWORD_DEFAULT)]);
$adminId = (int)$db->lastInsertId();

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_console_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): string { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $b=(string)curl_exec($ch); curl_close($ch); return $b; }
function post(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return [$s,$b]; }

$h = get($base.'index.php?route=login',$cookie);
[$s] = post($base.'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$adminEmail,'password'=>'ConsoleAdmin@123']);
echo "Admin login: {$s}\n";
$console = get($base.'index.php?route=admin',$cookie);
echo 'Console: '.(str_contains($console,'Admin console') && str_contains($console,'User accounts') && str_contains($console,'Role summary') && str_contains($console,'Recent activity') ? 'ok' : 'missing')."\n";
if (!str_contains($console,'Admin console')) { echo strip_tags(substr($console,0,600))."\n"; }
echo 'Metrics present: '.(str_contains($console,'Need setup')?'yes':'no')."\n";

[$s,$result] = post($base.'index.php?route=admin_user_store',$cookie,[
    'csrf_token'=>token($console),'name'=>'Temp Console User','email'=>$newEmail,
    'role_id'=>2,'designation_id'=>7,'supervisor_id'=>$adminId,
]);
echo "Quick create: {$s}\n";
echo 'Setup link shown: '.(str_contains($result,'id="setupLink"')?'yes':'no')."\n";
$row = $db->prepare('SELECT id, password_hash, password_setup_token_hash, activated_at FROM users WHERE email = :e LIMIT 1');
$row->execute([':e' => $newEmail]);
$data = $row->fetch();
echo 'DB user: hash='.($data['password_hash'] === '' ? 'empty' : 'set').', token='.($data['password_setup_token_hash'] ? 'set' : 'none').', activated='.($data['activated_at'] ? 'yes' : 'no')."\n";
$newId = (int)$data['id'];

$db->prepare('DELETE FROM audit_logs WHERE user_id IN (?, ?)')->execute([$adminId, $newId]);
$db->prepare('DELETE FROM audit_logs WHERE entity = ? AND entity_id = ?')->execute(['user',$newId]);
$db->prepare('DELETE FROM users WHERE id IN (?, ?)')->execute([$adminId, $newId]);
echo "Cleaned console test users\n";
