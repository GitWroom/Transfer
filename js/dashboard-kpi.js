/**
 * Dashboard KPI Filters Handler
 * Handles KPI card clicks and filtering logic
 */

(function() {
    'use strict';

    // Initialize on DOM load
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize calendar if calendar.js is loaded
        if (typeof initCalendar === 'function') {
            initCalendar();
        }
        
        // Handle KPI filter persistence
        const savedFilter = sessionStorage.getItem('kpiFilter');
        if (savedFilter) {
            highlightActiveKpiCard(savedFilter);
        }
        
        // Add hover effects to KPI cards
        initializeKpiCardEffects();
    });

    /**
     * Apply KPI filter and navigate to applications
     * @param {string} filter - The KPI filter to apply
     */
    window.applyKpiFilter = function(filter) {
        // Clear previous filters
        clearAllKpiFilters();
        
        if (filter && filter !== 'clear') {
            // Highlight active card
            highlightActiveKpiCard(filter);
            
            // Store in sessionStorage
            sessionStorage.setItem('kpiFilter', filter);
            
            // Show loading notification
            showNotification('Применение фильтра: ' + getFilterDisplayName(filter), 'info');
            
            // Navigate to applications with filter
            setTimeout(() => {
                const url = new URL(window.location.origin + '/applications.php');
                url.searchParams.set('kpi_filter', filter);
                window.location.href = url.toString();
            }, 300);
        } else {
            // Clear filter
            sessionStorage.removeItem('kpiFilter');
            showNotification('Фильтр сброшен', 'info');
        }
    };

    /**
     * Highlight the active KPI card
     * @param {string} filter - The filter name
     */
    function highlightActiveKpiCard(filter) {
        // Remove active class from all cards
        document.querySelectorAll('.kpi-card').forEach(card => {
            card.classList.remove('active');
        });
        
        // Add active class to matching card
        const activeCard = document.querySelector(`[data-filter="${filter}"]`);
        if (activeCard) {
            activeCard.classList.add('active');
        }
    }

    /**
     * Clear all KPI filter highlights
     */
    function clearAllKpiFilters() {
        document.querySelectorAll('.kpi-card').forEach(card => {
            card.classList.remove('active');
        });
    }

    /**
     * Get display name for filter
     * @param {string} filter - The filter key
     * @returns {string} Display name
     */
    function getFilterDisplayName(filter) {
        const filterNames = {
            'total': 'Все заявки',
            'new': 'Новые заявки',
            'active_drivers': 'Активные водители',
            'available_vehicles': 'Доступные авто'
        };
        return filterNames[filter] || filter;
    }

    /**
     * Initialize hover effects for KPI cards
     */
    function initializeKpiCardEffects() {
        const kpiCards = document.querySelectorAll('.kpi-card');
        
        kpiCards.forEach(card => {
            // Hover effect
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-4px)';
                this.style.boxShadow = '0 10px 20px rgba(0,0,0,0.1)';
            });
            
            card.addEventListener('mouseleave', function() {
                if (!this.classList.contains('active')) {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '';
                }
            });
            
            // Click animation
            card.addEventListener('click', function() {
                // Add ripple effect
                const ripple = document.createElement('div');
                ripple.style.cssText = `
                    position: absolute;
                    border-radius: 50%;
                    background: rgba(var(--primary-color-rgb), 0.3);
                    transform: scale(0);
                    animation: ripple 0.6s linear;
                    pointer-events: none;
                `;
                
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = '50%';
                ripple.style.top = '50%';
                ripple.style.marginLeft = -(size/2) + 'px';
                ripple.style.marginTop = -(size/2) + 'px';
                
                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);
                
                setTimeout(() => ripple.remove(), 600);
            });
        });
    }

    /**
     * Show notification
     * @param {string} message - The message
     * @param {string} type - Notification type (success, error, info, warning)
     */
    function showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type} position-fixed`;
        notification.style.cssText = `
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 250px;
            padding: 1rem;
            border-radius: var(--radius);
            color: white;
            background: var(--${type === 'success' ? 'success-color' : 
                                     type === 'error' ? 'danger-color' : 
                                     type === 'warning' ? 'warning-color' : 'info-color'});
            box-shadow: var(--shadow-lg);
            animation: slideInRight 0.3s ease;
        `;
        
        notification.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-${getNotificationIcon(type)} me-2"></i>
                <div>${message}</div>
                <button type="button" class="btn-close btn-close-white ms-auto" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);
    }

    /**
     * Get notification icon
     * @param {string} type - Notification type
     * @returns {string} Icon class
     */
    function getNotificationIcon(type) {
        const icons = {
            'success': 'check-circle',
            'error': 'exclamation-circle',
            'warning': 'exclamation-triangle',
            'info': 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    // Add CSS animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
    
})();