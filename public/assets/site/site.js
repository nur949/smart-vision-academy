/* Smart Vision Academy website behaviour (no build step). */
// UI strings built in JS follow the page language (<html lang="bn">).
window.svaT = (function () {
  var bn = {
    'Could not save. Please try again.': 'সেভ করা যায়নি। আবার চেষ্টা করো।',
    'Could not add this book.': 'বইটি কার্টে যোগ করা যায়নি।',
    'Added to cart.': 'কার্টে যোগ করা হয়েছে।',
    'View cart': 'কার্ট দেখো',
    'Could not sign in.': 'লগ ইন করা যায়নি।',
    'See more': 'আরো দেখো',
    'See less': 'কম দেখো',
    'Sent.': 'পাঠানো হয়েছে।',
    'Please check the form.': 'ফর্মটি দেখে নাও।',
    'Show answer': 'উত্তর দেখো',
    'Hide answer': 'উত্তর লুকাও',
    'Read': 'পড়া হয়েছে',
    'Mark read': 'পড়া হয়েছে চিহ্নিত করো',
    'Loading answer...': 'উত্তর লোড হচ্ছে...',
    'Could not load the answer. Please try again.': 'উত্তর লোড করা যায়নি। আবার চেষ্টা করো।',
    'The answer to this question is not available yet.': 'এই প্রশ্নের উত্তর এখনো দেখা যাবে না।',
    'Could not check this answer. Please try again.': 'উত্তর যাচাই করা যায়নি। আবার চেষ্টা করো।',
    'Could not update the cart. Please try again.': 'কার্ট আপডেট করা যায়নি। আবার চেষ্টা করো।'
  };
  var isBn = document.documentElement.lang === 'bn';
  return function (en) { return isBn && bn[en] ? bn[en] : en; };
})();
(function () {
  'use strict';
  var csrf = (document.querySelector('meta[name=csrf-token]') || {}).content;

  // Header shadow on scroll.
  var header = document.querySelector('[data-header]');
  function onScroll() { if (header) header.classList.toggle('scrolled', window.scrollY > 8); }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Mobile drawer.
  var drawer = document.querySelector('[data-drawer]');
  function setDrawer(open) {
    if (!drawer) return;
    drawer.classList.toggle('open', open);
    drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
    document.body.classList.toggle('no-scroll', open);
  }
  document.querySelectorAll('[data-drawer-open]').forEach(function (b) { b.addEventListener('click', function () { setDrawer(true); }); });
  document.querySelectorAll('[data-drawer-close]').forEach(function (b) { b.addEventListener('click', function () { setDrawer(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setDrawer(false); });

  // Toast.
  var toastEl = document.querySelector('[data-toast]');
  var toastTimer;
  window.svaToast = function (html) {
    if (!toastEl) return;
    toastEl.innerHTML = html;
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.classList.remove('show'); }, 3600);
  };

  // Add to cart without leaving the page.
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('form[data-add-to-cart]');
    if (!form) return;
    e.preventDefault();
    var btn = form.querySelector('button[type=submit], button:not([type])');
    if (btn) btn.disabled = true;
    fetch(form.action, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: new FormData(form) })
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
      .then(function (res) {
        if (!res.ok) { window.svaToast(res.d.message || window.svaT('Could not add this book.')); return; }
        document.querySelectorAll('[data-cart-count]').forEach(function (c) { c.textContent = res.d.count; c.hidden = !res.d.count; });
        window.svaToast(window.svaT('Added to cart.') + ' <a href="' + res.d.cart_url + '">' + window.svaT('View cart') + '</a>');
        if (form.dataset.goto === 'checkout') window.location = res.d.checkout_url;
      })
      .catch(function () { form.submit(); })
      .finally(function () { if (btn) btn.disabled = false; });
  });

  // Quantity steppers.
  document.querySelectorAll('[data-qty]').forEach(function (wrap) {
    var input = wrap.querySelector('input');
    wrap.querySelectorAll('[data-step]').forEach(function (b) {
      b.addEventListener('click', function () {
        var v = parseInt(input.value || '1', 10) + parseInt(b.dataset.step, 10);
        var max = parseInt(input.max || '99', 10);
        input.value = Math.max(parseInt(input.min || '0', 10), Math.min(max, v));
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
  });
  // Auto-submit filters (delegated, so it keeps working after AJAX swaps the list).
  document.addEventListener('change', function (e) {
    var el = e.target.closest ? e.target.closest('[data-autosubmit]') : null;
    if (!el || !el.form) return;
    // Dependent filters (e.g. year under programme) are cleared so a stale choice cannot empty the list.
    (el.getAttribute('data-reset') || '').split(',').forEach(function (name) {
      var dep = name && el.form.elements[name.trim()];
      if (dep) dep.value = '';
    });
    if (el.form.requestSubmit) el.form.requestSubmit(); else el.form.submit();
  });

  // Filter panel on small screens.
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-filter-toggle]') : null;
    if (!b) return;
    var p = document.querySelector(b.dataset.filterToggle);
    if (p) p.classList.toggle('open');
  });

  // Payment method details.
  document.querySelectorAll('[data-pay-group]').forEach(function (group) {
    var sync = function () {
      var checked = group.querySelector('input[type=radio]:checked');
      var code = checked ? checked.value : '';
      document.querySelectorAll('[data-pay-detail]').forEach(function (d) { d.hidden = d.dataset.payDetail !== code; });
      document.querySelectorAll('[data-pay-needs]').forEach(function (el) {
        var needs = checked && checked.dataset.needsTrx === '1';
        el.hidden = !needs;
        el.querySelectorAll('input').forEach(function (i) { if (i.dataset.required === '1') i.required = needs; });
      });
    };
    group.addEventListener('change', sync);
    sync();
  });

  // Copy buttons.
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      navigator.clipboard && navigator.clipboard.writeText(b.dataset.copy).then(function () { window.svaToast('Copied: ' + b.dataset.copy); });
    });
  });

  // Print buttons.
  document.querySelectorAll('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

  // Confirm forms.
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });

  // Block copy inside protected lessons.
  document.querySelectorAll('.no-copy').forEach(function (el) {
    ['contextmenu', 'copy', 'cut', 'dragstart'].forEach(function (ev) { el.addEventListener(ev, function (e) { e.preventDefault(); }); });
  });

  // Card carousels: native horizontal scroll (swipe), arrows page by one view.
  document.querySelectorAll('[data-carousel]').forEach(function (car) {
    var track = car.querySelector('[data-track]');
    var prev = car.querySelector('[data-prev]');
    var next = car.querySelector('[data-next]');
    if (!track) return;
    function update() {
      var max = track.scrollWidth - track.clientWidth - 2;
      if (prev) prev.disabled = track.scrollLeft <= 2;
      if (next) next.disabled = track.scrollLeft >= max;
      car.classList.toggle('no-scroll', max <= 0);
    }
    function go(dir) { track.scrollBy({ left: dir * track.clientWidth * 0.9, behavior: 'smooth' }); }
    if (prev) prev.addEventListener('click', function () { go(-1); });
    if (next) next.addEventListener('click', function () { go(1); });
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  });

  // Fading slider (home banner, reviews). Auto-advances unless reduced motion.
  document.querySelectorAll('[data-slider]').forEach(function (sl) {
    var slides = sl.querySelectorAll('[data-slide]');
    var dots = sl.querySelectorAll('[data-dot]');
    if (slides.length < 2) return;
    var cur = 0, timer = null;
    var delay = parseInt(sl.dataset.auto || '6000', 10);
    function show(i) {
      cur = (i + slides.length) % slides.length;
      slides.forEach(function (s, k) { s.classList.toggle('is-active', k === cur); s.setAttribute('aria-hidden', k === cur ? 'false' : 'true'); });
      dots.forEach(function (d, k) { d.classList.toggle('is-active', k === cur); });
    }
    function start() {
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      stop(); timer = setInterval(function () { show(cur + 1); }, delay);
    }
    function stop() { if (timer) clearInterval(timer); timer = null; }
    dots.forEach(function (d) { d.addEventListener('click', function () { show(parseInt(d.dataset.dot, 10)); start(); }); });
    var p = sl.querySelector('[data-prev]'), n = sl.querySelector('[data-next]');
    if (p) p.addEventListener('click', function () { show(cur - 1); start(); });
    if (n) n.addEventListener('click', function () { show(cur + 1); start(); });
    sl.addEventListener('mouseenter', stop);
    sl.addEventListener('mouseleave', start);
    var x0 = null;
    sl.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    sl.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) { show(cur + (dx < 0 ? 1 : -1)); start(); }
      x0 = null;
    });
    start();
  });

  // Tabs.
  document.querySelectorAll('[data-tabs]').forEach(function (wrap) {
    var tabs = wrap.querySelectorAll('[data-tab]');
    tabs.forEach(function (t) {
      t.addEventListener('click', function () {
        tabs.forEach(function (o) { o.setAttribute('aria-selected', o === t ? 'true' : 'false'); });
        wrap.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== t.dataset.tab; });
      });
    });
  });

  // Animations. Scroll reveals move y only, run once, start at "top bottom",
  // one trigger per element, so content is never left hidden.
  // GSAP is loaded after this file, so wait until the document has parsed.
  var animate = function () {
  if (window.gsap && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    if (window.ScrollTrigger) gsap.registerPlugin(ScrollTrigger);

    var heroBits = document.querySelectorAll('[data-hero-in]');
    if (heroBits.length) {
      gsap.from(heroBits, { opacity: 0, y: 26, duration: .8, ease: 'power3.out', stagger: .08 });
    }
    var floats = document.querySelectorAll('.float-card');
    floats.forEach(function (f, i) {
      gsap.to(f, { y: i % 2 ? 10 : -10, duration: 3 + i * .4, ease: 'sine.inOut', repeat: -1, yoyo: true });
    });

    if (window.ScrollTrigger) {
      gsap.utils.toArray('[data-reveal]').forEach(function (el) {
        gsap.from(el, { y: 36, duration: .8, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top bottom', once: true } });
      });
      gsap.utils.toArray('[data-reveal-stagger]').forEach(function (wrap) {
        Array.prototype.forEach.call(wrap.children, function (child, i) {
          gsap.from(child, { y: 40, duration: .7, delay: (i % 4) * .06, ease: 'power3.out', scrollTrigger: { trigger: child, start: 'top bottom', once: true } });
        });
      });
      gsap.utils.toArray('[data-count]').forEach(function (el) {
        var target = parseFloat(el.dataset.count);
        if (isNaN(target)) return;
        var suffix = el.dataset.suffix || '';
        var obj = { v: 0 };
        ScrollTrigger.create({ trigger: el, start: 'top bottom', once: true, onEnter: function () {
          gsap.to(obj, { v: target, duration: 1.6, ease: 'power2.out', onUpdate: function () {
            var t = Math.round(obj.v).toLocaleString('en-US') + suffix;
            el.textContent = document.documentElement.lang === 'bn' ? t.replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : t;
          } });
        } });
      });
    }
  }
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', animate); else animate();
})();

// Course page tab bar: highlight the section in view.
(function () {
  var tabs = document.querySelectorAll('.cd-tabs a');
  if (!tabs.length || !('IntersectionObserver' in window)) return;
  var map = {};
  tabs.forEach(function (t) { var el = document.querySelector(t.getAttribute('href')); if (el) map[el.id] = t; });
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (!e.isIntersecting) return;
      tabs.forEach(function (t) { t.classList.remove('is-active'); });
      if (map[e.target.id]) map[e.target.id].classList.add('is-active');
    });
  }, { rootMargin: '-30% 0px -60% 0px' });
  Object.keys(map).forEach(function (id) { io.observe(document.getElementById(id)); });
})();

/* Page change loader. Leaving for another page of the site shows the logo cover; the next page starts
   covered (head script, sessionStorage flag) and fades it away once it is ready. Downloads, new tabs,
   hash links and anything script-handled are left alone. */
(function () {
  var root = document.documentElement;
  var stuck = 0;

  function arrive() {
    root.classList.remove('is-leaving');
    if (!root.classList.contains('is-arriving')) return;
    // A frame fully covered, then the sheets lift; back to idle once they are off screen.
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        root.classList.add('is-revealing');
        root.classList.remove('is-arriving');
        setTimeout(function () { root.classList.remove('is-revealing'); }, 1100);
      });
    });
  }
  function leave() {
    try { sessionStorage.setItem('sva-nav', '1'); } catch (e) { /* private mode: arrival just skips the cover */ }
    root.classList.add('is-leaving');
    clearTimeout(stuck);
    // A response that never unloads the page (file download, 204) must not leave the cover up.
    stuck = setTimeout(function () { root.classList.remove('is-leaving'); try { sessionStorage.removeItem('sva-nav'); } catch (e) {} }, 6000);
  }
  function isPageLink(a, e) {
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
    if (a.target && a.target !== '_self') return false;
    if (a.hasAttribute('download') || a.hasAttribute('data-no-loader')) return false;
    var href = a.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#' || /^(mailto|tel|javascript|sms|whatsapp):/i.test(href)) return false;
    var url;
    try { url = new URL(a.href, location.href); } catch (err) { return false; }
    if (url.origin !== location.origin) return false;
    if (url.pathname === location.pathname && url.search === location.search) return false;
    if (/\.(pdf|zip|csv|xlsx?|docx?|jpe?g|png|webp|mp4)$/i.test(url.pathname) || /\/(file|download|invoice)(\/|$)/i.test(url.pathname)) return false;
    return true;
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', arrive); else arrive();
  window.addEventListener('pageshow', function (e) { if (e.persisted) { clearTimeout(stuck); root.classList.remove('is-leaving', 'is-arriving', 'is-revealing'); } });

  // Bubble phase and a tick later, so links and forms handled by other scripts (preventDefault) are skipped.
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    setTimeout(function () { if (isPageLink(a, e)) leave(); }, 0);
  });
  document.addEventListener('submit', function (e) {
    var form = e.target;
    setTimeout(function () {
      if (e.defaultPrevented || form.hasAttribute('data-no-loader') || (form.target && form.target !== '_self')) return;
      leave();
    }, 0);
  });
})();

