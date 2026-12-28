(function () {
    const wrap = document.getElementById('notifBellWrap');
    if (!wrap) {
        return;
    }

    const baseUrl = (wrap.dataset.baseUrl || '').replace(/\/+$/, '');
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content') || '';

    const bellBtn = document.getElementById('notifBellBtn');
    const bellBadge = document.getElementById('notifBellBadge');
    const popover = document.getElementById('notifPopover');
    const listBox = document.getElementById('notifList');
    const markAllBtn = document.getElementById('notifMarkAllBtn');
    const catBtns = Array.from(wrap.querySelectorAll('.notif-cat-btn'));

    let feedState = {
        items: [],
        badges: {
            total_unread: 0,
            match_unread: 0,
            training_unread: 0,
            notice_unread: 0,
            report_unread: 0,
        },
    };
    let activeFilter = 'all';

    function apiUrl(path) {
        const normalized = path.startsWith('/') ? path : '/' + path;
        return baseUrl + normalized;
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function updateBadges() {
        const b = feedState.badges || {};
        const total = Number(b.total_unread || 0);
        bellBadge.textContent = total > 99 ? '99+' : String(total);
        bellBadge.hidden = total <= 0;

        const matchEl = document.getElementById('notifBadgeMatch');
        const trEl = document.getElementById('notifBadgeTraining');
        const noticeEl = document.getElementById('notifBadgeNotice');
        const reportEl = document.getElementById('notifBadgeReport');
        if (matchEl) {
            matchEl.textContent = '(' + (b.match_unread || 0) + ')';
        }
        if (trEl) {
            trEl.textContent = '(' + (b.training_unread || 0) + ')';
        }
        if (noticeEl) {
            noticeEl.textContent = '(' + (b.notice_unread || 0) + ')';
        }
        if (reportEl) {
            reportEl.textContent = '(' + (b.report_unread || 0) + ')';
        }
    }

    function matchesFilter(item) {
        if (activeFilter === 'all') {
            return true;
        }
        if (activeFilter === 'match') {
            return item.category === 'match_soon'
                || item.category === 'match_schedule';
        }
        return item.category === activeFilter;
    }

    function renderItems() {
        const items = (feedState.items || []).filter(matchesFilter);
        if (!items.length) {
            listBox.innerHTML =
                '<div class="notif-empty">No notifications right now.</div>';
            return;
        }

        listBox.innerHTML = items.map(function (item) {
            const cls = item.is_read ? 'notif-item' : 'notif-item is-unread';
            const readBtn = !item.is_read
                ? '<button type="button" class="notif-read-btn" '
                    + 'data-cat="' + escapeHtml(item.category) + '" '
                    + 'data-type="' + escapeHtml(item.target_type) + '" '
                    + 'data-id="' + escapeHtml(item.target_id) + '">'
                    + 'Mark Read</button>'
                : '<span class="notif-item-meta">Read ✓</span>';

            return '<div class="' + cls + '">'
                + '<div class="notif-item-top">'
                + '<span class="notif-item-title">' + escapeHtml(item.title) + '</span>'
                + '</div>'
                + '<div class="notif-item-sub">' + escapeHtml(item.subtitle) + '</div>'
                + '<div class="notif-item-meta">' + escapeHtml(item.meta) + '</div>'
                + '<div class="notif-item-actions">'
                + '<a href="' + escapeHtml(apiUrl(item.url || '/')) + '" class="notif-link">Open →</a>'
                + readBtn
                + '</div>'
                + '</div>';
        }).join('');
    }

    async function loadNotifications() {
        try {
            const res = await fetch(apiUrl('/api/notifications'), {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) {
                return;
            }
            const payload = await res.json();
            feedState = payload.data || feedState;
            updateBadges();
            renderItems();
        } catch (err) {
            // Keep bell silent on transient network error.
        }
    }

    bellBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        const willOpen = popover.hidden;
        document.querySelectorAll('.ui-lang-menu, .profile-dropdown')
            .forEach(function (menu) {
                menu.hidden = true;
            });
        popover.hidden = !willOpen;
        if (willOpen) {
            window.addEventListener('planner:notifications-refresh', loadNotifications);

    loadNotifications();
        }
    });

    popover.addEventListener('click', function (e) {
        e.stopPropagation();
    });

    document.addEventListener('click', function () {
        popover.hidden = true;
    });

    catBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            catBtns.forEach(function (b) {
                b.classList.remove('is-active');
            });
            btn.classList.add('is-active');
            activeFilter = btn.dataset.filter || 'all';
            renderItems();
        });
    });

    listBox.addEventListener('click', async function (e) {
        const btn = e.target.closest('.notif-read-btn');
        if (!btn) {
            return;
        }
        const res = await fetch(apiUrl('/api/notifications/read'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                category: btn.dataset.cat,
                target_type: btn.dataset.type,
                target_id: Number(btn.dataset.id),
            }),
        });
        if (res.ok) {
            const payload = await res.json();
            feedState = payload.data || feedState;
            updateBadges();
            renderItems();
        }
    });

    markAllBtn?.addEventListener('click', async function () {
        const res = await fetch(apiUrl('/api/notifications/read-all'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });
        if (res.ok) {
            const payload = await res.json();
            feedState = payload.data || feedState;
            updateBadges();
            renderItems();
        }
    });

    window.addEventListener('planner:notifications-refresh', loadNotifications);

    loadNotifications();
})();
