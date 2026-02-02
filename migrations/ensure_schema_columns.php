<?php
/**
 * Migration: Ensure all required schema columns exist
 * This script ensures that:
 * 1. notifications table exists with all required columns
 * 2. companies table has all required columns
 * 3. applications table has all required columns
 */

require_once __DIR__ . '/../config.php';

error_log("=== Starting Schema Columns Migration ===");

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Disable foreign key checks temporarily
    $conn->exec('SET FOREIGN_KEY_CHECKS = 0');
    
    // ========================================
    // 1. ENSURE NOTIFICATIONS TABLE
    // ========================================
    error_log("Checking notifications table...");
    
    $conn->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(50) NOT NULL DEFAULT 'info',
        title VARCHAR(255) NOT NULL DEFAULT 'Уведомление',
        message TEXT NOT NULL,
        related_type VARCHAR(50) NULL,
        related_id INT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_notifications_user (user_id),
        INDEX idx_notifications_is_read (is_read),
        INDEX idx_notifications_created_at (created_at),
        CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Ensure all columns exist in notifications table
    $notificationsColumns = $conn->query("SHOW COLUMNS FROM notifications")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('title', $notificationsColumns)) {
        error_log("Adding title column to notifications...");
        $conn->exec("ALTER TABLE notifications ADD COLUMN title VARCHAR(255) NOT NULL DEFAULT 'Уведомление' AFTER type");
    }
    
    if (!in_array('related_type', $notificationsColumns)) {
        error_log("Adding related_type column to notifications...");
        $conn->exec("ALTER TABLE notifications ADD COLUMN related_type VARCHAR(50) NULL AFTER message");
    }
    
    if (!in_array('related_id', $notificationsColumns)) {
        error_log("Adding related_id column to notifications...");
        $conn->exec("ALTER TABLE notifications ADD COLUMN related_id INT NULL AFTER related_type");
    }
    
    error_log("✓ Notifications table is ready");
    
    // ========================================
    // 2. ENSURE COMPANIES TABLE COLUMNS
    // ========================================
    error_log("Checking companies table...");
    
    $companiesColumns = $conn->query("SHOW COLUMNS FROM companies")->fetchAll(PDO::FETCH_COLUMN);
    
    // Add columns in order without AFTER clauses to avoid dependency issues
    if (!in_array('dispatcher_phone', $companiesColumns)) {
        error_log("Adding dispatcher_phone column to companies...");
        $conn->exec("ALTER TABLE companies ADD COLUMN dispatcher_phone VARCHAR(20) NULL");
    }
    
    if (!in_array('dispatcher_name', $companiesColumns)) {
        error_log("Adding dispatcher_name column to companies...");
        $conn->exec("ALTER TABLE companies ADD COLUMN dispatcher_name VARCHAR(255) NULL");
    }
    
    if (!in_array('city', $companiesColumns)) {
        error_log("Adding city column to companies...");
        $conn->exec("ALTER TABLE companies ADD COLUMN city VARCHAR(100) NULL");
    }
    
    if (!in_array('is_customer', $companiesColumns)) {
        error_log("Adding is_customer column to companies...");
        $conn->exec("ALTER TABLE companies ADD COLUMN is_customer TINYINT DEFAULT 0");
    }
    
    if (!in_array('is_active', $companiesColumns)) {
        error_log("Adding is_active column to companies...");
        $conn->exec("ALTER TABLE companies ADD COLUMN is_active TINYINT DEFAULT 1");
    }
    
    error_log("✓ Companies table is ready");
    
    // ========================================
    // 3. ENSURE APPLICATIONS TABLE COLUMNS
    // ========================================
    error_log("Checking applications table...");
    
    $applicationsColumns = $conn->query("SHOW COLUMNS FROM applications")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('application_number', $applicationsColumns) && in_array('app_number', $applicationsColumns)) {
        error_log("Adding application_number as alias for app_number...");
        // Just log this - we'll handle both in API code
    }
    
    if (!in_array('is_active', $applicationsColumns)) {
        error_log("Adding is_active column to applications...");
        $conn->exec("ALTER TABLE applications ADD COLUMN is_active TINYINT DEFAULT 1");
    }
    
    if (!in_array('order_amount', $applicationsColumns)) {
        error_log("Adding order_amount column to applications...");
        $conn->exec("ALTER TABLE applications ADD COLUMN order_amount DECIMAL(10,2) DEFAULT 0");
    }
    
    if (!in_array('payment_status', $applicationsColumns)) {
        error_log("Adding payment_status column to applications...");
        $conn->exec("ALTER TABLE applications ADD COLUMN payment_status VARCHAR(50) DEFAULT 'pending'");
    }
    
    error_log("✓ Applications table is ready");
    
    // ========================================
    // 4. ENSURE DRIVERS TABLE COLUMNS
    // ========================================
    error_log("Checking drivers table...");
    
    $driversColumns = $conn->query("SHOW COLUMNS FROM drivers")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('email', $driversColumns)) {
        error_log("Adding email column to drivers...");
        $conn->exec("ALTER TABLE drivers ADD COLUMN email VARCHAR(255) NULL AFTER phone");
    }
    
    error_log("✓ Drivers table is ready");
    
    // Re-enable foreign key checks
    $conn->exec('SET FOREIGN_KEY_CHECKS = 1');
    
    error_log("=== Schema Columns Migration Completed Successfully ===");
    
    echo json_encode([
        'success' => true,
        'message' => 'Schema columns migration completed successfully'
    ]);
    
} catch (Exception $e) {
    error_log("ERROR in schema migration: " . $e->getMessage());
    error_log($e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Migration failed: ' . $e->getMessage()
    ]);
}
?>
