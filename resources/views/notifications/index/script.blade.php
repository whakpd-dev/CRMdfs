<script>
    $(function() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const baseUrl = document.querySelector('meta[name="base-url"]').content;

        const table = $('#notificationsTable').DataTable({
            language: {
                paginate: {
                    previous: 'Назад',
                    next: 'Вперед'
                },
                search: '',
                infoFiltered: '',
                emptyTable: 'Уведомления не найдены',
                zeroRecords: 'Уведомления не найдены',
                searchPlaceholder: 'Поиск...',
                lengthMenu: 'Показать _MENU_',
                infoEmpty: '0 из 0',
                info: '_START_ - _END_ из _TOTAL_ уведомлений',
                processing: '<div class="spinner-border spinner-border-sm text-success" role="status">' +
                    '<span class="sr-only">Loading...</span>' +
                    '</div>' +
                    '<span class="d-block mt-1">Пожалуйста, подождите...</span>'
            },
            ordering: false,
            serverSide: true,
            processing: true,
            ajax: {
                url: "{{ route('notifications.list') }}",
                data: function(d) {
                    // Custom filters if needed
                    return d;
                }
            },
            columns: [{
                    data: 'text',
                    name: 'text',
                    orderable: false,
                    searchable: true,
                    render: function(data, type, row, meta) {
                        if (type !== 'display') return data;
                        // Try to extract href from existing anchor in the HTML, else build from task_id
                        let href = null;
                        try {
                            const $tmp = $('<div>').html(data);
                            const $a = $tmp.find('a').first();
                            if ($a.length) {
                                href = $a.attr('href');
                                // Remove inner anchors to avoid nested <a>
                                $tmp.find('a').each(function () { $(this).replaceWith($(this).html()); });
                                data = $tmp.html();
                            }
                        } catch (e) {
                            // no-op
                        }
                        if (!href && row.task_id) {
                            href = `${baseUrl}/tasks?task_id=${row.task_id}`;
                        }
                        return href ? `<a href="${href}" class="d-block text-body text-decoration-none">${data}</a>` : data;
                    }
                },
                {
                    data: 'status',
                    name: 'status',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'date',
                    name: 'date',
                    orderable: false,
                    searchable: false
                }
            ],
            drawCallback: function(settings) {
                feather.replace();
            },
            createdRow: function(row, data, dataIndex) {
                $(row).attr('data-id', data.id);
                $(row).attr('data-task-id', data.task_id);
                if (!data.status || data.status === 'Непрочитано') {
                    $(row).addClass('font-weight-bold');
                }
            }
        });

        // $('#notificationsTable tbody').on('click', 'tr', function () {
        //     const id = $(this).data('id');
        //     const taskId = $(this).data('task-id');
        //     if (!id) return;
        //     $.ajax({
        //         url: `/notifications/${id}/read`,
        //         method: 'POST',
        //         headers: { 'X-CSRF-TOKEN': csrfToken }
        //     }).always(function () {
        //         if (taskId) {
        //             window.location.href = `/tasks?task_id=${taskId}`;
        //         }
        //     });
        // });
    });
</script>
