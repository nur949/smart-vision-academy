/* Question Bank: answer reveal, read/bookmark, All/Read/Unread filter, report. */
(function () {
  var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  function post(url, body) {
    return fetch(url, {
      method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json',
        'Content-Type': body ? 'application/json' : undefined },
      body: body ? JSON.stringify(body) : null
    });
  }

  document.addEventListener('click', function (e) {
    var show = e.target.closest('[data-show-answer]');
    if (show) {
      var card = show.closest('.qb-q');
      var ans = card.querySelector('.qb-answer');
      var open = ans.hasAttribute('hidden');
      if (open) { ans.removeAttribute('hidden'); } else { ans.setAttribute('hidden', ''); }
      card.classList.toggle('answer-open', open);
      var sp = show.querySelector('span'); if (sp) sp.textContent = open ? window.svaT('Hide answer') : window.svaT('Show answer');
      return;
    }
    var bm = e.target.closest('[data-bookmark]');
    if (bm) {
      post(bm.dataset.bookmark).then(function (r) { return r.json(); }).then(function (d) {
        bm.classList.toggle('on', !!d.bookmarked);
      }).catch(function () {});
      return;
    }
    var rd = e.target.closest('[data-read]');
    if (rd) {
      var card2 = rd.closest('.qb-q');
      var nowRead = !rd.classList.contains('on');
      post(rd.dataset.read, { read: nowRead }).then(function () {
        rd.classList.toggle('on', nowRead);
        if (card2) card2.classList.toggle('is-read', nowRead);
        var sp2 = rd.querySelector('span'); if (sp2) sp2.textContent = nowRead ? window.svaT('Read') : window.svaT('Mark read');
      }).catch(function () {});
      return;
    }
    var rep = e.target.closest('[data-report]');
    if (rep) {
      var modal = document.querySelector('[data-report-modal]');
      if (modal) {
        modal.querySelector('[data-report-form]').action = rep.dataset.report;
        modal.querySelector('[data-report-form]').hidden = false;
        modal.querySelector('.qb-modal-ok').hidden = true;
        modal.hidden = false; document.body.style.overflow = 'hidden';
      }
      return;
    }
    if (e.target.closest('[data-report-close]') || e.target.matches('[data-report-modal]')) {
      var m = document.querySelector('[data-report-modal]'); if (m) { m.hidden = true; document.body.style.overflow = ''; }
    }
  });

  // All / Read / Unread filter.
  var bar = document.querySelector('[data-qb-read]');
  if (bar) {
    bar.querySelectorAll('[data-filter]').forEach(function (b) {
      b.addEventListener('click', function () {
        bar.querySelectorAll('[data-filter]').forEach(function (x) { x.classList.toggle('active', x === b); });
        var f = b.dataset.filter;
        document.querySelectorAll('.qb-q').forEach(function (c) {
          var read = c.classList.contains('is-read');
          c.style.display = (f === 'all' || (f === 'read' && read) || (f === 'unread' && !read)) ? '' : 'none';
        });
      });
    });
    var all = bar.querySelector('[data-show-all]');
    if (all) all.addEventListener('change', function () {
      document.querySelectorAll('.qb-q').forEach(function (c) {
        var ans = c.querySelector('.qb-answer'), btn = c.querySelector('[data-show-answer] span');
        if (!ans) return;
        if (all.checked) { ans.removeAttribute('hidden'); c.classList.add('answer-open'); if (btn) btn.textContent = window.svaT('Hide answer'); }
        else { ans.setAttribute('hidden', ''); c.classList.remove('answer-open'); if (btn) btn.textContent = window.svaT('Show answer'); }
      });
    });
  }

  // Report submit.
  var form = document.querySelector('[data-report-form]');
  if (form) form.addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(form);
    post(form.action, { reason: fd.get('reason'), note: fd.get('note'), paper_id: fd.get('paper_id') }).then(function () {
      form.hidden = true; document.querySelector('.qb-modal-ok').hidden = false;
    }).catch(function () {});
  });

  // Fast practice: tap option -> instant feedback.
  document.querySelectorAll("[data-fast]").forEach(function (card) {
    var done = false;
    card.querySelectorAll(".qb-fast-opt").forEach(function (btn) {
      btn.addEventListener("click", function () {
        if (done) return; done = true;
        post(card.dataset.fast, { selected: parseInt(btn.dataset.opt, 10) }).then(function (r) { return r.json(); }).then(function (d) {
          card.querySelectorAll(".qb-fast-opt").forEach(function (b) {
            if (parseInt(b.dataset.opt, 10) === d.answer) b.classList.add("right");
            else if (b === btn) b.classList.add("wrong");
            b.disabled = true;
          });
          var fb = card.querySelector(".qb-fast-fb");
          fb.innerHTML = (d.correct ? "<b class='ok'>Correct.</b> " : "<b class='no'>Not correct.</b> ") + (d.explanation || "");
          fb.hidden = false;
        }).catch(function () { done = false; });
      });
    });
  });
})();
