@extends('layouts.app')

@section('title', 'လိုအပ်ချက် အစီရင်ခံစာ · Football Planner')
@section('page-title', 'လိုအပ်ချက် အစီရင်ခံစာ')
@section('page-title-my', 'လိုအပ်ချက် အစီရင်ခံစာ')
@section('page-title-en', 'Private Coach-to-Admin Reports')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/reports.css') }}?v={{ filemtime(public_path('css/pages/reports.css')) }}" />
@endpush

@push('scripts')
    <script defer src="{{ asset('js/pages/reports.js') }}?v={{ filemtime(public_path('js/pages/reports.js')) }}"></script>
@endpush

@section('content')
@php
    $isAdmin = ($currentRole ?? 'guest') === 'admin';
    $counts = $overview['counts'] ?? [
        'total' => 0,
        'admin_unseen' => 0,
        'coach_unread' => 0,
        'ready' => 0,
    ];
@endphp

<section
    id="reportsApp"
    class="reports-page"
    data-base-url="{{ url('/') }}"
    data-is-admin="{{ $isAdmin ? '1' : '0' }}"
    data-user-id="{{ $currentUserId ?? 0 }}"
>
    <header class="reports-header">
        <div>
            <h1 data-my="နည်းပြမှ Admin ထံ သီးသန့်တင်ပြချက်များ" data-en="Private Coach-to-Admin Requirement Reports">
                နည်းပြမှ Admin ထံ သီးသန့်တင်ပြချက်များ
            </h1>
            <p class="reports-subtitle" data-my="အသင်းလိုအပ်ချက်များ၊ Admin အတည်ပြုချက်နှင့် တိုက်ရိုက်ပြန်ကြားစာများ" data-en="Private team requirement reports, Admin status updates & inline replies">
                အသင်းလိုအပ်ချက်များ၊ Admin အတည်ပြုချက်နှင့် တိုက်ရိုက်ပြန်ကြားစာများ
            </p>
        </div>
        <button type="button" id="openReportModalBtn" class="btn-primary">
            <span data-my="+ အစီရင်ခံစာအသစ် ပို့မည်" data-en="+ Submit Report">
                + အစီရင်ခံစာအသစ် ပို့မည်
            </span>
        </button>
    </header>

    <div class="reports-stats">
        <article class="rp-stat-card">
            <span class="rp-stat-label" data-my="စုစုပေါင်း" data-en="Total Reports">စုစုပေါင်း</span>
            <strong id="rpTotal" class="rp-stat-value">{{ $counts['total'] }}</strong>
        </article>
        <article class="rp-stat-card">
            <span class="rp-stat-label" data-my="Admin မကြည့်ရသေး" data-en="Admin Unseen">Admin မကြည့်ရသေး</span>
            <strong id="rpAdminUnseen" class="rp-stat-value">{{ $counts['admin_unseen'] }}</strong>
        </article>
        <article class="rp-stat-card">
            <span class="rp-stat-label" data-my="Coach မဖတ်ရသေး (ပြန်စာ)" data-en="Coach Unread Replies">Coach မဖတ်ရသေး (ပြန်စာ)</span>
            <strong id="rpCoachUnread" class="rp-stat-value">{{ $counts['coach_unread'] }}</strong>
        </article>
        <article class="rp-stat-card">
            <span class="rp-stat-label" data-my="အဆင်သင့်ဖြစ်ပြီး" data-en="Ready">အဆင်သင့်ဖြစ်ပြီး</span>
            <strong id="rpReady" class="rp-stat-value">{{ $counts['ready'] }}</strong>
        </article>
    </div>

    <div class="reports-filters">
        <select id="rpStatusFilter" class="rp-select" aria-label="Filter by status">
            <option value="all">All Statuses</option>
            <option value="needed">Needed</option>
            <option value="ordered">Ordered</option>
            <option value="ready">Ready</option>
        </select>
        <select id="rpCategoryFilter" class="rp-select" aria-label="Filter by category">
            <option value="all">All Categories</option>
            <option value="equipment">Equipment</option>
            <option value="medical">Medical</option>
            <option value="logistics">Logistics</option>
            <option value="tactical">Tactical</option>
            <option value="other">Other</option>
        </select>
    </div>

    <div id="reportsAlert" class="rp-alert" hidden></div>
    <div id="reportsList" class="reports-list"></div>

    <div id="reportModal" class="rp-modal" hidden>
        <div class="rp-modal-card">
            <header class="rp-modal-header">
                <h2 data-my="သီးသန့် လိုအပ်ချက် တင်ပြမည်" data-en="Submit Private Requirement Report">
                    သီးသန့် လိုအပ်ချက် တင်ပြမည်
                </h2>
                <button type="button" id="closeRpModalBtn" class="btn-icon">×</button>
            </header>
            <form id="reportForm" class="rp-form">
                <label class="rp-field">
                    <span data-my="ခေါင်းစဉ် / ပစ္စည်း" data-en="Requirement Title">ခေါင်းစဉ် / ပစ္စည်း</span>
                    <input type="text" id="rpTitleInput" maxlength="150" required />
                </label>
                <div class="rp-form-row">
                    <label class="rp-field">
                        <span data-my="အမျိုးအစား" data-en="Category">အမျိုးအစား</span>
                        <select id="rpCategoryInput">
                            <option value="equipment">Equipment</option>
                            <option value="medical">Medical</option>
                            <option value="logistics">Logistics</option>
                            <option value="tactical">Tactical</option>
                            <option value="other">Other</option>
                        </select>
                    </label>
                    <label class="rp-field">
                        <span data-my="ဦးစားပေး" data-en="Priority">ဦးစားပေး</span>
                        <select id="rpPriorityInput">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </label>
                </div>
                <label class="rp-field">
                    <span data-my="အရေအတွက်" data-en="Quantity">အရေအတွက်</span>
                    <input type="text" id="rpQtyInput" maxlength="60" placeholder="e.g., 15 match balls" />
                </label>
                <label class="rp-field">
                    <span data-my="အသေးစိတ် မှတ်ချက်" data-en="Notes">အသေးစိတ် မှတ်ချက်</span>
                    <textarea id="rpNotesInput" rows="3"></textarea>
                </label>
                <div class="rp-modal-actions">
                    <button type="button" id="cancelRpModalBtn" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
