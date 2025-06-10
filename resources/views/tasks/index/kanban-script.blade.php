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
            // Check if task exists on the page
            const taskCard = $(`.task-card[data-id="${taskId}"]`);

            if (taskCard.length) {
                // Trigger the click event on the task card to open the modal
                taskCard.click();
            }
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
                // fallbackOnBody: true, // Position ghost relative to body
                // fallbackTolerance: 5, // Small tolerance for better detection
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

            // Adjust column visibility based on show_completed
            const showCompleted = $('#show_completed').is(':checked');
            adjustColumnsForCompletedTasks(showCompleted);

            $.ajax({
                url: "{{ route('tasks.get-tasks') }}",
                method: 'GET',
                data: filterData,
                success: function(response) {
                    // Clear all columns
                    columns.forEach(column => {
                        column.innerHTML = '';
                    });

                    // Add tasks to appropriate columns
                    if (response.tasks) {
                        const showCompleted = $('#show_completed').is(':checked');

                        response.tasks.forEach(task => {
                            let columnId;

                            if (showCompleted) {
                                // When showing completed tasks, put all in the first column
                                columnId = 'created-tasks';
                            } else {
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
                                        // If task is completed but we're in the tasks view, put it in testing
                                        columnId = 'testing-tasks';
                                        break;
                                    default:
                                        columnId = 'created-tasks';
                                }
                            }

                            const columnElement = document.getElementById(columnId);
                            if (columnElement) {
                                columnElement.innerHTML += task.html;
                            }
                        });

                        // Initialize Feather icons for the new cards
                        feather.replace();

                        // Initialize tooltips for the new cards
                        $('[data-toggle="tooltip"]').tooltip();

                        // Check for task_id in URL after tasks are loaded
                        const taskId = getTaskIdFromUrl();
                        if (taskId) {
                            // Small delay to ensure all DOM elements are properly initialized
                            setTimeout(() => {
                                openTaskModal(taskId);
                            }, 500);
                        }
                    }
                },
                error: function() {
                    showNotification('Ошибка при загрузке задач', 'danger');
                }
            });
        }

        // Function to adjust columns based on completed tasks view
        function adjustColumnsForCompletedTasks(showCompleted) {
            const columnWrappers = document.querySelectorAll('.kanban-column-wrapper');

            if (showCompleted) {
                // Show only the first column and make it full width
                columnWrappers.forEach((wrapper, index) => {
                    if (index === 0) {
                        wrapper.style.display = 'block';
                        wrapper.style.width = '100%';
                        wrapper.style.flexGrow = '1';

                        // Change the header text
                        const header = wrapper.querySelector('.kanban-column-header h5');
                        if (header) {
                            header.textContent = 'Завершенные задачи';
                        }

                        // Get the column element to apply grid styling
                        const column = wrapper.querySelector('.kanban-column');
                        if (column) {
                            // Apply grid layout styling
                            column.style.display = 'grid';
                            column.style.gridTemplateColumns = 'repeat(auto-fill, minmax(300px, 1fr))';
                            column.style.gap = '15px';
                            column.style.gridAutoFlow = 'row dense'; // Fill in empty spaces
                            column.style.minHeight = 'auto';
                            // column.style.direction = 'rtl'; // Right to left
                        }
                    } else {
                        wrapper.style.display = 'none';
                    }
                });
            } else {
                // Restore normal view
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

                    // Reset grid styling
                    const column = wrapper.querySelector('.kanban-column');
                    if (column) {
                        column.style.display = '';
                        column.style.gridTemplateColumns = '';
                        column.style.gap = '';
                        column.style.gridAutoFlow = '';
                        column.style.direction = 'ltr'; // Reset to left to right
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
