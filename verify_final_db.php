<?php
/**
 * Final database verification script
 */

require_once __DIR__ . '/config.php';

echo "=== FINAL DATABASE VERIFICATION ===\n\n";

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();

    // Проверяем что все таблицы созданы
    echo "1. Проверка таблиц:\n";
    $tables = ['companies', 'users', 'drivers', 'vehicles', 'applications', 'application_passengers', 'activity_log'];
    
    $allTablesExist = true;
    foreach ($tables as $table) {
        $stmt = $conn->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->fetchColumn();
        if ($exists) {
            echo "  ✓ $table\n";
        } else {
            echo "  ✗ $table - НЕ НАЙДЕНА\n";
            $allTablesExist = false;
        }
    }

    if (!$allTablesExist) {
        echo "\n❌ Некоторые таблицы отсутствуют! Запустите create_all_tables.php\n";
        exit(1);
    }

    // Проверяем количество записей
    echo "\n2. Проверка данных:\n";
    $expectedCounts = [
        'companies' => 1,
        'users' => 1,
        'drivers' => 4,
        'vehicles' => 4,
        'applications' => 5,
        'application_passengers' => 5,
        'activity_log' => 5
    ];

    $dataOK = true;
    foreach ($expectedCounts as $table => $expected) {
        $stmt = $conn->query("SELECT COUNT(*) FROM $table");
        $actual = (int)$stmt->fetchColumn();
        
        if ($actual === $expected) {
            echo "  ✓ $table: $actual записей (ожидалось $expected)\n";
        } else {
            echo "  ✗ $table: $actual записей (ожидалось $expected)\n";
            $dataOK = false;
        }
    }

    // Проверяем администратора
    echo "\n3. Проверка администратора:\n";
    $stmt = $conn->prepare("SELECT username, email, full_name, role FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "  ✓ Логин: {$admin['username']}\n";
        echo "  ✓ Email: {$admin['email']}\n";
        echo "  ✓ Имя: {$admin['full_name']}\n";
        echo "  ✓ Роль: {$admin['role']}\n";
    } else {
        echo "  ✗ Администратор не найден!\n";
        $dataOK = false;
    }

    // Проверяем связи между таблицами
    echo "\n4. Проверка связей:\n";
    
    // Проверяем applications -> drivers
    $stmt = $conn->query("SELECT COUNT(*) FROM applications WHERE driver_id IS NOT NULL");
    $appsWithDrivers = (int)$stmt->fetchColumn();
    echo "  ✓ Заявок с назначенными водителями: $appsWithDrivers\n";

    // Проверяем applications -> vehicles
    $stmt = $conn->query("SELECT COUNT(*) FROM applications WHERE vehicle_id IS NOT NULL");
    $appsWithVehicles = (int)$stmt->fetchColumn();
    echo "  ✓ Заявок с назначенными автомобилями: $appsWithVehicles\n";

    // Проверяем vehicle photos таблицу
    $stmt = $conn->query("SHOW TABLES LIKE 'vehicle_photos'");
    if ($stmt->fetchColumn()) {
        echo "  ✓ Таблица vehicle_photos создана\n";
    }

    if ($dataOK && $allTablesExist) {
        echo "\n🎉 БАЗА ДАННЫХ ГОТОВА К РАБОТЕ!\n\n";
        echo "📋 ИНФОРМАЦИЯ ДЛЯ ВХОДА:\n";
        echo "URL: http://localhost:8080\n";
        echo "Логин: admin\n";
        echo "Пароль: admin123\n\n";
        
        echo "📊 СТАТИСТИКА:\n";
        echo "- Компаний: " . $expectedCounts['companies'] . "\n";
        echo "- Пользователей: " . $expectedCounts['users'] . "\n";
        echo "- Водителей: " . $expectedCounts['drivers'] . "\n";
        echo "- Автомобилей: " . $expectedCounts['vehicles'] . "\n";
        echo "- Заявок: " . $expectedCounts['applications'] . "\n";
        echo "- Пассажиров: " . $expectedCounts['application_passengers'] . "\n";
        echo "- Активностей: " . $expectedCounts['activity_log'] . "\n";
        
        echo "\n✅ СИСТЕМА ГОТОВА К ИСПОЛЬЗОВАНИЮ!\n";
    } else {
        echo "\n❌ ОБНАРУЖЕНЫ ПРОБЛЕМЫ!\n";
        echo "Проверьте логи выше для детальной информации.\n";
        exit(1);
    }

} catch (Exception $e) {
    echo "\n❌ ОШИБКА ПОДКЛЮЧЕНИЯ К БД: " . $e->getMessage() . "\n";
    echo "\nВозможные решения:\n";
    echo "1. Проверьте настройки подключения в config.php\n";
    echo "2. Убедитесь что MySQL запущен\n";
    echo "3. Проверьте что база данных создана\n";
    exit(1);
}