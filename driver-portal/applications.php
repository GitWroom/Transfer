<?php
/**
 * Driver Portal - Applications Page
 */
?>

<div class="page-header">
    <h1 class="page-title">Мои заявки</h1>
</div>

<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;">
        <h2 class="card-title" style="margin:0;">Список заявок</h2>
        <div class="filters" style="display:flex;gap:8px;flex-wrap:wrap;">
            <select class="form-select" id="applications-filter-status" style="min-width:200px;">
                <option value="all">Все статусы</option>
                <option value="new">Новые</option>
                <option value="pending">Ожидают</option>
                <option value="in_progress">В работе</option>
                <option value="completed">Завершены</option>
                <option value="cancelled">Отменены</option>
            </select>
        </div>
    </div>

    <div class="card-body" style="padding:0;">
        <div class="table-responsive">
            <table class="data-table" id="applications-table">
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Дата</th>
                        <th>Маршрут</th>
                        <th>Статус</th>
                        <th style="text-align:right;">Стоимость</th>
                    </tr>
                </thead>
                <tbody id="applications-tbody">
                    <tr>
                        <td colspan="5" style="padding:16px;">
                            <div class="loading-row">Загрузка...</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="empty-state" id="applications-empty" style="display:none; padding:24px;">
            <div class="empty-state-title">Заявок нет</div>
            <div class="empty-state-description">Попробуйте изменить фильтр статуса.</div>
        </div>
    </div>
</div>

<script>
(function() {
    const API_BASE = '/api/drivers-portal.php';

    async function getMe() {
        const res = await fetch(`${API_BASE}/drivers/me`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Auth failed');
        return data;
    }

    function formatDate(dt) {
        if (!dt) return '—';
        const d = new Date(dt.replace(' ', 'T'));
        if (isNaN(d.getTime())) return dt;
        return d.toLocaleString('ru-RU', { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' });
    }

    function statusLabel(status) {
        const map = {
            new: 'Новая',
            pending: 'Ожидает',
            in_progress: 'В работе',
            completed: 'Завершена',
            cancelled: 'Отменена'
        };
        return map[status] || status || '—';
    }

    function statusClass(status) {
        return `status-badge status-${status || 'unknown'}`;
    }

    function money(v) {
        const n = Number(v);
        if (!isFinite(n)) return '—';
        return n.toLocaleString('ru-RU') + ' ₽';
    }

    async function fetchApplications(driverId, status) {
        const qs = new URLSearchParams();
        if (status && status !== 'all') qs.set('status', status);
        qs.set('limit', '100');
        const res = await fetch(`${API_BASE}/drivers/${driverId}/applications?${qs.toString()}`);
        return await res.json();
    }

    async function openApplicationModal(driverId, appId) {
        const modalId = 'application-detail-modal';
        const backdrop = document.getElementById(modalId);
        const container = document.getElementById('application-detail-content');

        if (!backdrop || !container) return;

        backdrop.classList.add('active');
        document.body.style.overflow = 'hidden';
        container.innerHTML = '<div class="loading-overlay" style="position:relative;min-height:120px;"><div class="spinner"></div></div>';

        try {
            const res = await fetch(`${API_BASE}/drivers/${driverId}/applications/${appId}`);
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to load application');

            function renderView() {
                const canComplete = data.status === 'in_progress';
                container.innerHTML = `
                    <div class="details-grid">
                        <div class="detail-item">
                            <div class="detail-label">Номер</div>
                            <div class="detail-value">${escapeHtml(data.app_number || '—')}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Дата поездки</div>
                            <div class="detail-value">${escapeHtml(formatDate(data.trip_date))}</div>
                        </div>
                        <div class="detail-item" style="grid-column:1/-1;">
                            <div class="detail-label">Маршрут</div>
                            <div class="detail-value">${escapeHtml((data.point_a_address || '—') + ' → ' + (data.point_b_address || '—'))}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Статус</div>
                            <div class="detail-value"><span class="${statusClass(data.status)}">${escapeHtml(statusLabel(data.status))}</span></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Стоимость</div>
                            <div class="detail-value">${escapeHtml(money(data.customer_cost || data.order_amount || 0))}</div>
                        </div>
                        <div class="detail-item" style="grid-column:1/-1;">
                            <div class="detail-label">Комментарий</div>
                            <div class="detail-value">${escapeHtml(data.notes || '—')}</div>
                        </div>
                    </div>
                    <div class="modal-actions" style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
                        ${canComplete ? `<button class="btn btn-primary" id="complete-application-btn">Завершить заявку</button>` : ''}
                        <button class="btn btn-primary" id="edit-application-btn">Редактировать</button>
                        <button class="btn btn-secondary" id="close-application-btn">Закрыть</button>
                    </div>
                `;

                document.getElementById('close-application-btn')?.addEventListener('click', () => {
                    backdrop.classList.remove('active');
                    document.body.style.overflow = '';
                });

                document.getElementById('edit-application-btn')?.addEventListener('click', () => renderEdit());

                document.getElementById('complete-application-btn')?.addEventListener('click', async () => {
                    const btn = document.getElementById('complete-application-btn');
                    btn.disabled = true;
                    try {
                        const r = await fetch(`${API_BASE}/drivers/${driverId}/applications/${appId}/complete`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' }
                        });
                        if (!(await r.json()).success) throw new Error('Failed to complete');
                        backdrop.classList.remove('active');
                        document.body.style.overflow = '';
                        await load();
                    } catch (e) {
                        alert(e.message);
                        btn.disabled = false;
                    }
                });
            }

            function renderEdit() {
                container.innerHTML = `
                    <div class="form-grid">
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Адрес А</label>
                            <input class="form-input" id="edit-app-point-a" value="${escapeHtml(data.point_a_address || '')}">
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Адрес Б</label>
                            <input class="form-input" id="edit-app-point-b" value="${escapeHtml(data.point_b_address || '')}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Имя клиента</label>
                            <input class="form-input" id="edit-app-customer-name" value="${escapeHtml(data.customer_name || '')}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Телефон клиента</label>
                            <input class="form-input" id="edit-app-customer-phone" value="${escapeHtml(data.customer_phone || '')}">
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Комментарий</label>
                            <textarea class="form-textarea" id="edit-app-notes" rows="3">${escapeHtml(data.notes || '')}</textarea>
                        </div>
                    </div>
                    <div class="modal-actions" style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
                        <button class="btn btn-primary" id="save-application-btn">Сохранить</button>
                        <button class="btn btn-secondary" id="cancel-edit-app-btn">Отмена</button>
                    </div>
                `;

                document.getElementById('cancel-edit-app-btn')?.addEventListener('click', () => renderView());

                document.getElementById('save-application-btn')?.addEventListener('click', async () => {
                    const btn = document.getElementById('save-application-btn');
                    btn.disabled = true;
                    try {
                        const payload = {
                            point_a_address: document.getElementById('edit-app-point-a').value,
                            point_b_address: document.getElementById('edit-app-point-b').value,
                            customer_name: document.getElementById('edit-app-customer-name').value,
                            customer_phone: document.getElementById('edit-app-customer-phone').value,
                            notes: document.getElementById('edit-app-notes').value
                        };
                        const r = await fetch(`${API_BASE}/drivers/${driverId}/applications/${appId}`, {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(payload)
                        });
                        if (!(await r.json()).success) throw new Error('Failed to save');
                        backdrop.classList.remove('active');
                        document.body.style.overflow = '';
                        await load();
                    } catch (e) {
                        alert(e.message);
                        btn.disabled = false;
                    }
                });
            }

            renderView();

        } catch (e) {
            container.innerHTML = `<div class="empty-state" style="padding:18px;"><div class="empty-state-title">Ошибка</div><div class="empty-state-description">${escapeHtml(e.message)}</div></div>`;
        }
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"]+/g, s => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;' }[s] || s));
    }

    async function load() {
        const tbody = document.getElementById('applications-tbody');
        const empty = document.getElementById('applications-empty');
        const status = document.getElementById('applications-filter-status')?.value || 'all';

        if (!tbody) return;
        tbody.innerHTML = `<tr><td colspan="5" style="padding:16px;"><div class="loading-row">Загрузка...</div></td></tr>`;
        if (empty) empty.style.display = 'none';

        try {
            const me = await getMe();
            const data = await fetchApplications(me.id, status);
            if (!data.success) throw new Error(data.message || 'Failed to load applications');

            const apps = data.applications || [];
            if (!apps.length) {
                tbody.innerHTML = '';
                if (empty) empty.style.display = 'block';
                return;
            }

            tbody.innerHTML = apps.map(app => {
                const route = `${app.point_a_address || ''} → ${app.point_b_address || ''}`.trim();
                return `
                    <tr class="clickable-row" data-app-id="${app.id}">
                        <td>${escapeHtml(app.app_number || app.id)}</td>
                        <td>${escapeHtml(formatDate(app.trip_date || app.created_at))}</td>
                        <td>${escapeHtml(route || '—')}</td>
                        <td><span class="${statusClass(app.status)}">${escapeHtml(statusLabel(app.status))}</span></td>
                        <td style="text-align:right;">${escapeHtml(money(app.customer_cost || 0))}</td>
                    </tr>
                `;
            }).join('');

            tbody.querySelectorAll('tr[data-app-id]').forEach(row => {
                row.addEventListener('click', async () => {
                    const appId = row.getAttribute('data-app-id');
                    const me = await getMe();
                    await openApplicationModal(me.id, appId);
                });
            });
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="5" style="padding:16px;"><div class="empty-state"><div class="empty-state-title">Ошибка</div><div class="empty-state-description">${escapeHtml(e.message)}</div></div></td></tr>`;
        }
    }

    document.getElementById('applications-filter-status')?.addEventListener('change', load);

    load();
})();
</script>
