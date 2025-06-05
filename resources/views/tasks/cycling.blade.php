@extends('layouts.app')
@section('content')
    @include('modules.page-header-with-button', [
        'headerName' => 'Циклические задачи',
        'buttonLabel' => 'Назад к задачам',
        'buttonRoute' => route('tasks.index'),
        'havePermission' => true,
    ])

    @include('partials.messages')
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="table">
                        <table id="cyclingTasksTable" class="table dataTable">
                            <thead>
                                <tr>
                                    <th>Название задачи</th>
                                    <th>Цикл (дней)</th>
                                    <th>Ответственный</th>
                                    <th>Соисполнитель</th>
                                    <th>Приоритет</th>
                                    <th>Дата создания</th>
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
    @include('tasks.cycling.deleteModal')
@endsection

@push('js')
    @include('tasks.cycling.script')
@endpush
