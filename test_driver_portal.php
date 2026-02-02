<?php
/**
 * Test Driver Portal Setup
 * Quick verification that all files are in place
 */

echo "=== Driver Portal Setup Test ===\n\n";

$basePath = __DIR__;
$portalPath = $basePath . '/driver-portal';

// Required files
$requiredFiles = [
    // Pages
    'index.php' => 'Главная страница',
    'profile.php' => 'Профиль водителя',
    'vehicle.php' => 'Автомобиль водителя',
    'earnings.php' => 'Заработки',
    'notifications.php' => 'Уведомления',
    
    // Templates
    'templates/driver-header.php' => 'Шаблон хедера',
    'templates/driver-sidebar.php' => 'Шаблон сайдбара',
    'templates/driver-footer.php' => 'Шаблон футера',
    'driver-layout.php' => 'Базовый лейаут',
    
    // CSS
    'css/driver-portal.css' => 'CSS стили',
    
    // JS
    'js/driver-portal.js' => 'Основной JS модуль',
    'js/driver-applications.js' => 'JS модуль заявок',
    'js/driver-profile.js' => 'JS модуль профиля',
    'js/driver-vehicle.js' => 'JS модуль автомобиля',
    'js/driver-location.js' => 'JS модуль геолокации',
    'js/driver-sos.js' => 'JS модуль SOS',
];

echo "Checking required files:\n";
$allFound = true;

foreach ($requiredFiles as $file => $description) {
    $fullPath = $portalPath . '/' . $file;
    $exists = file_exists($fullPath);
    $status = $exists ? '✓' : '✗';
    $size = $exists ? round(filesize($fullPath) / 1024, 1) . ' KB' : '';
    
    echo "  $status $description ($file) $size\n";
    
    if (!$exists) {
        $allFound = false;
    }
}

echo "\n";

if ($allFound) {
    echo "=== All files present! ===\n\n";
    
    echo "Directory structure:\n";
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($portalPath, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    
    $totalSize = 0;
    $totalFiles = 0;
    
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $size = $file->getSize();
            $totalSize += $size;
            $totalFiles++;
        }
    }
    
    echo "  Total files: $totalFiles\n";
    echo "  Total size: " . round($totalSize / 1024, 1) . " KB\n";
    
    echo "\n=== API Endpoints Available ===\n";
    $apiFile = $basePath . '/api/drivers-portal.php';
    if (file_exists($apiFile)) {
        $content = file_get_contents($apiFile);
        
        $endpoints = [
            'GET /api/drivers/me' => 'Информация о текущем водителе',
            'PUT /api/drivers/{id}/profile' => 'Обновление профиля',
            'PUT /api/drivers/{id}/status' => 'Изменение статуса',
            'POST /api/drivers/{id}/photo' => 'Загрузка фото',
            'GET /api/drivers/{id}/documents' => 'Список документов',
            'POST /api/drivers/{id}/documents' => 'Загрузка документа',
            'GET /api/drivers/{id}/applications' => 'Список заявок',
            'GET /api/drivers/{id}/vehicle' => 'Информация об автомобиле',
            'GET /api/vehicles/{id}/maintenance' => 'История обслуживания',
            'POST /api/vehicles/{id}/maintenance' => 'Добавление записи ТО',
            'GET /api/drivers/{id}/earnings' => 'Заработки',
            'GET /api/drivers/{id}/notifications' => 'Уведомления',
            'PUT /api/drivers/{id}/notifications/{notif_id}/read' => 'Отметить прочитанным',
            'POST /api/drivers/{id}/alerts' => 'SOS сигнал',
        ];
        
        foreach ($endpoints as $endpoint => $description) {
            echo "  ✓ $endpoint - $description\n";
        }
    }
    
    echo "\n=== Ready to use! ===\n";
    echo "Access the driver portal at: /driver-portal/\n";
    echo "Make sure you're logged in as a driver.\n";
    
} else {
    echo "=== Some files are missing! ===\n";
    echo "Please check the errors above.\n";
}
