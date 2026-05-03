/* ============================================================
   admin-script.js — Synctax Admin Panel
   Desktop  (≥993px): chevron collapses sidebar to 68px icon rail
   Tablet   (641–992px): hamburger opens full drawer over icon rail
   Mobile   (≤640px): hamburger slides full drawer from left
   ============================================================ */
document.addEventListener('DOMContentLoaded', function () {

    var sidebar    = document.getElementById('sidebar');
    var mainWrap   = document.getElementById('mainWrapper');
    var overlay    = document.getElementById('sidebarOverlay');
    var desktopBtn = document.getElementById('menuToggle');
    var mobileBtn  = document.getElementById('mobileMenuToggle');
    var closeBtn   = document.getElementById('sidebarClose');
    var LS_KEY     = 'synctax_admin_collapsed';

    if (!sidebar) return;

    function isDesktop() { return window.innerWidth >= 993; }

    function openDrawer() {
        sidebar.classList.add('mobile-open');
        if (overlay) overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    function closeDrawer() {
        sidebar.classList.remove('mobile-open');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    /* Desktop chevron */
    if (desktopBtn) {
        desktopBtn.addEventListener('click', function () {
            if (!isDesktop()) return;
            var collapsed = sidebar.classList.toggle('collapsed');
            if (mainWrap) mainWrap.classList.toggle('expanded', collapsed);
            try { localStorage.setItem(LS_KEY, collapsed ? '1' : '0'); } catch(e) {}
        });
    }

    /* Mobile/tablet hamburger */
    if (mobileBtn) {
        mobileBtn.addEventListener('click', function () {
            sidebar.classList.contains('mobile-open') ? closeDrawer() : openDrawer();
        });
    }

    /* Sidebar X close */
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);

    /* Overlay tap */
    if (overlay) overlay.addEventListener('click', closeDrawer);

    /* Close drawer on nav click (mobile/tablet) */
    sidebar.querySelectorAll('.nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (!isDesktop()) closeDrawer();
        });
    });

    /* Restore state on load */
    function applyState() {
        if (isDesktop()) {
            var saved;
            try { saved = localStorage.getItem(LS_KEY); } catch(e) {}
            var collapsed = saved === '1';
            sidebar.classList.toggle('collapsed', collapsed);
            if (mainWrap) mainWrap.classList.toggle('expanded', collapsed);
            closeDrawer();
        } else {
            sidebar.classList.remove('collapsed');
            if (mainWrap) mainWrap.classList.remove('expanded');
            closeDrawer();
        }
    }

    applyState();

    var rTimer;
    window.addEventListener('resize', function () {
        clearTimeout(rTimer);
        rTimer = setTimeout(applyState, 120);
    });

    /* Active nav link */
    var page = window.location.pathname.split('/').pop() || 'index.php';
    sidebar.querySelectorAll('.nav-link').forEach(function (link) {
        var href = (link.getAttribute('href') || '').split('/').pop();
        if (href === page) link.classList.add('active');
    });

    /* Logout is handled by navbar.js modal — no duplicate listener here */

});