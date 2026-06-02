@extends('layouts.app')
@section('title', isset($task) ? 'Редактирование задачи' : 'Новая задача')

@push('css')
    <style>
        .col-md-6 .card {
            margin-bottom: 12px;
            border: #0c14274f 2px solid !important;
        }

        .select2-selection__clear {
            right: 20px !important;
            z-index: 12;
            font-size: 22px;
            top: 50%;
            transform: translateY(-50%);
            color: #666c8a;
        }

        .week-days-picker {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .week-day-option {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            padding: 6px 10px;
            border: 1px solid #d8dbe6;
            border-radius: 6px;
            background: #fff;
            cursor: pointer;
            white-space: nowrap;
            user-select: none;
        }

        .week-day-option:hover {
            border-color: #727cf5;
            background: #f8f9ff;
        }

        .week-day-option input[type="checkbox"] {
            position: static;
            margin: 0;
            flex-shrink: 0;
            width: 15px;
            height: 15px;
            cursor: pointer;
        }

        .week-day-option span {
            line-height: 1;
            font-size: 13px;
            font-weight: 500;
        }
    </style>
@endpush

@section('content')
    @include('modules.page-header', [
        'mainHeader' => isset($task) ? 'Редактировать задачу' : 'Добавить задачу',
        'parentPage' => 'Задачи',
        'parentPath' => route('tasks.index'),
        'currentPage' => isset($task) ? 'Редактировать задачу' : 'Новая задача',
    ])

    @include('partials.messages')

    @php
        $copySource = $copySource ?? null;
        $appUrl = rtrim(config('app.url'), '/');
        $normalizeStorageUrls = function ($html) use ($appUrl) {
            if (!is_string($html) || $html === '') {
                return $html;
            }
            // Convert src/href and TinyMCE data-mce-* starting with ./, ../, or / before storage to absolute using APP URL
            // Matches: storage/... | /storage/... | ./storage/... | ../storage/... | ../../storage/...
            $html = preg_replace(
                '/\b(src|href|data-mce-src|data-mce-href)\s*=\s*"(?:(?:\.{1,2}\/|\/)*?)storage\/([^"]*)"/i',
                '$1="' . $appUrl . '/storage/$2"',
                $html,
            );
            $html = preg_replace(
                "/\b(src|href|data-mce-src|data-mce-href)\s*=\s*'(?:\.{1,2}\/|\/)*?storage\/([^']*)'/i",
                '$1=\'' . $appUrl . '/storage/$2\'',
                $html,
            );
            return $html;
        };
    @endphp
    <div class="row">
        @if ($errors->any())
            <div class="col-md-12 mb-3">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Ошибки валидации:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
        @endif

        @if (session('success'))
            <div class="col-md-12 mb-3">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Успешно!</strong> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="col-md-12 mb-3">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Ошибка!</strong> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
        @endif

        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form method="post" action="{{ isset($task) ? route('tasks.update', $task->id) : route('tasks.store') }}"
                        enctype="multipart/form-data" autocomplete="off">
                        @csrf
                        @if (isset($task))
                            @method('PUT')
                        @endif
                        <div class="row">
                            <div class="col-md-6 mb-3">

                                @include('form-inputs.input', [
                                    'inputName' => 'title',
                                    'attrName' => 'title',
                                    'attrValue' => isset($task) ? $task->title : ($copySource ? $copySource->title : (request('title') ?? null)),
                                    'label' => 'Название',
                                    'required' => true,
                                    'type' => 'text',
                                    'inputId' => 'title',
                                    'min' => false,
                                    'max' => false,
                                    'maxlength' => 120,
                                ])

                                @include('form-inputs.textarea', [
                                    'inputName' => 'description',
                                    'attrName' => 'description',
                                    'attrValue' => isset($task) ? $normalizeStorageUrls($task->description) : ($copySource ? $normalizeStorageUrls($copySource->description) : null),
                                    'label' => 'Описание',
                                    'required' => false,
                                    'inputId' => 'description',
                                    'classes' => 'tinymce2',
                                ])

                                {{-- Old file upload component (commented out) --}}
                                {{-- @include('form-inputs.images', [
                                    'inputName' => 'files',
                                    'label' => 'Вложения',
                                    'required' => false,
                                    'multiple' => true,
                                    'inputId' => 'task_files',
                                    'files' => isset($task) ? $task->getMedia('tasks') : [],
                                ]) --}}

                                {{-- New Dropzone upload component with immediate upload --}}
                                @include('form-inputs.dropzone-upload', [
                                    'inputName' => 'task_files',
                                    'label' => 'Вложения',
                                    'required' => false,
                                    'multiple' => true,
                                    'inputId' => 'task_files_dropzone',
                                    'files' => isset($task) ? $task->getMedia('tasks') : [],
                                    'maxFileSize' => null, // No limit
                                    'maxFiles' => null, // No limit
                                    'acceptedFiles' => null, // All file types
                                ])

                                {{-- Custom Department File Uploader (conditionally shown) --}}
                                <div id="custom_department_uploader_section" style="display: none;">
                                    @include('form-inputs.dropzone-upload', [
                                        'inputName' => 'custom_department_files',
                                        'label' => '<span id="custom_uploader_label_text">Дополнительные файлы</span>',
                                        'required' => true,
                                        'multiple' => true,
                                        'inputId' => 'custom_department_files_dropzone',
                                        'files' => isset($task) ? $task->getMedia('custom_department_files') : [],
                                        'maxFileSize' => null,
                                        'maxFiles' => null,
                                        'acceptedFiles' => null,
                                    ])
                                </div>

                                @include('tasks.form.subtasks')
                            </div>

                            <div class="col-md-6">
                                @include('form-inputs.department-select', [
                                    'attrValue' => isset($task)
                                        ? $task->departments->pluck('id')->toArray()
                                        : ($copySource
                                            ? $copySource->departments->pluck('id')->toArray()
                                            : (request('departments')
                                                ? explode(',', request('departments'))
                                                : [])),
                                    'departments' => $departments,
                                ])
                                @include('form-inputs.user-multi-select', [
                                    'users' => $users,
                                    'inputId' => 'responsible_ids',
                                    'label' => 'Ответственные',
                                    'attrName' => 'responsible_ids',
                                    'attrValue' => isset($task)
                                        ? ($task->responsibles->pluck('id')->isNotEmpty()
                                            ? $task->responsibles->pluck('id')->toArray()
                                            : [$task->responsible_id])
                                        : ($copySource
                                            ? ($copySource->responsibles->pluck('id')->isNotEmpty()
                                                ? $copySource->responsibles->pluck('id')->toArray()
                                                : [$copySource->responsible_id])
                                            : (request('responsible_ids')
                                                ? (array) request('responsible_ids')
                                                : (request('responsible_id') ? [request('responsible_id')] : []))),
                                    'inputName' => 'responsible_ids[]',
                                    'required' => false,
                                ])

                                <div class="form-group" id="position-assign-group">
                                    <div class="custom-control custom-switch mb-2">
                                        <input type="checkbox" class="custom-control-input" id="assign_by_position"
                                            {{ (isset($task) && $task->responsible_position) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="assign_by_position">Назначить по должности</label>
                                    </div>
                                    <div id="position-select-wrapper" style="{{ (isset($task) && $task->responsible_position) ? '' : 'display:none;' }}">
                                        <select name="responsible_position" id="responsible_position" class="form-control select2">
                                            <option value="">Выберите должность</option>
                                        </select>
                                    </div>
                                </div>

                                @php
                                    $taskModeValue = old(
                                        'task_mode',
                                        isset($task)
                                            ? ($task->task_mode ?? 'single')
                                            : (isset($copySource) ? ($copySource->task_mode ?? 'single') : 'single'),
                                    );
                                @endphp
                                <div class="form-group" id="task-mode-group">
                                    <label>Режим назначения</label>
                                    <select name="task_mode" id="task_mode" class="form-control select2">
                                        <option value="single" {{ $taskModeValue === 'multiple' ? '' : 'selected' }}>Общая задача</option>
                                        <option value="multiple" {{ $taskModeValue === 'multiple' ? 'selected' : '' }}>Создать отдельные задачи каждому</option>
                                    </select>
                                    <div id="task-mode-hint" class="alert alert-info small py-2 px-3 mb-0 mt-2" role="status" style="display: none;"></div>
                                </div>

                                @include('form-inputs.user-multi-select', [
                                    'users' => $users,
                                    'inputId' => 'observers',
                                    'label' => 'Наблюдатели',
                                    'attrName' => 'observers',
                                    'attrValue' => isset($task)
                                        ? $task->observers->pluck('id')->toArray()
                                        : ($copySource
                                            ? $copySource->observers->pluck('id')->toArray()
                                            : (request('observers')
                                                ? explode(',', request('observers'))
                                                : [])),
                                    'inputName' => 'observers[]',
                                    'required' => false,
                                ])



                                @include('form-inputs.datetime-select', [
                                    'inputName' => 'completion_date',
                                    'attrName' => 'completion_date',
                                    'attrValue' =>
                                        isset($task) && $task->completion_date
                                            ? $task->completion_date->format('d.m.Y H:i')
                                            : ($copySource && $copySource->completion_date
                                                ? $copySource->completion_date->format('d.m.Y H:i')
                                                : now()->setTime(18, 0)->format('d.m.Y H:i')),
                                    'label' => 'Плановая дата и время завершения',
                                    'required' => true,
                                    'inputId' => 'completion_date',
                                ])

                                {{-- @include('form-inputs.input', [
                                    'inputName' => 'estimated_time',
                                    'attrName' => 'estimated_time',
                                    'attrValue' => isset($task) ? $task->estimated_time : null,
                                    'label' => 'Оценочное время',
                                    'required' => false,
                                    'type' => 'number',
                                    'inputId' => 'estimated_time',
                                ]) --}}

                                @if (isset($task))
                                    @include('form-inputs.select', [
                                        'inputName' => 'status',
                                        'attrName' => 'status',
                                        'attrValue' => isset($task) ? $task->status : null,
                                        'label' => 'Статус',
                                        'required' => true,
                                        'options' => $statuses, // array: value => label
                                        'inputId' => 'status',
                                        'class' => 'select2', // for Select2 JS
                                    ])
                                @endif

                                @include('form-inputs.select', [
                                    'inputName' => 'priority',
                                    'attrName' => 'priority',
                                    'attrValue' => isset($task) ? $task->priority : ($copySource ? $copySource->priority : null),
                                    'label' => 'Приоритет',
                                    'required' => true,
                                    'options' => $priorities, // array: value => label
                                    'inputId' => 'priority',
                                    'class' => 'select2', // for Select2 JS
                                ])

                                <div class="form-group">
                                    <label for="task_labels">Легенда</label>
                                    <select name="task_labels[]" id="task_labels" class="form-control" multiple>
                                        @php
                                            $allLabels = \App\Models\TaskLabel::orderBy('name')->get();
                                            $selectedLabelIds = isset($task) ? $task->labels->pluck('id')->toArray() : ($copySource ? $copySource->labels->pluck('id')->toArray() : []);
                                        @endphp
                                        @foreach($allLabels as $label)
                                            <option value="{{ $label->id }}"
                                                data-color="{{ $label->color }}"
                                                {{ in_array($label->id, $selectedLabelIds) ? 'selected' : '' }}>
                                                {{ $label->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                @if (isset($task) && $task->observers->contains('id', auth()->user()->id))
                                    @include('form-inputs.textarea', [
                                        'inputName' => 'result',
                                        'attrName' => 'result',
                                        'attrValue' => isset($task) ? $task->result : null,
                                        'label' => 'Результат',
                                        'required' => false,
                                        'inputId' => 'result',
                                        'classes' => '',
                                    ])
                                @endif

                                @include('form-items.checkbox', [
                                    'inputName' => 'needs_review',
                                    'attrName' => 'needs_review',
                                    'attrValue' => isset($task) ? $task->needs_review : ($copySource ? $copySource->needs_review : false),
                                    'label' => 'Требует проверки',
                                    'required' => false,
                                    'inputId' => 'needs_review',
                                ])



                                <div id="schedule-section" class="mt-3">
                                    @include('form-inputs.select', [
                                        'inputName' => 'mode',
                                        'attrName' => 'mode',
                                        'attrValue' => isset($task) ? $task->schedule?->mode : ($copySource ? $copySource->schedule?->mode : request('mode')),
                                        'label' => 'Режим повторения',
                                        'required' => false,
                                        'options' => [
                                            '' => 'Без расписания',
                                            'every_n_days' => 'Каждые N дней',
                                            'on_specific_dates' => 'В конкретные даты',
                                            'on_month_days' => 'В дни месяца',
                                            'from_1c_schedule' => 'По графику 1С',
                                        ],
                                        'inputId' => 'schedule_mode',
                                        'class' => 'select2',
                                    ])

                                    <div class="">
                                        <div id="section-every" class="schedule-mode-section" style="display:none">
                                            @include('form-inputs.input', [
                                                'inputName' => 'cycle',
                                                'attrName' => 'cycle',
                                                'attrValue' => isset($task) ? $task->schedule?->cycle : ($copySource ? $copySource->schedule?->cycle : null),
                                                'label' => 'Цикл (в днях)',
                                                'required' => false,
                                                'type' => 'number',
                                                'inputId' => 'cycle',
                                            ])

                                            @include('form-inputs.input', [
                                                'inputName' => 'every_n_days_time',
                                                'attrName' => 'every_n_days_time',
                                                'attrValue' => isset($task)
                                                    ? $task->schedule?->time
                                                    : ($copySource ? $copySource->schedule?->time ?? '14:00' : request('every_n_days_time') ?? '14:00'),
                                                'label' => 'Время (чч:мм)',
                                                'required' => false,
                                                'type' => 'text',
                                                'inputId' => 'every_n_days_time',
                                            ])
                                        </div>

                                        <div id="section-monthdays" class="schedule-mode-section" style="display:none">
                                            @include('form-inputs.input', [
                                                'inputName' => 'month_days_text',
                                                'attrName' => 'month_days_text',
                                                'attrValue' =>
                                                    isset($task) && $task->schedule?->month_days
                                                        ? implode(', ', $task->schedule->month_days)
                                                        : ($copySource && $copySource->schedule?->month_days
                                                            ? implode(', ', $copySource->schedule->month_days)
                                                            : null),
                                                'label' => 'Дни месяца (через запятую)',
                                                'required' => false,
                                                'type' => 'text',
                                                'inputId' => 'month_days_text',
                                                'placeholder' => 'например: 1, 15, 31',
                                            ])

                                            @include('form-inputs.input', [
                                                'inputName' => 'month_time',
                                                'attrName' => 'month_time',
                                                'attrValue' => isset($task)
                                                    ? $task->schedule?->time
                                                    : ($copySource ? $copySource->schedule?->time ?? '14:00' : request('month_time') ?? '14:00'),
                                                'label' => 'Время (чч:мм)',
                                                'required' => false,
                                                'type' => 'text',
                                                'inputId' => 'month_time',
                                            ])
                                        </div>

                                        <div id="section-dates" class="schedule-mode-section" style="display:none">
                                            <div class="mb-2 d-flex justify-content-between align-items-center">
                                                <label class="form-label mb-0">Даты выполнения</label>
                                                <button type="button" class="btn btn-sm btn-outline-primary"
                                                    id="add-date-btn">Добавить дату</button>
                                            </div>
                                            <div id="dates-rows">
                                                @php
                                                    $scheduleSource = null;
                                                    if (isset($task) && $task->schedule && $task->schedule->scheduleDates && $task->schedule->scheduleDates->count() > 0) {
                                                        $scheduleSource = $task;
                                                    } elseif ($copySource && $copySource->schedule && $copySource->schedule->scheduleDates && $copySource->schedule->scheduleDates->count() > 0) {
                                                        $scheduleSource = $copySource;
                                                    }
                                                @endphp
                                                @if ($scheduleSource)
                                                    @foreach ($scheduleSource->schedule->scheduleDates as $index => $scheduleDate)
                                                        @php
                                                            $tz = $scheduleSource->schedule->timezone ?: config('app.timezone');
                                                            $raw = $scheduleDate->getRawOriginal('run_at');
                                                            if ($raw) {
                                                                $runAt = \Carbon\Carbon::parse(
                                                                    $raw,
                                                                    'UTC',
                                                                )->setTimezone($tz);
                                                            } else {
                                                                $runAt = \Carbon\Carbon::now($tz);
                                                            }
                                                            $dateValue = $runAt->format('Y-m-d');
                                                            $timeValue = $runAt->format('H:i');
                                                        @endphp
                                                        <div class="row align-items-end mb-2 date-row"
                                                            data-index="{{ $index }}">
                                                            <div class="col-md-6">
                                                                <input type="text" class="form-control"
                                                                    name="dates[{{ $index }}][date]"
                                                                    placeholder="YYYY-MM-DD" value="{{ $dateValue }}">
                                                            </div>
                                                            <div class="col-md-4">
                                                                <input type="text" class="form-control"
                                                                    name="dates[{{ $index }}][time]"
                                                                    placeholder="HH:MM" value="{{ $timeValue }}">
                                                            </div>
                                                            <div class="col-md-2">
                                                                <button type="button"
                                                                    class="btn btn-outline-danger btn-sm remove-date-btn">Удалить</button>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>

                                            <div class="d-none">
                                                @include('form-inputs.input', [
                                                    'inputName' => 'default_time',
                                                    'attrName' => 'default_time',
                                                    'attrValue' => request('default_time') ?? '14:00',
                                                    'label' => 'Время по умолчанию (чч:мм) для дат без времени',
                                                    'required' => false,
                                                    'type' => 'text',
                                                    'inputId' => 'default_specific_time',
                                                    'placeholder' => 'HH:MM',
                                                ])
                                            </div>
                                        </div>

                                        <div id="section-1c-schedule" class="schedule-mode-section" style="display:none">
                                            <p class="text-muted small mb-2">Укажите должность и при необходимости подразделение — ответственные подставятся из планового графика 1С. Если в смене несколько человек с этой должностью, для каждого будет создана отдельная задача.</p>

                                            @php
                                                $subdivisionDefault = old(
                                                    'responsible_subdivision_id',
                                                    isset($task)
                                                        ? $task->responsible_subdivision_id
                                                        : (isset($copySource)
                                                            ? $copySource->responsible_subdivision_id
                                                            : null),
                                                );
                                                $weekDaysDefault = old(
                                                    'week_days',
                                                    isset($task) && $task->schedule
                                                        ? $task->schedule->week_days
                                                        : (isset($copySource) && $copySource->schedule
                                                            ? $copySource->schedule->week_days
                                                            : []),
                                                );
                                                $weekDaysDefault = is_array($weekDaysDefault) ? $weekDaysDefault : [];
                                                $singlePerBranchDefault = old(
                                                    'single_per_branch',
                                                    isset($task) && $task->schedule
                                                        ? $task->schedule->single_per_branch
                                                        : (isset($copySource) && $copySource->schedule
                                                            ? $copySource->schedule->single_per_branch
                                                            : false),
                                                );
                                            @endphp

                                            <div class="mt-2">
                                                <label class="d-block">Дни недели (если не выбрано — каждый рабочий день)</label>
                                                <div class="week-days-picker">
                                                    @foreach ([1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 0 => 'Вс'] as $dayNum => $dayName)
                                                        <label class="week-day-option">
                                                            <input type="checkbox" name="week_days[]" value="{{ $dayNum }}"
                                                                {{ in_array($dayNum, array_map('intval', $weekDaysDefault), true) ? 'checked' : '' }}>
                                                            <span>{{ $dayName }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <div class="mt-2">
                                                @include('form-inputs.input', [
                                                    'inputName' => 'default_time',
                                                    'attrName' => 'default_time',
                                                    'attrValue' => old(
                                                        'default_time',
                                                        isset($task) && $task->schedule?->time
                                                            ? $task->schedule->time
                                                            : (isset($copySource) && $copySource->schedule?->time
                                                                ? $copySource->schedule->time
                                                                : '09:00'),
                                                    ),
                                                    'label' => 'Время создания задачи',
                                                    'placeholder' => 'HH:MM',
                                                ])
                                            </div>

                                            <div id="responsible-subdivision-wrapper" class="mt-2">
                                                <label for="responsible_subdivision_id" class="d-block">Подразделение (фильтр по графику 1С)</label>
                                                <p class="text-muted small mb-1">Учитывается <strong>филиал смены в строке графика 1С</strong>, а не подразделение из карточки сотрудника в CRM.</p>
                                                <select name="responsible_subdivision_id" id="responsible_subdivision_id" class="form-control select2">
                                                    <option value="">— Все подразделения —</option>
                                                    @foreach ($subdivisions ?? [] as $sub)
                                                        @php $indent = str_repeat('— ', max(0, ($sub->level ?? 1) - 1)); @endphp
                                                        <option value="{{ $sub->id }}" {{ (string) $subdivisionDefault === (string) $sub->id ? 'selected' : '' }}>
                                                            {{ $indent }}{{ $sub->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="mt-2">
                                                <label class="form-check mb-0">
                                                    <input type="hidden" name="single_per_branch" value="0">
                                                    <input type="checkbox" name="single_per_branch" value="1" class="form-check-input"
                                                        {{ $singlePerBranchDefault ? 'checked' : '' }}>
                                                    <span class="form-check-label">Одна задача на филиал (общая для всех в смене)</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="" id="days-to-complete-section" style="display:none">
                                        @include('form-inputs.input', [
                                            'inputName' => 'days_to_complete',
                                            'attrName' => 'days_to_complete',
                                            'attrValue' => isset($task)
                                                ? $task->schedule?->days_to_complete
                                                : ($copySource ? $copySource->schedule?->days_to_complete : null),
                                            'label' => 'Кол-во дней к дате завершения',
                                            'required' => false,
                                            'type' => 'number',
                                            'inputId' => 'days_to_complete',
                                            'min' => 0,
                                            'max' => 365,
                                            'placeholder' => 'Количество дней для завершения задачи',
                                        ])
                                    </div>

                                </div>

                            </div>



                            <div class="col-md-12 mt-4">
                                <div class="d-flex justify-content-between">
                                    @include('form-items.submit', [
                                        'text' => isset($task) ? 'Сохранить' : 'Создать',
                                    ])
                                    <a href="{{ route('tasks.index') }}" class="btn btn-secondary">Отмена</a>
                                </div>
                            </div>


                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ customAsset('js/schedule-form.js') }}"></script>
    <script>
        $(document).ready(function() {
            // Initialize TinyMCE for any .tinymce2 textareas (Описание)
            if ($('.tinymce2').length) {
                tinymce.init({
                    selector: '.tinymce2',
                    height: 400,
                    theme: 'silver',
                    language: 'ru',
                    browser_spellcheck: true,
                    contextmenu: false,
                    plugins: [
                        'lists advlist image paste link',
                    ],
                    menubar: false,
                    statusbar: false,
                    branding: false,
                    block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3',
                    forced_root_block: 'p',
                    toolbar: 'undo redo | formatselect | bold italic forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent',
                    paste_data_images: true,
                    automatic_uploads: true,
                    images_upload_handler: function(blobInfo, success, failure, progress) {
                        var xhr = new XMLHttpRequest();
                        xhr.open('POST', '{{ route('editor.images.upload') }}');
                        xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                        xhr.upload.onprogress = function(e) {
                            if (e.lengthComputable && progress) {
                                progress(e.loaded / e.total * 100);
                            }
                        };
                        xhr.onload = function() {
                            if (xhr.status < 200 || xhr.status >= 300) {
                                failure('HTTP Error: ' + xhr.status);
                                return;
                            }
                            try {
                                var json = JSON.parse(xhr.responseText);
                                if (!json || typeof json.location !== 'string') {
                                    failure('Invalid JSON: ' + xhr.responseText);
                                    return;
                                }
                                success(json.location);
                                // Wrap inserted images shortly after insertion
                                setTimeout(function() {
                                    if (window.__wrapEditorImages) {
                                        window.__wrapEditorImages(tinymce.activeEditor);
                                    }
                                }, 100);
                            } catch (err) {
                                failure('Parse Error: ' + err.message);
                            }
                        };
                        xhr.onerror = function() {
                            failure('Image upload failed due to a XHR Transport error.');
                        };
                        var formData = new FormData();
                        formData.append('file', blobInfo.blob(), blobInfo.filename());
                        xhr.send(formData);
                    },
                    content_style: 'img{max-width:100%;max-height:200px;width:auto;height:auto;cursor:zoom-in;} a{word-break:break-word;}',
                    setup: function(editor) {
                        function wrapImagesInLinks(ed) {
                            try {
                                var body = ed.getBody();
                                if (!body) return;
                                var imgs = body.querySelectorAll('img');
                                imgs.forEach(function(img) {
                                    // Add inline styling to persist in saved content
                                    img.style.maxWidth = '100%';
                                    img.style.maxHeight = '200px';
                                    img.style.width = 'auto';
                                    img.style.height = 'auto';
                                    img.style.cursor = 'zoom-in';

                                    if (!img.closest('a') && img.src && !img.src.startsWith(
                                            'blob:')) {
                                        var a = ed.getDoc().createElement('a');
                                        a.href = img.src;
                                        a.target = '_blank';
                                        a.rel = 'noopener';
                                        img.parentNode.insertBefore(a, img);
                                        a.appendChild(img);
                                    }
                                });
                            } catch (e) {
                                /* noop */
                            }
                        }

                        // Expose a helper for upload handler
                        window.__wrapEditorImages = wrapImagesInLinks;

                        editor.on('keydown', function(e) {
                            if (e.key === 'Tab' || e.keyCode === 9) {
                                if (e.shiftKey) {
                                    editor.execCommand('Outdent');
                                } else {
                                    editor.execCommand('Indent');
                                }
                                e.preventDefault();
                            }
                        });

                        editor.on('PastePostProcess', function() {
                            wrapImagesInLinks(editor);
                        });
                        editor.on('SetContent', function() {
                            wrapImagesInLinks(editor);
                        });
                        editor.on('init', function() {
                            wrapImagesInLinks(editor);
                        });
                    },
                    content_css: []
                });
            }
            // Initialize Select2 for all dropdowns
            $('#responsible_ids, #observers, #status, #departments, .select2').select2();

            // Show/hide task_mode selector based on number of responsibles
            function updateTaskModeVisibility() {
                const selected = $('#responsible_ids').val();
                if (selected && selected.length > 1) {
                    $('#task-mode-group').show();
                } else {
                    $('#task-mode-group').hide();
                    $('#task_mode').val('single').trigger('change');
                }
            }
            function updateTaskModeHint() {
                var mode = $('#task_mode').val();
                var resp = $('#responsible_ids').val() || [];
                var $hint = $('#task-mode-hint');
                if (resp.length > 1 && mode === 'multiple') {
                    var lines = [
                        'Для каждого ответственного будет своя задача с теми же полями, подзадачами и файлами. У циклических задач — отдельное расписание на каждого.'
                    ];
                    @if (isset($task))
                    lines.push('При редактировании текущая задача остаётся за <strong>первым</strong> в списке ответственным; для остальных создаются новые задачи.');
                    @endif
                    $hint.html(lines.join('<br>')).show();
                } else {
                    $hint.hide().empty();
                }
            }
            $('#task_mode').on('change select2:select select2:clear', updateTaskModeHint);
            $('#responsible_ids').on('change', updateTaskModeVisibility);
            $('#responsible_ids').on('change', updateTaskModeHint);
            updateTaskModeVisibility();
            updateTaskModeHint();

            // Ensure schedule sections visibility matches current Select2 value
            if (window.__updateScheduleSections) {
                window.__updateScheduleSections();
            }

            // Function to check and update custom uploader visibility
            function updateCustomUploaderVisibility() {
                const departmentIds = $('#departments').val();

                if (!departmentIds || departmentIds.length === 0) {
                    $('#custom_department_uploader_section').hide();
                    return;
                }

                // Check if any selected department has custom uploader enabled
                $.ajax({
                    url: '{{ route('departments.custom-uploader-settings') }}',
                    type: 'GET',
                    cache: false,
                    timeout: 90000,
                    data: {
                        department_ids: departmentIds
                    },
                    success: function(response) {
                        if (response.enabled) {
                            // Show custom uploader with the label from the department
                            $('#custom_uploader_label_text').html(response.label || 'Дополнительные файлы');
                            $('#custom_department_uploader_section').slideDown();
                        } else {
                            $('#custom_department_uploader_section').slideUp();
                        }
                    },
                    error: function() {
                        $('#custom_department_uploader_section').hide();
                    }
                });
            }

            // Function to update user selects based on selected departments
            function updateUserSelects() {
                const departmentIds = $('#departments').val();

                if (!departmentIds || departmentIds.length === 0) {
                    return;
                }

                const savedResponsibleIds = $('#responsible_ids').val() || [];
                const savedObserversIds = $('#observers').val() || [];

                $('#responsible_ids, #observers').empty();
                $('#responsible_ids, #observers').prop('disabled', true);

                $.ajax({
                    url: '{{ route('tasks.users-by-departments') }}',
                    type: 'GET',
                    cache: false,
                    timeout: 90000,
                    data: {
                        department_ids: departmentIds
                    },
                    success: function(response) {
                        $('#responsible_ids, #observers').empty();

                        if (response.users && response.users.length > 0) {
                            response.users.forEach(function(user) {
                                var displayName = user.name + ' ' + user.surname + ' ' +
                                    (user.position ? user.position : '');

                                $('#responsible_ids').append('<option value="' + user.id + '">' +
                                    displayName + '</option>');
                                $('#observers').append('<option value="' + user.id + '">' +
                                    displayName + '</option>');
                            });
                        }

                        if (savedResponsibleIds.length > 0) {
                            $('#responsible_ids').val(savedResponsibleIds);
                        }
                        if (savedObserversIds.length > 0) {
                            $('#observers').val(savedObserversIds);
                        }

                        $('#responsible_ids, #observers').trigger('change.select2');
                        $('#responsible_ids, #observers').prop('disabled', false);
                        if (typeof updateTaskModeVisibility === 'function') {
                            updateTaskModeVisibility();
                        }
                        if (typeof updateTaskModeHint === 'function') {
                            updateTaskModeHint();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Error fetching users by departments:', status, error);
                        $('#responsible_ids, #observers').empty().prop('disabled', false).trigger('change');
                        if (status === 'timeout') {
                            alert('Не удалось загрузить список сотрудников (таймаут). Обновите страницу или проверьте сеть.');
                        }
                    }
                });
            }

            // Attach change event to departments select
            $('#departments').on('change', function() {
                updateUserSelects();
                updateCustomUploaderVisibility();
            });

            // Initial update if departments are pre-selected
            if ($('#departments').val() && $('#departments').val().length > 0) {
                updateUserSelects();
                updateCustomUploaderVisibility();
            }

            // Position assignment toggle
            var allPositions = @json(\App\Models\Position::orderBy('name')->pluck('name'));
            var $posSelect = $('#responsible_position');
            allPositions.forEach(function(pos) {
                $posSelect.append('<option value="' + pos + '"' +
                    ('{{ isset($task) ? $task->responsible_position : '' }}' === pos ? ' selected' : '') +
                    '>' + pos + '</option>');
            });
            $posSelect.select2({ width: '100%', allowClear: true, placeholder: 'Выберите должность' });

            if ($('#responsible_subdivision_id').length) {
                $('#responsible_subdivision_id').select2({ width: '100%', allowClear: true, placeholder: 'Подразделение' });
            }

            function updateResponsibleRequired() {
                var mode = $('#schedule_mode').val();
                var pos = $('#responsible_position').val();
                var optional = ((mode === 'from_1c_schedule' || mode === 'on_month_days') && pos);
                $('#responsible_ids').prop('required', !optional);
            }

            function syncSchedule1cUi(mode) {
                mode = mode || ($('#schedule_mode').length ? $('#schedule_mode').val() : '');
                if (mode === 'from_1c_schedule' || mode === 'on_month_days') {
                    $('#assign_by_position').prop('checked', true);
                    $('#position-select-wrapper').show();
                }
                updateResponsibleRequired();
            }

            $(document).on('scheduleModeChanged', function(ev, mode) {
                syncSchedule1cUi(mode);
            });
            $('#schedule_mode').on('change select2:select select2:clear', function() {
                syncSchedule1cUi($(this).val());
            });
            syncSchedule1cUi($('#schedule_mode').val());

            // Labels (legends) multi-select with color rendering
            function formatLabel(state) {
                if (!state.id) return state.text;
                var color = $(state.element).data('color') || '#6c757d';
                return $('<span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:' + color + ';margin-right:6px;vertical-align:middle;"></span>' + state.text + '</span>');
            }
            $('#task_labels').select2({
                width: '100%',
                allowClear: true,
                placeholder: 'Выберите легенду',
                templateResult: formatLabel,
                templateSelection: formatLabel
            });

            $('#assign_by_position').on('change', function() {
                if ($('#schedule_mode').val() === 'from_1c_schedule') {
                    $('#position-select-wrapper').show();
                    return;
                }
                if ($(this).is(':checked')) {
                    $('#position-select-wrapper').slideDown();
                } else {
                    $('#position-select-wrapper').slideUp();
                    $posSelect.val('').trigger('change');
                }
            });

            $posSelect.on('change', function() {
                updateResponsibleRequired();
                var position = $(this).val();
                if (!position) {
                    $('#responsible_ids').val([]).trigger('change');
                    updateTaskModeVisibility();
                    updateTaskModeHint();
                    return;
                }
                var matchIds = [];
                $('#responsible_ids option').each(function() {
                    var text = $(this).text();
                    if (text.indexOf(position) !== -1) {
                        matchIds.push($(this).val());
                    }
                });
                $('#responsible_ids').val(matchIds).trigger('change');
                updateTaskModeVisibility();
                updateTaskModeHint();
            });

            // Form validation before submission
            $('form').on('submit', function(e) {
                // Debug: Log all form data
                const formData = new FormData(this);
                console.log('Form submission - All fields:');
                for (let [key, value] of formData.entries()) {
                    if (key.includes('file') || key.includes('uploaded')) {
                        console.log(key + ':', value);
                    }
                }
                
                // Check if custom uploader section is visible
                if ($('#custom_department_uploader_section').is(':visible')) {
                    // Get the dropzone handler for custom files
                    const dropzoneHandler = window['dropzoneHandler_custom_department_files_dropzone'];
                    
                    // Count uploaded files (new files in dropzone)
                    let newFilesCount = 0;
                    if (dropzoneHandler && dropzoneHandler.dropzone) {
                        newFilesCount = dropzoneHandler.dropzone.getAcceptedFiles().length;
                    }
                    
                    // Count existing files (for edit mode)
                    const existingFilesCount = $('#custom_department_uploader_section .existing-file-item').length;
                    
                    const totalFiles = newFilesCount + existingFilesCount;
                    
                    console.log('Custom uploader validation:', {
                        newFilesCount,
                        existingFilesCount,
                        totalFiles
                    });
                    
                    if (totalFiles === 0) {
                        e.preventDefault();
                        alert('Загрузите необходимые файлы');
                        return false;
                    }
                }
            });
        });
    </script>
@endpush
