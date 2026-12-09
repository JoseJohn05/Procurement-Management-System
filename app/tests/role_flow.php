<?php
declare(strict_types=1);

/** Integration test for the role-permission UI. Creates and removes its own temp admin. */
require dirname(__DIR__) . '/src/autoload.php';

use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();

$original = array_map('intval', $db->query('SELECT permission_id FROM role_permission WHERE role_id = 2')->fetchAll(PDO::FETCH_COLUMN));
$email = 'temp-role-admin@example.mw';
$db->prepare('DELETE FROM users WHERE email = :e')->execute([':e' => $email]);
$insert = $db->prepare('INSERT INTO users (name, email, password_hash, role_id, active) VALUES (?, ?, ?, 1, 1)');
$insert->execute(['Temp Role Admin', $email, password_hash('TempRole@123', PASSWORD_DEFAULT)]);
$tempId = (int)$db->lastInsertId();

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_role_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): string { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $h=(string)curl_exec($ch); curl_close($ch); return $h; }
function post(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return [$s,(string)$b]; }

$h = get($base.'index.php?route=login',$cookie);
[$loginStatus] = post($base.'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$email,'password'=>'TempRole@123']);
echo "Login: {$loginStatus}\n";

$h = get($base.'index.php?route=roles',$cookie);
echo 'Roles page: '.(str_contains($h,'Role permissions') && str_contains($h,'requester') ? 'ok' : 'missing')."\n";

$h = get($base.'index.php?route=role_edit&id=2',$cookie);
echo 'Edit form: '.(str_contains($h,'requests.create') && str_contains($h,'Save permissions') ? 'ok' : 'missing')."\n";
[$s,$b] = post($base.'index.php?route=role_update_post',$cookie,[
    'csrf_token'=>token($h),'id'=>2,'permissions'=>[4,5],
]);
echo "Update requester: {$s}\n";

$h = get($base.'index.php?route=role_edit&id=1',$cookie);
[$s,$b] = post($base.'index.php?route=role_update_post',$cookie,[
    'csrf_token'=>token($h),'id'=>1,'permissions'=>[2,3,4,5,6,7,8,9,10,11,12,13,14],
]);
echo "Self-lockout attempt: {$s} " . (str_contains($b,'cannot remove users.manage') ? 'blocked' : 'NOT BLOCKED') . "\n";

// Restore everything the test changed.
$db->prepare('DELETE FROM role_permission WHERE role_id = 2')->execute();
$restore = $db->prepare('INSERT INTO role_permission (role_id, permission_id) VALUES (2, :p)');
foreach ($original as $permissionId) {
    $restore->execute([':p' => $permissionId]);
}
$db->prepare('DELETE FROM audit_logs WHERE user_id = :u')->execute([':u' => $tempId]);
$db->prepare('DELETE FROM users WHERE id = :u')->execute([':u' => $tempId]);
echo "Restored role 2 permissions: " . implode(',', $original) . "\n";
