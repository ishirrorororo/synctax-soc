<?php require_once __DIR__ . '/member_guard.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Synctax Society</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
<?php
$csrf  = htmlspecialchars($_SESSION['csrf_token']  ?? '', ENT_QUOTES, 'UTF-8');
$role  = htmlspecialchars($_SESSION['member_role'] ?? '', ENT_QUOTES, 'UTF-8');
$name  = htmlspecialchars($_SESSION['member_name'] ?? '', ENT_QUOTES, 'UTF-8');

// Generate initials from the RAW session value (before escaping)
$initials = implode('', array_map(
    fn($w) => strtoupper($w[0]),
    array_filter(explode(' ', trim($_SESSION['member_name'] ?? '')))
));
$initials = htmlspecialchars($initials ?: 'ME', ENT_QUOTES, 'UTF-8');

// Fetch real points from DB (same pattern as index.php)
require_once __DIR__ . '/../api/db.php';
$member_points_display = '0 pts';
if (!empty($_SESSION['member_id'])) {
    $stmt = $pdo->prepare('SELECT COALESCE(mp.total_points, m.points, 0) AS pts
                           FROM members m
                           LEFT JOIN member_points mp ON mp.member_id = m.id
                           WHERE m.id = ? LIMIT 1');
    $stmt->execute([$_SESSION['member_id']]);
    $pts = $stmt->fetchColumn();
    $member_points_display = number_format((int)($pts ?? 0)) . ' pts';
}
?>
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $role ?>">
    <meta name="member-name" content="<?= $name ?>">
</head>
<body>

<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="wrapper">

    <!-- ══ SIDEBAR ══ -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="logo-brand">
                <div class="logo-wordmark">
                    <span class="logo-text">Synctax Society</span>
                    <span class="logo-sub">Member Panel</span>
                </div>
            </a>
            <button class="btn-menu-toggle" id="menuToggle" aria-label="Toggle sidebar">
                <i class="fas fa-chevron-left toggle-arrow"></i>
            </button>
            <button class="btn-sidebar-close" id="sidebarClose" aria-label="Close sidebar">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="user-badge">
            <?php include __DIR__ . '/sidebar_avatar.php'; ?>
            <div class="user-info">
                <div class="user-name"><?= $name ?></div>
                <div class="user-pts"><?= $member_points_display ?></div>
            </div>
        </div>

        <ul class="nav-menu" id="navMenu">
            <li class="nav-item"><a class="nav-link" href="index.php" data-label="Dashboard"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="leaderboard.php" data-label="Leaderboard"><i class="fas fa-ranking-star"></i><span class="nav-text">Leaderboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="events.php" data-label="Events"><i class="fas fa-calendar-alt"></i><span class="nav-text">Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="vote.php" data-label="Voting"><i class="fas fa-vote-yea"></i><span class="nav-text">Voting</span></a></li>
            <li class="nav-item"><a class="nav-link active" href="announcements.php" data-label="Announcements"><i class="fas fa-bell"></i><span class="nav-text">Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link" href="badges.php" data-label="Badges"><i class="fas fa-shield-halved"></i><span class="nav-text">Badges</span></a></li>
            <li class="nav-item"><a class="nav-link" href="profile.php" data-label="Profile"><i class="fas fa-user-circle"></i><span class="nav-text">Profile</span></a></li>
        </ul>

        <button class="btn-logout" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text logout-text">Logout</span>
        </button>
    </nav>

    <!-- ══ MAIN ══ -->
    <div class="main-wrapper" id="mainWrapper">

        <header class="top-header">
            <button class="btn-menu-toggle-mobile" id="mobileMenuToggle" aria-label="Open menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="header-left-group">
                <div class="header-tagline-block">
                    <div class="logo-img-wrap">
                        <img src="assets2/image/logo1.png" alt="Logo">
                    </div>
                    <span class="header-tagline-label">Synctax Society</span>
                    <span class="header-tagline">Where Logic Synchronizes with Innovation</span>
                </div>
            </div>
            <div class="header-user">
                <?php include __DIR__ . '/sidebar_avatar.php'; ?>
                <span class="header-username"><?= $name ?></span>
            </div>
        </header>

        <main class="main-content">

            <div class="page-header">
                <h1>Announcements</h1>
                <p>Stay up to date with the latest news, updates, and events from Synctax Society.</p>
            </div>

            <!-- STATS ROW -->
            <div class="ann-stats">
                <div class="ann-stat-box">
                    <div class="ann-stat-icon"><i class="fas fa-bullhorn"></i></div>
                    <div class="ann-stat-info">
                        <div class="num" id="statTotal">—</div>
                        <div class="lbl">Total Posts</div>
                    </div>
                </div>
                <div class="ann-stat-box">
                    <div class="ann-stat-icon"><i class="fas fa-thumbtack"></i></div>
                    <div class="ann-stat-info">
                        <div class="num" id="statPinned">—</div>
                        <div class="lbl">Pinned</div>
                    </div>
                </div>
                <div class="ann-stat-box">
                    <div class="ann-stat-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="ann-stat-info">
                        <div class="num" id="statMonth">—</div>
                        <div class="lbl">This Month</div>
                    </div>
                </div>
            </div>

            <!-- FILTER + SEARCH -->
            <div class="top-bar">
                <div class="filter-tabs">
                    <button class="filter-tab active" data-filter="all">All</button>
                    <button class="filter-tab" data-filter="new">New</button>
                    <button class="filter-tab" data-filter="event">Events</button>
                    <button class="filter-tab" data-filter="update">Updates</button>
                    <button class="filter-tab" data-filter="important">Important</button>
                    <button class="filter-tab" data-filter="academic">Academic</button>
                    <button class="filter-tab" data-filter="pin">Pinned</button>
                </div>
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input class="search-input" id="annSearch" type="text" placeholder="Search announcements…">
                </div>
            </div>

            <!-- Loading -->
            <div id="loadingState" style="text-align:center;padding:40px;color:#888;">
                <i class="fas fa-spinner fa-spin" style="font-size:1.5rem;"></i>
                <p style="margin-top:10px;">Loading announcements…</p>
            </div>

            <!-- PINNED SECTION -->
            <div id="pinnedSection" style="display:none;">
                <div class="section-label"><i class="fas fa-thumbtack"></i> Pinned</div>
                <div class="announcement-list" id="pinnedList"></div>
            </div>

            <!-- ALL ANNOUNCEMENTS -->
            <div id="recentSection" style="display:none;">
                <div class="section-label" style="margin-top:20px;"><i class="fas fa-list"></i> Recent</div>
                <div class="announcement-list" id="annList"></div>
            </div>

            <!-- EMPTY STATE -->
            <div class="empty-state" id="emptyState" style="display:none;">
                <div class="empty-icon"><i class="fas fa-bell-slash"></i></div>
                <h6>No Announcements Found</h6>
                <p>Try a different filter or search term.</p>
            </div>

        </main>
    </div>
</div>

<!-- ══ DETAIL MODAL ══ -->
<div class="modal-overlay" id="annModal" onclick="closeModal(event)">
    <div class="modal-box" id="annModalBox">
        <div class="modal-head">
            <div class="modal-head-top">
                <div class="modal-icon-col">
                    <div class="modal-type-icon" id="modalIcon"><i class="fas fa-bullhorn"></i></div>
                </div>
                <div class="modal-title-block">
                    <div class="modal-badges" id="modalBadges"></div>
                    <div class="modal-title" id="modalTitle">Announcement</div>
                </div>
                <button class="btn-close-modal" onclick="closeModalDirect()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-meta">
                <span class="modal-meta-item"><i class="fas fa-clock"></i> <span id="modalDate">—</span></span>
            </div>
        </div>
        <div class="modal-body">
            <div class="modal-body-label"><i class="fas fa-align-left"></i> Full Announcement</div>
            <div class="modal-body-full" id="modalBodyFull"></div>
        </div>
    </div>
</div>

<!-- Logout Confirmation Modal -->
<div id="logoutModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.6);backdrop-filter:blur(4px);align-items:center;justify-content:center;">
    <div style="background:#1a1525;border:1px solid rgba(168,85,247,0.3);border-radius:16px;padding:28px 32px;max-width:380px;width:90%;text-align:center;box-shadow:0 0 40px rgba(168,85,247,0.15);">
        <div style="width:52px;height:52px;border-radius:14px;background:rgba(239,68,68,0.15);color:#f87171;display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 16px;">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h5 style="color:#f1f0f5;font-weight:700;margin-bottom:8px;">Logout</h5>
        <p style="color:#a09bb5;font-size:0.85rem;margin-bottom:24px;">Are you sure you want to logout?</p>
        <div style="display:flex;gap:10px;justify-content:center;">
            <button id="logoutCancel" style="padding:9px 24px;border-radius:999px;border:1px solid rgba(255,255,255,0.1);background:rgba(255,255,255,0.05);color:#a09bb5;font-size:0.82rem;font-weight:600;cursor:pointer;">Cancel</button>
            <button id="logoutConfirm" style="padding:9px 24px;border-radius:999px;border:none;background:linear-gradient(135deg,#a855f7,#7c3aed);color:#fff;font-size:0.82rem;font-weight:600;cursor:pointer;">Yes, Logout</button>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="script.js"></script>

<script>
const API = '../api/announcements_api.php';

let allAnnouncements = [];
let currentFilter    = 'all';
let currentSearch    = '';

const typeConfig = {
    new:       { icon: 'fa-star',                 label: 'New' },
    event:     { icon: 'fa-calendar-alt',         label: 'Event' },
    update:    { icon: 'fa-rotate',               label: 'Update' },
    important: { icon: 'fa-triangle-exclamation', label: 'Important' },
    academic:  { icon: 'fa-graduation-cap',       label: 'Academic' },
};

/* ── LOAD FROM DB ── */
async function loadAnnouncements() {
    try {
        const res  = await fetch(API);
        const json = await res.json();

        if (json.success) {
            // Members see: audience = 'private' OR 'both'
            allAnnouncements = json.data.filter(a =>
                a.audience === 'private' || a.audience === 'both'
            );
            updateStats();
            renderList();
        } else {
            showError();
        }
    } catch (e) {
        console.error(e);
        showError();
    } finally {
        document.getElementById('loadingState').style.display = 'none';
    }
}

/* ── STATS ── */
function updateStats() {
    const now   = new Date();
    const month = now.getMonth();
    const year  = now.getFullYear();

    document.getElementById('statTotal').textContent  = allAnnouncements.length;
    document.getElementById('statPinned').textContent = allAnnouncements.filter(a => a.is_pinned == 1).length;
    document.getElementById('statMonth').textContent  = allAnnouncements.filter(a => {
        const d = new Date(parseInt(a.ts));
        return d.getMonth() === month && d.getFullYear() === year;
    }).length;
}

/* ── RENDER ── */
function renderList() {
    const q = currentSearch.toLowerCase();

    let filtered = allAnnouncements.filter(a => {
        const matchFilter = currentFilter === 'all'  ? true
                          : currentFilter === 'pin'  ? a.is_pinned == 1
                          : a.type === currentFilter;
        const matchSearch = !q || a.title.toLowerCase().includes(q) || a.preview.toLowerCase().includes(q);
        return matchFilter && matchSearch;
    });

    filtered.sort((a, b) => b.is_pinned - a.is_pinned || b.ts - a.ts);

    const pinned  = filtered.filter(a => a.is_pinned == 1);
    const regular = filtered.filter(a => a.is_pinned != 1);

    const pinnedSection = document.getElementById('pinnedSection');
    const recentSection = document.getElementById('recentSection');
    const emptyState    = document.getElementById('emptyState');

    if (!filtered.length) {
        pinnedSection.style.display = 'none';
        recentSection.style.display = 'none';
        emptyState.style.display    = '';
        return;
    }
    emptyState.style.display = 'none';

    // Pinned section
    if (pinned.length && currentFilter !== 'pin') {
        pinnedSection.style.display = '';
        document.getElementById('pinnedList').innerHTML = pinned.map(a => buildCard(a, true)).join('');
    } else {
        pinnedSection.style.display = 'none';
    }

    // Recent section
    const recentItems = currentFilter === 'pin' ? pinned : regular;
    if (recentItems.length) {
        recentSection.style.display = '';
        document.getElementById('annList').innerHTML = recentItems.map(a => buildCard(a, false)).join('');
    } else {
        recentSection.style.display = 'none';
    }

    attachCardListeners();
}

/* ── BUILD CARD HTML ── */
function buildCard(a, isPinnedSection) {
    const cfg = typeConfig[a.type] || { icon: 'fa-bullhorn', label: a.type };
    return `
        <div class="announcement-item${a.is_pinned == 1 ? ' pinned' : ''}"
             data-type="${a.type}" data-id="${a.id}">
            <div class="announcement-header">
                <div class="announcement-avatar"><i class="fas ${a.icon || cfg.icon}"></i></div>
                <div class="announcement-main">
                    <div class="announcement-title-row">
                        <div class="announcement-title">
                            ${a.is_pinned == 1 ? '<i class="fas fa-thumbtack pin-icon"></i>' : ''}
                            ${a.title}
                        </div>
                        <div class="badge-wrap">
                            <span class="badge-pill badge-${a.type}">${cfg.label}</span>
                            ${a.is_pinned == 1 ? '<span class="badge-pill badge-pinned">Pinned</span>' : ''}
                        </div>
                    </div>
                    <div class="announcement-preview">${a.preview}</div>
                    <div class="announcement-meta">
                        <span class="announcement-time"><i class="fas fa-clock"></i> ${a.date}</span>
                        <span class="read-more-hint">Read more <i class="fas fa-arrow-right"></i></span>
                    </div>
                </div>
            </div>
        </div>
    `;
}

/* ── ATTACH CLICK → OPEN MODAL ── */
function attachCardListeners() {
    document.querySelectorAll('.announcement-item').forEach(item => {
        item.addEventListener('click', () => {
            const id = parseInt(item.dataset.id);
            const a  = allAnnouncements.find(x => x.id == id);
            if (a) openModal(a);
        });
    });
}

/* ── MODAL ── */
function openModal(a) {
    const cfg  = typeConfig[a.type] || { icon: 'fa-bullhorn', label: a.type };
    const icon = document.getElementById('modalIcon');
    icon.className = `modal-type-icon type-${a.type}`;
    icon.innerHTML = `<i class="fas ${a.icon || cfg.icon}"></i>`;

    document.getElementById('modalTitle').textContent    = a.title;
    document.getElementById('modalDate').textContent     = a.date;
    document.getElementById('modalBodyFull').textContent = a.content;

    const badges = document.getElementById('modalBadges');
    badges.innerHTML = `<span class="badge-pill badge-${a.type}">${cfg.label}</span>`;
    if (a.is_pinned == 1) badges.innerHTML += `<span class="badge-pill badge-pinned">Pinned</span>`;

    document.getElementById('annModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeModal(e) {
    if (e.target === document.getElementById('annModal')) closeModalDirect();
}
function closeModalDirect() {
    document.getElementById('annModal').classList.remove('open');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModalDirect(); });

/* ── FILTER TABS ── */
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        currentFilter = tab.dataset.filter;
        renderList();
    });
});

/* ── SEARCH ── */
document.getElementById('annSearch').addEventListener('input', function () {
    currentSearch = this.value;
    renderList();
});

function showError() {
    document.getElementById('recentSection').style.display = '';
    document.getElementById('annList').innerHTML =
        '<p style="text-align:center;color:#f87171;padding:40px;">Failed to load announcements.</p>';
}

/* ── INIT ── */
loadAnnouncements();

// ── Logout modal ──
const logoutModal = document.getElementById('logoutModal');

document.getElementById('logoutBtn').addEventListener('click', function () {
    logoutModal.style.display = 'flex';
});
document.getElementById('logoutCancel').addEventListener('click', function () {
    logoutModal.style.display = 'none';
});
document.getElementById('logoutConfirm').addEventListener('click', function () {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (!csrfMeta) return;
    fetch('logout.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'csrf_token=' + encodeURIComponent(csrfMeta.content)
    })
    .then(()  => { window.location.href = '../log_in.php'; })
    .catch(() => { window.location.href = '../log_in.php'; });
});
logoutModal.addEventListener('click', function (e) {
    if (e.target === logoutModal) logoutModal.style.display = 'none';
});
</script>

</body>
</html>