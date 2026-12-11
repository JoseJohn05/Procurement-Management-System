<?php
declare(strict_types=1);

/** Minimal local SMTP sink for tests. Accepts multiple messages until the stop file exists. */
$stopFile = sys_get_temp_dir() . '/ruth_smtp_stop';
@unlink($stopFile);
$server = stream_socket_server('tcp://127.0.0.1:1025', $errno, $errstr);
if (!$server) {
    fwrite(STDERR, "Cannot listen: {$errstr}\n");
    exit(1);
}
$path = dirname(__DIR__) . '/storage/logs/smtp_received.txt';
@unlink($path);
$count = 0;

while (!is_file($stopFile)) {
    $conn = @stream_socket_accept($server, 2);
    if (!$conn) {
        continue;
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
    if ($message !== '') {
        $count++;
        file_put_contents($path, "===== MESSAGE {$count} =====\n" . $message . "\n", FILE_APPEND);
    }
}
fclose($server);
@unlink($stopFile);
echo "Saved {$count} message(s) to {$path}\n";
