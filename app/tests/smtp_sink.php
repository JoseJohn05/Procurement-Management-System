<?php
declare(strict_types=1);

/** Minimal local SMTP sink for testing email delivery (single message). */
$server = stream_socket_server('tcp://127.0.0.1:1025', $errno, $errstr);
if (!$server) {
    fwrite(STDERR, "Cannot listen: {$errstr}\n");
    exit(1);
}
$conn = stream_socket_accept($server, 60);
if (!$conn) {
    fwrite(STDERR, "No connection\n");
    exit(1);
}
fwrite($conn, "220 localhost ESMTP test\r\n");
$data = false;
$message = '';
while (($line = fgets($conn, 8192)) !== false) {
    $cmd = trim($line);
    if ($data) {
        if ($cmd === '.') {
            $data = false;
            fwrite($conn, "250 OK queued\r\n");
        } else {
            $message .= $line;
        }
        continue;
    }
    $verb = strtoupper((string)strtok($cmd, ' '));
    if ($verb === 'EHLO' || $verb === 'HELO') {
        fwrite($conn, "250-localhost\r\n250 HELP\r\n");
    } elseif ($verb === 'DATA') {
        fwrite($conn, "354 End with a dot\r\n");
        $data = true;
    } elseif ($verb === 'QUIT') {
        fwrite($conn, "221 Bye\r\n");
        break;
    } else {
        fwrite($conn, "250 OK\r\n");
    }
}
fclose($conn);
fclose($server);
$path = dirname(__DIR__) . '/storage/logs/smtp_received.txt';
file_put_contents($path, $message);
echo "Saved message to {$path}\n";
