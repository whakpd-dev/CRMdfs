@php
    $permLabels = [
        'view_tasks'            => 'Просмотр задач',
        'create_tasks'          => 'Создание задач',
        'edit_tasks'            => 'Редактирование задач',
        'delete_tasks'          => 'Удаление задач',
        'view_cycling'          => 'Просмотр циклических задач',
        'create_cycling'        => 'Создание циклических задач',
        'edit_cycling'          => 'Редактирование циклических задач',
        'delete_cycling'        => 'Удаление циклических задач',
        'view_analytics'        => 'Просмотр аналитики',
        'view_schedule'         => 'Просмотр графика работы',
        'manage_users'          => 'Управление пользователями',
        'manage_subdivisions'   => 'Управление подразделениями',
        'manage_roles'          => 'Управление ролями',
        'manage_notifications'  => 'Управление уведомлениями',
        'manage_access'         => 'Управление доступами',
    ];
@endphp
<div class="">
    @foreach ($role->getPermissionNames() as $permission)
        <span class="badge badge-light">{{ $permLabels[$permission] ?? $permission }}</span>
    @endforeach
</div>
