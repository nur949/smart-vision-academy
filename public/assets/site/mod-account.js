/* Student account: favourite hearts toggle without reloading; without fetch the form posts normally. */
(function () {
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('form[data-fav]');
    if (!form || !window.fetch) return;
    e.preventDefault();
    var btn = form.querySelector('.fav-btn');
    if (!btn || btn.disabled) return;
    btn.disabled = true;
    fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form) })
      .then(function (r) {
        if (r.status === 401 || r.status === 419) { window.location.reload(); throw new Error('session'); }
        if (r.status === 429) throw new Error('busy');
        if (!r.ok) throw new Error('http');
        return r.json();
      })
      .then(function (d) {
        var on = !!d.saved;
        btn.classList.toggle('is-on', on);
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        var label = btn.querySelector('[data-fav-label]');
        if (label) label.textContent = on ? btn.dataset.onLabel : btn.dataset.offLabel;
        var t = document.querySelector('[data-toast]');
        if (t && d.message) {
          t.textContent = d.message;
          t.classList.add('show');
          clearTimeout(t._favTimer);
          t._favTimer = setTimeout(function () { t.classList.remove('show'); }, 3000);
        }
      })
      .catch(function (err) { if (err && err.message === 'http') form.submit(); })
      .finally(function () { btn.disabled = false; });
  });
})();
