<?php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$page_title = 'Машины';
require_once __DIR__ . '/templates/header.php';
require_once __DIR__ . '/templates/sidebar.php';
?>

<div class="module-header">
            <h1 class="module-title">Машины</h1>
            <p class="module-subtitle">Управление автопарком и статусы</p>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card" data-filter="all" onclick="filterVehiclesByStatus('all')" title="Показать все машины">
                <div class="kpi-icon modern-blue"><i class="fas fa-car"></i></div>
                <div class="kpi-label">ВСЕГО</div>
                <div class="kpi-value" id="kpiTotal">0</div>
            </div>
            <div class="kpi-card" data-filter="available" onclick="filterVehiclesByStatus('available')" title="Показать только доступные">
                <div class="kpi-icon modern-green"><i class="fas fa-check-circle"></i></div>
                <div class="kpi-label">ДОСТУПНО</div>
                <div class="kpi-value" id="kpiAvailable">0</div>
            </div>
            <div class="kpi-card" data-filter="on_route" onclick="filterVehiclesByStatus('on_route')" title="Показать только в пути">
                <div class="kpi-icon modern-orange"><i class="fas fa-route"></i></div>
                <div class="kpi-label">В ПУТИ</div>
                <div class="kpi-value" id="kpiOnRoute">0</div>
            </div>
            <div class="kpi-card" data-filter="service" onclick="filterVehiclesByStatus('service')" title="Показать только в сервисе">
                <div class="kpi-icon modern-blue"><i class="fas fa-tools"></i></div>
                <div class="kpi-label">СЕРВИС</div>
                <div class="kpi-value" id="kpiService">0</div>
            </div>
        </div>

        <div class="actions-grid">
            <button type="button" class="action-card" onclick="openVehicleForm()">
                <i class="fas fa-plus"></i> Новая машина
            </button>
            <button type="button" class="action-card" onclick="alert('TODO')">
                <i class="fas fa-download"></i> Экспорт
            </button>
            <button type="button" class="action-card" onclick="alert('TODO')">
                <i class="fas fa-filter"></i> Фильтры
            </button>
            <button type="button" class="action-card" onclick="alert('TODO')">
                <i class="fas fa-search"></i> Поиск
            </button>
        </div>

        <div class="module-section">
            <div class="table-wrapper">
                <table class="table">
                <thead>
                <tr>
                    <th>Марка</th>
                    <th>Модель</th>
                    <th>Госномер</th>
                    <th>Год</th>
                    <th>Вместимость</th>
                    <th>Водитель</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <tr><td colspan="8" style="text-align: center;">Загрузка...</td></tr>
            </tbody>
            </table>
        </div>
    </div>

<?php 
require_once __DIR__ . '/templates/footer.php'; 
?>

<script>
// Текущий фильтр статуса
let currentVehicleStatusFilter = 'all';

// Фильтрация машин по статусу
function filterVehiclesByStatus(status) {
    currentVehicleStatusFilter = status;
    loadVehicles();
    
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

function loadVehicles() {
    fetch('/api/vehicles.php?list=1')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return alert('Ошибка загрузки');
            
            const tbody = document.getElementById('tableBody');
            tbody.innerHTML = '';
            
            let stats = {total: 0, available: 0, onroute: 0, service: 0};
            let allItems = data.items || [];
            
            // Подсчитываем статистику по всем данным
            allItems.forEach(item => {
                stats.total++;
                if (item.status === 'active' || item.status === 'available') stats.available++;
                else if (item.status === 'on_route') stats.onroute++;
                else if (item.status === 'service') stats.service++;
            });
            
            // Применяем фильтр
            let filteredItems = allItems;
            if (currentVehicleStatusFilter === 'available') {
                filteredItems = allItems.filter(item => item.status === 'active' || item.status === 'available');
            } else if (currentVehicleStatusFilter === 'on_route') {
                filteredItems = allItems.filter(item => item.status === 'on_route');
            } else if (currentVehicleStatusFilter === 'service') {
                filteredItems = allItems.filter(item => item.status === 'service');
            }
            
            if (filteredItems.length > 0) {
                filteredItems.forEach(item => {
                    const tr = `
                        <tr onclick="detailModals.openVehicle(${item.id}, event)" style="cursor: pointer;">
                            <td>${item.brand || item.make || '-'}</td>
                            <td>${item.model || '-'}</td>
                            <td>${item.license_plate || '-'}</td>
                            <td>${item.year || '-'}</td>
                            <td>${item.passenger_seats || item.capacity || 4}</td>
                            <td>${item.driver_name || '-'}</td>
                            <td><span class="badge">${item.status}</span></td>
                            <td onclick="event.stopPropagation();">
                                <button class="btn btn-sm btn-primary" onclick="detailModals.openVehicle(${item.id}, event)" title="Просмотр">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                    tbody.innerHTML += tr;
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align: center;">Нет машин с выбранным фильтром</td></tr>';
            }
            
            document.getElementById('kpiTotal').textContent = stats.total;
            document.getElementById('kpiAvailable').textContent = stats.available;
            document.getElementById('kpiOnRoute').textContent = stats.onroute;
            document.getElementById('kpiService').textContent = stats.service;
        })
        .catch(e => console.error('Ошибка:', e));
}

function openVehicleForm() {
    if (typeof openModal === 'function') {
        openModal('modal-create-vehicle');
    } else {
        alert('TODO: форма добавления автомобиля');
    }
}

// Открытие детальной информации о машине
function openVehicleDetails(id) {
    if (typeof openModal === 'function') {
        // Загружаем данные машины
        fetch(`/api/vehicles.php?id=${id}`)
            .then(r => r.json())
            .then(data => {
                if (data.success && data.item) {
                    openModal('vehicle', data.item);
                } else {
                    alert('Ошибка загрузки данных автомобиля');
                }
            })
            .catch(e => {
                console.error('Ошибка:', e);
                alert('Ошибка при загрузке автомобиля');
            });
    } else {
        // Резервный вариант
        window.location.href = '/edit-vehicle.php?id=' + id;
    }
}

document.addEventListener('DOMContentLoaded', loadVehicles);


</script>
