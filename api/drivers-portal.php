<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Max-Age: 3600');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Подключаем конфигурацию
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Обработка preflight запросов
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Функция для проверки авторизации водителя
function requireDriverAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
        exit();
    }
    
    if ($_SESSION['user_role'] !== 'driver') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Доступ только для водителей']);
        exit();
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'driver_id' => $_SESSION['driver_id'] ?? null
    ];
}

// Функция для получения информации о водителе по user_id
function getDriverByUserId($user_id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM drivers WHERE user_id = ? AND status != 'deleted'");
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Функция для логирования действий
function logDriverAction($action, $driver_id, $description = null, $entity_type = null, $entity_id = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO activity_log (user_id, action, entity_type, entity_id, ip_address, user_agent, description) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_SESSION['user_id'],
            $action,
            $entity_type,
            $entity_id,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            $description
        ]);
    } catch (Throwable $e) {
        // ignore logging failures
    }
}

try {
    $conn = Database::getInstance()->getConnection();
    
    // Получаем путь запроса
    $request_uri = $_SERVER['REQUEST_URI'];
    $path = parse_url($request_uri, PHP_URL_PATH);
    $path_parts = explode('/', trim($path, '/'));
    
    // Убираем 'api' из пути
    if (!empty($path_parts) && $path_parts[0] === 'api') {
        array_shift($path_parts);
    }
    
    // Определяем endpoint
    $endpoint = $path_parts[0] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];
    
    // 1. Аутентификация и текущий водитель
    
    // GET /api/drivers/me - информация о текущем водителе
    if ($endpoint === 'drivers' && isset($path_parts[1]) && $path_parts[1] === 'me' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver = getDriverByUserId($auth['user_id'], $conn);
        
        if (!$driver) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Водитель не найден']);
            exit();
        }
        
        // Сохраняем driver_id в сессии
        $_SESSION['driver_id'] = $driver['id'];
        
        echo json_encode([
            'success' => true,
            'id' => $driver['id'],
            'user_id' => $driver['user_id'],
            'full_name' => $driver['full_name'],
            'phone' => $driver['phone'],
            'email' => $driver['email'],
            'photo' => $driver['photo'] ? 'data:image/jpeg;base64,' . base64_encode($driver['photo']) : null,
            'driver_status' => $driver['driver_status'],
            'rating' => $driver['rating'],
            'company_id' => $driver['company_id'],
            'created_at' => $driver['created_at']
        ]);
        exit();
    }
    
    // 2. Профиль водителя
    
    // GET /api/drivers/{id}/profile - данные профиля
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'profile' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);

        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }

        echo json_encode([
            'success' => true,
            'driver' => [
                'id' => $driver['id'],
                'user_id' => $driver['user_id'],
                'full_name' => $driver['full_name'],
                'phone' => $driver['phone'],
                'email' => $driver['email'],
                'photo' => $driver['photo'] ? 'data:image/jpeg;base64,' . base64_encode($driver['photo']) : null,
                'driver_status' => $driver['driver_status'],
                'rating' => $driver['rating'],
                'completed_applications' => $driver['completed_applications'],
                'total_income' => $driver['total_income'],
                'avg_client_rating' => $driver['avg_client_rating'] ?? null,
                'birth_date' => $driver['birth_date'] ?? null,
                'passport_series' => $driver['passport_series'],
                'passport_number' => $driver['passport_number'],
                'passport_issued_by' => $driver['passport_issued_by'],
                'passport_issue_date' => $driver['passport_issue_date'],
                'license_number' => $driver['license_number'],
                'license_categories' => $driver['license_categories'],
                'license_expiry_date' => $driver['license_expiry_date'],
                'address' => $driver['address'],
                'notify_email' => $driver['notify_email'] ?? 1,
                'notify_sms' => $driver['notify_sms'] ?? 0,
                'profile_visibility' => $driver['profile_visibility'] ?? 'private'
            ]
        ]);
        exit();
    }

    // PUT /api/drivers/{id}/profile - обновление профиля
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'profile' && $method === 'PUT') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель обновляет свой профиль
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $data = json_decode(file_get_contents("php://input"), true);
        
        $allowed_fields = [
            'first_name', 'last_name', 'middle_name',
            'full_name', 'email', 'phone', 'additional_phone',
            'birth_date', 'address',
            'passport_series', 'passport_number', 'passport_issued_by', 'passport_issue_date',
            'license_number', 'license_categories', 'license_expiry_date',
            'notify_email', 'notify_sms', 'profile_visibility'
        ];
        $updates = [];
        $params = [':driver_id' => $driver_id];
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }
        
        if (empty($updates)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Нет данных для обновления']);
            exit();
        }
        
        // Если передан full_name — используем его. Иначе пересчитываем из ФИО при изменении частей.
        if (isset($data['full_name']) && $data['full_name'] !== '') {
            $updates[] = "full_name = :full_name";
            $params[":full_name"] = $data['full_name'];
        } elseif (isset($data['first_name']) || isset($data['last_name']) || isset($data['middle_name'])) {
            $first_name = $data['first_name'] ?? $driver['first_name'];
            $last_name = $data['last_name'] ?? $driver['last_name'];
            $middle_name = $data['middle_name'] ?? $driver['middle_name'];
            $updates[] = "full_name = :full_name";
            $params[":full_name"] = trim("$last_name $first_name $middle_name");
        }

        // Смена пароля (через users.password_hash)
        if (!empty($data['new_password'])) {
            $current_password = $data['current_password'] ?? '';

            $stmt = $conn->prepare('SELECT id, password_hash FROM users WHERE id = ?');
            $stmt->execute([$auth['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Пользователь не найден']);
                exit();
            }

            if (empty($user['password_hash'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Смена пароля недоступна']);
                exit();
            }

            if (empty($current_password) || !password_verify($current_password, $user['password_hash'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Текущий пароль указан неверно']);
                exit();
            }

            $newHash = password_hash($data['new_password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$newHash, $auth['user_id']]);
        }

        $updates[] = "updated_at = NOW()";

        $sql = "UPDATE drivers SET " . implode(', ', $updates) . " WHERE id = :driver_id";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        // Получаем обновленные данные
        $stmt = $conn->prepare("SELECT * FROM drivers WHERE id = ?");
        $stmt->execute([$driver_id]);
        $updated_driver = $stmt->fetch(PDO::FETCH_ASSOC);
        
        logDriverAction('Обновлен профиль водителя', $driver_id, 'Обновление профиля водителя', 'driver', $driver_id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Профиль успешно обновлен',
            'driver' => $updated_driver
        ]);
        exit();
    }
    
    // PUT /api/drivers/{id}/status - изменение статуса водителя
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'status' && $method === 'PUT') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель изменяет свой статус
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $data = json_decode(file_get_contents("php://input"), true);
        $driver_status = $data['driver_status'] ?? '';
        
        $allowed_statuses = ['online', 'off_duty', 'vacation', 'sick_leave'];
        if (!in_array($driver_status, $allowed_statuses)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Недопустимый статус']);
            exit();
        }
        
        $stmt = $conn->prepare("UPDATE drivers SET driver_status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$driver_status, $driver_id]);
        
        logDriverAction('Изменен статус водителя', $driver_id, "Статус изменен на: $driver_status", 'driver', $driver_id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Статус успешно изменен',
            'driver_status' => $driver_status
        ]);
        exit();
    }
    
    // POST /api/drivers/{id}/photo - загрузка фото
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'photo' && $method === 'POST') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель загружает свое фото
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Файл не загружен']);
            exit();
        }
        
        $file = $_FILES['photo'];
        
        // Проверяем размер (10MB)
        if ($file['size'] > 10 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Размер файла не должен превышать 10MB']);
            exit();
        }
        
        // Проверяем тип файла
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime_type, $allowed_types)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Недопустимый тип файла']);
            exit();
        }
        
        $photo_data = file_get_contents($file['tmp_name']);
        
        $stmt = $conn->prepare("UPDATE drivers SET photo = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$photo_data, $driver_id]);
        
        logDriverAction('Загружено фото водителя', $driver_id, 'Загрузка фото водителя', 'driver', $driver_id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Фото успешно загружено',
            'photo_url' => 'data:' . $mime_type . ';base64,' . base64_encode($photo_data)
        ]);
        exit();
    }
    
    // 3. Документы водителя
    
    // GET /api/drivers/{id}/documents - список документов
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'documents' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель запрашивает свои документы
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $stmt = $conn->prepare("
            SELECT id, document_type, file_name, expiry_date, is_verified, created_at 
            FROM driver_documents 
            WHERE driver_id = ? AND is_active = 1 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$driver_id]);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'documents' => $documents
        ]);
        exit();
    }
    
    // POST /api/drivers/{id}/documents - загрузка документа
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'documents' && $method === 'POST') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель загружает свои документы
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Файл не загружен']);
            exit();
        }
        
        $data = $_POST;
        $document_type = $data['document_type'] ?? '';
        $expiry_date = $data['expiry_date'] ?? null;
        
        $allowed_types = ['license', 'insurance', 'medical', 'passport', 'other'];
        if (!in_array($document_type, $allowed_types)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Недопустимый тип документа']);
            exit();
        }
        
        $file = $_FILES['file'];
        
        // Проверяем размер (10MB)
        if ($file['size'] > 10 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Размер файла не должен превышать 10MB']);
            exit();
        }
        
        $file_data = file_get_contents($file['tmp_name']);
        
        $stmt = $conn->prepare("
            INSERT INTO driver_documents (driver_id, document_type, file_name, file_size, file_data, expiry_date) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $driver_id,
            $document_type,
            $file['name'],
            $file['size'],
            $file_data,
            $expiry_date ?: null
        ]);
        
        $document_id = $conn->lastInsertId();
        
        logDriverAction('Загружен документ водителя', $driver_id, "Загрузка документа: $document_type", 'driver_document', $document_id);
        
        // Получаем созданный документ
        $stmt = $conn->prepare("
            SELECT id, document_type, file_name, expiry_date, is_verified, created_at 
            FROM driver_documents WHERE id = ?
        ");
        $stmt->execute([$document_id]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Документ успешно загружен',
            'document' => $document
        ]);
        exit();
    }
    
    // GET /api/drivers/{id}/documents/{doc_id} - скачивание документа
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'documents' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        $doc_id = intval($path_parts[3]);
        
        // Проверяем что водитель запрашивает свои документы
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $stmt = $conn->prepare("SELECT * FROM driver_documents WHERE id = ? AND driver_id = ?");
        $stmt->execute([$doc_id, $driver_id]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$document) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Документ не найден']);
            exit();
        }
        
        // Определяем MIME тип
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_buffer($finfo, $document['file_data']);
        finfo_close($finfo);
        
        // Отправляем файл
        header('Content-Type: ' . $mime_type);
        header('Content-Disposition: attachment; filename="' . $document['file_name'] . '"');
        header('Content-Length: ' . $document['file_size']);
        echo $document['file_data'];
        exit();
    }
    
    // DELETE /api/drivers/{id}/documents/{doc_id} - удаление документа
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'documents' && $method === 'DELETE') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        $doc_id = intval($path_parts[3]);
        
        // Проверяем что водитель удаляет свои документы
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $stmt = $conn->prepare("SELECT * FROM driver_documents WHERE id = ? AND driver_id = ?");
        $stmt->execute([$doc_id, $driver_id]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$document) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Документ не найден']);
            exit();
        }
        
        // Проверяем можно ли удалить (только если не верифицирован)
        if ($document['is_verified']) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Нельзя удалить верифицированный документ']);
            exit();
        }
        
        $stmt = $conn->prepare("UPDATE driver_documents SET is_active = 0 WHERE id = ?");
        $stmt->execute([$doc_id]);
        
        logDriverAction('Удален документ водителя', $driver_id, "Удаление документа ID: $doc_id", 'driver_document', $doc_id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Документ успешно удален'
        ]);
        exit();
    }
    
    // 4. Заявки водителя
    
    // GET /api/drivers/{id}/applications - список заявок
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'applications' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель запрашивает свои заявки
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $status = $_GET['status'] ?? 'all';
        $limit = min(intval($_GET['limit'] ?? 50), 100);
        $offset = max(intval($_GET['offset'] ?? 0), 0);
        $sort_by = $_GET['sort_by'] ?? 'date_desc';
        
        $where_conditions = ["driver_id = ?"];
        $params = [$driver_id];
        
        if ($status !== 'all') {
            $where_conditions[] = "status = ?";
            $params[] = $status;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $order_by = "created_at DESC";
        if ($sort_by === 'date_asc') {
            $order_by = "created_at ASC";
        } elseif ($sort_by === 'status') {
            $order_by = "status ASC, created_at DESC";
        }
        
        // Получаем общее количество
        $count_sql = "SELECT COUNT(*) FROM applications WHERE $where_clause";
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->execute($params);
        $total = $count_stmt->fetchColumn();
        
        // Получаем заявки
        $sql = "
            SELECT id, app_number, customer_name, customer_phone, city, trip_date, status,
                   point_a_address, point_b_address, customer_cost, executor_cost, vehicle_id, created_at
            FROM applications 
            WHERE $where_clause 
            ORDER BY $order_by 
            LIMIT ? OFFSET ?
        ";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'total' => $total,
            'applications' => $applications
        ]);
        exit();
    }
    
    // GET /api/drivers/{id}/applications/{app_id} - детали заявки
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'applications' && isset($path_parts[4]) && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        $app_id = intval($path_parts[3]);
        
        // Проверяем что водитель запрашивает свои заявки
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $stmt = $conn->prepare("
            SELECT * FROM applications 
            WHERE id = ? AND driver_id = ?
        ");
        $stmt->execute([$app_id, $driver_id]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$application) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Заявка не найдена']);
            exit();
        }
        
        echo json_encode([
            'success' => true,
            'id' => $application['id'],
            'app_number' => $application['app_number'],
            'customer_name' => $application['customer_name'],
            'customer_phone' => $application['customer_phone'],
            'city' => $application['city'],
            'point_a_address' => $application['point_a_address'],
            'point_b_address' => $application['point_b_address'],
            'trip_date' => $application['trip_date'],
            'status' => $application['status'],
            'vehicle_id' => $application['vehicle_id'],
            'executor_cost' => $application['executor_cost'],
            'customer_cost' => $application['customer_cost'],
            'notes' => $application['notes'],
            'created_at' => $application['created_at']
        ]);
        exit();
    }
    
    // POST /api/drivers/{id}/applications/{app_id}/complete - завершить заявку
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'applications' && isset($path_parts[4]) && $path_parts[4] === 'complete' && $method === 'POST') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        $app_id = intval($path_parts[3]);

        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }

        $stmt = $conn->prepare('SELECT id, status FROM applications WHERE id = ? AND driver_id = ?');
        $stmt->execute([$app_id, $driver_id]);
        $app = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$app) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Заявка не найдена']);
            exit();
        }

        if ($app['status'] !== 'in_progress') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Заявку можно завершить только из статуса in_progress']);
            exit();
        }

        $stmt = $conn->prepare("UPDATE applications SET status = 'completed', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$app_id]);

        logDriverAction('Завершена заявка', $driver_id, "Заявка ID $app_id завершена", 'application', $app_id);

        echo json_encode(['success' => true, 'message' => 'Заявка завершена']);
        exit();
    }

    // PUT /api/drivers/{id}/applications/{app_id} - обновление заявки
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'applications' && isset($path_parts[4]) && $method === 'PUT') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        $app_id = intval($path_parts[3]);

        // Проверяем доступ
        $stmt = $conn->prepare('SELECT id, status FROM applications WHERE id = ? AND driver_id = ?');
        $stmt->execute([$app_id, $driver_id]);
        $app = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$app) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Заявка не найдена или доступ запрещен']);
            exit();
        }

        $data = json_decode(file_get_contents("php://input"), true);
        $allowed_fields = ['notes', 'customer_name', 'customer_phone', 'point_a_address', 'point_b_address'];
        $updates = [];
        $params = [':id' => $app_id];

        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($updates)) {
            echo json_encode(['success' => true, 'message' => 'Нет данных для обновления']);
            exit();
        }

        $stmt = $conn->prepare("UPDATE applications SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = :id");
        $stmt->execute($params);

        logDriverAction('Обновлена заявка', $driver_id, "Заявка #$app_id обновлена водителем", 'application', $app_id);

        echo json_encode(['success' => true, 'message' => 'Заявка обновлена']);
        exit();
    }

    // 5. Автомобиль и обслуживание

    // PUT /api/drivers/{id}/vehicle/{vehicle_id} - обновление автомобиля (ограниченно)
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'vehicle' && isset($path_parts[3]) && $method === 'PUT') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        $vehicle_id = intval($path_parts[3]);

        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }

        $stmt = $conn->prepare('SELECT * FROM vehicles WHERE id = ? AND (assigned_driver_id = ? OR current_driver_id = ?)');
        $stmt->execute([$vehicle_id, $driver_id, $driver_id]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$vehicle) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Автомобиль не найден']);
            exit();
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) $data = [];

        $allowed = ['brand', 'model', 'plate', 'year', 'color', 'vin'];
        $updates = [];
        $params = [':id' => $vehicle_id];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $data[$field] === '' ? null : $data[$field];
            }
        }

        if (!$updates) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Нет данных для обновления']);
            exit();
        }

        $updates[] = 'updated_at = NOW()';

        $sql = 'UPDATE vehicles SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        logDriverAction('Обновлен автомобиль', $driver_id, "Обновление автомобиля ID $vehicle_id", 'vehicle', $vehicle_id);

        $stmt = $conn->prepare('SELECT * FROM vehicles WHERE id = ?');
        $stmt->execute([$vehicle_id]);
        $updated = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'message' => 'Автомобиль обновлен', 'vehicle' => $updated]);
        exit();
    }

    
    // GET /api/drivers/{id}/vehicle - информация об автомобиле
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'vehicle' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель запрашивает свои данные
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        // Ищем автомобиль по assigned_driver_id или current_driver_id
        $stmt = $conn->prepare("
            SELECT v.* 
            FROM vehicles v 
            WHERE (v.assigned_driver_id = ? OR v.current_driver_id = ?) 
            AND v.status != 'deleted'
            ORDER BY 
                CASE 
                    WHEN v.assigned_driver_id = ? THEN 1
                    WHEN v.current_driver_id = ? THEN 2
                    ELSE 3
                END,
                v.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$driver_id, $driver_id, $driver_id, $driver_id]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$vehicle) {
            echo json_encode([
                'success' => true,
                'vehicle' => null,
                'message' => 'Автомобиль не назначен'
            ]);
            exit();
        }
        
        echo json_encode([
            'success' => true,
            'vehicle' => $vehicle
        ]);
        exit();
    }
    
    // PUT /api/vehicles/{id}/status - изменение статуса автомобиля
    if ($endpoint === 'vehicles' && isset($path_parts[2]) && $path_parts[2] === 'status' && $method === 'PUT') {
        $auth = requireDriverAuth();
        $vehicle_id = intval($path_parts[1]);
        
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Водитель не найден']);
            exit();
        }
        
        // Проверяем что автомобиль назначен этому водителю
        $stmt = $conn->prepare("
            SELECT * FROM vehicles 
            WHERE id = ? AND (assigned_driver_id = ? OR current_driver_id = ?)
        ");
        $stmt->execute([$vehicle_id, $driver['id'], $driver['id']]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$vehicle) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен к этому автомобилю']);
            exit();
        }
        
        $data = json_decode(file_get_contents("php://input"), true);
        $status = $data['status'] ?? '';
        
        $allowed_statuses = ['active', 'repair', 'damaged'];
        if (!in_array($status, $allowed_statuses)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Недопустимый статус']);
            exit();
        }
        
        $stmt = $conn->prepare("UPDATE vehicles SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $vehicle_id]);
        
        logDriverAction('Изменен статус автомобиля', $driver['id'], "Статус автомобиля ID $vehicle_id изменен на: $status", 'vehicle', $vehicle_id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Статус автомобиля успешно изменен',
            'vehicle_status' => $status
        ]);
        exit();
    }
    
    // GET /api/vehicles/{id}/maintenance - история обслуживания
    if ($endpoint === 'vehicles' && isset($path_parts[2]) && $path_parts[2] === 'maintenance' && $method === 'GET') {
        $auth = requireDriverAuth();
        $vehicle_id = intval($path_parts[1]);
        
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Водитель не найден']);
            exit();
        }
        
        // Проверяем доступ к автомобилю
        $stmt = $conn->prepare("
            SELECT * FROM vehicles 
            WHERE id = ? AND (assigned_driver_id = ? OR current_driver_id = ?)
        ");
        $stmt->execute([$vehicle_id, $driver['id'], $driver['id']]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$vehicle) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен к этому автомобилю']);
            exit();
        }
        
        $type = $_GET['type'] ?? 'all';
        $limit = min(intval($_GET['limit'] ?? 50), 100);
        $offset = max(intval($_GET['offset'] ?? 0), 0);
        $sort_by = $_GET['sort_by'] ?? 'date_desc';
        
        $where_conditions = ["vehicle_id = ?"];
        $params = [$vehicle_id];
        
        if ($type !== 'all') {
            $where_conditions[] = "type = ?";
            $params[] = $type;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $order_by = "maintenance_date DESC";
        if ($sort_by === 'date_asc') {
            $order_by = "maintenance_date ASC";
        }
        
        // Получаем общее количество
        $count_sql = "SELECT COUNT(*) FROM vehicle_maintenance WHERE $where_clause";
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->execute($params);
        $total = $count_stmt->fetchColumn();
        
        // Получаем записи
        $sql = "
            SELECT * FROM vehicle_maintenance 
            WHERE $where_clause 
            ORDER BY $order_by 
            LIMIT ? OFFSET ?
        ";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $maintenance = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'total' => $total,
            'maintenance' => $maintenance
        ]);
        exit();
    }
    
    // POST /api/vehicles/{id}/maintenance - добавление записи об обслуживании
    if ($endpoint === 'vehicles' && isset($path_parts[2]) && $path_parts[2] === 'maintenance' && $method === 'POST') {
        $auth = requireDriverAuth();
        $vehicle_id = intval($path_parts[1]);
        
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Водитель не найден']);
            exit();
        }
        
        // Проверяем доступ к автомобилю
        $stmt = $conn->prepare("
            SELECT * FROM vehicles 
            WHERE id = ? AND (assigned_driver_id = ? OR current_driver_id = ?)
        ");
        $stmt->execute([$vehicle_id, $driver['id'], $driver['id']]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$vehicle) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен к этому автомобилю']);
            exit();
        }
        
        $data = json_decode(file_get_contents("php://input"), true);
        
        $type = $data['type'] ?? '';
        $description = $data['description'] ?? '';
        $cost = floatval($data['cost'] ?? 0);
        $maintenance_date = $data['maintenance_date'] ?? '';
        $notes = $data['notes'] ?? null;
        
        $allowed_types = ['TO', 'repair', 'inspection'];
        if (!in_array($type, $allowed_types)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Недопустимый тип обслуживания']);
            exit();
        }
        
        if (empty($description)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Описание обязательно']);
            exit();
        }
        
        if (empty($maintenance_date)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Дата обслуживания обязательна']);
            exit();
        }
        
        $stmt = $conn->prepare("
            INSERT INTO vehicle_maintenance (vehicle_id, driver_id, type, description, cost, maintenance_date, notes, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $vehicle_id,
            $driver['id'],
            $type,
            $description,
            $cost,
            $maintenance_date,
            $notes,
            $auth['user_id']
        ]);
        
        $maintenance_id = $conn->lastInsertId();
        
        logDriverAction('Добавлено обслуживание автомобиля', $driver['id'], "Добавлено обслуживание: $type", 'vehicle_maintenance', $maintenance_id);
        
        // Получаем созданную запись
        $stmt = $conn->prepare("SELECT * FROM vehicle_maintenance WHERE id = ?");
        $stmt->execute([$maintenance_id]);
        $maintenance = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Запись об обслуживании добавлена',
            'maintenance' => $maintenance
        ]);
        exit();
    }
    
    // 6. Уведомления

    // GET /api/drivers/{id}/notifications - список уведомлений
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'notifications' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);

        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }

        $unreadOnly = ($_GET['unread'] ?? '') === '1';

        $sql = 'SELECT id, type, title, message, related_type, related_id, is_read, created_at FROM notifications WHERE user_id = ?';
        $params = [$auth['user_id']];
        if ($unreadOnly) {
            $sql .= ' AND is_read = 0';
        }
        $sql .= ' ORDER BY created_at DESC LIMIT 100';

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'notifications' => $notifications
        ]);
        exit();
    }

    // POST /api/drivers/{id}/notifications/{notification_id}/read - отметить как прочитанное
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'notifications' && isset($path_parts[4]) && $path_parts[4] === 'read' && $method === 'POST') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        $notification_id = intval($path_parts[3]);

        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }

        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $stmt->execute([$notification_id, $auth['user_id']]);

        echo json_encode(['success' => true]);
        exit();
    }

    // DELETE /api/drivers/{id}/notifications/{notification_id} - удалить уведомление
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'notifications' && isset($path_parts[3]) && $method === 'DELETE') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        $notification_id = intval($path_parts[3]);

        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }

        $stmt = $conn->prepare('DELETE FROM notifications WHERE id = ? AND user_id = ?');
        $stmt->execute([$notification_id, $auth['user_id']]);

        echo json_encode(['success' => true]);
        exit();
    }

    // 7. SOS Алерты
    
    // POST /api/drivers/{id}/alerts - отправка SOS сигнала
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'alerts' && $method === 'POST') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель отправляет алерт от своего имени
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $data = json_decode(file_get_contents("php://input"), true);
        
        $alert_type = $data['alert_type'] ?? '';
        $message = $data['message'] ?? '';
        $latitude = $data['latitude'] ?? null;
        $longitude = $data['longitude'] ?? null;
        $application_id = $data['application_id'] ?? null;
        
        $allowed_types = ['accident', 'mechanical_issue', 'evacuation', 'other'];
        if (!in_array($alert_type, $allowed_types)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Недопустимый тип алерта']);
            exit();
        }
        
        if (empty($message)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Сообщение обязательно']);
            exit();
        }
        
        // Создаем алерт
        $stmt = $conn->prepare("
            INSERT INTO driver_alerts (driver_id, application_id, alert_type, latitude, longitude, message, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'open')
        ");
        $stmt->execute([
            $driver_id,
            $application_id,
            $alert_type,
            $latitude,
            $longitude,
            $message
        ]);
        
        $alert_id = $conn->lastInsertId();
        
        logDriverAction('Отправлен SOS алерт', $driver_id, "Алерт: $alert_type - $message", 'driver_alert', $alert_id);
        
        // Создаем уведомления для админов и менеджеров
        $stmt = $conn->prepare("
            INSERT INTO notifications (user_id, type, title, message, related_type, related_id) 
            SELECT u.id, 'alert', 'SOS Алерт от водителя', 
                   CONCAT('Водитель ', d.full_name, ' отправил SOS алерт: ', ?, ' (ID: ', ?, ')'),
                   'driver_alert', ?
            FROM users u 
            JOIN drivers d ON d.user_id = u.id 
            WHERE u.role IN ('admin', 'manager') AND u.is_active = 1
        ");
        $stmt->execute([$message, $alert_id, $alert_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'SOS алерт отправлен',
            'alert_id' => $alert_id
        ]);
        exit();
    }
    
    // GET /api/drivers/{id}/alerts - история алертов
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'alerts' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель запрашивает свои алерты
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $status = $_GET['status'] ?? 'all';
        $limit = min(intval($_GET['limit'] ?? 50), 100);
        $offset = max(intval($_GET['offset'] ?? 0), 0);
        
        $where_conditions = ["driver_id = ?"];
        $params = [$driver_id];
        
        if ($status !== 'all') {
            $where_conditions[] = "status = ?";
            $params[] = $status;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        // Получаем общее количество
        $count_sql = "SELECT COUNT(*) FROM driver_alerts WHERE $where_clause";
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->execute($params);
        $total = $count_stmt->fetchColumn();
        
        // Получаем алерты
        $sql = "
            SELECT id, alert_type, message, status, created_at, resolved_at 
            FROM driver_alerts 
            WHERE $where_clause 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'total' => $total,
            'alerts' => $alerts
        ]);
        exit();
    }
    
    // 7. Заработки
    
    // GET /api/drivers/{id}/earnings - информация о заработках
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'earnings' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель запрашивает свои заработки
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $period = $_GET['period'] ?? 'month';
        
        $where_conditions = ["driver_id = ? AND status = 'completed'"];
        $params = [$driver_id];
        
        switch ($period) {
            case 'today':
                $where_conditions[] = "DATE(trip_date) = CURDATE()";
                break;
            case 'week':
                $where_conditions[] = "YEARWEEK(trip_date) = YEARWEEK(NOW())";
                break;
            case 'month':
                $where_conditions[] = "YEAR(trip_date) = YEAR(NOW()) AND MONTH(trip_date) = MONTH(NOW())";
                break;
            case 'all':
                // без дополнительных условий
                break;
            default:
                $period = 'month';
                $where_conditions[] = "YEAR(trip_date) = YEAR(NOW()) AND MONTH(trip_date) = MONTH(NOW())";
                break;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        // Получаем статистику за выбранный период
        $sql = "
            SELECT 
                COUNT(*) as completed_applications,
                COUNT(*) as completed_trips,
                COALESCE(SUM(customer_cost), 0) as total_earnings
            FROM applications 
            WHERE $where_clause
        ";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $total_earnings = floatval($stats['total_earnings']);
        $completed_applications = intval($stats['completed_applications']);
        $completed_trips = intval($stats['completed_trips']);
        $average_per_trip = $completed_trips > 0 ? round($total_earnings / $completed_trips, 2) : 0;
        
        // Получаем breakdown по периодам
        $breakdown = [];
        
        // Сегодня
        $stmt = $conn->prepare("
            SELECT COALESCE(SUM(customer_cost), 0) as earnings 
            FROM applications 
            WHERE driver_id = ? AND status = 'completed' AND DATE(trip_date) = CURDATE()
        ");
        $stmt->execute([$driver_id]);
        $breakdown['today'] = floatval($stmt->fetchColumn());
        
        // На этой неделе
        $stmt = $conn->prepare("
            SELECT COALESCE(SUM(customer_cost), 0) as earnings 
            FROM applications 
            WHERE driver_id = ? AND status = 'completed' AND YEARWEEK(trip_date) = YEARWEEK(NOW())
        ");
        $stmt->execute([$driver_id]);
        $breakdown['this_week'] = floatval($stmt->fetchColumn());
        
        // В этом месяце
        $stmt = $conn->prepare("
            SELECT COALESCE(SUM(customer_cost), 0) as earnings 
            FROM applications 
            WHERE driver_id = ? AND status = 'completed' AND YEAR(trip_date) = YEAR(NOW()) AND MONTH(trip_date) = MONTH(NOW())
        ");
        $stmt->execute([$driver_id]);
        $breakdown['this_month'] = floatval($stmt->fetchColumn());
        
        echo json_encode([
            'success' => true,
            'period' => $period,
            'total_earnings' => $total_earnings,
            'completed_applications' => $completed_applications,
            'completed_trips' => $completed_trips,
            'average_per_trip' => $average_per_trip,
            'breakdown' => $breakdown
        ]);
        exit();
    }
    
    // 8. Уведомления
    
    // GET /api/drivers/{id}/notifications - уведомления для водителя
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'notifications' && $method === 'GET') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        
        // Проверяем что водитель запрашивает свои уведомления
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        $is_read = $_GET['is_read'] ?? null;
        $limit = min(intval($_GET['limit'] ?? 50), 100);
        $offset = max(intval($_GET['offset'] ?? 0), 0);
        
        $where_conditions = ["user_id = ?"];
        $params = [$auth['user_id']];
        
        if ($is_read !== null) {
            $where_conditions[] = "is_read = ?";
            $params[] = intval($is_read);
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        // Получаем общее количество
        $count_sql = "SELECT COUNT(*) FROM notifications WHERE $where_clause";
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->execute($params);
        $total = $count_stmt->fetchColumn();
        
        // Получаем уведомления
        $sql = "
            SELECT id, type, title, message, is_read, created_at, related_type, related_id 
            FROM notifications 
            WHERE $where_clause 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'total' => $total,
            'notifications' => $notifications
        ]);
        exit();
    }
    
    // PUT /api/drivers/{id}/notifications/{notif_id}/read - отметить уведомление как прочитанное
    if ($endpoint === 'drivers' && isset($path_parts[2]) && $path_parts[2] === 'notifications' && isset($path_parts[4]) && $path_parts[4] === 'read' && $method === 'PUT') {
        $auth = requireDriverAuth();
        $driver_id = intval($path_parts[1]);
        $notif_id = intval($path_parts[3]);
        
        // Проверяем что водитель отмечает свои уведомления
        $driver = getDriverByUserId($auth['user_id'], $conn);
        if (!$driver || $driver['id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
            exit();
        }
        
        // Проверяем что уведомление принадлежит пользователю
        $stmt = $conn->prepare("SELECT * FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$notif_id, $auth['user_id']]);
        $notification = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$notification) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Уведомление не найдено']);
            exit();
        }
        
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
        $stmt->execute([$notif_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Уведомление отмечено как прочитанное'
        ]);
        exit();
    }
    
    // Если ни один endpoint не совпал
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Endpoint не найден'
    ]);
    
} catch (Throwable $e) {
    error_log("Drivers Portal API error: " . $e->getMessage());
    file_put_contents('/tmp/php_errors.log', date('Y-m-d H:i:s') . ' - Drivers Portal API error: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Внутренняя ошибка сервера',
        'debug' => $e->getMessage()
    ]);
}
?>