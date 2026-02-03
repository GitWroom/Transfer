/**
 * Driver Portal - Theme Integration
 * Synchronizes with main CRM theme system
 */

(function() {
    'use strict';

    class DriverPortalTheme {
        constructor() {
            this.currentTheme = this.getTheme();
            this.init();
        }

        init() {
            // Apply saved theme on page load
            this.applyTheme(this.currentTheme);
            
            // Listen for theme changes
            const themeToggle = document.getElementById('theme-toggle');
            if (themeToggle) {
                themeToggle.addEventListener('click', () => this.toggleTheme());
            }
            
            // Sync with main CRM theme changes
            document.addEventListener('themeChanged', (e) => {
                this.currentTheme = e.detail.theme;
                this.applyTheme(this.currentTheme);
            });
            
            // Watch for system theme changes
            if (window.matchMedia) {
                window.matchMedia('(prefers-color-scheme: dark)').addListener((e) => {
                    if (!localStorage.getItem('theme')) {
                        this.applyTheme(e.matches ? 'dark' : 'light');
                    }
                });
            }
        }

        getTheme() {
            // 1. Check localStorage
            const saved = localStorage.getItem('theme');
            if (saved) return saved;
            
            // 2. Check cookie (main CRM compatibility)
            const cookie = this.getCookie('theme');
            if (cookie) return cookie;
            
            // 3. Check system preference
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                return 'dark';
            }
            
            // 4. Default to light
            return 'light';
        }

        toggleTheme() {
            this.currentTheme = this.currentTheme === 'dark' ? 'light' : 'dark';
            this.applyTheme(this.currentTheme);
            this.saveTheme(this.currentTheme);
            
            // Dispatch event for other components
            window.dispatchEvent(new CustomEvent('themeToggled', {
                detail: { theme: this.currentTheme }
            }));
        }

        applyTheme(theme) {
            const html = document.documentElement;
            const body = document.body;
            
            // Remove both classes first
            html.classList.remove('light-mode', 'dark-mode');
            body.classList.remove('light-mode', 'dark-mode');
            
            // Add current theme class
            const themeClass = theme === 'dark' ? 'dark-mode' : 'light-mode';
            html.classList.add(themeClass);
            body.classList.add(themeClass);
            
            // Set data attribute for CSS selectors
            html.setAttribute('data-theme', theme);
            
            // Update toggle button icon
            const themeToggle = document.getElementById('theme-toggle');
            if (themeToggle) {
                const icon = themeToggle.querySelector('i');
                if (icon) {
                    icon.classList.remove('fa-sun', 'fa-moon');
                    icon.classList.add(theme === 'dark' ? 'fa-sun' : 'fa-moon');
                }
            }
            
            // Save to localStorage
            localStorage.setItem('theme', theme);
            
            // Save to cookie for server-side access
            this.setCookie('theme', theme, 365);
        }

        saveTheme(theme) {
            localStorage.setItem('theme', theme);
            this.setCookie('theme', theme, 365);
        }

        getCookie(name) {
            const nameEQ = name + '=';
            const cookies = document.cookie.split(';');
            for (let i = 0; i < cookies.length; i++) {
                let cookie = cookies[i].trim();
                if (cookie.indexOf(nameEQ) === 0) {
                    return cookie.substring(nameEQ.length);
                }
            }
            return null;
        }

        setCookie(name, value, days) {
            const date = new Date();
            date.setTime(date.getTime() + days * 24 * 60 * 60 * 1000);
            const expires = 'expires=' + date.toUTCString();
            document.cookie = name + '=' + value + ';' + expires + ';path=/';
        }
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            window.driverPortalTheme = new DriverPortalTheme();
        });
    } else {
        window.driverPortalTheme = new DriverPortalTheme();
    }

    // Export for manual control
    window.DriverPortalTheme = DriverPortalTheme;
})();
