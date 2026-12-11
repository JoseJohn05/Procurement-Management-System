<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();

$adminEmail = 'temp-activation-admin@example.mw';
$userEmail = 'temp-new-staff@example.mw';
foreach ([$adminEmail, $userEmail] as $mail) {
    $db->prepare('DELETE FROM users WHERE email = :e')->execute([':e' => $mail]);
}
$adminStmt = $db->prepare('INSERT INTO users (name, email, password_hash, role_id, active, activated_at) VALUES (?, ?, ?, 1, 1, NOW())');
$adminStmt->execute(['Temp Activation Admin', $adminEmail, password_hash('BuiltPass@2026xy', PASSWORD_DEFAULT)]);
$adminId = (int)$db->lastInsertId();
$userStmt = $db->prepare("INSERT INTO users (name, email, password_hash, role_id, active) VALUES (?, ?, '', 2, 1)");
$userStmt->execute(['Temp New Staff', $userEmail]);
$userId = (int)$db->lastInsertId();

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_activation_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): string { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $b=(string)curl_exec($ch); curl_close($ch); return $b; }
function post(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); $l=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL); curl_close($ch); return [$s,$l,$b]; }
function login(string $email,string $pass,string $cookie): int {
    get($GLOBALS['base'].'index.php?route=logout',$cookie);
    $h = get($GLOBALS['base'].'index.php?route=login',$cookie);
    [$s] = post($GLOBALS['base'].'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$email,'password'=>$pass]);
    return $s;
}

echo 'Admin login: '.login($adminEmail,'BuiltPass@2026xy',$cookie)."\n";
$h = get($base.'index.php?route=users',$cookie);
[$s] = post($base.'index.php?route=user_setup_link_post',$cookie,['csrf_token'=>token($h),'id'=>$userId]);
echo "Issue setup link: {$s}\n";
$h = get($base.'index.php?route=users',$cookie);
// Reissue to capture the rendered link directly.
[$s,$loc,$linkPage] = post($base.'index.php?route=user_setup_link_post',$cookie,['csrf_token'=>token($h),'id'=>$userId]);
preg_match('/id="setupLink"[^>]*value="([^"]+)"/', $linkPage, $m);
$link = html_entity_decode($m[1] ?? '', ENT_QUOTES | ENT_HTML5);
echo 'Link captured: '.(str_contains($link,'route=account_setup&token=')?'yes':'no')."\n";
parse_str((string)parse_url($link, PHP_URL_QUERY), $query);
$setupToken = (string)($query['token'] ?? '');

$setupPage = get($link, $cookie);
echo 'Setup form: '.(str_contains($setupPage,'Set your password')?'yes':'no')."\n";
[$s,$loc,$result] = post($base.'index.php?route=account_setup_post',$cookie,[
    'csrf_token'=>token($setupPage),'token'=>$setupToken,
    'password'=>'BuiltPass@2026xy','confirm_password'=>'BuiltPass@2026xy',
]);
echo "Activate: {$s} -> {$loc}\n";
echo 'Login with chosen password: '.login($userEmail,'BuiltPass@2026xy',$cookie)."\n";
$activated = $db->query("SELECT activated_at FROM users WHERE id = {$userId}")->fetchColumn();
echo 'Activated at: '.($activated ?: 'none')."\n";

$db->prepare('DELETE FROM audit_logs WHERE user_id IN (?, ?)')->execute([$adminId, $userId]);
$db->prepare('DELETE FROM users WHERE id IN (?, ?)')->execute([$adminId, $userId]);
echo "Cleaned activation test users\n";
