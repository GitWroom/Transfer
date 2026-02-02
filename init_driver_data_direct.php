<?php
require_once __DIR__ . '/config.php';

echo "=== Инициализация тестовых данных для портала водителя ===\n\n";

try {
    // Проверяем подключение к базе
    echo "1. Проверка подключения к базе данных...\n";
    $db = Database::getInstance();
    $conn = $db->getConnection();
    echo "   ✓ Подключение к базе данных успешно\n\n";
    
    // Очистка существующих данных для driver_test@test.com
    echo "2. Очистка существующих данных...\n";
    
    // Получить пользователя
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['driver_test@test.com']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $user_id = $user['id'];
        
        // Получить driver_id для очистки связанных данных
        $stmt = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $driver = $stmt->fetch(PDO::FETCH_ASSOC);
        $driver_id = $driver['id'] ?? 0;
        
        // Получить vehicle_id для очистки
        $stmt = $conn->prepare("SELECT id FROM vehicles WHERE assigned_driver_id = ?");
        $stmt->execute([$driver_id]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
        $vehicle_id = $vehicle['id'] ?? 0;
        
        // Удалить связанные данные
        if ($driver_id > 0) {
            $conn->prepare("DELETE FROM driver_notifications WHERE driver_id = ?")->execute([$driver_id]);
            $conn->prepare("DELETE FROM driver_alerts WHERE driver_id = ?")->execute([$driver_id]);
            $conn->prepare("DELETE FROM driver_documents WHERE driver_id = ?")->execute([$driver_id]);
            $conn->prepare("DELETE FROM applications WHERE driver_id = ?")->execute([$driver_id]);
        }
        
        if ($vehicle_id > 0) {
            $conn->prepare("DELETE FROM vehicle_maintenance WHERE vehicle_id = ?")->execute([$vehicle_id]);
            $conn->prepare("DELETE FROM vehicles WHERE id = ?")->execute([$vehicle_id]);
        }
        
        if ($driver_id > 0) {
            $conn->prepare("DELETE FROM drivers WHERE user_id = ?")->execute([$user_id]);
        }
        
        $conn->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
        
        echo "   ✓ Старые данные удалены\n";
    } else {
        echo "   ✓ Существующих данных не найдено\n";
    }
    
    // 3. Создать тестового пользователя (водителя)
    echo "\n3. Создание пользователя-водителя...\n";
    
    // Проверяем наличие компаний
    $stmt = $conn->prepare("SELECT COUNT(*) FROM companies");
    $stmt->execute();
    $companiesCount = (int)$stmt->fetchColumn();
    
    if ($companiesCount == 0) {
        // Создаем базовые компании если их нет
        echo "   Создание базовых компаний...\n";
        $conn->exec("INSERT INTO companies (name, is_customer, created_at) VALUES 
            ('ООО \"ТрансЛогик\"', 0, NOW()),
            ('ООО \"КлиентСервис\"', 1, NOW())
        ");
        echo "   ✓ Базовые компании созданы\n";
    }
    
    $stmt = $conn->prepare("INSERT INTO users (email, password_hash, role, phone, company_id, created_at) VALUES (?, ?, 'driver', '+79991234567', (SELECT id FROM companies WHERE is_customer = 0 LIMIT 1), NOW())");
    $stmt->execute([
        'driver_test@test.com',
        password_hash('password123', PASSWORD_DEFAULT)
    ]);
    $driver_user_id = $conn->lastInsertId();
    echo "   ✓ Пользователь создан (ID: $driver_user_id)\n";
    
    // 4. Создать запись водителя
    echo "\n4. Создание профиля водителя...\n";
    $stmt = $conn->prepare("INSERT INTO drivers (user_id, full_name, phone, license_number, license_expiry_date, driver_status, rating, experience_years, created_at) VALUES (?, 'Иван Петров', '+79991234567', '1234567890', '2026-12-31', 'active', 4.8, 5, NOW())");
    $stmt->execute([$driver_user_id]);
    $driver_id = $conn->lastInsertId();
    echo "   ✓ Профиль водителя создан (ID: $driver_id)\n";
    
    // 5. Создать автомобиль
    echo "\n5. Создание автомобиля...\n";
    $stmt = $conn->prepare("INSERT INTO vehicles (brand, model, year, plate, color, status, mileage, insurance_expiry, assigned_driver_id, created_at) VALUES ('Toyota', 'Camry', 2020, 'ABC123RUS', 'Серебристый', 'active', 45000, '2025-06-15', ?, NOW())");
    $stmt->execute([$driver_id]);
    $vehicle_id = $conn->lastInsertId();
    echo "   ✓ Автомобиль создан (ID: $vehicle_id)\n";
    
    // 6. Создать заявки
    echo "\n6. Создание заявок...\n";
    $applications = [
        ['app_number' => 'APP-2024-001', 'status' => 'new', 'trip_date' => '2024-12-21 10:00:00', 'customer_cost' => 2500, 'point_a' => 'Москва, ул. Тверская, 10', 'point_b' => 'Аэропорт Шереметьево'],
        ['app_number' => 'APP-2024-002', 'status' => 'in_progress', 'trip_date' => '2024-12-20 14:30:00', 'customer_cost' => 1800, 'point_a' => 'Москва, ул. Арбат, 25', 'point_b' => 'Москва, ул. Пушкина, 5'],
        ['app_number' => 'APP-2024-003', 'status' => 'completed', 'trip_date' => '2024-12-19 09:15:00', 'customer_cost' => 3200, 'point_a' => 'Москва, ул. Садовое кольцо', 'point_b' => 'Москва, ул. Кузнецкий мост'],
        ['app_number' => 'APP-2024-004', 'status' => 'cancelled', 'trip_date' => '2024-12-18 16:00:00', 'customer_cost' => 1500, 'point_a' => 'Москва, ул. Новый Арбат', 'point_b' => 'Москва, ул. Охотный ряд'],
        ['app_number' => 'APP-2024-005', 'status' => 'in_progress', 'trip_date' => '2024-12-21 08:00:00', 'customer_cost' => 2700, 'point_a' => 'Москва, ул. Тверская, 1', 'point_b' => 'Аэропорт Домодедово'],
        ['app_number' => 'APP-2024-006', 'status' => 'completed', 'trip_date' => '2024-12-17 11:30:00', 'customer_cost' => 2100, 'point_a' => 'Москва, ул. Мясницкая', 'point_b' => 'Москва, ул. Маросейка'],
        ['app_number' => 'APP-2024-007', 'status' => 'new', 'trip_date' => '2024-12-22 12:00:00', 'customer_cost' => 1900, 'point_a' => 'Москва, ул. Столешников пер.', 'point_b' => 'Москва, ул. Петровка'],
        ['app_number' => 'APP-2024-008', 'status' => 'completed', 'trip_date' => '2024-12-16 15:45:00', 'customer_cost' => 2800, 'point_a' => 'Москва, ул. Большая Никитская', 'point_b' => 'Москва, ул. Покровка']
    ];
    
    $createdApps = 0;
    foreach ($applications as $app) {
        try {
            $stmt = $conn->prepare("INSERT INTO applications (app_number, executor_company_id, customer_company_id, driver_id, vehicle_id, trip_date, status, customer_cost, point_a_city, point_a_address, point_b_city, point_b_address, customer_name, customer_phone, created_at) VALUES (?, (SELECT id FROM companies WHERE is_customer = 0 LIMIT 1), (SELECT id FROM companies WHERE is_customer = 1 LIMIT 1), ?, ?, ?, ?, ?, 'Москва', ?, 'Москва', ?, 'Клиент тестовый', '+79001234567', NOW())");
            $stmt->execute([
                $app['app_number'],
                $driver_id,
                $vehicle_id,
                $app['trip_date'],
                $app['status'],
                $app['customer_cost'],
                $app['point_a'],
                $app['point_b']
            ]);
            $createdApps++;
        } catch (Exception $e) {
            echo "   ⚠️ Ошибка создания заявки {$app['app_number']}: " . $e->getMessage() . "\n";
        }
    }
    echo "   ✓ Создано заявок: $createdApps\n";
    
    // 7. Создать документы водителя
    echo "\n7. Создание документов...\n";
    $documents = [
        ['type' => 'Водительское удостоверение', 'expiry' => '2026-12-31', 'verified' => 1],
        ['type' => 'Паспорт гражданина РФ', 'expiry' => '2030-05-15', 'verified' => 1],
        ['type' => 'Медицинская справка', 'expiry' => '2025-08-20', 'verified' => 0],
        ['type' => 'Справка об отсутствии судимости', 'expiry' => '2025-03-10', 'verified' => 1]
    ];
    
    $createdDocs = 0;
    foreach ($documents as $doc) {
        try {
            $stmt = $conn->prepare("INSERT INTO driver_documents (driver_id, document_type, file_name, file_size, file_data, expiry_date, is_verified, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $driver_id,
                $doc['type'],
                'document_' . strtolower(str_replace(' ', '_', $doc['type'])) . '.pdf',
                rand(100000, 500000),
                'fake_file_data_' . rand(1000, 9999),
                $doc['expiry'],
                $doc['verified']
            ]);
            $createdDocs++;
        } catch (Exception $e) {
            echo "   ⚠️ Ошибка создания документа {$doc['type']}: " . $e->getMessage() . "\n";
        }
    }
    echo "   ✓ Создано документов: $createdDocs\n";
    
    // 8. Создать записи обслуживания автомобиля
    echo "\n8. Создание истории обслуживания...\n";
    $maintenance = [
        ['type' => 'TO-1', 'date' => '2024-11-15', 'description' => 'Плановое ТО - замена масла и фильтров', 'cost' => 3500],
        ['type' => 'repair', 'date' => '2024-10-20', 'description' => 'Замена тормозных колодок', 'cost' => 4200],
        ['type' => 'TO-2', 'date' => '2024-09-10', 'description' => 'Сезонное ТО - проверка системы охлаждения', 'cost' => 2800],
        ['type' => 'repair', 'date' => '2024-08-05', 'description' => 'Замена лампы фары', 'cost' => 800]
    ];
    
    $createdMaint = 0;
    foreach ($maintenance as $maint) {
        try {
            $stmt = $conn->prepare("INSERT INTO vehicle_maintenance (vehicle_id, type, maintenance_date, description, cost, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$vehicle_id, $maint['type'], $maint['date'], $maint['description'], $maint['cost']]);
            $createdMaint++;
        } catch (Exception $e) {
            echo "   ⚠️ Ошибка создания записи обслуживания: " . $e->getMessage() . "\n";
        }
    }
    echo "   ✓ Создано записей обслуживания: $createdMaint\n";
    
    // 9. Создать алерты
    echo "\n9. Создание алертов...\n";
    $alerts = [
        ['type' => 'insurance_expiry', 'message' => 'Страховка на автомобиль заканчивается через 30 дней'],
        ['type' => 'license_expiry', 'message' => 'Водительское удостоверение истекает через 60 дней'],
        ['type' => 'maintenance_due', 'message' => 'Пришло время планового ТО (пробег 50000 км)']
    ];
    
    $createdAlerts = 0;
    foreach ($alerts as $alert) {
        try {
            $stmt = $conn->prepare("INSERT INTO driver_alerts (driver_id, alert_type, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
            $stmt->execute([$driver_id, $alert['type'], $alert['message']]);
            $createdAlerts++;
        } catch (Exception $e) {
            echo "   ⚠️ Ошибка создания алерта: " . $e->getMessage() . "\n";
        }
    }
    echo "   ✓ Создано алертов: $createdAlerts\n";
    
    // 10. Создать уведомления
    echo "\n10. Создание уведомлений...\n";
    $notifications = [
        ['title' => 'Новая заявка', 'message' => 'Вам назначена новая заявка APP-2024-007'],
        ['title' => 'Изменение статуса', 'message' => 'Заявка APP-2024-002 переведена в статус "В работе"'],
        ['title' => 'Завершение поездки', 'message' => 'Заявка APP-2024-008 успешно завершена'],
        ['title' => 'Напоминание', 'message' => 'Не забудьте пройти медицинский осмотр'],
        ['title' => 'Системное сообщение', 'message' => 'Сервис будет недоступен 25.12 с 02:00 до 04:00']
    ];
    
    $createdNotifs = 0;
    foreach ($notifications as $notif) {
        try {
            // Сначала проверяем, есть ли таблица driver_notifications
            $stmt = $conn->prepare("SHOW TABLES LIKE 'driver_notifications'");
            $stmt->execute();
            if ($stmt->fetch()) {
                $stmt = $conn->prepare("INSERT INTO driver_notifications (driver_id, title, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
                $stmt->execute([$driver_id, $notif['title'], $notif['message']]);
                $createdNotifs++;
            } else {
                // Если таблицы нет, используем обычную таблицу notifications
                $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
                $stmt->execute([$driver_user_id, $notif['title'], $notif['message']]);
                $createdNotifs++;
            }
        } catch (Exception $e) {
            echo "   ⚠️ Ошибка создания уведомления: " . $e->getMessage() . "\n";
        }
    }
    echo "   ✓ Создано уведомлений: $createdNotifs\n";
    
    echo "\n✅ Инициализация завершена успешно!\n\n";
    echo "📋 Созданные данные:\n";
    echo "   - Пользователь: driver_test@test.com / password123\n";
    echo "   - Водитель: Иван Петров (ID: $driver_id)\n";
    echo "   - Автомобиль: Toyota Camry ABC123RUS (ID: $vehicle_id)\n";
    echo "   - Заявок: $createdApps\n";
    echo "   - Документов: $createdDocs\n";
    echo "   - Записей обслуживания: $createdMaint\n";
    echo "   - Алертов: $createdAlerts\n";
    echo "   - Уведомлений: $createdNotifs\n\n";
    echo "🌐 Для входа в портал водителя используйте:\n";
    echo "   Телефон: +79991234567\n";
    echo "   Пароль: password123\n";
    echo "   URL: http://localhost:8080/driver-portal/\n";
    
} catch (Exception $e) {
    echo "\n❌ Ошибка инициализации: " . $e->getMessage() . "\n";
    echo "Стек вызовов:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
?>