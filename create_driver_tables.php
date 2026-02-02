<?php
require_once __DIR__ . '/config.php';

echo "=== Создание таблиц для портала водителя ===\n\n";

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    echo "1. Создание таблицы driver_notifications...\n";
    $sql = "CREATE TABLE IF NOT EXISTS driver_notifications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        driver_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'info',
        is_read TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $conn->exec($sql);
    echo "   ✓ Таблица driver_notifications создана\n\n";
    
    echo "2. Проверка существования других таблиц...\n";
    
    // Проверяем все необходимые таблицы
    $tables = [
        'drivers' => 'Таблица drivers',
        'vehicles' => 'Таблица vehicles',
        'applications' => 'Таблица applications',
        'driver_documents' => 'Таблица driver_documents',
        'driver_alerts' => 'Таблица driver_alerts',
        'vehicle_maintenance' => 'Таблица vehicle_maintenance',
        'companies' => 'Таблица companies',
        'users' => 'Таблица users',
        'notifications' => 'Таблица notifications'
    ];
    
    foreach ($tables as $table => $description) {
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        if ($stmt->fetch()) {
            echo "   ✓ $description существует\n";
        } else {
            echo "   ❌ $description не найдена\n";
        }
    }
    
    echo "\n3. Проверка структуры основных таблиц...\n";
    
    // Проверяем ключевые поля
    $checks = [
        ['drivers', 'full_name', 'Поле full_name в таблице drivers'],
        ['drivers', 'driver_status', 'Поле driver_status в таблице drivers'],
        ['drivers', 'rating', 'Поле rating в таблице drivers'],
        ['vehicles', 'assigned_driver_id', 'Поле assigned_driver_id в таблице vehicles'],
        ['applications', 'driver_id', 'Поле driver_id в таблице applications'],
        ['applications', 'point_a_address', 'Поле point_a_address в таблице applications'],
        ['applications', 'point_b_address', 'Поле point_b_address в таблице applications']
    ];
    
    foreach ($checks as $check) {
        list($table, $field, $description) = $check;
        $stmt = $conn->prepare("SHOW COLUMNS FROM $table LIKE ?");
        $stmt->execute([$field]);
        if ($stmt->fetch()) {
            echo "   ✓ $description существует\n";
        } else {
            echo "   ❌ $description не найдено\n";
        }
    }
    
    echo "\n✅ Создание таблиц завершено!\n";
    
} catch (Exception $e) {
    echo "\n❌ Ошибка: " . $e->getMessage() . "\n";
    exit(1);
}
?>