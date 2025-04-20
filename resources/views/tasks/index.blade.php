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

                    <div class="table">
                        <table id="tasksTable" class="table dataTable">
                            <thead>
                                <tr>
                                    <th>Название</th>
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
