@extends('layouts.app')
@section('title', 'Сводка: ' . $task->title)
@section('content')
    @include('modules.page-header-with-button', [
        'headerName' => 'Сводка: ' . $task->title,
        'buttonLabel' => 'Назад к деталям',
        'buttonRoute' => route('tasks.cycling.detail', $task->id),
        'havePermission' => true,
    ])

    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="form-inline mb-0">
                        <label class="mr-2">Период:</label>
                        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm mr-2">
                        <span class="mr-2">—</span>
                        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm mr-2">
                        <button type="submit" class="btn btn-primary btn-sm">Показать</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <h2 class="{{ $percentage >= 80 ? 'text-success' : ($percentage >= 50 ? 'text-warning' : 'text-danger') }}">{{ $percentage }}%</h2>
                    <p class="text-muted mb-0">Выполнение</p>
                    <small>{{ $completed }} из {{ $total }}</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <h2 class="{{ $missedDays === 0 ? 'text-success' : 'text-danger' }}">{{ $missedDays }}</h2>
                    <p class="text-muted mb-0">Пропущено</p>
                    <small>дней без выполнения</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <h2>{{ $mediaCount }}</h2>
                    <p class="text-muted mb-0">Вложений</p>
                    <small>фото/файлов</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <h2>{{ $total }}</h2>
                    <p class="text-muted mb-0">Всего</p>
                    <small>экземпляров</small>
                </div>
            </div>
        </div>
    </div>

    @if($lastComment)
    <div class="row mt-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Последний комментарий/отчёт</h6>
                    <div class="d-flex justify-content-between">
                        <strong>{{ $lastComment->user?->name }} {{ $lastComment->user?->surname }}</strong>
                        <small class="text-muted">{{ $lastComment->created_at->format('d.m.Y H:i') }}</small>
                    </div>
                    <div class="mt-1">{!! $lastComment->content !!}</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="row mt-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h6 class="text-muted mb-3">Все экземпляры за период</h6>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Статус</th>
                                <th>Комментариев</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($instances->sortByDesc('scheduled_for') as $inst)
                            <tr>
                                <td>{{ $inst->scheduled_for ? \Carbon\Carbon::parse($inst->scheduled_for)->format('d.m.Y H:i') : '—' }}</td>
                                <td>
                                    <span class="badge badge-{{ $inst->status === 'completed' ? 'success' : ($inst->status === 'testing' ? 'warning' : ($inst->status === 'rejected' ? 'danger' : 'secondary')) }}">
                                        {{ \App\Models\Task::STATUSES[$inst->status] ?? $inst->status }}
                                    </span>
                                </td>
                                <td>{{ $inst->comments_count }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
