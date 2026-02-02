<?php
/**
 * Страница аналитики и отчетов
 */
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
logAction('view_analytics_page', $_SESSION['user_id']);

// Получаем статистику для аналитики
try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Получаем статистику
    $stats = [
        'growth' => 0,
        'revenue' => 0,
        'average' => 0,
        'clients' => 0
    ];

    // Рост (в процентах, примерная логика)
    $stmt = $conn->query("
        SELECT 
            (COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) - 
             COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 60 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END)) * 100.0 /
            NULLIF(COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 60 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END), 0) as growth
        FROM applications
        WHERE is_active = 1
    ");
    $growth = $stmt->fetchColumn();
    $stats['growth'] = $growth ? round($growth, 1) : 0;

    // Доход
    $stmt = $conn->query("SELECT COALESCE(SUM(order_amount), 0) as revenue FROM applications WHERE status = 'completed' AND is_active = 1");
    $stats['revenue'] = $stmt->fetchColumn();

    // Средний чек
    $stmt = $conn->query("SELECT COALESCE(AVG(order_amount), 0) as average FROM applications WHERE status = 'completed' AND is_active = 1");
    $stats['average'] = $stmt->fetchColumn();

    // Количество клиентов
    $stmt = $conn->query("SELECT COUNT(DISTINCT customer_name) as clients FROM applications WHERE is_active = 1");
    $stats['clients'] = $stmt->fetchColumn();
    
} catch(Exception $e) {
    // Демо данные при ошибке БД
    $stats = [
        'growth' => 12,
        'revenue' => 2400000,
        'average' => 10000,
        'clients' => 156
    ];
}

// Получаем данные для графиков (последние 7 дней)
try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    $query = "SELECT 
                DATE(created_at) as date,
                COUNT(*) as orders,
                SUM(order_amount) as revenue
              FROM applications 
              WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
              GROUP BY DATE(created_at)
              ORDER BY date DESC
              LIMIT 7";
    $chartData = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
} catch(Exception $e) {
    // Демо данные для графиков
    $chartData = [
        ['date' => '2024-11-25', 'orders' => 15, 'revenue' => 150000],
        ['date' => '2024-11-24', 'orders' => 12, 'revenue' => 120000],
        ['date' => '2024-11-23', 'orders' => 18, 'revenue' => 180000],
        ['date' => '2024-11-22', 'orders' => 10, 'revenue' => 100000],
        ['date' => '2024-11-21', 'orders' => 14, 'revenue' => 140000],
        ['date' => '2024-11-20', 'orders' => 16, 'revenue' => 160000],
        ['date' => '2024-11-19', 'orders' => 11, 'revenue' => 110000]
    ];
}

$pageTitle = "Аналитика";
$page_title = $pageTitle;

require_once __DIR__ . '/templates/header.php';
require_once __DIR__ . '/templates/sidebar.php';
?>

<div class="module-header">
    <h1 class="module-title">Аналитика</h1>
    <div class="module-subtitle">Отчёты и аналитика работы системы</div>
</div>

<!-- KPI Cards -->
<div class="kpi-grid">
    <div class="kpi-card" onclick="filterAnalytics('growth')">
        <div class="kpi-icon modern-green"><i class="fas fa-chart-line"></i></div>
        <div class="kpi-label">РОСТ</div>
        <div class="kpi-value">+<?php echo $stats['growth']; ?>%</div>
    </div>

    <div class="kpi-card" onclick="filterAnalytics('revenue')">
        <div class="kpi-icon modern-blue"><i class="fas fa-money-bill-wave"></i></div>
        <div class="kpi-label">ДОХОД</div>
        <div class="kpi-value"><?php echo number_format($stats['revenue'] / 1000000, 1, '.', ' '); ?>M ₽</div>
    </div>

    <div class="kpi-card" onclick="filterAnalytics('average')">
        <div class="kpi-icon modern-orange"><i class="fas fa-calculator"></i></div>
        <div class="kpi-label">СРЕДНЕЕ</div>
        <div class="kpi-value"><?php echo number_format($stats['average'] / 1000, 0, '.', ' '); ?>k ₽</div>
    </div>

    <div class="kpi-card" onclick="filterAnalytics('clients')">
        <div class="kpi-icon modern-blue"><i class="fas fa-users"></i></div>
        <div class="kpi-label">КЛИЕНТОВ</div>
        <div class="kpi-value"><?php echo (int)$stats['clients']; ?></div>
    </div>
</div>

<!-- Quick Actions -->
<div class="actions-grid">
    <div class="action-card" onclick="openModal('modal-create-report')">
        <div class="action-icon"><i class="fas fa-plus"></i></div>
        <div class="action-label">Создать отчет</div>
    </div>

    <div class="action-card" onclick="showChart()">
        <div class="action-icon"><i class="fas fa-chart-line"></i></div>
        <div class="action-label">График</div>
    </div>

    <div class="action-card" onclick="importData()">
        <div class="action-icon"><i class="fas fa-download"></i></div>
        <div class="action-label">Импорт</div>
    </div>

    <div class="action-card" onclick="exportData()">
        <div class="action-icon"><i class="fas fa-upload"></i></div>
        <div class="action-label">Экспорт</div>
    </div>
</div>

<!-- График и данные -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
    <!-- График заказов -->
    <div class="table-container" style="padding: 0;">
        <div style="padding: 16px; border-bottom: 1px solid var(--border-color);">
            <h4 style="margin: 0; font-size: 16px; font-weight: 600;">Заказы по дням</h4>
        </div>
        <div style="padding: 20px;">
            <canvas id="ordersChart" width="400" height="200"></canvas>
        </div>
    </div>

    <!-- График доходов -->
    <div class="table-container" style="padding: 0;">
        <div style="padding: 16px; border-bottom: 1px solid var(--border-color);">
            <h4 style="margin: 0; font-size: 16px; font-weight: 600;">Доходы по дням</h4>
        </div>
        <div style="padding: 20px;">
            <canvas id="revenueChart" width="400" height="200"></canvas>
        </div>
    </div>
</div>

<!-- Таблица данных -->
<div class="table-container">
    <div style="padding: 16px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between;">
        <h4 style="margin: 0; font-size: 16px; font-weight: 600;">Статистика за 7 дней</h4>
        <div style="display: flex; gap: 8px;">
            <button class="btn btn-secondary" onclick="refreshAnalytics()" style="font-size: 12px; padding: 6px 12px;">
                Обновить
            </button>
            <a href="?export=analytics" class="btn btn-primary" style="font-size: 12px; padding: 6px 12px;">
                Экспорт
            </a>
        </div>
    </div>

    <?php if (empty($chartData)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-muted);">
            <i class="fas fa-chart-line" style="font-size: 3rem; margin-bottom: 1rem;"></i>
            <p>Данные для аналитики не найдены</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Заказы</th>
                        <th>Доход</th>
                        <th>Средний чек</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chartData as $data): ?>
                        <tr>
                            <td>
                                <?php echo date('d.m.Y', strtotime($data['date'])); ?>
                            </td>
                            <td>
                                <strong><?php echo (int)$data['orders']; ?></strong>
                            </td>
                            <td>
                                <strong><?php echo number_format($data['revenue'], 0, '.', ' '); ?> ₽</strong>
                            </td>
                            <td>
                                <?php echo $data['orders'] > 0 ? number_format($data['revenue'] / $data['orders'], 0, '.', ' ') : '0'; ?> ₽
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Функции для аналитики
function showChart() {
    alert('Показать график');
}

function importData() {
    alert('Импорт данных');
}

function exportData() {
    window.location.href = '?export=analytics';
}

function showDetails() {
    alert('Показать детали');
}

function refreshAnalytics() {
    window.location.reload();
}

function filterAnalytics(type) {
    switch(type) {
        case 'growth':
            alert('Рост за месяц: +<?php echo $stats['growth']; ?>%');
            break;
        case 'revenue':
            alert('Общий доход: <?php echo number_format($stats['revenue'], 0, ".", " "); ?> ₽');
            break;
        case 'average':
            alert('Средний чек: <?php echo number_format($stats['average'], 0, ".", " "); ?> ₽');
            break;
        case 'clients':
            alert('Всего клиентов: <?php echo (int)$stats['clients']; ?>');
            break;
    }
}

// Создаем графики при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    // График заказов
    const ordersCtx = document.getElementById('ordersChart').getContext('2d');
    new Chart(ordersCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_reverse(array_column($chartData, 'date'))); ?>,
            datasets: [{
                label: 'Заказы',
                data: <?php echo json_encode(array_reverse(array_column($chartData, 'orders'))); ?>,
                borderColor: '#5181b8',
                backgroundColor: 'rgba(81, 129, 184, 0.1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // График доходов
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revenueCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_reverse(array_column($chartData, 'date'))); ?>,
            datasets: [{
                label: 'Доходы',
                data: <?php echo json_encode(array_reverse(array_column($chartData, 'revenue'))); ?>,
                backgroundColor: '#4bb34b',
                borderColor: '#4bb34b',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return (value / 1000) + 'k ₽';
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php
require_once __DIR__ . '/templates/footer.php';
?>