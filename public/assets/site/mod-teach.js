(function () {
    'use strict';

    // Theme: light, dark or follow the device (same key as the admin panel).
    var root = document.documentElement;
    var mq = window.matchMedia('(prefers-color-scheme: dark)');
    var pref = root.getAttribute('data-theme-pref') || 'system';
    function applyTheme(p) {
        var dark = p === 'dark' || (p === 'system' && mq.matches);
        root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        root.setAttribute('data-theme-pref', p);
        document.querySelectorAll('[data-theme-set]').forEach(function (b) { b.classList.toggle('active', b.dataset.themeSet === p); });
    }
    applyTheme(pref);
    document.querySelectorAll('[data-theme-set]').forEach(function (b) {
        b.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            pref = b.dataset.themeSet;
            try { localStorage.setItem('sva-admin-theme', pref); } catch (err) {}
            applyTheme(pref);
        });
    });
    if (mq.addEventListener) {
        mq.addEventListener('change', function () { if (pref === 'system') applyTheme('system'); });
    }

    // Mobile sidebar drawer.
    document.querySelectorAll('[data-side-open]').forEach(function (b) { b.addEventListener('click', function () { document.body.classList.add('side-open'); }); });
    document.querySelectorAll('[data-side-close]').forEach(function (b) { b.addEventListener('click', function () { document.body.classList.remove('side-open'); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.body.classList.remove('side-open'); });

    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
    });
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    // Wide tables scroll inside their card on small screens.
    document.querySelectorAll('.adm-body table.table').forEach(function (t) {
        if (t.closest('.table-responsive')) return;
        var w = document.createElement('div');
        w.className = 'table-responsive';
        t.parentNode.insertBefore(w, t);
        w.appendChild(t);
    });

    // Batch list follows the chosen course: <select data-batch-for="course_id"> with options carrying data-course.
    document.querySelectorAll('[data-batch-for]').forEach(function (batch) {
        var course = document.querySelector('[name="' + batch.dataset.batchFor + '"]');
        if (!course) return;
        function sync() {
            Array.prototype.forEach.call(batch.options, function (o) {
                if (!o.dataset.course) return;
                var match = o.dataset.course === course.value;
                o.hidden = !match;
                o.disabled = !match;
                if (!match && o.selected) batch.value = '';
            });
        }
        course.addEventListener('change', sync);
        sync();
    });

    // Lesson form: show the live fields only for live classes.
    document.querySelectorAll('[data-show-when]').forEach(function (block) {
        var parts = block.dataset.showWhen.split('=');
        var input = document.querySelector('[name="' + parts[0] + '"]');
        if (!input) return;
        var allowed = parts[1].split(',');
        function sync() { block.classList.toggle('d-none', allowed.indexOf(input.value) === -1); }
        input.addEventListener('change', sync);
        sync();
    });

    // Rich text notes (Quill is loaded only on pages that need it).
    if (window.Quill) {
        document.querySelectorAll('[data-richtext]').forEach(function (holder) {
            var input = document.getElementById(holder.dataset.richtext);
            var quill = new window.Quill(holder, {
                theme: 'snow',
                modules: { toolbar: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link'], ['clean']] }
            });
            quill.root.innerHTML = input.value;
            quill.on('text-change', function () { input.value = quill.root.innerHTML === '<p><br></p>' ? '' : quill.root.innerHTML; });
        });
    }
})();
