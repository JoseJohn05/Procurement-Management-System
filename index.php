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
$router->get('dashboard',           \App\Controllers\DashboardController::class, 'index');
$router->get('supplier_register',   \App\Controllers\SupplierController::class, 'register');
$router->get('supplier_register_post', \App\Controllers\SupplierController::class, 'registerPost');
$router->get('supplier_registered', \App\Controllers\SupplierController::class, 'registered');
$router->get('suppliers',           \App\Controllers\SupplierController::class, 'index');
$router->get('supplier_view',       \App\Controllers\SupplierController::class, 'show');
$router->get('supplier_verify_post',\App\Controllers\SupplierController::class, 'verifyPost');
$router->get('requests',            \App\Controllers\RequestController::class, 'index');
$router->get('request_create',      \App\Controllers\RequestController::class, 'create');
$router->get('request_store',       \App\Controllers\RequestController::class, 'store');
$router->get('request_view',        \App\Controllers\RequestController::class, 'show');
$router->get('request_decision_post', \App\Controllers\RequestController::class, 'decisionPost');
$router->get('request_escalate_post', \App\Controllers\RequestController::class, 'escalatePost');

$route = isset($_GET['route']) ? (string)$_GET['route'] : '';
$router->dispatch($route);
