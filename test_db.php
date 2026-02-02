<?php

header('Content-Type: text/html; charset=utf-8');
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'crm_user');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASSWORD') ?: 'crm_password');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'crm_proftransfer');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";port=3306;dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("set names utf8mb4");
    echo "Connected successfully\n";
    $stmt = $pdo->query('SELECT 1');
    echo "Query OK\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>