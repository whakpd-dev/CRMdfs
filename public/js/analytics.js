document.addEventListener('DOMContentLoaded', () => {
    const baseUrl = document.querySelector('meta[name="base-url"]').content;
    const fromInput = document.getElementById('from-date');
    const toInput = document.getElementById('to-date');
    const periodInput = document.getElementById('period-range');
    const employeeSelect = document.getElementById('employee-filter');
    const departmentSelect = document.getElementById('department-filter');
    const wrapper = document.getElementById('analytics-table-wrapper');
    const clearBtn = document.getElementById('period-clear');

    // --- persistent filter storage ---
    const LS_KEY = 'tasker.analytics.filters';

    const saveFilters = () => {
        const data = {
            from: fromInput.value,
            to: toInput.value,
            employee_id: employeeSelect.value,
            department_id: departmentSelect.value,
        };
        try {
            localStorage.setItem(LS_KEY, JSON.stringify(data));
        } catch (e) {
            console.warn('Unable to save analytics filters', e);
        }
    };

    const restoreFilters = () => {
        try {
            const saved = JSON.parse(localStorage.getItem(LS_KEY) || '{}');
            if (saved.from) fromInput.value = saved.from;
            if (saved.to) toInput.value = saved.to;
            if (saved.employee_id !== undefined) employeeSelect.value = saved.employee_id;
            if (saved.department_id !== undefined) departmentSelect.value = saved.department_id;
        } catch (e) {
            console.warn('Unable to parse analytics filters', e);
        }
    };

    // restore saved filter values before plugin initialisation
    restoreFilters();

    // show/hide clear button depending on current values
    const updateClearBtn = () => {
        const hasValue = (periodInput && periodInput.value && periodInput.value.trim() !== '') || (fromInput.value || toInput.value);
        if (clearBtn) {
            clearBtn.style.display = hasValue ? 'inline-block' : 'none';
        }
    };
    updateClearBtn();



    const loadAnalytics = () => {
        const params = new URLSearchParams({
            from: fromInput.value,
            to: toInput.value,
            employee_id: employeeSelect.value,
            department_id: departmentSelect.value,
        });

        // persist current filter selection
        saveFilters();



        fetch(`${baseUrl}/analytics/data?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((resp) => resp.json())
            .then((data) => {
                wrapper.innerHTML = data.html;
                document.dispatchEvent(new CustomEvent('analytics:updated', { detail: { chart: data.chart, barChart: data.barChart, metrics: data.metrics } }));
            })
            .catch((err) => {
                console.error('Analytics load error', err);
            });
    };


    // Init flatpickr month range
    if (window.flatpickr && window.monthSelectPlugin) {
        const defaultDates = fromInput.value && toInput.value ? [`${fromInput.value}-01`, `${toInput.value}-01`] : undefined;
        flatpickr(periodInput, {
            mode: 'range',
            plugins: [new monthSelectPlugin({ shorthand: true, dateFormat: 'Y-m' })],
            defaultDate: defaultDates,
            onOpen: (selectedDates, dateStr, instance) => {
                // Clear any existing selection when calendar opens to prevent visual artifacts
                // instance.clear();
                // Restore the actual saved values if they exist
                if (fromInput.value) {
                    const dates = [fromInput.value + '-01'];
                    if (toInput.value) {
                        dates.push(toInput.value + '-01');
                    }
                    instance.setDate(dates, false); // false = don't trigger onChange
                }
            },
            onChange: (selectedDates, dateStr, instance) => {
                fromInput.value = selectedDates[0] ? flatpickr.formatDate(selectedDates[0], 'Y-m') : '';

                if (selectedDates.length === 1) {
                    // Single month selected - clear second input and remove range classes
                    toInput.value = '';
                    setTimeout(() => {
                        // Remove range highlighting classes for single month selection
                        if (instance.calendarContainer) {
                            instance.calendarContainer.querySelectorAll('.inRange, .endRange, .startRange')
                                .forEach(el => {
                                    el.classList.remove('inRange', 'endRange');
                                    if (el.classList.contains('startRange') && !el.classList.contains('selected')) {
                                        el.classList.remove('startRange');
                                    }
                                });
                        }
                    }, 0);
                } else {
                    // Range selected - keep both dates
                    toInput.value = selectedDates[1] ? flatpickr.formatDate(selectedDates[1], 'Y-m') : '';
                }

                saveFilters();
                loadAnalytics();
                updateClearBtn();
            },
        });
    }

    // Init select2
    if (window.jQuery && $(employeeSelect).select2) {
        $(employeeSelect).select2({ width: '100%', allowClear: true, placeholder: $('#employee-filter option:first').text() }).on('change', () => { saveFilters(); loadAnalytics(); });
        $(departmentSelect).select2({ width: '100%', allowClear: true, placeholder: $('#department-filter option:first').text() }).on('change', () => { saveFilters(); loadAnalytics(); });
    }

    // Prevent dropdown from opening when clear button is clicked
    ['#employee-filter', '#department-filter'].forEach(function (selector) {
        $(selector).on('select2:clear', function (e) {
            // Add a one-time event handler to prevent the dropdown from opening
            $(this).one('select2:opening', function (e) {
                e.preventDefault();
            });
        });
    });

    // Clear period button
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            if (periodInput && periodInput._flatpickr && typeof periodInput._flatpickr.clear === 'function') {
                periodInput._flatpickr.clear();
            }
            periodInput.value = '';
            fromInput.value = '';
            toInput.value = '';

            saveFilters();
            loadAnalytics();
            updateClearBtn();
        });
    }

    // initial load
    loadAnalytics();


});
