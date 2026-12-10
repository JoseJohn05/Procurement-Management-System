<?php
declare(strict_types=1);

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_cookie.txt';

$ch = curl_init($base . 'index.php?route=login');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR      => $cookie,
    CURLOPT_COOKIEFILE     => $cookie,
]);
$html = curl_exec($ch);
preg_match('/name="csrf_token" value="([^"]+)"/', (string)$html, $m);
$token = $m[1] ?? '';
echo 'Login page: ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . ', csrf=' . ($token !== '' ? 'ok' : 'MISSING') . PHP_EOL;
curl_close($ch);

$ch = curl_init($base . 'index.php?route=login_post');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_COOKIEJAR      => $cookie,
    CURLOPT_COOKIEFILE     => $cookie,
    CURLOPT_POSTFIELDS     => http_build_query([
        'csrf_token' => $token,
        'email'      => 'officer@built-environs.mw',
        'password'   => 'Officer@123',
    ]),
]);
curl_exec($ch);
echo 'Login POST status: ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . PHP_EOL;
echo 'Redirect to: ' . (curl_getinfo($ch, CURLINFO_REDIRECT_URL) ?: 'none') . PHP_EOL;
curl_close($ch);

$ch = curl_init($base . 'index.php?route=dashboard');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR      => $cookie,
    CURLOPT_COOKIEFILE     => $cookie,
]);
$dash = (string)curl_exec($ch);
echo 'Dashboard status: ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . PHP_EOL;
echo 'Welcome text: ' . (str_contains($dash, 'Welcome, Admin User') ? 'FOUND' : 'NOT FOUND') . PHP_EOL;
curl_close($ch);
