<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../api/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Profiles – Synctax Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <?php
    $csrf = htmlspecialchars($_SESSION['csrf_token']  ?? '', ENT_QUOTES, 'UTF-8');
    $role = htmlspecialchars($_SESSION['member_role'] ?? '', ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars($_SESSION['member_name'] ?? '', ENT_QUOTES, 'UTF-8');

    // ── Fetch all active members with full data ────────────────
    $members = $pdo->query("
        SELECT m.*,
               COALESCE(mp.total_points, 0) AS total_points,
               (SELECT COUNT(*) FROM member_badges mb WHERE mb.member_id = m.id) AS badge_count
        FROM members m
        LEFT JOIN member_points mp ON mp.member_id = m.id
        WHERE m.deleted_at IS NULL AND m.status != 'pending'
        ORDER BY total_points DESC
    ")->fetchAll();

    // Rank assignment
    foreach ($members as $i => &$m) { $m['rank'] = $i + 1; }
    unset($m);

    // Pre-fetch badges per member
    $badgesMap = [];
    foreach ($members as $m) {
        $bStmt = $pdo->prepare("
            SELECT b.name, b.icon, b.color, b.bg_color, b.border_color, b.description, mb.earned_at
            FROM member_badges mb
            JOIN badges b ON b.id = mb.badge_id
            WHERE mb.member_id = ? AND b.is_active = 1
            ORDER BY mb.earned_at DESC
        ");
        $bStmt->execute([$m['id']]);
        $badgesMap[$m['id']] = $bStmt->fetchAll();
    }
    ?>
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $role ?>">
    <meta name="member-name" content="<?= $name ?>">

<style>
/* ── Member table ─────────────────────────────────────── */
.mp-table-wrap {
    background: var(--color-card, rgba(255,255,255,0.03));
    border: 1px solid var(--color-border, rgba(168,85,247,0.15));
    border-radius: 16px;
    overflow: hidden;
}
.mp-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.84rem;
}
.mp-table th {
    padding: 12px 16px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--color-text-muted);
    background: rgba(0,0,0,0.15);
    border-bottom: 1px solid rgba(255,255,255,0.06);
    white-space: nowrap;
    cursor: pointer;
    user-select: none;
}
.mp-table th:hover { color: var(--color-text-primary); }
.mp-table th .sort-arrow { margin-left: 4px; opacity: 0.4; font-size: 0.65rem; }
.mp-table th.sorted .sort-arrow { opacity: 1; color: var(--color-primary, #a855f7); }

.mp-table td {
    padding: 12px 16px;
    border-bottom: 1px solid rgba(255,255,255,0.04);
    color: var(--color-text-secondary);
    vertical-align: middle;
}
.mp-table tr:last-child td { border-bottom: none; }
.mp-table tr:hover td { background: rgba(168,85,247,0.04); }

.mp-avatar {
    width: 38px; height: 38px;
    border-radius: 50%;
    background: linear-gradient(135deg, #a855f7, #7c3aed);
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 0.82rem; color: #fff;
    flex-shrink: 0; overflow: hidden; position: relative;
}
.mp-avatar img { width: 100%; height: 100%; object-fit: cover; position: absolute; inset: 0; border-radius: 50%; }

.mp-name-cell { display: flex; align-items: center; gap: 10px; }
.mp-name { font-weight: 600; color: var(--color-text-primary); }
.mp-sub  { font-size: 0.72rem; color: var(--color-text-muted); }

.mp-status {
    display: inline-block;
    padding: 3px 10px; border-radius: 999px;
    font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
}
.mp-status.active   { background: rgba(16,185,129,0.12); color: #34d399; border: 1px solid rgba(16,185,129,0.25); }
.mp-status.inactive { background: rgba(239,68,68,0.1);   color: #f87171; border: 1px solid rgba(239,68,68,0.2);  }

.mp-rank-badge {
    font-weight: 800;
    font-size: 0.82rem;
    color: var(--color-text-muted);
}
.mp-rank-badge.r1 { color: #fbbf24; }
.mp-rank-badge.r2 { color: #94a3b8; }
.mp-rank-badge.r3 { color: #d97706; }

.mp-btn {
    padding: 5px 12px;
    border-radius: 8px;
    border: 1px solid rgba(168,85,247,0.3);
    background: rgba(168,85,247,0.08);
    color: var(--color-purple-300, #c084fc);
    font-size: 0.75rem; font-weight: 600;
    cursor: pointer; transition: all 0.15s;
    white-space: nowrap;
}
.mp-btn:hover { background: rgba(168,85,247,0.2); border-color: rgba(168,85,247,0.5); }
.mp-btn.reg {
    border-color: rgba(59,130,246,0.3);
    background: rgba(59,130,246,0.08);
    color: #93c5fd;
    margin-left: 6px;
}
.mp-btn.reg:hover { background: rgba(59,130,246,0.2); border-color: rgba(59,130,246,0.5); }

/* ── Search + filters ─────────────────────────────────── */
.mp-toolbar {
    display: flex; gap: 12px; align-items: center;
    flex-wrap: wrap; margin-bottom: 16px;
}
.mp-search-wrap { position: relative; flex: 1; min-width: 200px; }
.mp-search {
    width: 100%;
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(168,85,247,0.2);
    border-radius: 999px;
    padding: 9px 18px 9px 40px;
    color: var(--color-text-primary);
    font-size: 0.84rem;
    transition: border-color 0.15s;
}
.mp-search:focus { outline: none; border-color: rgba(168,85,247,0.5); box-shadow: 0 0 0 3px rgba(168,85,247,0.1); }
.mp-search-icon { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--color-text-muted); font-size: 0.8rem; pointer-events: none; }
.mp-select {
    padding: 8px 14px;
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(168,85,247,0.2);
    border-radius: 10px;
    color: var(--color-text-secondary);
    font-size: 0.82rem;
    cursor: pointer;
}
.mp-select:focus { outline: none; border-color: rgba(168,85,247,0.5); }
.mp-count { font-size: 0.78rem; color: var(--color-text-muted); margin-left: auto; }

/* ── Profile Detail Modal ─────────────────────────────── */
.pm-overlay {
    position: fixed; inset: 0; z-index: 9000;
    background: rgba(0,0,0,0.75);
    backdrop-filter: blur(8px);
    display: none; align-items: center; justify-content: center;
    padding: 20px;
}
.pm-overlay.active { display: flex; }

@keyframes pmIn { from { opacity:0; transform:scale(0.95) translateY(14px); } to { opacity:1; transform:scale(1) translateY(0); } }

.pm-modal {
    background: #0e0a1a;
    border: 1px solid rgba(168,85,247,0.3);
    border-radius: 20px;
    width: 100%; max-width: 580px;
    max-height: 90vh;
    overflow-y: auto;
    animation: pmIn 0.25s ease;
    box-shadow: 0 24px 80px rgba(0,0,0,0.8);
    scrollbar-width: thin;
    scrollbar-color: rgba(168,85,247,0.3) transparent;
}
.pm-modal::-webkit-scrollbar { width: 4px; }
.pm-modal::-webkit-scrollbar-thumb { background: rgba(168,85,247,0.3); border-radius: 2px; }

.pm-modal-header {
    padding: 28px 28px 20px;
    background: linear-gradient(135deg, rgba(168,85,247,0.12), rgba(124,58,237,0.05));
    border-bottom: 1px solid rgba(168,85,247,0.15);
    display: flex; gap: 20px; align-items: flex-start;
    position: relative;
}
.pm-modal-close {
    position: absolute; top: 14px; right: 14px;
    width: 32px; height: 32px; border-radius: 8px;
    background: rgba(168,85,247,0.08); border: 1px solid rgba(168,85,247,0.2);
    color: var(--color-purple-400, #c084fc);
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: 0.85rem; transition: all 0.15s;
}
.pm-modal-close:hover { background: rgba(168,85,247,0.2); }

.pm-modal-avatar {
    width: 88px; height: 88px; border-radius: 50%;
    background: linear-gradient(135deg, #a855f7, #7c3aed);
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 1.8rem; color: #fff;
    border: 3px solid rgba(168,85,247,0.5);
    box-shadow: 0 0 30px rgba(168,85,247,0.35);
    flex-shrink: 0; overflow: hidden; position: relative;
}
.pm-modal-avatar img { width: 100%; height: 100%; object-fit: cover; position: absolute; inset: 0; border-radius: 50%; }

.pm-modal-info { flex: 1; }
.pm-modal-name { font-size: 1.15rem; font-weight: 800; color: var(--color-text-primary); margin-bottom: 4px; }
.pm-modal-role { display: inline-block; padding: 2px 10px; border-radius: 999px; background: rgba(168,85,247,0.15); border: 1px solid rgba(168,85,247,0.3); color: #c084fc; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; margin-bottom: 6px; }
.pm-modal-status { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; margin-left: 4px; }
.pm-modal-status.active   { background: rgba(16,185,129,0.12); color: #34d399; border: 1px solid rgba(16,185,129,0.25); }
.pm-modal-status.inactive { background: rgba(239,68,68,0.1);   color: #f87171; border: 1px solid rgba(239,68,68,0.2);  }
.pm-modal-detail { font-size: 0.78rem; color: var(--color-text-muted); margin-top: 4px; }

.pm-stats-row {
    display: flex; gap: 0;
    border-bottom: 1px solid rgba(255,255,255,0.05);
}
.pm-stat-box {
    flex: 1; text-align: center;
    padding: 14px 10px;
    border-right: 1px solid rgba(255,255,255,0.05);
    background: rgba(0,0,0,0.15);
}
.pm-stat-box:last-child { border-right: none; }
.pm-stat-box .val { font-size: 1.05rem; font-weight: 800; color: #c084fc; font-family: 'Unbounded', sans-serif; }
.pm-stat-box .lbl { font-size: 0.62rem; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.07em; }

.pm-tabs {
    display: flex; gap: 4px;
    padding: 12px 20px 0;
    border-bottom: 1px solid rgba(255,255,255,0.06);
}
.pm-tab {
    padding: 8px 16px; border: none; background: transparent;
    color: var(--color-text-muted); font-size: 0.78rem; font-weight: 600;
    cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px;
    transition: all 0.15s;
}
.pm-tab:hover { color: var(--color-text-primary); }
.pm-tab.active { color: #c084fc; border-bottom-color: #a855f7; }

.pm-tab-body { padding: 20px 24px; }
.pm-tab-panel { display: none; }
.pm-tab-panel.active { display: block; }

.pm-field-row {
    display: flex; align-items: flex-start; gap: 8px;
    padding: 9px 0;
    border-bottom: 1px solid rgba(255,255,255,0.04);
    font-size: 0.82rem;
}
.pm-field-row:last-child { border-bottom: none; }
.pm-field-label { width: 140px; flex-shrink: 0; color: var(--color-text-muted); font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; padding-top: 1px; }
.pm-field-val { flex: 1; color: var(--color-text-primary); word-break: break-all; }
.pm-field-val.muted { color: var(--color-text-muted); font-style: italic; }

.pm-id-photo { margin-top: 12px; }
.pm-id-photo img {
    max-width: 100%; border-radius: 10px;
    border: 1px solid rgba(168,85,247,0.2);
}
.pm-id-placeholder {
    padding: 24px; text-align: center;
    background: rgba(255,255,255,0.02);
    border-radius: 10px; border: 1px dashed rgba(168,85,247,0.2);
    color: var(--color-text-muted); font-size: 0.8rem;
}

.pm-badge-list { display: flex; flex-wrap: wrap; gap: 8px; }
.pm-badge-chip {
    display: flex; align-items: center; gap: 6px;
    padding: 6px 12px; border-radius: 8px;
    font-size: 0.75rem; font-weight: 600; border: 1px solid;
}

.pm-no-data {
    text-align: center; padding: 28px;
    color: var(--color-text-muted); font-size: 0.82rem;
}
.pm-no-data i { font-size: 1.8rem; display: block; margin-bottom: 8px; opacity: 0.3; }

/* ── Registration info modal ──────────────────────────── */
.reg-overlay {
    position: fixed; inset: 0; z-index: 9100;
    background: rgba(0,0,0,0.8); backdrop-filter: blur(8px);
    display: none; align-items: center; justify-content: center; padding: 20px;
}
.reg-overlay.active { display: flex; }
.reg-modal {
    background: #0e0a1a;
    border: 1px solid rgba(59,130,246,0.35);
    border-radius: 18px; width: 100%; max-width: 460px;
    max-height: 88vh; overflow-y: auto;
    animation: pmIn 0.25s ease;
    box-shadow: 0 24px 80px rgba(0,0,0,0.8), 0 0 40px rgba(59,130,246,0.1);
    scrollbar-width: thin; scrollbar-color: rgba(59,130,246,0.3) transparent;
}
.reg-modal::-webkit-scrollbar { width: 4px; }
.reg-modal::-webkit-scrollbar-thumb { background: rgba(59,130,246,0.3); border-radius: 2px; }

.reg-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 18px 22px;
    background: linear-gradient(135deg, rgba(59,130,246,0.12), rgba(37,99,235,0.06));
    border-bottom: 1px solid rgba(59,130,246,0.15);
}
.reg-title { display: flex; align-items: center; gap: 10px; }
.reg-title-icon {
    width: 36px; height: 36px; border-radius: 10px;
    background: rgba(59,130,246,0.15); border: 1px solid rgba(59,130,246,0.3);
    display: flex; align-items: center; justify-content: center;
    color: #93c5fd; font-size: 0.95rem;
}
.reg-title h3 { margin: 0; font-size: 1rem; font-weight: 700; color: var(--color-text-primary); }
.reg-close {
    width: 30px; height: 30px; border-radius: 8px;
    background: rgba(59,130,246,0.08); border: 1px solid rgba(59,130,246,0.2);
    color: #93c5fd; display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: 0.8rem; transition: all 0.15s;
}
.reg-close:hover { background: rgba(59,130,246,0.2); }
.reg-body { padding: 20px 22px; }
.reg-section-title {
    font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.1em; color: #93c5fd; margin-bottom: 10px;
    display: flex; align-items: center; gap: 8px;
}
.reg-section-title::after { content: ''; flex: 1; height: 1px; background: rgba(59,130,246,0.15); }
.reg-field { display: flex; align-items: flex-start; gap: 8px; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.04); font-size: 0.81rem; }
.reg-field:last-child { border-bottom: none; }
.reg-field-label { width: 130px; flex-shrink: 0; color: var(--color-text-muted); font-size: 0.72rem; font-weight: 600; text-transform: uppercase; padding-top: 1px; }
.reg-field-val { flex: 1; color: var(--color-text-primary); word-break: break-all; }
.reg-field-val.muted { color: var(--color-text-muted); font-style: italic; }
.reg-id-photo { margin-top: 14px; }
.reg-id-photo img { max-width: 100%; border-radius: 10px; border: 1px solid rgba(59,130,246,0.2); }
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
            <div class="s-avatar"></div>
            <div class="user-info">
                <div class="user-name"></div>
                <div class="user-pts"></div>
            </div>
        </div>

        <ul class="nav-menu">
            <li class="nav-item"><a class="nav-link" href="index.php" data-label="Dashboard"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-members.php" data-label="Members"><i class="fas fa-users"></i><span class="nav-text">Manage Members</span></a></li>
            <li class="nav-item"><a class="nav-link active" href="member-profiles.php" data-label="Profiles"><i class="fas fa-id-card"></i><span class="nav-text">Member Profiles</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-events.php" data-label="Events"><i class="fas fa-calendar-alt"></i><span class="nav-text">Manage Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-announcements.php" data-label="Announcements"><i class="fas fa-bullhorn"></i><span class="nav-text">Manage Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-voting.php" data-label="Voting"><i class="fas fa-vote-yea"></i><span class="nav-text">Manage Voting</span></a></li>
            <li class="nav-item"><a class="nav-link" href="assign-points.php" data-label="Points"><i class="fas fa-star"></i><span class="nav-text">Assign Points</span></a></li>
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
                    <div class="logo-img-wrap"><img src="assets/image/logo1.png" alt="Logo"></div>
                    <span class="header-tagline-label">Synctax Society</span>
                    <span class="header-tagline">Admin Panel</span>
                </div>
            </div>
            <div class="header-user">
                <img src="assets/image/admin-avatar.png" alt="Avatar" class="header-avatar" style="width:36px;height:36px;border-radius:50%;object-fit:cover;display:none;">
                <div class="s-avatar" style="display:none;"></div>
                <span class="header-username"><?= $name ?></span>
            </div>
        </header>

        <main class="main-content">

            <div class="page-header">
                <h1 style="font-size:1.6rem;font-weight:800;color:var(--color-text-primary);">Member Profiles</h1>
                <p style="color:var(--color-text-secondary);font-size:0.85rem;margin-top:4px;">View detailed profiles, stats, badges, and registration info for all members.</p>
            </div>

            <!-- Toolbar -->
            <div class="mp-toolbar">
                <div class="mp-search-wrap">
                    <i class="fas fa-search mp-search-icon"></i>
                    <input type="text" class="mp-search" id="mpSearch" placeholder="Search by name, email, or student number…">
                </div>
                <select class="mp-select" id="mpStatusFilter">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <select class="mp-select" id="mpCourseFilter">
                    <option value="">All Courses</option>
                    <?php
                    $courses = array_unique(array_filter(array_column($members, 'course')));
                    sort($courses);
                    foreach ($courses as $c):
                    ?>
                    <option value="<?= htmlspecialchars($c, ENT_QUOTES) ?>"><?= htmlspecialchars($c, ENT_QUOTES) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="mp-count" id="mpCount"><?= count($members) ?> members</div>
            </div>

            <!-- Table -->
            <div class="mp-table-wrap">
                <table class="mp-table" id="mpTable">
                    <thead>
                        <tr>
                            <th data-col="rank">Rank <span class="sort-arrow">▲</span></th>
                            <th data-col="name">Member <span class="sort-arrow"></span></th>
                            <th data-col="course">Course <span class="sort-arrow"></span></th>
                            <th data-col="points">Points <span class="sort-arrow"></span></th>
                            <th data-col="events">Events <span class="sort-arrow"></span></th>
                            <th data-col="badges">Badges <span class="sort-arrow"></span></th>
                            <th data-col="status">Status <span class="sort-arrow"></span></th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="mpTbody">
                    <?php foreach ($members as $m):
                        $mInit = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', trim($m['full_name'])), 0, 2)));
                        $rClass = $m['rank'] === 1 ? 'r1' : ($m['rank'] === 2 ? 'r2' : ($m['rank'] === 3 ? 'r3' : ''));
                    ?>
                    <tr data-id="<?= $m['id'] ?>"
                        data-name="<?= htmlspecialchars(strtolower($m['full_name']), ENT_QUOTES) ?>"
                        data-email="<?= htmlspecialchars(strtolower($m['email']), ENT_QUOTES) ?>"
                        data-student="<?= htmlspecialchars(strtolower($m['student_number'] ?? ''), ENT_QUOTES) ?>"
                        data-course="<?= htmlspecialchars(strtolower($m['course'] ?? ''), ENT_QUOTES) ?>"
                        data-status="<?= $m['status'] ?>"
                        data-rank="<?= $m['rank'] ?>"
                        data-points="<?= $m['total_points'] ?>"
                        data-events="<?= $m['events_attended'] ?>"
                        data-badges="<?= $m['badge_count'] ?>">
                        <td><span class="mp-rank-badge <?= $rClass ?>">#<?= $m['rank'] ?></span></td>
                        <td>
                            <div class="mp-name-cell">
                                <div class="mp-avatar">
                                    <?= htmlspecialchars($mInit ?: '?', ENT_QUOTES) ?>
                                    <?php if (!empty($m['avatar_url'])): ?>
                                    <img src="<?= htmlspecialchars($m['avatar_url'], ENT_QUOTES) ?>" alt="">
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="mp-name"><?= htmlspecialchars($m['full_name'], ENT_QUOTES) ?></div>
                                    <div class="mp-sub"><?= htmlspecialchars($m['email'], ENT_QUOTES) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($m['course'] ?? '—', ENT_QUOTES) ?><?= $m['year_level'] ? ' · ' . htmlspecialchars($m['year_level'], ENT_QUOTES) : '' ?></td>
                        <td style="font-weight:700;color:#c084fc;"><?= number_format($m['total_points']) ?></td>
                        <td><?= $m['events_attended'] ?></td>
                        <td><?= $m['badge_count'] ?></td>
                        <td><span class="mp-status <?= $m['status'] ?>"><?= ucfirst($m['status']) ?></span></td>
                        <td>
                            <button class="mp-btn" onclick="openProfile(<?= $m['id'] ?>)"><i class="fas fa-eye" style="margin-right:4px;"></i>View</button>
                            <button class="mp-btn reg" onclick="openReg(<?= $m['id'] ?>)"><i class="fas fa-file-alt" style="margin-right:4px;"></i>Reg Info</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>
</div>

<!-- ══ PROFILE DETAIL MODAL ══ -->
<div class="pm-overlay" id="pmOverlay" onclick="closePmIfOutside(event)">
    <div class="pm-modal" id="pmModal">
        <div class="pm-modal-header">
            <button class="pm-modal-close" onclick="closePm()"><i class="fas fa-times"></i></button>
            <div class="pm-modal-avatar" id="pmAv">?</div>
            <div class="pm-modal-info">
                <div class="pm-modal-name" id="pmMName">—</div>
                <span class="pm-modal-role" id="pmMRole">Member</span>
                <span class="pm-modal-status" id="pmMStatus">Active</span>
                <div class="pm-modal-detail" id="pmMDetail">—</div>
            </div>
        </div>

        <div class="pm-stats-row">
            <div class="pm-stat-box"><div class="val" id="pmSRank">—</div><div class="lbl">Rank</div></div>
            <div class="pm-stat-box"><div class="val" id="pmSPoints">—</div><div class="lbl">Points</div></div>
            <div class="pm-stat-box"><div class="val" id="pmSEvents">—</div><div class="lbl">Events</div></div>
            <div class="pm-stat-box"><div class="val" id="pmSBadges">—</div><div class="lbl">Badges</div></div>
        </div>

        <div class="pm-tabs">
            <button class="pm-tab active" onclick="switchTab('profile')">Profile</button>
            <button class="pm-tab" onclick="switchTab('badges')">Badges</button>
            <button class="pm-tab" onclick="switchTab('account')">Account</button>
        </div>

        <div class="pm-tab-body">
            <!-- Profile tab -->
            <div class="pm-tab-panel active" id="tab-profile">
                <div id="pmProfileFields"></div>
                <div id="pmBioSection" style="margin-top:14px;display:none;">
                    <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--color-text-muted);margin-bottom:6px;">Bio</div>
                    <div id="pmBioText" style="font-size:0.83rem;color:var(--color-text-secondary);line-height:1.6;font-style:italic;"></div>
                </div>
            </div>
            <!-- Badges tab -->
            <div class="pm-tab-panel" id="tab-badges">
                <div id="pmBadgesList"></div>
            </div>
            <!-- Account tab -->
            <div class="pm-tab-panel" id="tab-account">
                <div id="pmAccountFields"></div>
            </div>
        </div>
    </div>
</div>

<!-- ══ REGISTRATION INFO MODAL ══ -->
<div class="reg-overlay" id="regOverlay" onclick="closeRegIfOutside(event)">
    <div class="reg-modal">
        <div class="reg-header">
            <div class="reg-title">
                <div class="reg-title-icon"><i class="fas fa-file-alt"></i></div>
                <h3>Registration Info</h3>
            </div>
            <button class="reg-close" onclick="closeReg()"><i class="fas fa-times"></i></button>
        </div>
        <div class="reg-body" id="regBody">
            <div style="text-align:center;padding:30px;color:var(--color-text-muted);">
                <i class="fas fa-spinner fa-spin" style="font-size:1.5rem;"></i>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="navbar.js"></script>
<script>
// ── All member data from PHP ───────────────────────────────────
const ALL_MEMBERS = <?= json_encode(array_map(fn($m) => [
    'id'             => $m['id'],
    'full_name'      => $m['full_name'],
    'email'          => $m['email'],
    'student_number' => $m['student_number'] ?? '',
    'course'         => $m['course'] ?? '',
    'year_level'     => $m['year_level'] ?? '',
    'section'        => $m['section'] ?? '',
    'position'       => $m['position'] ?? '',
    'department'     => $m['department'] ?? '',
    'phone'          => $m['phone'] ?? '',
    'bio'            => $m['bio'] ?? '',
    'avatar_url'     => $m['avatar_url'] ?? '',
    'id_image_path'  => $m['id_image_path'] ?? '',
    'role'           => $m['role'],
    'status'         => $m['status'],
    'total_points'   => $m['total_points'],
    'events_attended'=> $m['events_attended'],
    'badge_count'    => $m['badge_count'],
    'rank'           => $m['rank'],
    'created_at'     => $m['created_at'],
], $members), JSON_HEX_TAG | JSON_HEX_QUOT) ?>;

const BADGES_MAP = {};
<?php foreach ($members as $m):
    echo 'BADGES_MAP[' . $m['id'] . '] = ' . json_encode($badgesMap[$m['id']] ?? [], JSON_HEX_TAG | JSON_HEX_QUOT) . ";\n";
endforeach; ?>

// ── Search & Filter ────────────────────────────────────────────
function filterTable() {
    const q      = document.getElementById('mpSearch').value.toLowerCase();
    const status = document.getElementById('mpStatusFilter').value;
    const course = document.getElementById('mpCourseFilter').value.toLowerCase();
    const rows   = document.querySelectorAll('#mpTbody tr');
    let visible  = 0;

    rows.forEach(row => {
        const n  = row.dataset.name;
        const e  = row.dataset.email;
        const s  = row.dataset.student;
        const c  = row.dataset.course;
        const st = row.dataset.status;

        let show = true;
        if (q && !n.includes(q) && !e.includes(q) && !s.includes(q)) show = false;
        if (status && st !== status) show = false;
        if (course && !c.includes(course)) show = false;

        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('mpCount').textContent = visible + ' member' + (visible !== 1 ? 's' : '');
}

document.getElementById('mpSearch').addEventListener('input', filterTable);
document.getElementById('mpStatusFilter').addEventListener('change', filterTable);
document.getElementById('mpCourseFilter').addEventListener('change', filterTable);

// ── Column sort ────────────────────────────────────────────────
let sortCol = 'rank', sortAsc = true;
document.querySelectorAll('.mp-table th[data-col]').forEach(th => {
    th.addEventListener('click', function() {
        const col = this.dataset.col;
        if (sortCol === col) sortAsc = !sortAsc;
        else { sortCol = col; sortAsc = col === 'name'; }

        document.querySelectorAll('.mp-table th').forEach(h => { h.classList.remove('sorted'); h.querySelector('.sort-arrow') && (h.querySelector('.sort-arrow').textContent = ''); });
        this.classList.add('sorted');
        if (this.querySelector('.sort-arrow')) this.querySelector('.sort-arrow').textContent = sortAsc ? '▲' : '▼';

        const tbody = document.getElementById('mpTbody');
        const rows  = Array.from(tbody.querySelectorAll('tr'));
        rows.sort((a, b) => {
            let av = a.dataset[col] || '', bv = b.dataset[col] || '';
            if (!isNaN(av) && !isNaN(bv)) { av = parseFloat(av); bv = parseFloat(bv); }
            if (av < bv) return sortAsc ? -1 : 1;
            if (av > bv) return sortAsc ? 1 : -1;
            return 0;
        });
        rows.forEach(r => tbody.appendChild(r));
    });
});

// ── Profile Modal ──────────────────────────────────────────────
function initials(name) {
    return name.trim().split(/\s+/).slice(0,2).map(w => w[0].toUpperCase()).join('');
}

function switchTab(tab) {
    document.querySelectorAll('.pm-tab').forEach((t, i) => {
        const tabs = ['profile','badges','account'];
        t.classList.toggle('active', tabs[i] === tab);
    });
    document.querySelectorAll('.pm-tab-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
}

function openProfile(id) {
    const m = ALL_MEMBERS.find(x => x.id === id);
    if (!m) return;

    document.getElementById('pmOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
    switchTab('profile');

    // Avatar
    const avEl = document.getElementById('pmAv');
    avEl.innerHTML = initials(m.full_name);
    if (m.avatar_url) {
        const img = document.createElement('img');
        img.src = m.avatar_url; img.alt = '';
        avEl.appendChild(img);
    }

    // Header
    document.getElementById('pmMName').textContent = m.full_name;
    document.getElementById('pmMRole').textContent = m.role;
    const stEl = document.getElementById('pmMStatus');
    stEl.textContent = m.status.charAt(0).toUpperCase() + m.status.slice(1);
    stEl.className = 'pm-modal-status ' + m.status;
    document.getElementById('pmMDetail').textContent = [m.course, m.year_level, m.section].filter(Boolean).join(' · ') || 'No course info';

    // Stats
    document.getElementById('pmSRank').textContent   = '#' + m.rank;
    document.getElementById('pmSPoints').textContent = m.total_points.toLocaleString();
    document.getElementById('pmSEvents').textContent = m.events_attended;
    document.getElementById('pmSBadges').textContent = m.badge_count;

    // Profile fields
    const pf = document.getElementById('pmProfileFields');
    const profileRows = [
        ['Course',      m.course],
        ['Year Level',  m.year_level],
        ['Section',     m.section],
        ['Position',    m.position],
        ['Department',  m.department],
        ['Phone',       m.phone],
    ];
    pf.innerHTML = profileRows.map(([label, val]) => `
        <div class="pm-field-row">
            <span class="pm-field-label">${label}</span>
            <span class="pm-field-val ${val ? '' : 'muted'}">${val || 'Not set'}</span>
        </div>`).join('');

    // Bio
    const bioSec = document.getElementById('pmBioSection');
    if (m.bio && m.bio.trim()) {
        document.getElementById('pmBioText').textContent = m.bio;
        bioSec.style.display = '';
    } else {
        bioSec.style.display = 'none';
    }

    // Account fields
    const af = document.getElementById('pmAccountFields');
    const joined = new Date(m.created_at);
    af.innerHTML = [
        ['Email',          m.email],
        ['Student No.',    m.student_number || 'Not set'],
        ['Role',           m.role],
        ['Status',         m.status.charAt(0).toUpperCase() + m.status.slice(1)],
        ['Member Since',   joined.toLocaleDateString('en-US', { year:'numeric', month:'long', day:'numeric' })],
        ['Total Points',   m.total_points.toLocaleString()],
        ['Events Attended',m.events_attended],
    ].map(([label, val]) => `
        <div class="pm-field-row">
            <span class="pm-field-label">${label}</span>
            <span class="pm-field-val">${val}</span>
        </div>`).join('');

    // Badges
    const bl = document.getElementById('pmBadgesList');
    const badges = BADGES_MAP[id] || [];
    if (badges.length === 0) {
        bl.innerHTML = '<div class="pm-no-data"><i class="fas fa-medal"></i>No badges earned yet.</div>';
    } else {
        bl.innerHTML = '<div class="pm-badge-list">' + badges.map(b => `
            <div class="pm-badge-chip" style="background:${b.bg_color};border-color:${b.border_color};">
                <i class="${b.icon}" style="color:${b.color};"></i>
                <span style="color:${b.color};">${b.name}</span>
            </div>`).join('') + '</div>';
    }
}

function closePm() {
    document.getElementById('pmOverlay').classList.remove('active');
    document.body.style.overflow = '';
}
function closePmIfOutside(e) { if (e.target === document.getElementById('pmOverlay')) closePm(); }

// ── Registration Info Modal ────────────────────────────────────
function openReg(id) {
    const m = ALL_MEMBERS.find(x => x.id === id);
    if (!m) return;

    document.getElementById('regOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';

    const joined = new Date(m.created_at);
    const fields = [
        { section: 'Personal Information' },
        ['Full Name',       m.full_name],
        ['Email Address',   m.email],
        ['Phone',           m.phone || null],
        { section: 'Academic Information' },
        ['Student Number',  m.student_number || null],
        ['Course',          m.course || null],
        ['Year Level',      m.year_level || null],
        ['Section',         m.section || null],
        { section: 'Organization Role' },
        ['Role',            m.role],
        ['Position',        m.position || null],
        ['Department',      m.department || null],
        { section: 'Account Details' },
        ['Status',          m.status.charAt(0).toUpperCase() + m.status.slice(1)],
        ['Registered On',   joined.toLocaleDateString('en-US', { year:'numeric', month:'long', day:'numeric' })],
    ];

    let html = '';
    fields.forEach(f => {
        if (f.section) {
            html += `<div class="reg-section-title">${f.section}</div>`;
        } else {
            const [label, val] = f;
            html += `
            <div class="reg-field">
                <span class="reg-field-label">${label}</span>
                <span class="reg-field-val ${val ? '' : 'muted'}">${val || 'Not provided'}</span>
            </div>`;
        }
    });

    // ID Photo
    if (m.id_image_path) {
        html += `
        <div style="margin-top:14px;">
            <div class="reg-section-title">Student ID Photo</div>
            <div class="reg-id-photo">
                <img src="${m.id_image_path}" alt="Student ID">
            </div>
        </div>`;
    } else {
        html += `
        <div style="margin-top:14px;">
            <div class="reg-section-title">Student ID Photo</div>
            <div class="pm-id-placeholder"><i class="fas fa-image" style="font-size:1.5rem;display:block;margin-bottom:8px;opacity:0.3;"></i>No ID photo on file.</div>
        </div>`;
    }

    document.getElementById('regBody').innerHTML = html;
}

function closeReg() {
    document.getElementById('regOverlay').classList.remove('active');
    document.body.style.overflow = '';
}
function closeRegIfOutside(e) { if (e.target === document.getElementById('regOverlay')) closeReg(); }

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closePm(); closeReg(); }
});

// Admin logout
const logoutBtn = document.getElementById('logoutBtn');
if (logoutBtn) {
    logoutBtn.addEventListener('click', () => {
        fetch('../api/auth_api.php', {
            method: 'POST', credentials: 'include',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            body: JSON.stringify({ action: 'logout' })
        }).finally(() => { window.location.href = '../log_in.php'; });
    });
}
</script>
</body>
</html>