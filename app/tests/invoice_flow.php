<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
\App\Core\App::boot(require dirname(__DIR__) . '/config/config.php');
$db = \App\Core\App::db();

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_invoice_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }
function get(string $u, string $c): array { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c]); $b=(string)curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return [$s,$b]; }
function post(string $u,string $c,array $f): int { $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_COOKIEJAR=>$c,CURLOPT_COOKIEFILE=>$c,CURLOPT_POSTFIELDS=>$f]); curl_exec($ch); $s=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return $s; }
function login(string $email,string $pass,string $cookie): int {
    get($GLOBALS['base'].'index.php?route=logout',$cookie);
    $h = get($GLOBALS['base'].'index.php?route=login',$cookie)[1];
    return post($GLOBALS['base'].'index.php?route=login_post',$cookie,['csrf_token'=>token($h),'email'=>$email,'password'=>$pass]);
}

$po = (int)$db->query('SELECT id FROM purchase_orders ORDER BY id DESC LIMIT 1')->fetchColumn();
echo "Using PO {$po}\n";

echo 'Supplier login: '.login('supplier@chikondi.mw','Supplier@123',$cookie)."\n";
$h = get($base.'index.php?route=order_view&id='.$po,$cookie)[1];
echo 'Invoice form: '.(str_contains($h,'Submit invoice')?'yes':'no')."\n";
$pdf = sys_get_temp_dir() . '/ruth_invoice.pdf';
file_put_contents($pdf, "%PDF-1.4 invoice test\n");
$s = post($base.'index.php?route=invoice_submit_post',$cookie,[
    'csrf_token'=>token($h),'po_id'=>$po,'invoice_no'=>'INV-TEST-001','amount'=>4500000,
    'invoice_file'=>new CURLFile($pdf,'application/pdf','invoice.pdf'),
]);
echo "Submit invoice: {$s}\n";

$row = $db->query('SELECT id,reference,status FROM invoices ORDER BY id DESC LIMIT 1')->fetch();
$invoiceId = (int)($row['id'] ?? 0);
echo "Invoice {$invoiceId} {$row['reference']} status={$row['status']}\n";

$financeEmail = $db->query('SELECT email FROM users WHERE role_id = 5 AND active = 1 ORDER BY id LIMIT 1')->fetchColumn();
echo 'Finance login: '.login((string)$financeEmail,'Finance@123',$cookie)."\n";
$h = get($base.'index.php?route=invoices',$cookie)[1];
echo 'Finance invoice list: '.(str_contains($h,'INV-TEST-001')?'yes':'no')."\n";
$s = post($base.'index.php?route=invoice_verify_post',$cookie,[
    'csrf_token'=>token($h),'id'=>$invoiceId,'status'=>'verified','note'=>'Verified by finance',
]);
echo "Verify invoice: {$s}\n";
$status = $db->query("SELECT status FROM invoices WHERE id = {$invoiceId}")->fetchColumn();
echo "Final status: {$status}\n";

$db->prepare('DELETE FROM audit_logs WHERE entity = ? AND entity_id = ?')->execute(['invoice',$invoiceId]);
$db->prepare('DELETE FROM notifications WHERE type = ?')->execute(['invoice_submitted']);
$db->prepare('DELETE FROM notifications WHERE type = ?')->execute(['invoice_status']);
$db->prepare('DELETE FROM invoices WHERE id = ?')->execute([$invoiceId]);
@unlink($pdf);
echo "Cleaned invoice {$invoiceId}\n";
