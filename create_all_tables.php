<?php
/**
 * Create all required tables for CRM
 *
 * Usage:
 *   php create_all_tables.php
 */

require_once __DIR__ . '/config.php';

echo "=== Creating all required tables ===\n\n";

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();

    $conn->exec('SET FOREIGN_KEY_CHECKS = 0');

    // 1. Companies
    echo "Creating companies table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS companies (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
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
    echo "  ✓ Done\n";

    // 2. Users
    echo "Creating users table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS users (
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
        role VARCHAR(50) DEFAULT 'user',
        is_active TINYINT DEFAULT 1,
        last_login TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_users_company_id FOREIGN KEY (company_id) REFERENCES companies(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Done\n";

    // 3. Drivers
    echo "Creating drivers table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS drivers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT,
        full_name VARCHAR(255),
        phone VARCHAR(20),
        email VARCHAR(255),
        license_number VARCHAR(50),
        license_expiry_date DATE,
        rating DECIMAL(3,2),
        status VARCHAR(50) DEFAULT 'active',
        company_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_drivers_user_id FOREIGN KEY (user_id) REFERENCES users(id),
        CONSTRAINT fk_drivers_company_id FOREIGN KEY (company_id) REFERENCES companies(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Done\n";

    // 4. Vehicles
    echo "Creating vehicles table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS vehicles (
        id INT PRIMARY KEY AUTO_INCREMENT,
        company_id INT,
        brand VARCHAR(100),
        model VARCHAR(100),
        class VARCHAR(100),
        external_system_id VARCHAR(100),
        interior_type VARCHAR(100),
        interior_color VARCHAR(100),
        body_color VARCHAR(100),
        license_plate VARCHAR(50),
        year INT,
        passenger_seats INT DEFAULT 4,
        status VARCHAR(50) DEFAULT 'available',
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_vehicles_company_id FOREIGN KEY (company_id) REFERENCES companies(id),
        CONSTRAINT fk_vehicles_created_by FOREIGN KEY (created_by) REFERENCES users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Done\n";

    // 5. Applications
    echo "Creating applications table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS applications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        app_number VARCHAR(50) UNIQUE,
        application_number VARCHAR(50),
        status VARCHAR(50) DEFAULT 'new',
        city VARCHAR(100),
        trip_date DATETIME,
        service_type VARCHAR(100),
        tariff_type VARCHAR(100),
        rental_hours INT,
        cancellation_hours INT,
        customer_name VARCHAR(255),
        customer_phone VARCHAR(20),
        additional_services_sum DECIMAL(10,2) DEFAULT 0,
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
        customer_cost DECIMAL(10,2) DEFAULT 0,
        order_amount DECIMAL(10,2) DEFAULT 0,
        payment_status VARCHAR(50) DEFAULT 'pending',
        executor_company_id INT,
        executor_cost DECIMAL(10,2) DEFAULT 0,
        driver_id INT,
        vehicle_id INT,
        is_active TINYINT DEFAULT 1,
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
    echo "  ✓ Done\n";

    // 6. Activity log
    echo "Creating activity_log table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS activity_log (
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
    echo "  ✓ Done\n";

    // 7. Application passengers
    echo "Creating application_passengers table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS application_passengers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        application_id INT,
        passenger_name VARCHAR(255),
        passenger_phone VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_application_passengers_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Done\n";

    // 8. Application files
    echo "Creating application_files table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS application_files (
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
    echo "  ✓ Done\n";

    // 9. Application routes
    echo "Creating application_routes table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS application_routes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        application_id INT,
        point_order INT,
        city VARCHAR(100),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_application_routes_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Done\n";

    // 10. Vehicle photos
    echo "Creating vehicle_photos table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS vehicle_photos (
        id INT PRIMARY KEY AUTO_INCREMENT,
        vehicle_id INT,
        photo_path VARCHAR(255),
        photo_name VARCHAR(255),
        photo_data LONGBLOB,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_vehicle_photos_vehicle_id FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Done\n";

    $conn->exec('SET FOREIGN_KEY_CHECKS = 1');

    echo "\n=== All tables created successfully! ===\n";

    $tables = $conn->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "\nExisting tables:\n";
    foreach ($tables as $table) {
        echo "  - {$table}\n";
    }
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
