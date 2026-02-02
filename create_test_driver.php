<?php
/**
 * Создание тестового водителя для проверки driver portal
 */

require_once __DIR__ . '/config.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Проверим, есть ли уже тестовый водитель
    $stmt = $db->prepare('SELECT u.id, u.email, d.full_name FROM users u LEFT JOIN drivers d ON u.id = d.user_id WHERE u.role = ?');
    $stmt->execute(['driver']);
    $existingDrivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($existingDrivers) > 0) {
        echo "✅ Найдено " . count($existingDrivers) . " водителей в системе:" . PHP_EOL;
        foreach ($existingDrivers as $driver) {
            echo "   - ID: {$driver['id']}, Email: {$driver['email']}, Имя: {$driver['full_name']}" . PHP_EOL;
        }
        exit;
    }
    
    // Создадим тестового водителя
    $db->beginTransaction();
    
    // Создаем пользователя
    $stmt = $db->prepare('INSERT INTO users (email, password_hash, role, company_id, created_at) VALUES (?, ?, ?, ?, NOW())');
    $email = 'driver@test.ru';
    $passwordHash = password_hash('driver123', PASSWORD_DEFAULT);
    $companyId = 1; // Предполагаем, что есть компания с ID 1
    
    $stmt->execute([$email, $passwordHash, 'driver', $companyId]);
    $userId = $db->lastInsertId();
    
    // Создаем водителя
    $stmt = $db->prepare('INSERT INTO drivers (user_id, full_name, phone, rating, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$userId, 'Тестовый Водитель', '+7-999-123-45-67', 4.8, 'active']);
    $driverId = $db->lastInsertId();
    
    // Создаем немного тестовых заявок для водителя
    $applications = [
        [
            'app_number' => 'DRV-' . date('Y') . '-001',
            'customer_name' => 'Иван Петров',
            'customer_phone' => '+7-999-111-22-33',
            'point_a_city' => 'Москва',
            'point_a_address' => 'ул. Тверская, д. 1',
            'point_b_city' => 'Москва',
            'point_b_address' => 'ул. Арбат, д. 15',
            'trip_date' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'customer_cost' => 1500,
            'status' => 'new',
            'driver_id' => $driverId,
            'executor_company_id' => $companyId,
            'customer_company_id' => $companyId
        ],
        [
            'app_number' => 'DRV-' . date('Y') . '-002',
            'customer_name' => 'Мария Сидорова',
            'customer_phone' => '+7-999-444-55-66',
            'point_a_city' => 'Москва',
            'point_a_address' => 'пр-т Мира, д. 25',
            'point_b_city' => 'Химки',
            'point_b_address' => 'ул. Ленинградская, д. 10',
            'trip_date' => date('Y-m-d H:i:s', strtotime('+2 days')),
            'customer_cost' => 2200,
            'status' => 'in_progress',
            'driver_id' => $driverId,
            'executor_company_id' => $companyId,
            'customer_company_id' => $companyId
        ]
    ];
    
    foreach ($applications as $app) {
        $stmt = $db->prepare('INSERT INTO applications (
            app_number, customer_name, customer_phone, 
            point_a_city, point_a_address, point_b_city, point_b_address,
            trip_date, customer_cost, status, driver_id, 
            executor_company_id, customer_company_id, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        
        $stmt->execute([
            $app['app_number'], $app['customer_name'], $app['customer_phone'],
            $app['point_a_city'], $app['point_a_address'], $app['point_b_city'], $app['point_b_address'],
            $app['trip_date'], $app['customer_cost'], $app['status'], $app['driver_id'],
            $app['executor_company_id'], $app['customer_company_id']
        ]);
    }
    
    $db->commit();
    
    echo "✅ Тестовый водитель успешно создан!" . PHP_EOL;
    echo "📧 Email: driver@test.ru" . PHP_EOL;
    echo "🔑 Пароль: driver123" . PHP_EOL;
    echo "👤 Имя: Тестовый Водитель" . PHP_EOL;
    echo "🎯 Создано тестовых заявок: " . count($applications) . PHP_EOL;
    echo "" . PHP_EOL;
    echo "Для проверки driver portal:" . PHP_EOL;
    echo "1. Зайдите на /login.php" . PHP_EOL;
    echo "2. Авторизуйтесь с данными выше" . PHP_EOL;
    echo "3. Перейдите на /driver-portal/" . PHP_EOL;
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo "❌ Ошибка создания тестового водителя: " . $e->getMessage() . PHP_EOL;
}
?>