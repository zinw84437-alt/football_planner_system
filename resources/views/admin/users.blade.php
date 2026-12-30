@extends('layouts.app')

@section('title', 'အကောင့်စီမံခန့်ခွဲမှု · Football Planner')
@section('page-title', 'အကောင့်စီမံခန့်ခွဲမှု')
@section('page-title-my', 'အကောင့်စီမံခန့်ခွဲမှု')
@section('page-title-en', 'Account Management')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/admin_users.css') }}" />
@endpush

@section('content')
    <div class="admin-grid">
        <section class="panel-card">
            <h2
                id="userFormTitle"
                data-my="အကောင့်အသစ်ဖန်တီးရန်"
                data-en="Create Account"
            >
                အကောင့်အသစ်ဖန်တီးရန်
            </h2>
            <p
                class="admin-hint"
                data-my="Admin၊ Coach နှင့် Player အကောင့်များကို အသင်း/ကစားသမားနှင့် ချိတ်ဆက်စီမံပါ။"
                data-en="Create and link Admin, Coach, and Player accounts to club or competition teams."
            >
                Admin၊ Coach နှင့် Player အကောင့်များကို အသင်း/ကစားသမားနှင့် ချိတ်ဆက်စီမံပါ။
            </p>

            <div id="adminUsersStatus" class="status-msg" hidden></div>

            <form id="adminUserForm" class="admin-form">
                <input type="hidden" id="editUserId" value="" />

                <div class="form-row">
                    <div class="form-group">
                        <label
                            for="userFullName"
                            data-my="အသုံးပြုသူအမည် (Username)"
                            data-en="Username"
                        >
                            အသုံးပြုသူအမည် (Username)
                        </label>
                        <input
                            id="userFullName"
                            name="full_name"
                            type="text"
                            class="form-input"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label
                            for="userPassword"
                            data-my="စကားဝှက်"
                            data-en="Password"
                        >
                            စကားဝှက်
                        </label>
                        <div class="password-wrap">
                            <input
                                id="userPassword"
                                name="password"
                                type="password"
                                class="form-input"
                                minlength="6"
                            />
                            <button
                                type="button"
                                id="toggleUserPassword"
                                class="password-toggle-btn"
                                data-my-title="စကားဝှက်ပြရန်"
                                data-en-title="Show password"
                                title="စကားဝှက်ပြရန်"
                                aria-label="Show password"
                                aria-pressed="false"
                            >
                                👁
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="userRole" data-my="အခန်းကဏ္ဍ" data-en="Role">
                            အခန်းကဏ္ဍ
                        </label>
                        <select id="userRole" name="role" class="form-input">
                            <option value="admin">Admin</option>
                            <option value="coach">Coach</option>
                            <option value="player">Player</option>
                        </select>
                    </div>
                </div>

                <div id="playerLinkGroup" class="form-group" hidden>
                    <label
                        for="playerPickerSearch"
                        data-my="ချိတ်ဆက်မည့်ကစားသမား"
                        data-en="Link Player"
                    >
                        ချိတ်ဆက်မည့်ကစားသမား
                    </label>
                    <input
                        id="playerPickerSearch"
                        type="text"
                        class="form-input"
                        placeholder="ကစားသမားအမည် / နံပါတ် / နေရာ ရှာရန်..."
                        data-my-placeholder="ကစားသမားအမည် / နံပါတ် / နေရာ ရှာရန်..."
                        data-en-placeholder="Search player name, #number, or position..."
                        autocomplete="off"
                    >
                    <select id="userPlayerId" name="player_id" class="form-input">
                        <option value="">-- Select Player --</option>
                    </select>
                </div>

                <div id="coachTeamGroup" class="form-group" hidden>
                    <label
                        for="coachTeamRef"
                        data-my="နည်းပြတာဝန်ယူမည့်အသင်း"
                        data-en="Assign Team (Club / Competition)"
                    >
                        နည်းပြတာဝန်ယူမည့်အသင်း
                    </label>
                    <select
                        id="coachTeamRef"
                        name="coach_team_ref"
                        class="form-input"
                    >
                        <option value="club:1">{{ $club_name ?? 'Club Team' }} (Club)</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button
                        type="submit"
                        id="saveUserBtn"
                        class="btn-primary"
                        data-my="အကောင့်သိမ်းရန်"
                        data-en="Save Account"
                    >
                        အကောင့်သိမ်းရန်
                    </button>
                    <button
                        type="button"
                        id="cancelEditBtn"
                        class="btn-secondary"
                        hidden
                        data-my="မလုပ်တော့ပါ"
                        data-en="Cancel"
                    >
                        မလုပ်တော့ပါ
                    </button>
                </div>
            </form>
        </section>

        <section class="panel-card">
            <h2 data-my="အသုံးပြုသူစာရင်း" data-en="User Accounts">
                အသုံးပြုသူစာရင်း
            </h2>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-my="အသုံးပြုသူအမည်" data-en="Username">အသုံးပြုသူအမည်</th>
                            <th data-my="အခန်းကဏ္ဍ" data-en="Role">အခန်းကဏ္ဍ</th>
                            <th data-my="ချိတ်ဆက်ထားမှု" data-en="Linked Team / Player">
                                ချိတ်ဆက်ထားမှု
                            </th>
                            <th data-my="အခြေအနေ" data-en="Status">အခြေအနေ</th>
                            <th data-my="လုပ်ဆောင်ချက်" data-en="Actions">
                                လုပ်ဆောင်ချက်
                            </th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <tr>
                            <td colspan="5">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script defer src="{{ asset('js/pages/admin_users.js') }}"></script>
@endpush
