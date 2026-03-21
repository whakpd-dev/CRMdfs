@extends('layouts.app')
@section('title', 'Задачи')

@push('css')
    @include('tasks.index.kanban-styles')
    <style>
        .task-header-container {
            width: 100%;
            background-color: #f9fafb;
            z-index: 990;
            /* padding: 15px 0; */
        }

        .task-header-fixed {
            position: fixed;
            top: 59px;
            /* Adjust based on navbar height */
            /* box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); */
            /* Width will be set by JavaScript */
            margin-left: auto;
            margin-right: auto;
            padding-top: 12px;
        }

        .task-header-spacer {
            display: none;
        }
    </style>
@endpush

@section('content')
    <!-- Parent container for both views -->
    <div id="tasks-container">
        <!-- Common header for both views -->
        <div id="task-header" class="task-header-container">
            @include('modules.page-header-with-button', [
                'headerName' => 'Задачи',
                'buttonLabel' => 'Новая задача',
                'buttonRoute' => route('tasks.create'),
                'havePermission' => true,
            ])
            @include('tasks.index.filter-controls')
        </div>
        <div id="task-header-spacer" class="task-header-spacer"></div>
        @include('partials.messages')

        <!-- Mobile view toggle + status tabs (hidden on desktop) -->
        <div class="d-md-none d-flex align-items-center justify-content-between mb-2" id="mobile-view-toggle-bar">
            <div class="mobile-view-toggle">
                <button type="button" class="view-toggle-btn active" data-view="board" title="Доска">
                    <i data-feather="columns" class="icon-sm"></i>
                </button>
                <button type="button" class="view-toggle-btn" data-view="list" title="Список">
                    <i data-feather="list" class="icon-sm"></i>
                </button>
            </div>
        </div>

        <div class="mobile-status-tabs d-md-none" id="mobile-status-tabs" style="display: none;">
            <button type="button" class="status-tab active" data-status="all">
                Все <span class="tab-count" id="tab-count-all"></span>
            </button>
            <button type="button" class="status-tab" data-status="created">
                Создано <span class="tab-count" id="tab-count-created"></span>
            </button>
            <button type="button" class="status-tab" data-status="in_progress">
                В работе <span class="tab-count" id="tab-count-in_progress"></span>
            </button>
            <button type="button" class="status-tab" data-status="testing">
                Проверка <span class="tab-count" id="tab-count-testing"></span>
            </button>
            <button type="button" class="status-tab" data-status="waiting_after_resolution">
                Ожидание <span class="tab-count" id="tab-count-waiting"></span>
            </button>
            <button type="button" class="status-tab status-tab-danger" data-status="rejected">
                Отклонено <span class="tab-count" id="tab-count-rejected"></span>
            </button>
        </div>

        <!-- Kanban Board (for active tasks) -->
        <div id="kanban-view">
            @include('tasks.index.kanban-board')
        </div>

        <!-- Table View (for completed tasks) -->
        <div id="completed-tasks-view" style="display: none;">
            @include('tasks.index.completed-tasks-table')
        </div>
    </div>

    {{-- delete modal section --}}
    @include('tasks.index.deleteModal')
    @include('tasks.index.task-modal')
@endsection

@push('js')
    @include('tasks.index.common-scripts')
    @include('tasks.index.kanban-script')
    @include('tasks.index.script')
    <script></script>
    <script>
        $(document).ready(function() {
            const taskHeader = $('#task-header');
            const taskHeaderSpacer = $('#task-header-spacer');
            const tasksContainer = $('#tasks-container');
            let headerOffset = taskHeader.offset().top;
            let headerHeight = taskHeader.outerHeight();
            let navbarHeight = 70; // Adjust based on your navbar height
            let containerWidth = tasksContainer.width();
            let containerPadding = parseInt(tasksContainer.css('padding-left')) + parseInt(tasksContainer.css(
                'padding-right'));
            let headerLeft = tasksContainer.offset().left;

            // Set header width function
            function setHeaderWidth() {
                containerWidth = tasksContainer.width();
                containerPadding = parseInt(tasksContainer.css('padding-left')) + parseInt(tasksContainer.css(
                    'padding-right')) || 0;
                headerLeft = tasksContainer.offset().left;

                if (taskHeader.hasClass('task-header-fixed')) {
                    taskHeader.css('width', (containerWidth - containerPadding) + 'px');
                    taskHeader.css('left', headerLeft + 'px');
                }
            }

            // Recalculate on window resize
            $(window).resize(function() {
                headerHeight = taskHeader.outerHeight();
                setHeaderWidth();
                if (!taskHeader.hasClass('task-header-fixed')) {
                    headerOffset = taskHeader.offset().top;
                }
            });

            // Handle scroll event
            $(window).scroll(function() {
                const scrollPosition = $(window).scrollTop();

                if (scrollPosition > (headerOffset - navbarHeight)) {
                    if (!taskHeader.hasClass('task-header-fixed')) {
                        taskHeader.addClass('task-header-fixed');
                        setHeaderWidth(); // Set width when becoming fixed
                        taskHeaderSpacer.css('height', headerHeight + 'px');
                        taskHeaderSpacer.css('display', 'block');
                    }
                } else {
                    taskHeader.removeClass('task-header-fixed');
                    taskHeader.css('width', '');
                    taskHeader.css('left', '');
                    taskHeaderSpacer.css('display', 'none');
                }
            });

            // Trigger scroll event once to set initial state
            $(window).scroll();
        });
    </script>
@endpush
