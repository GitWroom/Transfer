<div class="main-layout <?php echo (isAdmin() || isManager()) ? 'has-right-sidebar' : ''; ?>">
    <!-- Левый сайдбар -->
    <nav id="leftSidebar" class="left-sidebar">
        <div class="sidebar-content">
            <!-- Компактный календарь -->
            <div class="sidebar-calendar">
                <div class="calendar-header">
                    <select id="calendar-month" class="calendar-month-select"></select>
                    <select id="calendar-year" class="calendar-year-select"></select>
                </div>
                <div id="calendar-grid" class="calendar-grid">
                    <div class="calendar-day-header">Пн</div>
                    <div class="calendar-day-header">Вт</div>
                    <div class="calendar-day-header">Ср</div>
                    <div class="calendar-day-header">Чт</div>
                    <div class="calendar-day-header">Пт</div>
                    <div class="calendar-day-header">Сб</div>
                    <div class="calendar-day-header">Вс</div>
                </div>
            </div>

            <!-- Навигация (Title Case) -->
            <nav class="sidebar-nav">
                <a href="/index.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-home"></i>
                    <span class="nav-label">Главная</span>
                </a>

                <a href="/applications.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'applications.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-clipboard-list"></i>
                    <span class="nav-label">Заявки</span>
                </a>

                <?php if (function_exists('hasAccess') ? hasAccess('drivers') : (isAdmin() || isManager())): ?>
                <a href="/drivers.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'drivers.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-users"></i>
                    <span class="nav-label">Водители</span>
                </a>
                <?php endif; ?>

                <?php if (function_exists('hasAccess') ? hasAccess('vehicles') : (isAdmin() || isManager())): ?>
                <a href="/vehicles.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'vehicles.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-car"></i>
                    <span class="nav-label">Автомобили</span>
                </a>
                <?php endif; ?>

                <?php if (isAdmin()): ?>
                <a href="/users.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'users.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-user-group"></i>
                    <span class="nav-label">Пользователи</span>
                </a>
                <?php endif; ?>

                <?php if (isAdmin() || isManager()): ?>
                <a href="/billing.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'billing.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-file-invoice-dollar"></i>
                    <span class="nav-label">Счета</span>
                </a>
                <?php endif; ?>

                <a href="/tracking.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'tracking.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-map-location-dot"></i>
                    <span class="nav-label">Трекинг</span>
                </a>

                <?php if (isAdmin() || isManager()): ?>
                <a href="/analytics.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'analytics.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-chart-line"></i>
                    <span class="nav-label">Аналитика</span>
                </a>
                <?php endif; ?>
            </nav>
        </div>
    </nav>

    <!-- Основное содержимое -->
    <main class="main-content">
        <div class="content-wrapper">
            <!-- PAGE CONTENT STARTS HERE -->

