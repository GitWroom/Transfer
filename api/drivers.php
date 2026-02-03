<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Функция для преобразования пустых строк в NULL для дат
$nullifyEmptyDate = function($date) {
    return !empty($date) ? $date : null;
};

try {
    $conn = Database::getInstance()->getConnection();
    
    // GET список или GET одного водителя
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // GET список водителей (приоритетная проверка)
        if ($_GET['list'] ?? false) {
            $query = "
                SELECT d.*, c.name as company_name 
                FROM drivers d 
                LEFT JOIN companies c ON d.company_id = c.id 
                WHERE d.status != 'deleted'
            ";
            
            $params = [];
            
            // Поиск по тексту
            $searchQuery = $_GET['search'] ?? null;
            if ($searchQuery && strlen($searchQuery) >= 2) {
                $searchLike = '%' . $searchQuery . '%';
                $query .= " AND (
                    d.full_name LIKE :search 
                    OR d.phone LIKE :search
                    OR d.license_number LIKE :search
                    OR d.passport LIKE :search
                    OR c.name LIKE :search
                )";
                $params[':search'] = $searchLike;
            }
            
            // Фильтрация по роли пользователя (только если есть сессия)
            $userRole = $_SESSION['user_role'] ?? null;
            $userId = $_SESSION['user_id'] ?? null;
            $companyId = $_SESSION['company_id'] ?? null;
            
            // Применяем фильтрацию только если пользователь авторизован
            if ($userRole !== null && $userId !== null) {
                if ($userRole === 'admin') {
                    // Админ видит всех водителей
                } elseif ($userRole === 'client' || $userRole === 'manager') {
                    // Клиент/менеджер видит только водителей своей компании
                    if ($companyId !== null) {
                        $query .= " AND (d.company_id = :company_id OR d.company_id IS NULL)";
                        $params[':company_id'] = $companyId;
                    } else {
                        // Если у пользователя нет компании - не показываем ничего
                        $query .= " AND 1=0";
                    }
                } elseif ($userRole === 'driver') {
                    // Водитель видит только себя
                    $query .= " AND d.user_id = :user_id";
                    $params[':user_id'] = $userId;
                }
            }
            // ВАЖНО: Публичный доступ без сессии - только для DEMO/РАЗРАБОТКИ
            // В PRODUCTION добавить обязательную аутентификацию!
            // Если нет сессии - показываем всех водителей (публичный доступ)
            
            $query .= " ORDER BY d.full_name LIMIT 100";
            
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Добавляем поле name для обратной совместимости
            foreach ($items as &$item) {
                if (empty($item['name']) && !empty($item['full_name'])) {
                    $item['name'] = $item['full_name'];
                }
            }
            
            echo json_encode(['success' => true, 'items' => $items ?: []]);
            exit;
        }
        
        // GET одного водителя по ID
        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
            $stmt = $conn->prepare("
                SELECT d.*, c.name as company_name 
                FROM drivers d 
                LEFT JOIN companies c ON d.company_id = c.id 
                WHERE d.id = ? AND d.status != 'deleted'
            ");
            $stmt->execute([$id]);
            $driver = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($driver) {
                echo json_encode(['success' => true, 'item' => $driver]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Водитель не найден']);
            }
            exit;
        }
        
        // GET список всех водителей (по умолчанию, без параметров)
        $query = "
            SELECT d.*, c.name as company_name 
            FROM drivers d 
            LEFT JOIN companies c ON d.company_id = c.id 
            WHERE d.status != 'deleted'
        ";
        
        $params = [];
        
        // Фильтрация по роли пользователя (только если есть сессия)
        $userRole = $_SESSION['user_role'] ?? null;
        $userId = $_SESSION['user_id'] ?? null;
        $companyId = $_SESSION['company_id'] ?? null;
        
        // Применяем фильтрацию только если пользователь авторизован
        if ($userRole !== null && $userId !== null) {
            if ($userRole === 'admin') {
                // Админ видит всех водителей
            } elseif ($userRole === 'client' || $userRole === 'manager') {
                // Клиент/менеджер видит только водителей своей компании
                if ($companyId !== null) {
                    $query .= " AND (d.company_id = :company_id OR d.company_id IS NULL)";
                    $params[':company_id'] = $companyId;
                } else {
                    // Если у пользователя нет компании - не показываем ничего
                    $query .= " AND 1=0";
                }
            } elseif ($userRole === 'driver') {
                // Водитель видит только себя
                $query .= " AND d.user_id = :user_id";
                $params[':user_id'] = $userId;
            }
        }
        // ВАЖНО: Публичный доступ без сессии - только для DEMO/РАЗРАБОТКИ
        // В PRODUCTION добавить обязательную аутентификацию!
        // Если нет сессии - показываем всех водителей (публичный доступ)
        
        $query .= " ORDER BY d.full_name LIMIT 100";
        
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Добавляем поле name для обратной совместимости
        foreach ($items as &$item) {
            if (empty($item['name']) && !empty($item['full_name'])) {
                $item['name'] = $item['full_name'];
            }
        }
        
        echo json_encode([
            'success' => true, 
            'items' => $items ?: [],
            'data' => ['drivers' => $items ?: []]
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
        
        $allowedFields = [
            'first_name', 'last_name', 'middle_name', 'full_name',
            'phone', 'additional_phone', 'email',
            'license_number', 'license_expiry_date', 'license_categories',
            'medical_check_expiry_date', 'status', 'company_id', 'rating',
            'city', 'region', 'address',
            'passport_series', 'passport_number', 'passport_issued_by', 'passport_issue_date',
            'idrivver_login', 'idrivver_password', 'external_id',
            'schedule', 'comments'
        ];
        
        $updateData = [];
        $updateFields = [];
        
        // Список полей с датами для обработки
        $dateFields = ['passport_issue_date', 'license_expiry_date', 'medical_check_expiry_date'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                // Обработка полей с датами: конвертируем пустые строки в NULL
                if (in_array($field, $dateFields)) {
                    $updateData[$field] = $nullifyEmptyDate($data[$field]);
                } else {
                    $updateData[$field] = $data[$field];
                }
                $updateFields[] = "$field = :$field";
            }
        }
        
        // Шифруем пароль iDriver если он был передан
        if (isset($data['idrivver_password']) && !empty($data['idrivver_password'])) {
            $updateData['idrivver_password'] = password_hash($data['idrivver_password'], PASSWORD_DEFAULT);
        }
        
        // Обработка категорий прав
        if (isset($data['license_categories']) && is_array($data['license_categories'])) {
            $updateData['license_categories'] = implode(',', $data['license_categories']);
            $updateFields[] = "license_categories = :license_categories";
        }
        
        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No fields to update']);
            exit;
        }
        
        // Добавляем updated_by
        $updateFields[] = "updated_by = :updated_by";
        $updateData['updated_by'] = $userId;
        $updateData['id'] = $id;
        
        $sql = "UPDATE drivers SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute($updateData);
        
        // Log activity
        $logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, new_values, description) VALUES (?, ?, ?, ?, ?, ?)');
        $logStmt->execute([
            $userId,
            'update',
            'driver',
            $id,
            json_encode($data),
            "Обновлен водитель #$id"
        ]);
        
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'Водитель обновлен']);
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
        
        // Soft delete
        $stmt = $conn->prepare("UPDATE drivers SET status = 'deleted' WHERE id = ?");
        $stmt->execute([$id]);
        
        // Log activity
        $logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, description) VALUES (?, ?, ?, ?, ?)');
        $logStmt->execute([
            $userId,
            'delete',
            'driver',
            $id,
            "Удален водитель #$id"
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Водитель удален']);
        exit;
    }
    
    // POST создание
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Проверяем, это multipart/form-data (с файлами) или JSON
        $isMultipart = isset($_FILES) && !empty($_FILES);
        
        if ($isMultipart) {
            $data = $_POST;
        } else {
            $data = json_decode(file_get_contents('php://input'), true);
        }
        
        // Валидация обязательных полей
        // Проверяем наличие full_name или (first_name и last_name)
        $hasFullName = !empty($data['full_name']);
        $hasFirstLastName = !empty($data['first_name']) && !empty($data['last_name']);
        
        if (!$hasFullName && !$hasFirstLastName) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Необходимо указать либо full_name, либо first_name и last_name']);
            exit;
        }
        
        // Проверяем остальные обязательные поля
        $required = ['phone', 'city', 'company_id'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => "Поле $field обязательно для заполнения"]);
                exit;
            }
        }
        
        $userRole = $_SESSION['user_role'] ?? null;
        $userId = $_SESSION['user_id'] ?? null;
        $companyId = $_SESSION['company_id'] ?? null;
        
        // Определяем company_id для нового водителя
        $driverCompanyId = $data['company_id'] ?? null;
        if (empty($driverCompanyId)) {
            if ($userRole === 'admin') {
                // Админ: берем первую компанию-исполнителя из БД
                $companyStmt = $conn->query("SELECT id FROM companies WHERE is_customer = 0 LIMIT 1");
                $companyData = $companyStmt->fetch(PDO::FETCH_ASSOC);
                $driverCompanyId = $companyData['id'] ?? null;
            } else {
                // Менеджер/клиент: берем его компанию
                $driverCompanyId = $companyId;
            }
        }
        
        // Обработка имени: если передан full_name, используем его
        // Если переданы first_name и last_name, формируем full_name
        $fullName = '';
        $firstName = $data['first_name'] ?? null;
        $lastName = $data['last_name'] ?? null;
        $middleName = $data['middle_name'] ?? null;
        
        if (!empty($data['full_name'])) {
            // Используем переданный full_name
            $fullName = trim($data['full_name']);
            // Если не переданы отдельные части имени, пытаемся их извлечь
            if (empty($firstName) && empty($lastName)) {
                $nameParts = explode(' ', $fullName, 3);
                $lastName = $nameParts[0] ?? '';
                $firstName = $nameParts[1] ?? '';
                $middleName = $nameParts[2] ?? '';
            }
        } else {
            // Формируем full_name из частей
            $fullName = trim(($lastName ?? '') . ' ' . ($firstName ?? '') . ' ' . ($middleName ?? ''));
        }
        
        // Обработка категорий прав
        $licenseCategories = null;
        if (isset($data['license_categories']) && is_array($data['license_categories'])) {
            $licenseCategories = implode(',', $data['license_categories']);
        } elseif (isset($data['license_categories'])) {
            $licenseCategories = $data['license_categories'];
        }
        
        // Обработка серии и номера паспорта
        $passportSeries = null;
        $passportNumber = null;
        if (!empty($data['passport_series_number'])) {
            $parts = preg_split('/\s+/', trim($data['passport_series_number']), 2);
            $passportSeries = $parts[0] ?? null;
            $passportNumber = $parts[1] ?? null;
        }
        
        // Шифруем пароль iDriver
        $idrivverPassword = null;
        if (!empty($data['idrivver_password'])) {
            $idrivverPassword = password_hash($data['idrivver_password'], PASSWORD_DEFAULT);
        }
        
        // Обработка фотографии
        $photoBlob = null;
        if ($isMultipart && isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $photoBlob = file_get_contents($_FILES['photo']['tmp_name']);
        }
        
        // Обработка дополнительных фотографий
        $additionalPhotos = null;
        if ($isMultipart && isset($_FILES['additional_photos'])) {
            $photos = [];
            $fileCount = count($_FILES['additional_photos']['name']);
            for ($i = 0; $i < $fileCount; $i++) {
                if ($_FILES['additional_photos']['error'][$i] === UPLOAD_ERR_OK) {
                    $content = file_get_contents($_FILES['additional_photos']['tmp_name'][$i]);
                    $photos[] = base64_encode($content);
                }
            }
            if (!empty($photos)) {
                $additionalPhotos = json_encode($photos);
            }
        }
        
        $stmt = $conn->prepare("
            INSERT INTO drivers (
                first_name, last_name, middle_name, full_name, 
                phone, additional_phone, email, external_id,
                city, region, address,
                passport_series, passport_number, passport_issued_by, passport_issue_date,
                license_number, license_categories, license_expiry_date, medical_check_expiry_date,
                idrivver_login, idrivver_password,
                status, company_id, rating,
                schedule, comments,
                photo, additional_photos,
                created_by
            ) VALUES (
                ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?,
                ?, ?, ?,
                ?, ?,
                ?, ?,
                ?
            )
        ");
        
        $stmt->execute([
            $firstName,
            $lastName,
            $middleName,
            $fullName,
            $data['phone'] ?? null,
            $data['additional_phone'] ?? null,
            $data['email'] ?? null,
            $data['external_id'] ?? null,
            $data['city'] ?? null,
            $data['region'] ?? null,
            $data['address'] ?? null,
            $passportSeries,
            $passportNumber,
            $data['passport_issued_by'] ?? null,
            $nullifyEmptyDate($data['passport_issue_date'] ?? null),
            $data['license_number'] ?? null,
            $licenseCategories,
            $nullifyEmptyDate($data['license_expiry_date'] ?? null),
            $nullifyEmptyDate($data['medical_check_expiry_date'] ?? null),
            $data['idrivver_login'] ?? null,
            $idrivverPassword,
            $data['status'] ?? 'active',
            $driverCompanyId,
            $data['rating'] ?? 5.0,
            $data['schedule'] ?? null,
            $data['comments'] ?? null,
            $photoBlob,
            $additionalPhotos,
            $userId
        ]);
        
        $id = $conn->lastInsertId();
        
        // Log activity
        $logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, new_values, description) VALUES (?, ?, ?, ?, ?, ?)');
        $logStmt->execute([
            $userId,
            'create',
            'driver',
            $id,
            json_encode($data),
            "Создан водитель #$id: $fullName"
        ]);
        
        echo json_encode([
            'success' => true, 
            'id' => $id,
            'message' => 'Водитель успешно добавлен',
            'driver' => [
                'id' => $id,
                'name' => $fullName,
                'full_name' => $fullName
            ]
        ]);
        exit;
    }
    
} catch (Exception $e) {
    error_log('API drivers error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    file_put_contents('/tmp/php_errors.log', date('Y-m-d H:i:s') . ' - API drivers error: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка при обработке запроса', 'debug' => $e->getMessage()]);
}
?>
