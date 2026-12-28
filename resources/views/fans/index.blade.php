@extends('layouts.app')

@section('title', 'ပရိသတ် စင်တာ · Football Planner')
@section('page-title', 'ပရိသတ် စင်တာ')
@section('page-title-my', 'ပရိသတ် စင်တာ')
@section('page-title-en', 'Public Fan Portal')

@section('content')
@php
    $club = $overview['club'] ?? [];
    $liveFixtures = $overview['liveFixtures'] ?? [];
    $results = $overview['results'] ?? [];
    $clubStandings = $overview['clubStandings'] ?? [];
    $tournamentStandings = $overview['tournamentStandings'] ?? [];
    $topScorers = $overview['topScorers'] ?? [];
    $squads = $overview['squads'] ?? [];
    $tournaments = $overview['tournaments'] ?? [];
    $fanNews = $overview['fanNews'] ?? [];
    $adminAnnouncements = $overview['adminAnnouncements'] ?? [];
@endphp

<section
    id="fansPortalApp"
    class="fans-page"
    data-base-url="{{ url('/') }}"
>
    <header class="panel-card fan-hero">
        <div class="fan-hero-main">
            <div class="fan-hero-badges">
                <span class="fan-pill fan-pill-live" data-my="အများပြည်သူ စင်တာ" data-en="Public Fan Portal">
                    အများပြည်သူ စင်တာ
                </span>
                @if (!empty($club['season']))
                    <span class="fan-pill">{{ $club['season'] }}</span>
                @endif
                @if (!empty($club['competition']))
                    <span class="fan-pill">{{ $club['competition'] }}</span>
                @endif
            </div>
            <h1>{{ $club['team_name'] ?? 'UCSH Football Hub' }}</h1>
            <p class="fan-muted">
                @if (!empty($club['home_venue']))
                    <span>🏟 {{ $club['home_venue'] }}</span>
                @endif
                @if (!empty($club['coach_name']))
                    <span> · 👔 {{ $club['coach_name'] }}</span>
                @endif
            </p>
        </div>

        <div class="fan-hero-stats">
            <div class="fan-stat-box">
                <span data-my="တိုက်ရိုက်/လာမည့်ပွဲ" data-en="Live & Fixtures">တိုက်ရိုက်/လာမည့်ပွဲ</span>
                <strong id="fanCountFixtures">{{ count($liveFixtures) }}</strong>
            </div>
            <div class="fan-stat-box">
                <span data-my="ပွဲရလဒ်များ" data-en="Results">ပွဲရလဒ်များ</span>
                <strong id="fanCountResults">{{ count($results) }}</strong>
            </div>
            <div class="fan-stat-box">
                <span data-my="ကစားသမားများ" data-en="Squad">ကစားသမားများ</span>
                <strong id="fanCountSquads">{{ count($squads) }}</strong>
            </div>
            <div class="fan-stat-box">
                <span data-my="ပြိုင်ပွဲများ" data-en="Tournaments">ပြိုင်ပွဲများ</span>
                <strong id="fanCountTournaments">{{ count($tournaments) }}</strong>
            </div>
        </div>
    </header>

    <nav class="fan-tabs" aria-label="Fan Portal Sections">
        <button type="button" class="fan-tab is-active" data-fan-tab="all" data-my="အားလုံး" data-en="All">
            အားလုံး
        </button>
        <button type="button" class="fan-tab" data-fan-tab="fixtures" data-my="ပွဲစဉ်များ" data-en="Live Fixtures">
            ပွဲစဉ်များ
        </button>
        <button type="button" class="fan-tab" data-fan-tab="results" data-my="ရလဒ်များ" data-en="Results">
            ရလဒ်များ
        </button>
        <button type="button" class="fan-tab" data-fan-tab="standings" data-my="အမှတ်ပေးဇယား" data-en="Standings">
            အမှတ်ပေးဇယား
        </button>
        <button type="button" class="fan-tab" data-fan-tab="squads" data-my="အသင်းလူစာရင်း" data-en="Squads">
            အသင်းလူစာရင်း
        </button>
        <button type="button" class="fan-tab" data-fan-tab="tournaments" data-my="ပြိုင်ပွဲများ" data-en="Tournaments">
            ပြိုင်ပွဲများ
        </button>
        <button type="button" class="fan-tab" data-fan-tab="news" data-my="ပရိသတ်သတင်း" data-en="Fan News">
            ပရိသတ်သတင်း
        </button>
        <button type="button" id="fanRefreshBtn" class="fan-refresh-btn" data-my="↻ ပြန်ဆွဲမည်" data-en="↻ Refresh">
            ↻ ပြန်ဆွဲမည်
        </button>
    </nav>

    <section id="fanLiveFixtures" class="panel-card fan-section" data-fan-section="fixtures">
        <header class="fan-section-head">
            <div>
                <h2 data-my="တိုက်ရိုက်နှင့် လာမည့်ပွဲစဉ်များ" data-en="Live & Upcoming Fixtures">
                    တိုက်ရိုက်နှင့် လာမည့်ပွဲစဉ်များ
                </h2>
                <p class="fan-muted" data-my="ကလပ်နှင့် ကျောင်းတွင်းပြိုင်ပွဲ ပွဲစဉ်ဇယား" data-en="Live matchday and scheduled fixtures across club and tournaments">
                    ကလပ်နှင့် ကျောင်းတွင်းပြိုင်ပွဲ ပွဲစဉ်ဇယား
                </p>
            </div>
        </header>

        <div id="fanFixturesList" class="fan-match-grid">
            @forelse ($liveFixtures as $match)
                <article class="fan-match-card">
                    <div class="fan-match-top">
                        <span class="fan-pill {{ !empty($match['is_live']) ? 'fan-pill-live' : 'fan-pill-upcoming' }}">
                            {{ !empty($match['is_live']) ? 'LIVE / MATCHDAY' : 'UPCOMING' }}
                        </span>
                        <span class="fan-muted">{{ $match['competition'] }}</span>
                    </div>
                    <div class="fan-match-teams">
                        <strong>{{ $match['home_team'] }}</strong>
                        <span class="fan-vs">VS</span>
                        <strong>{{ $match['away_team'] }}</strong>
                    </div>
                    <div class="fan-match-meta">
                        <span>🕒 {{ $match['kickoff'] }}</span>
                        @if (!empty($match['venue']))
                            <span>📍 {{ $match['venue'] }}</span>
                        @endif
                    </div>
                </article>
            @empty
                <p class="fan-empty" data-my="လက်ရှိ လာမည့်ပွဲစဉ် မရှိသေးပါ။" data-en="No live or upcoming fixtures scheduled yet.">
                    လက်ရှိ လာမည့်ပွဲစဉ် မရှိသေးပါ။
                </p>
            @endforelse
        </div>
    </section>

    <section id="fanResults" class="panel-card fan-section" data-fan-section="results">
        <header class="fan-section-head">
            <div>
                <h2 data-my="ပွဲပြီး ရလဒ်များ" data-en="Match Results & Highlights">
                    ပွဲပြီး ရလဒ်များ
                </h2>
                <p class="fan-muted" data-my="အပြီးသတ်ရမှတ်များနှင့် ဂိုး/ကတ် မှတ်တမ်းများ" data-en="Final scores with goal scorers and card events">
                    အပြီးသတ်ရမှတ်များနှင့် ဂိုး/ကတ် မှတ်တမ်းများ
                </p>
            </div>
        </header>

        <div id="fanResultsList" class="fan-match-grid">
            @forelse ($results as $match)
                <article class="fan-match-card">
                    <div class="fan-match-top">
                        <span class="fan-pill">FULL TIME</span>
                        <span class="fan-muted">{{ $match['competition'] }}</span>
                    </div>
                    <div class="fan-match-scoreline">
                        <span class="fan-team-name">{{ $match['home_team'] }}</span>
                        <strong class="fan-score-box">
                            {{ $match['home_score'] ?? 0 }} - {{ $match['away_score'] ?? 0 }}
                        </strong>
                        <span class="fan-team-name fan-team-right">{{ $match['away_team'] }}</span>
                    </div>
                    @if (!empty($match['goals']) || !empty($match['cards']))
                        <div class="fan-event-chips">
                            @foreach ($match['goals'] as $goal)
                                <span class="fan-event-chip">
                                    ⚽ {{ $goal['player_name'] }} ({{ $goal['minute'] }}')
                                </span>
                            @endforeach
                            @foreach ($match['cards'] as $card)
                                <span class="fan-event-chip">
                                    {{ $card['card_type'] === 'red' ? '🟥' : '🟨' }}
                                    {{ $card['player_name'] }} ({{ $card['minute'] }}')
                                </span>
                            @endforeach
                        </div>
                    @endif
                    <div class="fan-match-meta">
                        <span>📅 {{ $match['kickoff'] }}</span>
                        @if (!empty($match['venue']))
                            <span>📍 {{ $match['venue'] }}</span>
                        @endif
                    </div>
                </article>
            @empty
                <p class="fan-empty" data-my="ပွဲပြီး ရလဒ်မှတ်တမ်း မရှိသေးပါ။" data-en="No completed match results yet.">
                    ပွဲပြီး ရလဒ်မှတ်တမ်း မရှိသေးပါ။
                </p>
            @endforelse
        </div>
    </section>

    <section id="fanStandings" class="panel-card fan-section" data-fan-section="standings">
        <header class="fan-section-head">
            <div>
                <h2 data-my="အမှတ်ပေးဇယားနှင့် ဂိုးသွင်းအများဆုံး" data-en="Standings & Top Scorers">
                    အမှတ်ပေးဇယားနှင့် ဂိုးသွင်းအများဆုံး
                </h2>
                <p class="fan-muted" data-my="ကလပ်လိဂ်နှင့် ပြိုင်ပွဲအလိုက် ရပ်တည်မှုဇယား" data-en="League table, tournament group tables, and club goal leaders">
                    ကလပ်လိဂ်နှင့် ပြိုင်ပွဲအလိုက် ရပ်တည်မှုဇယား
                </p>
            </div>
        </header>

        <div id="fanStandingsWrap" class="fan-standings-wrap">
            <div class="fan-table-block">
                <h3 data-my="ကလပ်ပွဲစဉ် အမှတ်ပေးဇယား" data-en="Club League Standings">
                    ကလပ်ပွဲစဉ် အမှတ်ပေးဇယား
                </h3>
                @if ($clubStandings !== [])
                    <div class="fan-table-scroll">
                        <table class="fan-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th data-my="အသင်း" data-en="Team">အသင်း</th>
                                    <th>P</th>
                                    <th>W</th>
                                    <th>D</th>
                                    <th>L</th>
                                    <th>GF</th>
                                    <th>GA</th>
                                    <th>GD</th>
                                    <th>Pts</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clubStandings as $idx => $row)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td><strong>{{ $row['team_name'] }}</strong></td>
                                        <td>{{ $row['played'] }}</td>
                                        <td>{{ $row['won'] }}</td>
                                        <td>{{ $row['drawn'] }}</td>
                                        <td>{{ $row['lost'] }}</td>
                                        <td>{{ $row['gf'] }}</td>
                                        <td>{{ $row['ga'] }}</td>
                                        <td>{{ $row['gd'] }}</td>
                                        <td><strong>{{ $row['pts'] }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="fan-empty" data-my="ကလပ်အမှတ်ပေးဇယား မရှိသေးပါ။" data-en="No completed club fixtures for standings yet.">
                        ကလပ်အမှတ်ပေးဇယား မရှိသေးပါ။
                    </p>
                @endif
            </div>

            @foreach ($tournamentStandings as $compTable)
                @foreach ($compTable['groups'] as $group)
                    <div class="fan-table-block">
                        <h3>{{ $compTable['competition_name'] }} · {{ $group['group_name'] }}</h3>
                        <div class="fan-table-scroll">
                            <table class="fan-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th data-my="အသင်း" data-en="Team">အသင်း</th>
                                        <th>P</th>
                                        <th>W</th>
                                        <th>D</th>
                                        <th>L</th>
                                        <th>GF</th>
                                        <th>GA</th>
                                        <th>GD</th>
                                        <th>Pts</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($group['rows'] as $idx => $row)
                                        <tr>
                                            <td>{{ $idx + 1 }}</td>
                                            <td><strong>{{ $row['team_name'] }}</strong></td>
                                            <td>{{ $row['played'] }}</td>
                                            <td>{{ $row['won'] }}</td>
                                            <td>{{ $row['drawn'] }}</td>
                                            <td>{{ $row['lost'] }}</td>
                                            <td>{{ $row['gf'] }}</td>
                                            <td>{{ $row['ga'] }}</td>
                                            <td>{{ $row['gd'] }}</td>
                                            <td><strong>{{ $row['pts'] }}</strong></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            @endforeach

            @if ($topScorers !== [])
                <div class="fan-table-block">
                    <h3 data-my="ဂိုးသွင်းအများဆုံး ကစားသမားများ" data-en="Top Scorers">
                        ဂိုးသွင်းအများဆုံး ကစားသမားများ
                    </h3>
                    <div class="fan-scorer-list">
                        @foreach ($topScorers as $scorer)
                            <div class="fan-scorer-row">
                                <span>
                                    #{{ $scorer['shirt_number'] ?? '-' }}
                                    <strong>{{ $scorer['full_name'] }}</strong>
                                    <small class="fan-muted">({{ $scorer['position'] ?: 'Player' }})</small>
                                </span>
                                <strong>⚽ {{ $scorer['goals'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    <section id="fanSquads" class="panel-card fan-section" data-fan-section="squads">
        <header class="fan-section-head">
            <div>
                <h2 data-my="အသင်းလူစာရင်း (Squads)" data-en="Public Club Squads">
                    အသင်းလူစာရင်း (Squads)
                </h2>
                <p class="fan-muted" data-my="ကစားသမား ဂျာစီနံပါတ်၊ နေရာ၊ ပွဲထွက်အဆင့်နှင့် ဂိုးမှတ်တမ်း" data-en="Positions, shirt numbers, captain badges, and match stats">
                    ကစားသမား ဂျာစီနံပါတ်၊ နေရာ၊ ပွဲထွက်အဆင့်နှင့် ဂိုးမှတ်တမ်း
                </p>
            </div>
            <select id="fanSquadPosFilter" class="form-select" aria-label="Filter squad by position">
                <option value="all" data-my="နေရာအားလုံး (All)" data-en="All Positions">နေရာအားလုံး (All)</option>
                <option value="GK">GK</option>
                <option value="DF">DF</option>
                <option value="MF">MF</option>
                <option value="FW">FW</option>
            </select>
        </header>

        <div id="fanSquadsWrap" class="fan-table-scroll">
            @if ($squads !== [])
                <table class="fan-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th data-my="ကစားသမား" data-en="Player">ကစားသမား</th>
                            <th data-my="နေရာ" data-en="Pos">နေရာ</th>
                            <th data-my="ပွဲထွက်အဆင့်" data-en="Lineup">ပွဲထွက်အဆင့်</th>
                            <th data-my="ပွဲပေါင်း" data-en="Apps">ပွဲပေါင်း</th>
                            <th data-my="သွင်းဂိုး" data-en="Goals">သွင်းဂိုး</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($squads as $player)
                            <tr data-pos="{{ $player['position'] }}">
                                <td>{{ $player['shirt_number'] ?? '-' }}</td>
                                <td>
                                    <strong>{{ $player['full_name'] }}</strong>
                                    @if (!empty($player['is_captain']))
                                        <span class="fan-captain-badge">C</span>
                                    @endif
                                </td>
                                <td>{{ $player['position'] ?: '-' }}</td>
                                <td>{{ ucfirst($player['lineup_role']) }}</td>
                                <td>{{ $player['appearances'] }}</td>
                                <td>{{ $player['goals'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="fan-empty" data-my="အသင်းလူစာရင်း မရှိသေးပါ။" data-en="No public squad players listed yet.">
                    အသင်းလူစာရင်း မရှိသေးပါ။
                </p>
            @endif
        </div>
    </section>

    <section id="fanTournaments" class="panel-card fan-section" data-fan-section="tournaments">
        <header class="fan-section-head">
            <div>
                <h2 data-my="ကျောင်းတွင်းနှင့် ပြိုင်ပွဲများ" data-en="Tournaments & Participating Teams">
                    ကျောင်းတွင်းနှင့် ပြိုင်ပွဲများ
                </h2>
                <p class="fan-muted" data-my="ပြိုင်ပွဲအချက်အလက်များ၊ အုပ်စုခွဲဝေမှုနှင့် ပါဝင်သောအသင်းများ" data-en="Competition details, groups, and registered team rosters">
                    ပြိုင်ပွဲအချက်အလက်များ၊ အုပ်စုခွဲဝေမှုနှင့် ပါဝင်သောအသင်းများ
                </p>
            </div>
        </header>

        <div id="fanTournamentsList" class="fan-tournament-grid">
            @forelse ($tournaments as $comp)
                <article class="fan-tournament-card">
                    <div class="fan-match-top">
                        <span class="fan-pill">{{ strtoupper($comp['status']) }}</span>
                        <span class="fan-muted">{{ $comp['season'] }} · {{ $comp['format'] }}</span>
                    </div>
                    <h3>{{ $comp['name'] }}</h3>
                    @if (!empty($comp['venue']) || !empty($comp['starts_on']))
                        <p class="fan-muted">
                            {{ $comp['starts_on'] ?? '' }}
                            {{ !empty($comp['ends_on']) ? ' - ' . $comp['ends_on'] : '' }}
                            {{ !empty($comp['venue']) ? ' · ' . $comp['venue'] : '' }}
                        </p>
                    @endif
                    <div class="fan-comp-teams">
                        @forelse ($comp['teams'] as $team)
                            <div class="fan-comp-team">
                                <strong>
                                    {{ $team['team_name'] }}
                                    @if (!empty($team['group_name']))
                                        ({{ $team['group_name'] }})
                                    @endif
                                </strong>
                                <small class="fan-muted">
                                    {{ count($team['players']) }} players
                                </small>
                            </div>
                        @empty
                            <span class="fan-muted">No teams registered yet.</span>
                        @endforelse
                    </div>
                </article>
            @empty
                <p class="fan-empty" data-my="လက်ရှိ ပြိုင်ပွဲစာရင်း မရှိသေးပါ။" data-en="No tournaments created yet.">
                    လက်ရှိ ပြိုင်ပွဲစာရင်း မရှိသေးပါ။
                </p>
            @endforelse
        </div>
    </section>

    <div class="fan-section" data-fan-section="news">
        @include('fans.partials.announcements', [
            'fanNews' => $fanNews,
            'adminAnnouncements' => $adminAnnouncements,
        ])
    </div>
</section>
@endsection
