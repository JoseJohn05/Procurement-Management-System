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
        return rtrim(self::$config['app']['url'], '/') . '/index.php' . ($query !== '' ? '?route=' . $query : '');
    }
}
