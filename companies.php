<?php
header('Content-Type: text/html; charset=utf-8');
if (!session_id()) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();

// Логируем просмотр страницы
logAction('view_companies_page', $_SESSION['user_id']);

// Получаем статистику по компаниям
try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Получаем статистику
    $stats = [
        'total' => 0,
        'active' => 0,
        'review' => 0,
        'inactive' => 0
    ];

    // Общее количество компаний
    $stmt = $conn->query("SELECT COUNT(*) as total FROM companies WHERE is_active = 1");
    $stats['total'] = $stmt->fetchColumn();

    // Статистика по статусам (примерная)
    $stmt = $conn->prepare("SELECT COUNT(*) FROM companies WHERE status = 'active' AND is_active = 1");
    $stmt->execute();
    $stats['active'] = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM companies WHERE status = 'review' AND is_active = 1");
    $stmt->execute();
    $stats['review'] = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM companies WHERE status = 'inactive' AND is_active = 1");
    $stmt->execute();
    $stats['inactive'] = $stmt->fetchColumn();
    
} catch(Exception $e) {
    // Демо данные при ошибке БД
    $stats = [
        'total' => 12,
        'active' => 10,
        'review' => 1,
        'inactive' => 1
    ];
}

// Получаем список компаний
try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    $query = "SELECT c.*, 
                     COUNT(a.id) as applications_count,
                     SUM(CASE WHEN a.status = 'completed' THEN a.order_amount ELSE 0 END) as total_revenue
              FROM companies c 
              LEFT JOIN applications a ON c.id = a.customer_company_id
              WHERE c.is_active = 1 
              GROUP BY c.id
              ORDER BY c.created_at DESC LIMIT 50";
    $companies = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
} catch(Exception $e) {
    // Демо данные компаний
    $companies = [
        [
            'id' => 1,
            'name' => 'ООО "ТрансЛогистик"',
            'contact_person' => 'Иванов Иван Иванович',
            'phone' => '+7 (912) 345-67-89',
            'email' => 'ivanov@translogistic.ru',
            'status' => 'active',
            'applications_count' => 15,
            'total_revenue' => 450000,
            'created_at' => '2024-01-15'
        ],
        [
            'id' => 2,
            'name' => 'АО "ГрузПлюс"',
            'contact_person' => 'Петров Петр Петрович',
            'phone' => '+7 (923) 456-78-90',
            'email' => 'petrov@gruzplus.ru',
            'status' => 'active',
            'applications_count' => 8,
            'total_revenue' => 280000,
            'created_at' => '2024-02-10'
        ],
        [
            'id' => 3,
            'name' => 'ИП Сидорова А.В.',
            'contact_person' => 'Сидорова Анна Владимировна',
            'phone' => '+7 (934) 567-89-01',
            'email' => 'sidorova@email.ru',
            'status' => 'review',
            'applications_count' => 3,
            'total_revenue' => 75000,
            'created_at' => '2024-03-05'
        ]
    ];
}

$pageTitle = "Компании";
$page_title = $pageTitle;

require_once __DIR__ . '/templates/header.php';
require_once __DIR__ . '/templates/sidebar.php';
?>

<div class="module-header">
    <h1 class="module-title">Компании</h1>
    <div class="module-subtitle">Управление компаниями-клиентами и партнёрами</div>
</div>

<!-- KPI Cards -->
<div class="kpi-grid">
    <div class="kpi-card" onclick="filterCompanies('total')">
        <div class="kpi-icon modern-blue"><i class="fas fa-building"></i></div>
        <div class="kpi-label">ВСЕГО</div>
        <div class="kpi-value"><?php echo (int)$stats['total']; ?></div>
    </div>

    <div class="kpi-card" onclick="filterCompanies('active')">
        <div class="kpi-icon modern-green"><i class="fas fa-check-circle"></i></div>
        <div class="kpi-label">АКТИВНЫЕ</div>
        <div class="kpi-value"><?php echo (int)$stats['active']; ?></div>
    </div>

    <div class="kpi-card" onclick="filterCompanies('review')">
        <div class="kpi-icon modern-orange"><i class="fas fa-clock"></i></div>
        <div class="kpi-label">НА ПРОВЕРКЕ</div>
        <div class="kpi-value"><?php echo (int)$stats['review']; ?></div>
    </div>

    <div class="kpi-card" onclick="filterCompanies('inactive')">
        <div class="kpi-icon modern-blue"><i class="fas fa-ban"></i></div>
        <div class="kpi-label">НЕАКТИВНЫЕ</div>
        <div class="kpi-value"><?php echo (int)$stats['inactive']; ?></div>
    </div>
</div>

<!-- Quick Actions -->
<div class="actions-grid">
    <button class="action-card" onclick="createCompany()">
        <div class="action-icon">➕</div>
        <div class="action-label">Создать</div>
    </button>

    <button class="action-card" onclick="companyContracts()">
        <div class="action-icon">📋</div>
        <div class="action-label">Контракты</div>
    </button>

    <button class="action-card" onclick="companyReports()">
        <div class="action-icon">📊</div>
        <div class="action-label">Отчёт</div>
    </button>

    <button class="action-card" onclick="companySettings()">
        <div class="action-icon">⚙️</div>
        <div class="action-label">Параметры</div>
    </button>
</div>

<!-- Таблица компаний -->
<div class="table-container">
    <div style="padding: 16px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between;">
        <h4 style="margin: 0; font-size: 16px; font-weight: 600;">Все компании</h4>
        <div style="display: flex; gap: 8px;">
            <button class="btn btn-secondary" onclick="clearCompanyFilters()" style="font-size: 12px; padding: 6px 12px;">
                Очистить фильтры
            </button>
            <a href="?export=companies" class="btn btn-primary" style="font-size: 12px; padding: 6px 12px;">
                Экспорт
            </a>
        </div>
    </div>

    <?php if (empty($companies)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-muted);">
            <i class="fas fa-building" style="font-size: 3rem; margin-bottom: 1rem;"></i>
            <p>Компании не найдены</p>
            <button onclick="createCompany()" class="btn btn-primary" style="margin-top: 12px;">
                <i class="fas fa-plus"></i>
                Создать первую компанию
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Название</th>
                        <th>Контактное лицо</th>
                        <th>Телефон</th>
                        <th>Email</th>
                        <th>Статус</th>
                        <th>Заявок</th>
                        <th>Выручка</th>
                    </tr>
                </thead>
                <tbody id="companies-table-body"></tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
const companies = <?php echo json_encode($companies, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const tbody = document.getElementById('companies-table-body');

function toDate(value) {
    if (!value) return null;
    const dt = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(dt.getTime()) ? null : dt;
}

if (tbody && Array.isArray(companies)) {
    tbody.innerHTML = '';

    companies.forEach(company => {
        const statusClass = company.status === 'active' ? 'success' : company.status === 'review' ? 'warning' : 'danger';
        const statusText = company.status === 'active' ? 'Активна' : company.status === 'review' ? 'На проверке' : 'Неактивна';
        const revenue = company.total_revenue ? parseFloat(company.total_revenue).toFixed(2) : '0.00';

        tbody.innerHTML += `
            <tr onclick="detailModals.openCompany(${company.id}, event)" style="cursor:pointer;">
                <td><strong>${company.name || '-'}</strong></td>
                <td>${company.contact_person || '-'}</td>
                <td>${company.phone || '-'}</td>
                <td>${company.email || '-'}</td>
                <td><span class="badge badge-${statusClass}">${statusText}</span></td>
                <td>${company.applications_count || '0'}</td>
                <td>${revenue} ₽</td>
            </tr>
        `;
    });
}

function viewCompanyDetails(companyId) {
    fetch(`/api/companies.php?id=${companyId}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.item) {
                showCompanyDetailModal(data.item);
            } else {
                alert('Ошибка загрузки данных компании');
            }
        })
        .catch(err => console.error('Ошибка:', err));
}

function showCompanyDetailModal(company) {
    const existing = document.getElementById('detail-modal-company-' + company.id);
    if (existing) existing.remove();

    const modal = document.createElement('div');
    modal.id = 'detail-modal-company-' + company.id;
    modal.style.cssText = 'position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.7);display:flex;align-items:center;justify-content:center;z-index:10000;';

    const statusClass = company.status === 'active' ? 'success' : company.status === 'review' ? 'warning' : 'danger';
    const statusText = company.status === 'active' ? 'Активна' : company.status === 'review' ? 'На проверке' : 'Неактивна';
    const revenue = company.total_revenue ? parseFloat(company.total_revenue).toFixed(2) : '0.00';
    const createdAtDt = toDate(company.created_at);

    modal.innerHTML = `
        <div style="background:white;width:90%;max-width:900px;max-height:90vh;overflow-y:auto;border-radius:8px;padding:30px;box-shadow:0 4px 20px rgba(0,0,0,0.3);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;border-bottom:2px solid #f0f0f0;padding-bottom:15px;">
                <h2 style="margin:0;color:#333;font-size:24px;">${company.name || 'Компания'}</h2>
                <button onclick="document.getElementById('detail-modal-company-${company.id}').remove()" style="background:none;border:none;font-size:28px;cursor:pointer;color:#999;">×</button>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;margin-bottom:25px;">
                <div>
                    <h3 style="color:#666;font-size:14px;text-transform:uppercase;margin-bottom:15px;margin-top:0;">Основная информация</h3>
                    <p><strong>Название:</strong> ${company.name || '-'}</p>
                    <p><strong>ИНН:</strong> ${company.inn || '-'}</p>
                    <p><strong>КПП:</strong> ${company.kpp || '-'}</p>
                    <p><strong>Статус:</strong> <span class="badge badge-${statusClass}">${statusText}</span></p>
                </div>
                <div>
                    <h3 style="color:#666;font-size:14px;text-transform:uppercase;margin-bottom:15px;margin-top:0;">Контактная информация</h3>
                    <p><strong>Контактное лицо:</strong> ${company.contact_person || '-'}</p>
                    <p><strong>Телефон:</strong> ${company.phone || '-'}</p>
                    <p><strong>Email:</strong> ${company.email || '-'}</p>
                    <p><strong>Адрес:</strong> ${company.address || '-'}</p>
                </div>
            </div>

            <div style="background:#f0f8ff;padding:20px;border-radius:6px;margin-bottom:25px;border-left:4px solid #007bff;">
                <h3 style="color:#333;font-size:14px;text-transform:uppercase;margin-bottom:15px;margin-top:0;">Статистика</h3>
                <p><strong>Всего заявок:</strong> ${company.applications_count || '0'}</p>
                <p><strong>Общая выручка:</strong> <span style="font-size:18px;color:#28a745;font-weight:bold;">${revenue} ₽</span></p>
                <p><strong>Дата создания:</strong> ${createdAtDt ? createdAtDt.toLocaleDateString('ru-RU') : '-'}</p>
            </div>

            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button onclick="document.getElementById('detail-modal-company-${company.id}').remove()" style="padding:10px 20px;background:#6c757d;color:white;border:none;border-radius:4px;cursor:pointer;">Закрыть</button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);
    modal.onclick = (e) => {
        if (e.target === modal) modal.remove();
    };
}
</script>
<script>
// Функции для работы с компаниями
function createCompany() {
    window.location.href = 'companies.php?action=create';
}

function viewCompany(id) {
    window.location.href = 'companies.php?id=' + id;
}

function editCompany(id) {
    window.location.href = 'companies.php?edit=' + id;
}

function deleteCompany(id) {
    if (confirm('Вы уверены, что хотите удалить эту компанию?')) {
        window.location.href = 'companies.php?delete=' + id;
    }
}

function viewContracts(id) {
    alert('Просмотр контрактов компании ID: ' + id);
}

function companyContracts() {
    alert('Управление контрактами');
}

function companyReports() {
    window.location.href = 'analytics.php?section=companies';
}

function companySettings() {
    window.location.href = 'settings.php?section=companies';
}

function filterCompanies(status) {
    if (status === 'total') {
        window.location.href = 'companies.php';
    } else {
        window.location.href = 'companies.php?status=' + status;
    }
}

function clearCompanyFilters() {
    window.location.href = 'companies.php';
}
</script>

<?php
require_once __DIR__ . '/templates/footer.php';
?>