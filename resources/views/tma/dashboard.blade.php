@extends('tma.layout')
@section('title', 'Tasker')

@section('content')
    <div class="tma-header">
        <h1>Tasker</h1>
        <span style="font-size: 0.85rem; color: var(--tg-theme-hint-color);">
            {{ auth()->user()->name }} {{ auth()->user()->surname }}
        </span>
    </div>

    <div class="tma-content">
        <div class="tma-stat-grid" id="tma-stats">
            <div class="tma-stat">
                <div class="tma-stat-value" id="stat-my-tasks">—</div>
                <div class="tma-stat-label">Мои задачи</div>
            </div>
            <div class="tma-stat">
                <div class="tma-stat-value" id="stat-created">—</div>
                <div class="tma-stat-label">Я поставил</div>
            </div>
            <div class="tma-stat">
                <div class="tma-stat-value" id="stat-in-progress">—</div>
                <div class="tma-stat-label">В работе</div>
            </div>
            <div class="tma-stat">
                <div class="tma-stat-value" id="stat-testing">—</div>
                <div class="tma-stat-label">На проверке</div>
            </div>
        </div>

        <h6 style="font-weight: 600; margin-bottom: 10px;">Последние задачи</h6>
        <div id="recent-tasks">
            <div class="tma-loading"><div class="tma-spinner"></div></div>
        </div>
    </div>
@endsection

@push('js')
<script>
$(function() {
    var baseUrl = TMA.baseUrl;

    $.ajax({
        url: baseUrl + '/tasks/get-tasks',
        data: {
            responsible_id: '{{ auth()->id() }}',
            show_completed: 0,
        },
        success: function(tasks) {
            var myTasks = tasks.filter(function(t) {
                return t.responsibles && t.responsibles.some(function(r) { return r.id == {{ auth()->id() }}; });
            });
            var created = tasks.filter(function(t) { return t.user_id == {{ auth()->id() }}; });
            var inProgress = myTasks.filter(function(t) { return t.status === 'in_progress'; });
            var testing = myTasks.filter(function(t) { return t.status === 'testing'; });

            $('#stat-my-tasks').text(myTasks.length);
            $('#stat-created').text(created.length);
            $('#stat-in-progress').text(inProgress.length);
            $('#stat-testing').text(testing.length);

            var recent = tasks.slice(0, 10);
            if (recent.length === 0) {
                $('#recent-tasks').html('<div class="tma-empty"><div class="tma-empty-icon">📋</div><p>Нет активных задач</p></div>');
                return;
            }

            var html = '';
            recent.forEach(function(task) {
                var priorityClass = 'tma-badge-' + (task.priority || 'low');
                var statusClass = 'tma-badge-' + (task.status || 'created');
                var priorityLabels = { high: 'Высокий', medium: 'Средний', low: 'Низкий' };
                var statusLabels = {
                    created: 'Создано', in_progress: 'В работе', testing: 'Проверка',
                    completed: 'Завершено', rejected: 'Отклонено',
                    waiting_after_resolution: 'Ожидание'
                };

                html += '<div class="tma-card" data-task-id="' + task.id + '">';
                html += '<div class="tma-card-title">' + (task.title || '') + '</div>';
                html += '<div class="tma-card-meta">';
                html += '<span class="tma-badge ' + statusClass + '">' + (statusLabels[task.status] || task.status) + '</span>';
                html += '<span class="tma-badge ' + priorityClass + '">' + (priorityLabels[task.priority] || task.priority) + '</span>';
                if (task.completion_date) {
                    var d = new Date(task.completion_date);
                    html += '<span>📅 ' + d.toLocaleDateString('ru-RU') + '</span>';
                }
                html += '</div>';
                html += '</div>';
            });
            $('#recent-tasks').html(html);
        },
        error: function() {
            $('#recent-tasks').html('<div class="tma-empty"><div class="tma-empty-icon">⚠️</div><p>Ошибка загрузки</p></div>');
        }
    });
});
</script>
@endpush
