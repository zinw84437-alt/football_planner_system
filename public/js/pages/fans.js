(function () {
  "use strict";

  function escapeHtml(value) {
    return String(value == null ? "" : value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute("content") : "";
  }

  document.addEventListener("DOMContentLoaded", function () {
    var fansApp = document.getElementById("fansPortalApp");
    var newsRoot = document.getElementById("fanAnnouncementsRoot");
    var baseUrl = (
      (fansApp && fansApp.dataset.baseUrl)
      || (newsRoot && newsRoot.dataset.baseUrl)
      || ""
    ).replace(/\/+$/, "");
    var isAdmin = newsRoot && newsRoot.dataset.isAdmin === "1";

    initTabs();
    initSquadPositionFilter();
    initRefreshButton();
    initAdminAnnouncements();

    function initTabs() {
      var tabs = document.querySelectorAll("[data-fan-tab]");
      var sections = document.querySelectorAll("[data-fan-section]");
      if (!tabs.length || !sections.length) {
        return;
      }

      tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
          var target = tab.getAttribute("data-fan-tab");
          tabs.forEach(function (btn) {
            btn.classList.toggle("is-active", btn === tab);
          });
          sections.forEach(function (sec) {
            var name = sec.getAttribute("data-fan-section");
            sec.hidden = target !== "all" && name !== target;
          });
        });
      });
    }

    function initSquadPositionFilter() {
      var select = document.getElementById("fanSquadPosFilter");
      var wrap = document.getElementById("fanSquadsWrap");
      if (!select || !wrap) {
        return;
      }

      select.addEventListener("change", function () {
        var pos = select.value;
        wrap.querySelectorAll("tbody tr").forEach(function (row) {
          var rowPos = row.getAttribute("data-pos") || "";
          row.hidden = pos !== "all" && rowPos !== pos;
        });
      });
    }

    function initRefreshButton() {
      var btn = document.getElementById("fanRefreshBtn");
      if (!btn || !fansApp) {
        return;
      }

      btn.addEventListener("click", function () {
        refreshPortalOverview();
      });
    }

    function showAdminStatus(message, isError) {
      var box = document.getElementById("fanAdminStatus");
      if (!box) {
        return;
      }
      box.textContent = message;
      box.classList.toggle("is-error", Boolean(isError));
      box.hidden = false;
    }

    function initAdminAnnouncements() {
      if (!newsRoot) {
        return;
      }

      var form = document.getElementById("fanAnnouncementForm");
      var cancelBtn = document.getElementById("fanAnnCancelBtn");
      var adminList = document.getElementById("fanAdminList");

      if (form && isAdmin) {
        form.addEventListener("submit", function (event) {
          event.preventDefault();
          submitAnnouncementForm();
        });
      }

      if (cancelBtn && isAdmin) {
        cancelBtn.addEventListener("click", resetAnnouncementForm);
      }

      if (adminList && isAdmin) {
        adminList.addEventListener("click", function (event) {
          var editBtn = event.target.closest("[data-fan-edit]");
          if (editBtn) {
            populateEditForm(editBtn.closest(".fan-admin-item"));
            return;
          }

          var toggleBtn = event.target.closest("[data-fan-toggle]");
          if (toggleBtn) {
            togglePublishState(toggleBtn.closest(".fan-admin-item"));
            return;
          }

          var delBtn = event.target.closest("[data-fan-delete]");
          if (delBtn) {
            deleteAnnouncement(delBtn.getAttribute("data-fan-delete"));
          }
        });
      }
    }

    function resetAnnouncementForm() {
      var editId = document.getElementById("fanAnnEditId");
      var title = document.getElementById("fanAnnTitle");
      var body = document.getElementById("fanAnnBody");
      var pub = document.getElementById("fanAnnPublished");
      var cancelBtn = document.getElementById("fanAnnCancelBtn");
      if (editId) editId.value = "";
      if (title) title.value = "";
      if (body) body.value = "";
      if (pub) pub.checked = true;
      if (cancelBtn) cancelBtn.hidden = true;
    }

    function populateEditForm(card) {
      if (!card) {
        return;
      }
      var editId = document.getElementById("fanAnnEditId");
      var title = document.getElementById("fanAnnTitle");
      var body = document.getElementById("fanAnnBody");
      var pub = document.getElementById("fanAnnPublished");
      var cancelBtn = document.getElementById("fanAnnCancelBtn");

      if (editId) editId.value = card.getAttribute("data-id") || "";
      if (title) title.value = card.getAttribute("data-title") || "";
      if (body) body.value = card.getAttribute("data-body") || "";
      if (pub) pub.checked = card.getAttribute("data-published") === "1";
      if (cancelBtn) cancelBtn.hidden = false;
      if (title) title.focus();
    }

    async function submitAnnouncementForm() {
      var editId = document.getElementById("fanAnnEditId").value;
      var title = document.getElementById("fanAnnTitle").value.trim();
      var body = document.getElementById("fanAnnBody").value.trim();
      var isPublished = document.getElementById("fanAnnPublished").checked;

      var url = editId
        ? baseUrl + "/api/fans/announcements/" + editId
        : baseUrl + "/api/fans/announcements";
      var method = editId ? "PUT" : "POST";

      try {
        var res = await fetch(url, {
          method: method,
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": getCsrfToken(),
          },
          body: JSON.stringify({
            title: title,
            body: body,
            is_published: isPublished,
          }),
        });
        var payload = await res.json();
        if (!res.ok) {
          showAdminStatus(payload.message || "Failed to save.", true);
          return;
        }
        resetAnnouncementForm();
        showAdminStatus(
          editId ? "Fan announcement updated." : "Fan announcement saved.",
          false
        );
        await reloadAnnouncements();
      } catch (err) {
        showAdminStatus("Network error while saving announcement.", true);
      }
    }

    async function togglePublishState(card) {
      if (!card) {
        return;
      }
      var id = card.getAttribute("data-id");
      var nextState = card.getAttribute("data-published") !== "1";

      try {
        var res = await fetch(baseUrl + "/api/fans/announcements/" + id, {
          method: "PUT",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": getCsrfToken(),
          },
          body: JSON.stringify({ is_published: nextState }),
        });
        if (!res.ok) {
          showAdminStatus("Failed to update visibility.", true);
          return;
        }
        showAdminStatus("Fan announcement status updated.", false);
        await reloadAnnouncements();
      } catch (err) {
        showAdminStatus("Network error while updating status.", true);
      }
    }

    async function deleteAnnouncement(id) {
      try {
        var res = await fetch(baseUrl + "/api/fans/announcements/" + id, {
          method: "DELETE",
          headers: {
            "Accept": "application/json",
            "X-CSRF-TOKEN": getCsrfToken(),
          },
        });
        if (!res.ok) {
          showAdminStatus("Failed to delete announcement.", true);
          return;
        }
        showAdminStatus("Fan announcement deleted.", false);
        await reloadAnnouncements();
      } catch (err) {
        showAdminStatus("Network error while deleting announcement.", true);
      }
    }

    async function reloadAnnouncements() {
      var res = await fetch(baseUrl + "/api/fans/announcements", {
        headers: { "Accept": "application/json" },
      });
      if (!res.ok) {
        return;
      }
      var json = await res.json();
      var data = json.data || {};
      renderFanNews(data.fanNews || []);
      if (isAdmin) {
        renderAdminAnnouncements(data.adminAnnouncements || []);
      }
    }

    async function refreshPortalOverview() {
      try {
        var res = await fetch(baseUrl + "/api/fans/overview", {
          headers: { "Accept": "application/json" },
        });
        if (!res.ok) {
          return;
        }
        var json = await res.json();
        var data = json.data || {};
        renderOverview(data);
      } catch (err) {
        // Keep current DOM on transient error
      }
    }

    function renderOverview(data) {
      var fixCount = document.getElementById("fanCountFixtures");
      var resCount = document.getElementById("fanCountResults");
      var sqCount = document.getElementById("fanCountSquads");
      var trCount = document.getElementById("fanCountTournaments");
      if (fixCount) fixCount.textContent = (data.liveFixtures || []).length;
      if (resCount) resCount.textContent = (data.results || []).length;
      if (sqCount) sqCount.textContent = (data.squads || []).length;
      if (trCount) trCount.textContent = (data.tournaments || []).length;

      renderFixtures(data.liveFixtures || []);
      renderResults(data.results || []);
      renderFanNews(data.fanNews || []);
      if (isAdmin) {
        renderAdminAnnouncements(data.adminAnnouncements || []);
      }
    }

    function renderFixtures(items) {
      var wrap = document.getElementById("fanFixturesList");
      if (!wrap) {
        return;
      }
      if (!items.length) {
        wrap.innerHTML =
          '<p class="fan-empty">No live or upcoming fixtures scheduled yet.</p>';
        return;
      }
      wrap.innerHTML = items.map(function (m) {
        var badgeClass = m.is_live ? "fan-pill-live" : "fan-pill-upcoming";
        var badgeText = m.is_live ? "LIVE / MATCHDAY" : "UPCOMING";
        var venueHtml = m.venue
          ? "<span>📍 " + escapeHtml(m.venue) + "</span>"
          : "";
        return (
          '<article class="fan-match-card">' +
          '<div class="fan-match-top">' +
          '<span class="fan-pill ' + badgeClass + '">' + badgeText + "</span>" +
          '<span class="fan-muted">' + escapeHtml(m.competition) + "</span>" +
          "</div>" +
          '<div class="fan-match-teams">' +
          "<strong>" + escapeHtml(m.home_team) + "</strong>" +
          '<span class="fan-vs">VS</span>' +
          "<strong>" + escapeHtml(m.away_team) + "</strong>" +
          "</div>" +
          '<div class="fan-match-meta">' +
          "<span>🕒 " + escapeHtml(m.kickoff) + "</span>" +
          venueHtml +
          "</div>" +
          "</article>"
        );
      }).join("");
    }

    function renderResults(items) {
      var wrap = document.getElementById("fanResultsList");
      if (!wrap) {
        return;
      }
      if (!items.length) {
        wrap.innerHTML =
          '<p class="fan-empty">No completed match results yet.</p>';
        return;
      }
      wrap.innerHTML = items.map(function (m) {
        var goals = (m.goals || []).map(function (g) {
          return (
            '<span class="fan-event-chip">⚽ ' +
            escapeHtml(g.player_name) +
            " (" + escapeHtml(g.minute) + "')</span>"
          );
        });
        var cards = (m.cards || []).map(function (c) {
          var icon = c.card_type === "red" ? "🟥" : "🟨";
          return (
            '<span class="fan-event-chip">' + icon + " " +
            escapeHtml(c.player_name) +
            " (" + escapeHtml(c.minute) + "')</span>"
          );
        });
        var eventsHtml = goals.length || cards.length
          ? '<div class="fan-event-chips">' + goals.concat(cards).join("") + "</div>"
          : "";
        return (
          '<article class="fan-match-card">' +
          '<div class="fan-match-top">' +
          '<span class="fan-pill">FULL TIME</span>' +
          '<span class="fan-muted">' + escapeHtml(m.competition) + "</span>" +
          "</div>" +
          '<div class="fan-match-scoreline">' +
          '<span class="fan-team-name">' + escapeHtml(m.home_team) + "</span>" +
          '<strong class="fan-score-box">' +
          escapeHtml(m.home_score != null ? m.home_score : 0) +
          " - " +
          escapeHtml(m.away_score != null ? m.away_score : 0) +
          "</strong>" +
          '<span class="fan-team-name fan-team-right">' +
          escapeHtml(m.away_team) + "</span>" +
          "</div>" +
          eventsHtml +
          '<div class="fan-match-meta"><span>📅 ' +
          escapeHtml(m.kickoff) + "</span></div>" +
          "</article>"
        );
      }).join("");
    }

    function renderFanNews(items) {
      var feed = document.getElementById("fanNewsFeed");
      if (!feed) {
        return;
      }
      if (!items.length) {
        feed.innerHTML =
          '<p class="fan-empty">No published fan news yet.</p>';
        return;
      }
      feed.innerHTML = items.map(function (item) {
        return (
          '<article class="fan-news-item">' +
          '<div class="fan-news-meta">' +
          '<span class="fan-pill fan-pill-live">Fan News</span>' +
          '<span class="fan-muted">' + escapeHtml(item.created_at) + "</span>" +
          "</div>" +
          "<h3>" + escapeHtml(item.title) + "</h3>" +
          "<p>" + escapeHtml(item.body) + "</p>" +
          '<small class="fan-muted">By ' +
          escapeHtml(item.author_name || "Admin") + "</small>" +
          "</article>"
        );
      }).join("");
    }

    function renderAdminAnnouncements(items) {
      var list = document.getElementById("fanAdminList");
      if (!list) {
        return;
      }
      if (!items.length) {
        list.innerHTML =
          '<p class="fan-empty">No fan announcements created yet.</p>';
        return;
      }
      list.innerHTML = items.map(function (item) {
        var pubClass = item.is_published ? "fan-pill-live" : "fan-pill-draft";
        var pubLabel = item.is_published ? "Published" : "Draft";
        var toggleLabel = item.is_published ? "Unpublish" : "Publish";
        return (
          '<article class="fan-admin-item" data-id="' + item.id + '" ' +
          'data-title="' + escapeHtml(item.title) + '" ' +
          'data-body="' + escapeHtml(item.body) + '" ' +
          'data-published="' + (item.is_published ? "1" : "0") + '">' +
          '<div class="fan-admin-item-head">' +
          "<strong>" + escapeHtml(item.title) + "</strong>" +
          '<span class="fan-pill ' + pubClass + '">' + pubLabel + "</span>" +
          "</div>" +
          '<p class="fan-admin-item-body">' + escapeHtml(item.body) + "</p>" +
          '<div class="fan-admin-item-foot">' +
          '<span class="fan-muted">' + escapeHtml(item.author_name || "Admin") +
          " · " + escapeHtml(item.created_at) + "</span>" +
          '<div class="fan-btn-group">' +
          '<button type="button" class="fan-btn-sm" data-fan-edit="' + item.id + '">Edit</button>' +
          '<button type="button" class="fan-btn-sm" data-fan-toggle="' + item.id + '">' + toggleLabel + "</button>" +
          '<button type="button" class="fan-btn-sm fan-btn-danger" data-fan-delete="' + item.id + '">Delete</button>' +
          "</div>" +
          "</div>" +
          "</article>"
        );
      }).join("");
    }
  });
})();
