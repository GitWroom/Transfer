<?php
/**
 * Migration: Add comprehensive driver fields
 * Date: 2026-01-23
 * Description: Add all required fields for complete driver management
 */

require_once __DIR__ . '/../config.php';

try {
    $conn = Database::getInstance()->getConnection();
    
    echo "Starting drivers table migration...\n";
    
    // Check if drivers table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'drivers'");
    if ($tableCheck->rowCount() == 0) {
        echo "Error: drivers table does not exist\n";
        exit(1);
    }
    
    // Get existing columns
    $stmt = $conn->query("SHOW COLUMNS FROM drivers");
    $existingColumns = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existingColumns[] = $row['Field'];
    }
    
    // Define new columns to add
    $columnsToAdd = [
        // Personal info
        ['name' => 'first_name', 'definition' => 'VARCHAR(100) DEFAULT NULL AFTER full_name'],
        ['name' => 'last_name', 'definition' => 'VARCHAR(100) DEFAULT NULL AFTER full_name'],
        ['name' => 'middle_name', 'definition' => 'VARCHAR(100) DEFAULT NULL AFTER first_name'],
        ['name' => 'additional_phone', 'definition' => 'VARCHAR(20) DEFAULT NULL AFTER phone'],
        
        // Location
        ['name' => 'city', 'definition' => 'VARCHAR(100) DEFAULT NULL'],
        ['name' => 'region', 'definition' => 'VARCHAR(100) DEFAULT NULL'],
        ['name' => 'address', 'definition' => 'TEXT DEFAULT NULL'],
        
        // Passport
        ['name' => 'passport_series', 'definition' => 'VARCHAR(20) DEFAULT NULL'],
        ['name' => 'passport_number', 'definition' => 'VARCHAR(20) DEFAULT NULL'],
        ['name' => 'passport_issued_by', 'definition' => 'VARCHAR(255) DEFAULT NULL'],
        ['name' => 'passport_issue_date', 'definition' => 'DATE DEFAULT NULL'],
        
        // iDriver access
        ['name' => 'idrivver_login', 'definition' => 'VARCHAR(100) DEFAULT NULL'],
        ['name' => 'idrivver_password', 'definition' => 'VARCHAR(255) DEFAULT NULL'],
        
        // Additional info
        ['name' => 'external_id', 'definition' => 'VARCHAR(100) DEFAULT NULL'],
        ['name' => 'license_categories', 'definition' => 'VARCHAR(100) DEFAULT NULL'],
        ['name' => 'medical_check_expiry_date', 'definition' => 'DATE DEFAULT NULL'],
        ['name' => 'schedule', 'definition' => 'TEXT DEFAULT NULL'],
        ['name' => 'comments', 'definition' => 'TEXT DEFAULT NULL'],
        
        // Photos
        ['name' => 'photo', 'definition' => 'LONGBLOB DEFAULT NULL'],
        ['name' => 'additional_photos', 'definition' => 'JSON DEFAULT NULL'],
        
        // Audit fields
        ['name' => 'created_by', 'definition' => 'INT DEFAULT NULL'],
        ['name' => 'updated_by', 'definition' => 'INT DEFAULT NULL'],
    ];
    
    // Add missing columns
    $addedCount = 0;
    foreach ($columnsToAdd as $column) {
        if (!in_array($column['name'], $existingColumns)) {
            try {
                $sql = "ALTER TABLE drivers ADD COLUMN {$column['name']} {$column['definition']}";
                $conn->exec($sql);
                echo "✓ Added column: {$column['name']}\n";
                $addedCount++;
            } catch (PDOException $e) {
                echo "⚠ Warning adding {$column['name']}: {$e->getMessage()}\n";
            }
        } else {
            echo "- Column already exists: {$column['name']}\n";
        }
    }
    
    echo "\nMigration completed successfully!\n";
    echo "Added $addedCount new columns.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
