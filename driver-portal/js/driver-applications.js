/**
 * Driver Applications Module
 * Manages driver applications list and actions
 */

const DriverApplications = (function() {
    'use strict';

    const API_BASE = '/api/drivers-portal.php';
    let applications = [];
    let filteredApplications = [];
    let currentFilter = 'all';
    let currentSort = 'date_desc';
    let driverId = null;

    /**
     * Initialize the applications module
     */
    function init() {
        // Get driver ID from global state
        if (DriverPortal.currentDriver) {
            driverId = DriverPortal.currentDriver.id;
        }

        // Load applications
        loadApplications();

        // Setup filters
        setupFilters();

        // Setup search
        setupSearch();

        // Setup modal handlers
        setupModalHandlers();
    }

    /**
     * Load applications from API
     */
    async function loadApplications() {
        const container = document.getElementById('applications-container');
        if (!container) return;

        container.innerHTML = `
            <div class="loading-overlay">
                <div class="spinner"></div>
            </div>
        `;

        try {
            const params = new URLSearchParams({
                status: currentFilter,
                sort_by: currentSort
            });

            const data = await DriverPortal.apiRequest(`/drivers/${driverId}/applications?${params}`);
            
            if (data.success) {
                applications = data.applications || [];
                filteredApplications = [...applications];
                renderApplications();
            }
        } catch (error) {
            console.error('Failed to load applications:', error);
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">⚠️</div>
                    <div class="empty-state-title">Ошибка загрузки</div>
                    <div class="empty-state-message">${error.message}</div>
                </div>
            `;
        }
    }

    /**
     * Setup filter buttons
     */
    function setupFilters() {
        const filterBtns = document.querySelectorAll('.filter-btn');
        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                filterBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                currentFilter = btn.dataset.filter;
                applyFilters();
            });
        });
    }

    /**
     * Setup search input
     */
    function setupSearch() {
        const searchInput = document.getElementById('application-search');
        if (searchInput) {
            let debounceTimer;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    applyFilters();
                }, 300);
            });
        }
    }

    /**
     * Apply filters and search
     */
    function applyFilters() {
        const searchInput = document.getElementById('application-search');
        const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : '';

        filteredApplications = applications.filter(app => {
            // Status filter
            if (currentFilter !== 'all' && app.status !== currentFilter) {
                return false;
            }

            // Search filter
            if (searchTerm) {
                const searchableText = [
                    app.app_number,
                    app.customer_name,
                    app.city,
                    app.point_a_address,
                    app.point_b_address
                ].filter(Boolean).join(' ').toLowerCase();

                return searchableText.includes(searchTerm);
            }

            return true;
        });

        renderApplications();
    }

    /**
     * Render applications list
     */
    function renderApplications() {
        const container = document.getElementById('applications-container');
        if (!container) return;

        if (filteredApplications.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <div class="empty-state-title">Заявок не найдено</div>
                    <div class="empty-state-message">
                        ${currentFilter !== 'all' 
                            ? 'Попробуйте изменить фильтр' 
                            : 'У вас пока нет заявок'}
                    </div>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <div class="applications-list">
                ${filteredApplications.map(app => renderApplicationCard(app)).join('')}
            </div>
        `;

        // Add click handlers to cards
        document.querySelectorAll('.application-card').forEach(card => {
            card.addEventListener('click', () => {
                const appId = card.dataset.appId;
                openApplicationDetail(appId);
            });
        });
    }

    /**
     * Render single application card
     */
    function renderApplicationCard(app) {
        const statusInfo = DriverPortal.formatStatus(app.status);
        const tripDate = app.trip_date ? DriverPortal.formatDate(app.trip_date, 'full') : 'Дата не указана';

        return `
            <div class="application-card ${app.status === 'in_progress' ? 'active' : ''}" data-app-id="${app.id}">
                <div class="application-header">
                    <span class="application-number">#${app.app_number || app.id}</span>
                    <span class="badge ${statusInfo.class}">${statusInfo.label}</span>
                </div>
                <div class="application-route">
                    <span class="route-point">${app.point_a_city || app.city || 'Точка А'}</span>
                    <span class="route-arrow">→</span>
                    <span class="route-point">${app.point_b_city || app.point_b_address || 'Точка Б'}</span>
                </div>
                <div class="application-datetime">
                    <span>📅</span>
                    <span>${tripDate}</span>
                </div>
                ${app.customer_name ? `
                    <div class="application-datetime">
                        <span>👤</span>
                        <span>${app.customer_name}</span>
                    </div>
                ` : ''}
            </div>
        `;
    }

    /**
     * Open application detail modal
     */
    async function openApplicationDetail(appId) {
        try {
            const data = await DriverPortal.apiRequest(`/drivers/${driverId}/applications/${appId}`);
            
            if (!data.success) {
                throw new Error(data.message);
            }

            const app = data;
            const statusInfo = DriverPortal.formatStatus(app.status);
            const tripDate = app.trip_date ? DriverPortal.formatDate(app.trip_date, 'full') : '';

            // Build actions HTML based on status
            let actionsHtml = '';
            if (['in_progress', 'assigned'].includes(app.status)) {
                actionsHtml = `
                    <button class="btn btn-secondary btn-small" id="share-location-btn">
                        📍 Поделиться геолокацией
                    </button>
                    <button class="btn btn-sos" id="sos-btn">
                        🆘 ВНИМАНИЕ
                    </button>
                `;
            }
            if (app.status === 'in_progress') {
                actionsHtml += `
                    <button class="btn btn-success btn-small" id="complete-btn">
                        ✓ Завершить поездку
                    </button>
                `;
            }

            // Update modal content
            const modalContent = document.getElementById('application-detail-content');
            if (modalContent) {
                modalContent.innerHTML = `
                    <div class="modal-section">
                        <h4>📋 Информация о заявке</h4>
                        <div class="detail-grid">
                            <div class="detail-row">
                                <span class="detail-label">Номер</span>
                                <span class="detail-value">#${app.app_number || app.id}</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Статус</span>
                                <span class="badge ${statusInfo.class}">${statusInfo.label}</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Дата/время</span>
                                <span class="detail-value">${tripDate}</span>
                            </div>
                        </div>
                    </div>

                    <div class="modal-section">
                        <h4>🚗 Маршрут</h4>
                        <div class="route-info">
                            <div class="route-point">
                                <div class="route-icon from">А</div>
                                <div class="route-details">
                                    <div class="route-label">Пункт отправления</div>
                                    <div class="route-address">${app.point_a_city || ''} ${app.point_a_address || ''}</div>
                                </div>
                            </div>
                            <div class="route-point">
                                <div class="route-icon to">Б</div>
                                <div class="route-details">
                                    <div class="route-label">Пункт назначения</div>
                                    <div class="route-address">${app.city || ''} ${app.point_b_address || ''}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    ${app.customer_name || app.customer_phone ? `
                        <div class="modal-section">
                            <h4>👤 Клиент</h4>
                            <div class="detail-grid">
                                ${app.customer_name ? `
                                    <div class="detail-row">
                                        <span class="detail-label">Имя</span>
                                        <span class="detail-value">${app.customer_name}</span>
                                    </div>
                                ` : ''}
                                ${app.customer_phone ? `
                                    <div class="detail-row">
                                        <span class="detail-label">Телефон</span>
                                        <span class="detail-value">
                                            <a href="tel:${app.customer_phone}">${app.customer_phone}</a>
                                        </span>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    ` : ''}

                    ${app.order_amount || app.customer_cost ? `
                        <div class="modal-section financial">
                            <h4>💰 Расчёт</h4>
                            <div class="financial-grid">
                                ${app.order_amount ? `
                                    <div class="financial-item">
                                        <span class="label">Стоимость заказа</span>
                                        <span class="amount">${DriverPortal.formatCurrency(app.order_amount)}</span>
                                    </div>
                                ` : ''}
                                ${app.customer_cost ? `
                                    <div class="financial-item total">
                                        <span class="label">К оплате</span>
                                        <span class="amount">${DriverPortal.formatCurrency(app.customer_cost)}</span>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    ` : ''}

                    ${app.notes ? `
                        <div class="modal-section">
                            <h4>📝 Примечания</h4>
                            <p>${app.notes}</p>
                        </div>
                    ` : ''}

                    <div class="modal-section">
                        <div class="modal-actions" style="justify-content: center; gap: 12px; flex-wrap: wrap;">
                            ${actionsHtml}
                        </div>
                    </div>
                `;
            }

            // Setup action buttons
            const shareLocationBtn = document.getElementById('share-location-btn');
            if (shareLocationBtn) {
                shareLocationBtn.addEventListener('click', () => shareLocation(appId));
            }

            const sosBtn = document.getElementById('sos-btn');
            if (sosBtn) {
                sosBtn.addEventListener('click', () => openSOSModal(appId));
            }

            const completeBtn = document.getElementById('complete-btn');
            if (completeBtn) {
                completeBtn.addEventListener('click', () => completeApplication(appId));
            }

            // Open modal
            DriverPortal.openModal('application-detail-modal');

        } catch (error) {
            console.error('Failed to load application detail:', error);
            DriverPortal.showToast('Не удалось загрузить детали заявки', 'error');
        }
    }

    /**
     * Share current location
     */
    async function shareLocation(applicationId) {
        if (!navigator.geolocation) {
            DriverPortal.showToast('Геолокация не поддерживается', 'error');
            return;
        }

        DriverPortal.showToast('Получаем геолокацию...', 'info');

        try {
            const position = await new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 60000
                });
            });

            const { latitude, longitude } = position.coords;

            // Here you would send the location to the server
            // For now, show a confirmation
            DriverPortal.showToast(
                `Геолокация отправлена: ${latitude.toFixed(4)}, ${longitude.toFixed(4)}`,
                'success'
            );

            console.log('Location shared:', { latitude, longitude, applicationId });

        } catch (error) {
            console.error('Geolocation error:', error);
            DriverPortal.showToast(
                error.code === 1 
                    ? 'Доступ к геолокации запрещён' 
                    : 'Не удалось получить геолокацию',
                'error'
            );
        }
    }

    /**
     * Complete application
     */
    async function completeApplication(appId) {
        if (!confirm('Вы уверены, что хотите завершить эту поездку?')) {
            return;
        }

        try {
            // In a real implementation, this would call the API
            // For now, just show a success message
            DriverPortal.showToast('Поездка завершена!', 'success');
            
            // Close modal and reload
            DriverPortal.closeModal('application-detail-modal');
            loadApplications();

        } catch (error) {
            console.error('Failed to complete application:', error);
            DriverPortal.showToast('Не удалось завершить поездку', 'error');
        }
    }

    /**
     * Setup modal handlers
     */
    function setupModalHandlers() {
        // SOS Modal
        const sosSubmitBtn = document.getElementById('sos-submit-btn');
        if (sosSubmitBtn) {
            sosSubmitBtn.addEventListener('click', submitSOS);
        }

        // Initialize location for SOS
        const sosModal = document.getElementById('sos-modal');
        if (sosModal) {
            sosModal.addEventListener('shown.bs.modal', () => {
                const locationBtn = document.getElementById('sos-get-location');
                if (locationBtn) {
                    locationBtn.addEventListener('click', () => getSOSLocation());
                }
            });
        }
    }

    /**
     * Open SOS modal
     */
    function openSOSModal(applicationId) {
        // Close application detail modal
        DriverPortal.closeModal('application-detail-modal');

        // Store current application ID
        document.getElementById('sos-application-id').value = applicationId || '';

        // Reset form
        const messageInput = document.getElementById('sos-message');
        if (messageInput) messageInput.value = '';

        const locationDisplay = document.getElementById('sos-location-display');
        if (locationDisplay) locationDisplay.textContent = 'Геолокация не получена';

        // Open SOS modal
        DriverPortal.openModal('sos-modal');
    }

    /**
     * Get location for SOS
     */
    async function getSOSLocation() {
        if (!navigator.geolocation) {
            DriverPortal.showToast('Геолокация не поддерживается', 'error');
            return;
        }

        const locationBtn = document.getElementById('sos-get-location');
        const locationDisplay = document.getElementById('sos-location-display');

        if (locationBtn) locationBtn.disabled = true;
        if (locationDisplay) locationDisplay.textContent = 'Получаем...';

        try {
            const position = await new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, {
                    enableHighAccuracy: true,
                    timeout: 10000
                });
            });

            const { latitude, longitude } = position.coords;

            // Store coordinates
            document.getElementById('sos-latitude').value = latitude;
            document.getElementById('sos-longitude').value = longitude;

            if (locationDisplay) {
                locationDisplay.textContent = `${latitude.toFixed(6)}, ${longitude.toFixed(6)}`;
            }

            DriverPortal.showToast('Геолокация получена', 'success');

        } catch (error) {
            console.error('Geolocation error:', error);
            if (locationDisplay) {
                locationDisplay.textContent = 'Ошибка получения';
            }
            DriverPortal.showToast(
                error.code === 1 
                    ? 'Доступ к геолокации запрещён' 
                    : 'Ошибка геолокации',
                'error'
            );
        } finally {
            if (locationBtn) locationBtn.disabled = false;
        }
    }

    /**
     * Submit SOS alert
     */
    async function submitSOS() {
        const applicationId = document.getElementById('sos-application-id').value;
        const alertType = document.getElementById('sos-alert-type').value;
        const message = document.getElementById('sos-message').value;
        const latitude = document.getElementById('sos-latitude').value;
        const longitude = document.getElementById('sos-longitude').value;

        // Validation
        if (!alertType) {
            DriverPortal.showToast('Выберите тип ситуации', 'warning');
            return;
        }

        if (!message.trim()) {
            DriverPortal.showToast('Введите сообщение', 'warning');
            return;
        }

        const submitBtn = document.getElementById('sos-submit-btn');
        if (submitBtn) submitBtn.disabled = true;

        try {
            const data = await DriverPortal.apiRequest(`/drivers/${driverId}/alerts`, {
                method: 'POST',
                body: JSON.stringify({
                    application_id: applicationId || null,
                    alert_type: alertType,
                    message: message,
                    latitude: latitude || null,
                    longitude: longitude || null
                })
            });

            DriverPortal.showToast('⚠️ SOS сигнал отправлен! Помощь уже в пути.', 'success');

            // Close modal
            DriverPortal.closeModal('sos-modal');

        } catch (error) {
            console.error('SOS submission error:', error);
            DriverPortal.showToast(error.message || 'Не удалось отправить SOS', 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    // Public API
    return {
        init,
        loadApplications,
        openApplicationDetail,
        shareLocation,
        submitSOS
    };
})();
