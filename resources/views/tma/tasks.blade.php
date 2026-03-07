@extends('tma.layout')
@section('title', 'Задачи — Tasker')

@section('content')
    <div class="tma-header">
        <h1>Задачи</h1>
    </div>

    <div class="tma-content">
        <div class="tma-status-tabs" id="tma-status-tabs">
            <button class="tma-status-tab active" data-status="all">Все</button>
            <button class="tma-status-tab" data-status="created">Создано</button>
            <button class="tma-status-tab" data-status="in_progress">В работе</button>
            <button class="tma-status-tab" data-status="testing">Проверка</button>
            <button class="tma-status-tab" data-status="waiting_after_resolution">Ожидание</button>
            <button class="tma-status-tab" data-status="rejected">Отклонено</button>
        </div>

        <div id="tma-tasks-list">
            <div class="tma-loading"><div class="tma-spinner"></div></div>
        </div>
    </div>
@endsection

@push('js')
<script>
$(function() {
    var baseUrl = TMA.baseUrl;
    var allTasks = [];
    var currentStatus = 'all';

    function renderTasks(status) {
        var filtered = status === 'all' ? allTasks : allTasks.filter(function(t) { return t.status === status; });

        if (filtered.length === 0) {
            $('#tma-tasks-list').html('<div class="tma-empty"><div class="tma-empty-icon">📋</div><p>Нет задач</p></div>');
            return;
        }

        var priorityLabels = { high: 'Высокий', medium: 'Средний', low: 'Низкий' };
        var statusLabels = {
            created: 'Создано', in_progress: 'В работе', testing: 'Проверка',
            completed: 'Завершено', rejected: 'Отклонено',
            waiting_after_resolution: 'Ожидание'
        };

        var html = '';
        filtered.forEach(function(task) {
            var priorityClass = 'tma-badge-' + (task.priority || 'low');
            var statusClass = 'tma-badge-' + (task.status || 'created');

            var responsible = '';
            if (task.responsibles && task.responsibles.length > 0) {
                responsible = task.responsibles.map(function(r) {
                    return (r.name || '') + ' ' + (r.surname || '');
                }).join(', ');
            } else if (task.responsible) {
                responsible = (task.responsible.name || '') + ' ' + (task.responsible.surname || '');
            }

            html += '<div class="tma-card" data-task-id="' + task.id + '">';
            html += '<div class="tma-card-title">' + (task.title || '') + '</div>';
            html += '<div class="tma-card-meta">';
            html += '<span class="tma-badge ' + statusClass + '">' + (statusLabels[task.status] || task.status) + '</span>';
            html += '<span class="tma-badge ' + priorityClass + '">' + (priorityLabels[task.priority] || task.priority) + '</span>';
            if (task.completion_date) {
                var d = new Date(task.completion_date);
                html += '<span>📅 ' + d.toLocaleDateString('ru-RU') + '</span>';
            }
            if (responsible) {
                html += '<span>👤 ' + responsible + '</span>';
            }
            html += '</div>';
            html += '</div>';
        });
        $('#tma-tasks-list').html(html);
    }

    $.ajax({
        url: baseUrl + '/tasks/get-tasks',
        data: { show_completed: 0 },
        success: function(tasks) {
            allTasks = tasks;
            renderTasks('all');
        },
        error: function() {
            $('#tma-tasks-list').html('<div class="tma-empty"><div class="tma-empty-icon">⚠️</div><p>Ошибка загрузки</p></div>');
        }
    });

    $('#tma-status-tabs').on('click', '.tma-status-tab', function() {
        $('.tma-status-tab').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        renderTasks(currentStatus);
    });
});
</script>
@endpush
