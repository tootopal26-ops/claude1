{{-- Applies the saved sidebar-collapsed state before first paint so a signed-in page never flashes the expanded rail. --}}
<script>
    (function () {
        try {
            document.documentElement.setAttribute('data-sidebar', localStorage.getItem('mm_sidebar_collapsed') === '1' ? 'collapsed' : 'expanded');
        } catch (e) {}
    })();
</script>
