(function () {
    const root = document.getElementById('trainingApp');
    if (!root) {
        return;
    }

    const baseUrl = (root.dataset.baseUrl || '').replace(/\/+$/, '');
    const canManage = root.dataset.canManage === '1';
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content') || '';

    const alertBox = document.getElementById('trainingAlert');
    const listBox = document.getElementById('trainingList');
    const modal = document.getElementById('trainingModal');
    const form = document.getElementById('trainingForm');

    let sessions = [];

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

    function updateCounts(counts) {
        document.getElementById('trTotal').textContent = counts.total ?? 0;
        document.getElementById('trScheduled').textContent = counts.scheduled ?? 0;
        document.getElementById('trCompleted').textContent = counts.completed ?? 0;
        document.getElementById('trUnread').textContent = counts.unread ?? 0;
    }

    function renderSessions() {
        if (!sessions.length) {
            listBox.innerHTML =
                '<article class="tr-card"><p class="tr-meta">No training sessions scheduled yet.</p></article>';
            return;
        }

        listBox.innerHTML = sessions.map(function (s) {
            const statusCls = 'tr-status-' + escapeHtml(s.status || 'scheduled');
            const unreadBadge = !s.is_read
                ? '<span class="tr-unread-dot">New</span>'
                : '';
            const readBtn = !s.is_read
                ? '<button type="button" class="btn-sm" data-read="' + s.id + '">Mark Read</button>'
                : '';
            const manageBtns = canManage
                ? '<button type="button" class="btn-sm" data-edit="' + s.id + '">Edit</button>'
                    + '<button type="button" class="btn-danger-sm" data-del="' + s.id + '">Delete</button>'
                : '';

            return '<article class="tr-card">'
                + '<div class="tr-card-head">'
                + '<h3>' + escapeHtml(s.title) + ' ' + unreadBadge + '</h3>'
                + '<span class="tr-badge ' + statusCls + '">' + escapeHtml(s.status) + '</span>'
                + '</div>'
                + '<p class="tr-meta">🕒 ' + escapeHtml(s.starts_at)
                + ' • 📍 ' + escapeHtml(s.location || 'Main Pitch') + '</p>'
                + '<p class="tr-meta">👤 Coach: ' + escapeHtml(s.coach_name || 'Staff') + '</p>'
                + '<p class="tr-notes">' + escapeHtml(s.notes || 'Standard tactical & fitness drill.') + '</p>'
                + '<div class="tr-card-actions">' + readBtn + manageBtns + '</div>'
                + '</article>';
        }).join('');
    }

    async function loadTraining() {
        showAlert('');
        try {
            const res = await fetch(apiUrl('/api/training'), {
                headers: { Accept: 'application/json' },
            });
            const payload = await res.json();
            if (!res.ok) {
                throw new Error(payload.message || 'Failed to load training plans.');
            }
            sessions = payload.data.sessions || [];
            updateCounts(payload.data.counts || {});
            renderSessions();
        } catch (err) {
            showAlert(err.message);
        }
    }

    function openModal(item) {
        if (!modal) {
            return;
        }
        if (item) {
            document.getElementById('trModalTitle').textContent = 'Edit Training Session';
            document.getElementById('trIdInput').value = item.id;
            document.getElementById('trTitleInput').value = item.title || '';
            document.getElementById('trStartsAtInput').value =
                String(item.starts_at || '').replace(' ', 'T').slice(0, 16);
            document.getElementById('trCoachInput').value = item.coach_name || '';
            document.getElementById('trLocationInput').value = item.location || '';
            document.getElementById('trStatusInput').value = item.status || 'scheduled';
            document.getElementById('trNotesInput').value = item.notes || '';
        } else {
            document.getElementById('trModalTitle').textContent = 'Add Training Session';
            form.reset();
            document.getElementById('trIdInput').value = '';
        }
        modal.hidden = false;
    }

    function closeModal() {
        if (modal) {
            modal.hidden = true;
        }
    }

    listBox.addEventListener('click', async function (e) {
        const readId = e.target.getAttribute('data-read');
        const editId = e.target.getAttribute('data-edit');
        const delId = e.target.getAttribute('data-del');

        if (readId) {
            await fetch(apiUrl('/api/training/' + readId + '/read'), {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            await loadTraining();
        } else if (editId && canManage) {
            const found = sessions.find(function (s) {
                return String(s.id) === String(editId);
            });
            if (found) {
                openModal(found);
            }
        } else if (delId && canManage) {
            const res = await fetch(apiUrl('/api/training/' + delId), {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            if (res.ok) {
                await loadTraining();
            }
        }
    });

    if (canManage) {
        document.getElementById('openTrainingModalBtn')
            ?.addEventListener('click', function () {
                openModal(null);
            });
        document.getElementById('closeTrModalBtn')
            ?.addEventListener('click', closeModal);
        document.getElementById('cancelTrModalBtn')
            ?.addEventListener('click', closeModal);

        form?.addEventListener('submit', async function (e) {
            e.preventDefault();
            showAlert('');
            const id = document.getElementById('trIdInput').value;
            const url = id ? apiUrl('/api/training/' + id) : apiUrl('/api/training');
            const method = id ? 'PUT' : 'POST';

            const res = await fetch(url, {
                method: method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    title: document.getElementById('trTitleInput').value.trim(),
                    starts_at: document.getElementById('trStartsAtInput').value,
                    coach_name: document.getElementById('trCoachInput').value.trim(),
                    location: document.getElementById('trLocationInput').value.trim(),
                    status: document.getElementById('trStatusInput').value,
                    notes: document.getElementById('trNotesInput').value.trim(),
                }),
            });
            const data = await res.json();
            if (!res.ok) {
                showAlert(data.message || 'Could not save training session.');
                return;
            }
            closeModal();
            await loadTraining();
        });
    }

    loadTraining();
})();
