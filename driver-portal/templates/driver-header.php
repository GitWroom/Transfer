<?php
/**
 * Driver Portal - Header Template
 * Unified with main CRM header design
 */

// Get driver data from session
$driverName = $_SESSION['full_name'] ?? 'Водитель';
$driverId = $_SESSION['driver_id'] ?? 0;
$driverPhoto = $_SESSION['driver_photo'] ?? '';
?>

<header class="driver-header" id="driver-header">
    <div class="header-left">
        <!-- Menu Toggle Button -->
        <button class="menu-toggle" id="menu-toggle" aria-label="Меню навигации">
            <i class="fas fa-bars"></i>
        </button>
        
        <!-- Logo -->
        <div class="header-logo">
            <i class="fas fa-truck"></i>
            <span class="hide-mobile">CRM ProfTransfer</span>
        </div>
    </div>

    <div class="header-center">
        <!-- Quick SOS Button -->
        <button class="btn btn-danger btn-sm quick-sos-btn" id="quick-sos-btn" title="Экстренный вызов - долгое нажатие">
            <i class="fas fa-exclamation-triangle"></i>
            <span class="hide-mobile">SOS</span>
        </button>
    </div>

    <div class="header-right">
        <!-- Notifications -->
        <a href="?page=notifications" class="header-icon-btn" title="Уведомления">
            <i class="fas fa-bell"></i>
            <span class="notification-badge" id="notification-badge" style="display: none;">0</span>
        </a>
        
        <!-- Theme Toggle -->
        <button class="header-icon-btn theme-toggle" id="theme-toggle" aria-label="Переключить тему">
            <i class="fas fa-moon" style="display: block;"></i>
        </button>

        <!-- Profile Menu -->
        <div class="profile-menu" id="profile-menu">
            <button class="profile-btn" id="profile-btn" aria-label="Профиль">
                <div class="profile-avatar-small">
                    <?php if (!empty($driverPhoto)): ?>
                        <img src="<?php echo htmlspecialchars($driverPhoto); ?>" alt="Фото профиля">
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <span class="profile-name hide-mobile"><?php echo htmlspecialchars($driverName); ?></span>
                <i class="fas fa-chevron-down"></i>
            </button>
            
            <div class="profile-dropdown" id="profile-dropdown">
                <a href="?page=index" class="dropdown-item">
                    <i class="fas fa-home"></i> Главная
                </a>
                <a href="?page=applications" class="dropdown-item">
                    <i class="fas fa-clipboard-list"></i> Мои заявки
                </a>
                <a href="?page=vehicle" class="dropdown-item">
                    <i class="fas fa-car"></i> Мой автомобиль
                </a>
                <a href="?page=profile" class="dropdown-item">
                    <i class="fas fa-user-circle"></i> Мой профиль
                </a>
                <div class="dropdown-divider"></div>
                <a href="/login.php?logout=1" class="dropdown-item logout">
                    <i class="fas fa-sign-out-alt"></i> Выход
                </a>
            </div>
        </div>
    </div>
</header>

<!-- Mobile Sidebar Overlay -->
<div class="sidebar-backdrop" id="sidebar-backdrop"></div>

<style>
/* ========== Driver Header Styles ========== */
.driver-header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: var(--header-height-mobile);
    background: var(--bg-header);
    border-bottom: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 max(12px, env(safe-area-inset-left)) 0 max(12px, env(safe-area-inset-left));
    z-index: var(--z-sticky);
    gap: 12px;
}

.header-left,
.header-center,
.header-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-left {
    flex-shrink: 0;
}

.header-center {
    flex: 1;
    justify-content: center;
}

.header-right {
    flex-shrink: 0;
}

.menu-toggle {
    display: none;
    background: none;
    border: none;
    color: var(--text-primary);
    cursor: pointer;
    font-size: 20px;
    padding: 8px;
    border-radius: var(--radius);
    transition: background-color var(--transition-base);
}

.menu-toggle:hover {
    background: var(--hover-bg);
}

.header-logo {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    color: var(--primary-color);
    font-size: 14px;
    white-space: nowrap;
}

.header-logo i {
    font-size: 18px;
}

.quick-sos-btn {
    padding: 6px 12px;
    font-size: 12px;
    height: 32px;
    white-space: nowrap;
}

.header-icon-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: none;
    border: none;
    color: var(--text-primary);
    cursor: pointer;
    border-radius: var(--radius);
    font-size: 18px;
    position: relative;
    transition: background-color var(--transition-base);
}

.header-icon-btn:hover {
    background: var(--hover-bg);
}

.notification-badge {
    position: absolute;
    top: 6px;
    right: 6px;
    background: var(--danger-color);
    color: white;
    font-size: 10px;
    padding: 2px 4px;
    border-radius: 10px;
    min-width: 16px;
    text-align: center;
}

.profile-menu {
    position: relative;
}

.profile-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    background: none;
    border: none;
    color: var(--text-primary);
    cursor: pointer;
    padding: 4px;
    border-radius: var(--radius);
    transition: background-color var(--transition-base);
    font-size: 14px;
}

.profile-btn:hover {
    background: var(--hover-bg);
}

.profile-avatar-small {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--primary-color);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    overflow: hidden;
    flex-shrink: 0;
}

.profile-avatar-small img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-name {
    font-size: 13px;
    font-weight: 500;
}

.profile-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: var(--radius);
    min-width: 180px;
    margin-top: 6px;
    z-index: var(--z-dropdown);
    display: none;
    flex-direction: column;
    box-shadow: var(--shadow-md);
}

.profile-dropdown.active {
    display: flex;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 12px;
    color: var(--text-primary);
    text-decoration: none;
    font-size: 13px;
    transition: background-color var(--transition-base);
    border: none;
    background: none;
    cursor: pointer;
    text-align: left;
    width: 100%;
}

.dropdown-item:hover {
    background: var(--hover-bg);
}

.dropdown-item.logout {
    color: var(--danger-color);
}

.dropdown-divider {
    height: 1px;
    background: var(--border-color);
    margin: 4px 0;
}

.sidebar-backdrop {
    display: none;
    position: fixed;
    top: var(--header-height-mobile);
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: calc(var(--z-sticky) - 2);
}

.sidebar-backdrop.active {
    display: block;
}

/* ========== Mobile Responsive ========== */
@media (max-width: 767px) {
    .menu-toggle {
        display: flex;
    }
    
    .hide-mobile {
        display: none;
    }
}

@media (min-width: 768px) {
    .show-mobile {
        display: none;
    }
}
</style>"
    font-weight: var(--font-weight-bold);
    cursor: pointer;
    transition: all var(--transition-base);
}

.quick-sos-btn:hover {
    background: #c72f30;
    transform: scale(1.05);
}

.theme-toggle {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: var(--bg-tertiary);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-full);
    color: var(--text-secondary);
    cursor: pointer;
    transition: all var(--transition-base);
}

.theme-toggle:hover {
    background: var(--bg-hover);
    color: var(--text-primary);
}

.notification-btn {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    color: var(--text-secondary);
    border-radius: var(--radius);
    transition: all var(--transition-base);
}

.notification-btn:hover {
    background: var(--bg-hover);
    color: var(--text-primary);
}

.notification-badge {
    position: absolute;
    top: 4px;
    right: 4px;
    min-width: 18px;
    height: 18px;
    background: var(--danger-color);
    color: white;
    font-size: 11px;
    font-weight: var(--font-weight-bold);
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
}

.profile-menu {
    position: relative;
}

.profile-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    background: none;
    border: 1px solid var(--border-color);
    border-radius: var(--radius-full);
    cursor: pointer;
    transition: all var(--transition-base);
}

.profile-btn:hover {
    background: var(--bg-hover);
    border-color: var(--primary-color);
}

.profile-avatar-small {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--bg-tertiary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    overflow: hidden;
}

.profile-avatar-small img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-name {
    font-size: var(--font-size-sm);
    color: var(--text-primary);
    max-width: 100px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.dropdown-arrow {
    color: var(--text-muted);
    transition: transform var(--transition-base);
}

.profile-menu.open .dropdown-arrow {
    transform: rotate(180deg);
}

.profile-dropdown {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    min-width: 200px;
    background: var(--bg-secondary);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-lg);
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all var(--transition-base);
    z-index: var(--z-dropdown);
}

.profile-menu.open .profile-dropdown {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    color: var(--text-primary);
    text-decoration: none;
    transition: all var(--transition-base);
}

.dropdown-item:hover {
    background: var(--bg-hover);
    color: var(--primary-color);
}

.dropdown-item.logout {
    color: var(--danger-color);
}

.dropdown-item.logout:hover {
    background: rgba(223, 63, 64, 0.1);
}

.dropdown-divider {
    height: 1px;
    background: var(--border-color);
    margin: 6px 0;
}

.sidebar-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: var(--z-sticky);
    opacity: 0;
    visibility: hidden;
    transition: all var(--transition-base);
}

.sidebar-backdrop.active {
    opacity: 1;
    visibility: visible;
}

/* Responsive */
@media (min-width: 1024px) {
    .menu-toggle {
        display: none;
    }

    .driver-header {
        padding: 0 var(--spacing-lg);
    }

    .profile-name {
        max-width: none;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const profileMenu = document.getElementById('profile-menu');
    const profileBtn = document.getElementById('profile-btn');

    if (profileBtn && profileMenu) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileMenu.classList.toggle('open');
        });

        document.addEventListener('click', () => {
            profileMenu.classList.remove('open');
        });

        profileMenu.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    }

    // Theme toggle
    const themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            // Update icons
            const sunIcon = themeToggle.querySelector('.sun-icon');
            const moonIcon = themeToggle.querySelector('.moon-icon');
            
            if (sunIcon) sunIcon.style.display = newTheme === 'dark' ? 'none' : 'block';
            if (moonIcon) moonIcon.style.display = newTheme === 'dark' ? 'block' : 'none';
        });
    }
});
</script>
