(function () {
  "use strict";

  var state = {
    canManage: false,
    competitions: [],
    selectedId: 0,
    selectedTeamId: 0,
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

  function showStatus(msg, isError) {
    var box = document.getElementById("compStatus");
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

  function buildTeamRosterCell(team) {
    var td = document.createElement("td");
    var players = state.squadPlayers.filter(function (sp) {
      return Number(sp.competition_team_id) === Number(team.id);
    });

    if (!players.length) {
      var emptySpan = document.createElement("span");
      emptySpan.className = "muted-text";
      emptySpan.textContent = "No players yet";
      td.appendChild(emptySpan);
      return td;
    }

    var wrap = document.createElement("div");
    wrap.className = "team-roster-list";

    players.forEach(function (sp) {
      var chip = document.createElement("span");
      chip.className = "team-player-chip";

      var nameSpan = document.createElement("span");
      nameSpan.textContent = sp.full_name;
      chip.appendChild(nameSpan);

      if (state.canManage) {
        var editBtn = document.createElement("button");
        editBtn.type = "button";
        editBtn.className = "chip-btn";
        editBtn.title = "Edit player";
        editBtn.textContent = "✎";
        editBtn.addEventListener("click", function () {
          startEditSquadPlayer(sp);
        });

        var delBtn = document.createElement("button");
        delBtn.type = "button";
        delBtn.className = "chip-btn is-danger";
        delBtn.title = "Remove player";
        delBtn.textContent = "✕";
        delBtn.addEventListener("click", function () {
          removeSquadPlayer(sp.id);
        });

        chip.appendChild(editBtn);
        chip.appendChild(delBtn);
      }

      wrap.appendChild(chip);
    });

    td.appendChild(wrap);
    return td;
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
      coachSel.innerHTML = '<option value="">-- Coach (optional) --</option>';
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
      tdGroup.textContent = t.group_name || "-";

      var tdCoach = document.createElement("td");
      tdCoach.textContent = t.coach_name || "-";

      var tdRoster = buildTeamRosterCell(t);

      tr.appendChild(tdName);
      tr.appendChild(tdGroup);
      tr.appendChild(tdCoach);
      tr.appendChild(tdRoster);

      if (state.canManage) {
        var tdAct = document.createElement("td");
        tdAct.className = "comp-btn-row";

        var addPBtn = document.createElement("button");
        addPBtn.type = "button";
        addPBtn.className = "btn-sm";
        addPBtn.textContent = "+ Player";
        addPBtn.addEventListener("click", function () {
          state.selectedTeamId = Number(t.id);
          if (teamSel) teamSel.value = t.id;
          var input = document.getElementById("assignCustomName");
          if (input) input.focus();
        });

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

        tdAct.appendChild(addPBtn);
        tdAct.appendChild(editBtn);
        tdAct.appendChild(delBtn);
        tr.appendChild(tdAct);
      }

      tbody.appendChild(tr);
    });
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
    var pts = document.createElement("div");
    pts.textContent =
      "Win: " + (rules.points_win != null ? rules.points_win : 3) +
      " pts · Draw: " + (rules.points_draw != null ? rules.points_draw : 1) +
      " pt · Loss: " + (rules.points_loss != null ? rules.points_loss : 0) + " pts";
    box.appendChild(pts);

    var tb = document.createElement("div");
    tb.textContent = "Tie-breakers: " + (rules.tie_breakers || "GD, GF, H2H, GA, WIN, CARDS");
    box.appendChild(tb);

    var cards = document.createElement("div");
    cards.textContent =
      "Fair-play deduction: Yellow -" + (rules.card_yellow_pts != null ? rules.card_yellow_pts : 1) +
      " / Red -" + (rules.card_red_pts != null ? rules.card_red_pts : 3);
    box.appendChild(cards);

    if (rules.rules_text) {
      var notes = document.createElement("div");
      notes.className = "muted-text";
      notes.textContent = rules.rules_text;
      box.appendChild(notes);
    }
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
      tr.children[0].textContent = (m.stage || "group") + (m.group_name ? " · " + m.group_name : "");
      var score = m.home_score !== null && m.away_score !== null
        ? " (" + m.home_score + " - " + m.away_score + ")"
        : "";
      tr.children[1].textContent = (m.home_team || "TBD") + " vs " + (m.away_team || "TBD") + score;
      tr.children[2].textContent = m.kickoff || "-";
      tr.children[3].textContent = m.venue || "-";
      tr.children[4].textContent = m.status || "scheduled";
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
      rules.points_win != null ? rules.points_win : 3;
    document.getElementById("ruleDrawPts").value =
      rules.points_draw != null ? rules.points_draw : 1;
    document.getElementById("ruleLossPts").value =
      rules.points_loss != null ? rules.points_loss : 0;
    document.getElementById("ruleTieBreakers").value =
      rules.tie_breakers || "GD, GF, H2H, GA, WIN, CARDS";
    document.getElementById("ruleYellowPts").value =
      rules.card_yellow_pts != null ? rules.card_yellow_pts : 1;
    document.getElementById("ruleRedPts").value =
      rules.card_red_pts != null ? rules.card_red_pts : 3;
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

  function startEditSquadPlayer(sp) {
    var editInput = document.getElementById("assignEditId");
    var teamSel = document.getElementById("assignTeamSelect");
    var customInput = document.getElementById("assignCustomName");
    var cancelBtn = document.getElementById("assignCancelBtn");

    if (editInput) editInput.value = sp.id;
    if (teamSel) teamSel.value = sp.competition_team_id;

    var isCustom = sp.player_team_id === null || sp.player_team_id === undefined;
    if (customInput) {
      customInput.value = sp.full_name || "";
      customInput.disabled = !isCustom;
    }
    if (cancelBtn) cancelBtn.hidden = false;
  }

  async function removeSquadPlayer(assignmentId) {
    var res = await fetch(apiUrl("/api/competition-squad/" + assignmentId), {
      method: "DELETE",
      headers: { "Accept": "application/json", "X-CSRF-TOKEN": getCsrf() },
    });
    var data = await res.json();
    if (!res.ok) {
      showStatus(data.message || "Could not remove player.", true);
      return;
    }
    showStatus("Player removed from team.", false);
    loadData(state.selectedId);
  }

  document.addEventListener("DOMContentLoaded", function () {
    var root = document.getElementById("compPageRoot");
    state.canManage = root && root.getAttribute("data-can-manage") === "1";

    loadData(0);

    document.getElementById("competitionSelect").addEventListener("change", function () {
      loadData(this.value || 0);
    });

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
        var customName = document.getElementById("assignCustomName")?.value.trim() || "";
        var matchedSchool = state.availablePlayers.find(function (p) {
          return (p.full_name || "").toLowerCase() === customName.toLowerCase();
        });
        var payload = editId
          ? {
            competition_team_id: document.getElementById("assignTeamSelect").value,
            player_name: customName || null,
          }
          : {
            competition_team_id: document.getElementById("assignTeamSelect").value,
            player_id: matchedSchool ? matchedSchool.id : null,
            player_name: customName || null,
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
          showStatus(data.message || "Could not save player.", true);
          return;
        }
        resetAssignForm();
        showStatus(editId ? "Team player updated." : "Player added to team.", false);
        loadData(state.selectedId);
      });
    }
  });
})();
