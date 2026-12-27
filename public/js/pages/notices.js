(function () {
    const panel = document.getElementById('staffNoticesPanel');
    if (!panel) {
        return;
    }

    const baseUrl = (panel.dataset.baseUrl || '').replace(/\/+$/, '');
    const canManage = panel.dataset.canManage === '1';
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content') || '';

    const feed = document.getElementById('noticesFeed');
    const alertBox = document.getElementById('noticesAlert');
    const composeForm = document.getElementById('staffNoticeForm');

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

    function renderNotices(items) {
        if (!items.length) {
            feed.innerHTML = '<p class="notice-meta">No team notices posted yet.</p>';
            return;
        }

        feed.innerHTML = items.map(function (n) {
            const ackBtn = n.user_acknowledged
                ? '<span class="notice-ack-badge">✓ Acknowledged (' + n.ack_count + ')</span>'
                : '<button type="button" class="btn-sm" data-ack="' + n.id + '">Acknowledge (' + n.ack_count + ')</button>';

            const delBtn = canManage
                ? '<button type="button" class="btn-danger-sm" data-del-notice="' + n.id + '">Delete</button>'
                : '';

            const repliesHtml = (n.replies || []).map(function (r) {
                return '<div class="notice-reply-line"><strong>'
                    + escapeHtml(r.user_name) + ':</strong> '
                    + escapeHtml(r.reply_text) + '</div>';
            }).join('');

            return '<article class="notice-item">'
                + '<div class="notice-item-head">'
                + '<h3>' + escapeHtml(n.title) + '</h3>'
                + '<span class="notice-meta">' + escapeHtml(n.author_name)
                + ' (' + escapeHtml(n.target_audience) + ')</span>'
                + '</div>'
                + '<p class="notice-body">' + escapeHtml(n.body) + '</p>'
                + '<div class="notice-actions">' + ackBtn + delBtn + '</div>'
                + '<div class="notice-replies">'
                + repliesHtml
                + '<form class="notice-reply-form" data-reply-form="' + n.id + '">'
                + '<input type="text" maxlength="500" placeholder="Reply to coach..." required />'
                + '<button type="submit" class="btn-sm">Reply</button>'
                + '</form>'
                + '</div>'
                + '</article>';
        }).join('');
    }

    async function loadNotices() {
        showAlert('');
        try {
            const res = await fetch(apiUrl('/api/notices'), {
                headers: { Accept: 'application/json' },
            });
            const payload = await res.json();
            if (!res.ok) {
                throw new Error(payload.message || 'Failed to load notices.');
            }
            renderNotices(payload.data || []);
        } catch (err) {
            showAlert(err.message);
        }
    }

    if (canManage && composeForm) {
        composeForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            showAlert('');
            const res = await fetch(apiUrl('/api/notices'), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    title: document.getElementById('noticeTitleInput').value.trim(),
                    body: document.getElementById('noticeBodyInput').value.trim(),
                    target_audience: document.getElementById('noticeAudienceInput').value,
                }),
            });
            const data = await res.json();
            if (!res.ok) {
                showAlert(data.message || 'Failed to publish notice.');
                return;
            }
            composeForm.reset();
            await loadNotices();
        });
    }

    feed.addEventListener('click', async function (e) {
        const ackId = e.target.getAttribute('data-ack');
        const delId = e.target.getAttribute('data-del-notice');
        if (ackId) {
            await fetch(apiUrl('/api/notices/' + ackId + '/acknowledge'), {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            await loadNotices();
        } else if (delId && canManage) {
            await fetch(apiUrl('/api/notices/' + delId), {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            await loadNotices();
        }
    });

    feed.addEventListener('submit', async function (e) {
        const form = e.target.closest('[data-reply-form]');
        if (!form) {
            return;
        }
        e.preventDefault();
        const noticeId = form.getAttribute('data-reply-form');
        const input = form.querySelector('input');
        const text = input?.value.trim();
        if (!text) {
            return;
        }
        const res = await fetch(apiUrl('/api/notices/' + noticeId + '/reply'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ reply_text: text }),
        });
        if (res.ok) {
            await loadNotices();
        }
    });

    loadNotices();
})();
