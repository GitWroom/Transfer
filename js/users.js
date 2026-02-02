// js/users.js
class UsersSystem {
    constructor() {
        this.users = [];
        this.currentUser = null;
        this.filters = {};
        this.companies = [];
    }

    async init() {
        console.log('👥 Инициализация системы пользователей...');
        await this.loadCompanies();
        await this.loadUsers();
        this.setupEventListeners();
        this.renderUsersTable();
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

    async loadUsers(filters = {}) {
        try {
            console.log('📥 Загрузка пользователей...');
            
            const params = new URLSearchParams();
            params.append('list', '1');
            if (filters.role) params.append('role', filters.role);
            if (filters.status) params.append('status', filters.status);
            
            const response = await fetch(`/api/users.php?${params.toString()}`);
            const result = await response.json();
            
            if (result.success) {
                this.users = result.items || [];
                console.log('✅ Загружено пользователей:', this.users.length);
            } else {
                console.error('❌ Ошибка загрузки:', result.message);
                this.users = [];
            }
            
            this.renderUsersTable();
        } catch (error) {
            console.error('❌ Ошибка загрузки пользователей:', error);
            this.users = [];
            this.renderUsersTable();
        }
    }

    setupEventListeners() {
        console.log('🔧 Настройка обработчиков пользователей...');
        
        document.addEventListener('click', (e) => {
            if (e.target.closest('[data-action="create-user"]')) {
                console.log('🎯 Нажата кнопка создания пользователя');
                this.openCreateModal();
            }
        });

        document.addEventListener('change', (e) => {
            if (e.target.id === 'user-role-filter') {
                this.filters.role = e.target.value;
                this.loadUsers(this.filters);
            }
            if (e.target.id === 'user-status-filter') {
                this.filters.status = e.target.value;
                this.loadUsers(this.filters);
            }
        });
    }

    openCreateModal(userData = null) {
        console.log('📝 Открытие модального окна пользователя');
        this.currentUser = userData;
        
        const isEdit = !!userData;
        const modalTitle = isEdit ? '✏️ Редактировать пользователя' : '👤 Добавить пользователя';
        const buttonText = isEdit ? '💾 Сохранить изменения' : '✅ Добавить пользователя';

        const companyOptions = this.companies.map(company => 
            `<option value="${company.id}" ${userData?.company_id == company.id ? 'selected' : ''}>${company.name}</option>`
        ).join('');

        const modalHTML = `
        <div class="modal show" id="user-modal" style="display: block; background: rgba(0,0,0,0.5); position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 1000;">
            <div class="modal-content" style="max-width: 800px; margin: 20px auto; background: white; padding: 20px; border-radius: 8px; max-height: 95vh; overflow-y: auto;">
                <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 15px;">
                    <h2 style="margin: 0; color: #333;">${modalTitle}</h2>
                    <button onclick="usersSystem.closeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">×</button>
                </div>
                
                <div class="modal-body">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <!-- Левая колонка - Личная информация -->
                        <div>
                            <h3 style="color: #333; margin-bottom: 15px;">👤 Личная информация</h3>
                            
                            <div style="display: grid; gap: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Фамилия *</label>
                                    <input type="text" id="user-last-name" value="${userData?.last_name || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="Иванов">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Имя *</label>
                                    <input type="text" id="user-first-name" value="${userData?.first_name || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="Иван">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Отчество</label>
                                    <input type="text" id="user-patronymic" value="${userData?.patronymic || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="Иванович">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Email *</label>
                                    <input type="email" id="user-email" value="${userData?.email || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="user@example.com">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Телефон *</label>
                                    <input type="tel" id="user-phone" value="${userData?.phone || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="+79991234567">
                                </div>
                            </div>
                        </div>

                        <!-- Правая колонка - Учетные данные -->
                        <div>
                            <h3 style="color: #333; margin-bottom: 15px;">🔐 Учетные данные</h3>
                            
                            <div style="display: grid; gap: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Логин *</label>
                                    <input type="text" id="user-username" value="${userData?.username || ''}" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="username" ${isEdit ? 'readonly' : ''}>
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Пароль ${isEdit ? '' : '*'}</label>
                                    <input type="password" id="user-password" 
                                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" 
                                           placeholder="${isEdit ? 'Оставьте пустым, чтобы не менять' : 'Введите пароль'}">
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Роль *</label>
                                    <select id="user-role" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        <option value="">Выберите роль</option>
                                        <option value="admin" ${userData?.role === 'admin' ? 'selected' : ''}>Администратор</option>
                                        <option value="manager" ${userData?.role === 'manager' ? 'selected' : ''}>Менеджер</option>
                                        <option value="dispatcher" ${userData?.role === 'dispatcher' ? 'selected' : ''}>Диспетчер</option>
                                        <option value="driver" ${userData?.role === 'driver' ? 'selected' : ''}>Водитель</option>
                                        <option value="accountant" ${userData?.role === 'accountant' ? 'selected' : ''}>Бухгалтер</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Компания</label>
                                    <select id="user-company-id" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        <option value="">Не привязан</option>
                                        ${companyOptions}
                                    </select>
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Статус</label>
                                    <select id="user-status" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        <option value="active" ${!userData || userData?.status === 'active' ? 'selected' : ''}>Активный</option>
                                        <option value="inactive" ${userData?.status === 'inactive' ? 'selected' : ''}>Неактивный</option>
                                        <option value="blocked" ${userData?.status === 'blocked' ? 'selected' : ''}>Заблокирован</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 25px; border-top: 1px solid #eee; padding-top: 20px;">
                    <button onclick="usersSystem.closeModal()" style="padding: 12px 25px; border: 1px solid #ddd; background: white; border-radius: 4px; cursor: pointer; font-size: 14px;">❌ Отмена</button>
                    <button onclick="usersSystem.${isEdit ? 'updateUser' : 'createUser'}()" 
                            style="padding: 12px 25px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: bold;">
                        ${buttonText}
                    </button>
                </div>
            </div>
        </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);
        console.log('✅ Модальное окно пользователя открыто');
    }

    async createUser() {
        console.log('🎯 Создание нового пользователя...');
        
        const userData = {
            first_name: document.getElementById('user-first-name').value.trim(),
            last_name: document.getElementById('user-last-name').value.trim(),
            patronymic: document.getElementById('user-patronymic').value.trim() || null,
            email: document.getElementById('user-email').value.trim(),
            phone: document.getElementById('user-phone').value.trim(),
            username: document.getElementById('user-username').value.trim(),
            password: document.getElementById('user-password').value,
            role: document.getElementById('user-role').value,
            company_id: document.getElementById('user-company-id').value || null,
            status: document.getElementById('user-status').value,
            created_by: window.authSystem?.currentUser?.id || 1
        };

        if (!userData.first_name || !userData.last_name || !userData.email || !userData.phone || !userData.username || !userData.password || !userData.role) {
            this.showNotification('❌ Заполните все обязательные поля', 'error');
            return;
        }

        try {
            console.log('📤 Отправка данных пользователя...');
            
            const response = await fetch('/api/users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(userData)
            });

            const result = await response.json();
            console.log('📥 Ответ сервера:', result);

            if (result.success) {
                this.showNotification('✅ Пользователь успешно создан!', 'success');
                this.closeModal();
                await this.loadUsers();
            } else {
                this.showNotification('❌ Ошибка: ' + result.message, 'error');
            }

        } catch (error) {
            console.error('❌ Ошибка сети:', error);
            this.showNotification('❌ Ошибка сети при создании пользователя', 'error');
        }
    }

    async updateUser() {
        if (!this.currentUser) return;
        
        console.log('🎯 Обновление пользователя:', this.currentUser.id);
        
        const userData = {
            id: this.currentUser.id,
            first_name: document.getElementById('user-first-name').value.trim(),
            last_name: document.getElementById('user-last-name').value.trim(),
            patronymic: document.getElementById('user-patronymic').value.trim() || null,
            email: document.getElementById('user-email').value.trim(),
            phone: document.getElementById('user-phone').value.trim(),
            username: document.getElementById('user-username').value.trim(),
            role: document.getElementById('user-role').value,
            company_id: document.getElementById('user-company-id').value || null,
            status: document.getElementById('user-status').value,
            updated_by: window.authSystem?.currentUser?.id || 1
        };

        const password = document.getElementById('user-password').value;
        if (password) {
            userData.password = password;
        }

        if (!userData.first_name || !userData.last_name || !userData.email || !userData.phone || !userData.username || !userData.role) {
            this.showNotification('❌ Заполните все обязательные поля', 'error');
            return;
        }

        try {
            console.log('📤 Отправка данных для обновления...');
            
            const response = await fetch('/api/users.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(userData)
            });

            const result = await response.json();
            console.log('📥 Ответ сервера:', result);

            if (result.success) {
                this.showNotification('✅ Пользователь успешно обновлен!', 'success');
                this.closeModal();
                await this.loadUsers();
            } else {
                this.showNotification('❌ Ошибка: ' + result.message, 'error');
            }

        } catch (error) {
            console.error('❌ Ошибка сети:', error);
            this.showNotification('❌ Ошибка сети при обновлении пользователя', 'error');
        }
    }

    closeModal() {
        const modal = document.getElementById('user-modal');
        if (modal) {
            modal.remove();
            this.currentUser = null;
            console.log('✅ Модальное окно пользователя закрыто');
        }
    }

    renderUsersTable() {
        const tbody = document.getElementById('users-table-body');
        if (!tbody) {
            console.error('❌ Не найдено tbody для таблицы пользователей');
            return;
        }

        console.log('📊 Отрисовка таблицы пользователей, количество:', this.users.length);

        if (this.users.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px; color: #999;">
                        📭 Нет пользователей для отображения
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = this.users.map(user => `
            <tr>
                <td>${user.id}</td>
                <td><strong>${user.last_name} ${user.first_name}${user.patronymic ? ' ' + user.patronymic : ''}</strong></td>
                <td>${user.username}</td>
                <td>${user.email}</td>
                <td>${user.phone}</td>
                <td>${this.getRoleLabel(user.role)}</td>
                <td>
                    ${this.getStatusBadge(user.status)}
                </td>
                <td>
                    <button onclick="usersSystem.openCreateModal(${this.escapeJson(user)})" 
                            style="padding: 5px 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; margin-right: 5px;">
                        ✏️ Изменить
                    </button>
                    <button onclick="usersSystem.deleteUser(${user.id})" 
                            style="padding: 5px 10px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">
                        🗑️ Удалить
                    </button>
                </td>
            </tr>
        `).join('');
    }

    getRoleLabel(role) {
        const roles = {
            'admin': '👑 Администратор',
            'manager': '📊 Менеджер',
            'dispatcher': '📞 Диспетчер',
            'driver': '🚗 Водитель',
            'accountant': '💰 Бухгалтер'
        };
        return roles[role] || role;
    }

    getStatusBadge(status) {
        const statuses = {
            'active': '<span style="color: green; font-weight: bold;">✓ Активный</span>',
            'inactive': '<span style="color: #999;">○ Неактивный</span>',
            'blocked': '<span style="color: red; font-weight: bold;">⊗ Заблокирован</span>'
        };
        return statuses[status] || status;
    }

    async deleteUser(id) {
        if (!confirm('Вы уверены, что хотите удалить этого пользователя?')) {
            return;
        }

        try {
            const response = await fetch(`/api/users.php?id=${id}`, {
                method: 'DELETE'
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('✅ Пользователь успешно удален!', 'success');
                await this.loadUsers();
            } else {
                this.showNotification('❌ Ошибка: ' + result.message, 'error');
            }

        } catch (error) {
            console.error('❌ Ошибка сети:', error);
            this.showNotification('❌ Ошибка сети при удалении пользователя', 'error');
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
let usersSystem;
document.addEventListener('DOMContentLoaded', () => {
    usersSystem = new UsersSystem();
    usersSystem.init();
});
