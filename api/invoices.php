<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/DateHelper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $conn = Database::getInstance()->getConnection();
    
    // GET список или GET одного счета
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // GET одного счета по ID
        if (isset($_GET['id']) && !isset($_GET['list'])) {
            $id = intval($_GET['id']);
            $stmt = $conn->prepare("
                SELECT i.*, c.name as company_name
                FROM invoices i 
                LEFT JOIN companies c ON i.company_id = c.id
                WHERE i.id = ?
            ");
            $stmt->execute([$id]);
            $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($invoice) {
                echo json_encode(['success' => true, 'item' => $invoice]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Счет не найден']);
            }
            exit;
        }
        
        // GET список счетов (по умолчанию)
        $query = "
            SELECT i.*, c.name as company_name
            FROM invoices i 
            LEFT JOIN companies c ON i.company_id = c.id
            WHERE 1=1
        ";
        
        $params = [];
        
        // Фильтрация по роли пользователя (только если есть сессия)
        $userRole = $_SESSION['user_role'] ?? null;
        $userId = $_SESSION['user_id'] ?? null;
        $companyId = $_SESSION['company_id'] ?? null;
        
        // Применяем фильтрацию только если пользователь авторизован
        if ($userRole !== null && $userId !== null) {
            if ($userRole === 'admin') {
                // Админ видит все счета
            } elseif ($userRole === 'client' || $userRole === 'manager') {
                // Клиент/менеджер видит только счета своей компании
                if ($companyId !== null) {
                    $query .= " AND i.company_id = :company_id";
                    $params[':company_id'] = $companyId;
                } else {
                    // Если у пользователя нет компании - не показываем ничего
                    $query .= " AND 1=0";
                }
            } else {
                // Остальные не видят счета
                $query .= " AND 1=0";
            }
        }
        // ВАЖНО: Публичный доступ без сессии - только для DEMO/РАЗРАБОТКИ
        // В PRODUCTION добавить обязательную аутентификацию!
        // Если нет сессии - показываем все счета (публичный доступ)
        
        // Фильтр по статусу
        if (isset($_GET['status']) && !empty($_GET['status'])) {
            $query .= " AND i.status = :status";
            $params[':status'] = $_GET['status'];
        }
        
        // Фильтр по компании
        if (isset($_GET['company_id']) && !empty($_GET['company_id'])) {
            $query .= " AND i.company_id = :company_id_filter";
            $params[':company_id_filter'] = $_GET['company_id'];
        }
        
        $query .= " ORDER BY i.created_at DESC LIMIT 100";
        
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'items' => $items ?: []
        ]);
        exit;
    }
    
    // PUT update
    if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? ($_GET['id'] ?? null);
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID is required']);
            exit;
        }
        
        $userId = $_SESSION['user_id'] ?? null;
        
        $allowedFields = ['company_id', 'amount', 'status', 'description', 'issue_date', 'due_date'];
        $updateData = [];
        $updateFields = [];
        
        $dateFields = ['issue_date', 'due_date'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                // Обработка полей с датами
                if (in_array($field, $dateFields)) {
                    $updateData[$field] = DateHelper::nullifyEmptyDate($data[$field]);
                } else {
                    $updateData[$field] = $data[$field];
                }
                $updateFields[] = "$field = :$field";
            }
        }
        
        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No valid fields to update']);
            exit;
        }
        
        $updateData['id'] = $id;
        $sql = "UPDATE invoices SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute($updateData);
        
        // Log activity
        $logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, new_values, description) VALUES (?, ?, ?, ?, ?, ?)');
        $logStmt->execute([
            $userId,
            'update',
            'invoice',
            $id,
            json_encode($data),
            "Обновлен счет #$id"
        ]);
        
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'Счет обновлен']);
        exit;
    }
    
    // DELETE
    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $id = $_GET['id'] ?? null;
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID is required']);
            exit;
        }
        
        $userId = $_SESSION['user_id'] ?? null;
        
        // Hard delete for invoices
        $stmt = $conn->prepare("DELETE FROM invoices WHERE id = ?");
        $stmt->execute([$id]);
        
        // Log activity
        $logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, description) VALUES (?, ?, ?, ?, ?)');
        $logStmt->execute([
            $userId,
            'delete',
            'invoice',
            $id,
            "Удален счет #$id"
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Счет удален']);
        exit;
    }
    
    // POST создание
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Валидация обязательных полей
        $required = ['company_id', 'amount'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => "Поле $field обязательно для заполнения"]);
                exit;
            }
        }
        
        $userId = $_SESSION['user_id'] ?? null;
        
        $stmt = $conn->prepare("
            INSERT INTO invoices (company_id, amount, status, description, issue_date, due_date)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['company_id'],
            $data['amount'],
            $data['status'] ?? 'pending',
            $data['description'] ?? null,
            DateHelper::nullifyEmptyDate($data['issue_date'] ?? null),
            DateHelper::nullifyEmptyDate($data['due_date'] ?? null)
        ]);
        
        $id = $conn->lastInsertId();
        
        // Log activity
        $logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, new_values, description) VALUES (?, ?, ?, ?, ?, ?)');
        $logStmt->execute([
            $userId,
            'create',
            'invoice',
            $id,
            json_encode($data),
            "Создан счет #$id"
        ]);
        
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'Счет успешно добавлен']);
        exit;
    }
    
} catch (Exception $e) {
    error_log('API invoices error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    file_put_contents('/tmp/php_errors.log', date('Y-m-d H:i:s') . ' - API invoices error: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка при обработке запроса', 'debug' => $e->getMessage()]);
}
?>
