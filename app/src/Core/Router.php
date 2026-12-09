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
            ErrorPage::render(404, 'The page you requested does not exist.');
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
