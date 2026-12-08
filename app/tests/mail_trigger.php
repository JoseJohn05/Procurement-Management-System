<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';
use App\Core\App;
use App\Services\NotificationService;

App::boot(require dirname(__DIR__) . '/config/config.php');
NotificationService::notify(1, 'test_email', 'Test notification', 'This is a test email from the procurement system.');
echo "Notification triggered\n";
