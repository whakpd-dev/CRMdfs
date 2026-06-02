<script src="{{ customAsset('admin/js/Sortable.min.js') }}"></script>
<script>
    // ---------- Filter persistence helpers ----------
    function loadSavedKanbanFilters() {
        try {
            return JSON.parse(localStorage.getItem('kanbanTaskFilters') || '{}');
        } catch (e) {
            return {};
        }
    }

    function saveKanbanFilters(filters) {
        const hasAny = filters.department_id || filters.responsible_id || filters.user_id || filters.observer_id ||
            filters.showCompleted || filters.sort_field || filters.sort_direction || filters.task_number ||
            filters.title;
        if (hasAny) {
            localStorage.setItem('kanbanTaskFilters', JSON.stringify(filters));
        } else {
            localStorage.removeItem('kanbanTaskFilters');
        }
    }

    // ---------- Debounce utility ----------
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    window.initTaskAvatarTooltips = function() {
        $('.user-avatar-container[data-toggle="tooltip"]').each(function() {
            const $el = $(this);
            $el.tooltip('dispose');
            $el.tooltip({
                container: 'body',
                boundary: 'window',
                trigger: 'hover',
                delay: { show: 350, hide: 100 }
            });
        });
    };

    // Global flag to prevent loadTasks during initialization
    let isInitializingFilters = true;

    $(function() {
        // ---------------- Centralized Filter Initialization ----------------
        function initializeFilters() {
            const savedFilters = loadSavedKanbanFilters();

            // Restore department filter (without triggering change)
            if (savedFilters.department_id) {
                $('#department_id').val(savedFilters.department_id);
                $('#department_id').trigger('change.select2'); // Only update Select2 display

                // Update "New Task" button URL
                const newTaskButton = $('a[href*="tasks/create"]');
                if (newTaskButton.length > 0) {
                    const baseUrl = '{{ route('tasks.create') }}';
                    newTaskButton.attr('href', baseUrl + '?departments=' + savedFilters.department_id);
                }

                // Populate users select to match department (synchronously if possible)
                if (typeof updateUserSelects === 'function') {
                    updateUserSelects(savedFilters.department_id, function() {
                        // After user lists are populated, restore user filters
                        if (savedFilters.responsible_id) {
                            $('#responsible_id').val(savedFilters.responsible_id);
                            $('#responsible_id').trigger('change.select2');
                        }
                        if (savedFilters.user_id) {
                            $('#user_id').val(savedFilters.user_id);
                            $('#user_id').trigger('change.select2');
                        }
                        if (savedFilters.observer_id) {
                            $('#observer_id').val(savedFilters.observer_id);
                            $('#observer_id').trigger('change.select2');
                        }

                        // Mark initialization as complete AFTER all filters are restored
                        isInitializingFilters = false;

                        // Load tasks ONCE after all filters are restored
                        loadTasks();
                    });
                }
            } else {
                // No department filter, restore user filters immediately
                if (savedFilters.responsible_id) {
                    $('#responsible_id').val(savedFilters.responsible_id);
                    $('#responsible_id').trigger('change.select2');
                }
                if (savedFilters.user_id) {
                    $('#user_id').val(savedFilters.user_id);
                    $('#user_id').trigger('change.select2');
                }
                if (savedFilters.observer_id) {
                    $('#observer_id').val(savedFilters.observer_id);
                    $('#observer_id').trigger('change.select2');
                }
            }

            $('#task_number_search').val(savedFilters.task_number || '');
            $('#task_title_search').val(savedFilters.title || '');

            // Restore show completed checkbox (without triggering change)
            if (typeof savedFilters.showCompleted !== 'undefined') {
                $('#show_completed').prop('checked', savedFilters.showCompleted);
                // Manually trigger the date range visibility
                if (typeof handleCompletedModeToggle === 'function') {
                    handleCompletedModeToggle();
                }
            }

            // Restore sorting filters (without triggering change)
            if (savedFilters.sort_field && savedFilters.sort_direction) {
                const sortButton = $(`.sort-btn[data-sort="${savedFilters.sort_field}"]`);
                if (sortButton.length) {
                    if (typeof window.updateSortButton === 'function') {
                        window.updateSortButton(sortButton, savedFilters.sort_direction);
                    } else {
                        // Fallback: set attributes directly
                        sortButton.attr('data-state', savedFilters.sort_direction);
                        const sortIcon = sortButton.find('.sort-icon');
                        if (savedFilters.sort_direction === 'asc') {
                            sortIcon.attr('data-feather', 'chevron-up').show();
                        } else if (savedFilters.sort_direction === 'desc') {
                            sortIcon.attr('data-feather', 'chevron-down').show();
                        }
                        feather.replace();
                    }
                }
            }

            // If department filter exists, wait for AJAX callback to complete initialization
            // Otherwise, mark initialization as complete and load tasks now
            if (!savedFilters.department_id) {
                isInitializingFilters = false;
                loadTasks();
            }
            // Note: When department_id exists, isInitializingFilters = false and loadTasks()
            // are called inside the updateUserSelects callback (see above)
        }

        // Debounced version of loadTasks for filter changes (300ms delay)
        const debouncedLoadTasks = debounce(function() {
            if (!isInitializingFilters) {
                loadTasks();
            }
        }, 300);

        // Make debouncedLoadTasks globally accessible
        window.debouncedLoadTasks = debouncedLoadTasks;

        function initTaskActionPopovers() {
            const isTouchDevice = window.matchMedia('(hover: none), (pointer: coarse)').matches;
            const $indicators = $('.task-action-indicator');

            // Dispose previous instances to prevent duplicate handlers and flicker.
            $indicators.popover('dispose');

            $indicators.popover({
                container: 'body',
                sanitize: false,
                trigger: 'manual',
                html: true,
                placement: 'top'
            });

            $(document).off('.taskActionPopover');

            if (isTouchDevice) {
                $(document).on('click.taskActionPopover', '.task-action-indicator', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const $this = $(this);
                    $('.task-action-indicator').not($this).popover('hide');
                    $this.popover('toggle');
                });

                $(document).on('click.taskActionPopover', function(e) {
                    if (!$(e.target).closest('.task-action-indicator, .popover').length) {
                        $('.task-action-indicator').popover('hide');
                    }
                });

                return;
            }

            $(document).on('mouseenter.taskActionPopover focusin.taskActionPopover', '.task-action-indicator', function() {
                const $this = $(this);
                clearTimeout($this.data('popoverHideTimer'));
                $('.task-action-indicator').not($this).popover('hide');
                $this.popover('show');
            });

            $(document).on('mouseleave.taskActionPopover focusout.taskActionPopover', '.task-action-indicator', function() {
                const $this = $(this);
                const timer = setTimeout(function() {
                    $this.popover('hide');
                }, 140);
                $this.data('popoverHideTimer', timer);
            });

            $(document).on('mouseenter.taskActionPopover', '.popover', function() {
                const id = $(this).attr('id');
                if (!id) return;
                const trigger = $(`[aria-describedby="${id}"]`);
                clearTimeout(trigger.data('popoverHideTimer'));
            });

            $(document).on('mouseleave.taskActionPopover', '.popover', function() {
                const id = $(this).attr('id');
                if (!id) return;
                const trigger = $(`[aria-describedby="${id}"]`);
                trigger.popover('hide');
            });
        }

        window.addEventListener('tasker:new-notifications', function() {
            if ($('.task-action-indicator[aria-describedby]').length > 0) {
                return;
            }
            if (!isInitializingFilters) {
                debouncedLoadTasks();
            }
        });

        // Save filters on any change (with debounced reload)
        $('#department_id, #responsible_id, #user_id, #observer_id, #show_completed').on('change', function() {
            saveCurrentFilters();
            if (!isInitializingFilters) {
                debouncedLoadTasks();
            }
        });

        $('#task_number_search, #task_title_search').on('input', function() {
            saveCurrentFilters();
            if (!isInitializingFilters) {
                debouncedLoadTasks();
            }
        });

        // Function to save current filters including sorting
        function saveCurrentFilters() {
            // Don't save during initialization to prevent overwriting with empty values
            if (isInitializingFilters) {
                return;
            }

            // Get current sorting state
            let sortField = null;
            let sortDirection = null;

            $('.sort-btn').each(function() {
                const state = $(this).attr('data-state');
                if (state !== 'off') {
                    sortField = $(this).data('sort');
                    sortDirection = state;
                }
            });

            const currentFilters = {
                department_id: $('#department_id').val() || null,
                responsible_id: $('#responsible_id').val() || null,
                user_id: $('#user_id').val() || null,
                observer_id: $('#observer_id').val() || null,
                task_number: $('#task_number_search').val() || null,
                title: $('#task_title_search').val() || null,
                showCompleted: $('#show_completed').is(':checked'),
                sort_field: sortField,
                sort_direction: sortDirection
            };
            saveKanbanFilters(currentFilters);
        }

        // Make saveCurrentFilters globally available for sorting buttons
        window.saveCurrentFilters = saveCurrentFilters;
        // Function to get task_id from URL query parameters
        function getTaskIdFromUrl() {
            const urlParams = new URLSearchParams(window.location.search);
            return urlParams.get('task_id');
        }

        // Function to open task modal by ID
        function openTaskModal(taskId) {
            // Use the global function from common-scripts.blade.php
            openAndPopulateTaskModal(taskId);
        }

        /** Equal drop zone height: all columns match the tallest (fixes short columns when dragging from a long one). */
        function equalizeKanbanColumnHeights() {
            if ($('#show_completed').is(':checked')) {
                return;
            }
            const kanbanView = document.getElementById('kanban-view');
            if (!kanbanView || window.getComputedStyle(kanbanView).display === 'none') {
                return;
            }
            const cols = document.querySelectorAll('#kanban-view .kanban-board .kanban-column');
            if (!cols.length) {
                return;
            }
            cols.forEach(function(col) {
                col.style.minHeight = '';
            });
            var maxH = 300;
            cols.forEach(function(col) {
                var h = col.scrollHeight;
                if (h > maxH) {
                    maxH = h;
                }
            });
            cols.forEach(function(col) {
                col.style.minHeight = maxH + 'px';
            });
        }

        // Initialize Sortable for each kanban column
        const columns = document.querySelectorAll('.kanban-column');

        // Track if we're dragging to distinguish from clicks
        window.isDragging = false;

        columns.forEach(column => {
            new Sortable(column, {
                group: 'tasks',
                disabled: false,
                delay: 120,
                delayOnTouchOnly: true,
                touchStartThreshold: 5,
                fallbackOnBody: true,
                fallbackTolerance: 3,
                emptyInsertThreshold: 80,
                animation: 150,
                ghostClass: 'task-card-ghost',
                chosenClass: 'task-card-chosen',
                dragClass: 'task-card-drag',
                fallbackClass: 'task-card-fallback',
                filter: '.task-status-locked, .user-avatar-container, .copy-task-btn, .task-number-link, .task-action-indicator, .status-circle-clickable',
                preventOnFilter: false,
                onMove: function(evt) {
                    const canChangeStatus = evt.dragged.getAttribute(
                        'data-can-change-status');
                    return canChangeStatus === 'true';
                },
                onStart: function() {
                    window.isDragging = true;
                    document.body.classList.add('sortable-dragging');
                },
                onEnd: function(evt) {
                    const taskId = evt.item.getAttribute('data-id');
                    const newStatus = evt.to.getAttribute('data-status');

                    updateTaskStatus(
                        taskId,
                        newStatus,
                        function(response) {
                            showNotification('Статус задачи обновлен', 'success');
                            evt.item.setAttribute('data-status', newStatus);
                            requestAnimationFrame(function() {
                                equalizeKanbanColumnHeights();
                            });
                        },
                        function(error) {
                            const errorMessage = error.responseJSON?.message || error
                                .message || 'Ошибка при обновлении статуса';
                            showNotification(errorMessage, 'danger');
                            if (!isInitializingFilters) {
                                debouncedLoadTasks();
                            }
                        }
                    );

                    document.body.classList.remove('sortable-dragging');

                    setTimeout(() => {
                        window.isDragging = false;
                    }, 20);
                }
            });
        });

        $(window).on('resize', debounce(function() {
            equalizeKanbanColumnHeights();
        }, 200));

        // Function to show notification
        function showNotification(message, type) {
            const alertClass = `alert-${type}`;
            const alert = `
                <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            `;

            $('#notifications').html(alert);

            // Auto-hide after 3 seconds
            setTimeout(() => {
                $('.alert').alert('close');
            }, 3000);
        }

        // Check URL for completed parameter and set checkbox accordingly
        function checkUrlForCompleted() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('completed')) {
                $('#show_completed').prop('checked', true);
            }
        }

        // Global variables for table sorting - default to completion_date DESC
        let currentSortColumn = 'completion_date';
        let currentSortDirection = 'desc';

        // Function to update sort icons for table
        function updateSortIcons(activeColumn, direction) {
            // Remove text-primary class from all sort icons first
            $('.sort-icon').removeClass('text-primary text-muted');

            // Set default sort icon for all sortable columns
            $('.sort-icon').each(function() {
                $(this).addClass('text-muted').html(
                    '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 640 640" style="display: inline-block; vertical-align: middle; margin-left: 4px;"><path d="M470.6 566.6L566.6 470.6C575.8 461.4 578.5 447.7 573.5 435.7C568.5 423.7 556.9 416 544 416L480 416L480 96C480 78.3 465.7 64 448 64C430.3 64 416 78.3 416 96L416 416L352 416C339.1 416 327.4 423.8 322.4 435.8C317.4 447.8 320.2 461.5 329.3 470.7L425.3 566.7C437.8 579.2 458.1 579.2 470.6 566.7zM214.6 73.4C202.1 60.9 181.8 60.9 169.3 73.4L73.3 169.4C64.1 178.6 61.4 192.3 66.4 204.3C71.4 216.3 83.1 224 96 224L160 224L160 544C160 561.7 174.3 576 192 576C209.7 576 224 561.7 224 544L224 224L288 224C300.9 224 312.6 216.2 317.6 204.2C322.6 192.2 319.8 178.5 310.7 169.3L214.7 73.3z" fill="currentColor"/></svg>'
                );
            });

            // Set active column icon and styling
            if (activeColumn) {
                const activeIcon = $(`th[data-sort="${activeColumn}"] .sort-icon`);
                activeIcon.removeClass('text-muted').addClass('text-primary');

                if (direction === 'asc') {
                    // Ascending sort - up arrow only
                    activeIcon.html(
                        '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 640 640" style="display: inline-block; vertical-align: middle; margin-left: 4px;"><path d="M214.6 73.4C202.1 60.9 181.8 60.9 169.3 73.4L73.3 169.4C64.1 178.6 61.4 192.3 66.4 204.3C71.4 216.3 83.1 224 96 224L160 224L160 544C160 561.7 174.3 576 192 576C209.7 576 224 561.7 224 544L224 224L288 224C300.9 224 312.6 216.2 317.6 204.2C322.6 192.2 319.8 178.5 310.7 169.3L214.7 73.3z" fill="currentColor"/></svg>'
                    );
                } else {
                    // Descending sort - down arrow only
                    activeIcon.html(
                        '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 640 640" style="display: inline-block; vertical-align: middle; margin-left: 4px;"><path d="M470.6 566.6L566.6 470.6C575.8 461.4 578.5 447.7 573.5 435.7C568.5 423.7 556.9 416 544 416L480 416L480 96C480 78.3 465.7 64 448 64C430.3 64 416 78.3 416 96L416 416L352 416C339.1 416 327.4 423.8 322.4 435.8C317.4 447.8 320.2 461.5 329.3 470.7L425.3 566.7C437.8 579.2 458.1 579.2 470.6 566.7z" fill="currentColor"/></svg>'
                    );
                }
            }
        }

        // Handle table column sorting (only for completed tasks table)
        $(document).on('click', '.sortable', function() {
            // Only handle table sorting when in completed view
            if (!$('#show_completed').is(':checked')) {
                return;
            }

            const column = $(this).data('sort');

            // Toggle direction if same column, otherwise start with asc
            if (currentSortColumn === column) {
                currentSortDirection = currentSortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                currentSortColumn = column;
                currentSortDirection = 'asc';
            }

            // Update visual indicators
            updateSortIcons(currentSortColumn, currentSortDirection);

            // Reload tasks immediately (no debounce for table sorting)
            if (!isInitializingFilters) {
                loadTasks();
            }
        });

        // Initialize - check URL parameters and set initial sort icons
        checkUrlForCompleted();
        // Set initial sort icons for default sorting
        updateSortIcons(currentSortColumn, currentSortDirection);

        // Initialize filters and load tasks ONCE
        initializeFilters();

        // Function to load tasks
        function loadTasks() {
            const showCompleted = $('#show_completed').is(':checked');
            let sortBy = null;
            let sortDirection = null;

            if (showCompleted) {
                // For completed tasks table, use table column sorting
                sortBy = currentSortColumn;
                sortDirection = currentSortDirection;
            } else {
                // For Kanban view, use filter control sorting
                $('.sort-btn').each(function() {
                    const state = $(this).attr('data-state');
                    if (state !== 'off') {
                        sortBy = $(this).data('sort');
                        sortDirection = state;
                    }
                });
            }

            const filterData = {
                department_id: $('#department_id').val(),
                responsible_id: $('#responsible_id').val(),
                user_id: $('#user_id').val(),
                observer_id: $('#observer_id').val(),
                task_number: $('#task_number_search').val(),
                title: $('#task_title_search').val(),
                showCompleted: showCompleted,
                sort_by: sortBy,
                sort_direction_new: sortDirection
            };

            // Add date range filters only when in completed mode
            if (showCompleted) {
                const completedAtFrom = $('#completed_at_from').val();
                const completedAtTo = $('#completed_at_to').val();

                if (completedAtFrom) {
                    filterData.completed_at_from = completedAtFrom;
                }
                if (completedAtTo) {
                    filterData.completed_at_to = completedAtTo;
                }
            }

            // Adjust view based on show_completed
            adjustColumnsForCompletedTasks(showCompleted);


            $.ajax({
                url: "{{ route('tasks.get-tasks') }}",
                method: 'GET',
                data: filterData,
                success: function(response) {

                    if (showCompleted) {
                        // Clear the completed tasks table
                        $('#completed-tasks-tbody').empty();

                        // Filter and sort completed tasks
                        const completedTasks = [];
                        if (response.tasks && response.tasks.length > 0) {
                            response.tasks.forEach(task => {
                                if (task.status === 'completed') {
                                    completedTasks.push(task);
                                }
                            });
                        }


                        // Add completed tasks to the table in the correct order
                        if (completedTasks.length > 0) {
                            // Build HTML for all completed tasks at once to maintain server sorting order
                            const tableHTML = completedTasks.map(task => task.table_html || task
                                .html).join('');
                            $('#completed-tasks-tbody').html(tableHTML);
                        } else {
                            // No completed tasks found
                            $('#completed-tasks-tbody').html(
                                '<tr><td colspan="9" class="text-center py-3">Нет завершенных задач</td></tr>'
                            );
                        }
                    } else {
                        // Clear all kanban columns
                        columns.forEach(column => {
                            column.innerHTML = '';
                        });

                        // Group tasks by status first to maintain sorting order within each column
                        const tasksByStatus = {
                            'created': [],
                            'in_progress': [],
                            'testing': [],
                            'waiting_after_resolution': [],
                            'rejected': []
                        };

                        // Add tasks to appropriate status groups
                        if (response.tasks && response.tasks.length > 0) {
                            response.tasks.forEach(task => {
                                if (task.status !== 'completed' && tasksByStatus[task
                                        .status]) {
                                    tasksByStatus[task.status].push(task);
                                }
                            });
                        }


                        // Now add tasks to columns in the correct order
                        Object.keys(tasksByStatus).forEach(status => {
                            let columnId;
                            switch (status) {
                                case 'created':
                                    columnId = 'created-tasks';
                                    break;
                                case 'in_progress':
                                    columnId = 'in-progress-tasks';
                                    break;
                                case 'testing':
                                    columnId = 'testing-tasks';
                                    break;
                                case 'waiting_after_resolution':
                                    columnId = 'waiting-after-resolution-tasks';
                                    break;
                                case 'rejected':
                                    columnId = 'rejected-tasks';
                                    break;
                            }

                            const columnElement = document.getElementById(columnId);
                            if (columnElement && tasksByStatus[status].length > 0) {
                                // Build HTML for all tasks in this column at once to maintain order
                                const columnHTML = tasksByStatus[status].map(task => task
                                    .html).join('');
                                columnElement.innerHTML = columnHTML;
                            }
                        });
                    }

                    // Initialize Feather icons for newly added content
                    feather.replace();

                    // Initialize tooltips for user avatars
                    window.initTaskAvatarTooltips();
                    initTaskActionPopovers();

                    if (!showCompleted) {
                        requestAnimationFrame(function() {
                            equalizeKanbanColumnHeights();
                        });
                    }

                    // Update mobile status tab counters
                    if (typeof updateMobileStatusCounts === 'function') {
                        updateMobileStatusCounts();
                    }

                    // Add click event to completed task rows
                    $('.completed-task-row').off('click').on('click', function() {
                        if (!window.isDragging) {
                            const taskId = $(this).data('id');

                            // Use the global function from common-scripts.blade.php
                            openAndPopulateTaskModal(taskId);
                        }
                    });

                    // Check for task_id in URL after tasks are loaded
                    const taskId = getTaskIdFromUrl();
                    if (taskId) {
                        // Small delay to ensure all DOM elements are properly initialized
                        setTimeout(() => {
                            openAndPopulateTaskModal(taskId);
                        }, 500);
                    }
                },
                error: function() {
                    showNotification('Ошибка при загрузке задач', 'danger');
                }
            });
        }

        // Function to adjust views based on completed tasks view
        function adjustColumnsForCompletedTasks(showCompleted) {
            const kanbanView = document.getElementById('kanban-view');
            const completedTasksView = document.getElementById('completed-tasks-view');

            var mobileStatusTabs = document.getElementById('mobile-status-tabs');
            if (showCompleted) {
                kanbanView.style.display = 'none';
                completedTasksView.style.display = 'block';
                if (mobileStatusTabs) mobileStatusTabs.style.display = 'none';
            } else {
                kanbanView.style.display = 'block';
                completedTasksView.style.display = 'none';
                if (mobileStatusTabs) mobileStatusTabs.style.display = '';

                // Reset kanban columns to normal view
                const columnWrappers = document.querySelectorAll('.kanban-column-wrapper');
                columnWrappers.forEach((wrapper, index) => {
                    wrapper.style.display = 'block';
                    wrapper.style.width = '';
                    wrapper.style.flexGrow = '0';

                    // Restore original header texts
                    const header = wrapper.querySelector('.kanban-column-header h5');
                    if (header) {
                        const headerTexts = ['Создано', 'В работе', 'Проверка',
                            'Ожидание после решения', 'Отклонено'
                        ];
                        if (index < headerTexts.length) {
                            header.textContent = headerTexts[index];
                        }
                    }

                    // Reset styling
                    const column = wrapper.querySelector('.kanban-column');
                    if (column) {
                        column.style.display = '';
                        column.style.gridTemplateColumns = '';
                        column.style.gap = '';
                        column.style.gridAutoFlow = '';
                        column.style.minHeight = '300px';
                    }
                });
            }
        }

        // Note: Filter change handlers are now set up in initializeFilters() with debouncing

        // ---- Mobile status tabs: show/hide columns, update counters ----
        function updateMobileStatusCounts() {
            var counts = {
                'created': $('#created-tasks .task-card').length,
                'in_progress': $('#in-progress-tasks .task-card').length,
                'testing': $('#testing-tasks .task-card').length,
                'waiting_after_resolution': $('#waiting-after-resolution-tasks .task-card').length,
                'rejected': $('#rejected-tasks .task-card').length
            };
            var total = 0;
            $.each(counts, function(k, v) { total += v; });

            $('#tab-count-all').text(total > 0 ? total : '');
            $('#tab-count-created').text(counts.created > 0 ? counts.created : '');
            $('#tab-count-in_progress').text(counts.in_progress > 0 ? counts.in_progress : '');
            $('#tab-count-testing').text(counts.testing > 0 ? counts.testing : '');
            $('#tab-count-waiting').text(counts.waiting_after_resolution > 0 ? counts.waiting_after_resolution : '');
            $('#tab-count-rejected').text(counts.rejected > 0 ? counts.rejected : '');
        }
        window.updateMobileStatusCounts = updateMobileStatusCounts;

        // Map tab status to column data-status
        var statusToColumn = {
            'created': 'created',
            'in_progress': 'in_progress',
            'testing': 'testing',
            'waiting_after_resolution': 'waiting_after_resolution',
            'rejected': 'rejected'
        };

        $('#mobile-status-tabs').on('click', '.status-tab', function() {
            var $btn = $(this);
            var status = $btn.data('status');

            // Update active state
            $('#mobile-status-tabs .status-tab').removeClass('active');
            $btn.addClass('active');

            // Show/hide columns
            if (status === 'all') {
                $('.kanban-column-wrapper').removeClass('mobile-hidden');
            } else {
                $('.kanban-column-wrapper').each(function() {
                    var colStatus = $(this).find('.kanban-column').data('status');
                    if (colStatus === status) {
                        $(this).removeClass('mobile-hidden');
                    } else {
                        $(this).addClass('mobile-hidden');
                    }
                });
            }

            // Scroll to top of kanban
            $('html, body').animate({
                scrollTop: $('#kanban-view').offset().top - 10
            }, 200);
        });

        // Update counters after tasks load (hook into existing AJAX)
        $(document).ajaxComplete(function(event, xhr, settings) {
            if (settings.url && settings.url.indexOf('tasks') !== -1) {
                setTimeout(updateMobileStatusCounts, 300);
            }
        });

        // ---- Mobile view toggle: board (Trello) vs list (vertical) ----
        function applyMobileView(view) {
            var $container = $('#kanban-view');
            $container.removeClass('mobile-view-board mobile-view-list');
            $container.addClass('mobile-view-' + view);

            $('#mobile-view-toggle-bar .view-toggle-btn').removeClass('active');
            $('#mobile-view-toggle-bar .view-toggle-btn[data-view="' + view + '"]').addClass('active');

            if (view === 'list') {
                $('#mobile-status-tabs').css('display', '');
                // Reset all columns visible
                $('.kanban-column-wrapper').removeClass('mobile-hidden');
                // Re-apply active tab filter
                var activeStatus = $('#mobile-status-tabs .status-tab.active').data('status');
                if (activeStatus && activeStatus !== 'all') {
                    $('.kanban-column-wrapper').each(function() {
                        var colStatus = $(this).find('.kanban-column').data('status');
                        if (colStatus !== activeStatus) {
                            $(this).addClass('mobile-hidden');
                        }
                    });
                }
            } else {
                $('#mobile-status-tabs').css('display', 'none');
                $('.kanban-column-wrapper').removeClass('mobile-hidden');
            }

            try { localStorage.setItem('mobileKanbanView', view); } catch(e) {}
        }

        // Restore saved view preference
        var savedView = 'board';
        try { savedView = localStorage.getItem('mobileKanbanView') || 'board'; } catch(e) {}
        applyMobileView(savedView);

        $('#mobile-view-toggle-bar').on('click', '.view-toggle-btn', function() {
            var view = $(this).data('view');
            applyMobileView(view);
        });
    });
</script>
