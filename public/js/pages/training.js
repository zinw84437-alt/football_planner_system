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
  const markAllBtn = document.getElementById('markAllTrainingReadBtn');

  const detailModal = document.getElementById('trainingDetailModal');
  const detailTitle = document.getElementById('trDetailTitle');
  const detailBody = document.getElementById('trDetailBody');
  const detailMarkReadBtn = document.getElementById('trDetailMarkReadBtn');

  let sessions = [];
  let activeDetailId = null;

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
    if (status === 'completed') {
      return t('Completed', 'ပြီးစီးပြီး');
    }
    if (status === 'cancelled') {
      return t('Cancelled', 'ဖျက်သိမ်းပြီး');
    }
    return t('Scheduled', 'စီစဉ်ထားပြီး');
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
    const unread = counts.unread ?? 0;
    document.getElementById('trTotal').textContent = counts.total ?? 0;
    document.getElementById('trScheduled').textContent = counts.scheduled ?? 0;
    document.getElementById('trCompleted').textContent = counts.completed ?? 0;
    document.getElementById('trUnread').textContent = unread;
    if (markAllBtn) {
      markAllBtn.hidden = unread <= 0;
    }
  }

  function renderSessions() {
    if (!sessions.length) {
      listBox.innerHTML =
        '<article class="tr-card"><p class="tr-meta">'
        + escapeHtml(t(
          'No training sessions scheduled yet.',
          'လေ့ကျင့်ရေး အစီအစဉ် မရှိသေးပါ။'
        ))
        + '</p></article>';
      return;
    }

    listBox.innerHTML = sessions.map(function (s) {
      const statusCls = 'tr-status-' + escapeHtml(s.status || 'scheduled');
      const statusLabel = translateStatus(s.status || 'scheduled');
      const unreadBadge = !s.is_read
        ? '<span class="tr-unread-dot">' + escapeHtml(t('New', 'အသစ်')) + '</span>'
        : '';
      const detailBtn = '<button type="button" class="btn-sm" data-detail="' + s.id + '">'
        + escapeHtml(t('Details', 'အသေးစိတ်')) + '</button>';
      const readBtn = !s.is_read
        ? '<button type="button" class="btn-sm" data-read="' + s.id + '">'
          + escapeHtml(t('Mark Read', 'ဖတ်ပြီး')) + '</button>'
        : '';
      const manageBtns = canManage
        ? '<button type="button" class="btn-sm" data-edit="' + s.id + '">'
          + escapeHtml(t('Edit', 'ပြင်ရန်')) + '</button>'
          + '<button type="button" class="btn-danger-sm" data-del="' + s.id + '">'
          + escapeHtml(t('Delete', 'ဖျက်ရန်')) + '</button>'
        : '';

      return '<article class="tr-card">'
        + '<div class="tr-card-head">'
        + '<h3>' + escapeHtml(s.title) + ' ' + unreadBadge + '</h3>'
        + '<span class="tr-badge ' + statusCls + '">' + escapeHtml(statusLabel) + '</span>'
        + '</div>'
        + '<p class="tr-meta">🕒 ' + escapeHtml(s.starts_at)
        + ' • 📍 ' + escapeHtml(s.location || 'Main Pitch') + '</p>'
        + '<p class="tr-meta">👤 ' + escapeHtml(t('Coach', 'နည်းပြ')) + ': '
        + escapeHtml(s.coach_name || 'Staff') + '</p>'
        + '<p class="tr-notes">' + escapeHtml(
          s.notes || t('Standard tactical & fitness drill.', 'ပုံမှန် လေ့ကျင့်ခန်း အစီအစဉ်')
        ) + '</p>'
        + '<div class="tr-card-actions">' + detailBtn + readBtn + manageBtns + '</div>'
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
        throw new Error(payload.message || t('Failed to load training plans.', 'လေ့ကျင့်ရေးအချက်အလက် ဖတ်မရပါ။'));
      }
      sessions = payload.data.sessions || [];
      updateCounts(payload.data.counts || {});
      renderSessions();
    } catch (err) {
      showAlert(err.message);
    }
  }

  function openDetailModal(item) {
    if (!detailModal || !item) {
      return;
    }
    activeDetailId = item.id;
    detailTitle.textContent = item.title || t('Training Details', 'လေ့ကျင့်ရေး အသေးစိတ်');
    detailBody.innerHTML =
      '<div class="tr-detail-row"><span>' + escapeHtml(t('Team', 'အသင်း')) + '</span><strong>'
      + escapeHtml(item.team_name || 'Phoenix F.C') + '</strong></div>'
      + '<div class="tr-detail-row"><span>' + escapeHtml(t('Coach', 'နည်းပြ')) + '</span><strong>'
      + escapeHtml(item.coach_name || 'Staff') + '</strong></div>'
      + '<div class="tr-detail-row"><span>' + escapeHtml(t('Starts At', 'စတင်မည့်အချိန်')) + '</span><strong>'
      + escapeHtml(item.starts_at || '-') + '</strong></div>'
      + '<div class="tr-detail-row"><span>' + escapeHtml(t('Location', 'နေရာ')) + '</span><strong>'
      + escapeHtml(item.location || 'Main Pitch') + '</strong></div>'
      + '<div class="tr-detail-row"><span>' + escapeHtml(t('Status', 'အခြေအနေ')) + '</span><strong>'
      + escapeHtml(translateStatus(item.status || 'scheduled')) + '</strong></div>'
      + '<div class="tr-detail-notes">'
      + escapeHtml(item.notes || t('Standard tactical & fitness drill.', 'ပုံမှန် လေ့ကျင့်ခန်း အစီအစဉ်'))
      + '</div>';
    if (detailMarkReadBtn) {
      detailMarkReadBtn.hidden = !!item.is_read;
    }
    detailModal.hidden = false;
  }

  function closeDetailModal() {
    if (detailModal) {
      detailModal.hidden = true;
      activeDetailId = null;
    }
  }

  function openModal(item) {
    if (!modal) {
      return;
    }
    if (item) {
      document.getElementById('trModalTitle').textContent =
        t('Edit Training Session', 'လေ့ကျင့်ခန်း ပြင်ဆင်မည်');
      document.getElementById('trIdInput').value = item.id;
      document.getElementById('trTitleInput').value = item.title || '';
      document.getElementById('trStartsAtInput').value =
        String(item.starts_at || '').replace(' ', 'T').slice(0, 16);
      document.getElementById('trCoachInput').value = item.coach_name || '';
      document.getElementById('trLocationInput').value = item.location || '';
      document.getElementById('trStatusInput').value = item.status || 'scheduled';
      document.getElementById('trNotesInput').value = item.notes || '';
    } else {
      document.getElementById('trModalTitle').textContent =
        t('Add Training Session', 'လေ့ကျင့်ခန်း ထည့်မည်');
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

  async function markSingleRead(readId) {
    await fetch(apiUrl('/api/training/' + readId + '/read'), {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
    });
    await loadTraining();
  }

  markAllBtn?.addEventListener('click', async function () {
    await fetch(apiUrl('/api/training/mark-all-read'), {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
    });
    await loadTraining();
  });

  document.getElementById('closeTrDetailBtn')?.addEventListener('click', closeDetailModal);
  document.getElementById('okTrDetailBtn')?.addEventListener('click', closeDetailModal);
  detailMarkReadBtn?.addEventListener('click', async function () {
    if (activeDetailId) {
      await markSingleRead(activeDetailId);
      closeDetailModal();
    }
  });

  listBox.addEventListener('click', async function (e) {
    const detailBtn = e.target.closest('[data-detail]');
    const readBtn = e.target.closest('[data-read]');
    const editBtn = e.target.closest('[data-edit]');
    const delBtn = e.target.closest('[data-del]');

    if (detailBtn) {
      const found = sessions.find(function (s) {
        return String(s.id) === String(detailBtn.getAttribute('data-detail'));
      });
      if (found) {
        openDetailModal(found);
      }
    } else if (readBtn) {
      await markSingleRead(readBtn.getAttribute('data-read'));
    } else if (editBtn && canManage) {
      const found = sessions.find(function (s) {
        return String(s.id) === String(editBtn.getAttribute('data-edit'));
      });
      if (found) {
        openModal(found);
      }
    } else if (delBtn && canManage) {
      const res = await fetch(apiUrl('/api/training/' + delBtn.getAttribute('data-del')), {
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
        showAlert(data.message || t('Could not save training session.', 'သိမ်းဆည်း၍ မရပါ။'));
        return;
      }
      closeModal();
      await loadTraining();
    });
  }

  window.addEventListener('fp:languagechange', function () {
    renderSessions();
    if (activeDetailId && detailModal && !detailModal.hidden) {
      const activeItem = sessions.find(function (s) {
        return String(s.id) === String(activeDetailId);
      });
      if (activeItem) {
        openDetailModal(activeItem);
      }
    }
  });

  loadTraining();
})();
