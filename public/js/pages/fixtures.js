(function () {
  const root = document.getElementById('fixturesApp');
  if (!root) {
    return;
  }

  const baseUrl = (root.dataset.baseUrl || '').replace(/\/+$/, '');
  const canManage = root.dataset.canManage === '1';
  const userRole = root.dataset.userRole || 'guest';
  const userScope = root.dataset.userScope || '';
  const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute('content') || '';

  const alertBox = document.getElementById('fixturesAlert');
  const groupedList = document.getElementById('fixturesGroupedList');
  const searchInput = document.getElementById('fixtureSearchInput');
  const statusFilter = document.getElementById('fixtureStatusFilter');
  const addBtn = document.getElementById('openSingleModalBtn');

  let state = {
    fixtures: [],
    competitionMatches: [],
    competitions: [],
    players: [],
  };
  let activeResultContext = null;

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

  function getLang() {
    if ((document.documentElement.lang || '').toLowerCase() === 'en') {
      return 'en';
    }
    return localStorage.getItem('football-planner-language') === 'en'
      ? 'en'
      : 'my';
  }

  function getScope() {
    const sw = document.getElementById('moduleScopeSwitcher');
    if (sw) {
      return localStorage.getItem('football-planner-admin-scope') === 'varsity'
        ? 'varsity'
        : 'internal';
    }
    if (userRole === 'coach' && userScope) {
      return userScope;
    }
    return 'all';
  }

  function syncScopeActionButton() {
    if (!addBtn) {
      return;
    }
    addBtn.hidden = getScope() !== 'varsity';
  }

  function showAlert(msg) {
    if (!msg) {
      alertBox.hidden = true;
      alertBox.textContent = '';
      return;
    }
    alertBox.textContent = msg;
    alertBox.hidden = false;
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) {
      el.hidden = false;
    }
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) {
      el.hidden = true;
    }
  }

  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      closeModal(btn.getAttribute('data-close-modal'));
    });
  });

  function parseDateParts(kickoffStr) {
    const months = [
      'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN',
      'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC',
    ];
    const clean = String(kickoffStr || '').replace('T', ' ').trim();
    const dateObj = clean ? new Date(clean.replace(' ', 'T')) : null;
    if (!dateObj || Number.isNaN(dateObj.getTime())) {
      return { day: '--', mon: '---', formatted: clean || '-' };
    }
    const day = String(dateObj.getDate());
    const mon = months[dateObj.getMonth()] || '---';
    const formatted = dateObj.toLocaleString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
      hour: 'numeric',
      minute: '2-digit',
      hour12: true,
    });
    return { day: day, mon: mon, formatted: formatted };
  }

  function translateStatus(status, lang) {
    if (lang === 'en') {
      if (status === 'completed') return 'Completed';
      if (status === 'cancelled') return 'Cancelled';
      return 'Scheduled';
    }
    if (status === 'completed') return 'ပြီးဆုံး';
    if (status === 'cancelled') return 'ပယ်ဖျက်';
    return 'စီစဉ်ထား';
  }

  function translateGroupLabel(match, lang) {
    const stage = String(match.stage || 'group').toLowerCase();
    const rawGroup = String(match.group_name || '').trim();
    if (lang === 'en') {
      if (stage === 'knockout') return rawGroup || 'Knockout';
      if (stage === 'third_place') return rawGroup || '3rd Place';
      if (stage === 'final') return rawGroup || 'Final';
      return rawGroup || 'Group Stage';
    }
    if (stage === 'knockout') return rawGroup || 'ရှုံးထွက်ပွဲ';
    if (stage === 'third_place') return 'တတိယနေရာလုပွဲ';
    if (stage === 'final') return 'ဗိုလ်လုပွဲ';
    if (rawGroup.startsWith('Group ')) {
      return 'အုပ်စု ' + rawGroup.slice(6);
    }
    return rawGroup || 'အုပ်စုပွဲစဉ်';
  }

  function collectMatches() {
    const compMatches = (state.competitionMatches || []).map(function (m) {
      return {
        id: m.id,
        match_type: 'competition_match',
        competition_id: m.competition_id,
        competition_name: m.competition_name || 'School Tournament',
        scope: m.competition_scope || 'internal',
        stage: m.stage || 'group',
        group_name: m.group_name || '',
        home_team_id: m.home_team_id,
        away_team_id: m.away_team_id,
        home_team: m.home_team,
        away_team: m.away_team,
        kickoff: m.kickoff,
        venue: m.venue || '',
        home_score: m.home_score,
        away_score: m.away_score,
        decided_winner_id: m.decided_winner_id || null,
        status: m.status || 'scheduled',
      };
    });

    const clubFixtures = (state.fixtures || []).map(function (f) {
      return {
        id: f.id,
        match_type: 'fixture',
        competition_id: null,
        competition_name: f.competition || 'UCSH League',
        scope: f.scope || 'varsity',
        stage: 'varsity',
        group_name: '',
        home_team_id: null,
        away_team_id: null,
        home_team: f.home_team,
        away_team: f.away_team,
        kickoff: f.kickoff,
        venue: f.venue || '',
        home_score: f.home_score,
        away_score: f.away_score,
        decided_winner_id: null,
        status: f.status || 'scheduled',
      };
    });

    const scope = getScope();
    const combined = compMatches.concat(clubFixtures);
    if (scope === 'varsity') {
      return combined.filter(function (m) {
        return m.match_type === 'fixture' || m.scope === 'varsity';
      });
    }
    if (scope === 'internal') {
      return combined.filter(function (m) {
        return m.match_type === 'competition_match' || m.scope === 'internal';
      });
    }
    return combined;
  }

  function renderGroupedMatches() {
    const lang = getLang();
    const query = (searchInput?.value || '').trim().toLowerCase();
    const statusVal = statusFilter?.value || 'all';

    const filtered = collectMatches().filter(function (m) {
      const matchStatus = statusVal === 'all' || m.status === statusVal;
      const hay = [
        m.home_team,
        m.away_team,
        m.competition_name,
        m.venue,
        m.group_name,
      ].join(' ').toLowerCase();
      const matchQuery = !query || hay.includes(query);
      return matchStatus && matchQuery;
    });

    if (!filtered.length) {
      groupedList.innerHTML = '<p class="fx-empty-msg">'
        + (lang === 'en' ? 'No fixtures found.' : 'ပွဲစဉ်များ မရှိသေးပါ။')
        + '</p>';
      return;
    }

    const sections = [
      {
        key: 'group',
        title: lang === 'en'
          ? 'Group Stage'
          : 'အုပ်စုပွဲစဉ်များ (Group Stage)',
        rows: [],
      },
      {
        key: 'knockout',
        title: lang === 'en'
          ? 'Knockout / Semi-Finals'
          : 'ရှုံးထွက် / ဆီမီးဖိုင်နယ် (Semi-Finals)',
        rows: [],
      },
      {
        key: 'final',
        title: lang === 'en'
          ? 'Finals & 3rd Place'
          : 'ဗိုလ်လုပွဲနှင့် တတိယနေရာလုပွဲ (Finals)',
        rows: [],
      },
      {
        key: 'varsity',
        title: lang === 'en'
          ? 'Varsity & Club Fixtures'
          : 'Varsity / ကလပ် ပွဲစဉ်များ',
        rows: [],
      },
    ];

    filtered.forEach(function (m) {
      const stg = String(m.stage || 'group').toLowerCase();
      if (stg === 'varsity') {
        sections[3].rows.push(m);
      } else if (stg === 'final' || stg === 'third_place') {
        sections[2].rows.push(m);
      } else if (stg === 'knockout') {
        sections[1].rows.push(m);
      } else {
        sections[0].rows.push(m);
      }
    });

    groupedList.innerHTML = sections
      .filter(function (sec) {
        return sec.rows.length > 0;
      })
      .map(function (sec) {
        const rowsHtml = sec.rows.map(function (m) {
          const dt = parseDateParts(m.kickoff);
          const statusCls = 'fx-pill-' + escapeHtml(m.status);
          const statusTxt = translateStatus(m.status, lang);
          const scopeTxt = m.match_type === 'fixture'
            ? 'Varsity'
            : (lang === 'en' ? 'Tournament' : 'ကျောင်းတွင်း');
          const groupTxt = m.match_type === 'fixture'
            ? m.competition_name
            : translateGroupLabel(m, lang);
          const hasScore = m.home_score !== null && m.away_score !== null;
          const scoreText = hasScore
            ? escapeHtml(m.home_score) + ' - ' + escapeHtml(m.away_score)
            : '-';

          const resultBtnLabel = lang === 'en' ? 'Result' : 'ရလဒ်';
          const eventsBtnLabel = lang === 'en' ? 'Events' : 'ဖြစ်ရပ်';
          const deleteBtnLabel = lang === 'en' ? 'Delete' : 'ဖျက်ရန်';

          const actionsHtml = canManage
            ? '<button type="button" class="fx-btn-update" data-result="'
              + m.match_type + ':' + m.id + '">' + resultBtnLabel + '</button>'
              + '<button type="button" class="fx-btn-update" data-events="'
              + m.match_type + ':' + m.id + '">' + eventsBtnLabel + '</button>'
              + '<button type="button" class="fx-btn-delete" data-del-match="'
              + m.match_type + ':' + m.id + '">' + deleteBtnLabel + '</button>'
            : '<button type="button" class="fx-btn-update" data-events="'
              + m.match_type + ':' + m.id + '">' + eventsBtnLabel + '</button>';

          return '<article class="fx-match-row">'
            + '<div class="fx-match-left">'
            + '<div class="fx-date-badge">'
            + '<span class="fx-date-day">' + escapeHtml(dt.day) + '</span>'
            + '<span class="fx-date-mon">' + escapeHtml(dt.mon) + '</span>'
            + '</div>'
            + '<div class="fx-match-info">'
            + '<div class="fx-match-title"><strong>'
            + escapeHtml(m.home_team) + '</strong>'
            + '<span class="fx-match-vs">vs</span><strong>'
            + escapeHtml(m.away_team) + '</strong></div>'
            + '<div class="fx-meta-badges">'
            + '<span class="fx-pill fx-pill-scope">'
            + escapeHtml(scopeTxt) + '</span>'
            + '<span class="fx-pill fx-pill-group">'
            + escapeHtml(groupTxt) + '</span>'
            + '<span class="fx-pill ' + statusCls + '">'
            + escapeHtml(statusTxt) + '</span>'
            + (m.venue
              ? '<span class="fx-venue-text">📍 '
                + escapeHtml(m.venue) + '</span>'
              : '')
            + '<span class="fx-kickoff-text">'
            + escapeHtml(dt.formatted) + '</span>'
            + '</div></div></div>'
            + '<div class="fx-match-right">'
            + '<span class="fx-score-text">' + scoreText + '</span>'
            + actionsHtml
            + '</div></article>';
        }).join('');

        return '<section class="fx-group-section">'
          + '<header class="fx-group-header">'
          + '<span>' + escapeHtml(sec.title) + '</span>'
          + '<span class="fx-group-count">' + sec.rows.length + '</span>'
          + '</header>'
          + rowsHtml
          + '</section>';
      }).join('');
  }

  function populateEventPlayers() {
    const playerSelect = document.getElementById('eventPlayerSelect');
    if (!playerSelect) {
      return;
    }
    const varsityPlayers = (state.players || []).filter(function (p) {
      return p.team_id !== null && p.team_id !== undefined;
    });
    playerSelect.innerHTML =
      '<option value="">-- External / Custom --</option>'
      + varsityPlayers.map(function (p) {
        return '<option value="' + p.id + '" data-name="'
          + escapeHtml(p.full_name) + '">#'
          + escapeHtml(p.shirt_number ?? '-') + ' '
          + escapeHtml(p.full_name) + '</option>';
      }).join('');
  }

  async function loadOverview() {
    showAlert('');
    try {
      const res = await fetch(apiUrl('/api/fixtures/overview'), {
        headers: { Accept: 'application/json' },
      });
      const payload = await res.json();
      if (!res.ok) {
        throw new Error(payload.message || 'Failed to load fixtures.');
      }
      state = payload.data || state;
      populateEventPlayers();
      syncScopeActionButton();
      renderGroupedMatches();
    } catch (err) {
      showAlert(err.message);
    }
  }

  async function openEvents(matchType, matchId) {
    const listWrap = document.getElementById('eventsListWrap');
    listWrap.innerHTML = 'Loading...';
    openModal('eventsModal');
    try {
      const res = await fetch(
        apiUrl('/api/fixtures/' + matchType + '/' + matchId + '/events'),
        { headers: { Accept: 'application/json' } }
      );
      const payload = await res.json();
      if (!res.ok) {
        throw new Error(payload.message || 'Failed to load events.');
      }
      const m = payload.data.match;
      document.getElementById('eventsModalTitle').textContent =
        m.home_team + ' vs ' + m.away_team + ' — Events';
      if (canManage) {
        document.getElementById('eventMatchType').value = matchType;
        document.getElementById('eventMatchId').value = matchId;
      }
      renderEventItems(payload.data.events);
    } catch (err) {
      showAlert(err.message);
    }
  }

  function renderEventItems(events) {
    const listWrap = document.getElementById('eventsListWrap');
    const items = [];
    (events.goals || []).forEach(function (g) {
      items.push({
        type: 'goal',
        id: g.id,
        text: g.minute + "' ⚽ Goal: " + g.player_name + ' (' + g.team_name + ')',
      });
    });
    (events.cards || []).forEach(function (c) {
      const icon = c.card_type === 'red' ? '🟥' : '🟨';
      const cardLabel = c.card_type === 'red' ? 'Red Card' : 'Yellow Card';
      items.push({
        type: 'card',
        id: c.id,
        text: c.minute + "' " + icon + ' ' + cardLabel + ': ' + c.player_name,
      });
    });
    (events.injuries || []).forEach(function (i) {
      items.push({
        type: 'injury',
        id: i.id,
        text: (i.minute || '-') + "' 🩹 Injury: " + i.player_name + ' — ' + i.note,
      });
    });

    if (!items.length) {
      listWrap.innerHTML = '<p>No match events recorded yet.</p>';
      return;
    }
    listWrap.innerHTML = items.map(function (item) {
      const delBtn = canManage
        ? '<button type="button" class="btn-danger-sm" data-del-event="'
          + item.type + ':' + item.id + '">Remove</button>'
        : '';
      return '<div class="event-item"><span>' + escapeHtml(item.text)
        + '</span>' + delBtn + '</div>';
    }).join('');
  }

  searchInput?.addEventListener('input', renderGroupedMatches);
  statusFilter?.addEventListener('change', renderGroupedMatches);
  document.getElementById('moduleScopeSwitcher')?.addEventListener('click', function () {
    setTimeout(function () {
      syncScopeActionButton();
      renderGroupedMatches();
    }, 0);
  });
  window.addEventListener('fp:languagechange', renderGroupedMatches);

  groupedList.addEventListener('click', async function (event) {
    const resultBtn = event.target.closest('[data-result]');
    const eventsBtn = event.target.closest('[data-events]');
    const delBtn = event.target.closest('[data-del-match]');

    const resultRef = resultBtn?.getAttribute('data-result');
    const eventsRef = eventsBtn?.getAttribute('data-events');
    const delRef = delBtn?.getAttribute('data-del-match');

    if (resultRef && canManage) {
      const [type, id] = resultRef.split(':');
      const pool = type === 'competition_match'
        ? state.competitionMatches
        : state.fixtures;
      const m = (pool || []).find(function (r) {
        return String(r.id) === String(id);
      });
      activeResultContext = { type: type, id: id };
      document.getElementById('resultMatchType').value = type;
      document.getElementById('resultMatchId').value = id;
      document.getElementById('resultModalTitle').textContent =
        (m?.home_team || '') + ' vs ' + (m?.away_team || '');
      document.getElementById('homeScoreInput').value = m?.home_score ?? 0;
      document.getElementById('awayScoreInput').value = m?.away_score ?? 0;
      document.getElementById('resultStatusInput').value =
        m?.status === 'cancelled' ? 'cancelled' : 'completed';

      const winnerWrap = document.getElementById('decidedWinnerWrap');
      const winnerSel = document.getElementById('decidedWinnerInput');
      if (winnerWrap && winnerSel) {
        winnerSel.innerHTML = '<option value="">-- Draw (No tie-breaker) --</option>';
        if (type === 'competition_match' && m && m.home_team_id && m.away_team_id) {
          const hOpt = document.createElement('option');
          hOpt.value = m.home_team_id;
          hOpt.textContent = m.home_team + ' (Penalty Win)';
          const aOpt = document.createElement('option');
          aOpt.value = m.away_team_id;
          aOpt.textContent = m.away_team + ' (Penalty Win)';
          winnerSel.appendChild(hOpt);
          winnerSel.appendChild(aOpt);
          if (m.decided_winner_id) {
            winnerSel.value = String(m.decided_winner_id);
          }
          winnerWrap.hidden = false;
        } else {
          winnerWrap.hidden = true;
        }
      }
      openModal('resultModal');
    } else if (eventsRef) {
      const [type, id] = eventsRef.split(':');
      await openEvents(type, id);
    } else if (delRef && canManage) {
      const [type, id] = delRef.split(':');
      const res = await fetch(apiUrl('/api/fixtures/' + type + '/' + id), {
        method: 'DELETE',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
      });
      if (res.ok) {
        await loadOverview();
      }
    }
  });

  if (canManage) {
    addBtn?.addEventListener('click', function () {
      openModal('singleMatchModal');
    });

    document.getElementById('openMatchEventsFromResultBtn')
      ?.addEventListener('click', async function () {
        if (!activeResultContext) {
          return;
        }
        closeModal('resultModal');
        await openEvents(activeResultContext.type, activeResultContext.id);
      });

    document.getElementById('eventPlayerSelect')
      ?.addEventListener('change', function (e) {
        const selected = e.target.selectedOptions[0];
        const name = selected?.getAttribute('data-name') || '';
        if (name) {
          document.getElementById('eventPlayerNameInput').value = name;
        }
      });

    document.getElementById('eventTypeInput')
      ?.addEventListener('change', function (e) {
        const val = e.target.value;
        document.getElementById('cardTypeWrap').hidden = val !== 'card';
        document.getElementById('injuryNoteWrap').hidden = val !== 'injury';
      });

    document.getElementById('singleMatchForm')
      ?.addEventListener('submit', async function (e) {
        e.preventDefault();
        showAlert('');
        const res = await fetch(apiUrl('/api/fixtures'), {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
          },
          body: JSON.stringify({
            match_type: 'fixture',
            home_team: document.getElementById('homeTeamInput').value.trim(),
            away_team: document.getElementById('awayTeamInput').value.trim(),
            competition: document.getElementById('competitionNameInput').value.trim(),
            scope: 'varsity',
            kickoff: document.getElementById('kickoffInput').value,
            venue: document.getElementById('venueInput').value.trim(),
          }),
        });
        const data = await res.json();
        if (!res.ok) {
          showAlert(data.message || 'Could not schedule match.');
          return;
        }
        e.target.reset();
        closeModal('singleMatchModal');
        await loadOverview();
      });

    document.getElementById('resultForm')
      ?.addEventListener('submit', async function (e) {
        e.preventDefault();
        showAlert('');
        const type = document.getElementById('resultMatchType').value;
        const id = document.getElementById('resultMatchId').value;
        const winnerVal = document.getElementById('decidedWinnerInput')?.value;
        const res = await fetch(apiUrl('/api/fixtures/' + type + '/' + id + '/result'), {
          method: 'PUT',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
          },
          body: JSON.stringify({
            home_score: Number(document.getElementById('homeScoreInput').value),
            away_score: Number(document.getElementById('awayScoreInput').value),
            decided_winner_id: winnerVal ? Number(winnerVal) : null,
            status: document.getElementById('resultStatusInput').value,
          }),
        });
        const data = await res.json();
        if (!res.ok) {
          showAlert(data.message || 'Could not update score.');
          return;
        }
        closeModal('resultModal');
        await loadOverview();
      });

    document.getElementById('eventForm')
      ?.addEventListener('submit', async function (e) {
        e.preventDefault();
        showAlert('');
        const type = document.getElementById('eventMatchType').value;
        const id = document.getElementById('eventMatchId').value;
        const playerId = document.getElementById('eventPlayerSelect').value;
        const eventType = document.getElementById('eventTypeInput').value;
        const res = await fetch(apiUrl('/api/fixtures/' + type + '/' + id + '/events'), {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
          },
          body: JSON.stringify({
            event_type: eventType,
            player_id: playerId ? Number(playerId) : null,
            player_name: document.getElementById('eventPlayerNameInput').value.trim(),
            team_name: document.getElementById('eventTeamNameInput').value.trim(),
            minute: Number(document.getElementById('eventMinuteInput').value),
            card_type: eventType === 'card'
              ? document.getElementById('eventCardTypeInput').value
              : null,
            note: eventType === 'injury'
              ? document.getElementById('eventNoteInput').value.trim()
              : null,
          }),
        });
        const data = await res.json();
        if (!res.ok) {
          showAlert(data.message || 'Could not save event.');
          return;
        }
        renderEventItems(data.data.events);
        await loadOverview();
      });

    document.getElementById('eventsListWrap')
      ?.addEventListener('click', async function (e) {
        const ref = e.target.getAttribute('data-del-event');
        if (!ref) {
          return;
        }
        const [evType, evId] = ref.split(':');
        const res = await fetch(apiUrl('/api/fixtures/events/' + evType + '/' + evId), {
          method: 'DELETE',
          headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
        });
        if (res.ok) {
          const mType = document.getElementById('eventMatchType').value;
          const mId = document.getElementById('eventMatchId').value;
          await openEvents(mType, mId);
          await loadOverview();
        }
      });
  }

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') {
      return;
    }
    document.querySelectorAll('.fx-modal:not([hidden])').forEach(function (modal) {
      closeModal(modal.id);
    });
  });

  if (typeof MutationObserver !== 'undefined') {
    new MutationObserver(renderGroupedMatches).observe(document.documentElement, {
      attributes: true,
      attributeFilter: ['lang'],
    });
  }

  loadOverview();
})();
