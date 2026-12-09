<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        $data['auth'] = App::auth();
        $data['appName'] = App::config()['app']['name'];
        extract($data, EXTR_SKIP);

        $viewFile = dirname(__DIR__, 2) . '/views/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require dirname(__DIR__, 2) . '/views/layouts/' . $layout . '.php';
    }

    protected function redirect(string $route): void
    {
        header('Location: ' . App::url($route));
        exit;
    }

    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyCsrf(): bool
    {
        $token = $this->input('csrf_token', '');
        return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }

    protected function requireAuth(): void
    {
        if (!App::auth()->check()) {
            $this->redirect('login');
        }
    }

    protected function requirePermission(string $slug): void
    {
        $this->requireAuth();
        if (!App::auth()->hasPermission($slug)) {
            $this->deny();
        }
    }

    protected function deny(string $message = 'You do not have permission to access this page.'): never
    {
        ErrorPage::render(403, $message);
    }

    protected function notFound(string $message = 'The page or record you requested could not be found.'): never
    {
        ErrorPage::render(404, $message);
    }
}
