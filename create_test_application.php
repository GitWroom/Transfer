<?php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';

try {
    $today = date('Y-m-d H:i:s');
    
    // Создаем несколько тестовых заявок на сегодня
    for ($i = 1; $i <= 5; $i++) {
        $tripDate = date('Y-m-d H:i:s', strtotime("+{$i} hours"));
        
        $stmt = $pdo->prepare("
            INSERT INTO applications (
                app_number, application_number, customer_name, customer_phone,
                city, point_a_city, point_a_address, point_b_city, point_b_address,
                trip_date, service_type, tariff_type, order_amount, customer_cost, executor_cost,
                status, driver_id, vehicle_id, customer_company_id, executor_company_id,
                payment_status, is_active, created_by, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, 1, 1, ?, ?
            )
        ");
        
        $appNumber = 'APP-' . str_pad(100 + $i, 6, '0', STR_PAD_LEFT);
        $customerName = "Тестовый клиент №{$i}";
        $customerPhone = "+7912345678{$i}";
        $orderAmount = 1000 + ($i * 500);
        $executorCost = $orderAmount * 0.7;
        
        $statuses = ['new', 'accepted', 'in_progress', 'completed'];
        $status = $statuses[array_rand($statuses)];
        
        $stmt->execute([
            $appNumber, $appNumber, $customerName, $customerPhone,
            'Москва', 'Москва', 'ул. Тверская, д. ' . $i, 'Москва', 'ул. Ленина, д. ' . ($i * 10),
            $tripDate, 'transfer', 'standard', $orderAmount, $orderAmount, $executorCost,
            $status, 1, 1, 1, 1,
            'pending', $today, $today
        ]);
        
        echo "✓ Создана заявка {$appNumber} на {$tripDate} со статусом {$status}<br>";
    }
    
    echo "<br><strong>Всего создано 5 тестовых заявок на сегодня</strong><br>";
    echo "<a href='/index.php'>Перейти на главную</a>";
    
} catch (PDOException $e) {
    echo "Ошибка: " . $e->getMessage();
}
