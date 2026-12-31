(function () {
  const root = document.getElementById('reportsApp');
  if (!root) {
    return;
  }

  const baseUrl = (root.dataset.baseUrl || '').replace(/\/+$/, '');
  const isAdmin = root.dataset.isAdmin === '1';
  const currentUserId = Number(root.dataset.userId || 0);
  const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute('content') || '';

  const alertBox = document.getElementById('reportsAlert');
  const listBox = document.getElementById('reportsList');
  const statusFilter = document.getElementById('rpStatusFilter');
  const categoryFilter = document.getElementById('rpCategoryFilter');
  const modal = document.getElementById('reportModal');
  const reportForm = document.getElementById('reportForm');

  let reports = [];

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

  function translateStatus(status) {
    if (status === 'ordered') {
      return t('Ordered', 'မှာယူပြီး');
    }
    if (status === 'ready') {
      return t('Ready', 'အဆင်သင့်ဖြစ်ပြီး');
    }
    return t('Needed', 'လိုအပ်ဆဲ');
  }

  function translateCategory(cat) {
    const map = {
      equipment: t('Equipment', 'ပစ္စည်းကိရိယာ'),
      medical: t('Medical', 'ဆေးဘက်ဆိုင်ရာ'),
      logistics: t('Logistics', 'သယ်ယူ/စီစဉ်မှု'),
      tactical: t('Tactical', 'နည်းဗျူဟာ'),
      other: t('Other', 'အခြား'),
    };
    return map[cat] || cat;
  }

  function translatePriority(pri) {
    if (pri === 'high') {
      return t('High', 'မြင့်');
    }
    if (pri === 'low') {
      return t('Low', 'နည်း');
    }
    return t('Medium', 'အလယ်အလတ်');
  }

  function syncStaticLabels() {
    const qtyEl = document.getElementById('rpQtyInput');
    if (qtyEl) {
      qtyEl.placeholder = getLang() === 'en'
        ? (qtyEl.dataset.placeholderEn || qtyEl.placeholder)
        : (qtyEl.dataset.placeholderMy || qtyEl.placeholder);
    }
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
    document.getElementById('rpTotal').textContent = counts.total ?? 0;
    document.getElementById('rpAdminUnseen').textContent =
      counts.admin_unseen ?? 0;
    document.getElementById('rpCoachUnread').textContent =
      counts.coach_unread ?? 0;
    document.getElementById('rpReady').textContent = counts.ready ?? 0;
  }

  function renderReports() {
    const st = statusFilter.value;
    const cat = categoryFilter.value;
    const filtered = reports.filter(function (r) {
      const matchStatus = st === 'all' || r.status === st;
      const matchCat = cat === 'all' || r.category === cat;
      return matchStatus && matchCat;
    });

    if (!filtered.length) {
      listBox.innerHTML =
        '<article class="rp-card"><p class="rp-meta">'
        + escapeHtml(t('No private reports found.', 'အစီရင်ခံစာ မတွေ့ပါ။'))
        + '</p></article>';
      return;
    }

    listBox.innerHTML = filtered.map(function (r) {
      const statusCls = 'rp-status-' + escapeHtml(r.status || 'needed');
      const unseenBadge = !r.admin_seen
        ? '<span class="rp-badge rp-unseen-badge">'
          + escapeHtml(t('New for Admin', 'Admin မဖတ်ရသေး')) + '</span>'
        : '';
      const coachUnreadBadge = r.coach_unread
        && Number(r.requested_by) === currentUserId
        ? '<span class="rp-badge rp-unread-badge">'
          + escapeHtml(t('Unread Reply', 'ပြန်စာအသစ်')) + '</span>'
        : '';

      const replyBox = r.admin_reply
        ? '<div class="rp-reply-box"><strong>'
          + escapeHtml(t('Admin Reply:', 'Admin ပြန်ကြားချက်:'))
          + '</strong> ' + escapeHtml(r.admin_reply) + '</div>'
        : '';

      const adminReviewHtml = isAdmin
        ? '<form class="rp-review-form" data-review-form="' + r.id + '">'
          + '<select name="status">'
          + '<option value="needed"' + (r.status === 'needed' ? ' selected' : '') + '>'
          + escapeHtml(t('Needed', 'လိုအပ်ဆဲ')) + '</option>'
          + '<option value="ordered"' + (r.status === 'ordered' ? ' selected' : '') + '>'
          + escapeHtml(t('Ordered', 'မှာယူပြီး')) + '</option>'
          + '<option value="ready"' + (r.status === 'ready' ? ' selected' : '') + '>'
          + escapeHtml(t('Ready', 'အဆင်သင့်ဖြစ်ပြီး')) + '</option>'
          + '</select>'
          + '<input type="text" name="admin_reply" value="'
          + escapeHtml(r.admin_reply || '')
          + '" placeholder="' + escapeHtml(t(
            'Inline reply to submitting coach...',
            'တင်ပြသည့်နည်းပြထံ ပြန်ကြားစာ ရေးရန်...'
          )) + '" />'
          + '<button type="submit" class="btn-sm">'
          + escapeHtml(t('Update & Reply', 'သိမ်းဆည်း/ပြန်ကြားမည်')) + '</button>'
          + '</form>'
        : '';

      const coachAckBtn = !isAdmin && r.coach_unread
        && Number(r.requested_by) === currentUserId
        ? '<button type="button" class="btn-sm" data-coach-read="' + r.id + '">'
          + escapeHtml(t('Mark Reply Read', 'ပြန်စာဖတ်ပြီးမှတ်မည်')) + '</button>'
        : '';

      const seenBtn = isAdmin && !r.admin_seen
        ? '<button type="button" class="btn-sm" data-admin-seen="' + r.id + '">'
          + escapeHtml(t('Mark Seen', 'မြင်ပြီးမှတ်မည်')) + '</button>'
        : '';

      const scopeBadge = '<span class="rp-badge">'
        + escapeHtml(r.competition_team_id
          ? t('Tournament', 'ပြိုင်ပွဲ')
          : t('Varsity Team', 'Varsity အသင်း'))
        + '</span>';

      return '<article class="rp-card">'
        + '<div class="rp-card-head">'
        + '<h3>' + escapeHtml(r.title) + '</h3>'
        + '<div class="rp-badges">'
        + scopeBadge + unseenBadge + coachUnreadBadge
        + '<span class="rp-badge ' + statusCls + '">'
        + escapeHtml(translateStatus(r.status || 'needed')) + '</span>'
        + '</div></div>'
        + '<p class="rp-meta">'
        + escapeHtml(t('Category', 'အမျိုးအစား')) + ': ' + escapeHtml(translateCategory(r.category))
        + ' • ' + escapeHtml(t('Priority', 'ဦးစားပေး')) + ': ' + escapeHtml(translatePriority(r.priority))
        + (r.quantity ? ' • ' + escapeHtml(t('Qty', 'အရေအတွက်')) + ': ' + escapeHtml(r.quantity) : '')
        + ' • ' + escapeHtml(t('Team', 'အသင်း')) + ': ' + escapeHtml(r.team_name || '-')
        + ' • ' + escapeHtml(t('Coach', 'နည်းပြ')) + ': ' + escapeHtml(r.coach_name || 'Coach') + '</p>'
        + (r.notes ? '<p class="rp-notes">' + escapeHtml(r.notes) + '</p>' : '')
        + replyBox
        + adminReviewHtml
        + '<div class="rp-card-actions">'
        + seenBtn + coachAckBtn
        + '<button type="button" class="btn-danger-sm" data-del-report="' + r.id + '">'
        + escapeHtml(t('Delete', 'ဖျက်ရန်')) + '</button>'
        + '</div></article>';
    }).join('');
  }

  async function loadReports() {
    showAlert('');
    try {
      const res = await fetch(apiUrl('/api/reports'), {
        headers: { Accept: 'application/json' },
      });
      const payload = await res.json();
      if (!res.ok) {
        throw new Error(payload.message || t('Failed to load reports.', 'အစီရင်ခံစာများ ဖတ်မရပါ။'));
      }
      reports = payload.data.reports || [];
      updateCounts(payload.data.counts || {});
      renderReports();
      window.dispatchEvent(new Event('planner:notifications-refresh'));
    } catch (err) {
      showAlert(err.message);
    }
  }

  statusFilter.addEventListener('change', renderReports);
  categoryFilter.addEventListener('change', renderReports);

  document.getElementById('openReportModalBtn')?.addEventListener('click', function () {
    reportForm.reset();
    syncStaticLabels();
    modal.hidden = false;
  });
  document.getElementById('closeRpModalBtn')?.addEventListener('click', function () {
    modal.hidden = true;
  });
  document.getElementById('cancelRpModalBtn')?.addEventListener('click', function () {
    modal.hidden = true;
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal && !modal.hidden) {
      modal.hidden = true;
    }
  });

  reportForm?.addEventListener('submit', async function (e) {
    e.preventDefault();
    showAlert('');
    const res = await fetch(apiUrl('/api/reports'), {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify({
        title: document.getElementById('rpTitleInput').value.trim(),
        category: document.getElementById('rpCategoryInput').value,
        priority: document.getElementById('rpPriorityInput').value,
        quantity: document.getElementById('rpQtyInput').value.trim(),
        notes: document.getElementById('rpNotesInput').value.trim(),
      }),
    });
    const data = await res.json();
    if (!res.ok) {
      showAlert(data.message || t('Failed to submit report.', 'တင်ပြ၍ မရပါ။'));
      return;
    }
    modal.hidden = true;
    await loadReports();
  });

  listBox.addEventListener('submit', async function (e) {
    const form = e.target.closest('[data-review-form]');
    if (!form || !isAdmin) {
      return;
    }
    e.preventDefault();
    const id = form.getAttribute('data-review-form');
    const status = form.querySelector('select[name="status"]').value;
    const reply = form.querySelector('input[name="admin_reply"]').value.trim();

    const res = await fetch(apiUrl('/api/reports/' + id + '/review'), {
      method: 'PUT',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify({ status: status, admin_reply: reply }),
    });
    if (res.ok) {
      await loadReports();
    }
  });

  listBox.addEventListener('click', async function (e) {
    const seenBtn = e.target.closest('[data-admin-seen]');
    const readBtn = e.target.closest('[data-coach-read]');
    const delBtn = e.target.closest('[data-del-report]');

    if (seenBtn && isAdmin) {
      await fetch(apiUrl('/api/reports/' + seenBtn.getAttribute('data-admin-seen') + '/seen'), {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
      });
      await loadReports();
    } else if (readBtn) {
      await fetch(apiUrl('/api/reports/' + readBtn.getAttribute('data-coach-read') + '/read'), {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
      });
      await loadReports();
    } else if (delBtn) {
      await fetch(apiUrl('/api/reports/' + delBtn.getAttribute('data-del-report')), {
        method: 'DELETE',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
      });
      await loadReports();
    }
  });

  window.addEventListener('fp:languagechange', function () {
    syncStaticLabels();
    renderReports();
  });
  if (typeof MutationObserver !== 'undefined') {
    new MutationObserver(function () {
      syncStaticLabels();
      renderReports();
    }).observe(document.documentElement, {
      attributes: true,
      attributeFilter: ['lang'],
    });
  }

  syncStaticLabels();
  loadReports();
})();
