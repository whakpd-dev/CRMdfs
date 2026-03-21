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
                margin-bottom: 12px;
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

            #administratorsTable_wrapper .table-responsive {
                overflow-x: hidden;
                padding: 0 4px;
            }

            #administratorsTable {
                width: 100% !important;
            }

            #administratorsTable tbody {
                display: block;
                width: 100%;
            }

            #administratorsTable tbody tr {
                display: block;
                padding: 14px 16px;
                margin-bottom: 12px;
                border: none;
                border-radius: 12px;
                background: #fff;
                box-shadow: 0 1px 4px rgba(0,0,0,0.1);
                position: relative;
                width: 100% !important;
                max-width: 100%;
                box-sizing: border-box;
            }

            #administratorsTable tbody td {
                display: block;
                border: none;
                padding: 0;
                font-size: 0.9rem;
                white-space: normal;
                word-break: break-word;
                width: 100%;
            }

            /* Column 0: ФИО — name in bold with menu button space */
            #administratorsTable tbody td:nth-child(1) {
                font-weight: 600;
                font-size: 1rem;
                color: #1a1a1a;
                margin-bottom: 8px;
                padding-right: 44px;
                line-height: 1.3;
            }

            /* Column 1: Роль + Статус — inline together */
            #administratorsTable tbody td:nth-child(2) {
                margin-bottom: 10px;
            }

            #administratorsTable tbody td:nth-child(2) > div {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                align-items: center;
            }

            #administratorsTable tbody td:nth-child(2) .badge {
                font-size: 0.75rem;
                padding: 4px 10px;
                border-radius: 6px;
                background-color: #e9ecef;
                color: #495057;
                font-weight: 500;
                white-space: nowrap;
            }

            /* Column 2: Статус — inline with roles */
            #administratorsTable tbody td:nth-child(3) {
                display: inline !important;
                position: static;
                width: auto;
            }

            #administratorsTable tbody td:nth-child(3) > div {
                display: inline-block;
            }

            #administratorsTable tbody td:nth-child(3) .badge {
                font-size: 0.7rem;
                padding: 3px 8px;
                border-radius: 12px;
                font-weight: 500;
            }

            /* Column 3: Telegram — hide */
            #administratorsTable tbody td:nth-child(4) {
                display: none !important;
            }

            /* Column 4: Дата создания — at bottom */
            #administratorsTable tbody td:nth-child(5) {
                color: #888;
                font-size: 0.8rem;
                padding-top: 8px;
                border-top: 1px solid #f0f0f0;
            }

            #administratorsTable tbody td:nth-child(5)::before {
                content: 'Создан: ';
            }

            /* Column 5: Инд. настройки — hide */
            #administratorsTable tbody td:nth-child(6) {
                display: none !important;
            }

            /* Column 6: More button — absolute top right */
            #administratorsTable tbody td:nth-child(7) {
                position: absolute;
                top: 10px;
                right: 8px;
                width: auto;
            }

            #administratorsTable tbody td:nth-child(7) .btn {
                width: 32px;
                height: 32px;
                padding: 0;
                border-radius: 6px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            /* Pagination */
            #administratorsTable_wrapper .dataTables_paginate {
                display: flex;
                justify-content: center;
                flex-wrap: wrap;
                gap: 4px;
                margin-top: 16px;
            }

            #administratorsTable_wrapper .dataTables_paginate .paginate_button {
                padding: 8px 12px;
                border-radius: 8px;
                min-height: 36px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 0.85rem;
            }

            #administratorsTable_wrapper .dataTables_info {
                text-align: center;
                font-size: 0.8rem;
                margin-top: 8px;
            }

            /* Table border removed */
            #administratorsTable {
                border: none;
                background: transparent;
            }

            #administratorsTable tbody td {
                border-top: none;
            }
        }
    </style>
@endpush
