<script>
    $(function() {
        function buildScheduleSummary(schedule) {
            if (!schedule) return '';
            const mode = schedule.mode;
            if (mode === 'every_n_days') {
                let s = `Каждые ${schedule.cycle ?? ''} дн.`;
                if (schedule.time) s += `, в ${schedule.time}`;
                return s;
            }
            if (mode === 'on_month_days') {
                const days = Array.isArray(schedule.month_days) ? schedule.month_days.join(', ') : '';
                let s = `Дни месяца: ${days}`;
                if (schedule.time) s += `, в ${schedule.time}`;
                return s;
            }
            if (mode === 'on_specific_dates') {
                const dates = (schedule.schedule_dates || []).map(function(row) {
                    return row.run_at_omsk;
                }).filter(Boolean);
                if (!dates.length) return 'Конкретные даты: —';
                return 'Конкретные даты:\n' + dates.map(d => `• ${d}`).join('\n');
            }
            if (mode === 'from_1c_schedule') {
                let s = 'По графику 1С';
                if (schedule.time) s += `, в ${schedule.time}`;
                return s;
            }
            return '';
        }

        var currentScope = 'my';

        // Load users for the responsible filter
        $.ajax({
            url: "{{ route('users.list') }}",
            data: { length: 1000, start: 0 },
            success: function(response) {
                if (response.data) {
                    // response.data is array of arrays from parseUsers
                    // We need to use a simpler endpoint or extract IDs from the DOM
                }
            }
        });

        // Initialize filter selects
        $('#cycling-filter-responsible, #cycling-filter-priority, #cycling-filter-mode').select2({
            allowClear: true,
            width: '100%'
        });

        $('#cycling-filter-responsible, #cycling-filter-priority, #cycling-filter-mode').on('change', function() {
            dataTable.ajax.reload();
        });

        $('#cycling-filters-reset').on('click', function() {
            $('#cycling-filter-responsible').val('').trigger('change');
            $('#cycling-filter-priority').val('').trigger('change');
            $('#cycling-filter-mode').val('').trigger('change');
        });

        const dataTable = $('#cyclingTasksTable').DataTable({
            "language": {
                "paginate": {
                    "previous": "Назад",
                    "next": "Вперед",
                },
                "search": "",
                "infoFiltered": "",
                "emptyTable": "Циклические задачи не найдены",
                "zeroRecords": "Циклические задачи не найдены",
                "searchPlaceholder": "Поиск...",
                "lengthMenu": "Показать _MENU_",
                "infoEmpty": "0 из 0",
                "info": "_START_ - _END_ из _TOTAL_ задач",
                "processing": "<div class=\"spinner-border spinner-border-sm text-success\" role=\"status\">" +
                    "<span class=\"sr-only\">Loading...</span>" +
                    "</div>" +
                    "<span class=\"d-block mt-1\">Пожалуйста, подождите...</span>"
            },
            ordering: false,
            processing: true,
            ajax: {
                url: "{{ route('tasks.get-cycling-tasks') }}",
                data: function(d) {
                    d.scope = currentScope;
                    d.responsible_id = $('#cycling-filter-responsible').val() || '';
                    d.priority = $('#cycling-filter-priority').val() || '';
                    d.mode = $('#cycling-filter-mode').val() || '';
                },
                dataSrc: function(json) {
                    if (json.success && json.tasks) {
                        const isAdmin = json.is_admin || false;
                        const currentUserId = json.current_user_id;

                        // Populate responsible filter dropdown from loaded data
                        var currentVal = $('#cycling-filter-responsible').val();
                        var seen = {};
                        var options = '<option value="">Все ответственные</option>';
                        json.tasks.forEach(function(t) {
                            if (t.responsible && !seen[t.responsible.id]) {
                                seen[t.responsible.id] = true;
                                var label = t.responsible.name + ' ' + (t.responsible.surname || '');
                                options += '<option value="' + t.responsible.id + '">' + label.trim() + '</option>';
                            }
                        });
                        $('#cycling-filter-responsible').html(options).val(currentVal).trigger('change.select2');

                        return json.tasks.map(function(task) {
                            const priority = {
                                'low': '<span class="badge badge-light">Низкий</span>',
                                'medium': '<span class="badge badge-warning">Средний</span>',
                                'high': '<span class="badge badge-danger">Высокий</span>'
                            };

                            const scheduleSummary = buildScheduleSummary(task.schedule);

                            const editUrl = "{{ route('tasks.edit', ':id') }}".replace(
                                ':id', task.id);

                            // Check if user can edit/delete (admin or task creator)
                            const canManage = isAdmin || task.user_id === currentUserId;

                            const copyUrl = "{{ route('tasks.create') }}?copy_from=" + task.id;

                            let actionsHtml = `
                                <div class="d-flex">
                                    <a href="${editUrl}"
                                        class="btn btn-outline-secondary btn-sm mr-2"
                                        title="Просмотр настроек">
                                        <i data-feather="eye" class="icon-sm"></i>
                                    </a>
                                    <a href="${copyUrl}"
                                        class="btn btn-info btn-sm mr-2"
                                        title="Копировать">
                                        <i data-feather="copy" class="icon-sm"></i>
                                    </a>`;
                            if (canManage) {
                                actionsHtml += `
                                        <a href="${editUrl}"
                                            class="btn btn-primary btn-sm mr-2" 
                                            title="Редактировать">
                                            <i data-feather="edit" class="icon-sm"></i>
                                        </a>
                                        <button type="button" class="btn btn-danger btn-sm mr-2" 
                                            data-toggle="modal" 
                                            data-target="#deleteModal" 
                                            data-schedule-id="${task.schedule ? task.schedule.id : ''}" 
                                            data-task-name="${task.title}">
                                            <i data-feather="trash" class="icon-sm"></i>
                                        </button>`;
                            }
                            actionsHtml += `</div>`;

                            return {
                                title: `<a href="/tasks/cycling/${task.id}/detail">${task.title}</a>`,
                                schedule_summary: scheduleSummary,
                                responsible: task.responsible ? task.responsible.name + ' ' + (task.responsible.surname || '') : '',
                                observers: task.observers ? task.observers.map(o => o.name + ' ' + (o.surname || ''))
                                    .join(', ') : '',
                                priority: priority[task.priority] || '',
                                created_at: new Date(task.created_at).toLocaleDateString(
                                    'ru-RU'),
                                actions: actionsHtml
                            };
                        });
                    }
                    return [];
                }
            },
            columns: [{
                    data: 'title'
                },
                {
                    data: 'schedule_summary',
                    render: function(data, type, row) {
                        if (type === 'display') {
                            // Replace newlines with <br> for multiline specific dates
                            return String(data || '').replace(/\n/g, '<br>');
                        }
                        return data;
                    }
                },
                {
                    data: 'responsible'
                },
                {
                    data: 'observers'
                },
                {
                    data: 'priority'
                },
                {
                    data: 'created_at'
                },
                {
                    data: 'actions'
                }
            ]
        });

        dataTable.on('draw.dt', function() {
            feather.replace();
            $('[data-toggle="tooltip"]').tooltip();
        });

        $('#cycling-scope-tabs').on('click', 'button', function() {
            $('#cycling-scope-tabs button').removeClass('active');
            $(this).addClass('active');
            currentScope = $(this).data('scope');
            dataTable.ajax.reload();
        });
    });

    $('#deleteModal').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var scheduleId = button.data('schedule-id');
        var taskName = button.data('task-name');
        var modal = $(this);
        modal.find('.modal-title').text('Удалить циклическую задачу: ' + taskName);
        let url = "{{ route('tasks.schedule.delete', ':id') }}".replace(":id", scheduleId);
        $('#deleteForm').attr('action', url);
    });
</script>
