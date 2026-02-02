/**
 * Driver Vehicle Module
 * Manages vehicle information and maintenance history
 */

const DriverVehicle = (function() {
    'use strict';

    const API_BASE = '/api/drivers-portal.php';
    let driverId = null;
    let vehicle = null;
    let maintenanceRecords = [];
    let currentFilter = 'all';

    /**
     * Initialize the vehicle module
     */
    function init() {
        if (DriverPortal.currentDriver) {
            driverId = DriverPortal.currentDriver.id;
        }

        // Load vehicle data
        loadVehicle();
        loadMaintenanceHistory();

        // Setup status form handler
        setupStatusForm();
        setupMaintenanceForm();
    }

    /**
     * Load vehicle data
     */
    async function loadVehicle() {
        if (!driverId) return;

        const container = document.getElementById('vehicle-info-container');
        if (container) {
            container.innerHTML = `
                <div class="loading-overlay">
                    <div class="spinner"></div>
                </div>
            `;
        }

        try {
            const data = await DriverPortal.apiRequest(`/drivers/${driverId}/vehicle`);

            if (data.success) {
                vehicle = data.vehicle;
                if (vehicle) {
                    renderVehicleInfo();
                } else {
                    showNoVehicleMessage();
                }
            }
        } catch (error) {
            console.error('Failed to load vehicle:', error);
            showNoVehicleMessage();
        }
    }

    /**
     * Show no vehicle message
     */
    function showNoVehicleMessage() {
        const container = document.getElementById('vehicle-info-container');
        if (container) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">🚗</div>
                    <div class="empty-state-title">Автомобиль не назначен</div>
                    <div class="empty-state-message">Обратитесь к администратору для назначения автомобиля</div>
                </div>
            `;
        }
    }

    /**
     * Render vehicle info
     */
    function renderVehicleInfo() {
        if (!vehicle) return;

        const container = document.getElementById('vehicle-info-container');
        if (!container) return;

        const statusInfo = DriverPortal.formatStatus(vehicle.status);

        // Format dates
        const registrationDate = vehicle.registration_date 
            ? DriverPortal.formatDate(vehicle.registration_date, 'full') 
            : 'Не указана';
        
        const insuranceExpiry = vehicle.insurance_expiry 
            ? DriverPortal.formatDate(vehicle.insurance_expiry) 
            : 'Не указан';

        container.innerHTML = `
            <div class="vehicle-card">
                <div class="vehicle-header">
                    <div class="vehicle-image">
                        <span>🚗</span>
                    </div>
                    <div class="vehicle-title">
                        <h3>${vehicle.brand || ''} ${vehicle.model || ''}</h3>
                        <p class="vehicle-plate">${vehicle.license_plate || 'Без номера'}</p>
                        <span class="badge ${statusInfo.class}">${statusInfo.label}</span>
                    </div>
                </div>

                <div class="vehicle-details">
                    <div class="detail-grid">
                        <div class="detail-row">
                            <span class="detail-label">Год выпуска</span>
                            <span class="detail-value">${vehicle.year || '—'}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Цвет</span>
                            <span class="detail-value">${vehicle.color || '—'}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Пробег</span>
                            <span class="detail-value">${vehicle.mileage ? vehicle.mileage.toLocaleString() + ' км' : '—'}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Регистрация</span>
                            <span class="detail-value">${registrationDate}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Страховка до</span>
                            <span class="detail-value ${new Date(vehicle.insurance_expiry) < new Date() ? 'text-danger' : ''}">
                                ${insuranceExpiry}
                            </span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Пассажирских мест</span>
                            <span class="detail-value">${vehicle.passenger_seats || '—'}</span>
                        </div>
                    </div>
                </div>

                <div class="vehicle-actions">
                    <label for="vehicle-status-select" class="form-label">Изменить статус:</label>
                    <select id="vehicle-status-select" class="form-select">
                        <option value="active" ${vehicle.status === 'active' ? 'selected' : ''}>🟢 На ходу</option>
                        <option value="repair" ${vehicle.status === 'repair' ? 'selected' : ''}>🔧 В ремонте</option>
                        <option value="damaged" ${vehicle.status === 'damaged' ? 'selected' : ''}>⚠️ Повреждён</option>
                    </select>
                </div>
            </div>
        `;

        // Setup status change handler
        const statusSelect = document.getElementById('vehicle-status-select');
        if (statusSelect) {
            statusSelect.addEventListener('change', () => {
                updateVehicleStatus(statusSelect.value);
            });
        }
    }

    /**
     * Setup status form handler
     */
    function setupStatusForm() {
        // Handler is set up in renderVehicleInfo
    }

    /**
     * Update vehicle status
     */
    async function updateVehicleStatus(status) {
        if (!vehicle || !vehicle.id) return;

        try {
            const data = await DriverPortal.apiRequest(`/vehicles/${vehicle.id}/status`, {
                method: 'PUT',
                body: JSON.stringify({ status })
            });

            if (data.success) {
                vehicle.status = status;
                DriverPortal.showToast('Статус автомобиля обновлён', 'success');
            }
        } catch (error) {
            console.error('Failed to update vehicle status:', error);
            DriverPortal.showToast(error.message || 'Ошибка обновления статуса', 'error');
            // Revert selection
            renderVehicleInfo();
        }
    }

    /**
     * Load maintenance history
     */
    async function loadMaintenanceHistory() {
        if (!driverId || !vehicle) return;

        try {
            const params = new URLSearchParams({
                type: currentFilter,
                limit: 100
            });

            const data = await DriverPortal.apiRequest(`/vehicles/${vehicle.id}/maintenance?${params}`);

            if (data.success) {
                maintenanceRecords = data.maintenance || [];
                renderMaintenanceHistory();
            }
        } catch (error) {
            console.error('Failed to load maintenance history:', error);
        }
    }

    /**
     * Render maintenance history
     */
    function renderMaintenanceHistory() {
        const container = document.getElementById('maintenance-list');
        if (!container) return;

        if (maintenanceRecords.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">🔧</div>
                    <div class="empty-state-title">История пуста</div>
                    <div class="empty-state-message">Записей об обслуживании пока нет</div>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <div class="maintenance-list">
                ${maintenanceRecords.map(record => renderMaintenanceItem(record)).join('')}
            </div>
        `;
    }

    /**
     * Render single maintenance item
     */
    function renderMaintenanceItem(record) {
        const typeLabels = {
            'TO': 'Техническое обслуживание',
            'repair': 'Ремонт',
            'inspection': 'Проверка'
        };

        const typeIcons = {
            'TO': '🔧',
            'repair': '🛠️',
            'inspection': '✅'
        };

        const typeInfo = typeLabels[record.type] || record.type;
        const typeIcon = typeIcons[record.type] || '🔧';

        return `
            <div class="maintenance-item">
                <div class="maintenance-header">
                    <div>
                        <span class="maintenance-type">${typeIcon} ${typeInfo}</span>
                        ${record.notes ? `<p class="maintenance-description">${record.notes}</p>` : ''}
                    </div>
                    <span class="maintenance-date">${DriverPortal.formatDate(record.maintenance_date)}</span>
                </div>
                <div class="maintenance-info">
                    <p>${record.description || ''}</p>
                </div>
                ${record.cost ? `
                    <div class="maintenance-cost">
                        💰 ${DriverPortal.formatCurrency(record.cost)}
                    </div>
                ` : ''}
            </div>
        `;
    }

    /**
     * Setup maintenance form handler
     */
    function setupMaintenanceForm() {
        const addBtn = document.getElementById('add-maintenance-btn');
        const form = document.getElementById('maintenance-form');

        if (!addBtn || !form) return;

        addBtn.addEventListener('click', () => {
            // Reset form
            document.getElementById('maintenance-type').value = 'TO';
            document.getElementById('maintenance-description').value = '';
            document.getElementById('maintenance-cost').value = '';
            document.getElementById('maintenance-date').value = new Date().toISOString().split('T')[0];
            document.getElementById('maintenance-notes').value = '';

            DriverPortal.openModal('maintenance-modal');
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            const formData = {
                type: document.getElementById('maintenance-type').value,
                description: document.getElementById('maintenance-description').value,
                cost: parseFloat(document.getElementById('maintenance-cost').value) || 0,
                maintenance_date: document.getElementById('maintenance-date').value,
                notes: document.getElementById('maintenance-notes').value
            };

            if (!formData.description.trim()) {
                DriverPortal.showToast('Введите описание', 'warning');
                if (submitBtn) submitBtn.disabled = false;
                return;
            }

            try {
                const data = await DriverPortal.apiRequest(`/vehicles/${vehicle.id}/maintenance`, {
                    method: 'POST',
                    body: JSON.stringify(formData)
                });

                if (data.success) {
                    DriverPortal.showToast('Запись добавлена', 'success');
                    DriverPortal.closeModal('maintenance-modal');
                    loadMaintenanceHistory();
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Failed to add maintenance:', error);
                DriverPortal.showToast(error.message || 'Ошибка добавления записи', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    // Public API
    return {
        init,
        loadVehicle,
        loadMaintenanceHistory
    };
})();
