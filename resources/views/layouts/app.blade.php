<!DOCTYPE html>
<html lang="en">

<head>
    @include('layouts.sections.meta')
    <title>@yield('title') | tasker</title>
    @include('layouts.sections.favicon')
    @include('layouts.sections.links')
    @stack('css')
</head>

<body class="">
    {{-- {{ Route::currentRouteName() == 'tasks.index' ? 'sidebar-folded' : 'sidebar-open' }} --}}
    <div class="main-wrapper">
        @include('partials.sidebar')
        <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>
        @include('partials.navbar.telegram-modal')
        <div class="page-wrapper">
            @include('partials.navbar')
            <div class="page-content">
                @yield('content')
            </div>
            @include('partials.footer')
        </div>
    </div>
    @include('layouts.sections.scripts')
    <script>
        document.getElementById('sidebarOverlay') && document.getElementById('sidebarOverlay').addEventListener('click', function() {
            document.body.classList.remove('sidebar-open');
        });

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(function() {});
        }
    </script>
    @stack('js')
</body>

</html>
