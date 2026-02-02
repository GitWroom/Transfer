<?php
// Suppress any PHP warnings/notices to ensure clean JSON output
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/utils.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_GET['recent'] ?? false) {
    try {
        $database = Database::getInstance();
        $pdo = $database->getConnection();
        
        // Fetch recent activities from activity_log table
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        
        $stmt = $pdo->prepare("
            SELECT 
                al.id,
                al.user_id,
                al.action,
                al.entity_type,
                al.entity_id,
                al.description,
                al.created_at,
                u.full_name as user_name,
                u.username
            FROM activity_log al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format activities for display
        $formattedActivities = [];
        foreach ($activities as $activity) {
            $formattedActivities[] = [
                'id' => $activity['id'],
                'user_name' => $activity['user_name'] ?? $activity['username'] ?? 'Система',
                'action' => $activity['action'],
                'entity_type' => $activity['entity_type'],
                'entity_id' => $activity['entity_id'],
                'description' => htmlspecialchars($activity['description'], ENT_QUOTES, 'UTF-8'),
                'time' => $activity['created_at'],
                'time_ago' => getTimeAgo($activity['created_at'])
            ];
        }
        
        echo json_encode(['success' => true, 'activities' => $formattedActivities]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка загрузки истории: ' . $e->getMessage()]);
        exit;
    }
}

// Check for list request
if (isset($_GET['list']) && (string)$_GET['list'] === '1') {
    try {
        $database = Database::getInstance();
        $pdo = $database->getConnection();
        
        // Fetch recent activities from activity_log table
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
        
        $stmt = $pdo->prepare("
            SELECT 
                al.id,
                al.user_id,
                al.action,
                al.entity_type,
                al.entity_id,
                al.description,
                al.created_at,
                u.full_name as user_name,
                u.username
            FROM activity_log al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'items' => $activities ?: []]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка загрузки истории: ' . $e->getMessage()]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>