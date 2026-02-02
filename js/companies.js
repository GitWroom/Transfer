// js/companies.js
class CompaniesSystem {
    constructor() {
        this.companies = [];
        this.currentCompany = null;
        this.filters = {};
    }

    async init() {
        console.log('🏢 Инициализация системы компаний...');
        await this.loadCompanies();
        this.setupEventListeners();
        this.renderCompaniesTable();
    }

    async loadCompanies(filters = {}) {
        try {
            console.log('📥 Загрузка компаний...');
            
            const params = new URLSearchParams();
            params.append('list', '1');
            if (filters.is_customer !== undefined) params.append('is_customer', filters.is_customer);
            
            const response = await fetch(`/api/companies.php?${params.toString()}`);
            const result = await response.json();
            
            if (result.success) {
                this.companies = result.items || [];
                console.log('✅ Загружено компаний:', this.companies.length);
            } else {
                console.error('❌ Ошибка загрузки:', result.message);
                this.companies = [];
            }
            
            this.renderCompaniesTable();
        } catch (error) {
            console.error('❌ Ошибка загрузки компаний:', error);
            this.companies = [];
            this.renderCompaniesTable();
        }
    }

    setupEventListeners() {
        console.log('🔧 Настройка обработчиков компаний...');
        
        document.addEventListener('click', (e) => {
            if (e.target.closest('[data-action="create-company"]')) {
                console.log('🎯 Нажата кнопка создания компании');
                this.openCreateModal();
            }
        });

        document.addEventListener('change', (e) => {
            if (e.target.id === 'company-filter') {
                const value = e.target.value;
                this.filters.is_customer = value === '' ? undefined : value;
                this.loadCompanies(this.filters);
            }
        });
    }

    openCreateModal(companyData = null) {
        console.log('📝 Открытие модального окна компании');
        this.currentCompany = companyData;
        
        const isEdit = !!companyData;
        const modalTitle = isEdit ? '✏️ Редактировать компанию' : '🏢 Добавить компанию';
        const buttonText = isEdit ? '💾 Сохранить изменения' : '✅ Добавить компанию';

        const modalHTML = `
        <div class="modal show" id="company-modal" style="display: block; background: rgba(0,0,0,0.5); position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 1000;">
            <div class="modal-content" style="max-width: 800px; margin: 20px auto; background: white; padding: 20px; border-radius: 8px; max-height: 95vh; overflow-y: auto;">
                <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 15px;">
                    <h2 style="margin: 0; color: #333;">${modalTitle}</h2>
                    <button onclick="companiesSystem.closeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">×</button>
                </div>
                
                <div class="modal-body">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <!-- Левая колонка - Основная информация -->
                        <div>
                            <h3 style="color: #333; margin-bottom: 15px;">🏢 Основная информация</h3>
                            
                            <div style="display: grid; gap: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Название *</label>
                                    <input type="text" id="company-name" value="${companyData?.name || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="ООО Компания">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">ИНН</label>
                                    <input type="text" id="company-inn" value="${companyData?.inn || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="1234567890">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Телефон</label>
                                    <input type="tel" id="company-phone" value="${companyData?.phone || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="+79991234567">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Email</label>
                                    <input type="email" id="company-email" value="${companyData?.email || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="info@company.com">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Город</label>
                                    <input type="text" id="company-city" value="${companyData?.city || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="Москва">
                                </div>
                            </div>
                        </div>

                        <!-- Правая колонка - Дополнительная информация -->
                        <div>
                            <h3 style="color: #333; margin-bottom: 15px;">📋 Дополнительная информация</h3>
                            
                            <div style="display: grid; gap: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Адрес</label>
                                    <textarea id="company-address" 
                                              style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; min-height: 80px;" 
                                              placeholder="Полный адрес компании">${companyData?.address || ''}</textarea>
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Имя диспетчера</label>
                                    <input type="text" id="company-dispatcher-name" value="${companyData?.dispatcher_name || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="Иван Иванов">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Телефон диспетчера</label>
                                    <input type="tel" id="company-dispatcher-phone" value="${companyData?.dispatcher_phone || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="+79991234567">
                                </div>
                                
                                <div style="display: flex; align-items: center; gap: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
                                    <input type="checkbox" id="company-is-customer" ${companyData?.is_customer ? 'checked' : ''} 
                                           style="width: 20px; height: 20px; cursor: pointer;">
                                    <label for="company-is-customer" style="margin: 0; cursor: pointer; color: #333;">
                                        Является заказчиком
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 25px; border-top: 1px solid #eee; padding-top: 20px;">
                    <button onclick="companiesSystem.closeModal()" style="padding: 12px 25px; border: 1px solid #ddd; background: white; border-radius: 4px; cursor: pointer; font-size: 14px;">❌ Отмена</button>
                    <button onclick="companiesSystem.${isEdit ? 'updateCompany' : 'createCompany'}()" 
                            style="padding: 12px 25px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: bold;">
                        ${buttonText}
                    </button>
                </div>
            </div>
        </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);
        console.log('✅ Модальное окно компании открыто');
    }

    async createCompany() {
        console.log('🎯 Создание новой компании...');
        
        const companyData = {
            name: document.getElementById('company-name').value.trim(),
            inn: document.getElementById('company-inn').value.trim() || null,
            phone: document.getElementById('company-phone').value.trim() || null,
            email: document.getElementById('company-email').value.trim() || null,
            address: document.getElementById('company-address').value.trim() || null,
            city: document.getElementById('company-city').value.trim() || null,
            dispatcher_name: document.getElementById('company-dispatcher-name').value.trim() || null,
            dispatcher_phone: document.getElementById('company-dispatcher-phone').value.trim() || null,
            is_customer: document.getElementById('company-is-customer').checked ? 1 : 0,
            created_by: window.authSystem?.currentUser?.id || 1
        };

        if (!companyData.name) {
            this.showNotification('❌ Заполните обязательное поле: Название', 'error');
            return;
        }

        try {
            console.log('📤 Отправка данных компании...');
            
            const response = await fetch('/api/companies.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(companyData)
            });

            const result = await response.json();
            console.log('📥 Ответ сервера:', result);

            if (result.success) {
                this.showNotification('✅ Компания успешно создана!', 'success');
                this.closeModal();
                await this.loadCompanies();
            } else {
                this.showNotification('❌ Ошибка: ' + result.message, 'error');
            }

        } catch (error) {
            console.error('❌ Ошибка сети:', error);
            this.showNotification('❌ Ошибка сети при создании компании', 'error');
        }
    }

    async updateCompany() {
        if (!this.currentCompany) return;
        
        console.log('🎯 Обновление компании:', this.currentCompany.id);
        
        const companyData = {
            id: this.currentCompany.id,
            name: document.getElementById('company-name').value.trim(),
            inn: document.getElementById('company-inn').value.trim() || null,
            phone: document.getElementById('company-phone').value.trim() || null,
            email: document.getElementById('company-email').value.trim() || null,
            address: document.getElementById('company-address').value.trim() || null,
            city: document.getElementById('company-city').value.trim() || null,
            dispatcher_name: document.getElementById('company-dispatcher-name').value.trim() || null,
            dispatcher_phone: document.getElementById('company-dispatcher-phone').value.trim() || null,
            is_customer: document.getElementById('company-is-customer').checked ? 1 : 0,
            updated_by: window.authSystem?.currentUser?.id || 1
        };

        if (!companyData.name) {
            this.showNotification('❌ Заполните обязательное поле: Название', 'error');
            return;
        }

        try {
            console.log('📤 Отправка данных для обновления...');
            
            const response = await fetch('/api/companies.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(companyData)
            });

            const result = await response.json();
            console.log('📥 Ответ сервера:', result);

            if (result.success) {
                this.showNotification('✅ Компания успешно обновлена!', 'success');
                this.closeModal();
                await this.loadCompanies();
            } else {
                this.showNotification('❌ Ошибка: ' + result.message, 'error');
            }

        } catch (error) {
            console.error('❌ Ошибка сети:', error);
            this.showNotification('❌ Ошибка сети при обновлении компании', 'error');
        }
    }

    closeModal() {
        const modal = document.getElementById('company-modal');
        if (modal) {
            modal.remove();
            this.currentCompany = null;
            console.log('✅ Модальное окно компании закрыто');
        }
    }

    renderCompaniesTable() {
        const tbody = document.getElementById('companies-table-body');
        if (!tbody) {
            console.error('❌ Не найдено tbody для таблицы компаний');
            return;
        }

        console.log('📊 Отрисовка таблицы компаний, количество:', this.companies.length);

        if (this.companies.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px; color: #999;">
                        📭 Нет компаний для отображения
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = this.companies.map(company => `
            <tr>
                <td>${company.id}</td>
                <td><strong>${company.name}</strong></td>
                <td>${company.inn || '-'}</td>
                <td>${company.phone || '-'}</td>
                <td>${company.email || '-'}</td>
                <td>${company.city || '-'}</td>
                <td>
                    ${company.is_customer ? '<span style="color: green;">✓ Заказчик</span>' : '<span style="color: #999;">-</span>'}
                </td>
                <td>
                    <button onclick="companiesSystem.openCreateModal(${this.escapeJson(company)})" 
                            style="padding: 5px 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; margin-right: 5px;">
                        ✏️ Изменить
                    </button>
                    <button onclick="companiesSystem.deleteCompany(${company.id})" 
                            style="padding: 5px 10px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">
                        🗑️ Удалить
                    </button>
                </td>
            </tr>
        `).join('');
    }

    async deleteCompany(id) {
        if (!confirm('Вы уверены, что хотите удалить эту компанию?')) {
            return;
        }

        try {
            const response = await fetch(`/api/companies.php?id=${id}`, {
                method: 'DELETE'
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('✅ Компания успешно удалена!', 'success');
                await this.loadCompanies();
            } else {
                this.showNotification('❌ Ошибка: ' + result.message, 'error');
            }

        } catch (error) {
            console.error('❌ Ошибка сети:', error);
            this.showNotification('❌ Ошибка сети при удалении компании', 'error');
        }
    }

    escapeJson(obj) {
        // Properly escape JSON for safe embedding in HTML attributes
        const jsonStr = JSON.stringify(obj);
        return jsonStr
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#x27;')
            .replace(/\//g, '&#x2F;');
    }

    showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            z-index: 10000;
            min-width: 300px;
            max-width: 500px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideInRight 0.3s ease-out;
            font-family: Arial, sans-serif;
        `;
        
        if (type === 'success') {
            notification.style.background = 'linear-gradient(135deg, #4CAF50, #45a049)';
        } else if (type === 'error') {
            notification.style.background = 'linear-gradient(135deg, #f44336, #da190b)';
        } else {
            notification.style.background = 'linear-gradient(135deg, #2196F3, #0b7dda)';
        }
        
        notification.innerHTML = `
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 18px;">
                        ${type === 'success' ? '✅' : '❌'}
                    </span>
                    <span>${message}</span>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" 
                        style="background: none; border: none; color: white; cursor: pointer; font-size: 18px; margin-left: 10px; padding: 0; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center;">
                    ×
                </button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }
}

// Инициализация при загрузке страницы
let companiesSystem;
document.addEventListener('DOMContentLoaded', () => {
    companiesSystem = new CompaniesSystem();
    companiesSystem.init();
});
