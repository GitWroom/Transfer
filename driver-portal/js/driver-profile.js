/**
 * Driver Profile Module
 * Manages driver profile, documents, and settings
 */

const DriverProfile = (function() {
    'use strict';

    const API_BASE = '/api/drivers-portal.php';
    let driverId = null;
    let documents = [];

    /**
     * Initialize the profile module
     */
    function init() {
        if (DriverPortal.currentDriver) {
            driverId = DriverPortal.currentDriver.id;
        }

        // Load profile data
        loadProfile();
        loadDocuments();

        // Setup form handlers
        setupProfileForm();
        setupStatusForm();
        setupPhotoUpload();
        setupDocumentUpload();
    }

    /**
     * Load profile data
     */
    async function loadProfile() {
        if (!driverId) return;

        try {
            // Driver data is already loaded in DriverPortal
            updateProfileUI(DriverPortal.currentDriver);
        } catch (error) {
            console.error('Failed to load profile:', error);
        }
    }

    /**
     * Update profile UI with driver data
     */
    function updateProfileUI(driver) {
        if (!driver) return;

        // Update avatar
        const avatar = document.getElementById('profile-avatar');
        if (avatar && driver.photo) {
            avatar.innerHTML = `<img src="${driver.photo}" alt="Фото водителя">`;
        }

        // Update name
        const name = document.getElementById('profile-full-name');
        if (name) {
            name.textContent = driver.full_name || 'Не указано';
        }

        // Update fields
        const fields = {
            'profile-first-name': driver.first_name || '',
            'profile-last-name': driver.last_name || '',
            'profile-middle-name': driver.middle_name || '',
            'profile-phone': driver.phone || '',
            'profile-email': driver.email || ''
        };

        Object.entries(fields).forEach(([id, value]) => {
            const el = document.getElementById(id);
            if (el) el.value = value;
        });

        // Update status
        updateStatusUI(driver.driver_status);
    }

    /**
     * Update status UI
     */
    function updateStatusUI(status) {
        const statusSelect = document.getElementById('driver-status-select');
        if (statusSelect) {
            statusSelect.value = status;
        }

        const statusBadge = document.getElementById('profile-status-badge');
        if (statusBadge) {
            const statusMap = {
                'online': { label: '🟢 На линии', class: 'badge-online' },
                'off_duty': { label: '🔴 Выходной', class: 'badge-off_duty' },
                'vacation': { label: '📅 В отпуске', class: 'badge-vacation' },
                'sick_leave': { label: '🏥 На больничном', class: 'badge-sick_leave' }
            };
            const info = statusMap[status] || { label: status, class: '' };
            statusBadge.innerHTML = `<span class="badge ${info.class}">${info.label}</span>`;
        }
    }

    /**
     * Setup profile form handler
     */
    function setupProfileForm() {
        const form = document.getElementById('profile-form');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            const formData = {
                first_name: document.getElementById('profile-first-name')?.value || '',
                last_name: document.getElementById('profile-last-name')?.value || '',
                middle_name: document.getElementById('profile-middle-name')?.value || '',
                phone: document.getElementById('profile-phone')?.value || '',
                email: document.getElementById('profile-email')?.value || ''
            };

            try {
                const data = await DriverPortal.apiRequest(`/drivers/${driverId}/profile`, {
                    method: 'PUT',
                    body: JSON.stringify(formData)
                });

                DriverPortal.showToast('Профиль успешно обновлён', 'success');

                // Update local data
                if (DriverPortal.currentDriver) {
                    Object.assign(DriverPortal.currentDriver, formData);
                    DriverPortal.currentDriver.full_name = 
                        `${formData.last_name} ${formData.first_name} ${formData.middle_name}`.trim();
                }

            } catch (error) {
                console.error('Profile update error:', error);
                DriverPortal.showToast(error.message || 'Ошибка обновления профиля', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    /**
     * Setup status form handler
     */
    function setupStatusForm() {
        const statusSelect = document.getElementById('driver-status-select');
        if (!statusSelect) return;

        statusSelect.addEventListener('change', async () => {
            const newStatus = statusSelect.value;

            try {
                await DriverPortal.apiRequest(`/drivers/${driverId}/status`, {
                    method: 'PUT',
                    body: JSON.stringify({ driver_status: newStatus })
                });

                updateStatusUI(newStatus);
                DriverPortal.showToast('Статус обновлён', 'success');

            } catch (error) {
                console.error('Status update error:', error);
                DriverPortal.showToast(error.message || 'Ошибка обновления статуса', 'error');
                // Revert selection
                statusSelect.value = DriverPortal.currentDriver?.driver_status || 'off_duty';
            }
        });
    }

    /**
     * Setup photo upload handler
     */
    function setupPhotoUpload() {
        const uploadBtn = document.getElementById('photo-upload-btn');
        const fileInput = document.getElementById('photo-input');

        if (!uploadBtn || !fileInput) return;

        uploadBtn.addEventListener('click', () => {
            fileInput.click();
        });

        fileInput.addEventListener('change', async (e) => {
            const file = e.target.files[0];
            if (!file) return;

            // Validate file
            if (!file.type.match(/^image\/(jpeg|jpg|png|gif)$/)) {
                DriverPortal.showToast('Разрешены только изображения (JPEG, PNG, GIF)', 'error');
                return;
            }

            if (file.size > 10 * 1024 * 1024) {
                DriverPortal.showToast('Размер файла не должен превышать 10MB', 'error');
                return;
            }

            const formData = new FormData();
            formData.append('photo', file);

            try {
                const response = await fetch(`${API_BASE}/drivers/${driverId}/photo`, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Update avatar
                    const avatar = document.getElementById('profile-avatar');
                    if (avatar) {
                        avatar.innerHTML = `<img src="${data.photo_url}" alt="Фото водителя">`;
                    }

                    // Update local data
                    if (DriverPortal.currentDriver) {
                        DriverPortal.currentDriver.photo = data.photo_url;
                    }

                    DriverPortal.showToast('Фото успешно загружено', 'success');
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Photo upload error:', error);
                DriverPortal.showToast(error.message || 'Ошибка загрузки фото', 'error');
            }

            // Clear input
            fileInput.value = '';
        });
    }

    /**
     * Load documents list
     */
    async function loadDocuments() {
        if (!driverId) return;

        try {
            const data = await DriverPortal.apiRequest(`/drivers/${driverId}/documents`);
            
            if (data.success) {
                documents = data.documents || [];
                renderDocuments();
            }
        } catch (error) {
            console.error('Failed to load documents:', error);
        }
    }

    /**
     * Render documents list
     */
    function renderDocuments() {
        const container = document.getElementById('documents-list');
        if (!container) return;

        if (documents.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">📄</div>
                    <div class="empty-state-title">Документов нет</div>
                    <div class="empty-state-message">Загрузите необходимые документы</div>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <div class="documents-list">
                ${documents.map(doc => renderDocumentItem(doc)).join('')}
            </div>
        `;

        // Add delete handlers
        document.querySelectorAll('.document-delete-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                deleteDocument(btn.dataset.docId);
            });
        });
    }

    /**
     * Render single document item
     */
    function renderDocumentItem(doc) {
        const typeLabels = {
            'license': 'Водительское удостоверение',
            'insurance': 'Страховка',
            'medical': 'Медицинская справка',
            'passport': 'Паспорт',
            'other': 'Другой документ'
        };

        const typeIcons = {
            'license': '🪪',
            'insurance': '🛡️',
            'medical': '🏥',
            'passport': '📕',
            'other': '📄'
        };

        const statusLabels = {
            'verified': { label: '✓ Проверено', class: 'verified' },
            'pending': { label: '⏳ На проверке', class: 'pending' },
            'expired': { label: '✗ Истёк', class: 'expired' }
        };

        const status = statusLabels[doc.is_verified ? 'verified' : 'pending'] || statusLabels.pending;

        return `
            <div class="document-item" data-doc-id="${doc.id}">
                <div class="document-info">
                    <div class="document-icon">${typeIcons[doc.document_type] || '📄'}</div>
                    <div>
                        <div class="document-name">${typeLabels[doc.document_type] || doc.document_type}</div>
                        <div class="document-meta">
                            ${doc.file_name}
                            ${doc.expiry_date ? ` • Срок: ${DriverPortal.formatDate(doc.expiry_date)}` : ''}
                        </div>
                    </div>
                </div>
                <div class="document-actions">
                    <span class="document-status ${status.class}">${status.label}</span>
                    ${!doc.is_verified ? `
                        <button class="btn btn-small btn-secondary document-delete-btn" data-doc-id="${doc.id}">
                            🗑️
                        </button>
                    ` : ''}
                </div>
            </div>
        `;
    }

    /**
     * Setup document upload handler
     */
    function setupDocumentUpload() {
        const uploadBtn = document.getElementById('document-upload-btn');
        const uploadModal = document.getElementById('document-upload-modal');

        if (!uploadBtn || !uploadModal) return;

        uploadBtn.addEventListener('click', () => {
            // Reset form
            document.getElementById('document-type').value = 'license';
            document.getElementById('document-expiry').value = '';
            document.getElementById('document-file').value = '';

            DriverPortal.openModal('document-upload-modal');
        });

        // Form submit handler
        const uploadForm = document.getElementById('document-upload-form');
        if (uploadForm) {
            uploadForm.addEventListener('submit', async (e) => {
                e.preventDefault();

                const submitBtn = uploadForm.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;

                const fileInput = document.getElementById('document-file');
                const typeSelect = document.getElementById('document-type');
                const expiryInput = document.getElementById('document-expiry');

                if (!fileInput.files[0]) {
                    DriverPortal.showToast('Выберите файл', 'warning');
                    if (submitBtn) submitBtn.disabled = false;
                    return;
                }

                const formData = new FormData();
                formData.append('file', fileInput.files[0]);
                formData.append('document_type', typeSelect.value);
                formData.append('expiry_date', expiryInput.value);

                try {
                    const response = await fetch(`${API_BASE}/drivers/${driverId}/documents`, {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        DriverPortal.showToast('Документ загружен', 'success');
                        DriverPortal.closeModal('document-upload-modal');
                        loadDocuments();
                    } else {
                        throw new Error(data.message);
                    }
                } catch (error) {
                    console.error('Document upload error:', error);
                    DriverPortal.showToast(error.message || 'Ошибка загрузки документа', 'error');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }
    }

    /**
     * Delete document
     */
    async function deleteDocument(docId) {
        if (!confirm('Вы уверены, что хотите удалить этот документ?')) {
            return;
        }

        try {
            const data = await DriverPortal.apiRequest(`/drivers/${driverId}/documents/${docId}`, {
                method: 'DELETE'
            });

            DriverPortal.showToast('Документ удалён', 'success');
            loadDocuments();

        } catch (error) {
            console.error('Document delete error:', error);
            DriverPortal.showToast(error.message || 'Ошибка удаления документа', 'error');
        }
    }

    // Public API
    return {
        init,
        loadProfile,
        loadDocuments
    };
})();
