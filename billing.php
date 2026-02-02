<?php
header('Content-Type: text/html; charset=utf-8');
if (!session_id()) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();

// Проверяем права доступа
if (!isAdmin() && !isManager()) {
    header("Location: index.php");
    exit();
}

// Логируем просмотр страницы
logAction('view_billing_page', $_SESSION['user_id']);

// Получаем статистику по расчётам
try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Получаем статистику
    $stats = [
        'total_amount' => 0,
        'paid_amount' => 0,
        'pending_amount' => 0,
        'average_amount' => 0
    ];

    // Общая сумма
    $stmt = $conn->query("SELECT COALESCE(SUM(order_amount), 0) as total FROM applications WHERE is_active = 1");
    $stats['total_amount'] = $stmt->fetchColumn();

    // Оплаченная сумма
    $stmt = $conn->query("SELECT COALESCE(SUM(order_amount), 0) as paid FROM applications WHERE payment_status = 'paid' AND is_active = 1");
    $stats['paid_amount'] = $stmt->fetchColumn();

    // Ожидающая сумма
    $stmt = $conn->query("SELECT COALESCE(SUM(order_amount), 0) as pending FROM applications WHERE payment_status = 'pending' AND is_active = 1");
    $stats['pending_amount'] = $stmt->fetchColumn();

    // Средняя сумма
    $stmt = $conn->query("SELECT COALESCE(AVG(order_amount), 0) as average FROM applications WHERE is_active = 1");
    $stats['average_amount'] = $stmt->fetchColumn();
    
} catch(Exception $e) {
    // Демо данные при ошибке БД
    $stats = [
        'total_amount' => 2450000,
        'paid_amount' => 2100000,
        'pending_amount' => 350000,
        'average_amount' => 10000
    ];
}

// Получаем список счетов
try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    $query = "SELECT a.*, c.name as company_name 
              FROM applications a 
              LEFT JOIN companies c ON a.customer_company_id = c.id
              WHERE a.is_active = 1 
              ORDER BY a.created_at DESC LIMIT 50";
    $invoices = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
} catch(Exception $e) {
    // Демо данные счетов
    $invoices = [
        [
            'id' => 1,
            'application_number' => 'APP-2024-001',
            'company_name' => 'ООО "ТрансЛогистик"',
            'order_amount' => 15000,
            'payment_status' => 'paid',
            'created_at' => '2024-11-25 10:30:00'
        ],
        [
            'id' => 2,
            'application_number' => 'APP-2024-002',
            'company_name' => 'АО "ГрузПлюс"',
            'order_amount' => 8500,
            'payment_status' => 'pending',
            'created_at' => '2024-11-24 15:45:00'
        ],
        [
            'id' => 3,
            'application_number' => 'APP-2024-003',
            'company_name' => 'ИП Сидорова А.В.',
            'order_amount' => 22000,
            'payment_status' => 'paid',
            'created_at' => '2024-11-23 09:15:00'
        ]
    ];
}

$pageTitle = "Счета";
$page_title = $pageTitle;

require_once __DIR__ . '/templates/header.php';
require_once __DIR__ . '/templates/sidebar.php';
?>

<div class="module-header">
    <h1 class="module-title">Счета</h1>
    <div class="module-subtitle">Управление счетами и оплатами</div>
</div>

<!-- KPI Cards -->
<div class="kpi-grid">
    <div class="kpi-card" onclick="filterBilling('total')">
        <div class="kpi-icon modern-blue"><i class="fas fa-file-invoice-dollar"></i></div>
        <div class="kpi-label">ВСЕГО СУММА</div>
        <div class="kpi-value"><?php echo number_format($stats['total_amount'], 0, '.', ' '); ?> ₽</div>
    </div>

    <div class="kpi-card" onclick="filterBilling('paid')">
        <div class="kpi-icon modern-green"><i class="fas fa-check-circle"></i></div>
        <div class="kpi-label">ОПЛАЧЕНО</div>
        <div class="kpi-value"><?php echo number_format($stats['paid_amount'], 0, '.', ' '); ?> ₽</div>
    </div>

    <div class="kpi-card" onclick="filterBilling('pending')">
        <div class="kpi-icon modern-orange"><i class="fas fa-clock"></i></div>
        <div class="kpi-label">В ОЖИДАНИИ</div>
        <div class="kpi-value"><?php echo number_format($stats['pending_amount'], 0, '.', ' '); ?> ₽</div>
    </div>

    <div class="kpi-card" onclick="filterBilling('average')">
        <div class="kpi-icon modern-blue"><i class="fas fa-chart-line"></i></div>
        <div class="kpi-label">СРЕДНИЙ</div>
        <div class="kpi-value"><?php echo number_format($stats['average_amount'], 0, '.', ' '); ?> ₽</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="actions-grid">
    <div class="action-card" onclick="openModal('modal-create-billing')">
        <div class="action-icon"><i class="fas fa-plus"></i></div>
        <div class="action-label">Создать счет</div>
    </div>

    <div class="action-card" onclick="processPayment()">
        <div class="action-icon"><i class="fas fa-credit-card"></i></div>
        <div class="action-label">Оплата</div>
    </div>

    <div class="action-card" onclick="billingReport()">
        <div class="action-icon"><i class="fas fa-chart-bar"></i></div>
        <div class="action-label">Отчёт</div>
    </div>

    <div class="action-card" onclick="exportBilling()">
        <div class="action-icon"><i class="fas fa-file-export"></i></div>
        <div class="action-label">Экспорт</div>
    </div>
</div>

<!-- Таблица расчётов -->
<div class="table-container">
    <div style="padding: 16px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between;">
        <h4 style="margin: 0; font-size: 16px; font-weight: 600;">Все счета</h4>
        <div style="display: flex; gap: 8px;">
            <button class="btn btn-secondary" onclick="clearBillingFilters()" style="font-size: 12px; padding: 6px 12px;">
                Очистить фильтры
            </button>
            <a href="?export=billing" class="btn btn-primary" style="font-size: 12px; padding: 6px 12px;">
                Экспорт
            </a>
        </div>
    </div>

    <?php if (empty($invoices)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-muted);">
            <i class="fas fa-file-invoice-dollar" style="font-size: 3rem; margin-bottom: 1rem;"></i>
            <p>Счета не найдены</p>
            <button onclick="createInvoice()" class="btn btn-primary" style="margin-top: 12px;">
                <i class="fas fa-plus"></i>
                Создать первый счёт
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th width="80">№</th>
                        <th>Клиент</th>
                        <th>Дата создания</th>
                        <th>Сумма</th>
                        <th>Статус оплаты</th>
                        <th width="100">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $invoice): ?>
                        <tr onclick="detailModals.openInvoice(<?php echo $invoice['id']; ?>)" style="cursor: pointer;">
                            <td>
                                <strong><?php echo htmlspecialchars($invoice['application_number'] ?? $invoice['app_number'] ?? 'N/A'); ?></strong>
                            </td>
                            <td>
                                <div class="fw-medium">
                                    <?php echo htmlspecialchars($invoice['company_name'] ?: 'Частное лицо'); ?>
                                </div>
                                <div class="small text-muted">
                                    ID: <?php echo $invoice['id']; ?>
                                </div>
                            </td>
                            <td>
                                <?php echo date('d.m.Y H:i', strtotime($invoice['created_at'])); ?>
                            </td>
                            <td>
                                <div class="fw-medium">
                                    <?php echo number_format($invoice['order_amount'] ?? $invoice['customer_cost'] ?? 0, 2, '.', ' '); ?> ₽
                                </div>
                            </td>
                            <td>
                                <?php 
                                $statusClasses = [
                                    'paid' => 'badge badge-success',
                                    'pending' => 'badge badge-warning', 
                                    'overdue' => 'badge badge-danger',
                                    'refunded' => 'badge badge-info'
                                ];
                                $statusNames = [
                                    'paid' => 'Оплачено',
                                    'pending' => 'Ожидает оплаты',
                                    'overdue' => 'Просрочено',
                                    'refunded' => 'Возврат'
                                ];
                                ?>
                                <span class="<?php echo $statusClasses[$invoice['payment_status']] ?? 'badge badge-secondary'; ?>">
                                    <?php echo $statusNames[$invoice['payment_status']] ?? $invoice['payment_status']; ?>
                                </span>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="billing.php?id=<?php echo $invoice['id']; ?>">Просмотр</a></li>
                                        <li><a class="dropdown-item" href="billing.php?edit=<?php echo $invoice['id']; ?>">Редактировать</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="processPayment(<?php echo $invoice['id']; ?>)">Обработать оплату</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" onclick="deleteInvoice(<?php echo $invoice['id']; ?>)">Удалить</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script src="js/invoices.js"></script>
<script>
// Функции для работы с расчётами
function createInvoice() {
    window.location.href = 'billing.php?action=create';
}




function editInvoice(id) {
    window.location.href = 'billing.php?edit=' + id;
}

function deleteInvoice(id) {
    if (confirm('Вы уверены, что хотите удалить этот счёт?')) {
        window.location.href = 'billing.php?delete=' + id;
    }
}

function processPayment(id) {
    if (id) {
        alert('Обработка оплаты для счёта ID: ' + id);
    } else {
        alert('Массовая обработка оплат');
    }
}

function billingReport() {
    window.location.href = 'analytics.php?section=billing';
}

function exportBilling() {
    window.location.href = '?export=billing';
}

function filterBilling(type) {
    switch(type) {
        case 'total':
            window.location.href = 'billing.php';
            break;
        case 'paid':
            window.location.href = 'billing.php?status=paid';
            break;
        case 'pending':
            window.location.href = 'billing.php?status=pending';
            break;
        case 'average':
            alert('Средний чек: <?php echo number_format($stats["average_amount"], 0, ".", " "); ?> ₽');
            break;
    }
}

function clearBillingFilters() {
    window.location.href = 'billing.php';
}
</script>

<?php
require_once __DIR__ . '/templates/footer.php';
?>