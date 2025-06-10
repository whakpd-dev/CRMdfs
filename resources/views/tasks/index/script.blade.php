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

            // Get task_id - check if it's in a task card or in the modal
            let taskId;
            if ($(this).closest('.task-card').length) {
                // For task cards in the main view
                taskId = $(this).closest('.task-card').data('id');
            } else if ($(this).attr('id') === 'modal-status-circle') {
                // For the status circle in the modal
                taskId = $('#task-title').data('task-id');
            }

            // Only proceed if we have a task ID
            if (!taskId) {
                Swal.fire('Ошибка!', 'Не удалось определить ID задачи.', 'error');
                return;
            }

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
                            task_id: taskId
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
                    
                    // Load task files
                    loadTaskFiles(taskId);

                    // Initialize Feather icons in the task modal
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }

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
                                    <button class="btn btn-sm btn-icon subtask-comment-toggle" data-subtask-id="${subtask.id}">
                                        <i data-feather="message-square" class="icon-sm text-muted"></i>
                                    </button>
                                </div>
                                <div class="subtask-comments-section mt-2" id="subtask-comments-${subtask.id}">
                                    <div class="mb-3">
                                        <h6 class="text-muted mb-3">Комментарии к подзадаче</h6>
                                        <div class="subtask-comments-container mb-3">
                                            <!-- Subtask comments will be loaded here -->
                                        </div>
                                        <div class="subtask-comment-form d-none">
                                            <div class="form-group position-relative">
                                                <textarea class="form-control subtask-comment-input" rows="2" 
                                                    placeholder="Введите ваш комментарий"></textarea>
                                                <button type="button" class="btn btn-link position-absolute" style="right: 5px; top: 5px;" 
                                                    onclick="$('#subtask-comment-attachment-${subtask.id}').click()">
                                                    <i data-feather="paperclip" class="icon-sm text-muted"></i>
                                                </button>
                                                <input type="file" id="subtask-comment-attachment-${subtask.id}" class="subtask-comment-attachment d-none" data-subtask-id="${subtask.id}">
                                                <div id="subtask-attachment-preview-${subtask.id}" class="mt-2 d-none"></div>
                                            </div>
                                            <button class="btn btn-primary btn-block subtask-comment-submit" data-subtask-id="${subtask.id}">Отправить комментарий</button>
                                        </div>
                                    </div>
                                </div>
                            </div>`;
                        }).join('');
                        $('#task-subtasks').html(subtasksHtml);

                        // Initialize Feather icons
                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }

                        // Always load comments for all subtasks when the modal opens
                        response.subtasks.forEach(subtask => {
                            loadSubtaskComments(subtask.id);
                        });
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

        // Function to load task comments
        function loadTaskComments(taskId) {
            $.ajax({
                url: '{{ route('comments.task', ':taskId') }}'.replace(':taskId', taskId),
                method: 'GET',
                success: function(response) {
                    if (response.success && response.comments.length > 0) {
                        const commentsHtml = response.comments.map(comment => {
                            // Get media attachments for this comment
                            let mediaHtml = '';
                            if (comment.mediaItems && comment.mediaItems.length > 0) {
                                mediaHtml = '<div class="comment-attachments mt-2">';
                                comment.mediaItems.forEach(media => {
                                    if (media.is_image) {
                                        mediaHtml +=
                                            `<div class="mt-1"><img src="${media.url}" class="img-fluid rounded" style="max-height: 150px;"></div>`;
                                    } else {
                                        mediaHtml += `
                                        <div class="mt-1">
                                            <a href="${media.url}" target="_blank" class="d-flex align-items-center text-decoration-none">
                                                <i data-feather="file" class="icon-sm mr-2"></i>
                                                <span>${media.file_name} (${formatFileSize(media.size)})</span>
                                            </a>
                                        </div>`;
                                    }
                                });
                                mediaHtml += '</div>';
                            }

                            return `
                            <div class="comment-item mb-2 p-2" style="background-color: #f8f9fa; border-radius: 8px;">
                                <div class="d-flex justify-content-between">
                                    <strong>${comment.user.name}</strong>
                                    <small class="text-muted">${new Date(comment.created_at).toLocaleString()}</small>
                                </div>
                                <p class="mb-0 mt-1">${comment.content}</p>
                                ${mediaHtml}
                            </div>`;
                        }).join('');
                        $('#task-comments-container').html(commentsHtml);

                        // Initialize Feather icons for the newly added content
                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }
                    } else {
                        $('#task-comments-container').html(
                            '<p class="text-muted"><em>Нет комментариев</em></p>');
                    }
                },
                error: function(error) {
                    console.error('Error loading task comments:', error);
                    $('#task-comments-container').html(
                        '<p class="text-danger">Ошибка при загрузке комментариев</p>');
                }
            });
        }

        // Helper function to format file size
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // Function to load subtask comments
        function loadSubtaskComments(subtaskId) {
            $.ajax({
                url: '{{ route('comments.subtask', ':subtaskId') }}'.replace(':subtaskId', subtaskId),
                method: 'GET',
                success: function(response) {
                    const container = $(
                        `#subtask-comments-${subtaskId} .subtask-comments-container`);
                    if (response.success && response.comments.length > 0) {
                        const commentsHtml = response.comments.map(comment => {
                            // Get media attachments for this comment
                            let mediaHtml = '';
                            if (comment.mediaItems && comment.mediaItems.length > 0) {
                                mediaHtml = '<div class="comment-attachments mt-2">';
                                comment.mediaItems.forEach(media => {
                                    if (media.is_image) {
                                        mediaHtml +=
                                            `<div class="mt-1"><img src="${media.url}" class="img-fluid rounded" style="max-height: 150px;"></div>`;
                                    } else {
                                        mediaHtml += `
                                        <div class="mt-1">
                                            <a href="${media.url}" target="_blank" class="d-flex align-items-center text-decoration-none">
                                                <i data-feather="file" class="icon-sm mr-2"></i>
                                                <span>${media.file_name} (${formatFileSize(media.size)})</span>
                                            </a>
                                        </div>`;
                                    }
                                });
                                mediaHtml += '</div>';
                            }

                            return `
                            <div class="comment-item mb-2 p-2" style="background-color: #f8f9fa; border-radius: 8px;">
                                <div class="d-flex justify-content-between">
                                    <strong>${comment.user.name}</strong>
                                    <small class="text-muted">${new Date(comment.created_at).toLocaleString()}</small>
                                </div>
                                <p class="mb-0 mt-1">${comment.content}</p>
                                ${mediaHtml}
                            </div>`;
                        }).join('');
                        container.html(commentsHtml);

                        // Initialize Feather icons for the newly added content
                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }
                    } else {
                        container.html('<p class="text-muted"><em>Нет комментариев</em></p>');
                    }
                },
                error: function(error) {
                    console.error('Error loading subtask comments:', error);
                    const container = $(
                        `#subtask-comments-${subtaskId} .subtask-comments-container`);
                    container.html('<p class="text-danger">Ошибка при загрузке комментариев</p>');
                }
            });
        }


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

        // Function to load tasks
        // Function to load task files
        function loadTaskFiles(taskId) {
            // Clear previous files
            $('#task-files').empty();
            
            $.ajax({
                url: "{{ route('tasks.files', ':id') }}".replace(':id', taskId),
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.files && response.files.length > 0) {
                        response.files.forEach(function(file) {
                            // Determine file type for icon
                            let fileIcon = 'file-text';
                            if (file.mime_type) {
                                if (file.mime_type.startsWith('image/')) {
                                    fileIcon = 'image';
                                } else if (file.mime_type.startsWith('video/')) {
                                    fileIcon = 'video';
                                } else if (file.mime_type.includes('pdf')) {
                                    fileIcon = 'file-text';
                                } else if (file.mime_type.includes('spreadsheet') || file.mime_type.includes('excel')) {
                                    fileIcon = 'grid';
                                } else if (file.mime_type.includes('document') || file.mime_type.includes('word')) {
                                    fileIcon = 'file-text';
                                }
                            }
                            
                            // Create file card
                            const fileCard = `
                                <a href="${file.url}" target="_blank" title="Открыть файл в новой вкладке" class="text-decoration-none">
                                    <div class="file-preview rounded overflow-hidden bg-white shadow-sm mb-2 mr-2" 
                                         style="height: 100px; width: 100px; transition: all 0.2s ease; cursor: pointer;">
                                        ${file.mime_type && file.mime_type.startsWith('image/') ?
                                            `<div class="h-100 d-flex align-items-center justify-content-center">
                                                <img src="${file.url}" alt="${file.file_name}" class="img-fluid" style="max-height: 100px; object-fit: cover;">
                                            </div>` :
                                            `<div class="h-100 d-flex flex-column align-items-center justify-content-center p-2">
                                                <span class="mb-1" style="color: #6c757d;">
                                                    <i data-feather="${fileIcon}" style="width: 24px; height: 24px;"></i>
                                                </span>
                                                <div class="small text-center text-truncate w-100" style="font-size: 0.7rem; color: #6c757d;">
                                                    ${file.file_name.length > 15 ? file.file_name.substring(0, 15) + '...' : file.file_name}
                                                </div>
                                            </div>`
                                        }
                                    </div>
                                </a>
                            `;
                            
                            $('#task-files').append(fileCard);
                        });
                        
                        // Reinitialize Feather icons for the newly added file cards
                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }
                    } else {
                        $('#task-files').html('<em>Файлы отсутствуют</em>');
                    }
                },
                error: function(error) {
                    console.error('Error loading task files:', error);
                    $('#task-files').html('<em>Ошибка загрузки файлов</em>');
                }
            });
        }
        
        // function loadTasks() {
        //     return new Promise((resolve) => {
        //         $.ajax({
        //             url: '{{ route('tasks.index') }}',
        //             method: 'GET',
        //             success: function(response) {
        //                 if (response.success) {
        //                     // Clear the input field and attachment
        //                     $('#task-comment-input').val('');
        //                     $('#task-comment-attachment').val('');
        //                     $('#task-attachment-preview').addClass('d-none').html('');

        //                     // Initialize tooltips for the new cards
        //                     $('[data-toggle="tooltip"]').tooltip();
        //                 }
        //                 resolve(); // Resolve the promise when tasks are loaded
        //             },
        //             error: function() {
        //                 showNotification('Ошибка при загрузке задач', 'danger');
        //                 resolve(); // Resolve even on error to prevent hanging
        //             }
        //         });
        //     });
        // }

        // Load task comments when task modal is opened
        $('#taskShowModal').on('shown.bs.modal', function() {
            const taskId = $('#task-title').data('task-id');
            if (taskId) {
                loadTaskComments(taskId);
            }
        });

        // Event listener for task comment attachment button
        $(document).on('click', '#task-comment-attachment-btn', function() {
            $('#task-comment-attachment').click();
        });

        // Event listener for task comment attachment selection
        $(document).on('change', '#task-comment-attachment', function() {
            const file = this.files[0];
            if (file) {
                const previewContainer = $('#task-attachment-preview');
                previewContainer.removeClass('d-none');

                if (file.type.startsWith('image/')) {
                    // Preview image
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewContainer.html(`
                            <div class="d-flex align-items-center">
                                <img src="${e.target.result}" class="img-thumbnail" style="max-height: 100px; max-width: 100px;">
                                <div class="ml-2">
                                    <p class="mb-0">${file.name}</p>
                                    <small class="text-muted">${formatFileSize(file.size)}</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-link ml-auto" id="task-attachment-remove">
                                    <i data-feather="x" class="icon-sm text-danger"></i>
                                </button>
                            </div>
                        `);
                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }
                    };
                    reader.readAsDataURL(file);
                } else {
                    // Preview file
                    previewContainer.html(`
                        <div class="d-flex align-items-center">
                            <i data-feather="file" class="icon-md mr-2"></i>
                            <div>
                                <p class="mb-0">${file.name}</p>
                                <small class="text-muted">${formatFileSize(file.size)}</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-link ml-auto" id="task-attachment-remove">
                                <i data-feather="x" class="icon-sm text-danger"></i>
                            </button>
                        </div>
                    `);
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }
                }
            }
        });

        // Event listener to remove task attachment
        $(document).on('click', '#task-attachment-remove', function() {
            $('#task-attachment-preview').addClass('d-none').html('');
            $('#task-comment-attachment').val('');
        });

        // Event listener for task comment submit button
        $(document).on('click', '#task-comment-submit', function() {
            const taskId = $('#task-title').data('task-id');
            const content = $('#task-comment-input').val().trim();
            const fileInput = document.getElementById('task-comment-attachment');

            if (!content) {
                alert('Пожалуйста, введите комментарий');
                return;
            }

            if (taskId) {
                const formData = new FormData();
                formData.append('content', content);
                formData.append('commentable_id', taskId);
                formData.append('commentable_type', 'task');

                if (fileInput.files.length > 0) {
                    formData.append('attachment', fileInput.files[0]);
                }

                $.ajax({
                    url: '{{ route('comments.store') }}',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            // Clear the input field and attachment
                            $('#task-comment-input').val('');
                            $('#task-comment-attachment').val('');
                            $('#task-attachment-preview').addClass('d-none').html('');

                            // Reload comments to show the new one
                            loadTaskComments(taskId);
                        }
                    },
                    error: function(error) {
                        console.error('Error adding task comment:', error);
                        alert('Ошибка при добавлении комментария');
                    }
                });
            }
        });

        // Event listener for subtask comment toggle button
        $(document).on('click', '.subtask-comment-toggle', function() {
            const subtaskId = $(this).data('subtask-id');
            const commentForm = $(`#subtask-comments-${subtaskId} .subtask-comment-form`);

            // Toggle the visibility of the comment form
            commentForm.toggleClass('d-none');

            // Change the icon based on the form visibility
            const icon = $(this).find('i');
            if (commentForm.hasClass('d-none')) {
                icon.attr('data-feather', 'edit');
            } else {
                icon.attr('data-feather', 'x');
            }

            // Re-initialize feather icons
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        });

        // Event listener for subtask comment attachment selection
        $(document).on('change', '.subtask-comment-attachment', function() {
            const subtaskId = $(this).data('subtask-id');
            const file = this.files[0];
            if (file) {
                const previewContainer = $(`#subtask-attachment-preview-${subtaskId}`);
                previewContainer.removeClass('d-none');

                if (file.type.startsWith('image/')) {
                    // Preview image
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewContainer.html(`
                            <div class="d-flex align-items-center">
                                <img src="${e.target.result}" class="img-thumbnail" style="max-height: 100px; max-width: 100px;">
                                <div class="ml-2">
                                    <p class="mb-0">${file.name}</p>
                                    <small class="text-muted">${formatFileSize(file.size)}</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-link ml-auto subtask-attachment-remove" data-subtask-id="${subtaskId}">
                                    <i data-feather="x" class="icon-sm text-danger"></i>
                                </button>
                            </div>
                        `);
                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }
                    };
                    reader.readAsDataURL(file);
                } else {
                    // Preview file
                    previewContainer.html(`
                        <div class="d-flex align-items-center">
                            <i data-feather="file" class="icon-md mr-2"></i>
                            <div>
                                <p class="mb-0">${file.name}</p>
                                <small class="text-muted">${formatFileSize(file.size)}</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-link ml-auto subtask-attachment-remove" data-subtask-id="${subtaskId}">
                                <i data-feather="x" class="icon-sm text-danger"></i>
                            </button>
                        </div>
                    `);
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }
                }
            }
        });

        // Event listener to remove subtask attachment
        $(document).on('click', '.subtask-attachment-remove', function() {
            const subtaskId = $(this).data('subtask-id');
            $(`#subtask-attachment-preview-${subtaskId}`).addClass('d-none').html('');
            $(`#subtask-comment-attachment-${subtaskId}`).val('');
        });

        // Event listener for subtask comment submit button
        $(document).on('click', '.subtask-comment-submit', function() {
            const subtaskId = $(this).data('subtask-id');
            const commentSection = $(`#subtask-comments-${subtaskId}`);
            const inputField = commentSection.find('.subtask-comment-input');
            const content = inputField.val().trim();
            const fileInput = $(`#subtask-comment-attachment-${subtaskId}`)[0];

            if (!content) {
                console.log('Пожалуйста, введите комментарий, или приложите файл');
                console.log(content);
                alert('Пожалуйста, введите комментарий, или приложите файл');
                return;
            }

            if (subtaskId) {
                const formData = new FormData();
                formData.append('content', content);
                formData.append('commentable_id', subtaskId);
                formData.append('commentable_type', 'subtask');

                if (fileInput && fileInput.files.length > 0) {
                    formData.append('attachment', fileInput.files[0]);
                }

                $.ajax({
                    url: '{{ route('comments.store') }}',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            // Clear the input field and attachment
                            inputField.val('');
                            if (fileInput) {
                                fileInput.value = '';
                                $(`#subtask-attachment-preview-${subtaskId}`).addClass(
                                    'd-none').html('');
                            }

                            // Reload comments to show the new one
                            loadSubtaskComments(subtaskId);
                        }
                    },
                    error: function(error) {
                        console.error('Error adding subtask comment:', error);
                        alert('Ошибка при добавлении комментария');
                    }
                });
            }
        });
    })
</script>
