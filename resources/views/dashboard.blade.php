@extends('layouts.app')
@section('title')
    Главное
@endsection

@section('content')
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title mb-3">
                        <i data-feather="gift" class="icon-sm mr-1"></i> Дни рождения
                    </h5>
                    <div id="today-birthdays">
                        <div class="text-center py-2">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                    </div>
                    <h6 class="text-muted mt-3 mb-2">Ближайшие 7 дней</h6>
                    <div id="upcoming-birthdays">
                        <div class="text-center py-2">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                    </div>
                    <h6 class="text-muted mt-3 mb-2">Задачи на ближайшие 7 дней</h6>
                    <div id="upcoming-task-events">
                        <div class="text-center py-2">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card mb-3" id="holiday-card" style="display: none;">
                <div class="card-body">
                    <h5 class="card-title mb-2">
                        <i data-feather="star" class="icon-sm mr-1"></i> Сегодня праздник
                    </h5>
                    <p id="holiday-name" class="mb-0 font-weight-bold text-primary" style="font-size: 1.1rem;"></p>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title mb-3">
                        <i data-feather="award" class="icon-sm mr-1"></i> Годовщины работы
                    </h5>
                    <div id="work-anniversaries">
                        <div class="text-center py-2">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title mb-3">
                        <i data-feather="bell" class="icon-sm mr-1"></i> Уведомления
                    </h5>
                    <div id="dashboard-notifications">
                        <div class="text-center py-2">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                    </div>
                    <div id="dashboard-notifications-pagination" class="d-none justify-content-between align-items-center mt-3 pt-2 border-top">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="dashboard-notifications-prev" disabled>
                            ← Назад
                        </button>
                        <small class="text-muted" id="dashboard-notifications-page-info"></small>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="dashboard-notifications-next" disabled>
                            Вперёд →
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('tasks.index.task-modal')
@endsection

@push('css')
    @include('tasks.index.kanban-styles')
@endpush

@push('js')
    @include('tasks.index.common-scripts')
    @include('tasks.index.script')
<script>
$(function() {
    feather.replace();

    var dashboardNotificationsPage = 1;

    function withDashboardReturnTo(html, taskUrl) {
        if (!html || !taskUrl) return html || '';
        if (/<a\s/i.test(html)) {
            return html.replace(/href="[^"]*"/i, `href="${taskUrl}"`);
        }
        return `<a href="${taskUrl}">${html}</a>`;
    }

    function loadDashboardNotifications(page) {
        dashboardNotificationsPage = page;
        $('#dashboard-notifications').html('<div class="text-center py-2"><div class="spinner-border spinner-border-sm text-primary"></div></div>');
        $('#dashboard-notifications-pagination').addClass('d-none');

        $.get("{{ route('notifications.dashboard') }}", { page: page, per_page: 8 })
            .done(function(data) {
                if (data.items && data.items.length > 0) {
                    let html = data.items.map(function(item) {
                        const readClass = item.read_at ? '' : 'font-weight-bold';
                        const titleHtml = withDashboardReturnTo(item.title, item.task_url);
                        const taskId = item.task_id ? ` data-task-id="${item.task_id}"` : '';
                        return `<div class="mb-2 ${readClass}"><div style="white-space: pre-line;" class="dashboard-task-link"${taskId}>${titleHtml}</div><small class="text-muted">${item.ago}</small></div>`;
                    }).join('');
                    $('#dashboard-notifications').html(html);
                } else {
                    $('#dashboard-notifications').html('<p class="text-muted mb-0">Нет уведомлений</p>');
                }

                if (data.last_page > 1) {
                    $('#dashboard-notifications-page-info').text(`Страница ${data.page} из ${data.last_page}`);
                    $('#dashboard-notifications-prev').prop('disabled', data.page <= 1);
                    $('#dashboard-notifications-next').prop('disabled', data.page >= data.last_page);
                    $('#dashboard-notifications-pagination').removeClass('d-none').addClass('d-flex');
                } else {
                    $('#dashboard-notifications-pagination').addClass('d-none').removeClass('d-flex');
                }
            })
            .fail(function() {
                $('#dashboard-notifications').html('<p class="text-muted mb-0 text-danger">Не удалось загрузить уведомления</p>');
            });
    }

    loadDashboardNotifications(1);

    $('#dashboard-notifications-prev').on('click', function() {
        if (dashboardNotificationsPage > 1) {
            loadDashboardNotifications(dashboardNotificationsPage - 1);
        }
    });

    $('#dashboard-notifications-next').on('click', function() {
        loadDashboardNotifications(dashboardNotificationsPage + 1);
    });

    window.addEventListener('tasker:new-notifications', function() {
        loadDashboardNotifications(1);
    });

    $.get("{{ route('events.dashboard-widget') }}", function(data) {
        function pluralYears(n) {
            var m10 = n % 10, m100 = n % 100;
            if (m10 === 1 && m100 !== 11) return 'год';
            if (m10 >= 2 && m10 <= 4 && (m100 < 10 || m100 >= 20)) return 'года';
            return 'лет';
        }
        function calcAge(birthDate) {
            var bd = new Date(birthDate), today = new Date();
            var age = today.getFullYear() - bd.getFullYear();
            if (today.getMonth() < bd.getMonth() || (today.getMonth() === bd.getMonth() && today.getDate() < bd.getDate())) age--;
            return age;
        }

        if (data.today_birthdays.length > 0) {
            let html = data.today_birthdays.map(u => {
                var age = calcAge(u.birth_date);
                var pos = u.position ? `<span class="text-muted ml-1">(${u.position})</span>` : '';
                return `<div class="d-flex align-items-center mb-2"><span class="mr-2">🎂</span><strong>${u.name} ${u.surname}</strong>${pos}<span class="badge badge-light ml-2">${age} ${pluralYears(age)}</span></div>`;
            }).join('');
            $('#today-birthdays').html(html);
        } else {
            $('#today-birthdays').html('<p class="text-muted mb-0">Сегодня нет именинников</p>');
        }

        if (data.upcoming_birthdays.length > 0) {
            let html = data.upcoming_birthdays.map(u => {
                const bd = new Date(u.birth_date);
                const day = String(bd.getDate()).padStart(2,'0') + '.' + String(bd.getMonth()+1).padStart(2,'0');
                var pos = u.position ? ` (${u.position})` : '';
                return `<div class="d-flex align-items-center mb-1"><span class="text-muted mr-2" style="min-width:45px;flex-shrink:0">${day}</span><span>${u.name} ${u.surname}</span><span class="text-muted ml-1">${pos}</span></div>`;
            }).join('');
            $('#upcoming-birthdays').html(html);
        } else {
            $('#upcoming-birthdays').html('<p class="text-muted mb-0">Нет ближайших</p>');
        }

        if (data.holiday) {
            $('#holiday-name').text(data.holiday.name);
            $('#holiday-card').show();
        }

        if (data.work_anniversaries.length > 0) {
            let html = data.work_anniversaries.map(u => {
                var pos = u.position ? `<span class="text-muted ml-1">(${u.position})</span>` : '';
                return `<div class="d-flex align-items-center mb-2"><span class="mr-2">🏆</span><strong>${u.name} ${u.surname}</strong>${pos}<span class="badge badge-light ml-2">${u.years} ${pluralYears(u.years)}</span></div>`;
            }).join('');
            $('#work-anniversaries').html(html);
        } else {
            $('#work-anniversaries').html('<p class="text-muted mb-0">Сегодня нет годовщин</p>');
        }

        if (data.upcoming_tasks && data.upcoming_tasks.length > 0) {
            let html = data.upcoming_tasks.map(task => {
                const dt = new Date(task.completion_date);
                const day = String(dt.getDate()).padStart(2,'0') + '.' + String(dt.getMonth()+1).padStart(2,'0');
                const time = String(dt.getHours()).padStart(2,'0') + ':' + String(dt.getMinutes()).padStart(2,'0');
                const labels = (task.labels || []).map(label => `<span class="badge mr-1" style="background:${label.color};color:#fff">${label.name}</span>`).join('');
                return `<div class="mb-2"><div><span class="text-muted mr-2">${day} ${time}</span><a href="${task.url}" class="dashboard-task-link" data-task-id="${task.id}"><strong>${task.display_number} ${task.title}</strong></a></div><div class="mt-1">${labels || '<span class="text-muted small">Без легенды</span>'}</div></div>`;
            }).join('');
            $('#upcoming-task-events').html(html);
        } else {
            $('#upcoming-task-events').html('<p class="text-muted mb-0">Нет задач на ближайшие 7 дней</p>');
        }

        const initialTaskId = new URLSearchParams(window.location.search).get('task_id');
        if (initialTaskId && typeof openAndPopulateTaskModal === 'function') {
            openAndPopulateTaskModal(initialTaskId);
        }
    });

    $(document).on('click', '#dashboard-notifications a, #upcoming-task-events a', function(e) {
        const taskId = $(this).data('task-id') || extractTaskIdFromUrl($(this).attr('href'));
        if (taskId && typeof openTaskModalFromPage === 'function' && openTaskModalFromPage(taskId)) {
            e.preventDefault();
        }
    });

    $(document).on('click', '#dashboard-notifications .dashboard-task-link', function(e) {
        if ($(e.target).closest('a').length) {
            return;
        }

        const taskId = $(this).data('task-id') || extractTaskIdFromUrl($(this).find('a').attr('href'));
        if (taskId && typeof openTaskModalFromPage === 'function' && openTaskModalFromPage(taskId)) {
            e.preventDefault();
        }
    });
});
</script>
@endpush
