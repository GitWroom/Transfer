<?php
/**
 * Driver Portal - Sidebar Template
 * Unified with main CRM sidebar design
 */

// Get current page
$currentPage = $_GET['page'] ?? 'index';

$navItems = [
    'index' => ['icon' => 'fa-home', 'label' => 'Главная'],
    'applications' => ['icon' => 'fa-list-check', 'label' => 'Мои заявки'],
    'vehicle' => ['icon' => 'fa-car', 'label' => 'Мой автомобиль'],
    'notifications' => ['icon' => 'fa-bell', 'label' => 'Уведомления'],
    'profile' => ['icon' => 'fa-user', 'label' => 'Мой профиль']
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
                        <i class="fas <?php echo $item['icon']; ?>"></i>
                        <span class="nav-label"><?php echo $item['label']; ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</aside>

<style>
/* ========== Driver Sidebar Styles ========== */
.driver-sidebar {
    position: fixed;
    top: var(--header-height-mobile);
    left: 0;
    width: var(--sidebar-width);
    height: calc(100vh - var(--header-height-mobile));
    background: var(--bg-sidebar);
    border-right: 1px solid var(--border-color);
    z-index: calc(var(--z-sticky) - 1);
    transform: translateX(-100%);
    transition: transform var(--transition-base);
    overflow-y: auto;
    overflow-x: hidden;
    padding-top: 0;
    display: flex;
    flex-direction: column;
}

.driver-sidebar.open {
    transform: translateX(0);
    box-shadow: var(--shadow-lg);
}

.sidebar-nav {
    flex: 1;
    padding: var(--spacing);
    overflow-y: auto;
}

.nav-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.nav-item {
    margin-bottom: 2px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    color: var(--text-secondary);
    text-decoration: none;
    border-radius: var(--radius-md);
    transition: all var(--transition-base);
    font-size: var(--font-size-base);
    white-space: nowrap;
}

.nav-link:hover {
    background: var(--hover-bg);
    color: var(--text-primary);
}

.nav-link.active {
    background: var(--primary-color);
    color: white;
    font-weight: var(--font-weight-semibold);
}

.nav-link i {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

.nav-label {
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-normal);
}

.nav-link.active .nav-label {
    font-weight: var(--font-weight-medium);
}

/* ========== Tablet and Desktop Styles ========== */
@media (min-width: 768px) {
    .driver-sidebar {
        transform: translateX(0);
        position: relative;
        top: 0;
        height: auto;
        flex-shrink: 0;
    }
}

/* ========== Mobile Menu Toggle ========== */
@media (max-width: 767px) {
    .sidebar-nav {
        padding: 12px 8px;
    }
    
    .nav-link {
        padding: 10px 12px;
        font-size: 13px;
    }
    
    .nav-link i {
        width: 18px;
        font-size: 14px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('driver-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    
    // Toggle sidebar on mobile
    if (menuToggle) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('active');
        });
    }
    
    // Close sidebar when clicking backdrop
    if (backdrop) {
        backdrop.addEventListener('click', function() {
            sidebar.classList.remove('open');
            backdrop.classList.remove('active');
        });
    }
    
    // Close sidebar when clicking nav link
    const navLinks = sidebar.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 767) {
                sidebar.classList.remove('open');
                if (backdrop) backdrop.classList.remove('active');
            }
        });
    });
    
    // Close sidebar on window resize to desktop
    window.addEventListener('resize', function() {
        if (window.innerWidth > 767) {
            sidebar.classList.remove('open');
            if (backdrop) backdrop.classList.remove('active');
        }
    });
});
</script>
