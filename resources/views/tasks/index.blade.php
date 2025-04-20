@extends('layouts.app')
@section('content')
    @include('modules.page-header-with-button', [
        'headerName' => 'Задачи',
        'buttonLabel' => 'Новая задача',
        'buttonRoute' => route('tasks.create'),
        'havePermission' => true,
    ])

    @include('partials.messages')
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        @if (request()->get('cycling') == false)
                            <a href="{{ route('tasks.index') }}?cycling=1&reviewed={{ request()->get('reviewed') ? 1 : 0 }}">
                                Исходники
                                циклических задач (:TODO: UI)
                            </a>
                        @else
                            <a href="{{ route('tasks.index') }}?cycling=0&reviewed={{ request()->get('reviewed') ? 1 : 0 }}">
                                Обычные
                                задачи (:TODO: UI)
                            </a>
                        @endif

                        @if (request()->get('reviewed') == false)
                            <a href="{{ route('tasks.index') }}?cycling={{ request()->get('cycling') ? 1 : 0 }}&reviewed=1">
                                Завершенные
                                задачи (:TODO: UI)
                            </a>
                        @else
                            <a href="{{ route('tasks.index') }}?cycling={{ request()->get('cycling') ? 1 : 0 }}&reviewed=0">
                                Незавершенные
                                задачи (:TODO: UI)
                            </a>
                        @endif
                    </div>
                    <div class="table">
                        <table id="tasksTable" class="table dataTable">
                            <thead>
                                <tr>
                                    <th>Название</th>
                                    <th>Дата создания</th>
                                    <th></th>
                                    <th style=""></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- delete modal section --}}
    @include('tasks.index.deleteModal')
@endsection


@push('js')
    @include('tasks.index.script')
@endpush
