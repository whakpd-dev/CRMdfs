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

    <div class="row h-100">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body d-flex flex-column h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title">Структура подразделений</h6>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('subdivisions.export-pdf') }}" target="_blank" class="btn btn-sm btn-outline-primary mr-2" title="Экспорт в PDF">
                                <i data-feather="file-text" class="icon-xs mr-1"></i> PDF
                            </a>
                            <!-- Zoom Controls -->
                            <div class="btn-group" role="group" aria-label="Zoom controls">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="zoom-out-btn"
                                    title="Уменьшить">
                                    <i data-feather="zoom-out" class="icon-xs"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="zoom-reset-btn"
                                    title="Сбросить">
                                    <span id="current-zoom">100%</span>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="zoom-in-btn"
                                    title="Увеличить">
                                    <i data-feather="zoom-in" class="icon-xs"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Tree Container with Scroll -->
                    <div style="overflow-x: auto; overflow-y: visible; height: 100%;">
                        <div id="subdivision-tree" style="transition: transform 0.2s ease;"></div>
                    </div>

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
    @include('subdivisions.modals.move')

@endsection

@push('css')
    <style>
        /* Node styling */
        .subdivision-node {
            position: relative;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        /* Node hover effect for nodes with children */
        .subdivision-node.has-children:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        /* Chevron indicator - show on all nodes with children */
        .subdivision-node.has-children::after {
            content: '▼';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 12px;
            /* font-weight: bold; */
            color: #000;
            animation: bounce 1s infinite;
            transition: all 0.7s ease;
            z-index: 10;
        }

        /* Hover effect for chevron */
        .subdivision-node.has-children:hover::after {
            transform: translateX(-50%) scale(1.2);
        }

        /* Bounce animation for collapsed indicator */
        @keyframes bounce {

            0%,
            100% {
                transform: translateX(-50%) translateY(0);
            }

            50% {
                transform: translateX(-50%) translateY(-3px);
            }
        }

        /* Zoom controls styling */
        #current-zoom {
            min-width: 45px;
            display: inline-block;
            text-align: center;
            font-size: 12px;
        }

        /* Tree container improvements */
        #subdivision-tree {
            min-height: 400px;
            padding: 20px;
            width: 100%;
            transform-origin: 0 0;
            /* Required for Panzoom */
        }

        /* Panzoom parent container */
        #subdivision-tree-wrapper {
            overflow: hidden;
            position: relative;
        }

        /* Icon positioning improvements */
        .plus-icon,
        .eye-icon,
        .move-icon {
            z-index: 10;
            pointer-events: auto;
        }

        /* Move icon specific styling - left bottom corner */
        .move-icon {
            position: absolute;
            bottom: -10px;
            left: -10px;
            width: 20px;
            height: 20px;
            background-color: #f59e0b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .move-icon:hover {
            background-color: #d97706;
            transform: scale(1.1);
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.15);
        }

        .move-icon i {
            color: white;
            width: 14px;
            height: 14px;
        }

        /* Hide Treant.js default collapse switches visually but keep them functional */
        .collapse-switch {
            position: absolute !important;
            left: -9999px !important;
            width: 20px !important;
            height: 20px !important;
        }

        /* Node pointer events */
        .node {
            pointer-events: auto;
        }
    </style>
@endpush

@push('js')
    <!-- Panzoom library for zoom/pan functionality -->
    <script src="{{ customAsset('admin/js/panzoom.min.js') }}"></script>

    <script>
        // Pass data from PHP to JavaScript
        window.subdivisionTreeData = @json($treeData);
    </script>
    @include('subdivisions.scripts.tree')
@endpush
