<?php
declare(strict_types=1);

/** Integration test for My profile. Creates and removes its own temporary user. */
require dirname(__DIR__) . '/src/autoload.php';

use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();
$email = 'temp-profile@example.mw';
$newEmail = 'temp-profile-changed@example.mw';
$db->prepare('DELETE FROM users WHERE email IN (?, ?)')->execute([$email, $newEmail]);
$stmt = $db->prepare('INSERT INTO users (name, email, password_hash, role_id, active) VALUES (?, ?, ?, 2, 1)');
$stmt->execute(['Temp Profile User', $email, password_hash('BuiltPass@2026xy', PASSWORD_DEFAULT)]);
$uid = (int)$db->lastInsertId();

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_profile_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); $ct=curl_getinfo($ch,CURLINFO_CONTENT_TYPE); curl_close($ch); return [$s,$b,$ct]; }
function post(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>$f]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return [$s,$b]; }

$h = get($base.'index.php?route=login',$cookie)[1];
[$s] = post($base.'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$email,'password'=>'BuiltPass@2026xy']);
echo "Login: {$s}\n";

[$s,$h] = get($base.'index.php?route=profile',$cookie);
echo "Profile page {$s}: forms=".(str_contains($h,'Personal details') && str_contains($h,'Change password') ? 'yes' : 'no')."\n";

$png = sys_get_temp_dir() . '/ruth_profile.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
[$s,$b] = post($base.'index.php?route=profile_update_post',$cookie,[
    'csrf_token' => token($h),
    'name'       => 'Temp Profile Changed',
    'email'      => $newEmail,
    'phone'      => '+265 800 000 000',
    'current_password' => 'BuiltPass@2026xy',
    'profile_picture' => new CURLFile($png, 'image/png', 'avatar.png'),
]);
echo "Update profile: {$s}\n";

$check = $db->prepare('SELECT name,email,phone,profile_picture FROM users WHERE id = ?');
$check->execute([$uid]);
$row = $check->fetch();
echo 'DB name/email/picture: ' . $row['name'] . ' / ' . $row['email'] . ' / ' . ($row['profile_picture'] ? 'set' : 'none') . "\n";

[$s,$img,$ct] = get($base.'index.php?route=profile_picture&id='.$uid,$cookie);
echo "Avatar route {$s}: type={$ct}, bytes=" . strlen($img) . "\n";

$h = get($base.'index.php?route=profile',$cookie)[1];
[$s,$b] = post($base.'index.php?route=password_change_post',$cookie,[
    'csrf_token'=>token($h),'current_password'=>'BuiltPass@2026xy',
    'new_password'=>'NewBuiltPass@2026xy','confirm_password'=>'NewBuiltPass@2026xy',
]);
echo "Password change: {$s}, success=".(str_contains($b,'Your password has been changed.')?'yes':'no')."\n";

get($base.'index.php?route=logout',$cookie);
$h = get($base.'index.php?route=login',$cookie)[1];
[$s] = post($base.'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$newEmail,'password'=>'NewBuiltPass@2026xy']);
echo "Login with new password: {$s}\n";

$h = get($base.'index.php?route=profile',$cookie)[1];
[$s] = post($base.'index.php?route=profile_picture_remove_post',$cookie,['csrf_token'=>token($h)]);
echo "Remove picture: {$s}\n";

// Cleanup
$db->prepare('DELETE FROM audit_logs WHERE user_id = ?')->execute([$uid]);
$db->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
$dir = dirname(__DIR__) . '/storage/uploads/profiles/' . $uid;
if (is_dir($dir)) { foreach (glob($dir.'/*') as $f) { @unlink($f); } @rmdir($dir); }
@unlink($png);
echo "Cleaned up temp user {$uid}\n";
