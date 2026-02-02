<?php
/**
 * Driver Portal - Vehicle Page
 */
?>

<div class="page-header">
    <h1 class="page-title">Мой автомобиль</h1>
</div>

<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;">
        <h2 class="card-title" style="margin:0;">Автомобили</h2>
        <button class="btn btn-secondary btn-small" id="vehicle-refresh">Обновить</button>
    </div>

    <div class="card-body" style="padding:0;">
        <div id="vehicle-list">
            <div style="padding:16px;" class="loading-row">Загрузка...</div>
        </div>

        <div class="empty-state" id="vehicle-empty" style="display:none; padding:24px;">
            <div class="empty-state-title">Автомобиль не назначен</div>
            <div class="empty-state-description">Если это ошибка, обратитесь к диспетчеру.</div>
        </div>
    </div>
</div>

<!-- Vehicle Detail Modal -->
<div id="vehicle-detail-modal" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Детали автомобиля</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body" id="vehicle-detail-content"></div>
        <div class="modal-footer">
            <button class="btn btn-secondary" id="vehicle-close">Закрыть</button>
            <button class="btn btn-primary" id="vehicle-edit">Редактировать</button>
            <button class="btn btn-primary" id="vehicle-save" style="display:none;">Сохранить</button>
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

    async function loadVehicle() {
        const list = document.getElementById('vehicle-list');
        const empty = document.getElementById('vehicle-empty');
        list.innerHTML = '<div style="padding:16px;" class="loading-row">Загрузка...</div>';
        empty.style.display = 'none';

        const me = await getMe();
        const res = await fetch(`${API_BASE}/drivers/${me.id}/vehicle`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Failed to load vehicle');

        if (!data.vehicle) {
            list.innerHTML = '';
            empty.style.display = 'block';
            return;
        }

        const v = data.vehicle;
        list.innerHTML = `
            <div class="list-item clickable" id="vehicle-card" style="padding:16px;border-bottom:1px solid var(--border-color);">
                <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600;">${escapeHtml((v.brand || '') + ' ' + (v.model || ''))}</div>
                        <div class="text-muted" style="margin-top:6px; font-size:13px;">${escapeHtml(v.plate || v.license_plate || '—')} • ${escapeHtml(String(v.year || '—'))} • ${escapeHtml(v.color || '—')}</div>
                    </div>
                    <span class="status-badge status-${escapeHtml(v.status || 'available')}">${escapeHtml(v.status || 'available')}</span>
                </div>
            </div>
        `;

        document.getElementById('vehicle-card')?.addEventListener('click', () => openVehicleModal(v));
    }

    function openModal(id) {
        const m = document.getElementById(id);
        if (!m) return;
        m.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(id) {
        const m = document.getElementById(id);
        if (!m) return;
        m.classList.remove('active');
        document.body.style.overflow = '';
    }

    function renderViewMode(v) {
        return `
            <div class="details-grid">
                <div class="detail-item" style="grid-column:1/-1;">
                    <div class="detail-label">Автомобиль</div>
                    <div class="detail-value">${escapeHtml((v.brand || '') + ' ' + (v.model || ''))}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Номер</div>
                    <div class="detail-value">${escapeHtml(v.plate || v.license_plate || '—')}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Год</div>
                    <div class="detail-value">${escapeHtml(String(v.year || '—'))}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Цвет</div>
                    <div class="detail-value">${escapeHtml(v.color || '—')}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">VIN</div>
                    <div class="detail-value">${escapeHtml(v.vin || '—')}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Пробег</div>
                    <div class="detail-value">${escapeHtml(v.mileage ? String(v.mileage) + ' км' : '—')}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Страховка до</div>
                    <div class="detail-value">${escapeHtml(v.insurance_expiry || '—')}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Места</div>
                    <div class="detail-value">${escapeHtml(String(v.passenger_seats || v.capacity || '—'))}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Класс</div>
                    <div class="detail-value">${escapeHtml(v.class || '—')}</div>
                </div>
            </div>
            <div class="form-group" style="margin-top:16px;">
                <label class="form-label">Фото автомобиля</label>
                <div class="text-muted" style="font-size:13px;">Загрузка фото будет доступна после включения хранения фото автомобилей.</div>
            </div>
        `;
    }

    function renderEditMode(v) {
        return `
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Марка</label>
                    <input class="form-input" id="veh-brand" value="${escapeHtml(v.brand || '')}">
                </div>
                <div class="form-group">
                    <label class="form-label">Модель</label>
                    <input class="form-input" id="veh-model" value="${escapeHtml(v.model || '')}">
                </div>
                <div class="form-group">
                    <label class="form-label">Номер</label>
                    <input class="form-input" id="veh-plate" value="${escapeHtml(v.plate || v.license_plate || '')}">
                </div>
                <div class="form-group">
                    <label class="form-label">Год</label>
                    <input class="form-input" id="veh-year" type="number" value="${escapeHtml(String(v.year || ''))}">
                </div>
                <div class="form-group">
                    <label class="form-label">Цвет</label>
                    <input class="form-input" id="veh-color" value="${escapeHtml(v.color || '')}">
                </div>
                <div class="form-group">
                    <label class="form-label">VIN</label>
                    <input class="form-input" id="veh-vin" value="${escapeHtml(v.vin || '')}">
                </div>
            </div>
            <div class="form-group" style="margin-top:16px;">
                <label class="form-label">Фото автомобиля</label>
                <input type="file" class="form-input" id="veh-photo" accept="image/*">
            </div>
        `;
    }

    function openVehicleModal(vehicle) {
        const modalContent = document.getElementById('vehicle-detail-content');
        const btnEdit = document.getElementById('vehicle-edit');
        const btnSave = document.getElementById('vehicle-save');

        modalContent.dataset.vehicleId = vehicle.id;
        modalContent.dataset.mode = 'view';
        modalContent.dataset.vehicleJson = JSON.stringify(vehicle);

        modalContent.innerHTML = renderViewMode(vehicle);
        btnEdit.style.display = '';
        btnSave.style.display = 'none';

        openModal('vehicle-detail-modal');
    }

    async function saveVehicle() {
        const modalContent = document.getElementById('vehicle-detail-content');
        const vehicle = JSON.parse(modalContent.dataset.vehicleJson || '{}');
        const me = await getMe();

        const payload = {
            brand: document.getElementById('veh-brand')?.value || vehicle.brand,
            model: document.getElementById('veh-model')?.value || vehicle.model,
            plate: document.getElementById('veh-plate')?.value || vehicle.plate,
            year: Number(document.getElementById('veh-year')?.value || vehicle.year || 0) || null,
            color: document.getElementById('veh-color')?.value || vehicle.color,
            vin: document.getElementById('veh-vin')?.value || vehicle.vin
        };

        const res = await fetch(`${API_BASE}/drivers/${me.id}/vehicle/${vehicle.id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Не удалось сохранить');

        closeModal('vehicle-detail-modal');
        await loadVehicle();
    }

    document.getElementById('vehicle-refresh')?.addEventListener('click', loadVehicle);

    document.querySelector('#vehicle-detail-modal .modal-close')?.addEventListener('click', () => closeModal('vehicle-detail-modal'));
    document.getElementById('vehicle-close')?.addEventListener('click', () => closeModal('vehicle-detail-modal'));

    document.getElementById('vehicle-edit')?.addEventListener('click', () => {
        const modalContent = document.getElementById('vehicle-detail-content');
        const vehicle = JSON.parse(modalContent.dataset.vehicleJson || '{}');
        modalContent.dataset.mode = 'edit';
        modalContent.innerHTML = renderEditMode(vehicle);
        document.getElementById('vehicle-edit').style.display = 'none';
        document.getElementById('vehicle-save').style.display = '';
    });

    document.getElementById('vehicle-save')?.addEventListener('click', async () => {
        const btn = document.getElementById('vehicle-save');
        btn.disabled = true;
        try {
            await saveVehicle();
        } catch (e) {
            alert(e.message);
            btn.disabled = false;
        }
    });

    loadVehicle().catch(e => {
        document.getElementById('vehicle-list').innerHTML = `<div style="padding:16px;">${escapeHtml(e.message)}</div>`;
    });
})();
</script>
