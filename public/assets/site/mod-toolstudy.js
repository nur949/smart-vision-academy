/* Study tools (/tools/study): flashcard player, MCQ maker, reference filter, 3D model loader, Pomodoro timer.
   Plain DOM code, all user and server text goes in through textContent. */
(function () {
  'use strict';

  var isBn = (document.documentElement.lang || '').indexOf('bn') === 0;
  var BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

  function digits(v) {
    var s = String(v);
    return isBn ? s.replace(/[0-9]/g, function (d) { return BN[d]; }) : s;
  }
  function fmt(str, vars) {
    return String(str || '').replace(/:([a-z]+)/g, function (m, k) {
      return Object.prototype.hasOwnProperty.call(vars, k) ? (typeof vars[k] === 'number' ? digits(vars[k]) : vars[k]) : m;
    });
  }
  function json(el, key, fallback) {
    try { return JSON.parse(el.dataset[key] || ''); } catch (e) { return fallback; }
  }
  function shuffle(list) {
    var a = list.slice();
    for (var i = a.length - 1; i > 0; i--) {
      var j = Math.floor(Math.random() * (i + 1)), t = a[i];
      a[i] = a[j]; a[j] = t;
    }
    return a;
  }
  function typing(e) {
    var t = e.target;
    return t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable);
  }
  function store(key, value) {
    try {
      if (value === undefined) return JSON.parse(localStorage.getItem(key) || 'null');
      localStorage.setItem(key, JSON.stringify(value));
    } catch (e) { return null; }
    return null;
  }

  /* ---------------- Flashcards ---------------- */
  function initFlash(root) {
    var cards = json(root, 'cards', []), T = json(root, 't', {});
    var review = root.dataset.mode === 'review', url = root.dataset.reviewUrl || '';
    var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var q = function (s) { return root.querySelector(s); };
    var card = q('[data-card]'), front = q('[data-front]'), back = q('[data-back]'), img = q('[data-img]');
    var pos = q('[data-pos]'), bar = q('[data-bar]'), done = q('[data-done]'), msg = q('[data-msg]');
    var showRow = q('[data-show-row]'), rateRow = q('[data-rate-row]');
    var queue = cards.slice(), index = 0, flipped = false, busy = false, finished = 0;

    function setFlip(on) {
      flipped = on;
      card.classList.toggle('is-flipped', on);
      if (review) {
        showRow.hidden = on;
        rateRow.hidden = !on;
        if (on) { var first = rateRow.querySelector('[data-rate="good"]'); if (first) first.focus({ preventScroll: true }); }
      }
    }
    function finish() {
      card.hidden = true;
      [showRow, rateRow, q('.ts-controls'), msg, pos].forEach(function (el) { if (el) el.hidden = true; });
      bar.style.width = '100%';
      done.hidden = false;
    }
    function render() {
      if (!queue.length) { finish(); return; }
      var c = queue[index];
      front.textContent = c.front;
      back.textContent = c.back;
      if (c.image) { img.src = c.image; img.hidden = false; } else { img.removeAttribute('src'); img.hidden = true; }
      setFlip(false);
      if (review) {
        pos.textContent = fmt(T.left, { n: queue.length });
        bar.style.width = (finished / (finished + queue.length) * 100) + '%';
      } else {
        pos.textContent = digits(index + 1) + ' / ' + digits(queue.length);
        bar.style.width = ((index + 1) / queue.length * 100) + '%';
      }
    }
    function move(step) {
      index = (index + step + queue.length) % queue.length;
      render();
    }
    function rate(rating) {
      if (busy || !flipped || !queue.length) return;
      busy = true;
      rateRow.classList.add('is-busy');
      fetch(url.replace('__CARD__', queue[0].id), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ rating: rating })
      }).then(function (r) {
        if (!r.ok) throw new Error('save');
        return r.json();
      }).then(function (d) {
        var c = queue.shift();
        if (d.again) { queue.push(c); } else { finished++; }
        if (msg) msg.textContent = d.again ? T.again : fmt(T.saved, { date: d.due });
        render();
      }).catch(function () {
        if (msg) msg.textContent = T.failed;
      }).finally(function () {
        busy = false;
        rateRow.classList.remove('is-busy');
      });
    }

    card.addEventListener('click', function () { setFlip(review ? true : !flipped); });
    root.querySelectorAll('[data-flip]').forEach(function (b) { b.addEventListener('click', function () { setFlip(review ? true : !flipped); }); });
    root.querySelectorAll('[data-rate]').forEach(function (b) { b.addEventListener('click', function () { rate(b.dataset.rate); }); });
    var prev = q('[data-prev]'), next = q('[data-next]'), shuf = q('[data-shuffle]');
    if (prev) prev.addEventListener('click', function () { move(-1); });
    if (next) next.addEventListener('click', function () { move(1); });
    if (shuf) shuf.addEventListener('click', function () { queue = shuffle(queue); index = 0; render(); });

    document.addEventListener('keydown', function (e) {
      if (typing(e) || e.altKey || e.ctrlKey || e.metaKey || !queue.length || done.hidden === false) return;
      if (e.key === ' ' || e.key === 'Enter') {
        if (e.target.closest && e.target.closest('button') && e.target !== card) return;
        e.preventDefault();
        setFlip(review ? true : !flipped);
      } else if (!review && e.key === 'ArrowRight') { move(1); } else if (!review && e.key === 'ArrowLeft') { move(-1); } else if (review && flipped && /^[1-4]$/.test(e.key)) {
        rate(['again', 'hard', 'good', 'easy'][+e.key - 1]);
      }
    });

    render();
  }

  /* ---------------- MCQ maker ---------------- */
  var STOP = ('a an the this that these those it its in on at for with and but or if when where which what who whom whose why how ' +
    'during after before most some each all both other their there then than as by of to from is are was were be been being also ' +
    'however because since while into over under about between such many more less very may can should must will would could ' +
    'they them he she his her we our you your one two three first second third note notes table figure chapter patient patients ' +
    'nurse nurses nursing give given use used usually always never often only not no yes').split(' ');
  var UNIT = '(?:%|mg\\/dl|mmol\\/l|mmhg|meq\\/l|ml\\/kg\\/hour|ml\\/kg\\/hr|ml\\/kg|ml\\/hour|ml\\/hr|mg\\/kg|mcg|mg|kg|g|ml|l|iu|units?|hours?|hrs?|minutes?|mins?|seconds?|days?|weeks?|months?|years?|bpm|breaths\\/min|beats\\/min|°c|°f|cm|mm|kcal|times)';
  var NUM_RE = new RegExp('\\b\\d+(?:\\.\\d+)?\\s?' + UNIT + '(?![a-z])', 'gi');
  var DEF_RE = /^(?:an?\s+|the\s+)?([A-Za-z][\w'\-]*(?:\s+[A-Za-z][\w'\-]*){0,3}?)\s+(?:is|are|refers to|means)\s+(?:a|an|the|called|defined)?/i;
  var CAP_RE = /\b([A-Z][A-Za-z\-]{2,}(?:\s+[A-Z][A-Za-z\-]{2,}){0,2}|[A-Z]{2,6}s?)\b/g;

  function isStop(term) {
    return STOP.indexOf(term.toLowerCase()) !== -1;
  }
  function sentencesOf(text) {
    return text.replace(/\r/g, '').replace(/([.!?])\s+(?=[A-Z0-9("'])/g, '$1\n').split(/\n+/)
      .map(function (s) { return s.replace(/^[\s\-*•\d.)]+(?=[A-Za-z])/, '').replace(/\s+/g, ' ').trim(); })
      .filter(function (s) { return s.split(' ').length >= 5 && s.length <= 400; });
  }
  function candidatesOf(s) {
    var out = [], m, seen = {};
    function add(text, type, at) {
      text = text.trim();
      var k = text.toLowerCase();
      if (!text || seen[k] || (type === 'term' && (isStop(text) || text.length < 3))) return;
      if (type === 'term' && text.split(' ').every(isStop)) return;
      seen[k] = true;
      out.push({ text: text, type: type, at: at });
    }
    if ((m = DEF_RE.exec(s)) && !isStop(m[1].split(' ')[0])) add(m[1], 'term', 0);
    NUM_RE.lastIndex = 0;
    while ((m = NUM_RE.exec(s))) add(m[0], 'num', m.index);
    CAP_RE.lastIndex = 0;
    while ((m = CAP_RE.exec(s))) { if (m.index > 0) add(m[1], 'term', m.index); }
    return out;
  }
  function numParts(t) {
    var m = /^(\d+(?:\.\d+)?)\s?(.*)$/.exec(t);
    return m ? { v: parseFloat(m[1]), dec: (m[1].split('.')[1] || '').length, sp: /\d\s/.test(t) ? ' ' : '', unit: m[2] } : null;
  }
  function numVariants(answer) {
    var p = numParts(answer);
    if (!p) return [];
    var step = p.v >= 100 ? 20 : p.v >= 20 ? 5 : p.v >= 5 ? 2 : p.v >= 1 ? 1 : 0.1;
    return [p.v * 2, p.v / 2, p.v + step, p.v - step, p.v * 3, p.v + step * 2]
      .filter(function (v) { return v > 0 && v !== p.v; })
      .map(function (v) { return (p.dec ? v.toFixed(Math.max(p.dec, v < 1 ? 1 : 0)) : String(Math.round(v))) + p.sp + p.unit; });
  }
  function buildQuestions(text, count) {
    var sentences = sentencesOf(text), pool = { term: [], num: [] }, keys = {};
    var items = sentences.map(function (s) {
      var c = candidatesOf(s);
      c.forEach(function (x) { var k = x.text.toLowerCase(); if (!keys[k]) { keys[k] = 1; pool[x.type].push(x.text); } });
      return { s: s, c: c };
    }).filter(function (it) { return it.c.length; });

    var out = [];
    shuffle(items).forEach(function (it) {
      if (out.length >= count) return;
      // Definitions make the best questions, numbers next, then any capitalised term.
      var defs = it.c.filter(function (x) { return x.at === 0; }), nums = it.c.filter(function (x) { return x.type === 'num'; });
      var pick = defs.length && Math.random() < 0.7 ? defs[0] : (nums.length && Math.random() < 0.6 ? shuffle(nums)[0] : shuffle(it.c)[0]);
      var low = it.s.toLowerCase();
      var others = shuffle(pool[pick.type].filter(function (t) { return t.toLowerCase() !== pick.text.toLowerCase() && low.indexOf(t.toLowerCase()) === -1; }));
      if (pick.type === 'num') {
        var unit = (numParts(pick.text) || {}).unit;
        var same = others.filter(function (t) { return (numParts(t) || {}).unit === unit; });
        others = same.concat(numVariants(pick.text)).filter(function (t, i, a) { return a.indexOf(t) === i && t !== pick.text; });
      } else {
        var words = pick.text.split(' ').length;
        others.sort(function (a, b) { return Math.abs(a.split(' ').length - words) - Math.abs(b.split(' ').length - words); });
      }
      var distractors = others.slice(0, 3);
      if (distractors.length < 2) return;
      var at = it.s.indexOf(pick.text, pick.at);
      if (at < 0) at = it.s.indexOf(pick.text);
      if (at < 0) return;
      out.push({
        q: it.s.slice(0, at) + '________' + it.s.slice(at + pick.text.length),
        answer: pick.text,
        options: shuffle([pick.text].concat(distractors))
      });
    });
    return out;
  }
  function initMcq(root) {
    var T = json(root, 't', {});
    var q = function (s) { return root.querySelector(s); };
    var form = q('[data-form]'), notes = q('[data-notes]'), countSel = q('[data-count]'), status = q('[data-status]');
    var empty = q('[data-quiz-empty]'), body = q('[data-quiz-body]'), done = q('[data-done]');
    var pos = q('[data-pos]'), bar = q('[data-bar]'), qText = q('[data-q]'), opts = q('[data-opts]'), fb = q('[data-feedback]'), nextBtn = q('[data-next]');
    var set = [], at = 0, score = 0, answered = false;

    function show(i) {
      at = i; answered = false;
      var item = set[i];
      pos.textContent = fmt(T.question, { n: i + 1, t: set.length });
      bar.style.width = (i / set.length * 100) + '%';
      qText.textContent = item.q;
      opts.textContent = '';
      item.options.forEach(function (o, k) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'ts-opt';
        var key = document.createElement('b');
        key.textContent = isBn ? ['ক', 'খ', 'গ', 'ঘ'][k] : 'ABCD'.charAt(k);
        var span = document.createElement('span');
        span.textContent = o;
        b.appendChild(key); b.appendChild(span);
        b.dataset.value = o;
        opts.appendChild(b);
      });
      fb.textContent = '';
      fb.className = 'ts-feedback';
      nextBtn.hidden = true;
    }
    function start(fresh) {
      if (fresh) {
        var text = notes.value.trim();
        if (text.length < 120) { status.textContent = T.tooShort; return; }
        set = buildQuestions(text, parseInt(countSel.value, 10) || 10);
        if (set.length < 2) { status.textContent = T.none; return; }
        status.textContent = fmt(T.made, { n: set.length });
      } else {
        set = shuffle(set).map(function (it) { return { q: it.q, answer: it.answer, options: shuffle(it.options) }; });
      }
      score = 0;
      empty.hidden = true; done.hidden = true; body.hidden = false;
      show(0);
      if (window.matchMedia('(max-width: 900px)').matches) root.querySelector('[data-quiz]').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    form.addEventListener('submit', function (e) { e.preventDefault(); start(true); });
    q('[data-sample]').addEventListener('click', function (e) { notes.value = e.currentTarget.dataset.text; notes.focus(); });
    opts.addEventListener('click', function (e) {
      var b = e.target.closest('.ts-opt');
      if (!b || answered) return;
      answered = true;
      var item = set[at], right = b.dataset.value === item.answer;
      if (right) score++;
      opts.querySelectorAll('.ts-opt').forEach(function (o) {
        o.disabled = true;
        if (o.dataset.value === item.answer) o.classList.add('is-right');
      });
      if (!right) b.classList.add('is-wrong');
      fb.textContent = right ? T.correct : fmt(T.wrong, { a: item.answer });
      fb.className = 'ts-feedback ' + (right ? 'ok' : 'bad');
      nextBtn.textContent = at + 1 < set.length ? T.next : T.finish;
      nextBtn.hidden = false;
      nextBtn.focus({ preventScroll: true });
    });
    nextBtn.addEventListener('click', function () {
      if (at + 1 < set.length) { show(at + 1); return; }
      body.hidden = true; done.hidden = false;
      bar.style.width = '100%';
      q('[data-score]').textContent = fmt(T.score, { s: score, t: set.length });
    });
    q('[data-retry]').addEventListener('click', function () { start(false); });
    q('[data-remake]').addEventListener('click', function () { start(true); });
  }

  /* ---------------- Reference filter ---------------- */
  function initFilter(root) {
    var input = root.querySelector('[data-filter-q]'), chips = root.querySelectorAll('[data-cat]:not([data-item])');
    var items = root.querySelectorAll('[data-item]'), empty = root.querySelector('[data-filter-empty]'), cat = '';
    function apply() {
      var term = (input.value || '').trim().toLowerCase(), shown = 0;
      items.forEach(function (it) {
        var ok = (!cat || it.dataset.cat === cat) && (!term || it.dataset.text.indexOf(term) !== -1);
        it.hidden = !ok;
        if (ok) shown++;
      });
      empty.hidden = shown > 0;
    }
    input.addEventListener('input', apply);
    chips.forEach(function (c) {
      c.addEventListener('click', function () {
        cat = c.dataset.cat;
        chips.forEach(function (o) { o.classList.toggle('active', o === c); });
        apply();
      });
    });
  }

  /* ---------------- 3D anatomy ---------------- */
  function initModel(root) {
    var btn = root.querySelector('[data-embed]');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var src = btn.dataset.embed || '';
      if (src.indexOf('https://sketchfab.com/models/') !== 0) return;
      var frame = document.createElement('iframe');
      frame.src = src + (src.indexOf('?') === -1 ? '?' : '&') + 'autostart=1&ui_infos=0&ui_watermark_link=0';
      frame.title = btn.dataset.title || '';
      frame.allow = 'autoplay; fullscreen; xr-spatial-tracking';
      frame.setAttribute('allowfullscreen', '');
      var media = root.querySelector('[data-media]');
      media.textContent = '';
      media.classList.add('is-live');
      media.appendChild(frame);
    });
  }

  /* ---------------- Pomodoro ---------------- */
  function initPomo(root) {
    var T = json(root, 't', {}), KEY = 'ts-pomo', DAY = 'ts-pomo-day';
    var q = function (s) { return root.querySelector(s); };
    var clock = q('[data-clock]'), ring = q('[data-ring]'), toggle = q('[data-toggle]'), countEl = q('[data-count]');
    var sound = q('[data-sound]'), auto = q('[data-auto]'), inputs = root.querySelectorAll('[data-len]'), modeBtns = root.querySelectorAll('[data-mode]');
    var baseTitle = document.title, timer = null, audio = null;
    var limits = { focus: 120, short: 60, long: 60 };
    var lens = { focus: 25, short: 5, long: 15 };
    var st = { mode: 'focus', running: false, endAt: 0, left: 25 * 60000, paused: false };

    var saved = store(KEY);
    if (saved && saved.lens) {
      Object.keys(lens).forEach(function (k) { if (saved.lens[k] > 0 && saved.lens[k] <= limits[k]) lens[k] = saved.lens[k]; });
      sound.checked = saved.sound !== false;
      auto.checked = !!saved.auto;
      if (saved.st && lens[saved.st.mode]) st = saved.st;
    }
    inputs.forEach(function (i) { i.value = lens[i.dataset.len]; });

    function today() { var d = new Date(); return d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate(); }
    function blocksToday() { var d = store(DAY); return d && d.day === today() ? d.n : 0; }
    function save() { store(KEY, { lens: lens, sound: sound.checked, auto: auto.checked, st: st }); }
    function full() { return lens[st.mode] * 60000; }
    function left() { return st.running ? Math.max(0, st.endAt - Date.now()) : st.left; }
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function paint() {
      var ms = left(), s = Math.ceil(ms / 1000), text = digits(pad(Math.floor(s / 60)) + ':' + pad(s % 60));
      clock.textContent = text;
      ring.style.width = (100 - ms / full() * 100) + '%';
      root.dataset.mode = st.mode;
      toggle.textContent = st.running ? T.pause : (st.left < full() ? T.resume : T.start);
      modeBtns.forEach(function (b) { b.classList.toggle('active', b.dataset.mode === st.mode); });
      document.title = st.running ? text + ' ' + T[st.mode] + ' | ' + baseTitle : baseTitle;
      var n = blocksToday();
      countEl.textContent = n ? fmt(T.count, { n: n }) : '';
    }
    function beep() {
      if (navigator.vibrate) navigator.vibrate([200, 120, 200]);
      if (!sound.checked || !audio) return;
      var t = audio.currentTime;
      [0, 0.35, 0.7].forEach(function (offset) {
        var o = audio.createOscillator(), g = audio.createGain();
        o.type = 'sine';
        o.frequency.value = 880;
        g.gain.setValueAtTime(0.0001, t + offset);
        g.gain.exponentialRampToValueAtTime(0.4, t + offset + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, t + offset + 0.25);
        o.connect(g); g.connect(audio.destination);
        o.start(t + offset); o.stop(t + offset + 0.3);
      });
    }
    function loop(on) {
      if (timer) { clearInterval(timer); timer = null; }
      if (on) timer = setInterval(tick, 250);
    }
    function run() {
      st.running = true;
      st.endAt = Date.now() + st.left;
      loop(true); save(); paint();
    }
    function stop() {
      st.left = left();
      st.running = false;
      loop(false); save(); paint();
    }
    function setMode(mode) {
      st = { mode: mode, running: false, endAt: 0, left: lens[mode] * 60000 };
      loop(false); save(); paint();
    }
    function complete() {
      beep();
      if (st.mode === 'focus') {
        var n = blocksToday() + 1;
        store(DAY, { day: today(), n: n });
        setMode(n % 4 === 0 ? 'long' : 'short');
      } else {
        setMode('focus');
      }
      document.title = T.done + ' | ' + baseTitle;
      if (auto.checked) run();
    }
    function tick() {
      if (st.running && Date.now() >= st.endAt) { complete(); return; }
      paint();
    }
    function unlockAudio() {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      if (!audio) audio = new Ctx();
      if (audio.state === 'suspended') audio.resume();
    }

    toggle.addEventListener('click', function () { unlockAudio(); if (st.running) stop(); else run(); });
    q('[data-reset]').addEventListener('click', function () { setMode(st.mode); });
    // Skipping never counts as a finished focus block.
    q('[data-skip]').addEventListener('click', function () { setMode(st.mode === 'focus' ? 'short' : 'focus'); });
    modeBtns.forEach(function (b) { b.addEventListener('click', function () { setMode(b.dataset.mode); }); });
    inputs.forEach(function (i) {
      i.addEventListener('change', function () {
        var k = i.dataset.len, v = Math.round(+i.value);
        v = isFinite(v) ? Math.min(limits[k], Math.max(1, v)) : lens[k];
        i.value = v;
        lens[k] = v;
        if (k === st.mode && !st.running) st.left = v * 60000;
        save(); paint();
      });
    });
    [sound, auto].forEach(function (c) { c.addEventListener('change', save); });
    q('[data-settings]').addEventListener('submit', function (e) { e.preventDefault(); });
    // Browsers throttle timers in background tabs; the end time is a timestamp, so catch up on return.
    document.addEventListener('visibilitychange', function () { if (!document.hidden) tick(); });

    if (st.running) {
      if (Date.now() >= st.endAt) { st.running = false; st.left = 0; complete(); } else { loop(true); }
    }
    paint();
  }

  document.querySelectorAll('[data-ts-flash]').forEach(initFlash);
  document.querySelectorAll('[data-ts-mcq]').forEach(initMcq);
  document.querySelectorAll('[data-ts-filter]').forEach(initFilter);
  document.querySelectorAll('[data-ts-model]').forEach(initModel);
  document.querySelectorAll('[data-ts-pomo]').forEach(initPomo);
})();
