<?php
declare(strict_types=1);

namespace App\Core;

/** Renders consistent, styled 403 and 404 pages. */
final class ErrorPage
{
    public static function render(int $code, string $message): never
    {
        http_response_code($code);
        $view = dirname(__DIR__, 2) . '/views/errors/' . $code . '.php';
        if (!is_file($view)) {
            $view = dirname(__DIR__, 2) . '/views/errors/404.php';
        }

        $appName = App::config()['app']['name'];
        $base = rtrim(App::config()['app']['url'], '/') . '/';
        $auth = App::auth();

        ob_start();
        require $view;
        $content = ob_get_clean();

        require dirname(__DIR__, 2) . '/views/layouts/error.php';
        exit;
    }
}
