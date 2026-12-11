<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();
$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_bootstrap_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): string { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $b=(string)curl_exec($ch); curl_close($ch); return $b; }
function post(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return [$s,$b]; }

$activated = $db->query("SELECT activated_at FROM users WHERE id = 20")->fetchColumn();
$login = get($base.'index.php?route=login',$cookie);

if ($activated) {
    echo "Administrator already activated: {$activated}\n";
    echo 'Bootstrap link hidden: '.(str_contains($login,'route=bootstrap')?'no':'yes')."\n";
} else {
    echo 'Login shows bootstrap link: '.(str_contains($login,'route=bootstrap')?'yes':'no')."\n";
    $page = get($base.'index.php?route=bootstrap',$cookie);
    echo 'Bootstrap form: '.(str_contains($page,'First-time administrator setup')?'yes':'no')."\n";
    [$s,$result] = post($base.'index.php?route=bootstrap_post',$cookie,[
        'csrf_token'=>token($page),'password'=>'short','confirm_password'=>'short',
    ]);
    echo "Weak password rejected: {$s} ".(str_contains($result,'at least 15')?'yes':'no')."\n";
    echo 'Benjamin still unactivated: '.($db->query("SELECT activated_at FROM users WHERE id = 20")->fetchColumn() ? 'no' : 'yes')."\n";
}
