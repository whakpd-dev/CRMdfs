@php
    $readonly = $readonly ?? false;
@endphp
<div class="mb-3">
    <label for="subdivision_id" class="form-label">Подразделение <span class="text-danger">*</span></label>

    @if ($readonly)
        {{-- Show as text when readonly --}}
        <div class="form-control" style="background-color: #f8f9fa; min-height: 38px; padding: 8px 12px;">
            @if ($attrValue)
                @php
                    $selectedSubdivision = $subdivisions->where('id', $attrValue)->first();
                @endphp
                @if ($selectedSubdivision)
                    <span class="badge badge-secondary">{{ $selectedSubdivision->ancestor_names }}</span>
                @else
                    <span class="text-muted">Не найдено</span>
                @endif
            @else
                <span class="text-muted">Не назначено</span>
            @endif
        </div>

        {{-- Hidden input to ensure value is submitted --}}
        @if ($attrValue)
            <input type="hidden" name="subdivision_id" value="{{ $attrValue }}">
        @endif
    @else
        {{-- Show as Select2 when editable --}}
        <select class="form-select" id="subdivision_id" name="subdivision_id" required>
            <option value="">Выберите подразделение</option>
            @foreach ($subdivisions as $subdivision)
                <option value="{{ $subdivision->id }}"
                    {{ isset($attrValue) && $attrValue == $subdivision->id ? 'selected' : '' }}>
                    {{ $subdivision->ancestor_names }}
                </option>
            @endforeach
        </select>
    @endif

    @error('subdivision_id')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

