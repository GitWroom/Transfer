<?php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';

session_start();

echo "<h1>Admin Session Debug</h1>";
echo "<h2>Session Data:</h2>";
echo "<pre>";
echo "user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
echo "user_role: " . ($_SESSION['user_role'] ?? 'NOT SET') . "\n";
echo "company_id: " . ($_SESSION['company_id'] ?? 'NOT SET') . "\n";
echo "</pre>";

try {
    $conn = Database::getInstance()->getConnection();
    
    // Check admin users
    echo "<h2>Database Users (Admin):</h2>";
    $stmt = $conn->query("SELECT id, username, role, company_id FROM users WHERE role = 'admin'");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($admins);
    echo "</pre>";
    
    // Check applications count for admin
    echo "<h2>Applications Total Count:</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as count FROM applications");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Applications total: " . $count['count'] . "<br>";
    
    // Check drivers count
    $stmt = $conn->query("SELECT COUNT(*) as count FROM drivers WHERE status != 'deleted'");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Drivers total: " . $count['count'] . "<br>";
    
    // Check vehicles count
    $stmt = $conn->query("SELECT COUNT(*) as count FROM vehicles WHERE status != 'deleted'");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Vehicles total: " . $count['count'] . "<br>";
    
    echo "<h2>Recent Applications:</h2>";
    $stmt = $conn->query("SELECT id, trip_date, point_a_address, point_b_address, customer_name, executor_company_id, customer_company_id, driver_id, vehicle_id, status FROM applications ORDER BY trip_date DESC LIMIT 5");
    $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($apps);
    echo "</pre>";
    
    // Test API endpoints
    echo "<h2>API Response Test (as admin):</h2>";
    
    $apiBase = $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'];
    
    // Test applications API
    $ch = curl_init($apiBase . '/api/applications.php?list=1');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
    $response = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($response, true);
    echo "Applications API - Items count: " . count($data['items'] ?? []) . "<br>";
    echo "Success: " . ($data['success'] ? 'YES' : 'NO') . "<br>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>