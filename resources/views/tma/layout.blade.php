<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">
    <title>@yield('title', 'Tasker')</title>

    <script src="https://telegram.org/js/telegram-web-app.js"></script>

    <link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/core/core.css') }}">
    <link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/feather-font/css/iconfont.css') }}">
    <link rel="stylesheet" href="{{ customAsset('admin/assets/css/demo_1/style.css') }}">
    <link rel="stylesheet" href="{{ customAsset('admin/css/custom.css') }}">
    <link rel="stylesheet" href="{{ customAsset('admin/css/mobile.css') }}">

    <style>
        :root {
            --tg-theme-bg-color: #ffffff;
            --tg-theme-text-color: #000000;
            --tg-theme-hint-color: #999999;
            --tg-theme-link-color: #00AAFF;
            --tg-theme-button-color: #00AAFF;
            --tg-theme-button-text-color: #ffffff;
        }

        body {
            background: var(--tg-theme-bg-color, #fff);
            color: var(--tg-theme-text-color, #000);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            -webkit-user-select: none;
            user-select: none;
            overflow-x: hidden;
        }

        .tma-wrapper {
            padding: 0;
            min-height: 100vh;
            padding-bottom: env(safe-area-inset-bottom, 0);
        }

        .tma-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: var(--tg-theme-bg-color, #fff);
            border-bottom: 1px solid rgba(0,0,0,0.08);
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .tma-header h1 {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
        }

        .tma-content {
            padding: 12px 16px 80px 16px;
        }

        .tma-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--tg-theme-bg-color, #fff);
            border-top: 1px solid rgba(0,0,0,0.08);
            display: flex;
            padding: 8px 0;
            padding-bottom: calc(8px + env(safe-area-inset-bottom, 0));
            z-index: 100;
        }

        .tma-nav a {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            text-decoration: none;
            color: var(--tg-theme-hint-color, #999);
            font-size: 0.75rem;
            padding: 6px 0;
            transition: color 0.2s;
            -webkit-tap-highlight-color: transparent;
        }

        .tma-nav a.active {
            color: var(--tg-theme-link-color, #00AAFF);
        }

        .tma-nav a svg,
        .tma-nav a i {
            width: 22px;
            height: 22px;
        }

        .tma-card {
            background: #f8fafc;
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 10px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        }

        .tma-card-title {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 6px;
            line-height: 1.4;
        }

        .tma-card-meta {
            font-size: 0.8rem;
            color: var(--tg-theme-hint-color, #999);
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .tma-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .tma-badge-high { background: #FF00001A; color: #d32f2f; }
        .tma-badge-medium { background: #ff7f001a; color: #e65100; }
        .tma-badge-low { background: #00ff1c1a; color: #2e7d32; }

        .tma-badge-created { background: #e3f2fd; color: #1565c0; }
        .tma-badge-in_progress { background: #fff3e0; color: #e65100; }
        .tma-badge-testing { background: #f3e5f5; color: #7b1fa2; }
        .tma-badge-completed { background: #e8f5e9; color: #2e7d32; }
        .tma-badge-rejected { background: #ffebee; color: #c62828; }

        .tma-stat-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 16px;
        }

        .tma-stat {
            background: #f8fafc;
            border-radius: 14px;
            padding: 14px;
            text-align: center;
        }

        .tma-stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--tg-theme-link-color, #00AAFF);
        }

        .tma-stat-label {
            font-size: 0.8rem;
            color: var(--tg-theme-hint-color, #999);
            margin-top: 2px;
        }

        .tma-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 200px;
        }

        .tma-spinner {
            width: 32px;
            height: 32px;
            border: 3px solid #e0e0e0;
            border-top-color: var(--tg-theme-link-color, #00AAFF);
            border-radius: 50%;
            animation: tma-spin 0.8s linear infinite;
        }

        @keyframes tma-spin {
            to { transform: rotate(360deg); }
        }

        .tma-empty {
            text-align: center;
            padding: 40px 20px;
            color: var(--tg-theme-hint-color, #999);
        }

        .tma-empty-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .tma-status-tabs {
            display: flex;
            overflow-x: auto;
            gap: 6px;
            padding: 8px 0 12px;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        .tma-status-tabs::-webkit-scrollbar { display: none; }

        .tma-status-tab {
            flex: 0 0 auto;
            padding: 7px 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 18px;
            background: transparent;
            font-size: 0.82rem;
            font-weight: 500;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.2s;
            color: var(--tg-theme-hint-color, #999);
            -webkit-tap-highlight-color: transparent;
        }

        .tma-status-tab.active {
            background: var(--tg-theme-button-color, #00AAFF);
            color: var(--tg-theme-button-text-color, #fff);
            border-color: var(--tg-theme-button-color, #00AAFF);
        }
    </style>
    @stack('css')
</head>
<body>
    <div class="tma-wrapper">
        @yield('content')

        <nav class="tma-nav">
            <a href="{{ route('tma.dashboard') }}" class="{{ request()->routeIs('tma.dashboard', 'tma.entry') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span>Главная</span>
            </a>
            <a href="{{ route('tma.tasks') }}" class="{{ request()->routeIs('tma.tasks') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                <span>Задачи</span>
            </a>
        </nav>
    </div>

    <script src="{{ customAsset('admin/assets/vendors/core/core.js') }}"></script>
    <script>
        const tg = window.Telegram?.WebApp;
        if (tg) {
            tg.ready();
            tg.expand();
            tg.enableClosingConfirmation();

            document.documentElement.style.setProperty('--tg-theme-bg-color', tg.themeParams.bg_color || '#ffffff');
            document.documentElement.style.setProperty('--tg-theme-text-color', tg.themeParams.text_color || '#000000');
            document.documentElement.style.setProperty('--tg-theme-hint-color', tg.themeParams.hint_color || '#999999');
            document.documentElement.style.setProperty('--tg-theme-link-color', tg.themeParams.link_color || '#00AAFF');
            document.documentElement.style.setProperty('--tg-theme-button-color', tg.themeParams.button_color || '#00AAFF');
            document.documentElement.style.setProperty('--tg-theme-button-text-color', tg.themeParams.button_text_color || '#ffffff');
        }

        window.TMA = {
            baseUrl: document.querySelector('meta[name="base-url"]').content,
            csrfToken: document.querySelector('meta[name="csrf-token"]').content,

            fetch: function(url, options) {
                options = options || {};
                options.headers = Object.assign({
                    'X-CSRF-TOKEN': this.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                }, options.headers || {});
                return fetch(url, options);
            }
        };
    </script>
    @stack('js')
</body>
</html>
