<?php
/**
 * Driver Portal - Dashboard
 */
?>

<div class="page-header">
    <h1 class="page-title">Главная</h1>
    <p class="page-subtitle">Ваши показатели и быстрые действия</p>
</div>

<!-- KPI Cards -->
<div class="kpi-grid" id="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Все заявки</div>
        <div class="kpi-value" id="kpi-total">—</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Новые заявки</div>
        <div class="kpi-value" id="kpi-new">—</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Мой заработок за месяц</div>
        <div class="kpi-value" id="kpi-month">—</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Мой заработок за всё время</div>
        <div class="kpi-value" id="kpi-all">—</div>
    </div>
</div>

<!-- Quick Actions (Status) -->
<div class="card" style="margin-top: var(--spacing-lg);">
    <div class="card-header">
        <h2 class="card-title">Быстрые действия</h2>
    </div>
    <div class="card-body">
        <div class="actions-grid">
            <button class="btn btn-primary" data-driver-status="online">На линии</button>
            <button class="btn btn-secondary" data-driver-status="vacation">В отпуске</button>
            <button class="btn btn-secondary" data-driver-status="sick_leave">На больничном</button>
            <button class="btn btn-tertiary" id="share-location-btn">Поделиться местоположением</button>
        </div>
        <div class="text-muted" style="margin-top: 10px; font-size: 13px;">
            Текущий статус: <span id="current-status">—</span>
        </div>
    </div>
</div>

<!-- Recent Applications -->
<div class="card" style="margin-top: var(--spacing-lg);">
    <div class="card-header" style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;">
        <h2 class="card-title" style="margin:0;">Последние заявки</h2>
        <a href="?page=applications" class="btn btn-secondary btn-small">Все заявки</a>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Дата</th>
                        <th>Маршрут</th>
                        <th>Статус</th>
                        <th style="text-align:right;">Стоимость</th>
                    </tr>
                </thead>
                <tbody id="recent-apps">
                    <tr>
                        <td colspan="5" style="padding:16px;"><div class="loading-row">Загрузка...</div></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="empty-state" id="recent-empty" style="display:none; padding:24px;">
            <div class="empty-state-title">Заявок нет</div>
            <div class="empty-state-description">Как только появятся заявки, они будут отображены здесь.</div>
        </div>
    </div>
</div>

<!-- Share Location Modal -->
<div id="share-location-modal" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Поделиться местоположением</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <p class="text-muted" style="margin-top:0;">
                Скопируйте ссылку или покажите QR-код диспетчеру.
            </p>

            <div class="form-group">
                <label class="form-label">Ссылка</label>
                <div style="display:flex; gap:8px;">
                    <input class="form-input" id="share-location-link" readonly value="">
                    <button class="btn btn-secondary" id="copy-location-link">Скопировать</button>
                </div>
            </div>

            <div class="form-group" style="margin-top:16px;">
                <label class="form-label">QR-код</label>
                <div class="qr-wrap" style="display:flex;justify-content:center; padding:12px; background: var(--bg-tertiary); border:1px solid var(--border-color); border-radius: var(--radius);">
                    <img id="share-location-qr" alt="QR" style="max-width:220px; width:100%; height:auto;">
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" id="close-share-modal">Закрыть</button>
        </div>
    </div>
</div>

<script>
(function() {
    const API_BASE = '/api/drivers-portal.php';

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"]+/g, s => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;' }[s] || s));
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

    function statusMapForHeader(status) {
        const map = {
            online: 'На линии',
            vacation: 'В отпуске',
            sick_leave: 'На больничном',
            off_duty: 'Выходной'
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

    async function getMe() {
        const res = await fetch(`${API_BASE}/drivers/me`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Auth failed');
        return data;
    }

    async function fetchAllApplications(driverId) {
        const res = await fetch(`${API_BASE}/drivers/${driverId}/applications?limit=200`);
        return await res.json();
    }

    async function updateKpi() {
        const me = await getMe();
        document.getElementById('current-status').textContent = statusMapForHeader(me.driver_status);

        const data = await fetchAllApplications(me.id);
        if (!data.success) throw new Error(data.message || 'Failed to load applications');

        const apps = data.applications || [];
        const total = apps.length;
        const newCount = apps.filter(a => a.status === 'new' || a.status === 'pending').length;

        document.getElementById('kpi-total').textContent = String(total);
        document.getElementById('kpi-new').textContent = String(newCount);

        const now = new Date();
        const monthKey = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');

        let monthSum = 0;
        let allSum = 0;
        apps.forEach(a => {
            const earning = Number(a.driver_earning ?? a.executor_cost ?? 0);
            if (!isFinite(earning) || earning <= 0) return;
            allSum += earning;
            const dt = (a.trip_date || a.created_at || '').toString();
            if (dt.startsWith(monthKey)) monthSum += earning;
        });

        document.getElementById('kpi-month').textContent = money(monthSum);
        document.getElementById('kpi-all').textContent = money(allSum);
    }

    async function loadRecent() {
        const tbody = document.getElementById('recent-apps');
        const empty = document.getElementById('recent-empty');
        tbody.innerHTML = `<tr><td colspan="5" style="padding:16px;"><div class="loading-row">Загрузка...</div></td></tr>`;
        empty.style.display = 'none';

        try {
            const me = await getMe();
            const res = await fetch(`${API_BASE}/drivers/${me.id}/applications?limit=10&sort_by=date_desc`);
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to load applications');

            const apps = data.applications || [];
            if (!apps.length) {
                tbody.innerHTML = '';
                empty.style.display = 'block';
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
                    </div>
                    <div class="modal-actions" style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
                        <button class="btn btn-primary" id="edit-application-btn">Редактировать</button>
                        <button class="btn btn-secondary" id="close-application-btn">Закрыть</button>
                    </div>
                `;

                document.getElementById('close-application-btn')?.addEventListener('click', () => {
                    backdrop.classList.remove('active');
                    document.body.style.overflow = '';
                });

                document.getElementById('edit-application-btn')?.addEventListener('click', () => renderEdit());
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
                        await loadRecent();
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

    async function setDriverStatus(status) {
        const me = await getMe();
        const res = await fetch(`${API_BASE}/drivers/${me.id}/status`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ driver_status: status })
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Не удалось изменить статус');

        document.getElementById('current-status').textContent = statusMapForHeader(status);

        const statusEl = document.getElementById('driver-status');
        if (statusEl) statusEl.textContent = statusMapForHeader(status);
    }

    function openModal(modalId) {
        const m = document.getElementById(modalId);
        if (!m) return;
        m.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modalId) {
        const m = document.getElementById(modalId);
        if (!m) return;
        m.classList.remove('active');
        document.body.style.overflow = '';
    }

    function buildShareLink(lat, lng) {
        const base = window.location.origin + '/driver-location.php';
        const u = new URL(base);
        u.searchParams.set('driver_id', 'me');
        u.searchParams.set('lat', String(lat));
        u.searchParams.set('lng', String(lng));
        u.searchParams.set('t', String(Date.now()));
        return u.toString();
    }

    async function openShareLocation() {
        const linkInput = document.getElementById('share-location-link');
        const qrImg = document.getElementById('share-location-qr');

        openModal('share-location-modal');

        if (!navigator.geolocation) {
            const fallback = window.location.href;
            linkInput.value = fallback;
            qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=${encodeURIComponent(fallback)}`;
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const link = buildShareLink(pos.coords.latitude, pos.coords.longitude);
                linkInput.value = link;
                qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=${encodeURIComponent(link)}`;
            },
            () => {
                const fallback = window.location.href;
                linkInput.value = fallback;
                qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=${encodeURIComponent(fallback)}`;
            },
            { enableHighAccuracy: true, timeout: 8000 }
        );
    }

    document.querySelectorAll('[data-driver-status]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const status = btn.getAttribute('data-driver-status');
            btn.disabled = true;
            try {
                await setDriverStatus(status);
            } catch (e) {
                alert(e.message);
            } finally {
                btn.disabled = false;
            }
        });
    });

    document.getElementById('share-location-btn')?.addEventListener('click', openShareLocation);

    document.querySelector('#share-location-modal .modal-close')?.addEventListener('click', () => closeModal('share-location-modal'));
    document.getElementById('close-share-modal')?.addEventListener('click', () => closeModal('share-location-modal'));

    document.getElementById('copy-location-link')?.addEventListener('click', async () => {
        const v = document.getElementById('share-location-link')?.value || '';
        if (!v) return;
        try {
            await navigator.clipboard.writeText(v);
        } catch (_) {
            const inp = document.getElementById('share-location-link');
            inp.focus();
            inp.select();
            document.execCommand('copy');
        }
    });

    Promise.all([updateKpi(), loadRecent()]).catch(() => {});
})();
</script>
