<?php
/**
 * Driver Portal - Earnings Page
 */
?>

<div class="page-header">
    <h1 class="page-title">💰 Мои заработки</h1>
    <p class="page-subtitle">Статистика доходов и финансовая отчётность</p>
</div>

<!-- Earnings KPI Cards -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">За этот месяц</div>
        <div class="kpi-value" id="earnings-month">—</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">За всё время</div>
        <div class="kpi-value" id="earnings-total">—</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Завершённых поездок</div>
        <div class="kpi-value" id="earnings-trips">—</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Среднее за поездку</div>
        <div class="kpi-value" id="earnings-avg">—</div>
    </div>
</div>

<!-- Earnings Chart -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">📈 Динамика заработка по месяцам</h2>
    </div>
    <div class="card-body">
        <div class="chart-container" id="earnings-chart">
            <canvas id="earnings-canvas"></canvas>
        </div>
    </div>
</div>

<!-- Earnings Table -->
<div class="card" style="margin-top: var(--spacing-lg);">
    <div class="card-header">
        <h2 class="card-title">📋 История выплат</h2>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Период</th>
                        <th>Поездок</th>
                        <th>Сумма</th>
                        <th>Статус</th>
                        <th>Дата</th>
                    </tr>
                </thead>
                <tbody id="earnings-tbody">
                    <tr>
                        <td colspan="6" style="padding:16px;"><div class="loading-row">Загрузка...</div></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="empty-state" id="earnings-empty" style="display:none; padding:24px;">
            <div class="empty-state-title">Нет данных о заработках</div>
            <div class="empty-state-description">История выплат появится после завершения поездок.</div>
        </div>
    </div>
</div>

<script>
(function() {
    const API_BASE = '/api/drivers-portal.php';

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"]+/g, s => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;' }[s] || s));
    }

    function money(v) {
        const n = Number(v);
        if (!isFinite(n)) return '—';
        return n.toLocaleString('ru-RU') + ' ₽';
    }

    async function getMe() {
        const res = await fetch(`${API_BASE}/drivers/me`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Auth failed');
        return data;
    }

    async function fetchEarnings(driverId) {
        const res = await fetch(`${API_BASE}/drivers/${driverId}/applications?limit=500`);
        return await res.json();
    }

    async function updateKpi(apps) {
        const now = new Date();
        const monthKey = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');

        let monthSum = 0;
        let totalSum = 0;
        let completedTrips = 0;

        apps.forEach(app => {
            const earning = Number(app.driver_earning ?? app.executor_cost ?? 0);
            if (!isFinite(earning) || earning <= 0) return;

            totalSum += earning;

            if (app.status === 'completed') {
                completedTrips++;
            }

            const dt = (app.trip_date || app.created_at || '').toString();
            if (dt.startsWith(monthKey)) monthSum += earning;
        });

        document.getElementById('earnings-month').textContent = money(monthSum);
        document.getElementById('earnings-total').textContent = money(totalSum);
        document.getElementById('earnings-trips').textContent = String(completedTrips);
        document.getElementById('earnings-avg').textContent = completedTrips > 0 ? money(totalSum / completedTrips) : '—';
    }

    async function loadEarnings() {
        try {
            const me = await getMe();
            const data = await fetchEarnings(me.id);

            if (!data.success) throw new Error(data.message || 'Failed to load earnings');

            const apps = data.applications || [];
            updateKpi(apps);
            renderTable(apps);
            renderChart(apps);
        } catch (e) {
            document.getElementById('earnings-tbody').innerHTML = `<tr><td colspan="6" style="padding:16px;"><div class="empty-state"><div class="empty-state-title">Ошибка</div><div class="empty-state-description">${escapeHtml(e.message)}</div></div></td></tr>`;
        }
    }

    function renderTable(apps) {
        const tbody = document.getElementById('earnings-tbody');
        const empty = document.getElementById('earnings-empty');

        const completedApps = apps.filter(a => a.status === 'completed');
        if (!completedApps.length) {
            tbody.innerHTML = '';
            empty.style.display = 'block';
            return;
        }

        empty.style.display = 'none';

        tbody.innerHTML = completedApps.slice(0, 50).map((app, idx) => {
            const earning = Number(app.driver_earning ?? app.executor_cost ?? 0);
            const date = app.trip_date || app.created_at;
            const dateFormatted = date ? new Date(date.replace(' ', 'T')).toLocaleDateString('ru-RU') : '—';

            return `
                <tr>
                    <td>${escapeHtml(app.app_number || String(idx + 1))}</td>
                    <td>${escapeHtml(dateFormatted)}</td>
                    <td>1</td>
                    <td>${escapeHtml(money(earning))}</td>
                    <td><span class="status-badge status-completed">Выплачено</span></td>
                    <td>${escapeHtml(dateFormatted)}</td>
                </tr>
            `;
        }).join('');
    }

    function renderChart(apps) {
        const canvas = document.getElementById('earnings-canvas');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');

        // Group by month
        const monthlyData = {};
        apps.forEach(app => {
            if (app.status !== 'completed') return;

            const earning = Number(app.driver_earning ?? app.executor_cost ?? 0);
            if (!isFinite(earning) || earning <= 0) return;

            const dt = (app.trip_date || app.created_at || '').toString().substring(0, 7);
            if (!monthlyData[dt]) monthlyData[dt] = 0;
            monthlyData[dt] += earning;
        });

        const months = Object.keys(monthlyData).sort().slice(-6);
        const values = months.map(m => monthlyData[m]);

        if (!months.length) {
            ctx.font = '14px Inter, sans-serif';
            ctx.fillStyle = '#b0b0b0';
            ctx.textAlign = 'center';
            ctx.fillText('Недостаточно данных для отображения графика', canvas.width / 2, canvas.height / 2);
            return;
        }

        const maxVal = Math.max(...values) * 1.2;
        const barWidth = 50;
        const gap = 20;
        const startX = 50;
        const startY = canvas.height - 40;

        // Clear canvas
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Draw axes
        ctx.strokeStyle = '#2a2a2a';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(startX, 20);
        ctx.lineTo(startX, startY);
        ctx.lineTo(canvas.width - 20, startY);
        ctx.stroke();

        // Draw bars
        months.forEach((month, i) => {
            const value = values[i];
            const barHeight = (value / maxVal) * (startY - 40);
            const x = startX + i * (barWidth + gap);
            const y = startY - barHeight;

            // Bar gradient
            const gradient = ctx.createLinearGradient(x, y, x, startY);
            gradient.addColorStop(0, '#5181b8');
            gradient.addColorStop(1, '#436699');

            ctx.fillStyle = gradient;
            ctx.fillRect(x, y, barWidth, barHeight);

            // Value label
            ctx.fillStyle = '#ffffff';
            ctx.font = '11px Inter, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(money(value), x + barWidth / 2, y - 8);

            // Month label
            const [year, m] = month.split('-');
            const monthNames = ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'];
            ctx.fillStyle = '#b0b0b0';
            ctx.fillText(monthNames[parseInt(m) - 1] + ' ' + year.slice(2), x + barWidth / 2, startY + 20);
        });
    }

    // Initialize canvas size
    document.addEventListener('DOMContentLoaded', function() {
        const canvas = document.getElementById('earnings-canvas');
        if (canvas) {
            canvas.width = canvas.parentElement.offsetWidth;
            canvas.height = 250;
        }
    });

    loadEarnings();
})();
</script>
