<?php
declare(strict_types=1);
$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_budget_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): string { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $h=(string)curl_exec($ch); curl_close($ch); return $h; }
function post(string $u,string $c,array $f): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>http_build_query($f)]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); $r=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL); curl_close($ch); return [$s,$r,$b]; }

$h = get($base.'index.php?route=login',$cookie);
[$s] = post($base.'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>'chimphanga@built-environs.mw','password'=>'Finance@123']);
echo "Login finance: {$s}\n";

$h = get($base.'index.php?route=budgets',$cookie);
echo "Budget list: ".(str_contains($h,'New budget')?'ok':'missing')."\n";

$h = get($base.'index.php?route=budget_create',$cookie);
[$s,$r,$b] = post($base.'index.php?route=budget_store',$cookie,[
    'csrf_token'=>token($h),'department_id'=>1,'financial_year'=>'2027','total_amount'=>10000000,
]);
echo "Create: {$s} -> {$r}" . ($s>=400 ? ' '.strip_tags(substr($b,0,120)) : '') . "\n";

$list = get($base.'index.php?route=budgets',$cookie);
preg_match('/>2027<.*?budget_edit&id=(\d+)/s',$list,$m);
$id = (int)($m[1] ?? 0);
echo "New budget id: {$id}\n";

$h = get($base.'index.php?route=budget_edit&id='.$id,$cookie);
[$s,$r,$b] = post($base.'index.php?route=budget_update_post',$cookie,[
    'csrf_token'=>token($h),'id'=>$id,'department_id'=>1,'financial_year'=>'2027','total_amount'=>12000000,'status'=>'open',
]);
echo "Update: {$s}" . ($s>=400 ? ' '.strip_tags(substr($b,0,120)) : '') . "\n";

$list = get($base.'index.php?route=budgets',$cookie);
$h = get($base.'index.php?route=budget_edit&id='.$id,$cookie); // refresh csrf
[$s] = post($base.'index.php?route=budget_close_post',$cookie,['csrf_token'=>token($h),'id'=>$id]);
echo "Close: {$s}\n";
