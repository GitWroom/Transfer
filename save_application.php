<?php
header('Content-Type: text/html; charset=utf-8');

require_once 'config.php';
require_once 'auth.php';
requireLogin(); // Требуем авторизацию

// Для административных страниц (companies.php, analytics.php) используйте:
// requireAdmin();
?>
<?php
/**
 * Обработчик сохранения новой заявки
 */

session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: applications.php');
    exit;
}

try {
    $pdo = connectDatabase();
    
    // Подготавливаем данные
    // Примечание: поддерживаем оба варианта имен полей для обратной совместимости
    // application_number - новое имя, app_number - старое имя в БД
    $data = [
        'app_number' => $_POST['application_number'] ?? $_POST['app_number'] ?? null,
        'customer_company_id' => $_POST['company_id'] ?? $_POST['customer_company_id'] ?? null,
        'driver_id' => $_POST['driver_id'] ?: null,
        'vehicle_id' => $_POST['vehicle_id'] ?: null,
        'point_a_address' => $_POST['pickup_address'] ?? $_POST['point_a_address'] ?? '',
        'point_b_address' => $_POST['destination_address'] ?? $_POST['point_b_address'] ?? '',
        'customer_name' => $_POST['passenger_name'] ?? $_POST['customer_name'] ?? '',
        'customer_phone' => $_POST['passenger_phone'] ?? $_POST['customer_phone'] ?? '',
        'trip_date' => $_POST['scheduled_date'] ?? $_POST['trip_date'] ?? date('Y-m-d H:i:s'),
        'status' => $_POST['status'] ?? 'new',
        'customer_cost' => $_POST['price'] ?? $_POST['customer_cost'] ?? null,
        'notes' => $_POST['notes'] ?: null,
        'created_by' => $_SESSION['user_id'] ?? null
    ];
    
    // Вставляем заявку в БД
    $sql = "INSERT INTO applications (
        app_number, customer_company_id, driver_id, vehicle_id,
        point_a_address, point_b_address, customer_name, customer_phone,
        trip_date, status, customer_cost, notes, created_by
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($data));
    
    // Перенаправляем с сообщением об успехе
    header('Location: applications.php?success=1');
    exit;
    
} catch (Exception $e) {
    // Перенаправляем с ошибкой
    header('Location: applications.php?error=' . urlencode($e->getMessage()));
    exit;
}