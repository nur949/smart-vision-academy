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
