/* PDF viewer that works on phones: browsers on Android and iOS do not render a PDF inside an
   <iframe>, so pages are drawn with PDF.js onto canvases. Markup: <div class="pdfv" data-pdf="url"
   data-pdf-download="url (only when downloading is allowed)">. It starts when it becomes visible,
   so viewers in closed panels or modals cost nothing until opened. */
(function () {
  'use strict';
  var base = (document.currentScript && document.currentScript.src.replace(/assets\/site\/pdf-viewer\.js.*$/, '')) || '/';
  var lib = null;
  var bn = document.documentElement.lang === 'bn';
  var t = function (en, b) { return bn ? b : en; };
  var digits = function (n) { return bn ? String(n).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : String(n); };

  var loadLib = function () {
    if (lib) return lib;
    lib = new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = base + 'assets/vendor/pdfjs/pdf.min.js';
      s.onload = function () {
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = base + 'assets/vendor/pdfjs/pdf.worker.min.js';
        resolve(window.pdfjsLib);
      };
      s.onerror = reject;
      document.head.appendChild(s);
    });
    return lib;
  };

  var el = function (tag, cls, html) { var n = document.createElement(tag); if (cls) n.className = cls; if (html) n.innerHTML = html; return n; };

  var mount = function (box) {
    if (box.dataset.pdfReady) return;
    box.dataset.pdfReady = '1';
    var src = box.getAttribute('data-pdf');
    var download = box.getAttribute('data-pdf-download');
    var zoom = 1;

    var bar = el('div', 'pdfv-bar');
    var info = el('span', 'pdfv-info', t('Loading PDF...', 'পিডিএফ লোড হচ্ছে...'));
    var out = el('button', 'pdfv-btn', '&minus;'); out.type = 'button'; out.setAttribute('aria-label', t('Zoom out', 'ছোট করুন'));
    var pct = el('span', 'pdfv-pct', '100%');
    var inn = el('button', 'pdfv-btn', '+'); inn.type = 'button'; inn.setAttribute('aria-label', t('Zoom in', 'বড় করুন'));
    bar.appendChild(info); bar.appendChild(out); bar.appendChild(pct); bar.appendChild(inn);
    if (download) {
      var dl = el('a', 'pdfv-btn pdfv-dl', t('Download', 'ডাউনলোড')); dl.href = download; dl.setAttribute('download', '');
      bar.appendChild(dl);
    }
    var pagesBox = el('div', 'pdfv-pages');
    box.innerHTML = ''; box.appendChild(bar); box.appendChild(pagesBox);

    var fail = function () {
      info.textContent = t('This PDF could not be shown here.', 'পিডিএফটি এখানে দেখানো যাচ্ছে না।');
      if (download) {
        var a = el('a', 'pdfv-fallback', t('Open the PDF', 'পিডিএফ খুলুন')); a.href = download; a.target = '_blank'; a.rel = 'noopener';
        pagesBox.appendChild(a);
      }
    };

    loadLib().then(function (pdfjs) {
      return pdfjs.getDocument({ url: src, withCredentials: true, disableRange: true, disableStream: true, isEvalSupported: false,
        cMapUrl: 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/cmaps/', cMapPacked: true }).promise;
    }).then(function (pdf) {
      info.textContent = digits(pdf.numPages) + ' ' + t(pdf.numPages === 1 ? 'page' : 'pages', 'পৃষ্ঠা');
      var slots = [];
      var rendering = {};
      var draw = function (i) {
        var slot = slots[i - 1];
        if (rendering[i] === zoom) return;
        rendering[i] = zoom;
        pdf.getPage(i).then(function (page) {
          var unscaled = page.getViewport({ scale: 1 });
          var width = pagesBox.clientWidth - 2;
          var scale = (width / unscaled.width) * zoom;
          var dpr = Math.min(window.devicePixelRatio || 1, 2);
          var vp = page.getViewport({ scale: scale * dpr });
          var canvas = slot.querySelector('canvas') || slot.appendChild(document.createElement('canvas'));
          canvas.width = Math.floor(vp.width); canvas.height = Math.floor(vp.height);
          canvas.style.width = Math.floor(vp.width / dpr) + 'px'; canvas.style.height = Math.floor(vp.height / dpr) + 'px';
          slot.style.minHeight = '';
          return page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
        }).catch(function () { rendering[i] = null; });
      };
      var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (e) { if (e.isIntersecting) draw(parseInt(e.target.dataset.page, 10)); });
      }, { root: null, rootMargin: '600px 0px' }) : null;
      for (var i = 1; i <= pdf.numPages; i++) {
        var slot = el('div', 'pdfv-page');
        slot.dataset.page = i;
        slot.style.minHeight = Math.round(pagesBox.clientWidth * 1.3) + 'px';
        slot.setAttribute('aria-label', t('Page ', 'পৃষ্ঠা ') + digits(i));
        pagesBox.appendChild(slot);
        slots.push(slot);
        if (io) io.observe(slot); else draw(i);
      }
      var rezoom = function (d) {
        zoom = Math.min(3, Math.max(0.6, Math.round((zoom + d) * 10) / 10));
        pct.textContent = digits(Math.round(zoom * 100)) + '%';
        box.classList.toggle('is-zoomed', zoom > 1);
        slots.forEach(function (s, idx) {
          var r = s.getBoundingClientRect();
          if (r.bottom > -800 && r.top < window.innerHeight + 800) draw(idx + 1);
        });
      };
      out.addEventListener('click', function () { rezoom(-0.2); });
      inn.addEventListener('click', function () { rezoom(0.2); });
      var lastW = pagesBox.clientWidth;
      window.addEventListener('resize', function () {
        if (Math.abs(pagesBox.clientWidth - lastW) < 40) return;
        lastW = pagesBox.clientWidth; rendering = {}; rezoom(0);
      });
    }).catch(fail);
  };

  var watch = function () {
    var boxes = document.querySelectorAll('.pdfv[data-pdf]:not([data-pdf-ready])');
    if (!boxes.length) return;
    if (!('IntersectionObserver' in window)) { boxes.forEach(mount); return; }
    var io = new IntersectionObserver(function (entries, obs) {
      entries.forEach(function (e) { if (e.isIntersecting) { obs.unobserve(e.target); mount(e.target); } });
    }, { rootMargin: '200px 0px' });
    boxes.forEach(function (b) { io.observe(b); });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watch); else watch();
  document.addEventListener('region-updated', watch);
})();
