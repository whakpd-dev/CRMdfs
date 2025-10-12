@php
    $readonly = $readonly ?? false;
@endphp
<div class="pb-3">
    <label for="roles">Роль <span class="required">*</span></label>
    
    @if($readonly)
        {{-- Show as text when readonly --}}
        <div class="form-control" style="background-color: #f8f9fa; min-height: 38px; padding: 8px 12px;">
            @if(!empty($attrValue))
                @php
                    $selectedRoles = $roles->whereIn('id', $attrValue);
                @endphp
                @foreach($selectedRoles as $role)
                    <span class="badge badge-primary mr-1 mb-1">{{ $role->name }}</span>
                @endforeach
            @else
                <span class="text-muted">Не назначено</span>
            @endif
        </div>
        
        {{-- Hidden inputs to ensure values are submitted --}}
        @foreach($attrValue as $roleId)
            <input type="hidden" name="roles[]" value="{{ $roleId }}">
        @endforeach
    @else
        {{-- Show as Select2 when editable --}}
        <select multiple name="roles[]" id="roles" class="form-control {{ $errors->has('role_id') ? 'is-invalid' : '' }}">
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" {{ in_array($role->id, old('roles', $attrValue)) ? 'selected' : '' }}>
                    {{ $role->name }}</option>
            @endforeach
        </select>
    @endif
    
    <div class="invalid-feedback">{{ $errors->first('roles') }}</div>
</div>
