<?php
/**
 * Driver Portal - Profile Page
 */
?>

<div class="page-header">
    <h1 class="page-title">Мой профиль</h1>
</div>

<form id="profile-form" class="card">
    <div class="card-header">
        <h2 class="card-title">Личные данные</h2>
    </div>

    <div class="card-body">
        <div class="profile-top">
            <div class="avatar-block">
                <div class="avatar" id="profile-avatar">
                    <span>👤</span>
                </div>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label class="btn btn-secondary btn-small" for="avatar-upload">Загрузить фото</label>
                    <input type="file" id="avatar-upload" accept="image/*" style="display:none;">
                    <div class="text-muted" style="font-size:12px;">JPG/PNG до 10MB</div>
                </div>
            </div>

            <div class="stats-grid" id="profile-stats">
                <div class="kpi-card">
                    <div class="kpi-label">Рейтинг</div>
                    <div class="kpi-value" id="stat-rating">—</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Завершено</div>
                    <div class="kpi-value" id="stat-completed">—</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Общий заработок</div>
                    <div class="kpi-value" id="stat-income">—</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Средняя оценка</div>
                    <div class="kpi-value" id="stat-avg">—</div>
                </div>
            </div>
        </div>

        <div class="form-grid" style="margin-top: var(--spacing-lg);">
            <div class="form-group">
                <label class="form-label">ФИО</label>
                <input class="form-input" id="full_name" placeholder="Иванов Иван Иванович">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input class="form-input" id="email" type="email" placeholder="mail@example.com">
            </div>
            <div class="form-group">
                <label class="form-label">Телефон</label>
                <input class="form-input" id="phone" placeholder="+7...">
            </div>
            <div class="form-group">
                <label class="form-label">Дата рождения</label>
                <input class="form-input" id="birth_date" type="date">
            </div>
            <div class="form-group">
                <label class="form-label">Место жительства</label>
                <input class="form-input" id="address" placeholder="Город, улица, дом">
            </div>
        </div>

        <div class="divider" style="margin: var(--spacing-lg) 0;"></div>

        <h3 style="margin:0 0 12px 0;">Паспортные данные</h3>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Серия</label>
                <input class="form-input" id="passport_series">
            </div>
            <div class="form-group">
                <label class="form-label">Номер</label>
                <input class="form-input" id="passport_number">
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Кем выдан</label>
                <input class="form-input" id="passport_issued_by">
            </div>
            <div class="form-group">
                <label class="form-label">Дата выдачи</label>
                <input class="form-input" id="passport_issue_date" type="date">
            </div>
        </div>

        <div class="divider" style="margin: var(--spacing-lg) 0;"></div>

        <h3 style="margin:0 0 12px 0;">Водительское удостоверение</h3>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Номер</label>
                <input class="form-input" id="license_number">
            </div>
            <div class="form-group">
                <label class="form-label">Категории</label>
                <input class="form-input" id="license_categories" placeholder="B, C...">
            </div>
            <div class="form-group">
                <label class="form-label">Срок действия</label>
                <input class="form-input" id="license_expiry_date" type="date">
            </div>
        </div>

        <div class="divider" style="margin: var(--spacing-lg) 0;"></div>

        <h3 style="margin:0 0 12px 0;">Документы</h3>
        <div class="documents-grid">
            <div class="doc-card">
                <div class="doc-title">Фото паспорта</div>
                <div class="doc-actions">
                    <button type="button" class="btn btn-secondary btn-small" data-doc-type="passport">Загрузить</button>
                </div>
            </div>
            <div class="doc-card">
                <div class="doc-title">Фото водительского удостоверения</div>
                <div class="doc-actions">
                    <button type="button" class="btn btn-secondary btn-small" data-doc-type="license">Загрузить</button>
                </div>
            </div>
            <div class="doc-card">
                <div class="doc-title">Фото страховки</div>
                <div class="doc-actions">
                    <button type="button" class="btn btn-secondary btn-small" data-doc-type="insurance">Загрузить</button>
                </div>
            </div>
        </div>

        <div class="divider" style="margin: var(--spacing-lg) 0;"></div>

        <h3 style="margin:0 0 12px 0;">Настройки</h3>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Уведомления</label>
                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <label style="display:flex;gap:8px;align-items:center;">
                        <input type="checkbox" id="notify_email"> <span>Email</span>
                    </label>
                    <label style="display:flex;gap:8px;align-items:center;">
                        <input type="checkbox" id="notify_sms"> <span>SMS</span>
                    </label>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Видимость профиля</label>
                <select class="form-select" id="profile_visibility">
                    <option value="public">Публичный</option>
                    <option value="private">Только для компании</option>
                </select>
            </div>
        </div>

        <div class="divider" style="margin: var(--spacing-lg) 0;"></div>

        <h3 style="margin:0 0 12px 0;">Смена пароля</h3>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Текущий пароль</label>
                <input class="form-input" id="current_password" type="password">
            </div>
            <div class="form-group">
                <label class="form-label">Новый пароль</label>
                <input class="form-input" id="new_password" type="password">
            </div>
        </div>
    </div>

    <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="submit" class="btn btn-primary" id="profile-save">Сохранить</button>
    </div>
</form>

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

    async function loadProfile() {
        const me = await getMe();
        const res = await fetch(`${API_BASE}/drivers/${me.id}/profile`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Failed to load profile');

        const d = data.driver;
        document.getElementById('full_name').value = d.full_name || '';
        document.getElementById('email').value = d.email || '';
        document.getElementById('phone').value = d.phone || '';
        document.getElementById('birth_date').value = d.birth_date || '';
        document.getElementById('address').value = d.address || '';

        document.getElementById('passport_series').value = d.passport_series || '';
        document.getElementById('passport_number').value = d.passport_number || '';
        document.getElementById('passport_issued_by').value = d.passport_issued_by || '';
        document.getElementById('passport_issue_date').value = d.passport_issue_date || '';

        document.getElementById('license_number').value = d.license_number || '';
        document.getElementById('license_categories').value = d.license_categories || '';
        document.getElementById('license_expiry_date').value = d.license_expiry_date || '';

        document.getElementById('notify_email').checked = Number(d.notify_email) === 1;
        document.getElementById('notify_sms').checked = Number(d.notify_sms) === 1;
        document.getElementById('profile_visibility').value = d.profile_visibility || 'private';

        document.getElementById('stat-rating').textContent = d.rating ? String(Number(d.rating).toFixed(1)) : '—';
        document.getElementById('stat-completed').textContent = d.completed_applications != null ? String(d.completed_applications) : '—';
        document.getElementById('stat-income').textContent = money(d.total_income || 0);
        document.getElementById('stat-avg').textContent = d.avg_client_rating ? String(Number(d.avg_client_rating).toFixed(1)) : '—';

        const avatar = document.getElementById('profile-avatar');
        if (avatar && d.photo) {
            avatar.innerHTML = `<img src="${d.photo}" alt="Avatar">`;
        }
    }

    async function saveProfile() {
        const me = await getMe();
        const payload = {
            full_name: document.getElementById('full_name').value,
            email: document.getElementById('email').value,
            phone: document.getElementById('phone').value,
            birth_date: document.getElementById('birth_date').value || null,
            address: document.getElementById('address').value,
            passport_series: document.getElementById('passport_series').value,
            passport_number: document.getElementById('passport_number').value,
            passport_issued_by: document.getElementById('passport_issued_by').value,
            passport_issue_date: document.getElementById('passport_issue_date').value || null,
            license_number: document.getElementById('license_number').value,
            license_categories: document.getElementById('license_categories').value,
            license_expiry_date: document.getElementById('license_expiry_date').value || null,
            notify_email: document.getElementById('notify_email').checked ? 1 : 0,
            notify_sms: document.getElementById('notify_sms').checked ? 1 : 0,
            profile_visibility: document.getElementById('profile_visibility').value,
            current_password: document.getElementById('current_password').value,
            new_password: document.getElementById('new_password').value
        };

        const res = await fetch(`${API_BASE}/drivers/${me.id}/profile`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Не удалось сохранить');

        document.getElementById('current_password').value = '';
        document.getElementById('new_password').value = '';

        await loadProfile();
    }

    async function uploadAvatar(file) {
        const me = await getMe();
        const form = new FormData();
        form.append('photo', file);
        const res = await fetch(`${API_BASE}/drivers/${me.id}/photo`, { method: 'POST', body: form });
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Не удалось загрузить');
        await loadProfile();
    }

    async function uploadDocument(type, file, expiry_date = null) {
        const me = await getMe();
        const form = new FormData();
        form.append('document_type', type);
        if (expiry_date) form.append('expiry_date', expiry_date);
        form.append('file', file);

        const res = await fetch(`${API_BASE}/drivers/${me.id}/documents`, { method: 'POST', body: form });
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Не удалось загрузить документ');
    }

    document.getElementById('profile-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('profile-save');
        btn.disabled = true;
        try {
            await saveProfile();
        } catch (err) {
            alert(err.message);
        } finally {
            btn.disabled = false;
        }
    });

    document.getElementById('avatar-upload')?.addEventListener('change', async (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        try {
            await uploadAvatar(file);
        } catch (err) {
            alert(err.message);
        } finally {
            e.target.value = '';
        }
    });

    document.querySelectorAll('[data-doc-type]')?.forEach(btn => {
        btn.addEventListener('click', () => {
            const type = btn.getAttribute('data-doc-type');
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = '.pdf,.jpg,.jpeg,.png';
            input.onchange = async () => {
                const file = input.files && input.files[0];
                if (!file) return;
                try {
                    await uploadDocument(type, file);
                    alert('Документ загружен');
                } catch (err) {
                    alert(err.message);
                }
            };
            input.click();
        });
    });

    loadProfile().catch(e => alert(escapeHtml(e.message)));
})();
</script>
