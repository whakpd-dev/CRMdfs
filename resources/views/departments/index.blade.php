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
    @include('departments.modals.details')
    @include('departments.modals.move')
@endsection



@push('js')
    <script src="{{ asset('admin/js/treeview.js') }}"></script>
    <script>
        // Initialize Feather icons after page load
        $(document).ready(function() {
            feather.replace();
        });
        $('.add_department_btn').on('click', function() {
            let parent = $(this).data('department-id');
            $('#name').val(null).removeClass('is-invalid');
            $('#parent_id').val(parent);
            $('.department-form-input').attr('form', 'department_create_form');
            $('.department-form-input#active').prop('checked', true);
            $('.department-form-input#submit').text("Добавить");
            $('.modal-title').text("Добавить доску задач");

            // Reset custom uploader fields
            $('#custom_uploader_enabled').prop('checked', false);
            $('#custom_uploader_label').val('');
            $('#custom_uploader_label_section').hide();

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

            // Load department data via AJAX to get custom uploader settings
            $.ajax({
                url: `${baseUrl}/departments/${departmentId}`,
                method: 'GET',
                success: function(response) {
                    if (response.success && response.data.department) {
                        const dept = response.data.department;
                        $('#custom_uploader_enabled').prop('checked', dept.custom_uploader_enabled || false);
                        $('#custom_uploader_label').val(dept.custom_uploader_label || '');
                        
                        // Show/hide label section based on enabled state
                        if (dept.custom_uploader_enabled) {
                            $('#custom_uploader_label_section').show();
                        } else {
                            $('#custom_uploader_label_section').hide();
                        }
                    }
                },
                error: function() {
                    // If error, just reset fields
                    $('#custom_uploader_enabled').prop('checked', false);
                    $('#custom_uploader_label').val('');
                    $('#custom_uploader_label_section').hide();
                }
            });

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

        // Move department functionality
        $('.move_department_btn').on('click', function() {
            let departmentId = $(this).data('department-id');
            let departmentName = $(this).data('department-name');

            $('#department-to-move-name').text(departmentName);
            $('#move-department-form').attr('action', "{{ route('departments.move', ':id') }}".replace(':id',
                departmentId));

            // Reset form
            $('#new-parent-select').val('').trigger('change');
            $('#set-as-root').prop('checked', false);

            // Load departments for dropdown
            loadDepartmentsForDropdown(departmentId);

            $('#move-department-modal').modal('show');
        });

        // Initialize Select2 for department dropdown
        function initializeDepartmentSelect2() {
            $('#new-parent-select').select2({
                placeholder: '-- Выберите отдел --',
                allowClear: true,
                dropdownParent: $('#move-department-modal')
            });
        }

        // Load departments for dropdown (excluding the department being moved and its descendants)
        function loadDepartmentsForDropdown(excludeDepartmentId) {
            $.ajax({
                url: "{{ route('departments.dropdown.data') }}",
                type: 'GET',
                success: function(data) {
                    let select = $('#new-parent-select');
                    select.empty();
                    select.append('<option value="">-- Выберите отдел --</option>');

                    // Filter out the department being moved and its descendants
                    let filteredData = data.filter(function(item) {
                        return item.id != excludeDepartmentId;
                    });

                    filteredData.forEach(function(item) {
                        select.append('<option value="' + item.id + '">' + item.text + '</option>');
                    });

                    select.trigger('change');
                },
                error: function() {
                    alert('Ошибка при загрузке списка отделов');
                }
            });
        }

        // Mutual exclusivity between dropdown and checkbox
        $('#new-parent-select').on('change', function() {
            if ($(this).val()) {
                $('#set-as-root').prop('checked', false).prop('disabled', true);
            } else {
                $('#set-as-root').prop('disabled', false);
            }
        });

        $('#set-as-root').on('change', function() {
            if ($(this).is(':checked')) {
                $('#new-parent-select').val('').trigger('change').prop('disabled', true);
            } else {
                $('#new-parent-select').prop('disabled', false);
            }
        });

        // Handle move form submission
        $('#move-department-form').on('submit', function(e) {
            e.preventDefault();

            let formData = $(this).serialize();
            let actionUrl = $(this).attr('action');

            $.ajax({
                url: actionUrl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        $('#move-department-modal').modal('hide');
                        location.reload(); // Reload to show updated tree structure
                    } else {
                        alert(response.message || 'Произошла ошибка при перемещении отдела');
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'Произошла ошибка при перемещении отдела';
                    if (xhr.responseJSON && xhr.responseJSON.error) {
                        errorMessage = xhr.responseJSON.error;
                    }
                    alert(errorMessage);
                }
            });
        });

        // Initialize Select2 when document is ready
        $(document).ready(function() {
            initializeDepartmentSelect2();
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

        // Department details modal functionality
        const baseUrl = document.querySelector('meta[name="base-url"]').content;

        $('.view_department_btn').on('click', function() {
            let departmentId = $(this).data('department-id');
            openDepartmentDetailsModal(departmentId);
        });

        function openDepartmentDetailsModal(departmentId) {
            $('#departmentDetailsModal').modal('show');
            $('#departmentDetailsLoading').show();
            $('#departmentDetailsContent').hide();
            $('#departmentDetailsError').hide();

            // Fetch department details
            $.ajax({
                url: `${baseUrl}/departments/${departmentId}`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        displayDepartmentDetails(response.data);
                    } else {
                        showDepartmentDetailsError(response.message || 'Ошибка при загрузке данных');
                    }
                },
                error: function(xhr) {
                    const message = xhr.responseJSON?.message || 'Ошибка при загрузке данных';
                    showDepartmentDetailsError(message);
                },
                complete: function() {
                    $('#departmentDetailsLoading').hide();
                }
            });
        }

        function displayDepartmentDetails(data) {
            const department = data.department;
            const users = data.users;
            const totalCount = data.total_count;

            // Update modal title and basic info
            $('#departmentDetailsModalLabel').text(`${department.name} - Детали`);
            $('#departmentNameDisplay').text(department.name);
            $('#departmentTypeDisplay').text(department.root ? 'Корневая доска' : 'Дочерняя доска');

            // Update users list
            if (users && users.length > 0) {
                let usersHtml =
                    '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Сотрудник</th><th>Телефон</th></tr></thead><tbody>';
                users.forEach(user => {
                    const fullName = `${user.name} ${user.surname || ''} ${user.position || ''}`;
                    const phone = user.phone || 'Не указан';
                    usersHtml += `
                        <tr>
                            <td>${fullName}</td>
                            <td>${phone}</td>
                        </tr>
                    `;
                });
                usersHtml += '</tbody></table></div>';
                $('#departmentUsersList').html(usersHtml);
            } else {
                $('#departmentUsersList').html('<p class="text-muted">Нет сотрудников</p>');
            }

            // Update total count
            $('#departmentTotalUsersCount').text(totalCount);

            // Show content
            $('#departmentDetailsContent').show();
            $('#departmentDetailsError').hide();

            // Replace feather icons
            feather.replace();
        }

        function showDepartmentDetailsError(message) {
            $('#departmentErrorMessage').text(message);
            $('#departmentDetailsError').show();
            $('#departmentDetailsContent').hide();
        }

        // Toggle custom uploader label section visibility
        $('#custom_uploader_enabled').on('change', function() {
            if ($(this).is(':checked')) {
                $('#custom_uploader_label_section').slideDown();
            } else {
                $('#custom_uploader_label_section').slideUp();
            }
        });
    </script>
@endpush
