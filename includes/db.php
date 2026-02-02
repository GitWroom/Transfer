<?php
header('Content-Type: text/html; charset=utf-8');

// Подключение к базе данных
require_once __DIR__ . '/../config.php';

// Для обратной совместимости: глобальная $pdo для кода, который её использует напрямую
global $pdo;
if (!isset($pdo)) {
    $database = Database::getInstance();
    $pdo = $database->getConnection();
}
?>
