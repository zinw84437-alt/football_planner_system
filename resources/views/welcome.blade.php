@extends('layouts.app')

@section('title', 'ပင်မစာမျက်နှာ · Football Planner')
@section('page-title', 'ပင်မစာမျက်နှာ')
@section('page-title-my', 'ပင်မစာမျက်နှာ')
@section('page-title-en', 'Overview')

@push('styles')
    <link
        rel="stylesheet"
        href="{{ asset('css/pages/dashboard.css') }}?v={{ file_exists(public_path('css/pages/dashboard.css')) ? filemtime(public_path('css/pages/dashboard.css')) : '1' }}"
    />
@endpush

@section('content')
@php
    $user = auth()->user();
    $role = $user?->role ?? 'guest';
    $userName = $user?->full_name ?? $user?->name ?? 'Member';
    $roleTitle = $role === 'admin' ? 'Administrator' : ucfirst($role);
    if (empty($overview) && app()->bound(\App\Contracts\Services\FanPortalServiceInterface::class)) {
        $overview = app(\App\Contracts\Services\FanPortalServiceInterface::class)->getPortalOverview($user);
    }

    $club = $overview['club'] ?? [];
    $clubName = $club['team_name'] ?? 'UCSH Football';
    $spotlight = $overview['spotlight'] ?? null;
    $liveFixtures = $overview['liveFixtures'] ?? [];
    $results = $overview['results'] ?? [];
    $recentMatches = array_slice(array_merge($liveFixtures, $results), 0, 5);

    $tournaments = $overview['tournaments'] ?? [];
    $totalInternalTeams = 0;
    foreach ($tournaments as $comp) {
        $totalInternalTeams += count($comp['teams'] ?? []);
    }

    $tournamentStandings = $overview['tournamentStandings'] ?? [];
    $clubStandings = $overview['clubStandings'] ?? [];
    $snapshotGroup = null;
    $snapshotTitle = 'League Standings Snapshot';
    if (!empty($tournamentStandings[0]['groups'][0])) {
        $snapshotGroup = $tournamentStandings[0]['groups'][0];
        $snapshotTitle = $tournamentStandings[0]['competition_name'];
    } elseif ($clubStandings !== []) {
        $snapshotGroup = ['group_name' => 'Club League', 'rows' => $clubStandings];
    }

    $leaderRow = $snapshotGroup['rows'][0] ?? null;
    $canPostNotices = in_array($role, ['admin', 'coach'], true);
    $isInternalCoach = $role === 'coach'
        && !empty($user?->coach_competition_team_id)
        && empty($user?->coach_team_id);
    $isUnassignedCoach = $role === 'coach'
        && empty($user?->coach_team_id)
        && empty($user?->coach_competition_team_id);
    $isVarsityCoach = $role === 'coach' && !$isInternalCoach && !$isUnassignedCoach;
    $varsitySquad = $overview['squad'] ?? [];
    $varsityMatches = array_values(array_filter(
        array_merge($liveFixtures, $results),
        fn ($m) => ($m['scope'] ?? '') === 'varsity' || ($m['match_type'] ?? '') === 'fixture'
    ));
    $weeklyTraining = $overview['weeklyTraining'] ?? [];
@endphp

<div class="dash-page">
    @if ($isUnassignedCoach)
        <section id="unassignedCoachBanner" class="panel-card" style="border-left:4px solid var(--primary);">
            <strong
                data-my="အသင်းတာဝန် သတ်မှတ်ပေးရန် လိုအပ်ပါသည်"
                data-en="Coach Team Assignment Pending"
            >အသင်းတာဝန် သတ်မှတ်ပေးရန် လိုအပ်ပါသည်</strong>
            <p
                class="dash-muted"
                style="margin-top:4px;"
                data-my="သင့်နည်းပြအကောင့်ကို Varsity အသင်း သို့မဟုတ် ပြိုင်ပွဲဝင်အသင်းတစ်ခုခုနှင့် မချိတ်ဆက်ရသေးပါ။ စီမံခန့်ခွဲသူ (Admin) ထံ ဆက်သွယ်၍ အသင်းသတ်မှတ်ပေးရန် တောင်းဆိုနိုင်ပါသည်။"
                data-en="Your coach account has not been assigned to a Varsity or Tournament team yet. Contact an Administrator to assign your team scope."
            >
                သင့်နည်းပြအကောင့်ကို Varsity အသင်း သို့မဟုတ် ပြိုင်ပွဲဝင်အသင်းတစ်ခုခုနှင့် မချိတ်ဆက်ရသေးပါ။ စီမံခန့်ခွဲသူ (Admin) ထံ ဆက်သွယ်၍ အသင်းသတ်မှတ်ပေးရန် တောင်းဆိုနိုင်ပါသည်။
            </p>
        </section>
    @endif

    <section class="dash-hero">
        <div class="dash-hero-left">
            <span class="dash-hero-eyebrow">{{ $clubName }} · {{ $club['season'] ?? '2026/27' }}</span>
            <h2
                data-my="မင်္ဂလာပါ {{ $userName }} • {{ $roleTitle }}"
                data-en="Welcome, {{ $userName }} • {{ $roleTitle }}"
            >
                မင်္ဂလာပါ {{ $userName }} • {{ $roleTitle }}
            </h2>
            <p
                data-my="ပွဲစဉ်ဇယားများ၊ အသင်းအချက်အလက်များနှင့် အမှတ်ပေးဇယားများကို တစ်နေရာတည်းမှ စီမံကြည့်ရှုနိုင်ပါသည်။"
                data-en="Track match fixtures, team rosters, and standings from one overview."
            >
                ပွဲစဉ်ဇယားများ၊ အသင်းအချက်အလက်များနှင့် အမှတ်ပေးဇယားများကို တစ်နေရာတည်းမှ စီမံကြည့်ရှုနိုင်ပါသည်။
            </p>
        </div>

        <div class="dash-next-box">
            <span class="dash-next-label" data-my="လာမည့် / နောက်ဆုံးပွဲစဉ်" data-en="NEXT / LATEST MATCH">
                NEXT / LATEST MATCH
            </span>
            @if ($spotlight)
                <strong>{{ $spotlight['home_team'] }} vs {{ $spotlight['away_team'] }}</strong>
                <small>
                    {{ $spotlight['kickoff'] }}
                    {{ !empty($spotlight['venue']) ? ' · ' . $spotlight['venue'] : '' }}
                </small>
            @else
                <strong data-my="ပွဲစဉ်မရှိသေးပါ" data-en="No scheduled matches">ပွဲစဉ်မရှိသေးပါ</strong>
                <small data-my="ပွဲစဉ်အသစ်များ ထည့်သွင်းနိုင်ပါသည်။" data-en="Add fixtures from Fixtures or Competitions.">
                    ပွဲစဉ်အသစ်များ ထည့်သွင်းနိုင်ပါသည်။
                </small>
            @endif
        </div>
    </section>

    <div id="tournamentOverviewPanel" @if ($isVarsityCoach) hidden @endif>
    <div class="dash-kpi-grid">
        <article class="dash-kpi-card">
            <span class="dash-kpi-label" data-my="ပြိုင်ပွဲဝင်အသင်း စုစုပေါင်း" data-en="Total Internal Teams">
                ပြိုင်ပွဲဝင်အသင်း စုစုပေါင်း
            </span>
            <strong class="dash-kpi-value">{{ $totalInternalTeams }}</strong>
            <span
                class="dash-kpi-sub"
                data-my="ပြိုင်ပွဲ {{ count($tournaments) }} ခု"
                data-en="{{ count($tournaments) }} tournament(s)"
            >
                ပြိုင်ပွဲ {{ count($tournaments) }} ခု
            </span>
        </article>

        <article class="dash-kpi-card is-blue">
            <span class="dash-kpi-label" data-my="ကစားပြီးပွဲစဉ်" data-en="Matches Played">
                ကစားပြီးပွဲစဉ်
            </span>
            <strong class="dash-kpi-value">{{ count($results) }}</strong>
            <span
                class="dash-kpi-sub"
                data-my="လာမည့် {{ count($liveFixtures) }} · စုစုပေါင်း {{ count($liveFixtures) + count($results) }}"
                data-en="{{ count($liveFixtures) }} upcoming · {{ count($liveFixtures) + count($results) }} total"
            >
                လာမည့် {{ count($liveFixtures) }} · စုစုပေါင်း {{ count($liveFixtures) + count($results) }}
            </span>
        </article>

        <article class="dash-kpi-card is-blue">
            <span class="dash-kpi-label" data-my="ဦးဆောင်နေသောအသင်း" data-en="Leading Team">
                ဦးဆောင်နေသောအသင်း
            </span>
            <strong class="dash-kpi-value">{{ $leaderRow['team_name'] ?? '-' }}</strong>
            <span
                class="dash-kpi-sub"
                data-my="{{ $leaderRow ? ('#1 ဦးဆောင် · ' . $leaderRow['pts'] . ' မှတ်') : 'အမှတ်ပေးဇယား မရှိသေးပါ' }}"
                data-en="{{ $leaderRow ? ('#1 Leading · ' . $leaderRow['pts'] . ' pts') : 'No standings yet' }}"
            >
                {{ $leaderRow ? ('#1 ဦးဆောင် · ' . $leaderRow['pts'] . ' မှတ်') : 'အမှတ်ပေးဇယား မရှိသေးပါ' }}
            </span>
        </article>

        <article class="dash-kpi-card is-blue">
            <span class="dash-kpi-label" data-my="လာမည့်ပွဲစဉ်" data-en="Next Match">
                လာမည့်ပွဲစဉ်
            </span>
            <strong class="dash-kpi-value">
                {{ $spotlight ? ($spotlight['home_team'] . ' vs ' . $spotlight['away_team']) : '-' }}
            </strong>
            <span
                class="dash-kpi-sub"
                @if (!$spotlight)
                    data-my="လာမည့်ပွဲစဉ် မရှိသေးပါ"
                    data-en="No upcoming match"
                @endif
            >
                {{ $spotlight['kickoff'] ?? 'လာမည့်ပွဲစဉ် မရှိသေးပါ' }}
            </span>
        </article>
    </div>

    <div class="dash-two-col">
        <section class="dash-card">
            <header class="dash-card-head">
                <h3 data-my="ပွဲစဉ်နှင့် ရလဒ်များ" data-en="Fixtures & Results">
                    ပွဲစဉ်နှင့် ရလဒ်များ
                </h3>
                <a href="{{ route('fixtures.index') }}" class="dash-view-link" data-my="အားလုံးကြည့်ရန် →" data-en="View all →">
                    အားလုံးကြည့်ရန် →
                </a>
            </header>

            <div class="dash-table-wrap">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th data-my="ပွဲစဉ်" data-en="MATCHUP">ပွဲစဉ်</th>
                            <th data-my="အချိန် / ကွင်း" data-en="DATE / VENUE">အချိန် / ကွင်း</th>
                            <th data-my="အခြေအနေ" data-en="STATUS">အခြေအနေ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentMatches as $m)
                            @php
                                $done = $m['status'] === 'completed';
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $m['home_team'] }} vs {{ $m['away_team'] }}</strong>
                                    @if ($done)
                                        <span>({{ $m['home_score'] ?? 0 }} - {{ $m['away_score'] ?? 0 }})</span>
                                    @endif
                                    <div class="dash-muted">{{ $m['competition'] }}</div>
                                </td>
                                <td>
                                    <div>{{ $m['kickoff'] }}</div>
                                    <div class="dash-muted">{{ $m['venue'] ?: '-' }}</div>
                                </td>
                                <td>
                                    <span
                                        class="dash-pill {{ $done ? '' : 'is-scheduled' }}"
                                        data-my="{{ $done ? 'ပြီးဆုံး' : 'စီစဉ်ထား' }}"
                                        data-en="{{ $done ? 'Completed' : 'Scheduled' }}"
                                    >
                                        {{ $done ? 'ပြီးဆုံး' : 'စီစဉ်ထား' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="dash-muted" data-my="ပွဲစဉ်မှတ်တမ်း မရှိသေးပါ။" data-en="No fixtures recorded yet.">
                                    ပွဲစဉ်မှတ်တမ်း မရှိသေးပါ။
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="dash-card">
            <header class="dash-card-head">
                <h3 data-my="အမှတ်ပေးဇယား အနှစ်ချုပ်" data-en="{{ $snapshotTitle }}">
                    အမှတ်ပေးဇယား အနှစ်ချုပ်
                </h3>
                <a href="{{ Route::has('league.index') ? route('league.index') : route('fixtures.index') }}" class="dash-view-link" data-my="ဇယားအပြည့် →" data-en="Full table →">
                    ဇယားအပြည့် →
                </a>
            </header>

            @if ($snapshotGroup && !empty($snapshotGroup['rows']))
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th data-my="အသင်း" data-en="TEAM">အသင်း</th>
                                <th>P</th>
                                <th>W</th>
                                <th>D</th>
                                <th>L</th>
                                <th>GD</th>
                                <th>PTS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($snapshotGroup['rows'] as $idx => $r)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td><strong>{{ $r['team_name'] }}</strong></td>
                                    <td>{{ $r['played'] }}</td>
                                    <td>{{ $r['won'] }}</td>
                                    <td>{{ $r['drawn'] }}</td>
                                    <td>{{ $r['lost'] }}</td>
                                    <td>{{ $r['gd'] >= 0 ? '+' . $r['gd'] : $r['gd'] }}</td>
                                    <td><strong>{{ $r['pts'] }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="dash-muted" data-my="အမှတ်ပေးဇယား ဒေတာ မရှိသေးပါ။" data-en="No standings data recorded yet.">
                    အမှတ်ပေးဇယား ဒေတာ မရှိသေးပါ။
                </p>
            @endif
        </section>
    </div>
    </div>

    <div id="varsityOverviewPanel" @if (!$isVarsityCoach) hidden @endif>
        <div class="dash-kpi-grid">
            <article class="dash-kpi-card">
                <span class="dash-kpi-label" data-my="Varsity ကစားသမား" data-en="Varsity Squad">
                    Varsity ကစားသမား
                </span>
                <strong class="dash-kpi-value">{{ count($varsitySquad) }}</strong>
                <span class="dash-kpi-sub" data-my="မှတ်ပုံတင်ပြီး ကစားသမား" data-en="Registered club players">
                    မှတ်ပုံတင်ပြီး ကစားသမား
                </span>
            </article>
            <article class="dash-kpi-card is-blue">
                <span class="dash-kpi-label" data-my="Varsity ပွဲစဉ်များ" data-en="Varsity Matches">
                    Varsity ပွဲစဉ်များ
                </span>
                <strong class="dash-kpi-value">{{ count($varsityMatches) }}</strong>
                <span class="dash-kpi-sub" data-my="စီစဉ်ထား / ကစားပြီး" data-en="Scheduled & completed">
                    စီစဉ်ထား / ကစားပြီး
                </span>
            </article>
            <article class="dash-kpi-card is-blue">
                <span class="dash-kpi-label" data-my="ယခုအပတ် လေ့ကျင့်ရေး" data-en="Weekly Training">
                    ယခုအပတ် လေ့ကျင့်ရေး
                </span>
                <strong class="dash-kpi-value">{{ count($weeklyTraining) }}</strong>
                <span class="dash-kpi-sub" data-my="တနင်္လာ – တနင်္ဂနွေ" data-en="Mon – Sun sessions">
                    တနင်္လာ – တနင်္ဂနွေ
                </span>
            </article>
            <article class="dash-kpi-card">
                <span class="dash-kpi-label" data-my="အိမ်ကွင်း" data-en="Home Ground">
                    အိမ်ကွင်း
                </span>
                <strong class="dash-kpi-value" style="font-size:1.1rem;">{{ $club['home_ground'] ?? 'UCSH Pitch' }}</strong>
                <span class="dash-kpi-sub">{{ $clubName }}</span>
            </article>
        </div>

        <section class="dash-card" style="margin-top:16px;">
            <header class="dash-card-head">
                <h3 data-my="Varsity ပွဲစဉ်နှင့် လူစာရင်း" data-en="Varsity Team Quick View">
                    Varsity ပွဲစဉ်နှင့် လူစာရင်း
                </h3>
                <a href="{{ route('squad.index') }}" class="dash-view-link" data-my="ကစားသမားများသို့ →" data-en="Manage squad →">
                    ကစားသမားများသို့ →
                </a>
            </header>
            @if ($varsityMatches !== [])
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th data-my="ပွဲစဉ်" data-en="MATCHUP">ပွဲစဉ်</th>
                                <th data-my="အချိန် / ကွင်း" data-en="DATE / VENUE">အချိန် / ကွင်း</th>
                                <th data-my="အခြေအနေ" data-en="STATUS">အခြေအနေ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (array_slice($varsityMatches, 0, 5) as $vm)
                                <tr>
                                    <td><strong>{{ $vm['home_team'] }} vs {{ $vm['away_team'] }}</strong></td>
                                    <td>{{ $vm['kickoff'] }}{{ !empty($vm['venue']) ? ' · ' . $vm['venue'] : '' }}</td>
                                    <td>{{ ucfirst($vm['status'] ?? 'scheduled') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="dash-muted" data-my="Varsity ပွဲစဉ် မရှိသေးပါ။" data-en="No Varsity fixtures scheduled yet.">
                    Varsity ပွဲစဉ် မရှိသေးပါ။
                </p>
            @endif
        </section>
    </div>

    @auth
        @php
            $weekStart = now()->startOfWeek();
            $weekDays = [];
            for ($d = 0; $d < 7; $d++) {
                $dayObj = $weekStart->copy()->addDays($d);
                $dateKey = $dayObj->format('Y-m-d');
                $weekDays[$dateKey] = [
                    'label' => $dayObj->format('D d'),
                    'sessions' => [],
                ];
            }
            foreach ($weeklyTraining as $ts) {
                $key = substr((string) ($ts['starts_at'] ?? ''), 0, 10);
                if (isset($weekDays[$key])) {
                    $weekDays[$key]['sessions'][] = $ts;
                }
            }
        @endphp
        <section id="varsityTrainingStrip" class="dash-card" @if (!$isVarsityCoach) hidden @endif>
            <header class="dash-card-head">
                <h3 data-my="တစ်ပတ်စာ လေ့ကျင့်ရေးအစီအစဉ် (တနင်္လာ – တနင်္ဂနွေ)" data-en="Weekly Training Strip (Mon – Sun)">
                    တစ်ပတ်စာ လေ့ကျင့်ရေးအစီအစဉ် (တနင်္လာ – တနင်္ဂနွေ)
                </h3>
                <a href="{{ Route::has('training.index') ? route('training.index') : '#training' }}" class="dash-view-link" data-my="လေ့ကျင့်ရေးသို့ →" data-en="Manage training →">
                    လေ့ကျင့်ရေးသို့ →
                </a>
            </header>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;">
                @foreach ($weekDays as $day)
                    <div style="padding:10px;border-radius:10px;border:1px solid var(--border);background:var(--bg-page);">
                        <strong style="display:block;font-size:12px;margin-bottom:4px;">{{ $day['label'] }}</strong>
                        @forelse ($day['sessions'] as $sess)
                            <div style="font-size:12px;margin-bottom:4px;">
                                <span class="dash-pill">{{ substr((string) $sess['starts_at'], 11, 5) }}</span>
                                <div>{{ $sess['title'] }}</div>
                            </div>
                        @empty
                            <span
                                class="dash-muted"
                                style="font-size:11px;"
                                data-my="နားရက် / လေ့ကျင့်ရေးမရှိ"
                                data-en="Rest / No session"
                            >နားရက် / လေ့ကျင့်ရေးမရှိ</span>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </section>
    @endauth
</div>
@endsection
