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
                    <form method="GET" class="form-inline flex-wrap" style="gap: 8px;">
                        <label class="mr-1">Период:</label>
                        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm mr-1">
                        <span class="mr-1">—</span>
                        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm mr-2">
                        <label class="mr-1">Подразделение:</label>
                        <select name="subdivision_id" class="form-control form-control-sm mr-2">
                            <option value="">Все</option>
                            @foreach($subdivisions as $sub)
                                <option value="{{ $sub->id }}" {{ $subdivisionId == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="sort_by" value="{{ $sortBy }}">
                        <input type="hidden" name="sort_dir" value="{{ $sortDir }}">
                        <input type="hidden" name="view" value="{{ $view }}">
                        <button type="submit" class="btn btn-primary btn-sm mr-2">Показать</button>
                        <a href="{{ route('schedule.export', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'subdivision_id' => $subdivisionId]) }}"
                           class="btn btn-outline-success btn-sm">
                            <i data-feather="download" class="icon-sm mr-1"></i> Экспорт CSV
                        </a>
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
                <div class="card">
                    <div class="card-body">
                        <div id="schedule-calendar"></div>
                    </div>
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
                                            <td><small>{{ $user->subdivision?->name ?? '—' }}</small></td>
                                            @foreach($dates as $date)
                                                @php
                                                    $entry = $schedules->first(fn($s) => $s->user_id === $user->id && $s->date->format('Y-m-d') === $date->format('Y-m-d'));
                                                    $tagColor = '#28a745';
                                                    if ($entry && isset($scheduleTags[$entry->shift_type])) {
                                                        $tagColor = $scheduleTags[$entry->shift_type]->color;
                                                    }
                                                @endphp
                                                <td class="text-center {{ $date->isWeekend() ? 'bg-light' : '' }}">
                                                    @if($entry)
                                                        <span class="badge" style="background-color: {{ $tagColor }}; color: #fff;" title="{{ $entry->shift_type }}">
                                                            {{ $entry->shift_start ? substr($entry->shift_start, 0, 5) : '' }}
                                                            @if($entry->shift_end)
                                                                - {{ substr($entry->shift_end, 0, 5) }}
                                                            @endif
                                                        </span>
                                                    @else
                                                        <span class="text-muted">—</span>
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

                            @if(collect($scheduleTags)->isNotEmpty())
                                <div class="mt-3 d-flex flex-wrap" style="gap: 12px;">
                                    <small class="text-muted mr-2">Легенда:</small>
                                    @foreach($scheduleTags as $tag)
                                        <span class="badge" style="background-color: {{ $tag->color }}; color: #fff;">{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('js')
<script>
$(function(){ feather.replace(); });
</script>

@if($view === 'calendar')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.5/main.min.css">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.5/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.5/locales/ru.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('schedule-calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'ru',
        initialDate: '{{ $from->format("Y-m-d") }}',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,dayGridWeek'
        },
        events: {
            url: '{{ route("schedule.calendar-data") }}',
            method: 'GET',
            extraParams: {
                subdivision_id: '{{ $subdivisionId }}'
            }
        },
        eventDisplay: 'block',
        dayMaxEvents: 4,
        height: 'auto'
    });
    calendar.render();
});
</script>
@endif
@endpush
