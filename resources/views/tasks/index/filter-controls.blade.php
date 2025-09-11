<div class="filter-controls ">

    <form id="filter-form" class="row mb-3">

        <div class="col-6 col-md-3 mb-3 mb-md-0">
            <div class="form-group mb-0">
                <select class="form-control s2" id="department_id" name="department_id">
                    <option value="">Доски задач</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-6 col-md-3 mb-3 mb-md-0">
            <div class="form-group mb-0">
                <select class="form-control s2" id="responsible_id" name="responsible_id">
                    <option value="">Ответственный</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">
                            @php
                                $roleNames = $user->position;
                                $displayName = $user->name . ' ' . $user->surname . ' ';
                                $displayName .= $roleNames ? $roleNames : '';
                            @endphp
                            {{ $displayName }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-6 col-md-3 mb-3 mb-md-0">
            <div class="form-group mb-0">
                <select class="form-control s2" id="user_id" name="user_id">
                    <option value="">Постановщик</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">
                            @php
                                $roleNames = $user->position;
                                $displayName = $user->name . ' ' . $user->surname . ' ';
                                $displayName .= $roleNames ? $roleNames : '';
                            @endphp
                            {{ $displayName }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3 mb-md-0 d-flex align-items-center">

            <div class="custom-control custom-checkbox  ">
                <input type="checkbox" class="custom-control-input" id="show_completed" name="show_completed">
                <label class="custom-control-label" for="show_completed">Архив</label>
            </div>
        </div>
    </form>



</div>


@push('js')
    <script>
        let initialResponsibleOptions;
        let initialUserOptions;

        $(document).ready(function() {
            // Initialize Select2
            $('#user_id').select2({
                allowClear: true,
                placeholder: 'Постановщик',
            });
            $('#responsible_id').select2({
                allowClear: true,
                placeholder: 'Ответственный',
            });
            // $('#department_id').select2({

            // });

            // Prevent dropdown from opening when clear button is clicked
            ['#user_id', '#responsible_id', '#department_id'].forEach(function(selector) {
                $(selector).on('select2:clear', function(e) {
                    // Add a one-time event handler to prevent the dropdown from opening
                    $(this).one('select2:opening', function(e) {
                        e.preventDefault();
                    });
                });
            });
        });

        $(document).ready(function() {
            // Properly bind to Select2 change event
            $('#department_id').select2({
                allowClear: true,
                placeholder: 'Доски задач',
            }).on('select2:select select2:unselect', function(e) {
                // Get the selected department ID
                const departmentId = $(this).val();

                // Get the "New Task" button
                const newTaskButton = $('a[href*="tasks/create"]');

                if (newTaskButton.length > 0) {
                    // Get the base URL (without query parameters)
                    const baseUrl = '{{ route('tasks.create') }}';

                    // Update the URL with the selected department, if any
                    if (departmentId) {
                        newTaskButton.attr('href', baseUrl + '?departments=' + departmentId);
                    } else {
                        newTaskButton.attr('href', baseUrl);
                    }
                }

                // For debugging
                console.log('Department changed to:', departmentId);

                // Update user lists based on department
                updateUserSelects(departmentId);
            });
        });
        // Capture initial options once DOM is ready
        $(document).ready(function() {
            initialResponsibleOptions = $('#responsible_id').html();
            initialUserOptions = $('#user_id').html();
        });

        /**
         * Update Responsible and Poster selects according to selected department
         * @param {string|null} departmentId
         */
        function updateUserSelects(departmentId) {
            // If no department selected – restore original options
            if (!departmentId) {
                $('#responsible_id').html(initialResponsibleOptions);
                $('#user_id').html(initialUserOptions);
                $('#responsible_id, #user_id').prop('disabled', false).trigger('change.select2');
                return;
            }

            // Disable selects while loading
            $('#responsible_id, #user_id').prop('disabled', true);

            $.ajax({
                url: '{{ route('tasks.users-by-departments') }}',
                type: 'GET',
                data: {
                    department_ids: [departmentId]
                },
                success: function(response) {
                    // Clear current options
                    $('#responsible_id').empty();
                    $('#user_id').empty();

                    // Add placeholders
                    $('#responsible_id').append('<option value="">Ответственный</option>');
                    $('#user_id').append('<option value="">Постановщик</option>');

                    if (response.users && response.users.length) {
                        response.users.forEach(function(user) {
                            const displayName = user.name + ' ' + user.surname + ' ' + (user.position ?
                                user.position : '');
                            $('#responsible_id').append('<option value="' + user.id + '">' +
                                displayName + '</option>');
                            $('#user_id').append('<option value="' + user.id + '">' + displayName +
                                '</option>');
                        });
                    }

                    // Auto-select saved responsible and user if stored in localStorage
                    try {
                        const saved = JSON.parse(localStorage.getItem('kanbanTaskFilters') || '{}');
                        if (saved.responsible_id) {
                            $('#responsible_id').val(saved.responsible_id).trigger('change.select2');
                        }
                        if (saved.user_id) {
                            $('#user_id').val(saved.user_id).trigger('change.select2');
                        }
                    } catch (e) {
                        console.warn('Cannot parse saved kanban filters:', e);
                    }

                    // Re-enable and refresh Select2
                    $('#responsible_id, #user_id').prop('disabled', false).trigger('change.select2');
                },
                error: function(xhr, status, error) {
                    console.error('Error fetching users by departments:', error);
                    $('#responsible_id, #user_id').prop('disabled', false);
                }
            });
        }
    </script>
@endpush

@push('css')
    <style>
        .select2-selection__clear {
            right: 20px !important;
            z-index: 12;
            font-size: 22px;
            top: 2px;
            color: #666c8a;
        }
    </style>
@endpush
