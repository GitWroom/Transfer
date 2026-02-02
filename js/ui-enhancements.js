/**
 * UI Enhancements for TRANSFER CRM
 * Toast notifications, focus management, skeleton loaders, and animation utilities
 */

// Toast Notification System
class ToastManager {
    constructor() {
        this.container = null;
        this.createContainer();
        this.setupGlobalErrorHandling();
    }

    createContainer() {
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        this.container.style.cssText = `
            position: fixed;
            top: calc(70px + 1rem);
            right: 1rem;
            z-index: 1060;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            pointer-events: none;
            max-width: 400px;
        `;
        document.body.appendChild(this.container);
    }

    show(message, type = 'info', duration = 5000) {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.style.cssText = `
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.25rem;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 0.75rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            border-left-width: 4px;
            animation: slideIn 0.3s ease-out;
            pointer-events: all;
        `;
        
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle'
        };
        
        toast.innerHTML = `
            <div style="flex-shrink: 0; width: 1.75rem; height: 1.75rem; display: flex; align-items: center; justify-content: center;">
                <i class="${icons[type]||'fas fa-info-circle'}" style="color: var(--${type==='error'?'danger':type}-color); font-size: 1.25rem;"></i>
            </div>
            <div style="flex: 1;">
                <div style="font-size: 0.875rem; font-weight: 500; color: var(--text-primary); line-height: 1.3;">${this.escapeHtml(message)}</div>
            </div>
            <button onclick="this.parentElement.remove()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; padding: 0; width: 1.75rem; height: 1.75rem; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        this.container.appendChild(toast);
        
        // Auto-hide after duration
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease-in';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    setupGlobalErrorHandling() {
        window.addEventListener('error', (event) => {
            this.show(event.message || 'An error occurred', 'error', 8000);
        });
        
        window.addEventListener('unhandledrejection', (event) => {
            this.show('Promise rejected: ' + (event.reason?.message || 'Unknown error'), 'error', 8000);
        });
    }
}

// Focus Management System
class FocusManager {
    static trapFocus(element) {
        const focusableElements = element.querySelectorAll(
            'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
        );
        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];

        element.addEventListener('keydown', (e) => {
            if (e.key !== 'Tab') return;

            if (e.shiftKey) {
                if (document.activeElement === firstElement) {
                    lastElement.focus();
                    e.preventDefault();
                }
            } else {
                if (document.activeElement === lastElement) {
                    firstElement.focus();
                    e.preventDefault();
                }
            }
        });

        firstElement?.focus();
    }

    static releaseFocus() {
        document.activeElement?.blur();
    }
}

// Skeleton Loading System
function createSkeleton(type = 'text', count = 1) {
    const skeletons = [];
    for (let i = 0; i < count; i++) {
        const skeleton = document.createElement('div');
        skeleton.className = 'skeleton';
        skeleton.style.cssText = `
            background: linear-gradient(90deg, var(--bg-tertiary) 25%, var(--bg-secondary) 50%, var(--bg-tertiary) 75%);
            background-size: 200% 100%;
            animation: skeleton-loading 1.5s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        `;
        
        switch(type) {
            case 'card':
                skeleton.style.cssText += 'border-radius: 0.75rem; min-height: 4rem; margin-bottom: 0.75rem;';
                break;
            case 'circle':
                skeleton.style.cssText += 'border-radius: 50%; aspect-ratio: 1; width: 3rem; height: 3rem;';
                break;
            case 'banner':
                skeleton.style.cssText += 'height: 2.5rem; border-radius: 0.5rem; margin-bottom: 1rem;';
                break;
            default: // text
                skeleton.style.cssText += 'height: 1rem; border-radius: 0.25rem; margin-bottom: 0.5rem; width: 100%;';
        }
        skeletons.push(skeleton);
    }
    return skeletons;
}

// Add CSS animations if not present
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {\n        from { transform: translateX(100%) scale(0.9); opacity: 0; }\n        to { transform: translateX(0) scale(1); opacity: 1; }\n    }\n    @keyframes slideOut {\n        from { transform: translateX(0) scale(1); opacity: 1; }\n        to { transform: translateX(100%) scale(0.9); opacity: 0; }\n    }\n    @keyframes skeleton-loading {\n        0% { background-position: 200% 0; }\n        100% { background-position: -200% 0; }\n    }\n`;
document.head.appendChild(style);

// Initialize global toast manager
window.toast = new ToastManager();

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { ToastManager, FocusManager, createSkeleton };
}

// Russian translations for common messages
window.LANG = {
    ru: {
        error: 'Ошибка',
        success: 'Успешно',
        warning: 'Предупреждение',
        info: 'Информация',
        loading: 'Загрузка...',
        saving: 'Сохранение...',
        deleting: 'Удаление...',
        confirm: 'Подтвердите действие',
        yes: 'Да',
        no: 'Нет',
        cancel: 'Отмена'
    }
};

// Auto-initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    // Add Russian language support validation messages
    document.querySelectorAll('input[required], select[required]').forEach(input => {
        input.setCustomValidity('Это поле обязательно для заполнения');
    });
});

// Enhanced error display function
function showLoadingState(element, text = 'Загрузка...') {
    const originalContent = element.innerHTML;
    element.innerHTML = `<div class="spinner"></div><span style="margin-left: 0.75rem;">${text}</span>`;
    element.disabled = true;
    return () => {
        element.innerHTML = originalContent;
        element.disabled = false;
    };
}