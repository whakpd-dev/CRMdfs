@extends('layouts.app')
@section('title', 'Циклическая задача: ' . $task->title)
@section('content')
    @include('modules.page-header-with-button', [
        'headerName' => 'Циклическая задача: ' . $task->title,
        'buttonLabel' => 'Назад к циклическим задачам',
        'buttonRoute' => route('tasks.cycling'),
        'havePermission' => true,
    ])

    <div class="row mb-3">
        <div class="col-md-12">
            <a href="{{ route('tasks.cycling.summary', $task->id) }}" class="btn btn-info">
                <i data-feather="bar-chart-2" class="icon-sm mr-1"></i> Сводка за период
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-3">Отчёты по дням</h5>

                    @if($scheduledTasks->isEmpty())
                        <p class="text-muted">Нет сгенерированных экземпляров задачи</p>
                    @else
                        <div class="accordion" id="reportsAccordion">
                            @foreach($scheduledTasks as $index => $instance)
                                <div class="card mb-2" style="border: 1px solid #e8ebf1;">
                                    <div class="card-header p-3" id="heading{{ $instance->id }}" style="cursor: pointer;" data-toggle="collapse" data-target="#collapse{{ $instance->id }}">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span>
                                                <strong>{{ $instance->scheduled_for ? \Carbon\Carbon::parse($instance->scheduled_for)->format('d.m.Y H:i') : $instance->created_at->format('d.m.Y H:i') }}</strong>
                                            </span>
                                            <span class="badge badge-{{ $instance->status === 'completed' ? 'success' : ($instance->status === 'testing' ? 'warning' : ($instance->status === 'rejected' ? 'danger' : 'secondary')) }}">
                                                {{ \App\Models\Task::STATUSES[$instance->status] ?? $instance->status }}
                                            </span>
                                        </div>
                                    </div>
                                    <div id="collapse{{ $instance->id }}" class="collapse {{ $index === 0 ? 'show' : '' }}" data-parent="#reportsAccordion">
                                        <div class="card-body">
                                            @if($instance->comments->isEmpty())
                                                <p class="text-muted mb-0">Нет комментариев/отчётов</p>
                                            @else
                                                @foreach($instance->comments->sortByDesc('created_at') as $comment)
                                                    <div class="mb-3 p-2" style="border-left: 3px solid #00AAFF;">
                                                        <div class="d-flex justify-content-between">
                                                            <strong>{{ $comment->user?->name }} {{ $comment->user?->surname }}</strong>
                                                            <small class="text-muted">{{ $comment->created_at->format('d.m.Y H:i') }}</small>
                                                        </div>
                                                        <div class="mt-1">{!! $comment->content !!}</div>
                                                        @php $media = $comment->getMedia('comment_attachments'); @endphp
                                                        @if($media->count() > 0)
                                                            <div class="d-flex flex-wrap gap-2 mt-2">
                                                                @foreach($media as $item)
                                                                    @if(str_starts_with($item->mime_type, 'image/'))
                                                                        <a href="{{ $item->getUrl() }}" target="_blank">
                                                                            <img src="{{ $item->getUrl() }}" alt="{{ $item->file_name }}" style="max-height: 80px; border-radius: 4px;">
                                                                        </a>
                                                                    @else
                                                                        <a href="{{ $item->getUrl() }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                                            {{ $item->file_name }}
                                                                        </a>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3">
                            {{ $scheduledTasks->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
@push('js')
<script>$(function(){ feather.replace(); });</script>
@endpush
