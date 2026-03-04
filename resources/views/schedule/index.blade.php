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
                    <form method="GET" class="form-inline">
                        <label class="mr-2">Период:</label>
                        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm mr-2">
                        <span class="mr-2">—</span>
                        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm mr-2">
                        <label class="mr-2 ml-3">Подразделение:</label>
                        <select name="subdivision_id" class="form-control form-control-sm mr-2">
                            <option value="">Все</option>
                            @foreach($subdivisions as $sub)
                                <option value="{{ $sub->id }}" {{ $subdivisionId == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Показать</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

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
                                    <th style="min-width: 150px;">Сотрудник</th>
                                    @foreach($dates as $date)
                                        <th class="text-center {{ $date->isWeekend() ? 'bg-light' : '' }}" style="min-width: 80px;">
                                            {{ $date->format('d.m') }}<br>
                                            <small class="text-muted">{{ $date->locale('ru')->shortDayName }}</small>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $user)
                                    <tr>
                                        <td><strong>{{ $user->name }} {{ $user->surname }}</strong></td>
                                        @foreach($dates as $date)
                                            @php
                                                $entry = $schedules->first(fn($s) => $s->user_id === $user->id && $s->date->format('Y-m-d') === $date->format('Y-m-d'));
                                            @endphp
                                            <td class="text-center {{ $date->isWeekend() ? 'bg-light' : '' }}">
                                                @if($entry)
                                                    <span class="badge badge-success" title="{{ $entry->shift_type }}">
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
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
