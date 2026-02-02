<?php
/**
 * Test script to verify application creation works without deadlock
 * and allows manual app_number input
 */

require_once __DIR__ . '/config.php';

// Simulate multiple concurrent application creation requests
echo "Testing application creation...\n\n";

// Test 1: Auto-generated app_number
echo "Test 1: Auto-generated app_number\n";
$ch = curl_init('http://localhost/api/applications.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'city' => 'Москва',
    'point_a_city' => 'Москва',
    'point_a_address' => 'Тест адрес А',
    'point_b_city' => 'Москва',
    'point_b_address' => 'Тест адрес Б',
    'trip_date' => date('Y-m-d H:i:s'),
    'customer_name' => 'Тестовый клиент',
    'customer_phone' => '+7 900 000 00 01'
]));
$response1 = curl_exec($ch);
curl_close($ch);
echo "Response: $response1\n\n";

// Test 2: Manual app_number
echo "Test 2: Manual app_number\n";
$ch = curl_init('http://localhost/api/applications.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'app_number' => 'CUSTOM-001',
    'city' => 'Москва',
    'point_a_city' => 'Москва',
    'point_a_address' => 'Тест адрес А',
    'point_b_city' => 'Москва',
    'point_b_address' => 'Тест адрес Б',
    'trip_date' => date('Y-m-d H:i:s'),
    'customer_name' => 'Тестовый клиент 2',
    'customer_phone' => '+7 900 000 00 02'
]));
$response2 = curl_exec($ch);
curl_close($ch);
echo "Response: $response2\n\n";

// Test 3: Multiple concurrent requests
echo "Test 3: Creating 5 applications concurrently\n";
$multiCurl = curl_multi_init();
$handles = [];

for ($i = 0; $i < 5; $i++) {
    $ch = curl_init('http://localhost/api/applications.php');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'city' => 'Москва',
        'point_a_city' => 'Москва',
        'point_a_address' => "Concurrent test address A-$i",
        'point_b_city' => 'Москва',
        'point_b_address' => "Concurrent test address B-$i",
        'trip_date' => date('Y-m-d H:i:s'),
        'customer_name' => "Concurrent test client $i",
        'customer_phone' => "+7 900 000 00 " . str_pad($i, 2, '0', STR_PAD_LEFT)
    ]));
    curl_multi_add_handle($multiCurl, $ch);
    $handles[] = $ch;
}

$running = null;
do {
    curl_multi_exec($multiCurl, $running);
    curl_multi_select($multiCurl);
} while ($running > 0);

foreach ($handles as $i => $ch) {
    $response = curl_multi_getcontent($ch);
    echo "Concurrent request $i: " . substr($response, 0, 100) . "...\n";
    curl_multi_remove_handle($multiCurl, $ch);
    curl_close($ch);
}
curl_multi_close($multiCurl);

echo "\nAll tests completed!\n";
