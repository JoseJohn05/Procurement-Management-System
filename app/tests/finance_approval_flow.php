<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();

$directorEmail = 'temp-finance-director@example.mw';
$db->prepare('DELETE FROM users WHERE email = :e')->execute([':e' => $directorEmail]);
$stmt = $db->prepare('INSERT INTO users (name, email, password_hash, role_id, active) VALUES (?, ?, ?, 8, 1)');
$stmt->execute(['Temp Finance Director', $directorEmail, password_hash('FinanceDir@123', PASSWORD_DEFAULT)]);
$directorId = (int)$db->lastInsertId();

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
function waiveNext(int $requestId, string $email, string $pass, string $cookie): int {
    login($email,$pass,$cookie);
    $h = get($GLOBALS['base'].'index.php?route=request_view&id='.$requestId,$cookie);
    $db = \App\Core\App::db();
    $q = $db->prepare("SELECT id FROM approvals WHERE request_id = ? AND status = 'pending' AND is_advisory = 0 ORDER BY step LIMIT 1");
    $q->execute([$requestId]);
    $approvalId = (int)$q->fetchColumn();
    [$s] = post($GLOBALS['base'].'index.php?route=approval_waive_post',$cookie,[
        'csrf_token'=>token($h),'approval_id'=>$approvalId,'reason'=>'Test waiver',
    ]);
    return $s;
}

login('staff@built-environs.mw','Staff@123',$cookie);
$h = get($base.'index.php?route=notifications',$cookie);
echo 'Requester profile link: '.(str_contains($h,'route=profile')?'yes':'no')."\n";
$h = get($base.'index.php?route=request_create',$cookie);
[$s,$r] = post($base.'index.php?route=request_store',$cookie,[
    'csrf_token'=>token($h),'title'=>'Large equipment purchase','department_id'=>2,'budget_id'=>2,
    'category_id'=>1,'description'=>'Over 5 million test','item_description'=>['Excavator'],
    'item_quantity'=>[1],'item_uom'=>['each'],'item_price'=>[6000000],
]);
echo "Create large request: {$s}\n";
preg_match('/id=(\d+)/',$r,$m); $id=(int)($m[1]??0);
echo "Request id: {$id}\n";

echo 'Waive QS: '.waiveNext($id,$directorEmail,'FinanceDir@123',$cookie)."\n";
echo 'Officer login: '.login('officer@built-environs.mw','Officer@123',$cookie)."\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie);
[$s] = post($base.'index.php?route=request_decision_post',$cookie,['csrf_token'=>token($h),'id'=>$id,'decision'=>'approved','comment'=>'OK']);
echo "Officer approval: {$s}\n";
echo 'Accountant login: '.login('chimphanga@built-environs.mw','Finance@123',$cookie)."\n";
$h = get($base.'index.php?route=request_view&id='.$id,$cookie);
[$s] = post($base.'index.php?route=request_decision_post',$cookie,['csrf_token'=>token($h),'id'=>$id,'decision'=>'approved','comment'=>'Budget OK']);
echo "Accountant approval: {$s}\n";
echo 'Waive Finance Director: '.waiveNext($id,$directorEmail,'FinanceDir@123',$cookie)."\n";

login('officer@built-environs.mw','Officer@123',$cookie);
$h = get($base.'index.php?route=request_view&id='.$id,$cookie);
echo 'Final status approved: '.(str_contains($h,'>approved<')?'yes':'no')."\n";

$db->prepare('DELETE FROM notifications WHERE link LIKE ?')->execute(['%id='.$id]);
$db->prepare('DELETE FROM audit_logs WHERE entity = ? AND entity_id = ?')->execute(['procurement_request',$id]);
$db->prepare('DELETE FROM audit_logs WHERE user_id = ?')->execute([$directorId]);
$db->prepare('DELETE FROM users WHERE id = ?')->execute([$directorId]);
$db->prepare('DELETE FROM procurement_requests WHERE id = ?')->execute([$id]);
echo "Cleaned request {$id}\n";
