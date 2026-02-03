<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';

function digitsOnly($value)
{
    return preg_replace('/\D+/', '', (string)($value ?? ''));
}

// Helper functions for different HTTP methods
function handleGetRequest($conn) {
    // Check if it's a list request
    if (isset($_GET['list']) && (string)$_GET['list'] === '1') {
        // Allow public access to user list, but only admins see full list
        $role = $_SESSION['user_role'] ?? null;
        
        // If not authenticated or not admin, return empty list
        if ($role !== 'admin') {
            echo json_encode([
                'success' => true, 
                'items' => [],
                'data' => []
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        // Базовый запрос
        $query = 'SELECT id, username, full_name, email, phone, role, is_active FROM users WHERE 1=1';
        $params = [];
        
        // Поиск по тексту
        $searchQuery = $_GET['search'] ?? null;
        if ($searchQuery && strlen($searchQuery) >= 2) {
            $searchLike = '%' . $searchQuery . '%';
            $query .= " AND (username LIKE :search OR full_name LIKE :search OR email LIKE :search OR phone LIKE :search)";
            $params[':search'] = $searchLike;
        }
        
        $query .= ' ORDER BY created_at DESC LIMIT 200';
        
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        // Return data in the format expected by JavaScript
        echo json_encode([
            'success' => true, 
            'items' => $users,
            'data' => $users
        ], JSON_UNESCAPED_UNICODE);
    } elseif (isset($_GET['id'])) {
        $requestedId = (int)$_GET['id'];
        $sessionUserId = (int)($_SESSION['user_id'] ?? 0);
        $role = $_SESSION['user_role'] ?? null;

        if ($sessionUserId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($role !== 'admin' && $requestedId !== $sessionUserId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $sql = "SELECT
                    u.id,
                    u.username,
                    u.first_name,
                    u.last_name,
                    u.patronymic,
                    u.full_name,
                    u.name,
                    u.email,
                    u.phone,
                    u.role,
                    u.status,
                    u.is_active,
                    u.company_id,
                    u.last_login,
                    u.created_at,
                    c.name AS company_name
                FROM users u
                LEFT JOIN companies c ON u.company_id = c.id
                WHERE u.id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $requestedId, PDO::PARAM_INT);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            echo json_encode(['success' => true, 'item' => $user], JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found'], JSON_UNESCAPED_UNICODE);
        }
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid request'], JSON_UNESCAPED_UNICODE);
    }
}

function handlePutRequest($conn) {
    // Only admin can update users
    $role = $_SESSION['user_role'] ?? 'user';
    if ($role !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only admin can update users'], JSON_UNESCAPED_UNICODE);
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
    $allowedFields = ['first_name', 'last_name', 'patronymic', 'name', 'email', 'phone', 'role', 'status', 'is_active', 'company_id'];
    $updateData = [];
    $updateFields = [];
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updateData[$field] = $data[$field];
            $updateFields[] = "$field = :$field";
        }
    }
    
    // Handle password update separately
    if (isset($data['password']) && !empty($data['password'])) {
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        $updateData['password'] = $passwordHash;
        $updateData['password_hash'] = $passwordHash;
        $updateFields[] = "password = :password";
        $updateFields[] = "password_hash = :password_hash";
    }
    
    if (empty($updateFields)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No valid fields to update'], JSON_UNESCAPED_UNICODE);
        return;
    }
    
    $updateData['id'] = $id;
    
    $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute($updateData);
    
    // Log the update
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $logSql = 'INSERT INTO activity_log (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, description)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
    $logStmt = $conn->prepare($logSql);
    $logStmt->execute([
        $userId,
        'update',
        'users',
        $id,
        json_encode(['role' => 'old_role'], JSON_UNESCAPED_UNICODE), // TODO: Get old values
        json_encode($data, JSON_UNESCAPED_UNICODE),
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        "Обновлен пользователь #$id"
    ]);
    
    echo json_encode(['success' => true, 'id' => $id, 'message' => 'User updated successfully'], JSON_UNESCAPED_UNICODE);
}

function handleDeleteRequest($conn) {
    // Only admin can delete users
    $role = $_SESSION['user_role'] ?? 'user';
    if ($role !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only admin can delete users'], JSON_UNESCAPED_UNICODE);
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
    $sql = "UPDATE users SET is_active = 0 WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    
    // Log the deletion
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $logSql = 'INSERT INTO activity_log (user_id, action, entity_type, entity_id, ip_address, user_agent, description)
               VALUES (?, ?, ?, ?, ?, ?, ?)';
    $logStmt = $conn->prepare($logSql);
    $logStmt->execute([
        $userId,
        'delete',
        'users',
        $id,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        "Удален пользователь #$id"
    ]);
    
    echo json_encode(['success' => true, 'message' => 'User deleted successfully'], JSON_UNESCAPED_UNICODE);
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

    // Only admins can create users
    if (($_SESSION['user_role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Недостаточно прав'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Support both JSON and form-data
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data) || empty($data)) {
        $data = $_POST;
    }

    $errors = [];

    $firstName = trim((string)($data['first_name'] ?? ''));
    $lastName = trim((string)($data['last_name'] ?? ''));
    $patronymic = trim((string)($data['patronymic'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $phone = trim((string)($data['phone'] ?? ''));
    $username = trim((string)($data['username'] ?? ''));
    $password = (string)($data['password'] ?? '');
    $role = trim((string)($data['role'] ?? ''));

    if ($lastName === '') $errors['last_name'] = 'Укажите фамилию';
    if ($firstName === '') $errors['first_name'] = 'Укажите имя';

    if ($email === '') {
        $errors['email'] = 'Укажите email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный email';
    }

    if ($phone === '') {
        $errors['phone'] = 'Укажите телефон';
    } elseif (strlen(digitsOnly($phone)) < 10) {
        $errors['phone'] = 'Некорректный телефон';
    }

    if ($username === '') $errors['username'] = 'Укажите логин';
    if ($password === '') $errors['password'] = 'Укажите пароль';
    if ($role === '') $errors['role'] = 'Укажите роль';

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Ошибка валидации', 'errors' => $errors], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $checkStmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE email = ? OR username = ?');
    $checkStmt->execute([$email, $username]);
    if ((int)$checkStmt->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'error' => 'Пользователь с таким email или логином уже существует',
            'errors' => [
                'email' => 'Email или логин уже заняты',
                'username' => 'Email или логин уже заняты'
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $fullName = trim($lastName . ' ' . $firstName . ' ' . $patronymic);

    $insertData = [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'patronymic' => $patronymic ?: null,
        'company_id' => !empty($data['company_id']) ? (int)$data['company_id'] : null,
        'email' => $email,
        'phone' => $phone,
        'username' => $username,
        'password' => $passwordHash,
        'password_hash' => $passwordHash,
        'full_name' => $fullName,
        'name' => $fullName,
        'role' => $role,
        'status' => $data['status'] ?? 'active',
        'is_active' => 1
    ];

    $creatorId = (int)($_SESSION['user_id'] ?? 0);

    $conn->beginTransaction();

    $stmt = $conn->prepare("INSERT INTO users (
        first_name, last_name, patronymic, company_id, email, phone,
        username, password, password_hash, full_name, name, role, status, is_active
    ) VALUES (
        :first_name, :last_name, :patronymic, :company_id, :email, :phone,
        :username, :password, :password_hash, :full_name, :name, :role, :status, :is_active
    )");
    $stmt->execute($insertData);
    $newUserId = (int)$conn->lastInsertId();

    $logData = $insertData;
    unset($logData['password'], $logData['password_hash']);

    $logStmt = $conn->prepare(
        'INSERT INTO activity_log (user_id, action, entity_type, entity_id, new_values, ip_address, user_agent, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $logStmt->execute([
        $creatorId,
        'create',
        'users',
        $newUserId,
        json_encode($logData, JSON_UNESCAPED_UNICODE),
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        "Добавлен пользователь {$fullName} ({$username})"
    ]);

    $conn->commit();

    echo json_encode([
        'success' => true,
        'id' => $newUserId,
        'user' => [
            'id' => $newUserId,
            'full_name' => $fullName,
            'username' => $username,
            'role' => $role
        ],
        'message' => 'Пользователь успешно добавлен'
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log('API users error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    file_put_contents('/tmp/php_errors.log', date('Y-m-d H:i:s') . ' - API users error: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Ошибка при обработке запроса', 'debug' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
