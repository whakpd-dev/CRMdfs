@php
    $inputName = $inputName ?? 'birth_date';
    $attrName = $attrName ?? 'birth_date';
    $attrValue = $attrValue ?? null;
    $label = $label ?? 'Дата рождения';
    $required = $required ?? true;
    $inputId = $inputId ?? 'datePickerExample';
    $readonly = $readonly ?? false;
@endphp

<div class="mb-3">
    <label for="{{ $inputId }}" class="form-label">
        {{ $label }}
        @if ($required)
            <span class="required">*</span>
        @endif
    </label>

    @if ($readonly)
        {{-- Show as text when readonly --}}
        <div class="form-control" style="background-color: #f8f9fa; min-height: 38px; padding: 8px 12px;">
            @if ($attrValue)
                <span class="badge badge-info text-white">{{ $attrValue }}</span>
            @else
                <span class="text-muted">Не указано</span>
            @endif
        </div>

        {{-- Hidden input to ensure value is submitted --}}
        @if ($attrValue)
            <input type="hidden" name="{{ $inputName }}" value="{{ $attrValue }}">
        @endif
    @else
        {{-- Show as datepicker when editable --}}
        <div class="input-group date datepicker">
            <input type="text" class="form-control {{ $errors->has($attrName) ? 'is-invalid' : '' }}"
                id="{{ $inputId }}" name="{{ $inputName }}" value="{{ old($attrName, $attrValue) }}"
                {{ $required ? 'required' : '' }} data-provide="datepicker" data-date-autoclose="true"
                data-date-today-highlight="true" data-date-language="ru">
        </div>
    @endif

    <div class="invalid-feedback">{{ $errors->first($attrName) }}</div>
</div>
