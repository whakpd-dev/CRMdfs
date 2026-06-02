<script>
    function isMobileTaskModalViewport() {
        return window.matchMedia('(max-width: 768px)').matches;
    }

    function stabilizeTaskModalOnMobile() {
        if (!isMobileTaskModalViewport()) {
            return;
        }

        // Bootstrap recalculates modal position on resize — iOS keyboard triggers jitter.
        $(window).off('resize.bs.modal');
    }

    // Prevent Bootstrap enforceFocus from fighting TinyMCE iframe focus on mobile.
    $(document).on('focusin.taskModalMobile', function (e) {
        if (!isMobileTaskModalViewport()) {
            return;
        }

        if ($(e.target).closest('#taskShowModal, .tox-tinymce-aux, .tox-dialog, .moxman-window, .tam-assetmanager-root').length) {
            e.stopImmediatePropagation();
        }
    });

    // Initialize modal event handlers
    $(document).ready(function() {
        $('#taskShowModal').on('shown.bs.modal', stabilizeTaskModalOnMobile);

        // When the task modal is fully hidden, remove task_id from URL if exists
        $('#taskShowModal').on('hidden.bs.modal', function() {
            // Get current URL
            let url = new URL(window.location.href);
            const returnTo = url.searchParams.get('return_to');
            const hadTaskId = url.searchParams.has('task_id');

            if (returnTo && hadTaskId) {
                window.location.href = returnTo;
                return;
            }

            // Check if task_id parameter exists
            if (url.searchParams.has('task_id') || url.searchParams.has('return_to')) {
                url.searchParams.delete('task_id');
                url.searchParams.delete('return_to');

                // Update browser history without reloading the page
                window.history.pushState({}, '', url);
            }

            // Clean up orphaned file uploads
            // Check task comment attachment
            const taskMediaIds = $('#task-comment-media-ids').val();
            if (taskMediaIds) {
                taskMediaIds.split(',').filter(Boolean).forEach(function(mid) {
                    const deleteUrl = "{{ route('files.destroy', ['id' => ':id']) }}".replace(':id', mid);
                    $.ajax({
                        url: deleteUrl,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });
                });
                $('#task-comment-media-ids').val('');
            }

            // Check all subtask comment attachments
            $('[id^="subtask-comment-media-ids-"]').each(function() {
                const subtaskMediaIds = $(this).val();
                if (subtaskMediaIds) {
                    subtaskMediaIds.split(',').filter(Boolean).forEach(function(mid) {
                        const deleteUrl = "{{ route('files.destroy', ['id' => ':id']) }}".replace(
                            ':id', mid);
                        $.ajax({
                            url: deleteUrl,
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });
                    });
                    $(this).val('');
                }
            });

            // Clear preview containers
            $('#task-attachment-preview').addClass('d-none').html('');
            $('#task-comment-attachment').val('');
            $('[id^="subtask-attachment-preview-"]').addClass('d-none').html('');
            $('[id^="subtask-comment-attachment-"]').val('');

            // Destroy subtask TinyMCE instances before DOM removal
            if (typeof tinymce !== 'undefined') {
                tinymce.editors.filter(function(ed) {
                    return ed.id && ed.id.indexOf('subtask-comment-input-') === 0;
                }).forEach(function(ed) {
                    ed.destroy();
                });
            }

            // Clear task comment editor
            if (typeof tinymce !== 'undefined') {
                var taskCommentEditor = tinymce.get('task-comment-input');
                if (taskCommentEditor) {
                    taskCommentEditor.destroy();
                }
            }
            $('#task-comment-input').val('').show().css({ visibility: 'visible', minHeight: '' });

            // Reset modal content to loading state
            $('#task-comments-container').html('');
            $('#task-subtasks').html('');
        });
    });

    // Abort previous task modal request to avoid stale data overwriting current task
    var taskModalRequest = null;
    var taskModalRequestedId = null;

    function isDashboardPage() {
        const path = window.location.pathname.replace(/\/+$/, '') || '/';

        return path === '' || path === '/';
    }

    function openTaskModalFromPage(taskId) {
        if (!taskId || typeof openAndPopulateTaskModal !== 'function') {
            return false;
        }

        const url = new URL(window.location.href);
        url.searchParams.set('task_id', taskId);
        url.searchParams.delete('return_to');
        window.history.pushState({}, '', url);
        openAndPopulateTaskModal(taskId);

        return true;
    }

    function extractTaskIdFromUrl(url) {
        if (!url) {
            return null;
        }

        const match = String(url).match(/(?:[?&]task_id=|\/tasks\/)(\d+)/);

        return match ? match[1] : null;
    }

    function clearTaskModalUrlParams() {
        const url = new URL(window.location.href);
        let changed = false;

        if (url.searchParams.has('task_id')) {
            url.searchParams.delete('task_id');
            changed = true;
        }

        if (url.searchParams.has('return_to')) {
            url.searchParams.delete('return_to');
            changed = true;
        }

        if (changed) {
            window.history.replaceState({}, '', url);
        }
    }

    function refreshTasksAfterStatusChange() {
        clearTaskModalUrlParams();

        if ($('#taskShowModal').hasClass('show')) {
            $('#taskShowModal').modal('hide');
        }

        if (typeof window.debouncedLoadTasks === 'function') {
            window.debouncedLoadTasks();
        } else {
            location.reload();
        }
    }

    // Global function to open and populate task modal
    function openAndPopulateTaskModal(taskId) {
        if (taskModalRequest && taskModalRequest.abort) {
            taskModalRequest.abort();
        }
        taskModalRequestedId = taskId;

        // Destroy leftover subtask TinyMCE instances
        if (typeof tinymce !== 'undefined') {
            tinymce.editors.filter(function(ed) {
                return ed.id && ed.id.indexOf('subtask-comment-input-') === 0;
            }).forEach(function(ed) {
                ed.destroy();
            });
            var taskCommentEditor = tinymce.get('task-comment-input');
            if (taskCommentEditor) {
                taskCommentEditor.destroy();
            }
            $('#task-comment-input').val('').show().css({ visibility: 'visible', minHeight: '' });
        }

        // Clear previous content so old text/observers/description never show through
        $('#task-title').text('').removeData('task-id').removeAttr('data-needs-review data-is-admin data-user-id data-status');
        $('#task-responsible, #task-observers, #task-creator').text('');
        $('#task-departments').text('');
        $('#task-description').html('');
        $('#task-completion-date, #task-created-at').text('');
        $('#task-completed-at, #task-finished-at').text('');
        $('#task-waiting-after-resolution-at, #task-rejected-at').text('');
        $('#task-needs-review').text('');
        $('#task-labels-badges').empty();
        $('#task-priority-badge').empty();
        $('#task-subtasks').html('');
        $('#task-files').empty();
        $('#custom-department-files-section').hide().find('#custom-department-files').empty();
        $('#task-comments-container').html('');
        $('#task-modal-error').addClass('d-none').text('');
        $('#task-completed-at').closest('.task-modal-list-item').addClass('d-none');
        $('#task-finished-at').closest('.task-modal-list-item').addClass('d-none');
        $('#task-waiting-after-resolution-at-wrapper').addClass('d-none');
        $('#task-rejected-at-wrapper').addClass('d-none');
        $('#task-attachment-preview').addClass('d-none').html('');
        $('#task-comment-media-ids').val('');
        if ($('#task-estimated-time').length) {
            $('#task-estimated-time').text('');
        }

        // Show the modal
        $('#taskShowModal').modal('show');

        // Show loading state
        $('.task-loading').removeClass('d-none');
        $('.task-modal-content').addClass('d-none');

        // Fetch task details via AJAX
        taskModalRequest = $.ajax({
            url: '{{ route('tasks.show', '') }}/' + taskId,
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                // Ignore response if user already opened another task (avoid overlay of old data)
                if (taskModalRequestedId !== null && response.id != taskModalRequestedId) {
                    return;
                }

                // Hide loading state
                $('.task-loading').addClass('d-none');
                $('.task-modal-content').removeClass('d-none');

                const taskTitlePrefix = response.display_number ? response.display_number + ' ' : '';
                const taskShareUrl = response.share_url || (window.location.origin + '{{ route('tasks.show', '') }}/' + response.id);

                // Update modal content with task details
                $('#task-title').text(taskTitlePrefix + response.title).data('task-id', response.id)
                    .attr('data-needs-review', response.needs_review)
                    .attr('data-is-admin', response.is_admin ? 'true' : 'false')
                    .attr('data-user-id', response.user_id)
                    .attr('data-status', response.status);

                // Show or hide edit button based on can_edit flag
                if (response.can_edit) {
                    $('#task-edit-icon').removeClass('d-none');
                } else {
                    $('#task-edit-icon').addClass('d-none');
                }

                // Show copy button and set its URL
                const copyUrl = "{{ route('tasks.create') }}?copy_from=" + response.id;
                $('#task-copy-btn').attr('href', copyUrl).removeClass('d-none');
                $('#task-share-link').val(taskShareUrl);

                // Show or hide change responsible button based on can_delegate flag
                if (response.can_delegate) {
                    $('#change-responsible-btn').removeClass('d-none');
                } else {
                    $('#change-responsible-btn').addClass('d-none');
                }

                // Show or hide task completion controls based on can_complete flag
                if (response.can_complete) {
                    $('.status-circle-clickable').removeClass('d-none').addClass('d-flex').css('cursor',
                        'pointer');
                } else {
                    $('.status-circle-clickable').removeClass('d-flex').addClass('d-none').css('cursor',
                        'default');
                }

                // Set status checkbox if it exists
                if ($('#task-completed-checkbox').length) {
                    const isCompleted = response.status === 'completed';
                    $('#task-completed-checkbox').prop('checked', isCompleted);
                }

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

                // Render task labels/legends
                if (response.labels && response.labels.length > 0) {
                    var labelsHtml = '';
                    response.labels.forEach(function(label) {
                        labelsHtml += '<span class="badge py-2 px-3 mr-1" style="background-color: ' + label.color + '; color: #fff;">' + $('<span>').text(label.name).html() + '</span>';
                    });
                    $('#task-labels-badges').html(labelsHtml);
                }

                // Format completion date
                if (response.completion_date) {
                    const date = new Date(response.completion_date);
                    $('#task-completion-date').text(date.toLocaleString('ru-RU', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }));
                } else {
                    $('#task-completion-date').text('Не указано');
                }

                if (response.created_at) {
                    const date = new Date(response.created_at);
                    $('#task-created-at').text(date.toLocaleString('ru-RU', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }));
                } else {
                    $('#task-created-at').text('Не указано');
                }

                if (response.completed_at) {
                    const date = new Date(response.completed_at);
                    $('#task-completed-at').closest('.task-modal-list-item').removeClass('d-none');
                    $('#task-completed-at').text(date.toLocaleString('ru-RU', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }));
                } else {
                    $('#task-completed-at').closest('.task-modal-list-item').addClass('d-none');
                }


                if (response.finished_at) {
                    const date = new Date(response.finished_at);
                    $('#task-finished-at').closest('.task-modal-list-item').removeClass('d-none');
                    $('#task-finished-at').text(date.toLocaleString('ru-RU', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }));
                } else {
                    $('#task-finished-at').closest('.task-modal-list-item').addClass('d-none');
                }

                // Waiting after resolution at
                if (response.waiting_after_resolution_at) {
                    const date = new Date(response.waiting_after_resolution_at);
                    $('#task-waiting-after-resolution-at-wrapper').removeClass('d-none');
                    $('#task-waiting-after-resolution-at').text(date.toLocaleString('ru-RU', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }));
                } else {
                    $('#task-waiting-after-resolution-at-wrapper').addClass('d-none');
                    $('#task-waiting-after-resolution-at').text('');
                }

                // Rejected at
                if (response.rejected_at) {
                    const date = new Date(response.rejected_at);
                    $('#task-rejected-at-wrapper').removeClass('d-none');
                    $('#task-rejected-at').text(date.toLocaleString('ru-RU', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }));
                } else {
                    $('#task-rejected-at-wrapper').addClass('d-none');
                    $('#task-rejected-at').text('');
                }

                // Estimated time if the element exists
                if ($('#task-estimated-time').length) {
                    $('#task-estimated-time').text(response.estimated_time ? response
                        .estimated_time + ' ч.' : 'Не указано');
                }

                // Responsible person(s)
                let responsible = 'Не назначен';
                if (response.responsibles && response.responsibles.length > 0) {
                    responsible = response.responsibles.map(r =>
                        r.name + ' ' + (r.surname || '') + ' ' + (r.position || '')
                    ).join(', ');
                } else if (response.responsible) {
                    responsible = response.responsible.name + ' ' + (response.responsible.surname || '') + ' ' + (response.responsible.position || '');
                }
                $('#task-responsible').text(responsible);

                // Observers (formerly executor)
                let observers = 'Не назначены';
                if (response.observers && response.observers.length > 0) {
                    observers = response.observers.map(observer =>
                        observer.name + ' ' + observer.surname + ' ' + (observer.position ?? '')
                    ).join(', ');
                }
                $('#task-observers').text(observers);

                // Creator
                let creator = response.user ? (response.user.name + ' ' + response.user.surname + ' ' +
                    (response.user?.position ?? '')) : 'Не назначен';
                $('#task-creator').text(creator);

                // Needs review
                $('#task-needs-review').text(response.needs_review ? 'Требует проверки' : '');

                // Departments
                if (response.departments && response.departments.length > 0) {
                    const deptNames = response.departments.map(dept => dept.name).join(
                        ', ');
                    $('#task-departments').text(deptNames);
                } else {
                    $('#task-departments').text('Не указаны');
                }

                // Description
                let description = response.description ? response.description :
                    '<em>Описание отсутствует</em>';
                if (response.description) {
                    description = description.replace(/\.\.\/storage/g, 'storage');
                }
                $('#task-description').html(description);

                // Load task files
                loadTaskFiles(taskId);

                // Load custom department files
                loadCustomDepartmentFiles(taskId);

                if (response.subtasks && response.subtasks.length > 0) {
                    const subtasksHtml = response.subtasks.map(subtask => {
                        return `
                            <div class="subtask-item mb-3" style="border-radius: 10px; padding: 8px 12px; background: #00AAFF1A; box-shadow: 0px 1px 5px 0px #3C3A3A40;">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="d-flex align-items-center">
                                        <div class="form-check ml-2 my-0">
                                            <label class="form-check-label ml-0 d-inline-block" style="position: relative; padding-left: 30px; cursor: pointer;">
                                                <input type="checkbox" class="subtask-checkbox" 
                                                       data-subtask-id="${subtask.id}" 
                                                       data-requires-media="${subtask.requires_media_confirmation ? '1' : '0'}"
                                                       ${subtask.is_completed ? 'checked' : ''}
                                                       style="position: absolute; opacity: 0;">
                                                <span style="position: absolute; top: 2px; left: 0; height: 20px; width: 20px; background-color: #fff; border: 1px solid #ddd; border-radius: 3px;"></span>
                                                <span style="position: absolute; top: 5px; left: 7px; width: 6px; height: 12px; border: solid #00AAFF; border-width: 0 2px 2px 0; transform: rotate(45deg); display: ${subtask.is_completed ? 'block' : 'none'};"></span>
                                                ${subtask.title}
                                            </label>
                                        </div>
                                        ${subtask.requires_media_confirmation ? '<span class="badge badge-warning ml-2" style="font-size: 0.7rem;">Требует медиа</span>' : ''}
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
                                            <div class="subtask-comments-loading text-center py-2">
                                                <div class="spinner-border spinner-border-sm text-primary" role="status">
                                                    <span class="sr-only">Загрузка...</span>
                                                </div>
                                                <p class="text-muted mt-2 mb-0 small">Загрузка комментариев...</p>
                                            </div>
                                        </div>
                                        <div class="subtask-comment-form d-none">
                                            <div class="subtask-reply-preview mb-2 d-none p-2 rounded" id="subtask-reply-preview-${subtask.id}" style="background-color: #e9ecef; border-left: 4px solid #007bff;">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <small class="text-muted"><strong>Ответ для:</strong> <span class="subtask-reply-to-name"></span></small>
                                                    <button type="button" class="btn btn-sm btn-link p-0 text-muted subtask-cancel-reply-btn" data-subtask-id="${subtask.id}" title="Отмена ответа">&times;</button>
                                                </div>
                                                <div class="subtask-reply-to-text small text-secondary mt-1" style="max-height: 40px; overflow: hidden; text-overflow: ellipsis;"></div>
                                            </div>
                                            <input type="hidden" id="subtask-comment-parent-id-${subtask.id}" value="">
                                            <div class="form-group position-relative">
                                                <textarea class="form-control subtask-comment-input tinymce2" id="subtask-comment-input-${subtask.id}" rows="3" 
                                                    placeholder="Введите ваш комментарий"></textarea>
                                                <button type="button" class="btn btn-link position-absolute" style="right: 5px; top: 5px; z-index: 112312;" 
                                                    onclick="$('#subtask-comment-attachment-${subtask.id}').click()">
                                                    <i data-feather="paperclip" class="icon-sm text-muted"></i>
                                                </button>
                                                <input type="file" id="subtask-comment-attachment-${subtask.id}" class="subtask-comment-attachment d-none" data-subtask-id="${subtask.id}" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.zip,.rar">
                                                <input type="hidden" id="subtask-comment-media-ids-${subtask.id}" value="">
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

                // Initialize Feather icons in the task modal
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }

                // Load task comments (after content is set; shown.bs.modal may have run before AJAX completed)
                if (typeof loadTaskComments === 'function') {
                    loadTaskComments(response.id);
                }

                if (typeof window.initTaskCommentEditor === 'function') {
                    window.initTaskCommentEditor();
                }

                // Hide unread action marker immediately after opening the task.
                $(`.task-card[data-id="${response.id}"] .task-action-indicator`).remove();
                $(`.completed-task-row[data-id="${response.id}"] .task-action-indicator`).remove();
            },
            error: function(xhr, status) {
                if (status === 'abort') {
                    return;
                }
                console.error('Error fetching task details:', xhr);
                if (typeof showNotification === 'function') {
                    showNotification('Ошибка при загрузке данных задачи', 'danger');
                }
                $('.task-loading').addClass('d-none');
                $('.task-modal-content').removeClass('d-none');
                $('#task-modal-error').removeClass('d-none').text('Не удалось загрузить данные задачи.');
                if (typeof window.initTaskCommentEditor === 'function') {
                    window.initTaskCommentEditor();
                }
            }
        });
    }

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
                            } else if (file.mime_type.includes('spreadsheet') || file
                                .mime_type.includes('excel')) {
                                fileIcon = 'grid';
                            } else if (file.mime_type.includes('document') || file
                                .mime_type.includes('word')) {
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

    // Function to load custom department files
    function loadCustomDepartmentFiles(taskId) {
        $.ajax({
            url: "{{ route('tasks.custom-files', ':id') }}".replace(':id', taskId),
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.files && response.files.length > 0) {
                    // Show the section
                    $('#custom-department-files-section').show();

                    // Update label if provided
                    if (response.label) {
                        $('#custom-department-files-label').text(response.label);
                    }

                    // Clear previous files
                    $('#custom-department-files').empty();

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
                            } else if (file.mime_type.includes('spreadsheet') || file
                                .mime_type.includes('excel')) {
                                fileIcon = 'grid';
                            } else if (file.mime_type.includes('document') || file
                                .mime_type.includes('word')) {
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

                        $('#custom-department-files').append(fileCard);
                    });

                    // Reinitialize Feather icons
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }
                } else {
                    // Hide the section if no custom files
                    $('#custom-department-files-section').hide();
                }
            },
            error: function(error) {
                console.error('Error loading custom department files:', error);
                $('#custom-department-files-section').hide();
            }
        });
    }


    // Function to load subtask comments
    function loadSubtaskComments(subtaskId) {
        const container = $(`#subtask-comments-${subtaskId} .subtask-comments-container`);

        // Show loading state immediately
        container.html(`
            <div class="subtask-comments-loading text-center py-2">
                <div class="spinner-border spinner-border-sm text-primary" role="status">
                    <span class="sr-only">Загрузка...</span>
                </div>
                <p class="text-muted mt-2 mb-0 small">Загрузка комментариев...</p>
            </div>
        `);

        $.ajax({
            url: '{{ route('comments.subtask', ':subtaskId') }}'.replace(':subtaskId', subtaskId),
            method: 'GET',
            success: function(response) {
                if (response.success && response.comments.length > 0) {
                    const commentsHtml = response.comments.map(comment => {
                        // Handle null or deleted user
                        const userId = comment.user?.id || null;
                        const isUserDeleted = comment.user?.deleted_at !== null && comment.user
                            ?.deleted_at !== undefined;
                        const userName = comment.user ?
                            (isUserDeleted ?
                                `${comment.user.name} <small class="text-muted">(удалён)</small>` :
                                comment.user.name) :
                            'Удалённый пользователь';
                        const isAuthor = userId === currentUserId;

                        // Get media attachments for this comment
                        let mediaHtml = '';
                        if (comment.mediaItems && comment.mediaItems.length > 0) {
                            mediaHtml = '<div class="comment-attachments mt-2">';
                            comment.mediaItems.forEach(media => {
                                // Show delete button only for comment author
                                let deleteBtn = '';
                                if (isAuthor) {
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
                                            <span>${media.file_name} </span>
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
                        if (isAuthor) {
                            editButton =
                                `<button class="btn btn-sm btn-link text-muted p-0 ml-2 edit-comment-btn" data-comment-id="${comment.id}" title="Редактировать"><i data-feather="edit-2" class="icon-xs"></i></button>`;
                            deleteButton =
                                `<button class="btn btn-sm btn-link text-danger p-0 ml-1 delete-comment-btn" data-comment-id="${comment.id}" title="Удалить комментарий"><i data-feather="trash-2" class="icon-xs"></i></button>`;
                        }
                        const authorFullName = ((comment.user?.name || '') + ' ' + (comment.user?.surname || '')).trim() || 'Пользователь';
                        const replyButton =
                            `<button class="btn btn-sm btn-link text-primary p-0 ml-2 subtask-reply-to-comment-btn" data-comment-id="${comment.id}" data-subtask-id="${subtaskId}" data-author-name="${authorFullName.replace(/"/g, '&quot;')}" data-content="${(comment.content || '').replace(/"/g, '&quot;').replace(/</g, '&lt;').substring(0, 200)}" title="Ответить"><i data-feather="corner-up-right" class="icon-xs"></i> Ответить</button>`;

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
                                        <textarea class="form-control mb-2 tinymce2 comment-edit-textarea" id="subtask-comment-edit-${comment.id}">${comment.content}</textarea>
                                        <div class="d-flex">
                                            <button class="btn btn-sm btn-primary save-comment-btn mr-2">Сохранить</button>
                                            <button class="btn btn-sm btn-secondary cancel-edit-btn">Отмена</button>
                                        </div>
                                    </div>
                                </div>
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
                container.html(`
                    <div class="subtask-comments-error text-center py-2">
                        <p class="text-danger mb-2 small">
                            <i data-feather="alert-circle" class="icon-sm"></i>
                            Ошибка при загрузке комментариев
                        </p>
                        <button class="btn btn-sm btn-outline-primary btn-sm" onclick="loadSubtaskComments(${subtaskId})">
                            <i data-feather="refresh-cw" class="icon-sm"></i>
                            Повторить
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
    // Global function to update task status (with optional completion status)
    function updateTaskStatus(taskId, status, successCallback, errorCallback, completionStatus = null) {
        const data = {
            _token: "{{ csrf_token() }}",
            task_id: taskId,
            status: status
        };

        // Add completion_status if provided
        if (completionStatus) {
            data.completion_status = completionStatus;
        }

        $.ajax({
            url: "{{ route('tasks.update-status') }}",
            method: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    // Call the provided success callback
                    if (typeof successCallback === 'function') {
                        successCallback(response);
                    }
                } else {
                    // Call the provided error callback
                    if (typeof errorCallback === 'function') {
                        errorCallback(response);
                    }
                }
            },
            error: function(error) {
                // Call the provided error callback
                if (typeof errorCallback === 'function') {
                    errorCallback(error);
                }
            }
        });
    }

    // Task delegation functionality
    $(document).on('click', '#change-responsible-btn', function() {
        const taskId = $('#task-title').data('task-id');

        // Load department users for delegation
        $.ajax({
            url: "{{ route('tasks.department-users', ':id') }}".replace(':id', taskId),
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    const select = $('#new-responsible-select');

                    // Destroy existing Select2 if it exists
                    if (select.hasClass('select2-hidden-accessible')) {
                        select.select2('destroy');
                    }

                    select.empty();
                    select.append('<option value="">Выберите пользователя...</option>');

                    response.users.forEach(user => {
                        const displayName =
                            `${user.name} ${user.surname || ''} ${user.position || ''}`
                            .trim();
                        select.append(`<option value="${user.id}">${displayName}</option>`);
                    });

                    if (!response.users || response.users.length === 0) {
                        $('#delegation-empty-hint').removeClass('d-none');
                        $('#confirm-delegation-btn').prop('disabled', true);
                    } else {
                        $('#delegation-empty-hint').addClass('d-none');
                        $('#confirm-delegation-btn').prop('disabled', false);
                    }

                    // Initialize Select2
                    select.select2({
                        dropdownParent: $('#taskDelegationModal'),
                        placeholder: 'Выберите пользователя...',
                        allowClear: true,
                        width: '100%'
                    });

                    $('#delegation-error').addClass('d-none');
                    $('#taskDelegationModal').modal('show');
                } else {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            },
            error: function(error) {
                console.error('Error loading department users:', error);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Ошибка при загрузке пользователей',
                    showConfirmButton: false,
                    timer: 3000
                });
            }
        });
    });

    // Confirm delegation
    $(document).on('click', '#confirm-delegation-btn', function() {
        const taskId = $('#task-title').data('task-id');
        const newResponsibleId = $('#new-responsible-select').val();

        if (!newResponsibleId) {
            $('#delegation-error').removeClass('d-none').text('Пожалуйста, выберите пользователя');
            return;
        }

        $.ajax({
            url: "{{ route('tasks.delegate', ':id') }}".replace(':id', taskId),
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                new_responsible_id: newResponsibleId
            },
            success: function(response) {
                if (response.success) {
                    $('#taskDelegationModal').modal('hide');

                    // Update the responsible field in the modal
                    $('#task-responsible').text(response.new_responsible);

                    // Refresh the task modal to show updated observers
                    openAndPopulateTaskModal(taskId);

                    // Show success message
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 3000
                    });
                } else {
                    $('#delegation-error').removeClass('d-none').text(response.message);
                }
            },
            error: function(error) {
                console.error('Error delegating task:', error);
                let errorMessage = 'Ошибка при делегировании задачи';
                if (error.responseJSON && error.responseJSON.message) {
                    errorMessage = error.responseJSON.message;
                }
                $('#delegation-error').removeClass('d-none').text(errorMessage);
            }
        });
    });

    // Alias for backward compatibility and clearer intent
    function updateTaskStatusWithCompletion(taskId, status, completionStatus, successCallback, errorCallback) {
        updateTaskStatus(taskId, status, successCallback, errorCallback, completionStatus);
    }

    $(document).on('click', '#task-share-copy-btn', function() {
        const value = $('#task-share-link').val();
        if (!value) return;

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(value);
        } else {
            const input = document.getElementById('task-share-link');
            input.select();
            document.execCommand('copy');
        }

        if (window.Swal) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Ссылка скопирована',
                showConfirmButton: false,
                timer: 1500
            });
        }
    });
</script>
