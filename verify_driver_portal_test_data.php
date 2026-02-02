<?php
/**
 * Verify driver portal test data
 * Checks that all test data was created correctly
 */

require_once __DIR__ . '/config.php';

echo "=== DRIVER PORTAL TEST DATA VERIFICATION ===\n\n";

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();

    $errors = [];
    $warnings = [];

    // 1. Verify Driver User
    echo "1. Verifying driver user...\n";
    $stmt = $pdo->prepare("SELECT id, email, phone, username, role, full_name FROM users WHERE username = ?");
    $stmt->execute(['driver_test']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo "   ✓ Driver user found (ID: {$user['id']})\n";
        echo "     Email: {$user['email']}\n";
        echo "     Phone: {$user['phone']}\n";
        echo "     Role: {$user['role']}\n";
        echo "     Full Name: {$user['full_name']}\n";

        if ($user['role'] !== 'driver') {
            $errors[] = "User role is '{$user['role']}' instead of 'driver'";
        }
        if ($user['email'] !== 'driver_test@test.com') {
            $errors[] = "User email is '{$user['email']}' instead of 'driver_test@test.com'";
        }
        if ($user['phone'] !== '+79991234567') {
            $errors[] = "User phone is '{$user['phone']}' instead of '+79991234567'";
        }
    } else {
        $errors[] = "Driver user 'driver_test' not found";
        echo "   ✗ Driver user not found\n";
    }
    echo "\n";

    // 2. Verify Driver Record
    echo "2. Verifying driver record...\n";
    if ($user) {
        $stmt = $pdo->prepare("SELECT id, user_id, company_id, full_name, phone, email, city, driver_status, rating, license_number, license_expiry_date, medical_check_expiry_date FROM drivers WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $driver = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($driver) {
            echo "   ✓ Driver record found (ID: {$driver['id']})\n";
            echo "     Full Name: {$driver['full_name']}\n";
            echo "     Phone: {$driver['phone']}\n";
            echo "     City: {$driver['city']}\n";
            echo "     Status: {$driver['driver_status']}\n";
            echo "     Rating: {$driver['rating']}\n";
            echo "     License: {$driver['license_number']}\n";

            if ($driver['full_name'] !== 'Иван Петров') {
                $errors[] = "Driver full name is '{$driver['full_name']}' instead of 'Иван Петров'";
            }
            if ($driver['driver_status'] !== 'online') {
                $errors[] = "Driver status is '{$driver['driver_status']}' instead of 'online'";
            }
            if ($driver['rating'] != 4.85) {
                $errors[] = "Driver rating is '{$driver['rating']}' instead of 4.85";
            }
        } else {
            $errors[] = "Driver record not found for user ID {$user['id']}";
            echo "   ✗ Driver record not found\n";
        }
    }
    echo "\n";

    // 3. Verify Vehicle
    echo "3. Verifying vehicle...\n";
    if ($driver) {
        $stmt = $pdo->prepare("SELECT id, company_id, brand, model, year, license_plate, color, registration_number, registration_expiry, insurance_expiry, mileage, status, assigned_driver_id, current_driver_id FROM vehicles WHERE license_plate = ? OR plate = ?");
        $stmt->execute(['А001АА77', 'А001АА77']);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($vehicle) {
            echo "   ✓ Vehicle found (ID: {$vehicle['id']})\n";
            echo "     Brand: {$vehicle['brand']} {$vehicle['model']}\n";
            echo "     Year: {$vehicle['year']}\n";
            echo "     Plate: {$vehicle['license_plate']}\n";
            echo "     Color: {$vehicle['color']}\n";
            echo "     Mileage: {$vehicle['mileage']}\n";
            echo "     Status: {$vehicle['status']}\n";
            echo "     Assigned Driver ID: {$vehicle['assigned_driver_id']}\n";
            echo "     Current Driver ID: {$vehicle['current_driver_id']}\n";

            if ($vehicle['brand'] !== 'Toyota' || $vehicle['model'] !== 'Camry') {
                $errors[] = "Vehicle is not Toyota Camry";
            }
            if ($vehicle['assigned_driver_id'] != $driver['id']) {
                $errors[] = "Vehicle is not assigned to the test driver";
            }
            if ($vehicle['current_driver_id'] != $driver['id']) {
                $errors[] = "Vehicle does not have the test driver as current driver";
            }
        } else {
            $errors[] = "Vehicle with plate 'А001АА77' not found";
            echo "   ✗ Vehicle not found\n";
        }
    }
    echo "\n";

    // 4. Verify Applications
    echo "4. Verifying applications...\n";
    $expectedApps = [
        'APP-2026-001' => 'new',
        'APP-2026-002' => 'in_progress',
        'APP-2026-003' => 'completed',
        'APP-2026-004' => 'completed',
        'APP-2026-005' => 'completed',
        'APP-2026-006' => 'cancelled',
        'APP-2026-007' => 'completed',
        'APP-2026-008' => 'completed'
    ];

    foreach ($expectedApps as $appNumber => $expectedStatus) {
        $stmt = $pdo->prepare("SELECT id, status, driver_id, vehicle_id, customer_name, customer_phone FROM applications WHERE app_number = ?");
        $stmt->execute([$appNumber]);
        $app = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($app) {
            echo "   ✓ {$appNumber} ({$app['status']})\n";
            if ($app['status'] !== $expectedStatus) {
                $errors[] = "Application {$appNumber} has status '{$app['status']}' instead of '{$expectedStatus}'";
            }

            // Check that new/cancelled apps have no driver/vehicle
            if ($appNumber === 'APP-2026-001' || $appNumber === 'APP-2026-006') {
                if ($app['driver_id'] !== null || $app['vehicle_id'] !== null) {
                    $errors[] = "Application {$appNumber} should not have driver/vehicle assigned";
                }
            } else {
                // Other apps should have driver/vehicle
                if ($driver && $app['driver_id'] != $driver['id']) {
                    $errors[] = "Application {$appNumber} should be assigned to test driver";
                }
                if ($vehicle && $app['vehicle_id'] != $vehicle['id']) {
                    $errors[] = "Application {$appNumber} should be assigned to test vehicle";
                }
            }
        } else {
            $errors[] = "Application {$appNumber} not found";
            echo "   ✗ {$appNumber} not found\n";
        }
    }
    echo "\n";

    // 5. Verify Maintenance Records
    echo "5. Verifying vehicle maintenance records...\n";
    if ($vehicle) {
        $stmt = $pdo->prepare("SELECT id, type, description, cost, maintenance_date, notes FROM vehicle_maintenance WHERE vehicle_id = ? ORDER BY maintenance_date DESC");
        $stmt->execute([$vehicle['id']]);
        $maintenanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "   Found " . count($maintenanceRecords) . " maintenance records\n";
        foreach ($maintenanceRecords as $record) {
            echo "   - {$record['type']}: {$record['description']} ({$record['maintenance_date']}) - {$record['cost']} RUB\n";
        }

        if (count($maintenanceRecords) < 4) {
            $warnings[] = "Expected at least 4 maintenance records, found " . count($maintenanceRecords);
        }
    }
    echo "\n";

    // 6. Verify Driver Documents
    echo "6. Verifying driver documents...\n";
    if ($driver) {
        $stmt = $pdo->prepare("SELECT id, document_type, file_name, file_size, expiry_date, is_verified, verified_by FROM driver_documents WHERE driver_id = ?");
        $stmt->execute([$driver['id']]);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "   Found " . count($documents) . " documents\n";
        foreach ($documents as $doc) {
            $verified = $doc['is_verified'] ? '✓ verified' : '✗ not verified';
            echo "   - {$doc['document_type']}: {$doc['file_name']} ({$doc['expiry_date']}) - {$verified}\n";
        }

        if (count($documents) < 4) {
            $warnings[] = "Expected at least 4 documents, found " . count($documents);
        }

        // Check for medical document not verified
        $medicalNotVerified = false;
        foreach ($documents as $doc) {
            if ($doc['document_type'] === 'medical' && !$doc['is_verified']) {
                $medicalNotVerified = true;
                break;
            }
        }
        if (!$medicalNotVerified) {
            $warnings[] = "Expected at least one medical document not verified";
        }
    }
    echo "\n";

    // 7. Verify SOS Alerts
    echo "7. Verifying driver alerts...\n";
    if ($driver) {
        $stmt = $pdo->prepare("SELECT id, alert_type, status, is_resolved, message FROM driver_alerts WHERE driver_id = ?");
        $stmt->execute([$driver['id']]);
        $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "   Found " . count($alerts) . " alerts\n";
        foreach ($alerts as $alert) {
            $resolved = $alert['is_resolved'] ? 'resolved' : 'open';
            echo "   - {$alert['alert_type']}: {$alert['status']} ({$resolved})\n";
        }

        if (count($alerts) < 3) {
            $warnings[] = "Expected at least 3 alerts, found " . count($alerts);
        }
    }
    echo "\n";

    // 8. Verify Notifications
    echo "8. Verifying notifications...\n";
    if ($user) {
        $stmt = $pdo->prepare("SELECT id, type, title, is_read FROM notifications WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "   Found " . count($notifications) . " notifications\n";
        foreach ($notifications as $notif) {
            $read = $notif['is_read'] ? 'read' : 'unread';
            echo "   - [{$notif['type']}] {$notif['title']} ({$read})\n";
        }

        if (count($notifications) < 5) {
            $warnings[] = "Expected at least 5 notifications, found " . count($notifications);
        }
    }
    echo "\n";

    // Summary
    echo "=== VERIFICATION SUMMARY ===\n";

    if (empty($errors) && empty($warnings)) {
        echo "✓ All checks passed!\n\n";
        echo "Test data is ready for driver portal testing.\n";
        echo "Login credentials:\n";
        echo "  Phone: +79991234567\n";
        echo "  Password: password123\n";
    } else {
        if (!empty($errors)) {
            echo "\n❌ ERRORS (" . count($errors) . "):\n";
            foreach ($errors as $error) {
                echo "  - {$error}\n";
            }
        }

        if (!empty($warnings)) {
            echo "\n⚠️  WARNINGS (" . count($warnings) . "):\n";
            foreach ($warnings as $warning) {
                echo "  - {$warning}\n";
            }
        }

        if (!empty($errors)) {
            echo "\n❌ VERIFICATION FAILED\n";
            exit(1);
        } else {
            echo "\n⚠️  VERIFICATION PASSED WITH WARNINGS\n";
        }
    }

} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
