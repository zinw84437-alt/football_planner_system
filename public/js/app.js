(function () {
  "use strict";

  var THEME_KEY = "football-planner-theme";
  var LANG_KEY = "football-planner-language";

  function getTheme() {
    return localStorage.getItem(THEME_KEY) === "dark" ? "dark" : "light";
  }

  function getLang() {
    return localStorage.getItem(LANG_KEY) === "en" ? "en" : "my";
  }

  function applyTheme(theme) {
    var isDark = theme === "dark";
    document.documentElement.setAttribute("data-theme", isDark ? "dark" : "light");

    var lang = getLang();
    var btns = document.querySelectorAll(".profile-theme-toggle-btn");
    btns.forEach(function (btn) {
      btn.setAttribute("aria-checked", isDark ? "true" : "false");
      var label = btn.querySelector(".profile-item-label");
      if (label) {
        if (isDark) {
          label.textContent = lang === "en" ? "Dark Mode" : "အမှောင်စနစ်";
        } else {
          label.textContent = lang === "en" ? "Light Mode" : "အလင်းစနစ်";
        }
      }
      var sw = btn.querySelector(".profile-theme-switch");
      if (sw) {
        sw.classList.toggle("is-on", isDark);
      }
    });
  }

  function applyLang(lang) {
    var currentLang = lang === "en" ? "en" : "my";
    document.documentElement.lang = currentLang;

    var items = document.querySelectorAll("[data-my][data-en]");
    items.forEach(function (el) {
      el.textContent = el.getAttribute(currentLang === "en" ? "data-en" : "data-my");
    });

    var placeholders = document.querySelectorAll("[data-my-placeholder][data-en-placeholder]");
    placeholders.forEach(function (el) {
      var text = el.getAttribute(currentLang === "en" ? "data-en-placeholder" : "data-my-placeholder");
      el.setAttribute("placeholder", text);
    });

    var currentText = currentLang === "en" ? "English" : "မြန်မာ";
    document.querySelectorAll("[data-lang-dropdown]").forEach(function (wrap) {
      var label = wrap.querySelector(".ui-lang-current");
      if (label) {
        label.textContent = currentText;
      }
      wrap.querySelectorAll(".ui-lang-option").forEach(function (opt) {
        opt.classList.toggle("is-selected", opt.getAttribute("data-lang-option") === currentLang);
      });
    });

    applyTheme(getTheme());

    var titleEl = document.querySelector("title[data-title-my][data-title-en]");
    if (titleEl) {
      document.title = titleEl.getAttribute(currentLang === "en" ? "data-title-en" : "data-title-my");
    }

    window.dispatchEvent(
      new CustomEvent("fp:languagechange", { detail: { lang: currentLang } })
    );
  }

  function closeMenus() {
    document.querySelectorAll(".ui-lang-menu, .profile-dropdown").forEach(function (menu) {
      menu.hidden = true;
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    applyTheme(getTheme());
    applyLang(getLang());

    var sidebar = document.getElementById("appSidebar");
    var overlay = document.getElementById("sidebarOverlay");
    var menuBtn = document.getElementById("sidebarToggleBtn");

    if (menuBtn && sidebar && overlay) {
      menuBtn.addEventListener("click", function () {
        var isOpen = sidebar.classList.toggle("is-open");
        overlay.hidden = !isOpen;
      });

      overlay.addEventListener("click", function () {
        sidebar.classList.remove("is-open");
        overlay.hidden = true;
      });

      window.addEventListener("resize", function () {
        if (window.innerWidth > 1024) {
          sidebar.classList.remove("is-open");
          overlay.hidden = true;
        }
      });
    }

    var scopeSwitcher = document.getElementById("moduleScopeSwitcher");
    if (scopeSwitcher) {
      var SCOPE_KEY = "football-planner-admin-scope";
      var contextLabel = document.getElementById("sidebarContextLabel");
      var applyScope = function (scope) {
        var val = scope === "varsity" ? "varsity" : "internal";
        scopeSwitcher.querySelectorAll(".sidebar-scope-btn").forEach(function (btn) {
          btn.classList.toggle("is-active", btn.getAttribute("data-scope") === val);
        });
        document.querySelectorAll("[data-sidebar-scope]").forEach(function (link) {
          var target = link.getAttribute("data-sidebar-scope");
          link.hidden = target !== val;
        });
        if (contextLabel) {
          var isEn = getLang() === "en";
          if (val === "varsity") {
            contextLabel.textContent = isEn ? "Varsity • Phoenix • Admin" : "Varsity အသင်း • Admin";
          } else {
            contextLabel.textContent = isEn ? "School Tournament • Admin" : "ကျောင်းတွင်းပြိုင်ပွဲ • Admin";
          }
        }
        var weeklyStrip = document.getElementById("varsityTrainingStrip");
        if (weeklyStrip) {
          weeklyStrip.hidden = val !== "varsity";
        }
        var tournWrap = document.getElementById("tournamentOverviewPanel");
        var varsityWrap = document.getElementById("varsityOverviewPanel");
        if (tournWrap && varsityWrap) {
          tournWrap.hidden = val === "varsity";
          varsityWrap.hidden = val !== "varsity";
        }
      };
      applyScope(localStorage.getItem(SCOPE_KEY) || "internal");
      window.addEventListener("fp:languagechange", function () {
        applyScope(localStorage.getItem(SCOPE_KEY) || "internal");
      });
      scopeSwitcher.addEventListener("click", function (ev) {
        var btn = ev.target.closest(".sidebar-scope-btn");
        if (!btn) return;
        var next = btn.getAttribute("data-scope") || "internal";
        localStorage.setItem(SCOPE_KEY, next);
        applyScope(next);
      });
    }

    document.addEventListener("click", function (e) {
      var langBtn = e.target.closest(".ui-lang-trigger");
      if (langBtn) {
        e.stopPropagation();
        var langMenu = langBtn.parentElement.querySelector(".ui-lang-menu");
        var willShow = langMenu.hidden;
        closeMenus();
        langMenu.hidden = !willShow;
        return;
      }

      var langOpt = e.target.closest(".ui-lang-option");
      if (langOpt) {
        e.stopPropagation();
        var chosen = langOpt.getAttribute("data-lang-option");
        localStorage.setItem(LANG_KEY, chosen);
        applyLang(chosen);
        closeMenus();
        return;
      }

      var profileBtn = e.target.closest(".profile-trigger");
      if (profileBtn) {
        e.stopPropagation();
        var profileMenu = profileBtn.parentElement.querySelector(".profile-dropdown");
        var showProfile = profileMenu.hidden;
        closeMenus();
        profileMenu.hidden = !showProfile;
        return;
      }

      var themeBtn = e.target.closest(".profile-theme-toggle-btn");
      if (themeBtn) {
        e.stopPropagation();
        var nextTheme = getTheme() === "dark" ? "light" : "dark";
        localStorage.setItem(THEME_KEY, nextTheme);
        applyTheme(nextTheme);
        closeMenus();
        return;
      }

      var passBtn = e.target.closest(".password-toggle-btn");
      if (passBtn) {
        var input = passBtn.parentElement.querySelector(".password-input");
        if (input) {
          input.type = input.type === "password" ? "text" : "password";
        }
        return;
      }

      closeMenus();
    });
  });
})();
