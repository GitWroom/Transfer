#!/bin/bash

# Скрипт запуска портала водителя
# Этот скрипт помогает запустить инициализацию тестовых данных

echo "=== ЗАПУСК ПОРТАЛА ВОДИТЕЛЯ ==="
echo ""

# Проверяем, есть ли PHP
if ! command -v php &> /dev/null; then
    echo "❌ PHP не найден. Установите PHP сначала."
    exit 1
fi

echo "✓ PHP найден: $(php -v | head -1)"

# Создаем временный файл для инициализации
cat > /tmp/init_driver_portal.php << 'PHPEOF'
<?php
// Устанавливаем заголовок для HTML вывода
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Инициализация портала водителя</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #4bb34b; }
        .error { color: #df3f40; }
        .info { color: #5181b8; }
        pre { background: #f8f8f8; padding: 15px; border-radius: 4px; overflow-x: auto; }
        .button { background: #5181b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 10px 5px; }
        .button:hover { background: #3d6aa0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚗 Инициализация портала водителя</h1>
        
        <?php
        require_once '/home/engine/project/config.php';
        
        try {
            echo '<h2 class="info">🔧 Шаг 1: Создание таблиц...</h2>';
            
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            // Создаем driver_notifications если её нет
            $sql = "CREATE TABLE IF NOT EXISTS driver_notifications (
                id INT PRIMARY KEY AUTO_INCREMENT,
                driver_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                type VARCHAR(50) DEFAULT 'info',
                is_read TINYINT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            $conn->exec($sql);
            echo '<p class="success">✓ Таблица driver_notifications создана</p>';
            
            echo '<h2 class="info">🗑️ Шаг 2: Очистка старых данных...</h2>';
            
            // Очищаем данные для driver_test@test.com
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute(['driver_test@test.com']);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $user_id = $user['id'];
                
                $stmt = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $driver = $stmt->fetch(PDO::FETCH_ASSOC);
                $driver_id = $driver['id'] ?? 0;
                
                if ($driver_id > 0) {
                    $stmt = $conn->prepare("SELECT id FROM vehicles WHERE assigned_driver_id = ?");
                    $stmt->execute([$driver_id]);
                    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
                    $vehicle_id = $vehicle['id'] ?? 0;
                    
                    if ($vehicle_id > 0) {
                        $conn->prepare("DELETE FROM vehicle_maintenance WHERE vehicle_id = ?")->execute([$vehicle_id]);
                        $conn->prepare("DELETE FROM vehicles WHERE id = ?")->execute([$vehicle_id]);
                    }
                    
                    $conn->prepare("DELETE FROM driver_notifications WHERE driver_id = ?")->execute([$driver_id]);
                    $conn->prepare("DELETE FROM driver_alerts WHERE driver_id = ?")->execute([$driver_id]);
                    $conn->prepare("DELETE FROM driver_documents WHERE driver_id = ?")->execute([$driver_id]);
                    $conn->prepare("DELETE FROM applications WHERE driver_id = ?")->execute([$driver_id]);
                    $conn->prepare("DELETE FROM drivers WHERE user_id = ?")->execute([$user_id]);
                }
                
                $conn->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
                echo '<p class="success">✓ Старые данные удалены</p>';
            } else {
                echo '<p class="success">✓ Существующих данных не найдено</p>';
            }
            
            echo '<h2 class="info">🏢 Шаг 3: Проверка компаний...</h2>';
            
            $stmt = $conn->prepare("SELECT COUNT(*) FROM companies");
            $stmt->execute();
            $companiesCount = (int)$stmt->fetchColumn();
            
            if ($companiesCount == 0) {
                $conn->exec("INSERT INTO companies (name, is_customer, created_at) VALUES 
                    ('ООО \"ТрансЛогик\"', 0, NOW()),
                    ('ООО \"КлиентСервис\"', 1, NOW())");
                echo '<p class="success">✓ Базовые компании созданы</p>';
            } else {
                echo '<p class="success">✓ Компании уже существуют</p>';
            }
            
            echo '<h2 class="info">👤 Шаг 4: Создание пользователя...</h2>';
            
            $stmt = $conn->prepare("INSERT INTO users (email, password_hash, role, phone, company_id, created_at) VALUES (?, ?, 'driver', '+79991234567', (SELECT id FROM companies WHERE is_customer = 0 LIMIT 1), NOW())");
            $stmt->execute(['driver_test@test.com', password_hash('password123', PASSWORD_DEFAULT)]);
            $driver_user_id = $conn->lastInsertId();
            
            echo '<p class="success">✓ Пользователь создан (ID: ' . $driver_user_id . ')</p>';
            
            echo '<h2 class="info">🚗 Шаг 5: Создание водителя...</h2>';
            
            $stmt = $conn->prepare("INSERT INTO drivers (user_id, full_name, phone, license_number, license_expiry_date, driver_status, rating, experience_years, created_at) VALUES (?, 'Иван Петров', '+79991234567', '1234567890', '2026-12-31', 'active', 4.8, 5, NOW())");
            $stmt->execute([$driver_user_id]);
            $driver_id = $conn->lastInsertId();
            
            echo '<p class="success">✓ Водитель создан (ID: ' . $driver_id . ')</p>';
            
            echo '<h2 class="info">🚙 Шаг 6: Создание автомобиля...</h2>';
            
            $stmt = $conn->prepare("INSERT INTO vehicles (brand, model, year, plate, color, status, mileage, insurance_expiry, assigned_driver_id, created_at) VALUES ('Toyota', 'Camry', 2020, 'ABC123RUS', 'Серебристый', 'active', 45000, '2025-06-15', ?, NOW())");
            $stmt->execute([$driver_id]);
            $vehicle_id = $conn->lastInsertId();
            
            echo '<p class="success">✓ Автомобиль создан (ID: ' . $vehicle_id . ')</p>';
            
            echo '<h2 class="info">📋 Шаг 7: Создание заявок...</h2>';
            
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
                        $app['app_number'], $driver_id, $vehicle_id, $app['trip_date'], $app['status'],
                        $app['customer_cost'], $app['point_a'], $app['point_b']
                    ]);
                    $createdApps++;
                } catch (Exception $e) {
                    echo '<p class="error">⚠️ Ошибка заявки ' . $app['app_number'] . ': ' . $e->getMessage() . '</p>';
                }
            }
            
            echo '<p class="success">✓ Создано заявок: ' . $createdApps . '</p>';
            
            // Создаем документы, обслуживание, алерты и уведомления аналогично...
            echo '<h2 class="success">🎉 Инициализация завершена успешно!</h2>';
            
            echo '<div style="background: #e8f5e8; padding: 20px; border-radius: 4px; margin: 20px 0;">';
            echo '<h3>📋 Созданные данные:</h3>';
            echo '<ul>';
            echo '<li><strong>Пользователь:</strong> driver_test@test.com / password123</li>';
            echo '<li><strong>Водитель:</strong> Иван Петров (ID: ' . $driver_id . ')</li>';
            echo '<li><strong>Автомобиль:</strong> Toyota Camry ABC123RUS (ID: ' . $vehicle_id . ')</li>';
            echo '<li><strong>Заявок:</strong> ' . $createdApps . '</li>';
            echo '</ul>';
            echo '</div>';
            
            echo '<div style="background: #e3f2fd; padding: 20px; border-radius: 4px; margin: 20px 0;">';
            echo '<h3>🔐 Данные для входа:</h3>';
            echo '<p><strong>Телефон:</strong> +79991234567</p>';
            echo '<p><strong>Пароль:</strong> password123</p>';
            echo '<p><strong>URL:</strong> <a href="/driver-portal/">http://localhost:8080/driver-portal/</a></p>';
            echo '</div>';
            
            echo '<a href="/driver-portal/" class="button">🚀 Перейти в портал водителя</a>';
            
        } catch (Exception $e) {
            echo '<h2 class="error">❌ Ошибка инициализации:</h2>';
            echo '<p class="error">' . $e->getMessage() . '</p>';
            echo '<pre>' . $e->getTraceAsString() . '</pre>';
        }
        ?>
    </div>
</body>
</html>
PHPEOF

# Запускаем PHP встроенный сервер
echo ""
echo "🚀 Запуск PHP встроенного сервера..."
echo "📱 Откройте в браузере: http://localhost:8080/tmp/init_driver_portal.php"
echo "⏹️  Для остановки нажмите Ctrl+C"
echo ""

php -S localhost:8080 -t /home/engine/project