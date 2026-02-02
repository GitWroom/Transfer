<?php
require_once 'config.php';
require_once 'includes/Database.php';

$db = Database::getInstance();
$conn = $db->getConnection();

echo "Setting up database tables...\n\n";

try {
    // 1. Create companies table
    echo "Creating companies table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS companies (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        inn VARCHAR(12) NOT NULL UNIQUE,
        dispatcher_phone VARCHAR(20),
        dispatcher_name VARCHAR(255),
        parent_company_id INT,
        max_users INT DEFAULT 1,
        city VARCHAR(100),
        is_customer BOOLEAN DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_by INT,
        FOREIGN KEY (parent_company_id) REFERENCES companies(id),
        FOREIGN KEY (created_by) REFERENCES users(id)
    )");
    echo "✓ Companies table created\n\n";

    // 2. Create drivers table
    echo "Creating drivers table...\n";
    // Note: user_id can be NULL for drivers not linked to system users
    // This allows external drivers or contractors to be added to the system
    $conn->exec("CREATE TABLE IF NOT EXISTS drivers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT,
        company_id INT,
        full_name VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        email VARCHAR(255),
        license_number VARCHAR(20),
        license_expiry_date DATE,
        status VARCHAR(50) DEFAULT 'active',
        rating DECIMAL(3,2) DEFAULT 5.00,
        documents LONGBLOB,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (company_id) REFERENCES companies(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ Drivers table created\n\n";

    // 3. Create vehicles table
    echo "Creating vehicles table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS vehicles (
        id INT PRIMARY KEY AUTO_INCREMENT,
        company_id INT NOT NULL,
        brand VARCHAR(100) NOT NULL,
        model VARCHAR(100) NOT NULL,
        class VARCHAR(50),
        external_id VARCHAR(100),
        interior_type VARCHAR(50),
        interior_color VARCHAR(50),
        body_color VARCHAR(50),
        license_plate VARCHAR(20) NOT NULL UNIQUE,
        year INT,
        passenger_seats INT DEFAULT 4,
        status VARCHAR(50) DEFAULT 'available',
        photo LONGBLOB,
        additional_photos LONGBLOB,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_by INT,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (created_by) REFERENCES users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ Vehicles table created\n\n";

    // 4. Create applications table
    echo "Creating applications table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS applications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        app_number VARCHAR(50) NOT NULL UNIQUE,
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
        additional_services_cost DECIMAL(10,2) DEFAULT 0,
        additional_services_sum DECIMAL(10,2) DEFAULT 0,
        arrival_flight VARCHAR(50),
        sign_text VARCHAR(255),
        plate_text TEXT,
        notes TEXT,
        manager_comment TEXT,
        internal_comment TEXT,
        point_a_city VARCHAR(100),
        point_a_address TEXT,
        point_b_city VARCHAR(100),
        point_b_address TEXT,
        additional_points JSON,
        passengers JSON,
        customer_company_id INT,
        executor_company_id INT,
        customer_cost DECIMAL(10,2) DEFAULT 0,
        executor_cost DECIMAL(10,2) DEFAULT 0,
        order_amount DECIMAL(10,2) DEFAULT 0,
        payment_status VARCHAR(50) DEFAULT 'pending',
        driver_id INT,
        vehicle_id INT,
        is_active TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_by INT,
        FOREIGN KEY (customer_company_id) REFERENCES companies(id),
        FOREIGN KEY (executor_company_id) REFERENCES companies(id),
        FOREIGN KEY (driver_id) REFERENCES drivers(id),
        FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
        FOREIGN KEY (created_by) REFERENCES users(id),
        INDEX idx_trip_date (trip_date),
        INDEX idx_status (status),
        INDEX idx_city (city)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ Applications table created\n\n";

    // 5. Create application_files table
    echo "Creating application_files table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS application_files (
        id INT PRIMARY KEY AUTO_INCREMENT,
        application_id INT NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_data LONGBLOB NOT NULL,
        file_size INT,
        file_type VARCHAR(50),
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        uploaded_by INT,
        FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
        FOREIGN KEY (uploaded_by) REFERENCES users(id)
    )");
    echo "✓ Application files table created\n\n";

    // 6. Create application_history table
    echo "Creating application_history table...\n";
    $conn->exec("CREATE TABLE IF NOT EXISTS application_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        application_id INT NOT NULL,
        action_type VARCHAR(50),
        old_value TEXT,
        new_value TEXT,
        changed_field VARCHAR(100),
        action_by INT NOT NULL,
        action_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
        FOREIGN KEY (action_by) REFERENCES users(id),
        INDEX idx_app_id (application_id),
        INDEX idx_action_at (action_at)
    )");
    echo "✓ Application history table created\n\n";

    // 7. Ensure users table has all required fields
    echo "Checking users table structure...\n";
    $result = $conn->query("SHOW COLUMNS FROM users");
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($columns, 'Field');
    
    $requiredColumns = ['id', 'username', 'password', 'full_name', 'email', 'phone', 'role', 'company_id', 'is_active', 'created_at', 'updated_at'];
    
    foreach ($requiredColumns as $column) {
        if (!in_array($column, $columnNames)) {
            echo "  Adding missing column: $column\n";
            if ($column === 'phone') {
                $conn->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20)");
            } elseif ($column === 'role') {
                $conn->exec("ALTER TABLE users ADD COLUMN role ENUM('admin','manager','driver','client') DEFAULT 'client'");
            } elseif ($column === 'company_id') {
                $conn->exec("ALTER TABLE users ADD COLUMN company_id INT");
            } elseif ($column === 'is_active') {
                $conn->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) DEFAULT 1");
            } elseif ($column === 'created_at') {
                $conn->exec("ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            } elseif ($column === 'updated_at') {
                $conn->exec("ALTER TABLE users ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            }
        }
    }
    echo "✓ Users table structure verified\n\n";

    // 8. Insert test data
    echo "Inserting test data...\n";
    
    // Get admin user ID
    $stmt = $conn->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    $adminId = $admin['id'] ?? 1;
    
    // Insert companies
    $companies = [
        ['ООО "ТрансСервис"', '123456789012', '+79123456789', 'Иванов Иван Иванович', null, 10, 'Москва', 1],
        ['ООО "ЛогистикПро"', '234567890123', '+79234567890', 'Петров Петр Петрович', null, 5, 'Санкт-Петербург', 1],
        ['ООО "АвтоПлюс"', '345678901234', '+79345678901', 'Сидоров Сидор Сидорович', null, 8, 'Екатеринбург', 0]
    ];
    
    foreach ($companies as $company) {
        $stmt = $conn->prepare("INSERT INTO companies (name, inn, dispatcher_phone, dispatcher_name, parent_company_id, max_users, city, is_customer, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$company[0], $company[1], $company[2], $company[3], $company[4], $company[5], $company[6], $company[7], $adminId]);
        $companyIds[] = $conn->lastInsertId();
    }
    echo "  ✓ Inserted 3 companies\n";
    
    // Insert drivers
    $drivers = [
        [$adminId, $companyIds[0], 'Иванов Иван Иванович', '+79111111111', '1234567890', '2025-12-31', 'active'],
        [$adminId, $companyIds[0], 'Петров Петр Петрович', '+79222222222', '2345678901', '2025-11-30', 'active'],
        [$adminId, $companyIds[1], 'Сидоров Сидор Сидорович', '+79333333333', '3456789012', '2025-10-31', 'active'],
        [$adminId, $companyIds[1], 'Алексеев Алексей Алексеевич', '+79444444444', '4567890123', '2025-09-30', 'active'],
        [$adminId, $companyIds[2], 'Николаев Николай Николаевич', '+79555555555', '5678901234', '2025-08-31', 'active']
    ];
    
    foreach ($drivers as $driver) {
        $stmt = $conn->prepare("INSERT INTO drivers (user_id, company_id, full_name, phone, license_number, license_expiry_date, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$driver[0], $driver[1], $driver[2], $driver[3], $driver[4], $driver[5], $driver[6]]);
        $driverIds[] = $conn->lastInsertId();
    }
    echo "  ✓ Inserted 5 drivers\n";
    
    // Insert vehicles
    $vehicles = [
        [$companyIds[0], 'Toyota', 'Camry', 'Стандарт', 'EXT001', 'Ткань', 'Черный', 'Белый', 'A123BC77', 2020, 4, 'available'],
        [$companyIds[0], 'Hyundai', 'Solaris', 'Эконом', 'EXT002', 'Ткань', 'Серый', 'Серебристый', 'B234CD77', 2021, 4, 'available'],
        [$companyIds[1], 'Kia', 'Rio', 'Стандарт', 'EXT003', 'Ткань', 'Синий', 'Синий', 'C345DE77', 2019, 4, 'available'],
        [$companyIds[1], 'Skoda', 'Octavia', 'Комфорт', 'EXT004', 'Кожа', 'Черный', 'Черный', 'D456EF77', 2022, 4, 'available'],
        [$companyIds[2], 'Volkswagen', 'Polo', 'Эконом', 'EXT005', 'Ткань', 'Серый', 'Красный', 'E567FG77', 2020, 4, 'available']
    ];
    
    foreach ($vehicles as $vehicle) {
        $stmt = $conn->prepare("INSERT INTO vehicles (company_id, brand, model, class, external_id, interior_type, interior_color, body_color, license_plate, year, passenger_seats, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$vehicle[0], $vehicle[1], $vehicle[2], $vehicle[3], $vehicle[4], $vehicle[5], $vehicle[6], $vehicle[7], $vehicle[8], $vehicle[9], $vehicle[10], $vehicle[11], $adminId]);
        $vehicleIds[] = $conn->lastInsertId();
    }
    echo "  ✓ Inserted 5 vehicles\n";
    
    // Insert applications
    $statuses = ['new', 'processed', 'requires_attention', 'in_progress', 'completed', 'cancelled'];
    $cities = ['Москва', 'Санкт-Петербург', 'Екатеринбург', 'Казань', 'Новосибирск'];
    
    for ($i = 1; $i <= 15; $i++) {
        $status = $statuses[array_rand($statuses)];
        $city = $cities[array_rand($cities)];
        $tripDate = date('Y-m-d H:i:s', strtotime("+" . rand(0, 30) . " days"));
        $customerCompanyId = $companyIds[array_rand($companyIds)];
        $executorCompanyId = $companyIds[array_rand($companyIds)];
        $driverId = $status === 'new' ? null : $driverIds[array_rand($driverIds)];
        $vehicleId = $status === 'new' ? null : $vehicleIds[array_rand($vehicleIds)];
        
        $appNumber = 'AUTO-' . str_pad($i, 4, '0', STR_PAD_LEFT);
        
        $stmt = $conn->prepare("INSERT INTO applications (
            app_number, status, city, trip_date, service_type, tariff_type, 
            customer_name, customer_phone, customer_company_id, executor_company_id,
            customer_cost, driver_id, vehicle_id, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $appNumber,
            $status,
            $city,
            $tripDate,
            'Трансфер',
            'Стандарт',
            'Клиент ' . $i,
            '+79' . str_pad(rand(0, 999999999), 9, '0', STR_PAD_LEFT),
            $customerCompanyId,
            $executorCompanyId,
            rand(1000, 10000),
            $driverId,
            $vehicleId,
            $adminId
        ]);
    }
    echo "  ✓ Inserted 15 applications\n";
    
    echo "\n✅ Database setup completed successfully!\n";
    
} catch (Exception $e) {
    echo "❌ Error during database setup: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}