<script src="{{ customAsset('admin/js/Sortable.min.js') }}"></script>
<script>
    $(function() {
        // Function to get task_id from URL query parameters
        function getTaskIdFromUrl() {
            const urlParams = new URLSearchParams(window.location.search);
            return urlParams.get('task_id');
        }

        // Function to open task modal by ID
        function openTaskModal(taskId) {
            // Show the modal
            $('#taskShowModal').modal('show');
            
            // Show loading state
            $('.task-loading').removeClass('d-none');
            $('.task-modal-content').addClass('d-none');
            
            // Fetch task details via AJAX
            $.ajax({
                url: '{{ route('tasks.show', '') }}/' + taskId,
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function(response) {
                    // Hide loading state
                    $('.task-loading').addClass('d-none');
                    $('.task-modal-content').removeClass('d-none');

                    // Update modal content with task details
                    $('#task-title').text(response.title).data('task-id', response.id);

                    // Priority badge with appropriate formatting
                    let priorityBadge = '';
                    let priorityColor = '';
                    switch (response.priority) {
                        case 'low':
                            priorityBadge = 'Приоритет: низкий';
                            priorityColor = 'badge-success';
                            break;
                        case 'medium':
                            priorityBadge = 'Приоритет: средний';
                            priorityColor = 'badge-warning';
                            break;
                        case 'high':
                            priorityBadge = 'Приоритет: высокий';
                            priorityColor = 'badge-danger';
                            break;
                        default:
                            priorityBadge = 'Приоритет: ' + response.priority;
                            priorityColor = 'badge-secondary';
                    }
                    $('#task-priority-badge').html(
                        `<span class="badge ${priorityColor} py-2 px-5">${priorityBadge}</span>`
                    );

                    // Format completion date
                    if (response.completion_date) {
                        const date = new Date(response.completion_date);
                        $('#task-completion-date').text(date.toLocaleDateString('ru-RU'));
                    } else {
                        $('#task-completion-date').text('Не указано');
                    }

                    // Responsible person
                    $('#task-responsible').text(response.responsible ? response.responsible
                        .name : 'Не назначен');

                    // Executor
                    $('#task-executor').text(response.executor ? response.executor.name :
                        'Не назначен');

                    // Departments
                    if (response.departments && response.departments.length > 0) {
                        const deptNames = response.departments.map(dept => dept.name).join(
                            ', ');
                        $('#task-departments').text(deptNames);
                    } else {
                        $('#task-departments').text('Не указаны');
                    }

                    // Description
                    $('#task-description').html(response.description ? response
                        .description : '<em>Описание отсутствует</em>');

                    // Load task files
                    loadTaskFiles(taskId);
                    
                    // Load subtasks if they exist
                    if (response.subtasks && response.subtasks.length > 0) {
                        const subtasksHtml = response.subtasks.map(subtask => {
                            return `
                            <div class="subtask-item mb-3" style="border-radius: 10px; padding: 8px 12px; background: #00AAFF1A; box-shadow: 0px 1px 5px 0px #3C3A3A40;">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="form-check ml-2 my-0">
                                        <label class="form-check-label ml-0 d-inline-block" style="position: relative; padding-left: 30px; cursor: pointer;">
                                            <input type="checkbox" class="subtask-checkbox" 
                                                   data-subtask-id="${subtask.id}" 
                                                   ${subtask.is_completed ? 'checked' : ''}
                                                   style="position: absolute; opacity: 0;">
                                            <span style="position: absolute; top: 2px; left: 0; height: 20px; width: 20px; background-color: #fff; border: 1px solid #ddd; border-radius: 3px;"></span>
                                            <span style="position: absolute; top: 5px; left: 7px; width: 6px; height: 12px; border: solid #00AAFF; border-width: 0 2px 2px 0; transform: rotate(45deg); display: ${subtask.is_completed ? 'block' : 'none'};"></span>
                                            ${subtask.title}
                                        </label>
                                    </div>
                                </div>
                            </div>`;
                        }).join('');
                        $('#task-subtasks').html(subtasksHtml);
                    } else {
                        $('#task-subtasks').html(
                            '<p class="text-muted"><em>Нет подзадач</em></p>');
                    }
                    
                    // Initialize Feather icons in the task modal
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }
                },
                error: function(error) {
                    console.error('Error fetching task details:', error);
                    showNotification('Ошибка при загрузке данных задачи', 'danger');
                    
                    // Show error message
                    $('.task-loading').addClass('d-none');
                    $('.task-modal-content').removeClass('d-none')
                        .html(
                            '<div class="alert alert-danger">Не удалось загрузить данные задачи.</div>'
                        );
                }
            });
        }

        // Initialize Sortable for each kanban column
        const columns = document.querySelectorAll('.kanban-column');

        // Track if we're dragging to distinguish from clicks
        window.isDragging = false;

        columns.forEach(column => {
            new Sortable(column, {
                group: 'tasks',
                // animation: 120, // No animation for immediate response
                // ghostClass: 'task-card-ghost',
                // chosenClass: 'task-card-chosen',
                // dragClass: 'task-card-drag',
                delay: 0, // No delay for immediate response
                delayOnTouchOnly: false, // Apply to all devices
                // forceFallback: true, // Force fallback mode for better touch control
                // fallbackClass: 'task-card-fallback', // Custom class for fallback ghost
                fallbackOnBody: true, // Position ghost relative to body
                fallbackTolerance: 5, // Small tolerance for better detection
                onStart: function() {
                    window.isDragging = true;
                },
                onEnd: function(evt) {
                    const taskId = evt.item.getAttribute('data-id');
                    const newStatus = evt.to.getAttribute('data-status');

                    // Update task status via AJAX
                    updateTaskStatus(taskId, newStatus);

                    // Set a small timeout to prevent the click event from firing after drag
                    setTimeout(() => {
                        window.isDragging = false;
                    }, 20);
                }
            });
        });

        // Function to update task status
        function updateTaskStatus(taskId, status) {
            $.ajax({
                url: "{{ route('tasks.update-status') }}",
                method: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    task_id: taskId,
                    status: status
                },
                success: function(response) {
                    if (response.success) {
                        // Show success notification
                        showNotification('Статус задачи обновлен', 'success');
                    } else {
                        // Show error notification and refresh
                        showNotification('Ошибка при обновлении статуса', 'danger');
                        loadTasks();
                    }
                },
                error: function() {
                    // Show error notification and refresh
                    showNotification('Ошибка при обновлении статуса', 'danger');
                    loadTasks();
                }
            });
        }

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

        // Initialize - check URL parameters and load tasks
        checkUrlForCompleted();
        loadTasks();

        // Function to load tasks
        function loadTasks() {
            // Collect filter values
            const filterData = {
                department_id: $('#department_id').val(),
                responsible_id: $('#responsible_id').val(),
                user_id: $('#user_id').val(),
                showCompleted: $('#show_completed').is(':checked')
            };

            // Adjust view based on show_completed
            const showCompleted = $('#show_completed').is(':checked');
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
                            openTaskModal(taskId);
                        }
                    });

                    // Check for task_id in URL after tasks are loaded
                    const taskId = getTaskIdFromUrl();
                    if (taskId) {
                        // Small delay to ensure all DOM elements are properly initialized
                        setTimeout(() => {
                            openTaskModal(taskId);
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
                        const headerTexts = ['Создано', 'В работе', 'Проверка'];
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
