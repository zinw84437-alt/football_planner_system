@extends('layouts.app')

@section('title', 'ပင်မစာမျက်နှာ · Football Planner')
@section('page-title', 'ပင်မစာမျက်နှာ')
@section('page-title-my', 'ပင်မစာမျက်နှာ')
@section('page-title-en', 'Overview')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/notices.css') }}?v={{ filemtime(public_path('css/pages/notices.css')) }}" />
@endpush

@push('scripts')
    <script defer src="{{ asset('js/pages/notices.js') }}?v={{ filemtime(public_path('js/pages/notices.js')) }}"></script>
@endpush

@section('content')
    <div class="stat-grid">
        <article class="panel-card">
            <h2 data-my="ကြိုဆိုပါတယ်" data-en="Welcome">ကြိုဆိုပါတယ်</h2>
            <p
                data-my="ပွဲစဉ်၊ လေ့ကျင့်ရေးနှင့် ကစားသမားစာရင်းများကို စီမံခန့်ခွဲနိုင်ပါသည်။"
                data-en="Manage fixtures, training sessions, and squad lists here."
            >
                ပွဲစဉ်၊ လေ့ကျင့်ရေးနှင့် ကစားသမားစာရင်းများကို စီမံခန့်ခွဲနိုင်ပါသည်။
            </p>
        </article>

        <article class="panel-card">
            <h2 data-my="အလင်း / အမှောင် စနစ်" data-en="Dark / Light Mode">
                အလင်း / အမှောင် စနစ်
            </h2>
            <p
                data-my="Profile dropdown မှတစ်ဆင့် Dark/Light Mode ကို ပြောင်းလဲသိမ်းဆည်းနိုင်ပါသည်။"
                data-en="Switch and save Dark or Light Mode from the profile dropdown."
            >
                Profile dropdown မှတစ်ဆင့် Dark/Light Mode ကို ပြောင်းလဲသိမ်းဆည်းနိုင်ပါသည်။
            </p>
        </article>

        <article class="panel-card">
            <h2 data-my="မြန်မာ / English ဘာသာစကား" data-en="Myanmar / English UI">
                မြန်မာ / English ဘာသာစကား
            </h2>
            <p
                data-my="ဘာသာစကား dropdown မှတစ်ဆင့် မြန်မာနှင့် English ကို ပြောင်းလဲနိုင်ပါသည်။"
                data-en="Switch between Myanmar and English labels using the language menu."
            >
                ဘာသာစကား dropdown မှတစ်ဆင့် မြန်မာနှင့် English ကို ပြောင်းလဲနိုင်ပါသည်။
            </p>
        </article>
    </div>

    @auth
        @php
            $role = auth()->user()?->role ?? 'guest';
            $canPostNotices = in_array($role, ['admin', 'coach'], true);
        @endphp
        <section
            id="staffNoticesPanel"
            class="staff-notices-panel panel-card"
            data-base-url="{{ url('/') }}"
            data-can-manage="{{ $canPostNotices ? '1' : '0' }}"
        >
            <header class="notices-header">
                <div>
                    <h2 data-my="အသင်းကြေညာချက်များ (Coach မှ Player သို့)" data-en="Team Notices (Coach-to-Player)">
                        အသင်းကြေညာချက်များ (Coach မှ Player သို့)
                    </h2>
                    <p class="notices-subtitle" data-my="အသင်းတွင်း အရေးကြီးသတင်းစကားများ၊ ဖတ်ရှုအတည်ပြုချက်နှင့် ပြန်စာများ" data-en="Coach-to-player notices, acknowledgements & replies">
                        အသင်းတွင်း အရေးကြီးသတင်းစကားများ၊ ဖတ်ရှုအတည်ပြုချက်နှင့် ပြန်စာများ
                    </p>
                </div>
            </header>

            @if ($canPostNotices)
                <form id="staffNoticeForm" class="notice-compose-form">
                    <div class="notice-compose-row">
                        <input
                            type="text"
                            id="noticeTitleInput"
                            maxlength="180"
                            placeholder="Notice title (e.g., Matchday Kit & Reporting Time)"
                            required
                        />
                        <select id="noticeAudienceInput">
                            <option value="player">Players Only</option>
                            <option value="team">Whole Team</option>
                            <option value="all">All Members</option>
                        </select>
                    </div>
                    <textarea
                        id="noticeBodyInput"
                        rows="2"
                        placeholder="Write instructions or team announcement for players..."
                        required
                    ></textarea>
                    <div class="notice-compose-actions">
                        <button type="submit" class="btn-primary" data-my="ကြေညာချက် ပို့မည်" data-en="Send Team Notice">
                            ကြေညာချက် ပို့မည်
                        </button>
                    </div>
                </form>
            @endif

            <div id="noticesAlert" class="notice-alert" hidden></div>
            <div id="noticesFeed" class="notices-feed"></div>
        </section>
    @endauth
@endsection
