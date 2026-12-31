@php
    $isAdmin = empty($publicOnly) && (auth()->user()?->role ?? 'guest') === 'admin';
    $fanNewsList = $fanNews ?? ($overview['fanNews'] ?? []);
    $adminList = $adminAnnouncements ?? ($overview['adminAnnouncements'] ?? []);
@endphp

@if (empty($skipAssets))
    @push('styles')
        <link
            rel="stylesheet"
            href="{{ asset('css/pages/fans.css') }}?v={{ file_exists(public_path('css/pages/fans.css')) ? filemtime(public_path('css/pages/fans.css')) : '1' }}"
        />
    @endpush

    @push('scripts')
        <script
            defer
            src="{{ asset('js/pages/fans.js') }}?v={{ file_exists(public_path('js/pages/fans.js')) ? filemtime(public_path('js/pages/fans.js')) : '1' }}"
        ></script>
    @endpush
@endif

<div
    id="fanAnnouncementsRoot"
    class="fan-news-grid"
    data-base-url="{{ url('/') }}"
    data-is-admin="{{ $isAdmin ? '1' : '0' }}"
>
    @if ($isAdmin)
        <section id="announcementAdmin" class="panel-card fan-admin-card">
            <header class="fan-section-head">
                <div>
                    <h2
                        data-my="ပရိသတ် ကြေညာချက် စီမံခန့်ခွဲမှု (Admin)"
                        data-en="Fan Announcement Admin"
                    >
                        ပရိသတ် ကြေညာချက် စီမံခန့်ခွဲမှု (Admin)
                    </h2>
                    <p
                        class="fan-muted"
                        data-my="ပရိသတ်များမြင်ရမည့် အများပြည်သူဆိုင်ရာ ကြေညာချက်များ ထုတ်ပြန်ရန် (အတွင်းရေး Notice များနှင့် သီးခြားဖြစ်သည်)။"
                        data-en="Publish public announcements visible on the Fan Portal (separate from internal team notices)."
                    >
                        ပရိသတ်များမြင်ရမည့် အများပြည်သူဆိုင်ရာ ကြေညာချက်များ ထုတ်ပြန်ရန် (အတွင်းရေး Notice များနှင့် သီးခြားဖြစ်သည်)။
                    </p>
                </div>
                <span class="fan-pill fan-pill-admin" data-my="အများပြည်သူ" data-en="Public">Public</span>
            </header>

            <div id="fanAdminStatus" class="fan-status" hidden></div>

            <form id="fanAnnouncementForm" class="fan-admin-form">
                <input type="hidden" id="fanAnnEditId" value="" />
                <div class="fan-form-row">
                    <label
                        for="fanAnnTitle"
                        data-my="ခေါင်းစဉ်"
                        data-en="Announcement Title"
                    >
                        ခေါင်းစဉ်
                    </label>
                    <input
                        id="fanAnnTitle"
                        type="text"
                        maxlength="180"
                        class="form-input"
                        data-my-placeholder="ဥပမာ - ပွဲကြည့်စင် ဝင်ခွင့်နှင့် ပွဲချိန်အသိပေးချက်"
                        data-en-placeholder="e.g. Matchday Ticket & Stadium Gate Info"
                        placeholder="ဥပမာ - ပွဲကြည့်စင် ဝင်ခွင့်နှင့် ပွဲချိန်အသိပေးချက်"
                        required
                    />
                </div>
                <div class="fan-form-row">
                    <label
                        for="fanAnnBody"
                        data-my="အကြောင်းအရာ"
                        data-en="Announcement Message"
                    >
                        အကြောင်းအရာ
                    </label>
                    <textarea
                        id="fanAnnBody"
                        rows="3"
                        class="form-input"
                        data-my-placeholder="ပရိသတ်များထံ အသိပေးလိုသည့် သတင်းအချက်အလက်ကို ရေးသားပါ..."
                        data-en-placeholder="Write public news or fan announcement..."
                        placeholder="ပရိသတ်များထံ အသိပေးလိုသည့် သတင်းအချက်အလက်ကို ရေးသားပါ..."
                        required
                    ></textarea>
                </div>
                <div class="fan-form-actions">
                    <label class="fan-checkbox-label">
                        <input
                            id="fanAnnPublished"
                            type="checkbox"
                            checked
                        />
                        <span
                            data-my="ချက်ချင်း ထုတ်ပြန်မည် (Published)"
                            data-en="Publish immediately"
                        >
                            ချက်ချင်း ထုတ်ပြန်မည် (Published)
                        </span>
                    </label>
                    <div class="fan-btn-group">
                        <button
                            type="button"
                            id="fanAnnCancelBtn"
                            class="fan-btn-secondary"
                            hidden
                            data-my="မလုပ်တော့ပါ"
                            data-en="Cancel"
                        >
                            မလုပ်တော့ပါ
                        </button>
                        <button
                            type="submit"
                            id="fanAnnSubmitBtn"
                            class="btn-primary"
                            data-my="ပရိသတ် ကြေညာချက် တင်မည်"
                            data-en="Save Fan Announcement"
                        >
                            ပရိသတ် ကြေညာချက် တင်မည်
                        </button>
                    </div>
                </div>
            </form>

            <div id="fanAdminList" class="fan-admin-list">
                @forelse ($adminList as $item)
                    <article
                        class="fan-admin-item"
                        data-id="{{ $item['id'] }}"
                        data-title="{{ $item['title'] }}"
                        data-body="{{ $item['body'] }}"
                        data-published="{{ $item['is_published'] ? '1' : '0' }}"
                    >
                        <div class="fan-admin-item-head">
                            <strong>{{ $item['title'] }}</strong>
                            <span class="fan-pill {{ $item['is_published'] ? 'fan-pill-live' : 'fan-pill-draft' }}">
                                {{ $item['is_published'] ? 'Published' : 'Draft' }}
                            </span>
                        </div>
                        <p class="fan-admin-item-body">{{ $item['body'] }}</p>
                        <div class="fan-admin-item-foot">
                            <span class="fan-muted">
                                {{ $item['author_name'] }} · {{ $item['created_at'] }}
                            </span>
                            <div class="fan-btn-group">
                                <button
                                    type="button"
                                    class="fan-btn-sm"
                                    data-fan-edit="{{ $item['id'] }}"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    class="fan-btn-sm"
                                    data-fan-toggle="{{ $item['id'] }}"
                                >
                                    {{ $item['is_published'] ? 'Unpublish' : 'Publish' }}
                                </button>
                                <button
                                    type="button"
                                    class="fan-btn-sm fan-btn-danger"
                                    data-fan-delete="{{ $item['id'] }}"
                                >
                                    Delete
                                </button>
                            </div>
                        </div>
                    </article>
                @empty
                    <p
                        class="fan-empty"
                        data-my="ပရိသတ် ကြေညာချက် မရှိသေးပါ။"
                        data-en="No fan announcements created yet."
                    >
                        ပရိသတ် ကြေညာချက် မရှိသေးပါ။
                    </p>
                @endforelse
            </div>
        </section>
    @endif

    <section id="fanNews" class="panel-card fan-news-card">
        <header class="fan-section-head">
            <div>
                <h2
                    data-my="ပရိသတ် သတင်းနှင့် ကြေညာချက်များ"
                    data-en="Fan News & Announcements"
                >
                    ပရိသတ် သတင်းနှင့် ကြေညာချက်များ
                </h2>
                <p
                    class="fan-muted"
                    data-my="အသင်းနှင့် ပွဲစဉ်ဆိုင်ရာ အများပြည်သူ ကြေညာချက်များ"
                    data-en="Official updates published for club supporters."
                >
                    အသင်းနှင့် ပွဲစဉ်ဆိုင်ရာ အများပြည်သူ ကြေညာချက်များ
                </p>
            </div>
            <span class="fan-pill" data-my="အများပြည်သူ · ပရိသတ်" data-en="Public · Fan">Public · Fan</span>
        </header>

        <div id="fanNewsFeed" class="fan-news-feed">
            @forelse ($fanNewsList as $news)
                <article class="fan-news-item">
                    <div class="fan-news-meta">
                        <span class="fan-pill fan-pill-live" data-my="ပရိသတ်သတင်း" data-en="Fan News">Fan News</span>
                        <span class="fan-muted">{{ $news['created_at'] }}</span>
                    </div>
                    <h3>{{ $news['title'] }}</h3>
                    <p>{{ $news['body'] }}</p>
                    <small class="fan-muted">
                        By {{ $news['author_name'] }}
                    </small>
                </article>
            @empty
                <p
                    class="fan-empty"
                    data-my="လက်ရှိ ထုတ်ပြန်ထားသော ပရိသတ်သတင်း မရှိသေးပါ။"
                    data-en="No published fan news yet."
                >
                    လက်ရှိ ထုတ်ပြန်ထားသော ပရိသတ်သတင်း မရှိသေးပါ။
                </p>
            @endforelse
        </div>
    </section>
</div>
