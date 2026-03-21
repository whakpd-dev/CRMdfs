@extends('layouts.app')
@section('title', 'Легенды задач')
@section('content')
    <div class="page-header-with-button">
        <div class="float-left">
            <h4>Легенды задач</h4>
        </div>
        <div class="d-flex align-items-center flex-wrap text-nowrap float-right">
            <button type="button" class="btn btn-primary btn-icon-text mb-2 mb-md-0" id="btn-add-label">
                <i data-feather="plus" class="create-new-plus-icon"></i> Новая легенда
            </button>
        </div>
        <div class="clearfix mb-3"></div>
    </div>

    @include('partials.messages')

    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="labelsTable" class="table dataTable">
                            <thead>
                                <tr>
                                    <th>Цвет</th>
                                    <th>Название</th>
                                    <th>Задач</th>
                                    <th style="width: 100px;"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Create / Edit Modal --}}
    <div class="modal fade" id="labelModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="labelForm">
                    @csrf
                    <input type="hidden" id="label-id" value="">
                    <div class="modal-header">
                        <h5 class="modal-title" id="labelModalTitle">Новая легенда</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="label-name">Название <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="label-name" name="name" maxlength="100" required>
                            <div class="invalid-feedback" id="label-name-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="label-color">Цвет <span class="text-danger">*</span></label>
                            <div class="d-flex align-items-center">
                                <input type="color" class="form-control" id="label-color" name="color" value="#007bff" style="width: 60px; height: 40px; padding: 2px; cursor: pointer;">
                                <input type="text" class="form-control ml-2" id="label-color-hex" value="#007bff" maxlength="7" style="width: 100px;" pattern="^#[0-9a-fA-F]{6}$">
                                <div class="ml-3">
                                    <span class="badge py-2 px-3" id="label-preview" style="background-color: #007bff; color: #fff; font-size: 14px;">Превью</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary" id="btn-save-label">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Delete Modal --}}
    <div class="modal fade" id="deleteLabelModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Удаление легенды</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p>Вы уверены, что хотите удалить легенду <strong id="delete-label-name"></strong>?</p>
                    <p class="text-muted small">Легенда будет убрана со всех задач, где она установлена.</p>
                </div>
                <div class="modal-footer">
                    <input type="hidden" id="delete-label-id">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                    <button type="button" class="btn btn-danger" id="btn-confirm-delete-label">Удалить</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
<script>
$(function() {
    var table = $('#labelsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: '{{ route("task-labels.list") }}', type: 'GET' },
        columns: [
            {
                data: 'color',
                orderable: false,
                searchable: false,
                render: function(data) {
                    return '<span style="display:inline-block;width:28px;height:28px;border-radius:6px;background:' + data + ';"></span>';
                }
            },
            { data: 'name' },
            {
                data: 'tasks_count',
                render: function(data) {
                    return '<span class="badge badge-secondary">' + data + '</span>';
                }
            },
            {
                data: 'id',
                orderable: false,
                searchable: false,
                render: function(data, type, row) {
                    return '<div class="d-flex gap-1">' +
                        '<button class="btn btn-sm btn-outline-primary btn-edit-label" data-id="' + row.id + '" data-name="' + $('<span>').text(row.name).html() + '" data-color="' + row.color + '"><i data-feather="edit-2"></i></button>' +
                        '<button class="btn btn-sm btn-outline-danger btn-delete-label ml-1" data-id="' + row.id + '" data-name="' + $('<span>').text(row.name).html() + '"><i data-feather="trash-2"></i></button>' +
                        '</div>';
                }
            }
        ],
        language: { url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/ru.json' },
        drawCallback: function() { feather.replace(); }
    });

    function updatePreview() {
        var color = $('#label-color').val();
        var name = $('#label-name').val() || 'Превью';
        $('#label-preview').css('background-color', color).text(name);
        $('#label-color-hex').val(color);
    }

    $('#label-color').on('input', updatePreview);
    $('#label-name').on('input', updatePreview);
    $('#label-color-hex').on('change', function() {
        var v = $(this).val();
        if (/^#[0-9a-fA-F]{6}$/.test(v)) {
            $('#label-color').val(v);
            updatePreview();
        }
    });

    $('#btn-add-label').on('click', function() {
        $('#label-id').val('');
        $('#label-name').val('').removeClass('is-invalid');
        $('#label-color').val('#007bff');
        $('#label-color-hex').val('#007bff');
        $('#labelModalTitle').text('Новая легенда');
        updatePreview();
        $('#labelModal').modal('show');
    });

    $(document).on('click', '.btn-edit-label', function() {
        $('#label-id').val($(this).data('id'));
        $('#label-name').val($(this).data('name')).removeClass('is-invalid');
        $('#label-color').val($(this).data('color'));
        $('#label-color-hex').val($(this).data('color'));
        $('#labelModalTitle').text('Редактирование легенды');
        updatePreview();
        $('#labelModal').modal('show');
    });

    $('#labelForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#label-id').val();
        var url = id ? '/task-labels/' + id : '{{ route("task-labels.store") }}';
        var method = id ? 'PUT' : 'POST';

        $('#label-name').removeClass('is-invalid');
        $('#btn-save-label').prop('disabled', true).text('Сохранение...');

        $.ajax({
            url: url,
            type: method,
            data: {
                name: $('#label-name').val().trim(),
                color: $('#label-color').val(),
                _token: '{{ csrf_token() }}'
            },
            success: function(resp) {
                $('#labelModal').modal('hide');
                table.ajax.reload(null, false);
                toastr.success(resp.message);
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors || {};
                    if (errors.name) {
                        $('#label-name').addClass('is-invalid');
                        $('#label-name-error').text(errors.name[0]);
                    }
                } else {
                    toastr.error('Произошла ошибка');
                }
            },
            complete: function() {
                $('#btn-save-label').prop('disabled', false).text('Сохранить');
            }
        });
    });

    $(document).on('click', '.btn-delete-label', function() {
        $('#delete-label-id').val($(this).data('id'));
        $('#delete-label-name').text($(this).data('name'));
        $('#deleteLabelModal').modal('show');
    });

    $('#btn-confirm-delete-label').on('click', function() {
        var id = $('#delete-label-id').val();
        $(this).prop('disabled', true).text('Удаление...');
        $.ajax({
            url: '/task-labels/' + id,
            type: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function(resp) {
                $('#deleteLabelModal').modal('hide');
                table.ajax.reload(null, false);
                toastr.success(resp.message);
            },
            error: function(xhr) {
                toastr.error(xhr.responseJSON ? xhr.responseJSON.message : 'Произошла ошибка');
            },
            complete: function() {
                $('#btn-confirm-delete-label').prop('disabled', false).text('Удалить');
            }
        });
    });
});
</script>
@endpush
