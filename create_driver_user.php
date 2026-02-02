<?php
/**
 * Create test driver user for driver portal access
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/plain; charset=utf-8');

echo "=== СОЗДАНИЕ ТЕСТОВОГО ВОДИТЕЛЯ ===\n\n";

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();

    // 1. Check if executor company exists
    echo "1. Проверка компании-исполнителя...\n";
    $stmt = $pdo->prepare("SELECT id FROM companies WHERE is_customer = 0 LIMIT 1");
    $stmt->execute();
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$company) {
        echo "   ⚠️ Компания-исполнитель не найдена, создаём базовую компанию...\n";
        $stmt = $pdo->prepare("INSERT INTO companies (name, is_customer, city, created_at) VALUES (?, 0, ?, NOW())");
        $stmt->execute(['ООО "ПрофТрансфер"', 'Москва']);
        $companyId = $pdo->lastInsertId();
        echo "   ✓ Создана компания (ID: {$companyId})\n\n";
    } else {
        $companyId = $company['id'];
        echo "   ✓ Компания найдена (ID: {$companyId})\n\n";
    }

    // 2. Delete existing driver test user
    echo "2. Очистка существующих тестовых данных...\n";
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['driver@test.com']);
    $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingUser) {
        $userId = $existingUser['id'];
        
        // Get driver record
        $stmt = $pdo->prepare("SELECT id FROM drivers WHERE user_id = ?");
        $stmt->execute([$userId]);
        $driver = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($driver) {
            $driverId = $driver['id'];
            
            // Clean up related records
            $pdo->prepare("DELETE FROM applications WHERE driver_id = ?")->execute([$driverId]);
            $pdo->prepare("DELETE FROM driver_documents WHERE driver_id = ?")->execute([$driverId]);
            $pdo->prepare("DELETE FROM driver_alerts WHERE driver_id = ?")->execute([$driverId]);
            
            // Check if driver_notifications table exists
            $stmt = $pdo->prepare("SHOW TABLES LIKE 'driver_notifications'");
            $stmt->execute();
            if ($stmt->fetchColumn()) {
                $pdo->prepare("DELETE FROM driver_notifications WHERE driver_id = ?")->execute([$driverId]);
            }
            
            // Delete vehicles assigned to driver
            $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE assigned_driver_id = ?");
            $stmt->execute([$driverId]);
            $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($vehicles as $vehicle) {
                $pdo->prepare("DELETE FROM vehicle_maintenance WHERE vehicle_id = ?")->execute([$vehicle['id']]);
                $pdo->prepare("DELETE FROM vehicles WHERE id = ?")->execute([$vehicle['id']]);
            }
            
            $pdo->prepare("DELETE FROM drivers WHERE id = ?")->execute([$driverId]);
        }
        
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
        echo "   ✓ Существующие данные удалены\n\n";
    } else {
        echo "   ✓ Существующих данных не найдено\n\n";
    }

    // 3. Create user account
    echo "3. Создание учётной записи пользователя...\n";
    $hashedPassword = password_hash('driver123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (email, username, password, password_hash, role, phone, company_id, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())");
    $stmt->execute([
        'driver@test.com',
        'driver_test',
        $hashedPassword,
        $hashedPassword,
        'driver',
        '+79991234567',
        $companyId
    ]);
    $userId = $pdo->lastInsertId();
    echo "   ✓ Пользователь создан (ID: {$userId})\n";
    echo "     Email: driver@test.com\n";
    echo "     Username: driver_test\n";
    echo "     Password: driver123\n\n";

    // 4. Create driver record
    echo "4. Создание записи водителя...\n";
    $stmt = $pdo->prepare("INSERT INTO drivers (user_id, full_name, phone, license_number, license_expiry_date, driver_status, rating, experience_years, status, company_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([
        $userId,
        'Иван Петров (Тест)',
        '+79991234567',
        '7710 123456',
        '2026-12-31',
        'active',
        4.8,
        5,
        'available',
        $companyId
    ]);
    $driverId = $pdo->lastInsertId();
    echo "   ✓ Водитель создан (ID: {$driverId})\n";
    echo "     ФИО: Иван Петров (Тест)\n";
    echo "     Телефон: +79991234567\n\n";

    // 5. Create vehicle
    echo "5. Создание автомобиля...\n";
    $stmt = $pdo->prepare("INSERT INTO vehicles (company_id, brand, model, year, license_plate, color, status, mileage, insurance_expiry, assigned_driver_id, passenger_seats, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([
        $companyId,
        'Toyota',
        'Camry',
        2021,
        'A777BC777',
        'Серебристый',
        'active',
        45000,
        '2025-06-30',
        $driverId,
        4
    ]);
    $vehicleId = $pdo->lastInsertId();
    echo "   ✓ Автомобиль создан (ID: {$vehicleId})\n";
    echo "     Модель: Toyota Camry 2021\n";
    echo "     Номер: A777BC777\n\n";

    // 6. Create customer company if needed
    echo "6. Проверка компании-клиента...\n";
    $stmt = $pdo->prepare("SELECT id FROM companies WHERE is_customer = 1 LIMIT 1");
    $stmt->execute();
    $customerCompany = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$customerCompany) {
        echo "   ⚠️ Компания-клиент не найдена, создаём...\n";
        $stmt = $pdo->prepare("INSERT INTO companies (name, is_customer, city, created_at) VALUES (?, 1, ?, NOW())");
        $stmt->execute(['ООО "ТехноЛогистик"', 'Москва']);
        $customerCompanyId = $pdo->lastInsertId();
        echo "   ✓ Создана компания-клиент (ID: {$customerCompanyId})\n\n";
    } else {
        $customerCompanyId = $customerCompany['id'];
        echo "   ✓ Компания-клиент найдена (ID: {$customerCompanyId})\n\n";
    }

    // 7. Create sample applications
    echo "7. Создание тестовых заявок...\n";
    $applications = [
        [
            'app_number' => 'APP-TEST-001',
            'status' => 'new',
            'trip_date' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'customer_cost' => 2500,
            'point_a_city' => 'Москва',
            'point_a_address' => 'ул. Тверская, 10',
            'point_b_city' => 'Москва',
            'point_b_address' => 'Аэропорт Шереметьево'
        ],
        [
            'app_number' => 'APP-TEST-002',
            'status' => 'in_progress',
            'trip_date' => date('Y-m-d H:i:s'),
            'customer_cost' => 1800,
            'point_a_city' => 'Москва',
            'point_a_address' => 'ул. Арбат, 25',
            'point_b_city' => 'Москва',
            'point_b_address' => 'ул. Пушкина, 5'
        ],
        [
            'app_number' => 'APP-TEST-003',
            'status' => 'completed',
            'trip_date' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'customer_cost' => 3200,
            'point_a_city' => 'Москва',
            'point_a_address' => 'Садовое кольцо',
            'point_b_city' => 'Москва',
            'point_b_address' => 'Кузнецкий мост'
        ]
    ];

    $createdApps = 0;
    foreach ($applications as $app) {
        $stmt = $pdo->prepare("INSERT INTO applications (app_number, executor_company_id, customer_company_id, driver_id, vehicle_id, trip_date, status, customer_cost, point_a_city, point_a_address, point_b_city, point_b_address, customer_name, customer_phone, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $app['app_number'],
            $companyId,
            $customerCompanyId,
            $driverId,
            $vehicleId,
            $app['trip_date'],
            $app['status'],
            $app['customer_cost'],
            $app['point_a_city'],
            $app['point_a_address'],
            $app['point_b_city'],
            $app['point_b_address'],
            'Тестовый клиент',
            '+79001234567'
        ]);
        $createdApps++;
        echo "   ✓ Создана заявка: {$app['app_number']} ({$app['status']})\n";
    }
    echo "   Всего заявок: {$createdApps}\n\n";

    echo "🎉 ТЕСТОВЫЙ ВОДИТЕЛЬ УСПЕШНО СОЗДАН!\n\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "📋 ДАННЫЕ ДЛЯ ВХОДА:\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Email:    driver@test.com\n";
    echo "Username: driver_test\n";
    echo "Password: driver123\n";
    echo "Роль:     driver\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    echo "📍 Перейдите на:\n";
    echo "   http://localhost:8080/login.php\n\n";
    echo "🔐 Войдите с указанными данными\n";
    echo "🚗 После входа перейдите на:\n";
    echo "   http://localhost:8080/driver-portal/\n\n";

} catch (Exception $e) {
    echo "\n❌ ОШИБКА:\n";
    echo "Сообщение: " . $e->getMessage() . "\n";
    echo "Файл: " . $e->getFile() . "\n";
    echo "Строка: " . $e->getLine() . "\n\n";
}
