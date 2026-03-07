<div class="kanban-board-container">
    <div class="kanban-board">
        <!-- Created Tasks Column -->
        <div class="kanban-column-wrapper">
            <div class="kanban-column-header mb-3">
                <h5 class="text-primary mb-0">Создано</h5>
            </div>
            <div class="kanban-column" id="created-tasks" data-status="created">
                <!-- Tasks will be loaded here dynamically -->
            </div>
        </div>

        <!-- In Progress Tasks Column -->
        <div class="kanban-column-wrapper">
            <div class="kanban-column-header mb-3">
                <h5 class="text-primary mb-0">В работе</h5>
            </div>
            <div class="kanban-column" id="in-progress-tasks" data-status="in_progress">
                <!-- Tasks will be loaded here dynamically -->
            </div>
        </div>

        <!-- Testing Tasks Column -->
        <div class="kanban-column-wrapper">
            <div class="kanban-column-header mb-3">
                <h5 class="text-primary mb-0">Проверка</h5>
            </div>
            <div class="kanban-column" id="testing-tasks" data-status="testing">
                <!-- Tasks will be loaded here dynamically -->
            </div>
        </div>

        <!-- Waiting After Resolution Tasks Column -->
        <div class="kanban-column-wrapper">
            <div class="kanban-column-header mb-3">
                <h5 class="text-primary mb-0">Ожидание после решения</h5>
            </div>
            <div class="kanban-column" id="waiting-after-resolution-tasks" data-status="waiting_after_resolution">
                <!-- Tasks will be loaded here dynamically -->
            </div>
        </div>

        <!-- Rejected Tasks Column -->
        <div class="kanban-column-wrapper">
            <div class="kanban-column-header mb-3">
                <h5 class="text-danger mb-0">Отклонено</h5>
            </div>
            <div class="kanban-column" id="rejected-tasks" data-status="rejected">
                <!-- Tasks will be loaded here dynamically -->
            </div>
        </div>
    </div>
</div>

<div id="notifications" class="position-fixed" style="top: 20px; right: 20px; z-index: 1050; width: 300px;"></div>
