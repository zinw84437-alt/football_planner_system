@extends('layouts.app')

@section('title', 'Fixtures, Results & Events | Football Planner')
@section('page-title', 'ပွဲစဉ်နှင့် ရလဒ်များ')
@section('page-title-my', 'ပွဲစဉ်နှင့် ရလဒ်များ')
@section('page-title-en', 'Fixtures, Results & Match Events')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/fixtures.css') }}?v={{ filemtime(public_path('css/pages/fixtures.css')) }}" />
@endpush

@push('scripts')
    <script defer src="{{ asset('js/pages/fixtures.js') }}"></script>
@endpush

@section('content')
@php
    $canManage = in_array($currentRole ?? 'guest', ['admin', 'coach'], true);
@endphp

<section
    id="fixturesApp"
    class="fixtures-page"
    data-base-url="{{ url('/') }}"
    data-can-manage="{{ $canManage ? '1' : '0' }}"
>
    <header class="fixtures-header">
        <div>
            <h1
                data-my="ပွဲစဉ်ဇယား၊ ရလဒ်နှင့် ပွဲတွင်းဖြစ်ရပ်များ"
                data-en="Fixtures, Results & Match Events"
            >
                ပွဲစဉ်ဇယား၊ ရလဒ်နှင့် ပွဲတွင်းဖြစ်ရပ်များ
            </h1>
            <p
                class="fixtures-subtitle"
                data-my="တစ်ပွဲချင်း/အစုလိုက် Randomized ပွဲစဉ်ဆွဲခြင်း၊ ဂိုး/ကတ်/ဒဏ်ရာ မှတ်တမ်းနှင့် အမှတ်ပေးဇယား"
                data-en="Individual & batch-randomized scheduling, scores, goals/cards/injuries, standings & player stats"
            >
                တစ်ပွဲချင်း/အစုလိုက် Randomized ပွဲစဉ်ဆွဲခြင်း၊ ဂိုး/ကတ်/ဒဏ်ရာ မှတ်တမ်းနှင့် အမှတ်ပေးဇယား
            </p>
        </div>

        @if ($canManage)
            <div class="header-actions">
                <button type="button" id="openSingleModalBtn" class="btn-primary">
                    <span data-my="+ တစ်ပွဲချင်း ထည့်မည်" data-en="+ Schedule Match">
                        + တစ်ပွဲချင်း ထည့်မည်
                    </span>
                </button>
                <button type="button" id="openBatchModalBtn" class="btn-secondary">
                    <span data-my="⚡ Batch Randomize" data-en="⚡ Batch Randomize">
                        ⚡ Batch Randomize
                    </span>
                </button>
            </div>
        @endif
    </header>

    <div class="fixtures-tabs" role="tablist">
        <button type="button" class="fx-tab is-active" data-tab="matches" data-my="ပွဲစဉ်နှင့် ရလဒ်" data-en="Fixtures & Results">
            ပွဲစဉ်နှင့် ရလဒ်
        </button>
        <button type="button" class="fx-tab" data-tab="standings" data-my="အမှတ်ပေးဇယား" data-en="Standings">
            အမှတ်ပေးဇယား
        </button>
        <button type="button" class="fx-tab" data-tab="stats" data-my="ကစားသမား မှတ်တမ်း" data-en="Player Stats">
            ကစားသမား မှတ်တမ်း
        </button>
    </div>

    <div class="fixtures-filter-bar">
        <label class="filter-label">
            <span data-my="ပြိုင်ပွဲအလိုက် စစ်ရန်:" data-en="Competition Scope:">ပြိုင်ပွဲအလိုက် စစ်ရန်:</span>
            <select id="competitionFilter" class="fx-select">
                <option value="">Club / General Fixtures</option>
            </select>
        </label>
    </div>

    <div id="fixturesAlert" class="fx-alert" hidden></div>

    <div id="tab-matches" class="fx-panel">
        <div class="fx-table-wrap">
            <table class="fx-table">
                <thead>
                    <tr>
                        <th data-my="အချိန်" data-en="Kickoff">အချိန်</th>
                        <th data-my="ပွဲစဉ်" data-en="Matchup">ပွဲစဉ်</th>
                        <th data-my="ရလဒ်" data-en="Score">ရလဒ်</th>
                        <th data-my="ကွင်း" data-en="Venue">ကွင်း</th>
                        <th data-my="အခြေအနေ" data-en="Status">အခြေအနေ</th>
                        <th data-my="လုပ်ဆောင်ချက်" data-en="Actions">လုပ်ဆောင်ချက်</th>
                    </tr>
                </thead>
                <tbody id="matchesTableBody"></tbody>
            </table>
        </div>
    </div>

    <div id="tab-standings" class="fx-panel" hidden>
        <div class="fx-table-wrap">
            <table class="fx-table">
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
                        <th>PTS</th>
                    </tr>
                </thead>
                <tbody id="standingsTableBody"></tbody>
            </table>
        </div>
    </div>

    <div id="tab-stats" class="fx-panel" hidden>
        <div class="fx-table-wrap">
            <table class="fx-table">
                <thead>
                    <tr>
                        <th data-my="ကစားသမား" data-en="Player">ကစားသမား</th>
                        <th data-my="နေရာ" data-en="Pos">နေရာ</th>
                        <th data-my="ပွဲထွက်" data-en="Apps">ပွဲထွက်</th>
                        <th data-my="ဂိုး" data-en="Goals">ဂိုး</th>
                        <th data-my="အဝါ" data-en="Yellow">အဝါ</th>
                        <th data-my="အနီ" data-en="Red">အနီ</th>
                        <th data-my="ဒဏ်ရာ" data-en="Injuries">ဒဏ်ရာ</th>
                        <th data-my="ကြံ့ခိုင်မှု" data-en="Availability">ကြံ့ခိုင်မှု</th>
                    </tr>
                </thead>
                <tbody id="playerStatsTableBody"></tbody>
            </table>
        </div>
    </div>

    @if ($canManage)
        <div id="singleMatchModal" class="fx-modal" hidden>
            <div class="fx-modal-card">
                <header class="fx-modal-header">
                    <h2 data-my="ပွဲစဉ်အသစ် သတ်မှတ်မည်" data-en="Schedule Individual Match">
                        ပွဲစဉ်အသစ် သတ်မှတ်မည်
                    </h2>
                    <button type="button" class="btn-icon" data-close-modal="singleMatchModal">×</button>
                </header>
                <form id="singleMatchForm" class="fx-form">
                    <label class="fx-field">
                        <span data-my="အမျိုးအစား" data-en="Match Type">အမျိုးအစား</span>
                        <select id="singleMatchType">
                            <option value="fixture">Club / Varsity Fixture</option>
                            <option value="competition_match">Competition Match</option>
                        </select>
                    </label>
                    <div id="fixtureTeamsFields" class="fx-form-grid">
                        <label class="fx-field">
                            <span data-my="အိမ်ကွင်းအသင်း" data-en="Home Team">အိမ်ကွင်းအသင်း</span>
                            <input type="text" id="homeTeamInput" maxlength="120" />
                        </label>
                        <label class="fx-field">
                            <span data-my="အဝေးကွင်းအသင်း" data-en="Away Team">အဝေးကွင်းအသင်း</span>
                            <input type="text" id="awayTeamInput" maxlength="120" />
                        </label>
                        <label class="fx-field">
                            <span data-my="ပြိုင်ပွဲအမည်" data-en="Competition">ပြိုင်ပွဲအမည်</span>
                            <input type="text" id="competitionNameInput" value="UCSH League" />
                        </label>
                        <label class="fx-field">
                            <span data-my="Scope" data-en="Scope">Scope</span>
                            <select id="fixtureScopeInput">
                                <option value="varsity">Varsity</option>
                                <option value="internal">Internal</option>
                            </select>
                        </label>
                    </div>
                    <div id="compTeamsFields" class="fx-form-grid" hidden>
                        <label class="fx-field">
                            <span data-my="ပြိုင်ပွဲရွေးရန်" data-en="Competition">ပြိုင်ပွဲရွေးရန်</span>
                            <select id="singleCompSelect"></select>
                        </label>
                        <label class="fx-field">
                            <span data-my="အုပ်စု (Optional)" data-en="Group">အုပ်စု (Optional)</span>
                            <input type="text" id="groupNameInput" placeholder="Group A" />
                        </label>
                        <label class="fx-field">
                            <span data-my="အိမ်ကွင်းအသင်း" data-en="Home Team">အိမ်ကွင်းအသင်း</span>
                            <select id="homeTeamSelect"></select>
                        </label>
                        <label class="fx-field">
                            <span data-my="အဝေးကွင်းအသင်း" data-en="Away Team">အဝေးကွင်းအသင်း</span>
                            <select id="awayTeamSelect"></select>
                        </label>
                    </div>
                    <div class="fx-form-grid">
                        <label class="fx-field">
                            <span data-my="ပွဲစမည့်အချိန်" data-en="Kickoff">ပွဲစမည့်အချိန်</span>
                            <input type="datetime-local" id="kickoffInput" required />
                        </label>
                        <label class="fx-field">
                            <span data-my="ကစားကွင်း" data-en="Venue">ကစားကွင်း</span>
                            <input type="text" id="venueInput" value="UCSH Main Pitch" />
                        </label>
                    </div>
                    <div class="fx-modal-actions">
                        <button type="button" class="btn-secondary" data-close-modal="singleMatchModal">Cancel</button>
                        <button type="submit" class="btn-primary">Save Fixture</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="batchMatchModal" class="fx-modal" hidden>
            <div class="fx-modal-card">
                <header class="fx-modal-header">
                    <h2 data-my="Batch Randomized ပွဲစဉ်ဆွဲမည်" data-en="Batch-Randomized Schedule">
                        Batch Randomized ပွဲစဉ်ဆွဲမည်
                    </h2>
                    <button type="button" class="btn-icon" data-close-modal="batchMatchModal">×</button>
                </header>
                <form id="batchMatchForm" class="fx-form">
                    <label class="fx-field">
                        <span data-my="ပြိုင်ပွဲ (သို့) Custom Teams" data-en="Competition (optional)">ပြိုင်ပွဲ (သို့) Custom Teams</span>
                        <select id="batchCompSelect">
                            <option value="">Custom Team List (Fixtures)</option>
                        </select>
                    </label>
                    <label class="fx-field" id="batchTeamsWrap">
                        <span data-my="အသင်းအမည်များ (တစ်ကြောင်းတစ်သင်း)" data-en="Teams (one per line)">အသင်းအမည်များ (တစ်ကြောင်းတစ်သင်း)</span>
                        <textarea id="batchTeamsInput" rows="4" placeholder="UCSH A&#10;UCSH B&#10;CS Titans&#10;IT United"></textarea>
                    </label>
                    <div class="fx-form-grid">
                        <label class="fx-field">
                            <span data-my="စတင်မည့်ရက်" data-en="Start Date & Time">စတင်မည့်ရက်</span>
                            <input type="datetime-local" id="batchStartDateInput" required />
                        </label>
                        <label class="fx-field">
                            <span data-my="ခြားမည့်ရက်" data-en="Interval (days)">ခြားမည့်ရက်</span>
                            <input type="number" id="batchIntervalInput" min="1" max="30" value="3" />
                        </label>
                    </div>
                    <label class="fx-field">
                        <span data-my="ကစားကွင်း" data-en="Venue">ကစားကွင်း</span>
                        <input type="text" id="batchVenueInput" value="UCSH Main Pitch" />
                    </label>
                    <div class="fx-modal-actions">
                        <button type="button" class="btn-secondary" data-close-modal="batchMatchModal">Cancel</button>
                        <button type="submit" class="btn-primary">Generate Randomized Fixtures</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="resultModal" class="fx-modal" hidden>
            <div class="fx-modal-card">
                <header class="fx-modal-header">
                    <h2 id="resultModalTitle">Update Final Score</h2>
                    <button type="button" class="btn-icon" data-close-modal="resultModal">×</button>
                </header>
                <form id="resultForm" class="fx-form">
                    <input type="hidden" id="resultMatchType" />
                    <input type="hidden" id="resultMatchId" />
                    <div class="fx-form-grid">
                        <label class="fx-field">
                            <span>Home Score</span>
                            <input type="number" id="homeScoreInput" min="0" max="99" required />
                        </label>
                        <label class="fx-field">
                            <span>Away Score</span>
                            <input type="number" id="awayScoreInput" min="0" max="99" required />
                        </label>
                    </div>
                    <label class="fx-field">
                        <span>Status</span>
                        <select id="resultStatusInput">
                            <option value="completed">Completed</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </label>
                    <div class="fx-modal-actions">
                        <button type="button" class="btn-secondary" data-close-modal="resultModal">Cancel</button>
                        <button type="submit" class="btn-primary">Save Result</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div id="eventsModal" class="fx-modal" hidden>
        <div class="fx-modal-card fx-modal-wide">
            <header class="fx-modal-header">
                <h2 id="eventsModalTitle">Match Events (Goals, Cards, Injuries)</h2>
                <button type="button" class="btn-icon" data-close-modal="eventsModal">×</button>
            </header>
            <div id="eventsListWrap" class="events-list"></div>
            @if ($canManage)
                <form id="eventForm" class="fx-form">
                    <input type="hidden" id="eventMatchType" />
                    <input type="hidden" id="eventMatchId" />
                    <div class="fx-form-grid">
                        <label class="fx-field">
                            <span>Event Type</span>
                            <select id="eventTypeInput">
                                <option value="goal">Goal</option>
                                <option value="card">Card</option>
                                <option value="injury">Injury</option>
                            </select>
                        </label>
                        <label class="fx-field">
                            <span>Minute</span>
                            <input type="number" id="eventMinuteInput" min="1" max="130" value="15" required />
                        </label>
                        <label class="fx-field">
                            <span>Squad Player (optional)</span>
                            <select id="eventPlayerSelect">
                                <option value="">-- External / Custom --</option>
                            </select>
                        </label>
                        <label class="fx-field">
                            <span>Player Name</span>
                            <input type="text" id="eventPlayerNameInput" required />
                        </label>
                        <label class="fx-field">
                            <span>Team Name</span>
                            <input type="text" id="eventTeamNameInput" />
                        </label>
                        <label class="fx-field" id="cardTypeWrap" hidden>
                            <span>Card Type</span>
                            <select id="eventCardTypeInput">
                                <option value="yellow">Yellow Card</option>
                                <option value="red">Red Card</option>
                            </select>
                        </label>
                    </div>
                    <label class="fx-field" id="injuryNoteWrap" hidden>
                        <span>Injury Note</span>
                        <input type="text" id="eventNoteInput" placeholder="Hamstring strain" />
                    </label>
                    <div class="fx-modal-actions">
                        <button type="submit" class="btn-primary">+ Add Event</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
