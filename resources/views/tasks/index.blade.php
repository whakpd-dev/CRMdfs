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

    <!-- Kanban Board -->
    @include('tasks.index.kanban-board')

    {{-- delete modal section --}}
    @include('tasks.index.deleteModal')
    @include('tasks.index.task-modal')
@endsection

@push('js')
    @include('tasks.index.kanban-script')
    @include('tasks.index.script')
@endpush
