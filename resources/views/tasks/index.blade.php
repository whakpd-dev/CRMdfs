@extends('layouts.app')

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
    <!-- Kanban Board (for active tasks) -->
    <div id="kanban-view">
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
        @include('tasks.index.kanban-board')
    </div>

    <!-- Table View (for completed tasks) -->
    <div id="completed-tasks-view" style="display: none;">
        @include('tasks.index.completed-tasks-table')
    </div>

    {{-- delete modal section --}}
    @include('tasks.index.deleteModal')
    @include('tasks.index.task-modal')
@endsection

@push('js')
    @include('tasks.index.common-scripts')
    @include('tasks.index.kanban-script')
    @include('tasks.index.script')
    <script>
        $(document).ready(function() {
            const taskHeader = $('#task-header');
            const taskHeaderSpacer = $('#task-header-spacer');
            const kanbanView = $('#kanban-view');
            let headerOffset = taskHeader.offset().top;
            let headerHeight = taskHeader.outerHeight();
            let navbarHeight = 70; // Adjust based on your navbar height
            let containerWidth = kanbanView.width();
            let containerPadding = parseInt(kanbanView.css('padding-left')) + parseInt(kanbanView.css(
                'padding-right'));
            let headerLeft = taskHeader.offset().left;

            // Set header width function
            function setHeaderWidth() {
                containerWidth = kanbanView.width();
                containerPadding = parseInt(kanbanView.css('padding-left')) + parseInt(kanbanView.css(
                    'padding-right')) || 0;
                headerLeft = kanbanView.offset().left;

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
