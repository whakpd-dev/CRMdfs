<script>
    $(function() {
        // Initialize tooltips
        $('[data-toggle="tooltip"]').tooltip();

        // Initialize Feather icons
        feather.replace();
    });


    $('#deleteModal').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget)
        var taskId = button.data('task')
        var taskName = button.data('name')
        var modal = $(this)
        modal.find('.modal-title').text('Удалить задачу ' + taskName)
        let url = "{{ route('tasks.destroy', ':id') }}".replace(":id", taskId)
        $('#deleteForm').attr('action', url)
    })

    $(function() {
        // Status circle click handler for completing tasks
        $('body').on('click', '.status-circle-clickable', function(e) {
            e.stopPropagation(); // Prevent task card click event

            Swal.fire({
                title: 'Вы уверены?',
                text: 'Вы хотите отметить эту задачу как выполненную?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Да',
                cancelButtonText: 'Нет'
            }).then((result) => {
                if (result.value) {
                    $.ajax({
                        url: '{{ route('tasks.update-status') }}',
                        method: 'POST',
                        data: {
                            status: 'completed',
                            task_id: $(this).closest('.task-card').data('id')
                        },
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            Swal.fire('Успешно!',
                                'Задача отмечена как выполненная.',
                                'success');
                            location
                                .reload(); // Reloads the page; can be adjusted for dynamic updates
                        },
                        error: function(error) {
                            Swal.fire('Ошибка!',
                                'Не удалось обновить статус задачи.',
                                'error');
                        }
                    });
                }
            });
        });

        // Task card click handler for opening modal
        $('body').on('click', '.task-card', function(e) {
            // Don't trigger modal if clicking on status circle or its children
            if ($(e.target).closest('.status-circle-clickable').length) {
                return;
            }


            const taskId = $(this).data('id');

            // Show modal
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

                    // Set status checkbox
                    const isCompleted = response.status === 'completed';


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

                    // Estimated time
                    $('#task-estimated-time').text(response.estimated_time ? response
                        .estimated_time + ' ч.' : 'Не указано');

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

                    // Load subtasks if they exist
                    if (response.subtasks && response.subtasks.length > 0) {
                        const subtasksHtml = response.subtasks.map(subtask => {
                            return `
                            <div class="subtask-item mb-3" style="border-radius: 10px; padding: 8px 12px; background: #00AAFF1A; box-shadow: 0px 1px 5px 0px #3C3A3A40;">
                                <div class="form-check row ml-2 my-0">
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
                            </div>`;
                        }).join('');
                        $('#task-subtasks').html(subtasksHtml);
                    } else {
                        $('#task-subtasks').html(
                            '<p class="text-muted"><em>Нет подзадач</em></p>');
                    }
                },
                error: function(error) {
                    console.error('Error fetching task details:', error);

                    // Show error message
                    $('.task-loading').addClass('d-none');
                    $('.task-modal-content').removeClass('d-none')
                        .html(
                            '<div class="alert alert-danger">Failed to load task details.</div>'
                        );
                }
            });
        });

        // Event listener for edit icon in task modal
        $(document).on('click', '#task-edit-icon', function() {
            const taskId = $('#task-title').data(
                'task-id'); // Assume task ID is stored in data attribute or fetched from response
            if (taskId) {
                window.location.href = '{{ route('tasks.edit', ':id') }}'.replace(':id', taskId);
            } else {
                console.error('Task ID not found');
            }
        });


        // Event listener for subtask checkboxes
        $(document).on('change', '.subtask-checkbox', function() {
            const subtaskId = $(this).data('subtask-id');
            const isCompleted = $(this).is(':checked');
            const checkmarkSpan = $(this).siblings('span:last-of-type');

            // Update the checkmark visibility
            checkmarkSpan.css('display', isCompleted ? 'block' : 'none');

            if (subtaskId) {
                $.ajax({
                    url: '{{ route('subtasks.update', ':id') }}'.replace(':id', subtaskId),
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        is_completed: isCompleted ? 1 : 0,
                        _method: 'PATCH'
                    },
                    success: function(response) {
                        // Success handling if needed
                    },
                    error: function(error) {
                        // Revert checkbox state if update failed
                        $(this).prop('checked', !isCompleted);
                        checkmarkSpan.css('display', !isCompleted ? 'block' : 'none');
                        console.error('Error updating subtask status:', error);
                    }.bind(this)
                });
            }
        });
    })
</script>
