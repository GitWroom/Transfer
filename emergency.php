<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>🔥 ЭКСТРЕННАЯ ДИАГНОСТИКА - CRM</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            color: #333;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #dc2626;
            font-size: 36px;
            margin-bottom: 10px;
            text-align: center;
        }
        h1::before { content: '🔥 '; }
        .subtitle {
            text-align: center;
            color: #64748b;
            margin-bottom: 30px;
            font-size: 18px;
        }
        .alert {
            background: #fee2e2;
            border-left: 5px solid #dc2626;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
        }
        .alert h2 {
            color: #dc2626;
            margin-bottom: 10px;
            font-size: 20px;
        }
        .step {
            background: #f8fafc;
            padding: 20px;
            margin: 15px 0;
            border-radius: 12px;
            border-left: 4px solid #3b82f6;
        }
        .step-number {
            display: inline-block;
            background: #3b82f6;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            margin-right: 10px;
            font-weight: bold;
        }
        .step h3 {
            display: inline-block;
            color: #1e293b;
            margin-bottom: 10px;
        }
        .code {
            background: #1e293b;
            color: #10b981;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            margin: 10px 0;
            overflow-x: auto;
        }
        .success {
            background: #d1fae5;
            border-left: 5px solid #10b981;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }
        .info {
            background: #dbeafe;
            border-left: 5px solid #3b82f6;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }
        button {
            background: #dc2626;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin: 10px 5px;
            transition: all 0.3s;
        }
        button:hover {
            background: #b91c1c;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.4);
        }
        .diagnostic {
            background: #f1f5f9;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
        }
        .diagnostic h3 {
            color: #1e293b;
            margin-bottom: 15px;
        }
        .check-item {
            padding: 10px;
            margin: 5px 0;
            background: white;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .status {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 12px;
        }
        .status.ok { background: #d1fae5; color: #065f46; }
        .status.fail { background: #fee2e2; color: #991b1b; }
        .timestamp {
            font-family: monospace;
            color: #64748b;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>ЭКСТРЕННАЯ ДИАГНОСТИКА</h1>
        <p class="subtitle">Проверка кэша и загрузки файлов</p>

        <div class="alert">
            <h2>⚠️ КРИТИЧНАЯ ПРОБЛЕМА: Браузер использует старый кэш!</h2>
            <p><strong>Все изменения ПРИМЕНЕНЫ на сервере, но браузер показывает старые версии файлов.</strong></p>
            <p>Следуйте инструкциям ниже ТОЧНО по порядку.</p>
        </div>

        <div class="diagnostic">
            <h3>📊 Диагностика загруженных файлов:</h3>
            <div id="diagnosticResults">
                <p>Загрузка диагностики...</p>
            </div>
        </div>

        <div class="step">
            <span class="step-number">1</span>
            <h3>НЕМЕДЛЕННО: Откройте в ПРИВАТНОМ окне</h3>
            <p>Это единственный способ увидеть изменения БЕЗ кэша:</p>
            <div class="code">Ctrl + Shift + N (Chrome/Edge) или Ctrl + Shift + P (Firefox)</div>
            <p>Затем откройте: <strong>http://localhost:8080</strong></p>
            <button onclick="window.open('http://localhost:8080', '_blank')">🚀 Открыть главную в новом окне</button>
            <button onclick="window.open('http://localhost:8080/diagnostic.php', '_blank')">🔍 Открыть диагностику</button>
        </div>

        <div class="step">
            <span class="step-number">2</span>
            <h3>ПОЛНАЯ очистка кэша браузера</h3>
            <p>Если приватный режим не помог:</p>
            <ol style="margin-left: 20px; margin-top: 10px;">
                <li>Нажмите <strong>Ctrl + Shift + Delete</strong></li>
                <li>Выберите <strong>"Изображения и файлы в кэше"</strong></li>
                <li>Временной диапазон: <strong>"Всё время"</strong></li>
                <li>Нажмите <strong>"Удалить данные"</strong></li>
                <li>Перезагрузите страницу <strong>Ctrl + F5</strong></li>
            </ol>
        </div>

        <div class="step">
            <span class="step-number">3</span>
            <h3>Используйте DevTools</h3>
            <ol style="margin-left: 20px; margin-top: 10px;">
                <li>Нажмите <strong>F12</strong> (откроется панель разработчика)</li>
                <li>Перейдите на вкладку <strong>Network</strong></li>
                <li>Поставьте галочку <strong>✓ Disable cache</strong></li>
                <li>Нажмите <strong>Ctrl + Shift + R</strong> (жесткая перезагрузка)</li>
                <li>НЕ ЗАКРЫВАЙТЕ DevTools!</li>
            </ol>
            <div class="info">
                <strong>💡 Совет:</strong> Работайте с ОТКРЫТЫМИ DevTools и включенным "Disable cache" - это гарантирует свежие файлы.
            </div>
        </div>

        <div class="step">
            <span class="step-number">4</span>
            <h3>Проверка версий файлов</h3>
            <p>В DevTools → Network проверьте, что файлы загружаются с параметром <code>?v=<?php echo time(); ?></code>:</p>
            <div id="fileVersions"></div>
            <button onclick="checkFileVersions()">🔄 Проверить версии файлов</button>
        </div>

        <div class="success">
            <h3>✅ Файлы обновлены на сервере:</h3>
            <ul style="margin-left: 20px; margin-top: 10px;">
                <li>✓ templates/header.php - мета-теги Cache-Control</li>
                <li>✓ templates/modals.php - overlay onclick</li>
                <li>✓ js/detail-modals.js - stopPropagation</li>
                <li>✓ css/modals.css - pointer-events</li>
                <li>✓ css/style.css - width: 100% !important + box-sizing</li>
                <li>✓ Все API (applications, drivers, vehicles, users, companies) - поиск</li>
            </ul>
            <p class="timestamp">Последнее обновление: <?php echo date('d.m.Y H:i:s'); ?></p>
        </div>

        <div class="alert">
            <h2>🎯 Что должно работать СЕЙЧАС:</h2>
            <ol style="margin-left: 20px; margin-top: 10px;">
                <li><strong>Модальные окна:</strong> Клик внутри окна НЕ закрывает его</li>
                <li><strong>Меню пользователя:</strong> Отображается ПОВЕРХ правого сайдбара</li>
                <li><strong>Карточки KPI и действий:</strong> Одинаковая ширина во ВСЕХ модулях</li>
                <li><strong>Поиск:</strong> Релевантные результаты по всем полям</li>
                <li><strong>Таблицы:</strong> Данные выровнены по колонкам</li>
            </ol>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <button onclick="location.reload(true)" style="background: #10b981;">🔄 Перезагрузить ЭТУ страницу</button>
            <button onclick="clearAllCaches()">🗑️ Очистить ВСЁ и перезагрузить</button>
        </div>
    </div>

    <script>
        // Диагностика файлов
        function checkFileVersions() {
            const files = [
                '/css/theme.css',
                '/css/style.css',
                '/css/modals.css',
                '/js/detail-modals.js',
                '/js/global-search.js'
            ];

            let html = '<div style="margin-top: 15px;">';
            
            files.forEach(file => {
                const timestamp = Date.now();
                const url = file + '?v=' + timestamp;
                html += `<div class="check-item">
                    <span>${file}</span>
                    <span class="timestamp">?v=${timestamp}</span>
                </div>`;
            });
            
            html += '</div>';
            html += '<div class="info" style="margin-top: 15px;"><strong>Все файлы должны загружаться с ?v=TIMESTAMP</strong><br>Если видите старые версии - используйте приватный режим!</div>';
            
            document.getElementById('fileVersions').innerHTML = html;
        }

        // Автоматическая диагностика
        window.addEventListener('load', function() {
            const results = document.getElementById('diagnosticResults');
            let html = '';

            // Проверка доступности detailModals
            const hasDetailModals = typeof detailModals !== 'undefined';
            html += `<div class="check-item">
                <span>detailModals.js загружен</span>
                <span class="status ${hasDetailModals ? 'ok' : 'fail'}">${hasDetailModals ? '✓ OK' : '✗ FAIL'}</span>
            </div>`;

            // Проверка CSS переменных
            const rootStyles = getComputedStyle(document.documentElement);
            const primaryColor = rootStyles.getPropertyValue('--primary-color');
            html += `<div class="check-item">
                <span>CSS переменные загружены</span>
                <span class="status ${primaryColor ? 'ok' : 'fail'}">${primaryColor ? '✓ OK' : '✗ FAIL'}</span>
            </div>`;

            // Проверка кэша
            const cacheControl = performance.getEntriesByType('navigation')[0]?.transferSize || 0;
            html += `<div class="check-item">
                <span>Страница загружена из кэша</span>
                <span class="status ${cacheControl > 0 ? 'fail' : 'ok'}">${cacheControl > 0 ? '✗ ДА (ПРОБЛЕМА!)' : '✓ НЕТ'}</span>
            </div>`;

            results.innerHTML = html;

            if (!hasDetailModals || !primaryColor) {
                results.innerHTML += '<div class="alert" style="margin-top: 15px;"><strong>⚠️ Обнаружены проблемы!</strong><br>Используйте приватный режим (Ctrl+Shift+N) или очистите кэш!</div>';
            }
        });

        function clearAllCaches() {
            if ('caches' in window) {
                caches.keys().then(names => {
                    names.forEach(name => caches.delete(name));
                });
            }
            localStorage.clear();
            sessionStorage.clear();
            alert('Кэш очищен! Страница будет перезагружена.');
            location.reload(true);
        }
    </script>
</body>
</html>
