<?php
declare(strict_types=1);

$base = 'http://localhost/Procurement%20Management%20System/';
$cookie = sys_get_temp_dir() . '/ruth_request_cookie.txt';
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
    $html = (string)curl_exec($ch);
    curl_close($ch);
    return $html;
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
    return [$status, $redirect, $body];
}

function login(string $email, string $password, string $cookie): void
{
    getPage($GLOBALS['base'] . 'index.php?route=logout', $cookie);
    $html = getPage($GLOBALS['base'] . 'index.php?route=login', $cookie);
    [$status] = postForm($GLOBALS['base'] . 'index.php?route=login_post', $cookie, [
        'csrf_token' => token($html), 'email' => $email, 'password' => $password,
    ]);
    echo "Login {$email}: {$status}\n";
}

// Requester creates a request
login('staff@built-environs.mw', 'Staff@123', $cookie);
$create = getPage($base . 'index.php?route=request_create', $cookie);
[$status, $redirect] = postForm($base . 'index.php?route=request_store', $cookie, [
    'csrf_token' => token($create),
    'title' => 'Test office chairs',
    'department_id' => 2,
    'budget_id' => 2,
    'description' => 'Test request',
    'item_description' => ['Office chair'],
    'item_quantity' => [5],
    'item_uom' => ['each'],
    'item_price' => [20000],
]);
echo "Create: {$status} -> {$redirect}\n";
preg_match('/id=(\d+)/', (string)$redirect, $m);
$id = (int)($m[1] ?? 0);
echo "Request id: {$id}\n";

$view = getPage($base . 'index.php?route=request_view&id=' . $id, $cookie);
echo "Requester can view: " . (str_contains($view, 'Test office chairs') ? 'yes' : 'no') . "\n";

// Two-step approval: officer then manager
foreach ([['officer@built-environs.mw', 'Officer@123'], ['manager@built-environs.mw', 'Manager@123']] as [$email, $pass]) {
    login($email, $pass, $cookie);
    $page = getPage($base . 'index.php?route=request_view&id=' . $id, $cookie);
    echo "  decision form visible for {$email}: " . (str_contains($page, 'Your decision') ? 'yes' : 'no') . "\n";
    [$s, $r, $body] = postForm($base . 'index.php?route=request_decision_post', $cookie, [
        'csrf_token' => token($page), 'id' => $id, 'decision' => 'approved', 'comment' => 'OK',
    ]);
    echo "Approval by {$email}: {$s} " . ($s >= 400 ? strip_tags(substr((string)$body, 0, 160)) : '') . "\n";
}

$view = getPage($base . 'index.php?route=request_view&id=' . $id, $cookie);
echo "Final approved: " . (str_contains($view, '>approved<') ? 'yes' : 'no') . "\n";
