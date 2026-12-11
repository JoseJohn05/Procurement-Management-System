<?php
declare(strict_types=1);

namespace App\Core;

/** Password policy informed by OWASP/NIST guidance: length and blocklist, not composition rules. */
final class Security
{
    /** @var array<int, string> */
    private const BLOCKLIST = [
        'password', 'password123', '12345678', '123456789', '1234567890',
        'qwerty', 'qwerty123', 'letmein', 'admin123', 'welcome123',
        'iloveyou', 'abc123456', 'monkey123', 'dragon123', 'sunshine123',
        'passw0rd', 'p@ssw0rd', 'admin@123', 'changeme', 'default123',
    ];

    public static function minLength(): int
    {
        return max(8, (int)(App::config()['auth']['password_min'] ?? 15));
    }

    public static function maxLength(): int
    {
        return max(64, (int)(App::config()['auth']['password_max'] ?? 128));
    }

    public static function passwordError(string $password): ?string
    {
        $length = strlen($password);
        if ($length < self::minLength()) {
            return 'Password must be at least ' . self::minLength() . ' characters.';
        }
        if ($length > self::maxLength()) {
            return 'Password must be no more than ' . self::maxLength() . ' characters.';
        }
        if (in_array(mb_strtolower($password), self::BLOCKLIST, true)) {
            return 'That password is too common. Choose a longer passphrase.';
        }
        return null;
    }
}
