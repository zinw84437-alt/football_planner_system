(function () {
  "use strict";

  var state = {
    users: [],
    players: [],
    competitionTeams: [],
    clubName: "Club Team",
    editingUser: null,
  };

  function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || "";
  }

  function showStatus(message, isError) {
    var box = document.getElementById("adminUsersStatus");
    if (!box) return;
    box.textContent = message;
    box.className = "status-msg " + (isError ? "is-error" : "is-success");
    box.hidden = false;
  }

  function toggleRoleFields() {
    var role = document.getElementById("userRole").value;
    document.getElementById("playerLinkGroup").hidden = role !== "player";
    document.getElementById("coachTeamGroup").hidden = role !== "coach";
  }

  function renderSelectOptions(editingUser, searchQuery) {
    var playerSel = document.getElementById("userPlayerId");
    var coachSel = document.getElementById("coachTeamRef");
    var query = (searchQuery || "").trim().toLowerCase();
    var selectedPlayerId = editingUser && editingUser.player_id
      ? String(editingUser.player_id)
      : playerSel.value;

    playerSel.innerHTML = '<option value="">-- Select Player --</option>';
    var matchedPlayers = state.players.filter(function (p) {
      if (!query) return true;
      var haystack = [
        p.full_name || "",
        p.shirt_number ? "#" + p.shirt_number : "",
        p.shirt_number ? String(p.shirt_number) : "",
        p.position || "",
      ].join(" ").toLowerCase();
      return haystack.indexOf(query) !== -1;
    });

    matchedPlayers.forEach(function (p) {
      var opt = document.createElement("option");
      opt.value = p.id;
      opt.textContent =
        p.full_name +
        (p.shirt_number ? " (#" + p.shirt_number + ")" : "") +
        (p.position ? " - " + p.position : "");
      playerSel.appendChild(opt);
    });

    if (editingUser && editingUser.player_id && editingUser.player_name) {
      var existsInAll = state.players.some(function (p) {
        return Number(p.id) === Number(editingUser.player_id);
      });
      var matchesOwnQuery = !query ||
        editingUser.player_name.toLowerCase().indexOf(query) !== -1;
      if (!existsInAll && matchesOwnQuery) {
        var ownOpt = document.createElement("option");
        ownOpt.value = editingUser.player_id;
        ownOpt.textContent = editingUser.player_name;
        playerSel.appendChild(ownOpt);
      }
    }

    if (selectedPlayerId) {
      playerSel.value = selectedPlayerId;
    }

    coachSel.innerHTML = "";
    var clubOpt = document.createElement("option");
    clubOpt.value = "club:1";
    clubOpt.textContent = state.clubName + " (Club Team)";
    coachSel.appendChild(clubOpt);

    state.competitionTeams.forEach(function (ct) {
      var opt = document.createElement("option");
      opt.value = "comp:" + ct.id;
      opt.textContent = ct.team_name + " (" + ct.competition_name + ")";
      coachSel.appendChild(opt);
    });
  }

  function formatLinkText(u) {
    if (u.role === "admin") {
      return "All Access";
    }
    if (u.role === "player") {
      return u.player_name ? u.player_name : "Unlinked";
    }
    if (u.coach_comp_team_name) {
      return u.coach_comp_team_name + " (" + (u.coach_comp_name || "Competition") + ")";
    }
    if (u.coach_team_id) {
      return state.clubName + " (Club)";
    }
    return "Unassigned";
  }

  function renderUsersTable() {
    var tbody = document.getElementById("usersTableBody");
    if (!state.users.length) {
      tbody.innerHTML = '<tr><td colspan="5">No accounts found.</td></tr>';
      return;
    }

    tbody.innerHTML = "";
    state.users.forEach(function (u) {
      var tr = document.createElement("tr");
      var isActive = Number(u.is_active) === 1;

      tr.innerHTML =
        "<td></td><td></td><td></td><td></td>" +
        '<td class="action-btns"></td>';

      tr.children[0].textContent = u.full_name;

      var roleSpan = document.createElement("span");
      roleSpan.className = "badge-role";
      roleSpan.textContent = u.role;
      tr.children[1].appendChild(roleSpan);

      tr.children[2].textContent = formatLinkText(u);

      var statusSpan = document.createElement("span");
      statusSpan.className = "badge-status " + (isActive ? "is-active" : "is-disabled");
      statusSpan.textContent = isActive ? "Active" : "Disabled";
      tr.children[3].appendChild(statusSpan);

      var actions = tr.children[4];

      var editBtn = document.createElement("button");
      editBtn.type = "button";
      editBtn.className = "btn-sm";
      editBtn.textContent = "Edit";
      editBtn.addEventListener("click", function () {
        startEdit(u);
      });

      var toggleBtn = document.createElement("button");
      toggleBtn.type = "button";
      toggleBtn.className = "btn-sm";
      toggleBtn.textContent = isActive ? "Disable" : "Enable";
      toggleBtn.addEventListener("click", function () {
        toggleUserStatus(u.id, !isActive);
      });

      var delBtn = document.createElement("button");
      delBtn.type = "button";
      delBtn.className = "btn-sm btn-danger";
      delBtn.textContent = "Delete";
      delBtn.addEventListener("click", function () {
        deleteUser(u.id);
      });

      actions.appendChild(editBtn);
      actions.appendChild(toggleBtn);
      actions.appendChild(delBtn);

      tbody.appendChild(tr);
    });
  }

  function resetPasswordVisibility() {
    var pwdInput = document.getElementById("userPassword");
    var toggleBtn = document.getElementById("toggleUserPassword");
    if (pwdInput) {
      pwdInput.type = "password";
    }
    if (toggleBtn) {
      toggleBtn.textContent = "Show";
      toggleBtn.setAttribute("aria-pressed", "false");
      toggleBtn.setAttribute("aria-label", "Show password");
    }
  }

  function startEdit(u) {
    state.editingUser = u;
    document.getElementById("editUserId").value = u.id;
    document.getElementById("userFullName").value = u.full_name;
    document.getElementById("userPassword").value = "";
    resetPasswordVisibility();
    document.getElementById("userRole").value = u.role;
    var searchInput = document.getElementById("playerPickerSearch");
    if (searchInput) {
      searchInput.value = "";
    }
    renderSelectOptions(u, "");
    toggleRoleFields();

    if (u.role === "player" && u.player_id) {
      document.getElementById("userPlayerId").value = u.player_id;
    }
    if (u.role === "coach") {
      var ref = u.coach_competition_team_id
        ? "comp:" + u.coach_competition_team_id
        : "club:1";
      document.getElementById("coachTeamRef").value = ref;
    }

    document.getElementById("userFormTitle").textContent = "Edit Account";
    document.getElementById("cancelEditBtn").hidden = false;
  }

  function resetForm() {
    state.editingUser = null;
    document.getElementById("adminUserForm").reset();
    resetPasswordVisibility();
    document.getElementById("editUserId").value = "";
    document.getElementById("userFormTitle").textContent = "Create Account";
    document.getElementById("cancelEditBtn").hidden = true;
    var searchInput = document.getElementById("playerPickerSearch");
    if (searchInput) {
      searchInput.value = "";
    }
    renderSelectOptions(null, "");
    toggleRoleFields();
  }

  async function loadManageData() {
    var res = await fetch("/api/admin/users", {
      headers: { "Accept": "application/json" },
    });
    if (!res.ok) return;
    var data = await res.json();
    state.users = data.users || [];
    state.players = data.players || [];
    state.competitionTeams = data.competition_teams || [];
    state.clubName = data.club_name || "Club Team";
    renderSelectOptions(state.editingUser, "");
    renderUsersTable();
  }

  async function toggleUserStatus(id, nextActive) {
    var res = await fetch("/api/admin/users/" + id + "/status", {
      method: "PATCH",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "X-CSRF-TOKEN": getCsrf(),
      },
      body: JSON.stringify({ is_active: nextActive }),
    });
    var data = await res.json();
    if (!res.ok) {
      showStatus(data.message || "Could not update status.", true);
      return;
    }
    showStatus("Account status updated.", false);
    loadManageData();
  }

  async function deleteUser(id) {
    var res = await fetch("/api/admin/users/" + id, {
      method: "DELETE",
      headers: {
        "Accept": "application/json",
        "X-CSRF-TOKEN": getCsrf(),
      },
    });
    var data = await res.json();
    if (!res.ok) {
      showStatus(data.message || "Could not delete account.", true);
      return;
    }
    showStatus("Account deleted.", false);
    loadManageData();
  }

  document.addEventListener("DOMContentLoaded", function () {
    toggleRoleFields();
    loadManageData();

    document.getElementById("userRole").addEventListener("change", toggleRoleFields);
    document.getElementById("cancelEditBtn").addEventListener("click", resetForm);

    var playerSearchInput = document.getElementById("playerPickerSearch");
    if (playerSearchInput) {
      playerSearchInput.addEventListener("input", function () {
        renderSelectOptions(state.editingUser, playerSearchInput.value);
      });
    }

    var togglePwdBtn = document.getElementById("toggleUserPassword");
    if (togglePwdBtn) {
      togglePwdBtn.addEventListener("click", function () {
        var pwdInput = document.getElementById("userPassword");
        if (!pwdInput) return;
        var show = pwdInput.type === "password";
        pwdInput.type = show ? "text" : "password";
        togglePwdBtn.textContent = show ? "Hide" : "Show";
        togglePwdBtn.setAttribute("aria-pressed", show ? "true" : "false");
        togglePwdBtn.setAttribute("aria-label", show ? "Hide password" : "Show password");
      });
    }

    document.getElementById("adminUserForm").addEventListener("submit", async function (e) {
      e.preventDefault();
      var editId = document.getElementById("editUserId").value;
      var role = document.getElementById("userRole").value;
      var payload = {
        full_name: document.getElementById("userFullName").value,
        password: document.getElementById("userPassword").value,
        role: role,
        player_id: role === "player" ? (document.getElementById("userPlayerId").value || null) : null,
        coach_team_ref: role === "coach" ? document.getElementById("coachTeamRef").value : null,
      };

      var url = editId ? "/api/admin/users/" + editId : "/api/admin/users";
      var method = editId ? "PUT" : "POST";

      var res = await fetch(url, {
        method: method,
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-CSRF-TOKEN": getCsrf(),
        },
        body: JSON.stringify(payload),
      });

      var data = await res.json();
      if (!res.ok) {
        showStatus(data.message || "Could not save account.", true);
        return;
      }

      showStatus(editId ? "Account updated." : "Account created.", false);
      resetForm();
      loadManageData();
    });
  });
})();
