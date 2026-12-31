(function () {
  const root = document.getElementById('playerDashboardApp');
  if (!root) {
    return;
  }

  const baseUrl = (root.dataset.baseUrl || '').replace(/\/+$/, '');
  const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute('content') || '';

  const alertBox = document.getElementById('playerAlert');
  const successBox = document.getElementById('playerSuccess');
  const profileForm = document.getElementById('playerProfileForm');
  const captainTeamForm = document.getElementById('captainTeamForm');
  const fixturesBody = document.getElementById('plFixturesBody');
  const trainingList = document.getElementById('plTrainingList');
  const noticesList = document.getElementById('plNoticesList');
  const standingsBody = document.getElementById('plStandingsBody');

  let dashboardCache = null;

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

  function translateLineup(role) {
    if (role === 'starter') {
      return t('Starter', 'ပွဲထွက်');
    }
    if (role === 'substitute' || role === 'sub') {
      return t('Substitute', 'အရန်');
    }
    return t('Reserve', 'အပို');
  }

  function translateAvailability(avail) {
    if (avail === 'injured') {
      return t('Injured', 'ဒဏ်ရာရ');
    }
    if (avail === 'unavailable') {
      return t('Unavailable', 'မကစားနိုင်ပါ');
    }
    return t('Available', 'ကစားနိုင်သည်');
  }

  function translateStatus(status) {
    if (status === 'completed') {
      return t('Completed', 'ပြီးစီးပြီး');
    }
    if (status === 'cancelled') {
      return t('Cancelled', 'ဖျက်သိမ်းပြီး');
    }
    return t('Scheduled', 'စီစဉ်ထားပြီး');
  }

  function syncStaticLabels() {
    const noteEl = document.getElementById('plAvailNote');
    if (noteEl) {
      noteEl.placeholder = getLang() === 'en'
        ? (noteEl.dataset.placeholderEn || noteEl.placeholder)
        : (noteEl.dataset.placeholderMy || noteEl.placeholder);
    }
  }

  function showAlert(msg) {
    alertBox.textContent = msg || '';
    alertBox.hidden = !msg;
    if (msg) {
      successBox.hidden = true;
    }
  }

  function showSuccess(msg) {
    successBox.textContent = msg || '';
    successBox.hidden = !msg;
    if (msg) {
      alertBox.hidden = true;
    }
  }

  document.querySelectorAll('.pl-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
      document.querySelectorAll('.pl-tab').forEach(function (item) {
        item.classList.remove('is-active');
      });
      document.querySelectorAll('.pl-panel').forEach(function (panel) {
        panel.hidden = true;
      });
      tab.classList.add('is-active');
      const target = document.getElementById('plTab-' + tab.dataset.tab);
      if (target) {
        target.hidden = false;
      }
    });
  });

  function renderProfile(p, notif) {
    document.getElementById('plTeamName').textContent = p.team_name || 'Team #1';
    document.getElementById('plLineupRole').textContent =
      translateLineup(p.lineup_role || 'reserve');
    document.getElementById('plApps').textContent = p.appearances ?? 0;
    document.getElementById('plGoals').textContent = p.goals ?? 0;
    document.getElementById('plAvailLabel').textContent =
      translateAvailability(p.availability || 'available');

    document.getElementById('plNotifTotal').textContent = notif.total_unread ?? 0;
    document.getElementById('plNotifMatch').textContent = notif.match_unread ?? 0;
    document.getElementById('plNotifTraining').textContent = notif.training_unread ?? 0;
    document.getElementById('plNotifNotice').textContent = notif.notice_unread ?? 0;
  }

  function renderFixtures(rows) {
    if (!rows.length) {
      fixturesBody.innerHTML =
        '<tr><td colspan="4">'
        + escapeHtml(t('No team fixtures scheduled yet.', 'ပွဲစဉ်များ မရှိသေးပါ။'))
        + '</td></tr>';
      return;
    }
    fixturesBody.innerHTML = rows.map(function (f) {
      const score = f.home_score !== null && f.away_score !== null
        ? f.home_score + ' - ' + f.away_score
        : '-';
      return '<tr>'
        + '<td>' + escapeHtml(f.kickoff) + '</td>'
        + '<td><strong>' + escapeHtml(f.home_team) + '</strong> vs <strong>'
        + escapeHtml(f.away_team) + '</strong></td>'
        + '<td class="pl-num-col">' + escapeHtml(score) + '</td>'
        + '<td class="pl-num-col">' + escapeHtml(translateStatus(f.status)) + '</td></tr>';
    }).join('');
  }

  function renderTraining(rows) {
    if (!rows.length) {
      trainingList.innerHTML = '<p class="pl-meta">'
        + escapeHtml(t('No training plans assigned yet.', 'လေ့ကျင့်ရေး အစီအစဉ် မရှိသေးပါ။'))
        + '</p>';
      return;
    }
    trainingList.innerHTML = rows.map(function (item) {
      const readBtn = !item.is_read
        ? '<button type="button" class="btn-sm" data-tr-read="' + item.id + '">'
          + escapeHtml(t('Mark Read', 'ဖတ်ပြီး')) + '</button>'
        : '';
      return '<article class="pl-item">'
        + '<div class="pl-item-head"><strong>' + escapeHtml(item.title) + '</strong>'
        + '<span class="pl-meta">' + escapeHtml(translateStatus(item.status)) + '</span></div>'
        + '<p class="pl-meta">🕒 ' + escapeHtml(item.starts_at)
        + ' • 📍 ' + escapeHtml(item.location || 'Main Pitch') + '</p>'
        + '<p class="pl-meta">' + escapeHtml(item.notes || '') + '</p>'
        + (readBtn ? '<div>' + readBtn + '</div>' : '')
        + '</article>';
    }).join('');
  }

  function renderNotices(rows) {
    if (!rows.length) {
      noticesList.innerHTML = '<p class="pl-meta">'
        + escapeHtml(t('No coach notices yet.', 'နည်းပြ ကြေညာချက် မရှိသေးပါ။'))
        + '</p>';
      return;
    }
    noticesList.innerHTML = rows.map(function (n) {
      const ackBtn = n.user_acknowledged
        ? '<span class="pl-meta">✓ ' + escapeHtml(t('Acknowledged', 'သိရှိပြီး'))
          + ' (' + n.ack_count + ')</span>'
        : '<button type="button" class="btn-sm" data-ack="' + n.id
          + '">' + escapeHtml(t('Acknowledge', 'သိရှိပါပြီ'))
          + ' (' + n.ack_count + ')</button>';

      const repliesHtml = (n.replies || []).map(function (r) {
        return '<div class="pl-reply-line"><strong>'
          + escapeHtml(r.user_name) + ':</strong> '
          + escapeHtml(r.reply_text) + '</div>';
      }).join('');

      return '<article class="pl-item">'
        + '<div class="pl-item-head"><strong>' + escapeHtml(n.title) + '</strong>'
        + '<span class="pl-meta">' + escapeHtml(n.author_name) + '</span></div>'
        + '<p>' + escapeHtml(n.body) + '</p>'
        + '<div>' + ackBtn + '</div>'
        + '<div class="pl-notice-replies">'
        + repliesHtml
        + '<form class="pl-reply-form" data-pl-reply="' + n.id + '">'
        + '<input type="text" maxlength="500" placeholder="'
        + escapeHtml(t('Reply to coach...', 'နည်းပြထံ ပြန်စာရေးရန်...')) + '" required />'
        + '<button type="submit" class="btn-sm">'
        + escapeHtml(t('Reply', 'ပြန်စာပို့')) + '</button>'
        + '</form>'
        + '</div>'
        + '</article>';
    }).join('');
  }

  function renderStandings(rows) {
    if (!rows.length) {
      standingsBody.innerHTML =
        '<tr><td colspan="8">'
        + escapeHtml(t('No completed matches for standings yet.', 'ပြီးစီးပြီးသား ပွဲစဉ် မရှိသေးပါ။'))
        + '</td></tr>';
      return;
    }
    standingsBody.innerHTML = rows.map(function (r, idx) {
      return '<tr>'
        + '<td class="pl-num-col">' + (idx + 1) + '</td>'
        + '<td><strong>' + escapeHtml(r.team_name) + '</strong></td>'
        + '<td class="pl-num-col">' + r.played + '</td>'
        + '<td class="pl-num-col">' + r.won + '</td>'
        + '<td class="pl-num-col">' + r.drawn + '</td>'
        + '<td class="pl-num-col">' + r.lost + '</td>'
        + '<td class="pl-num-col">' + r.gd + '</td>'
        + '<td class="pl-num-col"><strong>' + r.points + '</strong></td></tr>';
    }).join('');
  }

  function renderAll(d) {
    if (!d) {
      return;
    }
    renderProfile(d.profile || {}, d.notifications || {});
    renderFixtures(d.fixtures || []);
    renderTraining(d.training || []);
    renderNotices(d.notices || []);
    renderStandings(d.standings || []);
  }

  async function loadDashboard() {
    showAlert('');
    try {
      const res = await fetch(apiUrl('/api/player/dashboard'), {
        headers: { Accept: 'application/json' },
      });
      const payload = await res.json();
      if (!res.ok) {
        throw new Error(payload.message || t('Failed to load player dashboard.', 'အချက်အလက် ဖတ်မရပါ။'));
      }
      dashboardCache = payload.data;
      renderAll(dashboardCache);
    } catch (err) {
      showAlert(err.message);
    }
  }

  profileForm?.addEventListener('submit', async function (e) {
    e.preventDefault();
    showAlert('');
    const res = await fetch(apiUrl('/api/player/profile'), {
      method: 'PUT',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify({
        full_name: document.getElementById('plFullName').value.trim(),
        phone: document.getElementById('plPhone').value.trim(),
        availability: document.getElementById('plAvailability').value,
        availability_note: document.getElementById('plAvailNote').value.trim(),
        bio: document.getElementById('plBio').value.trim(),
      }),
    });
    const data = await res.json();
    if (!res.ok) {
      showAlert(data.message || t('Could not update profile.', 'သိမ်းဆည်း၍ မရပါ။'));
      return;
    }
    showSuccess(t('Profile & availability updated.', 'ကိုယ်ရေးအချက်အလက်နှင့် ကြံ့ခိုင်မှု သိမ်းဆည်းပြီးပါပြီ။'));
    await loadDashboard();
  });

  captainTeamForm?.addEventListener('submit', async function (e) {
    e.preventDefault();
    showAlert('');
    const res = await fetch(apiUrl('/api/player/team-profile'), {
      method: 'PUT',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify({
        team_name: document.getElementById('cpTeamName').value.trim(),
        coach_name: document.getElementById('cpCoachName').value.trim(),
        home_venue: document.getElementById('cpHomeVenue').value.trim(),
        description: document.getElementById('cpDescription').value.trim(),
      }),
    });
    const data = await res.json();
    if (!res.ok) {
      showAlert(data.message || t('Could not update team profile.', 'အသင်းအချက်အလက် သိမ်းဆည်း၍ မရပါ။'));
      return;
    }
    showSuccess(t('Team profile updated by Captain.', 'အသင်းအချက်အလက်ကို Captain မှ သိမ်းဆည်းပြီးပါပြီ။'));
    await loadDashboard();
  });

  trainingList?.addEventListener('click', async function (e) {
    const readId = e.target.getAttribute('data-tr-read');
    if (!readId) {
      return;
    }
    await fetch(apiUrl('/api/training/' + readId + '/read'), {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
    });
    await loadDashboard();
  });

  noticesList?.addEventListener('click', async function (e) {
    const ackId = e.target.getAttribute('data-ack');
    if (!ackId) {
      return;
    }
    const res = await fetch(apiUrl('/api/player/notices/' + ackId + '/acknowledge'), {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
    });
    if (res.ok) {
      await loadDashboard();
    }
  });

  noticesList?.addEventListener('submit', async function (e) {
    const replyForm = e.target.closest('[data-pl-reply]');
    if (!replyForm) {
      return;
    }
    e.preventDefault();
    const noticeId = replyForm.getAttribute('data-pl-reply');
    const input = replyForm.querySelector('input');
    const text = input?.value.trim();
    if (!text) {
      return;
    }
    const res = await fetch(apiUrl('/api/player/notices/' + noticeId + '/reply'), {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify({ reply_text: text }),
    });
    if (res.ok) {
      await loadDashboard();
    }
  });

  window.addEventListener('fp:languagechange', function () {
    syncStaticLabels();
    renderAll(dashboardCache);
  });

  syncStaticLabels();
  loadDashboard();
})();
