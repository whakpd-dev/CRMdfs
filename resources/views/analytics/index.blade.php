@extends('layouts.app')

@section('title', 'Аналитика')

@section('content')
    <div class="">
        <h4 class="mb-3">Аналитика</h4>

        <div class="row mb-3">
            <div class="col-md-4">
                {{-- Month range picker --}}
                <input type="text" id="period-range" class="form-control" placeholder="Выберите период" readonly>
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
                    <option value="">Все отделы</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div id="analytics-table-wrapper">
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
    </style>
@endpush

@push('js')
    <script src="{{ customAsset('js/analytics.js') }}"></script>
    <script src="{{ customAsset('js/analytics-chart.js') }}"></script>
@endpush
