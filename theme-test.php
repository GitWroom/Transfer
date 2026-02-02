<?php
// Test script for theme functionality
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = "Тест темы";

include __DIR__ . '/templates/header.php';
?>

<div style="padding: 20px; margin-top: 80px;">
    <h1>🌓 Тест переключения темы</h1>
    
    <div style="margin: 20px 0; padding: 20px; background: var(--bg-secondary); border-radius: 8px;">
        <h2>Текущая информация:</h2>
        <div id="theme-info">
            <p><strong>Data-theme атрибут:</strong> <span id="current-theme-attr">-</span></p>
            <p><strong>localStorage тема:</strong> <span id="stored-theme">-</span></p>
            <p><strong>CSS переменная:</strong> <span id="css-theme">-</span></p>
        </div>
    </div>

    <div style="margin: 20px 0;">
        <h2>Тесты функций:</h2>
        <button onclick="testToggleTheme()" style="margin: 5px; padding: 10px; background: var(--primary-color); color: white; border: none; border-radius: 5px; cursor: pointer;">
            🔄 Переключить тему
        </button>
        <button onclick="testSetDark()" style="margin: 5px; padding: 10px; background: #333; color: white; border: none; border-radius: 5px; cursor: pointer;">
            🌙 Установить темную
        </button>
        <button onclick="testSetLight()" style="margin: 5px; padding: 10px; background: #fff; color: #333; border: 1px solid #ccc; border-radius: 5px; cursor: pointer;">
            ☀️ Установить светлую
        </button>
        <button onclick="runDiagnostics()" style="margin: 5px; padding: 10px; background: var(--warning-color); color: white; border: none; border-radius: 5px; cursor: pointer;">
            🔍 Диагностика
        </button>
    </div>

    <div style="margin: 20px 0; padding: 20px; background: var(--bg-primary); border-radius: 8px;">
        <h2>Тест стилизации:</h2>
        <p>Этот текст должен менять цвет при переключении темы.</p>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button class="btn btn-primary">Primary Button</button>
            <button class="btn btn-success">Success Button</button>
            <button class="btn btn-warning">Warning Button</button>
            <button class="btn btn-danger">Danger Button</button>
        </div>
    </div>

    <div id="test-results" style="margin: 20px 0; padding: 15px; background: var(--bg-tertiary); border-radius: 8px; display: none;">
        <h3>Результаты диагностики:</h3>
        <div id="diagnostic-output"></div>
    </div>
</div>

<script>
// Update theme info display
function updateThemeInfo() {
    const attr = document.documentElement.getAttribute('data-theme');
    const stored = localStorage.getItem('app_theme');
    const computed = getComputedStyle(document.documentElement).getPropertyValue('--bg-primary');
    
    document.getElementById('current-theme-attr').textContent = attr || 'null';
    document.getElementById('stored-theme').textContent = stored || 'null';
    document.getElementById('css-theme').textContent = computed || 'null';
}

// Test functions
function testToggleTheme() {
    console.log('=== TESTING TOGGLE THEME ===');
    console.log('Before toggle:', {
        attr: document.documentElement.getAttribute('data-theme'),
        stored: localStorage.getItem('app_theme'),
        icon: document.querySelector('.theme-icon')?.className
    });
    
    if (window.toggleTheme) {
        window.toggleTheme();
        console.log('toggleTheme() executed successfully');
    } else {
        console.error('window.toggleTheme not found!');
    }
    
    setTimeout(updateThemeInfo, 100);
}

function testSetDark() {
    console.log('=== TESTING SET DARK ===');
    document.documentElement.setAttribute('data-theme', 'dark');
    document.documentElement.dataset.theme = 'dark';
    localStorage.setItem('app_theme', 'dark');
    updateThemeIcon('dark');
    updateThemeInfo();
}

function testSetLight() {
    console.log('=== TESTING SET LIGHT ===');
    document.documentElement.setAttribute('data-theme', 'light');
    document.documentElement.dataset.theme = 'light';
    localStorage.setItem('app_theme', 'light');
    updateThemeIcon('light');
    updateThemeInfo();
}

function updateThemeIcon(theme) {
    const icon = document.querySelector('.theme-icon');
    if (icon) {
        icon.className = theme === 'dark' ? 'fas fa-sun theme-icon' : 'fas fa-moon theme-icon';
    }
}

// Comprehensive diagnostics
function runDiagnostics() {
    console.log('=== RUNNING DIAGNOSTICS ===');
    
    const results = [];
    results.push(`<h4>📋 Система темы:</h4>`);
    
    // Check theme initialization
    const attr = document.documentElement.getAttribute('data-theme');
    const stored = localStorage.getItem('app_theme');
    results.push(`<p><strong>Data-theme:</strong> ${attr || 'null'}</p>`);
    results.push(`<p><strong>localStorage:</strong> ${stored || 'null'}</p>`);
    
    // Check functions
    results.push(`<p><strong>window.toggleTheme:</strong> ${typeof window.toggleTheme}</p>`);
    results.push(`<p><strong>window.setTheme:</strong> ${typeof window.setTheme}</p>`);
    
    // Check icon
    const icon = document.querySelector('.theme-icon');
    results.push(`<p><strong>Theme icon:</strong> ${icon ? icon.className : 'NOT FOUND'}</p>`);
    
    // Check button
    const button = document.querySelector('.theme-toggle-btn');
    results.push(`<p><strong>Theme button:</strong> ${button ? 'FOUND' : 'NOT FOUND'}</p>`);
    if (button) {
        results.push(`<p><strong>Button onclick:</strong> ${button.getAttribute('onclick') || 'none'}</p>`);
    }
    
    // Check CSS variables
    const cssVar = getComputedStyle(document.documentElement).getPropertyValue('--bg-primary');
    results.push(`<p><strong>CSS --bg-primary:</strong> ${cssVar || 'null'}</p>`);
    
    // Check console logs
    results.push(`<p><em>Проверьте консоль браузера для детальных логов</em></p>`);
    
    // Display results
    const output = document.getElementById('diagnostic-output');
    output.innerHTML = results.join('');
    document.getElementById('test-results').style.display = 'block';
    
    console.log('Diagnostics complete. Results:', results);
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    console.log('Test page loaded');
    updateThemeInfo();
    
    // Set up automatic updates
    setInterval(updateThemeInfo, 1000);
});
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>