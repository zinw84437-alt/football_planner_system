(function () {
  const root = document.getElementById('profileApp');
  if (!root) {
    return;
  }

  const baseUrl = (root.dataset.baseUrl || '').replace(/\/+$/, '');
  const homeUrl = root.dataset.homeUrl || apiUrl('/');
  const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute('content') || '';

  const alertBox = document.getElementById('profileAlert');
  const successBox = document.getElementById('profileSuccess');
  const profileForm = document.getElementById('profileForm');
  const avatarForm = document.getElementById('avatarForm');

  function apiUrl(path) {
    const normalized = path.startsWith('/') ? path : '/' + path;
    return baseUrl + normalized;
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

  profileForm?.addEventListener('submit', async function (e) {
    e.preventDefault();
    showAlert('');
    const newPass = document.getElementById('pfNewPassword').value;
    const body = {
      full_name: document.getElementById('pfFullName').value.trim(),
      bio: document.getElementById('pfBio').value.trim(),
    };
    if (newPass) {
      body.new_password = newPass;
    }

    const res = await fetch(apiUrl('/api/profile'), {
      method: 'PUT',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify(body),
    });
    const data = await res.json();
    if (!res.ok) {
      const firstErr = data.errors
        ? Object.values(data.errors)[0][0]
        : null;
      showAlert(firstErr || data.message || 'Could not save profile.');
      return;
    }
    document.getElementById('pfNewPassword').value = '';
    showSuccess('Profile updated successfully.');
    setTimeout(function () {
      window.location.href = homeUrl;
    }, 800);
  });

  avatarForm?.addEventListener('submit', async function (e) {
    e.preventDefault();
    showAlert('');
    const fileInput = document.getElementById('avatarInput');
    if (!fileInput.files || !fileInput.files.length) {
      return;
    }
    const formData = new FormData();
    formData.append('avatar', fileInput.files[0]);

    const res = await fetch(apiUrl('/api/profile/avatar'), {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: formData,
    });
    const data = await res.json();
    if (!res.ok) {
      const firstErr = data.errors
        ? Object.values(data.errors)[0][0]
        : null;
      showAlert(firstErr || data.message || 'Upload failed.');
      return;
    }
    const preview = document.getElementById('pfAvatarPreview');
    const fallback = document.getElementById('pfAvatarFallback');
    if (preview && data.data?.profile_image) {
      preview.src = apiUrl('/' + data.data.profile_image);
      preview.hidden = false;
    }
    if (fallback) {
      fallback.hidden = true;
    }
    showSuccess('Profile avatar updated.');
  });
})();
