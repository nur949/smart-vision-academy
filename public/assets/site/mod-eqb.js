/* E-Question Builder: Add to paper buttons, basket counts, live total marks, print button.
   Plain DOM code; server text goes in through textContent. */
(function () {
  'use strict';

  var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var isBn = (document.documentElement.lang || '').indexOf('bn') === 0;
  var BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

  function digits(v) {
    var s = String(v);
    return isBn ? s.replace(/[0-9]/g, function (d) { return BN[d]; }) : s;
  }

  function toast(msg, url, label) {
    if (!window.svaToast || !msg) return;
    var wrap = document.createElement('span'), text = document.createElement('span');
    text.textContent = msg;
    wrap.appendChild(text);
    if (url && /^https?:\/\//.test(url)) {
      var a = document.createElement('a');
      a.href = url; a.textContent = ' ' + (label || '');
      wrap.appendChild(a);
    }
    window.svaToast(wrap.innerHTML);
  }

  function setCount(count, label) {
    document.querySelectorAll('[data-eqb-count]').forEach(function (el) { el.textContent = label; });
    var fab = document.querySelector('[data-eqb-fab]');
    if (fab) fab.hidden = count < 1;
    var bar = document.querySelector('[data-eqb-bar]'), meter = document.querySelector('[data-eqb-meter]');
    if (bar && meter) {
      var limit = parseInt(bar.dataset.limit, 10) || 1;
      meter.style.width = Math.min(100, Math.round(count / limit * 100)) + '%';
    }
  }

  function setButton(btn, on) {
    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    btn.classList.toggle('on', on);
    var item = btn.closest('[data-eqb-item]');
    if (item) item.classList.toggle('is-in', on);
    var label = btn.querySelector('[data-eqb-label]');
    if (label) label.textContent = on ? btn.dataset.labelAdded : btn.dataset.labelAdd;
  }

  function send(url, body) {
    return fetch(url, {
      method: 'POST', credentials: 'same-origin', body: body || null,
      headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (d) { d.ok = r.ok; return d; });
    });
  }

  function busy(el, on) {
    if (on) { el.setAttribute('aria-busy', 'true'); el.disabled = true; } else { el.removeAttribute('aria-busy'); el.disabled = false; }
  }

  function failed() {
    toast(window.svaT ? window.svaT('Could not save. Please try again.') : 'Could not save. Please try again.');
  }

  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-eqb-print]')) { window.print(); return; }
    var btn = e.target.closest('[data-eqb-toggle]');
    if (!btn || btn.getAttribute('aria-busy') === 'true') return;
    e.preventDefault();
    busy(btn, true);
    send(btn.dataset.eqbToggle).then(function (d) {
      if (typeof d.count === 'number') setCount(d.count, d.count_label);
      if (!d.ok) { d.message ? toast(d.message, d.upgrade_url, d.upgrade_label) : failed(); return; }
      if (btn.hasAttribute('data-eqb-drop')) {
        var item = btn.closest('[data-eqb-item]');
        if (item) item.remove();
        recount();
        if (!document.querySelector('[data-eqb-q]')) window.location.reload();
        return;
      }
      setButton(btn, !!d.in_basket);
    }).catch(failed).finally(function () { busy(btn, false); });
  });

  // "Add all on this page" stays a normal form without JS; with JS it updates the buttons in place.
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('form[data-eqb-form]');
    if (!form) return;
    e.preventDefault();
    var btn = form.querySelector('button');
    if (btn) busy(btn, true);
    send(form.action, new FormData(form)).then(function (d) {
      if (typeof d.count === 'number') setCount(d.count, d.count_label);
      if (d.message) toast(d.message, d.upgrade_url, d.upgrade_label);
      if (!d.ok && !d.message) failed();
      if (d.basket) {
        document.querySelectorAll('[data-eqb-item][data-qid]').forEach(function (item) {
          var b = item.querySelector('[data-eqb-toggle]');
          if (b) setButton(b, d.basket.indexOf(parseInt(item.dataset.qid, 10)) !== -1);
        });
      }
    }).catch(failed).finally(function () { if (btn) busy(btn, false); });
  });

  // Paper form: total marks follow the marks-per-question field and the questions left in.
  var per = document.querySelector('[data-eqb-per]');
  function recount() {
    var total = 0, n = 0, perVal = per ? parseFloat(per.value) || 0 : 0;
    document.querySelectorAll('[data-eqb-q]').forEach(function (li) {
      var removed = li.querySelector('[data-eqb-remove]');
      if (removed && removed.checked) return;
      n++;
      total += li.dataset.marks ? parseFloat(li.dataset.marks) : perVal;
    });
    var t = document.querySelector('[data-eqb-total]'), c = document.querySelector('[data-eqb-qcount]');
    if (t) t.textContent = digits(Math.round(total * 100) / 100);
    if (c) c.textContent = digits(n);
  }
  if (per) {
    per.addEventListener('input', recount);
    document.addEventListener('change', function (e) { if (e.target.matches('[data-eqb-remove]')) recount(); });
  }
})();
