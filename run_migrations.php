<?php
/**
 * Database Migration Runner
 * Applies all SQL migrations from migrations/ directory
 */

require_once __DIR__ . '/config.php';

echo "=== Database Migration Runner ===\n\n";

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Get all migration files
    $migrationDir = __DIR__ . '/migrations';
    $migrationFiles = glob($migrationDir . '/*.sql');
    sort($migrationFiles);
    
    if (empty($migrationFiles)) {
        echo "No migration files found in {$migrationDir}\n";
        exit(0);
    }
    
    echo "Found " . count($migrationFiles) . " migration file(s)\n\n";
    
    // Disable foreign key checks temporarily
    $conn->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    foreach ($migrationFiles as $file) {
        $filename = basename($file);
        echo "Applying migration: {$filename}\n";
        
        $sql = file_get_contents($file);
        
        // Split SQL into individual statements
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($stmt) {
                return !empty($stmt) && !preg_match('/^--/', $stmt);
            }
        );
        
        foreach ($statements as $statement) {
            if (empty(trim($statement))) continue;
            
            try {
                $conn->exec($statement);
            } catch (PDOException $e) {
                // Handle ALTER TABLE IF NOT EXISTS errors (MySQL < 8.0.16)
                if (strpos($e->getMessage(), "check that column/key exists") !== false ||
                    strpos($e->getMessage(), "Duplicate column") !== false ||
                    strpos($e->getMessage(), "Duplicate key") !== false) {
                    echo "  - Skipping duplicate column/key\n";
                    continue;
                }
                throw $e;
            }
        }
        
        echo "  ✓ Migration applied successfully\n\n";
    }
    
    // Re-enable foreign key checks
    $conn->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "=== All migrations completed successfully! ===\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    exit(1);
}
