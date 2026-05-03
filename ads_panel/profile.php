<!DOCTYPE html>
<?php
require_once __DIR__ . '/auth_guard.php';
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile – Synctax Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
<?php
$csrf = htmlspecialchars($_SESSION['csrf_token']  ?? '', ENT_QUOTES, 'UTF-8');
$role = htmlspecialchars($_SESSION['member_role'] ?? '', ENT_QUOTES, 'UTF-8');
$name = htmlspecialchars($_SESSION['member_name'] ?? '', ENT_QUOTES, 'UTF-8');
?>
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $role ?>">
    <meta name="member-name" content="<?= $name ?>">

    <style>
    /* ══ PROFILE PAGE ══ */

    /* ── Header action buttons ── */
    .header-actions { display: flex; gap: 10px; align-items: center; flex-shrink: 0; }
    .btn-hdr-primary {
        background: var(--gradient-primary); color: #fff;
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: var(--radius-full);
        padding: 8px 18px; font-weight: 600; font-size: 0.82rem;
        cursor: pointer; transition: var(--transition);
        display: flex; align-items: center; gap: 6px;
        box-shadow: 0 4px 20px rgba(168,85,247,0.3);
        font-family: var(--font-sans); white-space: nowrap;
    }
    .btn-hdr-primary:hover { color:#fff; transform:translateY(-2px); box-shadow:0 6px 30px rgba(168,85,247,0.5); }
    .btn-hdr-primary:disabled { opacity:0.6; cursor:not-allowed; transform:none; }
    .btn-hdr-outline {
        background: transparent; color: var(--color-text-secondary);
        border: 2px solid rgba(168,85,247,0.5);
        border-radius: var(--radius-full);
        padding: 8px 18px; font-weight: 600; font-size: 0.82rem;
        cursor: pointer; transition: var(--transition);
        display: flex; align-items: center; gap: 6px;
        font-family: var(--font-sans);
    }
    .btn-hdr-outline:hover { background:rgba(168,85,247,0.15); border-color:var(--color-purple-500); color:var(--color-purple-300); }

    /* ── Profile view: hero ── */
    .profile-hero-section { margin-bottom: 28px; }
    .profile-hero-large {
        background: linear-gradient(135deg, rgba(168,85,247,0.15) 0%, rgba(14,10,26,0.95) 60%);
        border: 1px solid rgba(168,85,247,0.25);
        border-radius: var(--radius-xl);
        padding: 32px;
        display: flex; align-items: center; gap: 28px;
        position: relative; overflow: hidden;
    }
    .profile-hero-large::before {
        content:''; position:absolute; top:0; left:0; right:0;
        height:4px; background: var(--gradient-primary);
    }
    .profile-avatar-xl {
        width:100px; height:100px; border-radius:50%;
        background: var(--gradient-primary);
        display:flex; align-items:center; justify-content:center;
        font-weight:800; font-size:2.2rem; color:#fff;
        border:4px solid rgba(168,85,247,0.5);
        box-shadow:0 0 40px rgba(168,85,247,0.4);
        flex-shrink:0; font-family:var(--font-display);
        overflow:hidden; position:relative;
    }
    .profile-avatar-xl img { width:100%;height:100%;object-fit:cover;border-radius:50%;display:none;position:absolute;inset:0; }
    .profile-hero-content { flex:1; min-width:0; }
    .profile-hero-content h2 { font-family:var(--font-display);font-size:2rem;font-weight:800;color:var(--color-text-primary);margin:0 0 4px;letter-spacing:-0.5px; }
    .profile-hero-position { font-size:1rem;font-weight:600;color:var(--color-purple-400,#a855f7);margin:0 0 4px; }
    .profile-hero-email    { color:var(--color-text-secondary);font-size:0.9rem;margin-bottom:12px; }
    .profile-hero-badges   { display:flex;gap:10px;flex-wrap:wrap; }
    .badge-position { background:rgba(168,85,247,0.15);color:#c084fc;border:1px solid rgba(168,85,247,0.35); }

    /* ── Profile view: cards grid ── */
    .profile-cards-grid { display:grid;grid-template-columns:1fr 1fr;gap:20px; }

    /* ── Edit view: avatar block ── */
    .edit-avatar-row   { display:flex;gap:32px;align-items:flex-start;margin-bottom:24px; }
    .edit-avatar-block { display:flex;flex-direction:column;align-items:center;gap:10px;flex-shrink:0; }
    .edit-avatar-large {
        width:150px;height:150px;
        background:var(--gradient-primary);border-radius:50%;
        display:flex;align-items:center;justify-content:center;
        font-weight:800;font-size:48px;color:#fff;
        border:4px solid var(--color-purple-500,#a855f7);
        box-shadow:0 0 36px rgba(168,85,247,0.45);
        cursor:pointer;transition:var(--transition);
        position:relative;overflow:hidden;
    }
    .edit-avatar-large:hover { transform:scale(1.04);box-shadow:0 0 50px rgba(168,85,247,0.65); }
    .edit-avatar-large img { width:100%;height:100%;object-fit:cover;border-radius:50%;display:none;position:absolute;inset:0; }
    .edit-av-overlay {
        position:absolute;inset:0;border-radius:50%;
        background:rgba(0,0,0,0.5);
        display:flex;align-items:center;justify-content:center;
        opacity:0;transition:opacity 0.15s;font-size:1.2rem;color:#fff;
    }
    .edit-avatar-large:hover .edit-av-overlay { opacity:1; }
    .edit-avatar-label { font-size:0.72rem;color:var(--color-text-muted);font-weight:500; }
    .btn-remove-avatar {
        display:none;align-items:center;gap:6px;
        background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);
        color:#fca5a5;font-size:0.72rem;font-weight:600;
        padding:4px 12px;border-radius:var(--radius-full);
        cursor:pointer;font-family:var(--font-sans);transition:all 0.15s;
    }
    .btn-remove-avatar:hover { background:rgba(239,68,68,0.2);border-color:rgba(239,68,68,0.6); }
    .edit-fields { flex:1; }

    /* ── Edit view: grid rows ── */
    .row-2     { display:grid;grid-template-columns:1fr 1fr;gap:16px; }

    /* ── Password ── */
    .input-group-pw { position:relative; }
    .input-group-pw .form-input { padding-right:42px; }
    .btn-pw-toggle {
        position:absolute;right:10px;top:50%;transform:translateY(-50%);
        background:none;border:none;color:var(--color-text-muted);
        cursor:pointer;font-size:0.85rem;padding:4px;transition:color 0.15s;
    }
    .btn-pw-toggle:hover { color:var(--color-purple-400); }
    .pw-strength-bar-wrap { height:4px;background:var(--color-border,rgba(255,255,255,0.1));border-radius:2px;margin:8px 0 10px;overflow:hidden; }
    .pw-strength-bar { height:100%;width:0%;border-radius:2px;transition:width 0.3s,background 0.3s; }
    .pw-req-list { display:flex;flex-direction:column;gap:4px;margin-bottom:4px;max-height:0;overflow:hidden;opacity:0;transition:max-height 0.35s,opacity 0.3s; }
    .pw-req-list.visible { max-height:200px;opacity:1; }
    .pw-req-list small { color:var(--color-text-muted);font-size:0.73rem;display:flex;align-items:center;gap:6px;transition:color 0.15s; }
    .pw-req-list small i { font-size:8px; }
    .pw-req-list small.valid { color:var(--color-purple-400,#a855f7); }

    /* ── Sessions ── */
    .sessions-badge {
        background:rgba(168,85,247,0.15);border:1px solid rgba(168,85,247,0.3);
        color:var(--color-purple-300,#c084fc);font-size:0.68rem;font-weight:700;
        padding:3px 10px;border-radius:var(--radius-full);
        display:inline-flex;align-items:center;gap:5px;
    }
    .sessions-badge::before { content:'';width:6px;height:6px;border-radius:50%;background:var(--color-purple-400,#a855f7);box-shadow:0 0 6px rgba(168,85,247,0.6);flex-shrink:0; }
    .session-row { display:flex;align-items:center;gap:12px;padding:11px 16px;border-bottom:1px solid rgba(255,255,255,0.04);transition:background 0.15s; }
    .session-row:last-child { border-bottom:none; }
    .session-row:hover { background:rgba(168,85,247,0.04); }
    .session-ic { width:34px;height:34px;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0; }
    .session-ic.cur { background:rgba(168,85,247,0.15);border:1px solid rgba(168,85,247,0.3);color:var(--color-purple-400,#a855f7); }
    .session-ic.oth { background:rgba(255,255,255,0.04);border:1px solid var(--color-border,rgba(255,255,255,0.1));color:var(--color-text-muted); }
    .session-inf { flex:1;min-width:0; }
    .session-nm  { font-size:0.8rem;font-weight:600;color:var(--color-text-primary);display:flex;align-items:center;gap:6px; }
    .session-cur-badge { font-size:0.58rem;font-weight:800;text-transform:uppercase;background:rgba(74,222,128,0.12);border:1px solid rgba(74,222,128,0.3);color:#4ade80;padding:1px 6px;border-radius:var(--radius-full); }
    .session-loc { font-size:0.68rem;color:var(--color-text-muted);margin-top:2px; }
    .btn-sess-out { background:none;border:1px solid rgba(239,68,68,0.3);color:#fca5a5;font-size:0.68rem;font-weight:600;padding:3px 10px;border-radius:var(--radius-full);cursor:pointer;font-family:var(--font-sans);transition:all 0.15s;flex-shrink:0; }
    .btn-sess-out:hover { background:rgba(239,68,68,0.1);border-color:rgba(239,68,68,0.6); }

    /* ── Security tips ── */
    .sec-tips { background:rgba(168,85,247,0.03);padding:18px;border-top:1px solid var(--color-border,rgba(255,255,255,0.08)); }
    .sec-tips-hdr { display:flex;align-items:center;gap:8px;margin-bottom:12px;font-size:0.68rem;font-weight:800;text-transform:uppercase;letter-spacing:0.1em;color:var(--color-text-muted); }
    .sec-tips-hdr i { color:var(--color-purple-400,#a855f7); }
    .sec-tip-item { display:flex;align-items:center;gap:10px;padding:10px 12px;background:rgba(255,255,255,0.02);border:1px solid rgba(168,85,247,0.1);border-radius:var(--radius-md);margin-bottom:8px;transition:border-color 0.15s; }
    .sec-tip-item:last-child { margin-bottom:0; }
    .sec-tip-item:hover { border-color:rgba(168,85,247,0.28);background:rgba(168,85,247,0.05); }
    .sec-tip-ic { width:28px;height:28px;flex-shrink:0;border-radius:var(--radius-sm);background:rgba(168,85,247,0.1);border:1px solid rgba(168,85,247,0.2);display:flex;align-items:center;justify-content:center;font-size:0.7rem;color:var(--color-purple-400,#a855f7); }
    .sec-tip-txt { font-size:0.75rem;color:var(--color-text-secondary);line-height:1.4; }

    /* ── Bio counter ── */
    .bio-counter { text-align:right;font-size:0.7rem;color:var(--color-text-muted);margin-top:4px; }

    /* ── Sidebar avatar with image support ── */
    .s-avatar {
        overflow: hidden;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    #sidebarAvatarImg {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
        display: none;
        position: absolute;
        inset: 0;
    }

    /* ── Account Settings view tabs ── */
    .ac-settings-tabs {
        display:flex;gap:4px;padding:6px;
        background:rgba(0,0,0,0.3);border-radius:14px;
        margin-bottom:24px;
    }
    .ac-settings-tab {
        flex:1;padding:10px 12px;border-radius:10px;
        background:transparent;border:none;
        color:var(--color-text-muted);font-size:0.8rem;font-weight:600;
        cursor:pointer;transition:all 0.15s;
        display:flex;align-items:center;justify-content:center;gap:6px;
        font-family:var(--font-sans);
    }
    .ac-settings-tab i { font-size:0.85rem; }
    .ac-settings-tab:hover { background:rgba(168,85,247,0.1);color:var(--color-text-secondary); }
    .ac-settings-tab.active { background:var(--gradient-primary);color:#fff;box-shadow:0 4px 14px rgba(168,85,247,0.35); }
    .ac-settings-section { display:none; }
    .ac-settings-section.active { display:block; }

    /* ── Info banner (reusable) ── */
    .ac-info-banner {
        display:flex;align-items:flex-start;gap:10px;
        background:rgba(168,85,247,0.07);
        border:1px solid rgba(168,85,247,0.2);
        border-radius:10px;padding:12px 14px;margin-bottom:18px;
    }
    .ac-info-banner i { color:var(--color-purple-400);font-size:0.88rem;margin-top:2px;flex-shrink:0; }
    .ac-info-banner p { margin:0;font-size:0.8rem;color:var(--color-text-secondary);line-height:1.55; }
    .ac-info-banner.success-banner {
        background:rgba(74,222,128,0.07);
        border-color:rgba(74,222,128,0.25);
    }
    .ac-info-banner.success-banner i,
    .ac-info-banner.success-banner p { color:#4ade80; }

    /* ── OTP input ── */
    .otp-input {
        letter-spacing:6px;font-size:1.4rem;font-weight:800;
        text-align:center;
        background:rgba(0,0,0,0.3);
        border:2px solid rgba(168,85,247,0.4);
        border-radius:12px;padding:14px;
        font-family:'Courier New',monospace;
        color:#fff;width:100%;
    }
    .otp-input:focus {
        border-color:var(--color-purple-500);
        box-shadow:0 0 0 3px rgba(168,85,247,0.15);
        outline:none;
    }

    /* ── Timer ── */
    .ac-timer {
        font-size:0.75rem;color:var(--color-text-muted);
        margin-top:8px;margin-bottom:16px;
        display:flex;align-items:center;gap:6px;
    }
    .ac-timer.warning { color:#f59e0b; }
    .ac-timer.expired { color:#f87171; }

    /* ── Danger zone strip ── */
    .danger-zone-strip {
        padding:16px 18px;
        border-top:1px solid rgba(255,255,255,0.06);
        display:flex;align-items:center;justify-content:space-between;
        gap:14px;flex-wrap:wrap;
        background:rgba(220,38,38,0.03);
    }
    .danger-zone-strip h4 { margin:0 0 3px;font-size:0.88rem;font-weight:700;color:#f87171; }
    .danger-zone-strip p  { margin:0;font-size:0.75rem;color:var(--color-text-muted); }
    .btn-danger {
        background:linear-gradient(135deg,#dc2626,#b91c1c);
        box-shadow:0 4px 16px rgba(220,38,38,0.25);
        color:#fff;border:none;
        border-radius:var(--radius-full);
        padding:8px 16px;font-size:0.78rem;font-weight:600;
        cursor:pointer;font-family:var(--font-sans);
        display:flex;align-items:center;gap:6px;
        transition:var(--transition);white-space:nowrap;flex-shrink:0;
    }
    .btn-danger:hover { box-shadow:0 6px 24px rgba(220,38,38,0.5);transform:translateY(-1px); }
    .btn-danger:disabled { opacity:0.5;cursor:not-allowed;transform:none;box-shadow:none; }

    /* ── Responsive ── */
    @media (max-width:992px) {
        .profile-hero-large { flex-direction:column;text-align:center;padding:24px; }
        .profile-cards-grid { grid-template-columns:1fr; }
        .edit-avatar-row { flex-direction:column;align-items:center; }
        .ac-settings-tabs { flex-wrap:wrap; }
    }
    @media (max-width:640px) {
        .profile-hero-content h2 { font-size:1.6rem; }
        .row-2 { grid-template-columns:1fr; }
        .danger-zone-strip { flex-direction:column;align-items:flex-start; }
    }

    .detail-card {
        background: rgba(14, 10, 26, 0.1);
    }
    @media (max-width: 768px) {
    .btn-hdr-primary,
    .btn-hdr-outline {
        padding: 5px 7px;
        font-size: 0.72rem;
    }
}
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
            <div class="s-avatar" id="sidebarAvatar">
                <img id="sidebarAvatarImg" src="" alt="">
                <span id="sidebarAvatarIni"></span>
            </div>
            <div class="user-info">
                <div class="user-name" id="sidebarName"></div>
                <div class="user-pts" id="sidebarRole"></div>
            </div>
        </div>
        <ul class="nav-menu">
            <li class="nav-item"><a class="nav-link" href="index.php" data-label="Dashboard"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-members.php" data-label="Members"><i class="fas fa-users"></i><span class="nav-text">Manage Members</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-events.php" data-label="Events"><i class="fas fa-calendar-alt"></i><span class="nav-text">Manage Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-announcements.php" data-label="Announcements"><i class="fas fa-bullhorn"></i><span class="nav-text">Manage Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-voting.php" data-label="Voting"><i class="fas fa-vote-yea"></i><span class="nav-text">Manage Voting</span></a></li>
            <li class="nav-item"><a class="nav-link" href="assign-points.php" data-label="Points"><i class="fas fa-star"></i><span class="nav-text">Assign Points</span></a></li>
            <li class="nav-item"><a class="nav-link active" href="profile.php" data-label="Profile"><i class="fas fa-user-circle"></i><span class="nav-text">Profile</span></a></li>
        </ul>
        <button class="btn-logout" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text logout-text">Logout</span>
        </button>
    </nav>

    <!-- ══ MAIN WRAPPER ══ -->
    <div class="main-wrapper" id="mainWrapper">

        <!-- ── TOP HEADER ── -->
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

            <!-- Profile view buttons -->
            <div id="header-actions-profile" class="header-actions">
                <button class="btn-hdr-primary" id="edit-btn"><i class="fas fa-pen"></i> Edit Profile</button>
                <button class="btn-hdr-outline" id="account-settings-btn"><i class="fas fa-cog"></i> Account Settings</button>
            </div>

            <!-- Edit view buttons -->
            <div id="header-actions-edit" class="header-actions" style="display:none;">
                <button class="btn-hdr-outline" id="cancel-btn"><i class="fas fa-times"></i> Cancel</button>
                <button class="btn-hdr-primary" id="save-btn"><i class="fas fa-check"></i> Save Changes</button>
            </div>

            <!-- Account Settings view buttons -->
            <div id="header-actions-account" class="header-actions" style="display:none;">
                <button class="btn-hdr-outline" id="account-cancel-btn"><i class="fas fa-arrow-left"></i> Back to Profile</button>
            </div>
        </header>

        <main class="main-content">

            <!-- ══════════════════════════════════════
                 PROFILE VIEW
            ══════════════════════════════════════ -->
            <div id="profile-view">
                <div class="page-header">
                    <h1>My Profile</h1>
                    <p>Manage your account and organization information.</p>
                </div>

                <!-- Hero -->
                <div class="profile-hero-section">
                    <div class="profile-hero-large">
                        <div class="profile-avatar-xl" id="viewAvatar">
                            <img id="viewAvatarImg" src="" alt="">
                            <span id="viewAvatarIni">—</span>
                        </div>
                        <div class="profile-hero-content">
                            <h2 id="viewName">—</h2>
                            <p class="profile-hero-position" id="viewPosition">—</p>
                            <p class="profile-hero-email"    id="viewEmail">—</p>
                            <div class="profile-hero-badges" id="viewBadges"></div>
                        </div>
                    </div>
                </div>

                <!-- Info cards -->
                <div class="profile-cards-grid">
                    <div class="detail-card">
                        <div class="detail-card-header"><i class="fas fa-id-card"></i> Account Information</div>
                        <div class="detail-card-body">
                            <div class="info-grid">
                                <div class="info-field">
                                    <div class="info-field-icon"><i class="fas fa-hashtag"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">Member ID</div><div class="info-field-value" id="infoId">—</div></div>
                                </div>
                                <div class="info-field">
                                    <div class="info-field-icon"><i class="fas fa-shield-alt"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">System Role</div><div class="info-field-value" id="infoRole">—</div></div>
                                </div>
                                <div class="info-field">
                                    <div class="info-field-icon"><i class="fas fa-circle"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">Status</div><div class="info-field-value" id="infoStatus">—</div></div>
                                </div>
                                <div class="info-field">
                                    <div class="info-field-icon"><i class="fas fa-calendar"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">Admin Since</div><div class="info-field-value" id="infoJoined">—</div></div>
                                </div>
                                <div class="info-field full">
                                    <div class="info-field-icon"><i class="fas fa-envelope"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">Email</div><div class="info-field-value" id="infoEmail">—</div></div>
                                </div>
                                <div class="info-field full">
                                    <div class="info-field-icon"><i class="fas fa-phone"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">Phone</div><div class="info-field-value" id="infoPhone">—</div></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-card-header"><i class="fas fa-sitemap"></i> Organization Details</div>
                        <div class="detail-card-body">
                            <div class="info-grid">
                                <div class="info-field full">
                                    <div class="info-field-icon"><i class="fas fa-user-tie"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">Officer Position</div><div class="info-field-value" id="infoPosition">—</div></div>
                                </div>
                                <div class="info-field full">
                                    <div class="info-field-icon"><i class="fas fa-layer-group"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">Committee / Department</div><div class="info-field-value" id="infoDepartment">—</div></div>
                                </div>
                                <div class="info-field full">
                                    <div class="info-field-icon"><i class="fas fa-graduation-cap"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">Course / Year</div><div class="info-field-value" id="infoCourse">—</div></div>
                                </div>
                                <div class="info-field full">
                                    <div class="info-field-icon"><i class="fas fa-align-left"></i></div>
                                    <div class="info-field-text"><div class="info-field-label">Bio</div><div class="info-field-value" id="infoBio">—</div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div><!-- /#profile-view -->


            <!-- ══════════════════════════════════════
                 EDIT VIEW  (password & sessions removed)
            ══════════════════════════════════════ -->
            <div id="edit-view" style="display:none;">
                <div class="page-header">
                    <h1>Edit Profile</h1>
                    <p>Update your account information</p>
                </div>

                <!-- Personal Information -->
                <div class="detail-card" style="margin-bottom:20px;">
                    <div class="detail-card-header"><i class="fas fa-user"></i> Personal Information</div>
                    <div class="detail-card-body">
                        <div class="edit-avatar-row">

                            <!-- Avatar picker -->
                            <div class="edit-avatar-block">
                                <div class="edit-avatar-large" id="editAvatarDisplay"
                                     onclick="document.getElementById('avatarUpload').click()">
                                    <img id="editAvatarImg" src="" alt="">
                                    <span id="editAvatarIni">?</span>
                                    <div class="edit-av-overlay"><i class="fas fa-camera"></i></div>
                                </div>
                                <input type="file" id="avatarUpload"
                                       accept="image/jpeg,image/png,image/gif,image/webp"
                                       style="display:none;">
                                <span class="edit-avatar-label">Click to change photo</span>
                                <button type="button" class="btn-remove-avatar" id="removeAvatarBtn">
                                    <i class="fas fa-trash-alt"></i> Remove
                                </button>
                            </div>

                            <!-- Fields -->
                            <div class="edit-fields">
                                <div class="row-2" style="margin-bottom:16px;">
                                    <div class="form-group">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-input" id="editName" placeholder="e.g. Juan Dela Cruz">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-input" id="editEmail" disabled>
                                    </div>
                                </div>
                                <div class="form-group" style="margin-bottom:16px;">
                                    <label class="form-label">Phone <span style="font-size:0.7rem;color:var(--color-text-muted);font-style:italic;">(optional)</span></label>
                                    <input type="tel" class="form-input" id="editPhone" placeholder="e.g. 09XX XXX XXXX">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Bio <span style="font-size:0.7rem;color:var(--color-text-muted);font-style:italic;">(optional)</span></label>
                                    <textarea class="form-input" id="editBio" rows="3" maxlength="160"
                                              placeholder="Tell the org about yourself…"
                                              oninput="updateBioCount()"></textarea>
                                    <div class="bio-counter"><span id="bioCount">0</span>/160</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Organization Details -->
                <div class="detail-card" style="margin-bottom:20px;">
                    <div class="detail-card-header"><i class="fas fa-sitemap"></i> Organization Details</div>
                    <div class="detail-card-body">
                        <div class="row-2" style="margin-bottom:16px;">
                            <div class="form-group">
                                <label class="form-label">Officer Position <span style="font-size:0.7rem;color:var(--color-text-muted);font-style:italic;">(optional)</span></label>
                                <input type="text" class="form-input" id="editPosition" placeholder="e.g. President, Secretary…">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Committee / Department <span style="font-size:0.7rem;color:var(--color-text-muted);font-style:italic;">(optional)</span></label>
                                <input type="text" class="form-input" id="editDepartment" placeholder="e.g. Events, Tech…">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Course / Year <span style="font-size:0.7rem;color:var(--color-text-muted);font-style:italic;">(optional)</span></label>
                            <input type="text" class="form-input" id="editCourse" placeholder="e.g. BSCS 3-A">
                        </div>
                    </div>
                </div>

            </div><!-- /#edit-view -->


            <!-- ══════════════════════════════════════
                 ACCOUNT SETTINGS VIEW
            ══════════════════════════════════════ -->
            <div id="account-settings-view" style="display:none;">
                <div class="page-header">
                    <h1>Account Settings</h1>
                    <p>Manage your email, password, and active sessions</p>
                </div>

                <!-- Tab bar -->
                <div class="ac-settings-tabs">
                    <button class="ac-settings-tab active" data-actab="ac-email-section">
                        <i class="fas fa-envelope"></i> Email
                    </button>
                    <button class="ac-settings-tab" data-actab="ac-password-section">
                        <i class="fas fa-lock"></i> Password
                    </button>
                    <button class="ac-settings-tab" data-actab="ac-sessions-section">
                        <i class="fas fa-shield-halved\"></i> Sessions
                    </button>
                </div>

                <!-- ── EMAIL SECTION ─────────────────────────────── -->
                <div id="ac-email-section" class="ac-settings-section active">
                    <div class="detail-card" style="margin-bottom:20px;">
                        <div class="detail-card-header"><i class="fas fa-envelope"></i> Change Email Address</div>
                        <div class="detail-card-body">

                            <!-- Step 1: enter new email -->
                            <div id="pg-email-step1">
                                <div class="ac-info-banner">
                                    <i class="fas fa-circle-info"></i>
                                    <p>A 6-digit verification code will be sent to your <strong>new</strong> email to confirm the change.</p>
                                </div>
                                <div class="form-group" style="margin-bottom:16px;">
                                    <label class="form-label">Current Email</label>
                                    <input type="email" class="form-input" id="pg-cur-email" disabled>
                                </div>
                                <div class="form-group" style="margin-bottom:16px;">
                                    <label class="form-label">New Email Address</label>
                                    <input type="email" class="form-input" id="pg-new-email" placeholder="new@example.com">
                                </div>
                                <button class="btn-hdr-primary" id="pg-send-email-btn" type="button">
                                    <i class="fas fa-paper-plane"></i> Send Verification Code
                                </button>
                            </div>

                            <!-- Step 2: enter OTP -->
                            <div id="pg-email-step2" style="display:none;">
                                <div class="ac-info-banner">
                                    <i class="fas fa-circle-info"></i>
                                    <p>Check your new email inbox and enter the 6-digit code below.</p>
                                </div>
                                <div class="form-group" style="margin-bottom:8px;">
                                    <label class="form-label">Verification Code</label>
                                    <input type="text" class="otp-input" id="pg-email-code"
                                           placeholder="000000" maxlength="6" inputmode="numeric">
                                </div>
                                <div class="ac-timer" id="pg-email-timer">
                                    <i class="fas fa-clock"></i> Code expires in 5:00
                                </div>
                                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                    <button class="btn-hdr-primary" id="pg-verify-email-btn" type="button">
                                        <i class="fas fa-check"></i> Verify &amp; Update Email
                                    </button>
                                    <button class="btn-hdr-outline" id="pg-cancel-email-btn" type="button">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- ── PASSWORD SECTION ──────────────────────────── -->
                <div id="ac-password-section" class="ac-settings-section">
                    <div class="detail-card" style="margin-bottom:20px;">
                        <div class="detail-card-header"><i class="fas fa-shield-alt"></i> Change Password</div>
                        <div class="detail-card-body">

                            <!-- Step 1: request code -->
                            <div id="pg-pw-step1">
                                <div class="ac-info-banner">
                                    <i class="fas fa-circle-info"></i>
                                    <p>A 6-digit verification code will be sent to your <strong>current email</strong> address. You must verify it before setting a new password.</p>
                                </div>
                                <button class="btn-hdr-primary" id="pg-send-pw-btn" type="button">
                                    <i class="fas fa-key"></i> Send Verification Code
                                </button>
                            </div>

                            <!-- Step 2: enter code -->
                            <div id="pg-pw-step2" style="display:none;">
                                <div class="ac-info-banner">
                                    <i class="fas fa-circle-info"></i>
                                    <p>Enter the 6-digit code sent to your email to proceed.</p>
                                </div>
                                <div class="form-group" style="margin-bottom:8px;">
                                    <label class="form-label">Verification Code</label>
                                    <input type="text" class="otp-input" id="pg-pw-code"
                                           placeholder="000000" maxlength="6" inputmode="numeric">
                                </div>
                                <div class="ac-timer" id="pg-pw-timer">
                                    <i class="fas fa-clock"></i> Code expires in 5:00
                                </div>
                                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                    <button class="btn-hdr-primary" id="pg-verify-pw-btn" type="button">
                                        <i class="fas fa-shield-halved"></i> Confirm Code
                                    </button>
                                    <button class="btn-hdr-outline" id="pg-cancel-pw-btn" type="button">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </div>
                            </div>

                            <!-- Step 3: set new password -->
                            <div id="pg-pw-step3" style="display:none;">
                                <div class="ac-info-banner success-banner">
                                    <i class="fas fa-circle-check"></i>
                                    <p>Code verified! Now set your new password below.</p>
                                </div>
                                <div class="form-group" style="margin-bottom:16px;">
                                    <label class="form-label">New Password</label>
                                    <div class="input-group-pw">
                                        <input type="password" class="form-input" id="pg-new-pw"
                                               oninput="checkPwAC(this.value)"
                                               placeholder="Create a strong password">
                                        <button class="btn-pw-toggle" onclick="togglePw('pg-new-pw',this)" type="button"><i class="fas fa-eye"></i></button>
                                    </div>
                                    <div class="pw-strength-bar-wrap"><div class="pw-strength-bar" id="pgPwStrengthBar"></div></div>
                                    <div class="pw-req-list" id="pgPwRequirements">
                                        <small id="pgChkLen"><i class="fas fa-circle"></i> At least 8 characters</small>
                                        <small id="pgChkUpper"><i class="fas fa-circle"></i> One uppercase letter</small>
                                        <small id="pgChkLower"><i class="fas fa-circle"></i> One lowercase letter</small>
                                        <small id="pgChkNum"><i class="fas fa-circle"></i> One number</small>
                                        <small id="pgChkSpecial"><i class="fas fa-circle"></i> One special character (!@#$%^&amp;*)</small>
                                    </div>
                                </div>
                                <div class="form-group" style="margin-bottom:16px;">
                                    <label class="form-label">Confirm New Password</label>
                                    <div class="input-group-pw">
                                        <input type="password" class="form-input" id="pg-confirm-pw" placeholder="Confirm your password">
                                        <button class="btn-pw-toggle" onclick="togglePw('pg-confirm-pw',this)" type="button"><i class="fas fa-eye"></i></button>
                                    </div>
                                </div>
                                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px;">
                                    <button class="btn-hdr-primary" id="pg-set-pw-btn" type="button">
                                        <i class="fas fa-check"></i> Update Password
                                    </button>
                                    <button class="btn-hdr-outline" id="pg-cancel-pw3-btn" type="button">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- ── SESSIONS SECTION ──────────────────────────── -->
                <div id="ac-sessions-section" class="ac-settings-section">
                    <div class="detail-card">
                        <div class="detail-card-header" style="display:flex;align-items:center;justify-content:space-between;">
                            <span><i class="fas fa-desktop"></i> Active Sessions</span>
                            <span class="sessions-badge" id="pgSessionsCount">1 device</span>
                        </div>
                        <div class="detail-card-body" style="padding:0;">
                            <div id="pgSessionsList">
                                <div class="session-row">
                                    <div class="session-inf" style="padding:12px;color:var(--color-text-muted);font-size:.8rem;">
                                        <i class="fas fa-spinner fa-spin"></i> Loading sessions…
                                    </div>
                                </div>
                            </div>

                            <!-- Danger zone -->
                            <div class="danger-zone-strip">
                                <div>
                                    <h4><i class="fas fa-triangle-exclamation"></i> Revoke All Other Sessions</h4>
                                    <p>Sign out of every device except this one.</p>
                                </div>
                                <button class="btn-danger" id="pgRevokeAllBtn" type="button">
                                    <i class="fas fa-right-from-bracket"></i> Revoke All
                                </button>
                            </div>

                            <!-- Security tips -->
                            <div class="sec-tips">
                                <div class="sec-tips-hdr"><i class="fas fa-lightbulb"></i> Security Tips</div>
                                <div class="sec-tip-item"><div class="sec-tip-ic"><i class="fas fa-key"></i></div><span class="sec-tip-txt">Use a unique password not shared with other sites.</span></div>
                                <div class="sec-tip-item"><div class="sec-tip-ic"><i class="fas fa-shuffle"></i></div><span class="sec-tip-txt">Mix uppercase, lowercase, numbers and symbols.</span></div>
                                <div class="sec-tip-item"><div class="sec-tip-ic"><i class="fas fa-rotate"></i></div><span class="sec-tip-txt">Change your password every 3–6 months.</span></div>
                                <div class="sec-tip-item"><div class="sec-tip-ic"><i class="fas fa-right-from-bracket"></i></div><span class="sec-tip-txt">Log out of shared or public devices after use.</span></div>
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /#account-settings-view -->

        </main>
    </div>
</div>

<!-- ══ TOAST ══ -->
<div class="toast-wrap" id="toastWrap"></div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="navbar.js"></script>
<script>
/* ═══════════════════════════════════════════
   State
═══════════════════════════════════════════ */
const API = '../api/admin_profile_api.php';
let currentUser       = {};
let pendingAvatarFile = null;
let avatarRemoved     = false;
let csrfToken         = '';

/* ── Account Settings timers & state ── */
let pgEmailTimerId  = null;
let pgPwTimerId     = null;
let pgVerifiedCode  = '';

/* ═══════════════════════════════════════════
   Boot
═══════════════════════════════════════════ */
document.addEventListener('DOMContentLoaded', async () => {
    csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const role = document.querySelector('meta[name="member-role"]')?.content ?? '';
    const name = document.querySelector('meta[name="member-name"]')?.content ?? '';

    document.getElementById('sidebarName').textContent     = name;
    document.getElementById('sidebarRole').textContent     = cap(role);
    document.getElementById('sidebarAvatarIni').textContent = ini(name);

    applyRoleUI(role);
    await loadProfile();
    initListeners();
});

/* ═══════════════════════════════════════════
   Helpers
═══════════════════════════════════════════ */
function ini(n) { return (n||'?').split(' ').slice(0,2).map(w=>w[0]).join('').toUpperCase(); }
function cap(s) { return s ? s.charAt(0).toUpperCase()+s.slice(1) : ''; }
function fmtDate(dt) {
    if (!dt) return '—';
    return new Date(dt).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});
}
function roleBadge(role) {
    const r=(role||'Member').toLowerCase();
    const cls=r==='admin'?'badge-admin':r==='moderator'?'badge-moderator':'badge-member';
    return `<span class="badge lb-badge ${cls}">${role||'Member'}</span>`;
}
function posBadge(pos) {
    if (!pos) return '';
    return `<span class="badge lb-badge badge-position"><i class="fas fa-user-tie" style="margin-right:4px;font-size:0.7rem;"></i>${pos}</span>`;
}
function applyRoleUI(role) {
    if (role==='Admin') document.querySelectorAll('.admin-only').forEach(el=>el.style.display='');
}

function setAvatar(imgId, iniId, url, initials) {
    const img = document.getElementById(imgId);
    const ini = document.getElementById(iniId);
    if (url) {
        img.src = url;
        img.style.display = 'block';
        ini.style.display = 'none';
    } else {
        img.src = '';
        img.style.display = 'none';
        ini.textContent = initials;
        ini.style.display = 'block';
    }
}

function setSidebarAvatar(url, initials) {
    const img = document.getElementById('sidebarAvatarImg');
    const ini = document.getElementById('sidebarAvatarIni');
    if (url) {
        img.src = url;
        img.style.display = 'block';
        ini.style.display = 'none';
    } else {
        img.src = '';
        img.style.display = 'none';
        ini.textContent = initials;
        ini.style.display = 'block';
    }
}

/* ═══════════════════════════════════════════
   Load
═══════════════════════════════════════════ */
async function loadProfile() {
    const d = await apiPost({ action:'get_profile' });
    if (!d || !d.success) return;
    currentUser = d.user;
    renderView(d.user);
}

function renderView(u) {
    const i = ini(u.full_name);

    setAvatar('viewAvatarImg', 'viewAvatarIni', u.avatar_url, i);
    setSidebarAvatar(u.avatar_url, i);

    document.getElementById('viewName').textContent     = u.full_name || '—';
    document.getElementById('viewPosition').textContent = u.position  || 'No position set';
    document.getElementById('viewEmail').textContent    = u.email     || '—';
    document.getElementById('viewBadges').innerHTML     = roleBadge(u.role)+' '+posBadge(u.position);
    document.getElementById('infoId').textContent       = '#'+u.id;
    document.getElementById('infoRole').textContent     = u.role    || 'Admin';
    document.getElementById('infoStatus').textContent   = cap(u.status) || '—';
    document.getElementById('infoJoined').textContent   = fmtDate(u.created_at);
    document.getElementById('infoEmail').textContent    = u.email   || '—';
    document.getElementById('infoPhone').textContent    = u.phone   || '—';
    document.getElementById('infoPosition').textContent   = u.position   || '—';
    document.getElementById('infoDepartment').textContent = u.department  || '—';
    document.getElementById('infoCourse').textContent     = u.course      || '—';
    document.getElementById('infoBio').textContent        = u.bio         || '—';
    document.getElementById('sidebarName').textContent    = u.full_name   || '—';
}

/* ═══════════════════════════════════════════
   View management
═══════════════════════════════════════════ */
function showView(view) {
    document.getElementById('profile-view').style.display              = view === 'profile' ? 'block' : 'none';
    document.getElementById('edit-view').style.display                 = view === 'edit'    ? 'block' : 'none';
    document.getElementById('account-settings-view').style.display     = view === 'account' ? 'block' : 'none';
    document.getElementById('header-actions-profile').style.display    = view === 'profile' ? 'flex'  : 'none';
    document.getElementById('header-actions-edit').style.display       = view === 'edit'    ? 'flex'  : 'none';
    document.getElementById('header-actions-account').style.display    = view === 'account' ? 'flex'  : 'none';
    window.scrollTo({ top:0, behavior:'smooth' });
}

function goEdit() {
    const u = currentUser;
    document.getElementById('editName').value       = u.full_name  || '';
    document.getElementById('editEmail').value      = u.email      || '';
    document.getElementById('editPhone').value      = u.phone      || '';
    document.getElementById('editPosition').value   = u.position   || '';
    document.getElementById('editDepartment').value = u.department || '';
    document.getElementById('editCourse').value     = u.course     || '';
    document.getElementById('editBio').value        = u.bio        || '';
    updateBioCount();

    const i = ini(u.full_name);
    setAvatar('editAvatarImg','editAvatarIni', u.avatar_url, i);
    document.getElementById('removeAvatarBtn').style.display = u.avatar_url ? 'flex' : 'none';

    pendingAvatarFile = null;
    avatarRemoved     = false;
    document.getElementById('avatarUpload').value = '';

    showView('edit');
}

function goProfile() {
    pendingAvatarFile = null;
    avatarRemoved     = false;
    document.getElementById('avatarUpload').value = '';
    showView('profile');
}

function goAccountSettings() {
    resetPgEmailFlow();
    resetPgPwFlow();
    document.getElementById('pg-cur-email').value = currentUser.email || '';
    switchAcTab('ac-email-section');
    showView('account');
}

/* ═══════════════════════════════════════════
   Account Settings — tab switcher
═══════════════════════════════════════════ */
function switchAcTab(sectionId) {
    document.querySelectorAll('.ac-settings-tab').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.actab === sectionId);
    });
    document.querySelectorAll('.ac-settings-section').forEach(sec => {
        const isActive = sec.id === sectionId;
        sec.classList.toggle('active', isActive);
        sec.style.display = isActive ? 'block' : 'none';
    });
    if (sectionId === 'ac-sessions-section') pgLoadSessions();
}

/* ═══════════════════════════════════════════
   Account Settings — timer utility
═══════════════════════════════════════════ */
function pgStartTimer(elId, currentTimerId, onExpire) {
    clearInterval(currentTimerId);
    let t = 300;
    const el = document.getElementById(elId);
    const id = setInterval(() => {
        t--;
        const m = Math.floor(t / 60), s = t % 60;
        el.innerHTML = `<i class="fas fa-clock"></i> Code expires in ${m}:${String(s).padStart(2,'0')}`;
        el.className = 'ac-timer' + (t <= 60 ? ' warning' : '');
        if (t <= 0) {
            clearInterval(id);
            el.innerHTML  = '<i class="fas fa-clock"></i> Code expired';
            el.className  = 'ac-timer expired';
            if (onExpire) onExpire();
        }
    }, 1000);
    return id;
}


/* ═══════════════════════════════════════════
   Account Settings — Email flow
═══════════════════════════════════════════ */
function resetPgEmailFlow() {
    clearInterval(pgEmailTimerId);
    document.getElementById('pg-email-step1').style.display = 'block';
    document.getElementById('pg-email-step2').style.display = 'none';
    document.getElementById('pg-new-email').value           = '';
    document.getElementById('pg-email-code').value          = '';
    document.getElementById('pg-email-timer').innerHTML     = '<i class="fas fa-clock"></i> Code expires in 5:00';
    document.getElementById('pg-email-timer').className     = 'ac-timer';
    const btn = document.getElementById('pg-send-email-btn');
    btn.disabled  = false;
    btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Verification Code';
}

/* ═══════════════════════════════════════════
   Account Settings — Password flow
═══════════════════════════════════════════ */
function resetPgPwFlow() {
    clearInterval(pgPwTimerId);
    pgVerifiedCode = '';
    document.getElementById('pg-pw-step1').style.display = 'block';
    document.getElementById('pg-pw-step2').style.display = 'none';
    document.getElementById('pg-pw-step3').style.display = 'none';
    document.getElementById('pg-pw-code').value          = '';
    document.getElementById('pg-new-pw').value           = '';
    document.getElementById('pg-confirm-pw').value       = '';
    document.getElementById('pg-pw-timer').innerHTML     = '<i class="fas fa-clock"></i> Code expires in 10:00';
    document.getElementById('pg-pw-timer').className     = 'ac-timer';
    document.getElementById('pgPwRequirements').classList.remove('visible');
    document.getElementById('pgPwStrengthBar').style.width = '0%';
    const btn = document.getElementById('pg-send-pw-btn');
    btn.disabled  = false;
    btn.innerHTML = '<i class="fas fa-key"></i> Send Verification Code';
}

/* Password strength checker for Account Settings */
function checkPwAC(val) {
    const reqs = document.getElementById('pgPwRequirements');
    val.length > 0 ? reqs.classList.add('visible') : reqs.classList.remove('visible');
    const s = {
        len:     val.length >= 8,
        upper:   /[A-Z]/.test(val),
        lower:   /[a-z]/.test(val),
        num:     /[0-9]/.test(val),
        special: /[!@#$%^&*]/.test(val)
    };
    const map = { len:'pgChkLen', upper:'pgChkUpper', lower:'pgChkLower', num:'pgChkNum', special:'pgChkSpecial' };
    for (const [k, eid] of Object.entries(map)) {
        const el = document.getElementById(eid);
        el.classList.toggle('valid', s[k]);
        el.querySelector('i').className = s[k] ? 'fas fa-check-circle' : 'fas fa-circle';
    }
    const p = Object.values(s).filter(Boolean).length;
    const bar = document.getElementById('pgPwStrengthBar');
    bar.style.width      = (p / 5 * 100) + '%';
    bar.style.background = p <= 2 ? '#ef4444' : p <= 3 ? '#f59e0b' : p <= 4 ? '#60a5fa' : '#4ade80';
}

/* ═══════════════════════════════════════════
   Account Settings — Sessions
═══════════════════════════════════════════ */
function pgDeviceIcon(ua) {
    if (!ua) return 'fa-desktop';
    ua = ua.toLowerCase();
    if (/android|iphone|ipad|mobile/.test(ua)) return 'fa-mobile-screen-button';
    if (/tablet/.test(ua)) return 'fa-tablet-screen-button';
    return 'fa-desktop';
}
function pgBrowserName(ua) {
    if (!ua) return 'Unknown Browser';
    if (/edg\//i.test(ua))   return 'Microsoft Edge';
    if (/opr\//i.test(ua))   return 'Opera';
    if (/chrome/i.test(ua))  return 'Chrome';
    if (/firefox/i.test(ua)) return 'Firefox';
    if (/safari/i.test(ua))  return 'Safari';
    return 'Browser';
}
function pgOsName(ua) {
    if (!ua) return '';
    if (/windows nt 10/i.test(ua)) return 'Windows 10/11';
    if (/windows nt/i.test(ua))    return 'Windows';
    if (/mac os x/i.test(ua))      return 'macOS';
    if (/android/i.test(ua))       return 'Android';
    if (/iphone|ipad/i.test(ua))   return 'iOS';
    if (/linux/i.test(ua))         return 'Linux';
    return '';
}
function pgTimeAgo(dateStr) {
    if (!dateStr) return '';
    const diff = Math.floor((Date.now() - new Date(dateStr)) / 1000);
    if (diff < 60)    return 'just now';
    if (diff < 3600)  return Math.floor(diff / 60) + ' min ago';
    if (diff < 86400) return Math.floor(diff / 3600) + ' hr ago';
    return Math.floor(diff / 86400) + ' days ago';
}

async function pgLoadSessions() {
    const list = document.getElementById('pgSessionsList');
    list.innerHTML = `<div class="session-row"><div class="session-inf" style="padding:12px;color:var(--color-text-muted);font-size:.8rem;"><i class="fas fa-spinner fa-spin"></i> Loading sessions…</div></div>`;
    try {
        const json = await apiPost({ action: 'get_sessions' });
        if (!json || !json.success || !json.data?.length) {
            list.innerHTML = `
                <div class="session-row">
                    <div class="session-ic cur">
                        <i class="fas ${pgDeviceIcon(navigator.userAgent)}"></i>
                    </div>
                    <div class="session-inf">
                        <div class="session-nm">
                            ${pgBrowserName(navigator.userAgent)}${pgOsName(navigator.userAgent) ? ' on ' + pgOsName(navigator.userAgent) : ''}
                            <span class="session-cur-badge">This device</span>
                        </div>
                        <div class="session-loc">
                            Current session
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('pgSessionsCount').textContent = '1 device';
            return;
        }
        document.getElementById('pgSessionsCount').textContent =
            json.data.length + (json.data.length === 1 ? ' device' : ' devices');
        list.innerHTML = json.data.map(s => `
            <div class="session-row" id="pg-session-${s.id}">
                <div class="session-ic ${s.is_current ? 'cur' : 'oth'}">
                    <i class="fas ${pgDeviceIcon(s.user_agent)}"></i>
                </div>
                <div class="session-inf">
                    <div class="session-nm">
                        ${pgBrowserName(s.user_agent)}${pgOsName(s.user_agent) ? ' on ' + pgOsName(s.user_agent) : ''}
                        ${s.is_current ? '<span class="session-cur-badge">This device</span>' : ''}
                    </div>
                    <div class="session-loc">
                        ${s.ip_address ? s.ip_address + ' · ' : ''}${pgTimeAgo(s.last_active)}
                    </div>
                </div>
                ${!s.is_current ? `<button class="btn-sess-out" onclick="pgRevokeSession(${s.id}, this)">Sign out</button>` : ''}
            </div>
        `).join('');
    } catch {
        list.innerHTML = `<div class="session-row"><div class="session-inf" style="padding:12px;color:#f87171;font-size:.8rem;">Failed to load sessions.</div></div>`;
    }
}

async function pgRevokeSession(sessionId, btn) {
    const orig = btn.innerHTML;
    btn.disabled = true; btn.innerHTML = '…';
    const json = await apiPost({ action: 'revoke_session', session_id: sessionId });
    if (!json || !json.success) {
        showToast('danger','fas fa-times-circle','Error', json?.message || 'Failed to revoke session.');
        btn.disabled = false; btn.innerHTML = orig;
    } else {
        document.getElementById('pg-session-' + sessionId)?.remove();
        showToast('success','fas fa-check-circle','Done','Session revoked successfully.');
    }
}

/* ═══════════════════════════════════════════
   Save profile
═══════════════════════════════════════════ */
async function saveProfile() {
    const name = document.getElementById('editName').value.trim();
    if (!name) {
        showToast('danger','fas fa-exclamation-triangle','Validation Error','Full name is required.');
        return;
    }

    const btn = document.getElementById('save-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

    const fd = new FormData();
    fd.append('action',     'update_profile');
    fd.append('full_name',  document.getElementById('editName').value.trim());
    fd.append('phone',      document.getElementById('editPhone').value.trim());
    fd.append('position',   document.getElementById('editPosition').value.trim());
    fd.append('department', document.getElementById('editDepartment').value.trim());
    fd.append('course',     document.getElementById('editCourse').value.trim());
    fd.append('bio',        document.getElementById('editBio').value.trim());
    if (pendingAvatarFile) fd.append('avatar', pendingAvatarFile);
    if (avatarRemoved)     fd.append('remove_avatar','1');

    try {
        const res = await fetch(API, { method:'POST', headers:{'X-CSRF-Token':csrfToken}, credentials:'include', body:fd });
        const d   = await res.json();
        if (!d.success) {
            showToast('danger','fas fa-times-circle','Error', d.message||'Update failed.');
        } else {
            Object.assign(currentUser, d.user ?? {});
            if (avatarRemoved) currentUser.avatar_url = '';
            renderView(currentUser);
            showToast('success','fas fa-check-circle','Saved','Profile updated successfully.');
            goProfile();
        }
    } catch {
        showToast('danger','fas fa-wifi','Network Error','Could not reach the server.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check"></i> Save Changes';
    }
}

/* ═══════════════════════════════════════════
   Avatar upload / remove
═══════════════════════════════════════════ */
document.getElementById('avatarUpload').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    if (!['image/jpeg','image/png','image/gif','image/webp'].includes(file.type)) {
        showToast('danger','fas fa-exclamation-triangle','Invalid file','Only JPEG, PNG, GIF or WebP.');
        this.value=''; return;
    }
    if (file.size > 2*1024*1024) {
        showToast('danger','fas fa-exclamation-triangle','Too large','Image must be under 2 MB.');
        this.value=''; return;
    }
    pendingAvatarFile = file; avatarRemoved = false;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('editAvatarImg').src           = e.target.result;
        document.getElementById('editAvatarImg').style.display = 'block';
        document.getElementById('editAvatarIni').style.display = 'none';
        document.getElementById('removeAvatarBtn').style.display = 'flex';
        setSidebarAvatar(e.target.result, ini(document.getElementById('editName').value || currentUser.full_name));
    };
    reader.readAsDataURL(file);
});

document.getElementById('removeAvatarBtn').addEventListener('click', function () {
    pendingAvatarFile = null; avatarRemoved = true;
    document.getElementById('avatarUpload').value = '';
    const i = ini(document.getElementById('editName').value || currentUser.full_name);
    document.getElementById('editAvatarImg').style.display = 'none';
    document.getElementById('editAvatarImg').src           = '';
    document.getElementById('editAvatarIni').textContent   = i;
    document.getElementById('editAvatarIni').style.display = 'block';
    this.style.display = 'none';
    setSidebarAvatar('', i);
});

/* ═══════════════════════════════════════════
   Bio counter
═══════════════════════════════════════════ */
function updateBioCount() {
    const ta=document.getElementById('editBio'), c=document.getElementById('bioCount');
    c.textContent = ta.value.length;
    c.style.color = ta.value.length >= 150 ? '#f87171' : 'var(--color-text-muted)';
}

/* ═══════════════════════════════════════════
   Password toggle (shared)
═══════════════════════════════════════════ */
function togglePw(id, btn) {
    const input=document.getElementById(id), show=input.type==='password';
    input.type=show?'text':'password';
    btn.querySelector('i').className=show?'fas fa-eye-slash':'fas fa-eye';
}

/* ═══════════════════════════════════════════
   API helper
═══════════════════════════════════════════ */
async function apiPost(body) {
    try {
        const isFormData = body instanceof FormData;
        const headers    = {'X-CSRF-Token': csrfToken};
        if (!isFormData) headers['Content-Type'] = 'application/json';
        const res = await fetch(API,{method:'POST',headers,credentials:'include',body:isFormData?body:JSON.stringify(body)});
        const text = await res.text();
        let d;
        try {
            d = text ? JSON.parse(text) : null;
        } catch (err) {
            console.error('API response not valid JSON', API, res.status, text);
            showToast('danger','fas fa-wifi','Server Error','Unexpected server response. Please try again.');
            return null;
        }
        if (!d) {
            console.error('Empty API response', API, res.status, text);
            showToast('danger','fas fa-wifi','Server Error','Unexpected server response. Please try again.');
            return null;
        }
        if (!d.success && d.message==='Unauthorized.') {
            showToast('danger','fas fa-lock','Session Expired','Redirecting…');
            setTimeout(()=>{window.location.href='../log_in.php';},1500);
            return null;
        }
        return d;
    } catch {
        showToast('danger','fas fa-wifi','Network Error','Could not reach the server.');
        return null;
    }
}

/* ═══════════════════════════════════════════
   Toast
═══════════════════════════════════════════ */
function showToast(type, icon, title, desc) {
    const wrap=document.getElementById('toastWrap');
    const t=document.createElement('div');
    t.className=`toast-msg ${type}`;
    t.innerHTML=`<i class="${icon}"></i><div><strong>${title}</strong><br><span style="font-size:0.78rem;opacity:0.8;">${desc}</span></div>`;
    wrap.appendChild(t);
    setTimeout(()=>{ t.style.transition='opacity 0.3s'; t.style.opacity='0'; setTimeout(()=>t.remove(),300); },4000);
}

/* ═══════════════════════════════════════════
   initListeners
═══════════════════════════════════════════ */
function initListeners() {

    /* ── View navigation ─────────────────────────────────── */
    document.getElementById('edit-btn').addEventListener('click', goEdit);
    document.getElementById('account-settings-btn').addEventListener('click', goAccountSettings);
    document.getElementById('cancel-btn').addEventListener('click', goProfile);
    document.getElementById('account-cancel-btn').addEventListener('click', goProfile);
    document.getElementById('save-btn').addEventListener('click', saveProfile);

    /* ── Account Settings tab buttons ───────────────────── */
    document.querySelectorAll('.ac-settings-tab').forEach(btn => {
        btn.addEventListener('click', () => switchAcTab(btn.dataset.actab));
    });


    /* ── EMAIL: send code ────────────────────────────────── */
    document.getElementById('pg-send-email-btn').addEventListener('click', async function () {
        const email = document.getElementById('pg-new-email').value.trim();
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showToast('danger','fas fa-exclamation-triangle','Invalid Email','Please enter a valid email address.'); return;
        }
        const orig = this.innerHTML;
        this.disabled = true; this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending…';

        const d = await apiPost({ action: 'send_email_code', email });
        if (!d || !d.success) {
            showToast('danger','fas fa-times-circle','Error', d?.message || 'Failed to send code.');
            this.disabled = false; this.innerHTML = orig;
        } else {
            document.getElementById('pg-email-step1').style.display = 'none';
            document.getElementById('pg-email-step2').style.display = 'block';
            pgPwTimerId = pgStartTimer('pg-email-timer', pgPwTimerId, () => {
                showToast('danger','fas fa-clock','Code Expired','Please request a new verification code.');
                resetPgEmailFlow();
            });
            showToast('success','fas fa-paper-plane','Code Sent','Verification code sent to your new email.');
        }
    });

    /* ── EMAIL: verify code ──────────────────────────────── */
    document.getElementById('pg-verify-email-btn').addEventListener('click', async function () {
        const code  = document.getElementById('pg-email-code').value.trim();
        const email = document.getElementById('pg-new-email').value.trim();
        if (code.length !== 6) {
            showToast('danger','fas fa-exclamation-triangle','Invalid Code','Please enter the 6-digit code.'); return;
        }
        const orig = this.innerHTML;
        this.disabled = true; this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying…';

        const d = await apiPost({ action: 'verify_email_code', code, pending_email: email });
        if (!d || !d.success) {
            showToast('danger','fas fa-times-circle','Error', d?.message || 'Code verification failed.');
            this.disabled = false; this.innerHTML = orig;
        } else {
            currentUser.email = email;
            document.getElementById('pg-cur-email').value = email;
            showToast('success','fas fa-check-circle','Email Updated','Your email has been changed successfully.');
            resetPgEmailFlow();
        }
    });

    /* ── EMAIL: cancel ───────────────────────────────────── */
    document.getElementById('pg-cancel-email-btn').addEventListener('click', resetPgEmailFlow);

    /* ── PASSWORD: send code ─────────────────────────────── */
    document.getElementById('pg-send-pw-btn').addEventListener('click', async function () {
        const orig = this.innerHTML;
        this.disabled = true; this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending…';

        const d = await apiPost({ action: 'send_password_code' });
        if (!d || !d.success) {
            showToast('danger','fas fa-times-circle','Error', d?.message || 'Failed to send code.');
            this.disabled = false; this.innerHTML = orig;
        } else {
            document.getElementById('pg-pw-step1').style.display = 'none';
            document.getElementById('pg-pw-step2').style.display = 'block';
            pgPwTimerId = pgStartTimer('pg-pw-timer', pgPwTimerId, () => {
                showToast('danger','fas fa-clock','Code Expired','Please request a new verification code.');
                resetPgPwFlow();
            });
            showToast('success','fas fa-paper-plane','Code Sent','Verification code sent to your current email.');
        }
    });

    /* ── PASSWORD: verify code only ──────────────────────── */
    document.getElementById('pg-verify-pw-btn').addEventListener('click', async function () {
        const code = document.getElementById('pg-pw-code').value.trim();
        if (code.length !== 6) {
            showToast('danger','fas fa-exclamation-triangle','Invalid Code','Enter the 6-digit verification code.'); return;
        }
        const orig = this.innerHTML;
        this.disabled = true; this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying…';

        const d = await apiPost({ action: 'verify_password_code_only', code });
        if (!d || !d.success) {
            showToast('danger','fas fa-times-circle','Error', d?.message || 'Invalid code.');
            this.disabled = false; this.innerHTML = orig;
        } else {
            pgVerifiedCode = code;
            clearInterval(pgPwTimerId);
            document.getElementById('pg-pw-step2').style.display = 'none';
            /* ── Clear password fields to prevent autofill carry-over ── */
            document.getElementById('pg-new-pw').value     = '';
            document.getElementById('pg-confirm-pw').value = '';
            document.getElementById('pg-pw-step3').style.display = 'block';
            document.getElementById('pg-new-pw').focus();
        }
    });

    /* ── PASSWORD: cancel step 2 ─────────────────────────── */
    document.getElementById('pg-cancel-pw-btn').addEventListener('click', resetPgPwFlow);

    /* ── PASSWORD: set new password ──────────────────────── */
    document.getElementById('pg-set-pw-btn').addEventListener('click', async function () {
        const newPw  = document.getElementById('pg-new-pw').value;
        const confPw = document.getElementById('pg-confirm-pw').value;
        if (newPw.length < 8)  { showToast('danger','fas fa-exclamation-triangle','Too Short','Password must be at least 8 characters.'); return; }
        if (newPw !== confPw)  { showToast('danger','fas fa-exclamation-triangle','Mismatch','Passwords do not match.'); return; }

        const orig = this.innerHTML;
        this.disabled = true; this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating…';

        const d = await apiPost({ action: 'set_new_password', code: pgVerifiedCode, new_password: newPw, confirm_password: confPw });
        if (!d || !d.success) {
            showToast('danger','fas fa-times-circle','Error', d?.message || 'Failed to update password.');
            this.disabled = false; this.innerHTML = orig;
        } else {
            showToast('success','fas fa-check-circle','Password Updated','Your password has been changed successfully.');
            resetPgPwFlow();
        }
    });

    /* ── PASSWORD: cancel step 3 ─────────────────────────── */
    document.getElementById('pg-cancel-pw3-btn').addEventListener('click', resetPgPwFlow);

    /* ── SESSIONS: revoke all ────────────────────────────── */
    document.getElementById('pgRevokeAllBtn').addEventListener('click', async function () {
        if (!confirm('Revoke all other sessions? You will stay logged in on this device.')) return;
        const orig = this.innerHTML;
        this.disabled = true; this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Revoking…';
        const json = await apiPost({ action: 'revoke_all_sessions' });
        if (!json || !json.success) {
            showToast('danger','fas fa-times-circle','Error', json?.message || 'Failed to revoke sessions.');
        } else {
            showToast('success','fas fa-check-circle','Done','All other sessions have been revoked.');
            pgLoadSessions();
        }
        this.disabled = false; this.innerHTML = orig;
    });
}
</script>

</body>
</html>