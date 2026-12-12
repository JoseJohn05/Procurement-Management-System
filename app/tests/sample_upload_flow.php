<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
$db = App::db();
$email = 'sample-upload-' . random_int(1000, 9999) . '@example.mw';
$samples = dirname(__DIR__) . '/docs/samples';

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_sample_cookie.txt';
@unlink($cookie);
function token(string $h): string { preg_match('/name="csrf_token" value="([^"]+)"/', $h, $m); return $m[1] ?? ''; }

$ch = curl_init($base . 'index.php?route=supplier_register');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie]);
$html = (string)curl_exec($ch);
curl_close($ch);

$post = [
    'csrf_token' => token($html),
    'company_name' => 'Sample Upload Supplier',
    'registration_no' => 'SAMPLE-001',
    'tax_id' => 'TIN-SAMPLE',
    'categories[]' => [1, 8],
    'email' => $email,
    'phone' => '+265 888 000 000',
    'address' => 'Blantyre',
    'password' => 'SamplePass@2026xy',
    'documents' => new CURLFile($samples . '/company-registration-certificate.pdf', 'application/pdf', 'company-registration-certificate.pdf'),
    'certificates' => new CURLFile($samples . '/supplier-certificate-iso.pdf', 'application/pdf', 'supplier-certificate-iso.pdf'),
    'tax_documents' => new CURLFile($samples . '/tax-clearance-certificate.pdf', 'application/pdf', 'tax-clearance-certificate.pdf'),
];
$ch = curl_init($base . 'index.php?route=supplier_register_post');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
    CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie,
    CURLOPT_POSTFIELDS => $post,
]);
curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "Registration: {$status}\n";

$stmt = $db->prepare(
    'SELECT d.doc_type, d.original_name FROM supplier_documents d
     JOIN suppliers s ON s.id = d.supplier_id WHERE s.email = :e ORDER BY d.id'
);
$stmt->execute([':e' => $email]);
$docs = $stmt->fetchAll();
echo 'Uploaded docs: ' . count($docs) . "\n";
foreach ($docs as $d) { echo '  ' . $d['doc_type'] . ': ' . $d['original_name'] . "\n"; }

$stmt = $db->prepare('SELECT id FROM suppliers WHERE email = :e LIMIT 1');
$stmt->execute([':e' => $email]);
$sid = (int)$stmt->fetchColumn();
if ($sid) {
    $db->prepare('DELETE FROM audit_logs WHERE entity = ? AND entity_id = ?')->execute(['supplier', $sid]);
    $db->prepare('DELETE FROM users WHERE supplier_id = ?')->execute([$sid]);
    $db->prepare('DELETE FROM supplier_documents WHERE supplier_id = ?')->execute([$sid]);
    $db->prepare('DELETE FROM suppliers WHERE id = ?')->execute([$sid]);
    echo "Cleaned supplier {$sid}\n";
}
