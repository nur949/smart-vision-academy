/*
 * Home hero background: a neon particle network that reacts to the pointer.
 * Particles drift and link up when close; near the pointer they are pushed
 * aside and draw brighter links to it. A click sends a ripple outward. The
 * hero also gets --mx/--my (spotlight) and --px/--py (parallax) variables.
 * Runs only while the hero is on screen and the tab is visible; with reduced
 * motion it draws a single still frame.
 */
(function () {
  'use strict';
  var hero = document.querySelector('.page-home .hv');
  var canvas = hero && hero.querySelector('.hd-fx');
  if (!canvas || !canvas.getContext) return;

  var ctx = canvas.getContext('2d');
  var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var colors = ['225, 28, 242', '138, 43, 245', '74, 91, 255', '255, 79, 163'];
  var LINK = 120, REACH = 170, PUSH = 140;
  var w = 0, h = 0, dpr = 1, dots = [], pointer = null, ripples = [], raf = 0, visible = true;

  function resize() {
    var r = hero.getBoundingClientRect();
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = r.width; h = r.height;
    canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    var want = Math.max(24, Math.min(120, Math.round(w * h / 13000)));
    while (dots.length < want) dots.push(spawn());
    dots.length = want;
  }

  function spawn() {
    return {
      x: Math.random() * w, y: Math.random() * h,
      vx: (Math.random() - .5) * .45, vy: (Math.random() - .5) * .45,
      r: 1 + Math.random() * 1.8, c: colors[Math.floor(Math.random() * colors.length)],
    };
  }

  function step() {
    for (var i = 0; i < dots.length; i++) {
      var d = dots[i];
      if (pointer) {
        var dx = d.x - pointer.x, dy = d.y - pointer.y, dist = Math.sqrt(dx * dx + dy * dy);
        if (dist < PUSH && dist > 0.1) {
          var f = (PUSH - dist) / PUSH * .9;
          d.vx += dx / dist * f; d.vy += dy / dist * f;
        }
      }
      for (var k = 0; k < ripples.length; k++) {
        var rp = ripples[k], rx = d.x - rp.x, ry = d.y - rp.y, rd = Math.sqrt(rx * rx + ry * ry);
        if (Math.abs(rd - rp.r) < 24 && rd > 0.1) { d.vx += rx / rd * 1.6 * rp.a; d.vy += ry / rd * 1.6 * rp.a; }
      }
      // Ease back to a slow drift after being pushed
      d.vx *= .96; d.vy *= .96;
      var speed = Math.sqrt(d.vx * d.vx + d.vy * d.vy);
      if (speed < .18) { d.vx += (Math.random() - .5) * .06; d.vy += (Math.random() - .5) * .06; }
      d.x += d.vx; d.y += d.vy;
      if (d.x < -10) d.x = w + 10; else if (d.x > w + 10) d.x = -10;
      if (d.y < -10) d.y = h + 10; else if (d.y > h + 10) d.y = -10;
    }
    for (var j = ripples.length - 1; j >= 0; j--) {
      ripples[j].r += 7; ripples[j].a *= .95;
      if (ripples[j].a < .05) ripples.splice(j, 1);
    }
  }

  function draw() {
    ctx.clearRect(0, 0, w, h);
    ctx.lineWidth = 1;
    for (var i = 0; i < dots.length; i++) {
      var a = dots[i];
      for (var j = i + 1; j < dots.length; j++) {
        var b = dots[j], dx = a.x - b.x, dy = a.y - b.y, dd = dx * dx + dy * dy;
        if (dd < LINK * LINK) {
          ctx.strokeStyle = 'rgba(160, 90, 255, ' + (1 - Math.sqrt(dd) / LINK) * .28 + ')';
          ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
        }
      }
      if (pointer) {
        var px = a.x - pointer.x, py = a.y - pointer.y, pd = Math.sqrt(px * px + py * py);
        if (pd < REACH) {
          ctx.strokeStyle = 'rgba(240, 120, 255, ' + (1 - pd / REACH) * .55 + ')';
          ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(pointer.x, pointer.y); ctx.stroke();
        }
      }
    }
    for (var k = 0; k < dots.length; k++) {
      var d = dots[k];
      ctx.fillStyle = 'rgba(' + d.c + ', .9)';
      ctx.shadowColor = 'rgba(' + d.c + ', .9)';
      ctx.shadowBlur = 8;
      ctx.beginPath(); ctx.arc(d.x, d.y, d.r, 0, Math.PI * 2); ctx.fill();
    }
    ctx.shadowBlur = 0;
    for (var r = 0; r < ripples.length; r++) {
      ctx.strokeStyle = 'rgba(225, 28, 242, ' + ripples[r].a * .6 + ')';
      ctx.lineWidth = 2;
      ctx.beginPath(); ctx.arc(ripples[r].x, ripples[r].y, ripples[r].r, 0, Math.PI * 2); ctx.stroke();
    }
  }

  function loop() {
    raf = 0;
    if (!visible || document.hidden) return;
    step(); draw();
    raf = requestAnimationFrame(loop);
  }
  function start() { if (!still && !raf) raf = requestAnimationFrame(loop); }

  function local(e) {
    var r = hero.getBoundingClientRect();
    return { x: e.clientX - r.left, y: e.clientY - r.top, rw: r.width, rh: r.height };
  }

  hero.addEventListener('pointermove', function (e) {
    var p = local(e);
    pointer = { x: p.x, y: p.y };
    hero.style.setProperty('--mx', p.x + 'px');
    hero.style.setProperty('--my', p.y + 'px');
    hero.style.setProperty('--px', ((p.x / p.rw) - .5) * 2);
    hero.style.setProperty('--py', ((p.y / p.rh) - .5) * 2);
    hero.classList.add('is-pointer');
  }, { passive: true });
  hero.addEventListener('pointerleave', function () {
    pointer = null;
    hero.classList.remove('is-pointer');
    hero.style.setProperty('--px', 0);
    hero.style.setProperty('--py', 0);
  });
  hero.addEventListener('pointerdown', function (e) {
    if (still || e.target.closest('a, button, input')) return;
    var p = local(e);
    ripples.push({ x: p.x, y: p.y, r: 4, a: 1 });
  });

  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) { visible = entries[0].isIntersecting; if (visible) start(); }).observe(hero);
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) start(); });
  var resizeTimer;
  window.addEventListener('resize', function () { clearTimeout(resizeTimer); resizeTimer = setTimeout(function () { resize(); if (still) draw(); }, 150); });

  resize();
  if (still) draw(); else start();
})();
