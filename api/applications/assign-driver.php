<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../auth.php';

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get application ID from URL
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts = explode('/', $path);
$appId = $parts[count($parts) - 2] ?? null;

if (!$appId || !is_numeric($appId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid application ID']);
    exit;
}

// Get driver ID from POST data
$driverId = $_POST['driver_id'] ?? null;

if (!$driverId || !is_numeric($driverId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid driver ID']);
    exit;
}

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Check if application exists and user has access
    $checkQuery = "SELECT id FROM applications a WHERE a.id = :app_id";
    $checkParams = [':app_id' => $appId];
    
    $userContext = [
        'user_id' => $_SESSION['user_id'],
        'role' => $_SESSION['user_role'],
        'company_id' => $_SESSION['company_id'] ?? null
    ];
    
    if ($userContext['role'] === 'client' || $userContext['role'] === 'manager') {
        $checkQuery .= " AND (a.executor_company_id = :company_id OR a.executor_company_id IS NULL)";
        $checkParams[':company_id'] = $userContext['company_id'];
    } elseif ($userContext['role'] === 'driver') {
        $checkQuery .= " AND a.driver_id = (SELECT id FROM drivers WHERE user_id = :user_id)";
        $checkParams[':user_id'] = $userContext['user_id'];
    }
    
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->execute($checkParams);
    
    if (!$checkStmt->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Access denied or application not found']);
        exit;
    }
    
    // Check if driver exists
    $driverQuery = "SELECT id FROM drivers WHERE id = :driver_id";
    $driverParams = [':driver_id' => $driverId];
    
    if ($userContext['role'] === 'client' || $userContext['role'] === 'manager') {
        $driverQuery .= " AND company_id = :company_id";
        $driverParams[':company_id'] = $userContext['company_id'];
    }
    
    $driverStmt = $conn->prepare($driverQuery);
    $driverStmt->execute($driverParams);
    
    if (!$driverStmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Driver not found or not accessible']);
        exit;
    }
    
    // Update application with new driver
    $updateQuery = "UPDATE applications SET driver_id = :driver_id, updated_at = CURRENT_TIMESTAMP WHERE id = :app_id";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->execute([
        ':driver_id' => $driverId,
        ':app_id' => $appId
    ]);
    
    // Log the action in application history
    $historyQuery = "INSERT INTO application_history 
        (application_id, action_type, old_value, new_value, changed_field, action_by) 
        VALUES (:app_id, 'driver_assigned', :old_driver, :new_driver, 'driver_id', :user_id)";
    
    $historyStmt = $conn->prepare($historyQuery);
    $historyStmt->execute([
        ':app_id' => $appId,
        ':old_driver' => 'NULL',
        ':new_driver' => $driverId,
        ':user_id' => $_SESSION['user_id']
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Driver assigned successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}