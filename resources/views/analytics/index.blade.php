@extends('layouts.app')

@section('title', 'Аналитика')

@section('content')
    <div class="">
        <h4 class="mb-3">Аналитика</h4>

        <div class="row mb-3">
            <div class="col-md-4">
                {{-- Month range picker --}}
                <div class="period-range-wrapper">
                    <input type="text" id="period-range" class="form-control" placeholder="Выберите период" readonly>
                    <button type="button" id="period-clear" class="period-clear-btn" title="Очистить период"
                        aria-label="Очистить период">×</button>
                </div>
                <input type="hidden" id="from-date">
                <input type="hidden" id="to-date">
            </div>
            <div class="col-md-3">
                {{-- Employee dropdown will be replaced with searchable select later --}}
                <select id="employee-filter" class="form-select select2">
                    <option value="">Все сотрудники</option>
                    @foreach ($employees as $u)
                        <option value="{{ $u->id }}">{{ $u->surname }} {{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                {{-- Department dropdown --}}
                <select id="department-filter" class="form-select select2">
                    <option value="">Все доски задач</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="table-responsive" id="analytics-table-wrapper">
            {{-- Table will be injected here via AJAX --}}
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <canvas id="analyticsPieChart" height="180"></canvas>
            </div>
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
    </style>
@endpush

@push('js')
    <script src="{{ customAsset('js/analytics.js') }}"></script>
    <script src="{{ customAsset('js/analytics-chart.js') }}"></script>
@endpush
