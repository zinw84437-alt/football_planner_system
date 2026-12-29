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
  const fixturesBody = document.getElementById('plFixturesBody');
  const trainingList = document.getElementById('plTrainingList');
  const noticesList = document.getElementById('plNoticesList');
  const standingsBody = document.getElementById('plStandingsBody');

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
      document.querySelectorAll('.pl-tab').forEach(function (t) {
        t.classList.remove('is-active');
      });
      document.querySelectorAll('.pl-panel').forEach(function (p) {
        p.hidden = true;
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
      (p.lineup_role || 'reserve').toUpperCase();
    document.getElementById('plApps').textContent = p.appearances ?? 0;
    document.getElementById('plGoals').textContent = p.goals ?? 0;
    document.getElementById('plAvailLabel').textContent =
      (p.availability || 'available').toUpperCase();

    document.getElementById('plNotifTotal').textContent = notif.total_unread ?? 0;
    document.getElementById('plNotifMatch').textContent = notif.match_unread ?? 0;
    document.getElementById('plNotifTraining').textContent = notif.training_unread ?? 0;
    document.getElementById('plNotifNotice').textContent = notif.notice_unread ?? 0;
  }

  function renderFixtures(rows) {
    if (!rows.length) {
      fixturesBody.innerHTML =
        '<tr><td colspan="4">No team fixtures scheduled yet.</td></tr>';
      return;
    }
    fixturesBody.innerHTML = rows.map(function (f) {
      const score = f.home_score !== null && f.away_score !== null
        ? f.home_score + ' - ' + f.away_score
        : 'vs';
      return '<tr>'
        + '<td>' + escapeHtml(f.kickoff) + '</td>'
        + '<td><strong>' + escapeHtml(f.home_team) + '</strong> vs <strong>'
        + escapeHtml(f.away_team) + '</strong></td>'
        + '<td>' + escapeHtml(score) + '</td>'
        + '<td>' + escapeHtml(f.status) + '</td></tr>';
    }).join('');
  }

  function renderTraining(rows) {
    if (!rows.length) {
      trainingList.innerHTML = '<p class="pl-meta">No training plans assigned yet.</p>';
      return;
    }
    trainingList.innerHTML = rows.map(function (t) {
      return '<article class="pl-item">'
        + '<div class="pl-item-head"><strong>' + escapeHtml(t.title) + '</strong>'
        + '<span class="pl-meta">' + escapeHtml(t.status) + '</span></div>'
        + '<p class="pl-meta">🕒 ' + escapeHtml(t.starts_at)
        + ' • 📍 ' + escapeHtml(t.location || 'Main Pitch') + '</p>'
        + '<p class="pl-meta">' + escapeHtml(t.notes || '') + '</p>'
        + '</article>';
    }).join('');
  }

  function renderNotices(rows) {
    if (!rows.length) {
      noticesList.innerHTML = '<p class="pl-meta">No coach notices yet.</p>';
      return;
    }
    noticesList.innerHTML = rows.map(function (n) {
      const ackBtn = n.user_acknowledged
        ? '<span class="pl-meta">✓ Acknowledged (' + n.ack_count + ')</span>'
        : '<button type="button" class="btn-sm" data-ack="' + n.id
          + '">Acknowledge (' + n.ack_count + ')</button>';

      return '<article class="pl-item">'
        + '<div class="pl-item-head"><strong>' + escapeHtml(n.title) + '</strong>'
        + '<span class="pl-meta">' + escapeHtml(n.author_name) + '</span></div>'
        + '<p>' + escapeHtml(n.body) + '</p>'
        + '<div>' + ackBtn + '</div>'
        + '</article>';
    }).join('');
  }

  function renderStandings(rows) {
    if (!rows.length) {
      standingsBody.innerHTML =
        '<tr><td colspan="8">No completed matches for standings yet.</td></tr>';
      return;
    }
    standingsBody.innerHTML = rows.map(function (r, idx) {
      return '<tr>'
        + '<td>' + (idx + 1) + '</td>'
        + '<td><strong>' + escapeHtml(r.team_name) + '</strong></td>'
        + '<td>' + r.played + '</td>'
        + '<td>' + r.won + '</td>'
        + '<td>' + r.drawn + '</td>'
        + '<td>' + r.lost + '</td>'
        + '<td>' + r.gd + '</td>'
        + '<td><strong>' + r.points + '</strong></td></tr>';
    }).join('');
  }

  async function loadDashboard() {
    showAlert('');
    try {
      const res = await fetch(apiUrl('/api/player/dashboard'), {
        headers: { Accept: 'application/json' },
      });
      const payload = await res.json();
      if (!res.ok) {
        throw new Error(payload.message || 'Failed to load player dashboard.');
      }
      const d = payload.data;
      renderProfile(d.profile || {}, d.notifications || {});
      renderFixtures(d.fixtures || []);
      renderTraining(d.training || []);
      renderNotices(d.notices || []);
      renderStandings(d.standings || []);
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
      showAlert(data.message || 'Could not update profile.');
      return;
    }
    showSuccess('Profile & availability updated.');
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

  loadDashboard();
})();
