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
        <div class="col-6 col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <h2 class="{{ $percentage >= 80 ? 'text-success' : ($percentage >= 50 ? 'text-warning' : 'text-danger') }}">{{ $percentage }}%</h2>
                    <p class="text-muted mb-0">Выполнение</p>
                    <small>{{ $completed }} из {{ $total }}</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <h2 class="{{ $missedDays === 0 ? 'text-success' : 'text-danger' }}">{{ $missedDays }}</h2>
                    <p class="text-muted mb-0">Пропущено</p>
                    <small>дней без выполнения</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <h2>{{ $mediaCount }}</h2>
                    <p class="text-muted mb-0">Вложений</p>
                    <small>фото/файлов</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <h2>{{ $total }}</h2>
                    <p class="text-muted mb-0">Всего</p>
                    <small>экземпляров</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Отчёты за период</h5>
                        <button class="btn btn-outline-secondary btn-sm" id="toggleAllBtn" data-expanded="false">
                            <i data-feather="maximize-2" class="icon-sm mr-1"></i>Развернуть все
                        </button>
                    </div>

                    @if($instances->isEmpty())
                        <p class="text-muted">Нет экземпляров за выбранный период</p>
                    @else
                        <div class="accordion" id="summaryAccordion">
                            @foreach($instances as $index => $instance)
                                @php
                                    $hasComments = $instance->comments->count() > 0;
                                    $statusClass = match($instance->status) {
                                        'completed' => 'success',
                                        'testing' => 'warning',
                                        'rejected' => 'danger',
                                        default => 'secondary',
                                    };
                                    $dateLabel = $instance->scheduled_for
                                        ? \Carbon\Carbon::parse($instance->scheduled_for)->format('d.m.Y, H:i')
                                        : $instance->created_at->format('d.m.Y, H:i');
                                @endphp
                                <div class="card mb-2" style="border: 1px solid {{ $hasComments ? '#e8ebf1' : '#fce4e4' }};">
                                    <div class="card-header p-3 d-flex justify-content-between align-items-center summary-header"
                                         style="cursor: pointer;"
                                         data-toggle="collapse"
                                         data-target="#sum-collapse-{{ $instance->id }}">
                                        <div class="d-flex align-items-center">
                                            <i data-feather="chevron-right" class="icon-sm mr-2 collapse-icon"></i>
                                            <strong>{{ $dateLabel }}</strong>
                                            @if(!$hasComments)
                                                <span class="text-danger ml-2" style="font-size: 0.85em;">
                                                    <i data-feather="alert-circle" class="icon-sm"></i> нет отчёта
                                                </span>
                                            @endif
                                        </div>
                                        <div class="d-flex align-items-center">
                                            @if($instance->comments_count > 0)
                                                <span class="text-muted mr-3" style="font-size: 0.85em;">
                                                    <i data-feather="message-square" class="icon-sm"></i> {{ $instance->comments_count }}
                                                </span>
                                            @endif
                                            <span class="badge badge-{{ $statusClass }}">
                                                {{ \App\Models\Task::STATUSES[$instance->status] ?? $instance->status }}
                                            </span>
                                        </div>
                                    </div>
                                    <div id="sum-collapse-{{ $instance->id }}" class="collapse" data-parent="#summaryAccordion">
                                        <div class="card-body pt-2">
                                            @if($instance->subtasks->count() > 0)
                                                <div class="mb-3">
                                                    <small class="text-muted d-block mb-1">Подзадачи:</small>
                                                    @foreach($instance->subtasks as $sub)
                                                        <div class="d-flex align-items-center mb-1">
                                                            @if($sub->is_completed)
                                                                <i data-feather="check-circle" class="icon-sm text-success mr-1"></i>
                                                            @else
                                                                <i data-feather="circle" class="icon-sm text-muted mr-1"></i>
                                                            @endif
                                                            <span style="font-size: 0.9em;">{{ strip_tags($sub->title) }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if($hasComments)
                                                @foreach($instance->comments->sortBy('created_at') as $comment)
                                                    <div class="mb-3 p-2" style="border-left: 3px solid #00AAFF; background: #f8f9fa; border-radius: 0 6px 6px 0;">
                                                        <div class="d-flex justify-content-between">
                                                            <strong style="font-size: 0.9em;">{{ $comment->user?->name }} {{ $comment->user?->surname }}</strong>
                                                            <small class="text-muted">{{ $comment->created_at->format('d.m.Y H:i') }}</small>
                                                        </div>
                                                        <div class="mt-1" style="font-size: 0.95em;">{!! $comment->content !!}</div>
                                                        @php $media = $comment->getMedia('comment_attachments'); @endphp
                                                        @if($media->count() > 0)
                                                            <div class="d-flex flex-wrap mt-2" style="gap: 8px;">
                                                                @foreach($media as $item)
                                                                    @if(str_starts_with($item->mime_type, 'image/'))
                                                                        <a href="{{ $item->getUrl() }}" target="_blank">
                                                                            <img src="{{ $item->getUrl() }}" alt="{{ $item->file_name }}" style="max-height: 100px; border-radius: 4px; border: 1px solid #dee2e6;">
                                                                        </a>
                                                                    @else
                                                                        <a href="{{ $item->getUrl() }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                                            <i data-feather="file" class="icon-sm mr-1"></i>{{ $item->file_name }}
                                                                        </a>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            @else
                                                <p class="text-muted mb-0"><em>Нет комментариев/отчётов за этот день</em></p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
<script>
$(function(){
    feather.replace();

    $('.summary-header').on('click', function(){
        var icon = $(this).find('.collapse-icon');
        var target = $(this).data('target');
        setTimeout(function(){
            if ($(target).hasClass('show')) {
                icon.css('transform', 'rotate(90deg)');
            } else {
                icon.css('transform', 'rotate(0deg)');
            }
        }, 50);
    });

    $('#toggleAllBtn').on('click', function(){
        var expanded = $(this).data('expanded');
        if (expanded) {
            $('#summaryAccordion .collapse').collapse('hide');
            $(this).html('<i data-feather="maximize-2" class="icon-sm mr-1"></i>Развернуть все');
            $(this).data('expanded', false);
            $('.collapse-icon').css('transform', 'rotate(0deg)');
        } else {
            $('#summaryAccordion .collapse').collapse('show');
            $(this).html('<i data-feather="minimize-2" class="icon-sm mr-1"></i>Свернуть все');
            $(this).data('expanded', true);
            $('.collapse-icon').css('transform', 'rotate(90deg)');
        }
        feather.replace();
    });
});
</script>
<style>
    .collapse-icon { transition: transform 0.2s ease; }
    #summaryAccordion .card-header:hover { background-color: #f8f9fa; }
    #summaryAccordion .comment-content img { max-width: 100%; max-height: 200px; }
</style>
@endpush
