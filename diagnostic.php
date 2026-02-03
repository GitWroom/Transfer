<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Диагностика - TRANSFER CRM</title>
    <link rel="stylesheet" href="/css/theme.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/layout.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/modern.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/animations.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/modals.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/style.css?v=<?php echo time(); ?>">
    <style>
        body {
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        .diagnostic-section {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .diagnostic-section h2 {
            margin-top: 0;
            color: #2563eb;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 10px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 10px;
            margin: 10px 0;
        }
        .info-label {
            font-weight: bold;
            color: #64748b;
        }
        .info-value {
            color: #0f172a;
            font-family: monospace;
        }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .warning { color: #f59e0b; }
        
        /* Test cards */
        .test-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin: 20px 0;
        }
        .test-card {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
        }
        .test-card h4 {
            margin: 0 0 10px 0;
        }
    </style>
</head>
<body>
    <h1>🔍 Диагностика системы</h1>
    
    <div class="diagnostic-section">
        <h2>1. CSS Версии (должны быть с timestamp)</h2>
        <div id="cssVersions"></div>
    </div>

    <div class="diagnostic-section">
        <h2>2. Проверка стилей KPI карточек</h2>
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-value">100</div>
                <div class="kpi-label">Тест 1</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-value">200</div>
                <div class="kpi-label">Тест 2</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-value">300</div>
                <div class="kpi-label">Тест 3</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-value">400</div>
                <div class="kpi-label">Тест 4</div>
            </div>
        </div>
        <button onclick="checkCardStyles('.kpi-card')">Проверить стили KPI</button>
        <div id="kpiResults"></div>
    </div>

    <div class="diagnostic-section">
        <h2>3. Проверка стилей быстрых действий</h2>
        <div class="actions-grid">
            <button class="action-card">
                <i class="fas fa-plus"></i>
                <span>Действие 1</span>
            </button>
            <button class="action-card">
                <i class="fas fa-edit"></i>
                <span>Действие 2</span>
            </button>
            <button class="action-card">
                <i class="fas fa-trash"></i>
                <span>Действие 3</span>
            </button>
            <button class="action-card">
                <i class="fas fa-download"></i>
                <span>Действие 4</span>
            </button>
        </div>
        <button onclick="checkCardStyles('.action-card')">Проверить стили действий</button>
        <div id="actionResults"></div>
    </div>

    <div class="diagnostic-section">
        <h2>4. Тест модального окна</h2>
        <button onclick="testModal(event)" style="padding: 10px 20px; background: #2563eb; color: white; border: none; border-radius: 6px; cursor: pointer;">
            Открыть тестовое модальное окно
        </button>
        <div id="modalResults"></div>
        <div style="margin-top: 20px; padding: 15px; background: #f0f9ff; border-left: 4px solid #2563eb; border-radius: 4px;">
            <h4 style="margin: 0 0 10px 0; color: #2563eb;">Инструкция по проверке:</h4>
            <ol style="margin: 0; padding-left: 20px;">
                <li>Нажмите кнопку "Открыть тестовое модальное окно"</li>
                <li>Модальное окно должно открыться</li>
                <li><strong>Кликните ПО ТЕКСТУ внутри окна</strong> - окно НЕ должно закрыться</li>
                <li>Кликните по СЕРОМУ ФОНУ вне окна - окно ДОЛЖНО закрыться</li>
                <li>Если всё работает так - модалки исправлены! ✅</li>
            </ol>
        </div>
    </div>

    <div class="diagnostic-section">
        <h2>5. Проверка загруженных CSS файлов</h2>
        <div id="loadedCss"></div>
    </div>

    <div class="diagnostic-section">
        <h2>6. Проверка JavaScript</h2>
        <div id="jsCheck"></div>
    </div>

    <!-- Modal -->
    <div id="test-modal" class="modal" style="display: none;">
        <div class="modal-overlay" onclick="closeTestModal()"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Тестовое модальное окно</h3>
                <button class="close-btn" onclick="closeTestModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>Если это окно закрывается автоматически - проблема с event propagation!</p>
                <p><strong>Кликните по этому тексту.</strong> Окно НЕ должно закрываться.</p>
                <button onclick="alert('Клик работает!')">Тестовая кнопка</button>
            </div>
        </div>
    </div>

    <script>
        // Check CSS versions
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('link[rel="stylesheet"]');
            let html = '<ul>';
            links.forEach(link => {
                const hasVersion = link.href.includes('?v=');
                const className = hasVersion ? 'success' : 'error';
                html += `<li class="${className}">${link.href}</li>`;
            });
            html += '</ul>';
            document.getElementById('cssVersions').innerHTML = html;

            // Check loaded CSS
            let loadedHtml = '<ul>';
            for (let sheet of document.styleSheets) {
                try {
                    loadedHtml += `<li>${sheet.href || 'inline styles'}</li>`;
                } catch (e) {
                    loadedHtml += `<li class="error">CORS blocked: ${sheet.href}</li>`;
                }
            }
            loadedHtml += '</ul>';
            document.getElementById('loadedCss').innerHTML = loadedHtml;

            // Check JS
            const jsHtml = `
                <div class="info-grid">
                    <div class="info-label">detailModals:</div>
                    <div class="info-value ${typeof detailModals !== 'undefined' ? 'success' : 'error'}">
                        ${typeof detailModals !== 'undefined' ? '✓ Загружен' : '✗ Не найден'}
                    </div>
                </div>
            `;
            document.getElementById('jsCheck').innerHTML = jsHtml;
        });

        function checkCardStyles(selector) {
            const cards = document.querySelectorAll(selector);
            const resultId = selector === '.kpi-card' ? 'kpiResults' : 'actionResults';
            let html = '<table border="1" style="width: 100%; margin-top: 10px; border-collapse: collapse;">';
            html += '<tr><th>Карточка</th><th>Width</th><th>Min-Width</th><th>Computed Width (px)</th><th>Box-sizing</th></tr>';
            
            cards.forEach((card, i) => {
                const computed = window.getComputedStyle(card);
                const width = computed.width;
                const minWidth = computed.minWidth;
                const boxSizing = computed.boxSizing;
                const cssWidth = card.style.width || computed.getPropertyValue('width');
                
                html += `<tr>
                    <td>Card ${i + 1}</td>
                    <td>${cssWidth}</td>
                    <td>${minWidth}</td>
                    <td>${width}</td>
                    <td>${boxSizing}</td>
                </tr>`;
            });
            
            html += '</table>';
            
            // Check if all widths are equal
            const widths = Array.from(cards).map(c => window.getComputedStyle(c).width);
            const allEqual = widths.every(w => w === widths[0]);
            
            html += `<p style="margin-top: 10px; font-weight: bold; color: ${allEqual ? '#10b981' : '#ef4444'}">
                ${allEqual ? '✓ Все карточки одинаковой ширины!' : '✗ Карточки разной ширины!'}
            </p>`;
            
            document.getElementById(resultId).innerHTML = html;
        }

        function testModal(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            const modal = document.getElementById('test-modal');
            modal.style.display = 'block';
            
            document.getElementById('modalResults').innerHTML = `
                <p class="success" style="margin-top: 10px;">
                    ✓ Модальное окно открыто. Проверьте, закрывается ли оно при клике внутри.
                </p>
            `;
        }

        function closeTestModal() {
            document.getElementById('test-modal').style.display = 'none';
        }
    </script>
</body>
</html>
