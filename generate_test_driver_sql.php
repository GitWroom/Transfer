<?php
/**
 * Generate SQL file for creating test driver account
 * This generates the proper password hash and creates the SQL file
 */

echo "=== GENERATING TEST DRIVER SQL ===\n\n";

// Generate password hash for 'driver123'
$passwordHash = password_hash('driver123', PASSWORD_DEFAULT);

echo "✅ Password hash generated: " . substr($passwordHash, 0, 20) . "...\n\n";

// Generate SQL content
$sql = "-- ============================================
-- Create Test Driver Account: driver@test.com
-- ============================================
-- Generated: " . date('Y-m-d H:i:s') . "
-- Password hash generated using PHP password_hash()
-- ============================================

-- Get executor company ID
SET @company_id = (SELECT id FROM companies WHERE is_customer = 0 LIMIT 1);

-- Verify executor company exists
SELECT IFNULL(@company_id, 'ERROR: No executor company found') AS executor_company_id;

-- ============================================
-- 1. Create User Account
-- ============================================
-- Password hash for 'driver123' (bcrypt)
SET @password_hash = '{$passwordHash}';

-- Check if user already exists
SELECT COUNT(*) INTO @user_exists FROM users WHERE email = 'driver@test.com' OR username = 'driver';

-- Only create if doesn't exist
INSERT INTO users (
    username,
    email,
    password,
    password_hash,
    full_name,
    role,
    company_id,
    is_active,
    created_at
) SELECT
    'driver',
    'driver@test.com',
    @password_hash,
    @password_hash,
    'Test Driver',
    'driver',
    @company_id,
    1,
    NOW()
FROM DUAL
WHERE @user_exists = 0;

-- Get user ID (either newly created or existing)
SET @user_id = (SELECT id FROM users WHERE email = 'driver@test.com' OR username = 'driver' LIMIT 1);

-- ============================================
-- 2. Create Driver Record
-- ============================================
-- Check if driver record exists
SELECT COUNT(*) INTO @driver_exists FROM drivers WHERE user_id = @user_id;

-- Only create if doesn't exist
INSERT INTO drivers (
    user_id,
    company_id,
    full_name,
    phone,
    rating,
    status,
    created_at
) SELECT
    @user_id,
    @company_id,
    'Test Driver',
    '+7-900-000-0001',
    5.0,
    'active',
    NOW()
FROM DUAL
WHERE @driver_exists = 0;

-- ============================================
-- 3. Verification
-- ============================================
SELECT 
    IF(@user_exists = 0 AND @driver_exists = 0, 'CREATED', 'ALREADY_EXISTS') AS status,
    u.id AS user_id,
    u.username,
    u.email,
    u.role,
    d.id AS driver_id,
    d.full_name,
    d.phone,
    d.rating,
    d.status
FROM users u
LEFT JOIN drivers d ON u.id = d.user_id
WHERE u.email = 'driver@test.com' OR u.username = 'driver';

-- ============================================
-- Summary
-- ============================================
SELECT '============================================' AS '';
SELECT 'Test Driver Account' AS '';
SELECT IF(@user_exists = 0 AND @driver_exists = 0, 'Created Successfully', 'Already Existed') AS '';
SELECT '============================================' AS '';
SELECT '' AS '';
SELECT 'Credentials:' AS '';
SELECT CONCAT('  Email:    ', 'driver@test.com') AS '';
SELECT CONCAT('  Password: ', 'driver123') AS '';
SELECT CONCAT('  Username: ', 'driver') AS '';
SELECT CONCAT('  Role:     ', 'driver') AS '';
SELECT '' AS '';
SELECT 'Next Steps:' AS '';
SELECT '  1. Open login page: /login.php' AS '';
SELECT '  2. Login with: driver@test.com / driver123' AS '';
SELECT '  3. Access driver portal: /driver-portal/' AS '';
SELECT '' AS '';
";

// Write SQL file
$filename = __DIR__ . '/create_test_driver_account.sql';
file_put_contents($filename, $sql);

echo "✅ SQL file generated: {$filename}\n";
echo "\nTo execute this SQL:\n";
echo "  docker exec -i crm-db mysql -u crm_user -pcrm_password crm_proftransfer < {$filename}\n";
echo "  Or use the wrapper script: ./create_test_driver_account.sh\n\n";
