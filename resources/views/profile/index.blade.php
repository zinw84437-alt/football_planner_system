@extends('layouts.app')

@section('title', 'ပရိုဖိုင် ပြင်ဆင်မည် · Football Planner')
@section('page-title', 'ပရိုဖိုင် ပြင်ဆင်မည်')
@section('page-title-my', 'ပရိုဖိုင် ပြင်ဆင်မည်')
@section('page-title-en', 'Edit Profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/profile.css') }}?v={{ filemtime(public_path('css/pages/profile.css')) }}" />
@endpush

@push('scripts')
    <script defer src="{{ asset('js/pages/profile.js') }}?v={{ filemtime(public_path('js/pages/profile.js')) }}"></script>
@endpush

@section('content')
<section
    id="profileApp"
    class="profile-page"
    data-base-url="{{ url('/') }}"
>
    <header class="pf-header">
        <div>
            <h1 data-my="ကိုယ်ရေးအချက်အလက် ပြင်ဆင်မည်" data-en="Edit Personal Profile">
                ကိုယ်ရေးအချက်အလက် ပြင်ဆင်မည်
            </h1>
            <p class="pf-subtitle">
                <span data-my="အခန်းကဏ္ဍ -" data-en="Account Role:">အခန်းကဏ္ဍ -</span>
                <strong id="pfRoleBadge">{{ ucfirst($profile['role'] ?? 'member') }}</strong>
            </p>
        </div>
    </header>

    <div id="profileAlert" class="pf-alert" hidden></div>
    <div id="profileSuccess" class="pf-success" hidden></div>

    <div class="pf-grid">
        <section class="pf-card">
            <h2 data-my="ပရိုဖိုင်ပုံ" data-en="Profile Avatar">ပရိုဖိုင်ပုံ</h2>
            <div class="pf-avatar-box">
                @if (!empty($profile['profile_image']) && file_exists(public_path(ltrim($profile['profile_image'], '/'))))
                    <img id="pfAvatarPreview" src="{{ asset($profile['profile_image']) }}" alt="Profile avatar" class="pf-avatar-img" />
                @else
                    <div id="pfAvatarFallback" class="pf-avatar-fallback">
                        {{ mb_strtoupper(mb_substr(trim($profile['full_name'] ?? 'U'), 0, 2)) }}
                    </div>
                    <img id="pfAvatarPreview" src="" alt="Profile avatar" class="pf-avatar-img" hidden />
                @endif
            </div>
            <form id="avatarForm" class="pf-form">
                <label class="pf-field">
                    <span data-my="ပုံအသစ် ရွေးရန် (JPG, PNG, WEBP)" data-en="Choose Image (JPG, PNG, WEBP)">
                        ပုံအသစ် ရွေးရန် (JPG, PNG, WEBP)
                    </span>
                    <input type="file" id="avatarInput" accept="image/png,image/jpeg,image/webp" required />
                </label>
                <button type="submit" class="btn-secondary" data-my="ပုံတင်မည်" data-en="Upload Avatar">
                    ပုံတင်မည်
                </button>
            </form>
        </section>

        <section class="pf-card">
            <h2 data-my="အကောင့်အချက်အလက်များ" data-en="Account Information">အကောင့်အချက်အလက်များ</h2>
            <form id="profileForm" class="pf-form">
                <div class="pf-row">
                    <label class="pf-field">
                        <span data-my="အမည်အပြည့်အစုံ" data-en="Full Name">အမည်အပြည့်အစုံ</span>
                        <input type="text" id="pfFullName" value="{{ $profile['full_name'] ?? '' }}" maxlength="120" required />
                    </label>
                    <label class="pf-field">
                        <span data-my="Email လိပ်စာ" data-en="Email Address">Email လိပ်စာ</span>
                        <input type="email" id="pfEmail" value="{{ $profile['email'] ?? '' }}" maxlength="190" required />
                    </label>
                </div>
                <div class="pf-row">
                    <label class="pf-field">
                        <span data-my="ဖုန်းနံပါတ်" data-en="Phone Number">ဖုန်းနံပါတ်</span>
                        <input type="text" id="pfPhone" value="{{ $profile['phone'] ?? '' }}" maxlength="30" placeholder="09xxxxxxxxx" />
                    </label>
                    <label class="pf-field">
                        <span data-my="စကားဝှက်အသစ် (ပြောင်းလိုမှထည့်ပါ)" data-en="New Password (optional)">
                            စကားဝှက်အသစ် (ပြောင်းလိုမှထည့်ပါ)
                        </span>
                        <div class="password-wrap">
                            <input type="password" id="pfNewPassword" class="form-input password-input" minlength="6" maxlength="100" placeholder="Min 6 characters" />
                            <button
                                type="button"
                                class="password-toggle-btn"
                                data-my-title="စကားဝှက်ပြရန်"
                                data-en-title="Show password"
                                title="စကားဝှက်ပြရန်"
                            >👁</button>
                        </div>
                    </label>
                </div>
                <label class="pf-field">
                    <span data-my="ကိုယ်ရေးအကျဉ်း" data-en="Bio">ကိုယ်ရေးအကျဉ်း</span>
                    <textarea id="pfBio" rows="3" maxlength="500">{{ $profile['bio'] ?? '' }}</textarea>
                </label>
                <div class="pf-actions">
                    <button type="submit" class="btn-primary" data-my="ပရိုဖိုင် သိမ်းဆည်းမည်" data-en="Save Changes">
                        ပရိုဖိုင် သိမ်းဆည်းမည်
                    </button>
                </div>
            </form>
        </section>
    </div>
</section>
@endsection
