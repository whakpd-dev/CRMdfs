<script>
    $(function() {
        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function buildAssignmentCell(task) {
            const sched = task.schedule;
            if (sched && sched.mode === 'from_1c_schedule') {
                const sub = task.responsible_subdivision;
                const subName = sub && sub.name
                    ? sub.name
                    : (task.responsible_subdivision_id
                        ? ('подразделение #' + task.responsible_subdivision_id)
                        : 'все подразделения (фильтр не задан)');
                const pos = task.responsible_position;
                let html = '<div class="cycling-1c-rule border-left border-success pl-2 mb-2" style="border-width:3px!important">';
                html += '<div class="mb-1"><span class="badge badge-success">Правило 1С</span></div>';
                if (pos) {
                    html += '<div class="small font-weight-bold text-body">Должность в смене: ' + escapeHtml(pos) + '</div>';
                    html += '<div class="small text-muted">Филиал по <u>строке графика</u> 1С: ' + escapeHtml(subName) + '</div>';
                } else {
                    html += '<div class="small text-body">Смены в подразделении: <strong>' + escapeHtml(subName) + '</strong></div>';
                    html += '<div class="small text-muted">Без фильтра по должности — исполнители берутся из графика.</div>';
                }
                html += '</div>';

                var users = [];
                if (task.responsibles && task.responsibles.length) {
                    users = task.responsibles;
                } else if (task.responsible) {
                    users = [task.responsible];
                }

                var shifts = task.shift_today || {};
                html += '<div class="small border-top pt-2 mt-1">';
                html += '<div class="mb-1"><strong class="text-secondary">Ответственные в шаблоне:</strong></div>';
                if (users.length) {
                    users.forEach(function(u) {
                        var uid = u.id;
                        var name = escapeHtml((u.name + ' ' + (u.surname || '')).trim());
                        var info = shifts[uid];
                        if (info && info.working) {
                            html += '<div class="d-flex align-items-center mb-1">';
                            html += '<span class="text-success mr-1" title="Есть смена сегодня">&#9679;</span> ';
                            html += '<span>' + name + '</span>';
                            html += '<span class="badge badge-soft-success ml-1" style="font-size:0.7rem">смена</span>';
                            html += '</div>';
                        } else {
                            html += '<div class="d-flex align-items-center mb-1">';
                            html += '<span class="text-muted mr-1" title="Нет смены сегодня">&#9675;</span> ';
                            html += '<span class="text-muted">' + name + '</span>';
                            html += '</div>';
                        }
                    });
                } else {
                    html += '<div class="text-muted">—</div>';
                }
                html += '<div class="mt-1" style="font-size:0.75rem;line-height:1.3;color:#999">';
                html += '&#9679; — есть рабочая смена сегодня, &#9675; — нет смены. ';
                html += 'Задача создаётся только при наличии смены.</div>';
                html += '</div>';
                return html;
            }
            if (task.responsible) {
                return escapeHtml((task.responsible.name + ' ' + (task.responsible.surname || '')).trim());
            }
            return '<span class="text-muted">—</span>';
        }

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
        $('#cycling-filter-responsible, #cycling-filter-creator, #cycling-filter-priority, #cycling-filter-mode, #cycling-filter-period, #cycling-filter-subdivision').select2({
            allowClear: true,
            width: '100%'
        });

        $('#cycling-filter-responsible, #cycling-filter-creator, #cycling-filter-priority, #cycling-filter-mode, #cycling-filter-period, #cycling-filter-subdivision').on('change', function() {
            dataTable.ajax.reload();
        });

        $('#cycling-filters-reset').on('click', function() {
            $('#cycling-filter-responsible').val('').trigger('change');
            $('#cycling-filter-creator').val('').trigger('change');
            $('#cycling-filter-priority').val('').trigger('change');
            $('#cycling-filter-mode').val('').trigger('change');
            $('#cycling-filter-period').val('').trigger('change');
            $('#cycling-filter-subdivision').val('').trigger('change');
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
                    d.creator_id = $('#cycling-filter-creator').val() || '';
                    d.priority = $('#cycling-filter-priority').val() || '';
                    d.mode = $('#cycling-filter-mode').val() || '';
                    d.period = $('#cycling-filter-period').val() || '';
                    d.subdivision_id = $('#cycling-filter-subdivision').val() || '';
                },
                dataSrc: function(json) {
                    if (json.success && json.tasks) {
                        const isAdmin = json.is_admin || false;
                        const currentUserId = json.current_user_id;

                        // Populate responsible filter dropdown from loaded data
                        var currentResponsible = $('#cycling-filter-responsible').val();
                        var seenResp = {};
                        var respOptions = '<option value="">Все ответственные</option>';
                        json.tasks.forEach(function(t) {
                            var addOpt = function(u) {
                                if (u && u.id && !seenResp[u.id]) {
                                    seenResp[u.id] = true;
                                    var rlabel = (u.name + ' ' + (u.surname || '')).trim();
                                    respOptions += '<option value="' + u.id + '">' + rlabel + '</option>';
                                }
                            };
                            if (t.responsibles && t.responsibles.length) {
                                t.responsibles.forEach(addOpt);
                            } else {
                                addOpt(t.responsible);
                            }
                        });
                        $('#cycling-filter-responsible').html(respOptions).val(currentResponsible).trigger('change.select2');

                        var currentCreator = $('#cycling-filter-creator').val();
                        var seenCreator = {};
                        var creatorOptions = '<option value="">Все постановщики</option>';
                        json.tasks.forEach(function(t) {
                            if (t.user && !seenCreator[t.user.id]) {
                                seenCreator[t.user.id] = true;
                                var clabel = t.user.name + ' ' + (t.user.surname || '');
                                creatorOptions += '<option value="' + t.user.id + '">' + clabel.trim() + '</option>';
                            }
                        });
                        $('#cycling-filter-creator').html(creatorOptions).val(currentCreator).trigger('change.select2');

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
                                responsible: buildAssignmentCell(task),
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
                    data: 'responsible',
                    render: function(data, type) {
                        if (type === 'display') {
                            return data;
                        }
                        if (type === 'filter' || type === 'sort') {
                            return $('<div>').html(data).text();
                        }
                        return data;
                    }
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
