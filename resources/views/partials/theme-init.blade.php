{{-- Apply the saved theme before the page paints, so it never flashes. Same key and values as the switcher
     (resources/views/vendor/dimmer): default, light or dark. Only dark adds the `dark` class. --}}
<script>
    (function () {
        try {
            var t = localStorage.getItem('dimmer-theme');
            if (['default', 'light', 'dark'].indexOf(t) === -1) t = 'default';
            document.documentElement.dataset.theme = t;
            if (t === 'dark') document.documentElement.classList.add('dark');
        } catch (e) {}
    })();
</script>
