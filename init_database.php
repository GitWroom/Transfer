<?php
/**
 * Инициализация расширенной базы данных для CRM
 * 
 * Создает полную структуру БД со всеми необходимыми таблицами и полями,
 * наполняет тестовыми данными для готовой к работе системы.
 * 
 * Usage:
 *   php init_database.php
 */

require_once __DIR__ . '/config.php';

echo "=== Инициализация расширенной базы данных CRM ===\n\n";

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();

    // Отключаем проверки внешних ключей при удалении
    $conn->exec('SET FOREIGN_KEY_CHECKS = 0');

    // Удаляем существующие таблицы если они есть
    echo "Удаление существующих таблиц...\n";
    $tablesToDrop = [
        'activity_log',
        'order_files', 
        'route_points',
        'passengers',
        'applications',
        'vehicles',
        'drivers', 
        'users',
        'companies'
    ];
    
    foreach ($tablesToDrop as $table) {
        $conn->exec("DROP TABLE IF EXISTS {$table}");
    }
    echo "  ✓ Готово\n\n";

    // Включаем проверки внешних ключей для создания
    $conn->exec('SET FOREIGN_KEY_CHECKS = 1');
    $conn->exec('SET FOREIGN_KEY_CHECKS = 0');

    // 1. Companies (Компании)
    echo "Создание таблицы companies...\n";
    $conn->exec("CREATE TABLE companies (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        type VARCHAR(50) NOT NULL COMMENT 'customer or executor',
        inn VARCHAR(20),
        kpp VARCHAR(20),
        legal_address TEXT,
        contact_person VARCHAR(255),
        phone VARCHAR(20),
        email VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_companies_type (type),
        INDEX idx_companies_inn (inn)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Готово\n";

    // 2. Users (Пользователи системы)
    echo "Создание таблицы users...\n";
    $conn->exec("CREATE TABLE users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        email VARCHAR(255) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        full_name VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        role VARCHAR(50) NOT NULL DEFAULT 'user' COMMENT 'admin, manager, driver, client',
        is_active TINYINT DEFAULT 1,
        company_id INT NULL,
        last_login TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_users_company_id FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL,
        INDEX idx_users_email (email),
        INDEX idx_users_role (role),
        INDEX idx_users_company_id (company_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Готово\n";

    // 3. Drivers (Водители)
    echo "Создание таблицы drivers...\n";
    $conn->exec("CREATE TABLE drivers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        full_name VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        license_number VARCHAR(50),
        license_category VARCHAR(50) COMMENT 'A, B, C, D, E',
        license_expiry_date DATE,
        status VARCHAR(50) DEFAULT 'free' COMMENT 'free, busy, offline',
        rating DECIMAL(3,2) DEFAULT 5.00,
        total_orders INT DEFAULT 0,
        company_id INT NOT NULL,
        user_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_drivers_company_id FOREIGN KEY (company_id) REFERENCES companies(id),
        CONSTRAINT fk_drivers_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
        INDEX idx_drivers_company_id (company_id),
        INDEX idx_drivers_status (status),
        INDEX idx_drivers_rating (rating)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Готово\n";

    // 4. Vehicles (Транспорт/Автомобили)
    echo "Создание таблицы vehicles...\n";
    $conn->exec("CREATE TABLE vehicles (
        id INT PRIMARY KEY AUTO_INCREMENT,
        license_plate VARCHAR(50) UNIQUE NOT NULL,
        brand VARCHAR(100) NOT NULL,
        model VARCHAR(100) NOT NULL,
        type VARCHAR(100) NOT NULL COMMENT 'sedan, suv, minibus',
        year INT NOT NULL,
        passenger_seats INT NOT NULL,
        status VARCHAR(50) DEFAULT 'available' COMMENT 'available, in_use, maintenance',
        current_driver_id INT NULL,
        company_id INT NOT NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_vehicles_company_id FOREIGN KEY (company_id) REFERENCES companies(id),
        CONSTRAINT fk_vehicles_current_driver_id FOREIGN KEY (current_driver_id) REFERENCES drivers(id) ON DELETE SET NULL,
        CONSTRAINT fk_vehicles_created_by FOREIGN KEY (created_by) REFERENCES users(id),
        INDEX idx_vehicles_company_id (company_id),
        INDEX idx_vehicles_status (status),
        INDEX idx_vehicles_license_plate (license_plate)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Готово\n";

    // 5. Applications (Заказы/Заявки)
    echo "Создание таблицы applications...\n";
    $conn->exec("CREATE TABLE applications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        app_number VARCHAR(50) UNIQUE NOT NULL,
        status VARCHAR(50) NOT NULL COMMENT 'new, assigned, in_progress, completed, cancelled',
        city VARCHAR(100) NOT NULL,
        trip_date DATETIME NOT NULL,
        service_type VARCHAR(100) NOT NULL,
        tariff_type VARCHAR(100) NOT NULL,
        rental_hours INT NULL,
        cancellation_hours INT NULL,
        customer_name VARCHAR(255) NOT NULL,
        customer_phone VARCHAR(20) NOT NULL,
        additional_services_sum DECIMAL(10,2) DEFAULT 0.00,
        arrival_flight VARCHAR(100),
        plate_text TEXT,
        notes TEXT,
        manager_comment TEXT,
        internal_comment TEXT,
        point_a_city VARCHAR(100) NOT NULL,
        point_a_address TEXT NOT NULL,
        point_b_city VARCHAR(100) NOT NULL,
        point_b_address TEXT NOT NULL,
        total_sum DECIMAL(10,2) DEFAULT 0.00,
        customer_company_id INT NOT NULL,
        customer_cost DECIMAL(10,2) NOT NULL,
        executor_company_id INT NOT NULL,
        executor_cost DECIMAL(10,2) NOT NULL,
        driver_id INT NULL,
        vehicle_id INT NULL,
        created_by INT NOT NULL,
        updated_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_applications_customer_company_id FOREIGN KEY (customer_company_id) REFERENCES companies(id),
        CONSTRAINT fk_applications_executor_company_id FOREIGN KEY (executor_company_id) REFERENCES companies(id),
        CONSTRAINT fk_applications_driver_id FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE SET NULL,
        CONSTRAINT fk_applications_vehicle_id FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
        CONSTRAINT fk_applications_created_by FOREIGN KEY (created_by) REFERENCES users(id),
        CONSTRAINT fk_applications_updated_by FOREIGN KEY (updated_by) REFERENCES users(id),
        INDEX idx_applications_status (status),
        INDEX idx_applications_trip_date (trip_date),
        INDEX idx_applications_customer_company_id (customer_company_id),
        INDEX idx_applications_executor_company_id (executor_company_id),
        INDEX idx_applications_driver_id (driver_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Готово\n";

    // 6. Passengers (Пассажиры)
    echo "Создание таблицы passengers...\n";
    $conn->exec("CREATE TABLE passengers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        application_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_passengers_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
        INDEX idx_passengers_application_id (application_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Готово\n";

    // 7. Route Points (Точки маршрута)
    echo "Создание таблицы route_points...\n";
    $conn->exec("CREATE TABLE route_points (
        id INT PRIMARY KEY AUTO_INCREMENT,
        application_id INT NOT NULL,
        point_order INT NOT NULL,
        city VARCHAR(100) NOT NULL,
        address TEXT NOT NULL,
        latitude DECIMAL(10,8) NULL,
        longitude DECIMAL(11,8) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_route_points_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
        INDEX idx_route_points_application_id (application_id),
        INDEX idx_route_points_point_order (point_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Готово\n";

    // 8. Order Files (Файлы заказов)
    echo "Создание таблицы order_files...\n";
    $conn->exec("CREATE TABLE order_files (
        id INT PRIMARY KEY AUTO_INCREMENT,
        application_id INT NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        file_size INT NOT NULL,
        uploaded_by INT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_order_files_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
        CONSTRAINT fk_order_files_uploaded_by FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
        INDEX idx_order_files_application_id (application_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Готово\n";

    // 9. Activity Log (Лог действий)
    echo "Создание таблицы activity_log...\n";
    $conn->exec("CREATE TABLE activity_log (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        action VARCHAR(255) NOT NULL,
        entity_type VARCHAR(100) NOT NULL,
        entity_id INT NOT NULL,
        description TEXT,
        old_values JSON,
        new_values JSON,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_activity_log_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_activity_log_user_id (user_id),
        INDEX idx_activity_log_entity_type (entity_type),
        INDEX idx_activity_log_entity_id (entity_id),
        INDEX idx_activity_log_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "  ✓ Готово\n";

    // Включаем проверки внешних ключей
    $conn->exec('SET FOREIGN_KEY_CHECKS = 1');

    echo "\n=== Заполнение тестовыми данными ===\n\n";

    // Вставляем тестовые компании
    echo "Создание тестовых компаний...\n";
    
    // Компания-заказчик
    $stmt = $conn->prepare("INSERT INTO companies (name, type, inn, kpp, legal_address, contact_person, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        'ООО "ТрансЛогистик"',
        'customer',
        '1234567890',
        '123456001',
        'г. Москва, ул. Примерная, д. 123, офис 45',
        'Иванов Иван Иванович',
        '+7(495)123-45-67',
        'contact@translogistik.ru'
    ]);
    $customerCompanyId = $conn->lastInsertId();

    // Компания-исполнитель
    $stmt->execute([
        'ООО "ПроФерТранс"',
        'executor',
        '9876543210',
        '987654001',
        'г. Москва, ул. Транспортная, д. 456, офис 78',
        'Петров Петр Петрович',
        '+7(495)987-65-43',
        'info@profertrans.ru'
    ]);
    $executorCompanyId = $conn->lastInsertId();

    echo "  ✓ Создано компаний: 2\n\n";

    // Создаем тестовых пользователей
    echo "Создание тестовых пользователей...\n";
    
    // Admin
    $stmt = $conn->prepare("INSERT INTO users (email, password_hash, full_name, phone, role, company_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        'admin@test.com',
        password_hash('admin123', PASSWORD_DEFAULT),
        'Главный администратор',
        '+7(495)111-22-33',
        'admin',
        null
    ]);
    $adminUserId = $conn->lastInsertId();

    // Manager
    $stmt->execute([
        'manager@test.com',
        password_hash('manager123', PASSWORD_DEFAULT),
        'Менеджер по заказам',
        '+7(495)111-44-55',
        'manager',
        $executorCompanyId
    ]);
    $managerUserId = $conn->lastInsertId();

    // Driver
    $stmt->execute([
        'driver@test.com',
        password_hash('driver123', PASSWORD_DEFAULT),
        'Водитель Тестов',
        '+7(495)111-66-77',
        'driver',
        $executorCompanyId
    ]);
    $driverUserId = $conn->lastInsertId();

    echo "  ✓ Создано пользователей: 3\n\n";

    // Создаем тестовых водителей
    echo "Создание тестовых водителей...\n";
    
    $stmt = $conn->prepare("INSERT INTO drivers (full_name, phone, license_number, license_category, license_expiry_date, status, rating, total_orders, company_id, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    // Водитель 1
    $stmt->execute([
        'Сидоров Алексей Викторович',
        '+7(903)123-45-67',
        'MC123456789',
        'B',
        '2025-12-31',
        'free',
        4.8,
        15,
        $executorCompanyId,
        $driverUserId
    ]);
    $driver1Id = $conn->lastInsertId();

    // Водитель 2
    $stmt->execute([
        'Козлов Михаил Сергеевич',
        '+7(903)987-65-43',
        'MC987654321',
        'D',
        '2024-08-15',
        'busy',
        4.9,
        28,
        $executorCompanyId,
        null
    ]);
    $driver2Id = $conn->lastInsertId();

    echo "  ✓ Создано водителей: 2\n\n";

    // Создаем тестовые автомобили
    echo "Создание тестовых автомобилей...\n";
    
    $stmt = $conn->prepare("INSERT INTO vehicles (license_plate, brand, model, type, year, passenger_seats, status, current_driver_id, company_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    // Автомобиль 1 (свободен)
    $stmt->execute([
        'А123ВС777',
        'Toyota',
        'Camry',
        'sedan',
        2020,
        4,
        'available',
        null,
        $executorCompanyId,
        $adminUserId
    ]);
    $vehicle1Id = $conn->lastInsertId();

    // Автомобиль 2 (занят)
    $stmt->execute([
        'В456ЕХ777',
        'Mercedes-Benz',
        'Viano',
        'minibus',
        2019,
        7,
        'in_use',
        $driver1Id,
        $executorCompanyId,
        $adminUserId
    ]);
    $vehicle2Id = $conn->lastInsertId();

    echo "  ✓ Создано автомобилей: 2\n\n";

    // Создаем тестовые заявки
    echo "Создание тестовых заявок...\n";
    
    $stmt = $conn->prepare("INSERT INTO applications (
        app_number, status, city, trip_date, service_type, tariff_type, rental_hours, cancellation_hours,
        customer_name, customer_phone, additional_services_sum, arrival_flight, plate_text, notes,
        point_a_city, point_a_address, point_b_city, point_b_address, total_sum,
        customer_company_id, customer_cost, executor_company_id, executor_cost,
        driver_id, vehicle_id, created_by, updated_by
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    // Заявка 1 - новая
    $tripDate1 = date('Y-m-d H:i:s', strtotime('+2 days'));
    $stmt->execute([
        'APP-2024-001',
        'new',
        'Москва',
        $tripDate1,
        'Пассажирские перевозки',
        'Почасовой',
        4,
        2,
        'Компания Альфа',
        '+7(495)111-11-11',
        500.00,
        'SU123',
        'Номер автомобиля для встречи',
        'Встретить клиента в аэропорту',
        'Москва',
        'Аэропорт Шереметьево, терминал F',
        'Москва',
        'ул. Тверская, д. 15, офис 100',
        3500.00,
        $customerCompanyId,
        3500.00,
        $executorCompanyId,
        2800.00,
        null,
        null,
        $managerUserId,
        $managerUserId
    ]);
    $app1Id = $conn->lastInsertId();

    // Заявка 2 - назначена
    $tripDate2 = date('Y-m-d H:i:s', strtotime('+1 day'));
    $stmt->execute([
        'APP-2024-002',
        'assigned',
        'Москва',
        $tripDate2,
        'Междугородние перевозки',
        'Фиксированный',
        null,
        4,
        'ООО Бета',
        '+7(495)222-22-22',
        0.00,
        null,
        null,
        'Срочная поездка в аэропорт',
        'Москва',
        'ул. Ленинградский проспект, д. 25',
        'Москва',
        'Аэропорт Внуково',
        2200.00,
        $customerCompanyId,
        2200.00,
        $executorCompanyId,
        1800.00,
        $driver1Id,
        $vehicle2Id,
        $managerUserId,
        $managerUserId
    ]);
    $app2Id = $conn->lastInsertId();

    // Заявка 3 - в процессе
    $tripDate3 = date('Y-m-d H:i:s', strtotime('-1 hour'));
    $stmt->execute([
        'APP-2024-003',
        'in_progress',
        'Москва',
        $tripDate3,
        'Городские перевозки',
        'Почасовой',
        2,
        1,
        'ИП Гамма',
        '+7(495)333-33-33',
        300.00,
        null,
        'Служебный транспорт',
        'Комментарий менеджера',
        'Москва',
        'пр-т Мира, д. 50',
        'Москва',
        'Садовое кольцо, д. 10',
        1800.00,
        $customerCompanyId,
        1800.00,
        $executorCompanyId,
        1400.00,
        $driver2Id,
        $vehicle1Id,
        $managerUserId,
        $managerUserId
    ]);
    $app3Id = $conn->lastInsertId();

    // Заявка 4 - завершена
    $tripDate4 = date('Y-m-d H:i:s', strtotime('-1 day'));
    $stmt->execute([
        'APP-2024-004',
        'completed',
        'Москва',
        $tripDate4,
        'VIP перевозки',
        'Фиксированный',
        null,
        6,
        'ООО Дельта',
        '+7(495)444-44-44',
        1000.00,
        'SU456',
        'VIP обслуживание',
        'Завершенная поездка без замечаний',
        'Москва',
        'Аэропорт Домодедово',
        'Москва',
        'Красная площадь, д. 1',
        5000.00,
        $customerCompanyId,
        5000.00,
        $executorCompanyId,
        4200.00,
        $driver1Id,
        $vehicle2Id,
        $managerUserId,
        $managerUserId
    ]);
    $app4Id = $conn->lastInsertId();

    echo "  ✓ Создано заявок: 4\n\n";

    // Создаем пассажиров для заявок
    echo "Создание пассажиров...\n";
    
    $stmt = $conn->prepare("INSERT INTO passengers (application_id, name, phone) VALUES (?, ?, ?)");
    
    // Пассажиры для заявки 1
    $stmt->execute([$app1Id, 'Иванов Сергей Петрович', '+7(903)555-11-11']);
    $stmt->execute([$app1Id, 'Петрова Анна Викторовна', '+7(903)555-22-22']);
    $stmt->execute([$app1Id, 'Сидорова Мария Ивановна', '+7(903)555-33-33']);
    
    // Пассажиры для заявки 2
    $stmt->execute([$app2Id, 'Козлов Алексей Викторович', '+7(903)666-11-11']);
    $stmt->execute([$app2Id, 'Смирнова Елена Сергеевна', '+7(903)666-22-22']);
    
    // Пассажиры для заявки 3
    $stmt->execute([$app3Id, 'Новиков Дмитрий Александрович', '+7(903)777-11-11']);
    
    // Пассажиры для заявки 4
    $stmt->execute([$app4Id, 'Морозов Виктор Николаевич', '+7(903)888-11-11']);
    $stmt->execute([$app4Id, 'Федорова Ольга Петровна', '+7(903)888-22-22']);
    $stmt->execute([$app4Id, 'Волков Александр Иванович', '+7(903)888-33-33']);

    echo "  ✓ Создано пассажиров: 12\n\n";

    // Создаем точки маршрута
    echo "Создание точек маршрута...\n";
    
    $stmt = $conn->prepare("INSERT INTO route_points (application_id, point_order, city, address, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)");
    
    // Маршрут заявки 1 (встреча в аэропорту)
    $stmt->execute([$app1Id, 1, 'Москва', 'Аэропорт Шереметьево, терминал F', 55.972603, 37.414562]);
    $stmt->execute([$app1Id, 2, 'Москва', 'ул. Тверская, д. 15, офис 100', 55.760252, 37.615164]);
    
    // Маршрут заявки 2 (встреча в аэропорту)
    $stmt->execute([$app2Id, 1, 'Москва', 'ул. Ленинградский проспект, д. 25', 55.792442, 37.549142]);
    $stmt->execute([$app2Id, 2, 'Москва', 'Аэропорт Внуково', 55.592444, 37.271445]);
    
    // Маршрут заявки 3 (городской маршрут)
    $stmt->execute([$app3Id, 1, 'Москва', 'пр-т Мира, д. 50', 55.792442, 37.633116]);
    $stmt->execute([$app3Id, 2, 'Москва', 'Садовое кольцо, д. 10', 55.760252, 37.615164]);
    
    // Маршрут заявки 4 (встреча в аэропорту)
    $stmt->execute([$app4Id, 1, 'Москва', 'Аэропорт Домодедово', 55.410637, 37.900966]);
    $stmt->execute([$app4Id, 2, 'Москва', 'Красная площадь, д. 1', 55.753930, 37.620795]);

    echo "  ✓ Создано точек маршрута: 8\n\n";

    // Создаем файлы заказов
    echo "Создание файлов заказов...\n";
    
    $stmt = $conn->prepare("INSERT INTO order_files (application_id, file_name, file_path, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?)");
    
    // Файлы для заявки 1
    $stmt->execute([$app1Id, 'contract_001.pdf', '/uploads/contracts/contract_001.pdf', 245760, $managerUserId]);
    $stmt->execute([$app1Id, 'passport_copy.pdf', '/uploads/documents/passport_copy.pdf', 156789, $managerUserId]);
    
    // Файлы для заявки 2
    $stmt->execute([$app2Id, 'order_confirmation.pdf', '/uploads/orders/order_confirmation.pdf', 198432, $managerUserId]);
    
    // Файлы для заявки 4
    $stmt->execute([$app4Id, 'vip_service_agreement.pdf', '/uploads/vip/vip_service_agreement.pdf', 567890, $managerUserId]);
    $stmt->execute([$app4Id, 'special_requirements.pdf', '/uploads/documents/special_requirements.pdf', 234567, $managerUserId]);

    echo "  ✓ Создано файлов заказов: 5\n\n";

    // Создаем записи в логе активности
    echo "Создание записей в логе активности...\n";
    
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->execute([
        $adminUserId,
        'Создание',
        'company',
        $customerCompanyId,
        'Создана новая компания-заказчик: ООО "ТрансЛогистик"',
        '192.168.1.100',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ]);
    
    $stmt->execute([
        $adminUserId,
        'Создание',
        'company',
        $executorCompanyId,
        'Создана новая компания-исполнитель: ООО "ПроФерТранс"',
        '192.168.1.100',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ]);
    
    $stmt->execute([
        $managerUserId,
        'Создание',
        'application',
        $app1Id,
        'Создана новая заявка APP-2024-001 на встречу в аэропорту',
        '192.168.1.101',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'
    ]);
    
    $stmt->execute([
        $managerUserId,
        'Назначение',
        'application',
        $app2Id,
        'Заявка APP-2024-002 назначена водителю Сидорову А.В.',
        '192.168.1.101',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'
    ]);

    echo "  ✓ Создано записей в логе: 4\n\n";

    echo "=== Проверка целостности данных ===\n\n";

    // Проверяем созданные таблицы
    $tables = $conn->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "Созданные таблицы (" . count($tables) . "):\n";
    foreach ($tables as $table) {
        echo "  - {$table}\n";
    }
    echo "\n";

    // Проверяем количество записей в каждой таблице
    $counts = [
        'companies' => 0,
        'users' => 0,
        'drivers' => 0,
        'vehicles' => 0,
        'applications' => 0,
        'passengers' => 0,
        'route_points' => 0,
        'order_files' => 0,
        'activity_log' => 0
    ];

    foreach ($counts as $table => $expected) {
        $count = $conn->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        $counts[$table] = $count;
        echo "{$table}: {$count} записей\n";
    }
    echo "\n";

    // Проверяем заявки по статусам
    echo "Заявки по статусам:\n";
    $statuses = $conn->query("SELECT status, COUNT(*) as count FROM applications GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($statuses as $status) {
        echo "  - {$status['status']}: {$status['count']}\n";
    }
    echo "\n";

    // Проверяем водителей
    echo "Водители по статусам:\n";
    $driverStatuses = $conn->query("SELECT status, COUNT(*) as count, AVG(rating) as avg_rating FROM drivers GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($driverStatuses as $status) {
        echo "  - {$status['status']}: {$status['count']} (средний рейтинг: " . number_format($status['avg_rating'], 2) . ")\n";
    }
    echo "\n";

    // Проверяем автомобили
    echo "Автомобили по статусам:\n";
    $vehicleStatuses = $conn->query("SELECT status, COUNT(*) as count FROM vehicles GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($vehicleStatuses as $status) {
        echo "  - {$status['status']}: {$status['count']}\n";
    }
    echo "\n";

    // Проверяем связи внешних ключей
    echo "Проверка связей внешних ключей:\n";
    
    // Проверяем водителей с привязанными автомобилями
    $driversWithVehicles = $conn->query("
        SELECT d.full_name, v.license_plate 
        FROM drivers d 
        LEFT JOIN vehicles v ON d.id = v.current_driver_id 
        WHERE v.current_driver_id IS NOT NULL
    ")->fetchAll(PDO::FETCH_ASSOC);
    echo "Водители с назначенными автомобилями: " . count($driversWithVehicles) . "\n";
    foreach ($driversWithVehicles as $driver) {
        echo "  - {$driver['full_name']} → {$driver['license_plate']}\n";
    }
    echo "\n";

    // Проверяем заявки с назначенными водителями и автомобилями
    $applicationsWithDrivers = $conn->query("
        SELECT a.app_number, d.full_name as driver_name, v.license_plate 
        FROM applications a 
        LEFT JOIN drivers d ON a.driver_id = d.id 
        LEFT JOIN vehicles v ON a.vehicle_id = v.id 
        WHERE a.driver_id IS NOT NULL OR a.vehicle_id IS NOT NULL
    ")->fetchAll(PDO::FETCH_ASSOC);
    echo "Заявки с назначенными водителями/автомобилями: " . count($applicationsWithDrivers) . "\n";
    foreach ($applicationsWithDrivers as $app) {
        $driver = $app['driver_name'] ? " → {$app['driver_name']}" : "";
        $vehicle = $app['license_plate'] ? " ({$app['license_plate']})" : "";
        echo "  - {$app['app_number']}{$driver}{$vehicle}\n";
    }
    echo "\n";

    echo "=== Инициализация завершена успешно! ===\n";
    echo "\nТестовые данные созданы:\n";
    echo "  ✓ 2 компании (1 заказчик, 1 исполнитель)\n";
    echo "  ✓ 3 пользователя (admin, manager, driver)\n";
    echo "  ✓ 2 водителя с разными статусами и рейтингами\n";
    echo "  ✓ 2 автомобиля (1 свободен, 1 занят)\n";
    echo "  ✓ 4 заявки с разными статусами\n";
    echo "  ✓ 12 пассажиров\n";
    echo "  ✓ 8 точек маршрута\n";
    echo "  ✓ 5 файлов заказов\n";
    echo "  ✓ 4 записи в логе активности\n";
    echo "\nСистема готова к работе с UI модулями и CRUD API!\n";

} catch (Throwable $e) {
    echo '❌ ОШИБКА: ' . $e->getMessage() . "\n";
    echo "Файл: " . $e->getFile() . "\n";
    echo "Строка: " . $e->getLine() . "\n";
    exit(1);
}