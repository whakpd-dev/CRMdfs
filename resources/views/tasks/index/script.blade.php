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

            // Don't open modal if we were dragging (check global variable set by Sortable)
            if (window.isDragging === true) {
                return;
            }

            const taskId = $(this).data('id');

            // Use the global function from common-scripts.blade.php
            openAndPopulateTaskModal(taskId);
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
