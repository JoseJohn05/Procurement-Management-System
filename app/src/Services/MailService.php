<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;

/**
 * Small SMTP client used for notification emails.
 * Supports plaintext local relays (Mailpit) and STARTTLS with LOGIN auth.
 */
final class MailService
{
    /** @var resource|null */
    private $socket = null;
    private string $logLine = '';

    public static function sendToUser(int $userId, string $subject, string $body): bool
    {
        $cfg = App::config()['mail'];
        if (empty($cfg['enabled'])) {
            return false;
        }
        $stmt = App::db()->prepare('SELECT email, name FROM users WHERE id = :id AND active = 1 LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $greeting = "Hello {$user['name']},\n\n{$body}\n\nRegards,\n{$cfg['from_name']}";
        return (new self())->send((string)$user['email'], $subject, $greeting);
    }

    /** Send to an address directly (used for inactive accounts and one-time links). */
    public static function sendToAddress(string $to, string $subject, string $body, string $name = ''): bool
    {
        $cfg = App::config()['mail'];
        if (empty($cfg['enabled'])) {
            return false;
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $greeting = ($name !== '' ? "Hello {$name},\n\n" : '') . $body . "\n\nRegards,\n{$cfg['from_name']}";
        return (new self())->send($to, $subject, $greeting);
    }

    public function send(string $to, string $subject, string $body): bool
    {
        $cfg = App::config()['mail'];
        $originalTo = $to;
        $testRecipient = trim((string)($cfg['test_recipient'] ?? ''));
        if ($testRecipient !== '' && filter_var($testRecipient, FILTER_VALIDATE_EMAIL)) {
            $subject = '[Test: would go to ' . $originalTo . '] ' . $subject;
            $to = $testRecipient;
        }
        $this->logLine = date('Y-m-d H:i:s') . ' to=' . $to . ' (original=' . $originalTo . ') subject=' . $subject . ' ';

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->log('invalid recipient');
            return false;
        }

        try {
            $this->connect($cfg);
            $caps = $this->ehlo();

            if (($cfg['encryption'] ?? 'none') === 'tls' && in_array('STARTTLS', $caps, true)) {
                $this->command('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('STARTTLS negotiation failed');
                }
                $caps = $this->ehlo();
            }

            if (!empty($cfg['user']) && !empty($cfg['pass']) && in_array('AUTH', $caps, true)) {
                // Gmail shows app passwords as "abcd efgh ijkl mnop"; strip display separators.
                $password = preg_replace('/[\s-]+/', '', (string)$cfg['pass']) ?? '';
                $this->command('AUTH LOGIN', [334]);
                $this->command(base64_encode((string)$cfg['user']), [334]);
                $this->command(base64_encode($password), [235]);
            }

            $from = (string)$cfg['from_email'];
            $this->command('MAIL FROM:<' . $from . '>', [250]);
            $this->command('RCPT TO:<' . $to . '>', [250, 251]);
            $this->command('DATA', [354]);

            $body = str_replace(["\r\n", "\r"], "\n", $body);
            // Dot-stuff body lines only, then append the DATA terminator.
            $body = preg_replace('/^\./m', '..', $body) ?? $body;
            $message = "From: {$cfg['from_name']} <{$from}>\r\n"
                . "To: {$to}\r\n"
                . "Subject: " . $this->encodeHeader($subject) . "\r\n"
                . "Date: " . date('r') . "\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n"
                . "\r\n"
                . $body . "\r\n.\r\n";
            fwrite($this->socket, $message);
            $this->expect([250]);

            $this->command('QUIT', [221]);
            fclose($this->socket);
            $this->socket = null;
            $this->log('sent');
            return true;
        } catch (\Throwable $e) {
            if (is_resource($this->socket)) {
                fclose($this->socket);
                $this->socket = null;
            }
            $this->log('failed: ' . $e->getMessage());
            return false;
        }
    }

    /** @param array{host: string, port: int, user: string, pass: string} $cfg */
    private function connect(array $cfg): void
    {
        $socket = @stream_socket_client(
            'tcp://' . $cfg['host'] . ':' . (int)$cfg['port'],
            $errno,
            $errstr,
            10
        );
        if (!$socket) {
            throw new \RuntimeException("connect failed: {$errstr} ({$errno})");
        }
        stream_set_timeout($socket, 10);
        $this->socket = $socket;
        $this->expect([220]);
    }

    /** @return array<int, string> */
    private function ehlo(): array
    {
        $this->command('EHLO ' . (gethostname() ?: 'localhost'), [250]);
        return $this->caps;
    }

    /** @var array<int, string> */
    private array $caps = [];

    /** @param array<int, int> $expected */
    private function command(string $command, array $expected): void
    {
        fwrite($this->socket, $command . "\r\n");
        $this->expect($expected);
    }

    /** @param array<int, int> $expected */
    private function expect(array $expected): void
    {
        $lines = [];
        while (true) {
            $line = fgets($this->socket, 8192);
            if ($line === false) {
                throw new \RuntimeException('SMTP connection closed unexpectedly');
            }
            $lines[] = trim($line);
            // Multiline replies have a dash after the code; the final line repeats the code with a space.
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        $last = end($lines) ?: '';
        $code = (int)substr($last, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new \RuntimeException('unexpected SMTP reply: ' . $last);
        }
        $this->caps = [];
        foreach ($lines as $line) {
            $part = strtoupper(trim(substr($line, 4)));
            $this->caps[] = strtok($part, " \t") ?: '';
        }
    }

    private function encodeHeader(string $value): string
    {
        return preg_match('/^[\x20-\x7E]*$/', $value) ? $value : '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private function log(string $message): void
    {
        $dir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($dir . '/mail.log', $this->logLine . $message . PHP_EOL, FILE_APPEND);
    }
}
