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

    var activeScope = "all";
    var activeStatus = "all";
    var searchTerm = "";

    initNavViews();
    initMatchFilters();
    initSquadPositionFilter();
    initAdminAnnouncements();

    function initNavViews() {
      var navBtns = document.querySelectorAll("[data-mc-view]");
      var sections = document.querySelectorAll("[data-mc-section]");
      if (!navBtns.length || !sections.length) {
        return;
      }

      function applyView(viewName) {
        navBtns.forEach(function (btn) {
          btn.classList.toggle(
            "is-active",
            btn.getAttribute("data-mc-view") === viewName
          );
        });

        sections.forEach(function (sec) {
          var allowed = (sec.getAttribute("data-mc-section") || "").split(/\s+/);
          var shouldShow = allowed.indexOf(viewName) !== -1;
          var wasHidden = sec.hidden;
          sec.hidden = !shouldShow;
          if (shouldShow && wasHidden) {
            sec.classList.remove("is-entering");
            void sec.offsetWidth;
            sec.classList.add("is-entering");
          } else if (!shouldShow) {
            sec.classList.remove("is-entering");
          }
        });

        if (viewName === "tournament") {
          setScope("internal");
        } else if (viewName === "club") {
          setScope("varsity");
        } else if (viewName === "home") {
          setScope("all");
        }
      }

      navBtns.forEach(function (btn) {
        btn.addEventListener("click", function () {
          applyView(btn.getAttribute("data-mc-view") || "home");
        });
      });

      applyView("home");
    }

    function setScope(scope) {
      activeScope = scope;
      document.querySelectorAll("[data-mc-scope]").forEach(function (btn) {
        btn.classList.toggle(
          "is-active",
          btn.getAttribute("data-mc-scope") === scope
        );
      });
      filterMatches();
    }

    function filterMatches() {
      var list = document.getElementById("fanResults");
      if (!list) {
        return;
      }
      var rows = list.querySelectorAll(".mc-match-row");
      var visibleCount = 0;

      rows.forEach(function (row) {
        var rowScope = row.getAttribute("data-scope") || "";
        var rowStatus = row.getAttribute("data-status") || "";
        var rowSearch = row.getAttribute("data-search") || "";

        var scopeOk = activeScope === "all" || rowScope === activeScope;
        var statusOk = activeStatus === "all" || rowStatus === activeStatus;
        var searchOk = !searchTerm || rowSearch.indexOf(searchTerm) !== -1;

        var show = scopeOk && statusOk && searchOk;
        row.hidden = !show;
        if (show) {
          visibleCount += 1;
        }
      });
    }

    function initMatchFilters() {
      document.querySelectorAll("[data-mc-scope]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          setScope(btn.getAttribute("data-mc-scope") || "all");
        });
      });

      document.querySelectorAll("[data-mc-status]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          activeStatus = btn.getAttribute("data-mc-status") || "all";
          document.querySelectorAll("[data-mc-status]").forEach(function (b) {
            b.classList.toggle("is-active", b === btn);
          });
          filterMatches();
        });
      });

      var searchInput = document.getElementById("fanMatchSearch");
      if (searchInput) {
        searchInput.addEventListener("input", function () {
          searchTerm = searchInput.value.trim().toLowerCase();
          filterMatches();
        });
      }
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
      if (!newsRoot || !isAdmin) {
        return;
      }

      var form = document.getElementById("fanAnnouncementForm");
      var cancelBtn = document.getElementById("fanAnnCancelBtn");
      var adminList = document.getElementById("fanAdminList");

      if (form) {
        form.addEventListener("submit", function (event) {
          event.preventDefault();
          submitAnnouncementForm();
        });
      }

      if (cancelBtn) {
        cancelBtn.addEventListener("click", resetAnnouncementForm);
      }

      if (adminList) {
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
