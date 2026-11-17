/* DCSS UI behaviour: shell, icons, small enhancements. */
(function () {
  "use strict";

  function ready(fn) {
    if (document.readyState !== "loading") fn();
    else document.addEventListener("DOMContentLoaded", fn);
  }

  window.dcss = {
    toggleSidebar: function (open) {
      var side = document.querySelector(".sidebar");
      var scrim = document.querySelector(".scrim");
      if (!side) return;
      var next = typeof open === "boolean" ? open : !side.classList.contains("is-open");
      side.classList.toggle("is-open", next);
      if (scrim) scrim.classList.toggle("is-on", next);
    },
    confirmGo: function (href, text) {
      if (window.confirm(text || "Are you sure?")) window.location.href = href;
      return false;
    }
  };

  ready(function () {
    // Icons are inlined server-side (assets/icons.php); nothing to hydrate.

    document.querySelectorAll("[data-side-open]").forEach(function (el) {
      el.addEventListener("click", function () { window.dcss.toggleSidebar(true); });
    });
    document.querySelectorAll("[data-side-close]").forEach(function (el) {
      el.addEventListener("click", function () { window.dcss.toggleSidebar(false); });
    });

    document.querySelectorAll("[data-pw-toggle]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var input = document.getElementById(btn.getAttribute("data-pw-toggle"));
        if (!input) return;
        var show = input.type === "password";
        input.type = show ? "text" : "password";
        btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
        // Both icons are rendered server-side; toggling is a visibility flip.
        var open = btn.querySelector(".pw-eye");
        var shut = btn.querySelector(".pw-eye-off");
        if (open) open.style.display = show ? "none" : "";
        if (shut) shut.style.display = show ? "" : "none";
      });
    });

    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        if (!window.confirm(form.getAttribute("data-confirm"))) e.preventDefault();
      });
    });

    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable) {
      window.jQuery("table[data-table]").each(function () {
        if (window.jQuery.fn.DataTable.isDataTable(this)) return;
        window.jQuery(this).DataTable({
          pageLength: 10,
          lengthMenu: [10, 25, 50],
          order: [],
          language: {
            search: "",
            searchPlaceholder: "Search records\u2026",
            lengthMenu: "_MENU_ per page",
            info: "_START_\u2013_END_ of _TOTAL_",
            infoEmpty: "No records",
            zeroRecords: "No matching records",
            paginate: { previous: "Prev", next: "Next" }
          }
        });
      });
    }

    if (window.flatpickr) {
      document.querySelectorAll("input[type=date]").forEach(function (el) {
        if (el.closest(".no-flatpickr")) return;
        window.flatpickr(el, { dateFormat: "Y-m-d", allowInput: true });
      });
    }
  });
})();
