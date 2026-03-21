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
                        <h6 class="card-title mb-0">Структура подразделений</h6>
                        <div class="d-flex align-items-center">
                            <div class="btn-group mr-2" role="group">
                                <a href="?view=list" class="btn btn-sm {{ ($view ?? 'list') === 'list' ? 'btn-primary' : 'btn-outline-secondary' }}" title="Список">
                                    <i data-feather="list" class="icon-xs"></i>
                                </a>
                                <a href="?view=tree" class="btn btn-sm {{ ($view ?? 'list') === 'tree' ? 'btn-primary' : 'btn-outline-secondary' }}" title="Дерево">
                                    <i data-feather="git-branch" class="icon-xs"></i>
                                </a>
                            </div>
                            <a href="{{ route('subdivisions.export-pdf') }}" target="_blank" class="btn btn-sm btn-outline-primary" title="PDF">
                                <i data-feather="file-text" class="icon-xs"></i>
                            </a>
                            @if(($view ?? 'list') === 'tree')
                            <button type="button" class="btn btn-sm btn-outline-secondary ml-2" id="zoom-fit-btn" title="Вписать в экран">
                                <i data-feather="maximize" class="icon-xs"></i>
                            </button>
                            <div class="btn-group ml-1" role="group">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="zoom-out-btn"><i data-feather="zoom-out" class="icon-xs"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="zoom-reset-btn"><span id="current-zoom">100%</span></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="zoom-in-btn"><i data-feather="zoom-in" class="icon-xs"></i></button>
                            </div>
                            @endif
                        </div>
                    </div>

                    @if(($view ?? 'list') === 'list')
                    {{-- LIST VIEW --}}
                    <div class="mb-2">
                        <button class="btn btn-xs btn-outline-secondary mr-1" id="expand-all-btn">Развернуть всё</button>
                        <button class="btn btn-xs btn-outline-secondary" id="collapse-all-btn">Свернуть всё</button>
                        <span class="text-muted ml-2" style="font-size: 12px;">
                            Всего: {{ $listData->count() }} сетей, 
                            {{ $listData->sum(fn($s) => $s->children->count() + $s->children->sum(fn($c) => $c->children->count())) }} подразделений
                        </span>
                    </div>
                    <div class="subdivision-list">
                        @foreach($listData as $root)
                        @php
                            $rootTotalUsers = $root->users_count;
                            foreach ($root->children as $ch) {
                                $rootTotalUsers += $ch->users_count;
                                foreach ($ch->children as $ch2) {
                                    $rootTotalUsers += $ch2->users_count;
                                    foreach ($ch2->children as $ch3) { $rootTotalUsers += $ch3->users_count; }
                                }
                            }
                        @endphp
                        <div class="sub-item level-1" data-id="{{ $root->id }}">
                            <div class="sub-row {{ $root->children->count() ? 'has-children' : '' }}" data-toggle-children>
                                <span class="sub-toggle">
                                    @if($root->children->count())
                                        <i data-feather="chevron-right" class="icon-xs toggle-icon"></i>
                                    @else
                                        <span style="width:14px;display:inline-block;"></span>
                                    @endif
                                </span>
                                <span class="sub-color" style="background: {{ $root->color ?? '#FFD700' }};"></span>
                                <span class="sub-name fw-bold">{{ $root->name }}</span>
                                <span class="sub-meta">
                                    <span class="badge badge-light text-dark">{{ $rootTotalUsers }} чел.</span>
                                    @if($root->children->count())
                                        <span class="text-muted" style="font-size:11px;">{{ $root->children->count() }} подразд.</span>
                                    @endif
                                </span>
                                <span class="sub-actions">
                                    <a href="javascript:;" class="eye-icon-list text-muted" data-subdivision-id="{{ $root->id }}" title="Детали"><i data-feather="eye" class="icon-xs"></i></a>
                                </span>
                            </div>
                            @if($root->children->count())
                            <div class="sub-children" style="display:none;">
                                @foreach($root->children as $child)
                                @php
                                    $childTotal = $child->users_count;
                                    foreach ($child->children as $ch2) {
                                        $childTotal += $ch2->users_count;
                                        foreach ($ch2->children as $ch3) { $childTotal += $ch3->users_count; }
                                    }
                                @endphp
                                <div class="sub-item level-2" data-id="{{ $child->id }}">
                                    <div class="sub-row {{ $child->children->count() ? 'has-children' : '' }}" data-toggle-children>
                                        <span class="sub-toggle">
                                            @if($child->children->count())
                                                <i data-feather="chevron-right" class="icon-xs toggle-icon"></i>
                                            @else
                                                <span style="width:14px;display:inline-block;"></span>
                                            @endif
                                        </span>
                                        <span class="sub-name">{{ $child->name }}</span>
                                        <span class="sub-meta">
                                            <span class="badge badge-light text-dark">{{ $childTotal }} чел.</span>
                                            @if($child->children->count())
                                                <span class="text-muted" style="font-size:11px;">{{ $child->children->count() }} подразд.</span>
                                            @endif
                                        </span>
                                        <span class="sub-actions">
                                            <a href="javascript:;" class="eye-icon-list text-muted" data-subdivision-id="{{ $child->id }}" title="Детали"><i data-feather="eye" class="icon-xs"></i></a>
                                        </span>
                                    </div>
                                    @if($child->children->count())
                                    <div class="sub-children" style="display:none;">
                                        @foreach($child->children as $grandchild)
                                        @php
                                            $gcTotal = $grandchild->users_count;
                                            foreach ($grandchild->children as $ch3) { $gcTotal += $ch3->users_count; }
                                        @endphp
                                        <div class="sub-item level-3" data-id="{{ $grandchild->id }}">
                                            <div class="sub-row {{ $grandchild->children->count() ? 'has-children' : '' }}" data-toggle-children>
                                                <span class="sub-toggle">
                                                    @if($grandchild->children->count())
                                                        <i data-feather="chevron-right" class="icon-xs toggle-icon"></i>
                                                    @else
                                                        <span style="width:14px;display:inline-block;"></span>
                                                    @endif
                                                </span>
                                                <span class="sub-name">{{ $grandchild->name }}</span>
                                                <span class="sub-meta">
                                                    <span class="badge badge-light text-dark">{{ $gcTotal }} чел.</span>
                                                </span>
                                                <span class="sub-actions">
                                                    <a href="javascript:;" class="eye-icon-list text-muted" data-subdivision-id="{{ $grandchild->id }}" title="Детали"><i data-feather="eye" class="icon-xs"></i></a>
                                                </span>
                                            </div>
                                            @if($grandchild->children->count())
                                            <div class="sub-children" style="display:none;">
                                                @foreach($grandchild->children as $gc2)
                                                <div class="sub-item level-4" data-id="{{ $gc2->id }}">
                                                    <div class="sub-row">
                                                        <span class="sub-toggle"><span style="width:14px;display:inline-block;"></span></span>
                                                        <span class="sub-name">{{ $gc2->name }}</span>
                                                        <span class="sub-meta"><span class="badge badge-light text-dark">{{ $gc2->users_count }} чел.</span></span>
                                                        <span class="sub-actions">
                                                            <a href="javascript:;" class="eye-icon-list text-muted" data-subdivision-id="{{ $gc2->id }}" title="Детали"><i data-feather="eye" class="icon-xs"></i></a>
                                                        </span>
                                                    </div>
                                                </div>
                                                @endforeach
                                            </div>
                                            @endif
                                        </div>
                                        @endforeach
                                    </div>
                                    @endif
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                    @else
                    {{-- TREE VIEW --}}
                    <div style="overflow-x: auto; overflow-y: visible; height: 100%;">
                        <div id="subdivision-tree" style="transition: transform 0.2s ease;"></div>
                    </div>
                    <div id="tree-loading" class="text-center py-4" style="display: none;">
                        <div class="spinner-border text-primary" role="status"><span class="sr-only">Загрузка...</span></div>
                    </div>
                    @endif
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
        /* LIST VIEW styles */
        .subdivision-list {
            font-size: 14px;
        }
        .sub-item {
            border-bottom: 1px solid #f0f0f0;
        }
        .sub-item:last-child {
            border-bottom: none;
        }
        .sub-row {
            display: flex;
            align-items: center;
            padding: 8px 6px;
            transition: background 0.15s;
            cursor: default;
            gap: 8px;
        }
        .sub-row.has-children {
            cursor: pointer;
        }
        .sub-row:hover {
            background: #f8f9fa;
        }
        .sub-toggle {
            flex-shrink: 0;
            width: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sub-toggle .toggle-icon {
            transition: transform 0.2s;
        }
        .sub-item.open > .sub-row .toggle-icon {
            transform: rotate(90deg);
        }
        .sub-color {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .sub-name {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sub-meta {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-shrink: 0;
        }
        .sub-actions {
            flex-shrink: 0;
            opacity: 0;
            transition: opacity 0.15s;
        }
        .sub-row:hover .sub-actions {
            opacity: 1;
        }
        .sub-children {
            padding-left: 0;
        }
        .level-2 .sub-row { padding-left: 28px; }
        .level-3 .sub-row { padding-left: 52px; }
        .level-4 .sub-row { padding-left: 76px; }
        .level-1 > .sub-row {
            font-weight: 600;
            background: #fafbfc;
            border-radius: 4px;
        }
        .level-1 {
            margin-bottom: 2px;
        }
        .badge-light {
            background: #eef0f3;
            font-weight: 500;
            font-size: 11px;
        }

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
    @if(($view ?? 'list') === 'list')
    <script>
    $(function() {
        $(document).on('click', '[data-toggle-children]', function(e) {
            if ($(e.target).closest('.sub-actions').length) return;
            var $item = $(this).closest('.sub-item');
            var $children = $item.children('.sub-children');
            if (!$children.length) return;
            $item.toggleClass('open');
            $children.slideToggle(200);
        });
        $('#expand-all-btn').on('click', function() {
            $('.sub-item').addClass('open');
            $('.sub-children').slideDown(200);
        });
        $('#collapse-all-btn').on('click', function() {
            $('.sub-item').removeClass('open');
            $('.sub-children').slideUp(200);
        });
        $(document).on('click', '.eye-icon-list', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var id = $(this).data('subdivision-id');
            if (!id) return;
            var baseUrl = $('meta[name="base-url"]').attr('content');
            $('#subdivisionDetailsModal').modal('show');
            $('#detailsLoading').show();
            $('#detailsContent').hide();
            $.get(baseUrl + '/subdivisions/' + id, function(r) {
                if (r.success) {
                    var s = r.data.subdivision, u = r.data.users, h = r.data.head_user, t = r.data.total_count;
                    $('#subdivisionDetailsModalLabel').text(s.name);
                    $('#subdivisionNameDisplay').text(s.name);
                    $('#subdivisionLevelDisplay').text('Уровень ' + s.level);
                    $('#totalUsersCount').text(t);
                    if (h) {
                        $('#headUserInfo').html('<strong>' + h.name + ' ' + (h.surname||'') + '</strong><br><small class="text-muted">' + (h.position||'') + '</small>');
                    } else {
                        $('#headUserInfo').html('<span class="text-muted">Не назначен</span>');
                    }
                    if (u && u.length) {
                        var html = '<table class="table table-sm"><thead><tr><th>Имя</th><th>Роль</th></tr></thead><tbody>';
                        u.forEach(function(x) { html += '<tr><td>' + x.name + ' ' + (x.surname||'') + '</td><td><span class="badge bg-secondary text-white">' + x.role + '</span></td></tr>'; });
                        html += '</tbody></table>';
                        $('#usersList').html(html);
                    } else {
                        $('#usersList').html('<span class="text-muted">Нет сотрудников</span>');
                    }
                    $('#detailsContent').show();
                    $('#editSubdivisionBtn').data('subdivision', s);
                    $('#deleteSubdivisionBtn').data('subdivision', s);
                }
            }).always(function() { $('#detailsLoading').hide(); });
        });
    });
    </script>
    @else
    <script src="{{ customAsset('admin/js/panzoom.min.js') }}"></script>
    <script>window.subdivisionTreeData = @json($treeData);</script>
    @include('subdivisions.scripts.tree')
    @endif
@endpush
