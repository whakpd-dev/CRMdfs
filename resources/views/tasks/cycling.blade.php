@extends('layouts.app')
@section('title', 'Циклические задачи')
@section('content')
    @include('modules.page-header-with-button', [
        'headerName' => 'Циклические задачи',
        'buttonLabel' => 'Создать задачу',
        'buttonRoute' => route('tasks.create'),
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

                    <div class="row mb-3 g-2" id="cycling-filters">
                        <div class="col-6 col-md-6 col-xl-2 mb-2">
                            <select id="cycling-filter-responsible" class="form-control select2" data-placeholder="Все ответственные">
                                <option value="">Все ответственные</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-6 col-xl-2 mb-2">
                            <select id="cycling-filter-creator" class="form-control select2" data-placeholder="Все постановщики">
                                <option value="">Все постановщики</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-6 col-xl-2 mb-2">
                            <select id="cycling-filter-priority" class="form-control select2">
                                <option value="">Все приоритеты</option>
                                <option value="low">Низкий</option>
                                <option value="medium">Средний</option>
                                <option value="high">Высокий</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-6 col-xl-2 mb-2">
                            <select id="cycling-filter-mode" class="form-control select2">
                                <option value="">Все режимы</option>
                                <option value="every_n_days">Каждые N дней</option>
                                <option value="on_month_days">Дни месяца</option>
                                <option value="on_specific_dates">Конкретные даты</option>
                                <option value="from_1c_schedule">По графику 1С</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-6 col-xl-2 mb-2">
                            <select id="cycling-filter-period" class="form-control select2">
                                <option value="">Все периоды</option>
                                <option value="active_today">Активны сегодня</option>
                                <option value="inactive_today">Не активны сегодня</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-6 col-xl-2 mb-2">
                            <select id="cycling-filter-subdivision" class="form-control select2">
                                <option value="">Все подразделения</option>
                                @foreach($subdivisions ?? [] as $subdivision)
                                    <option value="{{ $subdivision->id }}">{{ $subdivision->ancestor_names }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-xl-4 mb-2 d-flex align-items-end">
                            <button type="button" class="btn btn-outline-secondary btn-block" id="cycling-filters-reset">Сбросить фильтры</button>
                        </div>
                    </div>

                    <div class="alert alert-light border small mb-3" role="note">
                        <strong>По графику 1С:</strong> в колонке «Назначение» зелёным блоком показано <em>правило</em> (должность и филиал <strong>смены в 1С</strong>).
                        Список людей ниже — кого вы отметили в шаблоне; реальные экземпляры задач создаются только у тех, у кого в 1С есть рабочая смена на этом филиале в нужный день.
                    </div>

                    <div class="table-responsive">
                        <table id="cyclingTasksTable" class="table dataTable">
                            <thead>
                                <tr>
                                    <th>Название задачи</th>
                                    <th>Расписание</th>
                                    <th>Назначение</th>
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

@push('css')
<style>
#cycling-scope-tabs .btn-outline-primary.active {
    background-color: var(--primary, #4f84c4);
    border-color: var(--primary, #4f84c4);
    color: #fff !important;
}
#cycling-scope-tabs .btn-outline-primary:hover:not(.active) {
    color: var(--primary, #4f84c4);
    background-color: transparent;
}

/* ---- Mobile card view for cycling tasks ---- */
@media (max-width: 767px) {
    /* Scope tabs: full-width pills */
    #cycling-scope-tabs {
        display: flex;
        width: 100%;
        gap: 6px;
    }
    #cycling-scope-tabs .btn {
        flex: 1;
        border-radius: 12px !important;
        min-height: 44px;
        font-size: 0.9rem;
        font-weight: 500;
    }

    /* DataTable controls */
    #cyclingTasksTable_wrapper .dataTables_length {
        margin-bottom: 8px;
    }
    #cyclingTasksTable_filter {
        display: block !important;
        margin-bottom: 12px;
    }
    #cyclingTasksTable_filter label {
        display: flex !important;
    }
    #cyclingTasksTable_filter input {
        flex: 1;
        min-height: 44px;
        border-radius: 12px;
        font-size: 15px;
        border: 1.5px solid #e0e0e0;
    }

    /* Hide table header */
    #cyclingTasksTable thead {
        display: none;
    }

    #cyclingTasksTable {
        border: none;
    }

    /* Each row = card */
    #cyclingTasksTable tbody tr {
        display: flex;
        flex-direction: column;
        padding: 14px 14px 10px;
        margin-bottom: 10px;
        border: none;
        border-radius: 16px;
        background: #f8fafc;
        box-shadow: 0 1px 6px rgba(0,0,0,0.06);
    }

    #cyclingTasksTable tbody td {
        display: block;
        border: none;
        padding: 0;
        font-size: 0.9rem;
    }

    /* Col 0: Название — full width, title style */
    #cyclingTasksTable tbody td:nth-child(1) {
        font-weight: 600;
        font-size: 1rem;
        line-height: 1.4;
        margin-bottom: 8px;
        padding-bottom: 8px;
        border-bottom: 1px solid #e8ecf0;
        word-break: break-word;
    }
    #cyclingTasksTable tbody td:nth-child(1) a {
        color: #222;
        text-decoration: none;
    }

    /* Col 1: Расписание */
    #cyclingTasksTable tbody td:nth-child(2) {
        display: flex;
        align-items: baseline;
        color: #555;
        font-size: 0.85rem;
        margin-bottom: 8px;
        padding: 6px 10px;
        background: #eef6ff;
        border-radius: 8px;
    }
    #cyclingTasksTable tbody td:nth-child(2)::before {
        content: '🔄';
        margin-right: 6px;
        flex-shrink: 0;
    }

    /* Col 2: Назначение (правило 1С / ответственный) */
    #cyclingTasksTable tbody td:nth-child(3) {
        display: flex;
        align-items: flex-start;
        flex-wrap: wrap;
        font-size: 0.88rem;
        color: #444;
        margin-bottom: 8px;
        line-height: 1.45;
    }
    #cyclingTasksTable tbody td:nth-child(3)::before {
        content: 'Назначение: ';
        color: #888;
        font-size: 0.82rem;
        margin-right: 4px;
        flex-shrink: 0;
    }

    /* Col 3: Наблюдатели — hide */
    #cyclingTasksTable tbody td:nth-child(4) {
        display: none !important;
    }

    /* Col 4: Приоритет */
    #cyclingTasksTable tbody td:nth-child(5) {
        margin-bottom: 10px;
    }
    #cyclingTasksTable tbody td:nth-child(5) .badge {
        font-size: 0.8rem;
        padding: 4px 12px;
        border-radius: 8px;
    }

    /* Col 5: Дата создания — hide */
    #cyclingTasksTable tbody td:nth-child(6) {
        display: none !important;
    }

    /* Col 6: Actions — bottom of card, horizontal row */
    #cyclingTasksTable tbody td:nth-child(7) {
        padding-top: 8px;
        margin-top: 4px;
        border-top: 1px solid #e8ecf0;
    }
    #cyclingTasksTable tbody td:nth-child(7) .d-flex {
        justify-content: flex-end;
        gap: 8px;
    }
    #cyclingTasksTable tbody td:nth-child(7) .btn {
        min-width: 40px;
        min-height: 40px;
        padding: 6px 8px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Pagination */
    #cyclingTasksTable_wrapper .dataTables_paginate {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 16px;
    }
    #cyclingTasksTable_wrapper .dataTables_paginate .paginate_button {
        padding: 8px 14px;
        border-radius: 10px;
        min-height: 40px;
    }
    #cyclingTasksTable_wrapper .dataTables_info {
        text-align: center;
        font-size: 0.85rem;
        margin-top: 8px;
    }
}
</style>
@endpush

@push('js')
    @include('tasks.cycling.script')
@endpush
