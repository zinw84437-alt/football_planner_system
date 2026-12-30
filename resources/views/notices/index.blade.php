@extends('layouts.app')

@section('title', 'အသင်းကြေညာချက်များ · Football Planner')
@section('page-title', 'အသင်းကြေညာချက်များ')
@section('page-title-my', 'အသင်းကြေညာချက်များ')
@section('page-title-en', 'Team Notices')

@push('styles')
    <link
        rel="stylesheet"
        href="{{ asset('css/pages/notices.css') }}?v={{ file_exists(public_path('css/pages/notices.css')) ? filemtime(public_path('css/pages/notices.css')) : '1' }}"
    />
@endpush

@push('scripts')
    <script
        defer
        src="{{ asset('js/pages/notices.js') }}?v={{ file_exists(public_path('js/pages/notices.js')) ? filemtime(public_path('js/pages/notices.js')) : '1' }}"
    ></script>
@endpush

@section('content')
@php
    $user = auth()->user();
    $role = $currentRole ?? ($user?->role ?? 'guest');
    $userId = $currentUserId ?? (int) ($user?->id ?? 0);
    $canManage = in_array($role, ['admin', 'coach'], true);
@endphp

<section
    id="staffNoticesPanel"
    class="staff-notices-panel panel-card"
    data-base-url="{{ url('/') }}"
    data-can-manage="{{ $canManage ? '1' : '0' }}"
    data-user-role="{{ $role }}"
    data-user-id="{{ $userId }}"
>
    <header class="notices-header">
        <div>
            <h1 data-my="အသင်းကြေညာချက်များ" data-en="Team Notices & Engagement">
                အသင်းကြေညာချက်များ
            </h1>
            <p
                class="notices-subtitle"
                data-my="အသင်းတွင်း အရေးကြီးသတင်းစကားများ၊ ဖတ်ရှုအတည်ပြုချက်နှင့် ပြန်စာများ"
                data-en="Coach-to-player notices, acknowledgements & engagement drawer"
            >
                အသင်းတွင်း အရေးကြီးသတင်းစကားများ၊ ဖတ်ရှုအတည်ပြုချက်နှင့် ပြန်စာများ
            </p>
        </div>
    </header>

    @if ($canManage)
        <form id="staffNoticeForm" class="notice-compose-form">
            <input type="hidden" id="noticeEditIdInput" value="" />
            <div class="notice-compose-row">
                <input
                    type="text"
                    id="noticeTitleInput"
                    maxlength="180"
                    placeholder="ခေါင်းစဉ် (ဥပမာ - ပွဲနေ့ဝတ်စုံနှင့် စုရပ်အချိန်)"
                    data-placeholder-my="ခေါင်းစဉ် (ဥပမာ - ပွဲနေ့ဝတ်စုံနှင့် စုရပ်အချိန်)"
                    data-placeholder-en="Notice title (e.g., Matchday Kit & Reporting Time)"
                    required
                />
                <select id="noticeAudienceInput">
                    <option value="team" data-my="မိမိအသင်း (Team)" data-en="Whole Team">မိမိအသင်း (Team)</option>
                    <option value="player" data-my="ကစားသမားများ (Players)" data-en="Players Only">ကစားသမားများ (Players)</option>
                    <option value="all" data-my="အားလုံး (All)" data-en="All Members">အားလုံး (All)</option>
                </select>
            </div>
            <textarea
                id="noticeBodyInput"
                rows="3"
                placeholder="ကစားသမားများထံ အသိပေးလိုသည့် အကြောင်းအရာ ရေးသားပါ..."
                data-placeholder-my="ကစားသမားများထံ အသိပေးလိုသည့် အကြောင်းအရာ ရေးသားပါ..."
                data-placeholder-en="Write instructions or team announcement for players..."
                required
            ></textarea>
            <div class="notice-compose-actions">
                <button type="button" id="cancelNoticeEditBtn" class="btn-sm" hidden>
                    <span data-my="ပြင်ဆင်မှု ဖျက်မည်" data-en="Cancel Edit">ပြင်ဆင်မှု ဖျက်မည်</span>
                </button>
                <button type="submit" id="submitNoticeBtn" class="btn-primary">
                    <span data-my="ကြေညာချက် ပို့မည်" data-en="Send Team Notice">ကြေညာချက် ပို့မည်</span>
                </button>
            </div>
        </form>
    @endif

    <div id="noticesAlert" class="notice-alert" hidden></div>

    <div id="noticesFeed" class="notices-feed"></div>

    <div id="noticeEngagementModal" class="nt-modal" hidden>
        <div class="nt-modal-card">
            <header class="nt-modal-header">
                <h2 id="ntEngagementTitle">Notice Engagement</h2>
                <button type="button" id="closeNtModalBtn" class="btn-icon">×</button>
            </header>
            <div id="ntEngagementBody" class="nt-engagement-body"></div>
        </div>
    </div>
</section>
@endsection
