@extends('layouts.app')

@section('title', 'Подразделения')

@section('content')
    <div class="d-flex justify-content-between align-items-center">
        <nav class="page-breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('index') }}">Главная</a></li>
                <li class="breadcrumb-item active" aria-current="page">Подразделения</li>
            </ol>
        </nav>
    </div>

    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title">Структура подразделений</h6>
                        <div>
                            @if (!$canCreateLevel2)
                                <small class="text-danger">Достигнуто максимальное количество подразделений второго уровня
                                    (29)</small>
                            @endif
                        </div>
                    </div>

                    <!-- Tree Container -->
                    <div id="subdivision-tree"></div>

                    <!-- Loading Indicator -->
                    <div id="tree-loading" class="text-center py-4" style="display: none;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Загрузка...</span>
                        </div>
                        <p class="mt-2">Загрузка структуры подразделений...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('subdivisions.modals.create')
    @include('subdivisions.modals.edit')
    @include('subdivisions.modals.delete')
    @include('subdivisions.modals.details')

@endsection

@push('js')
    <script>
        // Pass data from PHP to JavaScript
        window.subdivisionTreeData = @json($treeData);
        window.canCreateLevel2 = @json($canCreateLevel2);
    </script>
    @include('subdivisions.scripts.tree')
@endpush
