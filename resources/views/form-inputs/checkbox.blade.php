@php
    $inputName = $inputName ?? '';
    $attrName = $attrName ?? '';
    $attrValue = $attrValue ?? false;
    $label = $label ?? '';
    $required = $required ?? false;
    $inputId = $inputId ?? '';
    $class = $class ?? '';
@endphp

<div class="form-check mb-3">
    <input type="checkbox"
           class="form-check-input {{ $class }} {{ $errors->has($inputName) ? 'is-invalid' : '' }}"
           id="{{ $inputId }}"
           name="{{ $inputName }}"
           value="1"
           @if(old($attrName, $attrValue)) checked @endif
           @if($required) required @endif>
    <label class="form-check-label" for="{{ $inputId }}">
        {{ $label }}
        @if ($required)
            <span class="required">*</span>
        @endif
    </label>
    @if ($errors->has($inputName))
        <div class="invalid-feedback">
            {{ $errors->first($inputName) }}
        </div>
    @endif
</div>
