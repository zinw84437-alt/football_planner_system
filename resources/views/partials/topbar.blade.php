@php
    $user = auth()->user();
    $isAuthMinimal = trim($__env->yieldContent('auth-minimal')) === '1';
    $displayName = $user?->full_name ?? $user?->name ?? 'Guest User';
    $displayEmail = $user?->email ?? ' ';
    $displayRole = ucfirst($user?->role ?? 'Member');
    $roleEn = $user?->role === 'admin' ? 'Administrator' : $displayRole;
    $roleMy = match ($user?->role) {
        'admin' => 'စီမံခန့်ခွဲသူ',
        'coach' => 'နည်းပြ',
        'player' => 'ကစားသမား',
        default => $displayRole,
    };
    $initials = mb_strtoupper(mb_substr(trim($displayName), 0, 2));
@endphp

<header class="topbar">
    <div class="topbar-left">
        @if (!$isAuthMinimal)
            <button id="sidebarToggleBtn" type="button" class="topbar-menu-btn">
                ☰
            </button>
        @endif

        <div class="topbar-title-group">
            <span class="topbar-breadcrumb">
                <span data-my="UCSH ဘောလုံးအသင်း" data-en="UCSH Football">UCSH Football</span>
                /
                <span data-my="@yield('page-title-my', 'ပင်မစာမျက်နှာ')" data-en="@yield('page-title-en', 'Overview')">
                    @yield('page-title-en', 'Overview')
                </span>
            </span>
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
        @if ($isAuthMinimal)
            <button
                type="button"
                class="ui-lang-trigger profile-theme-toggle-btn"
                aria-checked="false"
                title="Toggle theme"
            >
                <span aria-hidden="true">◐</span>
                <span class="profile-item-label" data-my="အလင်းစနစ်" data-en="Light Mode">အလင်းစနစ်</span>
            </button>
        @endif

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
            <span class="topbar-role-pill" data-my="{{ $roleMy }}" data-en="{{ $roleEn }}">
                {{ $roleEn }}
            </span>
        @endauth

        @if (!$isAuthMinimal)
            <div class="profile-menu-wrap" data-profile-menu>
            <button type="button" class="profile-trigger">
                <span class="profile-avatar">
                    @if (!empty($user?->profile_image) && file_exists(public_path(ltrim($user->profile_image, '/'))))
                        <img
                            src="{{ asset($user->profile_image) }}"
                            alt=""
                            style="width:100%;height:100%;object-fit:cover;border-radius:999px;"
                        />
                    @else
                        {{ $initials }}
                    @endif
                </span>
                <span class="profile-trigger-name">{{ $displayName }}</span>
                <span>▾</span>
            </button>

            <div class="profile-dropdown" hidden>
                <div class="profile-dropdown-header">
                    <span class="profile-avatar">
                        @if (!empty($user?->profile_image) && file_exists(public_path(ltrim($user->profile_image, '/'))))
                            <img
                                src="{{ asset($user->profile_image) }}"
                                alt=""
                                style="width:100%;height:100%;object-fit:cover;border-radius:999px;"
                            />
                        @else
                            {{ $initials }}
                        @endif
                    </span>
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
                        @if (Route::has('profile.index'))
                            <a
                                href="{{ route('profile.index') }}"
                                class="profile-dropdown-item"
                            >
                                <span
                                    class="profile-item-label"
                                    data-my="ပရိုဖိုင် ပြင်ဆင်မည်"
                                    data-en="Edit Profile"
                                >
                                    ပရိုဖိုင် ပြင်ဆင်မည်
                                </span>
                            </a>
                        @endif
                        @if (($user?->role ?? '') === 'admin' && Route::has('admin.users'))
                            <a
                                href="{{ route('admin.users') }}"
                                class="profile-dropdown-item"
                            >
                                <span
                                    class="profile-item-label"
                                    data-my="အကောင့်စီမံခန့်ခွဲမှု"
                                    data-en="Manage Accounts"
                                >
                                    အကောင့်စီမံခန့်ခွဲမှု
                                </span>
                            </a>
                        @endif
                        <form
                            method="POST"
                            action="{{ route('logout') }}"
                            class="profile-logout-form"
                        >
                            @csrf
                            <button
                                type="submit"
                                class="profile-dropdown-item profile-logout-btn"
                            >
                                <span
                                    class="profile-item-label"
                                    data-my="ထွက်ရန်"
                                    data-en="Sign out"
                                >
                                    ထွက်ရန်
                                </span>
                            </button>
                        </form>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="profile-dropdown-item"
                        >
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
        @endif
    </div>
</header>
