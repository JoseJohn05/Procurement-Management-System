<?php
declare(strict_types=1);

/** Send a test email using the configured SMTP settings. */
require dirname(__DIR__) . '/src/autoload.php';

use App\Core\App;
use App\Services\MailService;

App::boot(require dirname(__DIR__) . '/config/config.php');

$to = $argv[1] ?? App::config()['mail']['user'] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php app/tests/mail_check.php you@example.com\n");
    exit(1);
}

$ok = MailService::sendToAddress(
    $to,
    'Built Environs SMTP test',
    'This is a test message from the Procurement Management System. If you received it, SMTP is configured correctly.'
);
echo $ok ? "SENT to {$to}\n" : "FAILED - check app/storage/logs/mail.log\n";
exit($ok ? 0 : 1);
