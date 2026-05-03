<!DOCTYPE html>
<?php
require_once __DIR__ . '/auth_guard.php';
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Points — Synctax Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <?php
    $csrf   = htmlspecialchars($_SESSION['csrf_token']    ?? '', ENT_QUOTES, 'UTF-8');
    $role   = htmlspecialchars($_SESSION['member_role']   ?? '', ENT_QUOTES, 'UTF-8');
    $name   = htmlspecialchars($_SESSION['member_name']   ?? '', ENT_QUOTES, 'UTF-8');
    $avatar = htmlspecialchars($_SESSION['member_avatar'] ?? '', ENT_QUOTES, 'UTF-8');
    ?>
    <meta name="csrf-token"   content="<?= $csrf ?>">
    <meta name="member-role"  content="<?= $role ?>">
    <meta name="member-name"  content="<?= $name ?>">
    <meta name="member-avatar" content="<?= $avatar ?>">

<style>
/* ═══════════════════════════════════════════════════════════
   ASSIGN POINTS — MOBILE-RESPONSIVE STYLES
   Targets: layout collapse, sidebar overlap, modal UX,
            member list readability, panel stacking
   ═══════════════════════════════════════════════════════════ */

/* ── Two-column layout ─────────────────────────────────── */
.ap-layout {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 20px;
    align-items: start;
}

/* ── Page header flex ──────────────────────────────────── */
.page-header > div {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    flex-wrap: wrap;
    gap: 12px;
}

/* ── Assign panel form rows ────────────────────────────── */
.ap-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}
.ap-form-row .ap-field.full {
    grid-column: 1 / -1;
}

/* ── Quick-pts chips wrapping ──────────────────────────── */
.pts-quick,
.bulk-pts-quick {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}

/* ── History panel scrollable ──────────────────────────── */
.history-list {
    max-height: 520px;
    overflow-y: auto;
}

/* ── Bulk modal base ───────────────────────────────────── */
.bulk-modal-box {
    display: flex;
    flex-direction: column;
    max-height: 90vh;
}
.bulk-modal-body {
    overflow-y: auto;
    flex: 1;
}
.bulk-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}
.bulk-fields .bulk-field.full {
    grid-column: 1 / -1;
}

/* ════════════════════════════════════════════════════════
   BREAKPOINT  ≤ 1024px  — collapse to single column
   ════════════════════════════════════════════════════════ */
@media (max-width: 1024px) {
    .ap-layout {
        grid-template-columns: 1fr;
    }

    /* Move history below member list */
    .ap-right {
        order: 2;
    }
    .ap-left {
        order: 1;
    }

    .history-list {
        max-height: 320px;
    }
}

/* ════════════════════════════════════════════════════════
   BREAKPOINT  ≤ 768px  — tablet / large phone
   ════════════════════════════════════════════════════════ */
@media (max-width: 768px) {

    /* ── Page header stacks vertically ── */
    .page-header > div {
        flex-direction: column;
        align-items: flex-start;
    }

    .page-header h1 {
        font-size: 1.3rem !important;
    }

    /* Bulk Assign button — keep natural/auto width */
    .btn-add-ann#openBulkModal {
        width: auto;
        align-self: flex-start;
    }

    /* ── Assign panel form: single column ── */
    .ap-form-row {
        grid-template-columns: 1fr;
    }

    /* ── Bulk modal: full screen sheet ── */
    .bulk-modal-overlay {
        align-items: flex-end;
        padding: 0;
    }
    .bulk-modal-box {
        width: 100%;
        max-width: 100%;
        border-radius: 20px 20px 0 0;
        max-height: 92vh;
    }

    /* ── Bulk fields: single column ── */
    .bulk-fields {
        grid-template-columns: 1fr;
    }

    /* ── Member item: tighten layout ── */
    .member-item {
        padding: 12px 14px;
        gap: 10px;
    }
    .m-name {
        font-size: 0.88rem;
    }
    .m-meta {
        font-size: 0.7rem;
        /* truncate long emails */
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 180px;
    }
    .m-points {
        font-size: 0.82rem;
        white-space: nowrap;
    }

    /* ── History item ── */
    .history-item {
        padding: 10px 14px;
        gap: 10px;
    }
    .h-name {
        font-size: 0.84rem;
    }
    .h-reason {
        font-size: 0.7rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 160px;
    }

    /* ── Bulk modal footer: stack buttons ── */
    .bulk-modal-foot {
        flex-direction: column;
        gap: 10px;
        align-items: stretch;
    }
    .bulk-modal-foot > div:last-child {
        display: flex;
        gap: 8px;
    }
    .btn-bulk-cancel,
    .btn-bulk-submit {
        flex: 1;
        justify-content: center;
    }

    /* ── Quick-pts chips: smaller on mobile ── */
    .pts-chip {
        padding: 4px 10px;
        font-size: 0.72rem;
    }

    /* ── Assign panel actions ── */
    .ap-actions {
        flex-direction: column;
        gap: 8px;
    }
    .btn-ap-cancel,
    .btn-ap-submit {
        width: 100%;
        justify-content: center;
    }

    /* ── Search bar full width ── */
    .ap-search-wrap {
        width: 100%;
    }
    .ap-search-input {
        width: 100%;
    }
}

/* ════════════════════════════════════════════════════════
   BREAKPOINT  ≤ 480px  — small phone
   ════════════════════════════════════════════════════════ */
@media (max-width: 480px) {

    .page-header {
        padding: 16px;
    }
    .page-header h1 {
        font-size: 1.15rem !important;
    }
    .page-header p {
        font-size: 0.78rem;
    }

    /* ── Member list header ── */
    .member-list-header {
        padding: 12px 14px;
        flex-wrap: wrap;
        gap: 6px;
    }
    .member-list-header h6 {
        font-size: 0.78rem;
    }

    /* ── Member avatar: slightly smaller ── */
    .m-avatar {
        width: 38px;
        height: 38px;
        font-size: 0.78rem;
        flex-shrink: 0;
    }

    /* ── Right side of member row: compact ── */
    .m-right {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .m-chevron {
        font-size: 0.7rem;
    }

    /* ── Assign panel inside ── */
    .assign-panel {
        padding: 14px;
    }
    .assign-panel-title {
        font-size: 0.82rem;
        margin-bottom: 12px;
    }
    .ap-field label {
        font-size: 0.72rem;
    }
    .ap-field input,
    .ap-field select,
    .ap-field textarea {
        font-size: 0.84rem;
        padding: 9px 12px;
    }

    /* ── History panel ── */
    .history-panel {
        border-radius: 14px;
    }
    .history-header {
        padding: 12px 14px;
    }
    .history-header h6 {
        font-size: 0.78rem;
    }
    .h-avatar {
        width: 34px;
        height: 34px;
        font-size: 0.7rem;
        flex-shrink: 0;
    }
    .h-pts {
        font-size: 0.88rem;
        white-space: nowrap;
    }
    .h-time {
        font-size: 0.65rem;
    }

    /* ── Bulk modal head ── */
    .bulk-modal-head {
        padding: 16px 18px 12px;
    }
    .bulk-modal-head h5 {
        font-size: 0.95rem;
    }

    /* ── Bulk member item ── */
    .bulk-member-item {
        padding: 10px 14px;
        gap: 10px;
    }
    .bulk-m-avatar {
        width: 34px;
        height: 34px;
        font-size: 0.72rem;
        flex-shrink: 0;
    }
    .bulk-m-name {
        font-size: 0.82rem;
    }
    .bulk-m-role {
        font-size: 0.66rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 140px;
    }
    .bulk-m-pts {
        font-size: 0.78rem;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* ── Selected tags wrap ── */
    .selected-tags {
        gap: 6px;
    }
    .sel-tag {
        font-size: 0.72rem;
        padding: 3px 8px 3px 10px;
    }

    /* ── Bulk footer summary ── */
    .bulk-sel-summary {
        font-size: 0.78rem;
        text-align: center;
    }

    /* ── Toast messages ── */
    .toast-wrap {
        bottom: 16px;
        right: 12px;
        left: 12px;
        align-items: stretch;
    }
    .toast-msg {
        width: 100%;
        font-size: 0.82rem;
    }
}

/* ════════════════════════════════════════════════════════
   SAFE OVERFLOW PREVENTION (all sizes)
   Prevents horizontal scroll on any viewport
   ════════════════════════════════════════════════════════ */
.main-content {
    min-width: 0;
    overflow-x: hidden;
}
.ap-layout {
    min-width: 0;
}
.ap-left,
.ap-right {
    min-width: 0;
}
.member-list-panel,
.history-panel {
    overflow: hidden;
}
.assign-panel {
    overflow: hidden;
}
</style>
</head>
<body>
<div class="wrapper">

    <!-- ===== SIDEBAR ===== -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="logo-brand">
                <div class="logo-wordmark">
                    <span class="logo-text">Synctax Society</span>
                    <span class="logo-sub">Admin Panel</span>
                </div>
            </a>
            <button class="btn-menu-toggle" id="menuToggle" aria-label="Toggle sidebar">
                <i class="fas fa-chevron-left toggle-arrow"></i>
            </button>
            <button class="btn-sidebar-hamburger" id="sidebarHamburger" aria-label="Expand sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <button class="btn-sidebar-close" id="sidebarClose" aria-label="Close sidebar">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="user-badge">
            <div class="s-avatar" id="sidebarAvatar">
                <img class="av-photo" id="sidebarAvatarImg" src="" alt="Profile picture"
                     onerror="this.style.display='none';document.getElementById('sidebarAvatarIni').style.display='flex';">
                <span class="av-ini" id="sidebarAvatarIni"></span>
            </div>
            <div class="user-info">
                <div class="user-name"></div>
                <div class="user-pts"></div>
            </div>
        </div>

        <ul class="nav-menu">
            <li class="nav-item">
                <a class="nav-link" href="index.php" data-label="Dashboard">
                    <i class="fas fa-chart-line"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-members.php" data-label="Members">
                    <i class="fas fa-users"></i>
                    <span class="nav-text">Manage Members</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-events.php" data-label="Events">
                    <i class="fas fa-calendar-alt"></i>
                    <span class="nav-text">Manage Events</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-announcements.php" data-label="Announcements">
                    <i class="fas fa-bullhorn"></i>
                    <span class="nav-text">Manage Announcements</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-voting.php" data-label="Voting">
                    <i class="fas fa-vote-yea"></i>
                    <span class="nav-text">Manage Voting</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="assign-points.php" data-label="Points">
                    <i class="fas fa-star"></i>
                    <span class="nav-text">Assign Points</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="profile.php" data-label="Profile">
                    <i class="fas fa-user-circle"></i>
                    <span class="nav-text">Profile</span>
                </a>
            </li>
            <li class="nav-item admin-only" style="display:none;">
                <a class="nav-link" href="#" id="auditLogLink" data-label="Audit Log">
                    <i class="fas fa-clipboard-list"></i>
                    <span class="nav-text">Audit Log</span>
                </a>
            </li>
        </ul>

        <button class="btn-logout" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text logout-text">Logout</span>
        </button>
    </nav>

    <!-- ===== MAIN WRAPPER ===== -->
    <div class="main-wrapper" id="mainWrapper">

        <header class="top-header">
            <button class="btn-menu-toggle-mobile" id="mobileMenuToggle" aria-label="Open sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div class="header-left-group">
                <div class="header-tagline-block">
                    <div class="logo-img-wrap">
                        <img src="assets/image/logo1.png" alt="Logo" onerror="this.style.display='none'">
                    </div>
                    <span class="header-tagline-label">Synctax Society</span>
                    <span class="header-tagline">Admin Panel</span>
                </div>
            </div>
            <div class="header-user">
                <div class="s-avatar" id="headerAvatar">
                    <img class="av-photo" id="headerAvatarImg" src="" alt="Profile picture"
                         onerror="this.style.display='none';document.getElementById('headerAvatarIni').style.display='flex';">
                    <span class="av-ini" id="headerAvatarIni"></span>
                </div>
                <span class="header-username"></span>
            </div>
        </header>

        <div class="main-content">

            <!-- ===== PAGE HEADER ===== -->
            <div class="page-header">
                <div>
                    <div>
                        <h1 style="margin:0;">
                            <i class="fas fa-star" style="font-size:1.2rem;margin-right:8px;"></i>Member Points
                        </h1>
                        <p style="margin-top:6px;margin-bottom:0;">Select a member to assign points individually, or use bulk assign for multiple members at once.</p>
                    </div>
                    <button class="btn-add-ann" id="openBulkModal">
                        <i class="fas fa-layer-group"></i>
                        Bulk Assign
                        <span class="bulk-count" id="bulkCountBadge" style="display:none;">0</span>
                    </button>
                </div>
            </div>

            <div class="ap-layout">

                <!-- LEFT: Members -->
                <div class="ap-left">
                    <div class="ap-search-wrap">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="ap-search-input" id="memberSearch"
                               placeholder="Search by name, email, course…">
                    </div>
                    <div class="member-list-panel">
                        <div class="member-list-header">
                            <h6><i class="fas fa-users"></i> Members</h6>
                            <span class="member-count-badge" id="memberCountBadge">Loading…</span>
                        </div>
                        <div id="loadingState" style="padding:32px;text-align:center;color:var(--color-text-muted);">
                            <i class="fas fa-spinner fa-spin"></i> Loading members…
                        </div>
                        <div class="member-list" id="memberList"></div>
                        <div class="no-results" id="noResults" style="display:none;">
                            <i class="fas fa-search"></i>
                            <p>No members found</p>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: History -->
                <div class="ap-right">
                    <div class="history-panel">
                        <div class="history-header">
                            <h6><i class="fas fa-clock-rotate-left"></i> Recent Points History</h6>
                        </div>
                        <div class="history-list" id="historyList">
                            <div class="history-empty">
                                <i class="fas fa-history"></i>
                                <p>Loading history…</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /ap-layout -->
        </div><!-- /main-content -->
    </div><!-- /main-wrapper -->
</div><!-- /wrapper -->

<!-- ===== BULK ASSIGN MODAL ===== -->
<div class="bulk-modal-overlay" id="bulkModal">
    <div class="bulk-modal-box">
        <div class="bulk-modal-head">
            <h5><i class="fas fa-layer-group"></i> Bulk Assign Points</h5>
            <button class="btn-modal-x" id="closeBulkModal"><i class="fas fa-times"></i></button>
        </div>
        <div class="bulk-modal-body">
            <div class="bulk-search-wrap">
                <i class="fas fa-search bs-icon"></i>
                <input type="text" class="bulk-search-input" id="bulkSearch" placeholder="Search members…">
            </div>
            <div class="bulk-member-list">
                <div class="bulk-sel-all">
                    <span style="font-size:0.72rem;color:var(--color-text-muted);font-weight:600;text-transform:uppercase;letter-spacing:0.06em;">Select Members</span>
                    <button class="bulk-sel-all-btn" id="selectAllBtn">Select All</button>
                </div>
                <div id="bulkMemberList"></div>
            </div>
            <div class="selected-tags-wrap">
                <div class="selected-tags-label">
                    <i class="fas fa-check-circle" style="color:var(--color-purple-400);"></i> Selected Members
                </div>
                <div class="selected-tags" id="selectedTags">
                    <span class="no-sel">No members selected</span>
                </div>
            </div>
            <div class="bulk-fields">
                <div class="bulk-field">
                    <label><span style="color:#fca5a5;">*</span> Points Amount</label>
                    <input type="number" id="bulkPoints" placeholder="e.g. 50" min="-9999" max="9999">
                    <div class="bulk-pts-quick">
                        <button class="pts-chip" onclick="setBulkPts(10)">+10</button>
                        <button class="pts-chip" onclick="setBulkPts(25)">+25</button>
                        <button class="pts-chip" onclick="setBulkPts(50)">+50</button>
                        <button class="pts-chip" onclick="setBulkPts(100)">+100</button>
                        <button class="pts-chip neg" onclick="setBulkPts(-10)">-10</button>
                        <button class="pts-chip neg" onclick="setBulkPts(-50)">-50</button>
                    </div>
                </div>
                <div class="bulk-field">
                    <label>Category</label>
                    <select id="bulkCategory">
                        <option value="">Select category…</option>
                        <option>Attendance</option>
                        <option>Event Participation</option>
                        <option>Hackathon</option>
                        <option>Workshop</option>
                        <option>Tournament</option>
                        <option>Contribution</option>
                        <option>Penalty</option>
                        <option>Manual Adjustment</option>
                    </select>
                </div>
                <div class="bulk-field full">
                    <label>Reason / Comment</label>
                    <textarea id="bulkReason" placeholder="Why are you assigning these points?"></textarea>
                </div>
            </div>
        </div><!-- /bulk-modal-body -->
        <div class="bulk-modal-foot">
            <div class="bulk-sel-summary">
                Assigning to <strong id="bulkSelCount">0</strong> member(s)
            </div>
            <div style="display:flex;gap:10px;">
                <button class="btn-bulk-cancel" id="closeBulkModal2">Cancel</button>
                <button class="btn-bulk-submit" id="bulkSubmitBtn" disabled>
                    <i class="fas fa-bolt"></i> Assign Points
                </button>
            </div>
        </div>
    </div>
</div>

<div class="toast-wrap" id="toastWrap"></div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="navbar.js"></script>
<script>
/* ── Read session info ── */
const metaName     = document.querySelector('meta[name="member-name"]');
const metaRole     = document.querySelector('meta[name="member-role"]');
const sessionName  = metaName  ? metaName.content  : '';
const sessionRole  = metaRole  ? metaRole.content  : '';
const csrfToken    = document.querySelector('meta[name="csrf-token"]')?.content || '';
const sessionAvatar = (document.querySelector('meta[name="member-avatar"]') || {}).content || '';
const sessionIni    = initials(sessionName);

document.querySelector('.user-name').textContent       = sessionName;
document.querySelector('.user-pts').textContent        = sessionRole.charAt(0).toUpperCase() + sessionRole.slice(1);
document.querySelector('.header-username').textContent = sessionName;

setAvatarEl(
    document.getElementById('sidebarAvatarImg'),
    document.getElementById('sidebarAvatarIni'),
    sessionAvatar, sessionIni
);
setAvatarEl(
    document.getElementById('headerAvatarImg'),
    document.getElementById('headerAvatarIni'),
    sessionAvatar, sessionIni
);

/* ===== STATE ===== */
let members        = [];
let activeAssignId = null;
let bulkSelected   = new Set();

/* ===== HELPERS ===== */
function initials(name) {
    return (name||'?').split(' ').slice(0,2).map(w=>w[0]).join('').toUpperCase();
}
function setAvatarEl(imgEl, iniEl, url, ini) {
    if (!imgEl || !iniEl) return;
    if (url) {
        imgEl.src = url; imgEl.style.display = 'block'; iniEl.style.display = 'none';
    } else {
        imgEl.src = ''; imgEl.style.display = 'none';
        iniEl.textContent = ini; iniEl.style.display = 'flex';
    }
}
function timeAgo(ts) {
    const s = Math.floor((Date.now() - new Date(ts).getTime()) / 1000);
    if (s < 60)    return 'just now';
    if (s < 3600)  return Math.floor(s/60)+'m ago';
    if (s < 86400) return Math.floor(s/3600)+'h ago';
    return Math.floor(s/86400)+'d ago';
}
function toast(msg, type='success') {
    const wrap = document.getElementById('toastWrap');
    const el   = document.createElement('div');
    el.className = `toast-msg ${type}`;
    el.innerHTML = `<i class="fas fa-${type==='success'?'check-circle':'exclamation-circle'}"></i> ${msg}`;
    wrap.appendChild(el);
    setTimeout(() => {
        el.style.opacity   = '0';
        el.style.transform = 'translateY(12px)';
        el.style.transition = 'all 0.3s';
        setTimeout(() => el.remove(), 300);
    }, 3000);
}

/* ===== LOAD MEMBERS ===== */
async function loadMembers() {
    try {
        const res  = await fetch('get-members.php');
        const data = await res.json();
        if (!data.success) throw new Error(data.message);
        members = data.members;
        document.getElementById('loadingState').style.display = 'none';
        renderMemberList();
        renderBulkMemberList();
    } catch (err) {
        document.getElementById('loadingState').innerHTML =
            `<i class="fas fa-exclamation-triangle" style="color:#f87171;"></i> Failed to load members: ${err.message}`;
    }
}

/* ===== LOAD HISTORY ===== */
async function loadHistory() {
    try {
        const res  = await fetch('get-points-history.php?limit=30');
        const data = await res.json();
        if (!data.success) throw new Error(data.message);
        renderHistoryList(data.history);
    } catch (err) {
        document.getElementById('historyList').innerHTML =
            `<div class="history-empty"><i class="fas fa-exclamation-triangle" style="color:#f87171;"></i><p>Failed to load history.</p></div>`;
    }
}

/* ===== RENDER MEMBER LIST ===== */
function renderMemberList(filter='') {
    const list  = document.getElementById('memberList');
    const noRes = document.getElementById('noResults');
    const badge = document.getElementById('memberCountBadge');
    const q     = filter.toLowerCase();

    const filtered = members.filter(m =>
        m.name.toLowerCase().includes(q) ||
        m.email.toLowerCase().includes(q)
    );

    badge.textContent = `${filtered.length} member${filtered.length !== 1 ? 's' : ''}`;

    if (!filtered.length) {
        list.innerHTML = '';
        noRes.style.display = 'block';
        return;
    }
    noRes.style.display = 'none';

    list.innerHTML = filtered.map(m => `
        <div class="member-item${activeAssignId === m.id ? ' active-assign' : ''}"
             data-id="${m.id}" onclick="toggleAssign(${m.id}, event)">
            <div class="m-avatar">${initials(m.name)}</div>
            <div class="m-info">
                <div class="m-name">${m.name}</div>
                <div class="m-meta">${m.email}</div>
            </div>
            <div class="m-right">
                <span class="m-points">${Number(m.points).toLocaleString()} pts</span>
                <span class="m-status-dot ${m.status === 'active' ? 'dot-active' : 'dot-inactive'}"></span>
                <i class="fas fa-chevron-right m-chevron"></i>
            </div>
        </div>
        <div class="assign-panel${activeAssignId === m.id ? ' open' : ''}" id="panel-${m.id}">
            <div class="assign-panel-title"><i class="fas fa-bolt"></i> Assign Points to ${m.name}</div>
            <div class="ap-form-row">
                <div class="ap-field">
                    <label><span style="color:#fca5a5">*</span> Points Amount</label>
                    <input type="number" id="pts-${m.id}" placeholder="e.g. 50" min="-9999" max="9999">
                    <div class="pts-quick">
                        <button class="pts-chip" onclick="setQuickPts(${m.id},10)">+10</button>
                        <button class="pts-chip" onclick="setQuickPts(${m.id},25)">+25</button>
                        <button class="pts-chip" onclick="setQuickPts(${m.id},50)">+50</button>
                        <button class="pts-chip" onclick="setQuickPts(${m.id},100)">+100</button>
                        <button class="pts-chip neg" onclick="setQuickPts(${m.id},-10)">-10</button>
                        <button class="pts-chip neg" onclick="setQuickPts(${m.id},-50)">-50</button>
                    </div>
                </div>
                <div class="ap-field">
                    <label>Category</label>
                    <select id="cat-${m.id}">
                        <option value="">Select…</option>
                        <option>Attendance</option>
                        <option>Event Participation</option>
                        <option>Hackathon</option>
                        <option>Workshop</option>
                        <option>Tournament</option>
                        <option>Contribution</option>
                        <option>Penalty</option>
                        <option>Manual Adjustment</option>
                    </select>
                </div>
                <div class="ap-field full">
                    <label>Reason / Comment</label>
                    <textarea id="reason-${m.id}" placeholder="Optional reason…"></textarea>
                </div>
            </div>
            <div class="ap-actions">
                <button class="btn-ap-cancel" onclick="closeAssign(event)">Cancel</button>
                <button class="btn-ap-submit" id="submit-btn-${m.id}" onclick="submitAssign(${m.id}, event)">
                    <i class="fas fa-bolt"></i> Assign Points
                </button>
            </div>
        </div>
    `).join('');
}

function toggleAssign(id, e) {
    if (e.target.closest('.assign-panel')) return;
    activeAssignId = (activeAssignId === id) ? null : id;
    renderMemberList(document.getElementById('memberSearch').value);
    if (activeAssignId) {
        setTimeout(() => {
            const panel = document.getElementById(`panel-${id}`);
            if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 100);
    }
}
function closeAssign(e) {
    e.stopPropagation();
    activeAssignId = null;
    renderMemberList(document.getElementById('memberSearch').value);
}
function setQuickPts(id, val) {
    document.getElementById(`pts-${id}`).value = val;
}

/* ===== SUBMIT SINGLE ASSIGN ===== */
async function submitAssign(id, e) {
    e.stopPropagation();
    const ptsEl     = document.getElementById(`pts-${id}`);
    const catEl     = document.getElementById(`cat-${id}`);
    const resEl     = document.getElementById(`reason-${id}`);
    const submitBtn = document.getElementById(`submit-btn-${id}`);
    const pts       = parseInt(ptsEl.value);

    if (!pts || isNaN(pts)) {
        toast('Please enter a valid points amount.', 'danger');
        return;
    }

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Assigning…';

    try {
        const res = await fetch('../api/points_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify({
                member_ids: [id],
                points:     pts,
                category:   catEl.value || 'Manual Adjustment',
                reason:     resEl.value || '',
            })
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.message);

        const m = members.find(x => x.id == id);
        if (m) m.points = Number(m.points) + pts;

        activeAssignId = null;
        renderMemberList(document.getElementById('memberSearch').value);
        loadHistory();
        toast(`${pts > 0 ? '+' : ''}${pts} pts assigned to ${m?.name || 'member'}!`, 'success');

    } catch (err) {
        toast('Error: ' + err.message, 'danger');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-bolt"></i> Assign Points';
    }
}

/* ===== RENDER HISTORY ===== */
function renderHistoryList(history) {
    const list = document.getElementById('historyList');
    if (!history || !history.length) {
        list.innerHTML = `<div class="history-empty"><i class="fas fa-history"></i><p>No points assigned yet.</p></div>`;
        return;
    }
    list.innerHTML = history.map(h => `
        <div class="history-item">
            <div class="h-avatar">${initials(h.name)}</div>
            <div class="h-info">
                <div class="h-name">${h.name}</div>
                <div class="h-reason" title="${h.reason || ''}">${h.category}${h.reason ? ' — ' + h.reason : ''}</div>
                <div class="h-time"><i class="fas fa-clock" style="font-size:0.65rem;color:var(--color-purple-400);"></i> ${timeAgo(h.created_at)}</div>
            </div>
            <div class="h-pts ${Number(h.points) >= 0 ? 'pos' : 'neg'}">${Number(h.points) > 0 ? '+' : ''}${h.points}</div>
        </div>
    `).join('');
}

/* ===== SEARCH ===== */
document.getElementById('memberSearch').addEventListener('input', function () {
    renderMemberList(this.value);
});

/* ===== BULK MODAL ===== */
function renderBulkMemberList(filter = '') {
    const q        = filter.toLowerCase();
    const filtered = members.filter(m =>
        m.name.toLowerCase().includes(q) || m.email.toLowerCase().includes(q)
    );
    const el = document.getElementById('bulkMemberList');
    el.innerHTML = filtered.map(m => `
        <div class="bulk-member-item${bulkSelected.has(m.id) ? ' checked' : ''}"
             data-id="${m.id}" onclick="toggleBulkMember(${m.id})">
            <div class="bulk-cb"><i class="fas fa-check"></i></div>
            <div class="bulk-m-avatar">${initials(m.name)}</div>
            <div>
                <div class="bulk-m-name">${m.name}</div>
                <div class="bulk-m-role">${m.email} &bull; ${m.status}</div>
            </div>
            <div class="bulk-m-pts">${Number(m.points).toLocaleString()} pts</div>
        </div>
    `).join('') || '<div style="padding:16px;text-align:center;color:var(--color-text-muted);font-size:0.82rem;">No members found</div>';
    updateBulkSummary();
}

function toggleBulkMember(id) {
    if (bulkSelected.has(id)) bulkSelected.delete(id);
    else bulkSelected.add(id);
    renderBulkMemberList(document.getElementById('bulkSearch').value);
    renderSelectedTags();
    updateBulkSummary();
}

function renderSelectedTags() {
    const wrap = document.getElementById('selectedTags');
    if (!bulkSelected.size) {
        wrap.innerHTML = '<span class="no-sel">No members selected</span>';
        document.getElementById('bulkCountBadge').style.display = 'none';
        return;
    }
    wrap.innerHTML = [...bulkSelected].map(id => {
        const m = members.find(x => x.id == id);
        return `<span class="sel-tag">${m?.name || id}<button onclick="removeBulkMember(${id})"><i class="fas fa-times"></i></button></span>`;
    }).join('');
    document.getElementById('bulkCountBadge').textContent    = bulkSelected.size;
    document.getElementById('bulkCountBadge').style.display  = 'inline-flex';
}

function removeBulkMember(id) {
    bulkSelected.delete(id);
    renderBulkMemberList(document.getElementById('bulkSearch').value);
    renderSelectedTags();
    updateBulkSummary();
}

function updateBulkSummary() {
    document.getElementById('bulkSelCount').textContent  = bulkSelected.size;
    document.getElementById('bulkSubmitBtn').disabled    = bulkSelected.size === 0;
}

document.getElementById('bulkSearch').addEventListener('input', function () {
    renderBulkMemberList(this.value);
});

document.getElementById('selectAllBtn').addEventListener('click', function () {
    const q        = document.getElementById('bulkSearch').value.toLowerCase();
    const filtered = members.filter(m =>
        m.name.toLowerCase().includes(q) || m.email.toLowerCase().includes(q)
    );
    const allSelected = filtered.every(m => bulkSelected.has(m.id));
    if (allSelected) filtered.forEach(m => bulkSelected.delete(m.id));
    else             filtered.forEach(m => bulkSelected.add(m.id));
    renderBulkMemberList(q);
    renderSelectedTags();
    updateBulkSummary();
});

function setBulkPts(val) { document.getElementById('bulkPoints').value = val; }

document.getElementById('openBulkModal').addEventListener('click', function () {
    document.getElementById('bulkModal').classList.add('active');
    renderBulkMemberList();
    renderSelectedTags();
    updateBulkSummary();
});
function closeBulkModal() { document.getElementById('bulkModal').classList.remove('active'); }
document.getElementById('closeBulkModal').addEventListener('click',  closeBulkModal);
document.getElementById('closeBulkModal2').addEventListener('click', closeBulkModal);
document.getElementById('bulkModal').addEventListener('click', function (e) {
    if (e.target === this) closeBulkModal();
});

/* ===== BULK SUBMIT ===== */
document.getElementById('bulkSubmitBtn').addEventListener('click', async function () {
    const pts = parseInt(document.getElementById('bulkPoints').value);
    if (!pts || isNaN(pts)) { toast('Please enter a valid points amount.', 'danger'); return; }

    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Assigning…';

    try {
        const res = await fetch('../api/points_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify({
                member_ids: [...bulkSelected],
                points:     pts,
                category:   document.getElementById('bulkCategory').value || 'Manual Adjustment',
                reason:     document.getElementById('bulkReason').value || '',
            })
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.message);

        bulkSelected.forEach(id => {
            const m = members.find(x => x.id == id);
            if (m) m.points = Number(m.points) + pts;
        });

        const count = bulkSelected.size;
        bulkSelected.clear();
        renderMemberList(document.getElementById('memberSearch').value);
        renderSelectedTags();
        loadHistory();
        closeBulkModal();

        document.getElementById('bulkPoints').value   = '';
        document.getElementById('bulkReason').value   = '';
        document.getElementById('bulkCategory').value = '';
        document.getElementById('bulkCountBadge').style.display = 'none';

        toast(`Points assigned to ${count} member${count !== 1 ? 's' : ''}!`, 'success');

    } catch (err) {
        toast('Error: ' + err.message, 'danger');
    } finally {
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-bolt"></i> Assign Points';
    }
});

/* ===== INIT ===== */
loadMembers();
loadHistory();
</script>
</body>
</html>