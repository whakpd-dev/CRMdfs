@extends('layouts.app')
@section('title')
    Dashboard
@endsection

@push('css')
    <link rel="stylesheet" href="{{ customAsset('admin/css/treeview.css') }}">
    <style>
        .line-through {
            text-decoration: line-through;
        }
    </style>
@endpush

@section('content')
    @include('partials.messages')
    <div class="justify-content-between align-items-center flex-wrap">
        <div class="float-left">
            <h4 class="mb-3 mb-md-0 ">Доски задач</h4>
        </div>


        <div class="d-flex align-items-center flex-wrap text-nowrap float-right">
            @inject('accessSettingService', 'App\Services\AccessSettingService')
            @if ($accessSettingService->userHasAccess(auth()->user(), 'edit_departments'))
                <button class="btn btn-primary btn-icon-text mb-2 mb-md-0 add_department_btn" data-department-id="null">
                    <span data-feather="plus" class="create-new-plus-icon"></span>
                    Добавить
                </button>
            @endif
        </div>

        <div class="clearfix mb-3"></div>

        <div class="grid-margin stretch-card">
            <div class="card">
                <div class="card-body row">
                    <ul id="tree1" class="mt-4 tree">
                        {!! $treeview !!}
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <form action="#" method="POST" id="delete-department-form">
        @csrf
        @method('DELETE')
    </form>

    @include('departments.department_modal')
@endsection



@push('js')
    <script src="{{ asset('admin/js/treeview.js') }}"></script>
    <script>
        $('.add_department_btn').on('click', function() {
            let parent = $(this).data('department-id');
            $('#name').val(null).removeClass('is-invalid');
            $('#parent_id').val(parent);
            $('.department-form-input').attr('form', 'department_create_form');
            $('.department-form-input#active').prop('checked', true);
            $('.department-form-input#submit').text("Добавить");
            $('.modal-title').text("Добавить доску задач");

            $('#departments-modal').modal('show');
        });

        $('.edit_department_btn').on('click', function() {
            let departmentId = $(this).data('department-id');
            let name = $(this).data('name');

            let url = "{{ route('departments.update', ':id') }}".replace(":id", departmentId);

            $('#name').val(name).removeClass('is-invalid');
            $('#parent_id').val(null);
            $('.department-form-input').attr('form', 'department_edit_form');
            $('#department_edit_form').attr('action', url);
            $('.department-form-input#submit').text("Изменить");
            $('.modal-title').text("Изменить доску задач" + "#" + departmentId);
            $('#departments-modal').modal('show');
        });

        $('.delete_department_btn').on('click', function() {
            if (confirm('Вы уверены, что хотите удалить эту доску задач?')) {
                let departmentId = $(this).data('department-id');
                let url = "{{ route('departments.destroy', ':id') }}".replace(":id", departmentId);
                $('#delete-department-form').attr('action', url);
                $('#delete-department-form').submit();
            }
        });


        $('.department-submit-btn').on('click', function(e) {
            if (!validate()) {
                e.preventDefault();
            }
        });

        function validate() {
            let name = $('#name');
            let success = true;

            if (name.val() === '') {
                name.addClass('is-invalid');
                success = false;
            } else {
                name.removeClass('is-invalid');
            }
            return success;
        }
    </script>
@endpush
