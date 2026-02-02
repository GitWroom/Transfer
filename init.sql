-- Enable UTF-8
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- Create Companies table
CREATE TABLE IF NOT EXISTS companies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    is_customer TINYINT DEFAULT 0,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    city VARCHAR(100),
    inn VARCHAR(20),
    dispatcher_phone VARCHAR(20),
    dispatcher_name VARCHAR(255),
    parent_company_id INT,
    max_users INT,
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_companies_parent_company_id FOREIGN KEY (parent_company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    patronymic VARCHAR(100),
    name VARCHAR(255),
    full_name VARCHAR(255),
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    username VARCHAR(100) UNIQUE,
    password VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255),
    role VARCHAR(50) DEFAULT 'user',
    company_id INT,
    status VARCHAR(50) DEFAULT 'active',
    is_active TINYINT DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_company_id FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Drivers table
CREATE TABLE IF NOT EXISTS drivers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    company_id INT NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    middle_name VARCHAR(100),
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    additional_phone VARCHAR(20),
    email VARCHAR(100),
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
    idrivver_login VARCHAR(100),
    idrivver_password VARCHAR(255),
    status VARCHAR(50) DEFAULT 'active',
    driver_status VARCHAR(50) DEFAULT 'online',
    rating DECIMAL(3,2) DEFAULT 5.00,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Vehicles table
CREATE TABLE IF NOT EXISTS vehicles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    company_id INT NOT NULL,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(100) NOT NULL,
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
    status VARCHAR(50) DEFAULT 'active',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Applications table
CREATE TABLE IF NOT EXISTS applications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    app_number VARCHAR(50) UNIQUE,
    customer_name VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    city VARCHAR(100) NOT NULL,
    point_a_city VARCHAR(100),
    point_a_address TEXT,
    point_b_city VARCHAR(100),
    point_b_address TEXT,
    trip_date DATETIME NOT NULL,
    service_type VARCHAR(50),
    tariff_type VARCHAR(50) DEFAULT 'standard',
    rental_hours INT,
    cancellation_hours INT,
    order_amount DECIMAL(10,2),
    customer_cost DECIMAL(10,2),
    executor_cost DECIMAL(10,2),
    additional_services_sum DECIMAL(10,2),
    payment_status VARCHAR(50) DEFAULT 'pending',
    status VARCHAR(50) DEFAULT 'new',
    driver_id INT,
    vehicle_id INT,
    customer_company_id INT,
    executor_company_id INT,
    arrival_flight VARCHAR(100),
    plate_text TEXT,
    notes TEXT,
    manager_comment TEXT,
    internal_comment TEXT,
    is_active TINYINT DEFAULT 1,
    created_by INT,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_applications_driver_id FOREIGN KEY (driver_id) REFERENCES drivers(id),
    CONSTRAINT fk_applications_vehicle_id FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    CONSTRAINT fk_applications_customer_company_id FOREIGN KEY (customer_company_id) REFERENCES companies(id),
    CONSTRAINT fk_applications_executor_company_id FOREIGN KEY (executor_company_id) REFERENCES companies(id),
    CONSTRAINT fk_applications_created_by FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Invoices table
CREATE TABLE IF NOT EXISTS invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    company_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    description TEXT,
    issue_date DATE,
    due_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_invoices_company_id FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Activity Log table
CREATE TABLE IF NOT EXISTS activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(50),
    entity_type VARCHAR(50),
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_log_user_id FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Application Passengers table
CREATE TABLE IF NOT EXISTS application_passengers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT,
    passenger_name VARCHAR(255),
    passenger_phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_application_passengers_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Application Files table
CREATE TABLE IF NOT EXISTS application_files (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Application Routes table
CREATE TABLE IF NOT EXISTS application_routes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT,
    point_order INT,
    city VARCHAR(100),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_application_routes_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Vehicle Photos table
CREATE TABLE IF NOT EXISTS vehicle_photos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    vehicle_id INT,
    photo_path VARCHAR(255),
    photo_name VARCHAR(255),
    photo_data LONGBLOB,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vehicle_photos_vehicle_id FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Vehicle Maintenance table
CREATE TABLE IF NOT EXISTS vehicle_maintenance (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Driver Documents table
CREATE TABLE IF NOT EXISTS driver_documents (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Driver Alerts table
CREATE TABLE IF NOT EXISTS driver_alerts (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Notifications table
CREATE TABLE IF NOT EXISTS notifications (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert test data
INSERT INTO companies (name, is_customer, city) VALUES 
('ООО Транспортная компания', 0, 'Москва'),
('Клиент 1', 1, 'Москва'),
('Клиент 2', 1, 'СПб');

INSERT INTO users (name, email, password, role, company_id, status, username, password_hash, full_name) VALUES 
('Admin User', 'admin@test.com', '$2y$10$test', 'admin', 1, 'active', 'admin', '$2y$10$test', 'Admin User'),
('Manager', 'manager@test.com', '$2y$10$test', 'manager', 1, 'active', 'manager', '$2y$10$test', 'Manager'),
('Driver', 'driver@test.com', '$2y$10$test', 'driver', 1, 'active', 'driver', '$2y$10$test', 'Driver');

INSERT INTO drivers (company_id, full_name, phone, email, city, status) VALUES 
(1, 'Иван Петров', '+79991111111', 'ivan@test.com', 'Москва', 'active'),
(1, 'Сергей Сидоров', '+79992222222', 'sergey@test.com', 'Москва', 'active'),
(1, 'Алексей Иванов', '+79993333333', 'alex@test.com', 'Москва', 'active');

INSERT INTO vehicles (company_id, brand, model, plate, color, status) VALUES 
(1, 'Toyota', 'Camry', 'А001АА77', 'Белый', 'active'),
(1, 'Mercedes', 'E-Class', 'В002ББ77', 'Чёрный', 'active'),
(1, 'BMW', 'X5', 'С003ВВ77', 'Серебристый', 'active');
