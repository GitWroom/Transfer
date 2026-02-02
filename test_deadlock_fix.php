<?php
/**
 * Test script to verify deadlock fix and manual app_number input
 */

echo "=== Testing Deadlock Fix and Manual App Number ===\n\n";

// Test 1: Verify no deadlock with concurrent requests
echo "Test 1: Creating 10 applications concurrently (testing for deadlock)...\n";
$startTime = microtime(true);

$processes = [];
for ($i = 0; $i < 10; $i++) {
    $cmd = "php -r \"
        \\\$ch = curl_init('http://localhost/api/applications.php');
        curl_setopt(\\\$ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt(\\\$ch, CURLOPT_POST, true);
        curl_setopt(\\\$ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt(\\\$ch, CURLOPT_POSTFIELDS, json_encode([
            'city' => 'Москва',
            'point_a_city' => 'Москва',
            'point_a_address' => 'Test address A-$i',
            'point_b_city' => 'Москва',
            'point_b_address' => 'Test address B-$i',
            'trip_date' => date('Y-m-d H:i:s'),
            'customer_name' => 'Test client $i',
            'customer_phone' => '+7 900 000 00 $i'
        ]));
        \\\$response = curl_exec(\\\$ch);
        curl_close(\\\$ch);
        echo \\\$response;
    \" > /tmp/app_test_$i.log 2>&1 &";
    
    exec($cmd, $output, $returnVar);
    $processes[] = $i;
}

// Wait for all processes to complete
sleep(3);

$successCount = 0;
$failCount = 0;
for ($i = 0; $i < 10; $i++) {
    if (file_exists("/tmp/app_test_$i.log")) {
        $result = file_get_contents("/tmp/app_test_$i.log");
        $decoded = json_decode($result, true);
        if (isset($decoded['success']) && $decoded['success']) {
            $successCount++;
            echo "  ✓ Request $i: Success (app_number: {$decoded['application']['app_number']})\n";
        } else {
            $failCount++;
            echo "  ✗ Request $i: Failed\n";
        }
        unlink("/tmp/app_test_$i.log");
    }
}

$duration = microtime(true) - $startTime;
echo "\nResults: $successCount successful, $failCount failed in " . round($duration, 2) . " seconds\n";
echo $successCount >= 8 ? "✓ PASS: No deadlock detected\n" : "✗ FAIL: Deadlock or other issues\n";

// Test 2: Manual app_number
echo "\n\nTest 2: Testing manual app_number input...\n";

$ch = curl_init('http://localhost/api/applications.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'app_number' => 'MANUAL-TEST-001',
    'city' => 'Москва',
    'point_a_city' => 'Москва',
    'point_a_address' => 'Manual test address A',
    'point_b_city' => 'Москва',
    'point_b_address' => 'Manual test address B',
    'trip_date' => date('Y-m-d H:i:s'),
    'customer_name' => 'Manual test client',
    'customer_phone' => '+7 900 000 99 99'
]));
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);
if (isset($result['success']) && $result['success'] && $result['application']['app_number'] === 'MANUAL-TEST-001') {
    echo "✓ PASS: Manual app_number accepted\n";
    echo "  Created app_number: {$result['application']['app_number']}\n";
} else {
    echo "✗ FAIL: Manual app_number not working\n";
    echo "  Response: $response\n";
}

// Test 3: Duplicate manual app_number (should fail with 409)
echo "\n\nTest 3: Testing duplicate manual app_number (should reject)...\n";

$ch = curl_init('http://localhost/api/applications.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'app_number' => 'MANUAL-TEST-001', // Same as above
    'city' => 'Москва',
    'point_a_city' => 'Москва',
    'point_a_address' => 'Duplicate test address A',
    'point_b_city' => 'Москва',
    'point_b_address' => 'Duplicate test address B',
    'trip_date' => date('Y-m-d H:i:s'),
    'customer_name' => 'Duplicate test client',
    'customer_phone' => '+7 900 000 99 98'
]));
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);
if ($httpCode === 409 && isset($result['success']) && !$result['success']) {
    echo "✓ PASS: Duplicate manual app_number rejected with HTTP 409\n";
    echo "  Message: {$result['message']}\n";
} else {
    echo "✗ FAIL: Duplicate manual app_number not properly rejected\n";
    echo "  HTTP Code: $httpCode\n";
    echo "  Response: $response\n";
}

echo "\n=== All Tests Completed ===\n";
