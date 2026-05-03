    <?php if (isset($extraScripts)) echo $extraScripts; ?>
<script>
// Hamburger menu
(function () {
    const btn    = document.getElementById('nav-hamburger');
    const drawer = document.getElementById('navbar-drawer');
    if (!btn || !drawer) return;
    btn.addEventListener('click', function () {
        const open = drawer.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
    });
    // Close on outside click
    document.addEventListener('click', function (e) {
        if (!btn.contains(e.target) && !drawer.contains(e.target)) {
            drawer.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
            drawer.setAttribute('aria-hidden', 'true');
        }
    });
})();
</script>
</body>
</html>
