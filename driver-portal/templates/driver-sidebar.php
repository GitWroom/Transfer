<?php
/**
 * Driver Portal - Sidebar Template
 */

// Get current page
$currentPage = $_GET['page'] ?? 'index';

$navItems = [
    'index' => ['icon' => '🏠', 'label' => 'Главная'],
    'applications' => ['icon' => '📋', 'label' => 'Мои заявки'],
    'vehicle' => ['icon' => '🚗', 'label' => 'Мой автомобиль'],
    'notifications' => ['icon' => '🔔', 'label' => 'Мои уведомления'],
    'profile' => ['icon' => '👤', 'label' => 'Мой профиль']
];
?>

<aside class="driver-sidebar" id="driver-sidebar">
    <nav class="sidebar-nav">
        <ul class="nav-list">
            <?php foreach ($navItems as $page => $item): ?>
                <li class="nav-item">
                    <a href="?page=<?php echo $page; ?>" 
                       class="nav-link <?php echo $currentPage === $page ? 'active' : ''; ?>"
                       data-page="<?php echo $page; ?>">
                        <span class="nav-icon"><?php echo $item['icon']; ?></span>
                        <span class="nav-label"><?php echo $item['label']; ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</aside>

<style>
/* Driver Sidebar Styles */
.driver-sidebar {
    position: fixed;
    top: var(--header-height-mobile);
    left: 0;
    width: 260px;
    height: calc(100vh - var(--header-height-mobile));
    background: var(--bg-secondary);
    border-right: 1px solid var(--border-color);
    z-index: calc(var(--z-sticky) - 1);
    transform: translateX(-100%);
    transition: transform var(--transition-base);
    overflow-y: auto;
    display: flex;
    flex-direction: column;
}

.driver-sidebar.open {
    transform: translateX(0);
}

.sidebar-nav {
    flex: 1;
    padding: var(--spacing);
}

.nav-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.nav-item {
    margin-bottom: 4px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    color: var(--text-secondary);
    text-decoration: none;
    border-radius: var(--radius);
    transition: all var(--transition-base);
}

.nav-link:hover {
    background: var(--bg-hover);
    color: var(--text-primary);
}

.nav-link.active {
    background: var(--primary-color);
    color: white;
}

.nav-icon {
    font-size: 20px;
    width: 24px;
    text-align: center;
}

.nav-label {
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-medium);
}

/* Desktop Styles */
@media (min-width: 1024px) {
    .driver-sidebar {
        transform: translateX(0);
        top: var(--header-height-desktop);
        height: calc(100vh - var(--header-height-desktop));
    }

    .sidebar-nav {
        padding: var(--spacing-md);
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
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

    // Quick action handlers - moved to main page
    // Mobile menu toggle functionality remains
});
</script>
