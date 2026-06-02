(function () {
    function qs(sel) { return document.querySelector(sel); }
    function qsa(sel) { return Array.prototype.slice.call(document.querySelectorAll(sel)); }

    function updateSections() {
        var modeEl = qs('#schedule_mode');
        if (!modeEl) return;
        var mode = modeEl.value || '';
        
        // Hide all schedule mode sections
        qsa('.schedule-mode-section').forEach(function (el) { el.style.display = 'none'; });
        
        // Show/hide days_to_complete section based on mode
        var daysToCompleteSection = qs('#days-to-complete-section');
        if (daysToCompleteSection) {
            daysToCompleteSection.style.display = mode ? '' : 'none';
        }
        
        // Show specific mode sections
        if (mode === 'every_n_days') {
            var s = qs('#section-every'); if (s) s.style.display = '';
        } else if (mode === 'on_month_days') {
            var s2 = qs('#section-monthdays'); if (s2) s2.style.display = '';
            var s2b = qs('#section-1c-schedule'); if (s2b) s2b.style.display = '';
        } else if (mode === 'on_specific_dates') {
            var s3 = qs('#section-dates'); if (s3) s3.style.display = '';
        } else if (mode === 'from_1c_schedule') {
            var s4 = qs('#section-1c-schedule'); if (s4) s4.style.display = '';
        }

        // Expose for tasks form (jQuery): показать фильтры по должности/подразделению для графика 1С
        if (typeof window !== 'undefined' && window.jQuery) {
            window.jQuery(document).trigger('scheduleModeChanged', [mode]);
        }
    }

    function buildDateRow(idx, dateVal, timeVal) {
        var wrapper = document.createElement('div');
        wrapper.className = 'row align-items-end mb-2 date-row';
        wrapper.dataset.index = String(idx);

        var dateCol = document.createElement('div');
        dateCol.className = 'col-md-6';
        var dateInput = document.createElement('input');
        dateInput.type = 'text';
        dateInput.className = 'form-control';
        dateInput.name = 'dates[' + idx + '][date]';
        dateInput.placeholder = 'YYYY-MM-DD';
        if (dateVal) dateInput.value = dateVal;
        dateCol.appendChild(dateInput);

        var timeCol = document.createElement('div');
        timeCol.className = 'col-md-4';
        var timeInput = document.createElement('input');
        timeInput.type = 'text';
        timeInput.className = 'form-control';
        timeInput.name = 'dates[' + idx + '][time]';
        timeInput.placeholder = 'HH:MM';
        timeInput.value = timeVal || (qs('#default_specific_time') ? qs('#default_specific_time').value : '14:00');
        timeCol.appendChild(timeInput);

        var rmCol = document.createElement('div');
        rmCol.className = 'col-md-2';
        var rmBtn = document.createElement('button');
        rmBtn.type = 'button';
        rmBtn.className = 'btn btn-outline-danger btn-sm remove-date-btn';
        rmBtn.textContent = 'Удалить';
        rmBtn.addEventListener('click', function () {
            wrapper.parentNode && wrapper.parentNode.removeChild(wrapper);
        });
        rmCol.appendChild(rmBtn);

        wrapper.appendChild(dateCol);
        wrapper.appendChild(timeCol);
        wrapper.appendChild(rmCol);
        return wrapper;
    }

    function initDatesRepeater(onRowAdded) {
        var container = qs('#dates-rows');
        var addBtn = qs('#add-date-btn');
        if (!container || !addBtn) return;

        function nextIndex() {
            var rows = qsa('#dates-rows .date-row');
            if (!rows.length) return 0;
            var last = rows[rows.length - 1];
            var val = parseInt(last.dataset.index || '0', 10);
            return isNaN(val) ? rows.length : val + 1;
        }

        addBtn.addEventListener('click', function () {
            var idx = nextIndex();
            var row = buildDateRow(idx);
            container.appendChild(row);
            if (typeof onRowAdded === 'function') {
                onRowAdded(row);
            }
        });

        // Initialize existing rows (for edit mode)
        var existingRows = qsa('#dates-rows .date-row');
        if (existingRows.length > 0) {
            existingRows.forEach(function(row) {
                // Attach remove button handler
                var rmBtn = row.querySelector('.remove-date-btn');
                if (rmBtn) {
                    rmBtn.addEventListener('click', function() {
                        row.parentNode && row.parentNode.removeChild(row);
                    });
                }
                // Initialize flatpickr for existing rows
                if (typeof onRowAdded === 'function') {
                    onRowAdded(row);
                }
            });
        } else {
            // If mode preselected as on_specific_dates and no rows, add first row
            var modeEl = qs('#schedule_mode');
            if (modeEl && modeEl.value === 'on_specific_dates') {
                var initialRow = buildDateRow(0);
                container.appendChild(initialRow);
                if (typeof onRowAdded === 'function') {
                    onRowAdded(initialRow);
                }
            }
        }
    }

    function init() {
        var modeEl = qs('#schedule_mode');
        if (modeEl) {
            // Native change listener (fallback)
            modeEl.addEventListener('change', updateSections);
            // Initial render
            updateSections();
        }
        // Bind Select2 events as well when jQuery is present
        if (typeof window !== 'undefined' && window.jQuery) {
            var $doc = window.jQuery(document);
            $doc.on('change', '#schedule_mode', updateSections);
            $doc.on('select2:select select2:clear', '#schedule_mode', updateSections);
        }
        // Expose a helper in case we need to force-refresh from elsewhere
        if (typeof window !== 'undefined') {
            window.__updateScheduleSections = updateSections;
        }

        // Flatpickr helpers
        function initFlatpickrForRow(row) {
            if (typeof flatpickr === 'undefined') return;
            try {
                var dateInput = row.querySelector('input[name^="dates["][name$="[date]"]');
                var timeInput = row.querySelector('input[name^="dates["][name$="[time]"]');
                if (dateInput) {
                    // Ensure text type for Flatpickr
                    dateInput.setAttribute('type', 'text');
                    flatpickr(dateInput, {
                        // Submit value to server in ISO format to satisfy validation (Y-m-d)
                        dateFormat: 'Y-m-d',
                        // Show value to user in Russian format (d.m.Y)
                        altInput: true,
                        altFormat: 'd.m.Y',
                        altInputClass: 'form-control',
                        allowInput: true
                    });
                }
                if (timeInput) {
                    timeInput.setAttribute('type', 'text');
                    var lastHourValue = '';
                    var lastMinuteValue = '';
                    var isTyping = false;
                    
                    var fpInstance = flatpickr(timeInput, {
                        enableTime: true,
                        noCalendar: true,
                        time_24hr: true,
                        dateFormat: 'H:i',
                        allowInput: true,
                        onReady: function(selectedDates, dateStr, instance) {
                            var fpInput = instance.input;
                            var hourInput = instance.hourElement;
                            var minuteInput = instance.minuteElement;
                            
                            // Listen to the hour/minute inputs if they exist
                            if (hourInput) {
                                hourInput.addEventListener('input', function(e) {
                                    isTyping = true;
                                    lastHourValue = this.value;
                                });
                            }
                            if (minuteInput) {
                                minuteInput.addEventListener('input', function(e) {
                                    isTyping = true;
                                    lastMinuteValue = this.value;
                                });
                            }
                            
                            // Also listen to the main input
                            fpInput.addEventListener('input', function(e) {
                                isTyping = true;
                            });
                        },
                        onClose: function(selectedDates, dateStr, instance) {
                            var hourInput = instance.hourElement;
                            var minuteInput = instance.minuteElement;
                            
                            // Get current values from the elements
                            var currentHour = lastHourValue || (hourInput ? hourInput.value : '');
                            var currentMinute = lastMinuteValue || (minuteInput ? minuteInput.value : '');
                            
                            // Build the time string from hour and minute
                            if (isTyping && (lastHourValue || lastMinuteValue)) {
                                try {
                                    var hour = currentHour || '00';
                                    var minute = currentMinute || '00';
                                    
                                    // Pad with zeros if needed
                                    if (hour.length === 1) hour = '0' + hour;
                                    if (minute.length === 1) minute = '0' + minute;
                                    
                                    var valueToSet = hour + ':' + minute;
                                    instance.setDate(valueToSet, true);
                                } catch (e) {
                                    // Silent fail
                                }
                            }
                            lastHourValue = '';
                            lastMinuteValue = '';
                            isTyping = false;
                        }
                    });
                }
            } catch (e) { /* noop */ }
        }

        function initSingleTimePicker(selector) {
            if (typeof flatpickr === 'undefined') return;
            var el = qs(selector);
            if (!el) return;
            try {
                // Ensure text type for Flatpickr
                el.setAttribute('type', 'text');
                var lastHourValue = '';
                var lastMinuteValue = '';
                var isTyping = false;
                
                var fpInstance = flatpickr(el, {
                    enableTime: true,
                    noCalendar: true,
                    time_24hr: true,
                    dateFormat: 'H:i',
                    allowInput: true,
                    onReady: function(selectedDates, dateStr, instance) {
                        var fpInput = instance.input;
                        var hourInput = instance.hourElement;
                        var minuteInput = instance.minuteElement;
                        
                        // Listen to the hour/minute inputs if they exist
                        if (hourInput) {
                            hourInput.addEventListener('input', function(e) {
                                isTyping = true;
                                lastHourValue = this.value;
                            });
                        }
                        if (minuteInput) {
                            minuteInput.addEventListener('input', function(e) {
                                isTyping = true;
                                lastMinuteValue = this.value;
                            });
                        }
                        
                        // Also listen to the main input
                        fpInput.addEventListener('input', function(e) {
                            isTyping = true;
                        });
                    },
                    onClose: function(selectedDates, dateStr, instance) {
                        var hourInput = instance.hourElement;
                        var minuteInput = instance.minuteElement;
                        
                        // Get current values from the elements
                        var currentHour = lastHourValue || (hourInput ? hourInput.value : '');
                        var currentMinute = lastMinuteValue || (minuteInput ? minuteInput.value : '');
                        
                        // Build the time string from hour and minute
                        if (isTyping && (lastHourValue || lastMinuteValue)) {
                            try {
                                var hour = currentHour || '00';
                                var minute = currentMinute || '00';
                                
                                // Pad with zeros if needed
                                if (hour.length === 1) hour = '0' + hour;
                                if (minute.length === 1) minute = '0' + minute;
                                
                                var valueToSet = hour + ':' + minute;
                                instance.setDate(valueToSet, true);
                            } catch (e) {
                                // Silent fail
                            }
                        }
                        lastHourValue = '';
                        lastMinuteValue = '';
                        isTyping = false;
                    }
                });
            } catch (e) { /* noop */ }
        }

        function initGlobalTimePickers() {
            initSingleTimePicker('#every_n_days_time');
            initSingleTimePicker('#month_time');
            initSingleTimePicker('#default_specific_time');
        }

        initDatesRepeater(initFlatpickrForRow);
        initGlobalTimePickers();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
