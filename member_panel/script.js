/**
 * Synctax Society Member Panel — script.js
 * Desktop: arrow button collapses/expands sidebar (240px ↔ 68px)
 * Tablet: icon rail + top-header hamburger opens overlay drawer
 * Mobile: sidebar hidden off-screen, hamburger slides full drawer in
 */

(function () {
    'use strict';

    const sidebar      = document.getElementById('sidebar');
    const mainWrapper  = document.getElementById('mainWrapper');
    const menuToggle   = document.getElementById('menuToggle');
    const mobileToggle = document.getElementById('mobileMenuToggle');

    let overlay = document.getElementById('sidebarOverlay');
    if (!overlay) overlay = document.querySelector('.sidebar-overlay');

    if (!sidebar) { console.error('Synctax: sidebar element missing'); return; }

    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'sidebarOverlay';
        overlay.className = 'sidebar-overlay';
        document.body.insertBefore(overlay, document.body.firstChild);
    }

    const DESKTOP_BP = 992;
    const isDesktop  = () => window.innerWidth > DESKTOP_BP;

    /* ── DESKTOP: collapse / expand ── */
    function toggleDesktop() {
        sidebar.classList.toggle('collapsed');
        if (mainWrapper) mainWrapper.classList.toggle('expanded');
    }

    /* ── MOBILE / TABLET: close drawer ── */
    function closeMobile() {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    /* ── MOBILE / TABLET: open drawer ── */
    function openMobile() {
        sidebar.classList.add('mobile-open');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    /* ── MOBILE / TABLET: toggle drawer ── */
    function toggleMobile() {
        sidebar.classList.contains('mobile-open') ? closeMobile() : openMobile();
    }

    /* ── Sidebar arrow button ── */
    if (menuToggle) {
        menuToggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (isDesktop()) toggleDesktop(); else toggleMobile();
        });
    }

    /* ── Top-header hamburger ── */
    if (mobileToggle) {
        mobileToggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            toggleMobile();
        });
    }

    /* ── Sidebar close (X) button ── */
    const closeBtn = document.getElementById('sidebarClose');
    if (closeBtn) {
        closeBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            closeMobile();
        });
    }

    /* ── Overlay backdrop click ── */
    overlay.addEventListener('click', (e) => {
        e.preventDefault();
        closeMobile();
    });

    /* ── Nav links close mobile drawer ── */
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (!isDesktop()) closeMobile();
        });
    });

    /* ── Escape key closes drawer ── */
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !isDesktop()) closeMobile();
    });

    /* ── Window resize: clean up state ── */
    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            if (isDesktop()) {
                sidebar.classList.remove('mobile-open');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            } else {
                sidebar.classList.remove('collapsed');
                if (mainWrapper) mainWrapper.classList.remove('expanded');
            }
        }, 100);
    });

    /* ── Keep mainWrapper.expanded in sync with sidebar.collapsed ── */
    const observer = new MutationObserver(function () {
        if (mainWrapper) {
            sidebar.classList.contains('collapsed')
                ? mainWrapper.classList.add('expanded')
                : mainWrapper.classList.remove('expanded');
        }
    });
    observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
    if (sidebar.classList.contains('collapsed') && mainWrapper) {
        mainWrapper.classList.add('expanded');
    }

    /* ── Mark active nav link ── */
    const currentPage = window.location.pathname.split('/').pop() || 'index.php';
    document.querySelectorAll('.nav-link').forEach(link => {
        const href = link.getAttribute('href') || '';
        if (href && href.split('/').pop() === currentPage) {
            link.classList.add('active');
        }
    });

    
})();