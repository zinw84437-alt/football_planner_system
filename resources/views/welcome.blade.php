@extends('layouts.app')

@section('title', 'ပင်မစာမျက်နှာ · Football Planner')
@section('page-title', 'ပင်မစာမျက်နှာ')
@section('page-title-my', 'ပင်မစာမျက်နှာ')
@section('page-title-en', 'Overview')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/dashboard.css') }}?v={{ filemtime(public_path('css/pages/dashboard.css')) }}" />
@endpush

@section('content')
@php
    $user = auth()->user();
    $role = $user?->role ?? 'guest';
    $userName = $user?->full_name ?? $user?->name ?? 'Member';
    $roleTitle = $role === 'admin' ? 'Administrator' : ucfirst($role);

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
@endphp

<div class="dash-page">
    <section class="dash-hero">
        <div class="dash-hero-left">
            <span class="dash-hero-eyebrow">{{ $clubName }} · {{ $club['season'] ?? '2026/27' }}</span>
            <h2>Welcome, {{ $userName }} • {{ $roleTitle }}</h2>
            <p
                data-my="ကျောင်းတွင်းပြိုင်ပွဲ ပွဲစဉ်များ၊ ပါဝင်သောအသင်းများနှင့် အမှတ်ပေးဇယားများကို တစ်နေရာတည်းမှ စီမံကြည့်ရှုနိုင်ပါသည်။"
                data-en="Track school tournament fixtures, participating teams, and standings from one view."
            >
                ကျောင်းတွင်းပြိုင်ပွဲ ပွဲစဉ်များ၊ ပါဝင်သောအသင်းများနှင့် အမှတ်ပေးဇယားများကို တစ်နေရာတည်းမှ စီမံကြည့်ရှုနိုင်ပါသည်။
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

    <div class="dash-kpi-grid">
        <article class="dash-kpi-card">
            <span class="dash-kpi-label" data-my="ပြိုင်ပွဲဝင်အသင်း စုစုပေါင်း" data-en="Total Internal Teams">
                ပြိုင်ပွဲဝင်အသင်း စုစုပေါင်း
            </span>
            <strong class="dash-kpi-value">{{ $totalInternalTeams }}</strong>
            <span class="dash-kpi-sub">{{ count($tournaments) }} tournament(s)</span>
        </article>

        <article class="dash-kpi-card is-blue">
            <span class="dash-kpi-label" data-my="ကစားပြီးပွဲစဉ်" data-en="Matches Played">
                ကစားပြီးပွဲစဉ်
            </span>
            <strong class="dash-kpi-value">{{ count($results) }}</strong>
            <span class="dash-kpi-sub">{{ count($liveFixtures) }} upcoming · {{ count($liveFixtures) + count($results) }} total</span>
        </article>

        <article class="dash-kpi-card is-blue">
            <span class="dash-kpi-label" data-my="ဦးဆောင်နေသောအသင်း" data-en="Leading Team">
                ဦးဆောင်နေသောအသင်း
            </span>
            <strong class="dash-kpi-value">{{ $leaderRow['team_name'] ?? '-' }}</strong>
            <span class="dash-kpi-sub">
                {{ $leaderRow ? ('#1 Leading · ' . $leaderRow['pts'] . ' pts') : 'No standings yet' }}
            </span>
        </article>

        <article class="dash-kpi-card is-blue">
            <span class="dash-kpi-label" data-my="လာမည့်ပွဲစဉ်" data-en="Next Match">
                လာမည့်ပွဲစဉ်
            </span>
            <strong class="dash-kpi-value">
                {{ $spotlight ? ($spotlight['home_team'] . ' vs ' . $spotlight['away_team']) : '-' }}
            </strong>
            <span class="dash-kpi-sub">{{ $spotlight['kickoff'] ?? 'No upcoming match' }}</span>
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
                            <th>MATCHUP</th>
                            <th>DATE / VENUE</th>
                            <th>STATUS</th>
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
                                    <span class="dash-pill {{ $done ? '' : 'is-scheduled' }}">
                                        {{ $done ? 'Completed' : 'Scheduled' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="dash-muted">No fixtures recorded yet.</td>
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
                <a href="{{ route('fixtures.index') }}#standings" class="dash-view-link" data-my="ဇယားအပြည့် →" data-en="Full table →">
                    ဇယားအပြည့် →
                </a>
            </header>

            @if ($snapshotGroup && !empty($snapshotGroup['rows']))
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>TEAM</th>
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
                <p class="dash-muted">No standings data recorded yet.</p>
            @endif
        </section>
    </div>

    @auth
        @php
            $weeklyTraining = $overview['weeklyTraining'] ?? [];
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
        <section id="varsityTrainingStrip" class="dash-card" hidden>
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
                            <span class="dash-muted" style="font-size:11px;">Rest / No session</span>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </section>
    @endauth
</div>
@endsection
