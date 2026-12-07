<?php
declare(strict_types=1);

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_tender_cookie.txt';
@unlink($cookie);

function token(string $html): string
{
    preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m);
    return $m[1] ?? '';
}
function getPage(string $url, string $cookie): string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie]);
    $h = (string)curl_exec($ch);
    curl_close($ch);
    return $h;
}
function postForm(string $url, string $cookie, array $fields): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_POSTFIELDS => http_build_query($fields),
    ]);
    $body = (string)curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $redirect = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    return [$status, (string)$redirect, $body];
}
function login(string $email, string $password, string $cookie): void
{
    getPage($GLOBALS['base'] . 'index.php?route=logout', $cookie);
    $html = getPage($GLOBALS['base'] . 'index.php?route=login', $cookie);
    [$s] = postForm($GLOBALS['base'] . 'index.php?route=login_post', $cookie, [
        'csrf_token' => token($html), 'email' => $email, 'password' => $password,
    ]);
    echo "Login {$email}: {$s}\n";
}

// Officer creates and publishes
login('officer@built-environs.mw', 'Officer@123', $cookie);
$create = getPage($base . 'index.php?route=tender_create', $cookie);
$open = date('Y-m-d\TH:i', time() - 3600);
$close = date('Y-m-d\TH:i', time() + 86400);
[$s, $r] = postForm($base . 'index.php?route=tender_store', $cookie, [
    'csrf_token' => token($create), 'title' => 'Supply of office furniture',
    'department_id' => 2, 'budget_id' => 2, 'opening_at' => $open, 'closing_at' => $close,
    'description' => 'Test tender', 'item_description' => [], 'item_quantity' => [], 'item_price' => [],
]);
echo "Create: {$s} -> {$r}\n";
preg_match('/id=(\d+)/', $r, $m);
$id = (int)($m[1] ?? 0);
echo "Tender id: {$id}\n";

$view = getPage($base . 'index.php?route=tender_view&id=' . $id, $cookie);
[$s] = postForm($base . 'index.php?route=tender_publish_post', $cookie, [
    'csrf_token' => token($view), 'id' => $id,
]);
echo "Publish: {$s}\n";

// Supplier bids
login('supplier@chikondi.mw', 'Supplier@123', $cookie);
$view = getPage($base . 'index.php?route=tender_view&id=' . $id, $cookie);
echo "Bid form visible: " . (str_contains($view, 'Submit your bid') ? 'yes' : 'no') . "\n";
[$s] = postForm($base . 'index.php?route=tender_bid_post', $cookie, [
    'csrf_token' => token($view), 'id' => $id, 'total_price' => 4500000,
    'lead_time_days' => 14, 'notes' => 'Test bid',
    'item_description' => ['Office desk'], 'item_quantity' => [10], 'item_price' => [450000],
]);
echo "Bid: {$s}\n";

// Officer closes
login('officer@built-environs.mw', 'Officer@123', $cookie);
$view = getPage($base . 'index.php?route=tender_view&id=' . $id, $cookie);
[$s] = postForm($base . 'index.php?route=tender_close_post', $cookie, [
    'csrf_token' => token($view), 'id' => $id,
]);
echo "Close: {$s}\n";
