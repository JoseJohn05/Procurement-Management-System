<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=ruth_procurement;charset=utf8mb4', 'root', '', [
    PDO::ATTR_TIMEOUT => 5,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
echo 'OK: ' . $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn() . PHP_EOL;
