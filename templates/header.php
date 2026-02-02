<?php
/**
 * Main Header Template
 * Includes HTML head, top navigation bar with user info
 */

// Get user data from session
$user_full_name = $_SESSION['full_name'] ?? 'Пользователь';
$user_role = $_SESSION['user_role'] ?? 'user';
$user_email = $_SESSION['email'] ?? '';
$user_avatar = '/assets/img/default-avatar.png'; // Default avatar path

// Translate roles to Russian
$role_names = [
    'admin' => 'Администратор',
    'manager' => 'Менеджер',
    'client' => 'Клиент',
    'driver' => 'Водитель',
    'user' => 'Пользователь'
];
$user_role_display = $role_names[$user_role] ?? ucfirst($user_role);

// Page title from variable or default
$page_title = $page_title ?? 'CRM ProfTransfer';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?php echo htmlspecialchars($page_title); ?> - CRM ProfTransfer</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/modals.css">
    <link rel="stylesheet" href="/css/responsive.css">
    <link rel="stylesheet" href="/css/animations.css">
    
    <!-- Theme Script - Load Early to Prevent Flash -->
    <script src="/js/theme.js"></script>
</head>
<body>
    <div class="main-layout">
        <!-- Top Header Bar -->
        <header class="top-header" style="background: var(--bg-header); border-bottom: 1px solid var(--border-color); padding: 0 24px; height: var(--header-height); display: flex; align-items: center; justify-content: space-between; position: fixed; top: 0; left: 0; right: 0; z-index: 100;">
            <div class="header-left" style="display: flex; align-items: center; gap: 16px;">
                <button class="mobile-menu-toggle" onclick="toggleMobileSidebar()" style="display: none; background: none; border: none; font-size: 20px; cursor: pointer; color: var(--text-primary);">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="header-logo" style="font-size: 20px; font-weight: 600; color: var(--primary-color); display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-truck"></i>
                    <span>CRM ProfTransfer</span>
                </div>
            </div>
            
            <div class="header-right" style="display: flex; align-items: center; gap: 20px;">
                <!-- Notifications -->
                <button class="header-icon-btn" onclick="toggleNotifications()" style="background: none; border: none; font-size: 18px; color: var(--text-secondary); cursor: pointer; position: relative;">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge" style="position: absolute; top: -4px; right: -4px; background: var(--danger-color); color: white; border-radius: 50%; width: 16px; height: 16px; font-size: 10px; display: flex; align-items: center; justify-content: center;">3</span>
                </button>
                
                <!-- Theme Toggle -->
                <button class="header-icon-btn" onclick="toggleTheme()" style="background: none; border: none; font-size: 18px; color: var(--text-secondary); cursor: pointer;">
                    <i class="fas fa-moon"></i>
                </button>
                
                <!-- User Info -->
                <div class="header-user-info" style="display: flex; align-items: center; gap: 12px; padding: 8px 12px; border-radius: var(--radius-md); background: var(--bg-secondary); cursor: pointer;" onclick="toggleUserMenu()">
                    <img src="<?php echo htmlspecialchars($user_avatar); ?>" alt="Avatar" class="user-avatar" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border-color);" />
                    <div class="user-details" style="display: flex; flex-direction: column; line-height: 1.3;">
                        <span class="user-full-name" style="font-size: 14px; font-weight: 500; color: var(--text-primary);"><?php echo htmlspecialchars($user_full_name); ?></span>
                        <span class="user-role" style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars($user_role_display); ?></span>
                    </div>
                    <i class="fas fa-chevron-down" style="font-size: 12px; color: var(--text-muted);"></i>
                </div>
                
                <!-- User Dropdown Menu (Hidden by default) -->
                <div id="userMenu" class="user-menu-dropdown" style="display: none; position: absolute; top: 60px; right: 24px; background: var(--bg-primary); border: 1px solid var(--border-color); border-radius: var(--radius-md); box-shadow: var(--shadow-lg); min-width: 200px; z-index: 1000;">
                    <a href="/settings.php" style="display: block; padding: 12px 16px; color: var(--text-primary); text-decoration: none; border-bottom: 1px solid var(--border-color);">
                        <i class="fas fa-cog" style="margin-right: 8px;"></i> Настройки
                    </a>
                    <a href="/logout.php" style="display: block; padding: 12px 16px; color: var(--danger-color); text-decoration: none;">
                        <i class="fas fa-sign-out-alt" style="margin-right: 8px;"></i> Выход
                    </a>
                </div>
            </div>
        </header>

        <script>
        // Toggle user menu dropdown
        function toggleUserMenu() {
            const menu = document.getElementById('userMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
        
        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            const userInfo = document.querySelector('.header-user-info');
            const userMenu = document.getElementById('userMenu');
            if (userMenu && !userInfo.contains(event.target) && !userMenu.contains(event.target)) {
                userMenu.style.display = 'none';
            }
        });
        </script>
