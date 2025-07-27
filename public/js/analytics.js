document.addEventListener('DOMContentLoaded', () => {
    const baseUrl = document.querySelector('meta[name="base-url"]').content;
    const fromInput = document.getElementById('from-date');
    const toInput = document.getElementById('to-date');
    const periodInput = document.getElementById('period-range');
    const employeeSelect = document.getElementById('employee-filter');
    const departmentSelect = document.getElementById('department-filter');
    const wrapper = document.getElementById('analytics-table-wrapper');



    const loadAnalytics = () => {
        const params = new URLSearchParams({
            from: fromInput.value,
            to: toInput.value,
            employee_id: employeeSelect.value,
            department_id: departmentSelect.value,
        });

        fetch(`${baseUrl}/analytics/data?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((resp) => resp.json())
            .then((data) => {
                wrapper.innerHTML = data.html;
                document.dispatchEvent(new CustomEvent('analytics:updated', { detail: data.chart }));
            })
            .catch((err) => {
                console.error('Analytics load error', err);
            });
    };

    // Polyfill for older Flatpickr: add createDay if missing
    // if (window.flatpickr && !window.flatpickr.prototype?.createDay) {
    //     window.flatpickr.prototype.createDay = function (className, dateObj, _unused, i) {
    //         const dayElem = this._createElement('span', className);
    //         dayElem.textContent = this.formatDate(dateObj, 'M');
    //         dayElem.dateObj = dateObj;
    //         dayElem.$i = i;
    //         return dayElem;
    //     };
    // }

    // Init flatpickr month range
    if (window.flatpickr && window.monthSelectPlugin) {
        flatpickr(periodInput, {
            mode: 'range',
            plugins: [new monthSelectPlugin({ shorthand: true, dateFormat: 'Y-m' })],
            onChange: (selectedDates) => {
                fromInput.value = selectedDates[0] ? flatpickr.formatDate(selectedDates[0], 'Y-m') : '';
                toInput.value = selectedDates[1] ? flatpickr.formatDate(selectedDates[1], 'Y-m') : '';
                loadAnalytics();
            },
        });
    }

    // Init select2
    if (window.jQuery && $(employeeSelect).select2) {
        $(employeeSelect).select2({ width: '100%' }).on('change', loadAnalytics);
        $(departmentSelect).select2({ width: '100%' }).on('change', loadAnalytics);
    }

    // initial load
    loadAnalytics();


});
