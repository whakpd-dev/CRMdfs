<script>
    // Refence from Products index page scripts
    $(function() {
        const dataTable = $('#tasksTable').DataTable({
            "language": {
                "paginate": {
                    "previous": "Назад",
                    "next": "Вперед",
                },
                "search": "",
                "infoFiltered": "",
                "emptyTable": "Задачи не найдены",
                "zeroRecords": "Задачи не найдены",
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
            serverSide: true,
            processing: true,
            stateSave: true,
            stateSaveParams: function(settings, data) {

            },
            stateLoadParams: function(settings, data) {

            },
            ajax: {
                url: "{{ route('tasks.list') }}?cycling={{ request()->get('cycling') ? 1 : 0 }}&reviewed={{ request()->get('reviewed') ? 1 : 0 }}",
                data: function(d) {
                    return d;
                }
            }
        });

        dataTable.on('draw.dt', function() {
            $('[data-toggle="tooltip"]').tooltip();
        });



        $('#tasksTable').on('draw.dt', function() {
            $('[data-toggle="tooltip"]').tooltip();
            feather.replace();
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
</script>
