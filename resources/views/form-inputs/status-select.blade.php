@php
    $readonly = $readonly ?? false;
@endphp
<div class="pb-3">
    <label for="status">Cтатус <span class="required">*</span></label>
    
    @if($readonly)
        {{-- Show as text when readonly --}}
        <div class="form-control" style="background-color: #f8f9fa; min-height: 38px; padding: 8px 12px;">
            @if($is_fired)
                <span class="badge badge-danger">Уволен</span>
            @else
                <span class="badge badge-success">Работает</span>
            @endif
        </div>
        
        {{-- Hidden input to ensure value is submitted --}}
        <input type="hidden" name="status" value="{{ $is_fired ? 'fired' : 'active' }}">
    @else
        {{-- Show as Select2 when editable --}}
        <select name="status" id="status" class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}">
            <option value="active" {{ !$is_fired ? 'selected' : '' }}>Работает</option>
            <option value="fired" {{ $is_fired ? 'selected' : '' }}>Уволен</option>
        </select>
    @endif
    
    <div class="invalid-feedback">{{ $errors->first('status') }}</div>
</div>
