<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/ApiHelper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Default fallback IDs for NOT NULL columns
if (!defined('DEFAULT_COMPANY_ID')) {
    define('DEFAULT_COMPANY_ID', 1);
}
if (!defined('DEFAULT_USER_ID')) {
    define('DEFAULT_USER_ID', 1);
}
if (!defined('DEFAULT_CITY')) {
    define('DEFAULT_CITY', 'Москва');
}
if (!defined('EXECUTOR_COST_PERCENTAGE')) {
    define('EXECUTOR_COST_PERCENTAGE', 0.7); // 70% от суммы заказа
}

try {
    $conn = Database::getInstance()->getConnection();
    
    // GET список или GET одной заявки
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // GET одной заявки по ID
        if (isset($_GET['id']) && !isset($_GET['list']) && !isset($_GET['action'])) {
            $id = intval($_GET['id']);
            $stmt = $conn->prepare("
                SELECT a.*, 
                       d.full_name as driver_name, 
                       v.brand as vehicle_brand,
                       v.model as vehicle_model,
                       CONCAT(v.brand, ' ', v.model) as vehicle_name,
                       v.license_plate,
                       c1.name as executor_company_name,
                       c2.name as customer_company_name
                FROM applications a 
                LEFT JOIN drivers d ON a.driver_id = d.id 
                LEFT JOIN vehicles v ON a.vehicle_id = v.id
                LEFT JOIN companies c1 ON a.executor_company_id = c1.id
                LEFT JOIN companies c2 ON a.customer_company_id = c2.id
                WHERE a.id = ? AND a.is_active = 1
            ");
            $stmt->execute([$id]);
            $application = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($application) {
                // Load passengers for this application
                $passengersStmt = $conn->prepare("SELECT * FROM application_passengers WHERE application_id = ?");
                $passengersStmt->execute([$id]);
                $passengers = $passengersStmt->fetchAll(PDO::FETCH_ASSOC);
                $application['passengers'] = $passengers;

                echo json_encode(['success' => true, 'item' => $application]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Заявка не найдена']);
            }
            exit;
        }
        
        // GET список всех заявок (по умолчанию)
        $query = "
            SELECT a.*, 
                   d.full_name as driver_name, 
                   v.brand as vehicle_brand,
                   v.model as vehicle_model,
                   CONCAT(v.brand, ' ', v.model) as vehicle_name,
                   v.license_plate,
                   c1.name as executor_company_name,
                   c2.name as customer_company_name
            FROM applications a 
            LEFT JOIN drivers d ON a.driver_id = d.id 
            LEFT JOIN vehicles v ON a.vehicle_id = v.id
            LEFT JOIN companies c1 ON a.executor_company_id = c1.id
            LEFT JOIN companies c2 ON a.customer_company_id = c2.id
            WHERE 1=1
        ";
        
        $params = [];
        
        // Фильтрация по дате
        $filterDate = $_GET['date'] ?? null;
        if (!$filterDate) {
            // Если дата не указана, используем сегодняшнюю
            $filterDate = date('Y-m-d');
        }
        
        // Валидация формата даты
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
            $query .= " AND DATE(a.trip_date) = :filter_date";
            $params[':filter_date'] = $filterDate;
        }
        
        // Фильтрация по статусу
        $filterStatus = $_GET['status'] ?? null;
        if ($filterStatus) {
            $query .= " AND a.status = :filter_status";
            $params[':filter_status'] = $filterStatus;
        }
        
        // Поиск по тексту
        $searchQuery = $_GET['search'] ?? null;
        if ($searchQuery && strlen($searchQuery) >= 2) {
            $searchLike = '%' . $searchQuery . '%';
            $query .= " AND (
                a.app_number LIKE :search 
                OR a.customer_name LIKE :search 
                OR a.customer_phone LIKE :search
                OR a.point_a_city LIKE :search
                OR a.point_b_city LIKE :search
                OR a.route_from LIKE :search
                OR a.route_to LIKE :search
                OR d.full_name LIKE :search
                OR v.license_plate LIKE :search
                OR CONCAT(v.brand, ' ', v.model) LIKE :search
            )";
            $params[':search'] = $searchLike;
        }
        
        // Фильтрация по роли пользователя (только если есть сессия)
        $userRole = $_SESSION['user_role'] ?? null;
        $userId = ApiHelper::normalizeNumericValue($_SESSION['user_id'] ?? null, true);
        $companyId = ApiHelper::normalizeNumericValue($_SESSION['company_id'] ?? null, true);
        
        // Применяем фильтрацию только если пользователь авторизован
        if ($userRole !== null && $userId !== null) {
            if ($userRole === 'admin') {
                // Админ видит все заявки
            } elseif ($userRole === 'client' || $userRole === 'manager') {
                // Клиент/менеджер видит только заявки своей компании
                if ($companyId !== null) {
                    $query .= " AND (a.executor_company_id = :company_id OR a.customer_company_id = :company_id OR (a.executor_company_id IS NULL AND a.customer_company_id IS NULL))";
                    $params[':company_id'] = $companyId;
                } else {
                    // Если у пользователя нет компании - не показываем ничего
                    $query .= " AND 1=0";
                }
            } elseif ($userRole === 'driver') {
                // Водитель видит только свои заявки
                $query .= " AND a.driver_id = (SELECT id FROM drivers WHERE user_id = :user_id LIMIT 1)";
                $params[':user_id'] = $userId;
            }
        }
        // ВАЖНО: Публичный доступ без сессии - только для DEMO/РАЗРАБОТКИ
        // В PRODUCTION добавить обязательную аутентификацию!
        // Если нет сессии - показываем все заявки (публичный доступ)
        
        $query .= " ORDER BY a.trip_date DESC LIMIT 100";
        
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Подсчитываем общее количество для выбранной даты
        $total = count($items);
        
        // Форматируем дату для сообщения
        $dateObj = DateTime::createFromFormat('Y-m-d', $filterDate);
        $dateFormatted = $dateObj ? $dateObj->format('d.m.Y') : $filterDate;
        
        echo json_encode([
            'success' => true, 
            'items' => $items ?: [],
            'data' => $items ?: [],
            'total' => $total,
            'date' => $filterDate,
            'message' => "Заявок на $dateFormatted: $total"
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
        
        $userRole = $_SESSION['user_role'] ?? null;
        $userId = ApiHelper::normalizeNumericValue($_SESSION['user_id'] ?? null, true);
        
        $allowedFields = ['point_a_address', 'point_b_address', 'trip_date', 'customer_name', 
                          'customer_phone', 'driver_id', 'vehicle_id', 'status', 'order_amount', 
                          'payment_status', 'executor_company_id', 'customer_company_id',
                          'rental_hours', 'cancellation_hours', 'additional_services_sum', 
                          'customer_cost', 'executor_cost'];
        $updateData = [];
        $updateFields = [];
        
        // Define which fields are numeric and should be normalized
        $numericFields = [
            'driver_id' => true,           // INT, allow NULL
            'vehicle_id' => true,          // INT, allow NULL
            'order_amount' => false,       // DECIMAL, default to 0
            'executor_company_id' => true, // INT, allow NULL
            'customer_company_id' => true, // INT, allow NULL
            'rental_hours' => true,        // INT, allow NULL
            'cancellation_hours' => true,  // INT, allow NULL
            'additional_services_sum' => false, // DECIMAL, default to 0
            'customer_cost' => false,      // DECIMAL, default to 0
            'executor_cost' => false       // DECIMAL, default to 0
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                // Normalize numeric fields
                if (isset($numericFields[$field])) {
                    $updateData[$field] = ApiHelper::normalizeNumericValue($data[$field], $numericFields[$field]);
                } else {
                    $updateData[$field] = $data[$field];
                }
                $updateFields[] = "$field = :$field";
            }
        }
        
        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No fields to update']);
            exit;
        }
        
        $updateData['id'] = $id;
        $sql = "UPDATE applications SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute($updateData);
        
        // Log activity
        $userInfo = ApiHelper::getUserInfo();
        ApiHelper::logActivity(
            $conn,
            $userInfo['user_id'],
            'update',
            'application',
            $id,
            null,
            $data,
            "Обновлена заявка #$id"
        );
        
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'Заявка обновлена']);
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
        
        // Soft delete
        $stmt = $conn->prepare("UPDATE applications SET is_active = 0 WHERE id = ?");
        $stmt->execute([$id]);
        
        // Log activity
        $userInfo = ApiHelper::getUserInfo();
        ApiHelper::logActivity(
            $conn,
            $userInfo['user_id'],
            'delete',
            'application',
            $id,
            null,
            null,
            "Удалена заявка #$id"
        );
        
        echo json_encode(['success' => true, 'message' => 'Заявка удалена']);
        exit;
    }
    
    // POST создание
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $userRole = $_SESSION['user_role'] ?? null;
        $userId = ApiHelper::normalizeNumericValue($_SESSION['user_id'] ?? null, true);
        $companyId = ApiHelper::normalizeNumericValue($_SESSION['company_id'] ?? null, true);
        
        // Retry logic for handling duplicate app_number
        $maxRetries = 5;
        $retryCount = 0;
        $success = false;
        $userProvidedAppNumber = !empty($data['app_number']); // Track if user provided custom number
        
        while (!$success && $retryCount < $maxRetries) {
            try {
                // Start transaction
                $conn->beginTransaction();
                
                // Generate app_number if not provided
                if (empty($data['app_number'])) {
                    // Get the maximum number WITHOUT locking to avoid deadlock
                    $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(app_number, 5) AS UNSIGNED)) as max_num FROM applications WHERE app_number LIKE 'APP-%'");
                    $stmt->execute();
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    $nextNum = ($result['max_num'] ?? 0) + 1;
                    $data['app_number'] = 'APP-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
                }
                
                // Generate application_number if not provided (same as app_number)
                if (empty($data['application_number'])) {
                    $data['application_number'] = $data['app_number'];
                }
                
                // Auto-assign executor_company_id if not provided
                if (empty($data['executor_company_id'])) {
                    if ($userRole === 'admin') {
                        // Админ может использовать любую компанию-исполнителя
                        try {
                            $stmt = $conn->prepare("SELECT id FROM companies WHERE is_customer = 0 LIMIT 1");
                            $stmt->execute();
                            $company = $stmt->fetch(PDO::FETCH_ASSOC);
                            $data['executor_company_id'] = $company ? $company['id'] : DEFAULT_COMPANY_ID;
                        } catch (PDOException $e) {
                            error_log("Failed to query executor company: " . $e->getMessage());
                            $data['executor_company_id'] = DEFAULT_COMPANY_ID;
                        }
                    } else {
                        // Обычные пользователи используют свою компанию
                        $data['executor_company_id'] = $companyId ?? DEFAULT_COMPANY_ID;
                    }
                }
                
                // Auto-assign customer_company_id if not provided
                if (empty($data['customer_company_id'])) {
                    $data['customer_company_id'] = $companyId ?? DEFAULT_COMPANY_ID;
                }
                
                // Auto-assign created_by from session
                if (empty($data['created_by'])) {
                    $data['created_by'] = $userId ?? DEFAULT_USER_ID;
                }
                
                // Auto-fill required fields if not provided
                $data['city'] = $data['city'] ?? DEFAULT_CITY;
                
                // Extract addresses from routes if provided
                if (!isset($data['point_a_address']) && isset($data['routes'][0])) {
                    $data['point_a_address'] = $data['routes'][0];
                }
                $data['point_a_address'] = $data['point_a_address'] ?? '';
                $data['point_a_city'] = $data['point_a_city'] ?? $data['city'];
                
                if (!isset($data['point_b_address']) && isset($data['routes'][1])) {
                    $data['point_b_address'] = $data['routes'][1];
                }
                $data['point_b_address'] = $data['point_b_address'] ?? '';
                $data['point_b_city'] = $data['point_b_city'] ?? $data['city'];
                
                // Service and tariff defaults
                $data['service_type'] = $data['service_type'] ?? 'transfer';
                $data['tariff_type'] = $data['tariff_type'] ?? $data['vehicle_class'] ?? 'standard';
                
                // Cost calculations
                $data['customer_cost'] = $data['customer_cost'] ?? $data['order_amount'] ?? 0;
                $calculatedExecutorCost = ($data['order_amount'] ?? 0) * EXECUTOR_COST_PERCENTAGE;
                $data['executor_cost'] = $data['executor_cost'] ?? $calculatedExecutorCost;
                
                // Customer info with fallbacks
                $data['customer_name'] = $data['customer_name'] ?? $data['passenger_name'] ?? '';
                $data['customer_phone'] = $data['customer_phone'] ?? $data['phone'] ?? '';
                
                // Normalize numeric fields - these are already assigned but may have been provided as strings
                $executorCompanyId = ApiHelper::normalizeNumericValue($data['executor_company_id'], false);
                $customerCompanyId = ApiHelper::normalizeNumericValue($data['customer_company_id'], false);
                $createdBy = ApiHelper::normalizeNumericValue($data['created_by'], false);
                
                // Формируем данные для вставки
                $stmt = $conn->prepare("
                    INSERT INTO applications 
                    (app_number, application_number, city, point_a_city, point_a_address, point_b_city, point_b_address, 
                     trip_date, customer_name, customer_phone, service_type, tariff_type,
                     driver_id, vehicle_id, status, executor_company_id, customer_company_id, created_by,
                     order_amount, payment_status, customer_cost, executor_cost)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $tripDate = $data['trip_date'] ?? date('Y-m-d H:i:s');
                if (strpos($tripDate, ':') === false) {
                    $tripDate .= ' ' . ($data['trip_time'] ?? '00:00:00');
                }
                
                // Normalize numeric values to prevent SQLSTATE[HY000]: 1366 errors
                $driverId = ApiHelper::normalizeNumericValue($data['driver_id'] ?? null, true);
                $vehicleId = ApiHelper::normalizeNumericValue($data['vehicle_id'] ?? null, true);
                $orderAmount = ApiHelper::normalizeNumericValue($data['order_amount'] ?? null, false);
                $customerCost = ApiHelper::normalizeNumericValue($data['customer_cost'] ?? 0, false);
                $executorCost = ApiHelper::normalizeNumericValue($data['executor_cost'] ?? 0, false);
                
                $stmt->execute([
                    $data['app_number'],
                    $data['application_number'],
                    $data['city'],
                    $data['point_a_city'],
                    $data['point_a_address'],
                    $data['point_b_city'],
                    $data['point_b_address'],
                    $tripDate,
                    $data['customer_name'],
                    $data['customer_phone'],
                    $data['service_type'],
                    $data['tariff_type'],
                    $driverId,
                    $vehicleId,
                    'new',
                    $executorCompanyId,
                    $customerCompanyId,
                    $createdBy,
                    $orderAmount,
                    $data['payment_status'] ?? 'pending',
                    $customerCost,
                    $executorCost
                ]);
                
                $id = $conn->lastInsertId();
                
                // Log activity
                $userInfo = ApiHelper::getUserInfo();
                ApiHelper::logActivity(
                    $conn,
                    $userInfo['user_id'],
                    'create',
                    'application',
                    $id,
                    null,
                    $data,
                    "Создана заявка #$id"
                );
                
                // Commit transaction
                $conn->commit();
                
                // Mark success to exit retry loop
                $success = true;
                
                echo json_encode([
                    'success' => true, 
                    'id' => $id,
                    'message' => 'Заявка успешно создана',
                    'application' => [
                        'id' => $id,
                        'app_number' => $data['app_number'],
                        'application_number' => $data['application_number'],
                        'city' => $data['city'],
                        'trip_date' => $tripDate,
                        'point_a_city' => $data['point_a_city'],
                        'point_a_address' => $data['point_a_address'],
                        'point_b_city' => $data['point_b_city'],
                        'point_b_address' => $data['point_b_address'],
                        'customer_name' => $data['customer_name'],
                        'customer_phone' => $data['customer_phone'],
                        'service_type' => $data['service_type'],
                        'tariff_type' => $data['tariff_type'],
                        'status' => 'new',
                        'payment_status' => $data['payment_status'] ?? 'pending',
                        'executor_company_id' => $executorCompanyId,
                        'customer_company_id' => $customerCompanyId,
                        'customer_cost' => $customerCost,
                        'executor_cost' => $executorCost
                    ]
                ]);
                
            } catch (PDOException $e) {
                // Rollback transaction on error
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                
                // Check if this is a duplicate key error
                if ($e->getCode() == '23000' && strpos($e->getMessage(), 'app_number') !== false) {
                    // If user provided a custom app_number and it's duplicate, reject immediately
                    if ($userProvidedAppNumber) {
                        error_log('API applications POST error: User-provided app_number is duplicate');
                        http_response_code(409); // Conflict
                        echo json_encode([
                            'success' => false, 
                            'message' => 'Указанный номер заявки уже существует. Пожалуйста, используйте другой номер или оставьте поле пустым для автоматической генерации.',
                            'debug' => $e->getMessage()
                        ]);
                        exit;
                    }
                    
                    $retryCount++;
                    if ($retryCount >= $maxRetries) {
                        error_log('API applications POST error: Max retries reached for duplicate app_number');
                        http_response_code(500);
                        echo json_encode([
                            'success' => false, 
                            'message' => 'Не удалось создать уникальный номер заявки после нескольких попыток',
                            'debug' => $e->getMessage()
                        ]);
                        exit;
                    }
                    // Reset app_number to force regeneration on next iteration
                    $data['app_number'] = '';
                    $data['application_number'] = '';
                    // Add small delay to reduce contention
                    usleep(100000); // 100ms
                    continue; // Retry
                } else {
                    // Other database errors
                    error_log('API applications POST error: ' . $e->getMessage());
                    error_log('Stack trace: ' . $e->getTraceAsString());
                    http_response_code(500);
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Ошибка при создании заявки', 
                        'debug' => $e->getMessage()
                    ]);
                    exit;
                }
            } catch (Exception $e) {
                // Rollback transaction on other errors
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('API applications POST error: ' . $e->getMessage());
                error_log('Stack trace: ' . $e->getTraceAsString());
                http_response_code(500);
                echo json_encode([
                    'success' => false, 
                    'message' => 'Ошибка при создании заявки', 
                    'debug' => $e->getMessage()
                ]);
                exit;
            }
        }
        exit;
    }
    
} catch (Exception $e) {
    error_log('API applications error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    file_put_contents('/tmp/php_errors.log', date('Y-m-d H:i:s') . ' - API applications error: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка при обработке запроса', 'debug' => $e->getMessage()]);
}
?>
