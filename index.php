<?php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$page_title = 'Главная';
require_once __DIR__ . '/templates/header.php';
require_once __DIR__ . '/templates/sidebar.php';
?>

<div class="module-header">
            <h1 class="module-title">Главная</h1>
            <p class="module-subtitle">Рабочий стол - Обзор и управление</p>
        </div>

        <!-- КПИ БЛОК -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon modern-blue"><i class="fas fa-list"></i></div>
                <div class="kpi-label">ВСЕГО ЗАЯВОК</div>
                <div class="kpi-value" id="kpiTotal">0</div>
            </div>
            <div class="kpi-card" onclick="filterByStatus('new')" style="cursor: pointer;">
                <div class="kpi-icon modern-green"><i class="fas fa-flag"></i></div>
                <div class="kpi-label">Фильтр: НОВЫЕ</div>
                <div class="kpi-value" id="kpiNew">0</div>
            </div>
            <div class="kpi-card" onclick="filterByStatus('in_progress')" style="cursor: pointer;">
                <div class="kpi-icon modern-orange"><i class="fas fa-spinner"></i></div>
                <div class="kpi-label">Фильтр: В ПУТИ</div>
                <div class="kpi-value" id="kpiInProgress">0</div>
            </div>
            <div class="kpi-card" onclick="filterByStatus('completed')" style="cursor: pointer;">
                <div class="kpi-icon modern-green"><i class="fas fa-check"></i></div>
                <div class="kpi-label">Фильтр: ГОТОВО</div>
                <div class="kpi-value" id="kpiCompleted">0</div>
            </div>
        </div>

        <!-- ACTIONS БЛОК -->
        <div class="actions-grid">
            <button type="button" class="action-card" onclick="openModal('modal-create-application')">
                <i class="fas fa-file-alt"></i> Добавить заявку
            </button>
            <button type="button" class="action-card" onclick="openModal('modal-create-driver')">
                <i class="fas fa-user-plus"></i> Добавить водителя
            </button>
            <button type="button" class="action-card" onclick="openModal('modal-create-vehicle')">
                <i class="fas fa-car"></i> Добавить автомобиль
            </button>
            <?php if (isAdmin()): ?>
            <button type="button" class="action-card" onclick="openModal('modal-create-user')">
                <i class="fas fa-user-shield"></i> Добавить пользователя
            </button>
            <?php endif; ?>
        </div>

        <!-- ТАБЛИЦА -->
        <h3 class="table-header">Последние заявки</h3>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Номер</th>
                        <th>Дата/Время</th>
                        <th>Откуда</th>
                        <th>Куда</th>
                        <th>Заказчик</th>
                        <th>Телефон</th>
                        <th>Водитель</th>
                        <th>Авто</th>
                        <th>Сумма</th>
                        <th>Доп. услуги</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <tr><td colspan="11" style="text-align: center;">Загрузка...</td></tr>
                </tbody>
            </table>
        </div>

<?php 
require_once __DIR__ . '/templates/footer.php'; 
?>

<script>
// Глобальная переменная для выбранной даты
let currentSelectedDate = (function() {
    try {
        return localStorage.getItem('selectedDate') || new Date().toISOString().split('T')[0];
    } catch (e) {
        return new Date().toISOString().split('T')[0];
    }
})();

function loadDashboardData(dateFilter = null) {
    // Используем переданную дату, сохраненную дату или текущую дату
    const date = dateFilter || currentSelectedDate || new Date().toISOString().split('T')[0];
    currentSelectedDate = date;
    
    // Load KPI data with date filter
    fetch(`/api/kpi.php?date=${date}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.applications) {
                document.getElementById('kpiTotal').textContent = data.applications.total;
                document.getElementById('kpiNew').textContent = data.applications.new;
                document.getElementById('kpiInProgress').textContent = data.applications.in_progress;
                document.getElementById('kpiCompleted').textContent = data.applications.completed;
            }
        })
        .catch(e => console.error('Ошибка загрузки KPI:', e));
    
    // Load recent applications for table with date filter
    fetch(`/api/applications.php?list=1&limit=10&date=${date}`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            
            const tbody = document.getElementById('tableBody');
            tbody.innerHTML = '';
            
            if (!data.items || data.items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="11" style="text-align: center;">Нет данных для выбранной даты</td></tr>';
                return;
            }

            data.items.forEach(item => {
                const addServices = item.additional_services_sum || '0';
                const tr = `
                    <tr onclick="detailModals.openApplication(${item.id}, event)" style="cursor: pointer; transition: background-color 0.2s;">
                        <td><strong>${item.application_number || item.app_number || item.id}</strong></td>
                        <td>${new Date(item.trip_date).toLocaleString('ru-RU') || '-'}</td>
                        <td>${item.point_a_city || '-'}</td>
                        <td>${item.point_b_city || '-'}</td>
                        <td>${item.customer_name || '-'}</td>
                        <td>${item.customer_phone || '-'}</td>
                        <td>${item.driver_name || '-'}</td>
                        <td>${item.vehicle_name || '-'}</td>
                        <td>${item.order_amount ? parseFloat(item.order_amount).toFixed(2) + ' ₽' : '-'}</td>
                        <td>${addServices ? parseFloat(addServices).toFixed(2) + ' ₽' : '0 ₽'}</td>
                        <td><span class="badge badge-${getStatusClass(item.status)}">${translateStatus(item.status)}</span></td>
                    </tr>
                `;
                tbody.innerHTML += tr;
            });
        })
        .catch(e => console.error('Ошибка загрузки таблицы:', e));
}

// Слушаем события изменения даты в календаре
document.addEventListener('calendar:dateChanged', function(e) {
    if (e.detail && e.detail.date) {
        loadDashboardData(e.detail.date);
    }
});

document.addEventListener('DOMContentLoaded', function() {
    loadDashboardData();
    
    // Подписываемся на клики по календарю
    document.addEventListener('click', function(e) {
        const calendarDay = e.target.closest('.calendar-day');
        if (calendarDay && calendarDay.dataset.date) {
            loadDashboardData(calendarDay.dataset.date);
        }
    });
});

function getStatusClass(status) {
    const statusMap = {
        'new': 'primary',
        'accepted': 'info',
        'in_progress': 'warning',
        'completed': 'success',
        'cancelled': 'danger',
        'cancelled_penalty': 'dark'
    };
    return statusMap[status] || 'secondary';
}

function translateStatus(status) {
    const statusMap = {
        'new': 'Не обработана',
        'accepted': 'Принята',
        'in_progress': 'В процессе',
        'completed': 'Выполнена',
        'cancelled': 'Отменена',
        'cancelled_penalty': 'Отмена со штрафом'
    };
    return statusMap[status] || status;
}

let currentStatusFilter = null;

function filterByStatus(status) {
    currentStatusFilter = status;
    const tbody = document.getElementById('tableBody');
    
    fetch(`/api/applications.php?list=1&limit=100`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            
            tbody.innerHTML = '';
            
            const filtered = data.items.filter(item => item.status === status);
            
            if (filtered.length === 0) {
                tbody.innerHTML = `<tr><td colspan="11" style="text-align: center;">Нет заявок со статусом "${translateStatus(status)}"</td></tr>`;
                return;
            }

            filtered.forEach(item => {
                const addServices = item.additional_services_sum || '0';
                const tr = `
                    <tr onclick="detailModals.openApplication(${item.id}, event)" style="cursor: pointer; transition: background-color 0.2s;">
                        <td><strong>${item.application_number || item.app_number || item.id}</strong></td>
                        <td>${new Date(item.trip_date).toLocaleString('ru-RU') || '-'}</td>
                        <td>${item.point_a_city || '-'}</td>
                        <td>${item.point_b_city || '-'}</td>
                        <td>${item.customer_name || '-'}</td>
                        <td>${item.customer_phone || '-'}</td>
                        <td>${item.driver_name || '-'}</td>
                        <td>${item.vehicle_name || '-'}</td>
                        <td>${item.order_amount ? parseFloat(item.order_amount).toFixed(2) + ' ₽' : '-'}</td>
                        <td>${addServices ? parseFloat(addServices).toFixed(2) + ' ₽' : '0 ₽'}</td>
                        <td><span class="badge badge-${getStatusClass(item.status)}">${translateStatus(item.status)}</span></td>
                    </tr>
                `;
                tbody.innerHTML += tr;
            });
        });
}

// Функция для отображения деталей заявки в модальном окне
</script>
