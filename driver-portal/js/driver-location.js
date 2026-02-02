/**
 * Driver Location Module
 * Handles geolocation tracking and sharing
 */

const DriverLocation = (function() {
    'use strict';

    let watchId = null;
    let lastPosition = null;
    let isTracking = false;
    const updateInterval = 30000; // 30 seconds

    /**
     * Check if geolocation is available
     */
    function isAvailable() {
        return 'geolocation' in navigator;
    }

    /**
     * Get current position
     */
    async function getCurrentPosition(options = {}) {
        if (!isAvailable()) {
            throw new Error('Geolocation is not available');
        }

        const defaultOptions = {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 60000
        };

        return await navigator.geolocation.getCurrentPosition(
            (position) => position,
            (error) => {
                throw new Error(getGeolocationErrorMessage(error.code));
            },
            { ...defaultOptions, ...options }
        );
    }

    /**
     * Get formatted location string
     */
    async function getFormattedLocation() {
        try {
            const position = await getCurrentPosition();
            const { latitude, longitude, accuracy } = position.coords;

            return {
                latitude,
                longitude,
                accuracy,
                formatted: `${latitude.toFixed(6)}, ${longitude.toFixed(6)}`,
                timestamp: position.timestamp
            };
        } catch (error) {
            console.error('Failed to get location:', error);
            return null;
        }
    }

    /**
     * Start continuous tracking
     */
    function startTracking(onUpdate, onError) {
        if (!isAvailable()) {
            if (onError) onError(new Error('Geolocation is not available'));
            return false;
        }

        if (isTracking) {
            console.log('Already tracking location');
            return true;
        }

        try {
            watchId = navigator.geolocation.watchPosition(
                (position) => {
                    lastPosition = {
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude,
                        accuracy: position.coords.accuracy,
                        speed: position.coords.speed,
                        heading: position.coords.heading,
                        timestamp: position.timestamp
                    };

                    if (onUpdate) onUpdate(lastPosition);
                },
                (error) => {
                    console.error('Geolocation watch error:', error);
                    if (onError) onError(getGeolocationErrorMessage(error.code));
                },
                {
                    enableHighAccuracy: true,
                    timeout: updateInterval,
                    maximumAge: updateInterval
                }
            );

            isTracking = true;
            console.log('Location tracking started');
            return true;
        } catch (error) {
            console.error('Failed to start tracking:', error);
            if (onError) onError(error);
            return false;
        }
    }

    /**
     * Stop continuous tracking
     */
    function stopTracking() {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
            isTracking = false;
            console.log('Location tracking stopped');
        }
    }

    /**
     * Send location to server
     */
    async function sendLocation(endpoint, locationData) {
        if (!locationData) {
            locationData = await getFormattedLocation();
        }

        if (!locationData) {
            throw new Error('Unable to get location');
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    latitude: locationData.latitude,
                    longitude: locationData.longitude,
                    accuracy: locationData.accuracy,
                    timestamp: locationData.timestamp
                })
            });

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || 'Failed to send location');
            }

            return data;
        } catch (error) {
            console.error('Failed to send location:', error);
            throw error;
        }
    }

    /**
     * Get error message for geolocation error code
     */
    function getGeolocationErrorMessage(code) {
        const messages = {
            1: 'Доступ к геолокации запрещён. Разрешите доступ в настройках браузера.',
            2: 'Позиция недоступна. Проверьте GPS и интернет-соединение.',
            3: 'Время ожидания истекло. Попробуйте ещё раз.',
            default: 'Неизвестная ошибка геолокации'
        };
        return messages[code] || messages.default;
    }

    /**
     * Check location permissions
     */
    async function checkPermission() {
        if (!isAvailable()) {
            return 'unavailable';
        }

        try {
            const permission = await navigator.permissions.query({ name: 'geolocation' });
            return permission.state; // 'granted', 'denied', or 'prompt'
        } catch (error) {
            return 'unknown';
        }
    }

    /**
     * Request location permission
     */
    async function requestPermission() {
        if (!isAvailable()) {
            return false;
        }

        try {
            const position = await getCurrentPosition();
            return position !== null;
        } catch (error) {
            return false;
        }
    }

    /**
     * Calculate distance between two points (in meters)
     */
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371000; // Earth's radius in meters
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = 
            Math.sin(dLat/2) * Math.sin(dLat/2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return R * c;
    }

    /**
     * Format distance for display
     */
    function formatDistance(meters) {
        if (meters < 1000) {
            return `${Math.round(meters)} м`;
        }
        return `${(meters / 1000).toFixed(1)} км`;
    }

    /**
     * Get last known position
     */
    function getLastPosition() {
        return lastPosition;
    }

    /**
     * Check if currently tracking
     */
    function isActive() {
        return isTracking;
    }

    // Public API
    return {
        isAvailable,
        getCurrentPosition,
        getFormattedLocation,
        startTracking,
        stopTracking,
        sendLocation,
        checkPermission,
        requestPermission,
        calculateDistance,
        formatDistance,
        getLastPosition,
        isActive,
        get isTracking() { return isTracking; }
    };
})();
