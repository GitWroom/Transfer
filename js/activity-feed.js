/**
 * Activity Feed - История действий в правом сайдбаре
 */

class ActivityFeed {
    constructor() {
        this.activities = [];
        this.maxActivities = 20;
        this.init();
    }

    init() {
        // Загружаем сохраненные активности
        this.loadActivities();
        
        // Отображаем активности
        this.render();

        // Сразу подтягиваем актуальную историю
        this.fetchNewActivities();
        
        // Автообновление каждые 30 секунд
        setInterval(() => this.fetchNewActivities(), 30000);
    }

    loadActivities() {
        const saved = localStorage.getItem('activityFeed');
        if (saved) {
            try {
                this.activities = JSON.parse(saved);
            } catch (e) {
                this.activities = [];
            }
        }
    }

    saveActivities() {
        localStorage.setItem('activityFeed', JSON.stringify(this.activities));
    }

    addActivity(text, user = 'Система', type = 'info') {
        const activity = {
            id: Date.now(),
            text: text,
            user: user,
            type: type,
            timestamp: new Date().toISOString(),
            time: this.formatTime(new Date())
        };

        this.activities.unshift(activity);
        
        // Ограничиваем количество
        if (this.activities.length > this.maxActivities) {
            this.activities = this.activities.slice(0, this.maxActivities);
        }

        this.saveActivities();
        this.render();
    }

    async fetchNewActivities() {
        try {
            const response = await fetch('/api/activities.php?recent=1&limit=20');
            if (response.ok) {
                const data = await response.json();
                if (data.success && data.activities) {
                    this.activities = data.activities.map((a) => ({
                        id: a.id,
                        text: a.description || `${a.action} ${a.entity_type}`,
                        user: a.user_name,
                        type: a.entity_type || 'info',
                        timestamp: a.time,
                        time: a.time_ago
                    }));
                    this.saveActivities();
                    this.render();
                }
            }
        } catch (e) {
            console.log('Не удалось загрузить активности:', e);
        }
    }

    formatTime(date) {
        const now = new Date();
        const diff = Math.floor((now - date) / 1000);

        if (diff < 60) return 'Только что';
        if (diff < 3600) return `${Math.floor(diff / 60)} мин назад`;
        if (diff < 86400) return `${Math.floor(diff / 3600)} ч назад`;
        
        return date.toLocaleDateString('ru-RU', {
            day: '2-digit',
            month: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    getActivityIcon(type) {
        const icons = {
            info: 'fa-info-circle',
            success: 'fa-check-circle',
            warning: 'fa-exclamation-triangle',
            error: 'fa-times-circle',
            user: 'fa-user',
            users: 'fa-user',
            company: 'fa-building',
            companies: 'fa-building',
            application: 'fa-clipboard-list',
            applications: 'fa-clipboard-list',
            driver: 'fa-id-card',
            drivers: 'fa-id-card',
            vehicle: 'fa-car',
            vehicles: 'fa-car',
            payment: 'fa-credit-card'
        };
        return icons[type] || 'fa-circle';
    }

    render() {
        const container = document.querySelector('.activity-history');
        if (!container) return;

        if (this.activities.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 20px; color: var(--text-muted);">
                    <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 10px;"></i>
                    <p>Нет активности</p>
                </div>
            `;
            return;
        }

        container.innerHTML = this.activities.map(activity => `
            <div class="activity-item">
                <div class="activity-icon">
                    <i class="fas ${this.getActivityIcon(activity.type)}"></i>
                </div>
                <div class="activity-content">
                    <div class="activity-text">${this.escapeHtml(activity.text)}</div>
                    <div class="activity-meta">
                        ${this.escapeHtml(activity.user)} • ${activity.time}
                    </div>
                </div>
            </div>
        `).join('');
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    clear() {
        this.activities = [];
        this.saveActivities();
        this.render();
    }
}

// Функции для использования в других скриптах
function addActivity(text, user, type) {
    if (window.activityFeed) {
        window.activityFeed.addActivity(text, user, type);
    }
}

function toggleRightSidebar() {
    const sidebar = document.getElementById('rightSidebar');
    if (sidebar) {
        sidebar.classList.toggle('collapsed');
    }
}

function toggleMobileSidebar() {
    const sidebar = document.getElementById('leftSidebar');
    const overlay = document.querySelector('.mobile-overlay');

    if (!sidebar || !overlay) return;

    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
}

function closeMobileSidebar() {
    const sidebar = document.getElementById('leftSidebar');
    const overlay = document.querySelector('.mobile-overlay');

    if (sidebar) sidebar.classList.remove('active');
    if (overlay) overlay.classList.remove('active');
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    window.activityFeed = new ActivityFeed();
    
    // Load notifications from API
    loadNotifications();
    
    // Auto-refresh notifications every 60 seconds
    setInterval(loadNotifications, 60000);
});

// Load notifications from API
async function loadNotifications() {
    try {
        const response = await fetch('/api/notifications.php');
        if (!response.ok) return;
        
        const data = await response.json();
        if (!data.success || !data.notifications) return;
        
        const container = document.getElementById('notificationsList');
        if (!container) return;
        
        const notifications = data.notifications.slice(0, 10); // Show only last 10
        
        if (notifications.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 20px; color: var(--text-muted);">
                    <i class="fas fa-bell-slash" style="font-size: 2rem; margin-bottom: 10px;"></i>
                    <p>Нет уведомлений</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = notifications.map(n => `
            <div class="notification-item ${n.is_read ? '' : 'unread'}">
                <div class="notification-content">
                    <div class="notification-text">${n.message}</div>
                    <div class="notification-time">${n.time_ago || n.created_at}</div>
                </div>
                ${!n.is_read ? `
                    <button class="btn btn-sm btn-outline-success mark-read" 
                            onclick="markNotificationAsRead(${n.id}, this)" 
                            aria-label="Отметить прочитанным">
                        <i class="fas fa-check"></i>
                    </button>
                ` : ''}
            </div>
        `).join('');
    } catch (e) {
        console.error('Failed to load notifications:', e);
    }
}

// Mark notification as read
async function markNotificationAsRead(notificationId, button) {
    try {
        const response = await fetch('/api/notifications.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'markRead', id: notificationId})
        });
        
        if (response.ok) {
            const notification = button.closest('.notification-item');
            if (notification) {
                notification.classList.remove('unread');
                button.remove();
            }
        }
    } catch (e) {
        console.error('Failed to mark notification as read:', e);
    }
}

// Экспорт для модульных систем
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ActivityFeed;
}
