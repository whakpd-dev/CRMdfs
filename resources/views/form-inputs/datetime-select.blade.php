@php
    $inputName = $inputName ?? 'completion_date';
    $attrName = $attrName ?? 'completion_date';
    $attrValue = $attrValue ?? null;
    $label = $label ?? 'Плановая дата и время завершения';
    $required = $required ?? false;
    $inputId = $inputId ?? 'datetimePicker2';
@endphp

<div class="mb-3">
    <label for="{{ $inputId }}" class="form-label">
        {{ $label }}
        @if ($required)
            <span class="required">*</span>
        @endif
    </label>
    <div class="input-group">
        <input type="text" class="form-control {{ $errors->has($attrName) ? 'is-invalid' : '' }}"
            id="{{ $inputId }}" name="{{ $inputName }}" value="{{ old($attrName, $attrValue) }}"
            {{ $required ? 'required' : '' }}>
    </div>
    <div class="invalid-feedback">{{ $errors->first($attrName) }}</div>
</div>

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof flatpickr !== 'undefined') {
                flatpickr('#{{ $inputId }}', {
                    enableTime: true,
                    time_24hr: true,
                    dateFormat: 'd-m-Y H:i',
                    defaultHour: 18,
                    defaultMinute: 0,
                    locale: {
                        weekdays: {
                            shorthand: ['Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'],
                            longhand: ['Воскресенье', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота']
                        },
                        months: {
                            shorthand: ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'],
                            longhand: ['Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь']
                        },
                        firstDayOfWeek: 1,
                        rangeSeparator: ' до ',
                        weekAbbreviation: 'Нед',
                        scrollTitle: 'Прокрутите для увеличения',
                        toggleTitle: 'Нажмите для переключения',
                        amPM: ['ДП', 'ПП'],
                        yearAriaLabel: 'Год',
                        monthAriaLabel: 'Месяц',
                        hourAriaLabel: 'Час',
                        minuteAriaLabel: 'Минута'
                    }
                });
            }
        });
    </script>
@endpush

@push('css')
    <style>
        .flatpickr-time {
            height: 48px !important;
        }
    </style>
@endpush
