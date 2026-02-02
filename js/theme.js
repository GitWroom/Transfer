// Global theme function - must be in window scope
window.toggleTheme = function() {
    const html = document.documentElement;
    const current = html.getAttribute('data-theme') || 'light';
    const newTheme = current === 'dark' ? 'light' : 'dark';
    
    console.log('Switching theme from', current, 'to', newTheme);
    
    // 1. Update HTML attribute
    html.setAttribute('data-theme', newTheme);
    
    // 2. Save to localStorage with correct key
    localStorage.setItem('app_theme', newTheme);
    
    // 3. Update icon
    const icon = document.querySelector('.theme-icon');
    if (icon) {
        if (newTheme === 'dark') {
            icon.className = 'fas fa-sun theme-icon';
            console.log('Icon changed to SUN');
        } else {
            icon.className = 'fas fa-moon theme-icon';
            console.log('Icon changed to MOON');
        }
    } else {
        console.warn('Icon not found');
    }
    
    console.log('Theme saved:', newTheme);
    return false;
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('Initializing theme');
    const saved = localStorage.getItem('app_theme') || 'light';
    document.documentElement.setAttribute('data-theme', saved);
    
    const icon = document.querySelector('.theme-icon');
    if (icon) {
        icon.className = saved === 'dark' ? 'fas fa-sun theme-icon' : 'fas fa-moon theme-icon';
        console.log('Icon initialized to', saved === 'dark' ? 'sun' : 'moon');
    }
});

// Debug helpers
window.checkTheme = function() {
    console.log('Current attr:', document.documentElement.getAttribute('data-theme'));
    console.log('Storage:', localStorage.getItem('app_theme'));
};

window.setTheme = function(t) {
    document.documentElement.setAttribute('data-theme', t);
    localStorage.setItem('app_theme', t);
    const icon = document.querySelector('.theme-icon');
    if (icon) icon.className = t === 'dark' ? 'fas fa-sun theme-icon' : 'fas fa-moon theme-icon';
    console.log('Theme set to:', t);
};
