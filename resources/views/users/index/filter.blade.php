{{-- <div class="row">
    <div class="form-group mb-2 col-4 ">
        <input type="text" name="name" id="name"
            class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" value="{{ request('name') }}"
            placeholder="Поиск по имени">
        <div class="invalid-feedback">{{ $errors->first('name') }}</div>
    </div>
    <div class="form-group mb-2 col-4 ">
        <input type="text" name="surname" id="surname"
            class="form-control {{ $errors->has('surname') ? 'is-invalid' : '' }}" value="{{ request('surname') }}"
            placeholder="Поиск по фамилии">
        <div class="invalid-feedback">{{ $errors->first('surname') }}</div>
    </div>

    <div class="form-group mb-2 col-4 ">
        <input type="text" name="middle_name" id="middle_name"
            class="form-control {{ $errors->has('middle_name') ? 'is-invalid' : '' }}"
            value="{{ request('middle_name') }}" placeholder="Поиск по отчеству">
        <div class="invalid-feedback">{{ $errors->first('middle_name') }}</div>
    </div>

</div> --}}

<div class="row">
    <div class="form-group mb-2 col-12 col-md-4">
        <select name="department_id" id="department_filter" class="form-select">
            <option value="">Все доски задач</option>
            @foreach ($departments ?? [] as $department)
                <option value="{{ $department->id }}"
                    {{ request('department_id') == $department->id ? 'selected' : '' }}>
                    {{ $department->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group mb-2 col-12 col-md-4">
        <select name="subdivision_id" id="subdivision_filter" class="form-select">
            <option value="">Все подразделения</option>
            @foreach ($subdivisions ?? [] as $subdivision)
                <option value="{{ $subdivision->id }}"
                    {{ request('subdivision_id') == $subdivision->id ? 'selected' : '' }}>
                    {{ $subdivision->ancestor_names }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group mb-2 col-12 col-md-4">
        <select name="position" id="position_filter" class="form-select">
            <option value="">Все должности</option>
            @foreach ($positions ?? [] as $position)
                <option value="{{ $position }}" {{ request('position') === $position ? 'selected' : '' }}>
                    {{ $position }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group mb-2 col-12">
        <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="show_fired_filter" name="show_fired"
                {{ request()->boolean('show_fired') ? 'checked' : '' }}>
            <label class="custom-control-label" for="show_fired_filter">Показывать уволенных</label>
        </div>
    </div>
</div>

@push('css')
    <style>
        .select2-selection__clear {
            right: 20px !important;
            z-index: 12;
            font-size: 22px;
            top: 2px;
            color: #666c8a;
        }
        
        /* Mobile filter improvements */
        @media (max-width: 767px) {
            #administratorsTable_wrapper .dataTables_length {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 12px;
            }
            
            #administratorsTable_wrapper .dataTables_length label {
                display: flex;
                align-items: center;
                gap: 8px;
                margin: 0;
                font-size: 0.9rem;
            }
            
            #administratorsTable_wrapper .dataTables_length select {
                min-height: 38px;
                border-radius: 8px;
                padding: 6px 10px;
            }
        }
    </style>
@endpush
