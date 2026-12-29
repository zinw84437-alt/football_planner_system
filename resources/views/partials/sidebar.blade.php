@php
    $role = auth()->user()?->role ?? 'guest';
@endphp

<aside id="appSidebar" class="sidebar" aria-label="Primary Navigation">
    <div class="sidebar-brand">
        <span class="sidebar-brand-mark" aria-hidden="true">⚽</span>
        <div class="sidebar-brand-text">
            <strong data-my="UCSH ဘောလုံးအသင်း" data-en="UCSH Football Hub">UCSH ဘောလုံးအသင်း</strong>
            <small data-my="အသင်းစီမံခန့်ခွဲမှုစနစ်" data-en="Team Management System">အသင်းစီမံခန့်ခွဲမှုစနစ်</small>
        </div>
    </div>

    <nav class="sidebar-nav">
        @if ($role !== 'guest')
            <a href="{{ url('/') }}" class="sidebar-link {{ request()->is('/') ? 'is-active' : '' }}">
                <span aria-hidden="true">⌂</span>
                <span class="sidebar-link-label" data-my="ပင်မစာမျက်နှာ" data-en="Overview">ပင်မစာမျက်နှာ</span>
            </a>
        @endif
        <a href="{{ route('fans.index') }}" class="sidebar-link {{ request()->routeIs('fans.index') ? 'is-active' : '' }}">
            <span aria-hidden="true">🏟</span>
            <span class="sidebar-link-label" data-my="ပရိသတ် စင်တာ" data-en="Fan Portal">ပရိသတ် စင်တာ</span>
        </a>
        @if ($role === 'guest')
            <a href="{{ route('fans.index') }}#fanLiveFixtures" class="sidebar-link">
                <span aria-hidden="true">⚽</span>
                <span class="sidebar-link-label" data-my="ပွဲစဉ်နှင့် ရလဒ်များ" data-en="Fixtures & Results">ပွဲစဉ်နှင့် ရလဒ်များ</span>
            </a>
            <a href="{{ route('fans.index') }}#fanStandings" class="sidebar-link">
                <span aria-hidden="true">♛</span>
                <span class="sidebar-link-label" data-my="အမှတ်ပေးဇယား" data-en="Standings">အမှတ်ပေးဇယား</span>
            </a>
            <a href="{{ route('fans.index') }}#fanSquads" class="sidebar-link">
                <span aria-hidden="true">♙</span>
                <span class="sidebar-link-label" data-my="အသင်းလူစာရင်း" data-en="Squads">အသင်းလူစာရင်း</span>
            </a>
            <a href="{{ route('fans.index') }}#fanTournaments" class="sidebar-link">
                <span aria-hidden="true">🏆</span>
                <span class="sidebar-link-label" data-my="ပြိုင်ပွဲများ" data-en="Tournaments">ပြိုင်ပွဲများ</span>
            </a>
            <a href="{{ route('fans.index') }}#fanNews" class="sidebar-link">
                <span aria-hidden="true">📰</span>
                <span class="sidebar-link-label" data-my="ပရိသတ်သတင်း" data-en="Fan News">ပရိသတ်သတင်း</span>
            </a>
        @else
            <a href="{{ route('player.dashboard') }}" class="sidebar-link {{ request()->routeIs('player.dashboard') ? 'is-active' : '' }}">
                <span aria-hidden="true">🏃</span>
                <span class="sidebar-link-label" data-my="ကစားသမား ဒိုင်ခွက်" data-en="Player Hub">ကစားသမား ဒိုင်ခွက်</span>
            </a>
            <a href="{{ route('fixtures.index') }}" class="sidebar-link {{ request()->routeIs('fixtures.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">⚽</span>
                <span class="sidebar-link-label" data-my="ပွဲစဉ်နှင့် ရလဒ်များ" data-en="Fixtures & Results">ပွဲစဉ်နှင့် ရလဒ်များ</span>
            </a>
            <a href="{{ route('squad.index') }}" class="sidebar-link {{ request()->routeIs('squad.index') ? 'is-active' : '' }}">
                <span aria-hidden="true">♙</span>
                <span class="sidebar-link-label" data-my="ကစားသမားများ" data-en="Players">ကစားသမားများ</span>
            </a>
            <a href="#training" class="sidebar-link">
                <span aria-hidden="true">◉</span>
                <span class="sidebar-link-label" data-my="လေ့ကျင့်ရေး" data-en="Training">လေ့ကျင့်ရေး</span>
            </a>
            <a href="{{ route('fixtures.index') }}#standings" class="sidebar-link">
                <span aria-hidden="true">♛</span>
                <span class="sidebar-link-label" data-my="အမှတ်ပေးဇယား" data-en="League Table">အမှတ်ပေးဇယား</span>
            </a>
            <a href="#notices" class="sidebar-link">
                <span aria-hidden="true">✉</span>
                <span class="sidebar-link-label" data-my="အသင်းကြေညာချက်များ" data-en="Team Notices">အသင်းကြေညာချက်များ</span>
            </a>
            <a href="#settings" class="sidebar-link">
                <span aria-hidden="true">⚙</span>
                <span class="sidebar-link-label" data-my="အသင်းဆက်တင်များ" data-en="Club Settings">အသင်းဆက်တင်များ</span>
            </a>
            @if (in_array($role, ['admin', 'coach'], true))
                <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.index') ? 'is-active' : '' }}">
                    <span aria-hidden="true">📋</span>
                    <span class="sidebar-link-label" data-my="လိုအပ်ချက် အစီရင်ခံစာ" data-en="Coach Reports">လိုအပ်ချက် အစီရင်ခံစာ</span>
                </a>
            @endif
        @endif
    </nav>
</aside>
