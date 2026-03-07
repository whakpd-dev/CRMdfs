@extends('layouts.app')
@section('title', 'Роли')
@section('content')
    @include('modules.page-header-with-button', [
        'headerName' => 'Управление ролями',
        'buttonLabel' => 'Новая роль',
        'buttonRoute' => route('roles.create'),
        'havePermission' => auth()->user()->can('create_roles') || auth()->user()->hasRole('Super-Admin'),
    ])
    @include('partials.messages')

    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    @include('roles.index.filter')
                    <div class="table-responsive">
                        <table id="rolesTable" class="table dataTable">
                            <thead>
                                <tr>
                                    <th>Название</th>
                                    <th>Права доступа</th>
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

    @include('roles.index.deleteModal')
@endsection

@push('js')
    @include('roles.index.script')
@endpush
