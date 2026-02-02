<?php
/**
 * API for dashboard KPIs
 * Returns real-time statistics from the database
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

requireLogin();

// Status constants for better maintainability
define('STATUS_NEW', 'new');
define('STATUS_IN_PROGRESS', 'in_progress');
define('STATUS_INWORK', 'inwork'); // Legacy status for backward compatibility
define('STATUS_COMPLETED', 'completed');
define('STATUS_CANCELLED', 'cancelled');

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();
    
    // Get date filter from query parameter (default: today)
    $filterDate = $_GET['date'] ?? date('Y-m-d');
    $dateCondition = '';
    $params = [
        ':status_new' => STATUS_NEW,
        ':status_in_progress' => STATUS_IN_PROGRESS,
        ':status_inwork' => STATUS_INWORK,
        ':status_completed' => STATUS_COMPLETED,
        ':status_cancelled' => STATUS_CANCELLED
    ];
    
    // Apply date filter if valid
    if ($filterDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
        $dateCondition = ' WHERE DATE(trip_date) = :filter_date';
        $params[':filter_date'] = $filterDate;
    }    
    // Get application statistics
    // Note: Checking both 'in_progress' and 'inwork' for backward compatibility
    // TODO: Consider normalizing status values to single convention
    $appStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = :status_new THEN 1 ELSE 0 END) as new,
            SUM(CASE WHEN status = :status_in_progress OR status = :status_inwork THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status = :status_completed THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = :status_cancelled THEN 1 ELSE 0 END) as cancelled
        FROM applications" . $dateCondition . "
    ");
    $appStmt->execute($params);
    $appStats = $appStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get driver statistics
    $driverStmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'busy' THEN 1 ELSE 0 END) as busy,
            SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive
        FROM drivers
    ");
    $driverStats = $driverStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get vehicle statistics
    $vehicleStmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
            SUM(CASE WHEN status = 'in_use' OR status = 'busy' THEN 1 ELSE 0 END) as in_use,
            SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance
        FROM vehicles
    ");
    $vehicleStats = $vehicleStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get revenue statistics (filtered by date if provided)
    $revenueSql = "
        SELECT 
            COALESCE(SUM(order_amount), 0) as total_revenue,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN order_amount ELSE 0 END), 0) as paid,
            COALESCE(SUM(CASE WHEN payment_status = 'pending' THEN order_amount ELSE 0 END), 0) as pending
        FROM applications
        WHERE order_amount IS NOT NULL
    ";
    
    $revenueParams = [];
    if (!empty($params[':filter_date'])) {
        $revenueSql .= " AND DATE(trip_date) = :filter_date";
        $revenueParams[':filter_date'] = $params[':filter_date'];
    }

    $revenueStmt = $pdo->prepare($revenueSql);
    $revenueStmt->execute($revenueParams);
    $revenueStats = $revenueStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get selected date statistics (for backward compatibility returned as 'today')
    $todaySql = "
        SELECT 
            COUNT(*) as today_total,
            SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as today_new,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as today_completed
        FROM applications
    ";
    
    $todayParams = [];
    if (!empty($params[':filter_date'])) {
        $todaySql .= " WHERE DATE(trip_date) = :filter_date";
        $todayParams[':filter_date'] = $params[':filter_date'];
    } else {
        $todaySql .= " WHERE DATE(trip_date) = CURDATE()";
    }

    $todayStmt = $pdo->prepare($todaySql);
    $todayStmt->execute($todayParams);
    $todayStats = $todayStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'applications' => [
            'total' => (int)$appStats['total'],
            'new' => (int)$appStats['new'],
            'in_progress' => (int)$appStats['in_progress'],
            'completed' => (int)$appStats['completed'],
            'cancelled' => (int)$appStats['cancelled']
        ],
        'drivers' => [
            'total' => (int)$driverStats['total'],
            'active' => (int)$driverStats['active'],
            'busy' => (int)$driverStats['busy'],
            'inactive' => (int)$driverStats['inactive']
        ],
        'vehicles' => [
            'total' => (int)$vehicleStats['total'],
            'available' => (int)$vehicleStats['available'],
            'in_use' => (int)$vehicleStats['in_use'],
            'maintenance' => (int)$vehicleStats['maintenance']
        ],
        'revenue' => [
            'total' => (float)$revenueStats['total_revenue'],
            'paid' => (float)$revenueStats['paid'],
            'pending' => (float)$revenueStats['pending']
        ],
        'today' => [
            'total' => (int)$todayStats['today_total'],
            'new' => (int)$todayStats['today_new'],
            'completed' => (int)$todayStats['today_completed']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Ошибка получения статистики: ' . $e->getMessage()
    ]);
}
