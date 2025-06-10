<div class="filter-controls mb-4">

    <form id="filter-form" class="row">

        <div class="col-md-3 mb-3 mb-md-0">
            <div class="form-group mb-0">
                <select class="form-control s2" id="department_id" name="department_id">
                    <option value="">Отдел</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-md-3 mb-3 mb-md-0">
            <div class="form-group mb-0">
                <select class="form-control s2" id="responsible_id" name="responsible_id">
                    <option value="">Ответственный </option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-md-3 mb-3 mb-md-0">
            <div class="form-group mb-0">
                <select class="form-control s2" id="user_id" name="user_id">
                    <option value="">Постановщик</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-3 mb-3 mb-md-0 d-flex align-items-center">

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
            $('.s2').select2();


        });
    </script>
@endpush
