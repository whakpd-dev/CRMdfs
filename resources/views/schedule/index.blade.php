@extends('layouts.app')
@section('title', 'График работы')
@section('content')
    @include('modules.page-header', [
        'mainHeader' => 'График работы',
        'parentPage' => 'Главное',
        'parentPath' => route('index'),
        'currentPage' => 'График работы',
    ])

    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="schedule-filter-form">
                        <div class="row align-items-end">
                            <div class="col-6 col-md-2 mb-2 mb-md-0">
                                <label class="small text-muted mb-1">Период с</label>
                                <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-6 col-md-2 mb-2 mb-md-0">
                                <label class="small text-muted mb-1">Период по</label>
                                <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-12 col-md-3 mb-2 mb-md-0">
                                <label class="small text-muted mb-1">Подразделение</label>
                                <select name="subdivision_id" id="schedule-subdivision-select" class="form-control form-control-sm" style="width:100%">
                                    <option value="">Все подразделения</option>
                                    @foreach($subdivisions as $sub)
                                        <option value="{{ $sub->id }}" {{ $subdivisionId == $sub->id ? 'selected' : '' }}>{{ str_repeat('— ', max(0, ($sub->level ?? 1) - 1)) }}{{ $sub->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-2 mb-2 mb-md-0">
                                <label class="small text-muted mb-1">Поиск сотрудника</label>
                                <input type="text" name="search" value="{{ $search ?? '' }}" class="form-control form-control-sm" placeholder="ФИО...">
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="schedule-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">Показать</button>
                                    <a href="{{ route('schedule.export', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'subdivision_id' => $subdivisionId]) }}"
                                       id="csv-export-link" class="btn btn-outline-success btn-sm">
                                        <i data-feather="download" class="icon-sm mr-1"></i> CSV
                                    </a>
                                    <a href="{{ route('schedule.mappings') }}" class="btn btn-outline-info btn-sm" title="Сопоставление сотрудников 1С">
                                        <i data-feather="link" class="icon-sm mr-1"></i> 1С
                                    </a>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="sort_by" value="{{ $sortBy }}">
                        <input type="hidden" name="sort_dir" value="{{ $sortDir }}">
                        <input type="hidden" name="view" value="{{ $view }}">
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-12">
            <ul class="nav nav-tabs" id="scheduleViewTabs">
                <li class="nav-item">
                    <a class="nav-link {{ $view === 'table' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['view' => 'table']) }}">
                        <i data-feather="grid" class="icon-sm mr-1"></i> Таблица
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $view === 'calendar' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['view' => 'calendar']) }}">
                        <i data-feather="calendar" class="icon-sm mr-1"></i> Календарь
                    </a>
                </li>
            </ul>
        </div>
    </div>

    @if($view === 'calendar')
        <div class="row">
            <div class="col-md-12">
                <div class="card cal-card">
                    <div class="card-body p-0">
                        {{-- Calendar header --}}
                        <div class="cal-header">
                            <button type="button" class="cal-nav-btn" id="calPrev">
                                <i data-feather="chevron-left"></i>
                            </button>
                            <div class="cal-title" id="calTitle"></div>
                            <button type="button" class="cal-nav-btn" id="calNext">
                                <i data-feather="chevron-right"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary ml-2" id="calToday">Сегодня</button>
                            <span class="small text-muted ml-2 d-none d-md-inline cal-legend-today" title="Текущая дата в сетке">
                                <span class="cal-legend-ring d-inline-block align-middle mr-1"></span> сегодня
                            </span>
                        </div>

                        {{-- Weekday headers --}}
                        <div class="cal-weekdays">
                            <div class="cal-wd">ПН</div>
                            <div class="cal-wd">ВТ</div>
                            <div class="cal-wd">СР</div>
                            <div class="cal-wd">ЧТ</div>
                            <div class="cal-wd">ПТ</div>
                            <div class="cal-wd cal-wd-weekend">СБ</div>
                            <div class="cal-wd cal-wd-weekend">ВС</div>
                        </div>

                        {{-- Calendar grid --}}
                        <div class="cal-grid" id="calGrid"></div>
                    </div>
                </div>

                {{-- Day detail panel --}}
                <div class="cal-day-panel" id="calDayPanel">
                    <div class="cal-day-panel-header" id="calDayPanelHeader">
                        <span id="calDayPanelTitle"></span>
                        <button type="button" class="cal-day-panel-close" id="calDayPanelClose">&times;</button>
                    </div>
                    <div class="cal-day-panel-body" id="calDayPanelBody"></div>
                </div>
            </div>
        </div>
    @else
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body table-responsive">
                        @if($users->isEmpty())
                            <p class="text-muted">Нет данных за выбранный период</p>
                        @else
                            <table class="table table-bordered table-sm">
                                <thead>
                                    <tr>
                                        @php
                                            $nameSort = ($sortBy === 'name' && $sortDir === 'asc') ? 'desc' : 'asc';
                                            $subSort = ($sortBy === 'subdivision' && $sortDir === 'asc') ? 'desc' : 'asc';
                                        @endphp
                                        <th style="min-width: 150px;">
                                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'name', 'sort_dir' => $nameSort]) }}" class="text-dark">
                                                Сотрудник
                                                @if($sortBy === 'name')
                                                    <i data-feather="chevron-{{ $sortDir === 'asc' ? 'up' : 'down' }}" class="icon-xs"></i>
                                                @endif
                                            </a>
                                        </th>
                                        <th style="min-width: 100px;">Должность</th>
                                        <th style="min-width: 120px;">
                                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'subdivision', 'sort_dir' => $subSort]) }}" class="text-dark">
                                                Подразделение
                                                @if($sortBy === 'subdivision')
                                                    <i data-feather="chevron-{{ $sortDir === 'asc' ? 'up' : 'down' }}" class="icon-xs"></i>
                                                @endif
                                            </a>
                                        </th>
                                        @foreach($dates as $date)
                                            <th class="text-center {{ $date->isWeekend() ? 'bg-light' : '' }}" style="min-width: 80px;">
                                                {{ $date->format('d.m') }}<br>
                                                <small class="text-muted">{{ $date->locale('ru')->shortDayName }}</small>
                                            </th>
                                        @endforeach
                                        <th class="text-center" style="min-width: 70px;">Итого</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($users as $user)
                                        <tr>
                                            <td><strong>{{ $user->name }} {{ $user->surname }}</strong></td>
                                            <td><small class="text-muted">{{ $user->position ?? '—' }}</small></td>
                                            <td><small>@php
                                                    $subLabels = $userScheduleSubdivisionLabels[$user->id] ?? collect();
                                                @endphp
                                                @if($subLabels->isNotEmpty())
                                                    {{ $subLabels->count() > 1 ? $subLabels->implode(', ') : $subLabels->first() }}
                                                @else
                                                    {{ $user->subdivision?->name ?? '—' }}
                                                @endif
                                            </small></td>
                                            @foreach($dates as $date)
                                                @php
                                                    $entries = $schedules->filter(fn($s) => $s->user_id === $user->id && $s->date->format('Y-m-d') === $date->format('Y-m-d'))->values();
                                                    $hasManual = $entries->contains(fn($e) => $e->source === 'manual');
                                                    $markSubdivisions = $entries->map(fn($e) => [
                                                        'id' => $e->subdivision_id,
                                                        'name' => $e->subdivision?->name ?? $e->subdivision_name ?? 'Без филиала',
                                                    ])->unique(fn ($x) => $x['id'] === null ? '_null' : (string) $x['id'])->values();
                                                    $cellLabels = $taskLabelsMap[$user->id . '_' . $date->format('Y-m-d')] ?? [];
                                                @endphp
                                                <td class="text-center {{ $date->isWeekend() ? 'bg-light' : '' }} {{ $canMark ? 'schedule-cell' : '' }}"
                                                    @if($canMark) data-user-id="{{ $user->id }}" data-date="{{ $date->format('Y-m-d') }}" data-user-name="{{ $user->name }} {{ $user->surname }}" data-has-manual="{{ $hasManual ? '1' : '0' }}" data-mark-subdivisions="{{ e($markSubdivisions->toJson(JSON_UNESCAPED_UNICODE)) }}" @endif>
                                                    @forelse($entries as $entry)
                                                        @php
                                                            $tagColor = '#28a745';
                                                            if (isset($scheduleTags[$entry->shift_type])) {
                                                                $tagColor = $scheduleTags[$entry->shift_type]->color;
                                                            }
                                                            $branchLabel = $entry->subdivision?->name ?? $entry->subdivision_name;
                                                            $branchHint = $branchLabel ? $branchLabel.' · ' : '';
                                                        @endphp
                                                        <span class="badge d-inline-block mb-1" style="background-color: {{ $tagColor }}; color: #fff; font-size: 0.7rem; white-space: normal; max-width: 100%;" title="{{ $branchHint }}{{ $scheduleTags[$entry->shift_type]->name ?? $entry->shift_type }}{{ $entry->source === 'manual' ? ' (вручную)' : '' }}">
                                                            @if($entry->shift_start)
                                                                {{ substr($entry->shift_start, 0, 5) }}
                                                                @if($entry->shift_end)-{{ substr($entry->shift_end, 0, 5) }}@endif
                                                            @else
                                                                {{ $scheduleTags[$entry->shift_type]->name ?? $entry->shift_type }}
                                                            @endif
                                                            @if($branchLabel)
                                                                <span class="d-block font-weight-normal" style="opacity:.9;font-size:0.65rem;">{{ \Illuminate\Support\Str::limit($branchLabel, 18) }}</span>
                                                            @endif
                                                        </span>
                                                    @empty
                                                        <span class="text-muted">—</span>
                                                    @endforelse
                                                    @if(!empty($cellLabels))
                                                        <div class="task-label-dots">
                                                            @foreach(collect($cellLabels)->unique('label_name')->take(4) as $tl)
                                                                <span class="task-label-dot" style="background:{{ $tl['label_color'] }}" title="{{ $tl['label_name'] }}: {{ $tl['task_title'] }}"></span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="text-center"><strong>{{ $userHours[$user->id] ?? 0 }}</strong> ч</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <td colspan="{{ 3 + count($dates) }}" class="text-right"><strong>Итого по всем:</strong></td>
                                        <td class="text-center"><strong>{{ array_sum($userHours) }}</strong> ч</td>
                                    </tr>
                                </tfoot>
                            </table>

                            @if(collect($scheduleTags)->isNotEmpty() || $allTaskLabels->isNotEmpty())
                                <div class="mt-3 d-flex flex-wrap align-items-center" style="gap: 12px;">
                                    <small class="text-muted mr-2"><strong>Смены:</strong></small>
                                    @foreach($scheduleTags as $tag)
                                        <span class="badge" style="background-color: {{ $tag->color }}; color: #fff;">{{ $tag->name }}</span>
                                    @endforeach
                                    @if($allTaskLabels->isNotEmpty())
                                        <span class="mx-2 text-muted">|</span>
                                        <small class="text-muted mr-2"><strong>Задачи:</strong></small>
                                        @foreach($allTaskLabels as $tl)
                                            <span class="d-inline-flex align-items-center" style="gap:3px;font-size:11px;">
                                                <span class="task-label-dot-legend" style="background:{{ $tl->color }}"></span>{{ $tl->name }}
                                            </span>
                                        @endforeach
                                    @endif
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
    @if($canMark)
    {{-- Schedule Mark Modal --}}
    <div class="modal fade" id="scheduleMarkModal" tabindex="-1">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h6 class="modal-title" id="markModalTitle">Поставить метку</h6>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body py-2">
                    <p class="mb-2 small">
                        <strong id="markUserName"></strong><br>
                        <span class="text-muted" id="markDate"></span>
                    </p>
                    <div id="markSubdivisionWrap" class="mt-2" style="display:none;">
                        <label class="small text-muted d-block mb-1">Подразделение (филиал)</label>
                        <select id="markSubdivisionSelect" class="form-control form-control-sm"></select>
                    </div>
                    <div class="mark-tags-grid">
                        @foreach($scheduleTags as $tag)
                            <button type="button" class="mark-tag-btn" data-shift-type="{{ $tag->shift_type }}" style="border-color: {{ $tag->color }}; color: {{ $tag->color }};">
                                <span class="mark-tag-dot" style="background: {{ $tag->color }};"></span>
                                {{ $tag->name }}
                            </button>
                        @endforeach
                    </div>
                    <div id="markTimeFields" style="display:none;" class="mt-2">
                        <div class="d-flex gap-2">
                            <div class="flex-fill">
                                <label class="small text-muted">Начало</label>
                                <input type="time" class="form-control form-control-sm" id="markShiftStart">
                            </div>
                            <div class="flex-fill">
                                <label class="small text-muted">Конец</label>
                                <input type="time" class="form-control form-control-sm" id="markShiftEnd">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-danger" id="markDeleteBtn" style="display:none;">Удалить</button>
                    <button type="button" class="btn btn-sm btn-primary" id="markSaveBtn" disabled>Сохранить</button>
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection

@push('css')
<style>
    /* Schedule cell clickable */
    .schedule-cell {
        cursor: pointer;
        transition: background 0.15s;
        position: relative;
    }
    .schedule-cell:hover {
        background: #e7f5ff !important;
    }
    .mark-tags-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .mark-tag-btn {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        border: 2px solid;
        border-radius: 20px;
        background: #fff;
        font-size: 12px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.15s;
    }
    .mark-tag-btn:hover, .mark-tag-btn.active {
        color: #fff !important;
    }
    .mark-tag-btn.active {
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }
    .mark-tag-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    #markTimeFields .flex-fill { min-width: 0; }
    #markTimeFields .d-flex { gap: 8px; }

    .task-label-dots {
        display: flex;
        gap: 2px;
        justify-content: center;
        margin-top: 2px;
    }
    .task-label-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
        cursor: help;
    }
    .task-label-dot-legend {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    /* ===== Custom Calendar ===== */
    .cal-card {
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 16px rgba(0,0,0,0.06);
        border: none;
    }

    .cal-header {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        gap: 8px;
    }

    .cal-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: #2c3e50;
        min-width: 160px;
        text-align: center;
        text-transform: capitalize;
    }

    .cal-nav-btn {
        background: none;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #495057;
        transition: all 0.2s;
    }

    .cal-nav-btn:hover {
        background: #f1f3f5;
        border-color: #adb5bd;
    }

    .cal-nav-btn svg {
        width: 18px;
        height: 18px;
    }

    /* Weekday headers */
    .cal-weekdays {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        padding: 0 8px;
        margin-bottom: 4px;
    }

    .cal-wd {
        text-align: center;
        font-size: 0.75rem;
        font-weight: 600;
        color: #868e96;
        padding: 8px 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .cal-wd-weekend {
        color: #e03131;
    }

    /* Calendar grid */
    .cal-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        padding: 0 8px 12px;
        gap: 2px;
    }

    .cal-day {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 6px 2px;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.15s;
        min-height: 60px;
    }

    .cal-day:hover {
        background: #f1f3f5;
    }

    .cal-day.cal-day-selected {
        background: #e7f5ff;
    }

    .cal-day-num {
        font-size: 0.9rem;
        font-weight: 500;
        color: #2c3e50;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        line-height: 1;
    }

    .cal-day.cal-day-other .cal-day-num {
        color: #ced4da;
    }

    /* «Сегодня»: тот же размер круга, что у остальных дней — только кольцо (без увеличенного диска) */
    .cal-day.cal-day-today .cal-day-num {
        background: transparent;
        color: #228be6;
        font-weight: 700;
        box-shadow: 0 0 0 2px #228be6;
    }

    .cal-day.cal-day-weekend .cal-day-num {
        color: #e03131;
    }

    .cal-day.cal-day-other.cal-day-weekend .cal-day-num {
        color: #f1aeb5;
    }

    /* Dots indicating workers */
    .cal-day-dots {
        display: flex;
        gap: 3px;
        margin-top: 4px;
        flex-wrap: wrap;
        justify-content: center;
        max-width: 100%;
    }

    .cal-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .cal-day-count {
        font-size: 0.65rem;
        font-weight: 600;
        color: #228be6;
        margin-top: 2px;
    }

    /* Day detail panel */
    .cal-day-panel {
        margin-top: 12px;
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 2px 16px rgba(0,0,0,0.06);
        overflow: hidden;
        display: none;
        animation: calSlideDown 0.25s ease;
    }

    .cal-day-panel.is-open {
        display: block;
    }

    @keyframes calSlideDown {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .cal-day-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        background: linear-gradient(135deg, #228be6, #4c6ef5);
        color: #fff;
        font-weight: 600;
        font-size: 1rem;
    }

    .cal-day-panel-close {
        background: none;
        border: none;
        color: #fff;
        font-size: 1.5rem;
        cursor: pointer;
        opacity: 0.7;
        transition: opacity 0.15s;
        line-height: 1;
    }

    .cal-day-panel-close:hover {
        opacity: 1;
    }

    .cal-day-panel-body {
        padding: 16px;
        max-height: 400px;
        overflow-y: auto;
    }

    /* Worker card in panel */
    .cal-worker {
        display: flex;
        align-items: center;
        padding: 10px 12px;
        border-radius: 10px;
        background: #f8f9fa;
        margin-bottom: 8px;
        transition: background 0.15s;
    }

    .cal-worker:last-child {
        margin-bottom: 0;
    }

    .cal-worker:hover {
        background: #e9ecef;
    }

    .cal-worker-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: linear-gradient(135deg, #228be6, #4c6ef5);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 0.85rem;
        margin-right: 12px;
        flex-shrink: 0;
    }

    .cal-worker-info {
        flex: 1;
        min-width: 0;
    }

    .cal-worker-name {
        font-weight: 600;
        font-size: 0.9rem;
        color: #2c3e50;
        line-height: 1.3;
    }

    .cal-worker-meta {
        font-size: 0.78rem;
        color: #868e96;
    }

    .cal-worker-shift {
        text-align: right;
        margin-left: 8px;
        flex-shrink: 0;
    }

    .cal-worker-shift .badge {
        font-size: 0.7rem;
        padding: 3px 8px;
        border-radius: 20px;
        display: block;
        margin-bottom: 2px;
    }

    .cal-worker-time {
        font-size: 0.7rem;
        color: #868e96;
    }

    .cal-empty {
        text-align: center;
        padding: 30px;
        color: #868e96;
    }

    .cal-empty svg {
        width: 40px;
        height: 40px;
        margin-bottom: 12px;
        opacity: 0.4;
    }

    /* Action buttons row */
    .schedule-actions {
        display: flex;
        gap: 8px;
    }

    .schedule-actions .btn {
        flex: 1;
        min-height: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Mobile responsive for schedule */
    @media (max-width: 767px) {
        .schedule-filter-form .row {
            margin: 0;
        }

        .schedule-filter-form .col-12 {
            padding: 0 0 8px 0;
        }

        #scheduleViewTabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        #scheduleViewTabs .nav-link {
            white-space: nowrap;
            padding: 8px 12px;
            font-size: 0.9rem;
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table-responsive table {
            min-width: 800px;
        }

        .d-flex.flex-wrap {
            gap: 6px !important;
        }

        .d-flex.flex-wrap .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
        }

    .cal-legend-ring {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        box-shadow: 0 0 0 2px #228be6;
        vertical-align: middle;
    }

    .cal-header {
        padding: 12px;
    }

        .cal-title {
            font-size: 1rem;
            min-width: 130px;
        }

        .cal-day {
            min-height: 50px;
            padding: 4px 1px;
        }

        .cal-day-num {
            font-size: 0.82rem;
            width: 26px;
            height: 26px;
        }

        .cal-dot {
            width: 5px;
            height: 5px;
        }

        .cal-day-panel-body {
            max-height: 350px;
        }

        .cal-worker {
            padding: 8px 10px;
        }

        .cal-worker-avatar {
            width: 32px;
            height: 32px;
            font-size: 0.75rem;
            margin-right: 10px;
        }
    }
</style>
@endpush

@push('js')
<script>
$(function(){
    feather.replace();

    if ($.fn.select2) {
        $('#schedule-subdivision-select').select2({
            placeholder: 'Все подразделения',
            allowClear: true,
            width: '100%'
        });
    }

    var exportBaseUrl = '{{ route("schedule.export") }}';
    function updateExportLink() {
        var from = $('input[name="from"]').val();
        var to = $('input[name="to"]').val();
        var subdivisionId = $('#schedule-subdivision-select').val();
        var params = '?from=' + from + '&to=' + to;
        if (subdivisionId) params += '&subdivision_id=' + subdivisionId;
        $('#csv-export-link').attr('href', exportBaseUrl + params);
    }
    $('input[name="from"], input[name="to"]').on('change', updateExportLink);
    $('#schedule-subdivision-select').on('change', updateExportLink);

    @if($canMark)
    var markUserId, markDate, selectedType;
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    var scheduleMarkCtx = window.scheduleMarkCtx || {
        chosenSubdivisionId: '',
        getSubdivisionForApi: function() {
            if ($('#markSubdivisionWrap').is(':visible')) {
                return $('#markSubdivisionSelect').val() || '';
            }
            return this.chosenSubdivisionId === undefined || this.chosenSubdivisionId === null ? '' : String(this.chosenSubdivisionId);
        },
        applySubs: function(subs) {
            this.chosenSubdivisionId = '';
            $('#markSubdivisionWrap').hide();
            $('#markSubdivisionSelect').empty();
            if (subs.length > 1) {
                $('#markSubdivisionWrap').show();
                subs.forEach(function(s) {
                    var val = (s.id === null || s.id === undefined) ? '' : String(s.id);
                    $('#markSubdivisionSelect').append($('<option>', { value: val, text: s.name || '—' }));
                });
            } else if (subs.length === 1) {
                var v = subs[0].id;
                this.chosenSubdivisionId = (v === null || v === undefined) ? '' : String(v);
            }
        }
    };
    window.scheduleMarkCtx = scheduleMarkCtx;

    $(document).on('click', '.schedule-cell', function() {
        markUserId = $(this).data('user-id');
        markDate = $(this).data('date');
        var userName = $(this).data('user-name');
        var hasManual = $(this).attr('data-has-manual') === '1';
        var rawSubs = $(this).attr('data-mark-subdivisions');
        var subs = [];
        try {
            subs = rawSubs ? JSON.parse(rawSubs) : [];
        } catch (e) { subs = []; }

        scheduleMarkCtx.applySubs(subs);

        $('#markUserName').text(userName);
        $('#markDate').text(markDate);
        selectedType = null;
        $('.mark-tag-btn').removeClass('active').each(function() {
            $(this).css('background', '#fff');
        });
        $('#markSaveBtn').prop('disabled', true);
        $('#markTimeFields').hide();
        $('#markShiftStart').val('');
        $('#markShiftEnd').val('');
        $('#markDeleteBtn').toggle(hasManual);
        $('#scheduleMarkModal').modal('show');
    });

    $(document).on('click', '.mark-tag-btn', function() {
        $('.mark-tag-btn').removeClass('active').each(function() {
            $(this).css('background', '#fff');
        });
        $(this).addClass('active').css('background', $(this).css('border-color'));
        selectedType = $(this).data('shift-type');
        $('#markSaveBtn').prop('disabled', false);
        $('#markTimeFields').toggle(selectedType === 'work');
    });

    $('#markSaveBtn').on('click', function() {
        if (!selectedType) return;
        var btn = $(this);
        btn.prop('disabled', true).text('...');

        var postData = {
            user_id: markUserId,
            date: markDate,
            shift_type: selectedType,
            shift_start: selectedType === 'work' ? $('#markShiftStart').val() || null : null,
            shift_end: selectedType === 'work' ? $('#markShiftEnd').val() || null : null,
        };
        if ($('#markSubdivisionWrap').is(':visible')) {
            postData.subdivision_id = $('#markSubdivisionSelect').val();
        } else if (scheduleMarkCtx.getSubdivisionForApi() !== '') {
            postData.subdivision_id = scheduleMarkCtx.getSubdivisionForApi();
        }

        $.ajax({
            url: '{{ route("schedule.mark.store") }}',
            method: 'POST',
            headers: {'X-CSRF-TOKEN': csrfToken},
            data: postData,
            success: function(r) {
                if (r.success) {
                    $('#scheduleMarkModal').modal('hide');
                    location.reload();
                } else {
                    alert(r.message || 'Ошибка');
                }
            },
            error: function(xhr) {
                alert(xhr.responseJSON?.message || 'Ошибка сохранения');
            },
            complete: function() {
                btn.prop('disabled', false).text('Сохранить');
            }
        });
    });

    $(document).on('click', '.cal-mark-btn', function(e) {
        e.stopPropagation();
        markUserId = $(this).data('user-id');
        markDate = $(this).data('date');
        var userName = $(this).data('user-name');
        scheduleMarkCtx.applySubs([]);
        $('#markUserName').text(userName);
        $('#markDate').text(markDate);
        selectedType = null;
        $('.mark-tag-btn').removeClass('active').each(function() { $(this).css('background', '#fff'); });
        $('#markSaveBtn').prop('disabled', true);
        $('#markTimeFields').hide();
        $('#markShiftStart').val('');
        $('#markShiftEnd').val('');
        $('#markDeleteBtn').hide();
        $('#scheduleMarkModal').modal('show');
    });

    $('#markDeleteBtn').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true);
        var delData = { user_id: markUserId, date: markDate };
        if ($('#markSubdivisionWrap').is(':visible')) {
            delData.subdivision_id = $('#markSubdivisionSelect').val();
        } else if (scheduleMarkCtx.getSubdivisionForApi() !== '') {
            delData.subdivision_id = scheduleMarkCtx.getSubdivisionForApi();
        }
        $.ajax({
            url: '{{ route("schedule.mark.delete") }}',
            method: 'DELETE',
            headers: {'X-CSRF-TOKEN': csrfToken},
            data: delData,
            success: function(r) {
                if (r.success) {
                    $('#scheduleMarkModal').modal('hide');
                    location.reload();
                }
            },
            error: function(xhr) {
                alert(xhr.responseJSON?.message || 'Ошибка удаления');
            },
            complete: function() { btn.prop('disabled', false); }
        });
    });
    @endif
});
</script>

@if($view === 'calendar')
<script>
$(function() {
    var subdivisionId = '{{ $subdivisionId }}';
    var calDataUrl = '{{ route("schedule.calendar-data") }}';
    var dayDetailsUrl = '{{ route("schedule.day-details") }}';
    var today = new Date();
    var currentYear = today.getFullYear();
    var currentMonth = today.getMonth();
    var selectedDate = null;
    var eventsCache = {};

    var monthNames = ['Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];

    // Init
    renderCalendar();
    feather.replace();

    $('#calPrev').on('click', function() {
        currentMonth--;
        if (currentMonth < 0) { currentMonth = 11; currentYear--; }
        closePanel();
        renderCalendar();
    });

    $('#calNext').on('click', function() {
        currentMonth++;
        if (currentMonth > 11) { currentMonth = 0; currentYear++; }
        closePanel();
        renderCalendar();
    });

    $('#calToday').on('click', function() {
        currentYear = today.getFullYear();
        currentMonth = today.getMonth();
        closePanel();
        renderCalendar();
    });

    $('#calDayPanelClose').on('click', function() {
        closePanel();
    });

    function closePanel() {
        $('#calDayPanel').removeClass('is-open');
        $('.cal-day').removeClass('cal-day-selected');
        selectedDate = null;
    }

    function renderCalendar() {
        $('#calTitle').text(monthNames[currentMonth] + ' ' + currentYear);

        var firstDay = new Date(currentYear, currentMonth, 1);
        var lastDay = new Date(currentYear, currentMonth + 1, 0);

        // Monday-based week: 0=Mon .. 6=Sun
        var startDow = (firstDay.getDay() + 6) % 7;
        var daysInMonth = lastDay.getDate();

        // Compute start and end dates (including padding)
        var startDate = new Date(firstDay);
        startDate.setDate(startDate.getDate() - startDow);
        var totalCells = Math.ceil((startDow + daysInMonth) / 7) * 7;
        var endDate = new Date(startDate);
        endDate.setDate(endDate.getDate() + totalCells - 1);

        // Build cells
        var grid = $('#calGrid');
        grid.empty();
        var cells = [];

        for (var i = 0; i < totalCells; i++) {
            var d = new Date(startDate);
            d.setDate(d.getDate() + i);
            var dateStr = formatDate(d);
            var isOther = d.getMonth() !== currentMonth;
            var isToday = (d.toDateString() === today.toDateString());
            var dow = (d.getDay() + 6) % 7;
            var isWeekend = dow >= 5;

            var cls = 'cal-day';
            if (isOther) cls += ' cal-day-other';
            if (isToday) cls += ' cal-day-today';
            if (isWeekend) cls += ' cal-day-weekend';

            var cell = $('<div class="' + cls + '" data-date="' + dateStr + '">' +
                '<div class="cal-day-num">' + d.getDate() + '</div>' +
                '<div class="cal-day-dots" id="dots-' + dateStr + '"></div>' +
                '</div>');

            grid.append(cell);
            cells.push(dateStr);
        }

        // Click handler
        grid.off('click', '.cal-day').on('click', '.cal-day', function() {
            var date = $(this).data('date');
            if ($(this).hasClass('cal-day-other') && !eventsCache[date]) return;

            $('.cal-day').removeClass('cal-day-selected');
            $(this).addClass('cal-day-selected');
            selectedDate = date;
            loadDayDetails(date);
        });

        // Load events for visible range
        loadEvents(formatDate(startDate), formatDate(endDate));
    }

    function loadEvents(from, to) {
        $.ajax({
            url: calDataUrl,
            data: { from: from, to: to, subdivision_id: subdivisionId },
            success: function(events) {
                // Group events by date
                var byDate = {};
                events.forEach(function(ev) {
                    if (!byDate[ev.start]) byDate[ev.start] = [];
                    byDate[ev.start].push(ev);
                });

                // Merge into cache and render dots
                Object.keys(byDate).forEach(function(date) {
                    eventsCache[date] = byDate[date];
                    renderDots(date, byDate[date]);
                });
            }
        });
    }

    function renderDots(date, events) {
        var container = $('#dots-' + date);
        if (!container.length) return;
        container.empty();

        if (events.length <= 4) {
            events.forEach(function(ev) {
                container.append('<div class="cal-dot" style="background:' + (ev.color || '#228be6') + '"></div>');
            });
        } else {
            for (var i = 0; i < 3; i++) {
                container.append('<div class="cal-dot" style="background:' + (events[i].color || '#228be6') + '"></div>');
            }
            container.parent().find('.cal-day-count').remove();
            container.after('<div class="cal-day-count">+' + (events.length - 3) + '</div>');
        }
    }

    function loadDayDetails(date) {
        var panel = $('#calDayPanel');
        var body = $('#calDayPanelBody');
        var title = $('#calDayPanelTitle');

        body.html('<div class="text-center py-3"><div class="spinner-border spinner-border-sm text-light" role="status"></div></div>');
        panel.addClass('is-open');

        // Smooth scroll to panel on mobile
        if (window.innerWidth < 768) {
            setTimeout(function() {
                panel[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 100);
        }

        $.ajax({
            url: dayDetailsUrl,
            data: { date: date, subdivision_id: subdivisionId },
            success: function(resp) {
                title.text(resp.date_formatted);

                if (resp.workers_count === 0) {
                    body.html(
                        '<div class="cal-empty">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line><line x1="10" y1="14" x2="14" y2="18"></line><line x1="14" y1="14" x2="10" y2="18"></line></svg>' +
                        '<p>В этот день нет сотрудников в смене</p>' +
                        '</div>'
                    );
                } else {
                    var html = '<div class="mb-3 d-flex align-items-center justify-content-between">' +
                        '<span class="text-muted" style="font-size:0.85rem">' +
                        resp.workers_count + ' ' + pluralize(resp.workers_count, 'сотрудник', 'сотрудника', 'сотрудников') +
                        '</span></div>';

                    resp.workers.forEach(function(w) {
                        var initials = getInitials(w.name);
                        var time = '';
                        if (w.shift_start && w.shift_end) time = w.shift_start + ' – ' + w.shift_end;
                        else if (w.shift_start) time = 'с ' + w.shift_start;

                        var markBtn = '';
                        @if($canMark)
                        markBtn = '<button class="btn btn-xs btn-outline-secondary cal-mark-btn ml-1" ' +
                            'data-user-id="' + w.id + '" data-user-name="' + esc(w.name) + '" data-date="' + date + '" ' +
                            'title="Поставить метку" style="padding:1px 5px;font-size:10px;line-height:1.2;">' +
                            '<i data-feather="tag" style="width:12px;height:12px;"></i></button>';
                        @endif

                        html += '<div class="cal-worker">' +
                            '<div class="cal-worker-avatar">' + initials + '</div>' +
                            '<div class="cal-worker-info">' +
                            '<div class="cal-worker-name">' + esc(w.name) + markBtn + '</div>' +
                            '<div class="cal-worker-meta">' +
                            (w.position ? esc(w.position) : '') +
                            (w.subdivision ? (w.position ? ' · ' : '') + esc(w.subdivision) : '') +
                            (!w.position && !w.subdivision ? '—' : '') +
                            '</div></div>' +
                            '<div class="cal-worker-shift">' +
                            '<span class="badge" style="background:' + w.tag_color + ';color:#fff">' + esc(w.tag_name) + '</span>' +
                            (time ? '<span class="cal-worker-time">' + time + '</span>' : '') +
                            '</div></div>';
                    });

                    body.html(html);
                    feather.replace();
                }
            },
            error: function() {
                body.html('<div class="alert alert-danger mb-0">Ошибка загрузки</div>');
            }
        });
    }

    function formatDate(d) {
        var mm = ('0' + (d.getMonth() + 1)).slice(-2);
        var dd = ('0' + d.getDate()).slice(-2);
        return d.getFullYear() + '-' + mm + '-' + dd;
    }

    function getInitials(name) {
        if (!name) return '?';
        var p = name.trim().split(/\s+/);
        return ((p[0] ? p[0][0] : '') + (p[1] ? p[1][0] : '')).toUpperCase();
    }

    function esc(t) {
        if (!t) return '';
        var d = document.createElement('div');
        d.textContent = t;
        return d.innerHTML;
    }

    function pluralize(n, one, two, five) {
        var abs = Math.abs(n) % 100;
        if (abs >= 5 && abs <= 20) return five;
        abs %= 10;
        if (abs === 1) return one;
        if (abs >= 2 && abs <= 4) return two;
        return five;
    }

});
</script>
@endif
@endpush
