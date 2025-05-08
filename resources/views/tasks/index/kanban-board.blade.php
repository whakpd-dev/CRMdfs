<div class="kanban-board">
    <div class="row">
        <!-- Created Tasks Column -->
        <div class="col-md-4">
            <div class="kanban-column-wrapper">
                <div class="kanban-column-header mb-3">
                    <h5 class="text-primary mb-0">Создано</h5>
                </div>
                <div class="kanban-column" id="created-tasks" data-status="created">
                    <!-- Tasks will be loaded here dynamically -->
                </div>
            </div>
        </div>

        <!-- In Progress Tasks Column -->
        <div class="col-md-4">
            <div class="kanban-column-wrapper">
                <div class="kanban-column-header mb-3">
                    <h5 class="text-primary mb-0">В работе</h5>
                </div>
                <div class="kanban-column" id="in-progress-tasks" data-status="in_progress">
                    <!-- Tasks will be loaded here dynamically -->
                </div>
            </div>
        </div>

        <!-- Testing Tasks Column -->
        <div class="col-md-4">
            <div class="kanban-column-wrapper">
                <div class="kanban-column-header mb-3">
                    <h5 class="text-primary mb-0">Тестирование</h5>
                </div>
                <div class="kanban-column" id="testing-tasks" data-status="testing">
                    <!-- Tasks will be loaded here dynamically -->
                </div>
            </div>
        </div>
    </div>
</div>

<div id="notifications" class="position-fixed" style="top: 20px; right: 20px; z-index: 1050;"></div>
