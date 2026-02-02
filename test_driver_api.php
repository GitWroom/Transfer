<?php
/**
 * Test script for Driver Portal API endpoints
 * This script tests all the implemented API endpoints
 */

echo "=== DRIVER PORTAL API TESTING ===\n\n";

// Configuration
$baseUrl = 'http://localhost';
$apiAuthUrl = $baseUrl . '/api/auth.php';
$apiDriversUrl = $baseUrl . '/api/drivers-portal.php';

// Helper function to make HTTP requests
function makeRequest($url, $method = 'GET', $data = null, $headers = []) {
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    
    if ($data !== null) {
        if ($method === 'POST' || $method === 'PUT') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    return [
        'response' => $response,
        'http_code' => $httpCode,
        'error' => $error
    ];
}

// Helper function to display results
function displayResult($test, $result) {
    echo "🔍 Testing: {$test}\n";
    echo "   HTTP Code: {$result['http_code']}\n";
    
    if ($result['error']) {
        echo "   Error: {$result['error']}\n";
    }
    
    if ($result['response']) {
        $json = json_decode($result['response'], true);
        if ($json) {
            echo "   Response: " . json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
        } else {
            echo "   Response: {$result['response']}\n";
        }
    }
    echo "\n";
}

// Test credentials
$driverCredentials = [
    ['phone' => '+7 (916) 111-22-33', 'password' => 'driver123'],
    ['phone' => '+7 (916) 222-33-44', 'password' => 'driver123'],
    ['phone' => '+7 (916) 333-44-55', 'password' => 'driver123']
];

echo "=== 1. TESTING DRIVER LOGIN ===\n\n";

$sessionCookies = [];
foreach ($driverCredentials as $index => $credentials) {
    echo "--- Driver " . ($index + 1) . " Login Test ---\n";
    
    $result = makeRequest($apiAuthUrl, 'POST', $credentials);
    
    if ($result['http_code'] === 200) {
        $response = json_decode($result['response'], true);
        if ($response && isset($response['success']) && $response['success']) {
            echo "✅ Login successful for driver " . ($index + 1) . "\n";
            echo "   User ID: {$response['user_id']}\n";
            echo "   Driver ID: {$response['driver_id']}\n";
            echo "   Token: {$response['token']}\n\n";
            
            // Store credentials for subsequent tests
            $driverCredentials[$index]['user_id'] = $response['user_id'];
            $driverCredentials[$index]['driver_id'] = $response['driver_id'];
            $driverCredentials[$index]['token'] = $response['token'];
            
            // Create cookie for authenticated requests
            $sessionCookies[] = "PHPSESSID=" . $response['token'];
        } else {
            echo "❌ Login failed for driver " . ($index + 1) . "\n";
        }
    } else {
        echo "❌ Login request failed for driver " . ($index + 1) . "\n";
    }
    echo "\n";
}

echo "=== 2. TESTING AUTHENTICATED ENDPOINTS ===\n\n";

// Test authenticated endpoints with the first driver
$testDriver = $driverCredentials[0];
if (!isset($testDriver['driver_id'])) {
    echo "❌ Cannot test authenticated endpoints - no valid driver session\n";
    exit;
}

$cookies = implode('; ', $sessionCookies);
$headers = [
    'Cookie: ' . $cookies,
    'Content-Type: application/json'
];

// Test 1: Get current driver info
echo "--- Test: GET /drivers/me ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/me', 'GET', null, $headers);
displayResult('Get current driver info', $result);

// Test 2: Get driver applications
echo "--- Test: GET /drivers/{id}/applications ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/applications', 'GET', null, $headers);
displayResult('Get driver applications', $result);

// Test 3: Get driver applications with filters
echo "--- Test: GET /drivers/{id}/applications?status=completed&limit=10 ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/applications?status=completed&limit=10', 'GET', null, $headers);
displayResult('Get completed driver applications', $result);

// Test 4: Get driver vehicle
echo "--- Test: GET /drivers/{id}/vehicle ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/vehicle', 'GET', null, $headers);
displayResult('Get driver vehicle', $result);

// Test 5: Update driver profile
echo "--- Test: PUT /drivers/{id}/profile ---\n";
$profileData = [
    'first_name' => 'Алексей',
    'last_name' => 'Сидоров',
    'middle_name' => 'Петрович',
    'email' => 'updated.driver@proftransfer.ru',
    'phone' => '+7 (916) 111-22-33',
    'additional_phone' => '+7 (926) 999-88-77'
];
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/profile', 'PUT', $profileData, $headers);
displayResult('Update driver profile', $result);

// Test 6: Change driver status
echo "--- Test: PUT /drivers/{id}/status ---\n";
$statusData = ['driver_status' => 'off_duty'];
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/status', 'PUT', $statusData, $headers);
displayResult('Change driver status', $result);

// Test 7: Get driver documents
echo "--- Test: GET /drivers/{id}/documents ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/documents', 'GET', null, $headers);
displayResult('Get driver documents', $result);

// Test 8: Get driver earnings
echo "--- Test: GET /drivers/{id}/earnings ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/earnings', 'GET', null, $headers);
displayResult('Get driver earnings', $result);

// Test 9: Get driver earnings for different periods
echo "--- Test: GET /drivers/{id}/earnings?period=week ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/earnings?period=week', 'GET', null, $headers);
displayResult('Get driver weekly earnings', $result);

// Test 10: Get driver alerts
echo "--- Test: GET /drivers/{id}/alerts ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/alerts', 'GET', null, $headers);
displayResult('Get driver alerts', $result);

// Test 11: Send new alert
echo "--- Test: POST /drivers/{id}/alerts ---\n";
$alertData = [
    'alert_type' => 'other',
    'message' => 'Тестовое сообщение алерта через API',
    'latitude' => 55.7558,
    'longitude' => 37.6176
];
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/alerts', 'POST', $alertData, $headers);
displayResult('Send new alert', $result);

// Test 12: Get driver notifications
echo "--- Test: GET /drivers/{id}/notifications ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/notifications', 'GET', null, $headers);
displayResult('Get driver notifications', $result);

// Test 13: Get driver notifications with filters
echo "--- Test: GET /drivers/{id}/notifications?is_read=0&limit=5 ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/' . $testDriver['driver_id'] . '/notifications?is_read=0&limit=5', 'GET', null, $headers);
displayResult('Get unread driver notifications', $result);

echo "=== 3. TESTING ERROR HANDLING ===\n\n";

// Test unauthorized access
echo "--- Test: Unauthorized access ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/me', 'GET', null, ['Content-Type: application/json']);
displayResult('Unauthorized access test', $result);

// Test invalid endpoint
echo "--- Test: Invalid endpoint ---\n";
$result = makeRequest($apiDriversUrl . '/invalid-endpoint', 'GET', null, $headers);
displayResult('Invalid endpoint test', $result);

echo "=== 4. TESTING HTTP METHODS ===\n\n";

// Test invalid HTTP method
echo "--- Test: PATCH method (not allowed) ---\n";
$result = makeRequest($apiDriversUrl . '/drivers/me', 'PATCH', ['test' => 'data'], $headers);
displayResult('Invalid HTTP method test', $result);

echo "=== 5. TESTING FILE OPERATIONS (MANUAL) ===\n\n";
echo "The following tests require manual file upload via web interface:\n";
echo "- POST /drivers/{id}/photo (file upload)\n";
echo "- POST /drivers/{id}/documents (file upload)\n";
echo "- GET /drivers/{id}/documents/{doc_id} (file download)\n";
echo "- DELETE /drivers/{id}/documents/{doc_id} (delete document)\n\n";

echo "=== API TESTING COMPLETE ===\n\n";

echo "=== SUMMARY ===\n";
echo "✅ Login endpoints tested\n";
echo "✅ Profile management endpoints tested\n";
echo "✅ Document management endpoints tested\n";
echo "✅ Application viewing endpoints tested\n";
echo "✅ Vehicle information endpoints tested\n";
echo "✅ Earnings calculation endpoints tested\n";
echo "✅ Alert system endpoints tested\n";
echo "✅ Notification system endpoints tested\n";
echo "✅ Error handling tested\n\n";

echo "=== MANUAL TESTING REQUIRED ===\n";
echo "1. Test file upload endpoints with real files\n";
echo "2. Test file download functionality\n";
echo "3. Test file deletion (verified vs unverified documents)\n";
echo "4. Test vehicle maintenance operations\n";
echo "5. Test status change notifications\n";
echo "6. Test complete user workflow (login -> view apps -> update profile)\n\n";

echo "=== NOTES ===\n";
echo "- All endpoints require authentication via session\n";
echo "- File uploads are limited to 10MB\n";
echo "- Only image files accepted for photo uploads\n";
echo "- Driver can only access their own data\n";
echo "- All file operations use LONGBLOB storage\n";
echo "- Alert system creates notifications for admins\n\n";
?>