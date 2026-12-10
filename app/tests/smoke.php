<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/autoload.php';

use App\Core\App;

App::boot(require dirname(__DIR__) . '/config/config.php');

$db = App::db();
foreach (['roles','permissions','users','suppliers','budgets','evaluation_criteria'] as $t) {
    echo str_pad($t, 22) . $db->query("SELECT COUNT(*) FROM {$t}")->fetchColumn() . PHP_EOL;
}

echo PHP_EOL . 'Login test: ';
var_dump(App::auth()->attempt('officer@built-environs.mw', 'Officer@123'));
echo 'Role: ' . App::auth()->role() . PHP_EOL;
echo 'Permissions: ' . implode(', ', App::auth()->user()['permissions']) . PHP_EOL;
