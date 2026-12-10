<?php
declare(strict_types=1);
$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_access_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return [$s,$b]; }
function post(string $u,string $c,array $f): int { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return $s; }
function login(string $email,string $pass,string $cookie): int {
    get($GLOBALS['base'].'index.php?route=logout',$cookie);
    $h = get($GLOBALS['base'].'index.php?route=login',$cookie)[1];
    return post($GLOBALS['base'].'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$email,'password'=>$pass]);
}

echo 'Supplier login: '.login('supplier@chikondi.mw','Supplier@123',$cookie)."\n";
[$s,$h] = get($base.'index.php?route=dashboard',$cookie);
echo "Supplier dashboard {$s}: profile=".(str_contains($h,'My supplier profile')?'yes':'no')
    .', budgets='.(str_contains($h,'route=budgets')?'yes':'no')
    .', soon='.(str_contains($h,'(soon)')?'yes':'no')."\n";
[$s,$h] = get($base.'index.php?route=reports',$cookie);
echo "Supplier -> reports {$s}: styled403=".(str_contains($h,'Access restricted')?'yes':'no')
    .', role shown='.(str_contains($h,'Supplier')?'yes':'no')."\n";

echo 'Requester login: '.login('staff@built-environs.mw','Staff@123',$cookie)."\n";
[$s,$h] = get($base.'index.php?route=dashboard',$cookie);
echo "Requester dashboard {$s}: procurement=".(str_contains($h,'route=requests')?'yes':'no')
    .', budgets='.(str_contains($h,'route=budgets')?'yes':'no')
    .', soon='.(str_contains($h,'(soon)')?'yes':'no')."\n";
[$s,$h] = get($base.'index.php?route=reports',$cookie);
echo "Requester -> reports {$s}: styled403=".(str_contains($h,'Access restricted')?'yes':'no')."\n";

echo 'Officer login: '.login('officer@built-environs.mw','Officer@123',$cookie)."\n";
[$s,$h] = get($base.'index.php?route=dashboard',$cookie);
echo "Officer dashboard {$s}: budgets=".(str_contains($h,'route=budgets')?'yes':'no')
    .', reports='.(str_contains($h,'route=reports')?'yes':'no')
    .', soon='.(str_contains($h,'(soon)')?'yes':'no')."\n";
$org = get($base.'index.php?route=organisation',$cookie)[1];
echo 'Organisation chart: '.(str_contains($org,'Benjamin Katola') && str_contains($org,'Joab Chimphanga') ? 'yes' : 'no')."\n";
[$s,$h] = get($base.'index.php?route=does_not_exist',$cookie);
echo "Unknown route {$s}: styled404=".(str_contains($h,'Page not found')?'yes':'no')."\n";
