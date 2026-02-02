<?php
/**
 * Driver Portal - Footer Template
 */
?>

<footer class="driver-footer">
    <div class="footer-content">
        <p class="footer-text">© 2024 ProfTransfer. Все права защищены.</p>
        <div class="footer-links">
            <a href="#" class="footer-link">Помощь</a>
            <a href="#" class="footer-link">О приложении</a>
            <a href="#" class="footer-link">Контакты</a>
        </div>
    </div>
</footer>

<style>
.driver-footer {
    background: var(--bg-secondary);
    border-top: 1px solid var(--border-color);
    padding: var(--spacing-md);
    margin-top: auto;
}

.footer-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: var(--spacing-sm);
    text-align: center;
}

.footer-text {
    font-size: var(--font-size-sm);
    color: var(--text-muted);
    margin: 0;
}

.footer-links {
    display: flex;
    gap: var(--spacing-md);
}

.footer-link {
    font-size: var(--font-size-sm);
    color: var(--text-secondary);
    text-decoration: none;
    transition: color var(--transition-base);
}

.footer-link:hover {
    color: var(--primary-color);
}

@media (min-width: 768px) {
    .footer-content {
        flex-direction: row;
        justify-content: space-between;
        max-width: 1400px;
        margin: 0 auto;
    }
}
</style>
