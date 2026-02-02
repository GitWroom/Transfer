<?php
/**
 * Страница трекинга водителей
 */
header('Content-Type: text/html; charset=utf-8');

if (!session_id()) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin(); // Требуем авторизацию

$pageTitle = "Трекинг";
$page_title = $pageTitle; // Для header.php

// Получаем статистику по трекингу
try {
    $database = Database::getInstance();
    $conn = $database->getConnection();
    
    // Статистика трекинга
    $stats = [
        'active_drivers' => 0,
        'on_trips' => 0,
        'available' => 0,
        'total_trips' => 0
    ];

    // Активные водители
    $stmt = $conn->query("SELECT COUNT(*) FROM drivers WHERE status = 'online' AND is_active = 1");
    $stats['active_drivers'] = (int)$stmt->fetchColumn();

    // Водители в поездке
    $stmt = $conn->query("SELECT COUNT(*) FROM drivers WHERE status = 'on_trip' AND is_active = 1");
    $stats['on_trips'] = (int)$stmt->fetchColumn();

    // Доступные водители
    $stmt = $conn->query("SELECT COUNT(*) FROM drivers WHERE status = 'available' AND is_active = 1");
    $stats['available'] = (int)$stmt->fetchColumn();

    // Общее количество поездок сегодня
    $stmt = $conn->query("SELECT COUNT(*) FROM applications WHERE DATE(trip_date) = CURDATE()");
    $stats['total_trips'] = (int)$stmt->fetchColumn();
    
} catch(Exception $e) {
    // Демо данные
    $stats = [
        'active_drivers' => 12,
        'on_trips' => 8,
        'available' => 15,
        'total_trips' => 24
    ];
}

require_once __DIR__ . '/templates/header.php';
require_once __DIR__ . '/templates/sidebar.php';
?>

<style>
    .tracking-container {
        height: 600px;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: var(--shadow-md);
    }

    .tracking-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-hover) 100%);
        color: var(--text-inverse);
        padding: 20px;
        border-radius: 10px 10px 0 0;
    }

    .driver-marker {
        background: var(--bg-primary);
        border: 2px solid var(--primary-color);
        border-radius: 50%;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: var(--primary-color);
        box-shadow: var(--shadow-sm);
    }

    .driver-info-card {
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        box-shadow: var(--shadow);
        margin-bottom: 15px;
        overflow: hidden;
    }

    .driver-status {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .status-online { background: rgba(75, 179, 75, 0.15); color: var(--success-color); }
    .status-offline { background: rgba(223, 63, 64, 0.15); color: var(--danger-color); }
    .status-on-route { background: rgba(255, 149, 0, 0.15); color: var(--warning-color); }

    .last-update {
        font-size: 0.8rem;
        color: var(--text-muted);
    }

    .map-container {
        position: relative;
        height: 500px;
        border-radius: 10px;
        overflow: hidden;
    }

    .drivers-list {
        max-height: 500px;
        overflow-y: auto;
        padding: 16px;
    }

    /* Tracking Control Buttons */
    .tracking-control-btn:hover {
        background: var(--hover-bg) !important;
        border-color: var(--primary-color) !important;
        color: var(--primary-color) !important;
        transform: translateY(-1px);
        box-shadow: var(--shadow-sm);
    }
    
    .tracking-control-btn:active {
        transform: translateY(0);
    }

    .driver-item {
        padding: 15px;
        border-bottom: 1px solid var(--border-color);
        cursor: pointer;
        transition: background-color 0.2s;
    }

    .driver-item:hover {
        background-color: var(--hover-bg);
    }

    .driver-item.active {
        background-color: rgba(var(--primary-rgb), 0.12);
        border-left: 4px solid var(--primary-color);
    }
</style>


    <!-- MODULE HEADER -->
    <div class="module-header">
        <h1 class="module-title">Трекинг</h1>
        <p class="module-subtitle">Отслеживание местоположения водителей в реальном времени</p>
    </div>

    <!-- KPI GRID -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-icon modern-blue"><i class="fas fa-users"></i></div>
            <div class="kpi-label">АКТИВНЫХ</div>
            <div class="kpi-value"><?php echo $stats['active_drivers']; ?></div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon modern-green"><i class="fas fa-route"></i></div>
            <div class="kpi-label">НА ПОЕЗДКАХ</div>
            <div class="kpi-value"><?php echo $stats['on_trips']; ?></div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon modern-orange"><i class="fas fa-circle"></i></div>
            <div class="kpi-label">ДОСТУПНЫ</div>
            <div class="kpi-value"><?php echo $stats['available']; ?></div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon modern-purple"><i class="fas fa-map-marker-alt"></i></div>
            <div class="kpi-label">ПОЕЗДОК СЕГОДНЯ</div>
            <div class="kpi-value"><?php echo $stats['total_trips']; ?></div>
        </div>
    </div>

    <!-- QUICK ACTIONS -->
    <div class="actions-grid">
        <div class="action-card" onclick="refreshTracking()">
            <div class="action-icon"><i class="fas fa-sync-alt"></i></div>
            <div class="action-label">Обновить</div>
        </div>

        <div class="action-card" onclick="showLiveMap()">
            <div class="action-icon"><i class="fas fa-map"></i></div>
            <div class="action-label">Живая карта</div>
        </div>

        <div class="action-card" onclick="trackingSettings()">
            <div class="action-icon"><i class="fas fa-cog"></i></div>
            <div class="action-label">Настройки</div>
        </div>
    </div>

    <!-- MAP CONTROL BUTTONS (Single Row) -->
    <div class="tracking-controls" style="display: flex; gap: 12px; margin-top: 16px; margin-bottom: 16px; height: 10mm;">
        <button class="tracking-control-btn" onclick="focusOnAll()" style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 8px; background: var(--bg-primary); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0 16px; cursor: pointer; transition: var(--transition-fast); font-size: 14px; font-weight: 500; color: var(--text-primary);">
            <i class="fas fa-users"></i>
            <span>Все водители</span>
        </button>
        
        <button class="tracking-control-btn" onclick="toggleHeatmap()" style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 8px; background: var(--bg-primary); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0 16px; cursor: pointer; transition: var(--transition-fast); font-size: 14px; font-weight: 500; color: var(--text-primary);">
            <i class="fas fa-fire"></i>
            <span>Тепловая карта</span>
        </button>
        
        <button class="tracking-control-btn" onclick="exportTracking()" style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 8px; background: var(--bg-primary); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0 16px; cursor: pointer; transition: var(--transition-fast); font-size: 14px; font-weight: 500; color: var(--text-primary);">
            <i class="fas fa-download"></i>
            <span>Экспорт</span>
        </button>
    </div>

    <!-- Map and Drivers List -->
    <div class="table-container">
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px;">
            <!-- Карта -->
            <div>
                <div style="padding: 16px; border-bottom: 1px solid var(--border-color);">
                    <h4 style="margin: 0; font-size: 16px; font-weight: 600;">
                        <i class="fas fa-map"></i> Карта местоположения
                    </h4>
                </div>
                <div id="map" class="map-container"></div>
            </div>

            <!-- Список водителей -->
            <div style="border-left: 1px solid var(--border-color);">
                <div style="padding: 16px; border-bottom: 1px solid var(--border-color);">
                    <h4 style="margin: 0; font-size: 16px; font-weight: 600;">
                        <i class="fas fa-users"></i> Водители (<span id="drivers-count"><?php echo $stats['active_drivers'] + $stats['available']; ?></span>)
                    </h4>
                </div>
                <div id="drivers-list" class="drivers-list">
                    <!-- Водители будут загружены динамически -->
                </div>
            </div>
        </div>
    </div>

<!-- JAVASCRIPT -->
<script>
// Инициализация карты Яндекс.Метро
let map;
let driversData = [];

function initMap() {
    // Проверяем, доступна ли API Яндекс.Метро
    if (typeof ymaps !== 'undefined') {
        map = new ymaps.Map("map", {
            center: [55.751244, 37.618423], // Москва
            zoom: 10,
            controls: ['zoomControl', 'typeSelector', 'fullscreenControl']
        });

        // Загружаем данные водителей
        loadDriversData();
    } else {
        console.warn('Yandex Maps API не загружена');
        document.getElementById('map').innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; background: var(--bg-secondary); color: var(--text-muted);">Карта временно недоступна</div>';
    }
}

function loadDriversData() {
    // Имитация загрузки данных водителей
    // В реальном приложении здесь будет AJAX запрос
    driversData = [
        { id: 1, name: 'Иванов И.И.', lat: 55.7558, lng: 37.6176, status: 'available', car: 'Mercedes Sprinter' },
        { id: 2, name: 'Петров П.П.', lat: 55.7600, lng: 37.6200, status: 'on_trip', car: 'Ford Transit' },
        { id: 3, name: 'Сидоров С.С.', lat: 55.7500, lng: 37.6100, status: 'available', car: 'Volkswagen Crafter' }
    ];

    updateDriversList();
    updateMapMarkers();
}

function updateDriversList() {
    const driversList = document.getElementById('drivers-list');
    if (!driversList) return;

    driversList.innerHTML = driversData.map(driver => `
        <div class="driver-item" onclick="focusOnDriver(${driver.id})">
            <div style="display: flex; justify-content: between; align-items: center;">
                <div>
                    <div style="font-weight: 600;">${driver.name}</div>
                    <div style="font-size: 12px; color: var(--text-muted);">${driver.car}</div>
                </div>
                <span class="driver-status status-${driver.status}">
                    ${driver.status === 'available' ? 'Доступен' : 'В поездке'}
                </span>
            </div>
        </div>
    `).join('');
}

function updateMapMarkers() {
    if (!map || !driversData.length) return;

    driversData.forEach(driver => {
        const marker = new ymaps.Placemark([driver.lat, driver.lng], {
            balloonContentHeader: driver.name,
            balloonContentBody: `Автомобиль: ${driver.car}<br>Статус: ${driver.status === 'available' ? 'Доступен' : 'В поездке'}`,
            balloonContentFooter: `<a href="#" onclick="contactDriver(${driver.id})">Связаться</a>`
        }, {
            preset: 'islands#blueAutoIcon',
            iconColor: driver.status === 'available' ? '#4bb34b' : '#ff9500'
        });

        map.geoObjects.add(marker);
    });
}

function refreshTracking() {
    loadDriversData();
    console.log('Обновление данных трекинга...');
}

function showLiveMap() {
    if (map) {
        map.setCenter([55.751244, 37.618423], 10);
    }
}

function focusOnDriver(driverId) {
    const driver = driversData.find(d => d.id === driverId);
    if (driver && map) {
        map.setCenter([driver.lat, driver.lng], 15);
    }
}

function exportTracking() {
    alert('Экспорт данных трекинга в разработке');
}

function trackingSettings() {
    alert('Настройки трекинга в разработке');
}

function focusOnAll() {
    if (map) {
        map.setCenter([55.751244, 37.618423], 10);
    }
}

function toggleHeatmap() {
    alert('Тепловая карта в разработке');
}

function contactDriver(driverId) {
    alert(`Связь с водителем ID: ${driverId}`);
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    // Yandex Maps API already loaded in footer.php
    if (typeof ymaps !== 'undefined') {
        initMap();
    } else {
        console.warn('Yandex Maps API not loaded');
        document.getElementById('map').innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; background: var(--bg-secondary); color: var(--text-muted);">Карта временно недоступна</div>';
    }

    // Автообновление каждые 30 секунд
    setInterval(refreshTracking, 30000);
});
</script>

<?php
require_once __DIR__ . '/templates/footer.php';
?>
