@extends('layouts.app')

@section('title', '403 · ဝင်ရောက်ခွင့်မရှိပါ')
@section('page-title', 'ဝင်ရောက်ခွင့်မရှိပါ')
@section('page-title-my', 'ဝင်ရောက်ခွင့်မရှိပါ')
@section('page-title-en', 'Access Denied')

@section('content')
    <div class="auth-wrap">
        <div class="panel-card auth-card">
            <h2 data-my="403 - ခွင့်ပြုချက်မရှိပါ" data-en="403 - Access Denied">
                403 - ခွင့်ပြုချက်မရှိပါ
            </h2>
            <p
                class="auth-subtitle"
                data-my="သင့်အခန်းကဏ္ဍဖြင့် ဤစာမျက်နှာကို အသုံးပြုခွင့်မရှိပါ။"
                data-en="You do not have permission to view this page with your role."
            >
                သင့်အခန်းကဏ္ဍဖြင့် ဤစာမျက်နှာကို အသုံးပြုခွင့်မရှိပါ။
            </p>
            <div class="auth-footer-link">
                <a
                    href="{{ route('home') }}"
                    class="btn-primary"
                    data-my="ပင်မစာမျက်နှာသို့ ပြန်သွားရန်"
                    data-en="Back to Overview"
                >
                    ပင်မစာမျက်နှာသို့ ပြန်သွားရန်
                </a>
            </div>
        </div>
    </div>
@endsection
