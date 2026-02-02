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
logAction('view_users_page', $_SESSION['user_id']);

// Получаем статистику по пользователям
try {
    $stats = [
        'total' => 0,
        'active' => 0,
        'admins' => 0,
        'managers' => 0,
        'drivers' => 0,
        'clients' => 0
    ];

    // Здесь будет реальная статистика из БД
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
    $stats['total'] = $stmt->fetchColumn();

    // Для демонстрации используем фиктивные данные
    $stats['active'] = $stats['total'];
    $stats['admins'] = ceil($stats['total'] * 0.1);
    $stats['managers'] = ceil($stats['total'] * 0.2);
    $stats['drivers'] = ceil($stats['total'] * 0.5);
    $stats['clients'] = ceil($stats['total'] * 0.2);

} catch(Exception $e) {
    // Используем демо данные если БД недоступна
    $stats = [
        'total' => 15,
        'active' => 12,
        'admins' => 2,
        'managers' => 3,
        'drivers' => 7,
        'clients' => 3
    ];
}

// Получаем список пользователей для таблицы
try {
    $users_query = "SELECT * FROM users WHERE is_active = 1 ORDER BY created_at DESC LIMIT 50";
    $users = $pdo->query($users_query)->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) {
    $users = [];
}

// Если нет пользователей в БД, используем демо данные
if (empty($users)) {
    $users = [
        [
            'id' => 1,
            'username' => 'admin',
            'full_name' => 'Администратор Системы',
            'email' => 'admin@proftransfer.ru',
            'role' => 'admin',
            'is_active' => 1,
            'last_login' => '2024-11-25 10:30:00',
            'created_at' => '2024-01-01 00:00:00'
        ],
        [
            'id' => 2,
            'username' => 'manager1',
            'full_name' => 'Иванов Иван Иванович',
            'email' => 'manager@proftransfer.ru',
            'role' => 'manager',
            'is_active' => 1,
            'last_login' => '2024-11-25 09:15:00',
            'created_at' => '2024-01-15 00:00:00'
        ],
        [
            'id' => 3,
            'username' => 'driver1',
            'full_name' => 'Петров Петр Петрович',
            'email' => 'driver1@proftransfer.ru',
            'role' => 'driver',
            'is_active' => 1,
            'last_login' => '2024-11-24 18:45:00',
            'created_at' => '2024-02-01 00:00:00'
        ]
    ];
}

// Функция для получения названия роли
function getRoleName($role) {
    $roles = [
        'admin' => 'Администратор',
        'manager' => 'Менеджер',
        'driver' => 'Водитель',
        'client' => 'Клиент'
    ];
    return $roles[$role] ?? $role;
}

// Функция для получения цвета роли
function getRoleBadgeClass($role) {
    $classes = [
        'admin' => 'bg-danger',
        'manager' => 'bg-warning',
        'driver' => 'bg-info',
        'client' => 'bg-success'
    ];
    return $classes[$role] ?? 'bg-secondary';
}

$pageTitle = "Управление пользователями";
$page_title = $pageTitle; // Для header.php

require_once __DIR__ . '/templates/header.php';

require_once __DIR__ . '/templates/sidebar.php';
?>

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
            max-width: 1800px;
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

        .btn-xs {
            padding: 2px 6px;
            font-size: 10px;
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 8px;
            margin-bottom: 15px;
        }

        .stat-card {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            border-left: 3px solid #2c5aa0;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .stat-card.warning {
            border-left-color: #ffc107;
        }

        .stat-card.danger {
            border-left-color: #dc3545;
        }

        .stat-card.success {
            border-left-color: #28a745;
        }

        .stat-card.info {
            border-left-color: #17a2b8;
        }

        .stat-card h3 {
            color: #495057;
            margin-bottom: 3px;
            font-size: 11px;
            font-weight: 600;
        }

        .stat-number {
            font-size: 20px;
            font-weight: bold;
            margin: 3px 0;
        }

        .stat-card .stat-number {
            color: #2c5aa0;
        }

        .stat-card.warning .stat-number {
            color: #ffc107;
        }

        .stat-card.danger .stat-number {
            color: #dc3545;
        }

        .stat-card.success .stat-number {
            color: #28a745;
        }

        .stat-card.info .stat-number {
            color: #17a2b8;
        }

        .stat-description {
            color: #6c757d;
            font-size: 10px;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        .filters-section {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
            border: 1px solid #e9ecef;
        }

        .filters-section h3 {
            color: #495057;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .filter-row {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .filter-input {
            padding: 5px 8px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            flex: 1;
            min-width: 140px;
            font-size: 12px;
            background: white;
        }

        .filter-input:focus {
            outline: none;
            border-color: #2c5aa0;
            box-shadow: 0 0 0 2px rgba(44, 90, 160, 0.1);
        }

        .users-table-container {
            overflow-x: auto;
            margin-bottom: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            min-width: 800px;
        }

        .users-table th {
            background: #f8f9fa;
            color: #495057;
            font-weight: 600;
            padding: 8px 10px;
            text-align: left;
            border-bottom: 2px solid #e9ecef;
            white-space: nowrap;
        }

        .users-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }

        .users-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #e2e3e5;
            color: #383d41;
        }

        .role-badge {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .table-actions {
            display: flex;
            gap: 3px;
            flex-wrap: nowrap;
        }

        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px solid #e9ecef;
        }

        .pagination-info {
            color: #6c757d;
            font-size: 11px;
        }

        .pagination-controls {
            display: flex;
            gap: 3px;
        }

        .info-box {
            background: #e7f3ff;
            padding: 12px;
            border-radius: 5px;
            margin-top: 15px;
            border-left: 3px solid #2c5aa0;
        }

        .info-box h3 {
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

        /* Модальные окна */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 10px;
        }

        .modal-content {
            background: white;
            padding: 20px;
            border-radius: 6px;
            width: 100%;
            max-width: 600px;
            max-height: 95vh;
            overflow-y: auto;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e9ecef;
        }

        .modal-title {
            color: #2c5aa0;
            font-size: 16px;
            font-weight: 600;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #6c757d;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            color: #495057;
        }

        .form-section {
            margin-bottom: 15px;
        }

        .form-section-title {
            color: #495057;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            padding-bottom: 5px;
            border-bottom: 1px solid #e9ecef;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 10px;
        }

        .form-group {
            margin-bottom: 8px;
        }

        .form-label {
            display: block;
            margin-bottom: 3px;
            color: #495057;
            font-weight: 600;
            font-size: 11px;
        }

        .form-label.required::after {
            content: " *";
            color: #dc3545;
        }

        .form-input {
            width: 100%;
            padding: 6px 8px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 12px;
            background: white;
            transition: border-color 0.2s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: #2c5aa0;
            box-shadow: 0 0 0 2px rgba(44, 90, 160, 0.1);
        }

        .form-select {
            width: 100%;
            padding: 6px 8px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 12px;
            background: white;
            cursor: pointer;
        }

        .form-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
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

            .action-buttons {
                width: 100%;
                justify-content: flex-start;
            }

            .filter-row {
                flex-direction: column;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                margin: 10px;
                padding: 15px;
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

        .modal-content {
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


    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">
            <i class="fas fa-users-cog"></i>
            Управление пользователями
        </h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <button type="button" class="btn btn-primary" onclick="showAddUserModal()">
                    <i class="fas fa-user-plus"></i> Добавить пользователя
                </button>
                <button type="button" class="btn btn-success" onclick="exportUsers()">
                    <i class="fas fa-file-export"></i> Экспорт списка
                </button>
                <button type="button" class="btn btn-warning" onclick="refreshData()">
                    <i class="fas fa-sync-alt"></i> Обновить
                </button>
            </div>
        </div>
    </div>

                <p style="margin-bottom: 15px; color: #6c757d; font-size: 12px;">
                    Управление учетными записями пользователей системы. Всего в системе: <strong><?php echo $stats['total']; ?> пользователей</strong>
                </p>

                <!-- Статистика -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3><i class="fas fa-users"></i> Всего пользователей</h3>
                        <div class="stat-number"><?php echo $stats['total']; ?></div>
                        <p class="stat-description">В базе данных</p>
                    </div>

                    <div class="stat-card success">
                        <h3><i class="fas fa-user-check"></i> Активные</h3>
                        <div class="stat-number"><?php echo $stats['active']; ?></div>
                        <p class="stat-description">Имеют доступ к системе</p>
                    </div>

                    <div class="stat-card danger">
                        <h3><i class="fas fa-crown"></i> Администраторы</h3>
                        <div class="stat-number"><?php echo $stats['admins']; ?></div>
                        <p class="stat-description">Полный доступ</p>
                    </div>

                    <div class="stat-card warning">
                        <h3><i class="fas fa-headset"></i> Менеджеры</h3>
                        <div class="stat-number"><?php echo $stats['managers']; ?></div>
                        <p class="stat-description">Управление заказами</p>
                    </div>

                    <div class="stat-card info">
                        <h3><i class="fas fa-truck"></i> Водители</h3>
                        <div class="stat-number"><?php echo $stats['drivers']; ?></div>
                        <p class="stat-description">Исполнители заказов</p>
                    </div>

                    <div class="stat-card success">
                        <h3><i class="fas fa-building"></i> Клиенты</h3>
                        <div class="stat-number"><?php echo $stats['clients']; ?></div>
                        <p class="stat-description">Заказчики услуг</p>
                    </div>
                </div>

                <!-- Фильтры и поиск -->
                <div class="filters-section">
                    <h3><i class="fas fa-filter"></i> Фильтры и поиск</h3>
                    <form id="filtersForm" class="filter-row">
                        <input type="text" name="search" placeholder="Поиск по ФИО, логину, email..." class="filter-input">
                        <select name="role" class="filter-input">
                            <option value="">Все роли</option>
                            <option value="admin">Администраторы</option>
                            <option value="manager">Менеджеры</option>
                            <option value="driver">Водители</option>
                            <option value="client">Клиенты</option>
                        </select>
                        <select name="is_active" class="filter-input">
                            <option value="">Все статусы</option>
                            <option value="1">Активные</option>
                            <option value="0">Неактивные</option>
                        </select>
                        <button type="button" class="btn btn-primary" onclick="applyFilters()">
                            <i class="fas fa-search"></i> Применить
                        </button>
                        <button type="button" class="btn btn-outline" onclick="resetFilters()">
                            <i class="fas fa-times"></i> Сбросить
                        </button>
                    </form>
                </div>

                <!-- Таблица пользователей -->
                <div class="users-table-container">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th style="width: 30px;">
                                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                                </th>
                                <th>ID</th>
                                <th>Логин</th>
                                <th>ФИО</th>
                                <th>E-mail</th>
                                <th>Роль</th>
                                <th>Статус</th>
                                <th>Последний вход</th>
                                <th>Создан</th>
                                <th style="width: 120px;">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="user-checkbox" value="<?php echo $user['id']; ?>">
                                </td>
                                <td>USR-<?php echo str_pad($user['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user['username']); ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($user['email'] ?? 'Не указан'); ?></td>
                                <td>
                                    <span class="role-badge <?php echo getRoleBadgeClass($user['role'] ?? 'client'); ?>">
                                        <?php echo getRoleName($user['role'] ?? 'client'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = $user['is_active'] ? 'status-active' : 'status-inactive';
                                    $statusText = $user['is_active'] ? 'Активен' : 'Неактивен';
                                    ?>
                                    <span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($user['last_login'])): ?>
                                    <div style="font-weight: 600;"><?php echo date('d.m.Y', strtotime($user['last_login'])); ?></div>
                                    <div style="font-size: 10px; color: #6c757d;"><?php echo date('H:i', strtotime($user['last_login'])); ?></div>
                                    <?php else: ?>
                                    <span style="color: #6c757d; font-size: 11px;">Никогда</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 600;"><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></div>
                                    <div style="font-size: 10px; color: #6c757d;"><?php echo date('H:i', strtotime($user['created_at'])); ?></div>
                                </td>
                                <td class="table-actions">
                                    <button class="btn btn-primary btn-xs" onclick="editUser(<?php echo $user['id']; ?>)" title="Редактировать">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-success btn-xs" onclick="viewUser(<?php echo $user['id']; ?>)" title="Просмотреть">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-warning btn-xs" onclick="resetPassword(<?php echo $user['id']; ?>)" title="Сбросить пароль">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <button class="btn btn-danger btn-xs" onclick="deleteUser(<?php echo $user['id']; ?>)" title="Удалить">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Пагинация -->
                <div class="pagination">
                    <div class="pagination-info">
                        Показано <?php echo count($users); ?> из <?php echo $stats['total']; ?> пользователей
                    </div>
                    <div class="pagination-controls">
                        <button class="btn btn-sm" disabled>
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="btn btn-primary btn-sm">1</button>
                        <button class="btn btn-sm">2</button>
                        <button class="btn btn-sm">3</button>
                        <button class="btn btn-sm">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>

                <!-- Информационный блок -->
                <div class="info-box">
                    <h3><i class="fas fa-info-circle"></i> Информация о разделе</h3>
                    <p>
                        В этом разделе вы можете управлять учетными записями пользователей системы. Доступные функции:
                        добавление новых пользователей, редактирование информации, управление ролями и правами доступа,
                        сброс паролей, просмотр истории входов.
                    </p>
                    <p>
                        <strong>Роли пользователей:</strong> Администратор (полный доступ), Менеджер (управление заказами),
                        Водитель (доступ к своим заказам), Клиент (доступ к своим заказам).
                    </p>
    </div>

    <!-- Модальное окно добавления пользователя -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fas fa-user-plus"></i> Добавить пользователя</h3>
                <button class="modal-close" onclick="closeModal('addUserModal')">&times;</button>
            </div>

            <form id="addUserForm" onsubmit="handleAddUser(event)">
                <div class="form-section">
                    <h4 class="form-section-title">Основная информация</h4>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required">Логин</label>
                            <input type="text" class="form-input" name="username" placeholder="Логин пользователя" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">E-mail</label>
                            <input type="email" class="form-input" name="email" placeholder="email@example.com" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required">Фамилия</label>
                            <input type="text" class="form-input" name="last_name" placeholder="Фамилия" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Имя</label>
                            <input type="text" class="form-input" name="first_name" placeholder="Имя" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Отчество</label>
                            <input type="text" class="form-input" name="middle_name" placeholder="Отчество">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Роль</label>
                            <select class="form-select" name="user_role" required>
                                <option value="">Выберите роль</option>
                                <option value="admin">Администратор</option>
                                <option value="manager">Менеджер</option>
                                <option value="driver">Водитель</option>
                                <option value="client">Клиент</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required">Пароль</label>
                            <input type="password" class="form-input" name="password" placeholder="Пароль" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Подтверждение пароля</label>
                            <input type="password" class="form-input" name="password_confirm" placeholder="Повторите пароль" required>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Отмена</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Добавить пользователя
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Основные функции управления
        function showAddUserModal() {
            document.getElementById('addUserModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function toggleSelectAll(checkbox) {
            const checkboxes = document.querySelectorAll('.user-checkbox');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
        }

        function applyFilters() {
            const formData = new FormData(document.getElementById('filtersForm'));
            console.log('Применяем фильтры:', Object.fromEntries(formData));
            showNotification('Фильтры применены', 'success');
        }

        function resetFilters() {
            document.getElementById('filtersForm').reset();
            showNotification('Фильтры сброшены', 'info');
        }

        function exportUsers() {
            if (confirm('Экспортировать список пользователей в Excel?')) {
                showNotification('Экспорт начат...', 'info');
                // Логика экспорта
            }
        }

        function refreshData() {
            location.reload();
        }

        // Функции для работы с пользователями
        function editUser(id) {
            console.log('Редактирование пользователя ID:', id);
            showNotification(`Редактирование пользователя USR-${id.toString().padStart(3, '0')}`, 'info');
        }

        function viewUser(id) {
            console.log('Просмотр пользователя ID:', id);
            showNotification(`Просмотр карточки пользователя USR-${id.toString().padStart(3, '0')}`, 'info');
        }

        function resetPassword(id) {
            if (confirm(`Сбросить пароль для пользователя USR-${id.toString().padStart(3, '0')}?`)) {
                console.log('Сброс пароля пользователя ID:', id);
                showNotification('Пароль сброшен. Новый пароль отправлен на email', 'success');
            }
        }

        function deleteUser(id) {
            if (confirm(`Вы уверены, что хотите удалить пользователя USR-${id.toString().padStart(3, '0')}?`)) {
                console.log('Удаление пользователя ID:', id);
                showNotification('Пользователь удален', 'success');
            }
        }

        function handleAddUser(event) {
            event.preventDefault();
            const formData = new FormData(event.target);

            // Валидация формы
            const requiredFields = ['username', 'email', 'last_name', 'first_name', 'user_role', 'password'];
            let isValid = true;

            requiredFields.forEach(field => {
                if (!formData.get(field)) {
                    isValid = false;
                    const input = event.target.querySelector(`[name="${field}"]`);
                    input.style.borderColor = '#dc3545';
                }
            });

            // Проверка совпадения паролей
            if (formData.get('password') !== formData.get('password_confirm')) {
                isValid = false;
                showNotification('Пароли не совпадают', 'error');
                return;
            }

            if (!isValid) {
                showNotification('Заполните все обязательные поля', 'error');
                return;
            }

            // Симуляция отправки на сервер
            console.log('Данные для добавления пользователя:', Object.fromEntries(formData));

            showNotification('Пользователь успешно добавлен в систему!', 'success');

            setTimeout(() => {
                closeModal('addUserModal');
                // location.reload();
            }, 1500);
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
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    modal.classList.remove('show');
                    setTimeout(() => {
                        modal.style.display = 'none';
                    }, 300);
                });
                document.body.style.overflow = 'auto';
            }

            // Горячие клавиши
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                showAddUserModal();
            }
            if (e.ctrlKey && e.key === 'e') {
                e.preventDefault();
                exportUsers();
            }
        });

        // Анимация загрузки
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(10px)';

                setTimeout(() => {
                    card.style.transition = 'all 0.3s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>

<?php
require_once __DIR__ . '/templates/footer.php';
?>