<?php
/**
 * Создание тестовых данных для водителя (driver@test.com)
 *
 * Создает/обновляет:
 * - пользователя (users)
 * - водителя (drivers)
 * - автомобиль (vehicles)
 * - 5 выполненных заявок (applications)
 */

require_once __DIR__ . '/config.php';

echo "=== CREATE TEST DRIVER DATA (PORTAL) ===\n\n";

const TEST_DRIVER_EMAIL = 'driver@test.com';
const TEST_DRIVER_PHONE = '+79991234567';
const TEST_DRIVER_PASSWORD = 'password123';
const TEST_DRIVER_FULL_NAME = 'Иван Иванов';
const TEST_DRIVER_STATUS = 'online';
const TEST_DRIVER_RATING = 4.8;

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();

    $pdo->beginTransaction();

    // ------------------------------------------------------------
    // 1) Ensure companies
    // ------------------------------------------------------------
    $ensureCompany = function (int $isCustomer, string $defaultName) use ($pdo): int {
        $stmt = $pdo->prepare('SELECT id FROM companies WHERE is_customer = ? ORDER BY id ASC LIMIT 1');
        $stmt->execute([$isCustomer]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int)$id;
        }

        $stmt = $pdo->prepare('INSERT INTO companies (name, is_customer, created_at) VALUES (?, ?, NOW())');
        $stmt->execute([$defaultName, $isCustomer]);

        return (int)$pdo->lastInsertId();
    };

    $executorCompanyId = $ensureCompany(0, 'ООО "Тест-Исполнитель"');
    $customerCompanyId = $ensureCompany(1, 'ООО "Тест-Клиент"');

    echo "✅ Executor company: {$executorCompanyId}\n";
    echo "✅ Customer company: {$customerCompanyId}\n\n";

    // ------------------------------------------------------------
    // 2) Upsert user
    // ------------------------------------------------------------
    $hashedPassword = password_hash(TEST_DRIVER_PASSWORD, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1');
    $stmt->execute([TEST_DRIVER_EMAIL, 'driver']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $stmt = $pdo->prepare(
            'UPDATE users SET username = ?, email = ?, phone = ?, full_name = ?, role = ?, company_id = ?, is_active = 1, password = ?, password_hash = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([
            'driver',
            TEST_DRIVER_EMAIL,
            TEST_DRIVER_PHONE,
            TEST_DRIVER_FULL_NAME,
            'driver',
            $executorCompanyId,
            $hashedPassword,
            $hashedPassword,
            $user['id']
        ]);

        $userId = (int)$user['id'];
        echo "✅ User updated (ID: {$userId})\n";
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, email, phone, full_name, role, company_id, is_active, password, password_hash, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, NOW())'
        );
        $stmt->execute([
            'driver',
            TEST_DRIVER_EMAIL,
            TEST_DRIVER_PHONE,
            TEST_DRIVER_FULL_NAME,
            'driver',
            $executorCompanyId,
            $hashedPassword,
            $hashedPassword
        ]);

        $userId = (int)$pdo->lastInsertId();
        echo "✅ User created (ID: {$userId})\n";
    }

    // ------------------------------------------------------------
    // 3) Upsert driver
    // ------------------------------------------------------------
    $stmt = $pdo->prepare('SELECT * FROM drivers WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);

    $orders = [
        [
            'app_number' => 'APP-DRV-001',
            'days_ago' => 5,
            'from' => 'Метро Красные Ворота',
            'to' => 'Парк Горького',
            'cost' => 850,
        ],
        [
            'app_number' => 'APP-DRV-002',
            'days_ago' => 4,
            'from' => 'ул. Тверская, 15',
            'to' => 'аэропорт Домодедово',
            'cost' => 1500,
        ],
        [
            'app_number' => 'APP-DRV-003',
            'days_ago' => 3,
            'from' => 'Станция метро Арбатская',
            'to' => 'ТЦ Афимолл',
            // Для демонстрационных данных делаем итоговую сумму ~5900 ₽
            'cost' => 1650,
        ],
        [
            'app_number' => 'APP-DRV-004',
            'days_ago' => 2,
            'from' => 'Офис на ул. Новый Арбат',
            'to' => 'отель Metropol',
            'cost' => 700,
        ],
        [
            'app_number' => 'APP-DRV-005',
            'days_ago' => 1,
            'from' => 'Жилой комплекс на Садовом кольце',
            'to' => 'МДЦ',
            'cost' => 1200,
        ],
    ];

    $totalIncome = array_sum(array_map(static fn(array $o) => (float)$o['cost'], $orders));
    $completedCount = count($orders);
    $lastTripDate = date('Y-m-d H:i:s', strtotime('-1 day 10:00:00'));

    if ($driver) {
        $stmt = $pdo->prepare(
            "UPDATE drivers SET company_id = ?, full_name = ?, phone = ?, email = ?, status = 'active', driver_status = ?, rating = ?, completed_applications = ?, last_trip_date = ?, total_income = ?, avg_client_rating = ?, updated_at = NOW() WHERE id = ?"
        );
        $stmt->execute([
            $executorCompanyId,
            TEST_DRIVER_FULL_NAME,
            TEST_DRIVER_PHONE,
            TEST_DRIVER_EMAIL,
            TEST_DRIVER_STATUS,
            TEST_DRIVER_RATING,
            $completedCount,
            $lastTripDate,
            $totalIncome,
            TEST_DRIVER_RATING,
            $driver['id']
        ]);

        $driverId = (int)$driver['id'];
        echo "✅ Driver updated (ID: {$driverId})\n";
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO drivers (user_id, company_id, full_name, phone, email, status, driver_status, rating, completed_applications, last_trip_date, total_income, avg_client_rating, created_at) VALUES (?, ?, ?, ?, ?, 'active', ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $userId,
            $executorCompanyId,
            TEST_DRIVER_FULL_NAME,
            TEST_DRIVER_PHONE,
            TEST_DRIVER_EMAIL,
            TEST_DRIVER_STATUS,
            TEST_DRIVER_RATING,
            $completedCount,
            $lastTripDate,
            $totalIncome,
            TEST_DRIVER_RATING,
        ]);

        $driverId = (int)$pdo->lastInsertId();
        echo "✅ Driver created (ID: {$driverId})\n";
    }

    // ------------------------------------------------------------
    // 4) Upsert vehicle
    // ------------------------------------------------------------
    $stmt = $pdo->prepare('SELECT * FROM vehicles WHERE assigned_driver_id = ? OR current_driver_id = ? ORDER BY created_at DESC LIMIT 1');
    $stmt->execute([$driverId, $driverId]);
    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

    $vehicleData = [
        'brand' => 'Toyota',
        'model' => 'Camry',
        'year' => 2022,
        'plate' => 'АВ123СВ',
        'color' => 'Чёрный',
        'status' => 'available',
    ];

    if ($vehicle) {
        $stmt = $pdo->prepare(
            'UPDATE vehicles SET company_id = ?, brand = ?, model = ?, year = ?, plate = ?, color = ?, status = ?, assigned_driver_id = ?, current_driver_id = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([
            $executorCompanyId,
            $vehicleData['brand'],
            $vehicleData['model'],
            $vehicleData['year'],
            $vehicleData['plate'],
            $vehicleData['color'],
            $vehicleData['status'],
            $driverId,
            $driverId,
            $vehicle['id']
        ]);

        $vehicleId = (int)$vehicle['id'];
        echo "✅ Vehicle updated (ID: {$vehicleId})\n";
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO vehicles (company_id, brand, model, year, plate, color, status, assigned_driver_id, current_driver_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $executorCompanyId,
            $vehicleData['brand'],
            $vehicleData['model'],
            $vehicleData['year'],
            $vehicleData['plate'],
            $vehicleData['color'],
            $vehicleData['status'],
            $driverId,
            $driverId,
        ]);

        $vehicleId = (int)$pdo->lastInsertId();
        echo "✅ Vehicle created (ID: {$vehicleId})\n";
    }

    // ------------------------------------------------------------
    // 5) Applications: delete and recreate
    // ------------------------------------------------------------
    $appNumbers = array_map(static fn(array $o) => $o['app_number'], $orders);
    $placeholders = implode(',', array_fill(0, count($appNumbers), '?'));

    $stmt = $pdo->prepare("DELETE FROM applications WHERE app_number IN ($placeholders)");
    $stmt->execute($appNumbers);

    $createdApps = 0;
    foreach ($orders as $order) {
        $tripDate = date('Y-m-d H:i:s', strtotime('-' . (int)$order['days_ago'] . ' day 10:00:00'));

        $stmt = $pdo->prepare(
            'INSERT INTO applications (app_number, executor_company_id, customer_company_id, driver_id, vehicle_id, trip_date, status, city, point_a_city, point_a_address, point_b_city, point_b_address, customer_name, customer_phone, customer_cost, executor_cost, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $order['app_number'],
            $executorCompanyId,
            $customerCompanyId,
            $driverId,
            $vehicleId,
            $tripDate,
            'completed',
            'Москва',
            $order['from'],
            $order['from'],
            $order['to'],
            $order['to'],
            'Клиент',
            '+79990000000',
            $order['cost'],
            $order['cost'],
        ]);
        $createdApps++;
    }

    // Обновляем агрегаты по водителю под созданные заявки
    $stmt = $pdo->prepare("UPDATE drivers SET completed_applications = ?, total_income = ?, last_trip_date = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$completedCount, $totalIncome, $lastTripDate, $driverId]);

    $pdo->commit();

    echo "\n✅ Test driver data is ready!\n\n";
    echo "=== CREDENTIALS ===\n";
    echo "Email:    " . TEST_DRIVER_EMAIL . "\n";
    echo "Phone:    " . TEST_DRIVER_PHONE . "\n";
    echo "Password: " . TEST_DRIVER_PASSWORD . "\n\n";

    echo "=== DATA SUMMARY ===\n";
    echo "Driver:   " . TEST_DRIVER_FULL_NAME . " (ID: {$driverId})\n";
    echo "Vehicle:  {$vehicleData['brand']} {$vehicleData['model']} {$vehicleData['plate']} (ID: {$vehicleId})\n";
    echo "Orders:   {$createdApps} completed\n";
    echo "Income:   {$totalIncome} ₽\n\n";

    echo "Open: http://localhost:8080/login.php\n";
    echo "Then: http://localhost:8080/driver-portal/\n";

} catch (Exception $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
