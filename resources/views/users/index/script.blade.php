<script>
    // Refence from Products index page scripts
    $(function() {
        const dataTable = $('#administratorsTable').DataTable({
            "language": {
                "paginate": {
                    "previous": "Назад",
                    "next": "Вперед",
                },
                "search": "",
                "infoFiltered": "",
                "emptyTable": "Пользователи не найдены",
                "zeroRecords": "Пользователи не найдены",
                "searchPlaceholder": "Поиск...",
                "lengthMenu": "Показать _MENU_",
                "infoEmpty": "0 из 0",
                "info": "_START_ - _END_ из _TOTAL_ пользователей",
                "processing": "<div class=\"spinner-border spinner-border-sm text-success\" role=\"status\">" +
                    "<span class=\"sr-only\">Loading...</span>" +
                    "</div>" +
                    "<span class=\"d-block mt-1\">Пожалуйста, подождите...</span>"
            },
            ordering: true,
            order: [
                [4, 'desc']
            ], // Default sort by created_at (column index 5) descending
            columnDefs: [{
                    orderable: true,
                    targets: [0]
                }, // ФИО column - sortable
                // { orderable: false, targets: [1] }, // Логин column - not sortable
                {
                    orderable: false,
                    targets: [1]
                }, // Роль column - not sortable
                {
                    orderable: false,
                    targets: [2]
                }, // Статус column - not sortable
                {
                    orderable: false,
                    targets: [3]
                }, // Telegram column - not sortable
                {
                    orderable: true,
                    targets: [4]
                }, // Дата создания column - sortable
                {
                    orderable: false,
                    targets: [5]
                }, // Индивидуальные настройки column - not sortable
                {
                    orderable: false,
                    targets: [6]
                } // Actions column - not sortable
            ],
            serverSide: true,
            processing: true,
            stateSave: true,
            stateSaveParams: function(settings, data) {
                data.name = $('#name').val();
                data.surname = $('#surname').val();
                data.middle_name = $('#middle_name').val();
                data.department_id = $('#department_filter').val();
                data.subdivision_id = $('#subdivision_filter').val();
                data.position = $('#position_filter').val();
                data.show_fired = $('#show_fired_filter').is(':checked');
            },
            stateLoadParams: function(settings, data) {
                $('#name').val(data.name);
                $('#surname').val(data.surname);
                $('#middle_name').val(data.middle_name);
                if (data.department_id) {
                    $('#department_filter').val(data.department_id).trigger('change.select2');
                }
                if (data.subdivision_id) {
                    $('#subdivision_filter').val(data.subdivision_id).trigger('change.select2');
                }
                if (data.position) {
                    $('#position_filter').val(data.position).trigger('change.select2');
                }
                $('#show_fired_filter').prop('checked', !!data.show_fired);
            },
            ajax: {
                url: "{{ route('users.list') }}",
                data: function(d) {
                    d.name = $('#name').val();
                    d.surname = $('#surname').val();
                    d.middle_name = $('#middle_name').val();
                    d.department_id = $('#department_filter').val();
                    d.subdivision_id = $('#subdivision_filter').val();
                    d.position = $('#position_filter').val();
                    d.show_fired = $('#show_fired_filter').is(':checked');
                    return d;
                }
            }
        });

        dataTable.on('draw.dt', function() {
            $('[data-toggle="tooltip"]').tooltip();
        });



        $('#administratorsTable').on('draw.dt', function() {
            $('[data-toggle="tooltip"]').tooltip();
            feather.replace();
        });

        var timer = null;
        $('#name').on('input', function() {
            if (timer) clearTimeout(timer);
            timer = setTimeout(function() {
                dataTable.ajax.reload();
            }, 300);
        });
        $('#surname').on('input', function() {
            if (timer) clearTimeout(timer);
            timer = setTimeout(function() {
                dataTable.ajax.reload();
            }, 300);
        });

        $('#middle_name').on('input', function() {
            if (timer) clearTimeout(timer);
            timer = setTimeout(function() {
                dataTable.ajax.reload();
            }, 300);
        });

        // Initialize Select2 for filter selects
        $('#department_filter').select2({
            width: '100%',
            allowClear: true,
            placeholder: 'Все доски задач'
        });

        $('#subdivision_filter').select2({
            width: '100%',
            allowClear: true,
            placeholder: 'Все подразделения'
        });

        $('#position_filter').select2({
            width: '100%',
            allowClear: true,
            placeholder: 'Все должности'
        });

        // Add change event listeners for select filters
        $('#department_filter, #subdivision_filter, #position_filter, #show_fired_filter').on('change', function() {
            dataTable.ajax.reload();
        });

    });


    $('#deleteModal').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget)
        var administratorId = button.data('administrator')
        var administratorName = button.data('name')
        var modal = $(this)
        modal.find('.modal-title').text('Уволить пользователя ' + administratorName)
        let url = "{{ route('users.destroy', ':id') }}".replace(":id", administratorId)
        $('#deleteForm').attr('action', url)
    })
</script>
