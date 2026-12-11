<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();
$adminEmail = 'temp-user-admin@example.mw';
$db->prepare('DELETE FROM users WHERE email = :e')->execute([':e' => $adminEmail]);
$adminStmt = $db->prepare('INSERT INTO users (name, email, password_hash, role_id, active) VALUES (?, ?, ?, 1, 1)');
$adminStmt->execute(['Temp User Admin', $adminEmail, password_hash('BuiltPass@2026xy', PASSWORD_DEFAULT)]);
$adminId = (int)$db->lastInsertId();

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_user_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): string { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $h=(string)curl_exec($ch); curl_close($ch); return $h; }
function post(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); $r=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL); curl_close($ch); return [$s,$r,$b]; }
function login(string $email,string $pass,string $cookie): int {
    get($GLOBALS['base'].'index.php?route=logout',$cookie);
    $h = get($GLOBALS['base'].'index.php?route=login',$cookie);
    [$s] = post($GLOBALS['base'].'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$email,'password'=>$pass]);
    return $s;
}

echo 'Admin login: '.login($adminEmail,'BuiltPass@2026xy',$cookie)."\n";
echo 'Audit page: '.(str_contains(get($base.'index.php?route=audit',$cookie),'Audit log')?'ok':'missing')."\n";

$email = 'testuser'.random_int(100,999).'@example.mw';
$h = get($base.'index.php?route=user_create',$cookie);
[$s,$r,$b] = post($base.'index.php?route=user_store',$cookie,[
    'csrf_token'=>token($h),'name'=>'Test User','email'=>$email,'role_id'=>2,'department_id'=>2,'password'=>'BuiltPass@2026xy',
]);
echo "Create user: {$s}" . ($s>=400 ? ' '.strip_tags(substr($b,0,120)) : '') . "\n";

$list = get($base.'index.php?route=users',$cookie);
$dom = new DOMDocument();
@$dom->loadHTML($list);
$xpath = new DOMXPath($dom);
$id = 0;
foreach ($xpath->query('//tr') as $row) {
    if (str_contains($row->textContent, $email)) {
        foreach ($xpath->query('.//a[contains(@href, "user_edit&id=")]', $row) as $link) {
            preg_match('/user_edit&id=(\d+)/', (string)$link->getAttribute('href'), $m);
            $id = (int)($m[1] ?? 0);
            break 2;
        }
    }
}
echo "User id: {$id}\n";

$h = get($base.'index.php?route=user_edit&id='.$id,$cookie);
[$s,$r,$b] = post($base.'index.php?route=user_update_post',$cookie,[
    'csrf_token'=>token($h),'id'=>$id,'name'=>'Test User Edited','email'=>$email,'role_id'=>2,'department_id'=>2,'active'=>1,
]);
echo "Update user: {$s}" . ($s>=400 ? ' '.strip_tags(substr($b,0,120)) : '') . "\n";

[$s] = post($base.'index.php?route=user_reset_post',$cookie,[
    'csrf_token'=>token($list),'id'=>$id,'new_password'=>'BuiltPass@2026xy',
]);
echo "Reset password: {$s}\n";

echo "Login with reset password: ".login($email,'BuiltPass@2026xy',$cookie)."\n";
$h = get($base.'index.php?route=profile',$cookie);
[$s,$r,$b] = post($base.'index.php?route=password_change_post',$cookie,[
    'csrf_token'=>token($h),'current_password'=>'BuiltPass@2026xy','new_password'=>'BuiltPass@2026xy','confirm_password'=>'BuiltPass@2026xy',
]);
echo "Change password: {$s}" . ($s>=400 ? ' '.strip_tags(substr($b,0,120)) : '') . "\n";
echo "Login with new password: ".login($email,'BuiltPass@2026xy',$cookie)."\n";
echo "Test email: {$email}\n";

$db->prepare('DELETE FROM audit_logs WHERE user_id IN (?, ?)')->execute([$id, $adminId]);
$db->prepare('DELETE FROM users WHERE id IN (?, ?)')->execute([$id, $adminId]);
echo "Cleaned up test users {$id}, {$adminId}\n";
