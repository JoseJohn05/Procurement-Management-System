<?php
declare(strict_types=1);
$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_finance_cookie.txt';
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

// Requester creates a large request
login('staff@built-environs.mw','Staff@123',$cookie);
$h = get($base.'index.php?route=notifications',$cookie);
echo 'Requester password link: '.(str_contains($h,'route=password_change')?'yes':'no')."\n";
echo 'Requester password page: '.curl_status($base.'index.php?route=password_change',$cookie)."\n";
$h = get($base.'index.php?route=request_create',$cookie);
[$s,$r] = post($base.'index.php?route=request_store',$cookie,[
    'csrf_token'=>token($h),'title'=>'Large equipment purchase','department_id'=>2,'budget_id'=>2,
    'description'=>'Over 5 million test','item_description'=>['Excavator'],'item_quantity'=>[1],
    'item_uom'=>['each'],'item_price'=>[6000000],
]);
echo "Create large request: {$s}\n";
preg_match('/id=(\d+)/',$r,$m); $id=(int)($m[1]??0);
echo "Request id: {$id}\n";

// Three approval steps
foreach ([['officer@built-environs.mw','Officer@123','Officer'],['manager@built-environs.mw','Manager@123','Manager'],['chimphanga@built-environs.mw','Finance@123','Finance']] as [$email,$pass,$label]) {
    login($email,$pass,$cookie);
    $h = get($base.'index.php?route=request_view&id='.$id,$cookie);
    echo "{$label} decision form: ".(str_contains($h,'Your decision')?'yes':'no')."\n";
    [$s,,$b] = post($base.'index.php?route=request_decision_post',$cookie,[
        'csrf_token'=>token($h),'id'=>$id,'decision'=>'approved','comment'=>'OK',
    ]);
    echo "{$label} approval: {$s}" . ($s>=400 ? ' '.strip_tags(substr($b,0,120)) : '') . "\n";
}

login('officer@built-environs.mw','Officer@123',$cookie);
$h = get($base.'index.php?route=request_view&id='.$id,$cookie);
echo 'Final status approved: '.(str_contains($h,'>approved<')?'yes':'no')."\n";
$dash = get($base.'index.php?route=dashboard',$cookie);
echo 'Budgets nav link: '.(str_contains($dash,'route=budgets')?'yes':'no')."\n";
$h = get($base.'index.php?route=notifications',$cookie);
echo 'Admin password link: '.(str_contains($h,'route=password_change')?'yes':'no')."\n";

function curl_status(string $u,string $c): int {
    $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return $s;
}
