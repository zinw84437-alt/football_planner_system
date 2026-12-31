@php
    $club = $overview['club'] ?? [];
    $spotlight = $overview['spotlight'] ?? null;
    $liveFixtures = $overview['liveFixtures'] ?? [];
    $results = $overview['results'] ?? [];
    $allMatches = array_merge($liveFixtures, $results);
    $clubStandings = $overview['clubStandings'] ?? [];
    $tournamentStandings = $overview['tournamentStandings'] ?? [];
    $topScorers = $overview['topScorers'] ?? [];
    $squads = $overview['squads'] ?? [];
    $tournaments = $overview['tournaments'] ?? [];
    $fanNews = $overview['fanNews'] ?? [];
    $adminAnnouncements = $overview['adminAnnouncements'] ?? [];
    $clubName = $club['team_name'] ?? 'UCSH Football';
    $user = auth()->user();
    $role = $user?->role ?? 'guest';

    $knockoutMatches = array_values(array_filter(
        $allMatches,
        function (array $m) {
            $stage = mb_strtolower((string) ($m['stage'] ?? 'group'));
            if ($stage !== 'group' && $stage !== '') {
                return true;
            }
            $lbl = mb_strtolower((string) ($m['stage_label'] ?? ''));

            return str_contains($lbl, 'final')
                || str_contains($lbl, 'semi')
                || str_contains($lbl, '3rd');
        }
    ));
@endphp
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
        data-title-my="UCSH ဘောလုံးအသင်း · ပွဲစဉ်စင်တာ"
        data-title-en="UCSH Football · Match Center"
    >UCSH Football · Match Center</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}" />
    <link
        rel="stylesheet"
        href="{{ asset('css/pages/fans.css') }}?v={{ file_exists(public_path('css/pages/fans.css')) ? filemtime(public_path('css/pages/fans.css')) : '1' }}"
    />
    <script defer src="{{ asset('js/app.js') }}"></script>
    <script
        defer
        src="{{ asset('js/pages/fans.js') }}?v={{ file_exists(public_path('js/pages/fans.js')) ? filemtime(public_path('js/pages/fans.js')) : '1' }}"
    ></script>
</head>
<body class="mc-body">
    <div id="fansPortalApp" class="mc-shell" data-base-url="{{ url('/') }}">
        <header class="mc-navbar">
            <a href="{{ route('fans.index') }}" class="mc-brand">
                <span class="mc-brand-icon" aria-hidden="true">⚽</span>
                <span class="mc-brand-text">
                    <strong>{{ $clubName }}</strong>
                    <small data-my="ပွဲစဉ်စင်တာ" data-en="Match Center">ပွဲစဉ်စင်တာ</small>
                </span>
            </a>

            <nav class="mc-nav-links" aria-label="Fan Portal Navigation">
                <button type="button" class="mc-nav-pill is-active" data-mc-view="home" data-my="ပင်မစာမျက်နှာ" data-en="Home">
                    ပင်မစာမျက်နှာ
                </button>
                <button type="button" class="mc-nav-pill" data-mc-view="tournament" data-my="ကျောင်းပြိုင်ပွဲ" data-en="School Tournament">
                    ကျောင်းပြိုင်ပွဲ
                </button>
                <button type="button" class="mc-nav-pill" data-mc-view="club" data-my="အသင်းလူစာရင်း" data-en="Phoenix F.C">
                    အသင်းလူစာရင်း
                </button>
                <button type="button" class="mc-nav-pill" data-mc-view="announcements" data-my="ကြေညာချက်များ" data-en="Announcements">
                    ကြေညာချက်များ
                </button>
            </nav>

            <div class="mc-nav-actions">
                <div class="ui-lang-dropdown" data-lang-dropdown>
                    <button type="button" class="mc-chip-btn ui-lang-trigger">
                        <span>🌐</span>
                        <span class="ui-lang-current">မြန်မာ</span>
                        <span>▾</span>
                    </button>
                    <div class="ui-lang-menu" hidden>
                        <button type="button" class="ui-lang-option is-selected" data-lang-option="my">
                            မြန်မာ
                        </button>
                        <button type="button" class="ui-lang-option" data-lang-option="en">
                            English
                        </button>
                    </div>
                </div>

                <button type="button" class="mc-chip-btn profile-theme-toggle-btn" aria-checked="true">
                    <span class="profile-item-label" data-my="အမှောင်စနစ်" data-en="Dark Mode">အမှောင်စနစ်</span>
                    <span class="profile-theme-switch is-on"></span>
                </button>

                @auth
                    <a
                        href="{{ $role === 'player' ? route('player.dashboard') : route('home') }}"
                        class="mc-cta-btn"
                        data-my="ဒိုင်ခွက် ↗"
                        data-en="Dashboard ↗"
                    >
                        ဒိုင်ခွက် ↗
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="mc-cta-btn"
                        data-my="ဝင်ရောက်ရန် ↗"
                        data-en="Get Started ↗"
                    >
                        ဝင်ရောက်ရန် ↗
                    </a>
                @endauth
            </div>
        </header>

        <main class="mc-main">
            <section id="fanSpotlight" class="mc-spotlight" data-mc-section="home tournament club">
                <div class="mc-pitch-lines" aria-hidden="true">
                    <span class="mc-pitch-box mc-pitch-left"></span>
                    <span class="mc-pitch-midline"></span>
                    <span class="mc-pitch-circle"></span>
                    <span class="mc-pitch-box mc-pitch-right"></span>
                </div>

                @if ($spotlight)
                    <div class="mc-spotlight-top">
                        <div class="mc-badge-row">
                            <span class="mc-badge mc-badge-lime" data-my="အထူးပွဲစဉ်" data-en="NEXT MATCH SPOTLIGHT">
                                NEXT MATCH SPOTLIGHT
                            </span>
                            <span class="mc-badge">{{ strtoupper($spotlight['competition']) }}</span>
                        </div>
                        @if ($spotlight['status'] === 'completed')
                            <span class="mc-badge mc-badge-emerald" data-my="ပွဲပြီးဆုံး" data-en="FULL TIME">FULL TIME</span>
                        @elseif (!empty($spotlight['is_live']))
                            <span class="mc-badge mc-badge-emerald" data-my="တိုက်ရိုက်" data-en="LIVE NOW">LIVE NOW</span>
                        @elseif (!empty($spotlight['is_today']))
                            <span class="mc-badge mc-badge-emerald" data-my="ယနေ့ပွဲစဉ်" data-en="Matchday Today">Matchday Today</span>
                        @else
                            <span class="mc-badge mc-badge-emerald" data-my="လာမည့်ပွဲ" data-en="Upcoming">Upcoming</span>
                        @endif
                    </div>

                    <div class="mc-spotlight-center">
                        <div class="mc-spotlight-team">
                            <span class="mc-abbr">{{ $spotlight['home_abbr'] }}</span>
                            <strong>{{ $spotlight['home_team'] }}</strong>
                        </div>

                        <div class="mc-vs-badge">
                            @if ($spotlight['status'] === 'completed')
                                {{ $spotlight['home_score'] ?? 0 }} - {{ $spotlight['away_score'] ?? 0 }}
                            @else
                                VS
                            @endif
                        </div>

                        <div class="mc-spotlight-team mc-spotlight-team-right">
                            <strong>{{ $spotlight['away_team'] }}</strong>
                            <span class="mc-abbr">{{ $spotlight['away_abbr'] }}</span>
                        </div>
                    </div>

                    <div class="mc-spotlight-meta">
                        <span>📅 {{ $spotlight['kickoff'] }}</span>
                        @if (!empty($spotlight['venue']))
                            <span>🏟 {{ $spotlight['venue'] }}</span>
                        @endif
                        <span>🏆 {{ $spotlight['competition'] }}</span>
                    </div>
                @else
                    <div class="mc-spotlight-top">
                        <div class="mc-badge-row">
                            <span class="mc-badge mc-badge-lime" data-my="ပွဲစဉ်စင်တာ" data-en="MATCH CENTER">
                                MATCH CENTER
                            </span>
                            <span class="mc-badge">{{ $club['season'] ?? '2026/27' }}</span>
                        </div>
                        <span class="mc-badge mc-badge-emerald">{{ $clubName }}</span>
                    </div>

                    <div class="mc-spotlight-center">
                        <div class="mc-spotlight-team">
                            <span class="mc-abbr">UC</span>
                            <strong>{{ $clubName }}</strong>
                        </div>
                        <div class="mc-vs-badge">VS</div>
                        <div class="mc-spotlight-team mc-spotlight-team-right">
                            <strong data-my="လာမည့်ပွဲစဉ် စောင့်မျှော်နေသည်" data-en="Upcoming Matchday">
                                လာမည့်ပွဲစဉ် စောင့်မျှော်နေသည်
                            </strong>
                            <span class="mc-abbr">FC</span>
                        </div>
                    </div>

                    <div class="mc-spotlight-meta">
                        @if (!empty($club['home_venue']))
                            <span>🏟 {{ $club['home_venue'] }}</span>
                        @endif
                        @if (!empty($club['competition']))
                            <span>🏆 {{ $club['competition'] }}</span>
                        @endif
                    </div>
                @endif
            </section>

            <div class="mc-grid" data-mc-section="home tournament club">
                <section id="fanLiveFixtures" class="mc-card mc-schedule-card">
                    <header class="mc-card-head">
                        <div>
                            <span class="mc-eyebrow" data-my="ပွဲစဉ်ဇယား" data-en="MATCH SCHEDULE">MATCH SCHEDULE</span>
                            <h2 data-my="ပွဲစဉ်နှင့် လတ်တလော ရလဒ်များ" data-en="Fixtures & Recent Results">
                                ပွဲစဉ်နှင့် လတ်တလော ရလဒ်များ
                            </h2>
                        </div>

                        <div class="mc-scope-switch" role="group" aria-label="Scope Switch">
                            <button type="button" class="mc-scope-btn is-active" data-mc-scope="all" data-my="အားလုံး" data-en="All">
                                အားလုံး
                            </button>
                            <button type="button" class="mc-scope-btn" data-mc-scope="internal" data-my="ကျောင်းပြိုင်ပွဲ" data-en="School Tournament">
                                ကျောင်းပြိုင်ပွဲ
                            </button>
                            <button type="button" class="mc-scope-btn" data-mc-scope="varsity" data-my="Phoenix F.C" data-en="Phoenix F.C">
                                Phoenix F.C
                            </button>
                        </div>
                    </header>

                    <div class="mc-filter-bar">
                        <div class="mc-status-pills">
                            <button type="button" class="mc-pill-tab is-active" data-mc-status="all" data-my="အားလုံး" data-en="All">
                                အားလုံး
                            </button>
                            <button type="button" class="mc-pill-tab" data-mc-status="scheduled" data-my="လာမည့်ပွဲ" data-en="Upcoming">
                                လာမည့်ပွဲ
                            </button>
                            <button type="button" class="mc-pill-tab" data-mc-status="completed" data-my="ပြီးဆုံး" data-en="Finished">
                                ပြီးဆုံး
                            </button>
                        </div>
                        <input
                            id="fanMatchSearch"
                            type="search"
                            class="mc-search-input"
                            data-my-placeholder="အသင်း၊ အုပ်စု သို့မဟုတ် ကွင်း ရှာရန်..."
                            data-en-placeholder="Search team, group, or venue..."
                            placeholder="အသင်း၊ အုပ်စု သို့မဟုတ် ကွင်း ရှာရန်..."
                        />
                    </div>

                    <div id="fanResults" class="mc-matches-list">
                        @forelse ($allMatches as $match)
                            @php
                                $isCompleted = $match['status'] === 'completed';
                                $searchBlob = mb_strtolower(
                                    $match['home_team'] . ' ' . $match['away_team']
                                    . ' ' . $match['competition'] . ' ' . $match['venue']
                                    . ' ' . ($match['stage_label'] ?? '')
                                );
                            @endphp
                            <article
                                class="mc-match-row"
                                data-status="{{ $match['status'] }}"
                                data-scope="{{ $match['scope'] }}"
                                data-search="{{ $searchBlob }}"
                            >
                                <div class="mc-match-row-top">
                                    <span class="mc-tag">{{ $match['stage_label'] ?? 'Match' }}</span>
                                    @if ($isCompleted)
                                        <span class="mc-status-badge is-finished" data-my="ပြီးဆုံး" data-en="Finished">Finished</span>
                                    @elseif (!empty($match['is_live']))
                                        <span class="mc-status-badge is-live" data-my="တိုက်ရိုက်" data-en="Live">Live</span>
                                    @else
                                        <span class="mc-status-badge is-upcoming" data-my="လာမည့်ပွဲ" data-en="Upcoming">Upcoming</span>
                                    @endif
                                </div>

                                <div class="mc-match-row-mid">
                                    <div class="mc-side">
                                        <span class="mc-mini-abbr">{{ $match['home_abbr'] ?? 'HM' }}</span>
                                        <strong>{{ $match['home_team'] }}</strong>
                                    </div>
                                    <div class="mc-score-pill">
                                        @if ($isCompleted)
                                            {{ $match['home_score'] ?? 0 }} - {{ $match['away_score'] ?? 0 }}
                                        @else
                                            -
                                        @endif
                                    </div>
                                    <div class="mc-side mc-side-right">
                                        <strong>{{ $match['away_team'] }}</strong>
                                        <span class="mc-mini-abbr">{{ $match['away_abbr'] ?? 'AW' }}</span>
                                    </div>
                                </div>

                                @if (!empty($match['goals']) || !empty($match['cards']))
                                    <div class="mc-events-row">
                                        @foreach ($match['goals'] as $goal)
                                            <span class="mc-event-tag">⚽ {{ $goal['player_name'] }} {{ $goal['minute'] }}'</span>
                                        @endforeach
                                        @foreach ($match['cards'] as $card)
                                            <span class="mc-event-tag">{{ $card['card_type'] === 'red' ? '🟥' : '🟨' }} {{ $card['player_name'] }} {{ $card['minute'] }}'</span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="mc-match-row-foot">
                                    <span>📅 {{ $match['kickoff'] }}</span>
                                    <span>{{ $match['venue'] ? $match['venue'] . ' · ' : '' }}{{ $match['competition'] }}</span>
                                </div>
                            </article>
                        @empty
                            <p class="mc-empty" data-my="လက်ရှိ ပွဲစဉ်နှင့် ရလဒ်များ မရှိသေးပါ။" data-en="No fixtures or match results recorded yet.">
                                လက်ရှိ ပွဲစဉ်နှင့် ရလဒ်များ မရှိသေးပါ။
                            </p>
                        @endforelse
                    </div>
                </section>

                <div class="mc-right-stack">
                    <section id="fanStandings" class="mc-card">
                        <header class="mc-card-head">
                            <div>
                                <span class="mc-eyebrow" data-my="အမှတ်ပေးဇယား" data-en="LIVE STANDINGS">LIVE STANDINGS</span>
                                <h2 data-my="လက်ရှိ ရပ်တည်မှုဇယား" data-en="League & Group Tables">
                                    လက်ရှိ ရပ်တည်မှုဇယား
                                </h2>
                            </div>
                        </header>

                        @forelse ($tournamentStandings as $compTable)
                            @foreach ($compTable['groups'] as $group)
                                <div class="mc-group-box">
                                    <div class="mc-group-head">
                                        <strong>{{ $compTable['competition_name'] }} · {{ $group['group_name'] }}</strong>
                                        <span class="mc-tag" data-my="အုပ်စုအဆင့်" data-en="Group Stage">Group Stage</span>
                                    </div>
                                    <div class="mc-table-scroll">
                                        <table class="mc-table">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th data-my="အသင်း" data-en="TEAM">TEAM</th>
                                                    <th data-my="ပွဲ" data-en="MP">MP</th>
                                                    <th>W</th>
                                                    <th>D</th>
                                                    <th>L</th>
                                                    <th>GF</th>
                                                    <th>GA</th>
                                                    <th>GD</th>
                                                    <th>PTS</th>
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
                                                        <td>{{ $row['gd'] >= 0 ? '+' . $row['gd'] : $row['gd'] }}</td>
                                                        <td><strong>{{ $row['pts'] }}</strong></td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        @empty
                            @if ($clubStandings !== [])
                                <div class="mc-group-box">
                                    <div class="mc-group-head">
                                        <strong>{{ $clubName }}</strong>
                                        <span class="mc-tag" data-my="လိဂ်" data-en="League">League</span>
                                    </div>
                                    <div class="mc-table-scroll">
                                        <table class="mc-table">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th data-my="အသင်း" data-en="TEAM">TEAM</th>
                                                    <th data-my="ပွဲ" data-en="MP">MP</th>
                                                    <th>W</th>
                                                    <th>D</th>
                                                    <th>L</th>
                                                    <th>GF</th>
                                                    <th>GA</th>
                                                    <th>GD</th>
                                                    <th>PTS</th>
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
                                                        <td>{{ $row['gd'] >= 0 ? '+' . $row['gd'] : $row['gd'] }}</td>
                                                        <td><strong>{{ $row['pts'] }}</strong></td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @else
                                <p class="mc-empty" data-my="အမှတ်ပေးဇယား ဒေတာ မရှိသေးပါ။" data-en="No standings recorded yet.">
                                    အမှတ်ပေးဇယား ဒေတာ မရှိသေးပါ။
                                </p>
                            @endif
                        @endforelse
                    </section>

                    <section id="fanTournaments" class="mc-card">
                        <header class="mc-card-head">
                            <div>
                                <span class="mc-eyebrow" data-my="ပြိုင်ပွဲများနှင့် ဗိုလ်လုပွဲ" data-en="TOURNAMENTS & KNOCKOUT">TOURNAMENTS & KNOCKOUT</span>
                                <h2 data-my="🏆 ပြိုင်ပွဲနှင့် ရှုံးထွက်အနှစ်ချုပ်" data-en="🏆 Finals & Tournaments Summary">
                                    🏆 ပြိုင်ပွဲနှင့် ရှုံးထွက်အနှစ်ချုပ်
                                </h2>
                            </div>
                        </header>

                        @if ($knockoutMatches !== [])
                            <div class="mc-ko-list">
                                @foreach ($knockoutMatches as $ko)
                                    @php
                                        $koDone = ($ko['status'] ?? '') === 'completed';
                                    @endphp
                                    <div class="mc-ko-card">
                                        <div class="mc-match-row-top">
                                            <span class="mc-tag">{{ $ko['stage_label'] }}</span>
                                            <span class="mc-status-badge {{ $koDone ? 'is-finished' : 'is-upcoming' }}">{{ ucfirst($ko['status']) }}</span>
                                        </div>
                                        <div class="mc-match-row-mid">
                                            <strong>{{ $ko['home_team'] }}</strong>
                                            <span class="mc-score-pill">
                                                @if ($koDone)
                                                    {{ $ko['home_score'] ?? 0 }} - {{ $ko['away_score'] ?? 0 }}
                                                @else
                                                    -
                                                @endif
                                            </span>
                                            <strong>{{ $ko['away_team'] }}</strong>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @elseif ($tournaments !== [])
                            <div class="mc-ko-list">
                                @foreach ($tournaments as $comp)
                                    <div class="mc-ko-card">
                                        <div class="mc-match-row-top">
                                            <span class="mc-tag">{{ strtoupper($comp['status']) }}</span>
                                            <span class="mc-muted">{{ $comp['season'] }}</span>
                                        </div>
                                        <strong>{{ $comp['name'] }}</strong>
                                        <p class="mc-muted">{{ count($comp['teams']) }} teams · {{ $comp['venue'] ?: 'Campus Pitch' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="mc-empty" data-my="ပြိုင်ပွဲနှင့် ရှုံးထွက်အနှစ်ချုပ် မရှိသေးပါ။" data-en="No tournaments or knockout matches yet.">
                                ပြိုင်ပွဲနှင့် ရှုံးထွက်အနှစ်ချုပ် မရှိသေးပါ။
                            </p>
                        @endif
                    </section>
                </div>
            </div>

            <section id="fanSquads" class="mc-card" data-mc-section="club">
                <header class="mc-card-head">
                    <div>
                        <span class="mc-eyebrow" data-my="အသင်းလူစာရင်း" data-en="PUBLIC SQUADS">PUBLIC SQUADS</span>
                        <h2 data-my="ကစားသမားစာရင်းနှင့် ဂိုးသွင်းမှတ်တမ်း" data-en="Club Squad & Top Scorers">
                            ကစားသမားစာရင်းနှင့် ဂိုးသွင်းမှတ်တမ်း
                        </h2>
                    </div>
                    <select id="fanSquadPosFilter" class="form-select" aria-label="Filter squad by position">
                        <option value="all" data-my="နေရာအားလုံး (All)" data-en="All Positions">နေရာအားလုံး (All)</option>
                        <option value="GK">GK</option>
                        <option value="DF">DF</option>
                        <option value="MF">MF</option>
                        <option value="FW">FW</option>
                    </select>
                </header>

                <div id="fanSquadsWrap" class="mc-table-scroll">
                    @if ($squads !== [])
                        <table class="mc-table">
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
                                                <span class="mc-cap-badge">C</span>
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
                        <p class="mc-empty" data-my="အသင်းလူစာရင်း မရှိသေးပါ။" data-en="No public squad players listed yet.">
                            အသင်းလူစာရင်း မရှိသေးပါ။
                        </p>
                    @endif
                </div>
            </section>

            <section class="mc-announcements-wrap" data-mc-section="home announcements">
                @include('fans.partials.announcements', [
                    'fanNews' => $fanNews,
                    'adminAnnouncements' => [],
                    'skipAssets' => true,
                    'publicOnly' => true,
                ])
            </section>
        </main>

        @include('partials.footer')
    </div>
</body>
</html>
