(function () {
  const root = document.getElementById('squadApp');
  if (!root) {
    return;
  }

  const baseUrl = (root.dataset.baseUrl || '').replace(/\/+$/, '');
  const canManage = root.dataset.canManage === '1';
  const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute('content') || '';

  const tableBody = document.getElementById('squadTableBody');
  const alertBox = document.getElementById('squadAlert');
  const searchInput = document.getElementById('squadSearchInput');
  const positionFilter = document.getElementById('positionFilter');
  const availabilityFilter = document.getElementById('availabilityFilter');
  const filterTabs = Array.from(document.querySelectorAll('.filter-tab'));

  const modal = document.getElementById('playerModal');
  const modalTitle = document.getElementById('modalTitle');
  const playerForm = document.getElementById('playerForm');
  const playerIdInput = document.getElementById('playerIdInput');
  const fullNameInput = document.getElementById('fullNameInput');
  const shirtNumberInput = document.getElementById('shirtNumberInput');
  const positionInput = document.getElementById('positionInput');
  const lineupRoleInput = document.getElementById('lineupRoleInput');
  const availabilityInput = document.getElementById('availabilityInput');
  const appsInput = document.getElementById('appsInput');
  const goalsInput = document.getElementById('goalsInput');
  const availabilityNoteInput = document.getElementById('availabilityNoteInput');
  const isCaptainInput = document.getElementById('isCaptainInput');

  let allPlayers = [];
  let activeLineup = 'all';

  function apiUrl(path) {
    const normalized = path.startsWith('/') ? path : '/' + path;
    return baseUrl + normalized;
  }

  function showAlert(message) {
    if (!message) {
      alertBox.hidden = true;
      alertBox.textContent = '';
      return;
    }
    alertBox.textContent = message;
    alertBox.hidden = false;
  }

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function isBurmese() {
    return (document.documentElement.lang || '').toLowerCase().startsWith('my');
  }

  function formatLineupLabel(role) {
    if (!isBurmese()) {
      if (role === 'starter') return 'Starter';
      if (role === 'bench') return 'Bench';
      return 'Reserve';
    }
    if (role === 'starter') return 'ပွဲထွက်';
    if (role === 'bench') return 'အရန်ခုံ';
    return 'အရန်';
  }

  function formatAvailLabel(status) {
    if (!isBurmese()) {
      if (status === 'injured') return 'Injured';
      if (status === 'unavailable') return 'Unavailable';
      return 'Available';
    }
    if (status === 'injured') return 'ဒဏ်ရာရ';
    if (status === 'unavailable') return 'မကစားနိုင်';
    return 'ကစားနိုင်';
  }

  function updateCounts(counts) {
    document.getElementById('countTotal').textContent = counts.total ?? 0;
    document.getElementById('countStarter').textContent = counts.starter ?? 0;
    document.getElementById('countBench').textContent = counts.bench ?? 0;
    document.getElementById('countReserve').textContent = counts.reserve ?? 0;
  }

  function renderPlayers() {
    const pos = positionFilter.value;
    const avail = availabilityFilter ? availabilityFilter.value : 'all';
    const query = (searchInput?.value || '').trim().toLowerCase();
    const filtered = allPlayers.filter(function (player) {
      const matchLineup = activeLineup === 'all'
        || player.lineup_role === activeLineup;
      const matchPos = pos === 'all' || player.position === pos;
      const matchAvail = avail === 'all'
        || (player.availability || 'available') === avail;
      const matchSearch = !query
        || String(player.full_name || '').toLowerCase().includes(query)
        || String(player.shirt_number ?? '').includes(query)
        || String(player.position || '').toLowerCase().includes(query);
      return matchLineup && matchPos && matchAvail && matchSearch;
    });

    if (filtered.length === 0) {
      const cols = canManage ? 7 : 6;
      const emptyMsg = isBurmese()
        ? 'ကစားသမားစာရင်း မရှိသေးပါ။'
        : 'No players in this lineup view.';
      tableBody.innerHTML =
        '<tr><td colspan="' + cols + '">' + emptyMsg + '</td></tr>';
      return;
    }

    const editText = isBurmese() ? 'ပြင်ရန်' : 'Edit';
    const delText = isBurmese() ? 'ဖျက်ရန်' : 'Delete';

    tableBody.innerHTML = filtered.map(function (player) {
      const captainHtml = player.is_captain
        ? '<span class="captain-badge">C • Captain</span>'
        : '';
      const roleVal = player.lineup_role || 'reserve';
      const roleClass = 'role-' + escapeHtml(roleVal);
      const roleText = formatLineupLabel(roleVal);
      const availText = formatAvailLabel(player.availability || 'available');
      const noteHtml = player.availability_note
        ? '<div class="squad-avail-note">'
          + escapeHtml(player.availability_note) + '</div>'
        : '';
      const actionsHtml = canManage
        ? '<td><div class="row-actions">'
          + '<button type="button" class="btn-edit-sm" data-edit="'
          + player.id + '">' + editText + '</button>'
          + '<button type="button" class="btn-danger-sm" data-delete="'
          + player.id + '">' + delText + '</button>'
          + '</div></td>'
        : '';

      return '<tr>'
        + '<td><span class="shirt-pill">#'
        + escapeHtml(player.shirt_number ?? '-') + '</span></td>'
        + '<td><strong>' + escapeHtml(player.full_name) + '</strong>'
        + captainHtml + '</td>'
        + '<td>' + escapeHtml(player.position || '-') + '</td>'
        + '<td><span class="role-badge ' + roleClass + '">'
        + escapeHtml(roleText) + '</span></td>'
        + '<td>' + escapeHtml(player.appearances ?? 0) + ' / '
        + escapeHtml(player.goals ?? 0) + '</td>'
        + '<td>' + escapeHtml(availText)
        + noteHtml + '</td>'
        + actionsHtml
        + '</tr>';
    }).join('');
  }

  async function loadSquad() {
    showAlert('');
    try {
      const response = await fetch(apiUrl('/api/squad'), {
        headers: { Accept: 'application/json' },
      });
      const payload = await response.json();
      if (!response.ok) {
        throw new Error(payload.message || 'Failed to load squad.');
      }
      allPlayers = payload.data.players || [];
      updateCounts(payload.data.counts || {});
      renderPlayers();
    } catch (error) {
      showAlert(error.message);
    }
  }

  function openModal(player) {
    if (!modal) {
      return;
    }
    if (player) {
      modalTitle.textContent = 'Edit Player';
      playerIdInput.value = player.id;
      fullNameInput.value = player.full_name || '';
      shirtNumberInput.value = player.shirt_number || '';
      positionInput.value = player.position || 'MF';
      lineupRoleInput.value = player.lineup_role || 'starter';
      availabilityInput.value = player.availability || 'available';
      if (appsInput) {
        appsInput.value = player.appearances ?? 0;
      }
      if (goalsInput) {
        goalsInput.value = player.goals ?? 0;
      }
      if (availabilityNoteInput) {
        availabilityNoteInput.value = player.availability_note || '';
      }
      if (isCaptainInput) {
        isCaptainInput.checked = Boolean(player.is_captain);
      }
    } else {
      modalTitle.textContent = 'Add Squad Player';
      playerForm.reset();
      playerIdInput.value = '';
      if (appsInput) appsInput.value = 0;
      if (goalsInput) goalsInput.value = 0;
      if (availabilityNoteInput) availabilityNoteInput.value = '';
    }
    modal.hidden = false;
  }

  function closeModal() {
    if (modal) {
      modal.hidden = true;
    }
  }

  filterTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      filterTabs.forEach(function (btn) {
        btn.classList.remove('is-active');
      });
      tab.classList.add('is-active');
      activeLineup = tab.dataset.lineup || 'all';
      renderPlayers();
    });
  });

  positionFilter.addEventListener('change', renderPlayers);
  availabilityFilter?.addEventListener('change', renderPlayers);
  searchInput?.addEventListener('input', renderPlayers);
  window.addEventListener('fp:languagechange', renderPlayers);

  if (canManage) {
    document.getElementById('openAddPlayerBtn')
      ?.addEventListener('click', function () {
        openModal(null);
      });
    document.getElementById('closeModalBtn')
      ?.addEventListener('click', closeModal);
    document.getElementById('cancelModalBtn')
      ?.addEventListener('click', closeModal);

    tableBody.addEventListener('click', async function (event) {
      const editId = event.target.getAttribute('data-edit');
      const deleteId = event.target.getAttribute('data-delete');

      if (editId) {
        const player = allPlayers.find(function (item) {
          return String(item.id) === String(editId);
        });
        if (player) {
          openModal(player);
        }
      } else if (deleteId) {
        showAlert('');
        try {
          const response = await fetch(
            apiUrl('/api/squad/players/' + deleteId),
            {
              method: 'DELETE',
              headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
              },
            }
          );
          const data = await response.json();
          if (!response.ok) {
            throw new Error(data.message || 'Delete failed.');
          }
          await loadSquad();
        } catch (error) {
          showAlert(error.message);
        }
      }
    });

    playerForm?.addEventListener('submit', async function (event) {
      event.preventDefault();
      showAlert('');
      const id = playerIdInput.value;
      const body = {
        full_name: fullNameInput.value.trim(),
        shirt_number: Number(shirtNumberInput.value),
        position: positionInput.value,
        lineup_role: lineupRoleInput.value,
        availability: availabilityInput.value,
        appearances: appsInput ? Number(appsInput.value || 0) : 0,
        goals: goalsInput ? Number(goalsInput.value || 0) : 0,
        availability_note: availabilityNoteInput
          ? availabilityNoteInput.value.trim()
          : '',
        is_captain: isCaptainInput ? isCaptainInput.checked : false,
      };

      const url = id
        ? apiUrl('/api/squad/players/' + id)
        : apiUrl('/api/squad/players');
      const method = id ? 'PUT' : 'POST';

      try {
        const response = await fetch(url, {
          method: method,
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
          },
          body: JSON.stringify(body),
        });
        const payload = await response.json();
        if (!response.ok) {
          const firstErr = payload.errors
            ? Object.values(payload.errors)[0][0]
            : null;
          throw new Error(firstErr || payload.message || 'Save failed.');
        }
        closeModal();
        await loadSquad();
      } catch (error) {
        showAlert(error.message);
      }
    });
  }

  window.addEventListener('fp:languagechange', renderPlayers);
  if (typeof MutationObserver !== 'undefined') {
    new MutationObserver(renderPlayers).observe(document.documentElement, {
      attributes: true,
      attributeFilter: ['lang'],
    });
  }

  loadSquad();
})();
