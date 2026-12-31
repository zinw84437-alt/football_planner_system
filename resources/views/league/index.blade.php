@extends('layouts.app')

@section('title', 'အမှတ်ပေးဇယား · Football Planner')
@section('page-title', 'အမှတ်ပေးဇယား')
@section('page-title-my', 'အမှတ်ပေးဇယား')
@section('page-title-en', 'League Table')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/league.css') }}?v={{ file_exists(public_path('css/pages/league.css')) ? filemtime(public_path('css/pages/league.css')) : '1' }}" />
@endpush

@section('content')
@php
    $tournamentStandings = $league['tournamentStandings'] ?? [];
    $clubStandings = $league['clubStandings'] ?? [];
    $podiums = $league['podiums'] ?? [];
    $knockouts = $league['knockouts'] ?? [];
    $role = $currentRole ?? 'guest';
@endphp

<div class="league-page">
    <section class="league-card">
        <header class="league-card-head">
            <div>
                <h3 data-my="ကျောင်းတွင်းပြိုင်ပွဲ အမှတ်ပေးဇယားများ" data-en="Tournament Group & League Standings">
                    ကျောင်းတွင်းပြိုင်ပွဲ အမှတ်ပေးဇယားများ
                </h3>
                <p class="league-muted" data-my="Group stage ရမှတ်ဇယား၊ ရှုံးထွက်ရလဒ်နှင့် Champion Podium" data-en="Group stage standings, knockout results, and Champion Podium">
                    Group stage ရမှတ်ဇယား၊ ရှုံးထွက်ရလဒ်နှင့် Champion Podium
                </p>
            </div>
            @if ($tournamentStandings !== [])
                <select id="leagueCompSelect" class="form-input league-select" aria-label="Select Tournament">
                    <option value="all" data-my="ပြိုင်ပွဲအားလုံး" data-en="All Tournaments">ပြိုင်ပွဲအားလုံး</option>
                    @foreach ($tournamentStandings as $comp)
                        <option value="{{ $comp['competition_id'] }}">
                            {{ $comp['competition_name'] }} ({{ $comp['season'] }})
                        </option>
                    @endforeach
                </select>
            @endif
        </header>

        @forelse ($tournamentStandings as $comp)
            @php
                $cid = $comp['competition_id'];
                $pod = $podiums[$cid] ?? null;
                $hasRules = !empty($comp['has_rules']);
                $rules = $comp['rules'] ?? [];
            @endphp
            <div class="league-comp-block" data-comp-id="{{ $cid }}">
                <h4 class="league-comp-title">{{ $comp['competition_name'] }} ({{ $comp['season'] }})</h4>

                @if ($pod)
                    <div class="league-podium-grid">
                        <div class="league-podium-card">
                            <span class="league-podium-label">🥇 Champion</span>
                            <strong class="league-podium-value">{{ $pod['champion'] ?? '-' }}</strong>
                        </div>
                        <div class="league-podium-card">
                            <span class="league-podium-label">🥈 Runner-up</span>
                            <strong class="league-podium-value">{{ $pod['runner_up'] ?? '-' }}</strong>
                        </div>
                        <div class="league-podium-card">
                            <span class="league-podium-label">🥉 3rd Place</span>
                            <strong class="league-podium-value">{{ $pod['third_place'] ?? '-' }}</strong>
                        </div>
                    </div>
                @endif

                @foreach ($comp['groups'] as $group)
                    <div>
                        <div style="margin-bottom: 6px;">
                            <span class="league-pill">{{ $group['group_name'] }}</span>
                        </div>
                        <div class="league-table-wrap">
                            <table class="league-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th data-my="အသင်း" data-en="TEAM">TEAM</th>
                                        <th>MP</th>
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
                                            <td><strong>{{ $row['points'] }}</strong></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                @if ($hasRules)
                    <div id="leagueRulesCard" class="league-rules-card">
                        <strong data-my="ပြိုင်ပွဲစည်းကမ်းနှင့် အမှတ်ပေးစနစ်" data-en="Published Tournament Rules">
                            ပြိုင်ပွဲစည်းကမ်းနှင့် အမှတ်ပေးစနစ်
                        </strong>
                        <div>
                            Win: {{ $rules['points_win'] ?? 3 }} · Draw: {{ $rules['points_draw'] ?? 1 }} · Loss: {{ $rules['points_loss'] ?? 0 }}
                            | Tie-breakers: {{ $rules['tie_breakers'] ?? 'GD, GF, H2H, GA, WIN, CARDS' }}
                            | Cards: Yellow -{{ $rules['card_yellow_pts'] ?? 1 }} / Red -{{ $rules['card_red_pts'] ?? 3 }}
                        </div>
                        @if (!empty($rules['rules_text']))
                            <p class="league-muted">{{ $rules['rules_text'] }}</p>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <p class="league-muted" data-my="ပြိုင်ပွဲအမှတ်ပေးဇယား မရှိသေးပါ။" data-en="No tournament standings recorded yet.">
                ပြိုင်ပွဲအမှတ်ပေးဇယား မရှိသေးပါ။
            </p>
        @endforelse
    </section>

    <div class="league-two-col">
        @if ($role === 'admin')
            <section class="league-card">
                <header class="league-card-head">
                    <h3 data-my="ကလပ် / Varsity အမှတ်ပေးဇယား" data-en="Club / Varsity Standings">
                        ကလပ် / Varsity အမှတ်ပေးဇယား
                    </h3>
                </header>
                @if ($clubStandings !== [])
                    <div class="league-table-wrap">
                        <table class="league-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th data-my="အသင်း" data-en="TEAM">TEAM</th>
                                    <th>MP</th>
                                    <th>W</th>
                                    <th>D</th>
                                    <th>L</th>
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
                                        <td>{{ $row['gd'] >= 0 ? '+' . $row['gd'] : $row['gd'] }}</td>
                                        <td><strong>{{ $row['points'] }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="league-muted" data-my="ကလပ်ပွဲစဉ် ရလဒ် မရှိသေးပါ။" data-en="No completed club fixtures yet.">
                        ကလပ်ပွဲစဉ် ရလဒ် မရှိသေးပါ။
                    </p>
                @endif
            </section>
        @endif

        <section class="league-card">
            <header class="league-card-head">
                <h3 data-my="🏆 ဗိုလ်လုပွဲနှင့် ရှုံးထွက်အနှစ်ချုပ်" data-en="🏆 Finals & Knockout Summary">
                    🏆 ဗိုလ်လုပွဲနှင့် ရှုံးထွက်အနှစ်ချုပ်
                </h3>
            </header>
            @if ($knockouts !== [])
                <div class="league-table-wrap">
                    <table class="league-table league-knockout-table">
                        <thead>
                            <tr>
                                <th data-my="အဆင့်" data-en="STAGE">STAGE</th>
                                <th data-my="ပွဲစဉ်" data-en="MATCHUP">MATCHUP</th>
                                <th data-my="ရလဒ်" data-en="SCORE">SCORE</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($knockouts as $ko)
                                <tr>
                                    <td><span class="league-pill">{{ strtoupper(str_replace('_', '-', $ko['stage'] ?? 'KNOCKOUT')) }}</span></td>
                                    <td><strong>{{ $ko['home_team'] }}</strong> <span class="league-muted">vs</span> <strong>{{ $ko['away_team'] }}</strong></td>
                                    <td><strong>{{ ($ko['status'] ?? '') === 'completed' && $ko['home_score'] !== null && $ko['away_score'] !== null ? ($ko['home_score'] . ' - ' . $ko['away_score']) : '-' }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="league-muted" data-my="ရှုံးထွက်နှင့် ဗိုလ်လုပွဲ ရလဒ် မရှိသေးပါ။" data-en="No knockout or final match results recorded yet.">
                    ရှုံးထွက်နှင့် ဗိုလ်လုပွဲ ရလဒ် မရှိသေးပါ။
                </p>
            @endif
        </section>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('leagueCompSelect')?.addEventListener('change', function () {
  var val = this.value;
  document.querySelectorAll('.league-comp-block').forEach(function (el) {
    el.hidden = val !== 'all' && el.getAttribute('data-comp-id') !== val;
  });
});
</script>
@endpush
@endsection
