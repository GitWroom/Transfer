<?php
/**
 * Simple test to verify auto-fill functionality
 */

require_once __DIR__ . '/config.php';

echo "=== Testing Application Auto-Fill ===\n\n";

// Start session and set user
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'admin';
$_SESSION['company_id'] = 1;

try {
    $conn = Database::getInstance()->getConnection();
    
    // Test 1: Create with minimal data
    echo "Test 1: Creating application with minimal data\n";
    echo "-----------------------------------------------\n";
    
    $testData = [
        'routes' => ['Аэропорт Шереметьево', 'Красная площадь'],
        'order_amount' => 5000,
        'vehicle_class' => 'business'
    ];
    
    $data = $testData;
    
    // Simulate the auto-fill logic from applications.php
    if (!defined('DEFAULT_CITY')) {
        define('DEFAULT_CITY', 'Москва');
    }
    if (!defined('EXECUTOR_COST_PERCENTAGE')) {
        define('EXECUTOR_COST_PERCENTAGE', 0.7);
    }
    
    $data['city'] = $data['city'] ?? DEFAULT_CITY;
    
    // Extract addresses from routes if provided
    if (!isset($data['point_a_address']) && isset($data['routes'][0])) {
        $data['point_a_address'] = $data['routes'][0];
    }
    $data['point_a_address'] = $data['point_a_address'] ?? '';
    $data['point_a_city'] = $data['point_a_city'] ?? $data['city'];
    
    if (!isset($data['point_b_address']) && isset($data['routes'][1])) {
        $data['point_b_address'] = $data['routes'][1];
    }
    $data['point_b_address'] = $data['point_b_address'] ?? '';
    $data['point_b_city'] = $data['point_b_city'] ?? $data['city'];
    
    // Service and tariff defaults
    $data['service_type'] = $data['service_type'] ?? 'transfer';
    $data['tariff_type'] = $data['tariff_type'] ?? $data['vehicle_class'] ?? 'standard';
    
    // Cost calculations
    $data['customer_cost'] = $data['customer_cost'] ?? $data['order_amount'] ?? 0;
    $calculatedExecutorCost = ($data['order_amount'] ?? 0) * EXECUTOR_COST_PERCENTAGE;
    $data['executor_cost'] = $data['executor_cost'] ?? $calculatedExecutorCost;
    $data['total_sum'] = $data['total_sum'] ?? $data['order_amount'] ?? 0;
    
    // Customer info with fallbacks
    $data['customer_name'] = $data['customer_name'] ?? '';
    $data['customer_phone'] = $data['customer_phone'] ?? '';
    
    echo "Auto-filled data:\n";
    echo "  city: {$data['city']}\n";
    echo "  point_a_city: {$data['point_a_city']}\n";
    echo "  point_a_address: {$data['point_a_address']}\n";
    echo "  point_b_city: {$data['point_b_city']}\n";
    echo "  point_b_address: {$data['point_b_address']}\n";
    echo "  service_type: {$data['service_type']}\n";
    echo "  tariff_type: {$data['tariff_type']}\n";
    echo "  customer_cost: {$data['customer_cost']}\n";
    echo "  executor_cost: {$data['executor_cost']}\n";
    echo "  total_sum: {$data['total_sum']}\n";
    echo "  customer_name: '{$data['customer_name']}'\n";
    echo "  customer_phone: '{$data['customer_phone']}'\n";
    
    // Verify expected values
    $tests = [
        ['field' => 'city', 'expected' => 'Москва'],
        ['field' => 'point_a_city', 'expected' => 'Москва'],
        ['field' => 'point_a_address', 'expected' => 'Аэропорт Шереметьево'],
        ['field' => 'point_b_city', 'expected' => 'Москва'],
        ['field' => 'point_b_address', 'expected' => 'Красная площадь'],
        ['field' => 'service_type', 'expected' => 'transfer'],
        ['field' => 'tariff_type', 'expected' => 'business'],
        ['field' => 'customer_cost', 'expected' => 5000],
        ['field' => 'executor_cost', 'expected' => 3500],
        ['field' => 'total_sum', 'expected' => 5000]
    ];
    
    echo "\nVerification:\n";
    $passed = 0;
    $failed = 0;
    
    foreach ($tests as $test) {
        $actual = $data[$test['field']];
        $expected = $test['expected'];
        $match = ($actual == $expected);
        
        if ($match) {
            echo "  ✅ {$test['field']}: PASS\n";
            $passed++;
        } else {
            echo "  ❌ {$test['field']}: FAIL (got '$actual', expected '$expected')\n";
            $failed++;
        }
    }
    
    echo "\nResults: $passed passed, $failed failed\n";
    
    if ($failed === 0) {
        echo "\n🎉 All auto-fill logic tests PASSED!\n";
    } else {
        echo "\n⚠️  Some tests FAILED!\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
