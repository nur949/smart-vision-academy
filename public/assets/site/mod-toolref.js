/* Study tools: reference charts and clinical templates. Alpine CSP build, so
   templates only call plain getters and methods defined here. */
(function () {
  'use strict';

  function readJson(el, key, fallback) {
    try { return JSON.parse(el.dataset[key] || '') || fallback; } catch (e) { return fallback; }
  }

  function lines(text) {
    return String(text || '').split(/\r\n|\r|\n/).map(function (l) { return l.trim(); }).filter(Boolean);
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-tr-print]');
    if (btn) { e.preventDefault(); window.print(); }
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.hasAttribute('data-tr-nosubmit')) { e.preventDefault(); return; }
    var msg = form.getAttribute('data-tr-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); }
  });

  document.addEventListener('alpine:init', function () {
    Alpine.data('trFilter', function () {
      return {
        q: '',
        apply: function () {
          var term = this.q.trim().toLowerCase();
          this.$root.querySelectorAll('[data-name]').forEach(function (el) {
            el.hidden = term !== '' && el.dataset.name.indexOf(term) === -1;
          });
        }
      };
    });

    Alpine.data('trCarePlan', function () {
      return {
        library: [],
        title: '',
        patient_summary: '',
        diagnosis_entry_id: '',
        assessment: '',
        diagnosis: '',
        goals: '',
        interventions: '',
        rationale: '',
        evaluation: '',
        init: function () {
          this.library = readJson(this.$root, 'library', []);
          var plan = readJson(this.$root, 'plan', {});
          var self = this;
          ['title', 'patient_summary', 'diagnosis_entry_id', 'assessment', 'diagnosis', 'goals', 'interventions', 'rationale', 'evaluation'].forEach(function (k) {
            if (plan[k] !== undefined && plan[k] !== null) { self[k] = String(plan[k]); }
          });
        },
        pickDiagnosis: function () {
          var id = String(this.diagnosis_entry_id);
          var d = this.library.find(function (x) { return String(x.id) === id; });
          if (!d) { return; }
          var statement = d.title;
          if (d.related) { statement += ' related to ' + d.related.replace(/\.$/, ''); }
          if (d.signs) { statement += ' as evidenced by ' + d.signs; }
          this.diagnosis = statement;
          this.goals = d.goal || '';
          this.interventions = d.interventions || '';
          this.rationale = d.rationale || '';
        },
        get rows() {
          var i = lines(this.interventions);
          var r = lines(this.rationale);
          var out = [];
          for (var n = 0; n < Math.max(i.length, r.length, 3); n++) {
            out.push({ n: n, i: i[n] || '', r: r[n] || '' });
          }
          return out;
        }
      };
    });

    Alpine.data('trOsce', function () {
      return {
        total: 0,
        done: 0,
        init: function () {
          this.total = this.$root.querySelectorAll('input[type="checkbox"]').length;
          this.tally();
        },
        tally: function () {
          this.done = this.$root.querySelectorAll('input[type="checkbox"]:checked').length;
        },
        reset: function () {
          this.$root.querySelectorAll('input[type="checkbox"]').forEach(function (c) { c.checked = false; });
          this.done = 0;
        },
        get percent() {
          return this.total ? Math.round(this.done / this.total * 100) : 0;
        },
        get scoreText() {
          return this.done + ' / ' + this.total + ' (' + this.percent + '%)';
        },
        get barStyle() {
          return 'width: ' + this.percent + '%';
        }
      };
    });
  });
})();
