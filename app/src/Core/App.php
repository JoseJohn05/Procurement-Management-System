<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class App
{
    private static array $config = [];
    private static ?PDO $db = null;
    private static ?Auth $auth = null;
    private static ?Router $router = null;

    public static function boot(array $config): void
    {
        self::$config = $config;
        self::$db = Database::connect($config['db']);
        self::$auth = new Auth(self::$db);
        self::$router = new Router();
    }

    public static function config(): array
    {
        return self::$config;
    }

    public static function db(): PDO
    {
        return self::$db;
    }

    public static function auth(): Auth
    {
        return self::$auth;
    }

    public static function router(): Router
    {
        return self::$router;
    }

    public static function url(string $route = ''): string
    {
        $query = $route !== '' ? str_replace(['%26', '%3D'], ['&', '='], urlencode($route)) : '';
        return self::baseUrl() . 'index.php' . ($query !== '' ? '?route=' . $query : '');
    }

    /** Absolute base URL for emails and CLI; derived from the current request when available. */
    public static function baseUrl(): string
    {
        if (PHP_SAPI !== 'cli' && !empty($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
            $dir = trim(dirname($script), '/');
            $segments = array_filter(explode('/', $dir), static fn($s) => $s !== '' && $s !== '.');
            $path = $segments !== [] ? implode('/', array_map('rawurlencode', $segments)) . '/' : '';
            return $scheme . '://' . $_SERVER['HTTP_HOST'] . '/' . $path;
        }
        return rtrim((string)(self::$config['app']['url'] ?? ''), '/') . '/';
    }
}
