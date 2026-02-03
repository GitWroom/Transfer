<?php
/**
 * Driver Portal - Main Layout
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in as driver or admin
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'driver' && $_SESSION['user_role'] !== 'admin')) {
    header('Location: /login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

// Load driver data from database if not in session
if (empty($_SESSION['driver_id'])) {
    try {
        $database = Database::getInstance();
        $pdo = $database->getConnection();
        
        $stmt = $pdo->prepare("SELECT id, full_name, phone, email, driver_status, rating, photo FROM drivers WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $driver = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($driver) {
            $_SESSION['driver_id'] = $driver['id'];
            $_SESSION['driver_status'] = $driver['driver_status'];
            $_SESSION['driver_rating'] = $driver['rating'];
            $_SESSION['driver_photo'] = $driver['photo'];
            
            // Update session with driver data if not already set
            if (empty($_SESSION['full_name'])) {
                $_SESSION['full_name'] = $driver['full_name'];
            }
            if (empty($_SESSION['phone'])) {
                $_SESSION['phone'] = $driver['phone'];
            }
            if (empty($_SESSION['email'])) {
                $_SESSION['email'] = $driver['email'];
            }
        }
    } catch (Exception $e) {
        error_log('Error loading driver data: ' . $e->getMessage());
    }
}

// Get page title from URL
$page = $_GET['page'] ?? 'index';
$pageTitles = [
    'index' => 'Главная',
    'applications' => 'Мои заявки',
    'profile' => 'Мой профиль',
    'vehicle' => 'Мой автомобиль',
    'notifications' => 'Мои уведомления'
];
$pageTitle = $pageTitles[$page] ?? 'Личный кабинет водителя';

// Define content file path
$contentFile = __DIR__ . "/{$page}.php";

// Include content file
ob_start();
if (file_exists($contentFile)) {
    include $contentFile;
} else {
    http_response_code(404);
    echo '<div class="empty-state">
        <div class="empty-state-icon">⚠️</div>
        <div class="empty-state-title">Страница не найдена</div>
    </div>';
}
$content = ob_get_clean();

// Get driver data for header
$driverName = $_SESSION['full_name'] ?? 'Водитель';
$driverId = $_SESSION['driver_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="theme-color" content="#2563eb">
    <meta name="description" content="Личный кабинет водителя - управление заявками, профиль, документы">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Личный кабинет водителя</title>
    
    <!-- Preload critical resources -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- CSS - Load in correct order -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/theme.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/layout.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/modern.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/animations.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/modals.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/driver-portal/css/driver-portal.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/driver-portal/css/driver-portal-responsive.css?v=<?php echo time(); ?>">
    
    <!-- Theme Script - Load Early to Prevent Flash -->
    <script src="/js/theme.js?v=<?php echo time(); ?>"></script>
    <script src="/driver-portal/js/driver-theme.js?v=<?php echo time(); ?>"></script>
    
    <style>
        /* Safe area for notches/nav bars */
        body {
            padding-top: max(0px, env(safe-area-inset-top));
            padding-bottom: max(0px, env(safe-area-inset-bottom));
        }
        
        /* Prevent horizontal scroll on mobile */
        html, body {
            overflow-x: hidden;
            max-width: 100vw;
        }
    </style>
</head>
<body class="driver-portal-page">
    <!-- Toast Container -->
    <div id="toast-container" class="toast-container"></div>

    <!-- Loading Overlay (hidden by default) -->
    <div id="loading-overlay" class="loading-overlay hidden">
        <div class="spinner"></div>
    </div>

    <?php require_once __DIR__ . '/templates/driver-header.php'; ?>
    
    <div class="driver-container">
        <?php require_once __DIR__ . '/templates/driver-sidebar.php'; ?>
        
        <main class="driver-main">
            <?php echo $content; ?>
        </main>
    </div>
    
    <?php require_once __DIR__ . '/templates/driver-footer.php'; ?>

    <!-- Application Detail Modal -->
    <div id="application-detail-modal" class="modal-backdrop">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">📋 Детали заявки</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body" id="application-detail-content">
                <div class="loading-overlay">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- SOS Modal -->
    <div id="sos-modal" class="modal-backdrop">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">🆘 SOS - Экстренная помощь</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="sos-application-id" value="">
                <input type="hidden" id="sos-latitude" value="">
                <input type="hidden" id="sos-longitude" value="">

                <div class="form-group">
                    <label for="sos-alert-type" class="form-label">Тип ситуации *</label>
                    <select id="sos-alert-type" class="form-select">
                        <option value="">Выберите тип...</option>
                        <option value="accident">🚗 ДТП</option>
                        <option value="mechanical_issue">🔧 Техническая неисправность</option>
                        <option value="evacuation">🚓 Эвакуация</option>
                        <option value="other">⚠️ Другое</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sos-message" class="form-label">Описание ситуации *</label>
                    <textarea id="sos-message" class="form-textarea" rows="4" 
                        placeholder="Опишите, что произошло и какая помощь нужна..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Геолокация</label>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <button type="button" class="btn btn-secondary btn-small" id="sos-get-location">
                            📍 Получить геолокацию
                        </button>
                        <span id="sos-location-display" class="text-muted">Геолокация не получена</span>
                    </div>
                </div>

                <div class="sos-warning" style="
                    background: rgba(223, 63, 64, 0.1);
                    border: 1px solid var(--danger-color);
                    border-radius: var(--radius);
                    padding: 12px;
                    margin-top: 16px;
                ">
                    <p style="color: var(--danger-color); margin: 0; font-size: 14px;">
                        ⚠️ SOS сигнал будет отправлен немедленно!
                        Проверьте данные перед отправкой.
                    </p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="sos-cancel-btn">Отмена</button>
                <button type="button" class="btn btn-danger" id="sos-submit-btn">
                    🆘 Отправить SOS
                </button>
            </div>
        </div>
    </div>

    <!-- Document Upload Modal -->
    <div id="document-upload-modal" class="modal-backdrop">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">📄 Загрузить документ</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="document-upload-form">
                    <div class="form-group">
                        <label for="document-type" class="form-label">Тип документа *</label>
                        <select id="document-type" name="document_type" class="form-select" required>
                            <option value="license">🪪 Водительское удостоверение</option>
                            <option value="insurance">🛡️ Страховка</option>
                            <option value="medical">🏥 Медицинская справка</option>
                            <option value="passport">📕 Паспорт</option>
                            <option value="other">📄 Другой документ</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="document-expiry" class="form-label">Срок действия (если применимо)</label>
                        <input type="date" id="document-expiry" name="expiry_date" class="form-input">
                    </div>

                    <div class="form-group">
                        <label for="document-file" class="form-label">Файл *</label>
                        <input type="file" id="document-file" name="file" class="form-input" accept=".pdf,.jpg,.jpeg,.png" required>
                        <small class="text-muted">Разрешённые форматы: PDF, JPG, PNG. Макс. 10MB</small>
                    </div>

                    <div class="modal-footer" style="border: none; padding: 0; margin-top: 20px;">
                        <button type="button" class="btn btn-secondary" id="document-cancel-btn">Отмена</button>
                        <button type="submit" class="btn btn-primary">Загрузить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Maintenance Add Modal -->
    <div id="maintenance-modal" class="modal-backdrop">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">🔧 Добавить запись об обслуживании</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="maintenance-form">
                    <div class="form-group">
                        <label for="maintenance-type" class="form-label">Тип обслуживания *</label>
                        <select id="maintenance-type" name="type" class="form-select" required>
                            <option value="TO">🔧 Техническое обслуживание</option>
                            <option value="repair">🛠️ Ремонт</option>
                            <option value="inspection">✅ Проверка</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="maintenance-description" class="form-label">Описание *</label>
                        <textarea id="maintenance-description" name="description" class="form-textarea" rows="3" required
                            placeholder="Опишите, что было сделано..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="maintenance-date" class="form-label">Дата *</label>
                        <input type="date" id="maintenance-date" name="maintenance_date" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label for="maintenance-cost" class="form-label">Стоимость (руб)</label>
                        <input type="number" id="maintenance-cost" name="cost" class="form-input" min="0" step="0.01" placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label for="maintenance-notes" class="form-label">Примечания</label>
                        <textarea id="maintenance-notes" name="notes" class="form-textarea" rows="2"
                            placeholder="Дополнительная информация..."></textarea>
                    </div>

                    <div class="modal-footer" style="border: none; padding: 0; margin-top: 20px;">
                        <button type="button" class="btn btn-secondary" id="maintenance-cancel-btn">Отмена</button>
                        <button type="submit" class="btn btn-primary">Добавить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Share Location Modal -->
    <div id="share-location-modal" class="modal-backdrop">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">📍 Поделиться местоположением</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p class="text-muted" style="margin-top:0;">
                    Скопируйте ссылку или покажите QR-код диспетчеру для отслеживания вашего местоположения.
                </p>

                <div class="form-group">
                    <label class="form-label">Ссылка для отслеживания</label>
                    <div style="display:flex; gap:8px;">
                        <input class="form-input" id="share-location-link" readonly value="">
                        <button class="btn btn-secondary" id="copy-location-link">Копировать</button>
                    </div>
                </div>

                <div class="form-group" style="margin-top:16px;">
                    <label class="form-label">QR-код</label>
                    <div class="qr-wrap" style="display:flex;justify-content:center; padding:12px; background: var(--bg-tertiary); border:1px solid var(--border-color); border-radius: var(--radius);">
                        <img id="share-location-qr" alt="QR" style="max-width:220px; width:100%; height:auto;">
                    </div>
                </div>

                <div class="text-muted" style="margin-top:16px; font-size:12px; text-align:center;">
                    Ссылка действительна в течение 24 часов
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" id="close-share-modal">Закрыть</button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="/driver-portal/js/driver-portal.js"></script>
    <script src="/driver-portal/js/driver-location.js"></script>
    <script src="/driver-portal/js/driver-sos.js"></script>
    <script src="/driver-portal/js/driver-applications.js"></script>
    <script src="/driver-portal/js/driver-profile.js"></script>
    <script src="/driver-portal/js/driver-vehicle.js"></script>
    
    <script>
    // Modal close button handlers
    document.addEventListener('DOMContentLoaded', function() {
        // Close modal on cancel buttons
        const cancelButtons = document.querySelectorAll('[id$="-cancel-btn"]');
        cancelButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                const modal = this.closest('.modal-backdrop');
                if (modal) {
                    modal.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });

        // Close modal on close buttons
        document.querySelectorAll('.modal-close').forEach(btn => {
            btn.addEventListener('click', function() {
                const modal = this.closest('.modal-backdrop');
                if (modal) {
                    modal.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });

        // Close modal on backdrop click
        document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
            backdrop.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });
    });
    </script>
</body>
</html>
