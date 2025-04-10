<nav class="sidebar">
    <div class="sidebar-header">

        <a href="{{ route('index') }}" class="sidebar-brand">
            se<span>LL</span>
        </a>
        <div class="sidebar-toggler not-active">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
    <div class="sidebar-body">
        <ul class="nav">
            @include('partials.sidebar.navItem', [
                'name' => 'Дешборд',
                'routeName' => 'index',
                'icon' => 'box',
            ])
            <li class="nav-item nav-category">Главное</li>


            {{-- @include('partials.sidebar.navItem', [
                'name' => 'Roles',
                'routeName' => 'roles.index',
                'icon' => 'pocket',
            ]) --}}
            @include('partials.sidebar.navItem', [
                'name' => 'Пользователи',
                'routeName' => 'users.index',
                'icon' => 'users',
            ])

            @include('partials.sidebar.navItem', [
                'name' => 'Отделы',
                'routeName' => 'departments.index',
                'icon' => 'server',
            ])


        </ul>
    </div>
</nav>
