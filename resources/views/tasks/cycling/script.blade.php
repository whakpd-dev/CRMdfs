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
                // Show as a multiline list
                return 'Конкретные даты:\n' + dates.map(d => `• ${d}`).join('\n');
            }
            return '';
        }

        var currentScope = 'my';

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
                },
                dataSrc: function(json) {
                    if (json.success && json.tasks) {
                        console.log(json.tasks);
                        const isAdmin = json.is_admin || false;
                        const currentUserId = json.current_user_id;
                        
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
                                responsible: task.responsible ? task.responsible.name : '',
                                observers: task.observers ? task.observers.map(o => o.name)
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
