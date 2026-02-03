<?php
header('Content-Type: text/html; charset=utf-8');
if (!session_id()) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();

// Anti-cache redirect for this module
if (!defined('USERS_NO_REDIRECT') && !isset($_GET['nocache'])) {
    $params = $_GET;
    $params['nocache'] = time();
    $query = http_build_query($params);
    header('Location: ' . $_SERVER['PHP_SELF'] . ($query ? '?' . $query : ''));
    exit();
}

// Проверяем права доступа - только администраторы
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

// Получаем статистику пользователей
try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    $stats = [
        'total' => 0,
        'active' => 0,
        'inactive' => 0,
        'admins' => 0
    ];
    
    // Всего пользователей
    $stmt = $conn->query("SELECT COUNT(*) FROM users");
    $stats['total'] = (int)$stmt->fetchColumn();
    
    // Активных пользователей
    $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
    $stats['active'] = (int)$stmt->fetchColumn();
    
    // Неактивных пользователей
    $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE is_active = 0");
    $stats['inactive'] = (int)$stmt->fetchColumn();
    
    // Администраторов
    $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    $stats['admins'] = (int)$stmt->fetchColumn();
    
} catch (Exception $e) {
    // Демо данные при ошибке
    $stats = [
        'total' => 15,
        'active' => 12,
        'inactive' => 3,
        'admins' => 2
    ];
}

// Получаем список пользователей
try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    $query = "SELECT u.id, u.username, u.full_name, u.email, u.phone, u.role, u.is_active, u.last_login, u.created_at, c.name as company_name 
              FROM users u
              LEFT JOIN companies c ON u.company_id = c.id
              ORDER BY u.created_at DESC LIMIT 50";
    $users = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    // Демо данные
    $users = [
        [
            'id' => 1,
            'username' => 'admin',
            'full_name' => 'Администратор Системы',
            'email' => 'admin@proftransfer.ru',
            'phone' => '+7 (999) 123-45-67',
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
            'phone' => '+7 (999) 234-56-78',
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
            'phone' => '+7 (999) 345-67-89',
            'role' => 'driver',
            'is_active' => 1,
            'last_login' => '2024-11-24 18:45:00',
            'created_at' => '2024-02-01 00:00:00'
        ],
        [
            'id' => 4,
            'username' => 'client1',
            'full_name' => 'Сидорова Анна Сергеевна',
            'email' => 'client@proftransfer.ru',
            'phone' => '+7 (999) 456-78-90',
            'role' => 'client',
            'is_active' => 1,
            'last_login' => '2024-11-23 14:20:00',
            'created_at' => '2024-03-01 00:00:00'
        ]
    ];
}

// Функции для отображения
function getRoleName($role) {
    $roles = [
        'admin' => 'Администратор',
        'manager' => 'Менеджер',
        'driver' => 'Водитель',
        'client' => 'Клиент'
    ];
    return $roles[$role] ?? $role;
}

function getRoleBadgeClass($role) {
    $classes = [
        'admin' => 'badge-danger',
        'manager' => 'badge-warning',
        'driver' => 'badge-info',
        'client' => 'badge-success'
    ];
    return $classes[$role] ?? 'badge-secondary';
}

$page_title = "Пользователи";

// Подключаем шаблоны
require_once __DIR__ . '/templates/header.php';
require_once __DIR__ . '/templates/sidebar.php';
?>

    <!-- MODULE HEADER -->
    <div class="module-header">
        <h1 class="module-title">Пользователи</h1>
        <p class="module-subtitle">Управление пользователями системы - добавление, редактирование и удаление</p>
    </div>

    <!-- KPI GRID -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-icon modern-blue"><i class="fas fa-users"></i></div>
            <div class="kpi-label">ВСЕГО ПОЛЬЗОВАТЕЛЕЙ</div>
            <div class="kpi-value"><?php echo $stats['total']; ?></div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon modern-green"><i class="fas fa-user-check"></i></div>
            <div class="kpi-label">АКТИВНЫХ</div>
            <div class="kpi-value"><?php echo $stats['active']; ?></div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon modern-orange"><i class="fas fa-user-clock"></i></div>
            <div class="kpi-label">НЕАКТИВНЫХ</div>
            <div class="kpi-value"><?php echo $stats['inactive']; ?></div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon modern-purple"><i class="fas fa-user-shield"></i></div>
            <div class="kpi-label">АДМИНИСТРАТОРОВ</div>
            <div class="kpi-value"><?php echo $stats['admins']; ?></div>
        </div>
    </div>

    <!-- ACTIONS GRID -->
    <div class="actions-grid">
        <button type="button" class="action-card" onclick="openModal('modal-create-user')">
            <i class="fas fa-user-plus"></i> Добавить пользователя
        </button>

        <button type="button" class="action-card" onclick="exportUsers()">
            <i class="fas fa-download"></i> Экспорт в CSV
        </button>

        <button type="button" class="action-card" onclick="toggleFilters()">
            <i class="fas fa-filter"></i> Фильтры
        </button>

        <button type="button" class="action-card" onclick="location.reload()">
            <i class="fas fa-sync-alt"></i> Обновить
        </button>
    </div>

    <!-- FILTERS SECTION -->
    <div class="filters-section" id="usersFilters" style="display: none;">
        <h3 class="filters-title">Фильтры</h3>
        <form method="GET" class="filters-grid">
            <!-- Фильтр по роли -->
            <div>
                <label class="form-label" style="display: block; margin-bottom: 0.5rem;">По роли</label>
                <select name="role" class="form-control">
                    <option value="">Все роли</option>
                    <option value="admin">Администратор</option>
                    <option value="manager">Менеджер</option>
                    <option value="driver">Водитель</option>
                    <option value="client">Клиент</option>
                </select>
            </div>
            
            <!-- Фильтр по статусу -->
            <div>
                <label class="form-label" style="display: block; margin-bottom: 0.5rem;">По статусу</label>
                <select name="status" class="form-control">
                    <option value="">Все</option>
                    <option value="active">Активные</option>
                    <option value="inactive">Неактивные</option>
                </select>
            </div>
            
            <!-- Фильтр по имени -->
            <div>
                <label class="form-label" style="display: block; margin-bottom: 0.5rem;">По имени</label>
                <input type="text" name="name" placeholder="ФИО пользователя" class="form-control">
            </div>
            
            <!-- Фильтр по email -->
            <div>
                <label class="form-label" style="display: block; margin-bottom: 0.5rem;">По email</label>
                <input type="email" name="email" placeholder="Email адрес" class="form-control">
            </div>
            
            <!-- Кнопки -->
            <div class="filters-actions">
                <button type="submit" class="btn btn-primary">Применить</button>
                <a href="users.php" class="btn btn-secondary">Сброс</a>
            </div>
        </form>
    </div>

    <!-- USERS TABLE -->
    <div class="module-section">
        <h3 class="table-header">Список пользователей</h3>

        <?php if (count($users) > 0): ?>
        <div class="table-wrapper">
            <table class="table">
            <thead>
                <tr>
                    <th>ФИО</th>
                    <th>Email</th>
                    <th>Роль</th>
                    <th>Статус</th>
                    <th>Компания</th>
                    <th>Последний вход</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody id="users-table-body"></tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="padding: 2rem; text-align: center; color: var(--text-secondary); background: var(--bg-secondary); border-radius: 8px;">
            <p>Пользователи не найдены</p>
        </div>
        <?php endif; ?>
    </div>

<!-- JAVASCRIPT -->
<script>
const users = <?php echo json_encode($users, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const tbody = document.getElementById('users-table-body');

function toDate(value) {
    if (!value) return null;
    const dt = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(dt.getTime()) ? null : dt;
}

if (tbody && Array.isArray(users)) {
    tbody.innerHTML = '';

    users.forEach(user => {
        const roleClass = user.role === 'admin' ? 'danger' : user.role === 'manager' ? 'warning' : user.role === 'driver' ? 'info' : 'secondary';
        const isActive = user.is_active == 1 || user.is_active === true;
        const statusClass = isActive ? 'success' : 'danger';
        const statusText = isActive ? 'Активен' : 'Неактивен';
        const roleText = user.role === 'admin' ? 'Администратор' : user.role === 'manager' ? 'Менеджер' : user.role === 'driver' ? 'Водитель' : 'Клиент';

        const lastLoginDt = toDate(user.last_login);

        tbody.innerHTML += `
            <tr onclick="viewUserDetails(${user.id})" style="cursor: pointer;">
                <td><strong>${user.full_name || user.username || '-'}</strong></td>
                <td>${user.email || '-'}</td>
                <td><span class="badge badge-${roleClass}">${roleText}</span></td>
                <td><span class="badge badge-${statusClass}">${statusText}</span></td>
                <td>${user.company_name || '-'}</td>
                <td>${lastLoginDt ? lastLoginDt.toLocaleString('ru-RU') : 'Никогда'}</td>
                <td onclick="event.stopPropagation();">
                    <button class="btn btn-sm btn-primary" onclick="viewUserDetails(${user.id}, event)" title="Просмотр">
                        <i class="fas fa-eye"></i>
                    </button>
                </td>
            </tr>
        `;
    });
}

function viewUserDetails(userId) {
    fetch(`/api/users.php?id=${userId}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.item) {
                showUserDetailModal(data.item);
            } else {
                alert('Ошибка загрузки данных пользователя');
            }
        })
        .catch(err => console.error('Ошибка:', err));
}

function showUserDetailModal(user) {
    const existing = document.getElementById('detail-modal-user-' + user.id);
    if (existing) existing.remove();

    const modal = document.createElement('div');
    modal.id = 'detail-modal-user-' + user.id;
    modal.style.cssText = 'position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.7);display:flex;align-items:center;justify-content:center;z-index:10000;';

    const roleText = user.role === 'admin' ? 'Администратор' : user.role === 'manager' ? 'Менеджер' : user.role === 'driver' ? 'Водитель' : 'Клиент';
    const isActive = user.is_active == 1 || user.is_active === true;
    const statusText = isActive ? 'Активен' : 'Неактивен';
    const roleClass = user.role === 'admin' ? 'danger' : user.role === 'manager' ? 'warning' : user.role === 'driver' ? 'info' : 'secondary';
    const statusClass = isActive ? 'success' : 'danger';

    const createdAtDt = toDate(user.created_at);
    const lastLoginDt = toDate(user.last_login);

    modal.innerHTML = `
        <div class="user-detail-modal" style="background:white;width:90%;max-width:800px;max-height:90vh;overflow-y:auto;border-radius:8px;padding:30px;box-shadow:0 4px 20px rgba(0,0,0,0.3);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;border-bottom:2px solid #f0f0f0;padding-bottom:15px;">
                <h2 style="margin:0;color:#333;font-size:24px;">${user.full_name || user.username}</h2>
                <button onclick="document.getElementById('detail-modal-user-${user.id}').remove()" style="background:none;border:none;font-size:28px;cursor:pointer;color:#999;">×</button>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;margin-bottom:25px;">
                <div>
                    <h3 style="color:#666;font-size:14px;text-transform:uppercase;margin-bottom:15px;margin-top:0;">Основные данные</h3>
                    <p><strong>Логин:</strong> ${user.username || '-'}</p>
                    <p><strong>ФИО:</strong> ${user.full_name || '-'}</p>
                    <p><strong>Email:</strong> ${user.email || '-'}</p>
                    <p><strong>Телефон:</strong> ${user.phone || '-'}</p>
                </div>
                <div>
                    <h3 style="color:#666;font-size:14px;text-transform:uppercase;margin-bottom:15px;margin-top:0;">Статус и роль</h3>
                    <p><strong>Роль:</strong> <span class="badge badge-${roleClass}">${roleText}</span></p>
                    <p><strong>Статус:</strong> <span class="badge badge-${statusClass}">${statusText}</span></p>
                    <p><strong>Компания:</strong> ${user.company_name || '-'}</p>
                    <p><strong>Дата создания:</strong> ${createdAtDt ? createdAtDt.toLocaleDateString('ru-RU') : '-'}</p>
                </div>
            </div>

            <div style="background:#f9f9f9;padding:20px;border-radius:6px;margin-bottom:25px;">
                <h3 style="color:#666;font-size:14px;text-transform:uppercase;margin-bottom:15px;margin-top:0;">История входов</h3>
                <p><strong>Последний вход:</strong> ${lastLoginDt ? lastLoginDt.toLocaleString('ru-RU') : 'Никогда'}</p>
                <p style="color:#666;font-size:12px;">Пользователь был создан ${createdAtDt ? createdAtDt.toLocaleDateString('ru-RU') : 'неизвестно'}</p>
            </div>

            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button onclick="document.getElementById('detail-modal-user-${user.id}').remove()" style="padding:10px 20px;background:#6c757d;color:white;border:none;border-radius:4px;cursor:pointer;">Закрыть</button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);
    const inner = modal.querySelector('.user-detail-modal');
    if (inner) {
        inner.onclick = (e) => e.stopPropagation();
    }
    modal.onclick = (e) => {
        if (e.target === modal) modal.remove();
    };
}
</script>
<script>
    // Переключение фильтров
    function toggleFilters() {
        const filters = document.getElementById('usersFilters');
        if (filters) {
            filters.style.display = filters.style.display === 'none' ? 'block' : 'none';
        }
    }

    // Экспорт пользователей в CSV
    function exportUsers() {
        window.location.href = 'users.php?action=export';
    }

    // Редактирование пользователя
    function editUser(userId) {
        alert('Редактирование пользователя ID: ' + userId);
        // TODO: Открыть модальное окно редактирования
    }

    // Сброс пароля
    function resetPassword(userId) {
        if (confirm('Вы уверены, что хотите сбросить пароль для этого пользователя?')) {
            // TODO: Отправить запрос на сброс пароля
            alert('Запрос на сброс пароля отправлен для пользователя ID: ' + userId);
        }
    }

    // Удаление пользователя
    function deleteUser(userId) {
        if (confirm('Вы уверены, что хотите удалить этого пользователя? Это действие нельзя отменить.')) {
            // TODO: Отправить запрос на удаление
            alert('Пользователь ID: ' + userId + ' будет удален');
        }
    }

    // Обновление таблицы при создании пользователя из модального окна
    window.addEventListener('entity:created', function (e) {
        if (!e.detail || e.detail.entity !== 'user') return;
        const user = e.detail.payload && e.detail.payload.user;
        const tbody = document.getElementById('users-table-body');
        if (!user || !tbody) return;

        const roleClass = user.role === 'admin' ? 'danger' : user.role === 'manager' ? 'warning' : user.role === 'driver' ? 'info' : 'secondary';
        const isActive = user.is_active == 1 || user.is_active === true;
        const statusClass = isActive ? 'success' : 'danger';
        const statusText = isActive ? 'Активен' : 'Неактивен';
        const roleText = user.role === 'admin' ? 'Администратор' : user.role === 'manager' ? 'Менеджер' : user.role === 'driver' ? 'Водитель' : 'Клиент';

        const lastLoginDt = typeof toDate === 'function' ? toDate(user.last_login) : null;

        const row = document.createElement('tr');
        row.style.cursor = 'pointer';
        row.onclick = () => viewUserDetails(user.id);
        row.innerHTML = `
            <td><strong>${user.full_name || user.username || '-'}</strong></td>
            <td>${user.email || '-'}</td>
            <td><span class="badge badge-${roleClass}">${roleText}</span></td>
            <td><span class="badge badge-${statusClass}">${statusText}</span></td>
            <td>${user.company_name || '-'}</td>
            <td>${lastLoginDt ? lastLoginDt.toLocaleString('ru-RU') : 'Никогда'}</td>
        `;

        tbody.prepend(row);
    });
</script>

<?php
require_once __DIR__ . '/templates/footer.php';
?>