/**
 * Driver Portal Main Module
 * Core initialization and utilities
 */

const DriverPortal = (function() {
    'use strict';

    // State
    let currentDriver = null;
    let currentPage = 'index';
    let isLoading = false;

    // API Base URL
    const API_BASE = '/api/drivers-portal.php';

    /**
     * Initialize the driver portal
     */
    async function init() {
        // Check authentication
        if (!await checkAuth()) {
            redirectToLogin();
            return;
        }

        // Load driver data
        await loadDriverData();

        // Initialize UI components
        initTheme();
        initMobileMenu();
        initModals();

        // Load page content
        loadPage();

        // Listen for page navigation
        setupNavigation();
    }

    /**
     * Check if user is authenticated as driver
     */
    async function checkAuth() {
        try {
            const response = await fetch(`${API_BASE}/drivers/me`);
            const data = await response.json();
            return data.success;
        } catch (error) {
            console.error('Auth check failed:', error);
            return false;
        }
    }

    /**
     * Redirect to login page
     */
    function redirectToLogin() {
        window.location.href = '/login.php?redirect=' + encodeURIComponent(window.location.pathname);
    }

    /**
     * Load driver data
     */
    async function loadDriverData() {
        try {
            const response = await fetch(`${API_BASE}/drivers/me`);
            const data = await response.json();

            if (data.success) {
                currentDriver = data;
                updateDriverUI();
            }
        } catch (error) {
            console.error('Failed to load driver data:', error);
            showToast('Ошибка загрузки данных водителя', 'error');
        }
    }

    /**
     * Update UI with driver data
     */
    function updateDriverUI() {
        if (!currentDriver) return;

        // Update header elements
        const driverName = document.getElementById('driver-name');
        const driverAvatar = document.getElementById('driver-avatar');
        const driverStatus = document.getElementById('driver-status');

        if (driverName) {
            driverName.textContent = currentDriver.full_name || 'Водитель';
        }

        if (driverAvatar && currentDriver.photo) {
            driverAvatar.src = currentDriver.photo;
            driverAvatar.style.display = 'block';
        }

        if (driverStatus) {
            const statusMap = {
                'online': '🟢 На линии',
                'off_duty': '🔴 Выходной',
                'vacation': '📅 В отпуске',
                'sick_leave': '🏥 На больничном'
            };
            driverStatus.textContent = statusMap[currentDriver.driver_status] || 'Статус неизвестен';
        }
    }

    /**
     * Initialize theme
     */
    function initTheme() {
        const themeToggle = document.getElementById('theme-toggle');
        const savedTheme = localStorage.getItem('theme') || 'dark';

        document.documentElement.setAttribute('data-theme', savedTheme);

        if (themeToggle) {
            themeToggle.addEventListener('click', toggleTheme);
        }
    }

    /**
     * Toggle theme between light and dark
     */
    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
    }

    /**
     * Initialize mobile menu
     */
    function initMobileMenu() {
        const menuToggle = document.getElementById('menu-toggle');
        const sidebar = document.getElementById('driver-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');

        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', () => {
                sidebar.classList.toggle('open');
                if (backdrop) backdrop.classList.toggle('active');
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', () => {
                sidebar.classList.remove('open');
                backdrop.classList.remove('active');
            });
        }

        // Handle navigation clicks
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                const href = link.getAttribute('href');
                if (href && href.startsWith('?')) {
                    e.preventDefault();
                    const page = new URLSearchParams(href.substring(1)).get('page') || 'index';
                    navigateTo(page);
                }
            });
        });
    }

    /**
     * Initialize modals
     */
    function initModals() {
        // Close modal on backdrop click
        document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
            backdrop.addEventListener('click', (e) => {
                if (e.target === backdrop) {
                    closeModal(backdrop.id);
                }
            });
        });

        // Close modal on close button click
        document.querySelectorAll('.modal-close').forEach(btn => {
            btn.addEventListener('click', () => {
                const modal = btn.closest('.modal-backdrop');
                if (modal) {
                    closeModal(modal.id);
                }
            });
        });
    }

    /**
     * Open modal
     */
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    /**
     * Close modal
     */
    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    /**
     * Setup navigation
     */
    function setupNavigation() {
        // Handle browser back/forward
        window.addEventListener('popstate', () => {
            loadPageFromURL();
        });

        // Initial load
        loadPageFromURL();
    }

    /**
     * Load page from URL parameters
     */
    function loadPageFromURL() {
        const params = new URLSearchParams(window.location.search);
        const page = params.get('page') || 'index';
        navigateTo(page, false);
    }

    /**
     * Navigate to page
     */
    function navigateTo(page, pushState = true) {
        currentPage = page;

        if (pushState) {
            window.history.pushState({ page }, '', `?page=${page}`);
        }

        loadPage();

        // Close mobile menu if open
        const sidebar = document.getElementById('driver-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (sidebar && sidebar.classList.contains('open')) {
            sidebar.classList.remove('open');
            if (backdrop) backdrop.classList.remove('active');
        }
    }

    /**
     * Load page content
     */
    async function loadPage() {
        const contentArea = document.getElementById('page-content');
        if (!contentArea) return;

        showLoading(contentArea);

        try {
            // Update active nav link
            document.querySelectorAll('.nav-link').forEach(link => {
                const href = link.getAttribute('href');
                if (href && href.includes(`page=${currentPage}`)) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });

            // Load page content via AJAX
            const response = await fetch(`/driver-portal/${currentPage}.php`);
            if (response.ok) {
                const html = await response.text();
                contentArea.innerHTML = html;

                // Initialize page-specific JS
                initPageScripts(currentPage);
            } else {
                throw new Error('Page not found');
            }
        } catch (error) {
            console.error('Failed to load page:', error);
            contentArea.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">⚠️</div>
                    <div class="empty-state-title">Ошибка загрузки</div>
                    <div class="empty-state-message">Не удалось загрузить страницу. Попробуйте обновить.</div>
                    <button class="btn btn-primary" onclick="location.reload()">Обновить</button>
                </div>
            `;
        }
    }

    /**
     * Initialize page-specific scripts
     */
    function initPageScripts(page) {
        const scripts = {
            'index': 'DriverApplications',
            'profile': 'DriverProfile',
            'vehicle': 'DriverVehicle',
            'earnings': 'DriverEarnings',
            'notifications': 'DriverNotifications'
        };

        const scriptName = scripts[page];
        if (scriptName && typeof window[scriptName] === 'function') {
            window[scriptName].init();
        }
    }

    /**
     * Show loading state
     */
    function showLoading(container) {
        container.innerHTML = `
            <div class="loading-overlay">
                <div class="spinner"></div>
            </div>
        `;
    }

    /**
     * Show toast notification
     */
    function showToast(message, type = 'info', duration = 3000) {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'toast-container';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <span class="toast-icon">${getToastIcon(type)}</span>
            <span class="toast-message">${message}</span>
        `;

        container.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('hiding');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    /**
     * Get toast icon by type
     */
    function getToastIcon(type) {
        const icons = {
            success: '✓',
            error: '✗',
            info: 'ℹ',
            warning: '⚠'
        };
        return icons[type] || icons.info;
    }

    /**
     * Format date for display
     */
    function formatDate(dateString, format = 'short') {
        const date = new Date(dateString);
        const now = new Date();
        const diff = now - date;

        if (format === 'relative') {
            const minutes = Math.floor(diff / 60000);
            const hours = Math.floor(diff / 3600000);
            const days = Math.floor(diff / 86400000);

            if (minutes < 1) return 'только что';
            if (minutes < 60) return `${minutes} мин назад`;
            if (hours < 24) return `${hours} ч назад`;
            if (days < 7) return `${days} дн назад`;
        }

        const options = format === 'full' 
            ? { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }
            : { day: 'numeric', month: 'short', year: 'numeric' };

        return date.toLocaleDateString('ru-RU', options);
    }

    /**
     * Format currency
     */
    function formatCurrency(amount) {
        return new Intl.NumberFormat('ru-RU', {
            style: 'currency',
            currency: 'RUB'
        }).format(amount);
    }

    /**
     * Format status for display
     */
    function formatStatus(status) {
        const statusMap = {
            'new': { label: 'Новая', class: 'badge-new' },
            'assigned': { label: 'Назначена', class: 'badge-assigned' },
            'in_progress': { label: 'В процессе', class: 'badge-in_progress' },
            'completed': { label: 'Завершена', class: 'badge-completed' },
            'cancelled': { label: 'Отменена', class: 'badge-cancelled' },
            'online': { label: 'На линии', class: 'badge-online' },
            'off_duty': { label: 'Выходной', class: 'badge-off_duty' },
            'vacation': { label: 'В отпуске', class: 'badge-vacation' },
            'sick_leave': { label: 'На больничном', class: 'badge-sick_leave' },
            'active': { label: 'На ходу', class: 'badge-active' },
            'repair': { label: 'В ремонте', class: 'badge-repair' },
            'damaged': { label: 'Повреждён', class: 'badge-damaged' }
        };

        return statusMap[status] || { label: status, class: '' };
    }

    /**
     * Make API request
     */
    async function apiRequest(endpoint, options = {}) {
        const url = `${API_BASE}${endpoint}`;
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json'
            }
        };

        const response = await fetch(url, { ...defaultOptions, ...options });
        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'API request failed');
        }

        return data;
    }

    /**
     * Logout
     */
    async function logout() {
        try {
            await fetch('/api/auth.php/logout', { method: 'POST' });
        } catch (error) {
            console.error('Logout error:', error);
        }
        window.location.href = '/login.php';
    }

    // Public API
    return {
        init,
        checkAuth,
        loadDriverData,
        updateDriverUI,
        navigateTo,
        openModal,
        closeModal,
        showToast,
        showLoading,
        formatDate,
        formatCurrency,
        formatStatus,
        apiRequest,
        logout,
        get currentDriver() { return currentDriver; },
        get currentPage() { return currentPage; }
    };
})();

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    DriverPortal.init();
});
