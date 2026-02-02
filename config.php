<?php

// ================================
// Database configuration
// ================================
if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'crm_user');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASSWORD') ?: 'secure_password');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'crm_proftransfer');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/Database.php';

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();
} catch (Throwable $e) {
    die('Ошибка подключения к базе данных: ' . $e->getMessage());
}

/**
 * Create core tables if they do not exist yet.
 * This is intentionally idempotent and safe to run on every request.
 */
function tableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SHOW TABLES LIKE ?');
    $stmt->execute([$table]);

    return (bool)$stmt->fetchColumn();
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute([$table, $column]);

    return (int)$stmt->fetchColumn() > 0;
}

function constraintExists(PDO $pdo, string $table, string $constraintName): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?');
    $stmt->execute([$table, $constraintName]);

    return (int)$stmt->fetchColumn() > 0;
}

function ensureCoreTables(PDO $pdo): void
{
    try {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        // companies
        $pdo->exec("CREATE TABLE IF NOT EXISTS companies (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            email VARCHAR(255),
            address TEXT,
            inn VARCHAR(20),
            dispatcher_phone VARCHAR(20),
            dispatcher_name VARCHAR(255),
            parent_company_id INT,
            max_users INT,
            city VARCHAR(100),
            is_customer TINYINT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_companies_parent_company_id FOREIGN KEY (parent_company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // users
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            first_name VARCHAR(100),
            last_name VARCHAR(100),
            patronymic VARCHAR(100),
            company_id INT,
            email VARCHAR(255) UNIQUE,
            phone VARCHAR(20),
            username VARCHAR(100) UNIQUE,
            password VARCHAR(255),
            password_hash VARCHAR(255),
            full_name VARCHAR(255),
            name VARCHAR(255),
            role VARCHAR(50) DEFAULT 'user',
            status VARCHAR(50) DEFAULT 'active',
            is_active TINYINT DEFAULT 1,
            last_login TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_users_company_id FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // drivers
        $pdo->exec("CREATE TABLE IF NOT EXISTS drivers (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            company_id INT,
            first_name VARCHAR(100),
            last_name VARCHAR(100),
            middle_name VARCHAR(100),
            full_name VARCHAR(255),
            phone VARCHAR(20),
            additional_phone VARCHAR(20),
            email VARCHAR(255),
            external_id VARCHAR(100),
            city VARCHAR(100),
            region VARCHAR(100),
            address TEXT,
            passport_series VARCHAR(20),
            passport_number VARCHAR(20),
            passport_issued_by VARCHAR(255),
            passport_issue_date DATE,
            license_number VARCHAR(50),
            license_categories VARCHAR(100),
            license_expiry_date DATE,
            medical_check_expiry_date DATE,
            birth_date DATE,
            idrivver_login VARCHAR(100),
            idrivver_password VARCHAR(255),
            status VARCHAR(50) DEFAULT 'offline',
            driver_status VARCHAR(50) DEFAULT 'online',
            rating DECIMAL(3,2) DEFAULT 5.00,
            completed_applications INT DEFAULT 0,
            last_trip_date DATETIME NULL,
            total_income DECIMAL(10,2) DEFAULT 0,
            avg_client_rating DECIMAL(3,2) DEFAULT NULL,
            notify_email TINYINT DEFAULT 1,
            notify_sms TINYINT DEFAULT 0,
            profile_visibility VARCHAR(20) DEFAULT 'private',
            schedule TEXT,
            comments TEXT,
            photo LONGBLOB,
            additional_photos JSON,
            documents JSON DEFAULT NULL,
            created_by INT,
            updated_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_drivers_user_id FOREIGN KEY (user_id) REFERENCES users(id),
            CONSTRAINT fk_drivers_company_id FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // vehicles
        $pdo->exec("CREATE TABLE IF NOT EXISTS vehicles (
            id INT PRIMARY KEY AUTO_INCREMENT,
            company_id INT,
            brand VARCHAR(100),
            model VARCHAR(100),
            plate VARCHAR(50),
            vin VARCHAR(100),
            color VARCHAR(50),
            registration_number VARCHAR(100),
            registration_expiry DATE,
            insurance_expiry DATE,
            mileage INT,
            fuel_type VARCHAR(50),
            capacity INT,
            class VARCHAR(100),
            external_system_id VARCHAR(100),
            interior_type VARCHAR(100),
            interior_color VARCHAR(100),
            body_color VARCHAR(100),
            license_plate VARCHAR(50),
            year INT,
            passenger_seats INT,
            status VARCHAR(50) DEFAULT 'available',
            current_driver_id INT DEFAULT NULL,
            assigned_driver_id INT DEFAULT NULL,
            created_by INT,
            updated_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_vehicles_company_id FOREIGN KEY (company_id) REFERENCES companies(id),
            CONSTRAINT fk_vehicles_current_driver_id FOREIGN KEY (current_driver_id) REFERENCES drivers(id) ON DELETE SET NULL,
            CONSTRAINT fk_vehicles_assigned_driver_id FOREIGN KEY (assigned_driver_id) REFERENCES drivers(id) ON DELETE SET NULL,
            CONSTRAINT fk_vehicles_created_by FOREIGN KEY (created_by) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // applications
        $pdo->exec("CREATE TABLE IF NOT EXISTS applications (
            id INT PRIMARY KEY AUTO_INCREMENT,
            app_number VARCHAR(50) UNIQUE,
            status VARCHAR(50),
            city VARCHAR(100),
            email VARCHAR(255),
            trip_date DATETIME,
            service_type VARCHAR(100),
            tariff_type VARCHAR(100),
            rental_hours INT,
            cancellation_hours INT,
            customer_name VARCHAR(255),
            customer_phone VARCHAR(20),
            additional_services_sum DECIMAL(10,2),
            arrival_flight VARCHAR(100),
            plate_text TEXT,
            notes TEXT,
            manager_comment TEXT,
            internal_comment TEXT,
            point_a_city VARCHAR(100),
            point_a_address TEXT,
            point_b_city VARCHAR(100),
            point_b_address TEXT,
            customer_company_id INT,
            customer_cost DECIMAL(10,2),
            executor_company_id INT,
            executor_cost DECIMAL(10,2),
            driver_id INT,
            vehicle_id INT,
            created_by INT,
            updated_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_applications_customer_company_id FOREIGN KEY (customer_company_id) REFERENCES companies(id),
            CONSTRAINT fk_applications_executor_company_id FOREIGN KEY (executor_company_id) REFERENCES companies(id),
            CONSTRAINT fk_applications_driver_id FOREIGN KEY (driver_id) REFERENCES drivers(id),
            CONSTRAINT fk_applications_vehicle_id FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
            CONSTRAINT fk_applications_created_by FOREIGN KEY (created_by) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // activity_log
        $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            action VARCHAR(255),
            entity_type VARCHAR(100),
            entity_id INT,
            old_values JSON,
            new_values JSON,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            description TEXT,
            CONSTRAINT fk_activity_log_user_id FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // application_passengers
        $pdo->exec("CREATE TABLE IF NOT EXISTS application_passengers (
            id INT PRIMARY KEY AUTO_INCREMENT,
            application_id INT,
            passenger_name VARCHAR(255),
            passenger_phone VARCHAR(20),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_application_passengers_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // application_files
        $pdo->exec("CREATE TABLE IF NOT EXISTS application_files (
            id INT PRIMARY KEY AUTO_INCREMENT,
            application_id INT,
            file_path VARCHAR(255),
            file_name VARCHAR(255),
            file_size INT,
            file_data LONGBLOB,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            uploaded_by INT,
            CONSTRAINT fk_application_files_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
            CONSTRAINT fk_application_files_uploaded_by FOREIGN KEY (uploaded_by) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // application_routes
        $pdo->exec("CREATE TABLE IF NOT EXISTS application_routes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            application_id INT,
            point_order INT,
            city VARCHAR(100),
            address TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_application_routes_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // vehicle_photos
        $pdo->exec("CREATE TABLE IF NOT EXISTS vehicle_photos (
            id INT PRIMARY KEY AUTO_INCREMENT,
            vehicle_id INT,
            photo_path VARCHAR(255),
            photo_name VARCHAR(255),
            photo_data LONGBLOB,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_vehicle_photos_vehicle_id FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // vehicle_maintenance
        $pdo->exec("CREATE TABLE IF NOT EXISTS vehicle_maintenance (
            id INT PRIMARY KEY AUTO_INCREMENT,
            vehicle_id INT NOT NULL,
            driver_id INT,
            type VARCHAR(50) NOT NULL,
            description TEXT NOT NULL,
            cost DECIMAL(10,2) DEFAULT 0,
            maintenance_date DATETIME NOT NULL,
            notes TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_vehicle_maintenance_vehicle_id FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
            CONSTRAINT fk_vehicle_maintenance_driver_id FOREIGN KEY (driver_id) REFERENCES drivers(id),
            CONSTRAINT fk_vehicle_maintenance_created_by FOREIGN KEY (created_by) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // driver_documents
        $pdo->exec("CREATE TABLE IF NOT EXISTS driver_documents (
            id INT PRIMARY KEY AUTO_INCREMENT,
            driver_id INT NOT NULL,
            document_type VARCHAR(100) NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_size INT NOT NULL,
            file_data LONGBLOB NOT NULL,
            expiry_date DATE,
            is_verified TINYINT DEFAULT 0,
            verified_by INT,
            verified_at TIMESTAMP NULL,
            is_active TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_driver_documents_driver_id FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE,
            CONSTRAINT fk_driver_documents_verified_by FOREIGN KEY (verified_by) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // driver_alerts
        $pdo->exec("CREATE TABLE IF NOT EXISTS driver_alerts (
            id INT PRIMARY KEY AUTO_INCREMENT,
            driver_id INT NOT NULL,
            application_id INT,
            alert_type VARCHAR(50) NOT NULL,
            latitude DECIMAL(10, 8),
            longitude DECIMAL(11, 8),
            message TEXT NOT NULL,
            status VARCHAR(50) DEFAULT 'open',
            is_resolved TINYINT DEFAULT 0,
            resolved_at TIMESTAMP NULL,
            resolved_by INT,
            resolution_notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_driver_alerts_driver_id FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE,
            CONSTRAINT fk_driver_alerts_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE SET NULL,
            CONSTRAINT fk_driver_alerts_resolved_by FOREIGN KEY (resolved_by) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // invoices
        $pdo->exec("CREATE TABLE IF NOT EXISTS invoices (
            id INT PRIMARY KEY AUTO_INCREMENT,
            company_id INT,
            amount DECIMAL(10,2),
            status VARCHAR(50) DEFAULT 'pending',
            description TEXT,
            issue_date DATE,
            due_date DATE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_invoices_company_id FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // notifications
        $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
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
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    // Lightweight migrations for existing installations
    try {
        if (tableExists($pdo, 'users')) {
            $columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_ASSOC);
            $fields = array_column($columns, 'Field');

            $addColumn = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore migration errors
                }
            };

            if (!in_array('first_name', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN first_name VARCHAR(100)');
            if (!in_array('last_name', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN last_name VARCHAR(100)');
            if (!in_array('patronymic', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN patronymic VARCHAR(100)');
            if (!in_array('password_hash', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN password_hash VARCHAR(255)');
            if (!in_array('company_id', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN company_id INT');
            if (!in_array('phone', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN phone VARCHAR(20)');
            if (!in_array('password', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN password VARCHAR(255)');
            if (!in_array('full_name', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN full_name VARCHAR(255)');
            if (!in_array('name', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN name VARCHAR(255)');
            if (!in_array('role', $fields, true)) $addColumn("ALTER TABLE users ADD COLUMN role VARCHAR(50) DEFAULT 'user'");
            if (!in_array('status', $fields, true)) $addColumn("ALTER TABLE users ADD COLUMN status VARCHAR(50) DEFAULT 'active'");
        }

        if (tableExists($pdo, 'drivers')) {
            $columns = $pdo->query('SHOW COLUMNS FROM drivers')->fetchAll(PDO::FETCH_ASSOC);
            $fields = array_column($columns, 'Field');

            $addColumn = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore migration errors
                }
            };

            if (!in_array('driver_status', $fields, true)) $addColumn("ALTER TABLE drivers ADD COLUMN driver_status VARCHAR(50) DEFAULT 'online'");
            if (!in_array('status', $fields, true)) $addColumn("ALTER TABLE drivers ADD COLUMN status VARCHAR(50) DEFAULT 'offline'");
            if (!in_array('rating', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN rating DECIMAL(3,2) DEFAULT 5.00');
            if (!in_array('birth_date', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN birth_date DATE');
            if (!in_array('avg_client_rating', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN avg_client_rating DECIMAL(3,2) DEFAULT NULL');
            if (!in_array('notify_email', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN notify_email TINYINT DEFAULT 1');
            if (!in_array('notify_sms', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN notify_sms TINYINT DEFAULT 0');
            if (!in_array('profile_visibility', $fields, true)) $addColumn("ALTER TABLE drivers ADD COLUMN profile_visibility VARCHAR(20) DEFAULT 'private'");
        }

        if (tableExists($pdo, 'users')) {
            $columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_ASSOC);
            $fields = array_column($columns, 'Field');

            $addColumn = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore migration errors
                }
            };

            if (!in_array('is_active', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN is_active TINYINT DEFAULT 1');
            if (!in_array('last_login', $fields, true)) $addColumn('ALTER TABLE users ADD COLUMN last_login TIMESTAMP NULL');
        }

        if (tableExists($pdo, 'activity_log')) {
            $columns = $pdo->query('SHOW COLUMNS FROM activity_log')->fetchAll(PDO::FETCH_ASSOC);
            $fields = array_column($columns, 'Field');

            $addColumn = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore
                }
            };

            if (!in_array('entity_type', $fields, true)) $addColumn('ALTER TABLE activity_log ADD COLUMN entity_type VARCHAR(100) NULL');
            if (!in_array('entity_id', $fields, true)) $addColumn('ALTER TABLE activity_log ADD COLUMN entity_id INT NULL');
            if (!in_array('old_values', $fields, true)) $addColumn('ALTER TABLE activity_log ADD COLUMN old_values JSON NULL');
            if (!in_array('new_values', $fields, true)) $addColumn('ALTER TABLE activity_log ADD COLUMN new_values JSON NULL');
            if (!in_array('ip_address', $fields, true)) $addColumn('ALTER TABLE activity_log ADD COLUMN ip_address VARCHAR(45) NULL');
            if (!in_array('user_agent', $fields, true)) $addColumn('ALTER TABLE activity_log ADD COLUMN user_agent TEXT NULL');
            if (!in_array('description', $fields, true)) $addColumn('ALTER TABLE activity_log ADD COLUMN description TEXT NULL');
        }

        // Companies table migrations
        if (tableExists($pdo, 'companies')) {
            $columns = $pdo->query('SHOW COLUMNS FROM companies')->fetchAll(PDO::FETCH_ASSOC);
            $fields = array_column($columns, 'Field');

            $addColumn = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore
                }
            };

            if (!in_array('is_customer', $fields, true)) $addColumn('ALTER TABLE companies ADD COLUMN is_customer TINYINT DEFAULT 0');
            if (!in_array('dispatcher_phone', $fields, true)) $addColumn('ALTER TABLE companies ADD COLUMN dispatcher_phone VARCHAR(20) NULL');
            if (!in_array('dispatcher_name', $fields, true)) $addColumn('ALTER TABLE companies ADD COLUMN dispatcher_name VARCHAR(255) NULL');
            if (!in_array('city', $fields, true)) $addColumn('ALTER TABLE companies ADD COLUMN city VARCHAR(100) NULL');
            if (!in_array('is_active', $fields, true)) $addColumn('ALTER TABLE companies ADD COLUMN is_active TINYINT DEFAULT 1');
            if (!in_array('phone', $fields, true)) $addColumn('ALTER TABLE companies ADD COLUMN phone VARCHAR(20) NULL');
            if (!in_array('email', $fields, true)) $addColumn('ALTER TABLE companies ADD COLUMN email VARCHAR(255) NULL');
            if (!in_array('address', $fields, true)) $addColumn('ALTER TABLE companies ADD COLUMN address TEXT NULL');
        }

        // Applications table migrations
        if (tableExists($pdo, 'applications')) {
            $columns = $pdo->query('SHOW COLUMNS FROM applications')->fetchAll(PDO::FETCH_ASSOC);
            $fields = array_column($columns, 'Field');

            $addColumn = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore
                }
            };

            if (!in_array('is_active', $fields, true)) $addColumn('ALTER TABLE applications ADD COLUMN is_active TINYINT DEFAULT 1');
            if (!in_array('order_amount', $fields, true)) $addColumn('ALTER TABLE applications ADD COLUMN order_amount DECIMAL(10,2) DEFAULT 0');
            if (!in_array('payment_status', $fields, true)) $addColumn('ALTER TABLE applications ADD COLUMN payment_status VARCHAR(50) DEFAULT \'pending\'');
            if (!in_array('email', $fields, true)) $addColumn('ALTER TABLE applications ADD COLUMN email VARCHAR(255) NULL');
        }

        // Drivers table migrations
        if (tableExists($pdo, 'drivers')) {
            $columns = $pdo->query('SHOW COLUMNS FROM drivers')->fetchAll(PDO::FETCH_ASSOC);
            $fields = array_column($columns, 'Field');

            $addColumn = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore
                }
            };

            // Personal info
            if (!in_array('first_name', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN first_name VARCHAR(100) NULL');
            if (!in_array('last_name', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN last_name VARCHAR(100) NULL');
            if (!in_array('middle_name', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN middle_name VARCHAR(100) NULL');
            if (!in_array('additional_phone', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN additional_phone VARCHAR(20) NULL');
            if (!in_array('email', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN email VARCHAR(255) NULL');
            if (!in_array('external_id', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN external_id VARCHAR(100) NULL');
            
            // Location
            if (!in_array('city', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN city VARCHAR(100) NULL');
            if (!in_array('region', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN region VARCHAR(100) NULL');
            if (!in_array('address', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN address TEXT NULL');
            
            // Passport
            if (!in_array('passport_series', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN passport_series VARCHAR(20) NULL');
            if (!in_array('passport_number', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN passport_number VARCHAR(20) NULL');
            if (!in_array('passport_issued_by', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN passport_issued_by VARCHAR(255) NULL');
            if (!in_array('passport_issue_date', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN passport_issue_date DATE NULL');
            
            // License
            if (!in_array('license_categories', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN license_categories VARCHAR(100) NULL');
            if (!in_array('medical_check_expiry_date', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN medical_check_expiry_date DATE NULL');
            
            // iDriver access
            if (!in_array('idrivver_login', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN idrivver_login VARCHAR(100) NULL');
            if (!in_array('idrivver_password', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN idrivver_password VARCHAR(255) NULL');
            
            // Additional info
            if (!in_array('schedule', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN schedule TEXT NULL');
            if (!in_array('comments', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN comments TEXT NULL');
            
            // Photos
            if (!in_array('photo', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN photo LONGBLOB NULL');
            if (!in_array('additional_photos', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN additional_photos JSON NULL');
            
            // Driver portal fields
            if (!in_array('driver_status', $fields, true)) $addColumn("ALTER TABLE drivers ADD COLUMN driver_status VARCHAR(50) DEFAULT 'online'");
            if (!in_array('documents', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN documents JSON NULL');
            if (!in_array('birth_date', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN birth_date DATE NULL');
            if (!in_array('completed_applications', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN completed_applications INT DEFAULT 0');
            if (!in_array('last_trip_date', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN last_trip_date DATETIME NULL');
            if (!in_array('total_income', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN total_income DECIMAL(10,2) DEFAULT 0');
            if (!in_array('avg_client_rating', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN avg_client_rating DECIMAL(3,2) DEFAULT NULL');
            if (!in_array('notify_email', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN notify_email TINYINT DEFAULT 1');
            if (!in_array('notify_sms', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN notify_sms TINYINT DEFAULT 0');
            if (!in_array('profile_visibility', $fields, true)) $addColumn("ALTER TABLE drivers ADD COLUMN profile_visibility VARCHAR(20) DEFAULT 'private'");
            
            // Audit fields
            if (!in_array('created_by', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN created_by INT NULL');
            if (!in_array('updated_by', $fields, true)) $addColumn('ALTER TABLE drivers ADD COLUMN updated_by INT NULL');
        }

        // Vehicles table migrations
        if (tableExists($pdo, 'vehicles')) {
            $columns = $pdo->query('SHOW COLUMNS FROM vehicles')->fetchAll(PDO::FETCH_ASSOC);
            $fields = array_column($columns, 'Field');

            $addColumn = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore
                }
            };

            $addConstraint = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore
                }
            };

            if (!in_array('plate', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN plate VARCHAR(50) NULL');
            if (!in_array('vin', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN vin VARCHAR(100) NULL');
            if (!in_array('color', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN color VARCHAR(50) NULL');
            if (!in_array('registration_number', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN registration_number VARCHAR(100) NULL');
            if (!in_array('registration_expiry', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN registration_expiry DATE NULL');
            if (!in_array('insurance_expiry', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN insurance_expiry DATE NULL');
            if (!in_array('mileage', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN mileage INT NULL');
            if (!in_array('fuel_type', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN fuel_type VARCHAR(50) NULL');
            if (!in_array('capacity', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN capacity INT NULL');
            if (!in_array('status', $fields, true)) $addColumn("ALTER TABLE vehicles ADD COLUMN status VARCHAR(50) DEFAULT 'available'");

            if (!in_array('current_driver_id', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN current_driver_id INT NULL');
            if (!in_array('assigned_driver_id', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN assigned_driver_id INT NULL');
            if (!in_array('updated_by', $fields, true)) $addColumn('ALTER TABLE vehicles ADD COLUMN updated_by INT NULL');

            if (columnExists($pdo, 'vehicles', 'current_driver_id') && !constraintExists($pdo, 'vehicles', 'fk_vehicles_current_driver_id')) {
                $addConstraint('ALTER TABLE vehicles ADD CONSTRAINT fk_vehicles_current_driver_id FOREIGN KEY (current_driver_id) REFERENCES drivers(id) ON DELETE SET NULL');
            }

            if (columnExists($pdo, 'vehicles', 'assigned_driver_id') && !constraintExists($pdo, 'vehicles', 'fk_vehicles_assigned_driver_id')) {
                $addConstraint('ALTER TABLE vehicles ADD CONSTRAINT fk_vehicles_assigned_driver_id FOREIGN KEY (assigned_driver_id) REFERENCES drivers(id) ON DELETE SET NULL');
            }
        }

        // Notifications table migrations (ensure columns exist)
        if (tableExists($pdo, 'notifications')) {
            $columns = $pdo->query('SHOW COLUMNS FROM notifications')->fetchAll(PDO::FETCH_ASSOC);
            $fields = array_column($columns, 'Field');

            $addColumn = function (string $sql) use ($pdo) {
                try {
                    $pdo->exec($sql);
                } catch (Throwable $e) {
                    // ignore
                }
            };

            if (!in_array('title', $fields, true)) $addColumn('ALTER TABLE notifications ADD COLUMN title VARCHAR(255) NOT NULL DEFAULT \'Уведомление\' AFTER type');
            if (!in_array('related_type', $fields, true)) $addColumn('ALTER TABLE notifications ADD COLUMN related_type VARCHAR(50) NULL AFTER message');
            if (!in_array('related_id', $fields, true)) $addColumn('ALTER TABLE notifications ADD COLUMN related_id INT NULL AFTER related_type');
        }
    } catch (Throwable $e) {
        // ignore
    }

    // Ensure an admin user exists for fresh DBs
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $stmt->execute(['admin']);
        if ((int)$stmt->fetchColumn() === 0) {
            $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO users (username, email, password, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
            $insert->execute([
                'admin',
                'admin@example.com',
                $hashedPassword,
                $hashedPassword,
                'Главный администратор',
                'admin'
            ]);
        }
    } catch (Throwable $e) {
        // ignore
    }
}

// Run schema bootstrap (cheap when tables already exist)
ensureCoreTables($pdo);

// ================================
// Activity logging helper
// ================================
if (!function_exists('logAction')) {
    function logAction(string $action, $user_id = null, ?string $description = null, ?string $entityType = null, $entityId = null): void
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO activity_log (user_id, action, entity_type, entity_id, ip_address, user_agent, description) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $user_id ?? ($_SESSION['user_id'] ?? null),
                $action,
                $entityType,
                $entityId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                $description
            ]);
        } catch (Throwable $e) {
            // ignore logging failures
        }
    }
}
