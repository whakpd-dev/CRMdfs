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
        const hasAny = filters.department_id || filters.responsible_id || filters.user_id || filters.showCompleted;
        if (hasAny) {
            localStorage.setItem('kanbanTaskFilters', JSON.stringify(filters));
        } else {
            localStorage.removeItem('kanbanTaskFilters');
        }
    }

    $(function() {
        // ---------------- Restore saved filters ----------------
        const savedFilters = loadSavedKanbanFilters();

        if (savedFilters.department_id) {
            $('#department_id').val(savedFilters.department_id).trigger('change');

            // Get the "New Task" button
            const newTaskButton = $('a[href*="tasks/create"]');

            if (newTaskButton.length > 0) {
                // Get the base URL (without query parameters)
                const baseUrl = '{{ route('tasks.create') }}';

                // Update the URL with the selected department, if any
                newTaskButton.attr('href', baseUrl + '?departments=' + savedFilters.department_id);

            }

            // Populate users select to match department
            if (typeof updateUserSelects === 'function') {
                updateUserSelects(savedFilters.department_id);
            }
        }

        if (typeof savedFilters.showCompleted !== 'undefined') {
            $('#show_completed').prop('checked', savedFilters.showCompleted);
        }

        // Defer selection of responsible & poster until user lists are populated (after AJAX)
        setTimeout(function() {
            if (savedFilters.responsible_id) {
                $('#responsible_id').val(savedFilters.responsible_id).trigger('change');
            }
            if (savedFilters.user_id) {
                $('#user_id').val(savedFilters.user_id).trigger('change');
            }
        }, 100);

        // Save filters on any change
        $('#department_id, #responsible_id, #user_id, #show_completed').on('change', function() {

            const currentFilters = {
                department_id: $('#department_id').val() || null,
                responsible_id: $('#responsible_id').val() || null,
                user_id: $('#user_id').val() || null,
                showCompleted: $('#show_completed').is(':checked')
            };
            saveKanbanFilters(currentFilters);
        });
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

        // Initialize Sortable for each kanban column
        const columns = document.querySelectorAll('.kanban-column');

        // Track if we're dragging to distinguish from clicks
        window.isDragging = false;

        columns.forEach(column => {
            new Sortable(column, {
                group: 'tasks',
                delay: 0, // No delay for immediate response
                delayOnTouchOnly: false, // Apply to all devices
                fallbackOnBody: true, // Position ghost relative to body
                fallbackTolerance: 5, // Small tolerance for better detection
                // Filter out tasks that the user doesn't have permission to change
                filter: '.task-status-locked',
                preventOnFilter: false,
                // Disable dragging for elements matching the filter
                onMove: function(evt) {
                    // Check if the task has permission to be moved
                    const canChangeStatus = evt.dragged.getAttribute(
                        'data-can-change-status');
                    return canChangeStatus === 'true';
                },
                onStart: function() {
                    window.isDragging = true;
                },
                onEnd: function(evt) {
                    const taskId = evt.item.getAttribute('data-id');
                    const newStatus = evt.to.getAttribute('data-status');

                    // Update task status via AJAX using the global function
                    updateTaskStatus(
                        taskId,
                        newStatus,
                        function(response) {
                            // Success callback
                            showNotification('Статус задачи обновлен', 'success');
                            // Update the task card's data-status attribute in DOM
                            evt.item.setAttribute('data-status', newStatus);
                        },
                        function(error) {
                            // Error callback
                            showNotification('Ошибка при обновлении статуса', 'danger');
                            loadTasks();
                        }
                    );

                    // Set a small timeout to prevent the click event from firing after drag
                    setTimeout(() => {
                        window.isDragging = false;
                    }, 20);
                }
            });
        });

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

        // Global variables for sorting - default to completed_at DESC
        let currentSortColumn = 'completed_at';
        let currentSortDirection = 'desc';

        // Function to update sort icons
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

        // Handle column sorting
        $(document).on('click', '.sortable', function() {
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

            // Reload tasks with new sorting
            loadTasks();
        });

        // Initialize - check URL parameters and load tasks
        checkUrlForCompleted();
        // Set initial sort icons for default sorting
        updateSortIcons(currentSortColumn, currentSortDirection);
        loadTasks();

        // Function to load tasks
        function loadTasks() {
            const filterData = {
                department_id: $('#department_id').val(),
                responsible_id: $('#responsible_id').val(),
                user_id: $('#user_id').val(),
                showCompleted: $('#show_completed').is(':checked'),
                sort_column: currentSortColumn,
                sort_direction: currentSortDirection
            };

            // Add date range filters only when in completed mode
            const showCompleted = $('#show_completed').is(':checked');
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

                        // Add completed tasks to the table
                        if (response.tasks && response.tasks.length > 0) {
                            response.tasks.forEach(task => {
                                if (task.status === 'completed') {
                                    // For completed tasks, we'll need to render a different template
                                    // The backend should provide this HTML in the response
                                    $('#completed-tasks-tbody').append(task.table_html ||
                                        task.html);
                                }
                            });
                        } else {
                            // No completed tasks found
                            $('#completed-tasks-tbody').html(
                                '<tr><td colspan="4" class="text-center py-3">Нет завершенных задач</td></tr>'
                            );
                        }
                    } else {
                        // Clear all kanban columns
                        columns.forEach(column => {
                            column.innerHTML = '';
                        });

                        // Add tasks to appropriate kanban columns
                        if (response.tasks && response.tasks.length > 0) {
                            response.tasks.forEach(task => {
                                let columnId;

                                // Normal kanban view
                                switch (task.status) {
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
                                    case 'completed':
                                        // Skip completed tasks in kanban view
                                        return;
                                    default:
                                        columnId = 'created-tasks';
                                }

                                const columnElement = document.getElementById(columnId);
                                if (columnElement) {
                                    columnElement.innerHTML += task.html;
                                }
                            });
                        }
                    }

                    // Initialize Feather icons for the new elements
                    feather.replace();

                    // Initialize tooltips
                    $('[data-toggle="tooltip"]').tooltip();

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

            if (showCompleted) {
                // Show completed tasks table view, hide kanban view
                kanbanView.style.display = 'none';
                completedTasksView.style.display = 'block';
            } else {
                // Show kanban view, hide completed tasks table view
                kanbanView.style.display = 'block';
                completedTasksView.style.display = 'none';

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

        // Add change event to all filter controls
        $('#department_id, #responsible_id, #user_id, #show_completed').on('change', function() {
            // Trigger task reload if loadTasks function exists
            if (typeof loadTasks === 'function') {
                loadTasks();
            }
        });



        // Auto-refresh tasks every 30 seconds
        setInterval(function() {
            loadTasks();
        }, 30000);
    });
</script>
