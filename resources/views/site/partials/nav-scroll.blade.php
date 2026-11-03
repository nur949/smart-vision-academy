{{-- Runs right after the sidebar nav, before first paint: every link is a full page load,
     so without this the nav jumps back to the top and the clicked item scrolls out of view. --}}
<script nonce="{{ $cspNonce ?? '' }}">
    (function (nav, key) {
        if (!nav) return;
        try { var saved = sessionStorage.getItem(key); if (saved !== null) nav.scrollTop = +saved; } catch (e) {}
        var active = nav.querySelector('.active');
        if (active) {
            var box = nav.getBoundingClientRect(), item = active.getBoundingClientRect();
            if (item.top < box.top || item.bottom > box.bottom) nav.scrollTop += item.top - box.top - (box.height - item.height) / 2;
        }
        var save = function () { try { sessionStorage.setItem(key, nav.scrollTop); } catch (e) {} };
        nav.addEventListener('click', function (e) { if (e.target.closest('a')) save(); });
        window.addEventListener('pagehide', save);
    })(document.currentScript.previousElementSibling, 'sva-nav-{{ $panel }}');
</script>
