/* Question Bank filters (Alpine CSP build): auto-submit on change and a search box that narrows a checkbox list. */
document.addEventListener('alpine:init', function () {
  window.Alpine.data('qxAutoSubmit', function () {
    return {
      submit: function () { this.$root.requestSubmit(); },
    };
  });
  // Hub exam groups: tabs on wide screens, an accordion on phones (a second tap on the open group closes it).
  window.Alpine.data('qhGroupMenu', function () {
    return {
      narrow: function () { return window.matchMedia('(max-width: 759px)').matches; },
      show: function (tab, focus) {
        var root = this.$root, wasOpen = tab.getAttribute('aria-expanded') === 'true', closeOnly = wasOpen && this.narrow();
        root.querySelectorAll('[role="tab"]').forEach(function (t) {
          var on = t === tab && !closeOnly;
          t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
          t.setAttribute('aria-expanded', on ? 'true' : 'false');
          t.tabIndex = t === tab ? 0 : -1;
          var panel = document.getElementById(t.getAttribute('aria-controls'));
          if (panel) panel.hidden = !on;
        });
        if (focus) tab.focus();
      },
      select: function (e) { this.show(e.currentTarget, false); },
      onKey: function (e) {
        var tabs = Array.prototype.slice.call(this.$root.querySelectorAll('[role="tab"]'));
        var i = tabs.indexOf(document.activeElement);
        if (i === -1) return;
        var next = { ArrowRight: i + 1, ArrowDown: i + 1, ArrowLeft: i - 1, ArrowUp: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
        if (next === undefined) return;
        e.preventDefault();
        var tab = tabs[(next + tabs.length) % tabs.length];
        if (this.narrow()) { tab.focus(); return; }
        this.show(tab, true);
      },
    };
  });
  window.Alpine.data('qxListFilter', function () {
    return {
      q: '',
      apply: function () {
        var term = this.q.trim().toLowerCase();
        this.$root.querySelectorAll('[data-item]').forEach(function (row) {
          row.hidden = term !== '' && row.textContent.toLowerCase().indexOf(term) === -1;
        });
      },
    };
  });
});

/* Paper page: subject tabs show one section of the paper at a time. */
document.addEventListener('click', function (e) {
  var btn = e.target.closest('[data-qx-section]');
  if (!btn) return;
  var name = btn.getAttribute('data-qx-section');
  btn.parentNode.querySelectorAll('[data-qx-section]').forEach(function (b) { b.classList.toggle('active', b === btn); });
  document.querySelectorAll('.qx-sec[data-section]').forEach(function (sec) {
    sec.hidden = name !== '' && sec.getAttribute('data-section') !== name;
  });
});
