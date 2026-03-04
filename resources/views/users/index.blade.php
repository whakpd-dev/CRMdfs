@extends('layouts.app')
@section('title', 'Пользователи')
@section('content')
    @include('modules.page-header-with-button', [
        'headerName' => 'Пользователи',
        'buttonLabel' => 'Новый пользователь',
        'buttonRoute' => route('users.create'),
        'havePermission' => isset($isAdmin) && $isAdmin,
    ])

    @include('partials.messages')
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">

                    @include('users.index.filter')

                    <div class="table">
                        <table id="administratorsTable" class="table dataTable">
                            <thead>
                                <tr>
                                    <th>ФИО</th>
                                    {{-- <th>Логин</th> --}}
                                    <th>Роль</th>
                                    <th>Статус</th>
                                    <th>Telegram</th>
                                    <th>Дата создания</th>
                                    <th>Индивидуальные настройки</th>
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
    @include('users.index.deleteModal')
@endsection


@push('js')
    @include('users.index.script')
@endpush
@push('css')
    <style>
        #administratorsTable_filter {
            display: flex;
        }

        #administratorsTable_filter label {
            flex: 1;
            justify-content: end;
            display: flex !important;
        }

        #administratorsTable_filter input {
            flex: 0.5;
        }
    </style>
@endpush
