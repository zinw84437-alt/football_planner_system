@php
    $currentUser = auth()->user();
    $role = $currentUser?->role ?? 'guest';
@endphp

<aside id="appSidebar" class="sidebar" aria-label="Primary Navigation">
    <div class="sidebar-brand">
        <span class="sidebar-brand-mark" aria-hidden="true">⚽</span>
        <div class="sidebar-brand-text">
            <strong data-my="UCSH ဘောလုံးအသင်း" data-en="UCSH Football Hub">
                UCSH ဘောလုံးအသင်း
            </strong>
            <small data-my="အသင်းစီမံခန့်ခွဲမှုစနစ်" data-en="Team Management System">
                အသင်းစီမံခန့်ခွဲမှုစနစ်
            </small>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a
            href="{{ route('home') }}"
            class="sidebar-link {{ request()->routeIs('home') ? 'is-active' : '' }}"
        >
            <span aria-hidden="true">⌂</span>
            <span class="sidebar-link-label" data-my="ပင်မစာမျက်နှာ" data-en="Overview">
                ပင်မစာမျက်နှာ
            </span>
        </a>
        <a href="{{ route('fixtures.index') }}" class="sidebar-link {{ request()->routeIs('fixtures.index') ? 'is-active' : '' }}">
            <span aria-hidden="true">⚽</span>
            <span
                class="sidebar-link-label"
                data-my="ပွဲစဉ်နှင့် ရလဒ်များ"
                data-en="Fixtures & Results"
            >
                ပွဲစဉ်နှင့် ရလဒ်များ
            </span>
        </a>
        <a href="{{ route('squad.index') }}" class="sidebar-link {{ request()->routeIs('squad.index') ? 'is-active' : '' }}">
            <span aria-hidden="true">♙</span>
            <span class="sidebar-link-label" data-my="ကစားသမားများ" data-en="Players">
                ကစားသမားများ
            </span>
        </a>

        <a href="#training" class="sidebar-link">
            <span aria-hidden="true">◉</span>
            <span class="sidebar-link-label" data-my="လေ့ကျင့်ရေး" data-en="Training">
                လေ့ကျင့်ရေး
            </span>
        </a>
        <a href="{{ route('fixtures.index') }}#standings" class="sidebar-link">
            <span aria-hidden="true">♛</span>
            <span class="sidebar-link-label" data-my="အမှတ်ပေးဇယား" data-en="League Table">
                အမှတ်ပေးဇယား
            </span>
        </a>

        @if ($role === 'admin')
            <a
                href="{{ route('admin.users') }}"
                class="sidebar-link {{ request()->routeIs('admin.users') ? 'is-active' : '' }}"
            >
                <span aria-hidden="true">♧</span>
                <span
                    class="sidebar-link-label"
                    data-my="အကောင့်စီမံခန့်ခွဲမှု"
                    data-en="Accounts"
                >
                    အကောင့်စီမံခန့်ခွဲမှု
                </span>
            </a>
        @endif

        @if (in_array($role, ['admin', 'coach'], true))
            <a
                href="{{ route('settings.index') }}"
                class="sidebar-link {{ request()->routeIs('settings.index') ? 'is-active' : '' }}"
            >
                <span aria-hidden="true">⚙</span>
                <span
                    class="sidebar-link-label"
                    data-my="အသင်းဆက်တင်များ"
                    data-en="Club Settings"
                >
                    အသင်းဆက်တင်များ
                </span>
            </a>
        @endif
    </nav>
</aside>
