<?php
/**
 * Update users table structure
 */

require_once __DIR__ . '/config.php';

echo "=== Updating users table structure ===\n\n";

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Get current columns
    $columns = $conn->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_ASSOC);
    $existingColumns = array_column($columns, 'Field');
    
    echo "Existing columns: " . implode(', ', $existingColumns) . "\n\n";
    
    // Add columns if they don't exist
    $columnsToAdd = [
        'first_name' => "ALTER TABLE users ADD COLUMN first_name VARCHAR(100) DEFAULT NULL AFTER id",
        'last_name' => "ALTER TABLE users ADD COLUMN last_name VARCHAR(100) DEFAULT NULL AFTER first_name",
        'patronymic' => "ALTER TABLE users ADD COLUMN patronymic VARCHAR(100) DEFAULT NULL AFTER last_name",
        'company_id' => "ALTER TABLE users ADD COLUMN company_id INT DEFAULT NULL AFTER patronymic",
        'phone' => "ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER email"
    ];
    
    foreach ($columnsToAdd as $columnName => $sql) {
        if (!in_array($columnName, $existingColumns)) {
            echo "Adding column: $columnName\n";
            try {
                $conn->exec($sql);
                echo "  ✓ Added\n";
            } catch (PDOException $e) {
                echo "  ✗ Error: " . $e->getMessage() . "\n";
            }
        } else {
            echo "Column $columnName already exists, skipping\n";
        }
    }
    
    echo "\n=== Update completed! ===\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
