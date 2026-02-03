/**
 * Modal windows (VK-style)
 * - openModal / closeModal
 * - AJAX form submissions via /api/* endpoints
 * - Inline validation + toast notifications
 */

(function () {
    const modalStack = [];

    function getModal(modalId) {
        return document.getElementById(modalId);
    }

    function getOpenModals() {
        return modalStack.map(getModal).filter(Boolean);
    }

    function lockBody() {
        document.body.style.overflow = 'hidden';
    }

    function unlockBodyIfNoModals() {
        if (getOpenModals().length === 0) {
            document.body.style.overflow = '';
        }
    }

    function clearFormErrors(form) {
        if (!form) return;
        form.querySelectorAll('.form-error').forEach((el) => el.remove());
        form.querySelectorAll('.form-group.has-error').forEach((el) => el.classList.remove('has-error'));
    }

    function setFieldError(fieldEl, message) {
        if (!fieldEl) return;
        const group = fieldEl.closest('.form-group') || fieldEl.parentElement;
        if (group) group.classList.add('has-error');

        const error = document.createElement('div');
        error.className = 'form-error';
        error.textContent = message;

        // place after control
        const container = fieldEl.closest('.input-with-action') || fieldEl;
        container.insertAdjacentElement('afterend', error);
    }

    function setSubmitLoading(button, loading) {
        if (!button) return;
        const loadingText = button.getAttribute('data-loading-text') || 'Загрузка...';

        if (loading) {
            if (!button.dataset.originalHtml) {
                button.dataset.originalHtml = button.innerHTML;
            }
            button.disabled = true;
            button.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${loadingText}`;
        } else {
            button.disabled = false;
            if (button.dataset.originalHtml) {
                button.innerHTML = button.dataset.originalHtml;
            }
        }
    }

    function isValidEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value || '').trim());
    }

    function isValidPhone(value) {
        // accepts +7..., 8..., and formatted strings
        const digits = String(value || '').replace(/\D/g, '');
        return digits.length >= 10;
    }

    async function loadCompanies() {
        const byList = await window.api.get('/api/companies.php?list=1').catch(() => null);
        if (byList && byList.success) return byList.items || byList.companies || [];

        const byAction = await window.api.get('/api/companies.php?action=list').catch(() => null);
        if (byAction && byAction.success) return byAction.items || byAction.companies || [];

        return [];
    }

    async function loadDrivers() {
        const res = await window.api.get('/api/drivers.php?list=1').catch(() => null);
        return (res && res.success) ? (res.items || res.drivers || []) : [];
    }

    async function loadVehicles() {
        const res = await window.api.get('/api/vehicles.php?list=1').catch(() => null);
        return (res && res.success) ? (res.items || res.vehicles || []) : [];
    }

    async function loadUsers() {
        const res = await window.api.get('/api/users.php?list=1').catch(() => null);
        return (res && res.success) ? (res.items || res.users || []) : [];
    }

    function populateSelect(select, items, { valueKey = 'id', labelKey = 'name', keepFirstOption = true } = {}) {
        if (!select) return;
        const first = keepFirstOption ? select.querySelector('option:first-child') : null;
        select.innerHTML = '';
        if (first) select.appendChild(first);

        items.forEach((item) => {
            const opt = document.createElement('option');
            opt.value = item[valueKey];
            opt.textContent = item[labelKey];
            select.appendChild(opt);
        });
    }

    function addOptionToSelect(select, { value, label, selectIt = false }) {
        if (!select) return;
        const opt = document.createElement('option');
        opt.value = value;
        opt.textContent = label;
        select.appendChild(opt);
        if (selectIt) {
            select.value = String(value);
        }
    }

    async function hydrateModal(modalId) {
        const modal = getModal(modalId);
        if (!modal) return;

        const companySelects = modal.querySelectorAll('select[name="company_id"], select[name="customer_company_id"], select[name="executor_company_id"]');
        const driverSelects = modal.querySelectorAll('select[name="driver_id"]');
        const vehicleSelects = modal.querySelectorAll('select[name="vehicle_id"]');
        const userSelects = modal.querySelectorAll('select[name="user_id"], select[name="created_by"], select[name="updated_by"]');

        if (companySelects.length) {
            const companies = await loadCompanies();
            companySelects.forEach((select) => populateSelect(select, companies, { valueKey: 'id', labelKey: 'name', keepFirstOption: true }));
        }

        if (driverSelects.length) {
            const drivers = await loadDrivers();
            driverSelects.forEach((select) => populateSelect(select, drivers, { valueKey: 'id', labelKey: 'name', keepFirstOption: true }));
        }

        if (vehicleSelects.length) {
            const vehicles = await loadVehicles();
            vehicleSelects.forEach((select) => {
                const prepared = vehicles.map((v) => ({
                    id: v.id,
                    label: v.label || `${v.make || ''} ${v.model || ''} (${v.license_plate || ''})`.trim()
                }));
                populateSelect(select, prepared, { valueKey: 'id', labelKey: 'label', keepFirstOption: true });
            });
        }

        if (userSelects.length) {
            const users = await loadUsers();
            userSelects.forEach((select) => {
                const prepared = users.map((u) => ({
                    id: u.id,
                    name: u.full_name || u.username
                }));
                populateSelect(select, prepared, { valueKey: 'id', labelKey: 'name', keepFirstOption: true });
            });
        }
    }

    function resetDynamicFields(modal) {
        const passengersList = modal.querySelector('#passengers-list');
        if (passengersList) passengersList.innerHTML = '';

        const routesList = modal.querySelector('#additional-routes');
        if (routesList) routesList.innerHTML = '';
    }

    function formToJson(form) {
        const json = {};
        const formData = new FormData(form);
        const entries = Array.from(formData.entries());

        entries.forEach(([key, value]) => {
            const keys = key.split('[').map(k => k.replace(']', ''));
            let target = json;
            for (let i = 0; i < keys.length - 1; i++) {
                if (!target[keys[i]]) target[keys[i]] = {};
                target = target[keys[i]];
            }
            const finalKey = keys[keys.length - 1];
            target[finalKey] = value;
        });

        return json;
    }

    // Public: open modal
    window.openModal = async function openModal(modalId) {
        const modal = getModal(modalId);
        if (!modal) {
            console.error('Modal not found:', modalId);
            return;
        }

        if (!modalStack.includes(modalId)) {
            modalStack.push(modalId);
        }

        modal.style.display = 'flex';
        lockBody();

        await hydrateModal(modalId);
    };

    // Public: close modal
    window.closeModal = function closeModal(modalId) {
        const modal = getModal(modalId);
        if (!modal) return;

        modal.style.display = 'none';
        const idx = modalStack.lastIndexOf(modalId);
        if (idx >= 0) modalStack.splice(idx, 1);

        const form = modal.querySelector('form');
        if (form) {
            clearFormErrors(form);
            form.reset();
        }
        resetDynamicFields(modal);

        unlockBodyIfNoModals();
    };

    // Close topmost modal on Escape
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        // Don't close detail modal on Escape
        const topId = modalStack[modalStack.length - 1];
        if (topId && topId !== 'detail-modal') {
            window.closeModal(topId);
        }
    });

    // Public: open driver modal from application modal (keep application open)
    window.openDriverFromApplication = function openDriverFromApplication() {
        window.__driverCreateContext = { fromApplication: true };
        window.openModal('modal-create-driver');
    };

    function applyBackendErrors(form, errors) {
        if (!errors || typeof errors !== 'object') return;
        Object.entries(errors).forEach(([name, message]) => {
            const field = form.querySelector(`[name="${CSS.escape(name)}"]`);
            if (field) setFieldError(field, message);
        });
    }

    function dispatchCreated(entity, payload) {
        window.dispatchEvent(new CustomEvent('entity:created', { detail: { entity, payload } }));
    }

    // ========== Application form ==========
    const formCreateApplication = document.getElementById('form-create-application');
    if (formCreateApplication) {
        formCreateApplication.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearFormErrors(this);

            // Basic validation
            const required = [
                ['status', 'Укажите статус'],
                ['city', 'Укажите город'],
                ['trip_date', 'Укажите дату и время поездки'],
                ['customer_name', 'Укажите ФИО заказчика'],
                ['customer_phone', 'Укажите телефон заказчика'],
                ['point_a_city', 'Укажите город точки А'],
                ['point_a_address', 'Укажите адрес точки А'],
                ['point_b_city', 'Укажите город точки Б'],
                ['point_b_address', 'Укажите адрес точки Б']
            ];

            let valid = true;
            required.forEach(([name, message]) => {
                const field = this.querySelector(`[name="${name}"]`);
                if (field && !String(field.value || '').trim()) {
                    setFieldError(field, message);
                    valid = false;
                }
            });

            const phoneField = this.querySelector('[name="customer_phone"]');
            if (phoneField && phoneField.value && !isValidPhone(phoneField.value)) {
                setFieldError(phoneField, 'Некорректный телефон');
                valid = false;
            }

            if (!valid) return;

            // Collect all data
            const formData = formToJson(this);

            // Passengers
            const passengers = [];
            document.querySelectorAll('#passengers-list .passenger-item').forEach((item) => {
                const name = item.querySelector('input[name^="passenger_name"]')?.value;
                const phone = item.querySelector('input[name^="passenger_phone"]')?.value;
                if (name && String(name).trim()) {
                    passengers.push({ name: String(name).trim(), phone: phone ? String(phone).trim() : '' });
                }
            });
            formData.passengers = passengers;

            // Additional routes
            const routes = [];
            document.querySelectorAll('#additional-routes .route-item').forEach((item, index) => {
                const city = item.querySelector('input[name^="route_city"]')?.value;
                const address = item.querySelector('input[name^="route_address"]')?.value;
                if (city && address) {
                    routes.push({ city: String(city).trim(), address: String(address).trim(), order: index + 3 });
                }
            });
            formData.routes = routes;

            const submitBtn = this.querySelector('button[type="submit"]');
            setSubmitLoading(submitBtn, true);

            try {
               const response = await fetch('/api/applications.php', {
                   method: 'POST',
                   headers: { 'Content-Type': 'application/json' },
                   body: JSON.stringify(formData)
               });
               const data = await response.json();
               if (data && data.success) {
                   window.showToast(data.message || 'Заявка успешно создана', 'success');
                   dispatchCreated('application', data);
                   window.closeModal('modal-create-application');
               } else {
                   applyBackendErrors(this, data?.errors);
                   window.showToast(data?.error || 'Ошибка при сохранении', 'error');
               }
            } catch (err) {
               applyBackendErrors(this, err?.data?.errors);
               window.showToast(err?.data?.error || err.message || 'Ошибка сервера', 'error');
            } finally {
               setSubmitLoading(submitBtn, false);
            }
        });
    }

    // Add passenger
    window.addPassenger = function addPassenger() {
        const list = document.getElementById('passengers-list');
        if (!list) return;

        const index = list.children.length;
        const item = document.createElement('div');
        item.className = 'passenger-item form-row';
        item.innerHTML = `
            <div class="form-group">
                <label>Имя пассажира</label>
                <input type="text" name="passenger_name_${index}" class="form-control">
            </div>
            <div class="form-group">
                <label>Телефон пассажира</label>
                <input type="tel" name="passenger_phone_${index}" class="form-control">
            </div>
            <button type="button" class="btn-remove" aria-label="Удалить">
                <i class="fas fa-times"></i>
            </button>
        `;

        const btn = item.querySelector('.btn-remove');
        if (btn) btn.addEventListener('click', () => item.remove());

        list.appendChild(item);
    };

    // Add route point
    window.addRoutePoint = function addRoutePoint() {
        const list = document.getElementById('additional-routes');
        if (!list) return;

        const index = list.children.length;
        const letter = String.fromCharCode(67 + index);

        const item = document.createElement('div');
        item.className = 'route-item form-row';
        item.innerHTML = `
            <div class="form-group">
                <label>Точка ${letter} - Город</label>
                <input type="text" name="route_city_${index}" class="form-control">
            </div>
            <div class="form-group">
                <label>Точка ${letter} - Адрес</label>
                <input type="text" name="route_address_${index}" class="form-control">
            </div>
            <button type="button" class="btn-remove" aria-label="Удалить">
                <i class="fas fa-times"></i>
            </button>
        `;

        const btn = item.querySelector('.btn-remove');
        if (btn) btn.addEventListener('click', () => item.remove());

        list.appendChild(item);
    };

    // ========== Driver form ==========
    const formCreateDriver = document.getElementById('form-create-driver');
    if (formCreateDriver) {
        formCreateDriver.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearFormErrors(this);

            const fullName = this.querySelector('[name="full_name"]')?.value;
            const phone = this.querySelector('[name="phone"]')?.value;

            let valid = true;
            if (!String(fullName || '').trim()) {
                setFieldError(this.querySelector('[name="full_name"]'), 'Укажите ФИО');
                valid = false;
            }
            if (!String(phone || '').trim()) {
                setFieldError(this.querySelector('[name="phone"]'), 'Укажите телефон');
                valid = false;
            } else if (!isValidPhone(phone)) {
                setFieldError(this.querySelector('[name="phone"]'), 'Некорректный телефон');
                valid = false;
            }

            if (!valid) return;

            const submitBtn = this.querySelector('button[type="submit"]');
            setSubmitLoading(submitBtn, true);

            try {
                // Convert form to JSON
                const formData = formToJson(this);
                const response = await fetch('/api/drivers.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                const data = await response.json();

                if (data && data.success) {
                    window.showToast(data.message || 'Водитель успешно добавлен', 'success');

                    // If created from application modal: update driver select and keep application modal open
                    if (window.__driverCreateContext?.fromApplication) {
                        const select = document.getElementById('application_driver_id');
                        if (select && data.driver) {
                            addOptionToSelect(select, { value: data.driver.id, label: data.driver.name, selectIt: true });
                        }
                        window.__driverCreateContext = null;
                    }

                    dispatchCreated('driver', data);
                    window.closeModal('modal-create-driver');
                } else {
                    applyBackendErrors(this, data?.errors);
                    window.showToast(data?.error || 'Ошибка при сохранении', 'error');
                }
            } catch (err) {
                applyBackendErrors(this, err?.data?.errors);
                window.showToast(err?.data?.error || err.message || 'Ошибка сервера', 'error');
            } finally {
                setSubmitLoading(submitBtn, false);
            }
        });
    }

    // ========== Vehicle form ==========
    const formCreateVehicle = document.getElementById('form-create-vehicle');
    if (formCreateVehicle) {
        formCreateVehicle.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearFormErrors(this);

            const required = [
                ['brand', 'Укажите марку'],
                ['model', 'Укажите модель'],
                ['license_plate', 'Укажите гос. номер'],
                ['year', 'Укажите год выпуска'],
                ['passenger_seats', 'Укажите количество мест'],
                ['status', 'Укажите статус']
            ];

            let valid = true;
            required.forEach(([name, msg]) => {
                const field = this.querySelector(`[name="${name}"]`);
                if (field && !String(field.value || '').trim()) {
                    setFieldError(field, msg);
                    valid = false;
                }
            });
            if (!valid) return;

            const submitBtn = this.querySelector('button[type="submit"]');
            setSubmitLoading(submitBtn, true);

            try {
                // Convert form to JSON
                const formData = formToJson(this);
                const response = await fetch('/api/vehicles.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                const data = await response.json();

                if (data && data.success) {
                    window.showToast(data.message || 'Автомобиль успешно добавлен', 'success');
                    dispatchCreated('vehicle', data);
                    window.closeModal('modal-create-vehicle');
                } else {
                    applyBackendErrors(this, data?.errors);
                    window.showToast(data?.error || 'Ошибка при сохранении', 'error');
                }
            } catch (err) {
                applyBackendErrors(this, err?.data?.errors);
                window.showToast(err?.data?.error || err.message || 'Ошибка сервера', 'error');
            } finally {
                setSubmitLoading(submitBtn, false);
            }
        });
    }

    // ========== User form ==========
    const formCreateUser = document.getElementById('form-create-user');
    if (formCreateUser) {
        formCreateUser.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearFormErrors(this);

            const required = [
                ['last_name', 'Укажите фамилию'],
                ['first_name', 'Укажите имя'],
                ['email', 'Укажите email'],
                ['phone', 'Укажите телефон'],
                ['username', 'Укажите логин'],
                ['password', 'Укажите пароль'],
                ['role', 'Укажите роль']
            ];

            let valid = true;
            required.forEach(([name, msg]) => {
                const field = this.querySelector(`[name="${name}"]`);
                if (field && !String(field.value || '').trim()) {
                    setFieldError(field, msg);
                    valid = false;
                }
            });

            const emailField = this.querySelector('[name="email"]');
            if (emailField && emailField.value && !isValidEmail(emailField.value)) {
                setFieldError(emailField, 'Некорректный email');
                valid = false;
            }

            const phoneField = this.querySelector('[name="phone"]');
            if (phoneField && phoneField.value && !isValidPhone(phoneField.value)) {
                setFieldError(phoneField, 'Некорректный телефон');
                valid = false;
            }

            if (!valid) return;

            const submitBtn = this.querySelector('button[type="submit"]');
            setSubmitLoading(submitBtn, true);

            try {
                // Convert form to JSON
                const formData = formToJson(this);
                const response = await fetch('/api/users.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                const data = await response.json();

                if (data && data.success) {
                    window.showToast(data.message || 'Пользователь успешно добавлен', 'success');
                    dispatchCreated('user', data);
                    window.closeModal('modal-create-user');
                } else {
                    applyBackendErrors(this, data?.errors);
                    window.showToast(data?.error || 'Ошибка при сохранении', 'error');
                }
            } catch (err) {
                applyBackendErrors(this, err?.data?.errors);
                window.showToast(err?.data?.error || err.message || 'Ошибка сервера', 'error');
            } finally {
                setSubmitLoading(submitBtn, false);
            }
        });
    }

    // Styles for remove button (kept here to avoid touching global CSS too much)
    const style = document.createElement('style');
    style.textContent = `
        .passenger-item,
        .route-item {
            position: relative;
            padding-right: 40px;
            margin-bottom: 1rem;
        }

        .btn-remove {
            position: absolute;
            top: 2rem;
            right: 0;
            width: 32px;
            height: 32px;
            border: 1px solid var(--danger-color);
            background: transparent;
            color: var(--danger-color);
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.25s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-remove i {
            font-size: 14px;
        }

        .btn-remove:hover {
            background: var(--danger-color);
            color: white;
        }
    `;
    document.head.appendChild(style);
})();
