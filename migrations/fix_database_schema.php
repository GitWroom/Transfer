<?php
/**
 * Migration to fix database schema inconsistencies
 * 
 * This migration:
 * 1. Adds missing columns to applications table
 * 2. Adds email column to drivers table
 * 3. Ensures all field names are consistent
 * 4. Adds indexes for better performance
 */

require_once __DIR__ . '/../config.php';

echo "=== Running Database Schema Fixes ===\n\n";

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Disable foreign key checks temporarily
    $conn->exec('SET FOREIGN_KEY_CHECKS = 0');
    
    // 1. Fix applications table
    echo "Checking applications table...\n";
    
    $columns = $conn->query("SHOW COLUMNS FROM applications")->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($columns, 'Field');
    
    // Add application_number as alias for app_number if missing
    if (!in_array('application_number', $columnNames)) {
        echo "  - Adding application_number column\n";
        $conn->exec("ALTER TABLE applications ADD COLUMN application_number VARCHAR(50)");
    }
    
    // Add order_amount if missing
    if (!in_array('order_amount', $columnNames)) {
        echo "  - Adding order_amount column\n";
        $conn->exec("ALTER TABLE applications ADD COLUMN order_amount DECIMAL(10,2) DEFAULT 0");
    }
    
    // Add payment_status if missing
    if (!in_array('payment_status', $columnNames)) {
        echo "  - Adding payment_status column\n";
        $conn->exec("ALTER TABLE applications ADD COLUMN payment_status VARCHAR(50) DEFAULT 'pending'");
    }
    
    // Add is_active if missing
    if (!in_array('is_active', $columnNames)) {
        echo "  - Adding is_active column\n";
        $conn->exec("ALTER TABLE applications ADD COLUMN is_active TINYINT DEFAULT 1");
    }
    
    // Sync application_number with app_number
    echo "  - Syncing application_number with app_number\n";
    $conn->exec("UPDATE applications SET application_number = app_number WHERE application_number IS NULL OR application_number = ''");
    
    // Set default values for order_amount from customer_cost
    echo "  - Setting order_amount from customer_cost where applicable\n";
    $conn->exec("UPDATE applications SET order_amount = customer_cost WHERE order_amount = 0 AND customer_cost > 0");
    
    echo "  ✓ Applications table updated\n\n";
    
    // 2. Fix drivers table
    echo "Checking drivers table...\n";
    
    $columns = $conn->query("SHOW COLUMNS FROM drivers")->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($columns, 'Field');
    
    // Add email if missing
    if (!in_array('email', $columnNames)) {
        echo "  - Adding email column\n";
        $conn->exec("ALTER TABLE drivers ADD COLUMN email VARCHAR(255)");
    }
    
    // Standardize license_expiry field name
    if (in_array('license_expiry', $columnNames) && !in_array('license_expiry_date', $columnNames)) {
        echo "  - Renaming license_expiry to license_expiry_date\n";
        $conn->exec("ALTER TABLE drivers CHANGE COLUMN license_expiry license_expiry_date DATE");
    } elseif (!in_array('license_expiry_date', $columnNames) && !in_array('license_expiry', $columnNames)) {
        echo "  - Adding license_expiry_date column\n";
        $conn->exec("ALTER TABLE drivers ADD COLUMN license_expiry_date DATE");
    }
    
    // Ensure status column has proper values
    echo "  - Ensuring status column exists\n";
    if (!in_array('status', $columnNames)) {
        $conn->exec("ALTER TABLE drivers ADD COLUMN status VARCHAR(50) DEFAULT 'active'");
    }
    
    echo "  ✓ Drivers table updated\n\n";
    
    // 3. Fix vehicles table
    echo "Checking vehicles table...\n";
    
    $columns = $conn->query("SHOW COLUMNS FROM vehicles")->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($columns, 'Field');
    
    // Ensure passenger_seats has default value
    if (in_array('passenger_seats', $columnNames)) {
        echo "  - Ensuring passenger_seats has default value\n";
        $conn->exec("ALTER TABLE vehicles MODIFY COLUMN passenger_seats INT DEFAULT 4");
    } elseif (in_array('seats', $columnNames)) {
        echo "  - Renaming seats to passenger_seats\n";
        $conn->exec("ALTER TABLE vehicles CHANGE COLUMN seats passenger_seats INT DEFAULT 4");
    }
    
    echo "  ✓ Vehicles table updated\n\n";
    
    // 4. Add indexes for better performance
    echo "Adding indexes for better performance...\n";
    
    // Helper function to check if index exists
    $indexExists = function($table, $indexName) use ($conn) {
        $stmt = $conn->prepare("SHOW INDEX FROM $table WHERE Key_name = ?");
        $stmt->execute([$indexName]);
        return $stmt->rowCount() > 0;
    };
    
    try {
        if (!$indexExists('applications', 'idx_applications_trip_date')) {
            $conn->exec("CREATE INDEX idx_applications_trip_date ON applications(trip_date)");
            echo "  - Added index on applications.trip_date\n";
        }
    } catch (Exception $e) {
        echo "  - Warning: Could not create index on applications.trip_date: " . $e->getMessage() . "\n";
    }
    
    try {
        if (!$indexExists('applications', 'idx_applications_status')) {
            $conn->exec("CREATE INDEX idx_applications_status ON applications(status)");
            echo "  - Added index on applications.status\n";
        }
    } catch (Exception $e) {
        echo "  - Warning: Could not create index on applications.status: " . $e->getMessage() . "\n";
    }
    
    try {
        if (!$indexExists('applications', 'idx_applications_payment_status')) {
            $conn->exec("CREATE INDEX idx_applications_payment_status ON applications(payment_status)");
            echo "  - Added index on applications.payment_status\n";
        }
    } catch (Exception $e) {
        echo "  - Warning: Could not create index on applications.payment_status: " . $e->getMessage() . "\n";
    }
    
    try {
        if (!$indexExists('drivers', 'idx_drivers_status')) {
            $conn->exec("CREATE INDEX idx_drivers_status ON drivers(status)");
            echo "  - Added index on drivers.status\n";
        }
    } catch (Exception $e) {
        echo "  - Warning: Could not create index on drivers.status: " . $e->getMessage() . "\n";
    }
    
    try {
        if (!$indexExists('vehicles', 'idx_vehicles_status')) {
            $conn->exec("CREATE INDEX idx_vehicles_status ON vehicles(status)");
            echo "  - Added index on vehicles.status\n";
        }
    } catch (Exception $e) {
        echo "  - Warning: Could not create index on vehicles.status: " . $e->getMessage() . "\n";
    }
    
    echo "  ✓ Indexes added\n\n";
    
    // Re-enable foreign key checks
    $conn->exec('SET FOREIGN_KEY_CHECKS = 1');
    
    echo "\n=== Database schema fixes completed successfully! ===\n";
    
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
