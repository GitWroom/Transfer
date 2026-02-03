<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/DateHelper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $conn = Database::getInstance()->getConnection();
    
    // GET список или GET одного автомобиля
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // GET одного автомобиля по ID
        if (isset($_GET['id']) && !isset($_GET['list'])) {
            $id = intval($_GET['id']);
            $stmt = $conn->prepare("
                SELECT v.*, c.name as company_name
                FROM vehicles v
                LEFT JOIN companies c ON v.company_id = c.id
                WHERE v.id = ? AND v.status != 'deleted'
            ");
            $stmt->execute([$id]);
            $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($vehicle) {
                echo json_encode(['success' => true, 'item' => $vehicle]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Автомобиль не найден']);
            }
            exit;
        }
        
        // GET список всех автомобилей (по умолчанию)
        $query = "
            SELECT v.*, c.name as company_name
            FROM vehicles v
            LEFT JOIN companies c ON v.company_id = c.id
            WHERE v.status != 'deleted'
        ";
        
        $params = [];
        
        // Поиск по тексту
        $searchQuery = $_GET['search'] ?? null;
        if ($searchQuery && strlen($searchQuery) >= 2) {
            $searchLike = '%' . $searchQuery . '%';
            $query .= " AND (
                v.brand LIKE :search 
                OR v.model LIKE :search
                OR v.license_plate LIKE :search
                OR v.vin LIKE :search
                OR CONCAT(v.brand, ' ', v.model) LIKE :search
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
                // Админ видит все авто
            } else {
                // Остальные видят авто только своей компании
                if ($companyId !== null) {
                    $query .= " AND (v.company_id = :company_id OR v.company_id IS NULL)";
                    $params[':company_id'] = $companyId;
                } else {
                    // Если у пользователя нет компании - не показываем ничего
                    $query .= " AND 1=0";
                }
            }
        }
        // ВАЖНО: Публичный доступ без сессии - только для DEMO/РАЗРАБОТКИ
        // В PRODUCTION добавить обязательную аутентификацию!
        // Если нет сессии - показываем все авто (публичный доступ)
        
        $query .= " ORDER BY v.brand, v.model LIMIT 100";
        
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Добавляем поля для обратной совместимости
        foreach ($items as &$item) {
            if (empty($item['make']) && !empty($item['brand'])) {
                $item['make'] = $item['brand'];
            }
            if (empty($item['capacity']) && isset($item['passenger_seats'])) {
                $item['capacity'] = $item['passenger_seats'];
            }
        }
        
        echo json_encode([
            'success' => true, 
            'items' => $items ?: [],
            'data' => ['vehicles' => $items ?: []]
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
        
        $allowedFields = ['brand', 'model', 'plate', 'vin', 'color', 
                          'registration_number', 'registration_expiry', 'insurance_expiry',
                          'mileage', 'fuel_type', 'capacity',
                          'license_plate', 'year', 'passenger_seats', 
                          'status', 'company_id'];
        $updateData = [];
        $updateFields = [];
        
        $dateFields = ['registration_expiry', 'insurance_expiry'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                // Обработка полей с датами: конвертируем пустые строки в NULL
                if (in_array($field, $dateFields)) {
                    $updateData[$field] = DateHelper::nullifyEmptyDate($data[$field]);
                } else {
                    $updateData[$field] = $data[$field];
                }
                $updateFields[] = "$field = :$field";
            }
        }
        
        // Handle 'make' as alias for 'brand'
        if (isset($data['make']) && !isset($data['brand'])) {
            $updateData['brand'] = $data['make'];
            $updateFields[] = "brand = :brand";
        }
        
        // Handle 'capacity' as alias for 'passenger_seats'
        if (isset($data['capacity']) && !isset($data['passenger_seats'])) {
            $updateData['passenger_seats'] = $data['capacity'];
            $updateFields[] = "passenger_seats = :passenger_seats";
        }
        
        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No fields to update']);
            exit;
        }
        
        $updateData['id'] = $id;
        $sql = "UPDATE vehicles SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute($updateData);
        
        // Log activity
        $logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, new_values, description) VALUES (?, ?, ?, ?, ?, ?)');
        $logStmt->execute([
            $userId,
            'update',
            'vehicle',
            $id,
            json_encode($data),
            "Обновлен автомобиль #$id"
        ]);
        
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'Автомобиль обновлен']);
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
        $stmt = $conn->prepare("UPDATE vehicles SET status = 'deleted' WHERE id = ?");
        $stmt->execute([$id]);
        
        // Log activity
        $logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, description) VALUES (?, ?, ?, ?, ?)');
        $logStmt->execute([
            $userId,
            'delete',
            'vehicle',
            $id,
            "Удален автомобиль #$id"
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Автомобиль удален']);
        exit;
    }
    
    // POST создание
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Валидация обязательных полей
        $required = ['brand', 'model'];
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
        
        // Определяем company_id для нового авто
        $vehicleCompanyId = $data['company_id'] ?? null;
        if (empty($vehicleCompanyId)) {
            if ($userRole === 'admin') {
                // Админ: берем первую компанию-исполнителя из БД
                $companyStmt = $conn->query("SELECT id FROM companies WHERE is_customer = 0 ORDER BY id ASC LIMIT 1");
                $companyData = $companyStmt->fetch(PDO::FETCH_ASSOC);
                $vehicleCompanyId = $companyData['id'] ?? null;

                // Fallback: любая компания, если нет исполнителей
                if (empty($vehicleCompanyId)) {
                    $companyStmt = $conn->query("SELECT id FROM companies ORDER BY id ASC LIMIT 1");
                    $companyData = $companyStmt->fetch(PDO::FETCH_ASSOC);
                    $vehicleCompanyId = $companyData['id'] ?? 1;
                }
            } else {
                $vehicleCompanyId = $companyId ?? null;

                // Fallback: любая компания, если у пользователя не установлена
                if (empty($vehicleCompanyId)) {
                    $companyStmt = $conn->query("SELECT id FROM companies ORDER BY id ASC LIMIT 1");
                    $companyData = $companyStmt->fetch(PDO::FETCH_ASSOC);
                    $vehicleCompanyId = $companyData['id'] ?? 1;
                }
            }
        }
        
        $stmt = $conn->prepare("
            INSERT INTO vehicles (
                company_id, brand, model, plate, vin, color,
                registration_number, registration_expiry, insurance_expiry,
                mileage, fuel_type, capacity,
                license_plate, year, passenger_seats, status, created_by
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $vehicleCompanyId,
            $data['brand'] ?? ($data['make'] ?? ''),
            $data['model'] ?? '',
            $data['plate'] ?? ($data['license_plate'] ?? null),
            $data['vin'] ?? null,
            $data['color'] ?? null,
            $data['registration_number'] ?? null,
            DateHelper::nullifyEmptyDate($data['registration_expiry'] ?? null),
            DateHelper::nullifyEmptyDate($data['insurance_expiry'] ?? null),
            $data['mileage'] ?? null,
            $data['fuel_type'] ?? null,
            $data['capacity'] ?? ($data['passenger_seats'] ?? null),
            $data['license_plate'] ?? ($data['plate'] ?? null),
            $data['year'] ?? (int)date('Y'),
            $data['passenger_seats'] ?? ($data['capacity'] ?? 4),
            $data['status'] ?? 'available',
            $userId
        ]);
        
        $id = $conn->lastInsertId();
        
        // Log activity
        $logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, new_values, description) VALUES (?, ?, ?, ?, ?, ?)');
        $logStmt->execute([
            $userId,
            'create',
            'vehicle',
            $id,
            json_encode($data),
            "Создан автомобиль #$id"
        ]);
        
        echo json_encode([
            'success' => true, 
            'id' => $id, 
            'vehicle' => [
                'id' => $id,
                'brand' => $data['brand'] ?? ($data['make'] ?? ''),
                'model' => $data['model'] ?? '',
                'license_plate' => $data['license_plate'] ?? ($data['plate'] ?? ''),
                'year' => $data['year'] ?? '',
                'passenger_seats' => $data['passenger_seats'] ?? ($data['capacity'] ?? 0),
                'status' => $data['status'] ?? 'available'
            ],
            'message' => 'Автомобиль успешно добавлен'
        ]);
        exit;
    }
    
} catch (Exception $e) {
    error_log('API vehicles error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    file_put_contents('/tmp/php_errors.log', date('Y-m-d H:i:s') . ' - API vehicles error: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка при обработке запроса', 'debug' => $e->getMessage()]);
}
?>
