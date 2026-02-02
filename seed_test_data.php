<?php
/**
 * Seed test data for CRM system
 *
 * Usage:
 *   php seed_test_data.php
 */

require_once __DIR__ . '/config.php';

echo "=== Seeding test data ===\n\n";

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();

    // 1. Create test company
    echo "Creating test company...\n";
    $stmt = $conn->prepare("
        INSERT INTO companies (name, inn, dispatcher_phone, dispatcher_name, parent_company_id, max_users, city, is_customer) 
        VALUES (?, ?, ?, ?, NULL, 50, 'Москва', 1) 
        ON DUPLICATE KEY UPDATE name=VALUES(name)
    ");
    $stmt->execute(['ProTransfer LLC', '123456789', '+79991234567', 'Анна Иванова']);
    $companyId = $conn->lastInsertId();
    if ($companyId == 0) {
        $stmt = $conn->query("SELECT id FROM companies WHERE name = 'ProTransfer LLC'");
        $companyId = $stmt->fetchColumn();
    }
    echo "  ✓ Company ID: $companyId\n";

    // 2. Create admin user if not exists
    echo "Creating admin user...\n";
    $stmt = $conn->prepare("
        INSERT INTO users (username, email, password, password_hash, full_name, role, is_active, company_id) 
        VALUES (?, ?, ?, ?, ?, ?, 1, ?) 
        ON DUPLICATE KEY UPDATE password=VALUES(password), password_hash=VALUES(password_hash)
    ");
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt->execute([
        'admin', 
        'admin@protransfer.ru', 
        $hashedPassword, 
        $hashedPassword, 
        'Главный администратор', 
        'admin',
        $companyId
    ]);
    $adminId = $conn->lastInsertId();
    if ($adminId == 0) {
        $stmt = $conn->query("SELECT id FROM users WHERE username = 'admin'");
        $adminId = $stmt->fetchColumn();
    }
    echo "  ✓ Admin user ID: $adminId\n";

    // 3. Create test drivers
    echo "Creating test drivers...\n";
    $drivers = [
        ['Иван', 'Петров', '+79991234567', 'А123АА77'],
        ['Сергей', 'Сидоров', '+79992345678', 'А456АА77'],
        ['Алексей', 'Иванов', '+79993456789', 'А789АА77'],
        ['Дмитрий', 'Федоров', '+79994567890', 'А999АА77'],
    ];

    $driverIds = [];
    foreach ($drivers as $driver) {
        $fullName = $driver[0] . ' ' . $driver[1];
        $stmt = $conn->prepare("
            INSERT INTO drivers (full_name, phone, license_number, rating, status, company_id) 
            VALUES (?, ?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE phone=VALUES(phone)
        ");
        $stmt->execute([$fullName, $driver[2], $driver[3], 4.5 + (rand(0, 10) / 20), 'free', $companyId]);
        
        $driverId = $conn->lastInsertId();
        if ($driverId == 0) {
            $stmt = $conn->prepare("SELECT id FROM drivers WHERE license_number = ?");
            $stmt->execute([$driver[3]]);
            $driverId = $stmt->fetchColumn();
        }
        $driverIds[] = $driverId;
        echo "  ✓ Driver: $fullName (ID: $driverId)\n";
    }

    // 4. Create test vehicles
    echo "Creating test vehicles...\n";
    $vehicles = [
        ['Toyota', 'Camry', 'А123ВВ77', 2022, 'active', 4],
        ['Toyota', 'Corolla', 'А456ВВ77', 2023, 'active', 4],
        ['Lada', 'Vesta', 'А789ВВ77', 2021, 'active', 5],
        ['Hyundai', 'Solaris', 'А999ВВ77', 2020, 'active', 4],
    ];

    $vehicleIds = [];
    foreach ($vehicles as $index => $vehicle) {
        $stmt = $conn->prepare("
            INSERT INTO vehicles (brand, model, license_plate, year, status, passenger_seats, company_id, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE model=VALUES(model)
        ");
        $stmt->execute([
            $vehicle[0], 
            $vehicle[1], 
            $vehicle[2], 
            $vehicle[3], 
            $vehicle[4], 
            $vehicle[5], 
            $companyId,
            $adminId
        ]);
        
        $vehicleId = $conn->lastInsertId();
        if ($vehicleId == 0) {
            $stmt = $conn->prepare("SELECT id FROM vehicles WHERE license_plate = ?");
            $stmt->execute([$vehicle[2]]);
            $vehicleId = $stmt->fetchColumn();
        }
        $vehicleIds[] = $vehicleId;
        echo "  ✓ Vehicle: {$vehicle[0]} {$vehicle[1]} {$vehicle[2]} (ID: $vehicleId)\n";
    }

    // 5. Create test applications
    echo "Creating test applications...\n";
    $applications = [
        [
            'Москва, Красная площадь', 
            'Москва, Казанский вокзал', 
            date('Y-m-d H:i:s', strtotime('+1 hour')),
            'Иван Смирнов', 
            '+79991111111', 
            $driverIds[0], 
            $vehicleIds[0], 
            'new'
        ],
        [
            'Москва, Аэропорт Шереметьево', 
            'Москва, Белорусский вокзал', 
            date('Y-m-d H:i:s', strtotime('+3 hours')),
            'Мария Петрова', 
            '+79992222222', 
            $driverIds[1], 
            $vehicleIds[1], 
            'in_progress'
        ],
        [
            'Москва, ТЦ Афимолл', 
            'Москва, ТЦ Европа', 
            date('Y-m-d H:i:s', strtotime('+2 hours')),
            'Петр Иванов', 
            '+79993333333', 
            $driverIds[2], 
            $vehicleIds[2], 
            'completed'
        ],
        [
            'Москва, Метро Арбатская', 
            'Москва, МЦД Беговая', 
            date('Y-m-d H:i:s', strtotime('+4 hours')),
            'Анна Сидорова', 
            '+79994444444', 
            $driverIds[3], 
            $vehicleIds[3], 
            'new'
        ],
        [
            'Москва, Парк Горького', 
            'Москва, ВДНХ', 
            date('Y-m-d H:i:s', strtotime('+5 hours')),
            'Сергей Федоров', 
            '+79995555555', 
            $driverIds[0], 
            $vehicleIds[1], 
            'new'
        ]
    ];

    $appNumbers = [];
    foreach ($applications as $app) {
        $appNumber = 'APP-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        $stmt = $conn->prepare("
            INSERT INTO applications (
                app_number, status, city, trip_date, customer_name, customer_phone, 
                point_a_city, point_a_address, point_b_city, point_b_address,
                driver_id, vehicle_id, executor_company_id, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $appNumber,
            $app[6], 
            'Москва', 
            $app[2], 
            $app[3], 
            $app[4],
            'Москва', 
            $app[0], 
            'Москва', 
            $app[1],
            $app[5], 
            $app[6], 
            $companyId,
            $adminId
        ]);
        
        $appId = $conn->lastInsertId();
        $appNumbers[] = $appNumber;
        echo "  ✓ Application: $appNumber - {$app[3]} (ID: $appId)\n";
    }

    // 6. Add some application passengers
    echo "Adding application passengers...\n";
    foreach ($appNumbers as $index => $appNumber) {
        $stmt = $conn->prepare("SELECT id FROM applications WHERE app_number = ?");
        $stmt->execute([$appNumber]);
        $appId = $stmt->fetchColumn();
        
        $stmt = $conn->prepare("
            INSERT INTO application_passengers (application_id, passenger_name, passenger_phone) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$appId, 'Пассажир ' . ($index + 1), '+7999' . rand(1000000, 9999999)]);
        echo "  ✓ Passenger added for $appNumber\n";
    }

    // 7. Add some activity log entries
    echo "Adding activity log entries...\n";
    $activities = [
        ['Создана заявка', 'application', 1],
        ['Назначен водитель', 'application', 2],
        ['Завершена поездка', 'application', 3],
        ['Создан водитель', 'driver', 1],
        ['Добавлен автомобиль', 'vehicle', 1],
    ];

    foreach ($activities as $activity) {
        $stmt = $conn->prepare("
            INSERT INTO activity_log (user_id, action, entity_type, entity_id, description) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$adminId, $activity[0], $activity[1], $activity[2], $activity[2]]);
        echo "  ✓ Activity logged: {$activity[0]}\n";
    }

    echo "\n=== Test data seeding completed! ===\n";
    echo "\nSummary:\n";
    echo "- Company: ProTransfer LLC (ID: $companyId)\n";
    echo "- Admin user: admin / admin123 (ID: $adminId)\n";
    echo "- Drivers: " . count($driverIds) . " created\n";
    echo "- Vehicles: " . count($vehicleIds) . " created\n";
    echo "- Applications: " . count($appNumbers) . " created\n";

} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}