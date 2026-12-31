(function () {
  "use strict";

  var state = {
    canManage: false,
    competitions: [],
    selectedId: 0,
    selectedTeamId: 0,
    modalTeamId: 0,
    teams: [],
    matches: [],
    coaches: [],
    squadPlayers: [],
    availablePlayers: [],
  };

  function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || "";
  }

  function apiUrl(path) {
    var base = document.querySelector('meta[name="app-base-url"]')?.content || "";
    return base.replace(/\/$/, "") + path;
  }

  function isBurmese() {
    return (document.documentElement.lang || "").toLowerCase().indexOf("my") === 0 ||
      localStorage.getItem("fp_lang") === "my";
  }

  function showStatus(msg, isError) {
    var box = document.getElementById("compStatus");
    if (!box) return;
    box.textContent = msg;
    box.className = "status-msg " + (isError ? "is-error" : "is-success");
    box.hidden = false;
  }

  function showModalStatus(msg, isError) {
    var box = document.getElementById("rosterModalStatus");
    if (!box) return;
    box.textContent = msg;
    box.className = "status-msg " + (isError ? "is-error" : "is-success");
    box.hidden = false;
  }

  function renderCompetitionSelect() {
    var sel = document.getElementById("competitionSelect");
    if (!sel) return;
    sel.innerHTML = "";
    if (!state.competitions.length) {
      sel.innerHTML = '<option value="">-- No competitions yet --</option>';
      return;
    }
    state.competitions.forEach(function (c) {
      var opt = document.createElement("option");
      opt.value = c.id;
      var dates = c.starts_on
        ? " [" + c.starts_on + (c.ends_on ? " ~ " + c.ends_on : "") + "]"
        : "";
      opt.textContent = c.name + (c.season ? " (" + c.season + ")" : "") + dates;
      if (Number(c.id) === Number(state.selectedId)) {
        opt.selected = true;
      }
      sel.appendChild(opt);
    });
  }

  function formatSquadBtnLabel(count) {
    if (isBurmese()) {
      return "👥 " + count + " ဦး";
    }
    return "👥 " + count + (count === 1 ? " Player" : " Players");
  }

  function renderTeams() {
    var tbody = document.getElementById("teamsTableBody");
    var teamSel = document.getElementById("assignTeamSelect");

    if (teamSel) {
      teamSel.innerHTML = '<option value="">-- Select Team --</option>';
      state.teams.forEach(function (t) {
        var opt = document.createElement("option");
        opt.value = t.id;
        opt.textContent = t.team_name + (t.group_name ? " (" + t.group_name + ")" : "");
        if (Number(t.id) === Number(state.selectedTeamId)) {
          opt.selected = true;
        }
        teamSel.appendChild(opt);
      });
      if (!state.teams.some(function (t) { return Number(t.id) === Number(state.selectedTeamId); })) {
        state.selectedTeamId = state.teams.length ? Number(state.teams[0].id) : 0;
        if (state.selectedTeamId) {
          teamSel.value = state.selectedTeamId;
        }
      }
    }

    var coachSel = document.getElementById("teamCoachSelect");
    if (coachSel) {
      coachSel.innerHTML = '<option value="">Coach (optional)</option>';
      state.coaches.forEach(function (c) {
        var opt = document.createElement("option");
        opt.value = c.id;
        opt.textContent = c.full_name;
        coachSel.appendChild(opt);
      });
    }

    ["singleHomeTeam", "singleAwayTeam"].forEach(function (selId) {
      var sel = document.getElementById(selId);
      if (!sel) return;
      sel.innerHTML = '<option value="">-- Select Team --</option>';
      state.teams.forEach(function (t) {
        var opt = document.createElement("option");
        opt.value = t.id;
        opt.textContent = t.team_name;
        sel.appendChild(opt);
      });
    });

    if (!tbody) return;
    if (!state.teams.length) {
      var cols = state.canManage ? 5 : 4;
      tbody.innerHTML = '<tr><td colspan="' + cols + '">No teams yet.</td></tr>';
      return;
    }

    tbody.innerHTML = "";
    state.teams.forEach(function (t) {
      var tr = document.createElement("tr");
      var tdName = document.createElement("td");
      tdName.textContent = t.team_name;

      var tdGroup = document.createElement("td");
      if (t.group_name) {
        var groupBadge = document.createElement("span");
        groupBadge.className = "comp-group-badge";
        groupBadge.textContent = t.group_name;
        tdGroup.appendChild(groupBadge);
      } else {
        tdGroup.textContent = "-";
      }

      var tdCoach = document.createElement("td");
      tdCoach.textContent = t.coach_name || "-";

      var tdSquad = document.createElement("td");
      var teamCount = state.squadPlayers.filter(function (sp) {
        return Number(sp.competition_team_id) === Number(t.id);
      }).length;
      var squadBtn = document.createElement("button");
      squadBtn.type = "button";
      squadBtn.className = "btn-sm comp-squad-btn";
      squadBtn.textContent = formatSquadBtnLabel(teamCount);
      squadBtn.addEventListener("click", function () {
        openRosterModal(t.id);
      });
      tdSquad.appendChild(squadBtn);

      tr.appendChild(tdName);
      tr.appendChild(tdGroup);
      tr.appendChild(tdCoach);
      tr.appendChild(tdSquad);

      if (state.canManage) {
        var tdAct = document.createElement("td");
        var actWrap = document.createElement("div");
        actWrap.className = "comp-btn-row";

        var editBtn = document.createElement("button");
        editBtn.type = "button";
        editBtn.className = "btn-sm";
        editBtn.textContent = "Edit";
        editBtn.addEventListener("click", function () {
          startEditTeam(t);
        });

        var delBtn = document.createElement("button");
        delBtn.type = "button";
        delBtn.className = "btn-sm btn-danger";
        delBtn.textContent = "Delete";
        delBtn.addEventListener("click", function () {
          deleteTeam(t.id);
        });

        actWrap.appendChild(editBtn);
        actWrap.appendChild(delBtn);
        tdAct.appendChild(actWrap);
        tr.appendChild(tdAct);
      }

      tbody.appendChild(tr);
    });
  }

  function renderRosterModal() {
    var modal = document.getElementById("teamRosterModal");
    var titleEl = document.getElementById("rosterModalTitle");
    var tbody = document.getElementById("rosterModalBody");
    if (!modal || !tbody || !state.modalTeamId) return;

    var team = state.teams.find(function (t) {
      return Number(t.id) === Number(state.modalTeamId);
    });
    if (!team) {
      closeRosterModal();
      return;
    }

    var players = state.squadPlayers.filter(function (sp) {
      return Number(sp.competition_team_id) === Number(state.modalTeamId);
    });

    if (titleEl) {
      titleEl.textContent =
        team.team_name +
        (team.group_name ? " (" + team.group_name + ")" : "") +
        " — " +
        players.length +
        (isBurmese() ? " ဦး" : (players.length === 1 ? " Player" : " Players"));
    }

    tbody.innerHTML = "";
    if (!players.length) {
      var cols = state.canManage ? 3 : 2;
      tbody.innerHTML = '<tr><td colspan="' + cols + '" class="muted-text">No players in this team yet.</td></tr>';
      return;
    }

    players.forEach(function (sp, idx) {
      var tr = document.createElement("tr");
      var tdIdx = document.createElement("td");
      tdIdx.textContent = String(idx + 1);

      var tdName = document.createElement("td");
      tdName.textContent = sp.full_name || "-";

      tr.appendChild(tdIdx);
      tr.appendChild(tdName);

      if (state.canManage) {
        var tdAct = document.createElement("td");
        var wrap = document.createElement("div");
        wrap.className = "comp-btn-row";

        var editBtn = document.createElement("button");
        editBtn.type = "button";
        editBtn.className = "btn-sm";
        editBtn.textContent = "Edit";
        editBtn.addEventListener("click", function () {
          startModalEditPlayer(sp);
        });

        var delBtn = document.createElement("button");
        delBtn.type = "button";
        delBtn.className = "btn-sm btn-danger";
        delBtn.textContent = "Delete";
        delBtn.addEventListener("click", function () {
          removeSquadPlayer(sp.id, true);
        });

        wrap.appendChild(editBtn);
        wrap.appendChild(delBtn);
        tdAct.appendChild(wrap);
        tr.appendChild(tdAct);
      }

      tbody.appendChild(tr);
    });
  }

  function openRosterModal(teamId) {
    state.modalTeamId = Number(teamId) || 0;
    resetModalPlayerForm();
    var box = document.getElementById("rosterModalStatus");
    if (box) box.hidden = true;
    renderRosterModal();
    var modal = document.getElementById("teamRosterModal");
    if (modal) modal.hidden = false;
  }

  function closeRosterModal() {
    state.modalTeamId = 0;
    resetModalPlayerForm();
    var modal = document.getElementById("teamRosterModal");
    if (modal) modal.hidden = true;
  }

  function resetModalPlayerForm() {
    var editInput = document.getElementById("modalEditAssignId");
    var nameInput = document.getElementById("modalPlayerNameInput");
    var cancelBtn = document.getElementById("modalPlayerCancelBtn");
    if (editInput) editInput.value = "";
    if (nameInput) {
      nameInput.value = "";
      nameInput.disabled = false;
    }
    if (cancelBtn) cancelBtn.hidden = true;
  }

  function startModalEditPlayer(sp) {
    var editInput = document.getElementById("modalEditAssignId");
    var nameInput = document.getElementById("modalPlayerNameInput");
    var cancelBtn = document.getElementById("modalPlayerCancelBtn");
    if (editInput) editInput.value = sp.id;
    var isCustom = sp.player_team_id === null || sp.player_team_id === undefined;
    if (nameInput) {
      nameInput.value = sp.full_name || "";
      nameInput.disabled = !isCustom;
      if (isCustom) nameInput.focus();
    }
    if (cancelBtn) cancelBtn.hidden = false;
  }

  function renderSchoolPlayersDatalist() {
    var list = document.getElementById("schoolPlayersDatalist");
    if (!list) return;
    list.innerHTML = "";
    state.availablePlayers.forEach(function (p) {
      var opt = document.createElement("option");
      opt.value = p.full_name;
      list.appendChild(opt);
    });
  }

  function renderRulesSummary(comp) {
    var box = document.getElementById("compRulesSummary");
    if (!box) return;
    var rules = {};
    try {
      rules = comp && comp.rules_json ? JSON.parse(comp.rules_json) : {};
    } catch (_e) {
      rules = {};
    }

    if (!comp || !comp.rules_json) {
      box.innerHTML = '<p class="muted-text">No rules published yet.</p>';
      return;
    }

    box.innerHTML = "";
    if (rules.points_win != null || rules.points_draw != null || rules.points_loss != null) {
      var pts = document.createElement("div");
      pts.textContent =
        "Win: " + (rules.points_win != null ? rules.points_win : "-") +
        " · Draw: " + (rules.points_draw != null ? rules.points_draw : "-") +
        " · Loss: " + (rules.points_loss != null ? rules.points_loss : "-");
      box.appendChild(pts);
    }

    if (rules.tie_breakers) {
      var tb = document.createElement("div");
      tb.textContent = "Tie-breakers: " + rules.tie_breakers;
      box.appendChild(tb);
    }

    if (rules.card_yellow_pts != null || rules.card_red_pts != null) {
      var cards = document.createElement("div");
      cards.textContent =
        "Fair-play deduction: Yellow -" + (rules.card_yellow_pts != null ? rules.card_yellow_pts : "-") +
        " / Red -" + (rules.card_red_pts != null ? rules.card_red_pts : "-");
      box.appendChild(cards);
    }

    if (rules.rules_text) {
      var notes = document.createElement("div");
      notes.className = "muted-text";
      notes.textContent = rules.rules_text;
      box.appendChild(notes);
    }
  }

  function formatMatchLabel(val) {
    var map = {
      group: "Group",
      knockout: "Knockout",
      third_place: "3rd Place",
      final: "Final",
      scheduled: "Scheduled",
      completed: "Completed",
      cancelled: "Cancelled"
    };
    return map[val] || (val ? String(val).charAt(0).toUpperCase() + String(val).slice(1) : "-");
  }

  function renderCompMatches() {
    var tbody = document.getElementById("compMatchesTableBody");
    if (!tbody) return;
    if (!state.matches.length) {
      tbody.innerHTML = '<tr><td colspan="5">No matches scheduled in this competition yet.</td></tr>';
      return;
    }
    tbody.innerHTML = "";
    state.matches.forEach(function (m) {
      var tr = document.createElement("tr");
      tr.innerHTML = "<td></td><td></td><td></td><td></td><td></td>";
      tr.children[0].textContent = formatMatchLabel(m.stage || "group") + (m.group_name ? " · " + m.group_name : "");
      var score = m.home_score !== null && m.away_score !== null
        ? " (" + m.home_score + " - " + m.away_score + ")"
        : "";
      tr.children[1].textContent = (m.home_team || "TBD") + " vs " + (m.away_team || "TBD") + score;
      tr.children[2].textContent = m.kickoff || "-";
      tr.children[3].textContent = m.venue || "-";
      tr.children[4].textContent = formatMatchLabel(m.status || "scheduled");
      tbody.appendChild(tr);
    });
  }

  async function loadData(compId) {
    var url = apiUrl("/api/competitions" + (compId ? "?id=" + compId : ""));
    var res = await fetch(url, { headers: { "Accept": "application/json" } });
    if (!res.ok) return;
    var data = await res.json();
    state.competitions = data.competitions || [];
    state.selectedId = data.selected ? Number(data.selected.id) : 0;
    state.teams = data.teams || [];
    state.matches = data.matches || [];
    state.coaches = data.coaches || [];
    state.squadPlayers = data.squad_players || [];
    state.availablePlayers = data.available_players || [];

    renderCompetitionSelect();
    var statusSel = document.getElementById("compQuickStatus");
    if (statusSel && data.selected) {
      statusSel.value = data.selected.status || "planning";
    }
    fillRulesForm(data.selected || null);
    renderRulesSummary(data.selected || null);
    renderTeams();
    renderSchoolPlayersDatalist();
    renderCompMatches();
    if (state.modalTeamId) {
      renderRosterModal();
    }
  }

  function startEditCompetition(comp) {
    if (!comp) return;
    document.getElementById("compEditId").value = comp.id;
    document.getElementById("compName").value = comp.name || "";
    document.getElementById("compSeason").value = comp.season || "";
    document.getElementById("compFormat").value = comp.format || "round_robin";
    document.getElementById("compStatusSelect").value = comp.status || "planning";
    document.getElementById("compVenue").value = comp.venue || "";
    document.getElementById("compStartsOn").value = comp.starts_on || "";
    document.getElementById("compEndsOn").value = comp.ends_on || "";
    var heading = document.getElementById("compFormHeading");
    if (heading) heading.textContent = "Edit Competition";
    var cancelBtn = document.getElementById("compCancelEditBtn");
    if (cancelBtn) cancelBtn.hidden = false;
  }

  function resetCompetitionForm() {
    var form = document.getElementById("createCompetitionForm");
    if (form) form.reset();
    var editId = document.getElementById("compEditId");
    if (editId) editId.value = "";
    var heading = document.getElementById("compFormHeading");
    if (heading) heading.textContent = "Create School Competition";
    var cancelBtn = document.getElementById("compCancelEditBtn");
    if (cancelBtn) cancelBtn.hidden = true;
  }

  function startEditTeam(t) {
    document.getElementById("teamEditId").value = t.id;
    document.getElementById("teamNameInput").value = t.team_name || "";
    document.getElementById("teamGroupInput").value = t.group_name || "";
    var coachSel = document.getElementById("teamCoachSelect");
    if (coachSel) coachSel.value = t.coach_id ? String(t.coach_id) : "";
    var btn = document.getElementById("teamSubmitBtn");
    if (btn) btn.textContent = "Update Team";
    var cancelBtn = document.getElementById("teamCancelBtn");
    if (cancelBtn) cancelBtn.hidden = false;
  }

  function resetTeamForm() {
    var form = document.getElementById("addTeamForm");
    if (form) form.reset();
    var editId = document.getElementById("teamEditId");
    if (editId) editId.value = "";
    var btn = document.getElementById("teamSubmitBtn");
    if (btn) btn.textContent = "Add Team";
    var cancelBtn = document.getElementById("teamCancelBtn");
    if (cancelBtn) cancelBtn.hidden = true;
  }

  function fillRulesForm(comp) {
    var form = document.getElementById("compRulesForm");
    if (!form) return;
    var rules = {};
    try {
      rules = comp && comp.rules_json ? JSON.parse(comp.rules_json) : {};
    } catch (_e) {
      rules = {};
    }
    document.getElementById("ruleWinPts").value =
      rules.points_win != null ? rules.points_win : "";
    document.getElementById("ruleDrawPts").value =
      rules.points_draw != null ? rules.points_draw : "";
    document.getElementById("ruleLossPts").value =
      rules.points_loss != null ? rules.points_loss : "";
    document.getElementById("ruleTieBreakers").value =
      rules.tie_breakers || "";
    document.getElementById("ruleYellowPts").value =
      rules.card_yellow_pts != null ? rules.card_yellow_pts : "";
    document.getElementById("ruleRedPts").value =
      rules.card_red_pts != null ? rules.card_red_pts : "";
    document.getElementById("ruleNotesText").value = rules.rules_text || "";
  }

  async function deleteTeam(teamId) {
    var res = await fetch(apiUrl("/api/competition-teams/" + teamId), {
      method: "DELETE",
      headers: { "Accept": "application/json", "X-CSRF-TOKEN": getCsrf() },
    });
    var data = await res.json();
    if (!res.ok) {
      showStatus(data.message || "Could not delete team.", true);
      return;
    }
    showStatus("Team removed.", false);
    loadData(state.selectedId);
  }

  function resetAssignForm() {
    var editInput = document.getElementById("assignEditId");
    var teamSel = document.getElementById("assignTeamSelect");
    var customInput = document.getElementById("assignCustomName");
    var cancelBtn = document.getElementById("assignCancelBtn");
    if (editInput) editInput.value = "";
    if (customInput) {
      customInput.value = "";
      customInput.disabled = false;
    }
    if (teamSel && state.selectedTeamId) {
      teamSel.value = state.selectedTeamId;
    }
    if (cancelBtn) cancelBtn.hidden = true;
  }

  async function savePlayerToTeam(teamId, playerName, editId, fromModal) {
    var matchedSchool = state.availablePlayers.find(function (p) {
      return (p.full_name || "").toLowerCase() === playerName.toLowerCase();
    });
    var payload = editId
      ? {
        competition_team_id: teamId,
        player_name: playerName || null,
      }
      : {
        competition_team_id: teamId,
        player_id: matchedSchool ? matchedSchool.id : null,
        player_name: playerName || null,
      };
    var url = editId
      ? apiUrl("/api/competition-squad/" + editId)
      : apiUrl("/api/competitions/" + state.selectedId + "/squad");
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
      var errMsg = data.message || "Could not save player.";
      if (fromModal) {
        showModalStatus(errMsg, true);
      } else {
        showStatus(errMsg, true);
      }
      return false;
    }

    var okMsg = editId ? "Team player updated." : "Player added to team.";
    if (fromModal) {
      resetModalPlayerForm();
      showModalStatus(okMsg, false);
    } else {
      resetAssignForm();
      showStatus(okMsg, false);
    }
    await loadData(state.selectedId);
    return true;
  }

  async function removeSquadPlayer(assignmentId, fromModal) {
    var res = await fetch(apiUrl("/api/competition-squad/" + assignmentId), {
      method: "DELETE",
      headers: { "Accept": "application/json", "X-CSRF-TOKEN": getCsrf() },
    });
    var data = await res.json();
    if (!res.ok) {
      var errMsg = data.message || "Could not remove player.";
      if (fromModal) {
        showModalStatus(errMsg, true);
      } else {
        showStatus(errMsg, true);
      }
      return;
    }
    if (fromModal) {
      showModalStatus("Player removed from team.", false);
    } else {
      showStatus("Player removed from team.", false);
    }
    loadData(state.selectedId);
  }

  document.addEventListener("DOMContentLoaded", function () {
    var root = document.getElementById("compPageRoot");
    state.canManage = root && root.getAttribute("data-can-manage") === "1";

    loadData(0);

    document.getElementById("competitionSelect").addEventListener("change", function () {
      loadData(this.value || 0);
    });

    var closeModalBtn = document.getElementById("closeRosterModalBtn");
    if (closeModalBtn) {
      closeModalBtn.addEventListener("click", closeRosterModal);
    }
    var modalBackdrop = document.getElementById("teamRosterModal");
    if (modalBackdrop) {
      modalBackdrop.addEventListener("click", function (e) {
        if (e.target === modalBackdrop) {
          closeRosterModal();
        }
      });
    }
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && state.modalTeamId) {
        closeRosterModal();
      }
    });

    var modalCancelBtn = document.getElementById("modalPlayerCancelBtn");
    if (modalCancelBtn) {
      modalCancelBtn.addEventListener("click", resetModalPlayerForm);
    }

    var modalAddForm = document.getElementById("modalAddPlayerForm");
    if (modalAddForm) {
      modalAddForm.addEventListener("submit", async function (e) {
        e.preventDefault();
        if (!state.selectedId || !state.modalTeamId) return;
        var editId = document.getElementById("modalEditAssignId")?.value || "";
        var name = document.getElementById("modalPlayerNameInput")?.value.trim() || "";
        await savePlayerToTeam(state.modalTeamId, name, editId, true);
      });
    }

    var editCompBtn = document.getElementById("editCompetitionBtn");
    if (editCompBtn) {
      editCompBtn.addEventListener("click", function () {
        var comp = state.competitions.find(function (c) {
          return Number(c.id) === Number(state.selectedId);
        });
        startEditCompetition(comp);
      });
    }

    var compCancelEditBtn = document.getElementById("compCancelEditBtn");
    if (compCancelEditBtn) {
      compCancelEditBtn.addEventListener("click", resetCompetitionForm);
    }

    var teamCancelBtn = document.getElementById("teamCancelBtn");
    if (teamCancelBtn) {
      teamCancelBtn.addEventListener("click", resetTeamForm);
    }

    var delCompBtn = document.getElementById("deleteCompetitionBtn");
    if (delCompBtn) {
      delCompBtn.addEventListener("click", async function () {
        if (!state.selectedId) return;
        var res = await fetch(apiUrl("/api/competitions/" + state.selectedId), {
          method: "DELETE",
          headers: { "Accept": "application/json", "X-CSRF-TOKEN": getCsrf() },
        });
        var data = await res.json();
        if (!res.ok) {
          showStatus(data.message || "Could not delete competition.", true);
          return;
        }
        showStatus("Competition deleted.", false);
        loadData(0);
      });
    }

    var saveStatusBtn = document.getElementById("saveCompStatusBtn");
    if (saveStatusBtn) {
      saveStatusBtn.addEventListener("click", async function () {
        if (!state.selectedId) return;
        var nextStatus = document.getElementById("compQuickStatus").value;
        var res = await fetch(apiUrl("/api/competitions/" + state.selectedId + "/status"), {
          method: "PATCH",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": getCsrf(),
          },
          body: JSON.stringify({ status: nextStatus }),
        });
        var data = await res.json();
        if (!res.ok) {
          showStatus(data.message || "Could not update status.", true);
          return;
        }
        showStatus("Competition status updated.", false);
        loadData(state.selectedId);
      });
    }

    var drawGroupsBtn = document.getElementById("drawGroupsBtn");
    if (drawGroupsBtn) {
      drawGroupsBtn.addEventListener("click", async function () {
        if (!state.selectedId) return;
        var res = await fetch(apiUrl("/api/competitions/" + state.selectedId + "/draw-groups"), {
          method: "POST",
          headers: { "Accept": "application/json", "X-CSRF-TOKEN": getCsrf() },
        });
        var data = await res.json();
        if (!res.ok) {
          showStatus(data.message || "Could not draw groups.", true);
          return;
        }
        showStatus("Teams randomly assigned to Group A / Group B.", false);
        loadData(state.selectedId);
      });
    }

    var drawFixturesBtn = document.getElementById("drawFixturesBtn");
    if (drawFixturesBtn) {
      drawFixturesBtn.addEventListener("click", async function () {
        if (!state.selectedId) return;
        var res = await fetch(apiUrl("/api/competitions/" + state.selectedId + "/draw-fixtures"), {
          method: "POST",
          headers: { "Accept": "application/json", "X-CSRF-TOKEN": getCsrf() },
        });
        var data = await res.json();
        if (!res.ok) {
          showStatus(data.message || "Could not draw fixtures.", true);
          return;
        }
        showStatus("Generated " + (data.created || 0) + " randomized competition matches.", false);
        loadData(state.selectedId);
      });
    }

    var createCompForm = document.getElementById("createCompetitionForm");
    if (createCompForm) {
      createCompForm.addEventListener("submit", async function (e) {
        e.preventDefault();
        var editId = document.getElementById("compEditId")?.value || "";
        var payload = {
          name: document.getElementById("compName").value,
          season: document.getElementById("compSeason").value,
          format: document.getElementById("compFormat").value,
          status: document.getElementById("compStatusSelect").value,
          venue: document.getElementById("compVenue").value,
          starts_on: document.getElementById("compStartsOn").value || null,
          ends_on: document.getElementById("compEndsOn").value || null,
        };
        var url = editId
          ? apiUrl("/api/competitions/" + editId)
          : apiUrl("/api/competitions");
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
          showStatus(data.message || "Could not save competition.", true);
          return;
        }
        resetCompetitionForm();
        showStatus(editId ? "Competition updated." : "Competition created.", false);
        loadData(editId ? Number(editId) : (data.id || 0));
      });
    }

    var addTeamForm = document.getElementById("addTeamForm");
    if (addTeamForm) {
      addTeamForm.addEventListener("submit", async function (e) {
        e.preventDefault();
        if (!state.selectedId) {
          showStatus("Create or select a competition first.", true);
          return;
        }
        var editTeamId = document.getElementById("teamEditId")?.value || "";
        var payload = {
          team_name: document.getElementById("teamNameInput").value,
          group_name: document.getElementById("teamGroupInput").value,
          coach_id: document.getElementById("teamCoachSelect")?.value || null,
        };
        var url = editTeamId
          ? apiUrl("/api/competition-teams/" + editTeamId)
          : apiUrl("/api/competitions/" + state.selectedId + "/teams");
        var method = editTeamId ? "PUT" : "POST";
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
          showStatus(data.message || "Could not save team.", true);
          return;
        }
        resetTeamForm();
        showStatus(editTeamId ? "Team updated." : "Team added.", false);
        loadData(state.selectedId);
      });
    }

    var singleMatchForm = document.getElementById("singleCompMatchForm");
    if (singleMatchForm) {
      singleMatchForm.addEventListener("submit", async function (e) {
        e.preventDefault();
        if (!state.selectedId) {
          showStatus("Create or select a competition first.", true);
          return;
        }
        var payload = {
          home_team_id: document.getElementById("singleHomeTeam").value || null,
          home_placeholder: document.getElementById("singleHomePlaceholder").value,
          away_team_id: document.getElementById("singleAwayTeam").value || null,
          away_placeholder: document.getElementById("singleAwayPlaceholder").value,
          stage: document.getElementById("singleStageSelect").value,
          group_name: document.getElementById("singleGroupInput").value,
          kickoff: document.getElementById("singleKickoffInput").value,
          venue: document.getElementById("singleVenueInput").value,
        };
        var res = await fetch(apiUrl("/api/competitions/" + state.selectedId + "/matches"), {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": getCsrf(),
          },
          body: JSON.stringify(payload),
        });
        var data = await res.json();
        if (!res.ok) {
          showStatus(data.message || "Could not create match.", true);
          return;
        }
        singleMatchForm.reset();
        showStatus("Match created.", false);
        loadData(state.selectedId);
      });
    }

    var rulesForm = document.getElementById("compRulesForm");
    if (rulesForm) {
      rulesForm.addEventListener("submit", async function (e) {
        e.preventDefault();
        if (!state.selectedId) return;
        var payload = {
          points_win: document.getElementById("ruleWinPts").value,
          points_draw: document.getElementById("ruleDrawPts").value,
          points_loss: document.getElementById("ruleLossPts").value,
          tie_breakers: document.getElementById("ruleTieBreakers").value,
          card_yellow_pts: document.getElementById("ruleYellowPts").value,
          card_red_pts: document.getElementById("ruleRedPts").value,
          rules_text: document.getElementById("ruleNotesText").value,
        };
        var res = await fetch(apiUrl("/api/competitions/" + state.selectedId + "/rules"), {
          method: "PUT",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": getCsrf(),
          },
          body: JSON.stringify(payload),
        });
        if (!res.ok) {
          showStatus("Could not save rules.", true);
          return;
        }
        showStatus("Competition rules saved.", false);
        loadData(state.selectedId);
      });
    }

    var clearRulesBtn = document.getElementById("clearRulesBtn");
    if (clearRulesBtn) {
      clearRulesBtn.addEventListener("click", async function () {
        if (!state.selectedId) return;
        var res = await fetch(apiUrl("/api/competitions/" + state.selectedId + "/rules"), {
          method: "DELETE",
          headers: { "Accept": "application/json", "X-CSRF-TOKEN": getCsrf() },
        });
        if (!res.ok) {
          showStatus("Could not clear rules.", true);
          return;
        }
        showStatus("Competition rules cleared.", false);
        loadData(state.selectedId);
      });
    }

    var assignTeamSel = document.getElementById("assignTeamSelect");
    if (assignTeamSel) {
      assignTeamSel.addEventListener("change", function () {
        state.selectedTeamId = Number(this.value) || 0;
      });
    }

    var assignCancelBtn = document.getElementById("assignCancelBtn");
    if (assignCancelBtn) {
      assignCancelBtn.addEventListener("click", resetAssignForm);
    }

    var assignForm = document.getElementById("assignPlayerForm");
    if (assignForm) {
      assignForm.addEventListener("submit", async function (e) {
        e.preventDefault();
        if (!state.selectedId) {
          showStatus("Create or select a competition first.", true);
          return;
        }
        var editId = document.getElementById("assignEditId")?.value || "";
        var teamId = document.getElementById("assignTeamSelect").value;
        var customName = document.getElementById("assignCustomName")?.value.trim() || "";
        await savePlayerToTeam(teamId, customName, editId, false);
      });
    }
  });
})();
