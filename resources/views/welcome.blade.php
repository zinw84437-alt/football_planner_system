@extends('layouts.app')

@section('title', 'ပင်မစာမျက်နှာ · Football Planner')
@section('page-title', 'ပင်မစာမျက်နှာ')
@section('page-title-my', 'ပင်မစာမျက်နှာ')
@section('page-title-en', 'Overview')

@section('content')
    <div class="stat-grid">
        <article class="panel-card">
            <h2 data-my="ကြိုဆိုပါတယ်" data-en="Welcome">ကြိုဆိုပါတယ်</h2>
            @auth
                <p
                    data-my="ပွဲစဉ်၊ လေ့ကျင့်ရေးနှင့် ကစားသမားစာရင်းများကို စီမံခန့်ခွဲနိုင်ပါသည်။"
                    data-en="Manage fixtures, training sessions, and squad lists here."
                >
                    ပွဲစဉ်၊ လေ့ကျင့်ရေးနှင့် ကစားသမားစာရင်းများကို စီမံခန့်ခွဲနိုင်ပါသည်။
                </p>
            @else
                <p
                    data-my="တိုက်ရိုက်ပွဲစဉ်၊ ရလဒ်များ၊ အမှတ်ပေးဇယားနှင့် ပရိသတ်သတင်းများကို ကြည့်ရှုနိုင်ပါသည်။"
                    data-en="Explore live fixtures, results, standings, squads, and fan news."
                >
                    တိုက်ရိုက်ပွဲစဉ်၊ ရလဒ်များ၊ အမှတ်ပေးဇယားနှင့် ပရိသတ်သတင်းများကို ကြည့်ရှုနိုင်ပါသည်။
                </p>
            @endauth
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
        <article class="panel-card">
            <h2 data-my="ပရိသတ် စင်တာ" data-en="Public Fan Portal">
                ပရိသတ် စင်တာ
            </h2>
            <p
                data-my="တိုက်ရိုက်ပွဲစဉ်၊ ရလဒ်၊ အမှတ်ပေးဇယား၊ လူစာရင်းနှင့် ပြိုင်ပွဲများကို ကြည့်ရှုနိုင်ပါသည်။"
                data-en="Browse live fixtures, results, standings, squads, and tournaments."
            >
                တိုက်ရိုက်ပွဲစဉ်၊ ရလဒ်၊ အမှတ်ပေးဇယား၊ လူစာရင်းနှင့် ပြိုင်ပွဲများကို ကြည့်ရှုနိုင်ပါသည်။
            </p>
            <a
                href="{{ route('fans.index') }}"
                class="btn-primary"
                style="display:inline-block;margin-top:8px;text-decoration:none;"
                data-my="ပရိသတ် စင်တာသို့ သွားမည်"
                data-en="Open Fan Portal"
            >
                ပရိသတ် စင်တာသို့ သွားမည်
            </a>
        </article>
    </div>

    <div style="margin-top: 18px;">
        @include('fans.partials.announcements', [
            'fanNews' => $fanNews ?? [],
            'adminAnnouncements' => $adminAnnouncements ?? [],
        ])
    </div>
@endsection
