@extends('layouts.app')
@section('title', 'Циклические задачи')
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
                    <div class="mb-3">
                        <div class="btn-group" role="group" id="cycling-scope-tabs">
                            <button type="button" class="btn btn-outline-primary active" data-scope="my">Мои</button>
                            @if(auth()->user()->hasRole('Руководитель отдела') || auth()->user()->hasRole('Руководитель компании') || auth()->user()->hasRole('Super-Admin') || auth()->user()->hasRole('Администратор'))
                            <button type="button" class="btn btn-outline-primary" data-scope="subordinates">Мои сотрудники</button>
                            @endif
                            @if(auth()->user()->hasRole('Super-Admin') || auth()->user()->hasRole('Администратор'))
                            <button type="button" class="btn btn-outline-primary" data-scope="all">Все</button>
                            @endif
                        </div>
                    </div>
                    <div class="table">
                        <table id="cyclingTasksTable" class="table dataTable">
                            <thead>
                                <tr>
                                    <th>Название задачи</th>
                                    <th>Расписание</th>
                                    <th>Ответственный</th>
                                    <th>Наблюдатели</th>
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
