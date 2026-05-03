<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements — Synctax Society</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="nav_footer.css">
</head>
<body>

    <!-- ===== NAVBAR — DO NOT TOUCH ===== -->
<?php include 'navbar.php'; ?>
    <!-- ===== END NAVBAR ===== -->

    <main>

        <div class="page-header">
            <div class="page-header-glow"></div>
            <div class="page-header-content">
                <h1 class="page-title">Announcements</h1>
                <p class="page-subtitle">Stay up to date with the latest news, events, and updates from Synctax Society.</p>
            </div>
        </div>

        <section class="announcements-section">

            <!-- Filter Tabs -->
            <div class="filter-tabs" id="filterTabs">
                <button class="filter-tab active" data-filter="all">All</button>
                <button class="filter-tab" data-filter="new">New</button>
                <button class="filter-tab" data-filter="event">Events</button>
                <button class="filter-tab" data-filter="update">Updates</button>
                <button class="filter-tab" data-filter="important">Important</button>
            </div>

            <!-- Loading state -->
            <div id="loadingState" style="text-align:center;padding:40px;color:#888;">
                <i class="fas fa-spinner fa-spin" style="font-size:1.5rem;"></i>
                <p style="margin-top:10px;">Loading announcements…</p>
            </div>

            <!-- Announcement List -->
            <div class="announcement-list" id="announcementList" style="display:none;"></div>

            <!-- No results -->
            <div id="noResults" class="empty-state" style="display:none;">
                <div class="empty-icon">📭</div>
                <p>No announcements in this category.</p>
            </div>

        </section>

    </main>

    <!-- ===== FOOTER — DO NOT TOUCH ===== -->
 <?php include 'footer.php'; ?>
    <!-- ===== END FOOTER ===== -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="nav_footer.js"></script>

    <script>
    // ── Point this to your admin panel API ──
    // Change the path if your admin folder is different
    const API = 'api/announcements_api.php';

    let allAnnouncements = [];
    let currentFilter    = 'all';

    /* ── LOAD FROM DB ── */
    async function loadAnnouncements() {
        try {
            const res  = await fetch(API);
            const json = await res.json();

            if (json.success) {
                // Public page only shows: audience = 'public' OR 'both'
                allAnnouncements = json.data.filter(a =>
                    a.audience === 'public' || a.audience === 'both'
                );
                renderList();
            } else {
                showError();
            }
        } catch (e) {
            console.error(e);
            showError();
        } finally {
            document.getElementById('loadingState').style.display = 'none';
            document.getElementById('announcementList').style.display = '';
        }
    }

    /* ── RENDER ── */
    function renderList() {
        const list = document.getElementById('announcementList');
        const none = document.getElementById('noResults');

        const filtered = allAnnouncements.filter(a =>
            currentFilter === 'all' || a.type === currentFilter
        );

        // Pinned first, then newest
        filtered.sort((a, b) => b.is_pinned - a.is_pinned || b.ts - a.ts);

        if (!filtered.length) {
            list.innerHTML = '';
            none.style.display = '';
            return;
        }
        none.style.display = 'none';

        list.innerHTML = filtered.map(a => `
            <div class="announcement-item" data-type="${a.type}" data-id="${a.id}">
                <div class="announcement-header">
                    <div class="announcement-avatar">
                        <i class="fas ${a.icon || 'fa-bullhorn'}"></i>
                    </div>
                    <div class="announcement-main">
                        <div class="announcement-title-row">
                            <span class="announcement-title">
                                ${a.is_pinned == 1 ? '<i class="fas fa-thumbtack" style="color:#a78bfa;font-size:0.75rem;margin-right:4px;"></i>' : ''}
                                ${a.title}
                            </span>
                            <span class="badge-pill badge-${a.type}">${a.type.toUpperCase()}</span>
                            ${a.is_pinned == 1 ? '<span class="badge-pill badge-pinned">PINNED</span>' : ''}
                        </div>
                        <div class="announcement-preview">${a.preview}</div>
                        <div class="announcement-time">${a.date}</div>
                    </div>
                    <button class="announcement-toggle" aria-label="Expand">▾</button>
                </div>
                <div class="announcement-body">${a.content}</div>
            </div>
        `).join('');

        // Re-attach accordion listeners
        attachAccordion();
    }

    /* ── ACCORDION ── */
    function attachAccordion() {
        document.querySelectorAll('.announcement-item').forEach(item => {
            const header = item.querySelector('.announcement-header');
            const body   = item.querySelector('.announcement-body');
            const toggle = item.querySelector('.announcement-toggle');

            header.addEventListener('click', () => {
                const isOpen = body.classList.contains('open');
                document.querySelectorAll('.announcement-body').forEach(b => b.classList.remove('open'));
                document.querySelectorAll('.announcement-toggle').forEach(t => t.textContent = '▾');
                if (!isOpen) { body.classList.add('open'); toggle.textContent = '▴'; }
            });
        });
    }

    /* ── FILTER TABS ── */
    document.querySelectorAll('.filter-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            currentFilter = tab.dataset.filter;
            renderList();
        });
    });

    function showError() {
        document.getElementById('announcementList').innerHTML =
            '<p style="text-align:center;color:#f87171;padding:40px;">Failed to load announcements. Please try again later.</p>';
    }

    /* ── INIT ── */
    loadAnnouncements();
    </script>

</body>
</html>