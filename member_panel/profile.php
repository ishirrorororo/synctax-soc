<?php
require_once __DIR__ . '/member_guard.php';

// Fetch real points & rank from DB
// Stats are loaded dynamically from member_profile_api.php via JS (renderProfile)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile — Synctax</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
<?php
$csrf        = htmlspecialchars($_SESSION['csrf_token']      ?? '', ENT_QUOTES, 'UTF-8');
$role        = htmlspecialchars($_SESSION['member_role']     ?? '', ENT_QUOTES, 'UTF-8');
$name        = htmlspecialchars($_SESSION['member_name']     ?? '', ENT_QUOTES, 'UTF-8');
$meta_email  = htmlspecialchars($_SESSION['email']           ?? '', ENT_QUOTES, 'UTF-8');
$meta_sid    = htmlspecialchars($_SESSION['student_number']  ?? '', ENT_QUOTES, 'UTF-8');

// Generate initials from the RAW session value (before escaping)
$initials = implode('', array_map(
    fn($w) => strtoupper($w[0]),
    array_filter(explode(' ', trim($_SESSION['member_name'] ?? '')))
));
$initials = htmlspecialchars($initials ?: 'ME', ENT_QUOTES, 'UTF-8');
?>
    <meta name="csrf-token"           content="<?= $csrf ?>">
    <meta name="member-role"          content="<?= $role ?>">
    <meta name="member-name"          content="<?= $name ?>">
    <meta name="member-email"         content="<?= $meta_email ?>">
    <meta name="member-student-number" content="<?= $meta_sid ?>">



<style>
.header-actions{display:flex;gap:10px;align-items:center;flex-shrink:0}
.btn-hdr-primary{background:var(--gradient-primary);color:#fff;border:1px solid rgba(255,255,255,.1);border-radius:var(--radius-full);padding:8px 18px;font-weight:600;font-size:.82rem;cursor:pointer;transition:var(--transition);display:inline-flex;align-items:center;gap:6px;box-shadow:0 4px 20px rgba(168,85,247,.3);font-family:var(--font-sans);white-space:nowrap;text-decoration:none}
.btn-hdr-primary:hover{color:#fff;transform:translateY(-2px);box-shadow:0 6px 30px rgba(168,85,247,.5)}
.btn-hdr-primary:disabled{opacity:.6;cursor:not-allowed;transform:none}
.btn-hdr-outline{background:transparent;color:var(--color-text-secondary);border:2px solid rgba(168,85,247,.5);border-radius:var(--radius-full);padding:8px 18px;font-weight:600;font-size:.82rem;cursor:pointer;transition:var(--transition);display:inline-flex;align-items:center;gap:6px;font-family:var(--font-sans)}
.btn-hdr-outline:hover{background:rgba(168,85,247,.15);border-color:var(--color-purple-500);color:var(--color-purple-300)}
.btn-hdr-secondary{background:rgba(255,255,255,.05);color:var(--color-text-secondary);border:1px solid rgba(168,85,247,.3);border-radius:var(--radius-full);padding:8px 18px;font-weight:600;font-size:.82rem;cursor:pointer;transition:var(--transition);display:inline-flex;align-items:center;gap:6px;font-family:var(--font-sans)}
.btn-hdr-secondary:hover{background:rgba(168,85,247,.1);border-color:var(--color-purple-400);color:var(--color-purple-300)}

.profile-detail-row{display:flex;align-items:center;gap:8px;font-size:.76rem;color:var(--color-text-muted);margin-bottom:8px}
.profile-detail-row i{width:16px;text-align:center;flex-shrink:0}
.profile-detail-row span:first-of-type{margin-right:2px}
.profile-detail-row strong{color:var(--color-text-secondary);font-weight:600}

/* ── Edit profile layout ─────────────────────────────────── */
.edit-avatar-row{display:flex;gap:32px;align-items:flex-start;margin-bottom:24px}
.edit-avatar-block{display:flex;flex-direction:column;align-items:center;gap:10px;flex-shrink:0}
.edit-avatar-large{width:130px;height:130px;background:var(--gradient-primary);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:42px;color:#fff;border:4px solid var(--color-purple-500);box-shadow:0 0 36px rgba(168,85,247,.45);cursor:pointer;transition:var(--transition);position:relative;overflow:hidden}
.edit-avatar-large:hover{transform:scale(1.04);box-shadow:0 0 50px rgba(168,85,247,.65)}
.edit-av-overlay{position:absolute;inset:0;border-radius:50%;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity .15s;font-size:1.2rem;color:#fff}
.edit-avatar-large:hover .edit-av-overlay{opacity:1}
.edit-avatar-label{font-size:.72rem;color:var(--color-text-muted);font-weight:500}
.edit-fields{flex:1}

/* ══════════════════════════════════════════════════════════
   ACCOUNT CENTER MODAL
══════════════════════════════════════════════════════════ */
.ac-modal-overlay{position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.72);backdrop-filter:blur(8px);display:none;align-items:center;justify-content:center;padding:20px}
.ac-modal-overlay.active{display:flex}
@keyframes modalIn{from{opacity:0;transform:scale(.96) translateY(12px)}to{opacity:1;transform:scale(1) translateY(0)}}

.ac-modal{background:#0e0a1a;border:1px solid rgba(168,85,247,.3);border-radius:18px;width:100%;max-width:540px;max-height:92vh;overflow:hidden;display:flex;flex-direction:column;animation:modalIn .28s ease;box-shadow:0 24px 80px rgba(0,0,0,.7)}

/* Header */
.ac-head{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid rgba(255,255,255,.07)}
.ac-head-title{display:flex;align-items:center;gap:10px}
.ac-head-title .ac-icon{width:36px;height:36px;border-radius:10px;background:rgba(168,85,247,.15);border:1px solid rgba(168,85,247,.3);display:flex;align-items:center;justify-content:center;color:var(--color-purple-400);font-size:.95rem}
.ac-head-title h3{margin:0;font-size:1.05rem;font-weight:700;color:var(--color-text-primary)}
.ac-close{width:32px;height:32px;border-radius:8px;background:rgba(168,85,247,.08);border:1px solid rgba(168,85,247,.18);color:var(--color-purple-400);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .15s;font-size:.85rem}
.ac-close:hover{background:rgba(168,85,247,.2);border-color:var(--color-purple-500)}

/* Tab bar */
.ac-tabs{display:flex;gap:4px;padding:12px 16px;background:rgba(0,0,0,.25);border-bottom:1px solid rgba(255,255,255,.06)}
.ac-tab{flex:1;padding:9px 10px;border-radius:10px;background:transparent;border:none;color:var(--color-text-muted);font-size:.78rem;font-weight:600;cursor:pointer;transition:all .15s;display:flex;align-items:center;justify-content:center;gap:5px;font-family:var(--font-sans)}
.ac-tab i{font-size:.82rem}
.ac-tab:hover{background:rgba(168,85,247,.08);color:var(--color-text-secondary)}
.ac-tab.active{background:rgba(168,85,247,.15);color:var(--color-purple-300);border:1px solid rgba(168,85,247,.3)}

/* Body */
.ac-body{flex:1;overflow-y:auto;padding:22px;scrollbar-width:thin;scrollbar-color:rgba(168,85,247,.3) transparent}
.ac-body::-webkit-scrollbar{width:4px}.ac-body::-webkit-scrollbar-track{background:transparent}.ac-body::-webkit-scrollbar-thumb{background:rgba(168,85,247,.3);border-radius:2px}
.ac-section{display:none}.ac-section.active{display:block}

/* Fields */
.ac-label{display:block;font-size:.77rem;font-weight:600;color:var(--color-text-secondary);margin-bottom:6px}
.ac-input{width:100%;padding:10px 14px;background:rgba(255,255,255,.04);border:1px solid rgba(168,85,247,.2);border-radius:10px;color:var(--color-text-primary);font-size:.88rem;transition:border-color .15s;font-family:var(--font-sans)}
.ac-input:focus{outline:none;border-color:var(--color-purple-500);box-shadow:0 0 0 3px rgba(168,85,247,.1)}
.ac-input:disabled{opacity:.55;cursor:not-allowed;background:rgba(0,0,0,.2)}
.ac-select{width:100%;padding:10px 14px;background:rgba(255,255,255,.04);border:1px solid rgba(168,85,247,.2);border-radius:10px;color:var(--color-text-primary);font-size:.88rem;font-family:var(--font-sans);cursor:pointer;appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23a09bb5' stroke-width='3'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;transition:border-color .15s}
.ac-select:focus{outline:none;border-color:var(--color-purple-500);box-shadow:0 0 0 3px rgba(168,85,247,.1)}
.ac-textarea{width:100%;padding:10px 14px;background:rgba(255,255,255,.04);border:1px solid rgba(168,85,247,.2);border-radius:10px;color:var(--color-text-primary);font-size:.88rem;font-family:var(--font-sans);resize:vertical;min-height:76px;transition:border-color .15s}
.ac-textarea:focus{outline:none;border-color:var(--color-purple-500);box-shadow:0 0 0 3px rgba(168,85,247,.1)}
.ac-field{margin-bottom:14px}
.ac-row-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}

/* Info banner */
.ac-info{display:flex;align-items:flex-start;gap:10px;background:rgba(168,85,247,.07);border:1px solid rgba(168,85,247,.2);border-radius:10px;padding:12px 14px;margin-bottom:16px}
.ac-info i{color:var(--color-purple-400);font-size:.88rem;margin-top:2px;flex-shrink:0}
.ac-info p{margin:0;font-size:.8rem;color:var(--color-text-secondary);line-height:1.55}

/* OTP input */
.ac-otp-input{letter-spacing:6px;font-size:1.5rem;font-weight:800;text-align:center;background:rgba(0,0,0,.3);border:2px solid rgba(168,85,247,.4);border-radius:12px;padding:14px;font-family:'Courier New',monospace;color:#fff}
.ac-otp-input:focus{border-color:var(--color-purple-500);box-shadow:0 0 0 3px rgba(168,85,247,.15);outline:none}
.ac-timer{font-size:.74rem;color:var(--color-text-muted);text-align:center;margin-top:8px}
.ac-timer.warning{color:#f59e0b}.ac-timer.expired{color:#f87171}

/* Wide button inside modal body */
.ac-btn-full{width:100%;padding:11px 18px;border-radius:10px;background:var(--gradient-primary);color:#fff;border:none;font-weight:700;font-size:.85rem;cursor:pointer;transition:all .15s;display:flex;align-items:center;justify-content:center;gap:8px;font-family:var(--font-sans);box-shadow:0 4px 16px rgba(168,85,247,.3);margin-top:4px}
.ac-btn-full:hover{box-shadow:0 6px 24px rgba(168,85,247,.5);transform:translateY(-1px)}
.ac-btn-full:disabled{opacity:.5;cursor:not-allowed;transform:none;box-shadow:none}

/* Password eye-toggle */
.pw-wrap{position:relative}
.pw-wrap .ac-input{padding-right:44px}
.pw-eye{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--color-text-muted);cursor:pointer;font-size:.9rem;padding:4px;line-height:1}
.pw-eye:hover{color:var(--color-purple-400)}

/* Sessions list */
.sessions-badge{background:rgba(168,85,247,.15);border:1px solid rgba(168,85,247,.3);color:var(--color-purple-300);font-size:.68rem;font-weight:700;padding:3px 10px;border-radius:var(--radius-full);display:inline-flex;align-items:center;gap:5px}
.sessions-badge::before{content:'';width:6px;height:6px;border-radius:50%;background:var(--color-purple-400);box-shadow:0 0 6px rgba(168,85,247,.6);flex-shrink:0}
.session-row{display:flex;align-items:center;gap:12px;padding:12px 16px;border-bottom:1px solid rgba(255,255,255,.04);transition:background .15s}
.session-row:last-child{border-bottom:none}.session-row:hover{background:rgba(168,85,247,.04)}
.session-ic{width:36px;height:36px;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;font-size:.95rem;flex-shrink:0;background:rgba(168,85,247,.15);border:1px solid rgba(168,85,247,.3);color:var(--color-purple-400)}
.session-nm{font-size:.82rem;font-weight:600;color:var(--color-text-primary);display:flex;align-items:center;gap:6px}
.session-cur-badge{font-size:.58rem;font-weight:800;text-transform:uppercase;background:rgba(74,222,128,.12);border:1px solid rgba(74,222,128,.3);color:#4ade80;padding:1px 6px;border-radius:var(--radius-full)}
.session-loc{font-size:.7rem;color:var(--color-text-muted);margin-top:2px}

/* Security tips */
.tips-hdr{display:flex;align-items:center;gap:8px;margin-bottom:12px;font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:var(--color-text-muted)}
.tips-hdr i{color:var(--color-purple-400)}
.tip-item{display:flex;align-items:center;gap:10px;padding:10px 12px;background:rgba(255,255,255,.02);border:1px solid rgba(168,85,247,.1);border-radius:10px;margin-bottom:8px;transition:border-color .15s}
.tip-item:last-child{margin-bottom:0}.tip-item:hover{border-color:rgba(168,85,247,.28);background:rgba(168,85,247,.05)}
.tip-ic{width:28px;height:28px;flex-shrink:0;border-radius:8px;background:rgba(168,85,247,.1);border:1px solid rgba(168,85,247,.2);display:flex;align-items:center;justify-content:center;font-size:.7rem;color:var(--color-purple-400)}
.tip-txt{font-size:.77rem;color:var(--color-text-secondary);line-height:1.4}

/* Footer */
.ac-foot{display:flex;gap:10px;padding:16px 22px;border-top:1px solid rgba(255,255,255,.07);background:rgba(0,0,0,.2)}
.ac-foot-btn{flex:1;padding:12px 18px;border-radius:10px;font-weight:700;font-size:.85rem;cursor:pointer;transition:all .15s;border:none;font-family:var(--font-sans);display:flex;align-items:center;justify-content:center;gap:7px}
.ac-foot-btn.primary{background:var(--gradient-primary);color:#fff;box-shadow:0 4px 16px rgba(168,85,247,.3)}
.ac-foot-btn.primary:hover{box-shadow:0 6px 24px rgba(168,85,247,.5);transform:translateY(-1px)}
.ac-foot-btn.primary:disabled{opacity:.5;cursor:not-allowed;transform:none;box-shadow:none}
.ac-foot-btn.secondary{background:rgba(255,255,255,.05);color:var(--color-text-secondary);border:1px solid rgba(168,85,247,.25)}
.ac-foot-btn.secondary:hover{background:rgba(168,85,247,.1);border-color:var(--color-purple-400);color:var(--color-purple-300)}

/* ── Responsive ──────────────────────────────────────────── */
@media(max-width:640px){
  .row-2,.ac-row-2{grid-template-columns:1fr}
  .edit-avatar-row{flex-direction:column;align-items:center}
  .ac-modal{max-width:100%}
  .ac-tabs{flex-wrap:wrap}
}
@media (max-width: 768px) {
    .btn-hdr-primary,
    .btn-hdr-outline,
    .btn-hdr-secondary {
        padding: 6px 10px;
        font-size: 0.72rem;
    }
}
@media (max-width: 768px) {
    .btn-label { display: none; }
    .btn-hdr-primary,
    .btn-hdr-outline,
    .btn-hdr-secondary {
        padding: 7px 10px;
        font-size: 0.8rem;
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
                <div class="user-name"><?= htmlspecialchars($name) ?></div>
                <div class="user-pts"><?= htmlspecialchars($role) ?></div>
            </div>
        </div>

        <ul class="nav-menu" id="navMenu">
            <li class="nav-item"><a class="nav-link" href="index.php" data-label="Dashboard"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="leaderboard.php" data-label="Leaderboard"><i class="fas fa-ranking-star"></i><span class="nav-text">Leaderboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="events.php" data-label="Events"><i class="fas fa-calendar-alt"></i><span class="nav-text">Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="vote.php" data-label="Voting"><i class="fas fa-vote-yea"></i><span class="nav-text">Voting</span></a></li>
            <li class="nav-item"><a class="nav-link" href="announcements.php" data-label="Announcements"><i class="fas fa-bell"></i><span class="nav-text">Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link" href="badges.php" data-label="Badges"><i class="fas fa-shield-halved"></i><span class="nav-text">Badges</span></a></li>
            <li class="nav-item"><a class="nav-link" href="profile.php" data-label="Profile"><i class="fas fa-user-circle"></i><span class="nav-text">Profile</span></a></li>
        </ul>

        <button class="btn-logout" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text logout-text">Logout</span>
        </button>
    </nav>
    <!-- ═══ MAIN WRAPPER ══════════════════════════════════════════════════════ -->
    <div class="main-wrapper" id="mainWrapper">

       <header class="top-header">
    <button class="btn-menu-toggle-mobile" id="mobileMenuToggle" aria-label="Open menu">
        <i class="fas fa-bars"></i>
    </button>
    <div class="header-left-group">
        <div class="header-tagline-block">
            <div class="logo-img-wrap">
                <img src="assets2/image/logo1.png" alt="Logo" onerror="this.style.display='none'">
            </div>
            <span class="header-tagline-label">Synctax Society</span>
            <span class="header-tagline">Member Panel</span>
        </div>
    </div>
  

    <div id="hdr-view" class="header-actions">
        <a href="account_center.php" class="btn-hdr-secondary">
            <i class="fas fa-cog"></i>
            <span class="btn-label">Account Settings</span>
        </a>
        <button class="btn-hdr-primary" id="btn-edit-profile">
            <i class="fas fa-pen"></i>
            <span class="btn-label">Edit Profile</span>
        </button>
    </div>

    <div id="hdr-edit" class="header-actions" style="display:none;">
        <button class="btn-hdr-outline" id="btn-cancel">
            <i class="fas fa-times"></i>
            <span class="btn-label">Cancel</span>
        </button>
        <button class="btn-hdr-primary" id="btn-save">
            <i class="fas fa-check"></i>
            <span class="btn-label">Save Changes</span>
        </button>
    </div>
</header>

        <main class="main-content">

            <!-- ══ PROFILE VIEW ══════════════════════════════════════════════ -->
            <div id="view-panel">
                <div class="page-header">
                    <h1 style="background:var(--gradient-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">Profile</h1>
                    <p>Your account overview</p>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="profile-info-wrapper">
                            <div class="profile-avatar-lg" id="view-avatar">
                                <img id="view-avatar-img" src="" alt="" style="display:none;width:100%;height:100%;object-fit:cover;border-radius:50%;">
                                <span id="view-avatar-ini">?</span>
                            </div>
                            <div class="profile-meta">
                                <h2 id="view-name">—</h2>
                                <div class="profile-program" id="view-program">—</div>
                                <div class="profile-detail-row">
                                    <i class="fas fa-id-card" style="color:var(--color-purple-400);"></i>
                                    <span>Student ID:</span>
                                    <strong id="view-student-id">—</strong>
                                </div>
                                <div class="profile-detail-row">
                                    <i class="fas fa-envelope" style="color:var(--color-purple-400);"></i>
                                    <span>Email:</span>
                                    <span id="view-email">—</span>
                                </div>
                                <p class="profile-bio" id="view-bio">—</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row-4">
                    <div class="stat-card points-card"><div class="stat-icon"><i class="fas fa-star"></i></div><div class="stat-content"><div class="stat-label">Total Points</div><p class="stat-value" id="stat-points">—</p></div></div>
                    <div class="stat-card rank-card"><div class="stat-icon"><i class="fas fa-medal"></i></div><div class="stat-content"><div class="stat-label">Rank</div><p class="stat-value" id="stat-rank">—</p></div></div>
                    <div class="stat-card level-card"><div class="stat-icon"><i class="fas fa-fire"></i></div><div class="stat-content"><div class="stat-label">Level</div><p class="stat-value" id="stat-level">—</p></div></div>
                    <div class="stat-card member-card"><div class="stat-icon"><i class="fas fa-calendar-check"></i></div><div class="stat-content"><div class="stat-label">Events Attended</div><p class="stat-value" id="stat-events">—</p></div></div>
                </div>

                <div class="card" style="margin-top: 20px;">
                    <div class="card-header"><h5><i class="fas fa-history"></i> Participation History</h5></div>
                    <div class="card-body" id="participation-history" style="padding:20px;color:var(--color-text-muted);font-size:.85rem;">No participation history yet.</div>
                </div>
            </div>

            <!-- ══ EDIT PROFILE VIEW ═════════════════════════════════════════ -->
            <div id="edit-panel" style="display:none;">
                <div class="page-header">
                    <h1 style="background:var(--gradient-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">Edit Profile</h1>
                    <p>Update your personal information</p>
                </div>
                <div class="card">
                    <div class="card-header"><h5><i class="fas fa-user"></i> Personal Information</h5></div>
                    <div class="card-body">
                        <div class="edit-avatar-row">

                            <!-- Avatar picker -->
                            <div class="edit-avatar-block">
                                <div class="edit-avatar-large" id="edit-avatar-display"
                                     onclick="document.getElementById('avatar-upload').click()">
                                    <img id="edit-avatar-img" src="" alt="" style="display:none;width:100%;height:100%;object-fit:cover;border-radius:50%;">
                                    <span id="edit-avatar-ini">?</span>
                                    <div class="edit-av-overlay"><i class="fas fa-camera"></i></div>
                                </div>
                                <input type="file" id="avatar-upload" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
                                <span class="edit-avatar-label">Click to change photo</span>
                                <button type="button" class="btn-remove-avatar" id="remove-avatar-btn" style="display:none;">
                                    <i class="fas fa-trash-alt"></i> Remove
                                </button>
                            </div>

                            <!-- Editable fields -->
                            <div class="edit-fields">
                                <!-- Full Name -->
                                <div class="form-group">
                                    <label class="form-label" for="input-name">Full Name</label>
                                    <input type="text" class="form-control" id="input-name" placeholder="e.g. Juan dela Cruz">
                                </div>

                                <!-- Student ID — read-only, never sent to API -->
                                <div class="form-group">
                                    <label class="form-label" for="input-student-id">
                                        Student ID
                                        <span style="font-size:.68rem;color:var(--color-text-muted);font-weight:400;margin-left:6px;">
                                            <i class="fas fa-lock" style="font-size:.6rem;"></i> cannot be changed
                                        </span>
                                    </label>
                                    <input type="text" class="form-control" id="input-student-id" disabled>
                                </div>

                                <!-- Course / Year / Section -->
                                <div class="row-3-col">
                                    <div class="form-group">
                                        <label class="form-label" for="input-course">Course</label>
                                        <select class="form-control" id="input-course" onchange="autoSection()">
                                            <option value="BS Computer Science"    data-ini="BSCS">BS Computer Science</option>
                                            <option value="BS Information Systems" data-ini="BSIS">BS Information Systems</option>
                                            <option value="BS Psychology"          data-ini="BSP">BS Psychology</option>
                                            <option value="BS Social Work"         data-ini="BSSW">BS Social Work</option>
                                            <option value="BS Civil Engineering"   data-ini="BSCE">BS Civil Engineering</option>
                                            <option value="BS Nursing"             data-ini="BSN">BS Nursing</option>
                                            <option value="BS Midwifery"           data-ini="BSM">BS Midwifery</option>
                                            <option value="BS Life Sciences"       data-ini="BSLS">BS Life Sciences</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="input-year">Year Level</label>
                                        <select class="form-control" id="input-year" onchange="autoSection()">
                                            <option value="1">1st Year</option>
                                            <option value="2">2nd Year</option>
                                            <option value="3">3rd Year</option>
                                            <option value="4">4th Year</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="input-section">Section</label>
                                        <select class="form-control" id="input-section"></select>
                                    </div>
                                </div>

                                <!-- Bio -->
                                <div class="form-group">
                                    <label class="form-label" for="input-bio">Bio</label>
                                    <textarea class="form-control" id="input-bio" maxlength="160"
                                              placeholder="Tell something about yourself..."
                                              oninput="updateBioCount('input-bio','bio-count')"></textarea>
                                    <div style="text-align:right;font-size:.7rem;color:var(--color-text-muted);margin-top:4px;">
                                        <span id="bio-count">0</span>/160
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div><!-- /main-wrapper -->
</div><!-- /wrapper -->

<!-- ══ TOAST ══════════════════════════════════════════════════════════════════ -->
<div class="toast-wrap" id="toastWrap"></div>

<!-- ══ LOGOUT MODAL ══════════════════════════════════════════════════════════ -->
<div id="logoutModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.6);backdrop-filter:blur(4px);align-items:center;justify-content:center;">
    <div style="background:#1a1525;border:1px solid rgba(168,85,247,.3);border-radius:16px;padding:28px 32px;max-width:380px;width:90%;text-align:center;box-shadow:0 0 40px rgba(168,85,247,.15);">
        <div style="width:52px;height:52px;border-radius:14px;background:rgba(239,68,68,.15);color:#f87171;display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 16px;"><i class="fas fa-sign-out-alt"></i></div>
        <h5 style="color:#f1f0f5;font-weight:700;margin-bottom:8px;">Logout</h5>
        <p style="color:#a09bb5;font-size:.85rem;margin-bottom:24px;">Are you sure you want to logout?</p>
        <div style="display:flex;gap:10px;justify-content:center;">
            <button id="logoutCancel"  style="padding:9px 24px;border-radius:999px;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.05);color:#a09bb5;font-size:.82rem;font-weight:600;cursor:pointer;">Cancel</button>
            <button id="logoutConfirm" style="padding:9px 24px;border-radius:999px;border:none;background:linear-gradient(135deg,#a855f7,#7c3aed);color:#fff;font-size:.82rem;font-weight:600;cursor:pointer;">Yes, Logout</button>
        </div>
    </div>
</div>

<!-- ═══ SCRIPTS ═══════════════════════════════════════════════════════════════ -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="script.js"></script>
<script>
'use strict';

/* ════════════════════════════════════════════════════════════
   STATE
════════════════════════════════════════════════════════════ */
let profile           = {};
let pendingAvatarFile = null;
let avatarRemoved     = false;
let pendingEmail      = '';
let emailTimer        = null;
let pwTimer           = null;

/* ════════════════════════════════════════════════════════════
   UTILS
════════════════════════════════════════════════════════════ */
const $  = id => document.getElementById(id);
const qs = s  => document.querySelector(s);

function initials(name) {
    return (name || '?').split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();
}

function showToast(msg, type = 'success') {
    const wrap  = $('toastWrap');
    const icons = { success: 'circle-check', danger: 'circle-xmark', info: 'circle-info' };
    const t     = document.createElement('div');
    t.className = `toast-msg ${type}`;
    t.innerHTML = `<i class="fas fa-${icons[type] || 'circle-check'}"></i> ${msg}`;
    wrap.appendChild(t);
    setTimeout(() => t.remove(), 3800);
}

function setBtnLoading(btn, loading, label) {
    btn.disabled  = loading;
    btn.innerHTML = loading
        ? '<i class="fas fa-spinner fa-spin"></i> Please wait…'
        : label;
}

function updateBioCount(taId, countId) {
    const ta  = $(taId);
    const cnt = $(countId);
    cnt.textContent  = ta.value.length;
    cnt.style.color  = ta.value.length >= 150 ? '#f87171' : 'var(--color-text-muted)';
}

function toggleEye(inputId, btn) {
    const inp = $(inputId);
    const show = inp.type === 'password';
    inp.type   = show ? 'text' : 'password';
    btn.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
}

/* ════════════════════════════════════════════════════════════
   SIDEBAR
════════════════════════════════════════════════════════════ */
const sidebar     = $('sidebar');
const mainWrapper = $('mainWrapper');
const overlay     = $('sidebarOverlay');

function initSidebar() {
    const old   = $('menuToggle');
    const fresh = old.cloneNode(true);
    old.parentNode.replaceChild(fresh, old);
    fresh.addEventListener('click', () => {
        const c = sidebar.classList.toggle('collapsed');
        mainWrapper.classList.toggle('expanded', c);
    });
}
document.readyState === 'complete' ? initSidebar() : window.addEventListener('load', initSidebar);
$('mobileMenuToggle').addEventListener('click', () => { sidebar.classList.add('mobile-open');    overlay.classList.add('active'); });
$('sidebarClose').addEventListener('click',     () => { sidebar.classList.remove('mobile-open'); overlay.classList.remove('active'); });
overlay.addEventListener('click',               () => { sidebar.classList.remove('mobile-open'); overlay.classList.remove('active'); });

/* ════════════════════════════════════════════════════════════
   PROFILE LOAD & RENDER
════════════════════════════════════════════════════════════ */
async function loadProfile() {
    /* Grab meta-tag fallbacks (populated server-side from $_SESSION) */
    const metaName       = document.querySelector('meta[name="member-name"]')?.content       || '';
    const metaEmail      = document.querySelector('meta[name="member-email"]')?.content      || '';
    const metaStudentNum = document.querySelector('meta[name="member-student-number"]')?.content || '';
    const metaRole       = document.querySelector('meta[name="member-role"]')?.content       || '';

    const metaFallback = {
        full_name:      metaName,
        email:          metaEmail,
        student_number: metaStudentNum,
        role:           metaRole,
    };

    try {
        const response = await fetch('../api/member_profile_api.php', {
            credentials: 'include',   /* always send session cookie */
            cache:       'no-store',
        });

        if (response.ok) {
            const json = await response.json();
            if (json.success && json.data && typeof json.data === 'object' && !Array.isArray(json.data)) {
                profile = json.data;
            } else {
                profile = metaFallback;
            }
        } else {
            profile = metaFallback;
        }
    } catch (e) {
        profile = metaFallback;
    }

    renderProfile(profile);
}

function renderProfile(p) {
    p = p || {};

    const metaStudentNum = document.querySelector('meta[name="member-student-number"]')?.content || '';
    const metaEmail      = document.querySelector('meta[name="member-email"]')?.content      || '';
    const metaName       = document.querySelector('meta[name="member-name"]')?.content       || '';

    const fullName   = (p.full_name      && p.full_name      !== 'null') ? p.full_name      : metaName       || '—';
    const email      = (p.email          && p.email          !== 'null') ? p.email          : metaEmail      || '—';
    const studentNum = (p.student_number && p.student_number !== 'null') ? p.student_number : metaStudentNum || '—';
    const bio        = (p.bio            && p.bio            !== 'null') ? p.bio            : '';

    const ini = initials(fullName);

    $('view-name').textContent       = fullName;
    $('view-email').textContent      = email;
    $('view-bio').textContent        = bio || '—';
    $('view-student-id').textContent = studentNum;

    const yL = { '1':'1st Year', '2':'2nd Year', '3':'3rd Year', '4':'4th Year' };
    const course  = p.course      || '';
    const year    = yL[p.year_level] || '';
    const section = p.section     || '';
    $('view-program').innerHTML = [course, year, section].filter(Boolean).join(' &bull; ') || '—';

    const vImg = $('view-avatar-img');
    const vIni = $('view-avatar-ini');
    // Prepend '../' because avatar_url is stored as 'uploads/avatars/x.jpg'
    // and this page lives at member_panel/profile.php
    const avatarSrc = p.avatar_url ? ('../' + p.avatar_url) : '';
    if (avatarSrc) { vImg.src = avatarSrc; vImg.style.display = 'block'; vIni.style.display = 'none'; }
    else           { vImg.src = ''; vImg.style.display = 'none'; vIni.textContent = ini; vIni.style.display = 'block'; }

    if ($('sidebar-avatar-text')) $('sidebar-avatar-text').textContent = ini;
    if ($('sidebar-name'))        $('sidebar-name').textContent        = fullName;

    $('stat-points').textContent = (p.total_points !== undefined && p.total_points !== null) ? Number(p.total_points).toLocaleString() : '0';
    $('stat-rank').textContent   = p.rank  ? '#' + p.rank : '—';
    $('stat-level').textContent  = p.level || 'Rising';
    $('stat-events').textContent = (p.events_attended !== undefined && p.events_attended !== null) ? p.events_attended : '0';

    if ($('sidebar-points')) {
        $('sidebar-points').textContent = p.total_points ? p.total_points.toLocaleString() + ' pts' : 'Member';
    }

    const historyContainer = $('participation-history');
    if (p.participation_history && p.participation_history.length > 0) {
        historyContainer.innerHTML = p.participation_history.map(e => `
            <a href="${e.event_id ? 'events.php?id=' + e.event_id : 'events.php'}"
                style="display:flex;align-items:center;gap:12px;padding:12px 14px;
                        background:rgba(168,85,247,0.05);border:1px solid rgba(168,85,247,0.1);
                        border-radius:10px;margin-bottom:8px;transition:all 0.2s;text-decoration:none;"
                onmouseover="this.style.borderColor='rgba(168,85,247,0.3)'"
                onmouseout="this.style.borderColor='rgba(168,85,247,0.1)'">
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(74,222,128,0.12);
                            border:1px solid rgba(74,222,128,0.25);display:flex;align-items:center;
                            justify-content:center;color:#4ade80;flex-shrink:0;font-size:1rem;">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;color:var(--color-text-primary);font-size:.88rem;
                                white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        ${e.title || 'Event'}
                    </div>
                    <div style="font-size:.72rem;color:var(--color-text-muted);margin-top:2px;">
                        ${e.date_label || ''} ${e.time_label ? '· ' + e.time_label : ''}
                        ${e.category ? '· ' + e.category : ''}
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0;">
                    <span style="font-size:.65rem;font-weight:700;padding:3px 10px;border-radius:20px;
                                background:rgba(74,222,128,0.15);border:1px solid rgba(74,222,128,0.3);
                                color:#4ade80;display:inline-flex;align-items:center;gap:4px;">
                        <i class="fas fa-check"></i> Attended
                    </span>
                    ${e.points_reward ? `
                    <span style="font-size:.65rem;font-weight:700;padding:3px 10px;border-radius:20px;
                                background:rgba(251,191,36,0.12);border:1px solid rgba(251,191,36,0.3);
                                color:#fbbf24;display:inline-flex;align-items:center;gap:4px;">
                        <i class="fas fa-star"></i> +${e.points_reward} pts
                    </span>` : ''}
                </div>
            </div>
        `).join('');
    } else {
        historyContainer.innerHTML = 'No participation history yet.';
    }
}

/* ════════════════════════════════════════════════════════════
   VIEW SWITCHING  (Profile ↔ Edit Profile)
════════════════════════════════════════════════════════════ */
function goEdit() {
    populateEditForm(profile);
    $('view-panel').style.display = 'none';
    $('edit-panel').style.display = 'block';
    $('hdr-view').style.display   = 'none';
    $('hdr-edit').style.display   = 'flex';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goProfile() {
    $('view-panel').style.display = 'block';
    $('edit-panel').style.display = 'none';
    $('hdr-view').style.display   = 'flex';
    $('hdr-edit').style.display   = 'none';
    pendingAvatarFile = null;
    avatarRemoved     = false;
    $('avatar-upload').value = '';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

/* ── FIX 2: Edit button — no guard, always open ── */
$('btn-edit-profile').addEventListener('click', function () {
    goEdit();
});
$('btn-cancel').addEventListener('click', goProfile);

function populateEditForm(p) {
    $('input-name').value       = p.full_name      || '';
    $('input-student-id').value = p.student_number || '';   /* display-only */
    $('input-bio').value        = p.bio            || '';
    updateBioCount('input-bio', 'bio-count');

    const ce = $('input-course');
    for (const o of ce.options) { if (o.value === p.course) { o.selected = true; break; } }
    $('input-year').value = p.year_level || '1';
    autoSection(p.section);

    const eImg = $('edit-avatar-img');
    const eIni = $('edit-avatar-ini');
    const editAvatarSrc = p.avatar_url ? ('../' + p.avatar_url) : '';
    if (editAvatarSrc) {
        eImg.src = editAvatarSrc; eImg.style.display = 'block'; eIni.style.display = 'none';
        $('remove-avatar-btn').style.display = 'flex';
    } else {
        eImg.src = ''; eImg.style.display = 'none';
        eIni.textContent = initials(p.full_name); eIni.style.display = 'block';
        $('remove-avatar-btn').style.display = 'none';
    }
}

/* ════════════════════════════════════════════════════════════
   SAVE EDIT PROFILE
════════════════════════════════════════════════════════════ */
$('btn-save').addEventListener('click', async function () {
    setBtnLoading(this, true);
    const btn = this;

    const fd = new FormData();
    fd.append('action',     'update_profile');
    fd.append('full_name',  $('input-name').value.trim());
    fd.append('course',     $('input-course').value);
    fd.append('year_level', $('input-year').value);
    fd.append('section',    $('input-section').value);
    fd.append('bio',        $('input-bio').value.trim());
    if (pendingAvatarFile) fd.append('avatar', pendingAvatarFile);
    if (avatarRemoved)     fd.append('remove_avatar', '1');

    try {
        const json = await fetch('../api/member_profile_api.php', { method: 'POST', body: fd }).then(r => r.json());
        if (!json.success) {
            showToast(json.message || 'Update failed.', 'danger');
        } else {
            Object.assign(profile, json.data || {});
            if (avatarRemoved) profile.avatar_url = '';
            renderProfile(profile);
            showToast('Profile updated successfully.', 'success');
            goProfile();
        }
    } catch (e) {
        showToast('Network error. Please try again.', 'danger');
    } finally {
        setBtnLoading(btn, false, '<i class="fas fa-check"></i> Save Changes');
    }
});

/* ════════════════════════════════════════════════════════════
   AVATAR UPLOAD / REMOVE
════════════════════════════════════════════════════════════ */
$('avatar-upload').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    if (!['image/jpeg','image/png','image/gif','image/webp'].includes(file.type)) {
        showToast('Only JPEG, PNG, GIF, or WebP images are allowed.', 'danger');
        this.value = ''; return;
    }
    if (file.size > 2 * 1024 * 1024) {
        showToast('Image must be smaller than 2 MB.', 'danger');
        this.value = ''; return;
    }
    pendingAvatarFile = file; avatarRemoved = false;
    const reader = new FileReader();
    reader.onload = e => {
        const src = e.target.result;
        ['edit-avatar-img', 'view-avatar-img'].forEach(id => { const el = $(id); el.src = src; el.style.display = 'block'; });
        ['edit-avatar-ini', 'view-avatar-ini'].forEach(id => { $(id).style.display = 'none'; });
        $('remove-avatar-btn').style.display = 'flex';
    };
    reader.readAsDataURL(file);
});

$('remove-avatar-btn').addEventListener('click', function () {
    pendingAvatarFile = null; avatarRemoved = true;
    $('avatar-upload').value = '';
    ['edit-avatar-img', 'view-avatar-img'].forEach(id => { const el = $(id); el.src=''; el.style.display='none'; });
    const ini = initials($('input-name').value || profile.full_name);
    ['edit-avatar-ini', 'view-avatar-ini'].forEach(id => { const el = $(id); el.textContent = ini; el.style.display = 'block'; });
    this.style.display = 'none';
});

/* ════════════════════════════════════════════════════════════
   SECTION AUTO-FILL
════════════════════════════════════════════════════════════ */
function autoSection(savedSection) {
    const ce   = $('input-course');
    const se   = $('input-section');
    const ini  = ce.options[ce.selectedIndex].dataset.ini;
    const yr   = $('input-year').value;
    const prev = savedSection || se.value;
    se.innerHTML = '';
    for (let i = 1; i <= 3; i++) {
        const v = `${ini} ${yr}0${i}`;
        const o = document.createElement('option');
        o.value = v; o.textContent = v;
        if (v === prev) o.selected = true;
        se.appendChild(o);
    }
    if (!se.value) se.selectedIndex = 0;
}

/* ════════════════════════════════════════════════════════════
   LOGOUT
════════════════════════════════════════════════════════════ */
const logoutModal = $('logoutModal');
$('logoutBtn').addEventListener('click',    () => logoutModal.style.display = 'flex');
$('logoutCancel').addEventListener('click', () => logoutModal.style.display = 'none');
logoutModal.addEventListener('click', e => { if (e.target === logoutModal) logoutModal.style.display = 'none'; });
$('logoutConfirm').addEventListener('click', () => {
    const csrf = qs('meta[name="csrf-token"]');
    fetch('logout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'csrf_token=' + encodeURIComponent(csrf ? csrf.content : ''),
    }).finally(() => { window.location.href = '../log_in.php'; });
});

/* ════════════════════════════════════════════════════════════
   ACCOUNT CENTER HELPERS (referenced from account_center.php)
════════════════════════════════════════════════════════════ */
function acAutoSection(savedSection) {
    const ce  = $('ac-course');
    const se  = $('ac-section');
    const ini = ce.options[ce.selectedIndex].dataset.ini;
    const yr  = $('ac-year').value;
    const prev = savedSection || se.value;
    se.innerHTML = '';
    for (let i = 1; i <= 3; i++) {
        const v = `${ini} ${yr}0${i}`;
        const o = document.createElement('option');
        o.value = v; o.textContent = v;
        if (v === prev) o.selected = true;
        se.appendChild(o);
    }
    if (!se.value) se.selectedIndex = 0;
}

function resetEmailStep() {
    $('ac-new-email').value     = '';
    $('ac-new-email').disabled  = false;
    $('ac-email-code').value    = '';
    $('ac-email-otp-wrap').style.display = 'none';
    $('ac-send-email-btn').style.display = 'flex';
    $('ac-send-email-btn').innerHTML     = '<i class="fas fa-paper-plane"></i> Send Verification Code';
    $('ac-send-email-btn').disabled      = false;
    $('ac-email-timer').textContent      = 'Code expires in 5:00';
    $('ac-email-timer').className        = 'ac-timer';
    clearInterval(emailTimer);
    pendingEmail = '';
}

function resetPwStep() {
    $('ac-pw-step1').style.display = 'block';
    $('ac-pw-step2').style.display = 'none';
    $('ac-pw-code').value    = '';
    $('ac-pw-new').value     = '';
    $('ac-pw-confirm').value = '';
    $('ac-pw-timer').textContent = 'Code expires in 5:00';
    $('ac-pw-timer').className   = 'ac-timer';
    $('ac-send-pw-btn').disabled = false;
    $('ac-send-pw-btn').innerHTML = '<i class="fas fa-paper-plane"></i> Send Verification Code';
    clearInterval(pwTimer);
}

function startTimer(elId, currentInterval, onExpire, setRef) {
    clearInterval(currentInterval);
    let timeLeft = 300;
    const el     = $(elId);
    const id     = setInterval(() => {
        timeLeft--;
        const m = Math.floor(timeLeft / 60);
        const s = timeLeft % 60;
        el.textContent = `Code expires in ${m}:${String(s).padStart(2, '0')}`;
        el.className   = `ac-timer${timeLeft <= 60 ? ' warning' : ''}`;
        if (timeLeft <= 0) { clearInterval(id); el.className = 'ac-timer expired'; onExpire(); }
    }, 1000);
    setRef(id);
}

/* ════════════════════════════════════════════════════════════
   BOOT
════════════════════════════════════════════════════════════ */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadProfile);
} else {
    loadProfile();
}
</script>
</body>
</html>