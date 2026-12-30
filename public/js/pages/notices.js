(function () {
  const panel = document.getElementById('staffNoticesPanel');
  if (!panel) {
    return;
  }

  const baseUrl = (panel.dataset.baseUrl || '').replace(/\/+$/, '');
  const canManage = panel.dataset.canManage === '1';
  const currentRole = panel.dataset.userRole || '';
  const currentUserId = Number(panel.dataset.userId || 0);
  const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute('content') || '';

  const feed = document.getElementById('noticesFeed');
  const alertBox = document.getElementById('noticesAlert');
  const composeForm = document.getElementById('staffNoticeForm');
  const editIdInput = document.getElementById('noticeEditIdInput');
  const cancelEditBtn = document.getElementById('cancelNoticeEditBtn');
  const submitNoticeBtn = document.getElementById('submitNoticeBtn');

  const engModal = document.getElementById('noticeEngagementModal');
  const engTitle = document.getElementById('ntEngagementTitle');
  const engBody = document.getElementById('ntEngagementBody');

  let noticesCache = [];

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

  function showAlert(msg) {
    if (!msg) {
      alertBox.hidden = true;
      alertBox.textContent = '';
      return;
    }
    alertBox.textContent = msg;
    alertBox.hidden = false;
  }

  function translateAudience(aud) {
    if (aud === 'player') {
      return t('Players Only', 'ကစားသမားများ');
    }
    if (aud === 'all') {
      return t('All Members', 'အားလုံး');
    }
    return t('Whole Team', 'မိမိအသင်း');
  }

  function syncFormLabels() {
    const titleEl = document.getElementById('noticeTitleInput');
    const bodyEl = document.getElementById('noticeBodyInput');
    const lang = getLang();
    if (titleEl) {
      titleEl.placeholder = lang === 'en'
        ? (titleEl.dataset.placeholderEn || titleEl.placeholder)
        : (titleEl.dataset.placeholderMy || titleEl.placeholder);
    }
    if (bodyEl) {
      bodyEl.placeholder = lang === 'en'
        ? (bodyEl.dataset.placeholderEn || bodyEl.placeholder)
        : (bodyEl.dataset.placeholderMy || bodyEl.placeholder);
    }
    const isEditing = editIdInput && editIdInput.value !== '';
    if (submitNoticeBtn) {
      const span = submitNoticeBtn.querySelector('span');
      if (span) {
        span.textContent = isEditing
          ? t('Update Notice', 'ပြင်ဆင်သိမ်းဆည်းမည်')
          : t('Send Team Notice', 'ကြေညာချက် ပို့မည်');
      }
    }
  }

  function canModifyNotice(n) {
    if (!canManage) {
      return false;
    }
    if (currentRole === 'admin') {
      return true;
    }
    return currentUserId > 0 && Number(n.created_by || 0) === currentUserId;
  }

  function renderNotices(items) {
    if (!items.length) {
      feed.innerHTML = '<p class="notice-meta">'
        + escapeHtml(t('No team notices posted yet.', 'အသင်းကြေညာချက် မရှိသေးပါ။'))
        + '</p>';
      return;
    }

    feed.innerHTML = items.map(function (n) {
      const ackLabel = t('Acknowledged', 'သိရှိပြီး');
      const ackBtn = n.user_acknowledged
        ? '<span class="notice-ack-badge">✓ ' + escapeHtml(ackLabel)
          + ' (' + n.ack_count + ')</span>'
        : '<button type="button" class="btn-sm" data-ack="' + n.id + '">'
          + escapeHtml(t('Acknowledge', 'သိရှိပါပြီ')) + ' (' + n.ack_count + ')</button>';

      const engBtn = '<button type="button" class="btn-sm" data-engagement="' + n.id + '">'
        + escapeHtml(t('Engagement', 'တုံ့ပြန်မှု ကြည့်ရန်'))
        + ' (' + (n.replies?.length || 0) + ')</button>';

      const ownBtns = canModifyNotice(n)
        ? '<button type="button" class="btn-sm" data-edit-notice="' + n.id + '">'
          + escapeHtml(t('Edit', 'ပြင်ရန်')) + '</button>'
          + '<button type="button" class="btn-danger-sm" data-del-notice="' + n.id + '">'
          + escapeHtml(t('Delete', 'ဖျက်ရန်')) + '</button>'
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
        + ' · ' + escapeHtml(translateAudience(n.target_audience)) + '</span>'
        + '</div>'
        + '<p class="notice-body">' + escapeHtml(n.body) + '</p>'
        + '<div class="notice-actions">' + ackBtn + engBtn + ownBtns + '</div>'
        + '<div class="notice-replies">'
        + repliesHtml
        + '<form class="notice-reply-form" data-reply-form="' + n.id + '">'
        + '<input type="text" maxlength="500" placeholder="'
        + escapeHtml(t('Write a reply...', 'ပြန်စာ ရေးသားရန်...')) + '" required />'
        + '<button type="submit" class="btn-sm">'
        + escapeHtml(t('Reply', 'ပြန်စာပို့')) + '</button>'
        + '</form>'
        + '</div>'
        + '</article>';
    }).join('');
  }

  function openEngagementModal(n) {
    if (!engModal || !n) {
      return;
    }
    engTitle.textContent = (n.title || '') + ' — ' + t('Engagement', 'တုံ့ပြန်မှု မှတ်တမ်း');
    const ackUsers = n.acknowledged_users || [];
    const ackRowsHtml = ackUsers.length
      ? ackUsers.map(function (u) {
        return '<div class="nt-eng-row"><span>✓ ' + escapeHtml(u.user_name)
          + ' (' + escapeHtml(u.role) + ')</span><span class="notice-meta">'
          + escapeHtml(u.acknowledged_at || '') + '</span></div>';
      }).join('')
      : '<p class="notice-meta">' + escapeHtml(t('No acknowledgements yet.', 'သိရှိကြောင်း အတည်ပြုသူ မရှိသေးပါ။')) + '</p>';

    const replies = n.replies || [];
    const replyRowsHtml = replies.length
      ? replies.map(function (r) {
        return '<div class="nt-eng-row"><span><strong>' + escapeHtml(r.user_name)
          + ':</strong> ' + escapeHtml(r.reply_text) + '</span><span class="notice-meta">'
          + escapeHtml(r.created_at || '') + '</span></div>';
      }).join('')
      : '<p class="notice-meta">' + escapeHtml(t('No replies yet.', 'ပြန်စာ မရှိသေးပါ။')) + '</p>';

    engBody.innerHTML =
      '<div class="nt-eng-section">'
      + '<h4>' + escapeHtml(t('Seen / Acknowledged', 'ဖတ်ရှုအတည်ပြုပြီးသူများ')) + ' (' + ackUsers.length + ')</h4>'
      + ackRowsHtml
      + '</div>'
      + '<div class="nt-eng-section">'
      + '<h4>' + escapeHtml(t('Replies', 'ပြန်စာများ')) + ' (' + replies.length + ')</h4>'
      + replyRowsHtml
      + '</div>';
    engModal.hidden = false;
  }

  function closeEngagementModal() {
    if (engModal) {
      engModal.hidden = true;
    }
  }

  function resetEditState() {
    if (editIdInput) {
      editIdInput.value = '';
    }
    if (cancelEditBtn) {
      cancelEditBtn.hidden = true;
    }
    composeForm?.reset();
    syncFormLabels();
  }

  async function loadNotices() {
    showAlert('');
    try {
      const res = await fetch(apiUrl('/api/notices'), {
        headers: { Accept: 'application/json' },
      });
      const payload = await res.json();
      if (!res.ok) {
        throw new Error(payload.message || t('Failed to load notices.', 'ကြေညာချက်များ ဖတ်မရပါ။'));
      }
      noticesCache = payload.data || [];
      renderNotices(noticesCache);
    } catch (err) {
      showAlert(err.message);
    }
  }

  document.getElementById('closeNtModalBtn')?.addEventListener('click', closeEngagementModal);

  if (canManage && composeForm) {
    cancelEditBtn?.addEventListener('click', resetEditState);

    composeForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      showAlert('');
      const editId = editIdInput?.value || '';
      const url = editId ? apiUrl('/api/notices/' + editId) : apiUrl('/api/notices');
      const method = editId ? 'PUT' : 'POST';
      const activeScope = localStorage.getItem('football-planner-admin-scope') || 'varsity';

      const res = await fetch(url, {
        method: method,
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({
          title: document.getElementById('noticeTitleInput').value.trim(),
          body: document.getElementById('noticeBodyInput').value.trim(),
          target_audience: document.getElementById('noticeAudienceInput').value,
          scope: activeScope,
        }),
      });
      const data = await res.json();
      if (!res.ok) {
        showAlert(data.message || t('Failed to save notice.', 'သိမ်းဆည်း၍ မရပါ။'));
        return;
      }
      resetEditState();
      await loadNotices();
    });
  }

  feed.addEventListener('click', async function (e) {
    const ackBtn = e.target.closest('[data-ack]');
    const engBtn = e.target.closest('[data-engagement]');
    const editBtn = e.target.closest('[data-edit-notice]');
    const delBtn = e.target.closest('[data-del-notice]');

    if (ackBtn) {
      await fetch(apiUrl('/api/notices/' + ackBtn.getAttribute('data-ack') + '/acknowledge'), {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
      });
      await loadNotices();
    } else if (engBtn) {
      const target = noticesCache.find(function (item) {
        return String(item.id) === String(engBtn.getAttribute('data-engagement'));
      });
      if (target) {
        openEngagementModal(target);
      }
    } else if (editBtn && canManage) {
      const target = noticesCache.find(function (item) {
        return String(item.id) === String(editBtn.getAttribute('data-edit-notice'));
      });
      if (target) {
        editIdInput.value = String(target.id);
        document.getElementById('noticeTitleInput').value = target.title || '';
        document.getElementById('noticeBodyInput').value = target.body || '';
        document.getElementById('noticeAudienceInput').value = target.target_audience || 'team';
        if (cancelEditBtn) {
          cancelEditBtn.hidden = false;
        }
        syncFormLabels();
        composeForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    } else if (delBtn && canManage) {
      const res = await fetch(apiUrl('/api/notices/' + delBtn.getAttribute('data-del-notice')), {
        method: 'DELETE',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
      });
      if (!res.ok) {
        const data = await res.json().catch(function () { return {}; });
        showAlert(data.message || t('Could not delete notice.', 'ဖျက်၍ မရပါ။'));
        return;
      }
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

  window.addEventListener('fp:languagechange', function () {
    syncFormLabels();
    renderNotices(noticesCache);
  });

  syncFormLabels();
  loadNotices();
})();
