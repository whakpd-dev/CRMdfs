@php
    $inputName = $inputName ?? 'observers[]';
    $attrName = $attrName ?? 'observers';
    $attrValue = $attrValue ?? [];
    $label = $label ?? 'Наблюдатели';
    $required = $required ?? false;
    $inputId = $inputId ?? 'observers';
@endphp

<div class="mb-3">
    <label for="{{ $inputId }}">
        {{ $label }}
        @if ($required)
            <span class="required">*</span>
        @endif
    </label>
    <select name="{{ $inputName }}" id="{{ $inputId }}" multiple
        class="form-control {{ $errors->has($attrName) ? 'is-invalid' : '' }}" {{ $required ? 'required' : '' }}>
        @foreach ($users as $user)
            <option value="{{ $user->id }}" {{ in_array($user->id, old($attrName, $attrValue)) ? 'selected' : '' }}>
                @php
                    $roleNames = $user->position;
                    $displayName = $user->name . ' ' . $user->surname . ' ';
                    $displayName .= $roleNames ? $roleNames : '';
                @endphp
                {{ $displayName }}
            </option>
        @endforeach
    </select>
    <div class="invalid-feedback">{{ $errors->first($attrName) }}</div>
</div>

@push('js')
    <script></script>
@endpush
