<?php
/**
 * Verification script for test driver data
 *
 * Checks that the account exists and test data is properly configured:
 * - user driver@test.com / password123
 * - driver profile (Иван Иванов)
 * - vehicle (Toyota Camry 2022 АВ123СВ)
 * - 5 completed applications
 */

require_once __DIR__ . '/config.php';

echo "=== VERIFY TEST DRIVER DATA ===\n\n";

const TEST_DRIVER_EMAIL = 'driver@test.com';
const TEST_DRIVER_USERNAME = 'driver';
const TEST_DRIVER_PASSWORD = 'password123';
const TEST_DRIVER_PHONE = '+79991234567';
const TEST_DRIVER_FULL_NAME = 'Иван Иванов';

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();

    // Check if user exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1");
    $stmt->execute([TEST_DRIVER_EMAIL, TEST_DRIVER_USERNAME]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo "❌ User account NOT FOUND\n";
        echo "   Please run: ./create_test_driver_account.sh\n\n";
        exit(1);
    }

    echo "✅ User account found:\n";
    echo "   ID:        {$user['id']}\n";
    echo "   Email:     {$user['email']}\n";
    echo "   Username:  " . ($user['username'] ?? '—') . "\n";
    echo "   Role:      {$user['role']}\n";
    echo "   Phone:     " . ($user['phone'] ?? '—') . "\n";
    echo "   Active:    " . (!empty($user['is_active']) ? 'Yes' : 'No') . "\n";
    echo "   Company:   " . ($user['company_id'] ?? '—') . "\n\n";

    if (($user['phone'] ?? null) !== TEST_DRIVER_PHONE) {
        echo "⚠️  WARNING: phone mismatch (expected " . TEST_DRIVER_PHONE . ")\n\n";
    }

    // Verify password
    $hash = $user['password'] ?: ($user['password_hash'] ?? '');
    if (empty($hash)) {
        echo "❌ Password hash is NOT set\n\n";
        exit(1);
    }

    if (!password_verify(TEST_DRIVER_PASSWORD, $hash)) {
        // Try password_hash field if password was used first
        $alt = $user['password_hash'] ?? '';
        if (empty($alt) || !password_verify(TEST_DRIVER_PASSWORD, $alt)) {
            echo "❌ Password verification FAILED\n";
            echo "   The password '" . TEST_DRIVER_PASSWORD . "' does not match the stored hash\n\n";
            exit(1);
        }
    }

    echo "✅ Password verification PASSED\n\n";

    // Driver record
    $stmt = $pdo->prepare("SELECT * FROM drivers WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user['id']]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$driver) {
        echo "❌ Driver record NOT FOUND\n";
        echo "   User exists but has no driver profile\n\n";
        exit(1);
    }

    echo "✅ Driver record found:\n";
    echo "   ID:             {$driver['id']}\n";
    echo "   User ID:        {$driver['user_id']}\n";
    echo "   Full Name:      {$driver['full_name']}\n";
    echo "   Phone:          {$driver['phone']}\n";
    echo "   Email:          " . ($driver['email'] ?? '—') . "\n";
    echo "   Rating:         {$driver['rating']}\n";
    echo "   Status:         {$driver['status']}\n";
    echo "   Driver status:  " . ($driver['driver_status'] ?? '—') . "\n";
    echo "   Company:        {$driver['company_id']}\n";
    echo "   Completed:      " . ($driver['completed_applications'] ?? '—') . "\n";
    echo "   Total income:   " . ($driver['total_income'] ?? '—') . "\n\n";

    if (($driver['full_name'] ?? '') !== TEST_DRIVER_FULL_NAME) {
        echo "❌ Full name mismatch (expected " . TEST_DRIVER_FULL_NAME . ")\n\n";
        exit(1);
    }

    // Vehicle
    $stmt = $pdo->prepare('SELECT * FROM vehicles WHERE assigned_driver_id = ? OR current_driver_id = ? ORDER BY created_at DESC LIMIT 1');
    $stmt->execute([$driver['id'], $driver['id']]);
    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$vehicle) {
        echo "❌ Vehicle NOT FOUND\n\n";
        exit(1);
    }

    $vehiclePlate = $vehicle['plate'] ?? ($vehicle['license_plate'] ?? '—');

    echo "✅ Vehicle found:\n";
    echo "   ID:      {$vehicle['id']}\n";
    echo "   Brand:   {$vehicle['brand']}\n";
    echo "   Model:   {$vehicle['model']}\n";
    echo "   Year:    {$vehicle['year']}\n";
    echo "   Plate:   {$vehiclePlate}\n";
    echo "   Color:   " . ($vehicle['color'] ?? '—') . "\n";
    echo "   Status:  " . ($vehicle['status'] ?? '—') . "\n\n";

    if (($vehicle['brand'] ?? '') !== 'Toyota' || ($vehicle['model'] ?? '') !== 'Camry' || (int)($vehicle['year'] ?? 0) !== 2022 || $vehiclePlate !== 'АВ123СВ' || ($vehicle['color'] ?? '') !== 'Чёрный') {
        echo "❌ Vehicle does not match expected Toyota Camry 2022 АВ123СВ (Чёрный)\n\n";
        exit(1);
    }

    // Applications
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE driver_id = ? AND status = 'completed'");
    $stmt->execute([$driver['id']]);
    $completedApps = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(executor_cost), 0) FROM applications WHERE driver_id = ? AND status = 'completed'");
    $stmt->execute([$driver['id']]);
    $sumEarnings = (float)$stmt->fetchColumn();

    echo "📊 Completed applications: {$completedApps}\n";
    echo "💰 Sum earnings (executor_cost): {$sumEarnings} ₽\n\n";

    if ($completedApps !== 5) {
        echo "❌ Expected 5 completed applications, got {$completedApps}\n\n";
        exit(1);
    }

    if (abs($sumEarnings - 5900.0) > 0.01) {
        echo "❌ Expected total earnings 5900 ₽, got {$sumEarnings} ₽\n\n";
        exit(1);
    }

    // Final summary
    echo "=== VERIFICATION SUMMARY ===\n";
    echo "User Account:      ✅ FOUND\n";
    echo "Password Auth:     ✅ OK\n";
    echo "Driver Profile:    ✅ FOUND\n";
    echo "Vehicle:           ✅ FOUND\n";
    echo "Completed Orders:  " . ($completedApps === 5 ? '✅ OK' : '⚠️  CHECK') . "\n";
    echo "\n";

    echo "=== READY TO TEST ===\n";
    echo "1. Login at: http://localhost:8080/login.php\n";
    echo "2. Credentials:\n";
    echo "   - Email: " . TEST_DRIVER_EMAIL . "\n";
    echo "   - Password: " . TEST_DRIVER_PASSWORD . "\n";
    echo "3. Access driver portal: http://localhost:8080/driver-portal/\n\n";

} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
