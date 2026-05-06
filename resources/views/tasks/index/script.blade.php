<style>
    .upload-progress-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
    }

    .progress-circle {
        position: relative;
        width: 50px;
        height: 50px;
    }

    .progress-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 12px;
        font-weight: bold;
        color: #007bff;
    }
</style>

<script>
    // Store current user ID for access in JavaScript
    const currentUserId = {{ auth()->id() }};

    $(function() {
        // Initialize tooltips
        $('[data-toggle="tooltip"]').tooltip();

        // Initialize Feather icons
        feather.replace();

        // Comment edit functionality
        $(document).on('click', '.edit-comment-btn', function() {
            const commentItem = $(this).closest('.comment-item');
            const commentText = commentItem.find('.comment-text');
            const editForm = commentItem.find('.comment-edit-form');
            const textarea = editForm.find('.comment-edit-textarea');


            commentText.addClass('d-none');
            editForm.removeClass('d-none');


            // Initialize TinyMCE for the edit textarea
            if (typeof tinymce !== 'undefined') {
                tinymce.init({
                    selector: '#' + textarea.attr('id'),
                    height: 400,
                    menubar: false,
                    statusbar: false,
                    branding: false,
                    language: 'ru',
                    theme: 'silver',
                    browser_spellcheck: true,
                    contextmenu: false,
                    plugins: 'lists link image paste code table colorpicker textcolor',
                    toolbar: 'bold italic | formatselect | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | undo redo | forecolor backcolor',
                    formats: {
                        h1: {
                            block: 'h1'
                        },
                        h2: {
                            block: 'h2'
                        },
                        h3: {
                            block: 'h3'
                        },
                        p: {
                            block: 'p'
                        }
                    },
                    format_tags: 'Paragraph=p;Header 1=h1;Header 2=h2;Header 3=h3',
                    paste_data_images: true,
                    automatic_uploads: true,
                    images_upload_handler: function(blobInfo, success, failure, progress) {
                        var xhr = new XMLHttpRequest();
                        xhr.open('POST', '{{ route('editor.images.upload') }}');
                        xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                        xhr.upload.onprogress = function(e) {
                            if (e.lengthComputable && progress) {
                                progress(e.loaded / e.total * 100);
                            }
                        };
                        xhr.onload = function() {
                            if (xhr.status < 200 || xhr.status >= 300) {
                                failure('HTTP Error: ' + xhr.status);
                                return;
                            }
                            try {
                                var json = JSON.parse(xhr.responseText);
                                if (!json || typeof json.location !== 'string') {
                                    failure('Invalid JSON: ' + xhr.responseText);
                                    return;
                                }
                                success(json.location);
                                setTimeout(function() {
                                    if (window.__wrapEditorImages) {
                                        window.__wrapEditorImages(tinymce.get(
                                            textarea.attr('id')));
                                    }
                                }, 100);
                            } catch (err) {
                                failure('Parse Error: ' + err.message);
                            }
                        };
                        xhr.onerror = function() {
                            failure('Network Error');
                        };
                        var formData = new FormData();
                        formData.append('file', blobInfo.blob(), blobInfo.filename());
                        xhr.send(formData);
                    },
                    setup: function(editor) {
                        // Function to wrap images in clickable links and apply styling
                        function wrapImagesInLinks(ed) {
                            try {
                                var body = ed.getBody();
                                if (!body) return;
                                var imgs = body.querySelectorAll('img');
                                imgs.forEach(function(img) {
                                    // Add inline styling to persist in saved content
                                    img.style.maxWidth = '100%';
                                    img.style.maxHeight = '200px';
                                    img.style.width = 'auto';
                                    img.style.height = 'auto';
                                    img.style.cursor = 'zoom-in';


                                    if (!img.closest('a') && img.src && !img.src
                                        .startsWith('blob:')) {
                                        var a = ed.getDoc().createElement('a');
                                        a.href = img.src;
                                        a.target = '_blank';
                                        a.rel = 'noopener';
                                        img.parentNode.insertBefore(a, img);
                                        a.appendChild(img);
                                    }
                                });
                            } catch (e) {
                                /* noop */
                            }

                        }

                        window.__wrapEditorImages = wrapImagesInLinks;


                        editor.on('keydown', function(e) {
                            if (e.keyCode == 9) { // tab pressed
                                if (e.shiftKey) {
                                    editor.execCommand('Outdent');
                                } else {
                                    editor.execCommand('Indent');
                                }
                                e.preventDefault();
                                return false;
                            }
                        });

                        // Apply image wrapping when content is loaded
                        editor.on('init', function() {
                            wrapImagesInLinks(editor);
                        });

                        // Apply image wrapping when content changes
                        editor.on('NodeChange', function() {
                            wrapImagesInLinks(editor);
                        });
                    }
                });
            }
        });

        $(document).on('click', '.cancel-edit-btn', function() {
            const commentItem = $(this).closest('.comment-item');
            const commentText = commentItem.find('.comment-text');
            const editForm = commentItem.find('.comment-edit-form');
            const textarea = editForm.find('.comment-edit-textarea');

            // Destroy TinyMCE instance if it exists
            if (typeof tinymce !== 'undefined') {
                const editorId = textarea.attr('id');
                const editor = tinymce.get(editorId);
                if (editor) {
                    editor.destroy();
                }
            }

            editForm.addClass('d-none');
            commentText.removeClass('d-none');
        });

        $(document).on('click', '.save-comment-btn', function() {
            const commentItem = $(this).closest('.comment-item');
            const commentId = commentItem.data('comment-id');
            const textarea = commentItem.find('.comment-edit-textarea');
            const editorId = textarea.attr('id');

            // Get content from TinyMCE editor or fallback to textarea
            let newContent = '';
            if (typeof tinymce !== 'undefined') {
                const editor = tinymce.get(editorId);
                if (editor) {
                    newContent = editor.getContent().trim();
                } else {
                    newContent = textarea.val().trim();
                }
            } else {
                newContent = textarea.val().trim();
            }

            if (!newContent) {
                alert('Комментарий не может быть пустым');
                return;
            }

            // Show loading state
            $(this).prop('disabled', true).text('Сохранение...');

            $.ajax({
                url: '{{ route('comments.update', ':id') }}'.replace(':id', commentId),
                method: 'PUT',
                data: {
                    content: newContent,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        // Update the comment text
                        commentItem.find('.comment-text').html(response.comment.content);

                        // Update or add edited label
                        const editedLabel =
                            `<small class="text-muted ml-2">(изменено ${new Date(response.comment.edited_at).toLocaleString()})</small>`;
                        const existingLabel = commentItem.find(
                            '.d-flex.flex-column.align-items-end small:contains("изменено")'
                        );
                        if (existingLabel.length) {
                            existingLabel.replaceWith(editedLabel);
                        } else {
                            commentItem.find('.d-flex.flex-column.align-items-end').append(
                                editedLabel);
                        }

                        // Destroy TinyMCE instance
                        const textarea = commentItem.find('.comment-edit-textarea');
                        const editorId = textarea.attr('id');
                        if (typeof tinymce !== 'undefined') {
                            const editor = tinymce.get(editorId);
                            if (editor) {
                                editor.destroy();
                            }
                        }

                        // Hide edit form and show comment text
                        commentItem.find('.comment-edit-form').addClass('d-none');
                        commentItem.find('.comment-text').removeClass('d-none');

                        // Show success message
                        Swal.fire({
                            icon: 'success',
                            title: 'Успешно!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'Произошла ошибка при обновлении комментария';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Ошибка!',
                        text: errorMessage
                    });
                },
                complete: function() {
                    // Reset button state
                    commentItem.find('.save-comment-btn').prop('disabled', false).text(
                        'Сохранить');
                }
            });
        });
    });


    // Comment delete functionality
    $(document).on('click', '.delete-comment-btn', function() {
        const commentItem = $(this).closest('.comment-item');
        const commentId = commentItem.data('comment-id');

        Swal.fire({
            title: 'Удалить комментарий?',
            text: 'Это действие нельзя отменить.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Удалить',
            cancelButtonText: 'Отмена',
            confirmButtonColor: '#d33'
        }).then((result) => {
            if (result.value) {
                $.ajax({
                    url: '{{ route('comments.destroy', ':id') }}'.replace(':id', commentId),
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function(response) {
                        if (response.success) {
                            commentItem.fadeOut(300, function() { $(this).remove(); });
                            Swal.fire({ icon: 'success', title: 'Удалено', timer: 1500, showConfirmButton: false });
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message || 'Ошибка при удалении комментария';
                        Swal.fire({ icon: 'error', title: 'Ошибка', text: msg });
                    }
                });
            }
        });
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

            // Get task_id and attributes - check if it's in a task card or in the modal
            let taskId, needsReview, taskUserId, taskElement, isAdmin;

            if ($(this).closest('.task-card').length) {
                // For task cards in the main view
                taskElement = $(this).closest('.task-card');
                taskId = taskElement.data('id');
                needsReview = taskElement.data('needs-review')
                isAdmin = taskElement.data('is-admin')
                taskUserId = taskElement.data('user-id');
            } else if ($(this).attr('id') === 'modal-status-circle') {
                // For the status circle in the modal
                taskElement = $('#task-title');

                taskId = taskElement.data('task-id');
                needsReview = taskElement.attr('data-needs-review');
                isAdmin = taskElement.attr('data-is-admin') == 'true' ? true : false;
                taskUserId = taskElement.attr('data-user-id');
            }

            // Only proceed if we have a task ID
            if (!taskId) {
                Swal.fire('Ошибка!', 'Не удалось определить ID задачи.', 'error');
                return;
            }
            // Check if task needs review and if current user is not the assigner
            // Check if task needs review and if current user is not the assigner

            if ((needsReview == 1 && currentUserId != taskUserId) && !isAdmin) {

                // Task needs review and current user is not the assigner (task creator)
                Swal.fire({
                    title: 'Отправить на проверку?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Да',
                    cancelButtonText: 'Нет'
                }).then((result) => {
                    if (result.value) {
                        // User clicked "Да" - update status to testing
                        updateTaskStatus(
                            taskId,
                            'testing',
                            function(response) {
                                Swal.fire('Успешно!',
                                    'Задача отправлена на проверку.',
                                    'success');
                                location.reload();
                            },
                            function(error) {
                                const errorMessage = error.responseJSON?.message || error
                                    .message || 'Не удалось обновить статус задачи.';
                                Swal.fire('Ошибка!', errorMessage, 'error');
                            }
                        );
                    }
                    // If user clicked "Нет" or closed the modal, do nothing
                });
            } else {
                // Get current task status
                let currentStatus;
                if ($(this).closest('.task-card').length) {
                    currentStatus = $(this).closest('.task-card').data('status');
                } else if ($(this).attr('id') === 'modal-status-circle') {
                    // For modal, we need to get status from the task data
                    // We'll add this to the modal population
                    currentStatus = $('#task-title').attr('data-status');
                }

                // Special flow for tasks in waiting_after_resolution status
                // <option value="Просроч. до 1 дня">Просроч. до 1 дня</option>
                if (currentStatus === 'waiting_after_resolution') {
                    Swal.fire({
                        title: 'Выберите статус выполнения',
                        html: `
                        <div class="form-group">
                            <label for="completion-status-select">Как была выполнена задача?</label>
                            <select id="completion-status-select" class="form-control" style="border: 2px solid black; color: black">
                                <option value="В срок">В срок</option>
                                <option value="Просроч. до 1 дня">Просроч. до 1 дня</option>
                                <option value="Просроч. > 1 дня">Просроч. > 1 дня</option>
                            </select>
                        </div>
                        `,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Завершить задачу',
                        cancelButtonText: 'Отмена',
                        didOpen: () => {
                            const sel = document.getElementById('completion-status-select');
                            if (sel) sel.focus();
                        },
                        preConfirm: () => {
                            const sel = document.getElementById('completion-status-select');
                            if (!sel || !sel.value) {
                                return 'В срок';
                            }
                            return sel.value;
                        }
                    }).then((result) => {
                        if (result.value) {
                            updateTaskStatusWithCompletion(
                                taskId,
                                'completed',
                                result.value,
                                function(response) {
                                    Swal.fire('Успешно!',
                                        'Задача отмечена как выполненная.',
                                        'success');
                                    location.reload();
                                },
                                function(error) {
                                    const errorMessage = error.responseJSON?.message ||
                                        error.message ||
                                        'Не удалось обновить статус задачи.';
                                    Swal.fire('Ошибка!', errorMessage, 'error');
                                }
                            );
                        }
                    });
                } else {
                    // Standard completion flow for tasks that don't need review
                    // or for the task assigner marking a task as completed
                    Swal.fire({
                        title: 'Вы уверены?',
                        text: 'Вы хотите отметить эту задачу как выполненную?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Да',
                        cancelButtonText: 'Нет'
                    }).then((result) => {
                        if (result.value) {
                            updateTaskStatus(
                                taskId,
                                'completed',
                                function(response) {
                                    Swal.fire('Успешно!',
                                        'Задача отмечена как выполненная.',
                                        'success');
                                    location.reload();
                                },
                                function(error) {
                                    const errorMessage = error.responseJSON?.message ||
                                        error.message ||
                                        'Не удалось обновить статус задачи.';
                                    Swal.fire('Ошибка!', errorMessage, 'error');
                                }
                            );
                        }
                    });
                }
            }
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

        // Function to load task comments (global so common-scripts can call it)
        window.loadTaskComments = function(taskId) {
            // Show loading state immediately
            $('#task-comments-container').html(`
                <div class="task-comments-loading text-center py-3">
                    <div class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="sr-only">Загрузка...</span>
                    </div>
                    <p class="text-muted mt-2 mb-0">Загрузка комментариев...</p>
                </div>
            `);

            $.ajax({
                url: '{{ route('comments.task', ':taskId') }}'.replace(':taskId', taskId),
                method: 'GET',
                success: function(response) {
                    if (response.success && response.comments.length > 0) {
                        const commentsHtml = response.comments.map(comment => {
                            // Handle null or deleted user
                            const userId = comment.user?.id || null;
                            const isUserDeleted = comment.user?.deleted_at !== null &&
                                comment.user?.deleted_at !== undefined;
                            const userName = comment.user ?
                                (isUserDeleted ?
                                    `${comment.user.name} <small class="text-muted">(удалён)</small>` :
                                    comment.user.name) :
                                'Удалённый пользователь';
                        const isAuthor = userId === currentUserId;
                        const isDeleted = comment.is_deleted === true;

                            // Get media attachments for this comment
                            let mediaHtml = '';
                            if (comment.mediaItems && comment.mediaItems.length > 0) {
                                mediaHtml = '<div class="comment-attachments mt-2">';
                                comment.mediaItems.forEach(media => {
                                    // Show delete button only for comment author
                                    let deleteBtn = '';
                                if (isAuthor && !isDeleted) {
                                        deleteBtn = `<button class="btn btn-sm btn-link text-danger p-0 ml-2 delete-media-btn" 
                                            data-comment-id="${comment.id}" 
                                            data-media-id="${media.id}" 
                                            title="Удалить файл">
                                            <i data-feather="x" class="icon-sm"></i>
                                        </button>`;
                                    }

                                    if (media.is_image) {
                                        mediaHtml += `
                                        <div class="mt-1 d-flex align-items-start">
                                            <a href="${media.url}" target="_blank">
                                                <img src="${media.url}" class="img-fluid rounded" style="max-height: 150px;">
                                            </a>
                                            ${deleteBtn}
                                        </div>`;
                                    } else {
                                        mediaHtml += `
                                        <div class="mt-1 d-flex align-items-center">
                                            <a href="${media.url}" target="_blank" class="d-flex align-items-center text-decoration-none">
                                                <i data-feather="file" class="icon-sm mr-2"></i>
                                                <span>${media.file_name} (${formatFileSize(media.size)})</span>
                                            </a>
                                            ${deleteBtn}
                                        </div>`;
                                    }
                                });
                                mediaHtml += '</div>';
                            }

                            // Check if comment was edited
                            let editedLabel = '';
                            if (comment.edited_at) {
                                editedLabel =
                                    `<small class="text-muted ms-2">(изменено ${new Date(comment.edited_at).toLocaleString()})</small>`;
                            }

                            // Show edit/delete/reply buttons
                            let editButton = '';
                            let deleteButton = '';
                        if (isAuthor && !isDeleted) {
                                editButton =
                                    `<button class="btn btn-sm btn-link text-muted p-0 ml-2 edit-comment-btn" data-comment-id="${comment.id}" title="Редактировать"><i data-feather="edit-2" class="icon-xs"></i></button>`;
                                deleteButton =
                                    `<button class="btn btn-sm btn-link text-danger p-0 ml-1 delete-comment-btn" data-comment-id="${comment.id}" title="Удалить комментарий"><i data-feather="trash-2" class="icon-xs"></i></button>`;
                            }
                            const authorFullName = ((comment.user?.name || '') + ' ' + (comment.user?.surname || '')).trim() || 'Пользователь';
                            const replyButton =
                                `<button class="btn btn-sm btn-link text-primary p-0 ml-2 reply-to-comment-btn" data-comment-id="${comment.id}" data-author-name="${authorFullName.replace(/"/g, '&quot;')}" data-content="${(comment.content || '').replace(/"/g, '&quot;').replace(/</g, '&lt;').substring(0, 200)}" title="Ответить"><i data-feather="corner-up-right" class="icon-xs"></i> Ответить</button>`;

                            let parentQuote = '';
                            if (comment.parent && comment.parent.user) {
                                const pName = ((comment.parent.user.name || '') + ' ' + (comment.parent.user.surname || '')).trim();
                                const pText = (comment.parent.content || '').replace(/</g, '&lt;').substring(0, 100);
                                parentQuote = `<div class="mb-1 p-1 small" style="background: #fff; border-radius: 4px; border-left: 3px solid #6c757d;"><strong>Ответ на:</strong> ${pName}<br><span class="text-muted">${pText}${(comment.parent.content || '').length > 100 ? '...' : ''}</span></div>`;
                            }

                            return `
                            <div class="comment-item mb-2 p-2" style="background-color: #f8f9fa; border-radius: 8px;" data-comment-id="${comment.id}">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="d-flex align-items-center flex-wrap">
                                        <strong>${userName}</strong>
                                        ${editButton}
                                        ${deleteButton}
                                        ${replyButton}
                                    </div>
                                    <div class="d-flex flex-column align-items-end">
                                        <small class="text-muted">${new Date(comment.created_at).toLocaleString()}</small>
                                        ${editedLabel}
                                    </div>
                                </div>
                                <div class="comment-content mt-1">
                                    ${parentQuote}
                                    <div class="comment-text">${comment.content}</div>
                                    <div class="comment-edit-form d-none">
                                        <textarea class="form-control mb-2 tinymce2 comment-edit-textarea" id="comment-edit-${comment.id}">${comment.content}</textarea>
                                        <div class="d-flex">
                                            <button class="btn btn-sm btn-primary save-comment-btn mr-2">Сохранить</button>
                                            <button class="btn btn-sm btn-secondary cancel-edit-btn">Отмена</button>
                                        </div>
                                    </div>
                                </div>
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
                    $('#task-comments-container').html(`
                        <div class="task-comments-error text-center py-3">
                            <p class="text-danger mb-2">
                                <i data-feather="alert-circle" class="icon-sm"></i>
                                Ошибка при загрузке комментариев
                            </p>
                            <button class="btn btn-sm btn-outline-primary" onclick="loadTaskComments(${taskId})">
                                <i data-feather="refresh-cw" class="icon-sm"></i>
                                Повторить попытку
                            </button>
                        </div>
                    `);

                    // Initialize Feather icons for error state
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }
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




        // Event listener for subtask checkboxes
        $(document).on('change', '.subtask-checkbox', function() {
            const subtaskId = $(this).data('subtask-id');
            const isCompleted = $(this).is(':checked');
            const checkmarkSpan = $(this).siblings('span:last-of-type');
            const checkbox = $(this);

            // Update the checkmark visibility immediately for better UX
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
                        console.log('Subtask updated successfully:', response);
                        // Keep checkbox in the new state
                    },
                    error: function(error) {
                        console.error('Error updating subtask:', error);
                        console.log('Error response:', error.responseJSON);

                        // Revert checkbox state if update failed
                        checkbox.prop('checked', !isCompleted);
                        checkmarkSpan.css('display', !isCompleted ? 'block' : 'none');

                        // Show SweetAlert2 notification for validation errors
                        const errorMessage = error.responseJSON?.message || error.message ||
                            'Ошибка при обновлении подзадачи';

                        Swal.fire({
                            icon: 'warning',
                            title: 'Внимание',
                            text: errorMessage,
                            confirmButtonText: 'OK'
                        });
                    }
                });
            }
        });





        // Load task comments when task modal is opened
        $('#taskShowModal').on('shown.bs.modal', function() {
            const taskId = $('#task-title').data('task-id');
            if (taskId) {
                loadTaskComments(taskId);
            }

            // Initialize TinyMCE for task comment input
            if (typeof tinymce !== 'undefined') {
                const el = document.getElementById('task-comment-input');
                if (el && !tinymce.get('task-comment-input')) {
                    tinymce.init({
                        target: el,
                        height: 200,
                        theme: 'silver',
                        language: 'ru',
                        browser_spellcheck: true,
                        contextmenu: false,
                        plugins: [
                            'lists advlist image paste link',
                        ],
                        menubar: false,
                        statusbar: false,
                        branding: false,
                        block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3',
                        forced_root_block: 'p',
                        toolbar: 'undo redo | formatselect | bold italic forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent',
                        paste_data_images: true,
                        automatic_uploads: true,
                        images_upload_handler: function(blobInfo, success, failure, progress) {
                            var xhr = new XMLHttpRequest();
                            xhr.open('POST', '{{ route('editor.images.upload') }}');
                            xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                            xhr.upload.onprogress = function(e) {
                                if (e.lengthComputable && progress) {
                                    progress(e.loaded / e.total * 100);
                                }
                            };
                            xhr.onload = function() {
                                if (xhr.status < 200 || xhr.status >= 300) {
                                    failure('HTTP Error: ' + xhr.status);
                                    return;
                                }
                                try {
                                    var json = JSON.parse(xhr.responseText);
                                    if (!json || typeof json.location !== 'string') {
                                        failure('Invalid JSON: ' + xhr.responseText);
                                        return;
                                    }
                                    success(json.location);
                                    setTimeout(function() {
                                        if (window.__wrapEditorImages) {
                                            window.__wrapEditorImages(tinymce
                                                .activeEditor);
                                        }
                                    }, 100);
                                } catch (err) {
                                    failure('Parse Error: ' + err.message);
                                }
                            };
                            xhr.onerror = function() {
                                failure(
                                    'Image upload failed due to a XHR Transport error.'
                                );
                            };
                            var formData = new FormData();
                            formData.append('file', blobInfo.blob(), blobInfo.filename());
                            xhr.send(formData);
                        },
                        content_style: 'img{max-width:100%;max-height:200px;width:auto;height:auto;cursor:zoom-in;} a{word-break:break-word;}',
                        setup: function(editor) {
                            function wrapImagesInLinks(ed) {
                                try {
                                    var body = ed.getBody();
                                    if (!body) return;
                                    var imgs = body.querySelectorAll('img');
                                    imgs.forEach(function(img) {
                                        // Add inline styling to persist in saved content
                                        img.style.maxWidth = '100%';
                                        img.style.maxHeight = '200px';
                                        img.style.width = 'auto';
                                        img.style.height = 'auto';
                                        img.style.cursor = 'zoom-in';

                                        if (!img.closest('a') && img.src && !img.src
                                            .startsWith('blob:')) {
                                            var a = ed.getDoc().createElement('a');
                                            a.href = img.src;
                                            a.target = '_blank';
                                            a.rel = 'noopener';
                                            img.parentNode.insertBefore(a, img);
                                            a.appendChild(img);
                                        }
                                    });
                                } catch (e) {
                                    /* noop */
                                }
                            }

                            window.__wrapEditorImages = wrapImagesInLinks;
                            editor.on('keydown', function(e) {
                                if (e.key === 'Tab' || e.keyCode === 9) {
                                    if (e.shiftKey) {
                                        editor.execCommand('Outdent');
                                    } else {
                                        editor.execCommand('Indent');
                                    }
                                    e.preventDefault();
                                }
                            });
                            editor.on('PastePostProcess', function() {
                                wrapImagesInLinks(editor);
                            });
                            editor.on('SetContent', function() {
                                wrapImagesInLinks(editor);
                            });
                            editor.on('init', function() {
                                wrapImagesInLinks(editor);
                            });
                        },
                        content_css: []
                    });
                }
            }
        });

        // Event listener for task comment attachment button
        $(document).on('click', '#task-comment-attachment-btn', function() {
            $('#task-comment-attachment').click();
        });

        // Event listener for task comment attachment selection (multi-file, up to 20)
        $(document).on('change', '#task-comment-attachment', function() {
            const files = Array.from(this.files);
            if (!files.length) return;

            if (files.length > 20) {
                alert('Максимум 20 файлов за раз');
                $(this).val('');
                return;
            }

            const previewContainer = $('#task-attachment-preview');
            previewContainer.removeClass('d-none').html('');

            let uploadedIds = $('#task-comment-media-ids').val() ? $('#task-comment-media-ids').val().split(',').filter(Boolean) : [];
            let completedCount = 0;
            const totalFiles = files.length;

            files.forEach(function(file, index) {
                const fileId = 'task-file-' + Date.now() + '-' + index;
                const isImage = file.type.startsWith('image/');

                let previewThumb = '';
                if (isImage) {
                    previewThumb = `<div class="position-relative" style="width: 60px; height: 60px;">
                        <img id="img-${fileId}" src="" class="img-thumbnail" style="width: 100%; height: 100%; object-fit: cover;">
                        <div class="upload-progress-overlay" id="overlay-${fileId}">
                            <div class="progress-circle">
                                <svg width="40" height="40" viewBox="0 0 50 50">
                                    <circle cx="25" cy="25" r="20" fill="none" stroke="#e0e0e0" stroke-width="4"/>
                                    <circle id="progress-${fileId}" cx="25" cy="25" r="20" fill="none" stroke="#007bff" 
                                        stroke-width="4" stroke-dasharray="126" stroke-dashoffset="126" 
                                        style="transform: rotate(-90deg); transform-origin: center; transition: stroke-dashoffset 0.3s;"/>
                                </svg>
                                <span id="ptext-${fileId}" class="progress-text" style="font-size:10px;">0%</span>
                            </div>
                        </div>
                    </div>`;
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $(`#img-${fileId}`).attr('src', e.target.result);
                    };
                    reader.readAsDataURL(file);
                } else {
                    previewThumb = `<div class="position-relative d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; background: #f8f9fa; border-radius: 8px;">
                        <i data-feather="file" class="text-muted"></i>
                        <div class="upload-progress-overlay" id="overlay-${fileId}">
                            <div class="progress-circle">
                                <svg width="40" height="40" viewBox="0 0 50 50">
                                    <circle cx="25" cy="25" r="20" fill="none" stroke="#e0e0e0" stroke-width="4"/>
                                    <circle id="progress-${fileId}" cx="25" cy="25" r="20" fill="none" stroke="#007bff" 
                                        stroke-width="4" stroke-dasharray="126" stroke-dashoffset="126" 
                                        style="transform: rotate(-90deg); transform-origin: center; transition: stroke-dashoffset 0.3s;"/>
                                </svg>
                                <span id="ptext-${fileId}" class="progress-text" style="font-size:10px;">0%</span>
                            </div>
                        </div>
                    </div>`;
                }

                previewContainer.append(`
                    <div class="d-flex align-items-center mb-2" id="row-${fileId}">
                        ${previewThumb}
                        <div class="ml-2 flex-grow-1">
                            <p class="mb-0 small font-weight-bold">${file.name}</p>
                            <small class="text-muted">${formatFileSize(file.size)}</small>
                            <div id="status-${fileId}" class="mt-1">
                                <small class="text-primary">Загрузка...</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-link ml-auto d-none task-file-remove" data-file-id="${fileId}">
                            <i data-feather="x" class="icon-sm text-danger"></i>
                        </button>
                    </div>
                `);

                if (typeof feather !== 'undefined') {
                    feather.replace();
                }

                const formData = new FormData();
                formData.append('file', file);

                $.ajax({
                    url: '{{ route('files.upload') }}',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    xhr: function() {
                        const xhr = new XMLHttpRequest();
                        xhr.upload.addEventListener('progress', function(e) {
                            if (e.lengthComputable) {
                                const pct = Math.round((e.loaded / e.total) * 100);
                                const offset = 126 - (pct / 100) * 126;
                                $(`#progress-${fileId}`).css('stroke-dashoffset', offset);
                                $(`#ptext-${fileId}`).text(pct + '%');
                            }
                        });
                        return xhr;
                    },
                    success: function(response) {
                        if (response.success && response.id) {
                            uploadedIds.push(response.id);
                            $('#task-comment-media-ids').val(uploadedIds.join(','));

                            $(`#row-${fileId}`).attr('data-media-id', response.id);
                            $(`#status-${fileId}`).html('<small class="text-success"><i data-feather="check-circle" class="icon-sm"></i> Загружено</small>');
                            $(`#overlay-${fileId}`).fadeOut(300);
                            $(`#row-${fileId} .task-file-remove`).removeClass('d-none');

                            if (typeof feather !== 'undefined') feather.replace();
                        }
                        completedCount++;
                    },
                    error: function(error) {
                        console.error('Upload error:', error);
                        $(`#status-${fileId}`).html('<small class="text-danger"><i data-feather="alert-circle" class="icon-sm"></i> Ошибка</small>');
                        $(`#row-${fileId} .task-file-remove`).removeClass('d-none');
                        if (typeof feather !== 'undefined') feather.replace();
                        completedCount++;
                    }
                });
            });
        });

        // Event listener to remove individual task attachment
        $(document).on('click', '.task-file-remove', function() {
            const row = $(this).closest('[id^="row-"]');
            const mediaId = row.attr('data-media-id');

            if (mediaId) {
                const deleteUrl = "{{ route('files.destroy', ['id' => ':id']) }}".replace(':id', mediaId);
                $.ajax({
                    url: deleteUrl,
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                let ids = $('#task-comment-media-ids').val().split(',').filter(Boolean);
                ids = ids.filter(id => id !== String(mediaId));
                $('#task-comment-media-ids').val(ids.join(','));
            }

            row.remove();

            if ($('#task-attachment-preview').children().length === 0) {
                $('#task-attachment-preview').addClass('d-none').html('');
                $('#task-comment-attachment').val('');
            }
        });

        function generateClientId() {
            return 'cmt_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        }

        function submitTaskComment(taskId, content, mediaId, clientId, retryCount) {
            retryCount = retryCount || 0;
            const btn = $('#task-comment-submit');
            const originalText = btn.text();
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span>Отправка...');

            const formData = new FormData();
            formData.append('content', content);
            formData.append('commentable_id', taskId);
            formData.append('commentable_type', 'task');
            formData.append('client_id', clientId);
            const parentId = $('#task-comment-parent-id').val();
            if (parentId) {
                formData.append('parent_id', parentId);
            }
            if (mediaId) {
                formData.append('media_ids', mediaId);
            }

            $.ajax({
                url: '{{ route('comments.store') }}',
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                data: formData,
                processData: false,
                contentType: false,
                timeout: 30000,
                success: function(response) {
                    btn.prop('disabled', false).text(originalText);
                    if (response.success) {
                        if (typeof tinymce !== 'undefined' && tinymce.get('task-comment-input')) {
                            tinymce.get('task-comment-input').setContent('');
                        } else {
                            $('#task-comment-input').val('');
                        }
                        $('#task-comment-attachment').val('');
                        $('#task-comment-media-ids').val('');
                        $('#task-comment-parent-id').val('');
                        $('#task-comment-reply-preview').addClass('d-none');
                        $('#task-attachment-preview').addClass('d-none').html('');
                        loadTaskComments(taskId);
                    }
                },
                error: function(xhr) {
                    if (retryCount < 3) {
                        const delay = Math.pow(2, retryCount) * 1000;
                        btn.html('<span class="spinner-border spinner-border-sm mr-1"></span>Повтор через ' + (delay / 1000) + 'с...');
                        setTimeout(function() {
                            submitTaskComment(taskId, content, mediaId, clientId, retryCount + 1);
                        }, delay);
                    } else {
                        btn.prop('disabled', false).text(originalText);
                        const errMsg = xhr.responseJSON?.message || 'Не удалось отправить комментарий';
                        const retryHtml = `<div class="alert alert-danger alert-dismissible fade show mt-2" id="comment-error-alert">
                            ${errMsg}
                            <button type="button" class="btn btn-sm btn-outline-danger ml-2" id="comment-retry-btn">Повторить</button>
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                        </div>`;
                        $('#task-comment-submit').after(retryHtml);
                        $('#comment-retry-btn').on('click', function() {
                            $('#comment-error-alert').remove();
                            submitTaskComment(taskId, content, mediaId, clientId, 0);
                        });
                    }
                }
            });
        }

        $(document).on('click', '#task-comment-submit', function() {
            const taskId = $('#task-title').data('task-id');
            let content = '';
            if (typeof tinymce !== 'undefined') {
                const ed = tinymce.get('task-comment-input');
                if (ed) {
                    content = ed.getContent().trim();
                } else {
                    content = $('#task-comment-input').val().trim();
                }
            } else {
                content = $('#task-comment-input').val().trim();
            }
            const mediaId = $('#task-comment-media-ids').val();

            if (!content) {
                Swal.fire({ icon: 'info', title: 'Введите комментарий', confirmButtonText: 'OK' });
                return;
            }

            if (!navigator.onLine) {
                Swal.fire({ icon: 'warning', title: 'Нет соединения', text: 'Проверьте подключение к интернету и попробуйте ещё раз', confirmButtonText: 'OK' });
                return;
            }

            $('#comment-error-alert').remove();

            if (taskId) {
                submitTaskComment(taskId, content, mediaId, generateClientId(), 0);
            }
        });

        $(document).on('click', '.reply-to-comment-btn', function() {
            const commentId = $(this).data('comment-id');
            const authorName = $(this).data('author-name') || 'Пользователь';
            const content = $(this).data('content') || '';
            $('#task-comment-parent-id').val(commentId);
            $('#task-reply-to-name').text(authorName);
            $('#task-reply-to-text').text(content);
            $('#task-comment-reply-preview').removeClass('d-none');
            $('#task-comment-input').focus();
            if (typeof tinymce !== 'undefined' && tinymce.get('task-comment-input')) {
                tinymce.get('task-comment-input').focus();
            }
        });

        $(document).on('click', '.cancel-reply-btn', function() {
            $('#task-comment-parent-id').val('');
            $('#task-comment-reply-preview').addClass('d-none');
        });

        $(document).on('click', '.subtask-reply-to-comment-btn', function() {
            const commentId = $(this).data('comment-id');
            const subtaskId = $(this).data('subtask-id');
            const authorName = $(this).data('author-name') || 'Пользователь';
            const content = $(this).data('content') || '';
            $(`#subtask-comment-parent-id-${subtaskId}`).val(commentId);
            $(`#subtask-reply-preview-${subtaskId}`).find('.subtask-reply-to-name').text(authorName);
            $(`#subtask-reply-preview-${subtaskId}`).find('.subtask-reply-to-text').text(content);
            $(`#subtask-reply-preview-${subtaskId}`).removeClass('d-none');
            const commentForm = $(`#subtask-comments-${subtaskId} .subtask-comment-form`);
            if (commentForm.hasClass('d-none')) {
                commentForm.removeClass('d-none');
            }
        });

        $(document).on('click', '.subtask-cancel-reply-btn', function() {
            const subtaskId = $(this).data('subtask-id');
            $(`#subtask-comment-parent-id-${subtaskId}`).val('');
            $(`#subtask-reply-preview-${subtaskId}`).addClass('d-none');
        });

        // Event listener for subtask comment toggle button
        $(document).on('click', '.subtask-comment-toggle', function() {
            const subtaskId = $(this).data('subtask-id');
            const commentForm = $(`#subtask-comments-${subtaskId} .subtask-comment-form`);

            // Toggle the visibility of the comment form
            commentForm.toggleClass('d-none');

            // Initialize TinyMCE for this subtask comment input when shown
            if (!commentForm.hasClass('d-none')) {
                if (typeof tinymce !== 'undefined') {
                    const textareaId = `subtask-comment-input-${subtaskId}`;
                    const el = document.getElementById(textareaId);
                    if (el && !tinymce.get(textareaId)) {
                        tinymce.init({
                            target: el,
                            height: 200,
                            theme: 'silver',
                            language: 'ru',
                            browser_spellcheck: true,
                            contextmenu: false,
                            plugins: [
                                'lists advlist image paste link',
                            ],
                            menubar: false,
                            statusbar: false,
                            branding: false,
                            block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3',
                            forced_root_block: 'p',
                            toolbar: 'undo redo | formatselect | bold italic forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent',
                            paste_data_images: true,
                            automatic_uploads: true,
                            images_upload_handler: function(blobInfo, success, failure,
                                progress) {
                                var xhr = new XMLHttpRequest();
                                xhr.open('POST', '{{ route('editor.images.upload') }}');
                                xhr.setRequestHeader('X-CSRF-TOKEN',
                                    '{{ csrf_token() }}');
                                xhr.upload.onprogress = function(e) {
                                    if (e.lengthComputable && progress) {
                                        progress(e.loaded / e.total * 100);
                                    }
                                };
                                xhr.onload = function() {
                                    if (xhr.status < 200 || xhr.status >= 300) {
                                        failure('HTTP Error: ' + xhr.status);
                                        return;
                                    }
                                    try {
                                        var json = JSON.parse(xhr.responseText);
                                        if (!json || typeof json.location !==
                                            'string') {
                                            failure('Invalid JSON: ' + xhr
                                                .responseText);
                                            return;
                                        }
                                        success(json.location);
                                        setTimeout(function() {
                                            if (window.__wrapEditorImages) {
                                                window.__wrapEditorImages(
                                                    tinymce.activeEditor);
                                            }
                                        }, 100);
                                    } catch (err) {
                                        failure('Parse Error: ' + err.message);
                                    }
                                };
                                xhr.onerror = function() {
                                    failure(
                                        'Image upload failed due to a XHR Transport error.'
                                    );
                                };
                                var formData = new FormData();
                                formData.append('file', blobInfo.blob(), blobInfo
                                    .filename());
                                xhr.send(formData);
                            },
                            content_style: 'img{max-width:100%;max-height:200px;width:auto;height:auto;cursor:zoom-in;} a{word-break:break-word;}',
                            setup: function(editor) {
                                function wrapImagesInLinks(ed) {
                                    try {
                                        var body = ed.getBody();
                                        if (!body) return;
                                        var imgs = body.querySelectorAll('img');
                                        imgs.forEach(function(img) {
                                            // Add inline styling to persist in saved content
                                            img.style.maxWidth = '100%';
                                            img.style.maxHeight = '200px';
                                            img.style.width = 'auto';
                                            img.style.height = 'auto';
                                            img.style.cursor = 'zoom-in';

                                            if (!img.closest('a') && img.src && !img
                                                .src.startsWith('blob:')) {
                                                var a = ed.getDoc().createElement(
                                                    'a');
                                                a.href = img.src;
                                                a.target = '_blank';
                                                a.rel = 'noopener';
                                                img.parentNode.insertBefore(a, img);
                                                a.appendChild(img);
                                            }
                                        });
                                    } catch (e) {
                                        /* noop */
                                    }
                                }
                                window.__wrapEditorImages = wrapImagesInLinks;
                                editor.on('keydown', function(e) {
                                    if (e.key === 'Tab' || e.keyCode === 9) {
                                        if (e.shiftKey) {
                                            editor.execCommand('Outdent');
                                        } else {
                                            editor.execCommand('Indent');
                                        }
                                        e.preventDefault();
                                    }
                                });
                                editor.on('PastePostProcess', function() {
                                    wrapImagesInLinks(editor);
                                });
                                editor.on('SetContent', function() {
                                    wrapImagesInLinks(editor);
                                });
                                editor.on('init', function() {
                                    wrapImagesInLinks(editor);
                                });
                            },
                            content_css: []
                        });
                    }
                }
            }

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

        // Event listener for subtask comment attachment selection (multi-file, up to 20)
        $(document).on('change', '.subtask-comment-attachment', function() {
            const subtaskId = $(this).data('subtask-id');
            const files = Array.from(this.files);
            if (!files.length) return;

            if (files.length > 20) {
                alert('Максимум 20 файлов за раз');
                $(this).val('');
                return;
            }

            const previewContainer = $(`#subtask-attachment-preview-${subtaskId}`);
            previewContainer.removeClass('d-none').html('');

            let uploadedIds = $(`#subtask-comment-media-ids-${subtaskId}`).val() ? $(`#subtask-comment-media-ids-${subtaskId}`).val().split(',').filter(Boolean) : [];

            files.forEach(function(file, index) {
                const fileId = 'stf-' + subtaskId + '-' + Date.now() + '-' + index;
                const isImage = file.type.startsWith('image/');

                let previewThumb = '';
                if (isImage) {
                    previewThumb = `<div class="position-relative" style="width: 60px; height: 60px;">
                        <img id="img-${fileId}" src="" class="img-thumbnail" style="width: 100%; height: 100%; object-fit: cover;">
                        <div class="upload-progress-overlay" id="overlay-${fileId}">
                            <div class="progress-circle">
                                <svg width="40" height="40" viewBox="0 0 50 50">
                                    <circle cx="25" cy="25" r="20" fill="none" stroke="#e0e0e0" stroke-width="4"/>
                                    <circle id="progress-${fileId}" cx="25" cy="25" r="20" fill="none" stroke="#007bff" 
                                        stroke-width="4" stroke-dasharray="126" stroke-dashoffset="126" 
                                        style="transform: rotate(-90deg); transform-origin: center; transition: stroke-dashoffset 0.3s;"/>
                                </svg>
                                <span id="ptext-${fileId}" class="progress-text" style="font-size:10px;">0%</span>
                            </div>
                        </div>
                    </div>`;
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $(`#img-${fileId}`).attr('src', e.target.result);
                    };
                    reader.readAsDataURL(file);
                } else {
                    previewThumb = `<div class="position-relative d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; background: #f8f9fa; border-radius: 8px;">
                        <i data-feather="file" class="text-muted"></i>
                        <div class="upload-progress-overlay" id="overlay-${fileId}">
                            <div class="progress-circle">
                                <svg width="40" height="40" viewBox="0 0 50 50">
                                    <circle cx="25" cy="25" r="20" fill="none" stroke="#e0e0e0" stroke-width="4"/>
                                    <circle id="progress-${fileId}" cx="25" cy="25" r="20" fill="none" stroke="#007bff" 
                                        stroke-width="4" stroke-dasharray="126" stroke-dashoffset="126" 
                                        style="transform: rotate(-90deg); transform-origin: center; transition: stroke-dashoffset 0.3s;"/>
                                </svg>
                                <span id="ptext-${fileId}" class="progress-text" style="font-size:10px;">0%</span>
                            </div>
                        </div>
                    </div>`;
                }

                previewContainer.append(`
                    <div class="d-flex align-items-center mb-2" id="row-${fileId}">
                        ${previewThumb}
                        <div class="ml-2 flex-grow-1">
                            <p class="mb-0 small font-weight-bold">${file.name}</p>
                            <small class="text-muted">${formatFileSize(file.size)}</small>
                            <div id="status-${fileId}" class="mt-1">
                                <small class="text-primary">Загрузка...</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-link ml-auto d-none subtask-file-remove" data-file-id="${fileId}" data-subtask-id="${subtaskId}">
                            <i data-feather="x" class="icon-sm text-danger"></i>
                        </button>
                    </div>
                `);

                if (typeof feather !== 'undefined') feather.replace();

                const formData = new FormData();
                formData.append('file', file);

                $.ajax({
                    url: '{{ route('files.upload') }}',
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: formData,
                    processData: false,
                    contentType: false,
                    xhr: function() {
                        const xhr = new XMLHttpRequest();
                        xhr.upload.addEventListener('progress', function(e) {
                            if (e.lengthComputable) {
                                const pct = Math.round((e.loaded / e.total) * 100);
                                const offset = 126 - (pct / 100) * 126;
                                $(`#progress-${fileId}`).css('stroke-dashoffset', offset);
                                $(`#ptext-${fileId}`).text(pct + '%');
                            }
                        });
                        return xhr;
                    },
                    success: function(response) {
                        if (response.success && response.id) {
                            uploadedIds.push(response.id);
                            $(`#subtask-comment-media-ids-${subtaskId}`).val(uploadedIds.join(','));

                            $(`#row-${fileId}`).attr('data-media-id', response.id);
                            $(`#status-${fileId}`).html('<small class="text-success"><i data-feather="check-circle" class="icon-sm"></i> Загружено</small>');
                            $(`#overlay-${fileId}`).fadeOut(300);
                            $(`#row-${fileId} .subtask-file-remove`).removeClass('d-none');

                            if (typeof feather !== 'undefined') feather.replace();
                        }
                    },
                    error: function(error) {
                        console.error('Upload error:', error);
                        $(`#status-${fileId}`).html('<small class="text-danger"><i data-feather="alert-circle" class="icon-sm"></i> Ошибка</small>');
                        $(`#row-${fileId} .subtask-file-remove`).removeClass('d-none');
                        if (typeof feather !== 'undefined') feather.replace();
                    }
                });
            });
        });

        // Event listener to remove individual subtask attachment
        $(document).on('click', '.subtask-file-remove', function() {
            const row = $(this).closest('[id^="row-"]');
            const subtaskId = $(this).data('subtask-id');
            const mediaId = row.attr('data-media-id');

            if (mediaId) {
                const deleteUrl = "{{ route('files.destroy', ['id' => ':id']) }}".replace(':id', mediaId);
                $.ajax({
                    url: deleteUrl,
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });

                let ids = $(`#subtask-comment-media-ids-${subtaskId}`).val().split(',').filter(Boolean);
                ids = ids.filter(id => id !== String(mediaId));
                $(`#subtask-comment-media-ids-${subtaskId}`).val(ids.join(','));
            }

            row.remove();

            if ($(`#subtask-attachment-preview-${subtaskId}`).children().length === 0) {
                $(`#subtask-attachment-preview-${subtaskId}`).addClass('d-none').html('');
                $(`#subtask-comment-attachment-${subtaskId}`).val('');
            }
        });

        // Event listener for subtask comment submit button
        $(document).on('click', '.subtask-comment-submit', function() {
            const subtaskId = $(this).data('subtask-id');
            const commentSection = $(`#subtask-comments-${subtaskId}`);
            const inputField = commentSection.find('.subtask-comment-input');
            let content = '';
            if (typeof tinymce !== 'undefined') {
                const ed = tinymce.get(`subtask-comment-input-${subtaskId}`);
                if (ed) {
                    content = ed.getContent().trim();
                } else {
                    content = inputField.val().trim();
                }
            } else {
                content = inputField.val().trim();
            }
            const mediaIds = $(`#subtask-comment-media-ids-${subtaskId}`).val();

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
                const parentId = $(`#subtask-comment-parent-id-${subtaskId}`).val();
                if (parentId) {
                    formData.append('parent_id', parentId);
                }

                if (mediaIds) {
                    formData.append('media_ids', mediaIds);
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
                            // Clear the input field/editor and attachment
                            if (typeof tinymce !== 'undefined') {
                                const ed = tinymce.get(
                                    `subtask-comment-input-${subtaskId}`);
                                if (ed) {
                                    ed.setContent('');
                                } else {
                                    inputField.val('');
                                }
                            } else {
                                inputField.val('');
                            }
                            $(`#subtask-comment-attachment-${subtaskId}`).val('');
                            $(`#subtask-comment-media-ids-${subtaskId}`).val('');
                            $(`#subtask-comment-parent-id-${subtaskId}`).val('');
                            $(`#subtask-reply-preview-${subtaskId}`).addClass('d-none');
                            $(`#subtask-attachment-preview-${subtaskId}`).addClass(
                                'd-none').html('');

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

        // Event listener for deleting comment media
        $(document).on('click', '.delete-media-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const commentId = $(this).data('comment-id');
            const mediaId = $(this).data('media-id');

            // Show confirmation dialog
            if (confirm('Вы уверены, что хотите удалить этот файл?')) {
                const deleteUrl =
                    "{{ route('comments.media.destroy', ['commentId' => ':commentId', 'mediaId' => ':mediaId']) }}"
                    .replace(':commentId', commentId)
                    .replace(':mediaId', mediaId);

                $.ajax({
                    url: deleteUrl,
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            // Find which task or subtask this comment belongs to
                            const taskId = $('#task-title').data('task-id');

                            // Check if this is a task comment or subtask comment
                            const isTaskComment = $('#task-comments-container').find(
                                `[data-comment-id="${commentId}"]`).length > 0;

                            if (isTaskComment) {
                                // Reload task comments
                                loadTaskComments(taskId);
                            } else {
                                // Find subtask id and reload subtask comments
                                $('[id^="subtask-comments-"]').each(function() {
                                    if ($(this).find(
                                            `[data-comment-id="${commentId}"]`)
                                        .length > 0) {
                                        const subtaskId = $(this).attr('id')
                                            .replace('subtask-comments-', '');
                                        loadSubtaskComments(subtaskId);
                                    }
                                });
                            }

                            // Show success message (optional)
                            // alert(response.message);
                        }
                    },
                    error: function(xhr) {
                        const errorMsg = xhr.responseJSON?.message ||
                            'Ошибка при удалении файла';
                        alert(errorMsg);
                    }
                });
            }
        });
    })
</script>
