(function () {
    const root = document.getElementById('fixturesApp');
    if (!root) {
        return;
    }

    const baseUrl = (root.dataset.baseUrl || '').replace(/\/+$/, '');
    const canManage = root.dataset.canManage === '1';
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content') || '';

    const alertBox = document.getElementById('fixturesAlert');
    const competitionFilter = document.getElementById('competitionFilter');
    const matchesBody = document.getElementById('matchesTableBody');
    const standingsBody = document.getElementById('standingsTableBody');
    const playerStatsBody = document.getElementById('playerStatsTableBody');

    let state = {
        fixtures: [],
        competitionMatches: [],
        competitions: [],
        standings: [],
        players: [],
    };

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

    document.querySelectorAll('.fx-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.fx-tab').forEach(function (t) {
                t.classList.remove('is-active');
            });
            document.querySelectorAll('.fx-panel').forEach(function (p) {
                p.hidden = true;
            });
            tab.classList.add('is-active');
            const target = document.getElementById('tab-' + tab.dataset.tab);
            if (target) {
                target.hidden = false;
            }
        });
    });

    if (window.location.hash === '#standings') {
        document.querySelector('.fx-tab[data-tab="standings"]')?.click();
    }

    function populateCompetitions() {
        const selected = competitionFilter.value;
        competitionFilter.innerHTML =
            '<option value="">Club / General Fixtures</option>'
            + state.competitions.map(function (c) {
                return '<option value="' + c.id + '">'
                    + escapeHtml(c.name) + ' (' + escapeHtml(c.season) + ')'
                    + '</option>';
            }).join('');
        competitionFilter.value = selected;

        const singleComp = document.getElementById('singleCompSelect');
        const batchComp = document.getElementById('batchCompSelect');
        if (singleComp) {
            singleComp.innerHTML = state.competitions.map(function (c) {
                return '<option value="' + c.id + '">'
                    + escapeHtml(c.name) + '</option>';
            }).join('');
            syncCompetitionTeamSelects();
        }
        if (batchComp) {
            batchComp.innerHTML =
                '<option value="">Custom Team List (Fixtures)</option>'
                + state.competitions.map(function (c) {
                    return '<option value="' + c.id + '">'
                        + escapeHtml(c.name) + '</option>';
                }).join('');
        }

        const playerSelect = document.getElementById('eventPlayerSelect');
        if (playerSelect) {
            playerSelect.innerHTML =
                '<option value="">-- External / Custom --</option>'
                + state.players.map(function (p) {
                    return '<option value="' + p.id + '" data-name="'
                        + escapeHtml(p.full_name) + '">#'
                        + escapeHtml(p.shirt_number ?? '-') + ' '
                        + escapeHtml(p.full_name) + '</option>';
                }).join('');
        }
    }

    function syncCompetitionTeamSelects() {
        const singleComp = document.getElementById('singleCompSelect');
        const homeSel = document.getElementById('homeTeamSelect');
        const awaySel = document.getElementById('awayTeamSelect');
        if (!singleComp || !homeSel || !awaySel) {
            return;
        }
        const comp = state.competitions.find(function (c) {
            return String(c.id) === String(singleComp.value);
        });
        const opts = (comp?.teams || []).map(function (t) {
            return '<option value="' + t.id + '">'
                + escapeHtml(t.team_name) + '</option>';
        }).join('');
        homeSel.innerHTML = opts;
        awaySel.innerHTML = opts;
    }

    function renderMatches() {
        const compId = competitionFilter.value;
        const rows = compId ? state.competitionMatches : state.fixtures;

        if (!rows.length) {
            matchesBody.innerHTML =
                '<tr><td colspan="6">No scheduled matches found.</td></tr>';
            return;
        }

        matchesBody.innerHTML = rows.map(function (m) {
            const type = m.match_type || (compId ? 'competition_match' : 'fixture');
            const score = m.home_score !== null && m.away_score !== null
                ? m.home_score + ' - ' + m.away_score
                : 'vs';
            const statusCls = 'status-' + escapeHtml(m.status || 'scheduled');
            const manageBtns = canManage
                ? '<button type="button" class="btn-sm" data-result="'
                    + type + ':' + m.id + '">Score</button>'
                    + '<button type="button" class="btn-danger-sm" data-del-match="'
                    + type + ':' + m.id + '">Del</button>'
                : '';

            return '<tr>'
                + '<td>' + escapeHtml(m.kickoff) + '</td>'
                + '<td><strong>' + escapeHtml(m.home_team) + '</strong> vs <strong>'
                + escapeHtml(m.away_team) + '</strong></td>'
                + '<td><span class="score-pill">' + escapeHtml(score) + '</span></td>'
                + '<td>' + escapeHtml(m.venue || '-') + '</td>'
                + '<td><span class="status-badge ' + statusCls + '">'
                + escapeHtml(m.status) + '</span></td>'
                + '<td><div class="fx-row-actions">'
                + '<button type="button" class="btn-sm" data-events="'
                + type + ':' + m.id + '">Events</button>'
                + manageBtns + '</div></td></tr>';
        }).join('');
    }

    function renderStandings() {
        if (!state.standings.length) {
            standingsBody.innerHTML =
                '<tr><td colspan="10">No completed matches yet for standings.</td></tr>';
            return;
        }
        standingsBody.innerHTML = state.standings.map(function (row, idx) {
            return '<tr>'
                + '<td>' + (idx + 1) + '</td>'
                + '<td><strong>' + escapeHtml(row.team_name) + '</strong></td>'
                + '<td>' + row.played + '</td>'
                + '<td>' + row.won + '</td>'
                + '<td>' + row.drawn + '</td>'
                + '<td>' + row.lost + '</td>'
                + '<td>' + row.gf + '</td>'
                + '<td>' + row.ga + '</td>'
                + '<td>' + row.gd + '</td>'
                + '<td><strong>' + row.points + '</strong></td></tr>';
        }).join('');
    }

    function renderPlayerStats() {
        if (!state.players.length) {
            playerStatsBody.innerHTML =
                '<tr><td colspan="8">No player records found.</td></tr>';
            return;
        }
        playerStatsBody.innerHTML = state.players.map(function (p) {
            return '<tr>'
                + '<td><strong>#' + escapeHtml(p.shirt_number ?? '-') + ' '
                + escapeHtml(p.full_name) + '</strong></td>'
                + '<td>' + escapeHtml(p.position || '-') + '</td>'
                + '<td>' + p.appearances + '</td>'
                + '<td><strong>' + p.goals + '</strong></td>'
                + '<td>' + p.yellow_cards + '</td>'
                + '<td>' + p.red_cards + '</td>'
                + '<td>' + p.injuries + '</td>'
                + '<td>' + escapeHtml(p.availability) + '</td></tr>';
        }).join('');
    }

    async function loadOverview() {
        showAlert('');
        const compId = competitionFilter.value;
        const query = compId ? '?competition_id=' + encodeURIComponent(compId) : '';
        try {
            const res = await fetch(apiUrl('/api/fixtures/overview' + query), {
                headers: { Accept: 'application/json' },
            });
            const payload = await res.json();
            if (!res.ok) {
                throw new Error(payload.message || 'Failed to load fixtures.');
            }
            state = payload.data;
            populateCompetitions();
            renderMatches();
            renderStandings();
            renderPlayerStats();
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
            items.push({ type: 'goal', id: g.id, text: g.minute + "' ⚽ Goal: " + g.player_name + ' (' + g.team_name + ')' });
        });
        (events.cards || []).forEach(function (c) {
            const icon = c.card_type === 'red' ? '🟥' : '🟨';
            items.push({ type: 'card', id: c.id, text: c.minute + "' " + icon + ' ' + c.card_type + ': ' + c.player_name });
        });
        (events.injuries || []).forEach(function (i) {
            items.push({ type: 'injury', id: i.id, text: (i.minute || '-') + "' 🩹 Injury: " + i.player_name + ' — ' + i.note });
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

    competitionFilter.addEventListener('change', loadOverview);

    matchesBody.addEventListener('click', async function (event) {
        const eventsRef = event.target.getAttribute('data-events');
        const resultRef = event.target.getAttribute('data-result');
        const delRef = event.target.getAttribute('data-del-match');

        if (eventsRef) {
            const [type, id] = eventsRef.split(':');
            await openEvents(type, id);
        } else if (resultRef && canManage) {
            const [type, id] = resultRef.split(':');
            const pool = type === 'competition_match'
                ? state.competitionMatches
                : state.fixtures;
            const m = pool.find(function (r) {
                return String(r.id) === String(id);
            });
            document.getElementById('resultMatchType').value = type;
            document.getElementById('resultMatchId').value = id;
            document.getElementById('resultModalTitle').textContent =
                (m?.home_team || '') + ' vs ' + (m?.away_team || '');
            document.getElementById('homeScoreInput').value = m?.home_score ?? 0;
            document.getElementById('awayScoreInput').value = m?.away_score ?? 0;
            document.getElementById('resultStatusInput').value =
                m?.status === 'cancelled' ? 'cancelled' : 'completed';
            openModal('resultModal');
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
        document.getElementById('openSingleModalBtn')?.addEventListener('click', function () {
            openModal('singleMatchModal');
        });
        document.getElementById('openBatchModalBtn')?.addEventListener('click', function () {
            openModal('batchMatchModal');
        });

        document.getElementById('singleMatchType')?.addEventListener('change', function (e) {
            const isComp = e.target.value === 'competition_match';
            document.getElementById('fixtureTeamsFields').hidden = isComp;
            document.getElementById('compTeamsFields').hidden = !isComp;
        });

        document.getElementById('singleCompSelect')?.addEventListener('change', syncCompetitionTeamSelects);

        document.getElementById('batchCompSelect')?.addEventListener('change', function (e) {
            document.getElementById('batchTeamsWrap').hidden = Boolean(e.target.value);
        });

        document.getElementById('eventPlayerSelect')?.addEventListener('change', function (e) {
            const opt = e.target.selectedOptions[0];
            if (opt && opt.dataset.name) {
                document.getElementById('eventPlayerNameInput').value = opt.dataset.name;
            }
        });

        document.getElementById('eventTypeInput')?.addEventListener('change', function (e) {
            document.getElementById('cardTypeWrap').hidden = e.target.value !== 'card';
            document.getElementById('injuryNoteWrap').hidden = e.target.value !== 'injury';
        });

        document.getElementById('singleMatchForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            showAlert('');
            const matchType = document.getElementById('singleMatchType').value;
            const body = matchType === 'competition_match'
                ? {
                    match_type: 'competition_match',
                    competition_id: Number(document.getElementById('singleCompSelect').value),
                    home_team_id: Number(document.getElementById('homeTeamSelect').value),
                    away_team_id: Number(document.getElementById('awayTeamSelect').value),
                    group_name: document.getElementById('groupNameInput').value.trim(),
                    kickoff: document.getElementById('kickoffInput').value,
                    venue: document.getElementById('venueInput').value.trim(),
                }
                : {
                    match_type: 'fixture',
                    home_team: document.getElementById('homeTeamInput').value.trim(),
                    away_team: document.getElementById('awayTeamInput').value.trim(),
                    competition: document.getElementById('competitionNameInput').value.trim(),
                    scope: document.getElementById('fixtureScopeInput').value,
                    kickoff: document.getElementById('kickoffInput').value,
                    venue: document.getElementById('venueInput').value.trim(),
                };
            const res = await fetch(apiUrl('/api/fixtures'), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(body),
            });
            const data = await res.json();
            if (!res.ok) {
                showAlert(data.message || 'Could not schedule match.');
                return;
            }
            closeModal('singleMatchModal');
            await loadOverview();
        });

        document.getElementById('batchMatchForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            showAlert('');
            const compId = document.getElementById('batchCompSelect').value;
            const teamsText = document.getElementById('batchTeamsInput').value;
            const teams = teamsText.split(/\r?\n/).map(function (s) {
                return s.trim();
            }).filter(Boolean);

            const body = {
                competition_id: compId ? Number(compId) : null,
                teams: compId ? null : teams,
                start_date: document.getElementById('batchStartDateInput').value,
                interval_days: Number(document.getElementById('batchIntervalInput').value || 3),
                venue: document.getElementById('batchVenueInput').value.trim(),
            };
            const res = await fetch(apiUrl('/api/fixtures/batch-schedule'), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(body),
            });
            const data = await res.json();
            if (!res.ok) {
                showAlert(data.message || 'Batch schedule failed.');
                return;
            }
            closeModal('batchMatchModal');
            await loadOverview();
        });

        document.getElementById('resultForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            showAlert('');
            const type = document.getElementById('resultMatchType').value;
            const id = document.getElementById('resultMatchId').value;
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

        document.getElementById('eventForm')?.addEventListener('submit', async function (e) {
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

        document.getElementById('eventsListWrap')?.addEventListener('click', async function (e) {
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

    loadOverview();
})();
