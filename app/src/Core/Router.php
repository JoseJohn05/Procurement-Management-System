<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, array{controller: class-string, method: string}> */
    private array $routes = [];

    public function get(string $route, string $controller, string $method): void
    {
        $this->routes[$route] = ['controller' => $controller, 'method' => $method];
    }

    public function dispatch(string $route): void
    {
        $route = $route === '' ? 'login' : $route;
        $target = $this->routes[$route] ?? null;

        if ($target === null) {
            http_response_code(404);
            echo '404 - Page not found';
            return;
        }

        $controllerClass = $target['controller'];
        if (!class_exists($controllerClass)) {
            throw new \RuntimeException("Controller {$controllerClass} not found");
        }

        /** @var \App\Core\Controller $controller */
        $controller = new $controllerClass();
        $method = $target['method'];
        $controller->{$method}();
    }
}
