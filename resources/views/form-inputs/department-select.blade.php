<div class="pb-2">
    <label for="departments">Доски задач <span class="required">*</span></label>
    <select multiple name="departments[]" id="departments" required
        class="form-control {{ $errors->has('departments') ? 'is-invalid' : '' }}">
        @foreach ($departments as $department)
            <option value="{{ $department->id }}"
                {{ in_array($department->id, old('departments', $attrValue)) ? 'selected' : '' }}>
                {{ $department->ancestor_names }}</option>
        @endforeach
    </select>
    <div class="invalid-feedback">{{ $errors->first('departments') }}</div>
</div>
