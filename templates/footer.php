        </div> <!-- /content-wrapper -->
    </main> <!-- /main-content -->

    <!-- Правый сайдбар (только для админа/менеджера) -->
    <?php if (isAdmin() || isManager()): ?>
    <aside id="rightSidebar" class="right-sidebar">
        <div class="sidebar-header">
            <h6 class="sidebar-title">
                <i class="fas fa-history"></i>
                История действий
            </h6>
            <button class="toggle-sidebar" type="button" onclick="toggleRightSidebar(this)" aria-label="Скрыть сайдбар">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>

        <!-- История действий (заполняется через JS) -->
        <div class="activity-history"></div>

        <!-- Уведомления -->
        <div class="notifications-section">
            <h6 class="sidebar-title">
                <i class="fas fa-bell"></i>
                Уведомления
            </h6>
            <div class="notifications-list" id="notificationsList">
                <div class="text-center p-3">
                    <i class="fas fa-spinner fa-spin"></i> Загрузка...
                </div>
            </div>
        </div>

        <button class="settings-btn" type="button" onclick="window.location.href='/settings.php'">
            <i class="fas fa-cog"></i>
            Настройки
        </button>
    </aside>
    <?php endif; ?>
</div> <!-- /main-layout -->

<!-- Mobile Overlay -->
<div class="mobile-overlay" onclick="closeMobileSidebar()"></div>

<!-- Подключаем модальные окна -->
<?php require_once __DIR__ . '/modals.php'; ?>

<!-- Подключаем скрипты -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/api.js?v=1738495200"></script>
<script src="/js/core.js?v=<?php echo time(); ?>"></script>
<script src="/js/app.js?v=<?php echo time(); ?>"></script>
<script src="/js/toast.js?v=<?php echo time(); ?>"></script>
<script src="/js/calendar.js?v=<?php echo time(); ?>"></script>
<script src="/js/activity-feed.js?v=<?php echo time(); ?>"></script>
<script src="/js/modals.js?v=<?php echo time(); ?>"></script>
<script src="/js/detail-modals.js?v=<?php echo time(); ?>"></script>
<script src="/js/global-search.js?v=<?php echo time(); ?>"></script>
<!-- theme.js загружается в header.php для предотвращения мерцания -->

<!-- Скрипты -->
<script>
// Переключение правого сайдбара
function toggleRightSidebar() {
    const sidebar = document.getElementById('rightSidebar');
    const btn = event.currentTarget;
    
    if (sidebar) {
        sidebar.classList.toggle('collapsed');
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = sidebar.classList.contains('collapsed') ? 'fas fa-chevron-left' : 'fas fa-chevron-right';
        }
    }
}

// Отметить уведомление как прочитанное
function markAsRead(button) {
    const notification = button.closest('.notification-item');
    if (notification) {
        notification.classList.remove('unread');
        button.remove();
    }
}

// Применить фильтр по дате
function applyDateFilter() {
    const dateFilter = document.getElementById('dateFilter');
    if (dateFilter && dateFilter.value) {
        window.location.href = `?date_from=${dateFilter.value}&date_to=${dateFilter.value}`;
    }
}

</script>

<!-- Yandex Maps Script -->
<script src="https://api-maps.yandex.ru/2.1/?apikey=09481e5b-e974-4f24-888d-7c9ee559fc6a&lang=ru_RU"></script>

<!-- Дополнительные скрипты для конкретных страниц -->
<?php if (isset($additional_scripts)) echo $additional_scripts; ?>

</body>
</html>
