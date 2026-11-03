/*
 * Shell for the student, teacher and admin panels (Alpine CSP build).
 * Registered before Alpine starts, so it must load ahead of the Alpine script.
 */
document.addEventListener('alpine:init', function () {
  window.Alpine.data('panelShell', function () {
    return {
      sideOpen: false,
      openSide: function () { this.sideOpen = true; },
      closeSide: function () { this.sideOpen = false; },
      get bodyClass() { return this.sideOpen ? 'side-open' : ''; },
      get sideHidden() { return this.sideOpen ? 'false' : 'true'; },
    };
  });
});
