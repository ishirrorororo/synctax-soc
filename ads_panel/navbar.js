document.addEventListener('DOMContentLoaded', function () {

    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var mainWrap = document.getElementById('mainWrapper');

    // ── Helpers ─────────────────────────────────────────────────
    function getBreakpoint() {
        var w = window.innerWidth;
        if (w >= 993) return 'desktop';
        if (w >= 641) return 'tablet';
        return 'mobile';
    }

    // Open the sidebar as a full drawer (tablet / mobile)
    function openDrawer() {
        sidebar.classList.add('mobile-open');
        if (overlay) {
            overlay.classList.add('active');
            overlay.style.display = 'block';
        }
        document.body.style.overflow = 'hidden';
    }

    // Close the drawer
    function closeDrawer() {
        sidebar.classList.remove('mobile-open');
        if (overlay) {
            overlay.classList.remove('active');
            overlay.style.display = 'none';
        }
        document.body.style.overflow = '';
    }

    // ── Desktop chevron collapse / expand ───────────────────────
    var chevBtn = document.getElementById('menuToggle');

    if (chevBtn) {
        chevBtn.addEventListener('click', function (e) {

            e.preventDefault();
            e.stopPropagation();

            var bp = getBreakpoint();

            if (bp === 'desktop') {
                // Desktop → collapse to icon rail
                sidebar.classList.toggle('collapsed');

            } else {
                // Tablet & Mobile → open drawer
                if (sidebar.classList.contains('mobile-open')) {
                    closeDrawer();
                } else {
                    openDrawer();
                }
            }

        });
    }

    // ── Tablet: hamburger inside the icon rail ───────────────────
    var sidebarHam = document.getElementById('sidebarHamburger');
    if (sidebarHam) {
        sidebarHam.addEventListener('click', function (e) {
            e.stopPropagation();
            openDrawer();
        });
    }

    // ── Mobile ≤640px: hamburger in the top header ───────────────
    var mobileHam = document.getElementById('mobileMenuToggle');
    if (mobileHam) {
        mobileHam.addEventListener('click', function (e) {
            e.stopPropagation();
            openDrawer();
        });
    }

    // ── X close button inside sidebar ───────────────────────────
    var closeBtn = document.getElementById('sidebarClose');
    if (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            closeDrawer();
        });
    }

    // ── Overlay backdrop click ───────────────────────────────────
    if (overlay) {
        overlay.addEventListener('click', function (e) {
            e.stopPropagation();
            closeDrawer();
        });
    }

    // ── ESC key ──────────────────────────────────────────────────
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeDrawer();
        }
    });

    // ── On resize: reset drawer state to avoid stale classes ─────
    window.addEventListener('resize', function () {
        var bp = getBreakpoint();
        if (bp === 'desktop') {
            closeDrawer();
            sidebar.classList.remove('mobile-open');
        }
    });

    // ── Logout Modal ─────────────────────────────────────────────
    (function () {
        var style = document.createElement('style');
        style.textContent =
            '@keyframes _lFadeIn{from{opacity:0;transform:scale(.95)}to{opacity:1;transform:scale(1)}}' +
            '#_logoutOverlay{display:none;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.6);' +
            'backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);' +
            'align-items:center;justify-content:center;padding:16px;box-sizing:border-box}' +
            '#_logoutBox{background:#1a1427;border:1px solid rgba(168,85,247,.2);border-radius:16px;' +
            'padding:36px 32px;max-width:380px;width:100%;text-align:center;' +
            'box-shadow:0 20px 60px rgba(0,0,0,.5);animation:_lFadeIn .2s ease;box-sizing:border-box}' +
            '#_logoutBox h3{margin:0 0 8px;color:#f0eaf8;font-family:Inter,sans-serif;font-size:1.25rem;font-weight:700}' +
            '#_logoutBox p{margin:0 0 28px;color:#a09bb5;font-family:Inter,sans-serif;font-size:.9rem}' +
            '#_logoutBtns{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}' +
            '#_logoutCancelBtn,#_logoutConfirmBtn{flex:1;min-width:100px;padding:10px 20px;border-radius:50px;' +
            'font-family:Inter,sans-serif;font-size:.9rem;cursor:pointer;transition:opacity .2s}' +
            '#_logoutCancelBtn{border:1px solid rgba(168,85,247,.3);background:transparent;color:#a09bb5}' +
            '#_logoutConfirmBtn{border:none;background:linear-gradient(135deg,#7c3aed,#a855f7);color:#fff;font-weight:600}' +
            '#_logoutCancelBtn:hover{background:rgba(168,85,247,.1);color:#c4b5fd}' +
            '#_logoutConfirmBtn:hover{opacity:.85}' +
            '@media(max-width:400px){#_logoutBox{padding:28px 18px}}';
        document.head.appendChild(style);

        var modalEl = document.createElement('div');
        modalEl.id = '_logoutOverlay';
        modalEl.innerHTML =
            '<div id="_logoutBox">' +
            '<div style="width:56px;height:56px;border-radius:12px;background:rgba(239,68,68,.2);' +
            'display:flex;align-items:center;justify-content:center;margin:0 auto 20px;' +
            'font-size:1.4rem;color:#f87171"><i class="fas fa-sign-out-alt"></i></div>' +
            '<h3>Logout</h3>' +
            '<p>Are you sure you want to logout?</p>' +
            '<div id="_logoutBtns">' +
            '<button id="_logoutCancelBtn" type="button">Cancel</button>' +
            '<button id="_logoutConfirmBtn" type="button">Yes, Logout</button>' +
            '</div></div>';
        document.body.appendChild(modalEl);

        function openLogoutModal()  { modalEl.style.display = 'flex'; }
        function closeLogoutModal() { modalEl.style.display = 'none'; }

        window._openLogoutModal  = openLogoutModal;
        window._closeLogoutModal = closeLogoutModal;

        document.getElementById('_logoutConfirmBtn').addEventListener('click', function (e) {
            e.stopPropagation();
            if (typeof window._doLogout === 'function') {
                window._doLogout();
            } else {
                window.location.href = 'logout.php';
            }
        });

        document.getElementById('_logoutCancelBtn').addEventListener('click', function (e) {
            e.stopPropagation();
            closeLogoutModal();
        });

        modalEl.addEventListener('click', function (e) {
            if (e.target === modalEl) closeLogoutModal();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modalEl.style.display === 'flex') {
                e.stopImmediatePropagation();
                closeLogoutModal();
            }
        });

        /* Capture phase — intercepts logoutBtn click before ANY inline listener */
        document.addEventListener('click', function (e) {
            var btn = e.target.closest && e.target.closest('#logoutBtn, .btn-logout');
            if (btn) {
                e.stopImmediatePropagation();
                e.preventDefault();
                openLogoutModal();
            }
        }, true);
    }());

    // ── Charts ───────────────────────────────────────────────────
    var actCtx = document.getElementById('memberActivityChart');
    if (actCtx) {
        new Chart(actCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
                datasets: [{
                    label: 'Active Members',
                    data: [820, 932, 901, 1034, 1090, 1150, 1248],
                    backgroundColor: 'rgba(168,85,247,0.25)',
                    borderColor: '#a855f7',
                    borderWidth: 2,
                    borderRadius: 6,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { labels: { color: '#a09bb5', font: { family: 'Inter', size: 12 } } }
                },
                scales: {
                    x: { ticks: { color: '#6b6480' }, grid: { color: 'rgba(255,255,255,0.05)' } },
                    y: { ticks: { color: '#6b6480' }, grid: { color: 'rgba(255,255,255,0.05)' } }
                }
            }
        });
    }

    var distCtx = document.getElementById('memberDistributionChart');
    if (distCtx) {
        new Chart(distCtx, {
            type: 'doughnut',
            data: {
                labels: ['Platinum', 'Gold', 'Silver', 'Bronze'],
                datasets: [{
                    data: [120, 300, 450, 378],
                    backgroundColor: [
                        'rgba(168,85,247,0.8)',
                        'rgba(251,191,36,0.8)',
                        'rgba(148,163,184,0.8)',
                        'rgba(205,124,47,0.8)'
                    ],
                    borderColor: '#0e0a1a',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#a09bb5', font: { family: 'Inter', size: 11 }, padding: 14 }
                    }
                }
            }
        });
    }

});