<?php
/**
 * Test API endpoints directly via HTTP simulation
 * This simulates real API requests to verify functionality
 */

require_once __DIR__ . '/config.php';

echo "=== API ENDPOINT TESTING ===\n\n";

// Setup test IDs
$adminId = $pdo->query("SELECT id FROM users WHERE username = 'admin'")->fetchColumn();
$managerId = $pdo->query("SELECT id FROM users WHERE username = 'manager'")->fetchColumn();
$executorCompanyId = $pdo->query("SELECT id FROM companies WHERE is_customer = 0 LIMIT 1")->fetchColumn();

echo "Test Configuration:\n";
echo "  Admin ID: {$adminId}\n";
echo "  Manager ID: {$managerId}\n";
echo "  Executor Company ID: {$executorCompanyId}\n";
echo "\n";

// Helper function to simulate API call
function simulateApiCall($file, $sessionData, $getData = [], $postData = null) {
    $_SESSION = $sessionData;
    $_GET = $getData;
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = $postData !== null ? 'POST' : 'GET';

    // Capture output
    ob_start();
    require $file;
    $response = ob_get_clean();

    // Parse JSON
    $json = json_decode($response, true);
    return $json;
}

// Test 1: GET Applications as Admin
echo "=== TEST 1: GET /api/applications.php?list=1 (ADMIN) ===\n";
$json = simulateApiCall(
    __DIR__ . '/api/applications.php',
    ['user_id' => $adminId, 'user_role' => 'admin', 'company_id' => null],
    ['list' => '1']
);

if ($json && $json['success']) {
    echo "✓ Success\n";
    echo "✓ Count: " . count($json['items']) . "\n";
    echo "✓ First item has driver_name: " . (!empty($json['items'][0]['driver_name']) ? "YES" : "NO") . "\n";
    echo "✓ First item has vehicle_name: " . (!empty($json['items'][0]['vehicle_name']) ? "YES" : "NO") . "\n";
    echo "✓ First item has executor_company_id: " . (!empty($json['items'][0]['executor_company_id']) ? "YES" : "NO") . "\n";
    echo "✓ First item has customer_company_id: " . (!empty($json['items'][0]['customer_company_id']) ? "YES" : "NO") . "\n";
} else {
    echo "✗ FAILED: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 2: GET Applications as Manager
echo "=== TEST 2: GET /api/applications.php?list=1 (MANAGER) ===\n";
$json = simulateApiCall(
    __DIR__ . '/api/applications.php',
    ['user_id' => $managerId, 'user_role' => 'manager', 'company_id' => $executorCompanyId],
    ['list' => '1']
);

if ($json && $json['success']) {
    echo "✓ Success\n";
    echo "✓ Count: " . count($json['items']) . "\n";
    echo "✓ Manager sees their company's apps: " . (count($json['items']) === 5 ? "YES" : "NO") . "\n";
} else {
    echo "✗ FAILED: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 3: GET Drivers as Admin
echo "=== TEST 3: GET /api/drivers.php?list=1 (ADMIN) ===\n";
$json = simulateApiCall(
    __DIR__ . '/api/drivers.php',
    ['user_id' => $adminId, 'user_role' => 'admin', 'company_id' => null],
    ['list' => '1']
);

if ($json && $json['success']) {
    echo "✓ Success\n";
    echo "✓ Count: " . count($json['items']) . "\n";
    echo "✓ All drivers have company_id: ";
    $allHaveCompany = true;
    foreach ($json['items'] as $driver) {
        if (empty($driver['company_id'])) {
            $allHaveCompany = false;
            break;
        }
    }
    echo ($allHaveCompany ? "YES" : "NO") . "\n";
    echo "✓ Compatibility field 'name' exists: " . (isset($json['items'][0]['name']) ? "YES" : "NO") . "\n";
} else {
    echo "✗ FAILED: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 4: GET Drivers as Manager
echo "=== TEST 4: GET /api/drivers.php?list=1 (MANAGER) ===\n";
$json = simulateApiCall(
    __DIR__ . '/api/drivers.php',
    ['user_id' => $managerId, 'user_role' => 'manager', 'company_id' => $executorCompanyId],
    ['list' => '1']
);

if ($json && $json['success']) {
    echo "✓ Success\n";
    echo "✓ Count: " . count($json['items']) . "\n";
    echo "✓ Manager sees their company's drivers: " . (count($json['items']) === 3 ? "YES" : "NO") . "\n";
} else {
    echo "✗ FAILED: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 5: GET Vehicles as Admin
echo "=== TEST 5: GET /api/vehicles.php?list=1 (ADMIN) ===\n";
$json = simulateApiCall(
    __DIR__ . '/api/vehicles.php',
    ['user_id' => $adminId, 'user_role' => 'admin', 'company_id' => null],
    ['list' => '1']
);

if ($json && $json['success']) {
    echo "✓ Success\n";
    echo "✓ Count: " . count($json['items']) . "\n";
    echo "✓ All vehicles have company_id: ";
    $allHaveCompany = true;
    foreach ($json['items'] as $vehicle) {
        if (empty($vehicle['company_id'])) {
            $allHaveCompany = false;
            break;
        }
    }
    echo ($allHaveCompany ? "YES" : "NO") . "\n";
    echo "✓ Compatibility field 'make' exists: " . (isset($json['items'][0]['make']) ? "YES" : "NO") . "\n";
    echo "✓ Compatibility field 'capacity' exists: " . (isset($json['items'][0]['capacity']) ? "YES" : "NO") . "\n";
} else {
    echo "✗ FAILED: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 6: GET Vehicles as Manager
echo "=== TEST 6: GET /api/vehicles.php?list=1 (MANAGER) ===\n";
$json = simulateApiCall(
    __DIR__ . '/api/vehicles.php',
    ['user_id' => $managerId, 'user_role' => 'manager', 'company_id' => $executorCompanyId],
    ['list' => '1']
);

if ($json && $json['success']) {
    echo "✓ Success\n";
    echo "✓ Count: " . count($json['items']) . "\n";
    echo "✓ Manager sees their company's vehicles: " . (count($json['items']) === 3 ? "YES" : "NO") . "\n";
} else {
    echo "✗ FAILED: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 7: GET Companies as Admin
echo "=== TEST 7: GET /api/companies.php?list=1 (ADMIN) ===\n";
$json = simulateApiCall(
    __DIR__ . '/api/companies.php',
    ['user_id' => $adminId, 'user_role' => 'admin', 'company_id' => null],
    ['list' => '1']
);

if ($json && $json['success']) {
    echo "✓ Success\n";
    echo "✓ Count: " . count($json['items']) . "\n";
    echo "✓ Admin sees all companies: " . (count($json['items']) === 2 ? "YES" : "NO") . "\n";
} else {
    echo "✗ FAILED: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 8: GET Companies as Manager
echo "=== TEST 8: GET /api/companies.php?list=1 (MANAGER) ===\n";
$json = simulateApiCall(
    __DIR__ . '/api/companies.php',
    ['user_id' => $managerId, 'user_role' => 'manager', 'company_id' => $executorCompanyId],
    ['list' => '1']
);

if ($json && $json['success']) {
    echo "✓ Success\n";
    echo "✓ Count: " . count($json['items']) . "\n";
    echo "✓ Manager sees only their company: " . (count($json['items']) === 1 ? "YES" : "NO") . "\n";
    if (count($json['items']) === 1) {
        echo "✓ Company ID matches: " . ($json['items'][0]['id'] === $executorCompanyId ? "YES" : "NO") . "\n";
    }
} else {
    echo "✗ FAILED: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 9: Test Companies API with customer filter
echo "=== TEST 9: GET /api/companies.php?list=1&customers=1 (ADMIN) ===\n";
$json = simulateApiCall(
    __DIR__ . '/api/companies.php',
    ['user_id' => $adminId, 'user_role' => 'admin', 'company_id' => null],
    ['list' => '1', 'customers' => '1']
);

if ($json && $json['success']) {
    echo "✓ Success\n";
    echo "✓ Count: " . count($json['items']) . "\n";
    echo "✓ All returned are customers: ";
    $allCustomers = true;
    foreach ($json['items'] as $company) {
        if ($company['is_customer'] != 1) {
            $allCustomers = false;
            break;
        }
    }
    echo ($allCustomers ? "YES" : "NO") . "\n";
} else {
    echo "✗ FAILED: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

echo "=== ALL API TESTS COMPLETE ===\n";
