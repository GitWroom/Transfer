<?php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$page_title = 'Заявки';
require_once __DIR__ . '/templates/header.php';
require_once __DIR__ . '/templates/sidebar.php';
?>

<div class="module-header">
            <h1 class="module-title">Заявки</h1>
            <p class="module-subtitle">Управление всеми заявками</p>
        </div>

        <!-- КПИ БЛОК -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon modern-blue"><i class="fas fa-clipboard-list"></i></div>
                <div class="kpi-label">ВСЕГО ЗАЯВОК</div>
                <div class="kpi-value" id="app-kpi-total">0</div>
            </div>
            <div class="kpi-card" onclick="filterApplicationsByStatus('new')" style="cursor: pointer;">
                <div class="kpi-icon modern-green"><i class="fas fa-flag"></i></div>
                <div class="kpi-label">НОВЫЕ</div>
                <div class="kpi-value" id="app-kpi-new">0</div>
            </div>
            <div class="kpi-card" onclick="filterApplicationsByStatus('in_progress')" style="cursor: pointer;">
                <div class="kpi-icon modern-orange"><i class="fas fa-spinner"></i></div>
                <div class="kpi-label">В ПРОЦЕССЕ</div>
                <div class="kpi-value" id="app-kpi-inprogress">0</div>
            </div>
            <div class="kpi-card" onclick="filterApplicationsByStatus('completed')" style="cursor: pointer;">
                <div class="kpi-icon modern-green"><i class="fas fa-check-circle"></i></div>
                <div class="kpi-label">ВЫПОЛНЕНО</div>
                <div class="kpi-value" id="app-kpi-completed">0</div>
            </div>
        </div>

        <!-- ACTIONS БЛОК -->
        <div class="actions-grid">
            <button type="button" class="action-card" onclick="openModal('modal-create-application')">
                <i class="fas fa-plus"></i> Создать заявку
            </button>
            <button type="button" class="action-card" onclick="window.print()">
                <i class="fas fa-print"></i> Печать
            </button>
            <button type="button" class="action-card" onclick="exportApplications()">
                <i class="fas fa-file-export"></i> Экспорт
            </button>
            <button type="button" class="action-card" onclick="toggleFilters()">
                <i class="fas fa-filter"></i> Фильтры
            </button>
        </div>

        <!-- Фильтры -->
        <div class="filter-bar" id="filter-bar" style="display: none; margin-bottom: var(--spacing-lg); padding: var(--spacing-lg); background: var(--bg-primary); border: 1px solid var(--border-color); border-radius: var(--radius-lg);">
            <div style="display: flex; gap: var(--spacing); align-items: center; flex-wrap: wrap;">
                <div class="form-group" style="margin: 0;">
                    <label style="font-weight: 600; margin-right: 10px; color: var(--text-primary);">Дата:</label>
                    <input type="date" id="filter-date" value="<?php echo date('Y-m-d'); ?>" class="form-control" style="padding: 8px; border: 1px solid var(--border-color); border-radius: var(--radius);">
                </div>
                <div class="form-group" style="margin: 0;">
                    <label style="font-weight: 600; margin-right: 10px; color: var(--text-primary);">Статус:</label>
                    <select id="filter-status" class="form-control" style="padding: 8px; border: 1px solid var(--border-color); border-radius: var(--radius);">
                        <option value="">Все</option>
                        <option value="new">Новые</option>
                        <option value="accepted">Принятые</option>
                        <option value="in_progress">В процессе</option>
                        <option value="completed">Выполненные</option>
                        <option value="cancelled">Отмененные</option>
                    </select>
                </div>
                <button onclick="loadApplications()" class="btn btn-primary" style="padding: 8px 20px;">
                    <i class="fas fa-search"></i> Применить
                </button>
                <button onclick="resetFilters()" class="btn btn-secondary" style="padding: 8px 20px;">
                    <i class="fas fa-redo"></i> Сбросить
                </button>
            </div>
        </div>

        <!-- Таблица заявок -->
        <div class="table-wrapper">
            <table class="table" id="applications-table">
                <thead>
                    <tr>
                        <th>Номер</th>
                        <th>Дата/Время</th>
                        <th>Откуда (Город)</th>
                        <th>Адрес от</th>
                        <th>Куда (Город)</th>
                        <th>Адрес до</th>
                        <th>Пассажир</th>
                        <th>Телефон</th>
                        <th>Водитель</th>
                        <th>Автомобиль</th>
                        <th>Сумма заказа</th>
                        <th>Доп. услуги</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody id="applications-table-body">
                    <tr>
                        <td colspan="14" style="text-align: center;">
                            <div class="loading-spinner"></div>
                            Загрузка данных...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

<?php
require_once __DIR__ . '/templates/footer.php';
?>

<!-- Модальное окно для просмотра/редактирования заявки -->
<div id="view-application-modal" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeViewApplicationModal()"></div>
    <div class="modal-container modal-xl">
        <div class="modal-header">
            <h2 class="modal-title">Заявка <span id="modal-application-number"></span></h2>
            <button class="modal-close" type="button" onclick="closeViewApplicationModal()" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-grid">
                <!-- Основная информация -->
                <div class="form-section">
                    <h3 class="form-section-title">Основная информация</h3>
                    
                    <div class="form-group">
                        <label>Номер заявки</label>
                        <input type="text" id="modal-app-number" class="form-control" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>Статус</label>
                        <select id="modal-status" class="form-control">
                            <option value="new">Не обработана</option>
                            <option value="accepted">Принята</option>
                            <option value="in_progress">В процессе</option>
                            <option value="completed">Выполнена</option>
                            <option value="cancelled">Отменена</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Дата и время</label>
                        <input type="datetime-local" id="modal-trip-date" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Город</label>
                        <input type="text" id="modal-city" class="form-control">
                    </div>
                </div>
                
                <!-- Заказчик -->
                <div class="form-section">
                    <h3 class="form-section-title">Заказчик</h3>
                    
                    <div class="form-group">
                        <label>ФИО</label>
                        <input type="text" id="modal-customer-name" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Телефон</label>
                        <input type="tel" id="modal-customer-phone" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Сумма заказа</label>
                        <input type="number" id="modal-order-amount" class="form-control" step="0.01">
                    </div>
                    
                    <div class="form-group">
                        <label>Доп. услуги</label>
                        <input type="number" id="modal-additional-services" class="form-control" step="0.01">
                    </div>
                </div>
                
                <!-- Маршрут -->
                <div class="form-section full-width">
                    <h3 class="form-section-title">Маршрут</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Точка А - Город</label>
                            <input type="text" id="modal-point-a-city" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Точка А - Адрес</label>
                            <input type="text" id="modal-point-a-address" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Точка Б - Город</label>
                            <input type="text" id="modal-point-b-city" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Точка Б - Адрес</label>
                            <input type="text" id="modal-point-b-address" class="form-control">
                        </div>
                    </div>
                    
                    <div id="modal-additional-routes"></div>
                </div>
                
                <!-- Пассажиры -->
                <div class="form-section full-width">
                    <h3 class="form-section-title">Пассажиры</h3>
                    <div id="modal-passengers-list"></div>
                    <button type="button" class="btn-secondary" onclick="addPassengerToApplication()">
                        <i class="fas fa-plus"></i> Добавить пассажира
                    </button>
                </div>
                
                <!-- Назначение -->
                <div class="form-section">
                    <h3 class="form-section-title">Назначение</h3>
                    
                    <div class="form-group">
                        <label>Водитель</label>
                        <select id="modal-driver-id" class="form-control">
                            <option value="">Не назначен</option>
                            <!-- Will be populated dynamically -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Автомобиль</label>
                        <select id="modal-vehicle-id" class="form-control">
                            <option value="">Не назначен</option>
                            <!-- Will be populated dynamically -->
                        </select>
                    </div>
                </div>
                
                <!-- Компании и стоимость -->
                <div class="form-section">
                    <h3 class="form-section-title">Компании и стоимость</h3>
                    
                    <div class="form-group">
                        <label>Компания заказчика</label>
                        <select id="modal-customer-company-id" class="form-control">
                            <option value="">Не указано</option>
                            <!-- Will be populated dynamically -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Стоимость для заказчика</label>
                        <input type="number" id="modal-customer-cost" class="form-control" step="0.01">
                    </div>
                    
                    <div class="form-group">
                        <label>Компания исполнителя</label>
                        <select id="modal-executor-company-id" class="form-control">
                            <option value="">Не указано</option>
                            <!-- Will be populated dynamically -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Стоимость исполнителя</label>
                        <input type="number" id="modal-executor-cost" class="form-control" step="0.01">
                    </div>
                </div>
                
                <!-- Комментарии -->
                <div class="form-section full-width">
                    <h3 class="form-section-title">Комментарии</h3>
                    
                    <div class="form-group">
                        <label>Примечание</label>
                        <textarea id="modal-notes" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Комментарий менеджера</label>
                        <textarea id="modal-manager-comment" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Внутренний комментарий</label>
                        <textarea id="modal-internal-comment" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeViewApplicationModal()">
                <i class="fas fa-times"></i> Закрыть
            </button>
            <button type="button" class="btn-danger" onclick="cancelApplication()">
                <i class="fas fa-ban"></i> Отменить заявку
            </button>
            <button type="button" class="btn-primary" onclick="saveApplicationChanges()">
                <i class="fas fa-save"></i> Сохранить изменения
            </button>
        </div>
    </div>
</div>

<script>
console.log('🔧 applications.php SCRIPT LOADED - script tag executing');

let currentApplicationId = null;
let applicationsData = [];
let driversData = [];
let vehiclesData = [];
let companiesData = [];

console.log('🔧 Global variables initialized');

// Загрузка данных при загрузке страницы
window.addEventListener('DOMContentLoaded', function() {
    console.log('🌍 DOMContentLoaded event fired');
    loadApplications();
    loadSupportData();
    updateKPICards();
});

// Обновление KPI карточек
function updateKPICards() {
    const total = applicationsData.length;
    const newCount = applicationsData.filter(app => app.status === 'new').length;
    const inProgressCount = applicationsData.filter(app => app.status === 'in_progress').length;
    const completedCount = applicationsData.filter(app => app.status === 'completed').length;
    
    document.getElementById('app-kpi-total').textContent = total;
    document.getElementById('app-kpi-new').textContent = newCount;
    document.getElementById('app-kpi-inprogress').textContent = inProgressCount;
    document.getElementById('app-kpi-completed').textContent = completedCount;
}

// Фильтрация по статусу
function filterApplicationsByStatus(status) {
    const statusSelect = document.getElementById('filter-status');
    statusSelect.value = status;
    loadApplications();
}

// Переключение видимости фильтров
function toggleFilters() {
    const filterBar = document.getElementById('filter-bar');
    if (filterBar.style.display === 'none') {
        filterBar.style.display = 'block';
    } else {
        filterBar.style.display = 'none';
    }
}

// Экспорт заявок
function exportApplications() {
    if (applicationsData.length === 0) {
        showNotification('Нет данных для экспорта', 'warning');
        return;
    }
    
    // Простой CSV экспорт
    const headers = ['Номер', 'Дата', 'Откуда', 'Куда', 'Заказчик', 'Телефон', 'Водитель', 'Сумма', 'Статус'];
    const rows = applicationsData.map(app => [
        app.app_number,
        app.trip_date,
        app.point_a_city + ' - ' + app.point_a_address,
        app.point_b_city + ' - ' + app.point_b_address,
        app.customer_name,
        app.customer_phone,
        app.driver_name || '-',
        app.order_amount,
        app.status
    ]);
    
    const csvContent = [headers, ...rows].map(row => row.join(',')).join('\n');
    const blob = new Blob(['\ufeff' + csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'applications_' + new Date().toISOString().split('T')[0] + '.csv';
    link.click();
}

// Загрузка заявок
async function loadApplications() {
    try {
        console.log('📥 loadApplications() called');
        const date = document.getElementById('filter-date').value;
        const status = document.getElementById('filter-status').value;
        
        console.log('📅 Date:', date, 'Status:', status);
        
        const params = new URLSearchParams();
        params.append('date', date);
        if (status) {
            params.append('status', status);
        }
        
        const url = `/api/applications.php?${params.toString()}`;
        console.log('🌐 Fetching:', url);
        
        const response = await fetch(url);
        const result = await response.json();
        
        console.log('✅ API Response:', result.success, 'Items:', result.items ? result.items.length : 0);
        
        if (result.success) {
            applicationsData = result.items || [];
            console.log('📊 applicationsData set to', applicationsData.length, 'items');
            renderApplicationsTable();
            updateKPICards();
        } else {
            console.error('❌ Ошибка загрузки заявок:', result.message);
            showNotification('Ошибка загрузки заявок: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('❌ Ошибка сети:', error);
        showNotification('Ошибка сети при загрузке заявок', 'error');
    }
}

// Загрузка вспомогательных данных (водители, автомобили, компании)
async function loadSupportData() {
    try {
        // Загрузка водителей
        const driversResponse = await fetch('/api/drivers.php');
        const driversResult = await driversResponse.json();
        if (driversResult.success) {
            driversData = driversResult.items || [];
        }
        
        // Загрузка автомобилей
        const vehiclesResponse = await fetch('/api/vehicles.php');
        const vehiclesResult = await vehiclesResponse.json();
        if (vehiclesResult.success) {
            vehiclesData = vehiclesResult.items || [];
        }
        
        // Загрузка компаний
        const companiesResponse = await fetch('/api/companies.php');
        const companiesResult = await companiesResponse.json();
        if (companiesResult.success) {
            companiesData = companiesResult.items || [];
        }
        
        console.log('Вспомогательные данные загружены');
    } catch (error) {
        console.error('Ошибка загрузки вспомогательных данных:', error);
    }
}

// Отображение таблицы заявок
function renderApplicationsTable() {
    const tbody = document.getElementById('applications-table-body');
    console.log('📋 BEFORE RENDER - tbody HTML:', tbody.innerHTML.substring(0, 200));
    
    tbody.innerHTML = '';
    
    console.log('🔍 renderApplicationsTable() called with', applicationsData.length, 'items');
    
    if (applicationsData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="14" style="text-align: center;">Нет данных</td></tr>';
        return;
    }
    
    applicationsData.forEach(app => {
        console.log('📝 Rendering row for app:', app.app_number, 'with', Object.keys(app).length, 'fields');
        const row = document.createElement('tr');
        row.onclick = (e) => {
            e.preventDefault();
            e.stopPropagation();
            detailModals.openApplication(app.id, e);
        };
        row.style.cursor = 'pointer';
        
        row.innerHTML = `
            <td>${app.app_number || app.application_number || '-'}</td>
            <td>${formatDateTime(app.trip_date)}</td>
            <td>${app.point_a_city || '-'}</td>
            <td>${app.point_a_address || '-'}</td>
            <td>${app.point_b_city || '-'}</td>
            <td>${app.point_b_address || '-'}</td>
            <td>${app.customer_name || '-'}</td>
            <td>${app.customer_phone || '-'}</td>
            <td>${app.driver_name || '-'}</td>
            <td>${app.vehicle_name || '-'}</td>
            <td>${app.order_amount ? app.order_amount + ' ₽' : '-'}</td>
            <td>${app.additional_services_sum ? app.additional_services_sum + ' ₽' : '-'}</td>
            <td><span class="status-badge status-${app.status}">${getStatusText(app.status)}</span></td>
            <td>
                <button class="btn-icon" onclick="event.stopPropagation(); detailModals.openApplication(${app.id}, event)">
                    <i class="fas fa-eye"></i>
                </button>
            </td>
        `;
        
        tbody.appendChild(row);
    });
    
    console.log('✅ Table rendered successfully. Total rows:', tbody.querySelectorAll('tr').length);
    
    // Проверяем сколько TD в каждой строке
    const firstRow = tbody.querySelector('tr');
    if (firstRow) {
        const tdCount = firstRow.querySelectorAll('td').length;
        console.log('🔢 First row TD count:', tdCount);
        console.log('🔢 Expected TD count: 14');
        
        // 🔴 КРИТИЧНО: Выводим РЕАЛЬНЫЙ HTML первой строки
        console.log('🔴 РЕАЛЬНЫЙ HTML ПЕРВОЙ СТРОКИ:');
        console.log(firstRow.innerHTML);
        
        // 🔴 ДИАГНОСТИКА: ДЕТАЛЬНО проверяем ПЕРВЫЙ TD
        const firstTd = firstRow.querySelector('td');
        if (firstTd) {
            const computed = window.getComputedStyle(firstTd);
            console.log('🔴 ПЕРВЫЙ TD ДЕТАЛЬНО:', {
                textContent: firstTd.textContent,
                innerHTML: firstTd.innerHTML,
                offsetWidth: firstTd.offsetWidth,
                offsetHeight: firstTd.offsetHeight,
                clientWidth: firstTd.clientWidth,
                display: computed.display,
                visibility: computed.visibility,
                width: computed.width,
                minWidth: computed.minWidth,
                maxWidth: computed.maxWidth,
                position: computed.position,
                left: computed.left,
                marginLeft: computed.marginLeft,
                paddingLeft: computed.paddingLeft,
                transform: computed.transform
            });
        }
        
        // 🔴 ПРОВЕРЯЕМ ЗАГОЛОВОК
        const thead = document.querySelector('table thead tr');
        if (thead) {
            const thCount = thead.querySelectorAll('th').length;
            console.log('🔴 ЗАГОЛОВОК: TH count:', thCount);
        }
        
    }
    
    // 🔴 ДИАГНОСТИКА КОНТЕЙНЕРА ТАБЛИЦЫ
    console.log('=== 🔴 ДИАГНОСТИКА КОНТЕЙНЕРА ТАБЛИЦЫ ===');
    const table = document.getElementById('applications-table');
    const tableWrapper = document.querySelector('.table-wrapper');
    const tableContainer = document.querySelector('.table-container');
    const tableResponsive = document.querySelector('.table-responsive');
    
    if (table) {
        const tableComputed = window.getComputedStyle(table);
        console.log('📊 TABLE CSS:', {
            display: tableComputed.display,
            width: tableComputed.width,
            maxWidth: tableComputed.maxWidth,
            overflow: tableComputed.overflow,
            overflowX: tableComputed.overflowX,
            borderCollapse: tableComputed.borderCollapse
        });
    }
    
    if (tableWrapper) {
        const wrapperComputed = window.getComputedStyle(tableWrapper);
        console.log('📦 TABLE-WRAPPER CSS:', {
            display: wrapperComputed.display,
            width: wrapperComputed.width,
            maxWidth: wrapperComputed.maxWidth,
            overflow: wrapperComputed.overflow,
            overflowX: wrapperComputed.overflowX,
            paddingLeft: wrapperComputed.paddingLeft,
            paddingRight: wrapperComputed.paddingRight,
            paddingTop: wrapperComputed.paddingTop,
            paddingBottom: wrapperComputed.paddingBottom,
            borderLeft: wrapperComputed.borderLeft,
            borderRight: wrapperComputed.borderRight,
            boxSizing: wrapperComputed.boxSizing
        });
        
        // Проверяем есть ли scrollbar
        if (tableWrapper.scrollHeight > tableWrapper.clientHeight) {
            console.log('⚠️ TABLE-WRAPPER: Вертикальный scrollbar присутствует (scrollHeight: ' + tableWrapper.scrollHeight + ', clientHeight: ' + tableWrapper.clientHeight + ')');
        }
        if (tableWrapper.scrollWidth > tableWrapper.clientWidth) {
            console.log('⚠️ TABLE-WRAPPER: Горизонтальный scrollbar присутствует (scrollWidth: ' + tableWrapper.scrollWidth + ', clientWidth: ' + tableWrapper.clientWidth + ')');
        }
    }
    
    if (tableContainer) {
        const containerComputed = window.getComputedStyle(tableContainer);
        console.log('📦 TABLE-CONTAINER CSS:', {
            display: containerComputed.display,
            width: containerComputed.width,
            maxWidth: containerComputed.maxWidth,
            overflow: containerComputed.overflow,
            overflowX: containerComputed.overflowX
        });
    }
    
    if (tableResponsive) {
        const responsiveComputed = window.getComputedStyle(tableResponsive);
        console.log('📦 TABLE-RESPONSIVE CSS:', {
            display: responsiveComputed.display,
            width: responsiveComputed.width,
            maxWidth: responsiveComputed.maxWidth,
            overflow: responsiveComputed.overflow,
            overflowX: responsiveComputed.overflowX
        });
    }
    
    // 🔴 ДИАГНОСТИКА РОДИТЕЛЬСКИХ КОНТЕЙНЕРОВ
    console.log('=== 🔴 РОДИТЕЛЬСКИЕ КОНТЕЙНЕРЫ ===');
    const mainContent = document.querySelector('.main-content');
    const moduleContent = document.querySelector('.module-content');
    const contentArea = document.querySelector('.content-area');
    
    if (mainContent) {
        const mainComputed = window.getComputedStyle(mainContent);
        console.log('📦 MAIN-CONTENT CSS:', {
            display: mainComputed.display,
            width: mainComputed.width,
            maxWidth: mainComputed.maxWidth,
            overflow: mainComputed.overflow,
            overflowX: mainComputed.overflowX
        });
        
        // 🔴 Проверяем INLINE STYLES
        console.log('📋 MAIN-CONTENT INLINE STYLE:', mainContent.getAttribute('style'));
        
        // 🔴 Проверяем все классы
        console.log('📋 MAIN-CONTENT CLASSES:', mainContent.className);
        
        // 🔴 Проверяем родителя main-layout
        const mainLayout = mainContent.parentElement;
        if (mainLayout) {
            const layoutComputed = window.getComputedStyle(mainLayout);
            console.log('📦 MAIN-LAYOUT CSS:', {
                display: layoutComputed.display,
                width: layoutComputed.width,
                gap: layoutComputed.gap,
                flexDirection: layoutComputed.flexDirection
            });
            console.log('📋 MAIN-LAYOUT INLINE STYLE:', mainLayout.getAttribute('style'));
        }
    }
    
    if (moduleContent) {
        const moduleComputed = window.getComputedStyle(moduleContent);
        console.log('📦 MODULE-CONTENT CSS:', {
            display: moduleComputed.display,
            width: moduleComputed.width,
            maxWidth: moduleComputed.maxWidth,
            overflow: moduleComputed.overflow,
            overflowX: moduleComputed.overflowX
        });
    }
    
    if (contentArea) {
        const areaComputed = window.getComputedStyle(contentArea);
        console.log('📦 CONTENT-AREA CSS:', {
            display: areaComputed.display,
            width: areaComputed.width,
            maxWidth: areaComputed.maxWidth,
            overflow: areaComputed.overflow,
            overflowX: areaComputed.overflowX
        });
    }
    
    // Проверяем родителя table-wrapper
    if (tableWrapper) {
        const parent = tableWrapper.parentElement;
        if (parent) {
            const parentComputed = window.getComputedStyle(parent);
            console.log('📦 TABLE-WRAPPER PARENT CSS:', {
                tagName: parent.tagName,
                className: parent.className,
                display: parentComputed.display,
                width: parentComputed.width,
                maxWidth: parentComputed.maxWidth,
                overflow: parentComputed.overflow,
                overflowX: parentComputed.overflowX,
                paddingLeft: parentComputed.paddingLeft,
                paddingRight: parentComputed.paddingRight,
                paddingTop: parentComputed.paddingTop,
                paddingBottom: parentComputed.paddingBottom,
                boxSizing: parentComputed.boxSizing
            });
            
            // Проверяем ДЕДУШКУ (parent's parent)
            const grandparent = parent.parentElement;
            if (grandparent) {
                const grandparentComputed = window.getComputedStyle(grandparent);
                console.log('📦 TABLE-WRAPPER GRANDPARENT CSS:', {
                    tagName: grandparent.tagName,
                    className: grandparent.className,
                    display: grandparentComputed.display,
                    width: grandparentComputed.width,
                    maxWidth: grandparentComputed.maxWidth,
                    gridTemplateColumns: grandparentComputed.gridTemplateColumns,
                    gap: grandparentComputed.gap
                });
            }
        }
    }
    
    console.log('📋 AFTER RENDER - tbody HTML:', tbody.innerHTML.substring(0, 300));
}

// Просмотр заявки
async function viewApplication(applicationId) {
    currentApplicationId = applicationId;
    
    try {
        const response = await fetch(`/api/applications.php?id=${applicationId}`);
        const result = await response.json();
        
        if (result.success) {
            const app = result.item;
            populateModalData(app);
            openViewApplicationModal();
        } else {
            showNotification('Ошибка загрузки данных заявки: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Ошибка сети:', error);
        showNotification('Ошибка сети при загрузке данных заявки', 'error');
    }
}

// Заполнение модального окна данными
function populateModalData(app) {
    document.getElementById('modal-application-number').textContent = app.app_number || app.application_number || '';
    document.getElementById('modal-app-number').value = app.app_number || app.application_number || '';
    document.getElementById('modal-status').value = app.status || 'new';
    document.getElementById('modal-trip-date').value = formatDateTimeForInput(app.trip_date);
    document.getElementById('modal-city').value = app.city || '';
    document.getElementById('modal-customer-name').value = app.customer_name || '';
    document.getElementById('modal-customer-phone').value = app.customer_phone || '';
    document.getElementById('modal-order-amount').value = app.order_amount || '';
    document.getElementById('modal-additional-services').value = app.additional_services_sum || '';
    document.getElementById('modal-point-a-city').value = app.point_a_city || '';
    document.getElementById('modal-point-a-address').value = app.point_a_address || '';
    document.getElementById('modal-point-b-city').value = app.point_b_city || '';
    document.getElementById('modal-point-b-address').value = app.point_b_address || '';
    document.getElementById('modal-notes').value = app.notes || '';
    document.getElementById('modal-manager-comment').value = app.manager_comment || '';
    document.getElementById('modal-internal-comment').value = app.internal_comment || '';
    document.getElementById('modal-customer-cost').value = app.customer_cost || '';
    document.getElementById('modal-executor-cost').value = app.executor_cost || '';
    
    // Заполнение выпадающих списков
    populateDriverSelect(app.driver_id);
    populateVehicleSelect(app.vehicle_id);
    populateCompanySelect('customer', app.customer_company_id);
    populateCompanySelect('executor', app.executor_company_id);
    
    // Отображение пассажиров
    renderPassengersList(app.passengers || []);
}

// Заполнение выпадающего списка водителей
function populateDriverSelect(selectedDriverId) {
    const select = document.getElementById('modal-driver-id');
    select.innerHTML = '<option value="">Не назначен</option>';
    
    driversData.forEach(driver => {
        const option = document.createElement('option');
        option.value = driver.id;
        option.textContent = `${driver.full_name} (${driver.phone})`;
        if (driver.id == selectedDriverId) {
            option.selected = true;
        }
        select.appendChild(option);
    });
}

// Заполнение выпадающего списка автомобилей
function populateVehicleSelect(selectedVehicleId) {
    const select = document.getElementById('modal-vehicle-id');
    select.innerHTML = '<option value="">Не назначен</option>';
    
    vehiclesData.forEach(vehicle => {
        const option = document.createElement('option');
        option.value = vehicle.id;
        option.textContent = `${vehicle.brand} ${vehicle.model} (${vehicle.license_plate})`;
        if (vehicle.id == selectedVehicleId) {
            option.selected = true;
        }
        select.appendChild(option);
    });
}

// Заполнение выпадающего списка компаний
function populateCompanySelect(type, selectedCompanyId) {
    const selectId = type === 'customer' ? 'modal-customer-company-id' : 'modal-executor-company-id';
    const select = document.getElementById(selectId);
    select.innerHTML = '<option value="">Не указано</option>';
    
    companiesData.forEach(company => {
        const option = document.createElement('option');
        option.value = company.id;
        option.textContent = company.name;
        if (company.id == selectedCompanyId) {
            option.selected = true;
        }
        select.appendChild(option);
    });
}

// Отображение списка пассажиров
function renderPassengersList(passengers) {
    const container = document.getElementById('modal-passengers-list');
    container.innerHTML = '';
    
    if (passengers.length === 0) {
        container.innerHTML = '<p>Нет пассажиров</p>';
        return;
    }
    
    passengers.forEach((passenger, index) => {
        const passengerDiv = document.createElement('div');
        passengerDiv.className = 'passenger-item';
        passengerDiv.style.marginBottom = '10px';
        passengerDiv.style.padding = '10px';
        passengerDiv.style.border = '1px solid #ddd';
        passengerDiv.style.borderRadius = '4px';
        
        passengerDiv.innerHTML = `
            <div style="display: flex; gap: 10px; align-items: center;">
                <div style="flex: 1;">
                    <strong>Пассажир ${index + 1}:</strong> ${passenger.passenger_name || 'Не указано'}
                </div>
                <div style="flex: 1;">
                    <strong>Телефон:</strong> ${passenger.passenger_phone || 'Не указано'}
                </div>
                <button onclick="removePassengerFromApplication(${index})" style="padding: 5px 10px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        
        container.appendChild(passengerDiv);
    });
}

// Добавление пассажира
function addPassengerToApplication() {
    const container = document.getElementById('modal-passengers-list');
    const passengerCount = container.children.length;
    
    const passengerDiv = document.createElement('div');
    passengerDiv.className = 'passenger-item';
    passengerDiv.style.marginBottom = '10px';
    passengerDiv.style.padding = '10px';
    passengerDiv.style.border = '1px solid #ddd';
    passengerDiv.style.borderRadius = '4px';
    
    passengerDiv.innerHTML = `
        <div style="display: flex; gap: 10px; align-items: center;">
            <div style="flex: 1;">
                <input type="text" placeholder="ФИО пассажира" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" value="">
            </div>
            <div style="flex: 1;">
                <input type="tel" placeholder="Телефон" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" value="">
            </div>
            <button onclick="removePassengerFromApplication(${passengerCount})" style="padding: 5px 10px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `;
    
    container.appendChild(passengerDiv);
}

// Удаление пассажира
function removePassengerFromApplication(index) {
    const container = document.getElementById('modal-passengers-list');
    if (container.children.length > index) {
        container.removeChild(container.children[index]);
    }
}

// Сохранение изменений
async function saveApplicationChanges() {
    if (!currentApplicationId) {
        showNotification('Нет текущей заявки для сохранения', 'error');
        return;
    }
    
    const appData = {
        id: currentApplicationId,
        status: document.getElementById('modal-status').value,
        trip_date: document.getElementById('modal-trip-date').value,
        city: document.getElementById('modal-city').value,
        customer_name: document.getElementById('modal-customer-name').value,
        customer_phone: document.getElementById('modal-customer-phone').value,
        order_amount: document.getElementById('modal-order-amount').value,
        additional_services_sum: document.getElementById('modal-additional-services').value,
        point_a_city: document.getElementById('modal-point-a-city').value,
        point_a_address: document.getElementById('modal-point-a-address').value,
        point_b_city: document.getElementById('modal-point-b-city').value,
        point_b_address: document.getElementById('modal-point-b-address').value,
        notes: document.getElementById('modal-notes').value,
        manager_comment: document.getElementById('modal-manager-comment').value,
        internal_comment: document.getElementById('modal-internal-comment').value,
        driver_id: document.getElementById('modal-driver-id').value || null,
        vehicle_id: document.getElementById('modal-vehicle-id').value || null,
        customer_company_id: document.getElementById('modal-customer-company-id').value || null,
        executor_company_id: document.getElementById('modal-executor-company-id').value || null,
        customer_cost: document.getElementById('modal-customer-cost').value,
        executor_cost: document.getElementById('modal-executor-cost').value
    };
    
    try {
        const response = await fetch('/api/applications.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(appData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Изменения успешно сохранены!', 'success');
            closeViewApplicationModal();
            loadApplications();
        } else {
            showNotification('Ошибка сохранения: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Ошибка сети:', error);
        showNotification('Ошибка сети при сохранении изменений', 'error');
    }
}

// Отмена заявки
async function cancelApplication() {
    if (!currentApplicationId) {
        showNotification('Нет текущей заявки для отмены', 'error');
        return;
    }
    
    if (!confirm('Вы уверены, что хотите отменить эту заявку?')) {
        return;
    }
    
    try {
        const response = await fetch(`/api/applications.php?id=${currentApplicationId}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Заявка успешно отменена!', 'success');
            closeViewApplicationModal();
            loadApplications();
        } else {
            showNotification('Ошибка отмены: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Ошибка сети:', error);
        showNotification('Ошибка сети при отмене заявки', 'error');
    }
}

// Открытие модального окна просмотра
function openViewApplicationModal() {
    document.getElementById('view-application-modal').style.display = 'block';
}

// Закрытие модального окна просмотра
function closeViewApplicationModal() {
    document.getElementById('view-application-modal').style.display = 'none';
}

// Открытие модального окна создания заявки
function openCreateApplicationModal() {
    window.location.href = '/edit-application.php';
}

// Сброс фильтров
function resetFilters() {
    document.getElementById('filter-date').value = '<?php echo date('Y-m-d'); ?>';
    document.getElementById('filter-status').value = '';
    loadApplications();
}

// Форматирование даты и времени
function formatDateTime(dateTimeStr) {
    if (!dateTimeStr) return '-';
    
    const date = new Date(dateTimeStr);
    return date.toLocaleString('ru-RU', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Форматирование даты и времени для input
function formatDateTimeForInput(dateTimeStr) {
    if (!dateTimeStr) return '';
    
    const date = new Date(dateTimeStr);
    return date.toISOString().slice(0, 16);
}

// Получение текста статуса
function getStatusText(status) {
    const statuses = {
        'new': 'Новая',
        'accepted': 'Принята',
        'in_progress': 'В процессе',
        'completed': 'Выполнена',
        'cancelled': 'Отменена'
    };
    
    return statuses[status] || status;
}

// Показ уведомления
function showNotification(message, type = 'info') {
    // Простое уведомление для демонстрации
    alert(message);
    console.log(`[${type.toUpperCase()}] ${message}`);
}
</script>

<style>
.status-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
}

.status-new {
    background-color: #fff3cd;
    color: #856404;
}

.status-accepted {
    background-color: #d1ecf1;
    color: #0c5460;
}

.status-in_progress {
    background-color: #fff3cd;
    color: #856404;
}

.status-completed {
    background-color: #d4edda;
    color: #155724;
}

.status-cancelled {
    background-color: #f8d7da;
    color: #721c24;
}

.loading-spinner {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid rgba(0,0,0,.1);
    border-radius: 50%;
    border-top-color: #007bff;
    animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.btn-icon {
    background: none;
    border: none;
    cursor: pointer;
    padding: 5px;
    color: #007bff;
}

.btn-icon:hover {
    color: #0056b3;
}
</style>