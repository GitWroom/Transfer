// js/invoices.js
class InvoicesSystem {
    constructor() {
        this.invoices = [];
        this.currentInvoice = null;
        this.filters = {};
        this.companies = [];
    }

    async init() {
        console.log('🧾 Инициализация системы счетов...');
        await this.loadCompanies();
        await this.loadInvoices();
        this.setupEventListeners();
        this.renderInvoicesTable();
    }

    async loadCompanies() {
        try {
            const response = await fetch('/api/companies.php?list=1');
            const result = await response.json();
            if (result.success) {
                this.companies = result.items || [];
            }
        } catch (error) {
            console.error('❌ Ошибка загрузки компаний:', error);
            this.companies = [];
        }
    }

    async loadInvoices(filters = {}) {
        try {
            console.log('📥 Загрузка счетов...');
            
            const params = new URLSearchParams();
            params.append('list', '1');
            if (filters.status) params.append('status', filters.status);
            if (filters.company_id) params.append('company_id', filters.company_id);
            
            const response = await fetch(`/api/invoices.php?${params.toString()}`);
            const result = await response.json();
            
            if (result.success) {
                this.invoices = result.items || [];
                console.log('✅ Загружено счетов:', this.invoices.length);
            } else {
                console.error('❌ Ошибка загрузки:', result.message);
                this.invoices = [];
            }
            
            this.renderInvoicesTable();
        } catch (error) {
            console.error('❌ Ошибка загрузки счетов:', error);
            this.invoices = [];
            this.renderInvoicesTable();
        }
    }

    setupEventListeners() {
        console.log('🔧 Настройка обработчиков счетов...');
        
        document.addEventListener('click', (e) => {
            if (e.target.closest('[data-action="create-invoice"]')) {
                console.log('🎯 Нажата кнопка создания счета');
                this.openCreateModal();
            }
        });

        document.addEventListener('change', (e) => {
            if (e.target.id === 'invoice-status-filter') {
                this.filters.status = e.target.value;
                this.loadInvoices(this.filters);
            }
            if (e.target.id === 'invoice-company-filter') {
                this.filters.company_id = e.target.value;
                this.loadInvoices(this.filters);
            }
        });
    }

    openCreateModal(invoiceData = null) {
        console.log('📝 Открытие модального окна счета');
        this.currentInvoice = invoiceData;
        
        const isEdit = !!invoiceData;
        const modalTitle = isEdit ? '✏️ Редактировать счет' : '🧾 Добавить счет';
        const buttonText = isEdit ? '💾 Сохранить изменения' : '✅ Добавить счет';

        const companyOptions = this.companies.map(company => 
            `<option value="${company.id}" ${invoiceData?.company_id == company.id ? 'selected' : ''}>${company.name}</option>`
        ).join('');

        const modalHTML = `
        <div class="modal show" id="invoice-modal" style="display: block; background: rgba(0,0,0,0.5); position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 1000;">
            <div class="modal-content" style="max-width: 700px; margin: 20px auto; background: white; padding: 20px; border-radius: 8px; max-height: 95vh; overflow-y: auto;">
                <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 15px;">
                    <h2 style="margin: 0; color: #333;">${modalTitle}</h2>
                    <button onclick="invoicesSystem.closeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">×</button>
                </div>
                
                <div class="modal-body">
                    <div style="display: grid; gap: 20px;">
                        <div>
                            <h3 style="color: #333; margin-bottom: 15px;">🧾 Информация о счете</h3>
                            
                            <div style="display: grid; gap: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Компания *</label>
                                    <select id="invoice-company-id" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        <option value="">Выберите компанию</option>
                                        ${companyOptions}
                                    </select>
                                </div>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Сумма *</label>
                                        <input type="number" id="invoice-amount" value="${invoiceData?.amount || ''}" 
                                               style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                               placeholder="10000.00" step="0.01" min="0">
                                    </div>
                                    
                                    <div>
                                        <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Статус</label>
                                        <select id="invoice-status" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                            <option value="draft" ${!invoiceData || invoiceData?.status === 'draft' ? 'selected' : ''}>Черновик</option>
                                            <option value="sent" ${invoiceData?.status === 'sent' ? 'selected' : ''}>Отправлен</option>
                                            <option value="paid" ${invoiceData?.status === 'paid' ? 'selected' : ''}>Оплачен</option>
                                            <option value="overdue" ${invoiceData?.status === 'overdue' ? 'selected' : ''}>Просрочен</option>
                                            <option value="cancelled" ${invoiceData?.status === 'cancelled' ? 'selected' : ''}>Отменен</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Дата выставления</label>
                                        <input type="date" id="invoice-issue-date" value="${invoiceData?.issue_date || ''}" 
                                               style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                    </div>
                                    
                                    <div>
                                        <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Дата оплаты</label>
                                        <input type="date" id="invoice-due-date" value="${invoiceData?.due_date || ''}" 
                                               style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                    </div>
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Описание</label>
                                    <textarea id="invoice-description" 
                                              style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; min-height: 100px; resize: vertical;" 
                                              placeholder="Описание услуг или примечания к счету">${invoiceData?.description || ''}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 25px; border-top: 1px solid #eee; padding-top: 20px;">
                    <button onclick="invoicesSystem.closeModal()" style="padding: 12px 25px; border: 1px solid #ddd; background: white; border-radius: 4px; cursor: pointer; font-size: 14px;">❌ Отмена</button>
                    <button onclick="invoicesSystem.${isEdit ? 'updateInvoice' : 'createInvoice'}()" 
                            style="padding: 12px 25px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: bold;">
                        ${buttonText}
                    </button>
                </div>
            </div>
        </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);
        console.log('✅ Модальное окно счета открыто');
    }

    async createInvoice() {
        console.log('🎯 Создание нового счета...');
        
        const issueDate = document.getElementById('invoice-issue-date').value.trim();
        const dueDate = document.getElementById('invoice-due-date').value.trim();
        
        const invoiceData = {
            company_id: document.getElementById('invoice-company-id').value,
            amount: document.getElementById('invoice-amount').value,
            status: document.getElementById('invoice-status').value,
            description: document.getElementById('invoice-description').value.trim() || null,
            issue_date: issueDate || null,
            due_date: dueDate || null,
            created_by: window.authSystem?.currentUser?.id || 1
        };

        if (!invoiceData.company_id || !invoiceData.amount) {
            this.showNotification('❌ Заполните обязательные поля: Компания и Сумма', 'error');
            return;
        }

        if (parseFloat(invoiceData.amount) <= 0) {
            this.showNotification('❌ Сумма должна быть больше нуля', 'error');
            return;
        }

        try {
            console.log('📤 Отправка данных счета...');
            
            const response = await fetch('/api/invoices.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(invoiceData)
            });

            const result = await response.json();
            console.log('📥 Ответ сервера:', result);

            if (result.success) {
                this.showNotification('✅ Счет успешно создан!', 'success');
                this.closeModal();
                await this.loadInvoices();
            } else {
                this.showNotification('❌ Ошибка: ' + result.message, 'error');
            }

        } catch (error) {
            console.error('❌ Ошибка сети:', error);
            this.showNotification('❌ Ошибка сети при создании счета', 'error');
        }
    }

    async updateInvoice() {
        if (!this.currentInvoice) return;
        
        console.log('🎯 Обновление счета:', this.currentInvoice.id);
        
        const issueDate = document.getElementById('invoice-issue-date').value.trim();
        const dueDate = document.getElementById('invoice-due-date').value.trim();
        
        const invoiceData = {
            id: this.currentInvoice.id,
            company_id: document.getElementById('invoice-company-id').value,
            amount: document.getElementById('invoice-amount').value,
            status: document.getElementById('invoice-status').value,
            description: document.getElementById('invoice-description').value.trim() || null,
            issue_date: issueDate || null,
            due_date: dueDate || null,
            updated_by: window.authSystem?.currentUser?.id || 1
        };

        if (!invoiceData.company_id || !invoiceData.amount) {
            this.showNotification('❌ Заполните обязательные поля: Компания и Сумма', 'error');
            return;
        }

        if (parseFloat(invoiceData.amount) <= 0) {
            this.showNotification('❌ Сумма должна быть больше нуля', 'error');
            return;
        }

        try {
            console.log('📤 Отправка данных для обновления...');
            
            const response = await fetch('/api/invoices.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(invoiceData)
            });

            const result = await response.json();
            console.log('📥 Ответ сервера:', result);

            if (result.success) {
                this.showNotification('✅ Счет успешно обновлен!', 'success');
                this.closeModal();
                await this.loadInvoices();
            } else {
                this.showNotification('❌ Ошибка: ' + result.message, 'error');
            }

        } catch (error) {
            console.error('❌ Ошибка сети:', error);
            this.showNotification('❌ Ошибка сети при обновлении счета', 'error');
        }
    }

    closeModal() {
        const modal = document.getElementById('invoice-modal');
        if (modal) {
            modal.remove();
            this.currentInvoice = null;
            console.log('✅ Модальное окно счета закрыто');
        }
    }

    renderInvoicesTable() {
        const tbody = document.getElementById('invoices-table-body');
        if (!tbody) {
            console.error('❌ Не найдено tbody для таблицы счетов');
            return;
        }

        console.log('📊 Отрисовка таблицы счетов, количество:', this.invoices.length);

        if (this.invoices.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px; color: #999;">
                        📭 Нет счетов для отображения
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = this.invoices.map(invoice => `
            <tr>
                <td>${invoice.id}</td>
                <td><strong>${this.getCompanyName(invoice.company_id)}</strong></td>
                <td style="text-align: right; font-weight: bold;">${this.formatAmount(invoice.amount)} ₽</td>
                <td>${this.getStatusBadge(invoice.status)}</td>
                <td>${this.formatDate(invoice.issue_date)}</td>
                <td>${this.formatDate(invoice.due_date)}</td>
                <td>
                    <button onclick="invoicesSystem.openCreateModal(${this.escapeJson(invoice)})" 
                            style="padding: 5px 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; margin-right: 5px;">
                        ✏️ Изменить
                    </button>
                    <button onclick="invoicesSystem.deleteInvoice(${invoice.id})" 
                            style="padding: 5px 10px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">
                        🗑️ Удалить
                    </button>
                </td>
            </tr>
        `).join('');
    }

    getCompanyName(companyId) {
        const company = this.companies.find(c => c.id == companyId);
        return company ? company.name : `ID: ${companyId}`;
    }

    formatAmount(amount) {
        return parseFloat(amount).toLocaleString('ru-RU', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    formatDate(dateString) {
        if (!dateString) return '-';
        const date = new Date(dateString);
        return date.toLocaleDateString('ru-RU');
    }

    getStatusBadge(status) {
        const statuses = {
            'draft': '<span style="background: #6c757d; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">📝 Черновик</span>',
            'sent': '<span style="background: #007bff; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">📤 Отправлен</span>',
            'paid': '<span style="background: #28a745; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">✓ Оплачен</span>',
            'overdue': '<span style="background: #dc3545; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">⚠ Просрочен</span>',
            'cancelled': '<span style="background: #343a40; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">✗ Отменен</span>'
        };
        return statuses[status] || status;
    }

    async deleteInvoice(id) {
        if (!confirm('Вы уверены, что хотите удалить этот счет?')) {
            return;
        }

        try {
            const response = await fetch(`/api/invoices.php?id=${id}`, {
                method: 'DELETE'
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('✅ Счет успешно удален!', 'success');
                await this.loadInvoices();
            } else {
                this.showNotification('❌ Ошибка: ' + result.message, 'error');
            }

        } catch (error) {
            console.error('❌ Ошибка сети:', error);
            this.showNotification('❌ Ошибка сети при удалении счета', 'error');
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
let invoicesSystem;
document.addEventListener('DOMContentLoaded', () => {
    invoicesSystem = new InvoicesSystem();
    invoicesSystem.init();
});
