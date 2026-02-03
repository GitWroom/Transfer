<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/ApiHelper.php';

// Helper functions for different HTTP methods
function handleGetRequest($conn) {
    $action = $_GET['action'] ?? null;
    $isList = isset($_GET['list']) && (string)$_GET['list'] === '1';
    $onlyCustomers = isset($_GET['customers']) && (string)$_GET['customers'] === '1';

    if ($isList || $action === 'list' || $action === null) {
        // Get list of companies with ACL filtering
        $role = $_SESSION['user_role'] ?? null;
        $userId = (int)($_SESSION['user_id'] ?? 0);
        
        $sql = 'SELECT id, name, city, inn, is_customer FROM companies WHERE 1=1';
        $params = [];
        
        // Поиск по тексту
        $searchQuery = $_GET['search'] ?? null;
        if ($searchQuery && strlen($searchQuery) >= 2) {
            $searchLike = '%' . $searchQuery . '%';
            $sql .= " AND (name LIKE :search OR city LIKE :search OR inn LIKE :search)";
            $params[':search'] = $searchLike;
        }
        
        // Apply ACL filtering based on user role (only if authenticated)
        if ($role === 'admin' || $role === null) {
            // ВАЖНО: Публичный доступ (role === null) - только для DEMO/РАЗРАБОТКИ
            // В PRODUCTION требовать аутентификацию для всех запросов!
            // Admin or unauthenticated users can see all companies
        } elseif ($role === 'manager' && $userId > 0) {
            // Manager can only see their own company
            $sql .= " AND id = (SELECT company_id FROM users WHERE id = :userId)";
            $params[':userId'] = $userId;
        } elseif ($userId > 0) {
            // Regular authenticated users can only see their own company
            $sql .= " AND id = (SELECT company_id FROM users WHERE id = :userId)";
            $params[':userId'] = $userId;
        }
        
        if ($onlyCustomers) {
            $sql .= ' AND is_customer = 1';
        }
        
        $sql .= ' ORDER BY name ASC LIMIT 500';
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $companies = $stmt->fetchAll();

        // Return data in the format expected by JavaScript
        echo json_encode([
            'success' => true, 
            'items' => $companies,
            'data' => $companies
        ], JSON_UNESCAPED_UNICODE);
    } elseif (isset($_GET['id'])) {
        $companyId = (int)$_GET['id'];
        $role = $_SESSION['user_role'] ?? null;
        $userId = (int)($_SESSION['user_id'] ?? 0);

        if ($role !== null && $role !== 'admin') {
            if ($userId <= 0) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $stmt = $conn->prepare('SELECT company_id FROM users WHERE id = :userId');
            $stmt->execute([':userId' => $userId]);
            $userCompanyId = (int)$stmt->fetchColumn();

            if ($userCompanyId !== $companyId) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden'], JSON_UNESCAPED_UNICODE);
                return;
            }
        }

        $sql = "SELECT
                    c.*,
                    COUNT(a.id) AS applications_count,
                    SUM(CASE WHEN a.status = 'completed' THEN a.order_amount ELSE 0 END) AS total_revenue
                FROM companies c
                LEFT JOIN applications a ON c.id = a.customer_company_id
                WHERE c.id = :id
                GROUP BY c.id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $companyId, PDO::PARAM_INT);
        $stmt->execute();

        $company = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($company) {
            echo json_encode(['success' => true, 'item' => $company], JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Company not found'], JSON_UNESCAPED_UNICODE);
        }
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid request'], JSON_UNESCAPED_UNICODE);
    }
}

function handlePutRequest($conn) {
    // Only admin can update companies
    $role = $_SESSION['user_role'] ?? 'user';
    if ($role !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only admin can update companies'], JSON_UNESCAPED_UNICODE);
        return;
    }
    
    // Get ID from query string
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required'], JSON_UNESCAPED_UNICODE);
        return;
    }
    
    $id = (int)$_GET['id'];
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON'], JSON_UNESCAPED_UNICODE);
        return;
    }
    
    // Build update query
    $allowedFields = ['name', 'phone', 'email', 'address', 'inn', 'dispatcher_phone', 'dispatcher_name', 'city', 'is_customer'];
    $updateData = [];
    $updateFields = [];
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updateData[$field] = $data[$field];
            $updateFields[] = "$field = :$field";
        }
    }
    
    if (empty($updateFields)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No valid fields to update'], JSON_UNESCAPED_UNICODE);
        return;
    }
    
    $updateData['id'] = $id;
    
    $sql = "UPDATE companies SET " . implode(', ', $updateFields) . " WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute($updateData);
    
    // Log the update
    $userInfo = ApiHelper::getUserInfo();
    ApiHelper::logActivity(
        $conn,
        $userInfo['user_id'],
        'update',
        'companies',
        $id,
        null, // Could fetch old values first if needed
        $data,
        "Обновлена компания #$id"
    );
    
    echo json_encode(['success' => true, 'id' => $id, 'message' => 'Company updated successfully'], JSON_UNESCAPED_UNICODE);
}

function handleDeleteRequest($conn) {
    // Only admin can delete companies
    $role = $_SESSION['user_role'] ?? 'user';
    if ($role !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only admin can delete companies'], JSON_UNESCAPED_UNICODE);
        return;
    }
    
    // Get ID from query string
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required'], JSON_UNESCAPED_UNICODE);
        return;
    }
    
    $id = (int)$_GET['id'];
    
    // Soft delete: set is_active to 0
    $sql = "UPDATE companies SET is_active = 0 WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    
    // Log the deletion
    $userInfo = ApiHelper::getUserInfo();
    ApiHelper::logActivity(
        $conn,
        $userInfo['user_id'],
        'delete',
        'companies',
        $id,
        null,
        null,
        "Удалена компания #$id"
    );
    
    echo json_encode(['success' => true, 'message' => 'Company deleted successfully'], JSON_UNESCAPED_UNICODE);
}

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();

    // Handle different HTTP methods
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        handleGetRequest($conn);
        exit;
    }
    
    // For non-GET methods, require authentication
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        handlePutRequest($conn);
        exit;
    } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        handleDeleteRequest($conn);
        exit;
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Метод не поддерживается'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data) || empty($data)) {
        $data = $_POST;
    }

    $name = trim((string)($data['name'] ?? ''));
    if ($name === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Company name required', 'errors' => ['name' => 'Укажите название компании']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $conn->prepare('INSERT INTO companies (name, phone, email, address, inn, dispatcher_phone, dispatcher_name, city, is_customer) VALUES (:name, :phone, :email, :address, :inn, :dispatcher_phone, :dispatcher_name, :city, :is_customer)');
    $stmt->execute([
        ':name' => $name,
        ':phone' => $data['phone'] ?? null,
        ':email' => $data['email'] ?? null,
        ':address' => $data['address'] ?? null,
        ':inn' => $data['inn'] ?? null,
        ':dispatcher_phone' => $data['dispatcher_phone'] ?? null,
        ':dispatcher_name' => $data['dispatcher_name'] ?? null,
        ':city' => $data['city'] ?? null,
        ':is_customer' => isset($data['is_customer']) ? (int)$data['is_customer'] : 1
    ]);

    $companyId = (int)$conn->lastInsertId();
    
    // Log activity
    $userInfo = ApiHelper::getUserInfo();
    ApiHelper::logActivity(
        $conn,
        $userInfo['user_id'],
        'create',
        'companies',
        $companyId,
        null,
        $data,
        "Создана компания '$name' #$companyId"
    );

    echo json_encode(['success' => true, 'id' => $companyId, 'message' => 'Компания успешно создана'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('API companies error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    file_put_contents('/tmp/php_errors.log', date('Y-m-d H:i:s') . ' - API companies error: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Ошибка при обработке запроса', 'debug' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
