<?php
// Test API endpoints directly to diagnose any issues

// Set up a mock session for admin user
$_SESSION = [
    'user_id' => 1,
    'user_role' => 'admin',
    'company_id' => null
];

echo "=== Testing API Endpoints as Admin ===\n\n";

// Test applications API
ob_start();
$_GET['list'] = 1;
$_SERVER['REQUEST_METHOD'] = 'GET';
include('/home/engine/project/api/applications.php');
$output = ob_get_clean();
echo "Applications API Response:\n";
echo $output . "\n";
$data = json_decode($output, true);
echo "Items found: " . count($data['items'] ?? []) . "\n\n";

// Test drivers API
ob_start();
$_GET['list'] = 1;
include('/home/engine/project/api/drivers.php');
$output = ob_get_clean();
echo "Drivers API Response:\n";
echo $output . "\n";
$data = json_decode($output, true);
echo "Items found: " . count($data['items'] ?? []) . "\n\n";

// Test vehicles API
ob_start();
$_GET['list'] = 1;
include('/home/engine/project/api/vehicles.php');
$output = ob_get_clean();
echo "Vehicles API Response:\n";
echo $output . "\n";
$data = json_decode($output, true);
echo "Items found: " . count($data['items'] ?? []) . "\n\n";

// Test companies API
ob_start();
$_GET['list'] = 1;
include('/home/engine/project/api/companies.php');
$output = ob_get_clean();
echo "Companies API Response:\n";
echo $output . "\n";
$data = json_decode($output, true);
echo "Items found: " . count($data['items'] ?? []) . "\n\n";
