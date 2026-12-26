<!doctype html>
<html lang="my">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="app-base-url" content="{{ url('/') }}" />
    <script>
        (function () {
            var lang = localStorage.getItem('football-planner-language') || 'my';
            var theme = localStorage.getItem('football-planner-theme') || 'light';
            document.documentElement.lang = lang;
            if (theme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
    <title>@yield('title', 'Football Planner')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" />
    <script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
    @stack('styles')
</head>
<body>
    <div class="app-shell">
        @include('partials.sidebar')

        <div id="sidebarOverlay" class="sidebar-overlay" hidden></div>

        <div class="main-column">
            @include('partials.topbar')

            <main id="pageContent" class="page-content">
                @yield('content')
            </main>

            @include('partials.footer')
        </div>
    </div>

    @stack('scripts')
</body>
</html>
