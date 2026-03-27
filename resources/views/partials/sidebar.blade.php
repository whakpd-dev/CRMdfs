<nav class="sidebar">
    <div class="sidebar-header">

        <a href="{{ route('index') }}" class="sidebar-brand">
            task<span>ER</span>
        </a>
        <div class="sidebar-toggler not-active
        {{-- {{ Route::currentRouteName() == 'tasks.index' ? 'active' : 'not-active' }} --}}
          ">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
    <div class="sidebar-body">
        <ul class="nav">
            @include('partials.sidebar.navItem', [
                'name' => 'Главное',
                'routeName' => 'index',
                'icon' => 'box',
            ])

            @include('partials.sidebar.navItem', [
                'name' => 'Аналитика',
                'routeName' => 'analytics.index',
                'icon' => 'bar-chart-2',
            ])

            <li class="nav-item nav-category">Меню</li>


            @role('Super-Admin')
                @include('partials.sidebar.navItem', [
                    'name' => 'Роли',
                    'routeName' => 'roles.index',
                    'icon' => 'shield',
                ])
            @endrole
            @role('Super-Admin|Администратор')
                @include('partials.sidebar.navItem', [
                    'name' => 'Должности',
                    'routeName' => 'positions.index',
                    'icon' => 'briefcase',
                ])
            @endrole
            @include('partials.sidebar.navItem', [
                'name' => 'Пользователи',
                'routeName' => 'users.index',
                'icon' => 'users',
            ])

            @include('partials.sidebar.navItem', [
                'name' => 'Доски задач',
                'routeName' => 'departments.index',
                'icon' => 'server',
            ])

            @role('Super-Admin|Администратор|Руководитель отдела|Руководитель компании')
                @include('partials.sidebar.navItem', [
                    'name' => 'Подразделения',
                    'routeName' => 'subdivisions.index',
                    'icon' => 'git-branch',
                ])
            @endrole

            @include('partials.sidebar.navItem', [
                'name' => 'Задачи',
                'routeName' => 'tasks.index',
                'icon' => 'check-square',
            ])

            {{-- @role('Super-Admin|Администратор') --}}
            @include('partials.sidebar.navItem', [
                'name' => 'Циклические задачи',
                'routeName' => 'tasks.cycling',
                'icon' => 'check-circle',
            ])
            {{-- @endrole --}}

            @include('partials.sidebar.navItem', [
                'name' => 'График работы',
                'routeName' => 'schedule.index',
                'icon' => 'calendar',
            ])

            @role('Super-Admin|Администратор')
                @include('partials.sidebar.navItem', [
                    'name' => 'Легенды задач',
                    'routeName' => 'task-labels.index',
                    'icon' => 'tag',
                ])
            @endrole

            @role('Super-Admin|Администратор')
                @include('partials.sidebar.navItem', [
                    'name' => 'Настройки уведомлений',
                    'routeName' => 'notifications.settings',
                    'icon' => 'bell',
                ])
            @endrole

            @include('partials.sidebar.navItem', [
                'name' => 'Уведомления',
                'routeName' => 'notifications.index',
                'icon' => 'inbox',
            ])

            @role('Super-Admin|Администратор')
                @include('partials.sidebar.navItem', [
                    'name' => 'Настройки доступов',
                    'routeName' => 'access.settings',
                    'icon' => 'lock',
                ])
            @endrole

        </ul>
    </div>
</nav>
