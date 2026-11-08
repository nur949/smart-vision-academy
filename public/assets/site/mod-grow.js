/* Growth module: admission offers, popup, WhatsApp prompt, checkout contact capture (Alpine CSP build). */
(function () {
  'use strict';

  var token = function () {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  };
  var post = function (url, body) {
    return fetch(url, {
      method: 'POST', body: body, credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token(), 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json().catch(function () { return {}; }); });
  };
  var store = function (kind) {
    try { return kind === 'session' ? window.sessionStorage : window.localStorage; } catch (e) { return null; }
  };
  var readKey = function (kind, key) {
    try { var s = store(kind); return s ? s.getItem(key) : null; } catch (e) { return null; }
  };
  var writeKey = function (kind, key, value) {
    try { var s = store(kind); if (s) s.setItem(key, value); } catch (e) { /* storage blocked: show again next time */ }
  };
  var reduced = function () {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  };

  var register = function (Alpine) {
    /* Admission form: referral / group code, credit, installments. Server does the math. */
    Alpine.data('growQuote', function () {
      return {
        base: '', promo: '', credits: '', scholarship: '', net: '', dueNow: '', groupNote: '', error: '', parts: [], busy: false, timer: null,
        get hasPromo() { return this.promo !== ''; },
        get hasCredits() { return this.credits !== ''; },
        get hasScholarship() { return this.scholarship !== ''; },
        get hasGroup() { return this.groupNote !== ''; },
        get hasError() { return this.error !== ''; },
        get hasParts() { return this.parts.length > 0; },
        init: function () { this.refresh(); },
        changed: function () {
          var self = this;
          clearTimeout(this.timer);
          this.timer = setTimeout(function () { self.refresh(); }, 350);
        },
        refresh: function () {
          var self = this, root = this.$root, form = root.closest('form') || root;
          var body = new FormData();
          body.append('course', root.dataset.course);
          ['referral_code', 'group_code'].forEach(function (n) {
            var el = form.querySelector('[name="' + n + '"]');
            if (el) body.append(n, el.value.trim());
          });
          var credit = form.querySelector('[name="use_credits"]');
          if (credit && credit.checked) body.append('use_credits', '1');
          var plan = form.querySelector('[name="pay_plan"]:checked');
          body.append('pay_plan', plan ? plan.value : 'full');
          this.busy = true;
          post(root.dataset.url, body).then(function (d) {
            self.busy = false;
            if (!d || !d.net) return;
            self.base = d.base; self.promo = d.promo || ''; self.credits = d.credits || ''; self.scholarship = d.scholarship || '';
            self.net = d.net; self.dueNow = d.due_now; self.parts = d.installments || [];
            self.groupNote = d.group || '';
            var errs = d.errors || {};
            self.error = errs.referral_code || errs.group_code || errs.pay_plan || '';
            var amount = form.querySelector('#amount');
            if (amount) amount.value = d.due_now_value;
            form.querySelectorAll('[data-pay-amount]').forEach(function (el) { el.textContent = d.due_now; });
          }).catch(function () { self.busy = false; });
        }
      };
    });

    /* One popup: exit intent on desktop, time or scroll on touch screens. */
    Alpine.data('growPopup', function () {
      return {
        open: false,
        init: function () {
          var self = this, d = this.$root.dataset;
          if (this.seen()) return;
          // One popup per page view: the first unseen one in page order takes the slot.
          if (window.svaGrowPopupArmed) return;
          window.svaGrowPopupArmed = true;
          var trigger = d.trigger, coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
          if (trigger === 'exit_intent' && !coarse) {
            var onOut = function (e) {
              if (!e.relatedTarget && e.clientY <= 0) { document.removeEventListener('mouseout', onOut); self.show(); }
            };
            setTimeout(function () { document.addEventListener('mouseout', onOut); }, 3000);
          } else if (trigger === 'scroll_percent') {
            var target = Math.min(95, Math.max(10, parseInt(d.scroll, 10) || 50));
            var probe = document.createElement('div');
            probe.style.cssText = 'position:absolute;left:0;width:1px;height:1px;pointer-events:none;top:' + Math.round(document.documentElement.scrollHeight * target / 100) + 'px';
            document.body.appendChild(probe);
            var io = new IntersectionObserver(function (entries) {
              if (entries[0].isIntersecting) { io.disconnect(); probe.remove(); self.show(); }
            });
            io.observe(probe);
          } else {
            setTimeout(function () { self.show(); }, Math.max(3, parseInt(d.delay, 10) || 10) * 1000);
          }
        },
        seen: function () {
          var d = this.$root.dataset, key = 'grow-popup-' + d.id;
          if (d.frequency === 'session') return readKey('session', key) === '1';
          var at = parseInt(readKey('local', key), 10);
          var span = d.frequency === 'week' ? 7 * 864e5 : 864e5;
          return at > 0 && Date.now() - at < span;
        },
        remember: function () {
          var d = this.$root.dataset, key = 'grow-popup-' + d.id;
          if (d.frequency === 'session') writeKey('session', key, '1'); else writeKey('local', key, String(Date.now()));
        },
        show: function () {
          if (this.open || document.querySelector('dialog[open]')) return;
          this.open = true;
          this.remember();
          document.documentElement.classList.add('grow-lock');
          var root = this.$root;
          this.$nextTick(function () {
            var first = root.querySelector('[data-grow-close]');
            if (first) first.focus();
          });
        },
        close: function () {
          this.open = false;
          document.documentElement.classList.remove('grow-lock');
        },
        keydown: function (e) {
          if (!this.open) return;
          if (e.key === 'Escape') { e.preventDefault(); this.close(); return; }
          if (e.key !== 'Tab') return;
          var items = Array.prototype.filter.call(this.$root.querySelectorAll('a[href], button, input'), function (el) { return el.offsetParent !== null; });
          if (!items.length) return;
          var first = items[0], last = items[items.length - 1];
          if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
          else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
      };
    });

    /* "Confused about admission?" bubble next to the WhatsApp button. */
    Alpine.data('growWa', function () {
      return {
        open: false,
        init: function () {
          var self = this;
          if (readKey('session', 'grow-wa') === '1') return;
          setTimeout(function () { self.open = true; }, (parseInt(this.$root.dataset.delay, 10) || 12) * 1000);
        },
        dismiss: function () {
          this.open = false;
          writeKey('session', 'grow-wa', '1');
        }
      };
    });
  };

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener('alpine:init', function () { register(window.Alpine); });

  /* Checkout: remember a guest's phone or email so we can send one cart reminder. */
  document.addEventListener('DOMContentLoaded', function () {
    var box = document.querySelector('[data-grow-cart-contact]');
    if (!box) return;
    var form = document.getElementById('checkout-form');
    if (!form) return;
    var sent = '';
    var send = function () {
      var phone = form.querySelector('#phone'), email = form.querySelector('#email');
      var p = phone ? phone.value.trim() : '', m = email ? email.value.trim() : '';
      var key = p + '|' + m;
      if ((p.length < 11 && m.indexOf('@') < 1) || key === sent) return;
      sent = key;
      var body = new FormData();
      body.append('phone', p);
      body.append('email', m);
      post(box.dataset.url, body).catch(function () { sent = ''; });
    };
    form.addEventListener('focusout', function (e) {
      if (e.target && (e.target.id === 'phone' || e.target.id === 'email')) send();
    });
  });

  if (reduced()) document.documentElement.classList.add('grow-reduced');
})();
