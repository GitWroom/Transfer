<?php
/**
 * Initialize system with test data for development/testing
 * This script creates companies, users, drivers, vehicles, and applications
 */

require_once __DIR__ . '/config.php';

echo "=== SYSTEM DATA INITIALIZATION ===\n\n";

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();

    // ============================================
    // 1. CREATE COMPANIES
    // ============================================
    echo "1. Creating companies...\n";

    // Executor company (transport provider)
    $executorCompany = [
        'name' => 'ООО "ПрофТрансфер"',
        'inn' => '7701234567890',
        'dispatcher_phone' => '+7 (495) 123-45-67',
        'dispatcher_name' => 'Иванов Иван',
        'city' => 'Москва',
        'is_customer' => 0
    ];

    // Check if executor company already exists
    $stmt = $pdo->prepare("SELECT id FROM companies WHERE name = ?");
    $stmt->execute([$executorCompany['name']]);
    $existingExecutor = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingExecutor) {
        $executorCompanyId = $existingExecutor['id'];
        echo "   - Executor company already exists (ID: {$executorCompanyId})\n";
    } else {
        $stmt = $pdo->prepare("INSERT INTO companies (name, inn, dispatcher_phone, dispatcher_name, city, is_customer) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $executorCompany['name'],
            $executorCompany['inn'],
            $executorCompany['dispatcher_phone'],
            $executorCompany['dispatcher_name'],
            $executorCompany['city'],
            $executorCompany['is_customer']
        ]);
        $executorCompanyId = $pdo->lastInsertId();
        echo "   - Created executor company (ID: {$executorCompanyId}): " . $executorCompany['name'] . "\n";
    }

    // Customer company
    $customerCompany = [
        'name' => 'ООО "ТехноЛогистик"',
        'inn' => '7709876543210',
        'dispatcher_phone' => '+7 (495) 987-65-43',
        'dispatcher_name' => 'Петров Петр',
        'city' => 'Москва',
        'is_customer' => 1
    ];

    $stmt = $pdo->prepare("SELECT id FROM companies WHERE name = ?");
    $stmt->execute([$customerCompany['name']]);
    $existingCustomer = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingCustomer) {
        $customerCompanyId = $existingCustomer['id'];
        echo "   - Customer company already exists (ID: {$customerCompanyId})\n";
    } else {
        $stmt = $pdo->prepare("INSERT INTO companies (name, inn, dispatcher_phone, dispatcher_name, city, is_customer) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $customerCompany['name'],
            $customerCompany['inn'],
            $customerCompany['dispatcher_phone'],
            $customerCompany['dispatcher_name'],
            $customerCompany['city'],
            $customerCompany['is_customer']
        ]);
        $customerCompanyId = $pdo->lastInsertId();
        echo "   - Created customer company (ID: {$customerCompanyId}): " . $customerCompany['name'] . "\n";
    }

    echo "\n";

    // ============================================
    // 2. CREATE MANAGER USER
    // ============================================
    echo "2. Creating manager user...\n";

    $managerUsername = 'manager';
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$managerUsername]);
    $existingManager = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingManager) {
        $managerId = $existingManager['id'];
        echo "   - Manager already exists (ID: {$managerId})\n";
    } else {
        $hashedPassword = password_hash('manager123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, password_hash, full_name, role, company_id, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([
            'manager',
            'manager@proftransfer.ru',
            $hashedPassword,
            $hashedPassword,
            'Менеджер Иванов Иван',
            'manager',
            $executorCompanyId
        ]);
        $managerId = $pdo->lastInsertId();
        echo "   - Created manager user (ID: {$managerId})\n";
        echo "     Username: manager, Password: manager123\n";
    }

    echo "\n";

    // ============================================
    // 3. CREATE DRIVERS
    // ============================================
    echo "3. Creating drivers...\n";

    $driversData = [
        ['full_name' => 'Сидоров Алексей Петрович', 'phone' => '+7 (916) 111-22-33', 'license_number' => '77 AB 123456'],
        ['full_name' => 'Козлов Дмитрий Сергеевич', 'phone' => '+7 (916) 222-33-44', 'license_number' => '77 AB 654321'],
        ['full_name' => 'Морозов Николай Владимирович', 'phone' => '+7 (916) 333-44-55', 'license_number' => '77 AB 789012']
    ];

    $driversCreated = 0;
    foreach ($driversData as $driverData) {
        $stmt = $pdo->prepare("SELECT id FROM drivers WHERE full_name = ?");
        $stmt->execute([$driverData['full_name']]);
        $existingDriver = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingDriver) {
            echo "   - Driver already exists: " . $driverData['full_name'] . "\n";
        } else {
            $stmt = $pdo->prepare("INSERT INTO drivers (full_name, phone, license_number, rating, status, company_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $driverData['full_name'],
                $driverData['phone'],
                $driverData['license_number'],
                5.0,
                'available',
                $executorCompanyId
            ]);
            $driversCreated++;
            echo "   - Created driver: " . $driverData['full_name'] . "\n";
        }
    }
    echo "   Total drivers created: {$driversCreated}\n\n";

    // ============================================
    // 4. CREATE VEHICLES
    // ============================================
    echo "4. Creating vehicles...\n";

    $vehiclesData = [
        ['brand' => 'Mercedes-Benz', 'model' => 'E-Class', 'license_plate' => 'А123БВ777', 'passenger_seats' => 4, 'year' => 2021],
        ['brand' => 'Mercedes-Benz', 'model' => 'V-Class', 'license_plate' => 'А456БВ777', 'passenger_seats' => 7, 'year' => 2022],
        ['brand' => 'Toyota', 'model' => 'Alphard', 'license_plate' => 'А789БВ777', 'passenger_seats' => 6, 'year' => 2020]
    ];

    $vehiclesCreated = 0;
    foreach ($vehiclesData as $vehicleData) {
        $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE license_plate = ?");
        $stmt->execute([$vehicleData['license_plate']]);
        $existingVehicle = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingVehicle) {
            echo "   - Vehicle already exists: " . $vehicleData['brand'] . ' ' . $vehicleData['model'] . "\n";
        } else {
            $stmt = $pdo->prepare("INSERT INTO vehicles (company_id, brand, model, license_plate, year, passenger_seats, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $executorCompanyId,
                $vehicleData['brand'],
                $vehicleData['model'],
                $vehicleData['license_plate'],
                $vehicleData['year'],
                $vehicleData['passenger_seats'],
                'available',
                1 // admin user
            ]);
            $vehiclesCreated++;
            echo "   - Created vehicle: " . $vehicleData['brand'] . ' ' . $vehicleData['model'] . " (" . $vehicleData['license_plate'] . ")\n";
        }
    }
    echo "   Total vehicles created: {$vehiclesCreated}\n\n";

    // Get drivers and vehicles IDs for applications
    $drivers = $pdo->query("SELECT id, full_name FROM drivers LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    $vehicles = $pdo->query("SELECT id, brand, model, license_plate FROM vehicles LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

    // ============================================
    // 5. CREATE APPLICATIONS
    // ============================================
    echo "5. Creating applications...\n";

    $applicationsData = [
        [
            'app_number' => 'APP-2024-001',
            'status' => 'new',
            'city' => 'Москва',
            'trip_date' => date('Y-m-d H:i:s'),
            'service_type' => 'transfer',
            'tariff_type' => 'comfort',
            'customer_name' => 'Алексеев Андрей',
            'customer_phone' => '+7 (926) 111-22-33',
            'point_a_city' => 'Москва',
            'point_a_address' => 'Шереметьево, Терминал B',
            'point_b_city' => 'Москва',
            'point_b_address' => 'ул. Тверская, д. 1',
            'customer_cost' => 3500.00,
            'executor_cost' => 2500.00
        ],
        [
            'app_number' => 'APP-2024-002',
            'status' => 'in_progress',
            'city' => 'Москва',
            'trip_date' => date('Y-m-d H:i:s', strtotime('+2 hours')),
            'service_type' => 'transfer_airport_from',
            'tariff_type' => 'business',
            'customer_name' => 'Борисова Елена',
            'customer_phone' => '+7 (926) 222-33-44',
            'point_a_city' => 'Москва',
            'point_a_address' => 'Домодедово, Терминал 1',
            'point_b_city' => 'Москва',
            'point_b_address' => 'Ленинский пр-т, д. 47',
            'customer_cost' => 4500.00,
            'executor_cost' => 3200.00
        ],
        [
            'app_number' => 'APP-2024-003',
            'status' => 'completed',
            'city' => 'Москва',
            'trip_date' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'service_type' => 'rent',
            'tariff_type' => 'minivan_8',
            'rental_hours' => 5,
            'customer_name' => 'Волков Сергей',
            'customer_phone' => '+7 (926) 333-44-55',
            'point_a_city' => 'Москва',
            'point_a_address' => 'Внуково, Терминал A',
            'point_b_city' => 'Москва',
            'point_b_address' => 'Кутузовский пр-т, д. 12',
            'customer_cost' => 8000.00,
            'executor_cost' => 5500.00
        ],
        [
            'app_number' => 'APP-2024-004',
            'status' => 'new',
            'city' => 'Москва',
            'trip_date' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'service_type' => 'transfer',
            'tariff_type' => 'standard',
            'customer_name' => 'Григорьева Ольга',
            'customer_phone' => '+7 (926) 444-55-66',
            'point_a_city' => 'Москва',
            'point_a_address' => 'Жуковский, Аэропорт',
            'point_b_city' => 'Москва',
            'point_b_address' => 'Басманный пер., д. 5',
            'customer_cost' => 3000.00,
            'executor_cost' => 2100.00
        ],
        [
            'app_number' => 'APP-2024-005',
            'status' => 'accepted',
            'city' => 'Москва',
            'trip_date' => date('Y-m-d H:i:s', strtotime('+4 hours')),
            'service_type' => 'transfer_city',
            'tariff_type' => 'comfort',
            'customer_name' => 'Дмитриев Павел',
            'customer_phone' => '+7 (926) 555-66-77',
            'point_a_city' => 'Москва',
            'point_a_address' => 'Химки, ул. Ленина, д. 10',
            'point_b_city' => 'Москва',
            'point_b_address' => 'Садовое кольцо, д. 25',
            'customer_cost' => 2800.00,
            'executor_cost' => 1950.00
        ]
    ];

    $applicationsCreated = 0;
    foreach ($applicationsData as $index => $appData) {
        // Assign driver and vehicle if available
        $driverId = $drivers[$index % count($drivers)]['id'] ?? null;
        $vehicleId = $vehicles[$index % count($vehicles)]['id'] ?? null;

        $stmt = $pdo->prepare("SELECT id FROM applications WHERE app_number = ?");
        $stmt->execute([$appData['app_number']]);
        $existingApp = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingApp) {
            echo "   - Application already exists: " . $appData['app_number'] . "\n";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO applications (
                    app_number, status, city, trip_date, service_type, tariff_type,
                    customer_name, customer_phone, point_a_city, point_a_address,
                    point_b_city, point_b_address, customer_cost, executor_cost,
                    executor_company_id, customer_company_id, driver_id, vehicle_id, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $appData['app_number'],
                $appData['status'],
                $appData['city'],
                $appData['trip_date'],
                $appData['service_type'],
                $appData['tariff_type'],
                $appData['customer_name'],
                $appData['customer_phone'],
                $appData['point_a_city'],
                $appData['point_a_address'],
                $appData['point_b_city'],
                $appData['point_b_address'],
                $appData['customer_cost'],
                $appData['executor_cost'],
                $executorCompanyId,
                $customerCompanyId,
                $driverId,
                $vehicleId,
                1 // admin user
            ]);
            $applicationsCreated++;
            echo "   - Created application: " . $appData['app_number'] . " (" . $appData['status'] . ")\n";
        }
    }
    echo "   Total applications created: {$applicationsCreated}\n\n";

    // ============================================
    // 6. VERIFY DATA INTEGRITY
    // ============================================
    echo "6. Verifying data integrity...\n";

    // Check for orphaned applications (without executor_company_id)
    $orphanedApps = $pdo->query("SELECT COUNT(*) FROM applications WHERE executor_company_id IS NULL")->fetchColumn();
    if ($orphanedApps > 0) {
        echo "   ⚠️  WARNING: {$orphanedApps} applications without executor_company_id\n";
    } else {
        echo "   ✓ No orphaned applications\n";
    }

    // Check for orphaned drivers (without company_id)
    $orphanedDrivers = $pdo->query("SELECT COUNT(*) FROM drivers WHERE company_id IS NULL")->fetchColumn();
    if ($orphanedDrivers > 0) {
        echo "   ⚠️  WARNING: {$orphanedDrivers} drivers without company_id\n";
    } else {
        echo "   ✓ No orphaned drivers\n";
    }

    // Check for orphaned vehicles (without company_id)
    $orphanedVehicles = $pdo->query("SELECT COUNT(*) FROM vehicles WHERE company_id IS NULL")->fetchColumn();
    if ($orphanedVehicles > 0) {
        echo "   ⚠️  WARNING: {$orphanedVehicles} vehicles without company_id\n";
    } else {
        echo "   ✓ No orphaned vehicles\n";
    }

    echo "\n";

    // ============================================
    // SUMMARY
    // ============================================
    echo "=== SUMMARY ===\n";
    echo "Companies: " . $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn() . "\n";
    echo "Users: " . $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() . "\n";
    echo "Drivers: " . $pdo->query("SELECT COUNT(*) FROM drivers")->fetchColumn() . "\n";
    echo "Vehicles: " . $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn() . "\n";
    echo "Applications: " . $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn() . "\n";
    echo "\n";

    echo "=== CREDENTIALS ===\n";
    echo "Admin: admin / admin123\n";
    echo "Manager: manager / manager123\n";
    echo "\n";

    echo "=== INITIALIZATION COMPLETE ===\n";

} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
