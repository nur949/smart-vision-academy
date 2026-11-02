/* Exam system components (Alpine CSP build: no inline expressions). */
document.addEventListener('alpine:init', function () {
  var bn = document.documentElement.lang === 'bn';
  var digits = function (v) {
    var s = String(v);
    return bn ? s.replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : s;
  };
  var pad = function (n) { return digits(n < 10 ? '0' + n : String(n)); };

  Alpine.data('epCountdown', function () {
    return {
      target: 0,
      days: '0',
      hours: '00',
      minutes: '00',
      seconds: '00',
      timer: null,
      init: function () {
        this.target = Date.parse(this.$root.dataset.target || '') || 0;
        this.tick();
        this.timer = setInterval(this.tick.bind(this), 1000);
      },
      destroy: function () { clearInterval(this.timer); },
      tick: function () {
        var left = Math.max(0, Math.floor((this.target - Date.now()) / 1000));
        this.days = digits(Math.floor(left / 86400));
        this.hours = pad(Math.floor(left % 86400 / 3600));
        this.minutes = pad(Math.floor(left % 3600 / 60));
        this.seconds = pad(left % 60);
        if (left === 0) {
          clearInterval(this.timer);
        }
      }
    };
  });

  Alpine.data('epDaily', function () {
    return {
      url: '',
      total: 0,
      score: 0,
      answered: 0,
      saved: false,
      busy: false,
      error: '',
      init: function () {
        var d = this.$root.dataset;
        this.url = d.url;
        this.total = parseInt(d.total, 10) || 0;
        this.score = parseInt(d.score, 10) || 0;
        this.answered = parseInt(d.answered, 10) || 0;
        this.saved = d.saved === '1';
      },
      get scoreText() {
        return digits(this.score) + ' / ' + digits(this.total);
      },
      pick: function (event) {
        var btn = event.currentTarget;
        var qid = parseInt(btn.dataset.q, 10);
        var opt = parseInt(btn.dataset.o, 10);
        var root = this.$root;
        var card = root.querySelector('.ep-q[data-q="' + qid + '"]');
        if (this.busy || !card || card.classList.contains('is-done')) {
          return;
        }
        this.busy = true;
        this.error = '';
        btn.classList.add('is-busy');
        var token = document.querySelector('meta[name="csrf-token"]');
        var self = this;
        fetch(this.url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify({ question_id: qid, option: opt })
        }).then(function (r) {
          if (!r.ok) { throw new Error(r.status === 429 ? 'slow' : 'fail'); }
          return r.json();
        }).then(function (res) {
          var picked = typeof res.picked === 'number' ? res.picked : opt;
          card.classList.add('is-done');
          card.querySelectorAll('.ep-opt').forEach(function (b) {
            var o = parseInt(b.dataset.o, 10);
            b.disabled = true;
            b.classList.remove('is-busy');
            if (o === res.correct) { b.classList.add('is-right'); } else if (o === picked) { b.classList.add('is-wrong'); }
          });
          var ex = card.querySelector('.ep-explain');
          if (ex && res.explanation) {
            ex.textContent = res.explanation;
            ex.hidden = false;
          }
          if (self.saved && typeof res.score === 'number') {
            self.score = res.score;
            self.answered = res.answered;
          } else {
            self.answered += 1;
            if (res.is_correct) { self.score += 1; }
          }
        }).catch(function (e) {
          btn.classList.remove('is-busy');
          self.error = e.message === 'slow'
            ? (bn ? 'একটু ধীরে। কয়েক সেকেন্ড পর আবার চেষ্টা করুন।' : 'Slow down a little. Try again in a few seconds.')
            : (bn ? 'উত্তর যাচাই করা যায়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।' : 'Could not check the answer. Check your connection and try again.');
        }).finally(function () {
          self.busy = false;
        });
      }
    };
  });
});
