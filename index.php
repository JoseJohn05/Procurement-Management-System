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
$router->get('bootstrap',         \App\Controllers\BootstrapController::class, 'index');
$router->get('bootstrap_post',    \App\Controllers\BootstrapController::class, 'post');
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
$router->get('budget_verify_post',   \App\Controllers\RequestController::class, 'budgetVerifyPost');
$router->get('materials_verify_post',\App\Controllers\RequestController::class, 'materialsVerifyPost');
$router->get('approval_waive_post', \App\Controllers\RequestController::class, 'waivePost');
$router->get('tenders',            \App\Controllers\TenderController::class, 'index');
$router->get('tender_create',      \App\Controllers\TenderController::class, 'create');
$router->get('tender_store',       \App\Controllers\TenderController::class, 'store');
$router->get('tender_view',        \App\Controllers\TenderController::class, 'show');
$router->get('tender_publish_post',\App\Controllers\TenderController::class, 'publishPost');
$router->get('tender_bid_post',    \App\Controllers\TenderController::class, 'bidPost');
$router->get('tender_close_post',  \App\Controllers\TenderController::class, 'closePost');
$router->get('evaluations',        \App\Controllers\EvaluationController::class, 'index');
$router->get('evaluation_run_post',\App\Controllers\EvaluationController::class, 'runPost');
$router->get('evaluation_show',    \App\Controllers\EvaluationController::class, 'show');
$router->get('evaluation_award_post',\App\Controllers\EvaluationController::class, 'awardPost');
$router->get('orders',             \App\Controllers\OrderController::class, 'index');
$router->get('order_view',         \App\Controllers\OrderController::class, 'show');
$router->get('order_deliver_post', \App\Controllers\OrderController::class, 'deliverPost');
$router->get('reports',            \App\Controllers\ReportController::class, 'index');
$router->get('report_download',    \App\Controllers\ReportController::class, 'download');
$router->get('notifications',      \App\Controllers\NotificationController::class, 'index');
$router->get('notification_mark_read_post', \App\Controllers\NotificationController::class, 'markReadPost');
$router->get('notification_mark_all_post',  \App\Controllers\NotificationController::class, 'markAllPost');
$router->get('budgets',            \App\Controllers\BudgetController::class, 'index');
$router->get('budget_create',      \App\Controllers\BudgetController::class, 'create');
$router->get('budget_store',       \App\Controllers\BudgetController::class, 'store');
$router->get('budget_edit',        \App\Controllers\BudgetController::class, 'edit');
$router->get('budget_update_post', \App\Controllers\BudgetController::class, 'updatePost');
$router->get('budget_close_post',  \App\Controllers\BudgetController::class, 'closePost');
$router->get('users',             \App\Controllers\UserController::class, 'index');
$router->get('user_create',       \App\Controllers\UserController::class, 'create');
$router->get('user_store',        \App\Controllers\UserController::class, 'store');
$router->get('user_edit',         \App\Controllers\UserController::class, 'edit');
$router->get('user_update_post',  \App\Controllers\UserController::class, 'updatePost');
$router->get('user_reset_post',   \App\Controllers\UserController::class, 'resetPasswordPost');
$router->get('password_change',   \App\Controllers\UserController::class, 'changePassword');
$router->get('password_change_post', \App\Controllers\UserController::class, 'changePasswordPost');
$router->get('audit',             \App\Controllers\AuditController::class, 'index');
$router->get('user_setup_link_post', \App\Controllers\UserController::class, 'setupLinkPost');
$router->get('account_setup',     \App\Controllers\UserController::class, 'accountSetup');
$router->get('account_setup_post',\App\Controllers\UserController::class, 'accountSetupPost');
$router->get('organisation',       \App\Controllers\OrgController::class, 'index');
$router->get('admin',              \App\Controllers\AdminController::class, 'index');
$router->get('admin_user_store',   \App\Controllers\AdminController::class, 'userStore');
$router->get('mail_test',          \App\Controllers\AdminController::class, 'mailTest');
$router->get('mail_test_post',     \App\Controllers\AdminController::class, 'mailTestPost');
$router->get('roles',             \App\Controllers\RoleController::class, 'index');
$router->get('role_edit',         \App\Controllers\RoleController::class, 'edit');
$router->get('role_update_post',  \App\Controllers\RoleController::class, 'updatePost');
$router->get('profile',             \App\Controllers\UserController::class, 'profile');
$router->get('profile_update_post', \App\Controllers\UserController::class, 'updateProfilePost');
$router->get('profile_picture',     \App\Controllers\UserController::class, 'avatar');
$router->get('profile_picture_remove_post', \App\Controllers\UserController::class, 'removePicturePost');
$router->get('invoices',            \App\Controllers\InvoiceController::class, 'index');
$router->get('invoice_submit_post', \App\Controllers\InvoiceController::class, 'submitPost');
$router->get('invoice_verify_post', \App\Controllers\InvoiceController::class, 'verifyPost');
$router->get('invoice_file',        \App\Controllers\InvoiceController::class, 'file');
$router->get('projects',            \App\Controllers\ProjectController::class, 'index');
$router->get('project_create',      \App\Controllers\ProjectController::class, 'create');
$router->get('project_store',       \App\Controllers\ProjectController::class, 'store');

$route = isset($_GET['route']) ? (string)$_GET['route'] : '';
$router->dispatch($route);
