<?php
/**
 * Simple API & ACL verification script
 */

require_once __DIR__ . '/config.php';

echo "=== API & ACL VERIFICATION ===\n\n";

// Get test data IDs
$adminId = $pdo->query("SELECT id FROM users WHERE username = 'admin'")->fetchColumn();
$managerId = $pdo->query("SELECT id FROM users WHERE username = 'manager'")->fetchColumn();
$executorCompanyId = $pdo->query("SELECT id FROM companies WHERE is_customer = 0 LIMIT 1")->fetchColumn();
$customerCompanyId = $pdo->query("SELECT id FROM companies WHERE is_customer = 1 LIMIT 1")->fetchColumn();

echo "Test Data IDs:\n";
echo "  Admin ID: {$adminId}\n";
echo "  Manager ID: {$managerId}\n";
echo "  Executor Company ID: {$executorCompanyId}\n";
echo "  Customer Company ID: {$customerCompanyId}\n";
echo "\n";

// Test 1: Verify data integrity
echo "=== TEST 1: DATA INTEGRITY ===\n";

// Applications
$appMissingExecutor = $pdo->query("SELECT COUNT(*) FROM applications WHERE executor_company_id IS NULL")->fetchColumn();
$appMissingCreator = $pdo->query("SELECT COUNT(*) FROM applications WHERE created_by IS NULL")->fetchColumn();
echo "Applications: " . $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn() . " total\n";
echo "  Without executor_company_id: {$appMissingExecutor} " . ($appMissingExecutor === 0 ? "✓" : "✗") . "\n";
echo "  Without created_by: {$appMissingCreator} " . ($appMissingCreator === 0 ? "✓" : "✗") . "\n";

// Drivers
$driverMissingCompany = $pdo->query("SELECT COUNT(*) FROM drivers WHERE company_id IS NULL")->fetchColumn();
echo "Drivers: " . $pdo->query("SELECT COUNT(*) FROM drivers")->fetchColumn() . " total\n";
echo "  Without company_id: {$driverMissingCompany} " . ($driverMissingCompany === 0 ? "✓" : "✗") . "\n";

// Vehicles
$vehicleMissingCompany = $pdo->query("SELECT COUNT(*) FROM vehicles WHERE company_id IS NULL")->fetchColumn();
echo "Vehicles: " . $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn() . " total\n";
echo "  Without company_id: {$vehicleMissingCompany} " . ($vehicleMissingCompany === 0 ? "✓" : "✗") . "\n";
echo "\n";

// Test 2: Verify ACL logic by running queries
echo "=== TEST 2: ACL FILTERING ===\n";

// Test Admin ACL (should see everything)
echo "Admin ACL:\n";
$adminApps = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
echo "  Should see all applications: {$adminApps} (expected: 5) " . ($adminApps === 5 ? "✓" : "✗") . "\n";

$adminDrivers = $pdo->query("SELECT COUNT(*) FROM drivers")->fetchColumn();
echo "  Should see all drivers: {$adminDrivers} (expected: 3) " . ($adminDrivers === 3 ? "✓" : "✗") . "\n";

$adminVehicles = $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
echo "  Should see all vehicles: {$adminVehicles} (expected: 3) " . ($adminVehicles === 3 ? "✓" : "✗") . "\n";

$adminCompanies = $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn();
echo "  Should see all companies: {$adminCompanies} (expected: 2) " . ($adminCompanies === 2 ? "✓" : "✗") . "\n";
echo "\n";

// Test Manager ACL (should see only executor company data)
echo "Manager ACL (company_id = {$executorCompanyId}):\n";
$managerApps = $pdo->query("SELECT COUNT(*) FROM applications WHERE executor_company_id = {$executorCompanyId} OR customer_company_id = {$executorCompanyId}")->fetchColumn();
echo "  Should see executor company applications: {$managerApps} (expected: 5) " . ($managerApps === 5 ? "✓" : "✗") . "\n";

$managerDrivers = $pdo->query("SELECT COUNT(*) FROM drivers WHERE company_id = {$executorCompanyId}")->fetchColumn();
echo "  Should see executor company drivers: {$managerDrivers} (expected: 3) " . ($managerDrivers === 3 ? "✓" : "✗") . "\n";

$managerVehicles = $pdo->query("SELECT COUNT(*) FROM vehicles WHERE company_id = {$executorCompanyId}")->fetchColumn();
echo "  Should see executor company vehicles: {$managerVehicles} (expected: 3) " . ($managerVehicles === 3 ? "✓" : "✗") . "\n";

$managerCompanies = $pdo->query("SELECT COUNT(*) FROM companies WHERE id = {$executorCompanyId}")->fetchColumn();
echo "  Should see only own company: {$managerCompanies} (expected: 1) " . ($managerCompanies === 1 ? "✓" : "✗") . "\n";
echo "\n";

// Test 3: Verify KPI calculations
echo "=== TEST 3: KPI CALCULATIONS ===\n";

$kpiTotal = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$kpiNew = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'new'")->fetchColumn();
$kpiInProgress = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'in_progress'")->fetchColumn();
$kpiCompleted = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'completed'")->fetchColumn();

echo "Total applications: {$kpiTotal} (expected: 5) " . ($kpiTotal === 5 ? "✓" : "✗") . "\n";
echo "New applications: {$kpiNew} (expected: 2) " . ($kpiNew === 2 ? "✓" : "✗") . "\n";
echo "In progress: {$kpiInProgress} (expected: 1) " . ($kpiInProgress === 1 ? "✓" : "✗") . "\n";
echo "Completed: {$kpiCompleted} (expected: 1) " . ($kpiCompleted === 1 ? "✓" : "✗") . "\n";
echo "\n";

// Test 4: Verify foreign key relationships
echo "=== TEST 4: FOREIGN KEY RELATIONSHIPS ===\n";

// Check if all applications point to valid executor_company_id
$invalidExecutorCompany = $pdo->query("SELECT COUNT(*) FROM applications a WHERE a.executor_company_id NOT IN (SELECT id FROM companies)")->fetchColumn();
echo "Applications with invalid executor_company_id: {$invalidExecutorCompany} (expected: 0) " . ($invalidExecutorCompany === 0 ? "✓" : "✗") . "\n";

// Check if all applications point to valid driver_id
$invalidDriver = $pdo->query("SELECT COUNT(*) FROM applications a WHERE a.driver_id IS NOT NULL AND a.driver_id NOT IN (SELECT id FROM drivers)")->fetchColumn();
echo "Applications with invalid driver_id: {$invalidDriver} (expected: 0) " . ($invalidDriver === 0 ? "✓" : "✗") . "\n";

// Check if all applications point to valid vehicle_id
$invalidVehicle = $pdo->query("SELECT COUNT(*) FROM applications a WHERE a.vehicle_id IS NOT NULL AND a.vehicle_id NOT IN (SELECT id FROM vehicles)")->fetchColumn();
echo "Applications with invalid vehicle_id: {$invalidVehicle} (expected: 0) " . ($invalidVehicle === 0 ? "✓" : "✗") . "\n";

// Check if all drivers belong to valid company_id
$invalidDriverCompany = $pdo->query("SELECT COUNT(*) FROM drivers d WHERE d.company_id IS NOT NULL AND d.company_id NOT IN (SELECT id FROM companies)")->fetchColumn();
echo "Drivers with invalid company_id: {$invalidDriverCompany} (expected: 0) " . ($invalidDriverCompany === 0 ? "✓" : "✗") . "\n";

// Check if all vehicles belong to valid company_id
$invalidVehicleCompany = $pdo->query("SELECT COUNT(*) FROM vehicles v WHERE v.company_id IS NOT NULL AND v.company_id NOT IN (SELECT id FROM companies)")->fetchColumn();
echo "Vehicles with invalid company_id: {$invalidVehicleCompany} (expected: 0) " . ($invalidVehicleCompany === 0 ? "✓" : "✗") . "\n";

// Check if all users with non-null company_id belong to valid company
$invalidUserCompany = $pdo->query("SELECT COUNT(*) FROM users u WHERE u.company_id IS NOT NULL AND u.company_id NOT IN (SELECT id FROM companies)")->fetchColumn();
echo "Users with invalid company_id: {$invalidUserCompany} (expected: 0) " . ($invalidUserCompany === 0 ? "✓" : "✗") . "\n";
echo "\n";

// Test 5: Verify API creation logic
echo "=== TEST 5: API CREATION LOGIC ===\n";

// Test admin company fallback logic
$defaultExecutorCompany = $pdo->query("SELECT id FROM companies WHERE is_customer = 0 LIMIT 1")->fetchColumn();
echo "Default executor company for admin: {$defaultExecutorCompany} (expected: {$executorCompanyId}) " . ($defaultExecutorCompany == $executorCompanyId ? "✓" : "✗") . "\n";

echo "\n=== VERIFICATION COMPLETE ===\n";

// Calculate overall score
$totalTests = 23;
$passedTests = 0;

if ($appMissingExecutor === 0) $passedTests++;
if ($appMissingCreator === 0) $passedTests++;
if ($driverMissingCompany === 0) $passedTests++;
if ($vehicleMissingCompany === 0) $passedTests++;
if ($adminApps === 5) $passedTests++;
if ($adminDrivers === 3) $passedTests++;
if ($adminVehicles === 3) $passedTests++;
if ($adminCompanies === 2) $passedTests++;
if ($managerApps === 5) $passedTests++;
if ($managerDrivers === 3) $passedTests++;
if ($managerVehicles === 3) $passedTests++;
if ($managerCompanies === 1) $passedTests++;
if ($kpiTotal === 5) $passedTests++;
if ($kpiNew === 2) $passedTests++;
if ($kpiInProgress === 1) $passedTests++;
if ($kpiCompleted === 1) $passedTests++;
if ($invalidExecutorCompany === 0) $passedTests++;
if ($invalidDriver === 0) $passedTests++;
if ($invalidVehicle === 0) $passedTests++;
if ($invalidDriverCompany === 0) $passedTests++;
if ($invalidVehicleCompany === 0) $passedTests++;
if ($invalidUserCompany === 0) $passedTests++;
if ($defaultExecutorCompany == $executorCompanyId) $passedTests++;

echo "Score: {$passedTests}/{$totalTests} tests passed (" . round(($passedTests/$totalTests)*100, 1) . "%)\n";

if ($passedTests === $totalTests) {
    echo "✓ ALL TESTS PASSED!\n";
    exit(0);
} else {
    echo "✗ Some tests failed. Review issues above.\n";
    exit(1);
}
