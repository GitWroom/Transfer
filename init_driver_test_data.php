<?php
/**
 * Create test driver users and test data for driver portal API testing
 */

require_once __DIR__ . '/config.php';

echo "=== DRIVER PORTAL TEST DATA INITIALIZATION ===\n\n";

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();

    // ============================================
    // 1. CREATE DRIVER USERS
    // ============================================
    echo "1. Creating driver users...\n";

    $driversUsers = [
        [
            'username' => 'driver1',
            'email' => 'driver1@proftransfer.ru',
            'password' => 'driver123',
            'full_name' => 'Сидоров Алексей Петрович',
            'phone' => '+7 (916) 111-22-33',
            'first_name' => 'Алексей',
            'last_name' => 'Сидоров',
            'middle_name' => 'Петрович'
        ],
        [
            'username' => 'driver2',
            'email' => 'driver2@proftransfer.ru',
            'password' => 'driver123',
            'full_name' => 'Козлов Дмитрий Сергеевич',
            'phone' => '+7 (916) 222-33-44',
            'first_name' => 'Дмитрий',
            'last_name' => 'Козлов',
            'middle_name' => 'Сергеевич'
        ],
        [
            'username' => 'driver3',
            'email' => 'driver3@proftransfer.ru',
            'password' => 'driver123',
            'full_name' => 'Морозов Николай Владимирович',
            'phone' => '+7 (916) 333-44-55',
            'first_name' => 'Николай',
            'last_name' => 'Морозов',
            'middle_name' => 'Владимирович'
        ]
    ];

    $driversUsersCreated = 0;
    foreach ($driversUsers as $driverUserData) {
        // Check if user already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$driverUserData['username']]);
        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingUser) {
            echo "   - Driver user already exists: " . $driverUserData['username'] . "\n";
            $userId = $existingUser['id'];
        } else {
            $hashedPassword = password_hash($driverUserData['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, password_hash, full_name, role, phone, first_name, last_name, middle_name, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $driverUserData['username'],
                $driverUserData['email'],
                $hashedPassword,
                $hashedPassword,
                $driverUserData['full_name'],
                'driver',
                $driverUserData['phone'],
                $driverUserData['first_name'],
                $driverUserData['last_name'],
                $driverUserData['middle_name']
            ]);
            $userId = $pdo->lastInsertId();
            $driversUsersCreated++;
            echo "   - Created driver user: " . $driverUserData['username'] . " (ID: {$userId})\n";
        }
    }

    echo "   Total driver users created: {$driversUsersCreated}\n\n";

    // ============================================
    // 2. UPDATE DRIVERS WITH USER_ID
    // ============================================
    echo "2. Linking drivers with users...\n";

    foreach ($driversUsers as $driverUserData) {
        // Get user ID
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$driverUserData['username']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Update driver record
            $stmt = $pdo->prepare("UPDATE drivers SET user_id = ?, first_name = ?, last_name = ?, middle_name = ?, email = ? WHERE full_name = ?");
            $stmt->execute([
                $user['id'],
                $driverUserData['first_name'],
                $driverUserData['last_name'],
                $driverUserData['middle_name'],
                $driverUserData['email'],
                $driverUserData['full_name']
            ]);
            echo "   - Linked driver: " . $driverUserData['full_name'] . " with user ID: " . $user['id'] . "\n";
        }
    }

    echo "\n";

    // ============================================
    // 3. ASSIGN VEHICLES TO DRIVERS
    // ============================================
    echo "3. Assigning vehicles to drivers...\n";

    $drivers = $pdo->query("SELECT id, full_name FROM drivers WHERE user_id IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC);
    $vehicles = $pdo->query("SELECT id, brand, model, license_plate FROM vehicles LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($drivers as $index => $driver) {
        if (isset($vehicles[$index])) {
            $vehicle = $vehicles[$index];
            $stmt = $pdo->prepare("UPDATE vehicles SET assigned_driver_id = ? WHERE id = ?");
            $stmt->execute([$driver['id'], $vehicle['id']]);
            echo "   - Assigned vehicle " . $vehicle['license_plate'] . " to driver: " . $driver['full_name'] . "\n";
        }
    }

    echo "\n";

    // ============================================
    // 4. CREATE TEST DOCUMENTS
    // ============================================
    echo "4. Creating test driver documents...\n";

    foreach ($drivers as $driver) {
        // Create a test license document
        $testDocument = "This is a test document data for driver ID: " . $driver['id'];
        $stmt = $pdo->prepare("
            INSERT INTO driver_documents (driver_id, document_type, file_name, file_size, file_data, expiry_date) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $driver['id'],
            'license',
            'license_' . $driver['id'] . '.pdf',
            strlen($testDocument),
            $testDocument,
            date('Y-m-d', strtotime('+1 year'))
        ]);
        echo "   - Created license document for driver: " . $driver['full_name'] . "\n";

        // Create a test insurance document
        $testInsurance = "This is a test insurance document for driver ID: " . $driver['id'];
        $stmt = $pdo->prepare("
            INSERT INTO driver_documents (driver_id, document_type, file_name, file_size, file_data, expiry_date) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $driver['id'],
            'insurance',
            'insurance_' . $driver['id'] . '.pdf',
            strlen($testInsurance),
            $testInsurance,
            date('Y-m-d', strtotime('+6 months'))
        ]);
        echo "   - Created insurance document for driver: " . $driver['full_name'] . "\n";
    }

    echo "\n";

    // ============================================
    // 5. CREATE TEST MAINTENANCE RECORDS
    // ============================================
    echo "5. Creating test maintenance records...\n";

    $maintenanceTypes = ['TO', 'repair', 'inspection'];
    $maintenanceDescriptions = [
        'TO' => 'Плановое техническое обслуживание',
        'repair' => 'Ремонт тормозной системы',
        'inspection' => 'Ежегодный техосмотр'
    ];

    foreach ($drivers as $driver) {
        // Find assigned vehicle
        $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE assigned_driver_id = ?");
        $stmt->execute([$driver['id']]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($vehicle) {
            foreach ($maintenanceTypes as $type) {
                $stmt = $pdo->prepare("
                    INSERT INTO vehicle_maintenance (vehicle_id, driver_id, type, description, cost, maintenance_date, notes, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $vehicle['id'],
                    $driver['id'],
                    $type,
                    $maintenanceDescriptions[$type],
                    rand(1000, 5000),
                    date('Y-m-d H:i:s', strtotime('-' . rand(1, 30) . ' days')),
                    'Тестовая запись обслуживания',
                    1 // admin user
                ]);
                echo "   - Created $type maintenance record for driver: " . $driver['full_name'] . "\n";
            }
        }
    }

    echo "\n";

    // ============================================
    // 6. CREATE TEST ALERTS
    // ============================================
    echo "6. Creating test driver alerts...\n";

    $alertTypes = ['mechanical_issue', 'other'];
    $alertMessages = [
        'mechanical_issue' => 'Проблема с двигателем на трассе М4',
        'other' => 'Тестовый алерт для проверки системы'
    ];

    foreach ($drivers as $driver) {
        $alertType = $alertTypes[array_rand($alertTypes)];
        $stmt = $pdo->prepare("
            INSERT INTO driver_alerts (driver_id, alert_type, latitude, longitude, message, status) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $driver['id'],
            $alertType,
            55.7558 + (rand(-100, 100) / 1000), // Moscow area coordinates
            37.6176 + (rand(-100, 100) / 1000),
            $alertMessages[$alertType],
            'open'
        ]);
        echo "   - Created alert for driver: " . $driver['full_name'] . " (Type: $alertType)\n";
    }

    echo "\n";

    // ============================================
    // 7. CREATE TEST NOTIFICATIONS
    // ============================================
    echo "7. Creating test notifications...\n";

    foreach ($drivers as $driver) {
        // Get user ID for driver
        $stmt = $pdo->prepare("SELECT user_id FROM drivers WHERE id = ?");
        $stmt->execute([$driver['id']]);
        $driverData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($driverData && $driverData['user_id']) {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, related_type, related_id) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $driverData['user_id'],
                'info',
                'Добро пожаловать в личный кабинет!',
                'Ваш личный кабинет водителя успешно настроен.',
                'driver',
                $driver['id']
            ]);
            echo "   - Created welcome notification for driver: " . $driver['full_name'] . "\n";
        }
    }

    echo "\n";

    // ============================================
    // SUMMARY
    // ============================================
    echo "=== DRIVER PORTAL TEST DATA SUMMARY ===\n";
    echo "Driver users created: " . $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'driver'")->fetchColumn() . "\n";
    echo "Drivers linked to users: " . $pdo->query("SELECT COUNT(*) FROM drivers WHERE user_id IS NOT NULL")->fetchColumn() . "\n";
    echo "Driver documents: " . $pdo->query("SELECT COUNT(*) FROM driver_documents")->fetchColumn() . "\n";
    echo "Maintenance records: " . $pdo->query("SELECT COUNT(*) FROM vehicle_maintenance")->fetchColumn() . "\n";
    echo "Driver alerts: " . $pdo->query("SELECT COUNT(*) FROM driver_alerts")->fetchColumn() . "\n";
    echo "Driver notifications: " . $pdo->query("SELECT COUNT(*) FROM notifications n JOIN users u ON n.user_id = u.id WHERE u.role = 'driver'")->fetchColumn() . "\n";
    echo "\n";

    echo "=== DRIVER CREDENTIALS ===\n";
    echo "Driver 1: driver1 / driver123 (Phone: +7 (916) 111-22-33)\n";
    echo "Driver 2: driver2 / driver123 (Phone: +7 (916) 222-33-44)\n";
    echo "Driver 3: driver3 / driver123 (Phone: +7 (916) 333-44-55)\n";
    echo "\n";

    echo "=== DRIVER PORTAL API ENDPOINTS TO TEST ===\n";
    echo "1. POST /api/auth/driver-login (phone + password)\n";
    echo "2. GET /api/drivers-portal.php/drivers/me\n";
    echo "3. PUT /api/drivers-portal.php/drivers/{id}/profile\n";
    echo "4. PUT /api/drivers-portal.php/drivers/{id}/status\n";
    echo "5. POST /api/drivers-portal.php/drivers/{id}/photo\n";
    echo "6. GET /api/drivers-portal.php/drivers/{id}/documents\n";
    echo "7. POST /api/drivers-portal.php/drivers/{id}/documents\n";
    echo "8. GET /api/drivers-portal.php/drivers/{id}/applications\n";
    echo "9. GET /api/drivers-portal.php/drivers/{id}/vehicle\n";
    echo "10. GET /api/drivers-portal.php/drivers/{id}/earnings\n";
    echo "11. POST /api/drivers-portal.php/drivers/{id}/alerts\n";
    echo "12. GET /api/drivers-portal.php/drivers/{id}/notifications\n";
    echo "\n";

    echo "=== INITIALIZATION COMPLETE ===\n";

} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
?>