<!doctype html>
<html lang="my">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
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
    <title
        data-title-my="@yield('page-title-my', 'ပင်မစာမျက်နှာ') · Football Planner"
        data-title-en="@yield('page-title-en', 'Football Planner') · Football Planner"
    >@yield('title', 'Football Planner')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}" />
    <script defer src="{{ asset('js/app.js') }}"></script>
    @stack('styles')
</head>
<body>
    @php
        $isAuthMinimal = trim($__env->yieldContent('auth-minimal')) === '1';
    @endphp
    <div class="app-shell {{ $isAuthMinimal ? 'app-shell--auth' : '' }}">
        @if (!$isAuthMinimal)
            @include('partials.sidebar')

            <div id="sidebarOverlay" class="sidebar-overlay" hidden></div>
        @endif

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
