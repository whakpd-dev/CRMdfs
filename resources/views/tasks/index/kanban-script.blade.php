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

        columns.forEach(column => {
            new Sortable(column, {
                group: 'tasks',
                animation: 150,
                ghostClass: 'task-card-ghost',
                chosenClass: 'task-card-chosen',
                dragClass: 'task-card-drag',
                onEnd: function(evt) {
                    const taskId = evt.item.getAttribute('data-id');
                    const newStatus = evt.to.getAttribute('data-status');

                    // Update task status via AJAX
                    updateTaskStatus(taskId, newStatus);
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

        // Load tasks initially
        loadTasks();

        // Function to load tasks
        function loadTasks() {
            // Collect filter values
            const filterData = {
                department_id: $('#department_id').val(),
                responsible_id: $('#responsible_id').val(),
                user_id: $('#user_id').val()
            };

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
                        response.tasks.forEach(task => {
                            let columnId;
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

                            document.getElementById(columnId).innerHTML += task.html;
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

        // Add change event to all filter controls
        $('#department_id, #responsible_id, #user_id').on('change', function() {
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
