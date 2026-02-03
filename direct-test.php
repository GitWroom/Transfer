<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>DIRECT TEST - NO CACHE</title>
    
    <!-- ПРЯМАЯ ЗАГРУЗКА CSS -->
    <link rel="stylesheet" href="/css/theme.css?nocache=<?php echo rand(100000, 999999); ?>">
    <link rel="stylesheet" href="/css/layout.css?nocache=<?php echo rand(100000, 999999); ?>">
    <link rel="stylesheet" href="/css/modern.css?nocache=<?php echo rand(100000, 999999); ?>">
    <link rel="stylesheet" href="/css/animations.css?nocache=<?php echo rand(100000, 999999); ?>">
    <link rel="stylesheet" href="/css/modals.css?nocache=<?php echo rand(100000, 999999); ?>">
    <link rel="stylesheet" href="/css/responsive.css?nocache=<?php echo rand(100000, 999999); ?>">
    <link rel="stylesheet" href="/css/style.css?nocache=<?php echo rand(100000, 999999); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        body {
            padding: 40px;
            background: #f5f5f5;
            font-family: Arial, sans-serif;
        }
        .test-container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .status-block {
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            font-weight: bold;
        }
        .status-ok { background: #d1fae5; color: #065f46; }
        .status-fail { background: #fee2e2; color: #991b1b; }
        h1 { color: #dc2626; margin-bottom: 30px; }
        h2 { color: #2563eb; margin-top: 30px; }
        .code { background: #1e293b; color: #10b981; padding: 15px; border-radius: 6px; font-family: monospace; margin: 10px 0; }
        .test-section { margin: 30px 0; padding: 20px; background: #f8fafc; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        table th, table td { padding: 12px; text-align: left; border: 1px solid #e2e8f0; }
        table th { background: #f1f5f9; font-weight: 600; }
        button { 
            padding: 12px 24px; 
            margin: 5px; 
            border: none; 
            border-radius: 6px; 
            font-size: 14px; 
            font-weight: bold; 
            cursor: pointer; 
            transition: all 0.3s;
        }
        .btn-primary { background: #2563eb; color: white; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-success { background: #10b981; color: white; }
        .btn-success:hover { background: #059669; }
    </style>
</head>
<body>
    <div class="test-container">
        <h1>🔥 ПРЯМОЙ ТЕСТ БЕЗ КЭША</h1>
        <p><strong>Время генерации:</strong> <?php echo date('d.m.Y H:i:s'); ?></p>
        <p><strong>Random ID:</strong> <?php echo rand(100000, 999999); ?></p>

        <div id="diagnosticStatus"></div>

        <!-- ТЕСТ 1: CSS ПЕРЕМЕННЫЕ -->
        <div class="test-section">
            <h2>ТЕСТ 1: CSS Переменные</h2>
            <div id="cssTest"></div>
        </div>

        <!-- ТЕСТ 2: KPI КАРТОЧКИ -->
        <div class="test-section">
            <h2>ТЕСТ 2: KPI Карточки (должны быть одинаковой ширины)</h2>
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-icon modern-blue"><i class="fas fa-check"></i></div>
                    <div class="kpi-label">Тест 1</div>
                    <div class="kpi-value">100</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon modern-green"><i class="fas fa-check"></i></div>
                    <div class="kpi-label">Тест 2</div>
                    <div class="kpi-value">200</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon modern-orange"><i class="fas fa-check"></i></div>
                    <div class="kpi-label">Тест 3</div>
                    <div class="kpi-value">300</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon modern-red"><i class="fas fa-check"></i></div>
                    <div class="kpi-label">Тест 4</div>
                    <div class="kpi-value">400</div>
                </div>
            </div>
            <button class="btn-primary" onclick="checkKPIWidth()">Проверить ширину KPI</button>
            <div id="kpiResults"></div>
        </div>

        <!-- ТЕСТ 3: БЫСТРЫЕ ДЕЙСТВИЯ -->
        <div class="test-section">
            <h2>ТЕСТ 3: Быстрые действия (должны быть одинаковой ширины)</h2>
            <div class="actions-grid">
                <button class="action-card" type="button"><i class="fas fa-plus"></i> Действие 1</button>
                <button class="action-card" type="button"><i class="fas fa-edit"></i> Действие 2</button>
                <button class="action-card" type="button"><i class="fas fa-trash"></i> Действие 3</button>
                <button class="action-card" type="button"><i class="fas fa-download"></i> Действие 4</button>
            </div>
            <button class="btn-primary" onclick="checkActionsWidth()">Проверить ширину действий</button>
            <div id="actionsResults"></div>
        </div>

        <!-- ТЕСТ 4: МОДАЛЬНОЕ ОКНО -->
        <div class="test-section">
            <h2>ТЕСТ 4: Модальное окно</h2>
            <button class="btn-danger" onclick="testModal(event)">Открыть модальное окно</button>
            <div id="modalResults"></div>
        </div>

        <!-- ТЕСТ 5: ЗАГРУЗКА ФАЙЛОВ -->
        <div class="test-section">
            <h2>ТЕСТ 5: Проверка загрузки файлов</h2>
            <button class="btn-success" onclick="checkLoadedFiles()">Проверить загруженные файлы</button>
            <div id="filesResults"></div>
        </div>
    </div>

    <!-- МОДАЛЬНОЕ ОКНО -->
    <div id="detail-modal" class="modal fade" style="display: none;">
        <div class="modal-overlay" onclick="closeModal()"></div>
        <div class="modal-container" onclick="event.stopPropagation()">
            <div class="modal-header">
                <h3>Тестовое модальное окно</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p style="padding: 20px;">
                    <strong>ТЕСТ:</strong> Кликните по этому тексту - окно НЕ должно закрываться!<br><br>
                    Если окно закрылось - проблема с event propagation НЕ исправлена.
                </p>
                <button class="btn-primary" onclick="alert('Работает!')">Тест кнопки</button>
            </div>
        </div>
    </div>

    <!-- ПРЯМАЯ ЗАГРУЗКА JS -->
    <script src="/js/detail-modals.js?nocache=<?php echo rand(100000, 999999); ?>"></script>
    
    <script>
        // Автоматическая диагностика
        window.addEventListener('load', function() {
            runDiagnostics();
        });

        function runDiagnostics() {
            const status = document.getElementById('diagnosticStatus');
            let results = [];

            // 1. Проверка detailModals
            const hasDetailModals = typeof detailModals !== 'undefined';
            results.push({
                name: 'detailModals.js загружен',
                status: hasDetailModals,
                message: hasDetailModals ? 'OK - Файл загружен корректно' : 'FAIL - Файл НЕ загружен или ошибка'
            });

            // 2. Проверка CSS переменных
            const rootStyles = getComputedStyle(document.documentElement);
            const primaryColor = rootStyles.getPropertyValue('--primary-color');
            const bgPrimary = rootStyles.getPropertyValue('--bg-primary');
            results.push({
                name: 'CSS переменные',
                status: !!primaryColor,
                message: primaryColor ? `OK - --primary-color: ${primaryColor}` : 'FAIL - CSS переменные не загружены'
            });

            // 3. Проверка grid классов
            const kpiGrid = document.querySelector('.kpi-grid');
            const gridDisplay = kpiGrid ? window.getComputedStyle(kpiGrid).display : 'none';
            results.push({
                name: 'CSS Grid (kpi-grid)',
                status: gridDisplay === 'grid',
                message: `Display: ${gridDisplay} (должно быть 'grid')`
            });

            // 4. Проверка stopPropagation в detailModals
            let hasStopProp = false;
            if (hasDetailModals && detailModals.openApplication) {
                const fnString = detailModals.openApplication.toString();
                hasStopProp = fnString.includes('stopPropagation');
            }
            results.push({
                name: 'stopPropagation в openApplication',
                status: hasStopProp,
                message: hasStopProp ? 'OK - Найден в коде' : 'FAIL - НЕ найден'
            });

            // Вывод результатов
            let html = '<table><thead><tr><th>Тест</th><th>Статус</th><th>Детали</th></tr></thead><tbody>';
            let allOK = true;
            
            results.forEach(r => {
                allOK = allOK && r.status;
                html += `<tr>
                    <td>${r.name}</td>
                    <td class="status-${r.status ? 'ok' : 'fail'}">${r.status ? '✓ OK' : '✗ FAIL'}</td>
                    <td>${r.message}</td>
                </tr>`;
            });
            
            html += '</tbody></table>';
            
            if (allOK) {
                html = '<div class="status-block status-ok">✅ ВСЕ ТЕСТЫ ПРОЙДЕНЫ! Файлы загружены корректно.</div>' + html;
            } else {
                html = '<div class="status-block status-fail">❌ ТЕСТЫ НЕ ПРОЙДЕНЫ! Обнаружены проблемы.</div>' + html;
            }
            
            status.innerHTML = html;

            // CSS Test детали
            document.getElementById('cssTest').innerHTML = `
                <div class="code">
                    --primary-color: ${primaryColor || 'НЕ НАЙДЕНА'}<br>
                    --bg-primary: ${bgPrimary || 'НЕ НАЙДЕНА'}<br>
                    .kpi-grid display: ${gridDisplay}
                </div>
            `;
        }

        function checkKPIWidth() {
            const cards = document.querySelectorAll('.kpi-card');
            let html = '<table><thead><tr><th>Карточка</th><th>Computed Width</th><th>CSS Width</th><th>Box-sizing</th></tr></thead><tbody>';
            
            const widths = [];
            cards.forEach((card, i) => {
                const computed = window.getComputedStyle(card);
                const width = computed.width;
                const cssWidth = computed.getPropertyValue('width');
                const boxSizing = computed.boxSizing;
                widths.push(parseFloat(width));
                
                html += `<tr>
                    <td>KPI ${i + 1}</td>
                    <td>${width}</td>
                    <td>${cssWidth}</td>
                    <td>${boxSizing}</td>
                </tr>`;
            });
            html += '</tbody></table>';
            
            const allSame = widths.every(w => Math.abs(w - widths[0]) < 1);
            if (allSame) {
                html = '<div class="status-block status-ok">✅ Все карточки ОДИНАКОВОЙ ширины!</div>' + html;
            } else {
                html = '<div class="status-block status-fail">❌ Карточки РАЗНОЙ ширины!</div>' + html;
            }
            
            document.getElementById('kpiResults').innerHTML = html;
        }

        function checkActionsWidth() {
            const cards = document.querySelectorAll('.action-card');
            let html = '<table><thead><tr><th>Кнопка</th><th>Computed Width</th><th>CSS Width</th><th>Box-sizing</th></tr></thead><tbody>';
            
            const widths = [];
            cards.forEach((card, i) => {
                const computed = window.getComputedStyle(card);
                const width = computed.width;
                const cssWidth = computed.getPropertyValue('width');
                const boxSizing = computed.boxSizing;
                widths.push(parseFloat(width));
                
                html += `<tr>
                    <td>Действие ${i + 1}</td>
                    <td>${width}</td>
                    <td>${cssWidth}</td>
                    <td>${boxSizing}</td>
                </tr>`;
            });
            html += '</tbody></table>';
            
            const allSame = widths.every(w => Math.abs(w - widths[0]) < 1);
            if (allSame) {
                html = '<div class="status-block status-ok">✅ Все кнопки ОДИНАКОВОЙ ширины!</div>' + html;
            } else {
                html = '<div class="status-block status-fail">❌ Кнопки РАЗНОЙ ширины!</div>' + html;
            }
            
            document.getElementById('actionsResults').innerHTML = html;
        }

        function testModal(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            const modal = document.getElementById('detail-modal');
            modal.style.display = 'flex';
            
            document.getElementById('modalResults').innerHTML = '<div class="status-block status-ok">✅ Модальное окно открыто. Проверьте: кликните по тексту внутри - окно НЕ должно закрываться.</div>';
        }

        function closeModal() {
            document.getElementById('detail-modal').style.display = 'none';
        }

        function checkLoadedFiles() {
            const resources = performance.getEntriesByType('resource');
            const cssFiles = resources.filter(r => r.name.includes('.css'));
            const jsFiles = resources.filter(r => r.name.includes('.js'));
            
            let html = '<h3>CSS Файлы:</h3><table><thead><tr><th>Файл</th><th>Размер</th><th>Статус</th></tr></thead><tbody>';
            cssFiles.forEach(f => {
                const name = f.name.split('/').pop();
                const size = f.transferSize > 0 ? (f.transferSize / 1024).toFixed(2) + ' KB' : 'из кэша';
                const status = f.transferSize > 0 ? 'Загружен' : 'Кэш';
                html += `<tr><td>${name}</td><td>${size}</td><td>${status}</td></tr>`;
            });
            html += '</tbody></table>';
            
            html += '<h3>JS Файлы:</h3><table><thead><tr><th>Файл</th><th>Размер</th><th>Статус</th></tr></thead><tbody>';
            jsFiles.forEach(f => {
                const name = f.name.split('/').pop();
                const size = f.transferSize > 0 ? (f.transferSize / 1024).toFixed(2) + ' KB' : 'из кэша';
                const status = f.transferSize > 0 ? 'Загружен' : 'Кэш';
                html += `<tr><td>${name}</td><td>${size}</td><td>${status}</td></tr>`;
            });
            html += '</tbody></table>';
            
            document.getElementById('filesResults').innerHTML = html;
        }
    </script>
</body>
</html>
