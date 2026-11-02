/* Engagement module: daily question and lesson notes (Alpine CSP build). */
(function () {
  'use strict';

  var token = function () {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  };
  var post = function (url, body, method) {
    return fetch(url, {
      method: method || 'POST', body: body, credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token(), 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, data: d }; });
    });
  };
  var clock = function (s) {
    s = Math.max(0, Math.floor(s));
    var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    return h ? h + ':' + pad(m) + ':' + pad(sec) : m + ':' + pad(sec);
  };
  var parseClock = function (txt) {
    txt = String(txt || '').trim().replace(/[০-৯]/g, function (d) { return String('০১২৩৪৫৬৭৮৯'.indexOf(d)); });
    if (!txt) return null;
    if (!/^\d{1,2}(:\d{1,2}){0,2}$/.test(txt)) return NaN;
    return txt.split(':').reduce(function (acc, part) { return acc * 60 + parseInt(part, 10); }, 0);
  };

  var register = function (Alpine) {
    Alpine.data('dailyQuestion', function () {
      return {
        done: false, busy: false, verdict: '', explanation: '', stats: '', error: '', good: false,
        init: function () {
          this.done = this.$root.dataset.done === '1';
        },
        get goodClass() { return this.good ? 'good' : ''; },
        get hasExplanation() { return this.explanation !== ''; },
        get hasStats() { return this.stats !== ''; },
        get hasError() { return this.error !== ''; },
        choose: function (e) {
          if (this.done || this.busy) return;
          var self = this, root = this.$root, picked = e.currentTarget.dataset.i;
          var fd = new FormData();
          fd.append('question', root.dataset.question);
          fd.append('chosen', picked);
          this.busy = true; this.error = '';
          post(root.dataset.url, fd).then(function (res) {
            self.busy = false;
            if (!res.ok) { self.error = res.data.message || root.dataset.failed; return; }
            var d = res.data;
            self.done = true; self.good = !!d.is_correct;
            self.verdict = d.verdict || ''; self.explanation = d.explanation || ''; self.stats = d.stats || '';
            root.querySelectorAll('[data-i]').forEach(function (b) {
              var i = parseInt(b.dataset.i, 10);
              b.disabled = true;
              b.classList.toggle('is-right', i === d.correct);
              b.classList.toggle('is-wrong', i === d.chosen && i !== d.correct);
            });
          }).catch(function () { self.busy = false; self.error = root.dataset.failed; });
        },
      };
    });

    /* Notes and bookmarks beside the lesson player. Reads the time from the YouTube or Vimeo iframe. */
    Alpine.data('lessonNotes', function () {
      return {
        notes: [], type: 'note', body: '', time: '', current: 0, busy: false, error: '', canSeek: false,
        init: function () {
          var self = this;
          this.canSeek = this.$root.dataset.seek === '1';
          var raw = [];
          try { raw = JSON.parse(this.$root.dataset.notes || '[]'); } catch (x) { raw = []; }
          this.notes = raw.map(function (n) { return self.decorate(n); });
          window.addEventListener('message', function (e) {
            var f = self.frame();
            if (!f || e.source !== f.contentWindow) return;
            var d = e.data;
            if (typeof d === 'string') { try { d = JSON.parse(d); } catch (x) { return; } }
            if (!d) return;
            if (d.info && typeof d.info.currentTime === 'number') self.current = d.info.currentTime;
            if (d.event === 'timeupdate' && d.data && typeof d.data.seconds === 'number') self.current = d.data.seconds;
            if (d.event === 'ready' && self.isVimeo()) self.send({ method: 'addEventListener', value: 'timeupdate' });
          });
          var listen = function () {
            if (self.isVimeo()) self.send({ method: 'addEventListener', value: 'timeupdate' });
            else self.send({ event: 'listening', id: 2, channel: 'widget' });
          };
          setTimeout(listen, 1500);
          setTimeout(listen, 4000);
        },
        frame: function () {
          var main = this.$root.closest('.ll-main');
          return main ? main.querySelector('.ll-player iframe') : null;
        },
        isVimeo: function () { var f = this.frame(); return !!(f && f.src.indexOf('vimeo') !== -1); },
        send: function (o) {
          var f = this.frame();
          if (!f || !f.contentWindow) return;
          f.contentWindow.postMessage(this.isVimeo() ? o : JSON.stringify(o), '*');
        },
        decorate: function (n) {
          var ds = this.$root.dataset;
          n.noSeek = !this.canSeek || n.at === null;
          n.timeText = n.time || '-';
          n.typeLabel = n.type === 'bookmark' ? ds.labelBookmark : ds.labelNote;
          n.label = ds.labelJump + ' ' + n.timeText;
          return n;
        },
        get isEmpty() { return this.notes.length === 0; },
        get noteClass() { return this.type === 'note' ? 'on' : ''; },
        get bookmarkClass() { return this.type === 'bookmark' ? 'on' : ''; },
        get isNote() { return this.type === 'note'; },
        get hasError() { return this.error !== ''; },
        get nowLabel() { return clock(this.current); },
        get hasTime() { return this.current >= 1; },
        setNote: function () { this.type = 'note'; },
        setBookmark: function () { this.type = 'bookmark'; },
        useNow: function () { this.time = clock(this.current); },
        jump: function (e) {
          var at = parseInt(e.currentTarget.dataset.at, 10);
          if (isNaN(at)) return;
          if (this.isVimeo()) {
            this.send({ method: 'setCurrentTime', value: at });
            this.send({ method: 'play' });
          } else {
            this.send({ event: 'command', func: 'seekTo', args: [at, true] });
            this.send({ event: 'command', func: 'playVideo', args: [] });
          }
          var f = this.frame();
          if (f && f.scrollIntoView) f.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
        },
        save: function () {
          if (this.busy) return;
          var root = this.$root, at = parseClock(this.time);
          if (this.time === '' && this.type === 'bookmark' && this.current >= 1) at = Math.floor(this.current);
          if (at !== null && isNaN(at)) { this.error = root.dataset.badTime; return; }
          if (this.type === 'note' && this.body.trim() === '') { this.error = root.dataset.needBody; return; }
          var self = this, fd = new FormData();
          fd.append('type', this.type);
          if (at !== null) fd.append('at_seconds', at);
          if (this.body.trim() !== '') fd.append('body', this.body.trim());
          this.busy = true; this.error = '';
          post(root.dataset.url, fd).then(function (res) {
            self.busy = false;
            if (!res.ok) { self.error = res.data.message || root.dataset.failed; return; }
            self.notes.push(self.decorate(res.data.note));
            self.notes.sort(function (a, b) {
              var x = a.at === null ? 1e9 : a.at, y = b.at === null ? 1e9 : b.at;
              return x - y || a.id - b.id;
            });
            self.body = ''; self.time = '';
          }).catch(function () { self.busy = false; self.error = root.dataset.failed; });
        },
        remove: function (e) {
          var self = this, id = parseInt(e.currentTarget.dataset.id, 10);
          var note = this.notes.find(function (n) { return n.id === id; });
          if (!note || !window.confirm(this.$root.dataset.confirm)) return;
          var fd = new FormData(); fd.append('_method', 'DELETE');
          post(note.delete_url, fd).then(function (res) {
            if (res.ok) self.notes = self.notes.filter(function (n) { return n.id !== id; });
          });
        },
      };
    });
  };

  if (window.Alpine) { register(window.Alpine); }
  else { document.addEventListener('alpine:init', function () { register(window.Alpine); }); }
})();
