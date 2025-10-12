@php
    $inputName = $inputName ?? 'date_of_entry';
    $attrName = $attrName ?? 'date_of_entry';
    $attrValue = $attrValue ?? null;
    $label = $label ?? 'Дата прихода в компанию';
    $required = $required ?? true;
    $inputId = $inputId ?? 'dateOfEntryPicker';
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
                data-date-today-highlight="true" data-date-language="ru" data-date-end-date="0d">
        </div>
    @endif

    <div class="invalid-feedback">{{ $errors->first($attrName) }}</div>
</div>

@push('js')
    <script>
        $(document).ready(function() {
            $('#{{ $inputId }}').datepicker({
                format: 'dd.mm.yyyy',
                language: 'ru',
                autoclose: true,
                todayHighlight: true,
                endDate: '0d', // Restrict to today and past dates
                orientation: 'bottom auto'
            });

            // Additional validation for date of entry
            $('#{{ $inputId }}').on('changeDate', function(e) {
                var selectedDate = e.date;
                var today = new Date();
                today.setHours(0, 0, 0, 0);

                if (selectedDate > today) {
                    $(this).val('');
                    alert('Дата поступления не может быть в будущем');
                }
            });

            // Validate on input change
            $('#{{ $inputId }}').on('input', function() {
                var dateValue = $(this).val();
                if (dateValue) {
                    var dateParts = dateValue.split('.');
                    if (dateParts.length === 3) {
                        var day = parseInt(dateParts[0]);
                        var month = parseInt(dateParts[1]);
                        var year = parseInt(dateParts[2]);

                        // Check for invalid dates like 31.02.2021
                        var testDate = new Date(year, month - 1, day);
                        if (testDate.getDate() !== day || testDate.getMonth() !== (month - 1) || testDate
                            .getFullYear() !== year) {
                            $(this).addClass('is-invalid');
                            $(this).next('.invalid-feedback').text('Некорректная дата поступления');
                        } else {
                            $(this).removeClass('is-invalid');
                        }
                    }
                }
            });
        });
    </script>
@endpush
