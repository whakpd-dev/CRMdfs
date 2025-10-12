@php
    $readonly = $readonly ?? false;
@endphp
<div class="pb-2">
    <label for="departments">Доски задач <span class="required">*</span></label>
    
    @if($readonly)
        {{-- Show as text when readonly --}}
        <div class="form-control" style="background-color: #f8f9fa; min-height: 38px; padding: 8px 12px;">
            @if(!empty($attrValue))
                @php
                    $selectedDepartments = $departments->whereIn('id', $attrValue);
                @endphp
                @foreach($selectedDepartments as $department)
                    <span class="badge badge-secondary mr-1 mb-1">{{ $department->ancestor_names }}</span>
                @endforeach
            @else
                <span class="text-muted">Не назначено</span>
            @endif
        </div>
        
        {{-- Hidden inputs to ensure values are submitted --}}
        @foreach($attrValue as $departmentId)
            <input type="hidden" name="departments[]" value="{{ $departmentId }}">
        @endforeach
    @else
        {{-- Show as Select2 when editable --}}
        <select multiple name="departments[]" id="departments" required
            class="form-control {{ $errors->has('departments') ? 'is-invalid' : '' }}">
            @foreach ($departments as $department)
                <option value="{{ $department->id }}"
                    {{ in_array($department->id, old('departments', $attrValue)) ? 'selected' : '' }}>
                    {{ $department->ancestor_names }}</option>
            @endforeach
        </select>
    @endif
    
    <div class="invalid-feedback">{{ $errors->first('departments') }}</div>
</div>
