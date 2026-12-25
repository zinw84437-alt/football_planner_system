@extends('layouts.app')

@section('title', 'ပွဲစီစဉ်မှု · Football Planner')
@section('page-title', 'ပွဲစီစဉ်မှု')
@section('page-title-my', 'ပွဲစီစဉ်မှု')
@section('page-title-en', 'Competitions & Squad Assignment')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/competitions.css') }}" />
@endpush

@php
    $canManage = in_array(auth()->user()?->role, ['admin', 'coach'], true);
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
                    <button
                        type="button"
                        id="deleteCompetitionBtn"
                        class="btn-sm btn-danger"
                        data-my="ပြိုင်ပွဲဖျက်ရန်"
                        data-en="Delete Competition"
                    >
                        ပြိုင်ပွဲဖျက်ရန်
                    </button>
                @endif
            </div>
        </section>

        @if ($canManage)
            <section class="panel-card">
                <h2 data-my="ပြိုင်ပွဲအသစ် ဖန်တီးရန်" data-en="Create School Competition">
                    ပြိုင်ပွဲအသစ် ဖန်တီးရန်
                </h2>
                <form id="createCompetitionForm" class="comp-form">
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

                    <div class="form-row">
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
                    </div>

                    <button
                        type="submit"
                        class="btn-primary"
                        data-my="ပြိုင်ပွဲသိမ်းရန်"
                        data-en="Save Competition"
                    >
                        ပြိုင်ပွဲသိမ်းရန်
                    </button>
                </form>
            </section>
        @endif

        <div class="comp-two-col">
            <section class="panel-card">
                <h2 data-my="ပါဝင်မည့်အသင်းများ" data-en="Participating Teams">
                    ပါဝင်မည့်အသင်းများ
                </h2>

                @if ($canManage)
                    <form id="addTeamForm" class="inline-form">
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
                        <button
                            type="submit"
                            class="btn-primary"
                            data-my="အသင်းထည့်ရန်"
                            data-en="Add Team"
                        >
                            အသင်းထည့်ရန်
                        </button>
                    </form>
                @endif

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th data-my="အသင်း" data-en="Team">အသင်း</th>
                                <th data-my="အုပ်စု" data-en="Group">အုပ်စု</th>
                                <th data-my="ကစားသမား" data-en="Squad">ကစားသမား</th>
                                @if ($canManage)
                                    <th data-my="လုပ်ဆောင်ချက်" data-en="Action">လုပ်ဆောင်ချက်</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody id="teamsTableBody">
                            <tr><td colspan="4">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel-card">
                <h2 data-my="ကစားသမား နေရာချထားမှု" data-en="Squad Assignment">
                    ကစားသမား နေရာချထားမှု
                </h2>

                @if ($canManage)
                    <form id="assignPlayerForm" class="comp-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="assignTeamSelect" data-my="အသင်း" data-en="Team">
                                    အသင်း
                                </label>
                                <select id="assignTeamSelect" class="form-input" required></select>
                            </div>
                            <div class="form-group">
                                <label for="assignPlayerSelect" data-my="ကစားသမား" data-en="Player">
                                    ကစားသမား
                                </label>
                                <select id="assignPlayerSelect" class="form-input" required></select>
                            </div>
                        </div>

                        <div class="form-row-3">
                            <div class="form-group">
                                <label for="assignShirt" data-my="အင်္ကျီနံပါတ်" data-en="Shirt #">
                                    အင်္ကျီနံပါတ်
                                </label>
                                <input id="assignShirt" type="number" min="1" max="99" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label for="assignPosition" data-my="နေရာ" data-en="Position">
                                    နေရာ
                                </label>
                                <input id="assignPosition" type="text" class="form-input" placeholder="Forward" />
                            </div>
                            <div class="form-group">
                                <label for="assignRole" data-my="ပွဲထွက်အဆင့်" data-en="Lineup Role">
                                    ပွဲထွက်အဆင့်
                                </label>
                                <select id="assignRole" class="form-input">
                                    <option value="starter">Starter</option>
                                    <option value="bench">Bench</option>
                                    <option value="reserve">Reserve</option>
                                </select>
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="btn-primary"
                            data-my="ကစားသမားထည့်သွင်းရန်"
                            data-en="Assign Player"
                        >
                            ကစားသမားထည့်သွင်းရန်
                        </button>
                    </form>
                @endif

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th data-my="အသင်း" data-en="Team">အသင်း</th>
                                <th data-my="ကစားသမား" data-en="Player">ကစားသမား</th>
                                <th data-my="နံပါတ်" data-en="No.">နံပါတ်</th>
                                <th data-my="နေရာ" data-en="Pos">နေရာ</th>
                                <th data-my="အခန်းကဏ္ဍ" data-en="Role">အခန်းကဏ္ဍ</th>
                                @if ($canManage)
                                    <th data-my="ဖယ်ရှားရန်" data-en="Remove">ဖယ်ရှားရန်</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody id="squadTableBody">
                            <tr><td colspan="6">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script defer src="{{ asset('js/pages/competitions.js') }}"></script>
@endpush
