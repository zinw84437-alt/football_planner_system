@php
    $user = auth()->user();
    $displayName = $user?->full_name ?? $user?->name ?? 'Guest User';
    $displayEmail = $user?->email ?? ' ';
    $displayRole = ucfirst($user?->role ?? 'Member');
    $initials = mb_strtoupper(mb_substr(trim($displayName), 0, 2));
@endphp

<header class="topbar">
    <div class="topbar-left">
        <button id="sidebarToggleBtn" type="button" class="topbar-menu-btn">
            ☰
        </button>

        <div class="topbar-title-group">
            <h1
                class="topbar-title"
                data-my="@yield('page-title-my', 'ပင်မစာမျက်နှာ')"
                data-en="@yield('page-title-en', 'Overview')"
            >
                @yield('page-title', 'ပင်မစာမျက်နှာ')
            </h1>
            @hasSection('page-subtitle')
                <p class="topbar-subtitle">@yield('page-subtitle')</p>
            @endif
        </div>
    </div>

    <div class="topbar-actions">
        <div class="ui-lang-dropdown" data-lang-dropdown>
            <button type="button" class="ui-lang-trigger">
                <span>🌐</span>
                <span class="ui-lang-current">မြန်မာ</span>
                <span>▾</span>
            </button>
            <div class="ui-lang-menu" hidden>
                <button
                    type="button"
                    class="ui-lang-option is-selected"
                    data-lang-option="my"
                >
                    မြန်မာ
                </button>
                <button
                    type="button"
                    class="ui-lang-option"
                    data-lang-option="en"
                >
                    English
                </button>
            </div>
        </div>

        @auth
            <link
                rel="stylesheet"
                href="{{ asset('css/pages/notifications.css') }}?v={{ filemtime(public_path('css/pages/notifications.css')) }}"
            />
            <script
                defer
                src="{{ asset('js/pages/notifications.js') }}?v={{ filemtime(public_path('js/pages/notifications.js')) }}"
            ></script>
            <div
                id="notifBellWrap"
                class="notif-bell-wrap"
                data-base-url="{{ url('/') }}"
            >
                <button
                    type="button"
                    id="notifBellBtn"
                    class="notif-bell-btn"
                    aria-label="Notifications"
                >
                    <span aria-hidden="true">🔔</span>
                    <span id="notifBellBadge" class="notif-badge" hidden>0</span>
                </button>

                <div id="notifPopover" class="notif-popover" hidden>
                    <div class="notif-popover-head">
                        <strong data-my="အသိပေးချက်များ" data-en="Notifications">
                            အသိပေးချက်များ
                        </strong>
                        <button
                            type="button"
                            id="notifMarkAllBtn"
                            class="notif-mark-all-btn"
                            data-my="အားလုံးဖတ်ပြီး"
                            data-en="Mark All Read"
                        >
                            အားလုံးဖတ်ပြီး
                        </button>
                    </div>
                    <div class="notif-cat-bar">
                        <button type="button" class="notif-cat-btn is-active" data-filter="all">
                            All
                        </button>
                        <button type="button" class="notif-cat-btn" data-filter="match">
                            Match <span id="notifBadgeMatch">(0)</span>
                        </button>
                        <button type="button" class="notif-cat-btn" data-filter="training">
                            Training <span id="notifBadgeTraining">(0)</span>
                        </button>
                        <button type="button" class="notif-cat-btn" data-filter="notice">
                            Notice <span id="notifBadgeNotice">(0)</span>
                        </button>
                        @if (in_array($user?->role ?? 'guest', ['admin', 'coach'], true))
                            <button type="button" class="notif-cat-btn" data-filter="report">
                                Reports <span id="notifBadgeReport">(0)</span>
                            </button>
                        @endif
                    </div>
                    <div id="notifList" class="notif-list"></div>
                </div>
            </div>
        @endauth

        <div class="profile-menu-wrap" data-profile-menu>
            <button type="button" class="profile-trigger">
                <span class="profile-avatar">{{ $initials }}</span>
                <span class="profile-trigger-name">{{ $displayName }}</span>
                <span>▾</span>
            </button>

            <div class="profile-dropdown" hidden>
                <div class="profile-dropdown-header">
                    <span class="profile-avatar">{{ $initials }}</span>
                    <div class="profile-dropdown-meta">
                        <strong>{{ $displayName }}</strong>
                        <span class="profile-dropdown-email">
                            {{ $displayEmail }}
                        </span>
                        <span class="profile-dropdown-role">
                            {{ $displayRole }}
                        </span>
                    </div>
                </div>

                <div class="profile-dropdown-divider"></div>

                <div class="profile-dropdown-group">
                    <button
                        type="button"
                        class="profile-dropdown-item profile-theme-toggle-btn"
                        aria-checked="false"
                    >
                        <span
                            class="profile-item-label"
                            data-my="အလင်းစနစ်"
                            data-en="Light Mode"
                        >
                            အလင်းစနစ်
                        </span>
                        <span class="profile-theme-switch"></span>
                    </button>

                    @auth
                        <a href="#profile" class="profile-dropdown-item">
                            <span
                                class="profile-item-label"
                                data-my="ပရိုဖိုင်"
                                data-en="Profile"
                            >
                                ပရိုဖိုင်
                            </span>
                        </a>
                    @else
                        <a href="#login" class="profile-dropdown-item">
                            <span
                                class="profile-item-label"
                                data-my="ဝင်ရောက်ရန်"
                                data-en="Sign in"
                            >
                                ဝင်ရောက်ရန်
                            </span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</header>
