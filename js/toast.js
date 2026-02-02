/**
 * Toast Notifications
 * Usage: window.showToast(message, type = 'info'|'success'|'error'|'warning'|'primary', durationMs)
 */

(function () {
    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function getContainer() {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        return container;
    }

    function showToast(message, type = 'info', duration = 5000) {
        if (typeof document === 'undefined') return;
        if (!document.body) return;

        const container = getContainer();
        const toast = document.createElement('div');

        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle',
            primary: 'fas fa-bell'
        };

        const safeType = icons[type] ? type : 'info';

        toast.className = `toast toast-${safeType}`;
        toast.style.setProperty('--toast-duration', `${duration}ms`);
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="${icons[safeType]}"></i>
            </div>
            <div class="toast-content">
                <div class="toast-title">${escapeHtml(message)}</div>
            </div>
            <button class="toast-close" type="button" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        `;

        const closeBtn = toast.querySelector('.toast-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => toast.remove());
        }

        container.appendChild(toast);

        window.setTimeout(() => {
            toast.classList.add('hide');
            window.setTimeout(() => toast.remove(), 350);
        }, duration);
    }

    window.escapeHtml = window.escapeHtml || escapeHtml;
    window.showToast = showToast;
})();
