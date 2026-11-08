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
  function toast(msg) {
    if (!window.svaToast) return;
    var span = document.createElement('span');
    span.textContent = msg;
    window.svaToast(span.innerHTML);
  }
  // Learner actions: busy state while the request runs, a toast instead of a silent failure.
  function act(el, url, body, onOk) {
    if (el.getAttribute('aria-busy') === 'true') return Promise.resolve();
    el.setAttribute('aria-busy', 'true');
    el.disabled = true;
    return post(url, body).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (d) {
        if (!r.ok) throw new Error(r.status === 403 && d.message ? d.message : '');
        return d;
      });
    }).then(onOk).catch(function (err) {
      toast(err.message || window.svaT('Could not save. Please try again.'));
      throw err;
    }).finally(function () {
      el.removeAttribute('aria-busy');
      el.disabled = false;
    });
  }

  // Rejects with the server's message so callers can show it instead of failing silently.
  function getJson(url) {
    return fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (d) {
          if (!r.ok) { var err = new Error(d.message || ''); err.upgrade = d.upgrade_url; err.upgradeLabel = d.upgrade_label; throw err; }
          return d;
        });
      });
  }

  // Answers are fetched on demand and rendered with textContent only.
  function answerBlock(cls, label, text) {
    var div = document.createElement('div'), strong = document.createElement('strong'), p = document.createElement('p');
    div.className = cls; strong.textContent = label; p.textContent = text;
    div.appendChild(strong); div.appendChild(p);
    return div;
  }
  // Explanation folds open under its own heading; an empty one says so instead of vanishing.
  function explBlock(label, text, empty) {
    var d = document.createElement('details'), sm = document.createElement('summary'), p = document.createElement('p');
    d.className = 'qb-expl' + (empty ? ' is-empty' : ''); d.open = !empty;
    sm.textContent = label; p.textContent = text || '';
    d.appendChild(sm); d.appendChild(p);
    return d;
  }
  function note(cls, text) {
    var p = document.createElement('p'); p.className = cls; p.textContent = text; return p;
  }
  function fillAnswer(card, a) {
    var box = card.querySelector('.qb-answer'), body = box.querySelector('[data-a-body]'), line = box.querySelector('.qb-ans-line');
    body.textContent = '';
    if (a.correct !== null && line) {
      line.querySelector('[data-a-label]').textContent = a.correct_label;
      line.querySelector('[data-a-text]').textContent = a.correct_text;
      line.hidden = false;
      card.querySelectorAll('.qb-opt').forEach(function (li) { li.dataset.correct = parseInt(li.dataset.opt, 10) === a.correct ? '1' : '0'; });
    }
    if (a.model_answer) body.appendChild(answerBlock('qb-model', a.model_label, a.model_answer));
    if (a.guidance) body.appendChild(answerBlock('qb-guide', a.guidance_label, a.guidance));
    body.appendChild(explBlock(a.explanation_label, a.explanation || a.no_explanation, !a.explanation));
    if (a.fact_note) body.appendChild(note('qb-factdate', a.fact_note));
    if (a.origin_note) body.appendChild(note('qb-note', a.origin_note));
    box.dataset.loaded = '1';
  }
  function failAnswer(card, msg, url, label) {
    var body = card.querySelector('.qb-answer [data-a-body]');
    body.textContent = '';
    body.appendChild(note('qb-ans-error', msg || window.svaT('Could not load the answer. Please try again.')));
    if (url) body.appendChild(upgradeLink(url, label));
  }
  // Locked answers point to Pro (or to log in); the link is built with textContent only.
  function upgradeLink(url, label) {
    var a = document.createElement('a');
    a.href = url; a.className = 'qb-pro-link'; a.textContent = label || 'Pro';
    return a;
  }
  function setLoading(card, on) {
    var box = card.querySelector('.qb-answer'), btn = card.querySelector('[data-show-answer]');
    box.classList.toggle('is-loading', on);
    if (btn) { btn.disabled = on; btn.setAttribute('aria-busy', on ? 'true' : 'false'); }
    if (on) {
      var body = box.querySelector('[data-a-body]');
      body.textContent = '';
      body.appendChild(note('qb-ans-loading', window.svaT('Loading answer...')));
    }
  }
  function setOpen(card, open) {
    var ans = card.querySelector('.qb-answer'), sp = card.querySelector('[data-show-answer] span');
    if (!ans) return;
    if (open) { ans.removeAttribute('hidden'); } else { ans.setAttribute('hidden', ''); }
    card.classList.toggle('answer-open', open && ans.dataset.loaded === '1');
    if (sp) sp.textContent = open ? window.svaT('Hide answer') : window.svaT('Show answer');
  }
  function loadAnswer(card) {
    var box = card.querySelector('.qb-answer');
    if (box.dataset.loaded === '1') return Promise.resolve();
    setLoading(card, true);
    return getJson(box.dataset.answerUrl).then(function (d) {
      var a = (d.answers || [])[0];
      if (a) fillAnswer(card, a); else failAnswer(card, '');
    }).catch(function (err) { failAnswer(card, err.message, err.upgrade, err.upgradeLabel); })
      .then(function () { setLoading(card, false); setOpen(card, !box.hasAttribute('hidden')); });
  }

  // Tap an option: check it right there, mark right and wrong, show the explanation.
  function pick(btn) {
    var card = btn.closest('.qb-q');
    if (!card || card.dataset.picked === '1' || card.getAttribute('aria-busy') === 'true') return;
    var fb = card.querySelector('.qb-pick-fb'), chosen = parseInt(btn.dataset.opt, 10);
    card.setAttribute('aria-busy', 'true');
    btn.classList.add('is-checking');
    post(card.dataset.pickUrl, { selected: chosen }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, d: d }; });
    }).then(function (res) {
      var d = res.d;
      fb.textContent = '';
      if (!res.ok) {
        fb.appendChild(note('qb-pick-msg', d.message || window.svaT('Could not check this answer. Please try again.')));
        if (d.upgrade_url) fb.appendChild(upgradeLink(d.upgrade_url, d.upgrade_label));
        fb.className = 'qb-pick-fb is-locked';
        fb.hidden = false;
        return;
      }
      card.dataset.picked = '1';
      card.classList.add('is-picked', d.correct ? 'picked-right' : 'picked-wrong', 'is-read');
      card.querySelectorAll('[data-pick]').forEach(function (b) {
        var n = parseInt(b.dataset.opt, 10);
        if (n === d.answer) b.classList.add('right');
        else if (n === chosen) b.classList.add('wrong');
        b.disabled = true;
        b.setAttribute('aria-pressed', n === chosen ? 'true' : 'false');
      });
      var verdict = document.createElement('strong');
      verdict.textContent = d.verdict;
      fb.appendChild(verdict);
      if (d.explanation) fb.appendChild(note('qb-pick-expl', d.explanation));
      fb.className = 'qb-pick-fb ' + (d.correct ? 'is-right' : 'is-wrong');
      fb.hidden = false;
      var rb = card.querySelector('.qb-read-btn');
      if (rb) { rb.classList.add('on'); var s = rb.querySelector('span'); if (s) s.textContent = window.svaT('Read'); }
    }).catch(function () {
      fb.textContent = '';
      fb.appendChild(note('qb-pick-msg', window.svaT('Could not check this answer. Please try again.')));
      fb.className = 'qb-pick-fb is-locked';
      fb.hidden = false;
    }).finally(function () {
      card.removeAttribute('aria-busy');
      btn.classList.remove('is-checking');
    });
  }

  document.addEventListener('click', function (e) {
    var opt = e.target.closest('[data-pick]');
    if (opt) { pick(opt); return; }
    var show = e.target.closest('[data-show-answer]');
    if (show) {
      var card = show.closest('.qb-q');
      var ans = card.querySelector('.qb-answer');
      if (!ans) return;
      var open = ans.hasAttribute('hidden');
      setOpen(card, open);
      if (open) loadAnswer(card);
      return;
    }
    var cp = e.target.closest('[data-copy-link]');
    if (cp) {
      var link = cp.dataset.copyLink;
      var done = function () { toast(cp.dataset.copied || link); };
      if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(link).then(done, function () { window.prompt('', link); }); } else { window.prompt('', link); }
      return;
    }
    var bm = e.target.closest('[data-bookmark]');
    if (bm) {
      act(bm, bm.dataset.bookmark, null, function (d) {
        bm.classList.toggle('on', !!d.bookmarked);
        bm.setAttribute('aria-pressed', d.bookmarked ? 'true' : 'false');
      }).catch(function () { /* already reported in a toast */ });
      return;
    }
    var rd = e.target.closest('[data-read]');
    if (rd) {
      var card2 = rd.closest('.qb-q');
      var nowRead = !rd.classList.contains('on');
      act(rd, rd.dataset.read, { read: nowRead }, function () {
        rd.classList.toggle('on', nowRead);
        if (card2) card2.classList.toggle('is-read', nowRead);
        var sp2 = rd.querySelector('span'); if (sp2) sp2.textContent = nowRead ? window.svaT('Read') : window.svaT('Mark read');
      }).catch(function () { /* already reported in a toast */ });
      return;
    }
    var rep = e.target.closest('[data-report]');
    if (rep) {
      var modal = document.querySelector('[data-report-modal]');
      if (modal) {
        modal.querySelector('[data-report-form]').action = rep.dataset.report;
        modal.querySelector('[data-report-form]').hidden = false;
        modal.querySelector('.qb-modal-ok').hidden = true;
        var repErr = modal.querySelector('[data-report-error]'); if (repErr) repErr.hidden = true;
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
      var cards = Array.prototype.filter.call(document.querySelectorAll('.qb-q'), function (c) { return c.querySelector('.qb-answer'); });
      cards.forEach(function (c) { setOpen(c, all.checked); });
      if (!all.checked) return;
      var pending = cards.filter(function (c) { return c.querySelector('.qb-answer').dataset.loaded !== '1'; });
      if (!bar.dataset.answersUrl) { pending.forEach(loadAnswer); return; }
      // One request per 100 questions keeps long papers well under the rate limit.
      for (var i = 0; i < pending.length; i += 100) {
        (function (chunk) {
          chunk.forEach(function (c) { setLoading(c, true); });
          var ids = chunk.map(function (c) { return c.dataset.qid; }).join(',');
          var url = bar.dataset.answersUrl + (bar.dataset.answersUrl.indexOf('?') === -1 ? '?' : '&') + 'ids=' + encodeURIComponent(ids);
          getJson(url).then(function (d) {
            var byId = {};
            (d.answers || []).forEach(function (a) { byId[a.id] = a; });
            chunk.forEach(function (c) {
              var a = byId[c.dataset.qid];
              if (a) fillAnswer(c, a);
              else if (d.locked_ids && d.locked_ids.indexOf(parseInt(c.dataset.qid, 10)) !== -1) failAnswer(c, d.message, d.upgrade_url, d.upgrade_label);
              else failAnswer(c, window.svaT('The answer to this question is not available yet.'));
            });
          }).catch(function (err) {
            chunk.forEach(function (c) { failAnswer(c, err.message); });
          }).then(function () {
            chunk.forEach(function (c) { setLoading(c, false); setOpen(c, !c.querySelector('.qb-answer').hasAttribute('hidden')); });
          });
        })(pending.slice(i, i + 100));
      }
    });
  }

  // Report submit.
  var form = document.querySelector('[data-report-form]');
  if (form) form.addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(form), sendBtn = form.querySelector('[data-report-send]') || form, err = form.querySelector('[data-report-error]');
    if (err) err.hidden = true;
    var sent = act(sendBtn, form.action, { reason: fd.get('reason'), note: fd.get('note'), paper_id: fd.get('paper_id') }, function () {
      form.hidden = true; document.querySelector('.qb-modal-ok').hidden = false;
    });
    sent.catch(function () { if (err) err.hidden = false; });
  });

  // Fast practice: tap option -> instant feedback.
  document.querySelectorAll("[data-fast]").forEach(function (card) {
    var done = false;
    card.querySelectorAll(".qb-fast-opt").forEach(function (btn) {
      btn.addEventListener("click", function () {
        if (done) return; done = true;
        var fb = card.querySelector(".qb-fast-fb");
        card.classList.add("is-loading");
        post(card.dataset.fast, { selected: parseInt(btn.dataset.opt, 10) }).then(function (r) {
          return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, status: r.status, d: d }; });
        }).then(function (res) {
          card.classList.remove("is-loading");
          var d = res.d;
          fb.textContent = "";
          if (!res.ok) {
            // A locked answer stays locked; other failures can be retried.
            if (res.status !== 403 && res.status !== 402) done = false;
            fb.appendChild(note("no", d.message || window.svaT("Could not check this answer. Please try again.")));
            if (d.upgrade_url) fb.appendChild(upgradeLink(d.upgrade_url, d.upgrade_label));
            fb.hidden = false;
            return;
          }
          card.querySelectorAll(".qb-fast-opt").forEach(function (b) {
            if (parseInt(b.dataset.opt, 10) === d.answer) b.classList.add("right");
            else if (b === btn) b.classList.add("wrong");
            b.disabled = true;
          });
          var verdict = document.createElement("b");
          verdict.className = d.correct ? "ok" : "no";
          verdict.textContent = d.verdict;
          fb.appendChild(verdict);
          if (d.explanation) fb.appendChild(document.createTextNode(" " + d.explanation));
          fb.hidden = false;
        }).catch(function () {
          card.classList.remove("is-loading");
          done = false;
          fb.textContent = "";
          fb.appendChild(note("no", window.svaT("Could not check this answer. Please try again.")));
          fb.hidden = false;
        });
      });
    });
  });

  // Study time: count only while the tab is visible and the learner did something in the last minute.
  var pingEl = document.querySelector('[data-qb-ping]');
  if (pingEl) {
    var lastActive = Date.now(), pendingSeconds = 0, tick = 15;
    ['pointerdown', 'keydown', 'scroll', 'touchstart', 'mousemove'].forEach(function (ev) {
      window.addEventListener(ev, function () { lastActive = Date.now(); }, { passive: true });
    });
    var flush = function (leaving) {
      if (pendingSeconds < 1) return;
      var seconds = Math.min(pendingSeconds, 120);
      pendingSeconds = 0;
      fetch(pingEl.dataset.qbPing, {
        method: 'POST', keepalive: !!leaving, credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ seconds: seconds })
      }).catch(function () { /* a lost heartbeat only undercounts; never interrupt study for it */ });
    };
    setInterval(function () {
      if (document.visibilityState === 'visible' && Date.now() - lastActive < 60000) pendingSeconds += tick;
    }, tick * 1000);
    setInterval(function () { flush(false); }, 60000);
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') flush(true); });
  }
})();
