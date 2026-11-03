/* Question Bank filters (Alpine CSP build): auto-submit on change and a search box that narrows a checkbox list. */
document.addEventListener('alpine:init', function () {
  window.Alpine.data('qxAutoSubmit', function () {
    return {
      submit: function () { this.$root.requestSubmit(); },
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
