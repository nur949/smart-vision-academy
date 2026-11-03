/* Jobs & Recruitment: save/unsave without reloading, and the filter panel that becomes a bottom sheet on phones. */
document.addEventListener('alpine:init', function () {
  var bn = document.documentElement.lang === 'bn';

  Alpine.data('jobSave', function () {
    return {
      saved: false, busy: false,
      init: function () { this.saved = this.$root.dataset.saved === '1'; },
      get label() { return this.saved ? (bn ? 'সেভ করা' : 'Saved') : (bn ? 'সেভ' : 'Save'); },
      get pressed() { return this.saved ? 'true' : 'false'; },
      get savedClass() { return this.saved ? 'is-saved' : ''; },
      toggle: function () {
        var self = this, form = this.$root;
        if (this.busy) return;
        this.busy = true;
        fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form) })
          .then(function (r) { if (!r.ok) throw r; return r.json(); })
          .then(function (d) {
            self.saved = !!d.saved;
            var t = document.querySelector('[data-toast]');
            if (t && d.message) { t.textContent = d.message; t.classList.add('show'); setTimeout(function () { t.classList.remove('show'); }, 3000); }
          })
          .catch(function () { form.submit(); })
          .finally(function () { self.busy = false; });
      },
    };
  });
});

(function () {
  var phone = window.matchMedia('(max-width: 991px)');
  var setup = function () {
    var panel = document.querySelector('[data-filter-panel]');
    if (!panel) return;
    if (phone.matches) panel.removeAttribute('open'); else panel.setAttribute('open', '');
    document.body.classList.toggle('jb-sheet-open', phone.matches && panel.open);
    panel.addEventListener('toggle', function () { document.body.classList.toggle('jb-sheet-open', phone.matches && panel.open); });
  };
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-filter-close]')) return;
    var panel = document.querySelector('[data-filter-panel]');
    if (panel) panel.removeAttribute('open');
    document.body.classList.remove('jb-sheet-open');
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var panel = document.querySelector('[data-filter-panel][open]');
    if (panel && phone.matches) { panel.removeAttribute('open'); document.body.classList.remove('jb-sheet-open'); }
  });
  document.addEventListener('DOMContentLoaded', setup);
  document.addEventListener('region-updated', setup);
  phone.addEventListener('change', setup);
})();

/* Employer job form: show the link or the instructions box that fits the chosen application method. */
document.addEventListener('alpine:init', function () {
  Alpine.data('employerJob', function () {
    return {
      method: 'own',
      init: function () { this.method = this.$root.dataset.method || 'own'; },
      get needsUrl() { return this.method === 'online'; },
      get needsText() { return ['email', 'postal', 'in_person'].indexOf(this.method) !== -1; },
      pick: function (e) { this.method = e.target.value; },
    };
  });
});
