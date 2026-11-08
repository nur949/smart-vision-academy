/* Challenges (Alpine CSP build: components only, no inline expressions).
   The server owns the clock and the scoring; the countdown here only shows the
   seconds it was given and reloads at zero so the server can close the run. */
document.addEventListener('alpine:init', function () {
  var bn = document.documentElement.lang === 'bn';
  var digits = function (v) {
    var s = String(v);
    return bn ? s.replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : s;
  };
  var pad = function (n) { return n < 10 ? '0' + n : String(n); };
  var clock = function (secs) { return digits(Math.floor(secs / 60) + ':' + pad(secs % 60)); };

  Alpine.data('challengeClock', function () {
    return {
      end: 0,
      display: '--:--',
      warning: false,
      over: false,
      announce: '',
      timer: null,
      init: function () {
        this.end = Date.now() + (parseInt(this.$root.dataset.left, 10) || 0) * 1000;
        this.tick();
        this.timer = setInterval(this.tick.bind(this), 250);
      },
      destroy: function () { clearInterval(this.timer); },
      get stateClass() {
        return this.over ? 'is-over' : (this.warning ? 'is-warn' : '');
      },
      tick: function () {
        var left = Math.max(0, Math.ceil((this.end - Date.now()) / 1000));
        this.display = clock(left);
        var warn = left > 0 && left <= 30;
        if (warn && !this.warning) {
          this.announce = this.$root.dataset.warnText || '';
        }
        this.warning = warn;
        if (left === 0 && !this.over) {
          this.over = true;
          this.announce = this.$root.dataset.overText || '';
          clearInterval(this.timer);
          document.querySelectorAll('[data-ch-answer] button').forEach(function (b) { b.disabled = true; });
          setTimeout(function () { window.location.reload(); }, 800);
        }
      }
    };
  });

  Alpine.data('challengeForm', function () {
    return {
      mode: 'invite',
      seconds: '60',
      count: '10',
      query: '',
      pickedId: '',
      pickedName: '',
      pickedHint: '',
      searching: false,
      pending: null,
      init: function () {
        var d = this.$root.dataset;
        this.mode = d.mode || 'invite';
        this.seconds = d.seconds || '60';
        this.count = d.count || '10';
        this.pickedId = d.oldId || '';
        this.pickedName = d.oldName || '';
      },
      get isInvite() { return this.mode === 'invite'; },
      get hasPick() { return this.pickedId !== ''; },
      get noPick() { return this.pickedId === ''; },
      get totalLabel() {
        var total = (parseInt(this.count, 10) || 0) * (parseInt(this.seconds, 10) || 0);
        return clock(Math.max(0, total));
      },
      search: function () {
        clearTimeout(this.pending);
        this.pending = setTimeout(this.runSearch.bind(this), 300);
      },
      runSearch: function () {
        var self = this;
        var term = this.query.trim();
        var list = this.$root.querySelector('[data-ch-results]');
        if (term.length < 3) {
          list.hidden = true;
          list.textContent = '';
          return;
        }
        this.searching = true;
        fetch(this.$root.dataset.searchUrl + '?q=' + encodeURIComponent(term), {
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin'
        }).then(function (r) { return r.ok ? r.json() : { results: [] }; })
          .then(function (data) { self.render(data.results || []); })
          .catch(function () { self.render([]); })
          .then(function () { self.searching = false; });
      },
      render: function (rows) {
        var self = this;
        var list = this.$root.querySelector('[data-ch-results]');
        list.textContent = '';
        if (!rows.length) {
          var none = document.createElement('li');
          none.className = 'ch-none';
          none.textContent = this.$root.dataset.noneText || '';
          list.appendChild(none);
        }
        rows.forEach(function (row) {
          var li = document.createElement('li');
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.dataset.id = row.id;
          btn.dataset.name = row.name;
          btn.dataset.hint = row.hint || '';
          var av = document.createElement('span');
          av.className = 'ch-av';
          av.textContent = row.initials || '';
          var txt = document.createElement('span');
          var strong = document.createElement('strong');
          strong.textContent = row.name;
          var small = document.createElement('small');
          small.textContent = row.hint || '';
          txt.appendChild(strong);
          txt.appendChild(small);
          btn.appendChild(av);
          btn.appendChild(txt);
          btn.addEventListener('click', function () { self.choose(btn.dataset); });
          li.appendChild(btn);
          list.appendChild(li);
        });
        list.hidden = false;
      },
      choose: function (data) {
        this.pickedId = String(data.id || '');
        this.pickedName = data.name || '';
        this.pickedHint = data.hint || '';
        this.query = '';
        var list = this.$root.querySelector('[data-ch-results]');
        list.hidden = true;
        list.textContent = '';
      },
      clearPick: function () {
        this.pickedId = '';
        this.pickedName = '';
        this.pickedHint = '';
      }
    };
  });

  Alpine.data('challengeShare', function () {
    return {
      label: '',
      init: function () { this.label = this.$root.dataset.copyText || ''; },
      copy: function () {
        var self = this;
        var input = this.$root.querySelector('input');
        var done = function () {
          self.label = self.$root.dataset.copiedText || '';
          setTimeout(function () { self.label = self.$root.dataset.copyText || ''; }, 2000);
        };
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(input.value).then(done).catch(function () { input.select(); });
        } else {
          input.select();
          try { document.execCommand('copy'); done(); } catch (e) { /* the field stays selected for a manual copy */ }
        }
      }
    };
  });
});

document.addEventListener('submit', function (e) {
  var form = e.target;
  if (!(form instanceof HTMLFormElement)) {
    return;
  }
  if (form.dataset.chConfirm && !window.confirm(form.dataset.chConfirm)) {
    e.preventDefault();
    return;
  }
  if (form.hasAttribute('data-ch-once')) {
    if (form.dataset.sent === '1') {
      e.preventDefault();
      return;
    }
    form.dataset.sent = '1';
    form.querySelectorAll('button[type=submit]').forEach(function (b) { b.setAttribute('aria-busy', 'true'); });
  }
});
