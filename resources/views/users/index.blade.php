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

                    <div class="table-responsive">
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
                            <tbody>                            </tbody>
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

        /* ---- Mobile card view for users table ---- */
        @media (max-width: 767px) {
            #administratorsTable_wrapper .dataTables_length {
                margin-bottom: 8px;
            }

            #administratorsTable_filter {
                display: block !important;
                margin-bottom: 12px;
            }

            #administratorsTable_filter label {
                display: flex !important;
                justify-content: stretch;
            }

            #administratorsTable_filter input {
                flex: 1;
                min-height: 42px;
                border-radius: 10px;
                font-size: 15px;
            }

            #administratorsTable thead {
                display: none;
            }

            #administratorsTable tbody tr {
                display: flex;
                flex-wrap: wrap;
                padding: 14px;
                margin-bottom: 10px;
                border: 1px solid #eee;
                border-radius: 14px;
                background: #fff;
                box-shadow: 0 1px 4px rgba(0,0,0,0.05);
                position: relative;
            }

            #administratorsTable tbody td {
                display: block;
                border: none;
                padding: 2px 0;
                font-size: 0.9rem;
            }

            /* Column 0: ФИО — full width, bold, as heading */
            #administratorsTable tbody td:nth-child(1) {
                flex: 0 0 100%;
                font-weight: 600;
                font-size: 1rem;
                margin-bottom: 6px;
                padding-bottom: 6px;
                border-bottom: 1px solid #f0f0f0;
            }

            /* Column 1: Роль — inline */
            #administratorsTable tbody td:nth-child(2) {
                flex: 1 1 auto;
            }

            /* Column 2: Статус — inline */
            #administratorsTable tbody td:nth-child(3) {
                flex: 0 0 auto;
                margin-left: 8px;
            }

            /* Column 3: Telegram — hide */
            #administratorsTable tbody td:nth-child(4) {
                display: none !important;
            }

            /* Column 4: Дата создания — full width, muted */
            #administratorsTable tbody td:nth-child(5) {
                flex: 0 0 100%;
                color: #888;
                font-size: 0.8rem;
                margin-top: 6px;
            }

            #administratorsTable tbody td:nth-child(5)::before {
                content: 'Создан: ';
            }

            /* Column 5: Инд. настройки — hide */
            #administratorsTable tbody td:nth-child(6) {
                display: none !important;
            }

            /* Column 6: More button — absolute top-right */
            #administratorsTable tbody td:nth-child(7) {
                position: absolute;
                top: 12px;
                right: 10px;
                flex: 0 0 auto;
                padding: 0;
            }

            #administratorsTable tbody td:nth-child(7) .btn {
                min-width: 40px;
                min-height: 40px;
            }

            /* Pagination */
            #administratorsTable_wrapper .dataTables_paginate {
                display: flex;
                justify-content: center;
                flex-wrap: wrap;
                gap: 4px;
                margin-top: 12px;
            }

            #administratorsTable_wrapper .dataTables_paginate .paginate_button {
                padding: 8px 14px;
                border-radius: 8px;
                min-height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            #administratorsTable_wrapper .dataTables_info {
                text-align: center;
                font-size: 0.85rem;
                margin-top: 8px;
            }

            /* Table border removed */
            #administratorsTable {
                border: none;
            }

            #administratorsTable tbody td {
                border-top: none;
            }
        }
    </style>
@endpush
