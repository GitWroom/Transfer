/**
 * Driver SOS Module
 * Handles SOS alerts and emergency situations
 */

const DriverSOS = (function() {
    'use strict';

    const API_BASE = '/api/drivers-portal.php';
    let driverId = null;

    /**
     * Initialize the SOS module
     */
    function init() {
        if (DriverPortal.currentDriver) {
            driverId = DriverPortal.currentDriver.id;
        }

        // Setup quick SOS button
        setupQuickSOS();

        // Setup SOS modal handlers
        setupModalHandlers();
    }

    /**
     * Setup quick SOS button
     */
    function setupQuickSOS() {
        const quickSOSBtn = document.getElementById('quick-sos-btn');
        if (quickSOSBtn) {
            quickSOSBtn.addEventListener('click', () => {
                openQuickSOS();
            });

            // Add long press support for mobile
            let pressTimer;
            let isLongPress = false;

            const startPress = (e) => {
                if (e.type === 'touchstart') e.preventDefault();
                isLongPress = false;
                pressTimer = setTimeout(() => {
                    isLongPress = true;
                    openQuickSOS();
                }, 1000); // 1 second long press
            };

            const endPress = (e) => {
                clearTimeout(pressTimer);
                if (!isLongPress && e.type === 'touchend') {
                    // Short press - show normal SOS modal
                    openSOSModal();
                }
            };

            quickSOSBtn.addEventListener('mousedown', startPress);
            quickSOSBtn.addEventListener('touchstart', startPress, { passive: false });
            quickSOSBtn.addEventListener('mouseup', endPress);
            quickSOSBtn.addEventListener('touchend', endPress);
            quickSOSBtn.addEventListener('mouseleave', () => clearTimeout(pressTimer));
        }
    }

    /**
     * Open quick SOS (emergency)
     */
    function openQuickSOS() {
        if (!confirm('⚠️ Вы хотите отправить экстренный сигнал SOS?')) {
            return;
        }

        // Open SOS modal with default values
        openSOSModal(null, true);
    }

    /**
     * Open SOS modal with optional pre-selected values
     */
    function openSOSModal(applicationId = null, forceEmergency = false) {
        // Reset form
        const messageInput = document.getElementById('sos-message');
        const typeSelect = document.getElementById('sos-alert-type');
        const locationDisplay = document.getElementById('sos-location-display');

        if (messageInput) messageInput.value = '';
        if (typeSelect) typeSelect.value = forceEmergency ? 'accident' : '';
        if (locationDisplay) locationDisplay.textContent = 'Геолокация не получена';

        // Clear stored coordinates
        document.getElementById('sos-latitude').value = '';
        document.getElementById('sos-longitude').value = '';
        document.getElementById('sos-application-id').value = applicationId || '';

        // Open modal
        DriverPortal.openModal('sos-modal');

        // If force emergency, show confirmation message
        if (forceEmergency) {
            DriverPortal.showToast('Выберите тип ситуации и опишите её', 'info');
        }
    }

    /**
     * Setup modal handlers
     */
    function setupModalHandlers() {
        const submitBtn = document.getElementById('sos-submit-btn');
        const locationBtn = document.getElementById('sos-get-location');

        if (submitBtn) {
            submitBtn.addEventListener('click', submitSOS);
        }

        if (locationBtn) {
            locationBtn.addEventListener('click', () => {
                getLocationAndUpdate();
            });
        }
    }

    /**
     * Get location and update display
     */
    async function getLocationAndUpdate() {
        const locationBtn = document.getElementById('sos-get-location');
        const locationDisplay = document.getElementById('sos-location-display');

        if (locationBtn) locationBtn.disabled = true;
        if (locationDisplay) locationDisplay.textContent = 'Получаем геолокацию...';

        try {
            const location = await DriverLocation.getFormattedLocation();

            if (location) {
                // Store coordinates
                document.getElementById('sos-latitude').value = location.latitude;
                document.getElementById('sos-longitude').value = location.longitude;

                // Update display
                if (locationDisplay) {
                    locationDisplay.textContent = `${location.formatted} (точность: ±${Math.round(location.accuracy)} м)`;
                }

                DriverPortal.showToast('Геолокация получена', 'success');
            } else {
                throw new Error('Unable to get location');
            }
        } catch (error) {
            console.error('Geolocation error:', error);
            if (locationDisplay) {
                locationDisplay.textContent = 'Ошибка получения';
            }
            DriverPortal.showToast(error.message || 'Ошибка геолокации', 'error');
        } finally {
            if (locationBtn) locationBtn.disabled = false;
        }
    }

    /**
     * Submit SOS alert
     */
    async function submitSOS() {
        if (!driverId) {
            DriverPortal.showToast('Ошибка авторизации', 'error');
            return;
        }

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
            DriverPortal.showToast('Введите описание ситуации', 'warning');
            return;
        }

        const submitBtn = document.getElementById('sos-submit-btn');
        if (submitBtn) submitBtn.disabled = true;

        try {
            const data = await DriverPortal.apiRequest(`/drivers/${driverId}/alerts`, {
                method: 'POST',
                body: JSON.stringify({
                    application_id: applicationId ? parseInt(applicationId) : null,
                    alert_type: alertType,
                    message: message,
                    latitude: latitude ? parseFloat(latitude) : null,
                    longitude: longitude ? parseFloat(longitude) : null
                })
            });

            if (data.success) {
                // Show success message
                DriverPortal.showToast('⚠️ SOS сигнал отправлен! Помощь уже в пути.', 'success');

                // Close modal
                DriverPortal.closeModal('sos-modal');

                // Log the alert
                console.log('SOS Alert sent:', {
                    alert_id: data.alert_id,
                    type: alertType,
                    message: message,
                    location: { latitude, longitude }
                });
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('SOS submission error:', error);
            DriverPortal.showToast(error.message || 'Не удалось отправить SOS', 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    /**
     * Show SOS confirmation dialog
     */
    function confirmSOS() {
        return confirm('⚠️ Вы уверены, что хотите отправить SOS сигнал?\n\nЭтот сигнал будет немедленно отправлен диспетчеру.');
    }

    /**
     * Get alert type label
     */
    function getAlertTypeLabel(type) {
        const labels = {
            'accident': '🚗 ДТП',
            'mechanical_issue': '🔧 Техническая неисправность',
            'evacuation': '🚓 Эвакуация',
            'other': '⚠️ Другое'
        };
        return labels[type] || type;
    }

    /**
     * Send silent alert (for emergencies)
     */
    async function sendSilentAlert(alertType, message) {
        if (!driverId) return false;

        try {
            const data = await DriverPortal.apiRequest(`/drivers/${driverId}/alerts`, {
                method: 'POST',
                body: JSON.stringify({
                    alert_type: alertType,
                    message: message,
                    silent: true
                })
            });

            return data.success;
        } catch (error) {
            console.error('Silent alert error:', error);
            return false;
        }
    }

    // Public API
    return {
        init,
        openSOSModal,
        submitSOS,
        confirmSOS,
        sendSilentAlert,
        getAlertTypeLabel
    };
})();
