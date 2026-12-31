@extends('layouts.app')

@section('title', 'ပွဲစဉ်နှင့် ရလဒ်များ · Football Planner')
@section('page-title', 'ပွဲစဉ်နှင့် ရလဒ်များ')
@section('page-title-my', 'ပွဲစဉ်နှင့် ရလဒ်များ')
@section('page-title-en', 'Fixtures & Results')

@push('styles')
    @if(file_exists(public_path('css/pages/dashboard.css')))
        <link rel="stylesheet" href="{{ asset('css/pages/dashboard.css') }}?v={{ filemtime(public_path('css/pages/dashboard.css')) }}" />
    @endif
    <link rel="stylesheet" href="{{ asset('css/pages/fixtures.css') }}?v={{ file_exists(public_path('css/pages/fixtures.css')) ? filemtime(public_path('css/pages/fixtures.css')) : '1' }}" />
@endpush

@push('scripts')
    <script defer src="{{ asset('js/pages/fixtures.js') }}?v={{ file_exists(public_path('js/pages/fixtures.js')) ? filemtime(public_path('js/pages/fixtures.js')) : '1' }}"></script>
@endpush

@section('content')
@php
    $user = auth()->user();
    $role = $currentRole ?? ($user?->role ?? 'guest');
    $canManage = $role === 'admin';
    $userScope = '';
    if ($role === 'coach') {
        $isInternalCoach = !empty($user?->coach_competition_team_id)
            && empty($user?->coach_team_id);
        $userScope = $isInternalCoach ? 'internal' : 'varsity';
    }
@endphp

<section
    id="fixturesApp"
    class="fixtures-page"
    data-base-url="{{ url('/') }}"
    data-can-manage="{{ $canManage ? '1' : '0' }}"
    data-user-role="{{ $role }}"
    data-user-scope="{{ $userScope }}"
>
    <div class="dash-hero fx-hero">
        <div class="dash-hero-left">
            <h2 data-my="ပွဲစဉ်နှင့် ရလဒ်များ" data-en="Fixtures & Results">
                ပွဲစဉ်နှင့် ရလဒ်များ
            </h2>
        </div>
    </div>

    <div id="fixturesAlert" class="fx-alert" hidden></div>

    <section class="panel-card fx-main-card">
        <header class="fx-main-head">
            <h3 data-my="ပွဲစဉ်အားလုံး" data-en="All Fixtures">
                ပွဲစဉ်အားလုံး
            </h3>
            @if ($canManage)
                <button
                    type="button"
                    id="openSingleModalBtn"
                    class="btn-primary"
                    hidden
                    data-my="+ ပွဲစဉ်ထည့်ရန်"
                    data-en="+ Add Fixture"
                >
                    + ပွဲစဉ်ထည့်ရန်
                </button>
            @endif
        </header>

        <div class="fx-filter-row">
            <input
                type="search"
                id="fixtureSearchInput"
                class="fx-search-input"
                data-my-placeholder="အသင်း၊ ပြိုင်ပွဲ သို့မဟုတ် ကွင်း ရှာရန်..."
                data-en-placeholder="Search team, competition, or venue..."
                placeholder="အသင်း၊ ပြိုင်ပွဲ သို့မဟုတ် ကွင်း ရှာရန်..."
            />
            <select id="fixtureStatusFilter" class="fx-status-select" aria-label="Status Filter">
                <option value="all" data-my="အခြေအနေအားလုံး" data-en="All Statuses">အခြေအနေအားလုံး</option>
                <option value="scheduled" data-my="စီစဉ်ထား" data-en="Scheduled">စီစဉ်ထား</option>
                <option value="completed" data-my="ပြီးဆုံး" data-en="Completed">ပြီးဆုံး</option>
                <option value="cancelled" data-my="ပယ်ဖျက်" data-en="Cancelled">ပယ်ဖျက်</option>
            </select>
        </div>

        <div id="fixturesGroupedList" class="fx-grouped-list">
            <p class="fx-empty-msg">Loading fixtures...</p>
        </div>
    </section>

    @if ($canManage)
        <div id="singleMatchModal" class="fx-modal" role="dialog" aria-modal="true" hidden>
            <div class="fx-modal-card">
                <header class="fx-modal-header">
                    <h2 data-my="Varsity ပွဲစဉ်အသစ် ထည့်ရန်" data-en="Add Varsity Fixture">
                        Varsity ပွဲစဉ်အသစ် ထည့်ရန်
                    </h2>
                    <button type="button" class="btn-icon" data-close-modal="singleMatchModal">×</button>
                </header>
                <form id="singleMatchForm" class="fx-form">
                    <div class="fx-form-grid">
                        <label class="fx-field">
                            <span data-my="အိမ်ကွင်းအသင်း" data-en="Home Team">အိမ်ကွင်းအသင်း</span>
                            <input type="text" id="homeTeamInput" maxlength="120" required />
                        </label>
                        <label class="fx-field">
                            <span data-my="အဝေးကွင်းအသင်း" data-en="Away Team">အဝေးကွင်းအသင်း</span>
                            <input type="text" id="awayTeamInput" maxlength="120" required />
                        </label>
                    </div>
                    <div class="fx-form-grid">
                        <label class="fx-field">
                            <span data-my="ပြိုင်ပွဲ / ပွဲအမည်" data-en="Competition">ပြိုင်ပွဲ / ပွဲအမည်</span>
                            <input type="text" id="competitionNameInput" value="Phoenix Friendly" maxlength="120" required />
                        </label>
                        <label class="fx-field">
                            <span data-my="ပွဲချိန်" data-en="Kickoff">ပွဲချိန်</span>
                            <input type="datetime-local" id="kickoffInput" required />
                        </label>
                    </div>
                    <label class="fx-field">
                        <span data-my="ကွင်း" data-en="Venue">ကွင်း</span>
                        <input type="text" id="venueInput" maxlength="190" placeholder="UCSH Main Pitch" />
                    </label>
                    <div class="fx-modal-actions">
                        <button type="button" class="btn-secondary" data-close-modal="singleMatchModal" data-my="မလုပ်တော့ပါ" data-en="Cancel">
                            မလုပ်တော့ပါ
                        </button>
                        <button type="submit" class="btn-primary" data-my="သိမ်းဆည်းမည်" data-en="Save Fixture">
                            သိမ်းဆည်းမည်
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div id="resultModal" class="fx-modal" role="dialog" aria-modal="true" hidden>
            <div class="fx-modal-card">
                <header class="fx-modal-header">
                    <h2 id="resultModalTitle">Update Result</h2>
                    <button type="button" class="btn-icon" data-close-modal="resultModal">×</button>
                </header>
                <form id="resultForm" class="fx-form">
                    <input type="hidden" id="resultMatchType" />
                    <input type="hidden" id="resultMatchId" />
                    <div class="fx-form-grid">
                        <label class="fx-field">
                            <span data-my="အိမ်ကွင်းဂိုး" data-en="Home Score">အိမ်ကွင်းဂိုး</span>
                            <input type="number" id="homeScoreInput" min="0" max="99" value="0" required />
                        </label>
                        <label class="fx-field">
                            <span data-my="အဝေးကွင်းဂိုး" data-en="Away Score">အဝေးကွင်းဂိုး</span>
                            <input type="number" id="awayScoreInput" min="0" max="99" value="0" required />
                        </label>
                    </div>
                    <label class="fx-field">
                        <span data-my="အခြေအနေ" data-en="Status">အခြေအနေ</span>
                        <select id="resultStatusInput">
                            <option value="completed" data-my="ပြီးဆုံး" data-en="Completed">ပြီးဆုံး</option>
                            <option value="scheduled" data-my="စီစဉ်ထား" data-en="Scheduled">စီစဉ်ထား</option>
                            <option value="cancelled" data-my="ပယ်ဖျက်" data-en="Cancelled">ပယ်ဖျက်</option>
                        </select>
                    </label>
                    <label id="decidedWinnerWrap" class="fx-field" hidden>
                        <span data-my="သရေကျပါက ပင်နယ်တီအနိုင်ရအသင်း" data-en="Tie-Breaker / Penalty Winner (on Draw)">
                            သရေကျပါက ပင်နယ်တီအနိုင်ရအသင်း
                        </span>
                        <select id="decidedWinnerInput">
                            <option value="">-- Draw (No tie-breaker) --</option>
                        </select>
                    </label>
                    <div class="fx-modal-actions fx-modal-actions-split">
                        <button
                            type="button"
                            id="openMatchEventsFromResultBtn"
                            class="btn-secondary"
                            data-my="⚽ ဂိုး / ကတ် / ဒဏ်ရာ"
                            data-en="⚽ Events"
                        >
                            ⚽ ဂိုး / ကတ် / ဒဏ်ရာ
                        </button>
                        <div class="fx-btn-pair">
                            <button type="button" class="btn-secondary" data-close-modal="resultModal" data-my="မလုပ်တော့ပါ" data-en="Cancel">
                                မလုပ်တော့ပါ
                            </button>
                            <button type="submit" class="btn-primary" data-my="ရလဒ်သိမ်းမည်" data-en="Save Result">
                                ရလဒ်သိမ်းမည်
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div id="eventsModal" class="fx-modal" role="dialog" aria-modal="true" hidden>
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
                            <span data-my="ဖြစ်ရပ်အမျိုးအစား" data-en="Event Type">ဖြစ်ရပ်အမျိုးအစား</span>
                            <select id="eventTypeInput">
                                <option value="goal">Goal</option>
                                <option value="card">Card</option>
                                <option value="injury">Injury</option>
                            </select>
                        </label>
                        <label class="fx-field">
                            <span data-my="မိနစ်" data-en="Minute">မိနစ်</span>
                            <input type="number" id="eventMinuteInput" min="1" max="130" value="15" required />
                        </label>
                        <label class="fx-field">
                            <span data-my="ကစားသမား (ရွေးချယ်ရန်)" data-en="Squad Player (optional)">ကစားသမား (ရွေးချယ်ရန်)</span>
                            <select id="eventPlayerSelect">
                                <option value="">-- External / Custom --</option>
                            </select>
                        </label>
                        <label class="fx-field">
                            <span data-my="ကစားသမားအမည်" data-en="Player Name">ကစားသမားအမည်</span>
                            <input type="text" id="eventPlayerNameInput" required />
                        </label>
                        <label class="fx-field">
                            <span data-my="အသင်းအမည်" data-en="Team Name">အသင်းအမည်</span>
                            <input type="text" id="eventTeamNameInput" />
                        </label>
                        <label class="fx-field" id="cardTypeWrap" hidden>
                            <span data-my="ကတ်အမျိုးအစား" data-en="Card Type">ကတ်အမျိုးအစား</span>
                            <select id="eventCardTypeInput">
                                <option value="yellow">Yellow Card</option>
                                <option value="red">Red Card</option>
                            </select>
                        </label>
                    </div>
                    <label class="fx-field" id="injuryNoteWrap" hidden>
                        <span data-my="ဒဏ်ရာမှတ်ချက်" data-en="Injury Note">ဒဏ်ရာမှတ်ချက်</span>
                        <input type="text" id="eventNoteInput" placeholder="Hamstring strain" />
                    </label>
                    <div class="fx-modal-actions">
                        <button type="submit" class="btn-primary" data-my="+ ဖြစ်ရပ်ထည့်မည်" data-en="+ Add Event">
                            + ဖြစ်ရပ်ထည့်မည်
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
