@php
    $currentUser = auth()->user();
    $role = $currentUser?->role ?? 'guest';
@endphp

<aside id="appSidebar" class="sidebar" aria-label="Primary Navigation">
    <div class="sidebar-brand">
        <span class="sidebar-brand-mark" aria-hidden="true">⚽</span>
        <div class="sidebar-brand-text">
            <strong data-my="UCSH ဘောလုံးအသင်း" data-en="UCSH Football">
                UCSH ဘောလုံးအသင်း
            </strong>
            <small data-my="ဘောလုံးစီမံခန့်ခွဲမှုစနစ်" data-en="Football Planner System">
                ဘောလုံးစီမံခန့်ခွဲမှုစနစ်
            </small>
        </div>
    </div>

    <nav class="sidebar-nav">
        @if ($role === 'admin')
            <div id="moduleScopeSwitcher" class="sidebar-scope-switch" role="group" aria-label="Module Scope">
                <button type="button" class="sidebar-scope-btn is-active" data-scope="internal" data-my="ကျောင်းတွင်း" data-en="Tournament">
                    Tournament
                </button>
                <button type="button" class="sidebar-scope-btn" data-scope="varsity" data-my="Varsity အသင်း" data-en="Varsity Team">
                    Varsity Team
                </button>
            </div>
            <div class="sidebar-context-card">
                <span class="sidebar-context-badge" aria-hidden="true">⚽</span>
                <div class="sidebar-context-meta">
                    <strong>UCSH Football</strong>
                    <small id="sidebarContextLabel">School Tournament • Admin</small>
                </div>
            </div>

            <a href="{{ route('home') }}" class="sidebar-link {{ request()->routeIs('home') ? 'is-active' : '' }}">
                <span aria-hidden="true">⌂</span>
                <span class="sidebar-link-label" data-my="ပင်မစာမျက်နှာ" data-en="Overview">ပင်မစာမျက်နှာ</span>
            </a>
            <a href="{{ Route::has('competitions.index') ? route('competitions.index') : '#' }}" data-sidebar-scope="internal" class="sidebar-link {{ request()->routeIs('competitions.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">🏆</span>
                <span class="sidebar-link-label" data-my="ပွဲစီစဉ်မှု" data-en="Tournament Setup">ပွဲစီစဉ်မှု</span>
            </a>
            <a href="{{ route('squad.index') }}" data-sidebar-scope="varsity" class="sidebar-link {{ request()->routeIs('squad.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">♙</span>
                <span class="sidebar-link-label" data-my="ကစားသမားများ" data-en="Players">ကစားသမားများ</span>
            </a>
            <a href="{{ Route::has('training.index') ? route('training.index') : '#training' }}" data-sidebar-scope="varsity" class="sidebar-link {{ request()->routeIs('training.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">◉</span>
                <span class="sidebar-link-label" data-my="လေ့ကျင့်ရေး" data-en="Training">လေ့ကျင့်ရေး</span>
            </a>
            <a href="{{ Route::has('settings.index') ? route('settings.index') : '#settings' }}" data-sidebar-scope="varsity" class="sidebar-link {{ request()->routeIs('settings.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">⚙</span>
                <span class="sidebar-link-label" data-my="အသင်းဆက်တင်များ" data-en="Club Settings">အသင်းဆက်တင်များ</span>
            </a>
            <a href="{{ route('fixtures.index') }}" class="sidebar-link {{ request()->routeIs('fixtures.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">⚽</span>
                <span class="sidebar-link-label" data-my="ပွဲစဉ်နှင့် ရလဒ်များ" data-en="Fixtures & Results">ပွဲစဉ်နှင့် ရလဒ်များ</span>
            </a>
            <a href="{{ Route::has('league.index') ? route('league.index') : route('fixtures.index') . '#standings' }}" data-sidebar-scope="internal" class="sidebar-link {{ request()->routeIs('league.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">♛</span>
                <span class="sidebar-link-label" data-my="အမှတ်ပေးဇယား" data-en="League Table">အမှတ်ပေးဇယား</span>
            </a>
            <a href="{{ Route::has('notices.index') ? route('notices.index') : '#notices' }}" class="sidebar-link {{ request()->routeIs('notices.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">✉</span>
                <span class="sidebar-link-label" data-my="အသင်းကြေညာချက်များ" data-en="Team Notices">အသင်းကြေညာချက်များ</span>
            </a>
            <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">📋</span>
                <span class="sidebar-link-label" data-my="အစီရင်ခံစာ" data-en="Reports">အစီရင်ခံစာ</span>
            </a>
            <a href="{{ Route::has('admin.users') ? route('admin.users') : '#accounts' }}" data-sidebar-scope="internal" class="sidebar-link {{ request()->routeIs('admin.users') ? 'is-active' : '' }}">
                <span aria-hidden="true">♧</span>
                <span class="sidebar-link-label" data-my="အကောင့်စီမံခန့်ခွဲမှု" data-en="Accounts">အကောင့်စီမံခန့်ခွဲမှု</span>
            </a>
            <a href="{{ Route::has('announcements.admin') ? route('announcements.admin') : '#announcements' }}" class="sidebar-link {{ request()->routeIs('announcements.admin') ? 'is-active' : '' }}">
                <span aria-hidden="true">📢</span>
                <span class="sidebar-link-label" data-my="ကြေညာချက်များ" data-en="Announcements">ကြေညာချက်များ</span>
            </a>
        @else
            <a href="{{ url('/') }}" class="sidebar-link {{ request()->is('/') ? 'is-active' : '' }}">
                <span aria-hidden="true">⌂</span>
                <span class="sidebar-link-label" data-my="ပင်မစာမျက်နှာ" data-en="Overview">ပင်မစာမျက်နှာ</span>
            </a>
            @if (in_array($role, ['coach', 'player'], true))
                <a href="{{ route('player.dashboard') }}" class="sidebar-link {{ request()->routeIs('player.dashboard') ? 'is-active' : '' }}">
                    <span aria-hidden="true">🏃</span>
                    <span class="sidebar-link-label" data-my="ကစားသမား ဒိုင်ခွက်" data-en="Player Hub">ကစားသမား ဒိုင်ခွက်</span>
                </a>
            @endif
            <a href="{{ route('fixtures.index') }}" class="sidebar-link {{ request()->routeIs('fixtures.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">⚽</span>
                <span class="sidebar-link-label" data-my="ပွဲစဉ်နှင့် ရလဒ်များ" data-en="Fixtures & Results">ပွဲစဉ်နှင့် ရလဒ်များ</span>
            </a>
            <a href="{{ route('squad.index') }}" class="sidebar-link {{ request()->routeIs('squad.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">♙</span>
                <span class="sidebar-link-label" data-my="ကစားသမားများ" data-en="Players">ကစားသမားများ</span>
            </a>
            <a href="{{ Route::has('training.index') ? route('training.index') : '#training' }}" class="sidebar-link">
                <span aria-hidden="true">◉</span>
                <span class="sidebar-link-label" data-my="လေ့ကျင့်ရေး" data-en="Training">လေ့ကျင့်ရေး</span>
            </a>
            <a href="{{ route('fixtures.index') }}#standings" class="sidebar-link">
                <span aria-hidden="true">♛</span>
                <span class="sidebar-link-label" data-my="အမှတ်ပေးဇယား" data-en="League Table">အမှတ်ပေးဇယား</span>
            </a>
            <a href="{{ Route::has('notices.index') ? route('notices.index') : '#notices' }}" class="sidebar-link">
                <span aria-hidden="true">✉</span>
                <span class="sidebar-link-label" data-my="အသင်းကြေညာချက်များ" data-en="Team Notices">အသင်းကြေညာချက်များ</span>
            </a>
            @if ($role === 'coach')
                <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.index') ? 'is-active' : '' }}">
                    <span aria-hidden="true">📋</span>
                    <span class="sidebar-link-label" data-my="လိုအပ်ချက် အစီရင်ခံစာ" data-en="Coach Reports">လိုအပ်ချက် အစီရင်ခံစာ</span>
                </a>
                <a href="{{ Route::has('settings.index') ? route('settings.index') : '#settings' }}" class="sidebar-link">
                    <span aria-hidden="true">⚙</span>
                    <span class="sidebar-link-label" data-my="အသင်းဆက်တင်များ" data-en="Club Settings">အသင်းဆက်တင်များ</span>
                </a>
            @endif
        @endif
    </nav>
</aside>
