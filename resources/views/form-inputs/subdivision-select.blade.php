<div class="mb-3">
    <label for="subdivision_id" class="form-label">Подразделение</label>
    <select class="form-select" id="subdivision_id" name="subdivision_id">
        <option value="">Выберите подразделение</option>
        @foreach($subdivisions as $subdivision)
            <option value="{{ $subdivision->id }}" 
                {{ (isset($attrValue) && $attrValue == $subdivision->id) ? 'selected' : '' }}>
                {{ $subdivision->ancestor_names }}
            </option>
        @endforeach
    </select>
    @error('subdivision_id')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
