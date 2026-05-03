<!DOCTYPE html>
<?php
require_once __DIR__ . '/auth_guard.php';
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Members – Synctax Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <?php
    $csrf  = htmlspecialchars($_SESSION['csrf_token']   ?? '', ENT_QUOTES, 'UTF-8');
    $role  = htmlspecialchars($_SESSION['member_role']  ?? '', ENT_QUOTES, 'UTF-8');
    $name  = htmlspecialchars($_SESSION['member_name']  ?? '', ENT_QUOTES, 'UTF-8');
    // ADDED:
    $avatar = htmlspecialchars($_SESSION['member_avatar'] ?? '', ENT_QUOTES, 'UTF-8');
    ?>
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $role ?>">
    <meta name="member-name" content="<?= $name ?>">
    <!-- ADDED: avatar path for JS sidebar/header init -->
    <meta name="member-avatar" content="<?= $avatar ?>">
    <style>
    /* ── Tabs ── */
    .mm-tabs { display:flex; gap:4px; margin-bottom:1.5rem; border-bottom:2px solid var(--color-border); }
    .mm-tab  {
        padding:10px 20px; font-size:0.875rem; font-weight:600; cursor:pointer;
        border:none; background:transparent; color:var(--color-text-secondary);
        border-bottom:3px solid transparent; margin-bottom:-2px; border-radius:0;
        transition:color .2s, border-color .2s;
    }
    .mm-tab.active { color:var(--color-primary,#6366f1); border-bottom-color:var(--color-primary,#6366f1); }
    .mm-tab:hover  { color:var(--color-text-primary); }
    .mm-tab-panel  { display:none; }
    .mm-tab-panel.active { display:block; }
 
    /* ── Confirmation modal ── */
    .confirm-detail-box {
        background:rgba(0,0,0,0.15); border-radius:8px;
        padding:12px 16px; margin:12px 0; font-size:0.85rem;
        color:var(--color-text-secondary); text-align:left;
    }
    .confirm-detail-box strong { color:var(--color-text-primary); }
    .confirm-warning {
        display:flex; align-items:flex-start; gap:10px;
        background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3);
        border-radius:8px; padding:10px 14px; margin-top:10px;
        font-size:0.8rem; color:#fca5a5;
    }
    .confirm-warning.amber {
        background:rgba(245,158,11,0.1); border-color:rgba(245,158,11,0.3); color:#fcd34d;
    }
 
    /* ── Notifications bell ── */
    .notif-bell-wrap {
        position:relative; display:inline-flex; align-items:center;
        margin-left:auto; margin-right:12px;
    }
    .notif-bell-btn {
        background:transparent; border:none; cursor:pointer;
        color:var(--color-text-secondary); font-size:1.1rem; padding:6px 8px;
        border-radius:8px; transition:background .2s, color .2s;
    }
    .notif-bell-btn:hover { background:rgba(255,255,255,0.08); color:var(--color-text-primary); }
    .notif-bell-count {
        position:absolute; top:-4px; right:-4px;
        background:#ef4444; color:#fff; border-radius:99px;
        font-size:0.65rem; font-weight:700; min-width:16px; height:16px;
        display:flex; align-items:center; justify-content:center; padding:0 4px;
    }
    .notif-bell-count.hidden { display:none; }
    .notif-dropdown {
        position:absolute; top:calc(100% + 8px); right:0;
        width:320px; background:var(--color-surface,#1e1e2e);
        border:1px solid var(--color-border); border-radius:12px;
        box-shadow:0 8px 32px rgba(0,0,0,0.4); z-index:1000;
        display:none; overflow:hidden;
    }
    .notif-dropdown.open { display:block; }
    .notif-dropdown-head {
        padding:12px 16px; font-size:0.8rem; font-weight:700;
        color:var(--color-text-secondary); border-bottom:1px solid var(--color-border);
        display:flex; justify-content:space-between; align-items:center;
    }
    .notif-item {
        padding:10px 16px; border-bottom:1px solid var(--color-border);
        font-size:0.82rem; cursor:default;
    }
    .notif-item.unread { background:rgba(99,102,241,0.07); }
    .notif-item-title { font-weight:600; color:var(--color-text-primary); margin-bottom:2px; }
    .notif-item-msg   { color:var(--color-text-secondary); font-size:0.78rem; }
    .notif-item-time  { color:var(--color-text-secondary); font-size:0.72rem; margin-top:3px; }
    .notif-empty      { padding:24px; text-align:center; color:var(--color-text-secondary); font-size:0.85rem; }
    .notif-mark-all   { padding:10px 16px; text-align:center; font-size:0.78rem; cursor:pointer;
                        color:var(--color-primary,#6366f1); }
    .notif-mark-all:hover { text-decoration:underline; }
 
    /* ── ID Image viewer ── */
    .id-thumb {
        height:38px; border-radius:4px; border:1px solid var(--color-border);
        object-fit:cover; cursor:pointer; vertical-align:middle;
        transition:opacity .15s;
    }
    .id-thumb:hover { opacity:0.8; }
    .id-modal-overlay {
        display:none; position:fixed; inset:0; z-index:9999;
        background:rgba(0,0,0,0.75); align-items:center; justify-content:center;
    }
    .id-modal-overlay.open { display:flex; }
    .id-modal-box {
        background:var(--color-surface,#1e1e2e);
        border:1px solid var(--color-border); border-radius:12px;
        padding:16px; max-width:90vw; max-height:90vh;
        display:flex; flex-direction:column; gap:10px; align-items:center;
    }
    .id-modal-box img {
        max-width:80vw; max-height:75vh; border-radius:8px; object-fit:contain;
    }
    .id-modal-box .id-modal-close {
        background:transparent; border:none; color:var(--color-text-secondary);
        font-size:1.1rem; cursor:pointer; align-self:flex-end;
    }
    .id-modal-box .id-modal-close:hover { color:var(--color-text-primary); }
    .req-id-thumb-wrap { margin-top:6px; }
 
    /* ── Pending Detail Modal ── */
    .pending-detail-overlay {
        display:none; position:fixed; inset:0; z-index:9000;
        background:rgba(0,0,0,0.6); align-items:center; justify-content:center;
        padding:1rem;
    }
    .pending-detail-overlay.open { display:flex; }
    .pending-detail-box {
    background:#1e1e2e;
    border:1px solid rgba(255,255,255,0.15); border-radius:16px;
    width:100%; max-width:520px; max-height:90vh;
    display:flex; flex-direction:column; overflow:hidden;
    }
    .pdb-head {
        display:flex; align-items:center; justify-content:space-between;
        padding:16px 20px; border-bottom:1px solid var(--color-border);
        flex-shrink:0;
    }
    .pdb-head h5 {
        margin:0; font-size:1rem; font-weight:700;
        color:var(--color-text-primary);
        display:flex; align-items:center; gap:8px;
    }
    .pdb-close {
        background:transparent; border:none;
        color:var(--color-text-secondary); font-size:1.1rem;
        cursor:pointer; line-height:1;
    }
    .pdb-close:hover { color:var(--color-text-primary); }
    .pdb-body {
        padding:20px; overflow-y:auto; flex:1;
    }
    .pdb-avatar-row {
        display:flex; align-items:center; gap:14px; margin-bottom:20px;
    }
    .pdb-avatar {
        width:56px; height:56px; border-radius:50%;
        background:rgba(99,102,241,0.15);
        color:#a5b4fc;
        display:flex; align-items:center; justify-content:center;
        font-size:1.3rem; font-weight:700; flex-shrink:0;
    }
    .pdb-name { font-size:1.05rem; font-weight:700; color:var(--color-text-primary); }
    .pdb-email { font-size:0.82rem; color:var(--color-text-secondary); margin-top:2px; }
    .pdb-fields { display:flex; flex-direction:column; gap:10px; margin-bottom:20px; }
    .pdb-field {
    display:flex; align-items:flex-start; gap:10px;
    background:#2a2a3d;
    border:1px solid rgba(255,255,255,0.1);
    border-radius:8px; padding:10px 14px;
    }
    .pdb-field-icon {
        width:28px; height:28px; border-radius:6px;
        background:rgba(99,102,241,0.12);
        display:flex; align-items:center; justify-content:center;
        color:#a5b4fc; font-size:0.75rem; flex-shrink:0;
        margin-top:1px;
    }
    .pdb-field-label {
        font-size:0.72rem; font-weight:600; color:var(--color-text-secondary);
        text-transform:uppercase; letter-spacing:0.04em; margin-bottom:2px;
    }
    .pdb-field-value {
        font-size:0.88rem; color:var(--color-text-primary); word-break:break-all;
    }
    .pdb-id-section { margin-bottom:20px; }
    .pdb-id-section-label {
        font-size:0.72rem; font-weight:600; color:var(--color-text-secondary);
        text-transform:uppercase; letter-spacing:0.04em; margin-bottom:8px;
    }
    .pdb-id-img-wrap {
    border:1px solid rgba(255,255,255,0.1); border-radius:10px;
    overflow:hidden; background:#111120;
    display:flex; align-items:center; justify-content:center;
    min-height:120px;
 }
    .pdb-id-img-wrap img {
        max-width:100%; max-height:260px; object-fit:contain;
        cursor:pointer; display:block;
    }
    .pdb-no-id {
        text-align:center; padding:24px;
        color:var(--color-text-secondary); font-size:0.82rem;
    }
    .pdb-foot {
        padding:14px 20px; border-top:1px solid var(--color-border);
        display:flex; gap:10px; flex-shrink:0;
    }
    .pdb-btn-approve {
        flex:1; padding:10px; border:none; border-radius:8px;
        background:rgba(16,185,129,0.15); color:#34d399;
        font-weight:600; font-size:0.88rem; cursor:pointer;
        transition:background .15s;
    }
    .pdb-btn-approve:hover { background:rgba(16,185,129,0.25); }
    .pdb-btn-decline {
        flex:1; padding:10px; border:none; border-radius:8px;
        background:rgba(239,68,68,0.12); color:#f87171;
        font-weight:600; font-size:0.88rem; cursor:pointer;
        transition:background .15s;
    }
    .pdb-btn-decline:hover { background:rgba(239,68,68,0.22); }

    /* ── Decline reason quick-select chips ── */
    .decline-reason-chip {
        padding:5px 12px; border-radius:20px; font-size:0.78rem; font-weight:600;
        border:1px solid rgba(239,68,68,0.4); background:rgba(239,68,68,0.07);
        color:#f87171; cursor:pointer; transition:background .15s, border-color .15s;
    }
    .decline-reason-chip:hover,
    .decline-reason-chip.selected { background:rgba(239,68,68,0.2); border-color:#f87171; }

    /* ── Duration picker buttons ── */
    .dur-btn {
        padding: 5px 12px; border-radius: 8px; font-size: 0.78rem; font-weight: 600;
        border: 1px solid rgba(245,158,11,0.3); background: rgba(245,158,11,0.06);
        color: #fbbf24; cursor: pointer; transition: all 0.15s;
    }
    .dur-btn:hover  { background: rgba(245,158,11,0.15); border-color: rgba(245,158,11,0.5); }
    .dur-btn.active { background: rgba(245,158,11,0.25); border-color: #f59e0b; color: #fde68a; }

    /* ── Inactive reason display in table ── */
    .reason-btn {
        padding: 4px 10px; border-radius: 6px; font-size: 0.74rem; font-weight: 600;
        border: 1px solid rgba(245,158,11,0.3); background: rgba(245,158,11,0.07);
        color: #fbbf24; cursor: pointer; white-space: nowrap;
    }
    .reason-btn:hover { background: rgba(245,158,11,0.18); }
    .no-reason { font-size: 0.78rem; color: var(--color-text-muted); }

    /* ── Reactivate button ── */
    .btn-reactivate {
        padding: 5px 10px; border-radius: 6px; font-size: 0.74rem; font-weight: 600;
        border: 1px solid rgba(52,211,153,0.3); background: rgba(52,211,153,0.07);
        color: #34d399; cursor: pointer; white-space: nowrap;
    }
    .btn-reactivate:hover { background: rgba(52,211,153,0.18); }

    /* ── Reason detail modal ── */
    #reasonModal .modal-box { max-width: 440px; }
    .reason-detail-box {
        background: rgba(245,158,11,0.08); border: 1px solid rgba(245,158,11,0.25);
        border-radius: 10px; padding: 14px 16px; font-size: 0.87rem;
        color: #fde68a; line-height: 1.6; white-space: pre-wrap;
    }
    .until-box {
        background: rgba(239,68,68,0.07); border: 1px solid rgba(239,68,68,0.2);
        border-radius: 10px; padding: 10px 14px; font-size: 0.82rem;
        color: #fca5a5; margin-top: 10px;
    }
    /* ── Inline registration info panel ── */
    .reg-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .reg-info-field { background: rgba(255,255,255,0.03); border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 12px; }
    .reg-info-label { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: var(--color-text-muted); margin-bottom: 3px; }
    .reg-info-value { font-size: 0.85rem; color: var(--color-text-primary); font-weight: 500; }
    </style>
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
            <!-- ADDED: structured avatar — shows photo when available, initials as fallback -->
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
                    <i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="manage-members.php" data-label="Members">
                    <i class="fas fa-users"></i><span class="nav-text">Manage Members</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-events.php" data-label="Events">
                    <i class="fas fa-calendar-alt"></i><span class="nav-text">Manage Events</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-announcements.php" data-label="Announcements">
                    <i class="fas fa-bullhorn"></i><span class="nav-text">Manage Announcements</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-voting.php" data-label="Voting">
                    <i class="fas fa-vote-yea"></i><span class="nav-text">Manage Voting</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="assign-points.php" data-label="Points">
                    <i class="fas fa-star"></i><span class="nav-text">Assign Points</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="profile.php" data-label="Profile">
                    <i class="fas fa-user-circle"></i><span class="nav-text">Profile</span>
                </a>
            </li>
        </ul>

        <button class="btn-logout" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text logout-text">Logout</span>
        </button>
    </nav>

    <!-- ══ MAIN WRAPPER ══ -->
    <div class="main-wrapper" id="mainWrapper">

        <!-- ══ TOP HEADER ══ -->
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

            <!-- ── Notification bell ── -->
            <div class="notif-bell-wrap" id="notifBellWrap">
                <button class="notif-bell-btn" id="notifBellBtn" title="Notifications">
                    <i class="fas fa-bell"></i>
                    <span class="notif-bell-count hidden" id="notifBellCount">0</span>
                </button>
                <div class="notif-dropdown" id="notifDropdown">
                    <div class="notif-dropdown-head">
                        <span>Notifications</span>
                        <span id="notifMarkAll" class="notif-mark-all" style="font-size:0.75rem;cursor:pointer;">Mark all read</span>
                    </div>
                    <div id="notifList"></div>
                </div>
            </div>

            <div class="header-user">
                <!-- ADDED: header avatar with photo/initials fallback -->
                <div class="s-avatar" id="headerAvatar">
                    <img class="av-photo" id="headerAvatarImg" src="" alt="Profile picture"
                         onerror="this.style.display='none';document.getElementById('headerAvatarIni').style.display='flex';">
                    <span class="av-ini" id="headerAvatarIni"></span>
                </div>
                <span class="header-username"></span>
            </div>
        </header>

        <!-- ══ MAIN CONTENT ══ -->
        <main class="main-content">

            <!-- ── LIST VIEW ── -->
            <div id="page-list">

                <div class="page-header">
                    <h1>Manage Members</h1>
                    <p>View, edit, and manage all organization members.</p>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Total Members</p>
                            <div class="stat-value" id="statTotal">—</div>
                            <small class="stat-change text-success" id="statMonthChange">Loading…</small>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Active Members</p>
                            <div class="stat-value" id="statActive">—</div>
                            <small class="stat-change text-success" id="statActivePct">Loading…</small>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon amber"><i class="fas fa-user-clock"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Inactive</p>
                            <div class="stat-value" id="statInactive">—</div>
                            <small class="stat-change text-warning" id="statInactivePct">Loading…</small>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon purple"><i class="fas fa-user-plus"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">New This Month</p>
                            <div class="stat-value" id="statMonth">—</div>
                            <small class="stat-change text-info" id="statPending">Loading…</small>
                        </div>
                    </div>
                </div>

                <!-- Membership Requests Card -->
                <div class="membership-requests-card has-new" id="requestsCard">
                    <div class="mrc-header" id="mrcToggle">
                        <div class="mrc-header-left">
                            <div class="mrc-icon">
                                <i class="fas fa-user-plus"></i>
                                <span class="notif-badge" id="notifBadge">0</span>
                            </div>
                            <div class="mrc-title-wrap">
                                <div class="mrc-title">Membership Requests</div>
                                <div class="mrc-subtitle">Pending applications awaiting review</div>
                            </div>
                        </div>
                        <div class="mrc-header-right">
                            <div class="mrc-count-pill">
                                <i class="fas fa-inbox"></i>
                                <span class="pill-num" id="totalCount">0</span> pending
                            </div>
                            <div class="mrc-new-pill hidden" id="newPill">0 new</div>
                            <i class="fas fa-chevron-down mrc-chevron" id="mrcChevron"></i>
                        </div>
                    </div>
                    <div class="mrc-body" id="mrcBody">
                        <div class="mrc-footer">
                            <span class="mrc-footer-note"><i class="fas fa-info-circle"></i> Approved members receive a welcome email automatically.</span>
                            <button class="btn-mark-all" id="btnMarkAll"><i class="fas fa-check-double"></i> Mark all as read</button>
                        </div>
                    </div>
                </div>

                <!-- ── TABS ── -->
                <div class="mm-tabs">
                    <button class="mm-tab active" data-tab="tab-members">
                        <i class="fas fa-users me-1"></i> Members
                    </button>
                    <button class="mm-tab" data-tab="tab-inactive">
                        <i class="fas fa-user-slash me-1"></i> Inactive
                    </button>
                    <button class="mm-tab" data-tab="tab-renewals">
                        <i class="fas fa-sync-alt me-1"></i> Renewals
                    </button>
                    <button class="mm-tab" data-tab="tab-audit">
                        <i class="fas fa-clipboard-list me-1"></i> Change History
                    </button>
                </div>

                <!-- ══ TAB: Members ══ -->
                <div class="mm-tab-panel active" id="tab-members">

                    <div class="section-header">
                        <div style="font-family:var(--font-display);font-size:0.9rem;font-weight:700;color:var(--color-text-primary);">
                            All Members
                        </div>
                        <button class="btn btn-primary btn-sm" id="btnAddMember">
                            <i class="fas fa-user-plus"></i> Add Member
                        </button>
                    </div>

                    <div class="search-filter-bar">
                        <div class="search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" class="form-control" id="memberSearch"
                                   placeholder="Search by name or email…"
                                   style="padding-left:38px;" oninput="filterMembers()">
                        </div>
                        <select class="filter-select" id="statusFilter" onchange="filterMembers()">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <select class="filter-select" id="roleFilter" onchange="filterMembers()">
                            <option value="">All Roles</option>
                            <option value="Admin">Admin</option>
                            <option value="Moderator">Moderator</option>
                            <option value="Member">Member</option>
                        </select>
                        <div class="sort-dropdown-wrap">
                            <button class="filter-icon-btn" id="sortToggle" title="Sort">
                                <i class="fas fa-sort"></i>
                            </button>
                            <div class="sort-panel" id="sortPanel">
                                <div class="sort-panel-head"><i class="fas fa-sort-amount-down"></i> Sort by</div>
                                <div class="sort-option selected" data-sort="name">
                                    <div class="sort-option-left"><i class="fas fa-user"></i> Name</div>
                                    <div class="sort-dir-btns">
                                        <button class="sort-dir-btn active" onclick="sortMembers('name','asc')">A–Z</button>
                                        <button class="sort-dir-btn" onclick="sortMembers('name','desc')">Z–A</button>
                                    </div>
                                </div>
                                <div class="sort-option" data-sort="joined">
                                    <div class="sort-option-left"><i class="fas fa-calendar"></i> Joined</div>
                                    <div class="sort-dir-btns">
                                        <button class="sort-dir-btn" onclick="sortMembers('joined','desc')">Newest</button>
                                        <button class="sort-dir-btn" onclick="sortMembers('joined','asc')">Oldest</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Admins & Moderators -->
                    <div class="table-card" style="margin-bottom:1.5rem;">
                        <div style="padding:1rem 1.25rem;font-family:var(--font-display);font-size:0.9rem;font-weight:700;color:var(--color-text-primary);border-bottom:1px solid var(--color-border);">
                            <i class="fas fa-shield-alt" style="margin-right:6px;"></i> Admins &amp; Moderators
                        </div>
                        <table class="members-table" id="staffTable">
                            <thead><tr><th>Member</th><th>Role</th><th>Rank</th><th>Points</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
                            <tbody id="staffBody">
                                <tr><td colspan="7" style="text-align:center;padding:2rem;"><i class="fas fa-spinner fa-spin"></i> Loading…</td></tr>
                            </tbody>
                        </table>
                        <div class="member-cards" id="staffCards"></div>
                    </div>

                    <!-- Regular Members -->
                    <div class="table-card">
                        <div style="padding:1rem 1.25rem;font-family:var(--font-display);font-size:0.9rem;font-weight:700;color:var(--color-text-primary);border-bottom:1px solid var(--color-border);">
                            <i class="fas fa-users" style="margin-right:6px;"></i> Members
                        </div>
                        <table class="members-table" id="membersTable">
                            <thead><tr><th>Member</th><th>Role</th><th>Rank</th><th>Points</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
                            <tbody id="membersBody">
                                <tr><td colspan="7" style="text-align:center;padding:2rem;"><i class="fas fa-spinner fa-spin"></i> Loading members…</td></tr>
                            </tbody>
                        </table>
                        <div class="member-cards" id="memberCards"></div>
                    </div>

                </div><!-- /#tab-members -->

                <!-- ══ TAB: Inactive Members ══ -->
                <div class="mm-tab-panel" id="tab-inactive">
                    <div class="search-filter-bar">
                        <div class="search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" class="form-control" id="inactiveSearch"
                                   placeholder="Search by name or email…"
                                   style="padding-left:38px;" oninput="filterInactive()">
                        </div>
                    </div>
                    <div class="table-card" style="margin-bottom:1.5rem;">
                        <div style="padding:1rem 1.25rem;font-family:var(--font-display);font-size:0.9rem;font-weight:700;color:var(--color-text-primary);border-bottom:1px solid var(--color-border);">
                            <i class="fas fa-shield-alt" style="margin-right:6px;color:#f59e0b;"></i> Inactive Admins &amp; Moderators
                        </div>
                        <table class="members-table" id="inactiveStaffTable">
                            <thead><tr><th>Member</th><th>Role</th><th>Reason</th><th>Until</th><th>Actions</th></tr></thead>
                            <tbody id="inactiveStaffBody">
                                <tr><td colspan="5" style="text-align:center;padding:2rem;"><i class="fas fa-spinner fa-spin"></i> Loading…</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-card">
                        <div style="padding:1rem 1.25rem;font-family:var(--font-display);font-size:0.9rem;font-weight:700;color:var(--color-text-primary);border-bottom:1px solid var(--color-border);">
                            <i class="fas fa-users" style="margin-right:6px;color:#f59e0b;"></i> Inactive Members
                        </div>
                        <table class="members-table" id="inactiveMembersTable">
                            <thead><tr><th>Member</th><th>Role</th><th>Reason</th><th>Until</th><th>Actions</th></tr></thead>
                            <tbody id="inactiveMembersBody">
                                <tr><td colspan="5" style="text-align:center;padding:2rem;"><i class="fas fa-spinner fa-spin"></i> Loading members…</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div><!-- /#tab-inactive -->

                <!-- ══ TAB: Renewal Queue ══ -->
                <div class="mm-tab-panel" id="tab-renewals">

                    <!-- ── Annual Reset Deadline Control ── -->
                    <div class="table-card" style="margin-bottom:16px;" id="deadlineCard">
                        <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--color-border);display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                            <i class="fas fa-calendar-alt" style="color:#60a5fa;font-size:1rem;"></i>
                            <span style="font-family:var(--font-display);font-size:0.9rem;font-weight:700;color:var(--color-text-primary);">Annual Renewal Deadline</span>
                            <span style="font-size:0.75rem;font-weight:400;color:var(--color-text-secondary);">When this deadline passes, ALL member points reset to 0 and all active members are set inactive automatically.</span>
                        </div>
                        <div style="padding:1rem 1.25rem;display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;">
                            <div>
                                <label style="display:block;font-size:0.78rem;font-weight:600;color:var(--color-text-muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:0.04em;">Deadline Date &amp; Time</label>
                                <input type="datetime-local" id="deadlineInput"
                                    style="padding:8px 12px;border-radius:8px;border:1px solid var(--color-border);background:var(--color-bg-secondary);color:var(--color-text-primary);font-size:0.88rem;">
                            </div>
                            <button class="btn-save" id="setDeadlineBtn" onclick="saveDeadline()" style="white-space:nowrap;">
                                <i class="fas fa-save"></i> Save Deadline
                            </button>
                            <button class="btn-cancel" id="clearDeadlineBtn" onclick="clearDeadline()" style="white-space:nowrap;">
                                <i class="fas fa-times"></i> Clear
                            </button>
                        </div>
                        <div style="padding:0 1.25rem 1rem;" id="deadlineStatusBox"></div>
                    </div>

                    <div class="search-filter-bar">
                        <div class="search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" class="form-control" id="renewalSearch"
                                   placeholder="Search by name or email…"
                                   style="padding-left:38px;" oninput="filterRenewals()">
                        </div>
                    </div>
                    <div class="table-card">
                        <div style="padding:1rem 1.25rem;font-family:var(--font-display);font-size:0.9rem;font-weight:700;color:var(--color-text-primary);border-bottom:1px solid var(--color-border);">
                            <i class="fas fa-sync-alt" style="margin-right:6px;color:#60a5fa;"></i> Pending Membership Renewals
                            <span style="font-size:0.75rem;font-weight:400;color:var(--color-text-secondary);margin-left:8px;">Members awaiting renewal approval.</span>
                        </div>
                        <table class="members-table" id="renewalsTable">
                            <thead><tr><th>Member</th><th>Updated Info</th><th>Submitted</th><th>Points (snapshot)</th><th>Actions</th></tr></thead>
                            <tbody id="renewalsBody">
                                <tr><td colspan="5" style="text-align:center;padding:2rem;"><i class="fas fa-spinner fa-spin"></i> Loading…</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div><!-- /#tab-renewals -->

                <!-- ══ TAB: Change History (Audit Log) ══ -->
                <div class="mm-tab-panel" id="tab-audit">
                    <div class="search-filter-bar">
                        <div class="search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" class="form-control" id="auditSearch"
                                   placeholder="Search by member, admin, or action…"
                                   style="padding-left:38px;" oninput="filterAudit()">
                        </div>
                    </div>
                    <div class="table-card">
                        <div style="padding:1rem 1.25rem;font-family:var(--font-display);font-size:0.9rem;font-weight:700;color:var(--color-text-primary);border-bottom:1px solid var(--color-border);">
                            <i class="fas fa-clipboard-list" style="margin-right:6px;"></i> Change History
                            <span style="font-size:0.75rem;font-weight:400;color:var(--color-text-secondary);margin-left:8px;">A record of every admin action on member accounts.</span>
                        </div>
                        <table class="members-table" id="auditTable">
                            <thead>
                                <tr>
                                    <th>When</th><th>Admin</th><th>Action</th>
                                    <th>Affected Member</th><th>Detail</th><th>IP</th>
                                </tr>
                            </thead>
                            <tbody id="auditBody">
                                <tr><td colspan="6" style="text-align:center;padding:2rem;"><i class="fas fa-spinner fa-spin"></i> Loading…</td></tr>
                            </tbody>
                        </table>
                        <div style="padding:1rem;display:flex;gap:.5rem;align-items:center;">
                            <button class="btn btn-sm btn-outline-secondary" id="auditPrev" onclick="auditPage(-1)" disabled>
                                <i class="fas fa-chevron-left"></i> Prev
                            </button>
                            <span id="auditPageInfo" style="font-size:.85rem;color:var(--color-text-secondary);">Page 1</span>
                            <button class="btn btn-sm btn-outline-secondary" id="auditNext" onclick="auditPage(1)">
                                Next <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div><!-- /#tab-audit -->

            </div><!-- /#page-list -->

            <!-- ── DETAIL VIEW ── -->
            <div id="page-detail" style="display:none;">
                <button class="back-btn" onclick="backToList()">
                    <i class="fas fa-arrow-left"></i> Back to Members
                </button>
                <div class="profile-hero">
                    <div class="profile-avatar-lg" id="detailAvatar">—</div>
                    <div class="profile-info">
                        <h2 id="detailName">—</h2>
                        <p class="profile-email" id="detailEmail">—</p>
                        <div class="profile-badges" id="detailBadges"></div>
                    </div>
                </div>
                <div class="detail-stats">
                    <div class="detail-stat-box">
                        <div class="dsb-icon"><i class="fas fa-star"></i></div>
                        <div><div class="dsb-label">Total Points</div><div class="dsb-value">—</div></div>
                    </div>
                    <div class="detail-stat-box">
                        <div class="dsb-icon"><i class="fas fa-trophy"></i></div>
                        <div><div class="dsb-label">Current Rank</div><div class="dsb-value" id="detailRank">—</div></div>
                    </div>
                    <div class="detail-stat-box">
                        <div class="dsb-icon"><i class="fas fa-calendar-check"></i></div>
                        <div><div class="dsb-label">Events Attended</div><div class="dsb-value">—</div></div>
                    </div>
                    <div class="detail-stat-box">
                        <div class="dsb-icon"><i class="fas fa-fire"></i></div>
                        <div><div class="dsb-label">Member Since</div><div class="dsb-value" id="detailSince">—</div></div>
                    </div>
                </div>
                <div class="detail-bottom">
                    <div class="detail-card">
                        <div class="detail-card-header"><i class="fas fa-id-card"></i> Member Information</div>
                        <div class="detail-card-body">
                            <div class="info-grid">
                                <div class="info-field">
                                    <div class="info-field-icon"><i class="fas fa-hashtag"></i></div>
                                    <div class="info-field-text">
                                        <div class="info-field-label">Member ID</div>
                                        <div class="info-field-value" id="detailId">—</div>
                                    </div>
                                </div>
                                <div class="info-field">
                                    <div class="info-field-icon"><i class="fas fa-shield-alt"></i></div>
                                    <div class="info-field-text">
                                        <div class="info-field-label">Role</div>
                                        <div class="info-field-value" id="detailRole">—</div>
                                    </div>
                                </div>
                                <div class="info-field">
                                    <div class="info-field-icon"><i class="fas fa-circle"></i></div>
                                    <div class="info-field-text">
                                        <div class="info-field-label">Status</div>
                                        <div class="info-field-value" id="detailStatus">—</div>
                                    </div>
                                </div>
                                <div class="info-field full">
                                    <div class="info-field-icon"><i class="fas fa-envelope"></i></div>
                                    <div class="info-field-text">
                                        <div class="info-field-label">Email</div>
                                        <div class="info-field-value" id="detailEmailFull">—</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Student ID card ── -->
                    <div class="detail-card" id="detailIdImageCard" style="display:none;margin-top:1rem;">
                        <div class="detail-card-header"><i class="fas fa-id-card"></i> Student ID Photo</div>
                        <div class="detail-card-body" style="padding:1rem;">
                            <img id="detailIdImg" src="" alt="Student ID"
                                 style="max-width:100%;max-height:320px;border-radius:8px;
                                        border:1px solid var(--color-border);object-fit:contain;cursor:pointer;"
                                 title="Click to enlarge">
                        </div>
                    </div>

                </div>
            </div><!-- /#page-detail -->

        </main>
    </div>
</div>

<!-- ══ EDIT MODAL ══ -->
<div class="modal-overlay" id="editModal">
    <div class="modal-box">
        <div class="modal-head">
            <h5><i class="fas fa-pen"></i> Edit Member</h5>
            <button class="btn-close-modal" onclick="closeModal('editModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Name</label>
                <input type="text" class="form-input" id="editName" placeholder="Full name" readonly style="opacity:0.6;cursor:not-allowed;">
            </div>
            <div class="form-group">
                <label class="form-label">Role</label>
                <select class="form-input" id="editRole">
                    <option value="Admin">Admin</option>
                    <option value="Moderator">Moderator</option>
                    <option value="Member">Member</option>
                </select>
                <div id="roleWarning"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <div class="status-toggle">
                    <button class="status-btn active-status" id="btnActive" onclick="setStatus('active')">
                        <span class="status-dot-sm dot-green"></span> Active
                    </button>
                    <button class="status-btn inactive-status" id="btnInactive" onclick="setStatus('inactive')" style="opacity:0.5;">
                        <span class="status-dot-sm dot-amber"></span> Inactive
                    </button>
                </div>
                <div id="statusWarning" style="margin-top:8px;"></div>

                <!-- Inactive options — shown only when Inactive is selected -->
                <div id="inactiveOptions" style="display:none;margin-top:12px;">
                    <div class="form-group" style="margin-bottom:10px;">
                        <label class="form-label" style="font-size:0.78rem;">Reason <span style="color:var(--color-text-muted);font-weight:400;">(shown to member on login)</span></label>
                        <textarea class="form-input" id="inactiveReason" rows="3"
                            placeholder="e.g. Violation of community guidelines, missed mandatory event…"
                            style="resize:vertical;font-size:0.84rem;"></textarea>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" style="font-size:0.78rem;">Duration</label>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button class="dur-btn active" data-dur="1day"   onclick="setDuration('1day')">1 Day</button>
                            <button class="dur-btn"        data-dur="1week"  onclick="setDuration('1week')">1 Week</button>
                            <button class="dur-btn"        data-dur="1month" onclick="setDuration('1month')">1 Month</button>
                            <button class="dur-btn"        data-dur="manual" onclick="setDuration('manual')">Until Reactivated</button>
                        </div>
                        <div style="font-size:0.76rem;color:var(--color-text-muted);margin-top:6px;" id="durHint">
                            Account will be auto-reactivated after 1 day.
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
            <button class="btn-save" onclick="saveEdit()"><i class="fas fa-check"></i> Save Changes</button>
        </div>
    </div>
</div>

<!-- ══ CONFIRM EDIT MODAL ══ -->
<div class="modal-overlay" id="confirmEditModal">
    <div class="modal-box">
        <div class="modal-head">
            <h5><i class="fas fa-exclamation-triangle" style="color:#f59e0b;"></i> Confirm Changes</h5>
            <button class="btn-close-modal" onclick="closeModal('confirmEditModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <p style="font-size:0.88rem;color:var(--color-text-secondary);">
                You are about to make the following changes to this member account:
            </p>
            <div class="confirm-detail-box" id="confirmEditDetails"></div>
            <div class="confirm-warning amber" id="confirmEditWarning" style="display:none;">
                <i class="fas fa-triangle-exclamation" style="margin-top:2px;flex-shrink:0;"></i>
                <span id="confirmEditWarningText"></span>
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn-cancel" onclick="closeModal('confirmEditModal')">Cancel</button>
            <button class="btn-save" id="confirmEditBtn"><i class="fas fa-check"></i> Confirm</button>
        </div>
    </div>
</div>

<!-- ══ DELETE MODAL ══ -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box delete-box">
        <div class="delete-modal-body">
            <i class="fas fa-triangle-exclamation delete-icon"></i>
            <h5>Permanently Remove Member?</h5>
            <p>You are about to <strong>permanently delete</strong> <span class="highlight" id="deleteName">this member</span> from the organization.</p>
            <div class="confirm-detail-box" id="deleteDetails"></div>
            <div class="confirm-warning">
                <i class="fas fa-triangle-exclamation" style="margin-top:2px;flex-shrink:0;"></i>
                <span>This action is <strong>irreversible</strong>. All member data, points, and history will be permanently removed from the database.</span>
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn-cancel" onclick="closeModal('deleteModal')">Cancel</button>
            <button class="btn-danger" onclick="confirmDelete()"><i class="fas fa-trash"></i> Delete Permanently</button>
        </div>
    </div>
</div>

<!-- ══ PENDING DETAIL MODAL ══ -->
<div class="pending-detail-overlay" id="pendingDetailModal">
    <div class="pending-detail-box">
        <div class="pdb-head">
            <h5><i class="fas fa-user-clock"></i> Membership Application</h5>
            <button class="pdb-close" onclick="closePendingDetail()"><i class="fas fa-times"></i></button>
        </div>
        <div class="pdb-body">
            <div class="pdb-avatar-row">
                <div class="pdb-avatar" id="pdbAvatar">—</div>
                <div>
                    <div class="pdb-name" id="pdbName">—</div>
                    <div class="pdb-email" id="pdbEmail">—</div>
                </div>
            </div>
            <div class="pdb-fields">
                <div class="pdb-field">
                    <div class="pdb-field-icon"><i class="fas fa-id-card"></i></div>
                    <div>
                        <div class="pdb-field-label">Student Number</div>
                        <div class="pdb-field-value" id="pdbStudentNumber">—</div>
                    </div>
                </div>
                <div class="pdb-field">
                    <div class="pdb-field-icon"><i class="fas fa-envelope"></i></div>
                    <div>
                        <div class="pdb-field-label">Email Address</div>
                        <div class="pdb-field-value" id="pdbEmailFull">—</div>
                    </div>
                </div>
                <div class="pdb-field">
                    <div class="pdb-field-icon"><i class="fas fa-calendar"></i></div>
                    <div>
                        <div class="pdb-field-label">Applied On</div>
                        <div class="pdb-field-value" id="pdbApplied">—</div>
                    </div>
                </div>
            </div>
            <div class="pdb-id-section">
                <div class="pdb-id-section-label"><i class="fas fa-camera" style="margin-right:5px;"></i>Student ID Photo</div>
                <div class="pdb-id-img-wrap" id="pdbIdImgWrap">
                    <div class="pdb-no-id" id="pdbNoId"><i class="fas fa-image" style="margin-right:6px;"></i>No ID image uploaded</div>
                    <img id="pdbIdImg" src="" alt="Student ID" style="display:none;" title="Click to enlarge">
                </div>
            </div>
        </div>
        <div class="pdb-foot">
            <button class="pdb-btn-approve" id="pdbApproveBtn"><i class="fas fa-check" style="margin-right:6px;"></i>Approve</button>
            <button class="pdb-btn-decline" id="pdbDeclineBtn"><i class="fas fa-times" style="margin-right:6px;"></i>Decline</button>
        </div>
    </div>
</div>

<!-- ══ REASON DETAIL MODAL ══ -->
<div class="modal-overlay" id="reasonModal">
    <div class="modal-box" style="max-width:440px;">
        <div class="modal-head">
            <h5><i class="fas fa-info-circle" style="color:#f59e0b;"></i> Inactivity Details</h5>
            <button class="btn-close-modal" onclick="closeModal('reasonModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--color-text-muted);margin-bottom:8px;">
                <i class="fas fa-user-slash" style="margin-right:4px;"></i> Member
            </div>
            <div style="font-size:0.92rem;font-weight:600;color:var(--color-text-primary);margin-bottom:16px;" id="rdMemberName">—</div>
            <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#f59e0b;margin-bottom:6px;">
                <i class="fas fa-comment-alt"></i> Reason
            </div>
            <div class="reason-detail-box" id="rdReason">No reason provided.</div>
            <div class="until-box" id="rdUntil" style="display:none;">
                <i class="fas fa-clock" style="margin-right:5px;"></i>
                <span id="rdUntilText"></span>
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn-cancel" onclick="closeModal('reasonModal')">Close</button>
        </div>
    </div>
</div>

<!-- ── Decline Registration Request Modal ── -->
<div class="modal-overlay" id="declineReasonModal">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-head">
            <h5><i class="fas fa-times-circle" style="color:#ef4444;"></i> Decline Registration</h5>
            <button class="btn-close-modal" onclick="closeModal('declineReasonModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <p style="font-size:0.88rem;color:var(--color-text-secondary);margin-bottom:14px;">
                You are declining the registration of <strong id="declineMemberName">this member</strong>.
                A reason will be sent to their email. They will also be informed that they may re-register.
            </p>
            <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:8px;">
                Quick Reasons
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;" id="declineQuickReasons">
                <button class="decline-reason-chip" onclick="selectDeclineReason('Your submitted photo ID is not clear or readable. Please resubmit with a clearer image.')">Photo not readable</button>
                <button class="decline-reason-chip" onclick="selectDeclineReason('Your credentials do not match our records. Please verify your student number and full name.')">Credentials don\'t match</button>
                <button class="decline-reason-chip" onclick="selectDeclineReason('Your registration form has incomplete or missing information. Please fill in all required fields.')">Incomplete information</button>
                <button class="decline-reason-chip" onclick="selectDeclineReason('The ID you submitted does not appear to be a valid school ID.')">Invalid school ID</button>
                <button class="decline-reason-chip" onclick="selectDeclineReason('Your submitted documents could not be verified at this time.')">Documents unverifiable</button>
            </div>
            <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:6px;">
                Reason <span style="color:#ef4444;">*</span>
            </div>
            <textarea id="declineReasonText"
                placeholder="Type a reason here, or select one above…"
                style="width:100%;min-height:90px;padding:10px;border-radius:8px;border:1px solid var(--color-border);background:var(--color-bg-secondary);color:var(--color-text-primary);font-size:0.88rem;resize:vertical;box-sizing:border-box;"></textarea>
            <p style="font-size:0.76rem;color:var(--color-text-muted);margin-top:6px;">
                <i class="fas fa-info-circle"></i> The member will be notified by email and informed they may re-register.
            </p>
        </div>
        <div class="modal-foot">
            <button class="btn-cancel" onclick="closeModal('declineReasonModal')">Cancel</button>
            <button class="pdb-btn-decline" id="declineReasonConfirmBtn" onclick="confirmDeclineMember()">
                <i class="fas fa-times" style="margin-right:6px;"></i>Confirm Decline
            </button>
        </div>
    </div>
</div>

<!-- ── Decline Renewal Modal ── -->
<div class="modal-overlay" id="declineRenewalModal">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-head">
            <h5><i class="fas fa-times-circle" style="color:#ef4444;"></i> Decline Renewal</h5>
            <button class="btn-close-modal" onclick="closeModal('declineRenewalModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <p style="font-size:0.88rem;color:var(--color-text-secondary);margin-bottom:14px;">
                You are declining the renewal request of <strong id="declineRenewalMemberName">this member</strong>.
                A reason will be sent to their email. They will also be informed that they may re-submit their renewal.
            </p>
            <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:8px;">
                Quick Reasons
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;">
                <button class="decline-reason-chip" onclick="selectRenewalReason('Your submitted photo ID is not clear or readable. Please resubmit with a clearer image.')">Photo not readable</button>
                <button class="decline-reason-chip" onclick="selectRenewalReason('Your credentials do not match our records. Please verify your student number and full name.')">Credentials don\'t match</button>
                <button class="decline-reason-chip" onclick="selectRenewalReason('Your renewal form has incomplete or missing information.')">Incomplete information</button>
                <button class="decline-reason-chip" onclick="selectRenewalReason('The ID you submitted does not appear to be a valid school ID.')">Invalid school ID</button>
                <button class="decline-reason-chip" onclick="selectRenewalReason('Your submitted documents could not be verified at this time.')">Documents unverifiable</button>
            </div>
            <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:6px;">
                Reason <span style="color:#ef4444;">*</span>
            </div>
            <textarea id="declineRenewalReasonText"
                placeholder="Type a reason here, or select one above…"
                style="width:100%;min-height:90px;padding:10px;border-radius:8px;border:1px solid var(--color-border);background:var(--color-bg-secondary);color:var(--color-text-primary);font-size:0.88rem;resize:vertical;box-sizing:border-box;"></textarea>
            <p style="font-size:0.76rem;color:var(--color-text-muted);margin-top:6px;">
                <i class="fas fa-info-circle"></i> The member will be notified by email and may re-submit their renewal.
            </p>
        </div>
        <div class="modal-foot">
            <button class="btn-cancel" onclick="closeModal('declineRenewalModal')">Cancel</button>
            <button class="pdb-btn-decline" id="declineRenewalConfirmBtn" onclick="confirmDeclineRenewal()">
                <i class="fas fa-times" style="margin-right:6px;"></i>Confirm Decline
            </button>
        </div>
    </div>
</div>

<!-- ══ REGISTRATION INFO MODAL ══ -->
<div class="modal-overlay" id="regInfoModal">
    <div class="modal-box" style="max-width:540px;">
        <div class="modal-head">
            <h5><i class="fas fa-id-card"></i> Registration Info</h5>
            <button class="btn-close-modal" onclick="closeModal('regInfoModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;">
                <div class="profile-avatar-lg" id="riAvatar" style="width:54px;height:54px;font-size:1.1rem;">—</div>
                <div>
                    <div style="font-size:1rem;font-weight:700;color:var(--color-text-primary);" id="riName">—</div>
                    <div style="font-size:0.82rem;color:var(--color-text-muted);" id="riEmail">—</div>
                </div>
            </div>
            <div class="reg-info-grid" id="riGrid"></div>
            <div id="riIdCard" style="display:none;margin-top:16px;">
                <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:var(--color-text-muted);margin-bottom:8px;">
                    <i class="fas fa-id-card"></i> Student ID Photo
                </div>
                <img id="riIdImg" src="" alt="Student ID"
                     style="max-width:100%;max-height:280px;border-radius:10px;border:1px solid var(--color-border);object-fit:contain;cursor:pointer;"
                     title="Click to enlarge" onclick="openIdLightbox(this.src)">
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn-cancel" onclick="closeModal('regInfoModal')">Close</button>
        </div>
    </div>
</div>

<!-- ══ ID IMAGE LIGHTBOX ══ -->
<div class="id-modal-overlay" id="idLightbox" onclick="closeIdLightbox()">
    <div class="id-modal-box" onclick="event.stopPropagation()">
        <button class="id-modal-close" onclick="closeIdLightbox()"><i class="fas fa-times"></i></button>
        <img id="idLightboxImg" src="" alt="Student ID">
    </div>
</div>

<!-- ══ TOAST ══ -->
<div class="toast-wrap" id="toastWrap"></div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="navbar.js"></script>
<script>
const API = '../api/member_manage_api.php';

/* ── State ── */
let allMembers    = [];
let pendingList   = [];
let allInactive   = [];
let allRenewals   = [];
let allAuditRows  = [];
let editingId     = null;
let editingMember = null;
let deletingId    = null;
let deletingName  = '';
let currentStatus = 'active';
let csrfToken     = '';
let pendingEditPayload = null;

/* ── Page switcher ── */
const PAGES = ['page-list', 'page-detail'];
function showPage(id) {
    PAGES.forEach(p => {
        const el = document.getElementById(p);
        if (!el) return;
        el.style.display = (p === id) ? '' : 'none';
    });
    window.scrollTo(0, 0);
}

/* ── Tab switcher ── */
document.querySelectorAll('.mm-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.mm-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.mm-tab-panel').forEach(p => p.classList.remove('active'));
        tab.classList.add('active');
        document.getElementById(tab.dataset.tab).classList.add('active');
        if (tab.dataset.tab === 'tab-audit')    loadAuditLog();
        if (tab.dataset.tab === 'tab-inactive') loadInactiveMembers();
        if (tab.dataset.tab === 'tab-renewals') { loadRenewals(); loadDeadline(); }
    });
});

/* ── Audit log ── */
let auditOffset = 0;
const AUDIT_LIMIT = 25;
let auditTotal  = 0;
let auditLoaded = false;

async function loadAuditLog() {
    const tbody = document.getElementById('auditBody');
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:2rem;"><i class="fas fa-spinner fa-spin"></i> Loading…</td></tr>';

    const d = await apiPost({ action: 'get_audit_log', limit: AUDIT_LIMIT, offset: auditOffset });
    if (!d) return;
    if (!d.success) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:2rem;color:#ef4444;">Failed to load audit log.</td></tr>';
        return;
    }

    auditTotal  = d.total;
    auditLoaded = true;
    allAuditRows = d.log;
    tbody.innerHTML = '';

    if (!d.log.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--color-text-secondary);">No audit entries yet.</td></tr>';
        return;
    }

    const actionStyle = {
        approve_member: 'background:#d1fae5;color:#065f46',
        decline_member: 'background:#fee2e2;color:#991b1b',
        delete_member:  'background:#fee2e2;color:#991b1b',
        update_member:  'background:#dbeafe;color:#1e40af',
    };

    d.log.forEach(entry => {
        const tr = document.createElement('tr');

        const whenTd   = document.createElement('td');
        const adminTd  = document.createElement('td');
        const actionTd = document.createElement('td');
        const targetTd = document.createElement('td');
        const detailTd = document.createElement('td');
        const ipTd     = document.createElement('td');

        whenTd.textContent   = fmtDate(entry.created_at);
        adminTd.textContent  = toText(entry.admin_name);
        targetTd.textContent = toText(entry.target_name || '—');
        detailTd.textContent = toText(entry.detail);
        detailTd.style.cssText = 'font-size:0.82rem;max-width:260px;white-space:normal;';
        ipTd.textContent     = toText(entry.ip || '—');
        ipTd.style.fontSize  = '0.8rem';

        const badge = document.createElement('span');
        badge.textContent = toText(entry.action).replace(/_/g, ' ');
        badge.style.cssText = `display:inline-block;padding:2px 8px;border-radius:99px;font-size:0.78rem;font-weight:600;
            ${actionStyle[entry.action] ?? 'background:#f3f4f6;color:#374151'}`;
        actionTd.appendChild(badge);

        tr.append(whenTd, adminTd, actionTd, targetTd, detailTd, ipTd);
        tbody.appendChild(tr);
    });

    const page       = Math.floor(auditOffset / AUDIT_LIMIT) + 1;
    const totalPages = Math.ceil(auditTotal / AUDIT_LIMIT) || 1;
    document.getElementById('auditPageInfo').textContent = `Page ${page} of ${totalPages} (${auditTotal} entries)`;
    document.getElementById('auditPrev').disabled = auditOffset === 0;
    document.getElementById('auditNext').disabled = (auditOffset + AUDIT_LIMIT) >= auditTotal;
}

function auditPage(dir) {
    auditOffset = Math.max(0, auditOffset + dir * AUDIT_LIMIT);
    loadAuditLog();
}

function filterAudit() {
    const q = (document.getElementById('auditSearch')?.value || '').toLowerCase();
    const tbody = document.getElementById('auditBody');
    if (!tbody) return;
    const list = q ? allAuditRows.filter(e =>
        (e.admin_name  || '').toLowerCase().includes(q) ||
        (e.target_name || '').toLowerCase().includes(q) ||
        (e.action      || '').toLowerCase().includes(q) ||
        (e.detail      || '').toLowerCase().includes(q)
    ) : allAuditRows;
    if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--color-text-secondary);">No results found.</td></tr>';
        return;
    }
    const actionStyle = {
        approve_member: 'background:#d1fae5;color:#065f46',
        decline_member: 'background:#fee2e2;color:#991b1b',
        delete_member:  'background:#fee2e2;color:#991b1b',
        update_member:  'background:#dbeafe;color:#1e40af',
    };
    tbody.innerHTML = '';
    list.forEach(entry => {
        const tr = document.createElement('tr');
        const whenTd   = document.createElement('td');
        const adminTd  = document.createElement('td');
        const actionTd = document.createElement('td');
        const targetTd = document.createElement('td');
        const detailTd = document.createElement('td');
        const ipTd     = document.createElement('td');
        whenTd.textContent   = fmtDate(entry.created_at);
        adminTd.textContent  = toText(entry.admin_name);
        targetTd.textContent = toText(entry.target_name || '—');
        detailTd.textContent = toText(entry.detail);
        detailTd.style.cssText = 'font-size:0.82rem;max-width:260px;white-space:normal;';
        ipTd.textContent    = toText(entry.ip || '—');
        ipTd.style.fontSize = '0.8rem';
        const badge = document.createElement('span');
        badge.textContent = toText(entry.action).replace(/_/g, ' ');
        badge.style.cssText = `display:inline-block;padding:2px 8px;border-radius:99px;font-size:0.78rem;font-weight:600;${actionStyle[entry.action] ?? 'background:#f3f4f6;color:#374151'}`;
        actionTd.appendChild(badge);
        tr.append(whenTd, adminTd, actionTd, targetTd, detailTd, ipTd);
        tbody.appendChild(tr);
    });
}

/* ── Notifications ── */
async function loadNotifications() {
    const d = await apiPost({ action: 'get_notifications', limit: 20 });
    if (!d || !d.success) return;

    const countEl = document.getElementById('notifBellCount');
    const listEl  = document.getElementById('notifList');

    if (d.unread > 0) {
        countEl.textContent = d.unread > 99 ? '99+' : d.unread;
        countEl.classList.remove('hidden');
    } else {
        countEl.classList.add('hidden');
    }

    listEl.innerHTML = '';
    if (!d.notifications.length) {
        listEl.innerHTML = '<div class="notif-empty"><i class="fas fa-bell-slash"></i><br>No notifications</div>';
        return;
    }

    d.notifications.forEach(n => {
        const item = document.createElement('div');
        item.className = 'notif-item' + (n.is_read == 0 ? ' unread' : '');

        const typeIcon = { warning:'fa-exclamation-triangle', danger:'fa-times-circle', info:'fa-info-circle' }[n.type] || 'fa-bell';
        const typeColor = { warning:'#f59e0b', danger:'#ef4444', info:'#6366f1' }[n.type] || '#6366f1';

        const title = document.createElement('div');
        title.className = 'notif-item-title';
        title.innerHTML = `<i class="fas ${typeIcon}" style="color:${typeColor};margin-right:6px;font-size:0.75rem;"></i>`;
        title.appendChild(document.createTextNode(toText(n.title)));

        const msg = document.createElement('div');
        msg.className = 'notif-item-msg';
        msg.textContent = toText(n.message);

        const time = document.createElement('div');
        time.className = 'notif-item-time';
        time.textContent = fmtDate(n.created_at);

        item.append(title, msg, time);
        listEl.appendChild(item);
    });
}

document.getElementById('notifBellBtn').addEventListener('click', e => {
    e.stopPropagation();
    document.getElementById('notifDropdown').classList.toggle('open');
});
document.addEventListener('click', () => {
    document.getElementById('notifDropdown').classList.remove('open');
});
document.getElementById('notifMarkAll').addEventListener('click', async e => {
    e.stopPropagation();
    await apiPost({ action: 'mark_notifications_read', ids: 'all' });
    document.getElementById('notifBellCount').classList.add('hidden');
    document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
});

/* ── Init ── */
document.addEventListener('DOMContentLoaded', () => {
    const metaToken = document.querySelector('meta[name="csrf-token"]');
    if (metaToken) csrfToken = metaToken.content;

    const role   = document.querySelector('meta[name="member-role"]')?.content   || '';
    const name   = document.querySelector('meta[name="member-name"]')?.content   || '';
    // ADDED:
    const avatar = document.querySelector('meta[name="member-avatar"]')?.content || '';
    const ini    = initials(name);

    document.querySelector('.user-name').textContent       = name;
    document.querySelector('.user-pts').textContent        = role.charAt(0).toUpperCase() + role.slice(1);
    document.querySelector('.header-username').textContent = name;

    // ADDED: sidebar avatar
    setAvatarEl(
        document.getElementById('sidebarAvatarImg'),
        document.getElementById('sidebarAvatarIni'),
        avatar, ini
    );
    // ADDED: header avatar
    setAvatarEl(
        document.getElementById('headerAvatarImg'),
        document.getElementById('headerAvatarIni'),
        avatar, ini
    );

    loadStats();
    loadPending();
    loadMembers();
    loadNotifications();

    setInterval(loadNotifications, 60000);

    document.getElementById('btnAddMember').addEventListener('click', () => {
        alert('Add member modal coming soon');
    });
});

function toText(str) { return String(str ?? ''); }
function initials(name) { return toText(name||'?').split(' ').slice(0,2).map(w=>w[0]).join('').toUpperCase(); }
// ADDED: show photo in .s-avatar, fall back to initials span
function setAvatarEl(imgEl, iniEl, url, ini) {
    if (!imgEl || !iniEl) return;
    if (url) {
        imgEl.src = url; imgEl.style.display = 'block'; iniEl.style.display = 'none';
    } else {
        imgEl.src = ''; imgEl.style.display = 'none';
        iniEl.textContent = ini; iniEl.style.display = 'flex';
    }
}
function fmtDate(dt) {
    if (!dt) return '—';
    return new Date(dt).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});
}

function post(body) {
    return fetch(API, {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-Token':csrfToken},
        credentials:'include',
        body:JSON.stringify(body),
    }).then(r => r.json());
}

async function apiPost(body) {
    try {
        const d = await post(body);
        if (!d.success && d.message === 'Unauthorized.') {
            showToast('danger','fas fa-lock','Session Expired','Redirecting to login…');
            setTimeout(() => { window.location.href = '../log_in.php'; }, 1500);
            return null;
        }
        return d;
    } catch (err) {
        showToast('danger','fas fa-wifi','Network Error','Could not reach the server. Please try again.');
        return null;
    }
}

/* ── Stats ── */
async function loadStats() {
    const d = await apiPost({ action: 'get_stats' });
    if (!d || !d.success) return;

    document.getElementById('statTotal').textContent    = Number(d.total).toLocaleString();
    document.getElementById('statActive').textContent   = Number(d.active).toLocaleString();
    document.getElementById('statInactive').textContent = Number(d.inactive).toLocaleString();
    document.getElementById('statMonth').textContent    = d.month;

    const pct = d.total > 0 ? Math.round((d.active/d.total)*100) : 0;
    const monthChangeEl = document.getElementById('statMonthChange');
    monthChangeEl.textContent = '';
    const arrowIcon = document.createElement('i');
    arrowIcon.className = 'fas fa-arrow-up';
    monthChangeEl.appendChild(arrowIcon);
    monthChangeEl.appendChild(document.createTextNode(` +${d.month} this month`));
    document.getElementById('statActivePct').textContent   = `${pct}% of total`;
    document.getElementById('statInactivePct').textContent = `${d.total>0?Math.round((d.inactive/d.total)*100):0}% of total`;
    const pendingEl = document.getElementById('statPending');
    pendingEl.textContent = '';
    const clockIcon = document.createElement('i');
    clockIcon.className = 'fas fa-clock';
    pendingEl.appendChild(clockIcon);
    pendingEl.appendChild(document.createTextNode(` ${d.pending} pending review`));
}

/* ── Pending requests ── */
/* ── Pending detail modal ── */
let pendingDetailId = null;
 
function openPendingDetail(m) {
    pendingDetailId = m.id;
    document.getElementById('pdbAvatar').textContent      = initials(m.full_name);
    document.getElementById('pdbName').textContent        = toText(m.full_name);
    document.getElementById('pdbEmail').textContent       = toText(m.email);
    document.getElementById('pdbEmailFull').textContent   = toText(m.email);
    document.getElementById('pdbStudentNumber').textContent = toText(m.student_number || '—');
    document.getElementById('pdbApplied').textContent     = fmtDate(m.created_at);
 
    const img   = document.getElementById('pdbIdImg');
    const noId  = document.getElementById('pdbNoId');
    if (m.id_image_path) {
        img.src          = m.id_image_path;
        img.style.display = 'block';
        noId.style.display = 'none';
        img.onclick = () => openIdLightbox(m.id_image_path);
    } else {
        img.src           = '';
        img.style.display = 'none';
        noId.style.display = 'block';
        img.onclick = null;
    }
 
    document.getElementById('pdbApproveBtn').onclick = () => {
        closePendingDetail();
        handleRequest(m.id, 'approve');
    };
    document.getElementById('pdbDeclineBtn').onclick = () => {
        closePendingDetail();
        handleRequest(m.id, 'decline');
    };
 
    document.getElementById('pendingDetailModal').classList.add('open');
    document.body.classList.add('modal-open');
}
 
function closePendingDetail() {
    document.getElementById('pendingDetailModal').classList.remove('open');
    document.body.classList.remove('modal-open');
    pendingDetailId = null;
}
 
document.getElementById('pendingDetailModal').addEventListener('click', function(e) {
    if (e.target === this) closePendingDetail();
});
 
async function loadPending() {
    const d = await apiPost({ action: 'get_pending' });
    if (!d || !d.success) return;
    pendingList = d.pending;
 
    const count = pendingList.length;
    document.getElementById('totalCount').textContent = count;
    document.getElementById('notifBadge').textContent = count;
    document.getElementById('newPill').textContent    = count + ' new';
 
    const newPill    = document.getElementById('newPill');
    const notifBadge = document.getElementById('notifBadge');
    if (count === 0) {
        newPill.classList.add('hidden');
        notifBadge.classList.add('hidden');
    } else {
        newPill.classList.remove('hidden');
        notifBadge.classList.remove('hidden');
    }
 
    const mrcBody = document.getElementById('mrcBody');
    mrcBody.querySelectorAll('.request-row').forEach(r => r.remove());
    const footer = mrcBody.querySelector('.mrc-footer');
 
    if (count === 0) {
        const empty = document.createElement('div');
        empty.className = 'request-row';
        empty.style.cssText = 'text-align:center;padding:1.5rem;color:var(--color-text-secondary);font-size:0.88rem;';
        empty.innerHTML = '<i class="fas fa-inbox" style="margin-right:6px;"></i>No pending requests.';
        mrcBody.insertBefore(empty, footer);
        return;
    }
 
    pendingList.forEach(m => {
        const row = document.createElement('div');
        row.className = 'request-row is-new';
        row.id = 'req-' + m.id;
        row.style.cursor = 'pointer';
 
        const avatarEl = document.createElement('div');
        avatarEl.className = 'req-avatar';
        avatarEl.textContent = initials(m.full_name);
 
        const infoEl  = document.createElement('div');
        infoEl.className = 'req-info';
        infoEl.style.flex = '1';
 
        const nameEl = document.createElement('div');
        nameEl.className = 'req-name';
        nameEl.textContent = toText(m.full_name);
 
        const metaEl = document.createElement('div');
        metaEl.className = 'req-meta';
 
        const emailSpan = document.createElement('span');
        emailSpan.className = 'req-email';
        emailSpan.textContent = toText(m.email);
 
        const detailSpan = document.createElement('span');
        detailSpan.className = 'req-detail';
        const clockEl = document.createElement('i');
        clockEl.className = 'fas fa-clock';
        detailSpan.appendChild(clockEl);
        detailSpan.appendChild(document.createTextNode(` Applied ${fmtDate(m.created_at)}`));
 
        metaEl.appendChild(emailSpan);
        metaEl.appendChild(detailSpan);
        infoEl.appendChild(nameEl);
        infoEl.appendChild(metaEl);
 
        /* ID thumbnail */
        if (m.id_image_path) {
            const thumbWrap = document.createElement('div');
            thumbWrap.className = 'req-id-thumb-wrap';
            const thumb = document.createElement('img');
            thumb.src   = m.id_image_path;
            thumb.alt   = 'Student ID';
            thumb.className = 'id-thumb';
            thumb.title = 'Click to view full ID';
            thumb.addEventListener('click', (e) => {
                e.stopPropagation();
                openIdLightbox(m.id_image_path);
            });
            thumbWrap.appendChild(thumb);
            infoEl.appendChild(thumbWrap);
        }
 
        const newTag = document.createElement('span');
        newTag.className = 'req-new-tag';
        newTag.innerHTML = '<i class="fas fa-circle" style="font-size:5px;"></i> New';
 
        const actionsEl = document.createElement('div');
        actionsEl.className = 'req-actions';
 
        const approveBtn = document.createElement('button');
        approveBtn.className = 'btn-approve';
        approveBtn.innerHTML = '<i class="fas fa-check"></i> Approve';
        approveBtn.addEventListener('click', (e) => { e.stopPropagation(); handleRequest(m.id, 'approve'); });
 
        const declineBtn = document.createElement('button');
        declineBtn.className = 'btn-decline';
        declineBtn.innerHTML = '<i class="fas fa-times"></i> Decline';
        declineBtn.addEventListener('click', (e) => { e.stopPropagation(); handleRequest(m.id, 'decline'); });
 
        actionsEl.appendChild(approveBtn);
        actionsEl.appendChild(declineBtn);
 
        /* clicking anywhere on the row (not the buttons) opens the detail modal */
        row.addEventListener('click', () => openPendingDetail(m));
 
        row.appendChild(avatarEl);
        row.appendChild(infoEl);
        row.appendChild(newTag);
        row.appendChild(actionsEl);
        mrcBody.insertBefore(row, footer);
    });
}

async function handleRequest(id, action) {
    if (action === 'decline') {
        // Open decline reason modal instead of immediate action
        const member = pendingList.find(m => m.id === id);
        document.getElementById('declineMemberName').textContent = member?.full_name || 'this member';
        document.getElementById('declineReasonText').value = '';
        document.querySelectorAll('.decline-reason-chip').forEach(c => c.classList.remove('selected'));
        document.getElementById('declineReasonModal')._pendingId = id;
        document.getElementById('declineReasonModal').classList.add('active');
        return;
    }
    // approve
    const apiAction = 'approve_member';
    const d = await apiPost({ action: apiAction, id });
    if (!d) return;
    if (!d.success) {
        showToast('danger','fas fa-times-circle','Error','Action failed. Please try again.');
        return;
    }
    const row = document.getElementById('req-' + id);
    if (row) {
        row.style.transition = 'opacity 0.3s, transform 0.3s';
        row.style.opacity    = '0';
        row.style.transform  = 'translateX(20px)';
        setTimeout(() => { loadPending(); loadMembers(); loadStats(); }, 300);
    }
    showToast('success','fas fa-check-circle','Member Approved','Member has been approved successfully.');
}

// Pre-fill quick reason chip text into the textarea
function selectDeclineReason(text) {
    document.getElementById('declineReasonText').value = text;
    document.querySelectorAll('#declineReasonModal .decline-reason-chip').forEach(c => c.classList.remove('selected'));
    event.target.classList.add('selected');
}

function selectRenewalReason(text) {
    document.getElementById('declineRenewalReasonText').value = text;
    document.querySelectorAll('#declineRenewalModal .decline-reason-chip').forEach(c => c.classList.remove('selected'));
    event.target.classList.add('selected');
}

async function confirmDeclineMember() {
    const modal = document.getElementById('declineReasonModal');
    const id     = modal._pendingId;
    const reason = document.getElementById('declineReasonText').value.trim();
    if (!reason) {
        showToast('danger','fas fa-exclamation-circle','Reason Required','Please provide a reason for declining.');
        return;
    }
    const btn = document.getElementById('declineReasonConfirmBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:6px;"></i>Declining…';

    const d = await apiPost({ action: 'decline_member', id, reason });
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-times" style="margin-right:6px;"></i>Confirm Decline';
    closeModal('declineReasonModal');

    if (!d || !d.success) {
        showToast('danger','fas fa-times-circle','Error','Failed to decline. Please try again.');
        return;
    }
    const row = document.getElementById('req-' + id);
    if (row) {
        row.style.transition = 'opacity 0.3s, transform 0.3s';
        row.style.opacity    = '0';
        row.style.transform  = 'translateX(20px)';
        setTimeout(() => { loadPending(); loadMembers(); loadStats(); }, 300);
    }
    showToast('danger','fas fa-times-circle','Request Declined','The request has been declined and the member notified.');
}

document.getElementById('btnMarkAll').addEventListener('click', () => {
    document.querySelectorAll('.req-new-tag').forEach(t => t.remove());
    document.querySelectorAll('.request-row.is-new').forEach(r => r.classList.remove('is-new'));
    document.getElementById('newPill').classList.add('hidden');
    document.getElementById('notifBadge').classList.add('hidden');
});

/* ── Members table ── */
async function loadMembers() {
    const d = await apiPost({ action: 'get_members' });
    if (!d) return;
    if (!d.success) {
        document.getElementById('membersBody').innerHTML =
            '<tr><td colspan="7" style="text-align:center;padding:2rem;color:#ef4444;">Failed to load members.</td></tr>';
        document.getElementById('staffBody').innerHTML =
            '<tr><td colspan="7" style="text-align:center;padding:2rem;color:#ef4444;">Failed to load staff.</td></tr>';
        return;
    }
    const sorted = [...d.members].sort((a,b) => new Date(a.created_at) - new Date(b.created_at));

    // Pre-compute rank for every Member based on total_points (descending).
    // Rank is stored as m.rank (1-based) on the object itself so that
    // filtering/searching never re-ranks by position in a smaller subset.
    const regularSorted = sorted
        .filter(m => m.role === 'Member')
        .sort((a, b) => (Number(b.total_points) || 0) - (Number(a.total_points) || 0));
    regularSorted.forEach((m, i) => { m.rank = i + 1; });

    allMembers = sorted;
    renderSplit(sorted);
}

// FIX: ranks are pre-computed from the FULL member list sorted by points,
// then stored as m.rank on each object. This means searching/filtering never
// resets someone to #1 just because they're alone in the filtered results.
function renderSplit(members) {
    const staff   = members.filter(m => m.role === 'Admin' || m.role === 'Moderator');
    const regular = members.filter(m => m.role === 'Member');
    renderTable(staff,   'staffBody',   true);
    renderCards(staff,   'staffCards',  true);
    renderTable(regular, 'membersBody', false);
    renderCards(regular, 'memberCards', false);
}

function rankBadge(rank) {
    // rank is 1-based (1 = highest points)
    if (rank===1)  return '<span class="rank-badge rank-1">🥇 #1</span>';
    if (rank===2)  return '<span class="rank-badge rank-2">🥈 #2</span>';
    if (rank===3)  return '<span class="rank-badge rank-3">🥉 #3</span>';
    if (rank<=10)  return `<span class="rank-badge rank-top">#${rank}</span>`;
    return `<span class="rank-badge rank-other">#${rank}</span>`;
}

function roleBadge(role) {
    const r   = (role||'Member').toLowerCase();
    const cls = r==='admin'?'badge-admin':r==='moderator'?'badge-moderator':'badge-member';
    const safe = toText(role||'Member').replace(/[<>"'&]/g,c=>({'<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','&':'&amp;'}[c]));
    return `<span class="badge lb-badge ${cls}">${safe}</span>`;
}

function renderTable(members, tbodyId, isStaff) {
    const tbody = document.getElementById(tbodyId);
    if (!members.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--color-text-secondary);">No members found.</td></tr>';
        return;
    }
    tbody.innerHTML = '';
    members.forEach((m, i) => {
        const statusCls   = m.status==='active'?'status-active':'status-inactive';
        const statusLabel = m.status.charAt(0).toUpperCase()+m.status.slice(1);
        const tr = document.createElement('tr');

        const memberCell = document.createElement('td');
        memberCell.innerHTML = `
            <div class="member-cell">
                <div class="member-avatar">${initials(m.full_name)}</div>
                <div>
                    <div class="member-name"></div>
                    <div class="member-email"></div>
                </div>
            </div>`;
        memberCell.querySelector('.member-name').textContent  = toText(m.full_name);
        memberCell.querySelector('.member-email').textContent = toText(m.email);

        tr.appendChild(memberCell);
        tr.insertAdjacentHTML('beforeend', `
            <td>${roleBadge(m.role)}</td>
            <td>${isStaff ? '<span class="points-value">—</span>' : rankBadge(m.rank)}</td>
            <td><span class="points-value">${isStaff ? '—' : (m.total_points ?? '—')}</span></td>
            <td><span class="status-dot ${statusCls}">${statusLabel}</span></td>
            <td><span class="joined-date">${fmtDate(m.created_at)}</span></td>`);

        const actionsTd = document.createElement('td');
        actionsTd.innerHTML = `
            <div class="action-btns">
                <button class="btn-icon view"   title="View"><i class="fas fa-eye"></i></button>
                <button class="btn-icon edit"   title="Edit"><i class="fas fa-pen"></i></button>
                <button class="btn-icon danger" title="Remove"><i class="fas fa-trash"></i></button>
            </div>`;
        actionsTd.querySelector('.view').addEventListener('click',   () => openRegInfo(m));
        actionsTd.querySelector('.edit').addEventListener('click',   () => openEditModal(m));
        actionsTd.querySelector('.danger').addEventListener('click', () => openDeleteModal(m.id, m.full_name, m.email, m.role, m.status));
        tr.appendChild(actionsTd);
        tbody.appendChild(tr);
    });
}

function renderCards(members, wrapId, isStaff) {
    const wrap = document.getElementById(wrapId);
    wrap.innerHTML = '';
    members.forEach((m, i) => {
        const statusCls   = m.status==='active'?'status-active':'status-inactive';
        const statusLabel = m.status.charAt(0).toUpperCase()+m.status.slice(1);
        const card = document.createElement('div');
        card.className = 'member-card';
        card.innerHTML = `
            <div class="mc-top">
                <div class="member-avatar"></div>
                <div class="mc-info">
                    <div class="mc-name"></div>
                    <div class="mc-email"></div>
                    <div class="mc-badges">${roleBadge(m.role)} ${isStaff ? '<span class="points-value">—</span>' : rankBadge(m.rank)}</div>
                </div>
            </div>
            <div class="mc-row"><span class="mc-label">Points</span><span class="points-value">${isStaff ? '—' : (m.total_points ?? '—')}</span></div>
            <div class="mc-row"><span class="mc-label">Status</span><span class="status-dot ${statusCls}">${statusLabel}</span></div>
            <div class="mc-row"><span class="mc-label">Joined</span><span class="joined-date">${fmtDate(m.created_at)}</span></div>
            <div class="mc-actions">
                <button class="btn-icon view"><i class="fas fa-eye"></i></button>
                <button class="btn-icon edit"><i class="fas fa-pen"></i></button>
                <button class="btn-icon danger"><i class="fas fa-trash"></i></button>
            </div>`;
        card.querySelector('.member-avatar').textContent = initials(m.full_name);
        card.querySelector('.mc-name').textContent       = toText(m.full_name);
        card.querySelector('.mc-email').textContent      = toText(m.email);
        card.querySelector('.view').addEventListener('click',   () => openRegInfo(m));
        card.querySelector('.edit').addEventListener('click',   () => openEditModal(m));
        card.querySelector('.danger').addEventListener('click', () => openDeleteModal(m.id, m.full_name, m.email, m.role, m.status));
        wrap.appendChild(card);
    });
}

/* ── Filter ── */
function filterMembers() {
    const q      = document.getElementById('memberSearch').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const role   = document.getElementById('roleFilter').value;
    const filtered = allMembers.filter(m =>
        (m.full_name.toLowerCase().includes(q) || m.email.toLowerCase().includes(q)) &&
        (status==='' || m.status===status) &&
        (role===''   || (m.role||'Member')===role)
    );
    renderSplit(filtered);
}

/* ── Sort ── */
function sortMembers(field, dir) {
    const sorted = [...allMembers].sort((a,b) => {
        let va, vb;
        if (field==='name') { va=(a.full_name||'').toLowerCase(); vb=(b.full_name||'').toLowerCase(); }
        else { va=new Date(a.created_at||0); vb=new Date(b.created_at||0); }
        if (va<vb) return dir==='asc'?-1:1;
        if (va>vb) return dir==='asc'?1:-1;
        return 0;
    });
    renderSplit(sorted);
}

document.getElementById('sortToggle').addEventListener('click', e => {
    e.stopPropagation();
    document.getElementById('sortPanel').classList.toggle('open');
    document.getElementById('sortToggle').classList.toggle('active');
});
document.addEventListener('click', () => {
    document.getElementById('sortPanel').classList.remove('open');
    document.getElementById('sortToggle').classList.remove('active');
});

/* ── Accordion ── */
var mrcOpen = false;
document.getElementById('mrcToggle').addEventListener('click', () => {
    mrcOpen = !mrcOpen;
    document.getElementById('mrcBody').classList.toggle('open', mrcOpen);
    document.getElementById('mrcChevron').classList.toggle('open', mrcOpen);
});

/* ── ID image lightbox ── */
function openIdLightbox(path) {
    document.getElementById('idLightboxImg').src = path;
    document.getElementById('idLightbox').classList.add('open');
}
function closeIdLightbox() {
    document.getElementById('idLightbox').classList.remove('open');
    document.getElementById('idLightboxImg').src = '';
}
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeIdLightbox();
});

/* ── Detail view ── */
function viewMember(id) {
    const m = allMembers.find(x => x.id == id);
    if (!m) return;
    document.getElementById('detailAvatar').textContent    = initials(m.full_name);
    document.getElementById('detailName').textContent      = toText(m.full_name);
    document.getElementById('detailEmail').textContent     = toText(m.email);
    document.getElementById('detailEmailFull').textContent = toText(m.email);
    document.getElementById('detailId').textContent        = '#' + m.id;
    document.getElementById('detailRole').textContent      = toText(m.role||'Member');
    document.getElementById('detailStatus').textContent    = m.status.charAt(0).toUpperCase()+m.status.slice(1);
    document.getElementById('detailSince').textContent     = fmtDate(m.created_at);
    const statusCls = m.status==='active'?'status-active':'status-inactive';
    document.getElementById('detailBadges').innerHTML =
        `${roleBadge(m.role)} <span class="status-dot ${statusCls}" style="margin-left:4px;">${m.status.charAt(0).toUpperCase()+m.status.slice(1)}</span>`;

    /* Show/hide ID image in detail view */
    const idCard = document.getElementById('detailIdImageCard');
    const idImg  = document.getElementById('detailIdImg');
    if (m.id_image_path) {
        idImg.src = m.id_image_path;
        idImg.onclick = () => openIdLightbox(m.id_image_path);
        idCard.style.display = '';
    } else {
        idCard.style.display = 'none';
        idImg.src = '';
        idImg.onclick = null;
    }

    showPage('page-detail');
}
function backToList() { showPage('page-list'); }

/* ── Edit modal ── */
function openEditModal(m) {
    editingId     = m.id;
    editingMember = m;
    document.getElementById('editName').value  = m.full_name;
    document.getElementById('editRole').value  = m.role || 'Member';
    // Reset inactive fields
    currentDuration = '1day';
    if (document.getElementById('inactiveReason'))  document.getElementById('inactiveReason').value = '';
    if (document.getElementById('inactiveOptions')) document.getElementById('inactiveOptions').style.display = 'none';
    document.querySelectorAll('.dur-btn').forEach(b => b.classList.toggle('active', b.dataset.dur === '1day'));
    setStatus(m.status);
    updateRoleWarning(m.role || 'Member');
    updateStatusWarning(m.status);
    document.getElementById('editModal').classList.add('active');
    document.body.classList.add('modal-open');
}

function setStatus(s) {
    currentStatus = s;
    document.getElementById('btnActive').style.opacity   = s==='active'   ? '1' : '0.4';
    document.getElementById('btnInactive').style.opacity = s==='inactive' ? '1' : '0.4';
    const inactiveOptions = document.getElementById('inactiveOptions');
    if (inactiveOptions) inactiveOptions.style.display = s === 'inactive' ? '' : 'none';
    updateStatusWarning(s);
}

let currentDuration = '1day';
const durHints = {
    '1day':   'Account will be auto-reactivated after 1 day.',
    '1week':  'Account will be auto-reactivated after 1 week.',
    '1month': 'Account will be auto-reactivated after 1 month.',
    'manual': 'Account stays inactive until an admin manually reactivates it.',
};
function setDuration(dur) {
    currentDuration = dur;
    document.querySelectorAll('.dur-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.dur === dur);
    });
    const hint = document.getElementById('durHint');
    if (hint) hint.textContent = durHints[dur] || '';

    // Show/hide the points-reset warning based on duration choice
    updateStatusWarning('inactive');
}

function updateRoleWarning(role) {
    const el = document.getElementById('roleWarning');
    el.innerHTML = '';
    if (role === 'Admin') {
        el.innerHTML = `<div class="confirm-warning amber" style="margin-top:8px;">
            <i class="fas fa-triangle-exclamation" style="flex-shrink:0;"></i>
            <span>Granting <strong>Admin</strong> access gives full control over the admin panel including members, events, and announcements.</span>
        </div>`;
    } else if (role === 'Moderator') {
        el.innerHTML = `<div class="confirm-warning amber" style="margin-top:8px;">
            <i class="fas fa-shield-halved" style="flex-shrink:0;"></i>
            <span><strong>Moderators</strong> can manage content and members but have limited system control.</span>
        </div>`;
    }
}

function updateStatusWarning(status) {
    const el = document.getElementById('statusWarning');
    el.innerHTML = '';
    if (status === 'inactive') {
        const isManual = currentDuration === 'manual';
        el.innerHTML = `<div class="confirm-warning" style="margin-top:0;">
            <i class="fas fa-triangle-exclamation" style="flex-shrink:0;"></i>
            <span>Setting this account to <strong>Inactive</strong> will prevent the member from logging in. They will be notified on their next login attempt.</span>
        </div>` + (isManual ? `
        <div class="confirm-warning" style="margin-top:6px;background:rgba(239,68,68,0.08);border-color:rgba(239,68,68,0.35);color:#fca5a5;">
            <i class="fas fa-coins" style="flex-shrink:0;color:#f87171;"></i>
            <span><strong>Points will be reset to 0</strong> when set to inactive with <strong>Until Reactivated</strong>. This cannot be undone — points history is still preserved.</span>
        </div>` : "");
    }
}

document.getElementById('editRole').addEventListener('change', function () {
    updateRoleWarning(this.value);
});

/* ── Save edit → shows confirm modal first ── */
function saveEdit() {
    const role   = document.getElementById('editRole').value;
    const status = currentStatus;
    const m      = editingMember;

    if (!m) return;

    const changes = [];
    if (m.role   !== role)   changes.push({ label:'Role',   from: m.role||'Member', to: role });
    if (m.status !== status) changes.push({ label:'Status', from: m.status,          to: status });

    if (changes.length === 0) {
        showToast('info', 'fas fa-info-circle', 'No Changes', 'No changes were made.');
        closeModal('editModal');
        return;
    }

    const detailsEl = document.getElementById('confirmEditDetails');
    detailsEl.innerHTML = '';
    const nameLine = document.createElement('div');
    nameLine.style.marginBottom = '8px';
    nameLine.innerHTML = `Member: <strong>${toText(m.full_name)}</strong>`;
    detailsEl.appendChild(nameLine);
    changes.forEach(c => {
        const line = document.createElement('div');
        line.innerHTML = `${c.label}: <strong>${toText(c.from)}</strong> → <strong>${toText(c.to)}</strong>`;
        detailsEl.appendChild(line);
    });

    const warnEl   = document.getElementById('confirmEditWarning');
    const warnText = document.getElementById('confirmEditWarningText');
    const warnings = [];
    if (role === 'Admin')      warnings.push('This grants full Admin panel access.');
    if (status === 'inactive') warnings.push('This will prevent the member from logging in.');
    if (warnings.length) {
        warnEl.style.display = 'flex';
        warnText.textContent = warnings.join(' ');
    } else {
        warnEl.style.display = 'none';
    }

    pendingEditPayload = {
        role, status,
        inactive_reason: status === 'inactive' ? (document.getElementById('inactiveReason')?.value.trim() || '') : '',
        inactive_until:  status === 'inactive' ? currentDuration : 'manual',
    };

    closeModal('editModal');
    document.getElementById('confirmEditModal').classList.add('active');
    document.body.classList.add('modal-open');
}

document.getElementById('confirmEditBtn').addEventListener('click', async () => {
    if (!pendingEditPayload) return;
    const d = await apiPost({
        action:          'update_member',
        id:              editingId,
        role:            pendingEditPayload.role,
        status:          pendingEditPayload.status,
        inactive_reason: pendingEditPayload.inactive_reason,
        inactive_until:  pendingEditPayload.inactive_until,
    });
    closeModal('confirmEditModal');
    pendingEditPayload = null;

    if (!d) return;
    if (d.success) {
        showToast('success','fas fa-check-circle','Member Updated','Changes saved successfully.');
        loadMembers();
        loadInactiveMembers();
        loadStats();
    } else {
        showToast('danger','fas fa-times-circle','Error', d.message||'Could not save changes.');
    }
});

/* ── Delete modal ── */
function openDeleteModal(id, name, email, role, status) {
    deletingId   = id;
    deletingName = name;
    document.getElementById('deleteName').textContent = toText(name);
    const detailsEl = document.getElementById('deleteDetails');
    detailsEl.innerHTML = '';

    const lines = [
        `Name: <strong>${toText(name)}</strong>`,
        `Email: <strong>${toText(email)}</strong>`,
        `Role: <strong>${toText(role||'Member')}</strong>`,
        `Status: <strong>${toText(status)}</strong>`,
    ];
    lines.forEach(l => {
        const div = document.createElement('div');
        div.innerHTML = l;
        detailsEl.appendChild(div);
    });

    document.getElementById('deleteModal').classList.add('active');
    document.body.classList.add('modal-open');
}

async function confirmDelete() {
    const d = await apiPost({ action:'delete_member', id:deletingId });
    closeModal('deleteModal');
    if (!d) return;
    if (d.success) {
        showToast('success','fas fa-trash','Member Deleted',`${deletingName} has been permanently removed.`);
        loadMembers();
        loadStats();
        if (auditLoaded) loadAuditLog();
    } else {
        showToast('danger','fas fa-times-circle','Error', d.message||'Could not delete member.');
    }
}

/* ── Close modal ── */
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
    document.body.classList.remove('modal-open');
}
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target===m) closeModal(m.id); });
});

/* ── Toast ── */
function showToast(type, icon, title, desc) {
    const wrap  = document.getElementById('toastWrap');
    const toast = document.createElement('div');
    toast.className = 'toast-msg ' + type;
    toast.innerHTML = `<i class="${icon}"></i><div><strong>${title}</strong><br><span style="font-size:0.78rem;opacity:0.8;">${desc}</span></div>`;
    wrap.appendChild(toast);
    setTimeout(() => {
        toast.style.transition = 'opacity 0.3s';
        toast.style.opacity    = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

/* ══════════════════════════════════════════════════════════════
   INACTIVE MEMBERS TAB
══════════════════════════════════════════════════════════════ */
let inactiveLoaded = false;
async function loadInactiveMembers() {
    const d = await apiPost({ action: 'get_inactive_members' });
    if (!d || !d.success) return;
    allInactive = d.members;
    filterInactive();
    inactiveLoaded = true;
}

function filterInactive() {
    const q = (document.getElementById('inactiveSearch')?.value || '').toLowerCase();
    const filtered = q ? allInactive.filter(m =>
        m.full_name.toLowerCase().includes(q) || m.email.toLowerCase().includes(q)
    ) : allInactive;
    const staff   = filtered.filter(m => m.role === 'Admin' || m.role === 'Moderator');
    const members = filtered.filter(m => m.role === 'Member');
    renderInactiveTable('inactiveStaffBody',   staff,   5);
    renderInactiveTable('inactiveMembersBody', members, 5);
}

function renderInactiveTable(tbodyId, list, colspan) {
    const tbody = document.getElementById(tbodyId);
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!list.length) {
        tbody.innerHTML = `<tr><td colspan="${colspan}" style="text-align:center;padding:2rem;color:var(--color-text-muted);">No inactive members.</td></tr>`;
        return;
    }
    list.forEach(m => {
        const tr = document.createElement('tr');
        const untilDisplay = m.inactive_until
            ? new Date(m.inactive_until.replace(' ','T')).toLocaleDateString('en-PH',{year:'numeric',month:'short',day:'numeric'})
            : 'Manual';
        tr.innerHTML = `
            <td>
                <div class="mp-name-cell">
                    <div class="mp-avatar">${initials(m.full_name)}</div>
                    <div><div class="mp-name">${toText(m.full_name)}</div>
                    <div class="mp-sub">${toText(m.email)}</div></div>
                </div>
            </td>
            <td>${roleBadge(m.role)}</td>
            <td>${m.inactive_reason
                ? `<button class="reason-btn inactive-reason-btn"><i class="fas fa-comment-alt"></i> View Reason</button>`
                : `<span class="no-reason">—</span>`}</td>
            <td style="font-size:0.82rem;color:var(--color-text-muted);">${untilDisplay}</td>
            <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button class="btn-icon view inactive-view-btn" title="View Registration Info"><i class="fas fa-eye"></i></button>
                    <button class="btn-reactivate" onclick="reactivateMember(${m.id}, '${escJs(m.full_name)}')"><i class="fas fa-user-check"></i> Reactivate</button>
                </div>
            </td>`;
        tbody.appendChild(tr);
        tr._memberData = m;
        const reasonBtn = tr.querySelector('.inactive-reason-btn');
        if (reasonBtn) reasonBtn.addEventListener('click', () => openReasonModal(tr._memberData));
        const viewBtn = tr.querySelector('.inactive-view-btn');
        if (viewBtn) viewBtn.addEventListener('click', () => openRegInfo(tr._memberData));
    });
}

function openReasonModal(m) {
    document.getElementById('rdMemberName').textContent = m.full_name;
    document.getElementById('rdReason').textContent     = m.inactive_reason || 'No reason provided.';
    const untilBox  = document.getElementById('rdUntil');
    const untilText = document.getElementById('rdUntilText');
    if (m.inactive_until) {
        const until = new Date(m.inactive_until.replace(' ','T'));
        const now   = new Date();
        const diff  = until - now;
        if (diff > 0) {
            const days = Math.floor(diff / 86400000);
            const hrs  = Math.floor((diff % 86400000) / 3600000);
            untilText.textContent = days > 0
                ? `Inactive for ~${days} more day${days!==1?'s':''}. Auto-reactivates on ${until.toLocaleDateString('en-PH',{year:'numeric',month:'long',day:'numeric'})}.`
                : `Inactive for ~${hrs} more hour${hrs!==1?'s':''}. Auto-reactivates today.`;
        } else {
            untilText.textContent = 'Inactivity period ended — account should auto-reactivate on next login attempt.';
        }
        untilBox.style.display = '';
    } else {
        untilText.textContent = 'Remains inactive until manually reactivated by an admin.';
        untilBox.style.display = '';
    }
    document.getElementById('reasonModal').classList.add('active');
    document.body.classList.add('modal-open');
}

async function reactivateMember(id, name) {
    if (!confirm(`Reactivate ${name}?`)) return;
    const d = await apiPost({ action: 'reactivate_member', id });
    if (d && d.success) {
        showToast('success','fas fa-user-check','Reactivated',`${name} is now active.`);
        loadInactiveMembers();
        loadMembers();
        loadStats();
    } else {
        showToast('danger','fas fa-times-circle','Error', d?.message || 'Could not reactivate.');
    }
}

/* ══════════════════════════════════════════════════════════════
   REGISTRATION INFO VIEWER (eye icon — all tables)
══════════════════════════════════════════════════════════════ */
function openRegInfo(m) {
    document.getElementById('riAvatar').textContent = initials(m.full_name);
    document.getElementById('riName').textContent   = m.full_name;
    document.getElementById('riEmail').textContent  = m.email;

    const fields = [
        ['Student Number', m.student_number || '—'],
        ['Course',         m.course         || '—'],
        ['Year Level',     m.year_level     || '—'],
        ['Section',        m.section        || '—'],
        ['Role',           m.role           || 'Member'],
        ['Joined',         fmtDate(m.created_at)],
    ];
    const grid = document.getElementById('riGrid');
    grid.innerHTML = '';
    fields.forEach(([label, val]) => {
        const div = document.createElement('div');
        div.className = 'reg-info-field';
        div.innerHTML = `<div class="reg-info-label">${label}</div><div class="reg-info-value">${toText(val)}</div>`;
        grid.appendChild(div);
    });

    const idCard = document.getElementById('riIdCard');
    const idImg  = document.getElementById('riIdImg');
    if (m.id_image_path) {
        idImg.src = m.id_image_path;
        idCard.style.display = '';
    } else {
        idCard.style.display = 'none';
    }

    document.getElementById('regInfoModal').classList.add('active');
    document.body.classList.add('modal-open');
}

function escJs(str) { return String(str).replace(/\\/g,'\\\\').replace(/'/g,"\\'").replace(/"/g,'\\"'); }

/* ══════════════════════════════════════════════════════════════
   RENEWALS TAB
══════════════════════════════════════════════════════════════ */

/* ── Annual Reset Deadline ── */
let _deadlineCountdownTimer = null;

async function loadDeadline() {
    const d = await apiPost({ action: 'get_renewal_deadline' });
    if (!d || !d.success) return;

    const input  = document.getElementById('deadlineInput');
    const status = document.getElementById('deadlineStatusBox');
    if (!input || !status) return;

    if (d.renewal_deadline) {
        // Convert stored "YYYY-MM-DD HH:MM:SS" to datetime-local value "YYYY-MM-DDTHH:MM"
        input.value = d.renewal_deadline.replace(' ', 'T').substring(0, 16);
    } else {
        input.value = '';
    }

    renderDeadlineStatus(d.renewal_deadline, d.reset_executed_at);

    // If deadline has passed but reset not yet done, fire it now (lazy trigger)
    if (d.renewal_deadline && !d.reset_executed_at) {
        const deadlineTs = new Date(d.renewal_deadline.replace(' ', 'T')).getTime();
        if (Date.now() >= deadlineTs) {
            triggerAnnualReset();
        }
    }
}

function renderDeadlineStatus(deadline, executedAt) {
    const status = document.getElementById('deadlineStatusBox');
    if (!status) return;
    if (_deadlineCountdownTimer) { clearInterval(_deadlineCountdownTimer); _deadlineCountdownTimer = null; }

    if (!deadline) {
        status.innerHTML = '<span style="font-size:0.82rem;color:var(--color-text-muted);"><i class="fas fa-info-circle"></i> No deadline set. Members will not be auto-reset.</span>';
        return;
    }

    const deadlineTs = new Date(deadline.replace(' ', 'T')).getTime();

    if (executedAt) {
        const safeExec = executedAt.replace('T', ' ');
        status.innerHTML = `<span style="font-size:0.82rem;color:#34d399;"><i class="fas fa-check-circle"></i> Annual reset was executed on <strong>${safeExec}</strong>. All points were reset and active members set inactive at that time.</span>`;
        return;
    }

    function tick() {
        const now  = Date.now();
        const diff = deadlineTs - now;
        if (diff <= 0) {
            clearInterval(_deadlineCountdownTimer);
            status.innerHTML = `<span style="font-size:0.82rem;color:#f87171;"><i class="fas fa-exclamation-circle"></i> Deadline has passed — triggering annual reset now…</span>`;
            triggerAnnualReset();
            return;
        }
        const days  = Math.floor(diff / 86400000);
        const hrs   = Math.floor((diff % 86400000) / 3600000);
        const mins  = Math.floor((diff % 3600000)  / 60000);
        const secs  = Math.floor((diff % 60000)    / 1000);
        const dl    = deadline.replace('T', ' ');
        status.innerHTML = `<span style="font-size:0.82rem;color:#fbbf24;">
            <i class="fas fa-clock"></i> Deadline: <strong>${dl}</strong> &nbsp;—&nbsp;
            Reset in: <strong>${days}d ${hrs}h ${mins}m ${secs}s</strong>
        </span>`;
    }
    tick();
    _deadlineCountdownTimer = setInterval(tick, 1000);
}

async function saveDeadline() {
    const raw = document.getElementById('deadlineInput').value;
    if (!raw) { showToast('danger','fas fa-exclamation-circle','Required','Please pick a date and time for the deadline.'); return; }
    // Convert datetime-local "YYYY-MM-DDTHH:MM" → "YYYY-MM-DD HH:MM:SS"
    const deadline = raw.replace('T', ' ') + ':00';
    const d = await apiPost({ action: 'set_renewal_deadline', deadline });
    if (d && d.success) {
        showToast('success','fas fa-check-circle','Deadline Saved',`Annual reset deadline set to ${deadline}.`);
        loadDeadline();
    } else {
        showToast('danger','fas fa-times-circle','Error', d?.message || 'Could not save deadline.');
    }
}

async function clearDeadline() {
    if (!confirm('Clear the renewal deadline? The annual reset timer will stop.')) return;
    const d = await apiPost({ action: 'set_renewal_deadline', deadline: '' });
    if (d && d.success) {
        document.getElementById('deadlineInput').value = '';
        showToast('info','fas fa-times','Deadline Cleared','Annual reset deadline has been cleared.');
        loadDeadline();
    } else {
        showToast('danger','fas fa-times-circle','Error', d?.message || 'Could not clear deadline.');
    }
}

async function triggerAnnualReset() {
    const d = await apiPost({ action: 'trigger_annual_reset' });
    if (d && d.success && !d.already_done) {
        showToast('info','fas fa-sync-alt','Annual Reset Done',`All member points reset to 0 and active members set inactive at ${d.executed_at}.`);
        loadDeadline();
        loadMembers();
        loadStats();
    } else if (d && d.already_done) {
        loadDeadline(); // just refresh the status display
    }
}

async function loadRenewals() {
    const d = await apiPost({ action: 'get_renewal_queue' });
    const tbody = document.getElementById('renewalsBody');
    if (!tbody) return;
    if (!d || !d.success) {
        tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--color-text-muted);">Could not load renewals.</td></tr>`;
        return;
    }
    allRenewals = d.renewals;
    filterRenewals();
}

function filterRenewals() {
    const tbody = document.getElementById('renewalsBody');
    if (!tbody) return;
    const q = (document.getElementById('renewalSearch')?.value || '').toLowerCase();
    const list = q ? allRenewals.filter(r =>
        r.full_name.toLowerCase().includes(q) || r.email.toLowerCase().includes(q)
    ) : allRenewals;
    if (!list.length) {
        tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--color-text-muted);">${allRenewals.length ? 'No results found.' : 'No pending renewals.'}</td></tr>`;
        return;
    }
    tbody.innerHTML = '';
    list.forEach(r => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <div class="mp-name-cell">
                    <div class="mp-avatar">${initials(r.full_name)}</div>
                    <div><div class="mp-name">${toText(r.full_name)}</div>
                    <div class="mp-sub">${toText(r.email)}</div></div>
                </div>
            </td>
            <td style="font-size:0.82rem;color:var(--color-text-secondary);">
                ${toText(r.course)}<br>
                <span style="color:var(--color-text-muted);">${toText(r.year_level)} • ${toText(r.section)}</span><br>
                <span style="color:var(--color-text-muted);font-size:0.76rem;">${toText(r.student_number)}</span>
            </td>
            <td style="font-size:0.82rem;color:var(--color-text-muted);">${fmtDate(r.submitted_at)}</td>
            <td style="font-size:0.82rem;color:var(--color-text-secondary);">${r.points_snapshot.toLocaleString()} pts</td>
            <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button class="btn-icon view renewal-view-btn" title="View Registration Info"><i class="fas fa-eye"></i></button>
                    <button class="pdb-btn-approve" style="font-size:0.75rem;" onclick="approveRenewal(${r.id},'${escJs(r.full_name)}')">
                        <i class="fas fa-check"></i> Approve
                    </button>
                    <button class="pdb-btn-decline" style="font-size:0.75rem;" onclick="declineRenewal(${r.id},'${escJs(r.full_name)}')">
                        <i class="fas fa-times"></i> Decline
                    </button>
                </div>
            </td>`;
        tbody.appendChild(tr);
        tr._renewalData = r;
        const rvBtn = tr.querySelector('.renewal-view-btn');
        if (rvBtn) rvBtn.addEventListener('click', () => openRenewalInfo(tr._renewalData));
    });
}

function openRenewalInfo(r) {
    // Show renewal submission data in the reg info modal
    const m = {
        full_name:      r.full_name,
        email:          r.email,
        student_number: r.student_number,
        course:         r.course,
        year_level:     r.year_level,
        section:        r.section,
        role:           r.role,
        created_at:     r.submitted_at,
        id_image_path:  r.id_image_path,
    };
    openRegInfo(m);
}

async function approveRenewal(id, name) {
    if (!confirm(`Approve renewal for ${name}? Their points will reset and account reactivated.`)) return;
    const d = await apiPost({ action: 'approve_renewal', id });
    if (d && d.success) {
        showToast('success','fas fa-check-circle','Renewal Approved',`${name} has been reactivated.`);
        loadRenewals();
        loadMembers();
        loadStats();
    } else {
        showToast('danger','fas fa-times-circle','Error', d?.message || 'Could not approve.');
    }
}

async function declineRenewal(id, name) {
    // Open decline renewal reason modal
    document.getElementById('declineRenewalMemberName').textContent = name;
    document.getElementById('declineRenewalReasonText').value = '';
    document.querySelectorAll('#declineRenewalModal .decline-reason-chip').forEach(c => c.classList.remove('selected'));
    document.getElementById('declineRenewalModal')._pendingId   = id;
    document.getElementById('declineRenewalModal')._pendingName = name;
    document.getElementById('declineRenewalModal').classList.add('active');
}

async function confirmDeclineRenewal() {
    const modal  = document.getElementById('declineRenewalModal');
    const id     = modal._pendingId;
    const name   = modal._pendingName;
    const reason = document.getElementById('declineRenewalReasonText').value.trim();
    if (!reason) {
        showToast('danger','fas fa-exclamation-circle','Reason Required','Please provide a reason for declining.');
        return;
    }
    const btn = document.getElementById('declineRenewalConfirmBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:6px;"></i>Declining…';

    const d = await apiPost({ action: 'decline_renewal', id, reason });
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-times" style="margin-right:6px;"></i>Confirm Decline';
    closeModal('declineRenewalModal');

    if (d && d.success) {
        showToast('info','fas fa-times','Renewal Declined',`${name}'s renewal was declined and they have been notified.`);
        loadRenewals();
    } else {
        showToast('danger','fas fa-times-circle','Error', d?.message || 'Could not decline.');
    }
}
</script>

</body>
</html>