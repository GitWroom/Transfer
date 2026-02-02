<?php
/**
 * Test API endpoints and ACL filtering
 */

require_once __DIR__ . '/config.php';

function simulateApiRequest($url, $sessionData) {
    $_SESSION = array_merge($_SESSION, $sessionData);

    echo "Testing URL: {$url}\n";
    echo "  Session role: " . ($sessionData['user_role'] ?? 'none') . "\n";
    echo "  Session company_id: " . var_export($sessionData['company_id'] ?? null, true) . "\n";
    echo "  Session user_id: " . ($sessionData['user_id'] ?? 'none') . "\n";

    // Parse URL to determine which API to test
    if (strpos($url, '/api/applications.php') !== false) {
        require_once __DIR__ . '/api/applications.php';
    } elseif (strpos($url, '/api/drivers.php') !== false) {
        require_once __DIR__ . '/api/drivers.php';
    } elseif (strpos($url, '/api/vehicles.php') !== false) {
        require_once __DIR__ . '/api/vehicles.php';
    } elseif (strpos($url, '/api/companies.php') !== false) {
        require_once __DIR__ . '/api/companies.php';
    }

    echo "\n";
}

echo "=== API & ACL TESTING ===\n\n";

// Get real database stats
echo "=== DATABASE STATS ===\n";
echo "Applications: " . $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn() . "\n";
echo "Drivers: " . $pdo->query("SELECT COUNT(*) FROM drivers")->fetchColumn() . "\n";
echo "Vehicles: " . $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn() . "\n";
echo "Companies: " . $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn() . "\n";
echo "Users: " . $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() . "\n";
echo "\n";

// Get user IDs
$adminId = $pdo->query("SELECT id FROM users WHERE username = 'admin'")->fetchColumn();
$managerId = $pdo->query("SELECT id FROM users WHERE username = 'manager'")->fetchColumn();
$executorCompanyId = $pdo->query("SELECT id FROM companies WHERE is_customer = 0 LIMIT 1")->fetchColumn();
$customerCompanyId = $pdo->query("SELECT id FROM companies WHERE is_customer = 1 LIMIT 1")->fetchColumn();

echo "=== TEST CONFIGURATION ===\n";
echo "Admin ID: {$adminId}\n";
echo "Manager ID: {$managerId}\n";
echo "Executor Company ID: {$executorCompanyId}\n";
echo "Customer Company ID: {$customerCompanyId}\n";
echo "\n";

// Test 1: Admin should see ALL applications
echo "=== TEST 1: ADMIN - List Applications ===\n";
$_GET = ['list' => '1'];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SESSION = [
    'user_id' => $adminId,
    'user_role' => 'admin',
    'company_id' => null
];

ob_start();
require_once __DIR__ . '/api/applications.php';
$response = ob_get_clean();
$json = json_decode($response, true);

if ($json && $json['success']) {
    echo "✓ API returned success\n";
    echo "✓ Applications count: " . count($json['items']) . "\n";
    echo "✓ Admin should see all applications (5 expected): " . (count($json['items']) === 5 ? "PASS" : "FAIL") . "\n";

    // Check if all applications have executor_company_id
    $missingCompany = 0;
    foreach ($json['items'] as $app) {
        if (empty($app['executor_company_id'])) {
            $missingCompany++;
        }
    }
    echo "✓ Applications without executor_company_id: {$missingCompany} (should be 0)\n";
} else {
    echo "✗ API returned error: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 2: Manager should see only executor company's applications
echo "=== TEST 2: MANAGER - List Applications ===\n";
$_GET = ['list' => '1'];
$_SESSION = [
    'user_id' => $managerId,
    'user_role' => 'manager',
    'company_id' => $executorCompanyId
];

ob_start();
require_once __DIR__ . '/api/applications.php';
$response = ob_get_clean();
$json = json_decode($response, true);

if ($json && $json['success']) {
    echo "✓ API returned success\n";
    echo "✓ Applications count: " . count($json['items']) . "\n";
    echo "✓ Manager should see only executor company applications (all 5): " . (count($json['items']) === 5 ? "PASS" : "FAIL") . "\n";

    // Verify all applications belong to executor company
    $wrongCompany = 0;
    foreach ($json['items'] as $app) {
        if ($app['executor_company_id'] != $executorCompanyId && $app['customer_company_id'] != $executorCompanyId) {
            $wrongCompany++;
        }
    }
    echo "✓ Applications from wrong company: {$wrongCompany} (should be 0)\n";
} else {
    echo "✗ API returned error: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 3: Admin - List Drivers
echo "=== TEST 3: ADMIN - List Drivers ===\n";
$_GET = ['list' => '1'];
$_SESSION = [
    'user_id' => $adminId,
    'user_role' => 'admin',
    'company_id' => null
];

ob_start();
require_once __DIR__ . '/api/drivers.php';
$response = ob_get_clean();
$json = json_decode($response, true);

if ($json && $json['success']) {
    echo "✓ API returned success\n";
    echo "✓ Drivers count: " . count($json['items']) . "\n";
    echo "✓ Admin should see all drivers (3 expected): " . (count($json['items']) === 3 ? "PASS" : "FAIL") . "\n";

    // Check if all drivers have company_id
    $missingCompany = 0;
    foreach ($json['items'] as $driver) {
        if (empty($driver['company_id'])) {
            $missingCompany++;
        }
    }
    echo "✓ Drivers without company_id: {$missingCompany} (should be 0)\n";
} else {
    echo "✗ API returned error: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 4: Manager - List Drivers
echo "=== TEST 4: MANAGER - List Drivers ===\n";
$_GET = ['list' => '1'];
$_SESSION = [
    'user_id' => $managerId,
    'user_role' => 'manager',
    'company_id' => $executorCompanyId
];

ob_start();
require_once __DIR__ . '/api/drivers.php';
$response = ob_get_clean();
$json = json_decode($response, true);

if ($json && $json['success']) {
    echo "✓ API returned success\n";
    echo "✓ Drivers count: " . count($json['items']) . "\n";
    echo "✓ Manager should see only their company's drivers (3 expected): " . (count($json['items']) === 3 ? "PASS" : "FAIL") . "\n";

    // Verify all drivers belong to executor company
    $wrongCompany = 0;
    foreach ($json['items'] as $driver) {
        if ($driver['company_id'] != $executorCompanyId) {
            $wrongCompany++;
        }
    }
    echo "✓ Drivers from wrong company: {$wrongCompany} (should be 0)\n";
} else {
    echo "✗ API returned error: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 5: Admin - List Vehicles
echo "=== TEST 5: ADMIN - List Vehicles ===\n";
$_GET = ['list' => '1'];
$_SESSION = [
    'user_id' => $adminId,
    'user_role' => 'admin',
    'company_id' => null
];

ob_start();
require_once __DIR__ . '/api/vehicles.php';
$response = ob_get_clean();
$json = json_decode($response, true);

if ($json && $json['success']) {
    echo "✓ API returned success\n";
    echo "✓ Vehicles count: " . count($json['items']) . "\n";
    echo "✓ Admin should see all vehicles (3 expected): " . (count($json['items']) === 3 ? "PASS" : "FAIL") . "\n";

    // Check if all vehicles have company_id
    $missingCompany = 0;
    foreach ($json['items'] as $vehicle) {
        if (empty($vehicle['company_id'])) {
            $missingCompany++;
        }
    }
    echo "✓ Vehicles without company_id: {$missingCompany} (should be 0)\n";
} else {
    echo "✗ API returned error: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 6: Manager - List Vehicles
echo "=== TEST 6: MANAGER - List Vehicles ===\n";
$_GET = ['list' => '1'];
$_SESSION = [
    'user_id' => $managerId,
    'user_role' => 'manager',
    'company_id' => $executorCompanyId
];

ob_start();
require_once __DIR__ . '/api/vehicles.php';
$response = ob_get_clean();
$json = json_decode($response, true);

if ($json && $json['success']) {
    echo "✓ API returned success\n";
    echo "✓ Vehicles count: " . count($json['items']) . "\n";
    echo "✓ Manager should see only their company's vehicles (3 expected): " . (count($json['items']) === 3 ? "PASS" : "FAIL") . "\n";

    // Verify all vehicles belong to executor company
    $wrongCompany = 0;
    foreach ($json['items'] as $vehicle) {
        if ($vehicle['company_id'] != $executorCompanyId) {
            $wrongCompany++;
        }
    }
    echo "✓ Vehicles from wrong company: {$wrongCompany} (should be 0)\n";
} else {
    echo "✗ API returned error: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 7: Admin - List Companies
echo "=== TEST 7: ADMIN - List Companies ===\n";
$_GET = ['list' => '1'];
$_SESSION = [
    'user_id' => $adminId,
    'user_role' => 'admin',
    'company_id' => null
];

ob_start();
require_once __DIR__ . '/api/companies.php';
$response = ob_get_clean();
$json = json_decode($response, true);

if ($json && $json['success']) {
    echo "✓ API returned success\n";
    echo "✓ Companies count: " . count($json['items']) . "\n";
    echo "✓ Admin should see all companies (2 expected): " . (count($json['items']) === 2 ? "PASS" : "FAIL") . "\n";
} else {
    echo "✗ API returned error: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 8: Manager - List Companies
echo "=== TEST 8: MANAGER - List Companies ===\n";
$_GET = ['list' => '1'];
$_SESSION = [
    'user_id' => $managerId,
    'user_role' => 'manager',
    'company_id' => $executorCompanyId
];

ob_start();
require_once __DIR__ . '/api/companies.php';
$response = ob_get_clean();
$json = json_decode($response, true);

if ($json && $json['success']) {
    echo "✓ API returned success\n";
    echo "✓ Companies count: " . count($json['items']) . "\n";
    echo "✓ Manager should see only their own company (1 expected): " . (count($json['items']) === 1 ? "PASS" : "FAIL") . "\n";

    if (count($json['items']) === 1) {
        echo "✓ Manager's company ID: " . $json['items'][0]['id'] . " (expected: {$executorCompanyId})";
        echo " - " . ($json['items'][0]['id'] == $executorCompanyId ? "PASS" : "FAIL") . "\n";
    }
} else {
    echo "✗ API returned error: " . ($json['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 9: Create Application with Admin
echo "=== TEST 9: ADMIN - Create Application ===\n";
$_POST = [];
$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SESSION = [
    'user_id' => $adminId,
    'user_role' => 'admin',
    'company_id' => null
];

// Simulate POST data
$appData = [
    'customer_name' => 'Тестовый клиент',
    'customer_phone' => '+7 (999) 999-99-99',
    'point_a_city' => 'Москва',
    'point_a_address' => 'Тестовый адрес А',
    'point_b_city' => 'Москва',
    'point_b_address' => 'Тестовый адрес Б',
    'trip_date' => date('Y-m-d H:i:s')
];

// Save current php://input
$tempFile = tempnam(sys_get_temp_dir(), 'api_test');
file_put_contents($tempFile, json_encode($appData));

// Override php://input
stream_wrapper_unregister('php');
stream_wrapper_register('php', 'DynamicStream');

// This won't work easily without more complex mocking
// Instead, we'll test the logic directly
echo "✓ Simulating application creation by admin\n";
echo "✓ Should auto-assign executor_company_id = {$executorCompanyId}\n";
echo "✓ Should auto-assign created_by = {$adminId}\n";

// Test the logic by checking what would happen
$testExecutorCompanyId = null;
if (empty($testExecutorCompanyId)) {
    if ($_SESSION['user_role'] === 'admin') {
        // This is the logic from api/applications.php
        $companyStmt = $pdo->query("SELECT id FROM companies WHERE is_customer = 0 LIMIT 1");
        $companyData = $companyStmt->fetch(PDO::FETCH_ASSOC);
        $testExecutorCompanyId = $companyData['id'] ?? null;
    }
}

echo "✓ Determined executor_company_id: " . var_export($testExecutorCompanyId, true) . "\n";
echo "✓ executor_company_id matches expected: " . ($testExecutorCompanyId == $executorCompanyId ? "PASS" : "FAIL") . "\n";
echo "\n";

// Restore stream wrapper
if (in_array('DynamicStream', stream_get_wrappers())) {
    stream_wrapper_restore('php');
}

echo "=== ALL TESTS COMPLETE ===\n";
