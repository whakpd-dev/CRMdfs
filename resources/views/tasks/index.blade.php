@extends('layouts.app')

@push('css')
    @include('tasks.index.kanban-styles')
@endpush

@section('content')
    @include('modules.page-header-with-button', [
        'headerName' => 'Задачи',
        'buttonLabel' => 'Новая задача',
        'buttonRoute' => route('tasks.create'),
        'havePermission' => true,
    ])
    @include('tasks.index.filter-controls')
    @include('partials.messages')

    <!-- Kanban Board (for active tasks) -->
    <div id="kanban-view">
        @include('tasks.index.kanban-board')
    </div>

    <!-- Table View (for completed tasks) -->
    <div id="completed-tasks-view" style="display: none;">
        @include('tasks.index.completed-tasks-table')
    </div>

    {{-- delete modal section --}}
    @include('tasks.index.deleteModal')
    @include('tasks.index.task-modal')
@endsection

@push('js')
    @include('tasks.index.common-scripts')
    @include('tasks.index.kanban-script')
    @include('tasks.index.script')
@endpush
