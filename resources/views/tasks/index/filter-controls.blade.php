<div class="filter-controls">

    <!-- Mobile filter toggle button (hidden on desktop) -->
    <button type="button" class="btn btn-outline-primary btn-block d-md-none mb-2" id="mobile-filter-toggle">
        <i data-feather="sliders" class="icon-sm mr-1"></i>
        <span>Фильтры</span>
        <span class="badge badge-primary ml-1 d-none" id="active-filters-count"></span>
        <i data-feather="chevron-down" class="icon-sm ml-1" id="filter-toggle-icon"></i>
    </button>

    <form id="filter-form" class="mb-3">

        <div class="row align-items-center mb-md-3">
            <div class="col-6 col-md-6 col-lg mb-3 mb-lg-0">
                <div class="form-group mb-0">
                    <select class="form-control s2" id="department_id" name="department_id">
                        <option value="">Доски задач</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}">{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-6 col-md-6 col-lg mb-3 mb-lg-0">
                <div class="form-group mb-0">
                    <select class="form-control s2" id="responsible_id" name="responsible_id">
                        <option value="">Ответственный</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">
                                @php
                                    $roleNames = $user->position;
                                    $displayName = $user->name . ' ' . $user->surname . ' ';
                                    $displayName .= $roleNames ? $roleNames : '';
                                @endphp
                                {{ $displayName }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-6 col-md-6 col-lg mb-3 mb-lg-0">
                <div class="form-group mb-0">
                    <select class="form-control s2" id="user_id" name="user_id">
                        <option value="">Постановщик</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">
                                @php
                                    $roleNames = $user->position;
                                    $displayName = $user->name . ' ' . $user->surname . ' ';
                                    $displayName .= $roleNames ? $roleNames : '';
                                @endphp
                                {{ $displayName }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-6 col-md-6 col-lg mb-3 mb-lg-0">
                <div class="form-group mb-0">
                    <select class="form-control s2" id="observer_id" name="observer_id">
                        <option value="">Наблюдатель</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">
                                @php
                                    $roleNames = $user->position;
                                    $displayName = $user->name . ' ' . $user->surname . ' ';
                                    $displayName .= $roleNames ? $roleNames : '';
                                @endphp
                                {{ $displayName }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-6 col-md-6 col-lg-auto mb-3 mb-lg-0 pl-lg-3 d-flex align-items-center">

                <div class="custom-control custom-checkbox  ">
                    <input type="checkbox" class="custom-control-input" id="show_completed" name="show_completed">
                    <label class="custom-control-label" for="show_completed">Архив</label>
                </div>
            </div>
        </div>

        <div class="task-filter-search card border-0 bg-light mb-3">
            <div class="card-body py-3 px-3 px-md-4">
                <div class="small text-muted text-uppercase font-weight-semibold mb-2">Поиск</div>
                <div class="row">
                    <div class="col-12 col-md-6 mb-2 mb-md-0">
                        <label for="task_number_search" class="small text-muted mb-1 d-block">Номер задачи</label>
                        <input type="text" class="form-control" id="task_number_search" name="task_number"
                            placeholder="Например, 13294" autocomplete="off">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="task_title_search" class="small text-muted mb-1 d-block">Название задачи</label>
                        <input type="text" class="form-control" id="task_title_search" name="title"
                            placeholder="Введите фрагмент названия…" autocomplete="off">
                    </div>
                </div>
            </div>
        </div>

        <!-- Sorting controls -->
        <div class="row mb-2">
            <div class="col-12 col-md-auto mb-3 mb-md-0 mr-md-auto">
                <div class="d-flex align-items-center flex-wrap gap-3">
                    <span class="text-muted small">Сортировка:</span>
                    <button type="button" class="btn btn-link p-0 sort-btn" id="sort-completion-date"
                        data-sort="completion_date" data-state="off">
                        <i data-feather="calendar" class="icon-sm mr-1"></i>
                        <span>Плановая дата завершения</span>
                        <i class="sort-icon ml-1" data-feather="minus" style="display: none;"></i>
                    </button>
                    <button type="button" class="btn btn-link p-0 sort-btn" id="sort-priority" data-sort="priority"
                        data-state="off">
                        <i data-feather="flag" class="icon-sm mr-1"></i>
                        <span>Приоритет</span>
                        <i class="sort-icon ml-1" data-feather="minus" style="display: none;"></i>
                    </button>
                </div>
            </div>

            <!-- Date range filter row - only visible in completed mode -->
            <div class="col-12" id="date-range-filter-row" style="display: none;">
            <div class="row">
                <div class="col-md-4 mb-3 mb-md-0">
                    <div class="form-group mb-0">
                        <label for="completed_at_from" class="form-label small text-muted">Дата завершения с:</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="completed_at_from" name="completed_at_from"
                                placeholder="дд.мм.гггг" readonly>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" id="clear-from-date"
                                    title="Очистить">
                                    <i data-feather="x" class="icon-sm"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3 mb-md-0">
                    <div class="form-group mb-0">
                        <label for="completed_at_to" class="form-label small text-muted">Дата завершения по:</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="completed_at_to" name="completed_at_to"
                                placeholder="дд.мм.гггг" readonly>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" id="clear-to-date"
                                    title="Очистить">
                                    <i data-feather="x" class="icon-sm"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3 mb-md-0 d-flex align-items-end">
                    <button class="btn btn-outline-primary" type="button" id="clear-date-range"
                        title="Очистить диапазон дат">
                        <i data-feather="calendar" class="icon-sm mr-1"></i>
                        Очистить даты
                    </button>
                </div>
            </div>
            </div>
        </div>
    </form>



</div>


@push('js')
    <script>
        let initialResponsibleOptions;
        let initialUserOptions;
        let initialObserverOptions;
        let fromDatePicker, toDatePicker;

        $(document).ready(function() {
            // Initialize Select2
            $('#user_id').select2({
                allowClear: true,
                placeholder: 'Постановщик',
            });
            $('#responsible_id').select2({
                allowClear: true,
                placeholder: 'Ответственный',
            });
            $('#observer_id').select2({
                allowClear: true,
                placeholder: 'Наблюдатель',
            });
            // $('#department_id').select2({

            // });

            // Function to trigger task reload with delay
            function triggerTaskReload() {
                saveCompletedDateFilters();
                // Directly call debounced loadTasks if available
                if (typeof window.debouncedLoadTasks === 'function') {
                    window.debouncedLoadTasks();
                } else if (typeof loadTasks === 'function') {
                    loadTasks();
                }
            }

            // Initialize Flatpickr for date inputs
            fromDatePicker = flatpickr("#completed_at_from", {
                dateFormat: "d.m.Y",
                allowInput: false,
                clickOpens: true,
                onChange: function(selectedDates, dateStr, instance) {
                    // Update the "to" date picker's minDate
                    if (selectedDates.length > 0) {
                        toDatePicker.set('minDate', selectedDates[0]);
                    }
                    // Save filters and trigger update
                    triggerTaskReload();
                }
            });

            toDatePicker = flatpickr("#completed_at_to", {
                dateFormat: "d.m.Y",
                allowInput: false,
                clickOpens: true,
                onChange: function(selectedDates, dateStr, instance) {
                    // Update the "from" date picker's maxDate
                    if (selectedDates.length > 0) {
                        fromDatePicker.set('maxDate', selectedDates[0]);
                    }
                    // Save filters and trigger update
                    triggerTaskReload();
                }
            });

            // Clear individual date buttons
            $('#clear-from-date').on('click', function() {
                fromDatePicker.setDate(null, false); // false = don't trigger onChange
                toDatePicker.set('minDate', null);
                saveCompletedDateFilters();
                if (typeof window.debouncedLoadTasks === 'function') {
                    window.debouncedLoadTasks();
                }
            });

            $('#clear-to-date').on('click', function() {
                toDatePicker.setDate(null, false); // false = don't trigger onChange
                fromDatePicker.set('maxDate', null);
                saveCompletedDateFilters();
                if (typeof window.debouncedLoadTasks === 'function') {
                    window.debouncedLoadTasks();
                }
            });

            // Clear both dates button
            $('#clear-date-range').on('click', function() {
                fromDatePicker.setDate(null, false); // false = don't trigger onChange
                toDatePicker.setDate(null, false); // false = don't trigger onChange
                fromDatePicker.set('maxDate', null);
                toDatePicker.set('minDate', null);
                saveCompletedDateFilters();
                if (typeof window.debouncedLoadTasks === 'function') {
                    window.debouncedLoadTasks();
                }
            });

            // Function to handle completed mode toggle (made global for initialization)
            window.handleCompletedModeToggle = function() {
                const isCompleted = $('#show_completed').is(':checked');
                const dateRangeRow = $('#date-range-filter-row');

                if (isCompleted) {
                    dateRangeRow.show();
                    // Load saved date filters for completed mode (without triggering onChange)
                    loadCompletedDateFilters();
                } else {
                    dateRangeRow.hide();
                    // Clear date filters when switching to kanban mode (without triggering onChange)
                    if (fromDatePicker && toDatePicker) {
                        // Use silent clear to avoid triggering onChange events
                        fromDatePicker.setDate(null, false); // false = don't trigger onChange
                        toDatePicker.setDate(null, false);
                        fromDatePicker.set('maxDate', null);
                        toDatePicker.set('minDate', null);
                    }
                }
            };

            // Show/hide date range filter based on completed mode
            $('#show_completed').on('change', window.handleCompletedModeToggle);

            // Note: handleCompletedModeToggle is now called during initializeFilters() in kanban-script

            // Sorting button functionality
            let currentSortField = null;
            let currentSortDirection = null;

            function updateSortButton(button, state) {
                const sortIcon = button.find('.sort-icon');

                // Reset all other buttons
                $('.sort-btn').not(button).each(function() {
                    $(this).attr('data-state', 'off');
                    $(this).find('.sort-icon').hide();
                });

                // Update current button
                button.attr('data-state', state);

                if (state === 'off') {
                    sortIcon.hide();
                    currentSortField = null;
                    currentSortDirection = null;
                } else if (state === 'asc') {
                    sortIcon.attr('data-feather', 'chevron-up').show();
                    currentSortField = button.data('sort');
                    currentSortDirection = 'asc';
                } else if (state === 'desc') {
                    sortIcon.attr('data-feather', 'chevron-down').show();
                    currentSortField = button.data('sort');
                    currentSortDirection = 'desc';
                }

                // Refresh feather icons
                feather.replace();
            }

            // Make updateSortButton globally available
            window.updateSortButton = updateSortButton;

            // Sort button click handlers
            $('.sort-btn').on('click', function() {
                const button = $(this);
                const currentState = button.attr('data-state');
                let newState;

                // Cycle through states: off -> asc -> desc -> off
                if (currentState === 'off') {
                    newState = 'asc';
                } else if (currentState === 'asc') {
                    newState = 'desc';
                } else {
                    newState = 'off';
                }

                updateSortButton(button, newState);

                // Save filters and trigger debounced reload
                if (typeof window.saveCurrentFilters === 'function') {
                    window.saveCurrentFilters();
                }
                if (typeof window.debouncedLoadTasks === 'function') {
                    window.debouncedLoadTasks();
                }
            });

            // Prevent dropdown from opening when clear button is clicked
            ['#user_id', '#responsible_id', '#observer_id', '#department_id'].forEach(function(selector) {
                $(selector).on('select2:clear', function(e) {
                    // Add a one-time event handler to prevent the dropdown from opening
                    $(this).one('select2:opening', function(e) {
                        e.preventDefault();
                    });
                });
            });

            // Functions for localStorage persistence of completed date filters
            function loadCompletedDateFilters() {
                try {
                    const saved = JSON.parse(localStorage.getItem('completedTaskDateFilters') || '{}');
                    if (saved.completed_at_from) {
                        fromDatePicker.setDate(saved.completed_at_from, false);
                    }
                    if (saved.completed_at_to) {
                        toDatePicker.setDate(saved.completed_at_to, false);
                    }
                    // Set min/max dates based on saved values
                    if (saved.completed_at_from && saved.completed_at_to) {
                        const fromDate = new Date(saved.completed_at_from.split('.').reverse().join('-'));
                        const toDate = new Date(saved.completed_at_to.split('.').reverse().join('-'));
                        toDatePicker.set('minDate', fromDate);
                        fromDatePicker.set('maxDate', toDate);
                    }
                } catch (e) {
                    // Ignore parsing errors
                }
            }

            function saveCompletedDateFilters() {
                const filters = {
                    completed_at_from: $('#completed_at_from').val() || null,
                    completed_at_to: $('#completed_at_to').val() || null
                };

                const hasAnyDate = filters.completed_at_from || filters.completed_at_to;
                if (hasAnyDate) {
                    localStorage.setItem('completedTaskDateFilters', JSON.stringify(filters));
                } else {
                    localStorage.removeItem('completedTaskDateFilters');
                }
            }

            // Make functions globally available
            window.loadCompletedDateFilters = loadCompletedDateFilters;
            window.saveCompletedDateFilters = saveCompletedDateFilters;
        });

        $(document).ready(function() {
            // Properly bind to Select2 change event
            $('#department_id').select2({
                allowClear: true,
                placeholder: 'Доски задач',
            }).on('select2:select select2:unselect', function(e) {
                // Get the selected department ID
                const departmentId = $(this).val();

                // Get the "New Task" button
                const newTaskButton = $('a[href*="tasks/create"]');

                if (newTaskButton.length > 0) {
                    // Get the base URL (without query parameters)
                    const baseUrl = '{{ route('tasks.create') }}';

                    // Update the URL with the selected department, if any
                    if (departmentId) {
                        newTaskButton.attr('href', baseUrl + '?departments=' + departmentId);
                    } else {
                        newTaskButton.attr('href', baseUrl);
                    }
                }

                // For debugging
                console.log('Department changed to:', departmentId);

                // Update user lists based on department
                updateUserSelects(departmentId);
            });
        });
        // Capture initial options once DOM is ready
        $(document).ready(function() {
            initialResponsibleOptions = $('#responsible_id').html();
            initialUserOptions = $('#user_id').html();
            initialObserverOptions = $('#observer_id').html();
        });

        /**
         * Update Responsible, Poster, and Observer selects according to selected department
         * @param {string|null} departmentId
         * @param {function} callback - Optional callback to execute after users are loaded
         */
        function updateUserSelects(departmentId, callback) {
            const preserved = {
                responsible: captureSelectedOption('#responsible_id'),
                user: captureSelectedOption('#user_id'),
                observer: captureSelectedOption('#observer_id')
            };

            // If no department selected – restore original options
            if (!departmentId) {
                $('#responsible_id').html(initialResponsibleOptions);
                $('#user_id').html(initialUserOptions);
                $('#observer_id').html(initialObserverOptions);
                restorePreservedSelection('#responsible_id', preserved.responsible);
                restorePreservedSelection('#user_id', preserved.user);
                restorePreservedSelection('#observer_id', preserved.observer);
                $('#responsible_id, #user_id, #observer_id').prop('disabled', false).trigger('change.select2');
                if (typeof callback === 'function') {
                    callback();
                }
                return;
            }

            // Disable selects while loading
            $('#responsible_id, #user_id, #observer_id').prop('disabled', true);

            $.ajax({
                url: '{{ route('tasks.users-by-departments') }}',
                type: 'GET',
                data: {
                    department_ids: [departmentId]
                },
                success: function(response) {
                    // Clear current options
                    $('#responsible_id').empty();
                    $('#user_id').empty();
                    $('#observer_id').empty();

                    // Add placeholders
                    $('#responsible_id').append('<option value="">Ответственный</option>');
                    $('#user_id').append('<option value="">Постановщик</option>');
                    $('#observer_id').append('<option value="">Наблюдатель</option>');

                    if (response.users && response.users.length) {
                        response.users.forEach(function(user) {
                            const displayName = user.name + ' ' + user.surname + ' ' + (user.position ?
                                user.position : '');
                            $('#responsible_id').append('<option value="' + user.id + '">' +
                                displayName + '</option>');
                            $('#user_id').append('<option value="' + user.id + '">' + displayName +
                                '</option>');
                            $('#observer_id').append('<option value="' + user.id + '">' + displayName +
                                '</option>');
                        });
                    }

                    // Re-enable and refresh Select2
                    restorePreservedSelection('#responsible_id', preserved.responsible);
                    restorePreservedSelection('#user_id', preserved.user);
                    restorePreservedSelection('#observer_id', preserved.observer);
                    $('#responsible_id, #user_id, #observer_id').prop('disabled', false).trigger(
                        'change.select2');

                    // Execute callback after users are loaded
                    if (typeof callback === 'function') {
                        callback();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error fetching users by departments:', error);
                    $('#responsible_id, #user_id, #observer_id').prop('disabled', false);
                    if (typeof callback === 'function') {
                        callback();
                    }
                }
            });
        }

        function captureSelectedOption(selector) {
            const $select = $(selector);
            const value = $select.val();
            if (!value) {
                return null;
            }

            return {
                value: String(value),
                text: $select.find('option:selected').text()
            };
        }

        function restorePreservedSelection(selector, selected) {
            if (!selected || !selected.value) {
                return;
            }

            const $select = $(selector);
            const escapedValue = selected.value.replace(/"/g, '\\"');
            if (!$select.find('option[value="' + escapedValue + '"]').length) {
                $select.append('<option value="' + selected.value + '">' + selected.text + '</option>');
            }
            $select.val(selected.value);
        }
    </script>
@endpush

@push('css')
    <style>
        .select2-selection__clear {
            right: 20px !important;
            z-index: 12;
            font-size: 22px;
            top: 2px;
            color: #666c8a;
        }

        .sort-btn {
            color: #6c757d;
            text-decoration: none;
            border: none;
            background: none;
            font-size: 0.875rem;
            transition: color 0.2s ease;
        }

        .sort-btn:hover {
            color: #495057;
            text-decoration: none;
        }

        .sort-btn[data-state="asc"],
        .sort-btn[data-state="desc"] {
            color: #007bff;
            font-weight: 500;
        }

        .sort-btn .sort-icon {
            width: 14px;
            height: 14px;
        }

        .d-flex.gap-3>* {
            margin-right: 1rem;
        }

        .d-flex.gap-3>*:last-child {
            margin-right: 0;
        }

        .task-filter-search {
            border-radius: 0.35rem;
            box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.06);
        }
    </style>
@endpush

@push('js')
<script>
$(function() {
    // Mobile filter collapse
    var $toggle = $('#mobile-filter-toggle');
    var $form = $('#filter-form');
    var $icon = $('#filter-toggle-icon');
    var $badge = $('#active-filters-count');
    var isMobile = function() { return window.innerWidth < 768; };

    // Start collapsed on mobile
    if (isMobile()) {
        $form.addClass('mobile-filters-collapsed');
    }

    $toggle.on('click', function() {
        $form.toggleClass('mobile-filters-collapsed');
        if ($form.hasClass('mobile-filters-collapsed')) {
            $icon.replaceWith('<i data-feather="chevron-down" class="icon-sm ml-1" id="filter-toggle-icon"></i>');
        } else {
            $icon.replaceWith('<i data-feather="chevron-up" class="icon-sm ml-1" id="filter-toggle-icon"></i>');
        }
        $icon = $('#filter-toggle-icon');
        feather.replace();
    });

    // Count active filters and show badge
    function updateActiveFiltersCount() {
        var count = 0;
        if ($('#department_id').val()) count++;
        if ($('#responsible_id').val()) count++;
        if ($('#user_id').val()) count++;
        if ($('#observer_id').val()) count++;
        if ($('#task_number_search').val()) count++;
        if ($('#task_title_search').val()) count++;
        if ($('#show_completed').is(':checked')) count++;
        if (count > 0) {
            $badge.text(count).removeClass('d-none');
        } else {
            $badge.addClass('d-none');
        }
    }

    $('#department_id, #responsible_id, #user_id, #observer_id').on('change', updateActiveFiltersCount);
    $('#task_number_search, #task_title_search').on('input', updateActiveFiltersCount);
    $('#show_completed').on('change', updateActiveFiltersCount);
    setTimeout(updateActiveFiltersCount, 500);

    // On resize, toggle visibility
    $(window).on('resize', function() {
        if (!isMobile()) {
            $form.removeClass('mobile-filters-collapsed');
        }
    });
});
</script>
@endpush
