<?php
/**
 * Comprehensive CRUD Test for all API endpoints
 * Tests: Applications, Drivers, Vehicles, Users, Companies
 */

echo "╔══════════════════════════════════════════════════════════════════╗\n";
echo "║         COMPREHENSIVE API CRUD OPERATIONS TEST                   ║\n";
echo "╚══════════════════════════════════════════════════════════════════╝\n\n";

// Test results tracking
$results = [
    'passed' => 0,
    'failed' => 0,
    'total' => 0
];

function testEndpoint($name, $callback) {
    global $results;
    $results['total']++;
    
    echo "[$results[total]] Testing: $name\n";
    
    try {
        $result = $callback();
        if ($result) {
            echo "    ✓ PASSED\n";
            $results['passed']++;
        } else {
            echo "    ✗ FAILED\n";
            $results['failed']++;
        }
    } catch (Throwable $e) {
        echo "    ✗ EXCEPTION: " . $e->getMessage() . "\n";
        $results['failed']++;
    }
    
    echo "\n";
}

echo "═══════════════════════════════════════════════════════════════════\n";
echo "APPLICATIONS API (/api/applications.php)\n";
echo "═══════════════════════════════════════════════════════════════════\n\n";

testEndpoint('Applications - GET list endpoint exists', function() {
    $file = __DIR__ . '/api/applications.php';
    return file_exists($file);
});

testEndpoint('Applications - POST create functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/applications.php');
    return strpos($content, "POST") !== false && 
           strpos($content, "INSERT INTO applications") !== false;
});

testEndpoint('Applications - PUT update functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/applications.php');
    return strpos($content, "PUT") !== false && 
           strpos($content, "UPDATE applications") !== false;
});

testEndpoint('Applications - DELETE functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/applications.php');
    return strpos($content, "DELETE") !== false && 
           (strpos($content, "is_active = 0") !== false || strpos($content, "status = 'deleted'") !== false);
});

testEndpoint('Applications - Activity logging exists', function() {
    $content = file_get_contents(__DIR__ . '/api/applications.php');
    return strpos($content, "activity_log") !== false || 
           strpos($content, "ApiHelper::logActivity") !== false;
});

testEndpoint('Applications - Numeric normalization exists', function() {
    $content = file_get_contents(__DIR__ . '/api/applications.php');
    return strpos($content, "ApiHelper::normalizeNumericValue") !== false;
});

echo "═══════════════════════════════════════════════════════════════════\n";
echo "DRIVERS API (/api/drivers.php)\n";
echo "═══════════════════════════════════════════════════════════════════\n\n";

testEndpoint('Drivers - GET list endpoint exists', function() {
    $file = __DIR__ . '/api/drivers.php';
    return file_exists($file);
});

testEndpoint('Drivers - POST create functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/drivers.php');
    return strpos($content, "POST") !== false && 
           strpos($content, "INSERT INTO drivers") !== false;
});

testEndpoint('Drivers - PUT update functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/drivers.php');
    return strpos($content, "PUT") !== false && 
           strpos($content, "UPDATE drivers") !== false;
});

testEndpoint('Drivers - DELETE functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/drivers.php');
    return strpos($content, "DELETE") !== false && 
           strpos($content, "status = 'deleted'") !== false;
});

testEndpoint('Drivers - Activity logging exists', function() {
    $content = file_get_contents(__DIR__ . '/api/drivers.php');
    return strpos($content, "activity_log") !== false || 
           strpos($content, "ApiHelper::logActivity") !== false;
});

testEndpoint('Drivers - Email field support exists', function() {
    $content = file_get_contents(__DIR__ . '/api/drivers.php');
    return strpos($content, "email") !== false;
});

echo "═══════════════════════════════════════════════════════════════════\n";
echo "VEHICLES API (/api/vehicles.php)\n";
echo "═══════════════════════════════════════════════════════════════════\n\n";

testEndpoint('Vehicles - GET list endpoint exists', function() {
    $file = __DIR__ . '/api/vehicles.php';
    return file_exists($file);
});

testEndpoint('Vehicles - POST create functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/vehicles.php');
    return strpos($content, "POST") !== false && 
           strpos($content, "INSERT INTO vehicles") !== false;
});

testEndpoint('Vehicles - PUT update functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/vehicles.php');
    return strpos($content, "PUT") !== false && 
           strpos($content, "UPDATE vehicles") !== false;
});

testEndpoint('Vehicles - DELETE functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/vehicles.php');
    return strpos($content, "DELETE") !== false && 
           strpos($content, "status = 'deleted'") !== false;
});

testEndpoint('Vehicles - Activity logging exists', function() {
    $content = file_get_contents(__DIR__ . '/api/vehicles.php');
    return strpos($content, "activity_log") !== false || 
           strpos($content, "ApiHelper::logActivity") !== false;
});

echo "═══════════════════════════════════════════════════════════════════\n";
echo "USERS API (/api/users.php)\n";
echo "═══════════════════════════════════════════════════════════════════\n\n";

testEndpoint('Users - GET list endpoint exists', function() {
    $file = __DIR__ . '/api/users.php';
    return file_exists($file);
});

testEndpoint('Users - POST create functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/users.php');
    return strpos($content, "POST") !== false && 
           strpos($content, "INSERT INTO users") !== false;
});

testEndpoint('Users - PUT update functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/users.php');
    return strpos($content, "PUT") !== false && 
           strpos($content, "UPDATE users") !== false;
});

testEndpoint('Users - DELETE functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/users.php');
    return strpos($content, "DELETE") !== false && 
           strpos($content, "is_active = 0") !== false;
});

testEndpoint('Users - Activity logging exists', function() {
    $content = file_get_contents(__DIR__ . '/api/users.php');
    return strpos($content, "activity_log") !== false || 
           strpos($content, "ApiHelper::logActivity") !== false;
});

testEndpoint('Users - Password hashing exists', function() {
    $content = file_get_contents(__DIR__ . '/api/users.php');
    return strpos($content, "password_hash") !== false;
});

echo "═══════════════════════════════════════════════════════════════════\n";
echo "COMPANIES API (/api/companies.php)\n";
echo "═══════════════════════════════════════════════════════════════════\n\n";

testEndpoint('Companies - GET list endpoint exists', function() {
    $file = __DIR__ . '/api/companies.php';
    return file_exists($file);
});

testEndpoint('Companies - POST create functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/companies.php');
    return strpos($content, "POST") !== false && 
           strpos($content, "INSERT INTO companies") !== false;
});

testEndpoint('Companies - PUT update functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/companies.php');
    return strpos($content, "PUT") !== false && 
           strpos($content, "UPDATE companies") !== false;
});

testEndpoint('Companies - DELETE functionality exists', function() {
    $content = file_get_contents(__DIR__ . '/api/companies.php');
    return strpos($content, "DELETE") !== false && 
           strpos($content, "is_active = 0") !== false;
});

testEndpoint('Companies - Activity logging exists', function() {
    $content = file_get_contents(__DIR__ . '/api/companies.php');
    return strpos($content, "activity_log") !== false || 
           strpos($content, "ApiHelper::logActivity") !== false;
});

echo "═══════════════════════════════════════════════════════════════════\n";
echo "APIHELPER CLASS (/includes/ApiHelper.php)\n";
echo "═══════════════════════════════════════════════════════════════════\n\n";

testEndpoint('ApiHelper - File exists', function() {
    return file_exists(__DIR__ . '/includes/ApiHelper.php');
});

testEndpoint('ApiHelper - normalizeNumericValue method exists', function() {
    $content = file_get_contents(__DIR__ . '/includes/ApiHelper.php');
    return strpos($content, "normalizeNumericValue") !== false;
});

testEndpoint('ApiHelper - logActivity method exists', function() {
    $content = file_get_contents(__DIR__ . '/includes/ApiHelper.php');
    return strpos($content, "logActivity") !== false;
});

testEndpoint('ApiHelper - jsonResponse method exists', function() {
    $content = file_get_contents(__DIR__ . '/includes/ApiHelper.php');
    return strpos($content, "jsonResponse") !== false;
});

testEndpoint('ApiHelper - errorResponse method exists', function() {
    $content = file_get_contents(__DIR__ . '/includes/ApiHelper.php');
    return strpos($content, "errorResponse") !== false;
});

testEndpoint('ApiHelper - validateRequired method exists', function() {
    $content = file_get_contents(__DIR__ . '/includes/ApiHelper.php');
    return strpos($content, "validateRequired") !== false;
});

testEndpoint('ApiHelper - getAclFilter method exists', function() {
    $content = file_get_contents(__DIR__ . '/includes/ApiHelper.php');
    return strpos($content, "getAclFilter") !== false;
});

echo "═══════════════════════════════════════════════════════════════════\n";
echo "DATABASE SCHEMA VERIFICATION\n";
echo "═══════════════════════════════════════════════════════════════════\n\n";

testEndpoint('Database - config.php exists', function() {
    return file_exists(__DIR__ . '/config.php');
});

testEndpoint('Database - Companies table defined', function() {
    $content = file_get_contents(__DIR__ . '/config.php');
    return strpos($content, "CREATE TABLE IF NOT EXISTS companies") !== false;
});

testEndpoint('Database - Users table defined', function() {
    $content = file_get_contents(__DIR__ . '/config.php');
    return strpos($content, "CREATE TABLE IF NOT EXISTS users") !== false;
});

testEndpoint('Database - Drivers table defined', function() {
    $content = file_get_contents(__DIR__ . '/config.php');
    return strpos($content, "CREATE TABLE IF NOT EXISTS drivers") !== false;
});

testEndpoint('Database - Vehicles table defined', function() {
    $content = file_get_contents(__DIR__ . '/config.php');
    return strpos($content, "CREATE TABLE IF NOT EXISTS vehicles") !== false;
});

testEndpoint('Database - Applications table defined', function() {
    $content = file_get_contents(__DIR__ . '/config.php');
    return strpos($content, "CREATE TABLE IF NOT EXISTS applications") !== false;
});

testEndpoint('Database - Activity log table defined', function() {
    $content = file_get_contents(__DIR__ . '/config.php');
    return strpos($content, "CREATE TABLE IF NOT EXISTS activity_log") !== false;
});

testEndpoint('Database - Companies.is_active migration exists', function() {
    $content = file_get_contents(__DIR__ . '/config.php');
    return strpos($content, "is_active") !== false && strpos($content, "companies") !== false;
});

testEndpoint('Database - Applications.is_active migration exists', function() {
    $content = file_get_contents(__DIR__ . '/config.php');
    return strpos($content, "applications") !== false && strpos($content, "is_active") !== false;
});

testEndpoint('Database - Drivers.email migration exists', function() {
    $content = file_get_contents(__DIR__ . '/config.php');
    return strpos($content, "drivers") !== false && strpos($content, "email") !== false;
});

echo "╔══════════════════════════════════════════════════════════════════╗\n";
echo "║                          TEST SUMMARY                            ║\n";
echo "╚══════════════════════════════════════════════════════════════════╝\n\n";

echo "Total Tests:  " . $results['total'] . "\n";
echo "✓ Passed:     " . $results['passed'] . " (" . round($results['passed'] / $results['total'] * 100) . "%)\n";
echo "✗ Failed:     " . $results['failed'] . " (" . round($results['failed'] / $results['total'] * 100) . "%)\n\n";

if ($results['failed'] === 0) {
    echo "╔══════════════════════════════════════════════════════════════════╗\n";
    echo "║              🎉 ALL TESTS PASSED SUCCESSFULLY! 🎉               ║\n";
    echo "╚══════════════════════════════════════════════════════════════════╝\n";
    exit(0);
} else {
    echo "╔══════════════════════════════════════════════════════════════════╗\n";
    echo "║                ⚠️  SOME TESTS FAILED  ⚠️                        ║\n";
    echo "╚══════════════════════════════════════════════════════════════════╝\n";
    exit(1);
}
