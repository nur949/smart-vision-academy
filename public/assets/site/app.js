/*
 * Smart navbar and AJAX helpers, built on Alpine.js (CSP build: no eval,
 * so every expression lives here as a named component method or getter).
 * Loaded before Alpine so the components are registered on alpine:init.
 */
(function () {
  'use strict';
  var csrf = function () { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; };
  var getJSON = function (url) {
    return fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw r; return r.json(); });
  };
  var postJSON = function (url, body) {
    return fetch(url, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' } });
  };

  document.addEventListener('alpine:init', function () {
    var Alpine = window.Alpine;

    /* Generic dropdown: open on click, close on outside click or Escape. */
    Alpine.data('dropdown', function () {
      return {
        open: false,
        toggle: function () { this.open = !this.open; if (this.open && this.onOpen) this.onOpen(); },
        close: function () { this.open = false; },
        get expanded() { return this.open ? 'true' : 'false'; },
        get openClass() { return this.open ? 'open' : ''; },
      };
    });

    /* Live search with grouped suggestions and keyboard support. */
    Alpine.data('navSearch', function () {
      return {
        open: false, loading: false, groups: [], all: '', q: '', timer: null, seq: 0,
        get hasResults() { return this.groups.length > 0; },
        get showEmpty() { return !this.loading && this.q.length >= 2 && !this.groups.length; },
        get showHint() { return this.q.length < 2; },
        get allUrl() { return this.all || ('/search?q=' + encodeURIComponent(this.q)); },
        get showPanel() { return this.open && this.q.length >= 2; },
        get boxClass() { return this.open ? 'is-open' : ''; },
        get expandedAttr() { return this.open ? 'true' : 'false'; },
        openPanel: function () { this.open = true; },
        toggle: function () {
          this.open = !this.open;
          if (this.open) { var self = this; this.$nextTick(function () { self.$refs.input && self.$refs.input.focus(); }); }
        },
        close: function () { this.open = false; },
        onInput: function () {
          var self = this;
          this.q = (this.$refs.input.value || '').trim();
          this.open = true;
          clearTimeout(this.timer);
          if (this.q.length < 2) { this.groups = []; this.loading = false; return; }
          this.loading = true;
          this.timer = setTimeout(function () {
            var my = ++self.seq;
            getJSON('/nav/suggest?q=' + encodeURIComponent(self.q)).then(function (d) {
              if (my !== self.seq) return;
              self.groups = d.groups || []; self.all = d.all || '';
            }).catch(function () { self.groups = []; }).finally(function () { if (my === self.seq) self.loading = false; });
          }, 220);
        },
        onKey: function (e) {
          var links = Array.prototype.slice.call(this.$root.querySelectorAll('[data-sug]'));
          if (!links.length) return;
          var i = links.indexOf(document.activeElement);
          if (e.key === 'ArrowDown') { e.preventDefault(); (links[i + 1] || links[0]).focus(); }
          if (e.key === 'ArrowUp') { e.preventDefault(); (links[i - 1] || links[links.length - 1]).focus(); }
        },
      };
    });

    /* Mini cart: loads lazily, updates when a book is added anywhere on the page. */
    Alpine.data('miniCart', function () {
      return {
        open: false, loaded: false, loading: false, items: [], subtotal: '', count: 0,
        init: function () {
          var self = this;
          this.count = parseInt(this.$root.dataset.cartInitial || '0', 10);
          window.addEventListener('cart-updated', function (e) { self.count = e.detail.count; self.loaded = false; if (self.open) self.load(); });
        },
        get hasCount() { return this.count > 0; },
        get isEmpty() { return this.loaded && !this.items.length; },
        get expanded() { return this.open ? 'true' : 'false'; },
        toggle: function () { this.open = !this.open; if (this.open && !this.loaded) this.load(); },
        close: function () { this.open = false; },
        load: function () {
          var self = this; this.loading = true;
          getJSON('/nav/cart').then(function (d) { self.items = d.items; self.subtotal = d.subtotal; self.count = d.count; self.loaded = true; })
            .finally(function () { self.loading = false; });
        },
        remove: function (e) {
          var self = this, fd = new FormData();
          fd.append('book_id', e.currentTarget.dataset.id);
          postJSON('/nav/cart/remove', fd).then(function (r) { return r.json(); }).then(function (d) {
            self.items = d.items; self.subtotal = d.subtotal; self.count = d.count;
            document.querySelectorAll('[data-cart-count]').forEach(function (c) { c.textContent = d.count; c.hidden = !d.count; });
          });
        },
      };
    });

    /* Guest user menu with an inline AJAX sign-in form. */
    Alpine.data('userMenu', function () {
      return {
        open: false, busy: false, error: '',
        get expanded() { return this.open ? 'true' : 'false'; },
        get hasError() { return this.error !== ''; },
        toggle: function () { this.open = !this.open; this.error = ''; },
        close: function () { this.open = false; },
        submit: function (e) {
          var self = this, form = e.target;
          this.busy = true; this.error = '';
          postJSON(form.action, new FormData(form)).then(function (r) {
            return r.json().then(function (d) { return { ok: r.ok, d: d }; });
          }).then(function (res) {
            if (res.ok && res.d.redirect) { window.location = res.d.redirect; return; }
            var errs = res.d.errors || {};
            self.error = (errs.login || errs.password || [res.d.message || window.svaT('Could not sign in.')])[0];
          }).catch(function () { form.submit(); }).finally(function () { self.busy = false; });
        },
      };
    });

    /* Notification bell for logged-in users. */
    Alpine.data('notifBell', function () {
      return {
        open: false, loaded: false, items: [], unread: 0, all: '',
        init: function () { this.unread = parseInt(this.$root.dataset.unread || '0', 10); },
        get hasUnread() { return this.unread > 0; },
        get isEmpty() { return this.loaded && !this.items.length; },
        get expanded() { return this.open ? 'true' : 'false'; },
        toggle: function () {
          var self = this;
          this.open = !this.open;
          if (!this.open) return;
          getJSON('/nav/notifications').then(function (d) { self.items = d.items; self.all = d.all; self.loaded = true; self.unread = d.unread; }).then(function () {
            if (self.unread) { postJSON('/nav/notifications/read', new FormData()).then(function () { self.unread = 0; }); }
          });
        },
        close: function () { this.open = false; },
      };
    });

    /* Review coverflow: centre card in focus, neighbours peek at the sides. */
    /* Long text that opens and closes smoothly. The button shows only when the text is taller than the preview. */
    Alpine.data('readMore', function () {
      return {
        open: false, tall: false, limit: 220,
        init: function () {
          var self = this, b = this.$refs.body;
          var measure = function () {
            self.tall = b.scrollHeight > self.limit + 40;
            b.style.maxHeight = self.tall ? (self.open ? b.scrollHeight + 'px' : self.limit + 'px') : 'none';
          };
          measure();
          window.addEventListener('load', measure);
          window.addEventListener('resize', function () { if (!self.open) measure(); });
        },
        get isClosed() { return !this.open; },
        get expanded() { return this.open ? 'true' : 'false'; },
        get stateClass() { return (this.tall ? 'is-tall ' : '') + (this.open ? 'is-open' : ''); },
        toggle: function () {
          var b = this.$refs.body;
          this.open = !this.open;
          b.style.maxHeight = (this.open ? b.scrollHeight : this.limit) + 'px';
          if (!this.open) {
            var top = this.$el.getBoundingClientRect().top;
            if (top < 0) window.scrollBy({ top: top - 100, behavior: 'smooth' });
          }
        },
      };
    });

    /* Video facade: shows a poster and only loads the player iframe when the visitor presses play. */
    Alpine.data('liteVideo', function () {
      return {
        playing: false, src: '',
        get idle() { return !this.playing; },
        play: function () {
          var url = this.$root.dataset.src || '';
          this.src = url + (url.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1';
          this.playing = true;
        },
      };
    });

    /* Cart page: quantity steps, typed quantities, remove and coupon all save through AJAX and redraw the cart. */
    Alpine.data('cartPage', function () {
      var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
      return {
        busy: false, timer: null, seq: 0,
        get busyClass() { return 'is-live' + (this.busy ? ' is-busy' : ''); },
        onClick: function (e) {
          var step = e.target.closest('[data-cart-qty] [data-step]');
          if (step) {
            var input = step.closest('[data-cart-qty]').querySelector('input');
            var v = (parseInt(input.value, 10) || 0) + parseInt(step.dataset.step, 10);
            input.value = Math.max(parseInt(input.min || '0', 10), Math.min(parseInt(input.max || '20', 10), v));
            this.queue();
            return;
          }
          var remove = e.target.closest('button[name="remove"]');
          if (remove) {
            e.preventDefault();
            var fd = new FormData(remove.form);
            fd.append('remove', remove.value);
            this.send(remove.form.action, fd);
          }
        },
        onChange: function (e) {
          if (e.target.closest('[data-cart-qty]')) this.queue();
        },
        onSubmit: function (e) {
          var form = e.target;
          if (!form.matches('[data-cart-form], [data-coupon-form]')) return;
          e.preventDefault();
          var fd = new FormData(form);
          if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value);
          this.send(form.action, fd);
        },
        /* Rapid clicks on + / - collapse into one request. */
        queue: function () {
          var self = this;
          clearTimeout(this.timer);
          this.timer = setTimeout(function () {
            var form = self.$root.querySelector('[data-cart-form]');
            if (form) self.send(form.action, new FormData(form));
          }, 350);
        },
        send: function (url, body) {
          var self = this, my = ++this.seq;
          this.busy = true;
          postJSON(url, body).then(function (r) { if (!r.ok) throw r; return r.json(); }).then(function (d) {
            if (my !== self.seq) return;
            self.$root.innerHTML = d.html;
            var hero = document.querySelector('.page-hero p');
            if (hero && d.heading) hero.textContent = d.heading;
            window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: d.count } }));
            document.querySelectorAll('[data-cart-count]').forEach(function (c) { c.textContent = d.count; c.hidden = !d.count; });
            if (d.message && window.svaToast) window.svaToast(esc(d.message));
          }).catch(function () {
            if (window.svaToast) window.svaToast(esc(window.svaT('Could not update the cart. Please try again.')));
          }).finally(function () { if (my === self.seq) self.busy = false; });
        },
      };
    });

    /* Tabs: [data-tab] buttons show the matching [data-panel]; arrow keys move between tabs. */
    Alpine.data('tabs', function () {
      return {
        active: '',
        init: function () { this.active = this.$root.dataset.default || ''; },
        pick: function (e) {
          var b = e.target.closest('[data-tab]');
          if (b) this.show(b.dataset.tab);
        },
        onKey: function (e) {
          if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
          var tabs = Array.prototype.slice.call(this.$root.querySelectorAll('[data-tab]'));
          var i = tabs.findIndex(function (t) { return t.classList.contains('is-active'); });
          var next = tabs[(i + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
          e.preventDefault();
          this.show(next.dataset.tab);
          next.focus();
        },
        show: function (key) {
          this.active = key;
          this.$root.querySelectorAll('[data-tab]').forEach(function (t) {
            var on = t.dataset.tab === key;
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            if (on && t.scrollIntoView) t.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
          });
          this.$root.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== key; });
          // Carousels inside a panel measure themselves on resize; a newly shown one needs that once.
          window.dispatchEvent(new Event('resize'));
        },
      };
    });

    /* Sticky in-page menu: highlights the section in view and scrolls smoothly below the sticky header. */
    Alpine.data('sectionNav', function () {
      return {
        init: function () {
          var root = this.$root, links = root.querySelectorAll('a[href^="#"]');
          var mark = function (id) {
            links.forEach(function (a) { a.classList.toggle('is-active', a.getAttribute('href') === '#' + id); });
          };
          if (links.length) mark(links[0].getAttribute('href').slice(1));
          if (!('IntersectionObserver' in window)) return;
          var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { if (e.isIntersecting) mark(e.target.id); });
          }, { rootMargin: '-30% 0px -60% 0px' });
          links.forEach(function (a) { var s = document.getElementById(a.getAttribute('href').slice(1)); if (s) io.observe(s); });
        },
        go: function (e) {
          var a = e.target.closest('a'), s = a && document.getElementById(a.getAttribute('href').slice(1));
          if (!s) return;
          e.preventDefault();
          var offset = (document.querySelector('[data-header]') || { offsetHeight: 0 }).offsetHeight + this.$root.offsetHeight + 12;
          window.scrollTo({ top: s.getBoundingClientRect().top + window.scrollY - offset, behavior: 'smooth' });
          history.replaceState(null, '', a.getAttribute('href'));
        },
      };
    });

    /* "3 days 5 hours left" until data-deadline (ISO date-time); labels come from data attributes so they follow the page language. */
    Alpine.data('countdown', function () {
      var bn = document.documentElement.lang === 'bn';
      var digits = function (s) { return bn ? String(s).replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : String(s); };
      return {
        label: '', ended: false,
        init: function () {
          var self = this;
          this.tick();
          this.timer = setInterval(function () { self.tick(); }, 60000);
        },
        destroy: function () { clearInterval(this.timer); },
        tick: function () {
          var d = this.$root.dataset, ms = new Date(d.deadline).getTime() - Date.now();
          if (!(ms > 0)) { this.ended = true; this.label = d.endedLabel || ''; return; }
          var days = Math.floor(ms / 864e5), hours = Math.floor(ms % 864e5 / 36e5), mins = Math.floor(ms % 36e5 / 6e4);
          var parts = days > 0 ? [digits(days) + ' ' + d.days, digits(hours) + ' ' + d.hours] : [digits(hours) + ' ' + d.hours, digits(mins) + ' ' + d.mins];
          this.label = parts.join(' ') + ' ' + d.left;
        },
      };
    });

    /* One FAQ row that opens with a height animation. */
    Alpine.data('accordion', function () {
      return {
        open: false,
        get expanded() { return this.open ? 'true' : 'false'; },
        get stateClass() { return this.open ? 'is-open' : ''; },
        toggle: function () {
          var p = this.$refs.panel;
          this.open = !this.open;
          p.style.maxHeight = this.open ? p.scrollHeight + 'px' : '0px';
        },
      };
    });

    /* Lecture video (YouTube embed): playback speed, resume point, position saved every 10 seconds. */
    Alpine.data('lessonPlayer', function () {
      return {
        current: 0, saved: 0, resumeAt: 0, resumed: false, url: '',
        init: function () {
          var self = this, f = this.$refs.frame;
          this.resumeAt = parseInt(this.$el.dataset.resume || '0', 10);
          this.url = this.$el.dataset.save;
          var listen = function () { self.send({ event: 'listening', id: 1, channel: 'widget' }); };
          f.addEventListener('load', function () { listen(); setTimeout(listen, 1200); });
          window.addEventListener('message', function (e) {
            if (e.source !== f.contentWindow || typeof e.data !== 'string') return;
            var d; try { d = JSON.parse(e.data); } catch (x) { return; }
            if (d && d.info && typeof d.info.currentTime === 'number') self.current = d.info.currentTime;
          });
          setInterval(function () { self.save(false); }, 10000);
          window.addEventListener('pagehide', function () { self.save(true); });
        },
        get canResume() { return !this.resumed && this.resumeAt > 15; },
        send: function (o) { var f = this.$refs.frame; if (f && f.contentWindow) f.contentWindow.postMessage(JSON.stringify(o), '*'); },
        cmd: function (fn, args) { this.send({ event: 'command', func: fn, args: args || [] }); },
        setRate: function (e) {
          var b = e.currentTarget;
          this.cmd('setPlaybackRate', [parseFloat(b.dataset.rate)]);
          b.parentNode.querySelectorAll('button').forEach(function (x) { x.classList.toggle('active', x === b); });
        },
        resume: function () { this.cmd('seekTo', [this.resumeAt, true]); this.cmd('playVideo'); this.resumed = true; },
        save: function (beacon) {
          var t = Math.floor(this.current);
          if (t < 1 || Math.abs(t - this.saved) < 5) return;
          this.saved = t;
          var fd = new FormData(); fd.append('seconds', t); fd.append('_token', csrf());
          if (beacon && navigator.sendBeacon) { navigator.sendBeacon(this.url, fd); } else { postJSON(this.url, fd).catch(function () {}); }
        },
      };
    });

    Alpine.data('reviews', function () {
      return {
        cur: 0, total: 0, timer: null, x0: null,
        init: function () {
          this.total = parseInt(this.$root.dataset.total || '0', 10);
          this.render();
          this.play();
        },
        render: function () {
          var self = this, n = this.total;
          this.$root.querySelectorAll('[data-rv]').forEach(function (card) {
            var i = parseInt(card.dataset.rv, 10);
            var d = (i - self.cur + n) % n;
            var pos = d === 0 ? 'center' : (d === 1 ? 'right' : (d === n - 1 ? 'left' : 'hidden'));
            if (n === 2 && d === 1) pos = 'right';
            card.dataset.pos = pos;
            card.setAttribute('aria-hidden', pos === 'center' ? 'false' : 'true');
            if (pos !== 'center') card.classList.remove('open');
          });
          this.$root.querySelectorAll('[data-dot]').forEach(function (dot) {
            dot.classList.toggle('on', parseInt(dot.dataset.dot, 10) === self.cur);
          });
        },
        go: function (i) { this.cur = (i + this.total) % this.total; this.render(); },
        next: function () { this.go(this.cur + 1); },
        prev: function () { this.go(this.cur - 1); },
        play: function () {
          var self = this;
          this.pause();
          if (this.total < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
          this.timer = setInterval(function () { self.next(); }, 6500);
        },
        pause: function () { if (this.timer) clearInterval(this.timer); this.timer = null; },
        onClick: function (e) {
          var dot = e.target.closest('[data-dot]');
          if (dot) { this.go(parseInt(dot.dataset.dot, 10)); return; }
          var more = e.target.closest('[data-more]');
          if (more) { var c = more.closest('.rv-card'); c.classList.toggle('open'); more.textContent = c.classList.contains('open') ? window.svaT('See less') : window.svaT('See more'); return; }
          var card = e.target.closest('.rv-card');
          if (card && card.dataset.pos === 'left') this.prev();
          if (card && card.dataset.pos === 'right') this.next();
        },
        touchStart: function (e) { this.x0 = e.touches[0].clientX; this.pause(); },
        touchEnd: function (e) {
          if (this.x0 === null) return;
          var dx = e.changedTouches[0].clientX - this.x0;
          if (Math.abs(dx) > 40) { if (dx < 0) this.next(); else this.prev(); }
          this.x0 = null; this.play();
        },
      };
    });

    /*
     * Question Bank catalogue filters: a sidebar on desktop, an off-canvas
     * drawer at 900px and below. Focus moves into the drawer on open, stays
     * inside while it is open, and returns to the Filters button on close.
     */
    Alpine.data('qbFilters', function () {
      var focusable = 'a[href], button:not([disabled]), input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled])';
      return {
        open: false,
        get panelClass() { return this.open ? 'is-open' : ''; },
        get expanded() { return this.open ? 'true' : 'false'; },
        get dialogRole() { return this.open ? 'dialog' : null; },
        get dialogModal() { return this.open ? 'true' : null; },
        init: function () {
          var self = this;
          var mq = window.matchMedia ? window.matchMedia('(max-width: 900px)') : null;
          var onChange = function (e) { if (!e.matches) self.hide(); };
          if (mq && mq.addEventListener) mq.addEventListener('change', onChange); else if (mq && mq.addListener) mq.addListener(onChange);
          // Fields emptied by clean() come back if the page is restored from the back/forward cache.
          window.addEventListener('pageshow', function () {
            Array.prototype.forEach.call(self.$root.querySelectorAll('[data-fl-skip]'), function (el) { el.disabled = false; el.removeAttribute('data-fl-skip'); });
          });
        },
        /* Leave empty filters out of the URL so shared links stay short. */
        clean: function (e) {
          Array.prototype.forEach.call(e.target.querySelectorAll('input[name], select[name]'), function (el) {
            if (el.value === '') { el.disabled = true; el.setAttribute('data-fl-skip', ''); }
          });
        },
        show: function () {
          var root = this.$root;
          this.open = true;
          document.body.classList.add('no-scroll');
          this.$nextTick(function () { var c = root.querySelector('[data-fl-close]'); if (c) c.focus(); });
        },
        hide: function () {
          if (!this.open) return;
          this.open = false;
          document.body.classList.remove('no-scroll');
          var b = this.$root.querySelector('[data-fl-open]');
          if (b && b.offsetParent !== null) b.focus();
        },
        trap: function (e) {
          if (!this.open || e.key !== 'Tab') return;
          var items = Array.prototype.filter.call(this.$root.querySelectorAll('#qb-filter-panel ' + focusable.split(', ').join(', #qb-filter-panel ')), function (el) { return el.offsetParent !== null; });
          if (!items.length) return;
          var first = items[0], last = items[items.length - 1];
          if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
          else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        },
      };
    });

    /* Paper page: the original PDF sits behind a toggle on small screens so the questions come first. */
    Alpine.data('qbPdf', function () {
      return {
        open: false,
        get panelClass() { return this.open ? 'is-open' : ''; },
        get expanded() { return this.open ? 'true' : 'false'; },
        get closed() { return !this.open; },
        toggle: function () { this.open = !this.open; },
      };
    });

    /* Mobile drawer. */
    Alpine.data('drawer', function () {
      return {
        open: false,
        show: function () { this.open = true; document.body.classList.add('no-scroll'); },
        hide: function () { this.open = false; document.body.classList.remove('no-scroll'); },
      };
    });

    /*
     * AJAX listing region: filters, chips, pagination and search inside this
     * element load without a full page reload, and the URL stays shareable.
     * Falls back to normal navigation if anything unexpected happens.
     */
    Alpine.data('ajaxRegion', function () {
      return {
        loading: false,
        get busyClass() { return this.loading ? 'is-loading' : ''; },
        init: function () {
          var self = this, el = this.$root;
          if (!el.id) return;
          el.addEventListener('click', function (e) {
            var a = e.target.closest('a[href]');
            if (!a || a.target || a.hasAttribute('download') || e.metaKey || e.ctrlKey || e.shiftKey) return;
            var url = new URL(a.href, location.href);
            if (url.origin !== location.origin || url.pathname !== location.pathname) return;
            e.preventDefault();
            // A filter tab or chip stays where it was on screen after the list reloads; pagination still goes back to the top.
            self.anchor = a.closest('.pagination') ? null : { href: a.getAttribute('href'), top: a.getBoundingClientRect().top };
            self.go(url.href, true);
          });
          el.addEventListener('submit', function (e) {
            var f = e.target;
            if ((f.method || 'get').toLowerCase() !== 'get' || f.hasAttribute('data-add-to-cart')) return;
            var url = new URL(f.action || location.href, location.href);
            if (url.pathname !== location.pathname) return;
            e.preventDefault();
            url.search = new URLSearchParams(new FormData(f)).toString();
            self.go(url.href, true);
          });
          // Live search: [data-live] inputs refresh the list while typing (debounced), without moving the cursor.
          var timer = null;
          el.addEventListener('input', function (e) {
            var input = e.target.closest('[data-live]');
            if (!input || !input.form) return;
            clearTimeout(timer);
            timer = setTimeout(function () {
              var url = new URL(input.form.action || location.href, location.href);
              var params = new URLSearchParams(new FormData(input.form));
              params.delete('page');
              if (!input.value.trim()) params.delete(input.name);
              url.search = params.toString();
              self.go(url.href, 'replace');
            }, 350);
          });
          window.addEventListener('popstate', function () { self.go(location.href, false); });
        },
        seq: 0,
        anchor: null,
        go: function (href, push) {
          var self = this, el = this.$root, my = ++this.seq, anchor = this.anchor;
          this.anchor = null;
          this.loading = true;
          fetch(href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw r; return r.text(); })
            .then(function (html) {
              if (my !== self.seq) return;
              var doc = new DOMParser().parseFromString(html, 'text/html');
              var fresh = doc.getElementById(el.id);
              if (!fresh) { window.location = href; return; }
              // Keep the field the visitor is typing in focused, with the caret where it was.
              var active = document.activeElement, keep = null;
              if (active && el.contains(active) && active.name) {
                keep = { name: active.name, value: active.value, start: active.selectionStart, end: active.selectionEnd };
              }
              el.innerHTML = fresh.innerHTML;
              if (push === 'replace') history.replaceState({}, '', href); else if (push) history.pushState({}, '', href);
              document.title = doc.title;
              if (keep) {
                var again = el.querySelector('[name="' + keep.name + '"]');
                if (again) {
                  again.value = keep.value;
                  again.focus();
                  try { again.setSelectionRange(keep.start, keep.end); } catch (err) {}
                }
              } else {
                var same = null;
                if (anchor) {
                  el.querySelectorAll('a[href]').forEach(function (x) { if (!same && x.getAttribute('href') === anchor.href) same = x; });
                }
                if (same) {
                  window.scrollBy({ top: same.getBoundingClientRect().top - anchor.top, behavior: 'instant' });
                } else {
                  var top = el.getBoundingClientRect().top + window.scrollY - 90;
                  if (window.scrollY > top) window.scrollTo({ top: top, behavior: 'smooth' });
                }
              }
              document.dispatchEvent(new CustomEvent('region-updated', { detail: { el: el } }));
            })
            .catch(function () { if (my === self.seq) window.location = href; })
            .finally(function () { if (my === self.seq) self.loading = false; });
        },
      };
    });

    /* AJAX form: posts in place and shows the reply without reloading. */
    Alpine.data('ajaxForm', function () {
      return {
        busy: false, done: false, message: '', errors: {},
        get errorText() { var k = Object.keys(this.errors); return k.length ? this.errors[k[0]][0] : ''; },
        get hasError() { return this.errorText !== ''; },
        submit: function (e) {
          var self = this, form = e.target;
          this.busy = true; this.errors = {};
          postJSON(form.action, new FormData(form)).then(function (r) {
            var type = r.headers.get('content-type') || '';
            if (type.indexOf('json') === -1) { form.submit(); return null; }
            return r.json().then(function (d) { return { ok: r.ok, d: d }; });
          }).then(function (res) {
            if (!res) return;
            if (res.ok) { self.done = true; self.message = res.d.message || window.svaT('Sent.'); form.reset(); }
            else { self.errors = res.d.errors || { form: [res.d.message || window.svaT('Please check the form.')] }; }
          }).catch(function () { form.submit(); }).finally(function () { self.busy = false; });
        },
      };
    });
  });

  /* Tell the mini cart when a book is added through the existing AJAX add-to-cart. */
  var origFetch = window.fetch;
  window.fetch = function (input, init) {
    return origFetch.apply(this, arguments).then(function (res) {
      try {
        var url = typeof input === 'string' ? input : input.url;
        if (/\/cart\/add$/.test(url) && res.ok) {
          res.clone().json().then(function (d) { window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: d.count } })); });
        }
      } catch (e) {}
      return res;
    });
  };
})();
