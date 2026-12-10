<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
\App\Core\App::boot(require dirname(__DIR__) . '/config/config.php');

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_supplier_cookie.txt';
@unlink($cookie);

function csrfToken(string $html): string
{
    preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m);
    return $m[1] ?? '';
}

// 1. Public registration page
$ch = curl_init($base . 'index.php?route=supplier_register');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie]);
$html = (string)curl_exec($ch);
$token = csrfToken($html);
echo 'Register page: ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . ', csrf=' . ($token !== '' ? 'ok' : 'MISSING') . PHP_EOL;
curl_close($ch);

// 2. Submit registration with a fake document
$pdf = sys_get_temp_dir() . '/test_cert.pdf';
file_put_contents($pdf, "%PDF-1.4 test certificate\n");
$email = 'test' . random_int(1000, 9999) . '@example.mw';
$post = [
    'csrf_token'      => $token,
    'company_name'    => 'Test Supplier ' . random_int(10, 99),
    'registration_no' => 'TEST-' . random_int(100, 999),
    'tax_id'          => 'TIN-' . random_int(1000, 9999),
    'categories[]'    => [1, 2],
    'email'           => $email,
    'phone'           => '+265 888 000 999',
    'address'         => 'Blantyre',
    'password'        => 'Test@12345',
    'documents'       => new CURLFile($pdf, 'application/pdf', 'registration.pdf'),
    'certificates'    => new CURLFile($pdf, 'application/pdf', 'certificate.pdf'),
    'tax_documents'   => new CURLFile($pdf, 'application/pdf', 'tax.pdf'),
];
$ch = curl_init($base . 'index.php?route=supplier_register_post');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_COOKIEJAR => $cookie,
    CURLOPT_COOKIEFILE => $cookie,
    CURLOPT_POSTFIELDS => $post,
]);
curl_exec($ch);
echo 'Registration POST: ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . PHP_EOL;
curl_close($ch);

// 3. Confirmation page
$ch = curl_init($base . 'index.php?route=supplier_registered');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie]);
$done = (string)curl_exec($ch);
echo 'Confirmation: ' . (str_contains($done, 'Registration submitted') ? 'FOUND' : 'MISSING') . PHP_EOL;
curl_close($ch);

// 4. Admin login
$ch = curl_init($base . 'index.php?route=login');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie]);
$html = (string)curl_exec($ch);
$token = csrfToken($html);
curl_close($ch);

$ch = curl_init($base . 'index.php?route=login_post');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
    CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie,
    CURLOPT_POSTFIELDS => http_build_query([
        'csrf_token' => $token,
        'email' => 'officer@built-environs.mw',
        'password' => 'Officer@123',
    ]),
]);
curl_exec($ch);
echo 'Admin login: ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . PHP_EOL;
curl_close($ch);

// 5. Suppliers list, verify the new one
$ch = curl_init($base . 'index.php?route=suppliers');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie]);
$list = (string)curl_exec($ch);
preg_match('/name="id" value="(\d+)"[^>]*>\s*<button class="btn btn-sm btn-success"/', $list, $m);
echo 'List status: ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . ', new supplier=' . ($m[1] ?? 'not-found') . PHP_EOL;
$token = csrfToken($list);
curl_close($ch);

if (isset($m[1])) {
    $ch = curl_init($base . 'index.php?route=supplier_verify_post');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_POSTFIELDS => http_build_query([
            'csrf_token' => $token, 'id' => $m[1], 'status' => 'verified',
        ]),
    ]);
    curl_exec($ch);
    echo 'Verify POST: ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . PHP_EOL;
    curl_close($ch);
}
echo 'Test email: ' . $email . PHP_EOL;

$appDb = \App\Core\App::db();
$checkRow = $appDb->prepare('SELECT tax_id, product_categories FROM suppliers WHERE email = :e LIMIT 1');
$checkRow->execute([':e' => $email]);
$checkData = $checkRow->fetch();
echo 'Stored tax/categories: ' . ($checkData['tax_id'] ?? '-') . ' / ' . ($checkData['product_categories'] ?? '-') . PHP_EOL;
$supplierRow = $appDb->prepare('SELECT id FROM suppliers WHERE email = :e LIMIT 1');
$supplierRow->execute([':e' => $email]);
$sid = (int)$supplierRow->fetchColumn();
if ($sid) {
    $appDb->prepare('DELETE FROM audit_logs WHERE entity = ? AND entity_id = ?')->execute(['supplier', $sid]);
    $appDb->prepare('DELETE FROM notifications WHERE link LIKE ?')->execute(['%supplier_view&id=' . $sid]);
    $appDb->prepare('DELETE FROM users WHERE supplier_id = ?')->execute([$sid]);
    $appDb->prepare('DELETE FROM supplier_documents WHERE supplier_id = ?')->execute([$sid]);
    $appDb->prepare('DELETE FROM suppliers WHERE id = ?')->execute([$sid]);
    echo "Cleaned test supplier {$sid}\n";
}
