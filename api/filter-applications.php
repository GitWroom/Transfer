<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get parameters
$date = $_GET['date'] ?? date('Y-m-d');
$driverId = $_GET['driver'] ?? null;
$customer = $_GET['customer'] ?? null;
$appNumber = $_GET['app_number'] ?? null;
$vehicleId = $_GET['vehicle'] ?? null;
$companyId = $_GET['company'] ?? null;
$city = $_GET['city'] ?? null;
$status = $_GET['status'] ?? null;

// Get user context
$userContext = [
    'user_id' => $_SESSION['user_id'],
    'role' => $_SESSION['user_role'],
    'company_id' => $_SESSION['company_id'] ?? null
];

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Build base query with ACL filtering
    $baseQuery = "SELECT COUNT(*) as total FROM applications a WHERE DATE(a.trip_date) = :selected_date";
    $params = [':selected_date' => $date];
    
    if ($userContext['role'] === 'client' || $userContext['role'] === 'manager') {
        $baseQuery .= " AND (a.executor_company_id = :company_id OR a.executor_company_id IS NULL)";
        $params[':company_id'] = $userContext['company_id'];
    } elseif ($userContext['role'] === 'driver') {
        $baseQuery .= " AND a.driver_id = (SELECT id FROM drivers WHERE user_id = :user_id)";
        $params[':user_id'] = $userContext['user_id'];
    }
    
    // Apply filters
    $filterConditions = [];
    if ($driverId) {
        $filterConditions[] = "a.driver_id = :driver_id";
        $params[':driver_id'] = $driverId;
    }
    if ($customer) {
        $filterConditions[] = "a.customer_name LIKE :customer";
        $params[':customer'] = '%' . $customer . '%';
    }
    if ($appNumber) {
        $filterConditions[] = "a.app_number LIKE :app_number";
        $params[':app_number'] = '%' . $appNumber . '%';
    }
    if ($vehicleId) {
        $filterConditions[] = "a.vehicle_id = :vehicle_id";
        $params[':vehicle_id'] = $vehicleId;
    }
    if ($companyId) {
        $filterConditions[] = "(a.customer_company_id = :filter_company_id OR a.executor_company_id = :filter_company_id)";
        $params[':filter_company_id'] = $companyId;
    }
    if ($city) {
        $filterConditions[] = "a.city LIKE :city";
        $params[':city'] = '%' . $city . '%';
    }
    if ($status) {
        $filterConditions[] = "a.status = :status";
        $params[':status'] = $status;
    }
    
    if (!empty($filterConditions)) {
        $baseQuery .= " AND " . implode(" AND ", $filterConditions);
    }
    
    // KPI Stats
    $stats = [];
    
    // 1. Total applications
    $stmt = $conn->prepare($baseQuery);
    $stmt->execute($params);
    $stats['total'] = (int)$stmt->fetchColumn();
    
    // 2. New applications
    $stmt = $conn->prepare($baseQuery . " AND a.status = 'new'");
    $stmt->execute($params);
    $stats['new'] = (int)$stmt->fetchColumn();
    
    // 3. Requires attention
    $stmt = $conn->prepare($baseQuery . " AND a.status = 'requires_attention'");
    $stmt->execute($params);
    $stats['requires_attention'] = (int)$stmt->fetchColumn();
    
    // 4. In progress
    $stmt = $conn->prepare($baseQuery . " AND a.status = 'in_progress'");
    $stmt->execute($params);
    $stats['in_progress'] = (int)$stmt->fetchColumn();
    
    // Get applications for the table
    $applicationsQuery = "SELECT a.*, 
        d.full_name as driver_name,
        v.license_plate as vehicle_plate,
        v.class_type as vehicle_class,
        ec.name as executor_company_name,
        cc.name as customer_company_name
    FROM applications a
    LEFT JOIN drivers d ON a.driver_id = d.id
    LEFT JOIN vehicles v ON a.vehicle_id = v.id
    LEFT JOIN companies ec ON a.executor_company_id = ec.id
    LEFT JOIN companies cc ON a.customer_company_id = cc.id
    WHERE DATE(a.trip_date) = :selected_date";
    
    $appParams = [':selected_date' => $date];
    
    // Apply ACL filtering
    if ($userContext['role'] === 'client' || $userContext['role'] === 'manager') {
        $applicationsQuery .= " AND (a.executor_company_id = :company_id OR a.executor_company_id IS NULL)";
        $appParams[':company_id'] = $userContext['company_id'];
    } elseif ($userContext['role'] === 'driver') {
        $applicationsQuery .= " AND a.driver_id = (SELECT id FROM drivers WHERE user_id = :user_id)";
        $appParams[':user_id'] = $userContext['user_id'];
    }
    
    // Apply filters
    if (!empty($filterConditions)) {
        $applicationsQuery .= " AND " . implode(" AND ", $filterConditions);
    }
    
    // Merge params
    foreach ($params as $key => $value) {
        if ($key !== ':selected_date' && $key !== ':company_id' && $key !== ':user_id') {
            $appParams[$key] = $value;
        }
    }
    
    $applicationsQuery .= " ORDER BY a.trip_date";
    
    $applicationsStmt = $conn->prepare($applicationsQuery);
    $applicationsStmt->execute($appParams);
    $applications = $applicationsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'applications' => $applications
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}