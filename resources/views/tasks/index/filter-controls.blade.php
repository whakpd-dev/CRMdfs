<div class="filter-controls ">

    <form id="filter-form" class="row">

        <div class="col-6 col-md-3 mb-3 mb-md-0">
            <div class="form-group mb-0">
                <select class="form-control s2" id="department_id" name="department_id">
                    <option value="">Отдел</option>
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
                                $roleNames = $user->getRoleNames()->join(', ');
                                $displayName = $roleNames ? $roleNames . ' ' : '';
                                $displayName .= $user->surname . ' ' . $user->name;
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
                                $roleNames = $user->getRoleNames()->join(', ');
                                $displayName = $roleNames ? $roleNames . ' ' : '';
                                $displayName .= $user->surname . ' ' . $user->name;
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
            $('#department_id').select2({
                allowClear: true,
                placeholder: 'Отдел',
            });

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
