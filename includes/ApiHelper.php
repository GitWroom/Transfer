<?php

/**
 * ApiHelper - Вспомогательный класс для API операций
 * 
 * Предоставляет функции для:
 * - Логирования в activity_log
 * - Нормализации данных
 * - Обработки ошибок
 * - JSON-ответов
 */
class ApiHelper
{
    /**
     * Normalize numeric value to prevent SQLSTATE[HY000]: 1366 errors
     * Converts empty strings to NULL or 0 for integer/decimal columns
     * 
     * @param mixed $value The value to normalize
     * @param bool $allowNull Whether to allow NULL (true) or convert to 0 (false)
     * @return int|float|null Normalized numeric value
     */
    public static function normalizeNumericValue($value, $allowNull = true)
    {
        // Handle null or already numeric values
        if ($value === null) {
            return $allowNull ? null : 0;
        }
        
        // Handle empty strings or whitespace-only strings
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return $allowNull ? null : 0;
            }
        }
        
        // Convert to numeric type
        if (is_numeric($value)) {
            // Cast to appropriate numeric type for consistency
            return (strpos($value, '.') !== false) ? (float)$value : (int)$value;
        }
        
        // If not numeric and not empty, return default
        return $allowNull ? null : 0;
    }

    /**
     * Log action to activity_log table
     * 
     * @param PDO $conn Database connection
     * @param int|null $userId User ID performing the action
     * @param string $action Action type (create, update, delete, etc.)
     * @param string $entityType Entity type (application, driver, vehicle, etc.)
     * @param int|null $entityId Entity ID
     * @param array|null $oldValues Old values (for updates)
     * @param array|null $newValues New values
     * @param string|null $description Human-readable description
     * @return bool Success status
     */
    public static function logActivity(
        $conn,
        $userId,
        $action,
        $entityType,
        $entityId = null,
        $oldValues = null,
        $newValues = null,
        $description = null
    ) {
        try {
            $stmt = $conn->prepare(
                'INSERT INTO activity_log 
                (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, description) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            
            return $stmt->execute([
                $userId,
                $action,
                $entityType,
                $entityId,
                $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null,
                $description
            ]);
        } catch (Throwable $e) {
            error_log('Failed to log activity: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send JSON response
     * 
     * @param bool $success Success status
     * @param mixed $data Response data
     * @param string|null $message Message
     * @param int $httpCode HTTP status code
     */
    public static function jsonResponse(
        $success,
        $data = null,
        $message = null,
        $httpCode = 200
    ) {
        http_response_code($httpCode);
        
        $response = ['success' => $success];
        
        if ($message !== null) {
            $response['message'] = $message;
        }
        
        if ($data !== null) {
            if (is_array($data)) {
                $response = array_merge($response, $data);
            } else {
                $response['data'] = $data;
            }
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Send error response
     * 
     * @param string $message Error message
     * @param int $httpCode HTTP status code
     * @param array|null $errors Validation errors
     * @param mixed $debug Debug information (only in development)
     */
    public static function errorResponse(
        $message,
        $httpCode = 400,
        $errors = null,
        $debug = null
    ) {
        http_response_code($httpCode);
        
        $response = [
            'success' => false,
            'error' => $message
        ];
        
        if ($errors !== null) {
            $response['errors'] = $errors;
        }
        
        if ($debug !== null) {
            $response['debug'] = $debug;
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Validate required fields
     * 
     * @param array $data Input data
     * @param array $requiredFields List of required field names
     * @return array Validation errors (empty if valid)
     */
    public static function validateRequired($data, $requiredFields)
    {
        $errors = [];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
                $errors[$field] = "Поле '$field' обязательно для заполнения";
            }
        }
        
        return $errors;
    }

    /**
     * Validate email
     * 
     * @param string|null $email Email to validate
     * @return bool Valid status
     */
    public static function validateEmail($email)
    {
        if ($email === null || trim($email) === '') {
            return false;
        }
        
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Get user info from session
     * 
     * @return array User info (user_id, role, company_id)
     */
    public static function getUserInfo()
    {
        return [
            'user_id' => self::normalizeNumericValue($_SESSION['user_id'] ?? null, true),
            'role' => $_SESSION['user_role'] ?? null,
            'company_id' => self::normalizeNumericValue($_SESSION['company_id'] ?? null, true)
        ];
    }

    /**
     * Check if user has permission
     * 
     * @param string $role User role
     * @param array $allowedRoles Allowed roles
     * @return bool Has permission
     */
    public static function hasPermission($role, $allowedRoles)
    {
        return in_array($role, $allowedRoles, true);
    }

    /**
     * Apply ACL filter to query based on user role
     * 
     * @param string $role User role
     * @param int|null $userId User ID
     * @param int|null $companyId Company ID
     * @param string $entityType Entity type (driver, vehicle, etc.)
     * @return array Query filter [sql_where, params]
     */
    public static function getAclFilter(
        $role,
        $userId,
        $companyId,
        $entityType
    ) {
        $where = '';
        $params = [];
        
        if ($role === 'admin') {
            // Admin sees everything
            return ['', []];
        }
        
        switch ($entityType) {
            case 'driver':
            case 'vehicle':
                if ($role === 'driver') {
                    $where = ' AND ' . ($entityType === 'driver' ? 'd' : 'v') . '.user_id = :user_id';
                    $params[':user_id'] = $userId;
                } else {
                    $where = ' AND ' . ($entityType === 'driver' ? 'd' : 'v') . '.company_id = :company_id';
                    $params[':company_id'] = $companyId;
                }
                break;
                
            case 'application':
                if ($role === 'driver') {
                    $where = ' AND a.driver_id = (SELECT id FROM drivers WHERE user_id = :user_id LIMIT 1)';
                    $params[':user_id'] = $userId;
                } else {
                    $where = ' AND (a.executor_company_id = :company_id OR a.customer_company_id = :company_id)';
                    $params[':company_id'] = $companyId;
                }
                break;
        }
        
        return [$where, $params];
    }

    /**
     * Sanitize and prepare data for update
     * 
     * @param array $data Input data
     * @param array $allowedFields Allowed field names
     * @param array $numericFields Numeric fields with their NULL allowance
     * @return array Prepared data [updateData, updateFields]
     */
    public static function prepareUpdateData(
        $data,
        $allowedFields,
        $numericFields = []
    ) {
        $updateData = [];
        $updateFields = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                // Normalize numeric fields
                if (isset($numericFields[$field])) {
                    $updateData[$field] = self::normalizeNumericValue($data[$field], $numericFields[$field]);
                } else {
                    $updateData[$field] = $data[$field];
                }
                $updateFields[] = "$field = :$field";
            }
        }
        
        return [$updateData, $updateFields];
    }

    /**
     * Log error to file
     * 
     * @param string $context Context/module name
     * @param Throwable $e Exception
     */
    public static function logError($context, $e)
    {
        error_log("$context error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        
        $logMessage = sprintf(
            "%s - %s error: %s\n%s\n\n",
            date('Y-m-d H:i:s'),
            $context,
            $e->getMessage(),
            $e->getTraceAsString()
        );
        
        file_put_contents('/tmp/php_errors.log', $logMessage, FILE_APPEND);
    }
}
