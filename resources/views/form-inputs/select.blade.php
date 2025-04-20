@php
    $inputName = $inputName ?? '';
    $attrName = $attrName ?? '';
    $attrValue = $attrValue ?? '';
    $label = $label ?? '';
    $required = $required ?? false;
    $inputId = $inputId ?? '';
    $options = $options ?? [];
    $placeholder = $placeholder ?? '';
    $class = $class ?? '';
    $multiple = $multiple ?? false;
@endphp

<div class="mb-3">
    <label for="{{ $inputId }}" class="form-label">
        {{ $label }}
        @if ($required)
            <span class="required">*</span>
        @endif
    </label>
    <select
        name="{{ $inputName }}{{ $multiple ? '[]' : '' }}"
        id="{{ $inputId }}"
        class="form-control {{ $class }} {{ $errors->has($inputName) ? 'is-invalid' : '' }}"
        @if ($required) required @endif
        @if ($multiple) multiple @endif
        @if ($placeholder) data-placeholder="{{ $placeholder }}" @endif
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach($options as $value => $optionLabel)
            <option value="{{ $value }}"
                @if(
                    ($multiple && is_array(old($attrName, $attrValue)) && in_array($value, old($attrName, $attrValue))) ||
                    (!$multiple && old($attrName, $attrValue) == $value)
                ) selected @endif
            >
                {{ $optionLabel }}
            </option>
        @endforeach
    </select>
    @if ($errors->has($inputName))
        <div class="invalid-feedback">
            {{ $errors->first($inputName) }}
        </div>
    @endif
</div>