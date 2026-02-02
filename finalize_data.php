<?php
/**
 * Clean up duplicate data and create final clean dataset
 */

require_once __DIR__ . '/config.php';

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();

    echo "=== Cleaning up duplicate data ===\n\n";

    // Очищаем все таблицы в правильном порядке (из-за foreign keys)
    echo "Clearing duplicate data...\n";
    
    $conn->exec('SET FOREIGN_KEY_CHECKS = 0');
    
    // Удаляем дубликаты в правильном порядке (child tables first)
    $conn->exec("DELETE FROM application_passengers");
    $conn->exec("DELETE FROM application_files");
    $conn->exec("DELETE FROM application_routes");
    $conn->exec("DELETE FROM activity_log");
    $conn->exec("DELETE FROM applications");
    $conn->exec("DELETE FROM vehicles");
    $conn->exec("DELETE FROM drivers");
    $conn->exec("DELETE FROM users");
    $conn->exec("DELETE FROM companies");
    
    echo "✓ Duplicate data cleaned\n\n";

    // Создаем финальные чистые данные
    echo "Creating final clean dataset...\n\n";

    // 1. Company
    echo "Creating company...\n";
    $conn->exec("DELETE FROM companies WHERE name = 'ProTransfer LLC'");
    $stmt = $conn->prepare("INSERT INTO companies (name, inn, dispatcher_phone, dispatcher_name, max_users, city, is_customer) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $stmt->execute(['ProTransfer LLC', '123456789', '+79991234567', 'Анна Иванова', 50, 'Москва']);
    $companyId = $conn->lastInsertId();
    echo "  ✓ Company ID: $companyId\n";

    // 2. Admin user
    echo "Creating admin user...\n";
    $conn->exec("DELETE FROM users WHERE username = 'admin'");
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, password_hash, full_name, role, is_active, company_id) VALUES (?, ?, ?, ?, ?, ?, 1, ?)");
    $stmt->execute([
        'admin', 
        'admin@protransfer.ru', 
        $hashedPassword, 
        $hashedPassword, 
        'Главный администратор', 
        'admin',
        $companyId
    ]);
    $adminId = $conn->lastInsertId();
    echo "  ✓ Admin user ID: $adminId\n";

    // 3. Clean drivers
    echo "Creating drivers...\n";
    $conn->exec("DELETE FROM drivers");
    $drivers = [
        ['Иван', 'Петров', '+79991234567', 'А123АА77'],
        ['Сергей', 'Сидоров', '+79992345678', 'А456АА77'],
        ['Алексей', 'Иванов', '+79993456789', 'А789АА77'],
        ['Дмитрий', 'Федоров', '+79994567890', 'А999АА77'],
    ];

    $driverIds = [];
    foreach ($drivers as $driver) {
        $fullName = $driver[0] . ' ' . $driver[1];
        $stmt = $conn->prepare("INSERT INTO drivers (full_name, phone, license_number, rating, status, company_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$fullName, $driver[2], $driver[3], 4.5 + (rand(0, 10) / 20), 'free', $companyId]);
        $driverIds[] = $conn->lastInsertId();
        echo "  ✓ Driver: $fullName (ID: " . end($driverIds) . ")\n";
    }

    // 4. Clean vehicles
    echo "Creating vehicles...\n";
    $conn->exec("DELETE FROM vehicles");
    $vehicles = [
        ['Toyota', 'Camry', 'А123ВВ77', 2022, 'active', 4],
        ['Toyota', 'Corolla', 'А456ВВ77', 2023, 'active', 4],
        ['Lada', 'Vesta', 'А789ВВ77', 2021, 'active', 5],
        ['Hyundai', 'Solaris', 'А999ВВ77', 2020, 'active', 4],
    ];

    $vehicleIds = [];
    foreach ($vehicles as $vehicle) {
        $stmt = $conn->prepare("INSERT INTO vehicles (brand, model, license_plate, year, status, passenger_seats, company_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $vehicle[0], $vehicle[1], $vehicle[2], $vehicle[3], $vehicle[4], $vehicle[5], $companyId, $adminId
        ]);
        $vehicleIds[] = $conn->lastInsertId();
        echo "  ✓ Vehicle: {$vehicle[0]} {$vehicle[1]} {$vehicle[2]} (ID: " . end($vehicleIds) . ")\n";
    }

    // 5. Clean applications
    echo "Creating applications...\n";
    $conn->exec("DELETE FROM applications");
    $applications = [
        ['Москва, Красная площадь', 'Москва, Казанский вокзал', '+1 hour', 'Иван Смирнов', '+79991111111', 1, 1, 'new'],
        ['Москва, Аэропорт Шереметьево', 'Москва, Белорусский вокзал', '+3 hours', 'Мария Петрова', '+79992222222', 2, 2, 'in_progress'],
        ['Москва, ТЦ Афимолл', 'Москва, ТЦ Европа', '+2 hours', 'Петр Иванов', '+79993333333', 3, 3, 'completed'],
        ['Москва, Метро Арбатская', 'Москва, МЦД Беговая', '+4 hours', 'Анна Сидорова', '+79994444444', 4, 4, 'new'],
        ['Москва, Парк Горького', 'Москва, ВДНХ', '+5 hours', 'Сергей Федоров', '+79995555555', 1, 2, 'new']
    ];

    $appNumbers = [];
    foreach ($applications as $app) {
        $appNumber = 'APP-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        $stmt = $conn->prepare("
            INSERT INTO applications (
                app_number, status, city, trip_date, customer_name, customer_phone, 
                point_a_city, point_a_address, point_b_city, point_b_address,
                driver_id, vehicle_id, executor_company_id, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $appNumber, $app[7], 'Москва', date('Y-m-d H:i:s', strtotime($app[2])), 
            $app[3], $app[4], 'Москва', $app[0], 'Москва', $app[1],
            $app[5], $app[6], $companyId, $adminId
        ]);
        
        $appNumbers[] = $appNumber;
        echo "  ✓ Application: $appNumber - {$app[3]} (ID: " . $conn->lastInsertId() . ")\n";
    }

    // 6. Clean passengers
    echo "Adding passengers...\n";
    $conn->exec("DELETE FROM application_passengers");
    foreach ($appNumbers as $index => $appNumber) {
        $stmt = $conn->prepare("SELECT id FROM applications WHERE app_number = ?");
        $stmt->execute([$appNumber]);
        $appId = $stmt->fetchColumn();
        
        $stmt = $conn->prepare("INSERT INTO application_passengers (application_id, passenger_name, passenger_phone) VALUES (?, ?, ?)");
        $stmt->execute([$appId, 'Пассажир ' . ($index + 1), '+7999' . rand(1000000, 9999999)]);
        echo "  ✓ Passenger added for $appNumber\n";
    }

    // 7. Clean activity log
    echo "Adding activity log...\n";
    $conn->exec("DELETE FROM activity_log");
    $activities = [
        ['Создана заявка', 'application', 1],
        ['Назначен водитель', 'application', 2],
        ['Завершена поездка', 'application', 3],
        ['Создан водитель', 'driver', 1],
        ['Добавлен автомобиль', 'vehicle', 1],
    ];

    foreach ($activities as $activity) {
        $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$adminId, $activity[0], $activity[1], $activity[2], $activity[2]]);
        echo "  ✓ Activity logged: {$activity[0]}\n";
    }

    echo "\n=== Final dataset created successfully! ===\n";
    
    // Re-enable foreign key checks for normal operation
    $conn->exec('SET FOREIGN_KEY_CHECKS = 1');
    
    // Показываем итоговую статистику
    echo "\n📊 ИТОГОВАЯ СТАТИСТИКА:\n";
    echo "┌─────────────────────────┬─────────┐\n";
    echo "│ Таблица                │ Записей │\n";
    echo "├─────────────────────────┼─────────┤\n";
    
    $tables = ['companies', 'users', 'drivers', 'vehicles', 'applications', 'application_passengers', 'activity_log'];
    foreach ($tables as $table) {
        $stmt = $conn->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        printf("│ %-23s │ %7d │\n", $table, $count);
    }
    echo "└─────────────────────────┴─────────┘\n";

    echo "\n🔐 ДОСТУП К СИСТЕМЕ:\n";
    echo "URL: http://localhost:8080\n";
    echo "Логин: admin\n";
    echo "Пароль: admin123\n";

} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}