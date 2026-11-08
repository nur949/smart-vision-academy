/* OSCE station screen (Alpine CSP build: no inline expressions). The server owns the clock;
   this only counts down from the seconds it was given and reloads to let the server move on. */
document.addEventListener('alpine:init', function () {
  var bn = document.documentElement.lang === 'bn';
  var digits = function (v) {
    var s = String(v);
    return bn ? s.replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : s;
  };
  var pad = function (n) { return n < 10 ? '0' + n : String(n); };

  Alpine.data('osceClock', function () {
    return {
      end: 0,
      warnAt: 60,
      hold: false,
      display: '--:--',
      warning: false,
      over: false,
      announce: '',
      timer: null,
      init: function () {
        var d = this.$root.dataset;
        this.end = Date.now() + (parseInt(d.left, 10) || 0) * 1000;
        this.warnAt = parseInt(d.warn, 10) || 60;
        this.hold = d.hold === '1';
        this.tick();
        this.timer = setInterval(this.tick.bind(this), 250);
      },
      destroy: function () { clearInterval(this.timer); },
      get stateClass() {
        return this.over ? 'is-over' : (this.warning ? 'is-warn' : '');
      },
      tick: function () {
        var left = Math.max(0, Math.ceil((this.end - Date.now()) / 1000));
        this.display = digits(pad(Math.floor(left / 60)) + ':' + pad(left % 60));
        var warn = left > 0 && left <= this.warnAt;
        if (warn && !this.warning) {
          this.announce = this.$root.dataset.warnText || '';
        }
        this.warning = warn;
        if (left === 0 && !this.over) {
          this.over = true;
          this.announce = this.$root.dataset.overText || '';
          clearInterval(this.timer);
          var root = this.$root;
          document.dispatchEvent(new CustomEvent('osce:time-up'));
          if (!this.hold) {
            setTimeout(function () { window.location.reload(); }, root.dataset.delay ? parseInt(root.dataset.delay, 10) : 900);
          }
        }
      }
    };
  });

  Alpine.data('osceMarks', function () {
    return {
      score: '0',
      total: '0',
      saveState: '',
      draftUrl: '',
      pending: null,
      init: function () {
        this.draftUrl = this.$root.dataset.draftUrl || '';
        this.recount();
      },
      recount: function () {
        var score = 0;
        var total = 0;
        var weights = { done: 1, partial: 0.5, not: 0 };
        this.$root.querySelectorAll('[data-item]').forEach(function (row) {
          var marks = parseFloat(row.dataset.marks) || 0;
          var picked = row.querySelector('input[type=radio]:checked');
          total += marks;
          if (picked && weights[picked.value] !== undefined) {
            score += marks * weights[picked.value];
          }
        });
        var fmt = function (n) { return digits(Math.round(n * 100) / 100); };
        this.score = fmt(score);
        this.total = fmt(total);
      },
      changed: function () {
        this.recount();
        if (!this.draftUrl) {
          return;
        }
        clearTimeout(this.pending);
        this.saveState = this.$root.dataset.savingText || '';
        this.pending = setTimeout(this.saveDraft.bind(this), 700);
      },
      saveDraft: function () {
        var self = this;
        var form = this.$root.tagName === 'FORM' ? this.$root : this.$root.querySelector('form');
        fetch(this.draftUrl, {
          method: 'POST',
          body: new FormData(form),
          headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
          credentials: 'same-origin'
        }).then(function (r) {
          self.saveState = r.ok ? (self.$root.dataset.savedText || '') : (self.$root.dataset.failedText || '');
          if (r.status === 409 || r.status === 422) {
            window.location.reload();
          }
        }).catch(function () {
          self.saveState = self.$root.dataset.failedText || '';
        });
      }
    };
  });
});

document.addEventListener('submit', function (e) {
  var form = e.target;
  if (form instanceof HTMLFormElement && form.dataset.osConfirm && !window.confirm(form.dataset.osConfirm)) {
    e.preventDefault();
    return;
  }
  if (form instanceof HTMLFormElement && form.hasAttribute('data-os-once')) {
    if (form.dataset.sent === '1') {
      e.preventDefault();
      return;
    }
    form.dataset.sent = '1';
    form.querySelectorAll('button[type=submit]').forEach(function (b) { b.setAttribute('aria-busy', 'true'); });
  }
});
