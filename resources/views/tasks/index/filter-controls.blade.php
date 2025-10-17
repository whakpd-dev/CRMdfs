<div class="filter-controls ">

    <form id="filter-form" class="row mb-3">

        <div class="col-6 col-md-3 mb-3 mb-md-0">
            <div class="form-group mb-0">
                <select class="form-control s2" id="department_id" name="department_id">
                    <option value="">Доски задач</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3 mb-md-0">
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

        <div class="col-6 col-md-3 mb-3 mb-md-0">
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
        <div class="col-6 col-md-3 mb-3 mb-md-0 d-flex align-items-center">

            <div class="custom-control custom-checkbox  ">
                <input type="checkbox" class="custom-control-input" id="show_completed" name="show_completed">
                <label class="custom-control-label" for="show_completed">Архив</label>
            </div>
        </div>

        <!-- Sorting controls -->
        <div class="col-12 col-md-6 my-3 mb-md-0">
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small">Сортировка:</span>
                <button type="button" class="btn btn-link p-0 sort-btn" id="sort-completion-date" data-sort="completion_date"
                    data-state="off">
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
    </form>



</div>


@push('js')
    <script>
        let initialResponsibleOptions;
        let initialUserOptions;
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
            // $('#department_id').select2({

            // });

            // Function to trigger task reload with delay
            function triggerTaskReload() {
                saveCompletedDateFilters();
                // Use setTimeout to ensure loadTasks is available
                setTimeout(function() {
                    if (typeof loadTasks === 'function') {
                        loadTasks();
                    } else if (typeof window.loadTasks === 'function') {
                        window.loadTasks();
                    } else {
                        // Fallback: trigger change on any filter to reload tasks
                        $('#department_id').trigger('change');
                    }
                }, 100);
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
                fromDatePicker.clear();
                toDatePicker.set('minDate', null);
                saveCompletedDateFilters();
                if (typeof loadTasks === 'function') {
                    loadTasks();
                }
            });

            $('#clear-to-date').on('click', function() {
                toDatePicker.clear();
                fromDatePicker.set('maxDate', null);
                saveCompletedDateFilters();
                if (typeof loadTasks === 'function') {
                    loadTasks();
                }
            });

            // Clear both dates button
            $('#clear-date-range').on('click', function() {
                fromDatePicker.clear();
                toDatePicker.clear();
                fromDatePicker.set('maxDate', null);
                toDatePicker.set('minDate', null);
                saveCompletedDateFilters();
                if (typeof loadTasks === 'function') {
                    loadTasks();
                }
            });

            // Function to handle completed mode toggle
            function handleCompletedModeToggle() {
                const isCompleted = $('#show_completed').is(':checked');
                const dateRangeRow = $('#date-range-filter-row');

                if (isCompleted) {
                    dateRangeRow.show();
                    // Load saved date filters for completed mode
                    loadCompletedDateFilters();
                } else {
                    dateRangeRow.hide();
                    // Clear date filters when switching to kanban mode
                    if (fromDatePicker && toDatePicker) {
                        fromDatePicker.clear();
                        toDatePicker.clear();
                        fromDatePicker.set('maxDate', null);
                        toDatePicker.set('minDate', null);
                    }
                }
            }

            // Show/hide date range filter based on completed mode
            $('#show_completed').on('change', handleCompletedModeToggle);

            // Initialize date range filter visibility on page load - with delay to allow localStorage restoration
            setTimeout(function() {
                handleCompletedModeToggle();
            }, 150);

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

                // Save filters if function is available
                if (typeof window.saveCurrentFilters === 'function') {
                    window.saveCurrentFilters();
                }

                triggerTaskReload();
            });

            // Prevent dropdown from opening when clear button is clicked
            ['#user_id', '#responsible_id', '#department_id'].forEach(function(selector) {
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
        });

        /**
         * Update Responsible and Poster selects according to selected department
         * @param {string|null} departmentId
         */
        function updateUserSelects(departmentId) {
            // If no department selected – restore original options
            if (!departmentId) {
                $('#responsible_id').html(initialResponsibleOptions);
                $('#user_id').html(initialUserOptions);
                $('#responsible_id, #user_id').prop('disabled', false).trigger('change.select2');
                return;
            }

            // Disable selects while loading
            $('#responsible_id, #user_id').prop('disabled', true);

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

                    // Add placeholders
                    $('#responsible_id').append('<option value="">Ответственный</option>');
                    $('#user_id').append('<option value="">Постановщик</option>');

                    if (response.users && response.users.length) {
                        response.users.forEach(function(user) {
                            const displayName = user.name + ' ' + user.surname + ' ' + (user.position ?
                                user.position : '');
                            $('#responsible_id').append('<option value="' + user.id + '">' +
                                displayName + '</option>');
                            $('#user_id').append('<option value="' + user.id + '">' + displayName +
                                '</option>');
                        });
                    }

                    // Auto-select saved responsible and user if stored in localStorage
                    try {
                        const saved = JSON.parse(localStorage.getItem('kanbanTaskFilters') || '{}');
                        if (saved.responsible_id) {
                            $('#responsible_id').val(saved.responsible_id).trigger('change.select2');
                        }
                        if (saved.user_id) {
                            $('#user_id').val(saved.user_id).trigger('change.select2');
                        }
                    } catch (e) {
                        console.warn('Cannot parse saved kanban filters:', e);
                    }

                    // Re-enable and refresh Select2
                    $('#responsible_id, #user_id').prop('disabled', false).trigger('change.select2');
                },
                error: function(xhr, status, error) {
                    console.error('Error fetching users by departments:', error);
                    $('#responsible_id, #user_id').prop('disabled', false);
                }
            });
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
    </style>
@endpush
