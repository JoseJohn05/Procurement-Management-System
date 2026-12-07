<?php
declare(strict_types=1);

/**
 * Front controller. All requests go through index.php?route=...
 */
require __DIR__ . '/app/src/autoload.php';

use App\Core\App;

$config = require __DIR__ . '/app/config/config.php';
App::boot($config);

$router = App::router();
$router->get('login',        \App\Controllers\AuthController::class, 'login');
$router->get('login_post',   \App\Controllers\AuthController::class, 'loginPost');
$router->get('logout',       \App\Controllers\AuthController::class, 'logout');
$router->get('dashboard',    \App\Controllers\DashboardController::class, 'index');

$route = isset($_GET['route']) ? (string)$_GET['route'] : '';
$router->dispatch($route);
