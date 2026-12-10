<?php
declare(strict_types=1);
$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_notif_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): string { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $h=(string)curl_exec($ch); curl_close($ch); return $h; }
function post(string $u,string $c,array $f): int { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return $s; }
$h = get($base.'index.php?route=login',$cookie);
echo 'Login: '.post($base.'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>'officer@built-environs.mw','password'=>'Officer@123'])."\n";
$h = get($base.'index.php?route=notifications',$cookie);
echo 'Notifications page: '.(str_contains($h,'Notifications') && str_contains($h,'Mark all as read') ? 'ok' : 'missing')."\n";
$h = get($base.'index.php?route=dashboard',$cookie);
echo 'Header badge present: '.(str_contains($h,'route=notifications') ? 'yes' : 'no')."\n";
