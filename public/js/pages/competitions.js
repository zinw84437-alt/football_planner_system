(function () {
    "use strict";

    var state = {
        canManage: false,
        competitions: [],
        selectedId: 0,
        teams: [],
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
        sel.innerHTML = "";
        if (!state.competitions.length) {
            sel.innerHTML = '<option value="">-- No competitions yet --</option>';
            return;
        }
        state.competitions.forEach(function (c) {
            var opt = document.createElement("option");
            opt.value = c.id;
            opt.textContent = c.name + (c.season ? " (" + c.season + ")" : "");
            if (Number(c.id) === Number(state.selectedId)) {
                opt.selected = true;
            }
            sel.appendChild(opt);
        });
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
                teamSel.appendChild(opt);
            });
        }

        if (!state.teams.length) {
            var cols = state.canManage ? 4 : 3;
            tbody.innerHTML = '<tr><td colspan="' + cols + '">No teams yet.</td></tr>';
            return;
        }

        tbody.innerHTML = "";
        state.teams.forEach(function (t) {
            var tr = document.createElement("tr");
            tr.innerHTML = "<td></td><td></td><td></td>";
            tr.children[0].textContent = t.team_name;
            tr.children[1].textContent = t.group_name || "-";
            tr.children[2].textContent = t.squad_count || 0;

            if (state.canManage) {
                var td = document.createElement("td");
                var btn = document.createElement("button");
                btn.type = "button";
                btn.className = "btn-sm btn-danger";
                btn.textContent = "Delete";
                btn.addEventListener("click", function () {
                    deleteTeam(t.id);
                });
                td.appendChild(btn);
                tr.appendChild(td);
            }

            tbody.appendChild(tr);
        });
    }

    function renderPlayersDropdown() {
        var playerSel = document.getElementById("assignPlayerSelect");
        if (!playerSel) return;
        playerSel.innerHTML = '<option value="">-- Select Player --</option>';
        state.availablePlayers.forEach(function (p) {
            var opt = document.createElement("option");
            opt.value = p.id;
            opt.textContent = p.full_name + (p.shirt_number ? " (#" + p.shirt_number + ")" : "");
            playerSel.appendChild(opt);
        });
    }

    function renderSquad() {
        var tbody = document.getElementById("squadTableBody");
        if (!state.squadPlayers.length) {
            var cols = state.canManage ? 6 : 5;
            tbody.innerHTML = '<tr><td colspan="' + cols + '">No assigned players yet.</td></tr>';
            return;
        }

        tbody.innerHTML = "";
        state.squadPlayers.forEach(function (sp) {
            var tr = document.createElement("tr");
            tr.innerHTML = "<td></td><td></td><td></td><td></td><td></td>";
            tr.children[0].textContent = sp.team_name;
            tr.children[1].textContent = sp.full_name;
            tr.children[2].textContent = sp.shirt_number || "-";
            tr.children[3].textContent = sp.position || "-";
            tr.children[4].textContent = sp.lineup_role;

            if (state.canManage) {
                var td = document.createElement("td");
                var btn = document.createElement("button");
                btn.type = "button";
                btn.className = "btn-sm btn-danger";
                btn.textContent = "Remove";
                btn.addEventListener("click", function () {
                    removeSquadPlayer(sp.id);
                });
                td.appendChild(btn);
                tr.appendChild(td);
            }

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
        state.squadPlayers = data.squad_players || [];
        state.availablePlayers = data.available_players || [];

        renderCompetitionSelect();
        renderTeams();
        renderPlayersDropdown();
        renderSquad();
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
        showStatus("Player removed from squad.", false);
        loadData(state.selectedId);
    }

    document.addEventListener("DOMContentLoaded", function () {
        var root = document.getElementById("compPageRoot");
        state.canManage = root && root.getAttribute("data-can-manage") === "1";

        loadData(0);

        document.getElementById("competitionSelect").addEventListener("change", function () {
            loadData(this.value || 0);
        });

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

        var createCompForm = document.getElementById("createCompetitionForm");
        if (createCompForm) {
            createCompForm.addEventListener("submit", async function (e) {
                e.preventDefault();
                var payload = {
                    name: document.getElementById("compName").value,
                    season: document.getElementById("compSeason").value,
                    format: document.getElementById("compFormat").value,
                    status: document.getElementById("compStatusSelect").value,
                    venue: document.getElementById("compVenue").value,
                    starts_on: document.getElementById("compStartsOn").value || null,
                };
                var res = await fetch(apiUrl("/api/competitions"), {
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
                    showStatus(data.message || "Could not create competition.", true);
                    return;
                }
                createCompForm.reset();
                showStatus("Competition created.", false);
                loadData(data.id);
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
                var payload = {
                    team_name: document.getElementById("teamNameInput").value,
                    group_name: document.getElementById("teamGroupInput").value,
                };
                var res = await fetch(apiUrl("/api/competitions/" + state.selectedId + "/teams"), {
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
                    showStatus(data.message || "Could not add team.", true);
                    return;
                }
                addTeamForm.reset();
                showStatus("Participating team added.", false);
                loadData(state.selectedId);
            });
        }

        var assignForm = document.getElementById("assignPlayerForm");
        if (assignForm) {
            assignForm.addEventListener("submit", async function (e) {
                e.preventDefault();
                if (!state.selectedId) {
                    showStatus("Create or select a competition first.", true);
                    return;
                }
                var payload = {
                    competition_team_id: document.getElementById("assignTeamSelect").value,
                    player_id: document.getElementById("assignPlayerSelect").value,
                    shirt_number: document.getElementById("assignShirt").value || null,
                    position: document.getElementById("assignPosition").value,
                    lineup_role: document.getElementById("assignRole").value,
                };
                var res = await fetch(apiUrl("/api/competitions/" + state.selectedId + "/squad"), {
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
                    showStatus(data.message || "Could not assign player.", true);
                    return;
                }
                assignForm.reset();
                showStatus("Player assigned to squad.", false);
                loadData(state.selectedId);
            });
        }
    });
})();
