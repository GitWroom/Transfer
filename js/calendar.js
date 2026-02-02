// Sidebar calendar implementation
// Renders mini calendar in sidebar and dispatches `calendar:dateChanged` event on selection.

(function () {
    'use strict';

    const DAY_HEADERS_HTML = `
        <div class="calendar-day-header">Пн</div>
        <div class="calendar-day-header">Вт</div>
        <div class="calendar-day-header">Ср</div>
        <div class="calendar-day-header">Чт</div>
        <div class="calendar-day-header">Пт</div>
        <div class="calendar-day-header">Сб</div>
        <div class="calendar-day-header">Вс</div>
    `;

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function formatDate(date) {
        return `${date.getFullYear()}-${pad2(date.getMonth() + 1)}-${pad2(date.getDate())}`;
    }

    function isValidDateString(value) {
        return typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value);
    }

    function parseDateString(value) {
        if (!isValidDateString(value)) return null;
        const [y, m, d] = value.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        if (Number.isNaN(dt.getTime())) return null;
        if (dt.getFullYear() !== y || dt.getMonth() !== (m - 1) || dt.getDate() !== d) return null;
        return dt;
    }

    function dispatchDateChanged(dateStr) {
        document.dispatchEvent(new CustomEvent('calendar:dateChanged', {
            detail: { date: dateStr }
        }));
    }

    function navigateApplicationsWithDate(dateStr) {
        const pathname = window.location.pathname || '';
        if (!/\/applications\.php$/.test(pathname)) return;

        const url = new URL(window.location.href);
        url.searchParams.set('date', dateStr);
        window.location.href = url.toString();
    }

    window.initCalendar = function initCalendar() {
        const grid = document.getElementById('calendar-grid');
        const monthSelect = document.getElementById('calendar-month');
        const yearSelect = document.getElementById('calendar-year');

        if (!grid || !monthSelect || !yearSelect) return;

        const monthNames = [
            'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь',
            'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'
        ];

        let selectedDateStr;
        try {
            selectedDateStr = localStorage.getItem('selectedDate');
        } catch (e) {
            selectedDateStr = null;
        }

        if (!isValidDateString(selectedDateStr)) {
            selectedDateStr = formatDate(new Date());
        }

        let selectedDate = parseDateString(selectedDateStr) || new Date();

        // Populate month/year selects
        monthSelect.innerHTML = '';
        monthNames.forEach((name, idx) => {
            const opt = document.createElement('option');
            opt.value = String(idx);
            opt.textContent = name;
            monthSelect.appendChild(opt);
        });

        const currentYear = new Date().getFullYear();
        const startYear = currentYear - 2;
        const endYear = currentYear + 3;
        yearSelect.innerHTML = '';
        for (let y = startYear; y <= endYear; y++) {
            const opt = document.createElement('option');
            opt.value = String(y);
            opt.textContent = String(y);
            yearSelect.appendChild(opt);
        }

        function render(year, month) {
            grid.innerHTML = DAY_HEADERS_HTML;

            const firstDay = new Date(year, month, 1);
            const daysInMonth = new Date(year, month + 1, 0).getDate();

            // JS: Sunday=0..Saturday=6, we need Monday=0..Sunday=6
            const firstDayIndex = (firstDay.getDay() + 6) % 7;

            for (let i = 0; i < firstDayIndex; i++) {
                const empty = document.createElement('div');
                empty.className = 'calendar-day calendar-day-empty';
                empty.setAttribute('aria-hidden', 'true');
                grid.appendChild(empty);
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const dt = new Date(year, month, day);
                const dtStr = formatDate(dt);

                const cell = document.createElement('div');
                cell.className = 'calendar-day';
                cell.dataset.date = dtStr;
                cell.textContent = String(day);

                if (dtStr === selectedDateStr) {
                    cell.classList.add('selected');
                }

                grid.appendChild(cell);
            }
        }

        function setSelectedDate(dateStr, { silent = false } = {}) {
            if (!isValidDateString(dateStr)) return;

            selectedDateStr = dateStr;
            selectedDate = parseDateString(dateStr) || selectedDate;

            try {
                localStorage.setItem('selectedDate', selectedDateStr);
            } catch (e) {
                // ignore
            }

            monthSelect.value = String(selectedDate.getMonth());
            yearSelect.value = String(selectedDate.getFullYear());
            render(selectedDate.getFullYear(), selectedDate.getMonth());

            if (!silent) {
                dispatchDateChanged(selectedDateStr);
                navigateApplicationsWithDate(selectedDateStr);
            }
        }

        // Initial render
        monthSelect.value = String(selectedDate.getMonth());
        yearSelect.value = String(selectedDate.getFullYear());
        render(selectedDate.getFullYear(), selectedDate.getMonth());

        // On first load, notify listeners (dashboard KPI) but don't navigate
        dispatchDateChanged(selectedDateStr);

        monthSelect.addEventListener('change', () => {
            const year = Number(yearSelect.value);
            const month = Number(monthSelect.value);

            const dt = new Date(year, month, 1);
            setSelectedDate(formatDate(dt));
        });

        yearSelect.addEventListener('change', () => {
            const year = Number(yearSelect.value);
            const month = Number(monthSelect.value);

            const dt = new Date(year, month, 1);
            setSelectedDate(formatDate(dt));
        });

        grid.addEventListener('click', (e) => {
            const target = e.target.closest('.calendar-day');
            if (!target || target.classList.contains('calendar-day-empty')) return;

            const dateStr = target.dataset.date;
            if (!dateStr) return;

            setSelectedDate(dateStr);
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.initCalendar === 'function') {
            window.initCalendar();
        }
    });
})();
