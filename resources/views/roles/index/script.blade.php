<script>
    $(function() {
        const dataTable = $('#rolesTable').DataTable({
            "language": {
                "paginate": {
                    "previous": "Назад",
                    "next": "Вперед",
                },
                "search": "",
                "infoFiltered": "",
                "emptyTable": "Роли не найдены",
                "zeroRecords": "Роли не найдены",
                "searchPlaceholder": "Поиск...",
                "lengthMenu": "Показать _MENU_",
                "infoEmpty": "0 из 0",
                "info": "_START_ - _END_ из _TOTAL_ ролей",
                "processing": "<div class=\"spinner-border spinner-border-sm text-success\" role=\"status\">" +
                    "<span class=\"sr-only\">Загрузка...</span>" +
                    "</div>" +
                    "<span class=\"d-block mt-1\">Пожалуйста, подождите...</span>"
            },
            ordering: false,
            serverSide: true,
            processing: true,
            stateSave: true,
            stateSaveParams: function(settings, data) {},
            stateLoadParams: function(settings, data) {},
            ajax: {
                url: "{{ route('roles.list') }}",
                data: function(d) {
                    return d;
                }
            }
        });

        dataTable.on('draw.dt', function() {
            $('[data-toggle="tooltip"]').tooltip();
        });



        $('#rolesTable').on('draw.dt', function() {
            $('[data-toggle="tooltip"]').tooltip();
            feather.replace();
        });


    });


    $('#deleteModal').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget)
        var roleId = button.data('role')
        var roleName = button.data('name')
        var modal = $(this)
        modal.find('.modal-title').text('Удалить роль ' + roleName + '?')
        let url = "{{ route('roles.destroy', ':id') }}".replace(":id", roleId)
        $('#deleteForm').attr('action', url)
    })
</script>
