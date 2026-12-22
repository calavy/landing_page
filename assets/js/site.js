(function () {
    var header = document.querySelector('[data-site-header]');
    if (!header) return;
    var home = document.body.classList.contains('psb-page-home');
    function syncHeader() {
        if (!home) {
            header.classList.add('is-scrolled');
            return;
        }
        header.classList.toggle('is-scrolled', window.scrollY > 24);
    }
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
})();
