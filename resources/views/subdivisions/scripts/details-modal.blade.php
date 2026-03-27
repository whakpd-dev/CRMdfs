{{-- Общая логика модалки деталей подразделения: список и схема --}}
<script>
(function($) {
    var baseUrl = document.querySelector('meta[name="base-url"]').content;
    var currentSubdivisionId = null;

    function showDetailsError(message) {
        $('#errorMessage').text(message);
        $('#detailsError').show();
        $('#detailsContent').hide();
    }

    function showRootNodeDetails() {
        $('#subdivisionLevelDisplay').text('Корневой (1)');
        $('#headUserInfo').html('<p class="text-muted">Не применимо для корневого узла</p>');
        $('#usersList').html('<p class="text-muted">Пользователи назначаются дочерним подразделениям</p>');
        $('#totalUsersCount').text('0');
        $('#assignHeadBlock').hide();

        $('#detailsLoading').hide();
        $('#detailsContent').show();
        $('#detailsError').hide();
        $('#subdivisionDetailsModal').modal('show');
    }

    function displaySubdivisionDetails(data) {
        var subdivision = data.subdivision;
        var headUser = data.head_user;
        var users = data.users;
        var totalCount = data.total_count;
        currentSubdivisionId = subdivision.id;

        $('#subdivisionDetailsModalLabel').text(subdivision.name + ' - Детали');
        $('#subdivisionNameDisplay').text(subdivision.name);
        $('#subdivisionLevelDisplay').text('Уровень ' + subdivision.level);

        if (headUser) {
            var headUserRole = headUser.roles && headUser.roles.length > 0 ?
                headUser.roles.map(function(role) { return role.name; }).join(', ') :
                'Руководитель отдела';
            $('#headUserInfo').html(
                '<div class="d-flex align-items-center">' +
                '<div class="mr-3"><i data-feather="user" class="text-primary"></i></div>' +
                '<div>' +
                '<p class="mb-1"><strong>' + headUser.name +
                (headUser.surname ? ' ' + headUser.surname : '') +
                (headUser.position ? ' ' + headUser.position : '') + '</strong></p>' +
                '<p class="mb-0 text-muted">' + (headUser.phone || 'Телефон не указан') + '</p>' +
                '<small class="text-primary">' + headUserRole + '</small>' +
                '</div></div>'
            );
        } else {
            $('#headUserInfo').html('<p class="text-muted">Руководитель не назначен</p>');
        }

        @if(auth()->user()->hasAnyRole(['Super-Admin', 'Администратор']))
        var selectHtml = '<option value="">-- выбрать руководителя --</option>';
        if (users && users.length > 0) {
            users.forEach(function(u) {
                selectHtml += '<option value="' + u.id + '">' + u.name + (u.surname ? ' ' + u.surname : '') + '</option>';
            });
        }
        $('#assignHeadSelect').html(selectHtml);
        $('#assignHeadBlock').show();
        @else
        $('#assignHeadBlock').hide();
        @endif

        if (users && users.length > 0) {
            var usersHtml =
                '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Имя</th><th>Телефон</th><th>Роль</th><th class="text-center">Действия</th></tr></thead><tbody>';
            users.forEach(function(user) {
                var displayName = user.name + (user.surname ? ' ' + user.surname : '') + (user.position ? ' (' + user.position + ')' : '');
                var actions = '<a href="' + baseUrl + '/users/' + user.id + '/edit" class="btn btn-xs btn-outline-primary mr-1" title="Редактировать"><i data-feather="edit-2" class="icon-xs"></i></a>';
                @if(auth()->user()->hasAnyRole(['Super-Admin', 'Администратор']))
                actions += '<button class="btn btn-xs btn-outline-danger fire-user-btn" data-user-id="' + user.id + '" data-user-name="' +
                    user.name + (user.surname ? ' ' + user.surname : '') + '" title="Уволить"><i data-feather="user-x" class="icon-xs"></i></button>';
                @endif
                usersHtml += '<tr><td>' + displayName + '</td><td>' + (user.phone || 'Не указан') + '</td>' +
                    '<td><span class="badge bg-secondary text-white">' + user.role + '</span></td>' +
                    '<td class="text-center">' + actions + '</td></tr>';
            });
            usersHtml += '</tbody></table></div>';
            $('#usersList').html(usersHtml);
        } else {
            $('#usersList').html('<p class="text-muted">Нет сотрудников</p>');
        }

        $('#totalUsersCount').text(totalCount);
        $('#editSubdivisionBtn').data('subdivision', subdivision);
        $('#deleteSubdivisionBtn').data('subdivision', subdivision);
        $('#detailsContent').show();
        $('#detailsError').hide();
        if (typeof feather !== 'undefined') feather.replace();
    }

    function openDetailsModal(subdivisionId) {
        if (!subdivisionId) {
            showRootNodeDetails();
            return;
        }

        $('#subdivisionDetailsModal').modal('show');
        $('#detailsLoading').show();
        $('#detailsContent').hide();
        $('#detailsError').hide();

        $.ajax({
            url: baseUrl + '/subdivisions/' + subdivisionId,
            method: 'GET',
            success: function(response) {
                if (response.success) {
                    displaySubdivisionDetails(response.data);
                } else {
                    showDetailsError(response.message || 'Ошибка при загрузке данных');
                }
            },
            error: function(xhr) {
                var message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Ошибка при загрузке данных';
                showDetailsError(message);
            },
            complete: function() {
                $('#detailsLoading').hide();
            }
        });
    }

    window.openDetailsModal = openDetailsModal;
    window.displaySubdivisionDetails = displaySubdivisionDetails;
    window.showDetailsError = showDetailsError;

    @if(auth()->user()->hasAnyRole(['Super-Admin', 'Администратор']))
    $(document).on('click', '#assignHeadBtn', function() {
        var userId = $('#assignHeadSelect').val();
        if (!userId || !currentSubdivisionId) return;
        var btn = $(this);
        btn.prop('disabled', true);
        $.ajax({
            url: baseUrl + '/subdivisions/' + currentSubdivisionId + '/assign-head',
            method: 'POST',
            data: { user_id: userId },
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(resp) {
                if (resp.success) {
                    Swal.fire({ icon: 'success', title: 'Успех', text: resp.message, timer: 2000, showConfirmButton: false });
                    openDetailsModal(currentSubdivisionId);
                } else {
                    Swal.fire({ icon: 'error', title: 'Ошибка', text: resp.message });
                }
            },
            error: function(xhr) {
                Swal.fire({ icon: 'error', title: 'Ошибка', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Ошибка сервера' });
            },
            complete: function() { btn.prop('disabled', false); }
        });
    });

    $(document).on('click', '.fire-user-btn', function() {
        var userId = $(this).data('user-id');
        var userName = $(this).data('user-name');
        if (!userId || !currentSubdivisionId) return;
        Swal.fire({
            title: 'Уволить сотрудника?',
            text: 'Вы уверены, что хотите уволить ' + userName + '?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonText: 'Отмена',
            confirmButtonText: 'Уволить'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: baseUrl + '/subdivisions/' + currentSubdivisionId + '/fire-user',
                    method: 'POST',
                    data: { user_id: userId },
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(resp) {
                        if (resp.success) {
                            Swal.fire({ icon: 'success', title: 'Готово', text: resp.message, timer: 2000, showConfirmButton: false });
                            openDetailsModal(currentSubdivisionId);
                        } else {
                            Swal.fire({ icon: 'error', title: 'Ошибка', text: resp.message });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Ошибка', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Ошибка сервера' });
                    }
                });
            }
        });
    });
    @endif

    $(document).on('click', '#editSubdivisionBtn', function() {
        var subdivisionData = $(this).data('subdivision');
        if (subdivisionData) {
            $('#subdivisionDetailsModal').modal('hide');
            $('#editSubdivisionId').val(subdivisionData.id);
            $('#editSubdivisionName').val(subdivisionData.name);
            $('#editSubdivisionModal').modal('show');
        }
    });

    $(document).on('click', '#deleteSubdivisionBtn', function() {
        var subdivisionData = $(this).data('subdivision');
        if (subdivisionData) {
            $('#subdivisionDetailsModal').modal('hide');
            $('#deleteSubdivisionName').text(subdivisionData.name);
            var infoHtml = '';
            if (subdivisionData.children && subdivisionData.children.length > 0) {
                if (subdivisionData.parent_id) {
                    infoHtml =
                        '<p class="text-info"><i data-feather="info" class="mr-1"></i>Дочерние подразделения (' + subdivisionData.children.length + ') будут перемещены к родительскому подразделению.</p>';
                } else {
                    infoHtml =
                        '<p class="text-info"><i data-feather="info" class="mr-1"></i>Дочерние подразделения (' + subdivisionData.children.length + ') станут корневыми подразделениями.</p>';
                }
            }
            $('#deleteSubdivisionInfo').html(infoHtml);
            $('#confirmDeleteSubdivision').data('subdivision', subdivisionData);
            $('#deleteSubdivisionModal').modal('show');
            if (typeof feather !== 'undefined') feather.replace();
        }
    });

    $('#editSubdivisionForm').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var submitBtn = form.find('button[type="submit"]');
        var spinner = submitBtn.find('.spinner-border');
        var subdivisionId = $('#editSubdivisionId').val();
        submitBtn.prop('disabled', true);
        spinner.show();
        $('.form-control').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        $.ajax({
            url: baseUrl + '/subdivisions/' + subdivisionId,
            method: 'PUT',
            data: form.serialize(),
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function() {
                $('#editSubdivisionModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Успешно!',
                    text: 'Подразделение успешно обновлено',
                    timer: 3000,
                    showConfirmButton: false
                });
                location.reload();
            },
            error: function(xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    var errors = xhr.responseJSON.errors;
                    Object.keys(errors).forEach(function(field) {
                        var input = form.find('[name="' + field + '"]');
                        input.addClass('is-invalid');
                        input.siblings('.invalid-feedback').text(errors[field][0]);
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Ошибка!', text: 'Произошла ошибка при обновлении подразделения' });
                }
            },
            complete: function() {
                submitBtn.prop('disabled', false);
                spinner.hide();
            }
        });
    });

    $('#confirmDeleteSubdivision').on('click', function() {
        var subdivisionData = $(this).data('subdivision');
        var btn = $(this);
        var spinner = btn.find('.spinner-border');
        if (!subdivisionData) return;
        btn.prop('disabled', true);
        spinner.show();
        $.ajax({
            url: baseUrl + '/subdivisions/' + subdivisionData.id,
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function() {
                $('#deleteSubdivisionModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Успешно!',
                    text: 'Подразделение успешно удалено',
                    timer: 3000,
                    showConfirmButton: false
                });
                location.reload();
            },
            error: function(xhr) {
                var errorMessage = 'Произошла ошибка при удалении подразделения';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Ошибка!', text: errorMessage });
            },
            complete: function() {
                btn.prop('disabled', false);
                spinner.hide();
            }
        });
    });

    $('#editSubdivisionModal').on('hidden.bs.modal', function() {
        $('#editSubdivisionForm')[0].reset();
        $('.form-control').removeClass('is-invalid');
        $('.invalid-feedback').text('');
    });

    $('#deleteSubdivisionModal').on('hidden.bs.modal', function() {
        $('#deleteSubdivisionInfo').html('');
        $('#confirmDeleteSubdivision').removeData('subdivision');
    });
})(jQuery);
</script>
