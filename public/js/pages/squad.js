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
    const positionFilter = document.getElementById('positionFilter');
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

    function updateCounts(counts) {
        document.getElementById('countTotal').textContent = counts.total ?? 0;
        document.getElementById('countStarter').textContent = counts.starter ?? 0;
        document.getElementById('countBench').textContent = counts.bench ?? 0;
        document.getElementById('countReserve').textContent = counts.reserve ?? 0;
    }

    function renderPlayers() {
        const pos = positionFilter.value;
        const filtered = allPlayers.filter(function (player) {
            const matchLineup = activeLineup === 'all'
                || player.lineup_role === activeLineup;
            const matchPos = pos === 'all' || player.position === pos;
            return matchLineup && matchPos;
        });

        if (filtered.length === 0) {
            const cols = canManage ? 6 : 5;
            tableBody.innerHTML =
                '<tr><td colspan="' + cols + '">No players in this lineup view.</td></tr>';
            return;
        }

        tableBody.innerHTML = filtered.map(function (player) {
            const captainHtml = player.is_captain
                ? '<span class="captain-badge">C • Captain</span>'
                : '';
            const roleClass = 'role-' + escapeHtml(player.lineup_role || 'reserve');
            const actionsHtml = canManage
                ? '<td><div class="row-actions">'
                    + '<button type="button" class="btn-edit-sm" data-edit="'
                    + player.id + '">Edit</button>'
                    + '<button type="button" class="btn-danger-sm" data-delete="'
                    + player.id + '">Delete</button>'
                    + '</div></td>'
                : '';

            return '<tr>'
                + '<td><span class="shirt-pill">#'
                + escapeHtml(player.shirt_number ?? '-') + '</span></td>'
                + '<td><strong>' + escapeHtml(player.full_name) + '</strong>'
                + captainHtml + '</td>'
                + '<td>' + escapeHtml(player.position || '-') + '</td>'
                + '<td><span class="role-badge ' + roleClass + '">'
                + escapeHtml(player.lineup_role || 'reserve') + '</span></td>'
                + '<td>' + escapeHtml(player.availability || 'available') + '</td>'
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
            isCaptainInput.checked = Boolean(player.is_captain);
        } else {
            modalTitle.textContent = 'Add Squad Player';
            playerForm.reset();
            playerIdInput.value = '';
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
                is_captain: isCaptainInput.checked,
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

    loadSquad();
})();
