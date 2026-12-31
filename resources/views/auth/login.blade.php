@extends('layouts.app')

@section('title', 'အကောင့်ဝင်ရန် · Football Planner')
@section('page-title', 'အကောင့်ဝင်ရန်')
@section('page-title-my', 'အကောင့်ဝင်ရန်')
@section('page-title-en', 'Sign in')
@section('auth-minimal', '1')

@section('content')
    <div class="auth-wrap">
        <div class="panel-card auth-card">
            <h2 data-my="အကောင့်ဝင်ရန်" data-en="Sign in to your club">
                အကောင့်ဝင်ရန်
            </h2>
            <p
                class="auth-subtitle"
                data-my="Admin၊ Coach သို့မဟုတ် Player အကောင့်ဖြင့် ဝင်ရောက်ပါ။"
                data-en="Sign in with your Admin, Coach, or Player account."
            >
                Admin၊ Coach သို့မဟုတ် Player အကောင့်ဖြင့် ဝင်ရောက်ပါ။
            </p>

            @if ($errors->any())
                @php
                    $errMsg = $errors->first();
                    $isCredErr = str_contains($errMsg, 'မှားယွင်း');
                @endphp
                <div
                    class="auth-error-box"
                    @if ($isCredErr)
                        data-my="အသုံးပြုသူအမည် သို့မဟုတ် စကားဝှက် မှားယွင်းနေပါသည်။"
                        data-en="Username or password is incorrect."
                    @endif
                >
                    {{ $errMsg }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="auth-form">
                @csrf

                <div class="form-group">
                    <label
                        for="username"
                        data-my="အသုံးပြုသူအမည် (Username)"
                        data-en="Username"
                    >
                        အသုံးပြုသူအမည် (Username)
                    </label>
                    <input
                        id="username"
                        type="text"
                        name="username"
                        class="form-input"
                        value="{{ old('username') }}"
                        autocomplete="username"
                        placeholder="e.g. Admin User"
                        required
                        autofocus
                    />
                </div>

                <div class="form-group">
                    <label
                        for="password"
                        data-my="စကားဝှက်"
                        data-en="Password"
                    >
                        စကားဝှက်
                    </label>
                    <div class="password-wrap">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="form-input password-input"
                            required
                        />
                        <button
                            type="button"
                            class="password-toggle-btn"
                            data-my-title="စကားဝှက်ပြရန်"
                            data-en-title="Show password"
                            title="စကားဝှက်ပြရန်"
                        >
                            👁
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    class="btn-primary"
                    data-my="ဝင်ရောက်ရန်"
                    data-en="Sign in"
                >
                    ဝင်ရောက်ရန်
                </button>
            </form>

            <div class="auth-footer-link">
                <a
                    href="{{ route('home') }}"
                    data-my="← Fan (Guest) အဖြစ် ပြန်ကြည့်ရန်"
                    data-en="← Continue as Fan (Guest)"
                >
                    ← Fan (Guest) အဖြစ် ပြန်ကြည့်ရန်
                </a>
            </div>
        </div>
    </div>
@endsection
