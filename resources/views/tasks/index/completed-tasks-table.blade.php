<div class="completed-tasks-table-container">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Завершенные задачи</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="completed-tasks-table">
                    <thead>
                        <tr>
                            <th>Задача</th>
                            <th>Плановая дата завершения</th>
                            <th class="sortable" data-sort="finished_at"
                                style="cursor: pointer; white-space: nowrap !important;">
                                Дата завершения
                                <span class="sort-icon text-muted"></span>
                            </th>
                            <th>Доски задач</th>
                            <th class="sortable" data-sort="completion_status"
                                style="cursor: pointer; white-space: nowrap !important;">
                                Статус аналитики
                                <span class="sort-icon text-muted"></span>
                            </th>
                            <th>Дата приема</th>
                            <th>Ответственный</th>
                            <th>Постановщик</th>
                            <th>Приоритет</th>
                        </tr>
                    </thead>
                    <tbody id="completed-tasks-tbody">
                        <!-- Completed tasks will be loaded here dynamically -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
