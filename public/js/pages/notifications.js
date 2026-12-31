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
  const soonBanner = document.getElementById('upcomingMatchAlertBanner');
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
  let bannerTimer = null;
  let bannerHideTimer = null;

  function getLang() {
    if ((document.documentElement.lang || '').toLowerCase() === 'en') {
      return 'en';
    }
    return localStorage.getItem('football-planner-language') === 'en'
      ? 'en'
      : 'my';
  }

  function t(en, my) {
    return getLang() === 'en' ? en : my;
  }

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
    const items = feedState.items || [];
    const total = Number(b.total_unread || 0);
    bellBadge.textContent = total > 99 ? '99+' : String(total);
    bellBadge.hidden = total <= 0;

    const matchCount = items.filter(function (i) {
      return i.category === 'match_soon' || i.category === 'match_schedule';
    }).length;
    const trainingCount = items.filter(function (i) {
      return i.category === 'training';
    }).length;
    const noticeCount = items.filter(function (i) {
      return i.category === 'notice';
    }).length;
    const reportCount = items.filter(function (i) {
      return i.category === 'report';
    }).length;

    const matchEl = document.getElementById('notifBadgeMatch');
    const trEl = document.getElementById('notifBadgeTraining');
    const noticeEl = document.getElementById('notifBadgeNotice');
    const reportEl = document.getElementById('notifBadgeReport');
    if (matchEl) {
      matchEl.textContent = '(' + matchCount + ')';
    }
    if (trEl) {
      trEl.textContent = '(' + trainingCount + ')';
    }
    if (noticeEl) {
      noticeEl.textContent = '(' + noticeCount + ')';
    }
    if (reportEl) {
      reportEl.textContent = '(' + reportCount + ')';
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
        '<div class="notif-empty">'
        + escapeHtml(t('No notifications right now.', 'အသိပေးချက် မရှိသေးပါ။'))
        + '</div>';
      return;
    }

    listBox.innerHTML = items.map(function (item) {
      const cls = item.is_read ? 'notif-item' : 'notif-item is-unread';
      const titlePrefix = item.category === 'match_soon'
        ? t('Starting Soon: ', 'စတင်ခါနီးပွဲစဉ်: ')
        : '';
      const readBtn = !item.is_read
        ? '<button type="button" class="notif-read-btn" '
          + 'data-cat="' + escapeHtml(item.category) + '" '
          + 'data-type="' + escapeHtml(item.target_type) + '" '
          + 'data-id="' + escapeHtml(item.target_id) + '">'
          + escapeHtml(t('Mark Read', 'ဖတ်ပြီး')) + '</button>'
        : '<span class="notif-item-meta">' + escapeHtml(t('Read ✓', 'ဖတ်ပြီး ✓')) + '</span>';

      return '<div class="' + cls + '">'
        + '<div class="notif-item-top">'
        + '<span class="notif-item-title">' + escapeHtml(titlePrefix + item.title) + '</span>'
        + '</div>'
        + '<div class="notif-item-sub">' + escapeHtml(item.subtitle) + '</div>'
        + '<div class="notif-item-meta">' + escapeHtml(item.meta) + '</div>'
        + '<div class="notif-item-actions">'
        + '<a href="' + escapeHtml(apiUrl(item.url || '/')) + '" class="notif-link">'
        + escapeHtml(t('Open →', 'ဖွင့်ရန် →')) + '</a>'
        + readBtn
        + '</div>'
        + '</div>';
    }).join('');
  }

  function clearBannerTimers() {
    if (bannerTimer) {
      clearTimeout(bannerTimer);
      bannerTimer = null;
    }
    if (bannerHideTimer) {
      clearTimeout(bannerHideTimer);
      bannerHideTimer = null;
    }
  }

  function renderUpcomingBanner() {
    if (!soonBanner) {
      return;
    }
    clearBannerTimers();
    const soon = (feedState.items || []).find(function (item) {
      return item.category === 'match_soon' && !item.is_read;
    });
    if (!soon) {
      soonBanner.classList.remove('is-fading');
      soonBanner.hidden = true;
      soonBanner.innerHTML = '';
      return;
    }

    soonBanner.classList.remove('is-fading');
    soonBanner.innerHTML =
      '<div class="notif-soon-text">'
      + '<strong>⏰ ' + escapeHtml(t('Upcoming Match Alert: ', 'လာမည့်ပွဲစဉ် သတိပေးချက်: '))
      + escapeHtml(soon.title) + '</strong>'
      + '<span>' + escapeHtml(soon.subtitle) + ' · ' + escapeHtml(soon.meta) + '</span>'
      + '</div>'
      + '<div class="notif-soon-actions">'
      + '<a href="' + escapeHtml(apiUrl(soon.url || '/fixtures')) + '" class="notif-link">'
      + escapeHtml(t('View Match →', 'ပွဲစဉ်ကြည့်ရန် →')) + '</a>'
      + '<button type="button" class="notif-dismiss-btn" '
      + 'data-dismiss-type="' + escapeHtml(soon.target_type) + '" '
      + 'data-dismiss-id="' + escapeHtml(soon.target_id) + '">'
      + escapeHtml(t('Dismiss', 'ပိတ်မည်')) + '</button>'
      + '</div>';
    soonBanner.hidden = false;

    bannerTimer = setTimeout(function () {
      soonBanner.classList.add('is-fading');
      bannerHideTimer = setTimeout(function () {
        soonBanner.hidden = true;
      }, 450);
    }, 60000);
  }

  async function markSingleRead(cat, type, id) {
    const res = await fetch(apiUrl('/api/notifications/read'), {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify({
        category: cat,
        target_type: type,
        target_id: Number(id),
      }),
    });
    if (res.ok) {
      const payload = await res.json();
      feedState = payload.data || feedState;
      updateBadges();
      renderItems();
      renderUpcomingBanner();
    }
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
      renderUpcomingBanner();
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
    await markSingleRead(btn.dataset.cat, btn.dataset.type, btn.dataset.id);
  });

  soonBanner?.addEventListener('click', async function (e) {
    const btn = e.target.closest('.notif-dismiss-btn');
    if (!btn) {
      return;
    }
    clearBannerTimers();
    soonBanner.hidden = true;
    await markSingleRead('match_soon', btn.dataset.dismissType, btn.dataset.dismissId);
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
      renderUpcomingBanner();
    }
  });

  window.addEventListener('planner:notifications-refresh', loadNotifications);
  window.addEventListener('fp:languagechange', function () {
    renderItems();
    renderUpcomingBanner();
  });
  if (typeof MutationObserver !== 'undefined') {
    new MutationObserver(function () {
      renderItems();
      renderUpcomingBanner();
    }).observe(document.documentElement, {
      attributes: true,
      attributeFilter: ['lang'],
    });
  }

  loadNotifications();
})();
