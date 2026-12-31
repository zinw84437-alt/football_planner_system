@extends('layouts.app')

@section('title', 'ကစားသမား ဒိုင်ခွက် · Football Planner')
@section('page-title', 'ကစားသမား ဒိုင်ခွက်')
@section('page-title-my', 'ကစားသမား ဒိုင်ခွက်')
@section('page-title-en', 'Player Dashboard & Profile')

@push('styles')
    <link
        rel="stylesheet"
        href="{{ asset('css/pages/player_dashboard.css') }}?v={{ file_exists(public_path('css/pages/player_dashboard.css')) ? filemtime(public_path('css/pages/player_dashboard.css')) : '1' }}"
    />
@endpush

@push('scripts')
    <script
        defer
        src="{{ asset('js/pages/player_dashboard.js') }}?v={{ file_exists(public_path('js/pages/player_dashboard.js')) ? filemtime(public_path('js/pages/player_dashboard.js')) : '1' }}"
    ></script>
@endpush

@section('content')
@php
    $p = $dashboard['profile'] ?? [];
    $tp = $p['team_profile'] ?? [];
    $isCaptain = !empty($p['is_captain']) && !empty($p['team_id']);
    $notif = $dashboard['notifications'] ?? [
        'total_unread' => 0,
        'match_unread' => 0,
        'training_unread' => 0,
        'notice_unread' => 0,
    ];
@endphp

<section
    id="playerDashboardApp"
    class="player-page"
    data-base-url="{{ url('/') }}"
>
    <header class="player-header">
        <div>
            <h1 data-my="ကစားသမား ဒိုင်ခွက်နှင့် ကိုယ်ရေးအချက်အလက်" data-en="Player Dashboard & Profile">
                ကစားသမား ဒိုင်ခွက်နှင့် ကိုယ်ရေးအချက်အလက်
            </h1>
            <p class="player-subtitle">
                <span data-my="အသင်း -" data-en="Team Scope:">အသင်း -</span>
                <strong id="plTeamName">{{ $p['team_name'] ?? 'Team #1' }}</strong>
                @if (!empty($p['shirt_number']))
                    · #{{ $p['shirt_number'] }}
                @endif
                @if (!empty($p['position']))
                    · {{ $p['position'] }}
                @endif
                @if (!empty($p['is_captain']))
                    <span class="pl-captain-badge" data-my="C · အသင်းခေါင်းဆောင်" data-en="C · Captain">
                        C · အသင်းခေါင်းဆောင်
                    </span>
                @endif
            </p>
        </div>

        <div class="pl-notif-strip" aria-label="Notification Badges">
            <span class="pl-notif-pill">
                🔔 <span data-my="စုစုပေါင်း" data-en="Total">စုစုပေါင်း</span>
                <strong id="plNotifTotal">{{ $notif['total_unread'] }}</strong>
            </span>
            <span class="pl-notif-pill">
                ⚽ <span data-my="ပွဲစဉ်" data-en="Match">ပွဲစဉ်</span>
                <strong id="plNotifMatch">{{ $notif['match_unread'] }}</strong>
            </span>
            <span class="pl-notif-pill">
                ◉ <span data-my="လေ့ကျင့်" data-en="Training">လေ့ကျင့်</span>
                <strong id="plNotifTraining">{{ $notif['training_unread'] }}</strong>
            </span>
            <span class="pl-notif-pill">
                ✉ <span data-my="ကြေညာ" data-en="Notice">ကြေညာ</span>
                <strong id="plNotifNotice">{{ $notif['notice_unread'] }}</strong>
            </span>
        </div>
    </header>

    <div class="player-stats">
        <article class="pl-stat-card">
            <span class="pl-stat-label" data-my="ပွဲထွက်အဆင့်" data-en="Lineup Role">ပွဲထွက်အဆင့်</span>
            <strong id="plLineupRole" class="pl-stat-value">{{ ucfirst($p['lineup_role'] ?? 'reserve') }}</strong>
        </article>
        <article class="pl-stat-card">
            <span class="pl-stat-label" data-my="ပါဝင်ကစားမှု" data-en="Appearances">ပါဝင်ကစားမှု</span>
            <strong id="plApps" class="pl-stat-value">{{ $p['appearances'] ?? 0 }}</strong>
        </article>
        <article class="pl-stat-card">
            <span class="pl-stat-label" data-my="သွင်းဂိုး" data-en="Goals">သွင်းဂိုး</span>
            <strong id="plGoals" class="pl-stat-value">{{ $p['goals'] ?? 0 }}</strong>
        </article>
        <article class="pl-stat-card">
            <span class="pl-stat-label" data-my="ကြံ့ခိုင်မှု" data-en="Availability">ကြံ့ခိုင်မှု</span>
            <strong id="plAvailLabel" class="pl-stat-value">{{ ucfirst($p['availability'] ?? 'available') }}</strong>
        </article>
    </div>

    <div id="playerAlert" class="pl-alert" hidden></div>
    <div id="playerSuccess" class="pl-success" hidden></div>

    <div class="player-layout">
        <div class="pl-left-stack">
            <section class="pl-card">
                <h2 data-my="ကိုယ်ရေးအချက်အလက်နှင့် ကြံ့ခိုင်မှု ပြင်ဆင်ရန်" data-en="Personal Profile & Availability">
                    ကိုယ်ရေးအချက်အလက်နှင့် ကြံ့ခိုင်မှု ပြင်ဆင်ရန်
                </h2>
                <form id="playerProfileForm" class="pl-form">
                    <label class="pl-field">
                        <span data-my="အမည်" data-en="Full Name">အမည်</span>
                        <input type="text" id="plFullName" value="{{ $p['full_name'] ?? '' }}" maxlength="120" required />
                    </label>
                    <div class="pl-form-row">
                        <label class="pl-field">
                            <span data-my="ဖုန်းနံပါတ်" data-en="Phone">ဖုန်းနံပါတ်</span>
                            <input type="text" id="plPhone" value="{{ $p['phone'] ?? '' }}" maxlength="30" />
                        </label>
                        <label class="pl-field">
                            <span data-my="ကြံ့ခိုင်မှု အခြေအနေ" data-en="Availability">ကြံ့ခိုင်မှု အခြေအနေ</span>
                            <select id="plAvailability">
                                <option value="available" data-my="ကစားနိုင်သည်" data-en="Available" {{ ($p['availability'] ?? '') === 'available' ? 'selected' : '' }}>ကစားနိုင်သည်</option>
                                <option value="injured" data-my="ဒဏ်ရာရ" data-en="Injured" {{ ($p['availability'] ?? '') === 'injured' ? 'selected' : '' }}>ဒဏ်ရာရ</option>
                                <option value="unavailable" data-my="မကစားနိုင်ပါ" data-en="Unavailable" {{ ($p['availability'] ?? '') === 'unavailable' ? 'selected' : '' }}>မကစားနိုင်ပါ</option>
                            </select>
                        </label>
                    </div>
                    <label class="pl-field">
                        <span data-my="ကြံ့ခိုင်မှု မှတ်ချက်" data-en="Availability Note">ကြံ့ခိုင်မှု မှတ်ချက်</span>
                        <input
                            type="text"
                            id="plAvailNote"
                            value="{{ $p['availability_note'] ?? '' }}"
                            maxlength="255"
                            placeholder="ဥပမာ - ပွဲအပြည့် ကစားနိုင်ပါသည်"
                            data-placeholder-my="ဥပမာ - ပွဲအပြည့် ကစားနိုင်ပါသည်"
                            data-placeholder-en="e.g., Ready for full match"
                        />
                    </label>
                    <label class="pl-field">
                        <span data-my="ကိုယ်ရေးအကျဉ်း" data-en="Bio">ကိုယ်ရေးအကျဉ်း</span>
                        <textarea id="plBio" rows="3" maxlength="500">{{ $p['bio'] ?? '' }}</textarea>
                    </label>
                    <div class="pl-form-actions">
                        <button type="submit" class="btn-primary" data-my="သိမ်းဆည်းမည်" data-en="Save Profile">
                            သိမ်းဆည်းမည်
                        </button>
                    </div>
                </form>
            </section>

            @if ($isCaptain)
                <section class="pl-card" id="captainTeamCard">
                    <h2 data-my="အသင်းအချက်အလက် ပြင်ဆင်ရန် (Captain)" data-en="Team Profile (Captain Edit)">
                        အသင်းအချက်အလက် ပြင်ဆင်ရန် (Captain)
                    </h2>
                    <form id="captainTeamForm" class="pl-form">
                        <label class="pl-field">
                            <span data-my="အသင်းအမည်" data-en="Team Name">အသင်းအမည်</span>
                            <input type="text" id="cpTeamName" value="{{ $tp['team_name'] ?? ($p['team_name'] ?? '') }}" maxlength="120" required />
                        </label>
                        <div class="pl-form-row">
                            <label class="pl-field">
                                <span data-my="နည်းပြအမည်" data-en="Coach Name">နည်းပြအမည်</span>
                                <input type="text" id="cpCoachName" value="{{ $tp['coach_name'] ?? '' }}" maxlength="120" />
                            </label>
                            <label class="pl-field">
                                <span data-my="အိမ်ကွင်း" data-en="Home Venue">အိမ်ကွင်း</span>
                                <input type="text" id="cpHomeVenue" value="{{ $tp['home_venue'] ?? '' }}" maxlength="160" />
                            </label>
                        </div>
                        <label class="pl-field">
                            <span data-my="အသင်းအကြောင်း" data-en="Description">အသင်းအကြောင်း</span>
                            <textarea id="cpDescription" rows="2" maxlength="1000">{{ $tp['description'] ?? '' }}</textarea>
                        </label>
                        <div class="pl-form-actions">
                            <button type="submit" class="btn-primary" data-my="အသင်းအချက်အလက် သိမ်းမည်" data-en="Save Team Profile">
                                အသင်းအချက်အလက် သိမ်းမည်
                            </button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        <section class="pl-card">
            <div class="pl-tabs" role="tablist">
                <button type="button" class="pl-tab is-active" data-tab="fixtures" data-my="ပွဲစဉ်များ" data-en="Team Fixtures">ပွဲစဉ်များ</button>
                <button type="button" class="pl-tab" data-tab="training" data-my="လေ့ကျင့်ရေး" data-en="Training Plans">လေ့ကျင့်ရေး</button>
                <button type="button" class="pl-tab" data-tab="notices" data-my="နည်းပြ ကြေညာချက်" data-en="Coach Notices">နည်းပြ ကြေညာချက်</button>
                <button type="button" class="pl-tab" data-tab="standings" data-my="အမှတ်ပေးဇယား" data-en="Standings">အမှတ်ပေးဇယား</button>
            </div>

            <div id="plTab-fixtures" class="pl-panel">
                <div class="pl-table-wrap">
                    <table class="pl-table">
                        <thead>
                            <tr>
                                <th data-my="ပွဲချိန်" data-en="Kickoff">ပွဲချိန်</th>
                                <th data-my="ပွဲစဉ်" data-en="Matchup">ပွဲစဉ်</th>
                                <th class="pl-num-col" data-my="ရလဒ်" data-en="Score">ရလဒ်</th>
                                <th class="pl-num-col" data-my="အခြေအနေ" data-en="Status">အခြေအနေ</th>
                            </tr>
                        </thead>
                        <tbody id="plFixturesBody"></tbody>
                    </table>
                </div>
            </div>

            <div id="plTab-training" class="pl-panel" hidden>
                <div id="plTrainingList" class="pl-stack"></div>
            </div>

            <div id="plTab-notices" class="pl-panel" hidden>
                <div id="plNoticesList" class="pl-stack"></div>
            </div>

            <div id="plTab-standings" class="pl-panel" hidden>
                <div class="pl-table-wrap">
                    <table class="pl-table pl-standings-table">
                        <thead>
                            <tr>
                                <th class="pl-num-col">#</th>
                                <th data-my="အသင်း" data-en="Team">အသင်း</th>
                                <th class="pl-num-col">P</th>
                                <th class="pl-num-col">W</th>
                                <th class="pl-num-col">D</th>
                                <th class="pl-num-col">L</th>
                                <th class="pl-num-col">GD</th>
                                <th class="pl-num-col">PTS</th>
                            </tr>
                        </thead>
                        <tbody id="plStandingsBody"></tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</section>
@endsection
