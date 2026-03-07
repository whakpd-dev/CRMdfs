@extends('layouts.app')

@section('title', 'Аналитика')

@section('content')
    <div class="">
        <h4 class="mb-3">Аналитика</h4>

        <div class="row mb-3">
            <div class="col-12 col-md-4 mb-2 mb-md-0">
                <div class="period-range-wrapper">
                    <input type="text" id="period-range" class="form-control" placeholder="Выберите период" readonly>
                    <button type="button" id="period-clear" class="period-clear-btn" title="Очистить период"
                        aria-label="Очистить период">×</button>
                </div>
                <input type="hidden" id="from-date">
                <input type="hidden" id="to-date">
            </div>
            <div class="col-12 col-md-3 mb-2 mb-md-0">
                <select id="employee-filter" class="form-select select2">
                    <option value="">Все сотрудники</option>
                    @foreach ($employees as $u)
                        <option value="{{ $u->id }}">{{ $u->surname }} {{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3 mb-2 mb-md-0">
                <select id="department-filter" class="form-select select2">
                    <option value="">Все доски задач</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Metric Cards --}}
        <div class="row mb-4" id="analytics-metrics">
            <div class="col-6 col-md-3 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <h2 class="mb-1 font-weight-bold text-primary" id="metric-total">—</h2>
                        <p class="text-muted mb-0">Всего задач</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <h2 class="mb-1 font-weight-bold text-success" id="metric-completed">—</h2>
                        <p class="text-muted mb-0">Выполнено</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <h2 class="mb-1 font-weight-bold text-danger" id="metric-overdue">—</h2>
                        <p class="text-muted mb-0">Просрочено</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <h2 class="mb-1 font-weight-bold" id="metric-pct" style="color: #6f42c1;">—</h2>
                        <p class="text-muted mb-0">% выполнения</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Charts --}}
        <div class="row mb-4">
            <div class="col-12 col-md-6 mb-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title">Распределение задач</h6>
                        <canvas id="analyticsPieChart" height="220"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 mb-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title">Задачи по сотрудникам</h6>
                        <canvas id="analyticsBarChart" height="220"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive" id="analytics-table-wrapper">
            {{-- Table will be injected here via AJAX --}}
        </div>
    </div>
@endsection


@push('css')
    <style>
        .select2-selection__clear {
            right: 20px !important;
            z-index: 12;
            font-size: 22px;
            top: 2px;
            color: #666c8a;
        }

        .period-range-wrapper {
            position: relative;
        }

        .period-range-wrapper .form-control {
            padding-right: 2rem;
        }

        .period-clear-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            line-height: 16px;
            cursor: pointer;
            display: none;
            font-weight: bold;
            font-size: 22px;
            color: #666c8a;
            -webkit-font-smoothing: antialiased;
        }

        .period-clear-btn:hover {
            color: #343a40;
        }

        .period-clear-btn:focus {
            outline: none;
        }

        #analytics-metrics .card {
            border-radius: 12px;
            transition: transform 0.15s ease;
        }
        #analytics-metrics .card:hover {
            transform: translateY(-2px);
        }

        /* ---- Analytics mobile: card-based layout ---- */
        @media (max-width: 767px) {
            #analytics-table-wrapper {
                overflow: visible;
            }

            #employee-filter,
            #department-filter,
            #period-range {
                min-height: 42px;
                border-radius: 10px;
            }

            .select2-container {
                width: 100% !important;
            }

            #analyticsPieChart,
            #analyticsBarChart {
                max-height: 250px;
            }

            /* Hide table headers completely */
            .analytics-table thead {
                display: none;
            }

            .analytics-table colgroup {
                display: none;
            }

            .analytics-table {
                border: none;
                border-collapse: separate;
                border-spacing: 0 10px;
            }

            .analytics-table tbody tr {
                display: block;
                padding: 14px;
                margin-bottom: 10px;
                border: 1px solid #eee;
                border-radius: 14px;
                background: #fff;
                box-shadow: 0 1px 4px rgba(0,0,0,0.05);
            }

            .analytics-table tbody td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 5px 0;
                border: none;
                font-size: 0.9rem;
                text-align: right;
            }

            .analytics-table tbody td::before {
                font-weight: 500;
                color: #666;
                text-align: left;
                flex-shrink: 0;
                margin-right: 12px;
                font-size: 0.85rem;
            }

            .analytics-table tbody td:nth-child(1) {
                display: block;
                text-align: left;
                font-weight: 700;
                font-size: 1rem;
                padding-bottom: 8px;
                margin-bottom: 6px;
                border-bottom: 1px solid #f0f0f0;
            }
            .analytics-table tbody td:nth-child(1)::before { content: none; }
            .analytics-table tbody td:nth-child(2)::before { content: 'Всего задач'; }
            .analytics-table tbody td:nth-child(3)::before { content: 'В срок'; }
            .analytics-table tbody td:nth-child(3) { background: #e8f5e9; border-radius: 6px; padding: 5px 8px; margin-bottom: 2px; }
            .analytics-table tbody td:nth-child(4)::before { content: 'В срок %'; }
            .analytics-table tbody td:nth-child(4) { background: #e8f5e9; border-radius: 6px; padding: 5px 8px; margin-bottom: 4px; }
            .analytics-table tbody td:nth-child(5)::before { content: 'Просроч. <1 дн'; }
            .analytics-table tbody td:nth-child(5) { background: #fff8e1; border-radius: 6px; padding: 5px 8px; margin-bottom: 2px; }
            .analytics-table tbody td:nth-child(6)::before { content: 'Просроч. <1 дн %'; }
            .analytics-table tbody td:nth-child(6) { background: #fff8e1; border-radius: 6px; padding: 5px 8px; margin-bottom: 4px; }
            .analytics-table tbody td:nth-child(7)::before { content: 'Просроч. >1 дн'; }
            .analytics-table tbody td:nth-child(7) { background: #fff3e0; border-radius: 6px; padding: 5px 8px; margin-bottom: 2px; }
            .analytics-table tbody td:nth-child(8)::before { content: 'Просроч. >1 дн %'; }
            .analytics-table tbody td:nth-child(8) { background: #fff3e0; border-radius: 6px; padding: 5px 8px; margin-bottom: 4px; }
            .analytics-table tbody td:nth-child(9)::before { content: 'Открытые'; }
            .analytics-table tbody td:nth-child(9) { background: #e3f2fd; border-radius: 6px; padding: 5px 8px; margin-bottom: 2px; }
            .analytics-table tbody td:nth-child(10)::before { content: 'Открытые %'; }
            .analytics-table tbody td:nth-child(10) { background: #e3f2fd; border-radius: 6px; padding: 5px 8px; margin-bottom: 4px; }
            .analytics-table tbody td:nth-child(11)::before { content: 'Откр. с проср.'; }
            .analytics-table tbody td:nth-child(11) { background: #ffebee; border-radius: 6px; padding: 5px 8px; margin-bottom: 2px; }
            .analytics-table tbody td:nth-child(12)::before { content: 'Откр. с проср. %'; }
            .analytics-table tbody td:nth-child(12) { background: #ffebee; border-radius: 6px; padding: 5px 8px; margin-bottom: 4px; }
            .analytics-table tbody td:nth-child(13)::before { content: 'Отклонено'; }
            .analytics-table tbody td:nth-child(13) { background: #fce4ec; border-radius: 6px; padding: 5px 8px; margin-bottom: 2px; }
            .analytics-table tbody td:nth-child(14)::before { content: 'Отклонено %'; }
            .analytics-table tbody td:nth-child(14) { background: #fce4ec; border-radius: 6px; padding: 5px 8px; margin-bottom: 4px; }
            .analytics-table tbody td:nth-child(15)::before { content: 'Ожидание'; }
            .analytics-table tbody td:nth-child(15) { background: #fff8e1; border-radius: 6px; padding: 5px 8px; margin-bottom: 2px; }
            .analytics-table tbody td:nth-child(16)::before { content: 'Ожидание %'; }
            .analytics-table tbody td:nth-child(16) { background: #fff8e1; border-radius: 6px; padding: 5px 8px; margin-bottom: 2px; }
        }
    </style>
@endpush

@push('js')
    <script src="{{ customAsset('js/analytics.js') }}"></script>
    <script src="{{ customAsset('js/analytics-chart.js') }}"></script>
@endpush
