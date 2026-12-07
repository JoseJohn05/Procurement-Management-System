<?php
declare(strict_types=1);

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_award_cookie.txt';
@unlink($cookie);

function token(string $html): string { preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m); return $m[1] ?? ''; }
function getPage(string $url, string $cookie): string {
    $ch = curl_init($url); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_COOKIEJAR=>$cookie, CURLOPT_COOKIEFILE=>$cookie]);
    $h = (string)curl_exec($ch); curl_close($ch); return $h;
}
function postForm(string $url, string $cookie, array $fields): array {
    $ch = curl_init($url); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_COOKIEJAR=>$cookie, CURLOPT_COOKIEFILE=>$cookie, CURLOPT_POSTFIELDS=>http_build_query($fields)]);
    $body=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); $r=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL); curl_close($ch); return [$s,$r,$body];
}
function login(string $email, string $password, string $cookie): void {
    getPage($GLOBALS['base'].'index.php?route=logout', $cookie);
    $h = getPage($GLOBALS['base'].'index.php?route=login', $cookie);
    [$s] = postForm($GLOBALS['base'].'index.php?route=login_post', $cookie, ['csrf_token'=>token($h),'email'=>$email,'password'=>$password]);
    echo "Login {$email}: {$s}\n";
}

login('officer@built-environs.mw','Officer@123',$cookie);
$h = getPage($base.'index.php?route=tender_create',$cookie);
[$s,$r] = postForm($base.'index.php?route=tender_store',$cookie,[
    'csrf_token'=>token($h),'title'=>'Test award tender','department_id'=>2,'budget_id'=>2,
    'opening_at'=>date('Y-m-d\TH:i',time()-3600),'closing_at'=>date('Y-m-d\TH:i',time()+3600),
    'description'=>'Award test',
]);
preg_match('/id=(\d+)/',$r,$m); $tid=(int)($m[1]??0); echo "Tender: {$tid}\n";
$h = getPage($base.'index.php?route=tender_view&id='.$tid,$cookie);
postForm($base.'index.php?route=tender_publish_post',$cookie,['csrf_token'=>token($h),'id'=>$tid]);
echo "Published\n";

login('supplier@chikondi.mw','Supplier@123',$cookie);
$h = getPage($base.'index.php?route=tender_view&id='.$tid,$cookie);
[$s] = postForm($base.'index.php?route=tender_bid_post',$cookie,[
    'csrf_token'=>token($h),'id'=>$tid,'total_price'=>1000000,'lead_time_days'=>7,'notes'=>'bid',
    'item_description'=>['Desk'],'item_quantity'=>[5],'item_price'=>[200000],
]);
echo "Bid: {$s}\n";

login('officer@built-environs.mw','Officer@123',$cookie);
$h = getPage($base.'index.php?route=tender_view&id='.$tid,$cookie);
[$s] = postForm($base.'index.php?route=tender_close_post',$cookie,['csrf_token'=>token($h),'id'=>$tid]);
echo "Close: {$s}\n";

$h = getPage($base.'index.php?route=evaluations',$cookie);
echo "Evaluations page len: ".strlen($h).", token: ".token($h).", has form: ".(str_contains($h,'Score all bids')?'yes':'no')."\n";
[$s,,$body] = postForm($base.'index.php?route=evaluation_run_post',$cookie,['csrf_token'=>token($h),'tender_id'=>$tid]);
echo "Evaluation run: {$s} " . ($s>=400 ? strip_tags(substr((string)$body,0,200)) : '') . "\n";
$h = getPage($base.'index.php?route=evaluations',$cookie);
preg_match('/evaluation_show&id=(\d+)/',$h,$m); $eid=(int)($m[1]??0); echo "Evaluation: {$eid}\n";
$h = getPage($base.'index.php?route=evaluation_show&id='.$eid,$cookie);
echo "Rationale present: ".(str_contains($h,'Weighted 5 Rs score')?'yes':'no')."\n";
[$s,$r] = postForm($base.'index.php?route=evaluation_award_post',$cookie,['csrf_token'=>token($h),'id'=>$eid]);
echo "Award: {$s}\n";

$h = getPage($base.'index.php?route=orders',$cookie);
preg_match('/order_view&id=(\d+)/',$h,$m); $oid=(int)($m[1]??0); echo "PO: {$oid}\n";
$h = getPage($base.'index.php?route=order_view&id='.$oid,$cookie);
[$s] = postForm($base.'index.php?route=order_deliver_post',$cookie,['csrf_token'=>token($h),'id'=>$oid,'status'=>'complete','note'=>'Delivered']);
echo "Delivery: {$s}\n";

$h = getPage($base.'index.php?route=reports',$cookie);
echo "Reports page: ".(str_contains($h,'Supplier performance')?'yes':'no')."\n";
