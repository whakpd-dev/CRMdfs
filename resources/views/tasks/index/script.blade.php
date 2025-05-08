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
</script>
