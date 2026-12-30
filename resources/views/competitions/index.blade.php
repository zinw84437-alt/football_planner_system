@extends('layouts.app')

@section('title', 'ပွဲစီစဉ်မှု · Football Planner')
@section('page-title', 'ပွဲစီစဉ်မှု')
@section('page-title-my', 'ပွဲစီစဉ်မှု')
@section('page-title-en', 'Competitions & Squad Assignment')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/competitions.css') }}" />
@endpush

@php
    $canManage = (auth()->user()?->role ?? '') === 'admin';
@endphp

@section('content')
    <div id="compPageRoot" data-can-manage="{{ $canManage ? '1' : '0' }}" class="comp-page">
        <div id="compStatus" class="status-msg" hidden></div>

        <section class="panel-card">
            <div class="comp-header">
                <div class="form-group comp-select-group">
                    <label
                        for="competitionSelect"
                        data-my="ကျောင်းတွင်းပြိုင်ပွဲ ရွေးချယ်ရန်"
                        data-en="Select Competition"
                    >
                        ကျောင်းတွင်းပြိုင်ပွဲ ရွေးချယ်ရန်
                    </label>
                    <select id="competitionSelect" class="form-input"></select>
                </div>

                @if ($canManage)
                    <div class="inline-form comp-header-actions">
                        <select id="compQuickStatus" class="form-input" aria-label="Competition Status">
                            <option value="planning">Planning</option>
                            <option value="active">Active</option>
                            <option value="completed">Completed</option>
                        </select>
                        <button
                            type="button"
                            id="editCompetitionBtn"
                            class="btn-sm"
                            data-my="ပြိုင်ပွဲပြင်ဆင်ရန်"
                            data-en="Edit Competition"
                        >
                            ပြိုင်ပွဲပြင်ဆင်ရန်
                        </button>
                        <button
                            type="button"
                            id="saveCompStatusBtn"
                            class="btn-sm"
                            data-my="အခြေအနေပြောင်းမည်"
                            data-en="Update Status"
                        >
                            အခြေအနေပြောင်းမည်
                        </button>
                        <button
                            type="button"
                            id="deleteCompetitionBtn"
                            class="btn-sm btn-danger"
                            data-my="ပြိုင်ပွဲဖျက်ရန်"
                            data-en="Delete Competition"
                        >
                            ပြိုင်ပွဲဖျက်ရန်
                        </button>
                    </div>
                @endif
            </div>
        </section>

        @if ($canManage)
            <section class="panel-card">
                <h2 id="compFormHeading" data-my="ပြိုင်ပွဲအသစ် ဖန်တီးရန်" data-en="Create School Competition">
                    ပြိုင်ပွဲအသစ် ဖန်တီးရန်
                </h2>
                <form id="createCompetitionForm" class="comp-form">
                    <input type="hidden" id="compEditId" value="" />
                    <div class="form-row">
                        <div class="form-group">
                            <label for="compName" data-my="ပြိုင်ပွဲအမည်" data-en="Competition Name">
                                ပြိုင်ပွဲအမည်
                            </label>
                            <input id="compName" type="text" class="form-input" required />
                        </div>
                        <div class="form-group">
                            <label for="compSeason" data-my="ရာသီ" data-en="Season">
                                ရာသီ
                            </label>
                            <input id="compSeason" type="text" class="form-input" placeholder="2026" />
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="compFormat" data-my="ပြိုင်ပွဲပုံစံ" data-en="Format">
                                ပြိုင်ပွဲပုံစံ
                            </label>
                            <select id="compFormat" class="form-input">
                                <option value="round_robin">Round Robin</option>
                                <option value="groups">Groups</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="compStatusSelect" data-my="အခြေအနေ" data-en="Status">
                                အခြေအနေ
                            </label>
                            <select id="compStatusSelect" class="form-input">
                                <option value="planning">Planning</option>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-3">
                        <div class="form-group">
                            <label for="compVenue" data-my="ကွင်း/နေရာ" data-en="Venue">
                                ကွင်း/နေရာ
                            </label>
                            <input id="compVenue" type="text" class="form-input" />
                        </div>
                        <div class="form-group">
                            <label for="compStartsOn" data-my="စတင်မည့်ရက်" data-en="Starts On">
                                စတင်မည့်ရက်
                            </label>
                            <input id="compStartsOn" type="date" class="form-input" />
                        </div>
                        <div class="form-group">
                            <label for="compEndsOn" data-my="ပြီးဆုံးမည့်ရက်" data-en="Ends On">
                                ပြီးဆုံးမည့်ရက်
                            </label>
                            <input id="compEndsOn" type="date" class="form-input" />
                        </div>
                    </div>

                    <div class="comp-btn-row">
                        <button
                            type="submit"
                            id="compSubmitBtn"
                            class="btn-primary"
                            data-my="ပြိုင်ပွဲသိမ်းရန်"
                            data-en="Save Competition"
                        >
                            ပြိုင်ပွဲသိမ်းရန်
                        </button>
                        <button
                            type="button"
                            id="compCancelEditBtn"
                            class="btn-sm"
                            hidden
                            data-my="မလုပ်တော့ပါ"
                            data-en="Cancel Edit"
                        >
                            မလုပ်တော့ပါ
                        </button>
                    </div>
                </form>
            </section>
        @endif

        <div class="comp-two-col">
            <section class="panel-card">
                <h2 data-my="ပါဝင်မည့်အသင်းများ နှင့် ကစားသမားများ" data-en="Participating Teams & Squads">
                    ပါဝင်မည့်အသင်းများ နှင့် ကစားသမားများ
                </h2>

                @if ($canManage)
                    <form id="addTeamForm" class="inline-form">
                        <input type="hidden" id="teamEditId" value="" />
                        <input
                            id="teamNameInput"
                            type="text"
                            class="form-input"
                            data-my-placeholder="အသင်းအမည်"
                            data-en-placeholder="Team name"
                            placeholder="အသင်းအမည်"
                            required
                        />
                        <input
                            id="teamGroupInput"
                            type="text"
                            class="form-input"
                            data-my-placeholder="အုပ်စု (ဥပမာ Group A)"
                            data-en-placeholder="Group (optional)"
                            placeholder="အုပ်စု (ဥပမာ Group A)"
                        />
                        <select id="teamCoachSelect" class="form-input" aria-label="Assign Coach">
                            <option value="" data-my="နည်းပြ (ရွေးချယ်ရန်)" data-en="Coach (optional)">
                                နည်းပြ (ရွေးချယ်ရန်)
                            </option>
                        </select>
                        <button
                            type="submit"
                            id="teamSubmitBtn"
                            class="btn-primary"
                            data-my="အသင်းထည့်ရန်"
                            data-en="Add Team"
                        >
                            အသင်းထည့်ရန်
                        </button>
                        <button
                            type="button"
                            id="teamCancelBtn"
                            class="btn-sm"
                            hidden
                            data-my="မလုပ်တော့ပါ"
                            data-en="Cancel"
                        >
                            မလုပ်တော့ပါ
                        </button>
                    </form>
                    <div class="comp-btn-row comp-draw-row">
                        <button
                            type="button"
                            id="drawGroupsBtn"
                            class="btn-sm"
                            data-my="🎲 ကျပန်းအုပ်စုခွဲမည်"
                            data-en="🎲 Random Draw Groups"
                        >
                            🎲 ကျပန်းအုပ်စုခွဲမည်
                        </button>
                        <button
                            type="button"
                            id="drawFixturesBtn"
                            class="btn-sm"
                            data-my="🎲 ကျပန်းပွဲစဉ်ဆွဲမည်"
                            data-en="🎲 Random Draw Fixtures"
                        >
                            🎲 ကျပန်းပွဲစဉ်ဆွဲမည်
                        </button>
                    </div>
                @endif

                <div class="table-wrap">
                    <table class="data-table comp-teams-table">
                        <thead>
                            <tr>
                                <th data-my="အသင်း" data-en="Team">အသင်း</th>
                                <th data-my="အုပ်စု" data-en="Group">အုပ်စု</th>
                                <th data-my="နည်းပြ" data-en="Coach">နည်းပြ</th>
                                <th data-my="ကစားသမား" data-en="Squad">ကစားသမား</th>
                                @if ($canManage)
                                    <th data-my="လုပ်ဆောင်ချက်" data-en="Action">လုပ်ဆောင်ချက်</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody id="teamsTableBody">
                            <tr><td colspan="{{ $canManage ? 5 : 4 }}">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($canManage)
                <section class="panel-card">
                    <h2 data-my="အသင်းအလိုက် ကစားသမားထည့်ရန်" data-en="Add Team Player">
                        အသင်းအလိုက် ကစားသမားထည့်ရန်
                    </h2>

                    <form id="assignPlayerForm" class="comp-form">
                        <input type="hidden" id="assignEditId" value="" />
                        <div class="form-group">
                            <label for="assignTeamSelect" data-my="အသင်း" data-en="Team">
                                အသင်း
                            </label>
                            <select id="assignTeamSelect" class="form-input" required></select>
                        </div>
                        <div class="form-group">
                            <label
                                for="assignCustomName"
                                data-my="ပြိုင်ပွဲဝင်အသင်း ကစားသမားအမည်"
                                data-en="Participating Team Player Name"
                            >
                                ပြိုင်ပွဲဝင်အသင်း ကစားသမားအမည်
                            </label>
                            <input
                                id="assignCustomName"
                                type="text"
                                list="schoolPlayersDatalist"
                                class="form-input"
                                maxlength="120"
                                required
                                autocomplete="off"
                            />
                            <datalist id="schoolPlayersDatalist"></datalist>
                        </div>

                        <div class="comp-btn-row">
                            <button
                                type="submit"
                                id="assignSubmitBtn"
                                class="btn-primary"
                                data-my="ကစားသမားထည့်သွင်းရန်"
                                data-en="Save Player"
                            >
                                ကစားသမားထည့်သွင်းရန်
                            </button>
                            <button
                                type="button"
                                id="assignCancelBtn"
                                class="btn-sm"
                                hidden
                                data-my="မလုပ်တော့ပါ"
                                data-en="Cancel"
                            >
                                မလုပ်တော့ပါ
                            </button>
                        </div>
                    </form>
                </section>
            @else
                <section class="panel-card">
                    <h2 data-my="ပြိုင်ပွဲစည်းကမ်းနှင့် အမှတ်ပေးစနစ်" data-en="Tournament Rules & Scoring">
                        ပြိုင်ပွဲစည်းကမ်းနှင့် အမှတ်ပေးစနစ်
                    </h2>
                    <div id="compRulesSummary" class="comp-rules-summary">
                        <p class="muted-text" data-my="စည်းကမ်းချက် မထည့်သွင်းရသေးပါ။" data-en="No rules published yet.">
                            စည်းကမ်းချက် မထည့်သွင်းရသေးပါ။
                        </p>
                    </div>
                </section>
            @endif
        </div>

        @if ($canManage)
            <div class="comp-two-col">
                <section class="panel-card">
                    <h2 data-my="＋ တစ်ပွဲချင်း ပွဲစဉ်တည်ဆောက်ရန်" data-en="Single Match Builder">
                        ＋ တစ်ပွဲချင်း ပွဲစဉ်တည်ဆောက်ရန်
                    </h2>
                    <form id="singleCompMatchForm" class="comp-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="singleHomeTeam" data-my="အိမ်ကွင်းအသင်း" data-en="Home Team">
                                    အိမ်ကွင်းအသင်း
                                </label>
                                <select id="singleHomeTeam" class="form-input"></select>
                                <input
                                    id="singleHomePlaceholder"
                                    type="text"
                                    class="form-input comp-mt-6"
                                    placeholder="Placeholder (e.g. Winner SF1)"
                                />
                            </div>
                            <div class="form-group">
                                <label for="singleAwayTeam" data-my="အဝေးကွင်းအသင်း" data-en="Away Team">
                                    အဝေးကွင်းအသင်း
                                </label>
                                <select id="singleAwayTeam" class="form-input"></select>
                                <input
                                    id="singleAwayPlaceholder"
                                    type="text"
                                    class="form-input comp-mt-6"
                                    placeholder="Placeholder (e.g. Winner SF2)"
                                />
                            </div>
                        </div>
                        <div class="form-row-3">
                            <div class="form-group">
                                <label for="singleStageSelect" data-my="အဆင့်" data-en="Stage">အဆင့်</label>
                                <select id="singleStageSelect" class="form-input">
                                    <option value="group">Group Stage</option>
                                    <option value="knockout">Semi-Final / Knockout</option>
                                    <option value="third_place">3rd Place</option>
                                    <option value="final">Final</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="singleGroupInput" data-my="အုပ်စု/ခေါင်းစဉ်" data-en="Group / Label">
                                    အုပ်စု/ခေါင်းစဉ်
                                </label>
                                <input id="singleGroupInput" type="text" class="form-input" placeholder="Final / Group A" />
                            </div>
                            <div class="form-group">
                                <label for="singleKickoffInput" data-my="ပွဲချိန်" data-en="Kickoff">ပွဲချိန်</label>
                                <input id="singleKickoffInput" type="datetime-local" class="form-input" required />
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="singleVenueInput" data-my="ကွင်း" data-en="Venue">ကွင်း</label>
                            <input id="singleVenueInput" type="text" class="form-input" placeholder="Main Pitch" />
                        </div>
                        <button type="submit" class="btn-primary" data-my="ပွဲစဉ်ထည့်မည်" data-en="Add Match">
                            ပွဲစဉ်ထည့်မည်
                        </button>
                    </form>
                </section>

                <section class="panel-card">
                    <h2 data-my="စည်းကမ်းနှင့် အမှတ်ပေးစနစ်" data-en="Rules & Scoring">
                        စည်းကမ်းနှင့် အမှတ်ပေးစနစ်
                    </h2>
                    <form id="compRulesForm" class="comp-form">
                        <div class="form-row-3">
                            <div class="form-group">
                                <label for="ruleWinPts" data-my="နိုင်အမှတ်" data-en="Win Pts">နိုင်အမှတ်</label>
                                <input id="ruleWinPts" type="number" min="0" max="10" placeholder="3" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label for="ruleDrawPts" data-my="သရေအမှတ်" data-en="Draw Pts">သရေအမှတ်</label>
                                <input id="ruleDrawPts" type="number" min="0" max="10" placeholder="1" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label for="ruleLossPts" data-my="ရှုံးအမှတ်" data-en="Loss Pts">ရှုံးအမှတ်</label>
                                <input id="ruleLossPts" type="number" min="0" max="10" placeholder="0" class="form-input" />
                            </div>
                        </div>
                        <div class="form-row-3">
                            <div class="form-group">
                                <label for="ruleTieBreakers" data-my="အမှတ်တူစဉ်" data-en="Tie-Breakers">အမှတ်တူစဉ်</label>
                                <input id="ruleTieBreakers" type="text" placeholder="GD, GF, H2H, GA, WIN, CARDS" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label for="ruleYellowPts" data-my="အဝါကတ်အမှတ်" data-en="Yellow Card Pts">အဝါကတ်အမှတ်</label>
                                <input id="ruleYellowPts" type="number" min="0" max="10" placeholder="1" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label for="ruleRedPts" data-my="အနီကတ်အမှတ်" data-en="Red Card Pts">အနီကတ်အမှတ်</label>
                                <input id="ruleRedPts" type="number" min="0" max="10" placeholder="3" class="form-input" />
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="ruleNotesText" data-my="စည်းကမ်းချက်များ" data-en="Rules Notes">စည်းကမ်းချက်များ</label>
                            <textarea id="ruleNotesText" rows="2" class="form-input" placeholder="Tournament regulations..."></textarea>
                        </div>
                        <div class="comp-btn-row">
                            <button type="submit" class="btn-primary" data-my="စည်းကမ်းသိမ်းမည်" data-en="Save Rules">
                                စည်းကမ်းသိမ်းမည်
                            </button>
                            <button type="button" id="clearRulesBtn" class="btn-sm btn-danger" data-my="စည်းကမ်းဖျက်မည်" data-en="Clear Rules">
                                စည်းကမ်းဖျက်မည်
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        @endif

        <section class="panel-card">
            <h2 data-my="ပြိုင်ပွဲပွဲစဉ်များ" data-en="Competition Matches">
                ပြိုင်ပွဲပွဲစဉ်များ
            </h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-my="အဆင့်" data-en="Stage">အဆင့်</th>
                            <th data-my="ပွဲစဉ်" data-en="Matchup">ပွဲစဉ်</th>
                            <th data-my="အချိန်" data-en="Kickoff">အချိန်</th>
                            <th data-my="ကွင်း" data-en="Venue">ကွင်း</th>
                            <th data-my="အခြေအနေ" data-en="Status">အခြေအနေ</th>
                        </tr>
                    </thead>
                    <tbody id="compMatchesTableBody">
                        <tr><td colspan="5">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div id="teamRosterModal" class="comp-modal-backdrop" hidden>
        <div
            class="comp-modal-card"
            role="dialog"
            aria-modal="true"
            aria-labelledby="rosterModalTitle"
        >
            <div class="comp-modal-header">
                <h3 id="rosterModalTitle">Team Roster</h3>
                <button
                    type="button"
                    id="closeRosterModalBtn"
                    class="btn-sm"
                    aria-label="Close"
                >
                    ✕
                </button>
            </div>
            <div id="rosterModalStatus" class="status-msg" hidden></div>

            @if ($canManage)
                <form id="modalAddPlayerForm" class="comp-modal-add-form">
                    <input type="hidden" id="modalEditAssignId" value="" />
                    <input
                        id="modalPlayerNameInput"
                        type="text"
                        list="schoolPlayersDatalist"
                        class="form-input"
                        maxlength="120"
                        placeholder="ပြိုင်ပွဲဝင်အသင်း ကစားသမားအမည်"
                        data-my-placeholder="ပြိုင်ပွဲဝင်အသင်း ကစားသမားအမည်"
                        data-en-placeholder="Participating Team Player Name"
                        required
                        autocomplete="off"
                    />
                    <button
                        type="submit"
                        id="modalPlayerSubmitBtn"
                        class="btn-primary"
                        data-my="ထည့်ရန်"
                        data-en="Save"
                    >
                        ထည့်ရန်
                    </button>
                    <button
                        type="button"
                        id="modalPlayerCancelBtn"
                        class="btn-sm"
                        hidden
                        data-my="မလုပ်တော့ပါ"
                        data-en="Cancel"
                    >
                        မလုပ်တော့ပါ
                    </button>
                </form>
            @endif

            <div class="comp-modal-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th data-my="ကစားသမားအမည်" data-en="Player Name">
                                ကစားသမားအမည်
                            </th>
                            @if ($canManage)
                                <th data-my="လုပ်ဆောင်ချက်" data-en="Actions">
                                    လုပ်ဆောင်ချက်
                                </th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="rosterModalBody"></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script defer src="{{ asset('js/pages/competitions.js') }}"></script>
@endpush
