/*
 * Community module: forum upvotes without a page reload, and the live class
 * chat (polls every 5 seconds while the tab is visible, no websockets).
 * Plain DOM code, text is always set with textContent.
 */
(function () {
  'use strict';

  var csrf = function () { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; };
  var headers = function () { return { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' }; };

  function initVotes() {
    document.querySelectorAll('form[data-cm-vote]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = form.querySelector('button');
        if (!btn || btn.disabled) return;
        btn.disabled = true;
        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: headers() })
          .then(function (r) { if (!r.ok) throw r; return r.json(); })
          .then(function (d) {
            btn.classList.toggle('is-on', !!d.voted);
            btn.setAttribute('aria-pressed', d.voted ? 'true' : 'false');
            var count = form.parentNode.querySelector('[data-vote-count]');
            if (count) count.textContent = d.label;
          })
          .catch(function () { form.submit(); })
          .then(function () { btn.disabled = false; });
      });
    });
  }

  function initChat(box) {
    var log = box.querySelector('[data-chat-log]');
    var form = box.querySelector('[data-chat-form]');
    var note = box.querySelector('[data-chat-note]');
    var after = parseInt(box.dataset.after || '0', 10);
    var timer = null, busy = false, closed = false;

    var nearBottom = function () { return log.scrollHeight - log.scrollTop - log.clientHeight < 80; };

    var add = function (m) {
      if (m.id <= after) return;
      after = m.id;
      var empty = log.querySelector('[data-chat-empty]');
      if (empty) empty.remove();
      var li = document.createElement('li');
      var t = document.createElement('span'); t.className = 'cm-chat-time'; t.textContent = m.time;
      var n = document.createElement('strong'); n.textContent = m.name;
      var b = document.createElement('span'); b.className = 'cm-chat-body'; b.textContent = m.body;
      li.appendChild(t); li.appendChild(n); li.appendChild(b);
      log.appendChild(li);
    };

    var close = function () {
      closed = true;
      clearInterval(timer);
      if (form) form.remove();
      if (note) note.textContent = box.dataset.closedText || note.textContent;
    };

    var poll = function () {
      if (busy || closed || document.hidden) return;
      busy = true;
      var stick = nearBottom();
      fetch(box.dataset.feed + '?after=' + after, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { if (!r.ok) throw r; return r.json(); })
        .then(function (d) {
          (d.messages || []).forEach(add);
          if (stick) log.scrollTop = log.scrollHeight;
          if (d.open === false) close();
        })
        .catch(function () {})
        .then(function () { busy = false; });
    };

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var input = form.querySelector('input[name=body]');
        var btn = form.querySelector('button');
        var text = input.value.trim();
        if (!text) return;
        btn.disabled = true;
        var fd = new FormData(); fd.append('body', text);
        fetch(box.dataset.post, { method: 'POST', body: fd, credentials: 'same-origin', headers: headers() })
          .then(function (r) {
            if (r.status === 429) throw new Error('slow');
            if (!r.ok) throw r;
            return r.json();
          })
          .then(function (d) { input.value = ''; add(d.message); log.scrollTop = log.scrollHeight; })
          .catch(function (err) {
            if (note) note.textContent = err && err.message === 'slow' ? (box.dataset.slowText || 'Too fast. Wait a moment.') : (box.dataset.failText || 'Could not send. Try again.');
          })
          .then(function () { btn.disabled = false; input.focus(); });
      });
    }

    log.scrollTop = log.scrollHeight;
    timer = setInterval(poll, 5000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
  }

  function boot() {
    initVotes();
    document.querySelectorAll('[data-cm-chat]').forEach(initChat);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
