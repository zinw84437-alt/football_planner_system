@extends('layouts.app')

@section('title', 'လေ့ကျင့်ရေး · Football Planner')
@section('page-title', 'လေ့ကျင့်ရေး')
@section('page-title-my', 'လေ့ကျင့်ရေး')
@section('page-title-en', 'Training Plans')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/training.css') }}?v={{ filemtime(public_path('css/pages/training.css')) }}" />
@endpush

@push('scripts')
    <script defer src="{{ asset('js/pages/training.js') }}?v={{ filemtime(public_path('js/pages/training.js')) }}"></script>
@endpush

@section('content')
@php
    $canManage = in_array($currentRole ?? 'guest', ['admin', 'coach'], true);
    $counts = $overview['counts'] ?? [
        'total' => 0,
        'scheduled' => 0,
        'completed' => 0,
        'unread' => 0,
    ];
@endphp

<section
    id="trainingApp"
    class="training-page"
    data-base-url="{{ url('/') }}"
    data-can-manage="{{ $canManage ? '1' : '0' }}"
>
    <header class="training-header">
        <div>
            <h1 data-my="လေ့ကျင့်ရေး အစီအစဉ်များ" data-en="Training Plans & Sessions">
                လေ့ကျင့်ရေး အစီအစဉ်များ
            </h1>
            <p class="training-subtitle" data-my="နည်းပြနှင့် Admin တို့မှ စီစဉ်သည့် လေ့ကျင့်ခန်း အချိန်ဇယား" data-en="Coach & Admin training schedules and player notifications">
                နည်းပြနှင့် Admin တို့မှ စီစဉ်သည့် လေ့ကျင့်ခန်း အချိန်ဇယား
            </p>
        </div>
        @if ($canManage)
            <button type="button" id="openTrainingModalBtn" class="btn-primary">
                <span data-my="+ လေ့ကျင့်ခန်းအသစ် ထည့်မည်" data-en="+ New Training Session">
                    + လေ့ကျင့်ခန်းအသစ် ထည့်မည်
                </span>
            </button>
        @endif
    </header>

    <div class="training-stats">
        <article class="tr-stat-card">
            <span class="tr-stat-label" data-my="စုစုပေါင်း" data-en="Total Sessions">စုစုပေါင်း</span>
            <strong id="trTotal" class="tr-stat-value">{{ $counts['total'] }}</strong>
        </article>
        <article class="tr-stat-card">
            <span class="tr-stat-label" data-my="စီစဉ်ထားပြီး" data-en="Scheduled">စီစဉ်ထားပြီး</span>
            <strong id="trScheduled" class="tr-stat-value">{{ $counts['scheduled'] }}</strong>
        </article>
        <article class="tr-stat-card">
            <span class="tr-stat-label" data-my="ပြီးစီးပြီး" data-en="Completed">ပြီးစီးပြီး</span>
            <strong id="trCompleted" class="tr-stat-value">{{ $counts['completed'] }}</strong>
        </article>
        <article class="tr-stat-card">
            <span class="tr-stat-label" data-my="မဖတ်ရသေး" data-en="Unread">မဖတ်ရသေး</span>
            <strong id="trUnread" class="tr-stat-value">{{ $counts['unread'] }}</strong>
        </article>
    </div>

    <div id="trainingAlert" class="tr-alert" hidden></div>

    <div id="trainingList" class="training-grid"></div>

    @if ($canManage)
        <div id="trainingModal" class="tr-modal" hidden>
            <div class="tr-modal-card">
                <header class="tr-modal-header">
                    <h2 id="trModalTitle" data-my="လေ့ကျင့်ခန်း ထည့်မည်" data-en="Add Training Session">
                        လေ့ကျင့်ခန်း ထည့်မည်
                    </h2>
                    <button type="button" id="closeTrModalBtn" class="btn-icon">×</button>
                </header>
                <form id="trainingForm" class="tr-form">
                    <input type="hidden" id="trIdInput" value="" />
                    <label class="tr-field">
                        <span data-my="ခေါင်းစဉ်" data-en="Session Title">ခေါင်းစဉ်</span>
                        <input type="text" id="trTitleInput" maxlength="150" required />
                    </label>
                    <div class="tr-form-row">
                        <label class="tr-field">
                            <span data-my="စတင်မည့်အချိန်" data-en="Starts At">စတင်မည့်အချိန်</span>
                            <input type="datetime-local" id="trStartsAtInput" required />
                        </label>
                        <label class="tr-field">
                            <span data-my="နည်းပြအမည်" data-en="Coach Name">နည်းပြအမည်</span>
                            <input type="text" id="trCoachInput" maxlength="120" />
                        </label>
                    </div>
                    <div class="tr-form-row">
                        <label class="tr-field">
                            <span data-my="နေရာ" data-en="Location">နေရာ</span>
                            <input type="text" id="trLocationInput" maxlength="190" placeholder="UCSH Training Pitch" />
                        </label>
                        <label class="tr-field">
                            <span data-my="အခြေအနေ" data-en="Status">အခြေအနေ</span>
                            <select id="trStatusInput">
                                <option value="scheduled">Scheduled</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </label>
                    </div>
                    <label class="tr-field">
                        <span data-my="မှတ်ချက် / Drill" data-en="Drills & Notes">မှတ်ချက် / Drill</span>
                        <textarea id="trNotesInput" rows="3"></textarea>
                    </label>
                    <div class="tr-modal-actions">
                        <button type="button" id="cancelTrModalBtn" class="btn-secondary">Cancel</button>
                        <button type="submit" class="btn-primary">Save Session</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</section>
@endsection
