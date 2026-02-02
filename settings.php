<?php
header('Content-Type: text/html; charset=utf-8;');

header('Content-Type: text/html; charset=utf-8');
if (!session_id()) session_start();
require_once 'config.php';
require_once 'auth.php';
requireLogin();

// Проверяем права доступа - только администраторы
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

// Логируем просмотр страницы
logAction('view_settings_page', $_SESSION['user_id']);

// Получаем текущие настройки системы
try {
    $settings = [
        'company_name' => 'ООО "ПРОФТРАНСФЕР"',
        'company_address' => 'г. Москва, ул. Примерная, д. 1',
        'company_phone' => '+7 (495) 123-45-67',
        'company_email' => 'info@proftransfer.ru',
        'default_currency' => 'RUB',
        'timezone' => 'Europe/Moscow',
        'language' => 'ru',
        'email_notifications' => 1,
        'sms_notifications' => 1,
        'auto_backup' => 1,
        'session_timeout' => 3600,
        'max_file_size' => 10,
        'maintenance_mode' => 0
    ];

    // Здесь можно загрузить настройки из БД
    // $stmt = $pdo->query("SELECT * FROM system_settings");
    // $dbSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    // $settings = array_merge($settings, $dbSettings);

} catch(Exception $e) {
    // Используем значения по умолчанию
}

$pageTitle = "Настройки системы";
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - CRM.PROFTRANSFER</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
            color: #333;
            font-size: 13px;
            line-height: 1.4;
        }

        .header {
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid #e0e0e0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 12px;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            min-height: 50px;
        }

        .logo h1 {
            color: #2c5aa0;
            font-size: 16px;
            font-weight: 700;
            white-space: nowrap;
        }

        .nav-list {
            display: flex;
            list-style: none;
            gap: 4px;
            flex-wrap: wrap;
        }

        .nav-list a {
            text-decoration: none;
            color: #555;
            font-weight: 500;
            padding: 6px 10px;
            border-radius: 4px;
            font-size: 12px;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .nav-list a:hover {
            background: #e9ecef;
            color: #2c5aa0;
        }

        .nav-list a.active {
            background: #2c5aa0;
            color: white;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #f8f9fa;
            padding: 4px 10px;
            border-radius: 15px;
            border: 1px solid #e9ecef;
            font-size: 12px;
        }

        .user-info i {
            color: #2c5aa0;
        }

        .user-info span {
            font-weight: 600;
            color: #495057;
        }

        .role-badge {
            background: #2c5aa0;
            color: white;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            white-space: nowrap;
        }

        .btn-primary {
            background: #2c5aa0;
            color: white;
            border: 1px solid #2c5aa0;
        }

        .btn-primary:hover {
            background: #1e4a8a;
            border-color: #1e4a8a;
            transform: translateY(-1px);
        }

        .btn-success {
            background: #28a745;
            color: white;
            border: 1px solid #28a745;
        }

        .btn-success:hover {
            background: #218838;
            border-color: #1e7e34;
        }

        .btn-warning {
            background: #ffc107;
            color: #212529;
            border: 1px solid #ffc107;
        }

        .btn-warning:hover {
            background: #e0a800;
            border-color: #d39e00;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            border: 1px solid #dc3545;
        }

        .btn-danger:hover {
            background: #c82333;
            border-color: #bd2130;
        }

        .btn-outline {
            background: transparent;
            color: #6c757d;
            border: 1px solid #6c757d;
        }

        .btn-outline:hover {
            background: #6c757d;
            color: white;
        }

        .btn-sm {
            padding: 4px 8px;
            font-size: 11px;
        }

        .main {
            padding: 12px 0;
        }

        .content-card {
            background: white;
            border-radius: 6px;
            padding: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid #e0e0e0;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e9ecef;
        }

        .page-title {
            color: #2c5aa0;
            font-size: 18px;
            font-weight: 600;
        }

        .settings-tabs {
            display: flex;
            gap: 2px;
            margin-bottom: 20px;
            border-bottom: 1px solid #e9ecef;
        }

        .tab-button {
            padding: 10px 15px;
            border: none;
            background: #f8f9fa;
            color: #6c757d;
            cursor: pointer;
            border-radius: 4px 4px 0 0;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .tab-button.active {
            background: #2c5aa0;
            color: white;
        }

        .tab-button:hover:not(.active) {
            background: #e9ecef;
            color: #2c5aa0;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .settings-section {
            margin-bottom: 25px;
        }

        .section-title {
            color: #2c5aa0;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e9ecef;
        }

        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .setting-group {
            margin-bottom: 15px;
        }

        .setting-label {
            display: block;
            margin-bottom: 5px;
            color: #495057;
            font-weight: 600;
            font-size: 12px;
        }

        .setting-input {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 12px;
            background: white;
            transition: border-color 0.2s ease;
        }

        .setting-input:focus {
            outline: none;
            border-color: #2c5aa0;
            box-shadow: 0 0 0 2px rgba(44, 90, 160, 0.1);
        }

        .setting-select {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 12px;
            background: white;
            cursor: pointer;
        }

        .setting-textarea {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 12px;
            resize: vertical;
            min-height: 80px;
            font-family: inherit;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 5px;
        }

        .checkbox-group input[type="checkbox"] {
            margin: 0;
        }

        .checkbox-group label {
            color: #495057;
            font-weight: 500;
            font-size: 12px;
            cursor: pointer;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
        }

        .info-box {
            background: #e7f3ff;
            padding: 12px;
            border-radius: 5px;
            margin-top: 20px;
            border-left: 3px solid #2c5aa0;
        }

        .info-box h4 {
            color: #2c5aa0;
            margin-bottom: 5px;
            font-size: 13px;
            font-weight: 600;
        }

        .info-box p {
            color: #495057;
            line-height: 1.4;
            font-size: 11px;
            margin-bottom: 3px;
        }

        /* Адаптивность */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 8px;
            }

            .nav-list {
                justify-content: center;
            }

            .page-header {
                flex-direction: column;
                gap: 8px;
                align-items: flex-start;
            }

            .settings-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Анимации */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .tab-content {
            animation: slideIn 0.2s ease;
        }

        /* Уведомления */
        .notification {
            position: fixed;
            top: 60px;
            right: 20px;
            padding: 10px 15px;
            border-radius: 4px;
            color: white;
            font-weight: 600;
            z-index: 10001;
            animation: slideIn 0.3s ease;
            max-width: 300px;
            font-size: 12px;
        }

        .notification.success {
            background: #28a745;
        }

        .notification.error {
            background: #dc3545;
        }

        .notification.info {
            background: #17a2b8;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1><i class="fas fa-tachometer-alt"></i> CRM.PROFTRANSFER</h1>
                </div>

                <nav class="nav">
                    <ul class="nav-list">
                        <li><a href="index.php"><i class="fas fa-home"></i> Главная</a></li>
                        <li><a href="applications.php"><i class="fas fa-file-alt"></i> Заявки</a></li>
                        <li><a href="drivers.php"><i class="fas fa-users"></i> Водители</a></li>
                        <li><a href="vehicles.php"><i class="fas fa-truck"></i> Транспорт</a></li>
                        <li><a href="companies.php"><i class="fas fa-building"></i> Компании</a></li>
                        <li><a href="tracking.php"><i class="fas fa-map-marker-alt"></i> Трекинг</a></li>
                        <li><a href="analytics.php"><i class="fas fa-chart-bar"></i> Аналитика</a></li>
                        <li><a href="settings.php" class="active"><i class="fas fa-cog"></i> Настройки</a></li>
                    </ul>
                </nav>

                <div class="header-actions">
                    <div class="user-info">
                        <i class="fas fa-user-circle"></i>
                        <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span>
                        <span class="role-badge"><i class="fas fa-crown"></i> Администратор</span>
                    </div>
                    <a href="logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Выйти
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main">
        <div class="container">
            <div class="content-card">
                <div class="page-header">
                    <h1 class="page-title"><i class="fas fa-cogs"></i> Настройки системы</h1>
                    <div class="btn btn-warning" onclick="backupSettings()">
                        <i class="fas fa-save"></i> Сохранить резервную копию
                    </div>
                </div>

                <p style="margin-bottom: 15px; color: #6c757d; font-size: 12px;">
                    Управление настройками системы CRM.PROFTRANSFER. Изменения вступают в силу после сохранения.
                </p>

                <!-- Вкладки настроек -->
                <div class="settings-tabs">
                    <button class="tab-button active" onclick="showTab('general')">Общие</button>
                    <button class="tab-button" onclick="showTab('company')">Компания</button>
                    <button class="tab-button" onclick="showTab('notifications')">Уведомления</button>
                    <button class="tab-button" onclick="showTab('security')">Безопасность</button>
                    <button class="tab-button" onclick="showTab('system')">Система</button>
                </div>

                <!-- Общие настройки -->
                <div id="general-tab" class="tab-content active">
                    <div class="settings-section">
                        <h3 class="section-title">Общие настройки</h3>
                        <div class="settings-grid">
                            <div class="setting-group">
                                <label class="setting-label">Часовой пояс</label>
                                <select class="setting-select" name="timezone">
                                    <option value="Europe/Moscow" <?php echo ($settings['timezone'] === 'Europe/Moscow') ? 'selected' : ''; ?>>Europe/Moscow (MSK)</option>
                                    <option value="Europe/Kiev" <?php echo ($settings['timezone'] === 'Europe/Kiev') ? 'selected' : ''; ?>>Europe/Kiev</option>
                                    <option value="Asia/Almaty" <?php echo ($settings['timezone'] === 'Asia/Almaty') ? 'selected' : ''; ?>>Asia/Almaty</option>
                                </select>
                            </div>
                            <div class="setting-group">
                                <label class="setting-label">Язык интерфейса</label>
                                <select class="setting-select" name="language">
                                    <option value="ru" <?php echo ($settings['language'] === 'ru') ? 'selected' : ''; ?>>Русский</option>
                                    <option value="en" <?php echo ($settings['language'] === 'en') ? 'selected' : ''; ?>>English</option>
                                </select>
                            </div>
                            <div class="setting-group">
                                <label class="setting-label">Валюта по умолчанию</label>
                                <select class="setting-select" name="default_currency">
                                    <option value="RUB" <?php echo ($settings['default_currency'] === 'RUB') ? 'selected' : ''; ?>>Российский рубль (RUB)</option>
                                    <option value="USD" <?php echo ($settings['default_currency'] === 'USD') ? 'selected' : ''; ?>>Доллар США (USD)</option>
                                    <option value="EUR" <?php echo ($settings['default_currency'] === 'EUR') ? 'selected' : ''; ?>>Евро (EUR)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Настройки компании -->
                <div id="company-tab" class="tab-content">
                    <div class="settings-section">
                        <h3 class="section-title">Информация о компании</h3>
                        <div class="settings-grid">
                            <div class="setting-group">
                                <label class="setting-label">Название компании</label>
                                <input type="text" class="setting-input" name="company_name" value="<?php echo htmlspecialchars($settings['company_name']); ?>">
                            </div>
                            <div class="setting-group">
                                <label class="setting-label">Email компании</label>
                                <input type="email" class="setting-input" name="company_email" value="<?php echo htmlspecialchars($settings['company_email']); ?>">
                            </div>
                            <div class="setting-group">
                                <label class="setting-label">Телефон компании</label>
                                <input type="text" class="setting-input" name="company_phone" value="<?php echo htmlspecialchars($settings['company_phone']); ?>">
                            </div>
                            <div class="setting-group">
                                <label class="setting-label">Адрес компании</label>
                                <textarea class="setting-textarea" name="company_address"><?php echo htmlspecialchars($settings['company_address']); ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Настройки уведомлений -->
                <div id="notifications-tab" class="tab-content">
                    <div class="settings-section">
                        <h3 class="section-title">Настройки уведомлений</h3>
                        <div class="settings-grid">
                            <div class="setting-group">
                                <label class="setting-label">Email уведомления</label>
                                <div class="checkbox-group">
                                    <input type="checkbox" name="email_notifications" <?php echo $settings['email_notifications'] ? 'checked' : ''; ?>>
                                    <label>Включить отправку уведомлений по email</label>
                                </div>
                            </div>
                            <div class="setting-group">
                                <label class="setting-label">SMS уведомления</label>
                                <div class="checkbox-group">
                                    <input type="checkbox" name="sms_notifications" <?php echo $settings['sms_notifications'] ? 'checked' : ''; ?>>
                                    <label>Включить отправку уведомлений по SMS</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Настройки безопасности -->
                <div id="security-tab" class="tab-content">
                    <div class="settings-section">
                        <h3 class="section-title">Настройки безопасности</h3>
                        <div class="settings-grid">
                            <div class="setting-group">
                                <label class="setting-label">Время жизни сессии (секунды)</label>
                                <input type="number" class="setting-input" name="session_timeout" value="<?php echo $settings['session_timeout']; ?>" min="300" max="86400">
                            </div>
                            <div class="setting-group">
                                <label class="setting-label">Максимальный размер файла (МБ)</label>
                                <input type="number" class="setting-input" name="max_file_size" value="<?php echo $settings['max_file_size']; ?>" min="1" max="100">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Системные настройки -->
                <div id="system-tab" class="tab-content">
                    <div class="settings-section">
                        <h3 class="section-title">Системные настройки</h3>
                        <div class="settings-grid">
                            <div class="setting-group">
                                <label class="setting-label">Автоматическое резервное копирование</label>
                                <div class="checkbox-group">
                                    <input type="checkbox" name="auto_backup" <?php echo $settings['auto_backup'] ? 'checked' : ''; ?>>
                                    <label>Включить автоматическое создание резервных копий</label>
                                </div>
                            </div>
                            <div class="setting-group">
                                <label class="setting-label">Режим обслуживания</label>
                                <div class="checkbox-group">
                                    <input type="checkbox" name="maintenance_mode" <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?>>
                                    <label>Включить режим обслуживания (система будет недоступна для пользователей)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Кнопки действий -->
                <div class="form-actions">
                    <button class="btn btn-outline" onclick="resetSettings()">
                        <i class="fas fa-undo"></i> Сбросить
                    </button>
                    <button class="btn btn-primary" onclick="saveSettings()">
                        <i class="fas fa-save"></i> Сохранить настройки
                    </button>
                </div>

                <!-- Информационный блок -->
                <div class="info-box">
                    <h4><i class="fas fa-info-circle"></i> Важная информация</h4>
                    <p>
                        Изменения настроек вступают в силу немедленно после сохранения. Некоторые настройки могут требовать перезагрузки системы.
                    </p>
                    <p>
                        <strong>Резервное копирование:</strong> Рекомендуется создавать резервные копии настроек перед внесением значительных изменений.
                    </p>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Переключение вкладок
        function showTab(tabName) {
            // Скрываем все вкладки
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });

            // Убираем активный класс со всех кнопок
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
            });

            // Показываем выбранную вкладку
            document.getElementById(tabName + '-tab').classList.add('active');

            // Добавляем активный класс к выбранной кнопке
            event.target.classList.add('active');
        }

        // Сохранение настроек
        function saveSettings() {
            // Собираем все настройки
            const settings = {};
            const inputs = document.querySelectorAll('input[name], select[name], textarea[name]');

            inputs.forEach(input => {
                if (input.type === 'checkbox') {
                    settings[input.name] = input.checked ? 1 : 0;
                } else {
                    settings[input.name] = input.value;
                }
            });

            console.log('Сохранение настроек:', settings);

            // Имитация сохранения
            showNotification('Настройки успешно сохранены!', 'success');

            // Здесь будет AJAX запрос на сервер
            // fetch('api/settings.php', {
            //     method: 'POST',
            //     headers: { 'Content-Type': 'application/json' },
            //     body: JSON.stringify(settings)
            // })
            // .then(response => response.json())
            // .then(result => {
            //     if (result.success) {
            //         showNotification('Настройки успешно сохранены!', 'success');
            //     } else {
            //         showNotification('Ошибка сохранения настроек', 'error');
            //     }
            // });
        }

        // Сброс настроек
        function resetSettings() {
            if (confirm('Вы уверены, что хотите сбросить все настройки к значениям по умолчанию?')) {
                // Имитация сброса
                showNotification('Настройки сброшены к значениям по умолчанию', 'info');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            }
        }

        // Резервное копирование
        function backupSettings() {
            console.log('Создание резервной копии настроек');
            showNotification('Резервная копия настроек создана', 'success');

            // Имитация скачивания
            setTimeout(() => {
                showNotification('Файл резервной копии готов к скачиванию', 'info');
            }, 2000);
        }

        // Функция уведомлений
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideIn 0.3s ease reverse';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, 3000);
        }

        // Обработчики событий
        document.addEventListener('keydown', function(e) {
            // Горячие клавиши
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                saveSettings();
            }
        });

        // Анимация загрузки
        document.addEventListener('DOMContentLoaded', function() {
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach((content, index) => {
                content.style.opacity = '0';
                content.style.transform = 'translateY(10px)';

                setTimeout(() => {
                    content.style.transition = 'all 0.3s ease';
                    content.style.opacity = '1';
                    content.style.transform = 'translateY(0)';
                }, index * 50);
            });
        });
    </script>
</body>
</html>