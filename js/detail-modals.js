/**
 * Universal Detail Modals System
 * Provides unified interface for viewing details of all CRM entities
 */

const detailModals = {
    // Cache for modal instances
    modals: new Map(),
    
    // Modal configuration
    config: {
        zIndex: 1050,
        backdropOpacity: 0.5,
        maxWidth: '900px',
        borderRadius: '8px'
    },

    ensureModalHandlers() {
        const modal = document.getElementById('detail-modal');
        if (!modal) return;

        const overlay = modal.querySelector('.modal-overlay');
        const container = modal.querySelector('.modal-container');

        // Prevent closing when clicking on overlay
        if (overlay) {
            overlay.onclick = (e) => {
                e.preventDefault();
                e.stopImmediatePropagation();
                return false;
            };
        }

        // Prevent closing when clicking inside container
        if (container) {
            container.onclick = (e) => {
                e.preventDefault();
                e.stopImmediatePropagation();
                return false;
            };
            container.onmousedown = (e) => {
                e.preventDefault();
                e.stopImmediatePropagation();
                return false;
            };
        }

        // Prevent closing when clicking modal itself
        modal.onclick = (e) => {
            if (e.target === modal) {
                e.preventDefault();
                e.stopImmediatePropagation();
                return false;
            }
        };
    },

    /**
     * Close any open detail modal
     */
    close() {
        const modal = document.getElementById('detail-modal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    },

    /**
     * Open application details modal
     */
    async openApplication(id, event) {
        // Предотвращаем всплытие события
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        try {
            this.showLoading();
            const response = await fetch(`/api/applications.php?id=${id}`);
            const data = await response.json();
            
            if (data.success && data.item) {
                this.renderApplicationModal(data.item);
            } else {
                this.showError('Ошибка загрузки данных заявки');
            }
        } catch (error) {
            console.error('Error loading application:', error);
            this.showError('Ошибка при загрузке заявки');
        }
    },

    /**
     * Open driver details modal
     */
    async openDriver(id, event) {
        // Предотвращаем всплытие события
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        try {
            this.showLoading();
            const response = await fetch(`/api/drivers.php?id=${id}`);
            const data = await response.json();
            
            if (data.success && data.item) {
                this.renderDriverModal(data.item);
            } else {
                this.showError('Ошибка загрузки данных водителя');
            }
        } catch (error) {
            console.error('Error loading driver:', error);
            this.showError('Ошибка при загрузке водителя');
        }
    },

    /**
     * Open vehicle details modal
     */
    async openVehicle(id, event) {
        // Предотвращаем всплытие события
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        try {
            this.showLoading();
            const response = await fetch(`/api/vehicles.php?id=${id}`);
            const data = await response.json();
            
            if (data.success && data.item) {
                this.renderVehicleModal(data.item);
            } else {
                this.showError('Ошибка загрузки данных автомобиля');
            }
        } catch (error) {
            console.error('Error loading vehicle:', error);
            this.showError('Ошибка при загрузке автомобиля');
        }
    },

    /**
     * Open user details modal
     */
    async openUser(id, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        try {
            this.showLoading();
            const response = await fetch(`/api/users.php?id=${id}`);
            const data = await response.json();
            
            if (data.success && data.item) {
                this.renderUserModal(data.item);
            } else {
                this.showError('Ошибка загрузки данных пользователя');
            }
        } catch (error) {
            console.error('Error loading user:', error);
            this.showError('Ошибка при загрузке пользователя');
        }
    },

    /**
     * Open company details modal
     */
    async openCompany(id, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        try {
            this.showLoading();
            const response = await fetch(`/api/companies.php?id=${id}`);
            const data = await response.json();
            
            if (data.success && data.item) {
                this.renderCompanyModal(data.item);
            } else {
                this.showError('Ошибка загрузки данных компании');
            }
        } catch (error) {
            console.error('Error loading company:', error);
            this.showError('Ошибка при загрузке компании');
        }
    },

    /**
     * Open invoice details modal
     */
    async openInvoice(id, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        try {
            this.showLoading();
            const response = await fetch(`/api/invoices.php?id=${id}`);
            const data = await response.json();
            
            if (data.success && data.item) {
                this.renderInvoiceModal(data.item);
            } else {
                this.showError('Ошибка загрузки данных счета');
            }
        } catch (error) {
            console.error('Error loading invoice:', error);
            this.showError('Ошибка при загрузке счета');
        }
    },

    /**
     * Show loading spinner in modal
     */
    showLoading() {
        const modal = document.getElementById('detail-modal');
        const body = document.getElementById('detail-modal-body');
        
        if (modal && body) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';

            this.ensureModalHandlers();
            
            // Предотвращаем всплытие кликов из modal-container на overlay
            const container = modal.querySelector('.modal-container');
            if (container) {
                container.onclick = (e) => {
                    e.stopPropagation();
                };
            }
            
            body.innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <div style="display: inline-block; width: 40px; height: 40px; border: 4px solid #f3f3f3; border-top: 4px solid #007bff; border-radius: 50%; animation: spin 1s linear infinite;"></div>
                    <p style="margin-top: 15px; color: #666;">Загрузка данных...</p>
                </div>
                <style>
                    @keyframes spin {
                        0% { transform: rotate(0deg); }
                        100% { transform: rotate(360deg); }
                    }
                </style>
            `;
        }
    },

    /**
     * Show error message in modal
     */
    showError(message) {
        const body = document.getElementById('detail-modal-body');
        if (body) {
            body.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #dc3545;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p style="font-size: 16px;">${message}</p>
                    <button onclick="detailModals.close()" style="padding: 8px 16px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">Закрыть</button>
                </div>
            `;
        }
    },

    /**
     * Render application details modal
     */
    renderApplicationModal(app) {
        const modal = document.getElementById('detail-modal');
        const title = document.getElementById('detail-modal-title');
        const body = document.getElementById('detail-modal-body');
        
        if (!modal || !title || !body) return;

        title.innerHTML = `<i class="fas fa-file-alt"></i> Заявка #${app.app_number || app.id}`;
        
        const statusText = this.translateStatus(app.status);
        const statusClass = this.getStatusClass(app.status);
        const dateStr = app.trip_date ? new Date(app.trip_date).toLocaleString('ru-RU') : '-';
        const sum = app.order_amount ? parseFloat(app.order_amount).toFixed(2) : '0.00';
        const addSum = app.additional_services_sum ? parseFloat(app.additional_services_sum).toFixed(2) : '0.00';
        const total = (parseFloat(sum) + parseFloat(addSum)).toFixed(2);

        body.innerHTML = `
            <div class="modal-content-wrapper">
                <!-- Header Info -->
                <div class="info-section">
                    <div class="info-grid">
                        <div class="info-block">
                            <h4><i class="fas fa-info-circle"></i> Основная информация</h4>
                            <div class="info-item">
                                <span class="label">Номер заявки:</span>
                                <span class="value">#${app.app_number || app.id}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Статус:</span>
                                <span class="value"><span class="badge badge-${statusClass}">${statusText}</span></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Дата/Время:</span>
                                <span class="value">${dateStr}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Город:</span>
                                <span class="value">${app.city || '-'}</span>
                            </div>
                        </div>
                        
                        <div class="info-block">
                            <h4><i class="fas fa-user-tie"></i> Назначение</h4>
                            <div class="info-item">
                                <span class="label">Водитель:</span>
                                <span class="value">${app.driver_name || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Автомобиль:</span>
                                <span class="value">${app.vehicle_name || '-'} (${app.license_plate || ''})</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Компания-исполнитель:</span>
                                <span class="value">${app.executor_company_name || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Компания-заказчик:</span>
                                <span class="value">${app.customer_company_name || '-'}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Info -->
                <div class="info-section">
                    <h4><i class="fas fa-user"></i> Информация о заказчике</h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="label">ФИО:</span>
                            <span class="value">${app.customer_name || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Телефон:</span>
                            <span class="value">${app.customer_phone || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Тип услуги:</span>
                            <span class="value">${app.service_type || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Тарифный план:</span>
                            <span class="value">${app.tariff_type || '-'}</span>
                        </div>
                    </div>
                </div>

                <!-- Route Info -->
                <div class="info-section">
                    <h4><i class="fas fa-route"></i> Маршрут</h4>
                    <div class="route-info">
                        <div class="route-point">
                            <div class="route-icon from"><i class="fas fa-map-marker-alt"></i></div>
                            <div class="route-details">
                                <strong>Откуда:</strong><br>
                                ${app.point_a_city || '-'}, ${app.point_a_address || '-'}
                            </div>
                        </div>
                        <div class="route-point">
                            <div class="route-icon to"><i class="fas fa-flag-checkered"></i></div>
                            <div class="route-details">
                                <strong>Куда:</strong><br>
                                ${app.point_b_city || '-'}, ${app.point_b_address || '-'}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Financial Info -->
                <div class="info-section financial">
                    <h4><i class="fas fa-calculator"></i> Финансовая информация</h4>
                    <div class="financial-grid">
                        <div class="financial-item">
                            <span class="label">Сумма заказа:</span>
                            <span class="value amount">${sum} ₽</span>
                        </div>
                        <div class="financial-item">
                            <span class="label">Доп. услуги:</span>
                            <span class="value amount">${addSum} ₽</span>
                        </div>
                        <div class="financial-item total">
                            <span class="label">Итого к оплате:</span>
                            <span class="value amount total-amount">${total} ₽</span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="modal-actions">
                    <button class="btn btn-secondary" onclick="detailModals.close()">
                        <i class="fas fa-times"></i> Закрыть
                    </button>
                    <button class="btn btn-primary" onclick="alert('Редактирование заявки #${app.id}')">
                        <i class="fas fa-edit"></i> Редактировать
                    </button>
                    <button class="btn btn-info" onclick="alert('Экспорт заявки #${app.id}')">
                        <i class="fas fa-download"></i> Экспорт
                    </button>
                </div>
            </div>
        `;

        // Show modal
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Ensure modal handlers are attached
        this.ensureModalHandlers();
    },

    /**
     * Render driver details modal
     */
    renderDriverModal(driver) {
        const modal = document.getElementById('detail-modal');
        const title = document.getElementById('detail-modal-title');
        const body = document.getElementById('detail-modal-body');
        
        if (!modal || !title || !body) return;

        title.innerHTML = `<i class="fas fa-user-tie"></i> Водитель: ${driver.full_name || driver.name || '-'}`;
        
        body.innerHTML = `
            <div class="modal-content-wrapper">
                <div class="info-section">
                    <div class="info-grid">
                        <div class="info-block">
                            <h4><i class="fas fa-id-card"></i> Основная информация</h4>
                            <div class="info-item">
                                <span class="label">ID:</span>
                                <span class="value">${driver.id}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">ФИО:</span>
                                <span class="value">${driver.full_name || driver.name || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Телефон:</span>
                                <span class="value">${driver.phone || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Статус:</span>
                                <span class="value"><span class="badge badge-${driver.status === 'active' ? 'success' : 'secondary'}">${driver.status === 'active' ? 'Активен' : 'Неактивен'}</span></span>
                            </div>
                        </div>
                        
                        <div class="info-block">
                            <h4><i class="fas fa-building"></i> Компания</h4>
                            <div class="info-item">
                                <span class="label">Компания:</span>
                                <span class="value">${driver.company_name || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">ID компании:</span>
                                <span class="value">${driver.company_id || '-'}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button class="btn btn-secondary" onclick="detailModals.close()">
                        <i class="fas fa-times"></i> Закрыть
                    </button>
                    <button class="btn btn-primary" onclick="alert('Редактирование водителя #${driver.id}')">
                        <i class="fas fa-edit"></i> Редактировать
                    </button>
                </div>
            </div>
        `;

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Ensure modal handlers are attached
        this.ensureModalHandlers();
    },

    /**
     * Render vehicle details modal
     */
    renderVehicleModal(vehicle) {
        const modal = document.getElementById('detail-modal');
        const title = document.getElementById('detail-modal-title');
        const body = document.getElementById('detail-modal-body');
        
        if (!modal || !title || !body) return;

        title.innerHTML = `<i class="fas fa-car"></i> Автомобиль: ${vehicle.brand || vehicle.make || '-'} ${vehicle.model || ''} (${vehicle.license_plate || '-'})`;
        
        body.innerHTML = `
            <div class="modal-content-wrapper">
                <div class="info-section">
                    <div class="info-grid">
                        <div class="info-block">
                            <h4><i class="fas fa-car"></i> Основная информация</h4>
                            <div class="info-item">
                                <span class="label">ID:</span>
                                <span class="value">${vehicle.id}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Марка:</span>
                                <span class="value">${vehicle.brand || vehicle.make || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Модель:</span>
                                <span class="value">${vehicle.model || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Гос. номер:</span>
                                <span class="value">${vehicle.license_plate || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Год выпуска:</span>
                                <span class="value">${vehicle.year || '-'}</span>
                            </div>
                        </div>
                        
                        <div class="info-block">
                            <h4><i class="fas fa-cogs"></i> Характеристики</h4>
                            <div class="info-item">
                                <span class="label">Мест:</span>
                                <span class="value">${vehicle.passenger_seats || vehicle.capacity || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Статус:</span>
                                <span class="value"><span class="badge badge-${vehicle.status === 'active' ? 'success' : 'secondary'}">${vehicle.status === 'active' ? 'Активен' : 'Неактивен'}</span></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Компания:</span>
                                <span class="value">${vehicle.company_name || '-'}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button class="btn btn-secondary" onclick="detailModals.close()">
                        <i class="fas fa-times"></i> Закрыть
                    </button>
                    <button class="btn btn-primary" onclick="alert('Редактирование автомобиля #${vehicle.id}')">
                        <i class="fas fa-edit"></i> Редактировать
                    </button>
                </div>
            </div>
        `;

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Ensure modal handlers are attached
        this.ensureModalHandlers();
    },

    /**
     * Render user details modal
     */
    renderUserModal(user) {
        const modal = document.getElementById('detail-modal');
        const title = document.getElementById('detail-modal-title');
        const body = document.getElementById('detail-modal-body');
        
        if (!modal || !title || !body) return;

        title.innerHTML = `<i class="fas fa-user-shield"></i> Пользователь: ${user.full_name || user.username || '-'}`;
        
        body.innerHTML = `
            <div class="modal-content-wrapper">
                <div class="info-section">
                    <div class="info-grid">
                        <div class="info-block">
                            <h4><i class="fas fa-user"></i> Основная информация</h4>
                            <div class="info-item">
                                <span class="label">ID:</span>
                                <span class="value">${user.id}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Имя пользователя:</span>
                                <span class="value">${user.username || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">ФИО:</span>
                                <span class="value">${user.full_name || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Email:</span>
                                <span class="value">${user.email || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Роль:</span>
                                <span class="value"><span class="badge badge-${this.getRoleClass(user.role)}">${this.translateRole(user.role)}</span></span>
                            </div>
                        </div>
                        
                        <div class="info-block">
                            <h4><i class="fas fa-building"></i> Организация</h4>
                            <div class="info-item">
                                <span class="label">Компания:</span>
                                <span class="value">${user.company_name || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Статус:</span>
                                <span class="value"><span class="badge badge-${user.status === 'active' ? 'success' : 'secondary'}">${user.status === 'active' ? 'Активен' : 'Неактивен'}</span></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Последний вход:</span>
                                <span class="value">${user.last_login ? new Date(user.last_login).toLocaleString('ru-RU') : '-'}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button class="btn btn-secondary" onclick="detailModals.close()">
                        <i class="fas fa-times"></i> Закрыть
                    </button>
                    <button class="btn btn-primary" onclick="alert('Редактирование пользователя #${user.id}')">
                        <i class="fas fa-edit"></i> Редактировать
                    </button>
                </div>
            </div>
        `;

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Ensure modal handlers are attached
        this.ensureModalHandlers();
    },

    /**
     * Render company details modal
     */
    renderCompanyModal(company) {
        const modal = document.getElementById('detail-modal');
        const title = document.getElementById('detail-modal-title');
        const body = document.getElementById('detail-modal-body');
        
        if (!modal || !title || !body) return;

        title.innerHTML = `<i class="fas fa-building"></i> Компания: ${company.name || '-'}`;
        
        body.innerHTML = `
            <div class="modal-content-wrapper">
                <div class="info-section">
                    <div class="info-grid">
                        <div class="info-block">
                            <h4><i class="fas fa-info-circle"></i> Основная информация</h4>
                            <div class="info-item">
                                <span class="label">ID:</span>
                                <span class="value">${company.id}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Название:</span>
                                <span class="value">${company.name || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Тип:</span>
                                <span class="value"><span class="badge badge-${company.is_customer ? 'info' : 'success'}">${company.is_customer ? 'Заказчик' : 'Исполнитель'}</span></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Статус:</span>
                                <span class="value"><span class="badge badge-${company.status === 'active' ? 'success' : 'secondary'}">${company.status === 'active' ? 'Активна' : 'Неактивна'}</span></span>
                            </div>
                        </div>
                        
                        <div class="info-block">
                            <h4><i class="fas fa-address-card"></i> Контактная информация</h4>
                            <div class="info-item">
                                <span class="label">Адрес:</span>
                                <span class="value">${company.address || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Телефон:</span>
                                <span class="value">${company.phone || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Email:</span>
                                <span class="value">${company.email || '-'}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button class="btn btn-secondary" onclick="detailModals.close()">
                        <i class="fas fa-times"></i> Закрыть
                    </button>
                    <button class="btn btn-primary" onclick="alert('Редактирование компании #${company.id}')">
                        <i class="fas fa-edit"></i> Редактировать
                    </button>
                </div>
            </div>
        `;

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Ensure modal handlers are attached
        this.ensureModalHandlers();
    },

    /**
     * Render invoice details modal
     */
    renderInvoiceModal(invoice) {
        const modal = document.getElementById('detail-modal');
        const title = document.getElementById('detail-modal-title');
        const body = document.getElementById('detail-modal-body');
        
        if (!modal || !title || !body) return;

        title.innerHTML = `<i class="fas fa-file-invoice"></i> Счет #${invoice.invoice_number || invoice.id}`;
        
        const amount = invoice.amount ? parseFloat(invoice.amount).toFixed(2) : '0.00';
        const dateStr = invoice.created_at ? new Date(invoice.created_at).toLocaleString('ru-RU') : '-';
        
        body.innerHTML = `
            <div class="modal-content-wrapper">
                <div class="info-section">
                    <div class="info-grid">
                        <div class="info-block">
                            <h4><i class="fas fa-info-circle"></i> Основная информация</h4>
                            <div class="info-item">
                                <span class="label">Номер счета:</span>
                                <span class="value">#${invoice.invoice_number || invoice.id}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Сумма:</span>
                                <span class="value amount">${amount} ₽</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Статус:</span>
                                <span class="value"><span class="badge badge-${this.getInvoiceStatusClass(invoice.status)}">${this.translateInvoiceStatus(invoice.status)}</span></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Дата создания:</span>
                                <span class="value">${dateStr}</span>
                            </div>
                        </div>
                        
                        <div class="info-block">
                            <h4><i class="fas fa-link"></i> Связанные данные</h4>
                            <div class="info-item">
                                <span class="label">Заявка:</span>
                                <span class="value">${invoice.application_id || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Клиент:</span>
                                <span class="value">${invoice.customer_name || '-'}</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Компания:</span>
                                <span class="value">${invoice.company_name || '-'}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button class="btn btn-secondary" onclick="detailModals.close()">
                        <i class="fas fa-times"></i> Закрыть
                    </button>
                    <button class="btn btn-primary" onclick="alert('Редактирование счета #${invoice.id}')">
                        <i class="fas fa-edit"></i> Редактировать
                    </button>
                    <button class="btn btn-info" onclick="alert('Экспорт счета #${invoice.id}')">
                        <i class="fas fa-download"></i> Экспорт
                    </button>
                </div>
            </div>
        `;

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Ensure modal handlers are attached
        this.ensureModalHandlers();
    },

    // Utility functions
    getStatusClass(status) {
        const statusMap = {
            'new': 'primary',
            'accepted': 'info',
            'in_progress': 'warning',
            'completed': 'success',
            'cancelled': 'danger',
            'cancelled_penalty': 'dark'
        };
        return statusMap[status] || 'secondary';
    },

    translateStatus(status) {
        const statusMap = {
            'new': 'Не обработана',
            'accepted': 'Принята',
            'in_progress': 'В процессе',
            'completed': 'Выполнена',
            'cancelled': 'Отменена',
            'cancelled_penalty': 'Отмена со штрафом'
        };
        return statusMap[status] || status;
    },

    getRoleClass(role) {
        const roleMap = {
            'admin': 'danger',
            'manager': 'warning',
            'client': 'info',
            'driver': 'success'
        };
        return roleMap[role] || 'secondary';
    },

    translateRole(role) {
        const roleMap = {
            'admin': 'Администратор',
            'manager': 'Менеджер',
            'client': 'Клиент',
            'driver': 'Водитель'
        };
        return roleMap[role] || role;
    },

    getInvoiceStatusClass(status) {
        const statusMap = {
            'pending': 'warning',
            'paid': 'success',
            'overdue': 'danger',
            'cancelled': 'secondary'
        };
        return statusMap[status] || 'secondary';
    },

    translateInvoiceStatus(status) {
        const statusMap = {
            'pending': 'Ожидает оплаты',
            'paid': 'Оплачен',
            'overdue': 'Просрочен',
            'cancelled': 'Отменен'
        };
        return statusMap[status] || status;
    }
};

// Add CSS styles for modal content
const style = document.createElement('style');
style.textContent = `
    .modal-content-wrapper {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        color: #333;
        line-height: 1.6;
    }

    .info-section {
        margin-bottom: 25px;
        background: #f9f9f9;
        padding: 20px;
        border-radius: 6px;
        border-left: 4px solid #007bff;
    }

    .info-section h4 {
        color: #666;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 15px;
        margin-top: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .info-block {
        background: white;
        padding: 15px;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }

    .info-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        border-bottom: 1px solid #eee;
    }

    .info-item:last-child {
        border-bottom: none;
    }

    .info-item .label {
        font-weight: 600;
        color: #555;
        flex-shrink: 0;
        margin-right: 15px;
    }

    .info-item .value {
        text-align: right;
        color: #333;
    }

    .amount {
        font-size: 16px;
        font-weight: bold;
        color: #28a745 !important;
    }

    .total-amount {
        font-size: 18px;
        color: #007bff !important;
    }

    .route-info {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .route-point {
        display: flex;
        align-items: flex-start;
        gap: 15px;
        padding: 15px;
        background: white;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }

    .route-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 16px;
        flex-shrink: 0;
    }

    .route-icon.from {
        background: #28a745;
    }

    .route-icon.to {
        background: #dc3545;
    }

    .route-details {
        flex: 1;
    }

    .financial {
        border-left-color: #28a745;
    }

    .financial-grid {
        display: grid;
        gap: 10px;
    }

    .financial-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 15px;
        background: white;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }

    .financial-item.total {
        background: #e3f2fd;
        border: 2px solid #2196f3;
        font-weight: bold;
    }

    .modal-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        padding-top: 20px;
        border-top: 1px solid #eee;
        margin-top: 20px;
    }

    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        transition: all 0.2s;
    }

    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }

    .btn-primary {
        background: #007bff;
        color: white;
    }

    .btn-secondary {
        background: #6c757d;
        color: white;
    }

    .btn-info {
        background: #17a2b8;
        color: white;
    }

    .badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
    }

    .badge-primary { background: #007bff; color: white; }
    .badge-success { background: #28a745; color: white; }
    .badge-warning { background: #ffc107; color: #212529; }
    .badge-danger { background: #dc3545; color: white; }
    .badge-info { background: #17a2b8; color: white; }
    .badge-secondary { background: #6c757d; color: white; }
    .badge-dark { background: #343a40; color: white; }

    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .modal-actions {
            flex-direction: column;
        }
        
        .route-point {
            flex-direction: column;
            text-align: center;
        }
    }
`;

document.head.appendChild(style);

// Make detailModals globally available
window.detailModals = detailModals;