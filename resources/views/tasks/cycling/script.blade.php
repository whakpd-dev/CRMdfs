<script>
    $(function() {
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
                dataSrc: function(json) {
                    if (json.success && json.tasks) {
                        console.log(json.tasks);
                        return json.tasks.map(function(task) {
                            const priority = {
                                'low': '<span class="badge badge-light">Низкий</span>',
                                'medium': '<span class="badge badge-warning">Средний</span>',
                                'high': '<span class="badge badge-danger">Высокий</span>'
                            };

                            return {
                                title: task.title,
                                cycle: task.schedule ? task.schedule.cycle : '',
                                responsible: task.responsible ? task.responsible.name : '',
                                executor: task.executor ? task.executor.name : '',
                                priority: priority[task.priority] || '',
                                created_at: new Date(task.created_at).toLocaleDateString(
                                    'ru-RU'),
                                actions: `
                                    <div class="d-flex">
                                        <button type="button" class="btn btn-danger btn-sm mr-2" 
                                            data-toggle="modal" 
                                            data-target="#deleteModal" 
                                            data-schedule-id="${task.schedule ? task.schedule.id : ''}" 
                                            data-task-name="${task.title}">
                                            <i data-feather="trash" class="icon-sm"></i>
                                        </button>
                                    </div>
                                `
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
                    data: 'cycle'
                },
                {
                    data: 'responsible'
                },
                {
                    data: 'executor'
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
