<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/autoload.php';

use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');
