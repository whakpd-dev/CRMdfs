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

        if ('ontouchstart' in window) {
            var touchStart = { x: 0, y: 0 };
            var MOVE_THRESHOLD = 10;

            document.querySelectorAll('.sidebar .nav-link[href]').forEach(function(link) {
                link.addEventListener('touchstart', function(e) {
                    if (e.touches.length === 1) {
                        touchStart.x = e.touches[0].clientX;
                        touchStart.y = e.touches[0].clientY;
                    }
                }, { passive: true });

                link.addEventListener('touchend', function(e) {
                    var href = this.getAttribute('href');
                    if (!href || href === '#' || this.hasAttribute('data-no-nav')) return;
                    if (e.changedTouches.length !== 1) return;

                    var dx = e.changedTouches[0].clientX - touchStart.x;
                    var dy = e.changedTouches[0].clientY - touchStart.y;
                    if (dx * dx + dy * dy > MOVE_THRESHOLD * MOVE_THRESHOLD) return;

                    e.preventDefault();
                    window.location.href = href;
                }, { passive: false });
            });
        }

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' }).catch(function() {});
        }
    </script>
    @stack('js')
</body>

</html>
