<?php
/**
 * Driver Portal - Notifications Page
 */
?>

<div class="page-header">
    <h1 class="page-title">Мои уведомления</h1>
</div>

<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;">
        <h2 class="card-title" style="margin:0;">Список уведомлений</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <select class="form-select" id="notifications-filter" style="min-width:220px;">
                <option value="all">Все</option>
                <option value="unread">Непрочитанные</option>
            </select>
            <button class="btn btn-secondary btn-small" id="notifications-refresh">Обновить</button>
        </div>
    </div>

    <div class="card-body" style="padding:0;">
        <div id="notifications-list" class="list">
            <div class="list-item" style="padding:16px;">Загрузка...</div>
        </div>

        <div class="empty-state" id="notifications-empty" style="display:none; padding:24px;">
            <div class="empty-state-title">Уведомлений нет</div>
        </div>
    </div>
</div>

<script>
(function() {
    const API_BASE = '/api/drivers-portal.php';

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"]+/g, s => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;' }[s] || s));
    }

    async function getMe() {
        const res = await fetch(`${API_BASE}/drivers/me`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Auth failed');
        return data;
    }

    function formatDate(dt) {
        if (!dt) return '';
        const d = new Date(dt.replace(' ', 'T'));
        if (isNaN(d.getTime())) return dt;
        return d.toLocaleString('ru-RU', { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' });
    }

    function render(items) {
        const list = document.getElementById('notifications-list');
        const empty = document.getElementById('notifications-empty');

        if (!items.length) {
            list.innerHTML = '';
            empty.style.display = 'block';
            return;
        }

        empty.style.display = 'none';
        list.innerHTML = items.map(n => {
            const unread = Number(n.is_read) === 0;
            return `
                <div class="list-item notification-item ${unread ? 'unread' : ''}" data-id="${n.id}" style="display:flex;gap:12px;justify-content:space-between;align-items:flex-start;padding:14px 16px;border-bottom:1px solid var(--border-color);">
                    <div style="min-width:0;">
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <strong style="font-size:14px;">${escapeHtml(n.title || 'Уведомление')}</strong>
                            ${unread ? '<span class="status-badge status-new">Непрочитано</span>' : ''}
                        </div>
                        <div class="text-muted" style="margin-top:6px; font-size:13px; word-break:break-word;">${escapeHtml(n.message || '')}</div>
                        <div class="text-muted" style="margin-top:6px; font-size:12px;">${escapeHtml(formatDate(n.created_at))}</div>
                    </div>
                    <div style="display:flex;gap:8px;flex-shrink:0;">
                        ${unread ? `<button class="btn btn-secondary btn-small" data-action="read">Прочитать</button>` : ''}
                        <button class="btn btn-danger btn-small" data-action="delete">Удалить</button>
                    </div>
                </div>
            `;
        }).join('');

        list.querySelectorAll('[data-action]')?.forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const item = btn.closest('[data-id]');
                const id = item?.getAttribute('data-id');
                if (!id) return;

                const action = btn.getAttribute('data-action');
                btn.disabled = true;
                try {
                    const me = await getMe();
                    if (action === 'read') {
                        await fetch(`${API_BASE}/drivers/${me.id}/notifications/${id}/read`, { method: 'POST' });
                    } else if (action === 'delete') {
                        await fetch(`${API_BASE}/drivers/${me.id}/notifications/${id}`, { method: 'DELETE' });
                    }
                    await load();
                } catch (err) {
                    alert(err.message);
                    btn.disabled = false;
                }
            });
        });
    }

    async function load() {
        const list = document.getElementById('notifications-list');
        list.innerHTML = '<div class="list-item" style="padding:16px;">Загрузка...</div>';

        const filter = document.getElementById('notifications-filter')?.value || 'all';

        const me = await getMe();
        const qs = new URLSearchParams();
        if (filter === 'unread') qs.set('unread', '1');

        const res = await fetch(`${API_BASE}/drivers/${me.id}/notifications?${qs.toString()}`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Failed to load notifications');

        render(data.notifications || []);
    }

    document.getElementById('notifications-filter')?.addEventListener('change', load);
    document.getElementById('notifications-refresh')?.addEventListener('click', load);

    load().catch(e => {
        const list = document.getElementById('notifications-list');
        list.innerHTML = `<div class="list-item" style="padding:16px;">${escapeHtml(e.message)}</div>`;
    });
})();
</script>
