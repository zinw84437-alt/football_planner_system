@extends('layouts.app')

@section('title', 'အသင်းဆက်တင်များ · Football Planner')
@section('page-title', 'အသင်းဆက်တင်များ')
@section('page-title-my', 'အသင်းဆက်တင်များ')
@section('page-title-en', 'Club Settings')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/settings.css') }}" />
@endpush

@section('content')
    <div class="settings-grid">
        <section class="panel-card">
            <h2 data-my="အသင်းအချက်အလက်" data-en="Club Profile">
                အသင်းအချက်အလက်
            </h2>
            <p
                class="settings-hint"
                data-my="အသင်းအမည်၊ နည်းပြ၊ အိမ်ကွင်းနှင့် ပြိုင်ပွဲရာသီများကို ပြင်ဆင်သိမ်းဆည်းပါ။"
                data-en="Update your club name, coach, home ground, and season details."
            >
                အသင်းအမည်၊ နည်းပြ၊ အိမ်ကွင်းနှင့် ပြိုင်ပွဲရာသီများကို ပြင်ဆင်သိမ်းဆည်းပါ။
            </p>

            <div id="settingsStatus" class="status-msg" hidden></div>

            <form id="clubSettingsForm" class="settings-form">
                <div class="form-row">
                    <div class="form-group">
                        <label
                            for="team_name"
                            data-my="အသင်းအမည်"
                            data-en="Club / Team Name"
                        >
                            အသင်းအမည်
                        </label>
                        <input
                            id="team_name"
                            name="team_name"
                            type="text"
                            class="form-input"
                            value="{{ $teamProfile['team_name'] ?? '' }}"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label
                            for="coach_name"
                            data-my="နည်းပြအမည်"
                            data-en="Head Coach"
                        >
                            နည်းပြအမည်
                        </label>
                        <input
                            id="coach_name"
                            name="coach_name"
                            type="text"
                            class="form-input"
                            value="{{ $teamProfile['coach_name'] ?? '' }}"
                        />
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label
                            for="home_venue"
                            data-my="အိမ်ကွင်း"
                            data-en="Home Ground"
                        >
                            အိမ်ကွင်း
                        </label>
                        <input
                            id="home_venue"
                            name="home_venue"
                            type="text"
                            class="form-input"
                            value="{{ $teamProfile['home_venue'] ?? '' }}"
                        />
                    </div>

                    <div class="form-group">
                        <label
                            for="competition"
                            data-my="ပြိုင်ပွဲ"
                            data-en="Competition"
                        >
                            ပြိုင်ပွဲ
                        </label>
                        <input
                            id="competition"
                            name="competition"
                            type="text"
                            class="form-input"
                            value="{{ $teamProfile['competition'] ?? '' }}"
                        />
                    </div>
                </div>

                <div class="form-group">
                    <label for="season" data-my="ရာသီ" data-en="Season">
                        ရာသီ
                    </label>
                    <input
                        id="season"
                        name="season"
                        type="text"
                        class="form-input"
                        value="{{ $teamProfile['season'] ?? '' }}"
                    />
                </div>

                <div class="form-group">
                    <label
                        for="description"
                        data-my="အသင်းအကြောင်း"
                        data-en="Description"
                    >
                        အသင်းအကြောင်း
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        class="form-input"
                    >{{ $teamProfile['description'] ?? '' }}</textarea>
                </div>

                <button
                    type="submit"
                    class="btn-primary"
                    data-my="ပြင်ဆင်ချက်သိမ်းရန်"
                    data-en="Save Changes"
                >
                    ပြင်ဆင်ချက်သိမ်းရန်
                </button>
            </form>
        </section>

        <section class="panel-card">
            <h2 data-my="အသင်းတံဆိပ်" data-en="Club Logo">အသင်းတံဆိပ်</h2>
            <p
                class="settings-hint"
                data-my="PNG, JPG သို့မဟုတ် WEBP ပုံ (အများဆုံး 2MB) တင်နိုင်ပါသည်။"
                data-en="Upload a PNG, JPG, or WEBP logo (max 2MB)."
            >
                PNG, JPG သို့မဟုတ် WEBP ပုံ (အများဆုံး 2MB) တင်နိုင်ပါသည်။
            </p>

            <div class="logo-preview-box">
                @if (! empty($teamProfile['team_logo']))
                    <img
                        id="clubLogoPreview"
                        src="{{ asset($teamProfile['team_logo']) }}"
                        alt="Club Logo"
                        class="logo-preview-img"
                    />
                @else
                    <div id="clubLogoPlaceholder" class="logo-placeholder">
                        ⚽
                    </div>
                    <img
                        id="clubLogoPreview"
                        src=""
                        alt="Club Logo"
                        class="logo-preview-img"
                        hidden
                    />
                @endif
            </div>

            <form id="clubLogoForm" class="settings-form">
                <div class="form-group">
                    <input
                        id="logoInput"
                        type="file"
                        name="logo"
                        accept="image/png,image/jpeg,image/webp"
                        class="form-input"
                        required
                    />
                </div>
                <button
                    type="submit"
                    class="btn-primary"
                    data-my="တံဆိပ်တင်ရန်"
                    data-en="Upload Logo"
                >
                    တံဆိပ်တင်ရန်
                </button>
            </form>
        </section>
    </div>
@endsection

@push('scripts')
    <script defer src="{{ asset('js/pages/settings.js') }}"></script>
@endpush
