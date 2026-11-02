/* Installable site: service worker, browser push opt-in, lecture sheets saved
   for offline reading, and the reading preferences (text size, light/dark). */
(function () {
  'use strict';

  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) { /* private mode */ } },
  };
  var bn = document.documentElement.lang === 'bn';
  var say = function (en, bnText) { return bn ? bnText : en; };
  var toast = function (msg) {
    if (window.svaToast) { window.svaToast(msg); return; }
    var el = document.querySelector('[data-toast]');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('show');
    setTimeout(function () { el.classList.remove('show'); }, 3600);
  };

  /* Reading preferences. The head script already applied the saved values before paint. */
  var applyFont = function (size) {
    document.documentElement.setAttribute('data-font', size);
    document.querySelectorAll('[data-font-size]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-font-size') === size ? 'true' : 'false'); });
  };
  var applyTheme = function (theme) {
    document.documentElement.setAttribute('data-theme', theme);
    document.querySelectorAll('link[data-night]').forEach(function (l) { l.disabled = theme === 'light'; });
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'light' ? '#ffffff' : '#0A0118');
    document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
      b.setAttribute('aria-pressed', theme === 'light' ? 'true' : 'false');
      var label = b.querySelector('[data-theme-label]');
      if (label) label.textContent = theme === 'light' ? say('Dark mode', 'ডার্ক মোড') : say('Light mode', 'লাইট মোড');
    });
  };
  document.addEventListener('click', function (e) {
    var f = e.target.closest('[data-font-size]');
    if (f) { var size = f.getAttribute('data-font-size'); store.set('sva-font', size); applyFont(size); return; }
    var t = e.target.closest('[data-theme-toggle]');
    if (t) { var next = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light'; store.set('sva-theme', next); applyTheme(next); }
  });
  applyFont(store.get('sva-font') || 'md');
  applyTheme(store.get('sva-theme') === 'light' ? 'light' : 'dark');

  if (!('serviceWorker' in navigator)) return;

  var ready = navigator.serviceWorker.register('/sw.js', { scope: '/' }).then(function () { return navigator.serviceWorker.ready; }).catch(function () { return null; });

  var ask = function (msg) {
    return ready.then(function (reg) {
      if (!reg || !reg.active) return { ok: false };
      return new Promise(function (resolve) {
        var ch = new MessageChannel();
        ch.port1.onmessage = function (ev) { resolve(ev.data || { ok: false }); };
        reg.active.postMessage(msg, [ch.port2]);
        setTimeout(function () { resolve({ ok: false }); }, 30000);
      });
    });
  };

  /* Save for offline */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-offline-save]');
    if (!btn) return;
    e.preventDefault();
    btn.disabled = true;
    ask({ type: 'save', url: btn.getAttribute('data-url'), title: btn.getAttribute('data-title') }).then(function (r) {
      btn.disabled = false;
      if (r.ok) { btn.classList.add('is-saved'); toast(say('Saved. You can open it without internet.', 'সেভ হয়েছে। ইন্টারনেট ছাড়াও খুলতে পারবেন।')); } else { toast(say('Could not save this file. Check your connection.', 'ফাইলটি সেভ করা যায়নি। ইন্টারনেট সংযোগ দেখুন।')); }
    });
  });

  var list = document.querySelector('[data-offline-list]');
  if (list) {
    ask({ type: 'list' }).then(function (r) {
      var files = (r && r.files) || {};
      var urls = Object.keys(files);
      if (!urls.length) return;
      list.innerHTML = '';
      urls.forEach(function (u) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = u; a.textContent = files[u]; a.target = '_blank'; a.rel = 'noopener';
        var rm = document.createElement('button');
        rm.type = 'button'; rm.className = 'btn btn-sm btn-outline'; rm.textContent = say('Remove', 'মুছুন');
        rm.addEventListener('click', function () { ask({ type: 'remove', url: u }).then(function () { li.remove(); }); });
        li.appendChild(a); li.appendChild(rm); list.appendChild(li);
      });
      var empty = document.querySelector('[data-offline-empty]');
      if (empty) empty.hidden = true;
    });
  }

  /* Browser push */
  var key = document.querySelector('meta[name="vapid-key"]');
  if (!key || !('PushManager' in window) || !('Notification' in window)) {
    document.querySelectorAll('[data-push-toggle]').forEach(function (b) { b.hidden = true; });
    return;
  }
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var b64ToUint8 = function (b64) {
    var pad = '='.repeat((4 - (b64.length % 4)) % 4);
    var raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    var out = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  };
  var post = function (url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) }).then(function (r) { return r.json(); });
  };
  var paint = function (on) {
    document.querySelectorAll('[data-push-toggle]').forEach(function (b) {
      b.hidden = false;
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      var label = b.querySelector('[data-push-label]') || b;
      label.textContent = on ? say('Turn off notifications', 'নোটিফিকেশন বন্ধ করুন') : say('Turn on notifications', 'নোটিফিকেশন চালু করুন');
    });
  };

  ready.then(function (reg) {
    if (!reg) return;
    return reg.pushManager.getSubscription().then(function (sub) {
      paint(!!sub);
      // Re-link an existing subscription after signing in, once per browser session.
      if (sub && document.body.hasAttribute('data-signed-in') && !sessionStorage.getItem('sva-push-linked')) {
        post('/push/subscribe', sub.toJSON()).then(function () { sessionStorage.setItem('sva-push-linked', '1'); }).catch(function () {});
      }
    });
  });

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-push-toggle]');
    if (!btn) return;
    e.preventDefault();
    btn.disabled = true;
    ready.then(function (reg) {
      if (!reg) throw new Error('no-sw');
      return reg.pushManager.getSubscription().then(function (sub) {
        if (sub) {
          return post('/push/unsubscribe', { endpoint: sub.endpoint }).then(function () { return sub.unsubscribe(); }).then(function () { paint(false); toast(say('Notifications are off for this browser.', 'এই ব্রাউজারে নোটিফিকেশন বন্ধ।')); });
        }
        return Notification.requestPermission().then(function (perm) {
          if (perm !== 'granted') { toast(say('Notifications are blocked in your browser settings.', 'ব্রাউজারের সেটিংসে নোটিফিকেশন বন্ধ করা আছে।')); return; }
          return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToUint8(key.content) })
            .then(function (s) { return post('/push/subscribe', s.toJSON()); })
            .then(function (r) { paint(true); toast(r.message || say('Notifications are on.', 'নোটিফিকেশন চালু হয়েছে।')); });
        });
      });
    }).catch(function () { toast(say('Notifications are not available on this browser.', 'এই ব্রাউজারে নোটিফিকেশন পাওয়া যাচ্ছে না।')); })
      .then(function () { btn.disabled = false; });
  });
})();
