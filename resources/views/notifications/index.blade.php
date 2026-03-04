@extends('layouts.app')
@section('title', 'Уведомления')

@section('content')
    {{-- Page header without button --}}
    @include('modules.page-header', [
        'mainHeader'  => 'Уведомления',
        'parentPath'  => null,
        'parentPage'  => null,
        'currentPage' => null,
    ])

    @include('partials.messages')

    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="notificationsTable" class="table dataTable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Текст</th>
                                    <th>Статус</th>
                                    <th>Дата</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    @include('notifications.index.script')
@endpush
