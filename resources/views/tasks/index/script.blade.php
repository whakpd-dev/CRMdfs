<script>
    $(function() {
        // Initialize tooltips
        $('[data-toggle="tooltip"]').tooltip();

        // Initialize Feather icons
        feather.replace();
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
        $('body').on('click', '.status-circle-clickable', function() {
            Swal.fire({
                title: 'Вы уверены?',
                text: 'Вы хотите отметить эту задачу как выполненную?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Да',
                cancelButtonText: 'Нет'
            }).then((result) => {
                if (result.value) {
                    $.ajax({
                        url: '{{ route('tasks.update-status') }}',
                        method: 'POST',
                        data: {
                            status: 'completed',
                            task_id: $(this).closest('.task-card').data('id')
                        },
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            Swal.fire('Успешно!',
                                'Задача отмечена как выполненная.',
                                'success');
                            location
                                .reload(); // Reloads the page; can be adjusted for dynamic updates
                        },
                        error: function(error) {
                            Swal.fire('Ошибка!',
                                'Не удалось обновить статус задачи.',
                                'error');
                        }
                    });
                }
            });
        });
    })
</script>
