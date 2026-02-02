<?php
require_once __DIR__ . '/config.php';

try {
    $conn = Database::getInstance()->getConnection();
    
    echo "=== DATABASE CHECK ===\n\n";
    
    // Check applications
    echo "APPLICATIONS:\n";
    $stmt = $conn->query("SELECT COUNT(*) as count FROM applications");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total applications: " . $result['count'] . "\n";
    
    // Check drivers
    echo "\nDRIVERS:\n";
    $stmt = $conn->query("SELECT COUNT(*) as count FROM drivers WHERE status != 'deleted'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total drivers: " . $result['count'] . "\n";
    
    // Check vehicles
    echo "\nVEHICLES:\n";
    $stmt = $conn->query("SELECT COUNT(*) as count FROM vehicles WHERE status != 'deleted'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total vehicles: " . $result['count'] . "\n";
    
    // Check companies
    echo "\nCOMPANIES:\n";
    $stmt = $conn->query("SELECT id, name, is_customer FROM companies");
    $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Total companies: " . count($companies) . "\n";
    foreach ($companies as $c) {
        echo "  - " . $c['name'] . " (ID: " . $c['id'] . ", is_customer: " . $c['is_customer'] . ")\n";
    }
    
    // Check users
    echo "\nUSERS:\n";
    $stmt = $conn->query("SELECT id, username, role, company_id FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Total users: " . count($users) . "\n";
    foreach ($users as $u) {
        echo "  - " . $u['username'] . " (ID: " . $u['id'] . ", Role: " . $u['role'] . ", Company: " . ($u['company_id'] ?? 'NULL') . ")\n";
    }
    
    // Show sample applications with details
    if ($result['count'] > 0) {
        echo "\n=== SAMPLE APPLICATIONS ===\n";
        $stmt = $conn->query("SELECT 
            a.id, 
            a.trip_date, 
            a.point_a_address, 
            a.point_b_address, 
            a.customer_name, 
            a.executor_company_id, 
            a.customer_company_id, 
            a.driver_id, 
            a.vehicle_id, 
            a.status,
            d.full_name as driver_name
        FROM applications a 
        LEFT JOIN drivers d ON a.driver_id = d.id 
        ORDER BY a.trip_date DESC LIMIT 3");
        $sampleApps = $stmt->fetchAll(PDO::FETCH_ASSOC);
        print_r($sampleApps);
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}