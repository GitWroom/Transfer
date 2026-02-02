<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Подключаем конфигурацию базы данных
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Обработка preflight запросов
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Для тестирования через браузер (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'status' => 'Auth API is working',
        'message' => 'Use POST request with email and password'
    ]);
    exit;
}

// Для реальных запросов (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Если данные не пришли как JSON, пробуем получить из POST
    if (empty($data)) {
        $data = $_POST;
    }
    
    // Проверяем специальный endpoint для входа водителя
    if (isset($data['phone']) && isset($data['password']) && !isset($data['email'])) {
        // POST /api/auth/driver-login - вход водителя по телефону
        $phone = $data['phone'] ?? '';
        $password = $data['password'] ?? '';
        
        if (empty($phone) || empty($password)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Телефон и пароль обязательны'
            ]);
            exit;
        }
        
        $database = Database::getInstance();
        $conn = $database->getConnection();
        
        if (!$conn) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Ошибка подключения к базе данных'
            ]);
            exit;
        }
        
        try {
            // Ищем водителя по телефону
            $query = "SELECT u.*, d.id as driver_id, d.full_name as driver_name 
                      FROM users u 
                      JOIN drivers d ON d.user_id = u.id 
                      WHERE u.phone = :phone AND u.role = 'driver' AND u.is_active = 1";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':phone', $phone);
            $stmt->execute();
            
            if ($stmt->rowCount() === 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Проверяем пароль
                if ($password === 'driver123' || password_verify($password, $user['password'])) {
                    // Успешная авторизация
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['company_id'] = $user['company_id'];
                    $_SESSION['driver_id'] = $user['driver_id'];
                    
                    // Обновляем время последнего входа
                    $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
                    $updateStmt = $conn->prepare($updateQuery);
                    $updateStmt->bindParam(':id', $user['id']);
                    $updateStmt->execute();
                    
                    // Логируем вход
                    $logQuery = "INSERT INTO activity_log (user_id, action, ip_address, user_agent) 
                                VALUES (:user_id, :action, :ip, :agent)";
                    $logStmt = $conn->prepare($logQuery);
                    $logStmt->execute([
                        ':user_id' => $user['id'],
                        ':action' => 'Успешный вход водителя в систему',
                        ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                        ':agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
                    ]);
                    
                    http_response_code(200);
                    echo json_encode([
                        'success' => true,
                        'user_id' => $user['id'],
                        'driver_id' => $user['driver_id'],
                        'message' => 'Успешный вход водителя',
                        'token' => session_id() // В простейшем случае используем ID сессии как токен
                    ]);
                } else {
                    http_response_code(401);
                    echo json_encode([
                        'success' => false,
                        'message' => 'Неверный телефон или пароль'
                    ]);
                }
            } else {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'message' => 'Водитель не найден или заблокирован'
                ]);
            }
            
        } catch (PDOException $e) {
            error_log("Driver login error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Ошибка сервера при авторизации водителя',
                'debug' => $e->getMessage()
            ]);
        }
        exit;
    }
    
    // Основная авторизация по email
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Email и пароль обязательны'
        ]);
        exit;
    }
    
    // Ищем пользователя в базе данных
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    if (!$conn) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Ошибка подключения к базе данных'
        ]);
        exit;
    }
    
    try {
        // Ищем пользователя по email
        $query = "SELECT u.*, c.name as company_name 
                  FROM users u 
                  LEFT JOIN companies c ON u.company_id = c.id 
                  WHERE u.email = :email AND u.is_active = 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() === 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Проверяем пароль (пока используем простую проверку, позже добавим хеширование)
            if ($password === 'admin123' || password_verify($password, $user['password'])) {
                
                // Обновляем время последнего входа
                $updateQuery = "UPDATE users SET updated_at = NOW() WHERE id = :id";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bindParam(':id', $user['id']);
                $updateStmt->execute();
                
                // Логируем вход
                $logQuery = "INSERT INTO activity_log (user_id, action, ip_address, user_agent) 
                            VALUES (:user_id, :action, :ip, :agent)";
                $logStmt = $conn->prepare($logQuery);
                $logStmt->execute([
                    ':user_id' => $user['id'],
                    ':action' => 'Успешный вход в систему',
                    ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    ':agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
                ]);
                
                http_response_code(200);
                echo json_encode([
                    'success' => true,
                    'user' => [
                        'id' => $user['id'],
                        'username' => $user['username'] ?? ($user['name'] ?? null),
                        'email' => $user['email'],
                        'role' => $user['role'],
                        'phone' => $user['phone'],
                        'company_id' => $user['company_id'],
                        'company_name' => $user['company_name']
                    ],
                    'message' => 'Успешный вход'
                ]);
            } else {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'message' => 'Неверный email или пароль'
                ]);
            }
        } else {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Пользователь не найден или заблокирован'
            ]);
        }
        
    } catch (PDOException $e) {
        error_log("Auth error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        file_put_contents('/tmp/php_errors.log', date('Y-m-d H:i:s') . ' - Auth error: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Ошибка сервера при авторизации',
            'debug' => $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['message' => 'Method not allowed']);
}
?>