<?php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$page_title = 'Водители';
require_once __DIR__ . '/templates/header.php';
require_once __DIR__ . '/templates/sidebar.php';
?>

<div class="module-header">
            <h1 class="module-title">Водители</h1>
            <p class="module-subtitle">Управление и аналитика водителей</p>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card" data-filter="all" onclick="filterDriversByStatus('all')" title="Показать всех водителей">
                <div class="kpi-icon modern-blue"><i class="fas fa-users"></i></div>
                <div class="kpi-label">ВСЕГО</div>
                <div class="kpi-value" id="kpiTotal">0</div>
            </div>
            <div class="kpi-card" data-filter="active" onclick="filterDriversByStatus('active')" title="Показать только активных">
                <div class="kpi-icon modern-green"><i class="fas fa-check"></i></div>
                <div class="kpi-label">АКТИВНЫХ</div>
                <div class="kpi-value" id="kpiActive">0</div>
            </div>
            <div class="kpi-card" data-filter="rating" onclick="filterDriversByStatus('rating')" title="Сортировка по рейтингу">
                <div class="kpi-icon modern-orange"><i class="fas fa-star"></i></div>
                <div class="kpi-label">РЕЙТИНГ</div>
                <div class="kpi-value" id="kpiRating">0</div>
            </div>
            <div class="kpi-card" data-filter="inactive" onclick="filterDriversByStatus('inactive')" title="Показать только неактивных">
                <div class="kpi-icon modern-blue"><i class="fas fa-ban"></i></div>
                <div class="kpi-label">НЕАКТИВНЫХ</div>
                <div class="kpi-value" id="kpiInactive">0</div>
            </div>
        </div>

        <div class="actions-grid">
            <button type="button" class="action-card" onclick="openDriverForm()">
                <i class="fas fa-plus"></i> Новый водитель
            </button>
            <button type="button" class="action-card" onclick="alert('TODO')">
                <i class="fas fa-download"></i> Экспорт
            </button>
            <button type="button" class="action-card" onclick="alert('TODO')">
                <i class="fas fa-filter"></i> Фильтры
            </button>
            <button type="button" class="action-card" onclick="alert('TODO')">
                <i class="fas fa-chart-bar"></i> Статистика
            </button>
        </div>

        <div class="table-wrapper">
            <table class="table">
                <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll"></th>
                    <th>ФИО</th>
                    <th>Телефон</th>
                    <th>Email</th>
                    <th>Город</th>
                    <th>Компания</th>
                    <th>Статус</th>
                    <th>Рейтинг</th>
                    <th>Заявок</th>
                    <th>Последний выезд</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <tr><td colspan="11" style="text-align: center;">Загрузка...</td></tr>
            </tbody>
        </table>
    </div>

<!-- Модальное окно для просмотра водителя -->
<div id="view-driver-modal" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeViewDriverModal()"></div>
    <div class="modal-container modal-xl">
        <div class="modal-header">
            <h2 class="modal-title">Водитель <span id="modal-driver-name"></span></h2>
            <button class="modal-close" type="button" onclick="closeViewDriverModal()" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-grid">
                <!-- Основная информация -->
                <div class="form-section">
                    <h3 class="form-section-title">Основная информация</h3>
                    
                    <div class="form-group">
                        <label>ФИО</label>
                        <input type="text" id="modal-full-name" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Телефон</label>
                        <input type="tel" id="modal-phone" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="modal-email" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Статус</label>
                        <select id="modal-status" class="form-control">
                            <option value="active">Активен</option>
                            <option value="inactive">Неактивен</option>
                            <option value="on_leave">В отпуске</option>
                        </select>
                    </div>
                </div>
                
                <!-- Компания и местоположение -->
                <div class="form-section">
                    <h3 class="form-section-title">Компания и местоположение</h3>
                    
                    <div class="form-group">
                        <label>Компания</label>
                        <select id="modal-company-id" class="form-control">
                            <option value="">Не указано</option>
                            <!-- Will be populated dynamically -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Город</label>
                        <input type="text" id="modal-city" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Рейтинг</label>
                        <input type="number" id="modal-rating" class="form-control" step="0.1" min="1" max="5">
                    </div>
                    
                    <div class="form-group">
                        <label>Количество выполненных заявок</label>
                        <input type="number" id="modal-completed-applications" class="form-control" min="0">
                    </div>
                </div>
                
                <!-- Водительские данные -->
                <div class="form-section">
                    <h3 class="form-section-title">Водительские данные</h3>
                    
                    <div class="form-group">
                        <label>Номер лицензии</label>
                        <input type="text" id="modal-license-number" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Категории прав</label>
                        <input type="text" id="modal-license-categories" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Дата окончания прав</label>
                        <input type="date" id="modal-license-expiry-date" class="form-control">
                    </div>
                </div>
                
                <!-- Статистика -->
                <div class="form-section">
                    <h3 class="form-section-title">Статистика</h3>
                    
                    <div class="form-group">
                        <label>Последний выезд</label>
                        <input type="datetime-local" id="modal-last-trip-date" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Общая сумма доходов</label>
                        <input type="number" id="modal-total-income" class="form-control" step="0.01" min="0">
                    </div>
                </div>
                
                <!-- Комментарии -->
                <div class="form-section full-width">
                    <h3 class="form-section-title">Комментарии</h3>
                    
                    <div class="form-group">
                        <label>Комментарий</label>
                        <textarea id="modal-comments" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeViewDriverModal()">
                <i class="fas fa-times"></i> Закрыть
            </button>
            <button type="button" class="btn-primary" onclick="saveDriverChanges()">
                <i class="fas fa-save"></i> Сохранить изменения
            </button>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/templates/footer.php'; 
?>

<script>
// Текущий фильтр статуса
let currentDriverStatusFilter = 'all';

// Фильтрация водителей по статусу
function filterDriversByStatus(status) {
    currentDriverStatusFilter = status;
    loadDrivers();
    
    // Подсвечиваем активную карточку
    document.querySelectorAll('.kpi-card').forEach(card => {
        card.classList.remove('active');
    });
    // Находим и подсвечиваем нужную карточку по data-filter атрибуту
    const targetCard = document.querySelector(`.kpi-card[data-filter="${status}"]`);
    if (targetCard) {
        targetCard.classList.add('active');
    }
}

function loadDrivers() {
    fetch('/api/drivers.php?list=1')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return alert('Ошибка загрузки');
            
            const tbody = document.getElementById('tableBody');
            tbody.innerHTML = '';
            
            let stats = {total: 0, active: 0, inactive: 0, rating: 0};
            let ratingSum = 0;
            let ratingCount = 0;
            let allItems = data.items || [];
            
            // Подсчитываем статистику по всем данным
            allItems.forEach(item => {
                stats.total++;
                if (item.status === 'active') stats.active++;
                else stats.inactive++;
                
                let r = parseFloat(item.rating || 5);
                ratingSum += r;
                ratingCount++;
            });
            
            // Применяем фильтр
            let filteredItems = allItems;
            if (currentDriverStatusFilter === 'active') {
                filteredItems = allItems.filter(item => item.status === 'active');
            } else if (currentDriverStatusFilter === 'inactive') {
                filteredItems = allItems.filter(item => item.status !== 'active');
            } else if (currentDriverStatusFilter === 'rating') {
                // Сортируем по рейтингу
                filteredItems = [...allItems].sort((a, b) => {
                    return (parseFloat(b.rating || 5)) - (parseFloat(a.rating || 5));
                });
            }
            
            if (filteredItems.length > 0) {
                filteredItems.forEach(item => {
                    const statusBadge = {
                        'active': '<span class="badge badge-success">Активен</span>',
                        'inactive': '<span class="badge badge-secondary">Неактивен</span>',
                        'on_leave': '<span class="badge badge-warning">В отпуске</span>'
                    }[item.status] || '<span class="badge">' + item.status + '</span>';
                    
                    const tr = `
                        <tr onclick="detailModals.openDriver(${item.id}, event)" style="cursor: pointer;">
                            <td><input type="checkbox" value="${item.id}" onclick="event.stopPropagation();"></td>
                            <td>
                                <div><strong>${item.full_name || item.name || '-'}</strong></div>
                            </td>
                            <td>${item.phone || '-'}</td>
                            <td>${item.email || '-'}</td>
                            <td>${item.city || '-'}</td>
                            <td>${item.company_name || '-'}</td>
                            <td>${statusBadge}</td>
                            <td>${item.rating || '5.0'}</td>
                            <td>${item.completed_applications || '0'}</td>
                            <td>${item.last_trip_date || '-'}</td>
                            <td onclick="event.stopPropagation();">
                                <button class="btn btn-sm btn-primary" onclick="detailModals.openDriver(${item.id}, event)" title="Просмотр">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                    tbody.innerHTML += tr;
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="11" style="text-align: center;">Нет водителей с выбранным фильтром</td></tr>';
            }
            
            document.getElementById('kpiTotal').textContent = stats.total;
            document.getElementById('kpiActive').textContent = stats.active;
            document.getElementById('kpiInactive').textContent = stats.inactive;
            document.getElementById('kpiRating').textContent = ratingCount > 0 ? (ratingSum / ratingCount).toFixed(1) : '5.0';
        })
        .catch(e => console.error('Ошибка:', e));
}

function openDriverForm() {
    if (typeof openModal === 'function') {
        openModal('modal-create-driver');
        loadCompaniesForSelect();
    } else {
        alert('TODO: форма добавления водителя');
    }
}

function loadCompaniesForSelect() {
    fetch('/api/companies.php?list=1')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.items) {
                const select = document.querySelector('#form-create-driver select[name="company_id"]');
                if (select) {
                    select.innerHTML = '<option value="">Выберите компанию</option>';
                    data.items.forEach(company => {
                        select.innerHTML += `<option value="${company.id}">${company.name}</option>`;
                    });
                }
            }
        })
        .catch(e => console.error('Ошибка загрузки компаний:', e));
}




function editDriver(id) {
    // TODO: Реализовать редактирование
    alert('Редактирование водителя #' + id + ' будет реализовано');
}

// Открытие детальной информации о водителе
function openDriverDetails(id) {
    if (typeof openModal === 'function') {
        // Загружаем данные водителя
        fetch(`/api/drivers.php?id=${id}`)
            .then(r => r.json())
            .then(data => {
                if (data.success && data.item) {
                    openModal('driver', data.item);
                } else {
                    alert('Ошибка загрузки данных водителя');
                }
            })
            .catch(e => {
                console.error('Ошибка:', e);
                alert('Ошибка при загрузке водителя');
            });
    } else {
        // Резервный вариант
        window.location.href = '/edit-driver.php?id=' + id;
    }
}

function deleteDriver(id) {
    if (!confirm('Вы уверены, что хотите удалить этого водителя?')) return;
    
    fetch('/api/drivers.php?id=' + id, {
        method: 'DELETE'
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Водитель удален');
            loadDrivers();
        } else {
            alert('Ошибка: ' + data.message);
        }
    })
    .catch(e => {
        console.error('Ошибка:', e);
        alert('Ошибка при удалении');
    });
}

// Обработка формы создания водителя
document.addEventListener('DOMContentLoaded', function() {
    loadDrivers();
    
    const form = document.getElementById('form-create-driver');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(form);
            
            // Отправляем через FormData для поддержки файлов
            fetch('/api/drivers.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Водитель успешно добавлен!');
                    if (typeof closeModal === 'function') {
                        closeModal('modal-create-driver');
                    }
                    form.reset();
                    loadDrivers();
                } else {
                    alert('Ошибка: ' + data.message);
                }
            })
            .catch(e => {
                console.error('Ошибка:', e);
                alert('Ошибка при сохранении');
            });
        });
    }
});

// Driver view modal functions
let currentDriverId = null;
let companiesData = [];

// Load companies for select
async function loadCompaniesForDriverModal() {
    try {
        const response = await fetch('/api/companies.php?list=1');
        const result = await response.json();
        
        if (result.success) {
            companiesData = result.items || [];
        }
    } catch (error) {
        console.error('Ошибка загрузки компаний:', error);
    }
}

// Open driver details modal
async function openDriverDetails(driverId) {
    currentDriverId = driverId;
    
    try {
        const response = await fetch(`/api/drivers.php?id=${driverId}`);
        const result = await response.json();
        
        if (result.success) {
            const driver = result.item;
            populateDriverModalData(driver);
            await loadCompaniesForDriverModal();
            populateCompanySelect(driver.company_id);
            openViewDriverModal();
        } else {
            alert('Ошибка загрузки данных водителя: ' + result.message);
        }
    } catch (error) {
        console.error('Ошибка сети:', error);
        alert('Ошибка сети при загрузке данных водителя');
    }
}

// Populate driver modal data
function populateDriverModalData(driver) {
    document.getElementById('modal-driver-name').textContent = driver.full_name || driver.name || '';
    document.getElementById('modal-full-name').value = driver.full_name || driver.name || '';
    document.getElementById('modal-phone').value = driver.phone || '';
    document.getElementById('modal-email').value = driver.email || '';
    document.getElementById('modal-status').value = driver.status || 'active';
    document.getElementById('modal-city').value = driver.city || '';
    document.getElementById('modal-rating').value = driver.rating || '5.0';
    document.getElementById('modal-completed-applications').value = driver.completed_applications || '0';
    document.getElementById('modal-license-number').value = driver.license_number || '';
    document.getElementById('modal-license-categories').value = driver.license_categories || '';
    document.getElementById('modal-license-expiry-date').value = driver.license_expiry_date || '';
    document.getElementById('modal-last-trip-date').value = formatDateTimeForInput(driver.last_trip_date);
    document.getElementById('modal-total-income').value = driver.total_income || '0';
    document.getElementById('modal-comments').value = driver.comments || '';
}

// Populate company select
function populateCompanySelect(selectedCompanyId) {
    const select = document.getElementById('modal-company-id');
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

// Open view driver modal
function openViewDriverModal() {
    document.getElementById('view-driver-modal').style.display = 'block';
}

// Close view driver modal
function closeViewDriverModal() {
    document.getElementById('view-driver-modal').style.display = 'none';
}

// Save driver changes
async function saveDriverChanges() {
    if (!currentDriverId) {
        alert('Нет текущего водителя для сохранения');
        return;
    }
    
    const driverData = {
        id: currentDriverId,
        full_name: document.getElementById('modal-full-name').value,
        phone: document.getElementById('modal-phone').value,
        email: document.getElementById('modal-email').value,
        status: document.getElementById('modal-status').value,
        city: document.getElementById('modal-city').value,
        rating: document.getElementById('modal-rating').value,
        completed_applications: document.getElementById('modal-completed-applications').value,
        license_number: document.getElementById('modal-license-number').value,
        license_categories: document.getElementById('modal-license-categories').value,
        license_expiry_date: document.getElementById('modal-license-expiry-date').value,
        last_trip_date: document.getElementById('modal-last-trip-date').value,
        total_income: document.getElementById('modal-total-income').value,
        comments: document.getElementById('modal-comments').value,
        company_id: document.getElementById('modal-company-id').value || null
    };
    
    try {
        const response = await fetch('/api/drivers.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(driverData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Изменения успешно сохранены!');
            closeViewDriverModal();
            loadDrivers();
        } else {
            alert('Ошибка сохранения: ' + result.message);
        }
    } catch (error) {
        console.error('Ошибка сети:', error);
        alert('Ошибка сети при сохранении изменений');
    }
}

// Format date time for input
function formatDateTimeForInput(dateTimeStr) {
    if (!dateTimeStr) return '';
    
    const date = new Date(dateTimeStr);
    return date.toISOString().slice(0, 16);
}



</script>
