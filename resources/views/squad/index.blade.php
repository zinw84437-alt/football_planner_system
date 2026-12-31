@extends('layouts.app')

@section('title', 'Squad & Lineup | Football Planner')
@section('page-title', 'ကစားသမားများ')
@section('page-title-my', 'ကစားသမားများ')
@section('page-title-en', 'Squad & Lineup')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/squad.css') }}?v={{ filemtime(public_path('css/pages/squad.css')) }}" />
@endpush

@push('scripts')
    <script defer src="{{ asset('js/pages/squad.js') }}"></script>
@endpush

@section('content')
@php
    $canManage = in_array($currentRole ?? 'guest', ['admin', 'coach'], true);
    $counts = $overview['counts'] ?? [
        'total' => 0,
        'starter' => 0,
        'bench' => 0,
        'reserve' => 0,
    ];
@endphp

<section
    id="squadApp"
    class="squad-page"
    data-base-url="{{ url('/') }}"
    data-can-manage="{{ $canManage ? '1' : '0' }}"
    data-team-id="{{ $overview['teamId'] ?? 1 }}"
>
    <header class="squad-header">
        <div>
            @if ($canManage)
                <h1 data-my="နည်းပြ အသင်းလူစာရင်းနှင့် ပွဲထွက်စာရင်း" data-en="Coach Squad & Lineup Management">
                    နည်းပြ အသင်းလူစာရင်းနှင့် ပွဲထွက်စာရင်း
                </h1>
            @else
                <h1 data-my="အသင်းလူစာရင်းနှင့် ပွဲထွက်စာရင်း" data-en="Team Squad & Lineup">
                    အသင်းလူစာရင်းနှင့် ပွဲထွက်စာရင်း
                </h1>
            @endif
            <p class="squad-subtitle">
                @if (($overview['teamId'] ?? 0) > 0)
                    <span data-my="အသင်းအမှတ် -" data-en="Team Scope #">အသင်းအမှတ် -</span>
                    <strong>#{{ $overview['teamId'] }}</strong>
                @else
                    <span data-my="သက်ဆိုင်ရာအသင်းဖော်စာရင်း" data-en="Teammate Roster">သက်ဆိုင်ရာအသင်းဖော်စာရင်း</span>
                @endif
                <span data-my="| ကစားသမားနေရာ၊ ဂျာစီနံပါတ်၊ အသင်းခေါင်းဆောင်နှင့် ပွဲထွက်စာရင်း" data-en="| Positions, shirt numbers, captain badge & lineups">
                    | ကစားသမားနေရာ၊ ဂျာစီနံပါတ်၊ အသင်းခေါင်းဆောင်နှင့် ပွဲထွက်စာရင်း
                </span>
            </p>
        </div>
        @if ($canManage)
            <button type="button" id="openAddPlayerBtn" class="btn-primary">
                <span data-my="+ ကစားသမားအသစ်ထည့်မည်" data-en="+ Add Player">
                    + ကစားသမားအသစ်ထည့်မည်
                </span>
            </button>
        @endif
    </header>

    <div class="squad-stats">
        <article class="stat-card">
            <span class="stat-label" data-my="စုစုပေါင်း" data-en="Total Squad">စုစုပေါင်း</span>
            <strong id="countTotal" class="stat-value">{{ $counts['total'] }}</strong>
        </article>
        <article class="stat-card stat-starter">
            <span class="stat-label" data-my="ပွဲထွက် (Starter)" data-en="Starters">ပွဲထွက် (Starter)</span>
            <strong id="countStarter" class="stat-value">{{ $counts['starter'] }}</strong>
        </article>
        <article class="stat-card stat-bench">
            <span class="stat-label" data-my="အရန်ခုံ (Bench)" data-en="Bench">အရန်ခုံ (Bench)</span>
            <strong id="countBench" class="stat-value">{{ $counts['bench'] }}</strong>
        </article>
        <article class="stat-card stat-reserve">
            <span class="stat-label" data-my="အရန်စာရင်း (Reserve)" data-en="Reserves">အရန်စာရင်း (Reserve)</span>
            <strong id="countReserve" class="stat-value">{{ $counts['reserve'] }}</strong>
        </article>
    </div>

    <div class="squad-toolbar">
        <div class="filter-tabs" role="tablist">
            <button type="button" class="filter-tab is-active" data-lineup="all" data-my="အားလုံး" data-en="All">အားလုံး</button>
            <button type="button" class="filter-tab" data-lineup="starter" data-my="ပွဲထွက် (Starter)" data-en="Starter">ပွဲထွက် (Starter)</button>
            <button type="button" class="filter-tab" data-lineup="bench" data-my="အရန်ခုံ (Bench)" data-en="Bench">အရန်ခုံ (Bench)</button>
            <button type="button" class="filter-tab" data-lineup="reserve" data-my="အရန်စာရင်း (Reserve)" data-en="Reserve">အရန်စာရင်း (Reserve)</button>
        </div>
        <div class="squad-toolbar-filters">
            <input
                type="search"
                id="squadSearchInput"
                class="form-select"
                data-my-placeholder="ကစားသမားအမည် / နံပါတ် ရှာရန်..."
                data-en-placeholder="Search player or #..."
                placeholder="ကစားသမားအမည် / နံပါတ် ရှာရန်..."
            />
            <select id="positionFilter" class="form-select" aria-label="Filter by position">
                <option value="all" data-my="နေရာအားလုံး (All)" data-en="All Positions">နေရာအားလုံး (All)</option>
                <option value="GK">GK - Goalkeeper</option>
                <option value="DF">DF - Defender</option>
                <option value="MF">MF - Midfielder</option>
                <option value="FW">FW - Forward</option>
            </select>
            <select id="availabilityFilter" class="form-select" aria-label="Filter by availability">
                <option value="all" data-my="ကြံ့ခိုင်မှုအားလုံး" data-en="All Status">ကြံ့ခိုင်မှုအားလုံး</option>
                <option value="available">Available</option>
                <option value="injured">Injured</option>
                <option value="unavailable">Unavailable</option>
            </select>
        </div>
    </div>

    <div id="squadAlert" class="squad-alert" hidden></div>

    <div class="squad-table-wrap">
        <table class="squad-table">
            <thead>
                <tr>
                    <th data-my="နံပါတ်" data-en="#">နံပါတ်</th>
                    <th data-my="ကစားသမားအမည်" data-en="Player">ကစားသမားအမည်</th>
                    <th data-my="နေရာ" data-en="Pos">နေရာ</th>
                    <th data-my="ပွဲထွက်အဆင့်" data-en="Lineup">ပွဲထွက်အဆင့်</th>
                    <th data-my="ပွဲ / ဂိုး" data-en="Apps / Goals">ပွဲ / ဂိုး</th>
                    <th data-my="အခြေအနေ" data-en="Status">အခြေအနေ</th>
                    @if ($canManage)
                        <th data-my="လုပ်ဆောင်ချက်" data-en="Actions">လုပ်ဆောင်ချက်</th>
                    @endif
                </tr>
            </thead>
            <tbody id="squadTableBody"></tbody>
        </table>
    </div>

    @if ($canManage)
        <div id="playerModal" class="squad-modal" hidden>
            <div class="squad-modal-card">
                <header class="squad-modal-header">
                    <h2 id="modalTitle" data-my="ကစားသမားထည့်မည်" data-en="Add Squad Player">
                        ကစားသမားထည့်မည်
                    </h2>
                    <button type="button" id="closeModalBtn" class="btn-icon" aria-label="Close">×</button>
                </header>
                <form id="playerForm" class="squad-form">
                    <input type="hidden" id="playerIdInput" value="" />
                    <label class="form-field">
                        <span data-my="ကစားသမားအမည်" data-en="Full Name">ကစားသမားအမည်</span>
                        <input type="text" id="fullNameInput" maxlength="120" required />
                    </label>
                    <div class="form-row">
                        <label class="form-field">
                            <span data-my="ဂျာစီနံပါတ် (၁-၉၉)" data-en="Shirt No (1-99)">ဂျာစီနံပါတ် (၁-၉၉)</span>
                            <input type="number" id="shirtNumberInput" min="1" max="99" required />
                        </label>
                        <label class="form-field">
                            <span data-my="ကစားသည့်နေရာ" data-en="Position">ကစားသည့်နေရာ</span>
                            <select id="positionInput" required>
                                <option value="GK">GK</option>
                                <option value="DF">DF</option>
                                <option value="MF">MF</option>
                                <option value="FW">FW</option>
                            </select>
                        </label>
                    </div>
                    <div class="form-row">
                        <label class="form-field">
                            <span data-my="ပွဲထွက်အဆင့်" data-en="Lineup Role">ပွဲထွက်အဆင့်</span>
                            <select id="lineupRoleInput" required>
                                <option value="starter">Starter</option>
                                <option value="bench">Bench</option>
                                <option value="reserve">Reserve</option>
                            </select>
                        </label>
                        <label class="form-field">
                            <span data-my="ကြံ့ခိုင်မှုအခြေအနေ" data-en="Availability">ကြံ့ခိုင်မှုအခြေအနေ</span>
                            <select id="availabilityInput">
                                <option value="available">Available</option>
                                <option value="injured">Injured</option>
                                <option value="unavailable">Unavailable</option>
                            </select>
                        </label>
                    </div>
                    <div class="form-row">
                        <label class="form-field">
                            <span data-my="ကစားပွဲ (Apps)" data-en="Apps">ကစားပွဲ (Apps)</span>
                            <input type="number" id="appsInput" min="0" max="999" value="0" />
                        </label>
                        <label class="form-field">
                            <span data-my="သွင်းဂိုး (Goals)" data-en="Goals">သွင်းဂိုး (Goals)</span>
                            <input type="number" id="goalsInput" min="0" max="999" value="0" />
                        </label>
                    </div>
                    <label class="form-field">
                        <span data-my="ကြံ့ခိုင်မှုမှတ်ချက်" data-en="Availability Note">ကြံ့ခိုင်မှုမှတ်ချက်</span>
                        <input type="text" id="availabilityNoteInput" maxlength="255" placeholder="Optional fitness or medical note..." />
                    </label>
                    @if (($currentRole ?? 'guest') === 'coach')
                        <label class="checkbox-field">
                            <input type="checkbox" id="isCaptainInput" />
                            <span data-my="အသင်းခေါင်းဆောင် (Captain Badge) သတ်မှတ်မည်" data-en="Assign Captain Badge (C)">
                                အသင်းခေါင်းဆောင် (Captain Badge) သတ်မှတ်မည်
                            </span>
                        </label>
                    @endif
                    <div class="modal-actions">
                        <button type="button" id="cancelModalBtn" class="btn-secondary" data-my="ပယ်ဖျက်မည်" data-en="Cancel">
                            ပယ်ဖျက်မည်
                        </button>
                        <button type="submit" class="btn-primary" data-my="သိမ်းဆည်းမည်" data-en="Save Player">
                            သိမ်းဆည်းမည်
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</section>
@endsection
