/**
 * Global Search System
 * Универсальный поиск по всем сущностям и параметрам
 */

let searchTimeout = null;
let searchCache = new Map();

async function performGlobalSearch(query) {
    const resultsContainer = document.getElementById('searchResults');
    
    // Скрываем результаты если поиск пустой
    if (!query || query.length < 2) {
        resultsContainer.style.display = 'none';
        return;
    }
    
    // Отменяем предыдущий таймаут
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    
    // Задержка для debounce
    searchTimeout = setTimeout(async () => {
        try {
            // Проверяем кэш
            const cacheKey = query.toLowerCase();
            if (searchCache.has(cacheKey)) {
                displaySearchResults(searchCache.get(cacheKey));
                return;
            }
            
            // Показываем индикатор загрузки
            resultsContainer.innerHTML = `
                <div style="padding: 20px; text-align: center; color: var(--text-muted);">
                    <i class="fas fa-spinner fa-spin"></i> Поиск...
                </div>
            `;
            resultsContainer.style.display = 'block';
            
            // Параллельный поиск по всем сущностям
            const [applications, drivers, vehicles, users, companies] = await Promise.all([
                searchApplications(query),
                searchDrivers(query),
                searchVehicles(query),
                searchUsers(query),
                searchCompanies(query)
            ]);
            
            const results = {
                applications,
                drivers,
                vehicles,
                users,
                companies
            };
            
            // Сохраняем в кэш
            searchCache.set(cacheKey, results);
            
            // Отображаем результаты
            displaySearchResults(results);
            
        } catch (error) {
            console.error('Search error:', error);
            resultsContainer.innerHTML = `
                <div style="padding: 20px; text-align: center; color: var(--danger-color);">
                    <i class="fas fa-exclamation-triangle"></i> Ошибка поиска
                </div>
            `;
        }
    }, 300);
}

async function searchApplications(query) {
    try {
        const response = await fetch(`/api/applications.php?search=${encodeURIComponent(query)}`);
        const data = await response.json();
        return data.success ? (data.items || []) : [];
    } catch (error) {
        console.error('Error searching applications:', error);
        return [];
    }
}

async function searchDrivers(query) {
    try {
        const response = await fetch(`/api/drivers.php?search=${encodeURIComponent(query)}`);
        const data = await response.json();
        return data.success ? (data.items || []) : [];
    } catch (error) {
        console.error('Error searching drivers:', error);
        return [];
    }
}

async function searchVehicles(query) {
    try {
        const response = await fetch(`/api/vehicles.php?search=${encodeURIComponent(query)}`);
        const data = await response.json();
        return data.success ? (data.items || []) : [];
    } catch (error) {
        console.error('Error searching vehicles:', error);
        return [];
    }
}

async function searchUsers(query) {
    try {
        const response = await fetch(`/api/users.php?search=${encodeURIComponent(query)}`);
        const data = await response.json();
        return data.success ? (data.items || []) : [];
    } catch (error) {
        console.error('Error searching users:', error);
        return [];
    }
}

async function searchCompanies(query) {
    try {
        const response = await fetch(`/api/companies.php?search=${encodeURIComponent(query)}`);
        const data = await response.json();
        return data.success ? (data.items || data.companies || []) : [];
    } catch (error) {
        console.error('Error searching companies:', error);
        return [];
    }
}

function displaySearchResults(results) {
    const resultsContainer = document.getElementById('searchResults');

    // Приоритет точных совпадений
    const query = document.getElementById('globalSearch')?.value || '';
    const normalizedQuery = normalizeSearchValue(query);

    const refinedResults = {
        applications: getExactMatches(results.applications, normalizedQuery, [
            'app_number', 'id', 'route_from', 'route_to', 'city', 'customer_name', 'customer_phone'
        ]),
        drivers: getExactMatches(results.drivers, normalizedQuery, [
            'full_name', 'name', 'phone', 'license_number', 'passport', 'city'
        ]),
        vehicles: getExactMatches(results.vehicles, normalizedQuery, [
            'license_plate', 'make', 'model', 'year', 'vin'
        ]),
        users: getExactMatches(results.users, normalizedQuery, [
            'full_name', 'username', 'email', 'phone'
        ]),
        companies: getExactMatches(results.companies, normalizedQuery, [
            'name', 'company_name', 'inn', 'ogrn', 'phone', 'email'
        ])
    };
    
    const totalResults = 
        refinedResults.applications.length + 
        refinedResults.drivers.length + 
        refinedResults.vehicles.length + 
        refinedResults.users.length + 
        refinedResults.companies.length;
    
    if (totalResults === 0) {
        resultsContainer.innerHTML = `
            <div style="padding: 20px; text-align: center; color: var(--text-muted);">
                <i class="fas fa-search"></i> Ничего не найдено
            </div>
        `;
        resultsContainer.style.display = 'block';
        return;
    }
    
    let html = '<div style="padding: 12px;">';
    
    // Заявки
    if (refinedResults.applications.length > 0) {
        html += `<div style="margin-bottom: 16px;">
            <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">
                Заявки (${refinedResults.applications.length})
            </div>`;
        refinedResults.applications.slice(0, 5).forEach(app => {
            html += `
                <a href="/applications.php?id=${app.id}" 
                   onclick="detailModals.openApplication(${app.id}, event); return false;"
                   style="display: block; padding: 8px 12px; margin-bottom: 4px; background: var(--bg-secondary); border-radius: var(--radius); text-decoration: none; color: var(--text-primary); transition: background 0.2s;"
                   onmouseover="this.style.background='var(--hover-bg)'"
                   onmouseout="this.style.background='var(--bg-secondary)'">
                    <div style="font-weight: 500;">
                        <i class="fas fa-file-alt" style="color: var(--primary-color); margin-right: 8px;"></i>
                        Заявка #${app.app_number || app.id}
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                        ${app.route_from || ''} → ${app.route_to || ''} • ${app.trip_date ? new Date(app.trip_date).toLocaleDateString('ru-RU') : ''}
                    </div>
                </a>
            `;
        });
        if (refinedResults.applications.length > 5) {
            html += `<div style="padding: 8px; text-align: center; font-size: 12px; color: var(--text-muted);">
                +${refinedResults.applications.length - 5} ещё
            </div>`;
        }
        html += '</div>';
    }
    
    // Водители
    if (refinedResults.drivers.length > 0) {
        html += `<div style="margin-bottom: 16px;">
            <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">
                Водители (${refinedResults.drivers.length})
            </div>`;
        refinedResults.drivers.slice(0, 5).forEach(driver => {
            html += `
                <a href="/drivers.php?id=${driver.id}" 
                   onclick="detailModals.openDriver(${driver.id}, event); return false;"
                   style="display: block; padding: 8px 12px; margin-bottom: 4px; background: var(--bg-secondary); border-radius: var(--radius); text-decoration: none; color: var(--text-primary); transition: background 0.2s;"
                   onmouseover="this.style.background='var(--hover-bg)'"
                   onmouseout="this.style.background='var(--bg-secondary)'">
                    <div style="font-weight: 500;">
                        <i class="fas fa-user" style="color: var(--success-color); margin-right: 8px;"></i>
                        ${driver.full_name || driver.name}
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                        ${driver.phone || ''} • ${driver.city || ''}
                    </div>
                </a>
            `;
        });
        if (refinedResults.drivers.length > 5) {
            html += `<div style="padding: 8px; text-align: center; font-size: 12px; color: var(--text-muted);">
                +${refinedResults.drivers.length - 5} ещё
            </div>`;
        }
        html += '</div>';
    }
    
    // Автомобили
    if (refinedResults.vehicles.length > 0) {
        html += `<div style="margin-bottom: 16px;">
            <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">
                Автомобили (${refinedResults.vehicles.length})
            </div>`;
        refinedResults.vehicles.slice(0, 5).forEach(vehicle => {
            html += `
                <a href="/vehicles.php?id=${vehicle.id}" 
                   onclick="detailModals.openVehicle(${vehicle.id}, event); return false;"
                   style="display: block; padding: 8px 12px; margin-bottom: 4px; background: var(--bg-secondary); border-radius: var(--radius); text-decoration: none; color: var(--text-primary); transition: background 0.2s;"
                   onmouseover="this.style.background='var(--hover-bg)'"
                   onmouseout="this.style.background='var(--bg-secondary)'">
                    <div style="font-weight: 500;">
                        <i class="fas fa-car" style="color: var(--info-color); margin-right: 8px;"></i>
                        ${vehicle.make || ''} ${vehicle.model || ''}
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                        ${vehicle.license_plate || ''} • ${vehicle.year || ''}
                    </div>
                </a>
            `;
        });
        if (refinedResults.vehicles.length > 5) {
            html += `<div style="padding: 8px; text-align: center; font-size: 12px; color: var(--text-muted);">
                +${refinedResults.vehicles.length - 5} ещё
            </div>`;
        }
        html += '</div>';
    }
    
    // Пользователи
    if (refinedResults.users.length > 0) {
        html += `<div style="margin-bottom: 16px;">
            <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">
                Пользователи (${refinedResults.users.length})
            </div>`;
        refinedResults.users.slice(0, 5).forEach(user => {
            html += `
                <a href="/users.php?id=${user.id}" 
                   onclick="detailModals.openUser(${user.id}, event); return false;"
                   style="display: block; padding: 8px 12px; margin-bottom: 4px; background: var(--bg-secondary); border-radius: var(--radius); text-decoration: none; color: var(--text-primary); transition: background 0.2s;"
                   onmouseover="this.style.background='var(--hover-bg)'"
                   onmouseout="this.style.background='var(--bg-secondary)'">
                    <div style="font-weight: 500;">
                        <i class="fas fa-user-shield" style="color: var(--warning-color); margin-right: 8px;"></i>
                        ${user.full_name || user.username}
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                        ${user.email || ''} • ${user.role || ''}
                    </div>
                </a>
            `;
        });
        if (refinedResults.users.length > 5) {
            html += `<div style="padding: 8px; text-align: center; font-size: 12px; color: var(--text-muted);">
                +${refinedResults.users.length - 5} ещё
            </div>`;
        }
        html += '</div>';
    }
    
    // Компании
    if (refinedResults.companies.length > 0) {
        html += `<div style="margin-bottom: 16px;">
            <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">
                Компании (${refinedResults.companies.length})
            </div>`;
        refinedResults.companies.slice(0, 5).forEach(company => {
            html += `
                <a href="/companies.php?id=${company.id}" 
                   onclick="detailModals.openCompany(${company.id}, event); return false;"
                   style="display: block; padding: 8px 12px; margin-bottom: 4px; background: var(--bg-secondary); border-radius: var(--radius); text-decoration: none; color: var(--text-primary); transition: background 0.2s;"
                   onmouseover="this.style.background='var(--hover-bg)'"
                   onmouseout="this.style.background='var(--bg-secondary)'">
                    <div style="font-weight: 500;">
                        <i class="fas fa-building" style="color: var(--primary-color); margin-right: 8px;"></i>
                        ${company.name}
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                        ${company.phone || ''} • ${company.city || ''}
                    </div>
                </a>
            `;
        });
        if (refinedResults.companies.length > 5) {
            html += `<div style="padding: 8px; text-align: center; font-size: 12px; color: var(--text-muted);">
                +${refinedResults.companies.length - 5} ещё
            </div>`;
        }
        html += '</div>';
    }
    
    html += '</div>';
    
    resultsContainer.innerHTML = html;
    resultsContainer.style.display = 'block';
}

function normalizeSearchValue(value) {
    if (value === null || value === undefined) return '';
    return String(value).trim().toLowerCase();
}

function isExactMatch(value, normalizedQuery) {
    if (!normalizedQuery) return false;
    const normalizedValue = normalizeSearchValue(value);
    if (!normalizedValue) return false;

    if (normalizedValue === normalizedQuery) return true;

    // Числовые ID
    if (!Number.isNaN(Number(normalizedQuery)) && !Number.isNaN(Number(normalizedValue))) {
        return Number(normalizedValue) === Number(normalizedQuery);
    }

    return false;
}

function getExactMatches(items, normalizedQuery, fields) {
    if (!Array.isArray(items)) return [];
    if (!normalizedQuery) return items;

    const exact = items.filter(item =>
        fields.some(field => isExactMatch(item?.[field], normalizedQuery))
    );

    return exact.length > 0 ? exact : items;
}

// Закрытие результатов поиска при клике вне
document.addEventListener('click', function(e) {
    const searchInput = document.getElementById('globalSearch');
    const searchResults = document.getElementById('searchResults');
    
    if (searchInput && searchResults) {
        if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
            searchResults.style.display = 'none';
        }
    }
});

// Очистка кэша каждые 5 минут
setInterval(() => {
    searchCache.clear();
}, 5 * 60 * 1000);
