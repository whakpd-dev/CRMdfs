@extends('layouts.app')
@section('title', 'Должности')
@section('content')
    <div class="page-header-with-button">
        <div class="float-left">
            <h4>Управление должностями</h4>
        </div>
        <div class="d-flex align-items-center flex-wrap text-nowrap float-right">
            <button type="button" class="btn btn-primary btn-icon-text mb-2 mb-md-0" id="btn-add-position">
                <i data-feather="plus" class="create-new-plus-icon"></i> Новая должность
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
                        <table id="positionsTable" class="table dataTable">
                            <thead>
                                <tr>
                                    <th>Название</th>
                                    <th>Сотрудников</th>
                                    <th>Дата создания</th>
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
    <div class="modal fade" id="positionModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="positionForm">
                    @csrf
                    <input type="hidden" id="position-id" value="">
                    <div class="modal-header">
                        <h5 class="modal-title" id="positionModalTitle">Новая должность</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="position-name">Название <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="position-name" name="name" maxlength="150" required>
                            <div class="invalid-feedback" id="position-name-error"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary" id="btn-save-position">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Delete Modal --}}
    <div class="modal fade" id="deletePositionModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Удаление должности</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p>Вы уверены, что хотите удалить должность <strong id="delete-position-name"></strong>?</p>
                </div>
                <div class="modal-footer">
                    <input type="hidden" id="delete-position-id">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                    <button type="button" class="btn btn-danger" id="btn-confirm-delete">Удалить</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('css')
<style>
    /* Mobile styles for positions table */
    @media (max-width: 767px) {
        #positionsTable thead {
            display: none;
        }

        #positionsTable_wrapper .table-responsive {
            overflow-x: hidden;
            padding: 0 4px;
        }

        #positionsTable {
            width: 100% !important;
            border: none;
            background: transparent;
        }

        #positionsTable tbody {
            display: block;
            width: 100%;
        }

        #positionsTable tbody tr {
            display: block;
            padding: 14px 16px;
            margin-bottom: 12px;
            border: none;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
            position: relative;
            width: 100% !important;
            max-width: 100%;
            box-sizing: border-box;
        }

        #positionsTable tbody td {
            display: block;
            border: none;
            padding: 0;
            font-size: 0.9rem;
            white-space: normal;
            word-break: break-word;
            width: 100%;
        }

        /* Column 0: Название должности */
        #positionsTable tbody td:nth-child(1) {
            font-weight: 600;
            font-size: 1rem;
            color: #1a1a1a;
            margin-bottom: 8px;
            padding-right: 100px;
            line-height: 1.3;
        }

        /* Column 1: Количество сотрудников - badge inline */
        #positionsTable tbody td:nth-child(2) {
            display: inline-block;
            width: auto;
            margin-bottom: 8px;
            margin-right: 10px;
        }

        #positionsTable tbody td:nth-child(2) .badge {
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 6px;
        }

        /* Column 2: Дата создания - inline */
        #positionsTable tbody td:nth-child(3) {
            display: inline-block;
            width: auto;
            color: #888;
            font-size: 0.8rem;
            margin-bottom: 10px;
        }

        /* Column 3: Кнопки действий - absolute top right */
        #positionsTable tbody td:nth-child(4) {
            position: absolute;
            top: 10px;
            right: 8px;
            width: auto;
        }

        #positionsTable tbody td:nth-child(4) .btn {
            width: 32px;
            height: 32px;
            padding: 0;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        #positionsTable tbody td:nth-child(4) .btn i {
            width: 16px;
            height: 16px;
        }

        /* Pagination */
        #positionsTable_wrapper .dataTables_paginate {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: 16px;
        }

        #positionsTable_wrapper .dataTables_paginate .paginate_button {
            padding: 8px 12px;
            border-radius: 8px;
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }

        #positionsTable_wrapper .dataTables_info {
            text-align: center;
            font-size: 0.8rem;
            margin-top: 8px;
        }

        /* Table border removed */
        #positionsTable tbody td {
            border-top: none;
        }
    }
</style>
@endpush

@push('js')
<script>
$(function() {
    var table = $('#positionsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("positions.list") }}',
            type: 'GET'
        },
        columns: [
            { data: 'name' },
            {
                data: 'users_count',
                render: function(data) {
                    return '<span class="badge badge-secondary">' + data + '</span>';
                }
            },
            { data: 'created_at' },
            {
                data: 'id',
                orderable: false,
                searchable: false,
                render: function(data, type, row) {
                    return '<div class="d-flex gap-1">' +
                        '<button class="btn btn-sm btn-outline-primary btn-edit" data-id="' + row.id + '" data-name="' + $('<span>').text(row.name).html() + '"><i data-feather="edit-2"></i></button>' +
                        '<button class="btn btn-sm btn-outline-danger btn-delete ml-1" data-id="' + row.id + '" data-name="' + $('<span>').text(row.name).html() + '"><i data-feather="trash-2"></i></button>' +
                        '</div>';
                }
            }
        ],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/ru.json'
        },
        drawCallback: function() {
            feather.replace();
        }
    });

    // Open create modal
    $('#btn-add-position').on('click', function() {
        $('#position-id').val('');
        $('#position-name').val('').removeClass('is-invalid');
        $('#positionModalTitle').text('Новая должность');
        $('#positionModal').modal('show');
    });

    // Open edit modal
    $(document).on('click', '.btn-edit', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        $('#position-id').val(id);
        $('#position-name').val(name).removeClass('is-invalid');
        $('#positionModalTitle').text('Редактирование должности');
        $('#positionModal').modal('show');
    });

    // Submit form
    $('#positionForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#position-id').val();
        var name = $('#position-name').val().trim();
        var url = id
            ? '/positions/' + id
            : '{{ route("positions.store") }}';
        var method = id ? 'PUT' : 'POST';

        $('#position-name').removeClass('is-invalid');
        $('#btn-save-position').prop('disabled', true).text('Сохранение...');

        $.ajax({
            url: url,
            type: method,
            data: { name: name, _token: '{{ csrf_token() }}' },
            success: function(resp) {
                $('#positionModal').modal('hide');
                table.ajax.reload(null, false);
                toastr.success(resp.message);
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors || {};
                    if (errors.name) {
                        $('#position-name').addClass('is-invalid');
                        $('#position-name-error').text(errors.name[0]);
                    }
                    if (xhr.responseJSON.message && !errors.name) {
                        toastr.error(xhr.responseJSON.message);
                    }
                } else {
                    toastr.error('Произошла ошибка');
                }
            },
            complete: function() {
                $('#btn-save-position').prop('disabled', false).text('Сохранить');
            }
        });
    });

    // Open delete modal
    $(document).on('click', '.btn-delete', function() {
        $('#delete-position-id').val($(this).data('id'));
        $('#delete-position-name').text($(this).data('name'));
        $('#deletePositionModal').modal('show');
    });

    // Confirm delete
    $('#btn-confirm-delete').on('click', function() {
        var id = $('#delete-position-id').val();
        $(this).prop('disabled', true).text('Удаление...');
        $.ajax({
            url: '/positions/' + id,
            type: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function(resp) {
                $('#deletePositionModal').modal('hide');
                table.ajax.reload(null, false);
                toastr.success(resp.message);
            },
            error: function(xhr) {
                var msg = xhr.responseJSON ? xhr.responseJSON.message : 'Произошла ошибка';
                toastr.error(msg);
            },
            complete: function() {
                $('#btn-confirm-delete').prop('disabled', false).text('Удалить');
            }
        });
    });
});
</script>
@endpush
