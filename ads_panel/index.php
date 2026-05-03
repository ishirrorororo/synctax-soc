<!DOCTYPE html>
<?php
require_once __DIR__ . '/auth_guard.php';

/* ══════════════════════════════════════════════════════
   DB CONNECTION
   ══════════════════════════════════════════════════════ */
$db_connected = false;
$pdo          = null;

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=member;charset=utf8mb4',
        'root', '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 3,
        ]
    );
    $db_connected = true;
} catch (PDOException $e) {
    // silently fall through — UI shows "no database connection"
}

/* ══════════════════════════════════════════════════════
   QUICK STATS  (Engagement Rate + Total Participation REMOVED)
   ══════════════════════════════════════════════════════ */
$stat_total     = 0;
$stat_active    = 0;
$stat_pending   = 0;
$stat_new_month = 0;

if ($db_connected) {
    $q = function($sql, $p = []) use ($pdo) {
        $st = $pdo->prepare($sql); $st->execute($p); return (int)$st->fetchColumn();
    };
    $stat_total = $q("SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND role NOT IN ('Admin','admin') AND status IN ('active','inactive')");
    $stat_active    = $q("SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND role NOT IN ('Admin','admin') AND status='active'");
    $stat_pending   = $q("SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND role NOT IN ('Admin','admin') AND status='pending'");
    $stat_new_month = $q("SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND role NOT IN ('Admin','admin')
                          AND YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())");
}

/* ══════════════════════════════════════════════════════
   LINE GRAPH — members joined Jan–Dec (current year)
   ══════════════════════════════════════════════════════ */
$current_year  = (int)date('Y');
$current_month = (int)date('n');
$monthly_joins = array_fill(0, 12, null);

if ($db_connected) {
    try {
        $st = $pdo->prepare(
            "SELECT MONTH(created_at) AS mo, COUNT(*) AS cnt
             FROM members
             WHERE YEAR(created_at) = ?
               AND deleted_at IS NULL
               AND role NOT IN ('Admin','admin')
             GROUP BY MONTH(created_at)"
        );
        $st->execute([$current_year]);
        foreach ($st->fetchAll() as $row) {
            $monthly_joins[(int)$row['mo'] - 1] = (int)$row['cnt'];
        }
        // Null out future months — don't project the line forward
        for ($i = $current_month; $i < 12; $i++) {
            $monthly_joins[$i] = null;
        }
    } catch (PDOException $e) {}
}

$chart_json     = json_encode($monthly_joins);
$has_chart_data = $db_connected && count(array_filter($monthly_joins, function($v){ return $v !== null; })) > 0;

/* ══════════════════════════════════════════════════════
   RECENT ACTIVITY — from audit_log
   ══════════════════════════════════════════════════════ */
$recent_activity = [];
if ($db_connected) {
    try {
        $st = $pdo->query(
            "SELECT action, admin_name, target_name, created_at
             FROM audit_log ORDER BY created_at DESC LIMIT 6"
        );
        $recent_activity = $st->fetchAll();
    } catch (PDOException $e) {}
}

/* helpers */
$csrf   = htmlspecialchars($_SESSION['csrf_token']   ?? '', ENT_QUOTES, 'UTF-8');
$role   = htmlspecialchars($_SESSION['member_role']  ?? '', ENT_QUOTES, 'UTF-8');
$name   = htmlspecialchars($_SESSION['member_name']  ?? '', ENT_QUOTES, 'UTF-8');
// ADDED: avatar path from session (e.g. "uploads/avatars/abc.jpg" or "" for initials fallback)
$avatar = htmlspecialchars($_SESSION['member_avatar'] ?? '', ENT_QUOTES, 'UTF-8');

function time_ago($dt) {
    $diff = time() - strtotime($dt);
    if ($diff < 60)    return 'just now';
    if ($diff < 3600)  return floor($diff/60).'m ago';
    if ($diff < 86400) return floor($diff/3600).'h ago';
    return floor($diff/86400).'d ago';
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – Synctax Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <meta name="csrf-token"  content="<?php echo $csrf; ?>">
    <meta name="member-role" content="<?php echo $role; ?>">
    <meta name="member-name" content="<?php echo $name; ?>">
    <!-- ADDED: avatar path for JS sidebar/header init -->
    <meta name="member-avatar" content="<?php echo $avatar; ?>">

    <style>
    .db-no-conn-banner {
        display:flex; align-items:center; gap:10px;
        background:rgba(239,68,68,.1); border:1px solid rgba(239,68,68,.3);
        border-radius:var(--border-radius); padding:11px 18px;
        margin-bottom:22px; font-size:.82rem; color:#fca5a5;
        animation:fadeInUp .4s ease both;
    }
    .db-no-conn-banner i { color:#f87171; font-size:1rem; }
    .stat-no-db {
        font-size:.75rem!important; font-weight:500!important;
        color:var(--color-text-muted)!important;
        font-family:var(--font-sans)!important;
        margin-top:4px; line-height:1.3;
    }
    .line-chart-card { background:var(--color-bg-elevated); border:1px solid var(--color-border); border-radius:var(--border-radius); overflow:hidden; animation:fadeInUp .4s .2s ease both; }
    .line-chart-card .card-header { display:flex; align-items:center; justify-content:space-between; }
    .year-pill { background:rgba(168,85,247,.15); color:var(--color-purple-300); border:1px solid rgba(168,85,247,.25); border-radius:var(--radius-full); padding:2px 12px; font-size:.72rem; font-weight:700; letter-spacing:.04em; }
    .chart-canvas-wrap { position:relative; padding:8px 20px 20px; height:290px; }
    .no-db-overlay { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; background:rgba(8,0,18,.75); border-radius:0 0 var(--border-radius) var(--border-radius); gap:6px; z-index:10; }
    .no-db-overlay i    { font-size:1.8rem; color:#6b6480; }
    .no-db-overlay p    { font-size:.88rem; font-weight:600; color:var(--color-text-primary); margin:0; }
    .no-db-overlay span { font-size:.75rem; color:var(--color-text-muted); }
    .qs-live-row { display:flex; align-items:center; gap:14px; padding:13px 22px; border-bottom:1px solid var(--color-border); transition:background var(--transition-fast); }
    .qs-live-row:last-child { border-bottom:none; }
    .qs-live-row:hover { background:rgba(168,85,247,.05); }
    .qs-box  { text-align:center; min-width:62px; border-radius:10px; padding:10px 8px; color:#fff; flex-shrink:0; }
    .qs-num  { display:block; font-family:var(--font-display); font-size:1rem; font-weight:800; line-height:1; }
    .qs-lbl  { display:block; font-size:.6rem; text-transform:uppercase; margin-top:3px; opacity:.85; letter-spacing:.05em; }
    .qs-detail { flex:1; min-width:0; }
    .qs-title  { font-size:.85rem; font-weight:600; color:var(--color-text-primary); margin-bottom:2px; }
    .qs-sub    { font-size:.74rem; color:var(--color-text-secondary); margin-bottom:5px; }
    .qs-sub.no-db-text { color:var(--color-text-muted); font-style:italic; }
    .audit-act-wrap { max-height:320px; overflow-y:auto; }
    </style>
</head>
<body>

<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="wrapper">

    <!-- ════ SIDEBAR ════ -->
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
            <li class="nav-item"><a class="nav-link active" href="index.php" data-label="Dashboard"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-members.php" data-label="Members"><i class="fas fa-users"></i><span class="nav-text">Manage Members</span></a></li>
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

    <!-- ════ MAIN ════ -->
    <div class="main-wrapper" id="mainWrapper">

        <header class="top-header">
            <button class="btn-menu-toggle-mobile" id="mobileMenuToggle" aria-label="Open sidebar"><i class="fas fa-bars"></i></button>
            <div class="header-left-group">
                <div class="header-tagline-block">
                    <div class="logo-img-wrap"><img src="assets/image/logo1.png" alt="Logo" onerror="this.style.display='none'"></div>
                    <span class="header-tagline-label">Synctax Society</span>
                    <span class="header-tagline">Admin Panel</span>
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

        <main class="main-content">

            <div class="page-header">
                <h1>Welcome back, <span style="background:linear-gradient(135deg,#a855f7,#7c3aed);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">Admin!</span></h1>
                <p>Here's what's happening with your organization today.</p>
            </div>

            <?php if (!$db_connected): ?>
            <div class="db-no-conn-banner">
                <i class="fas fa-triangle-exclamation"></i>
                <span><strong>No database connection.</strong> Stats and charts are unavailable. Check your DB credentials in <code>ads_panel/index.php</code>.</span>
            </div>
            <?php endif; ?>

            <!-- ══ STAT CARDS (Engagement Rate removed) ══ -->
            <div class="row mb-4">
                <div class="col-lg-3 col-sm-6 mb-3">
                    <div class="stat-card member-card">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Total Members</p>
                            <?php if ($db_connected): ?>
                                <div class="stat-value"><?php echo number_format($stat_total); ?></div>
                                <small class="stat-change text-success">
                                    <?php if ($stat_new_month > 0): ?><i class="fas fa-arrow-up"></i> +<?php echo $stat_new_month; ?> this month
                                    <?php else: ?>No new members this month<?php endif; ?>
                                </small>
                            <?php else: ?><div class="stat-value stat-no-db">No database<br>connection</div><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 mb-3">
                    <div class="stat-card events-card">
                        <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Active Members</p>
                            <?php if ($db_connected): ?>
                                <div class="stat-value"><?php echo number_format($stat_active); ?></div>
                                <small class="stat-change text-info"><?php echo $stat_total > 0 ? round(($stat_active/$stat_total)*100) : 0; ?>% of total</small>
                            <?php else: ?><div class="stat-value stat-no-db">No database<br>connection</div><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 mb-3">
                    <div class="stat-card rank-card">
                        <div class="stat-icon"><i class="fas fa-user-clock"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Pending Approval</p>
                            <?php if ($db_connected): ?>
                                <div class="stat-value"><?php echo number_format($stat_pending); ?></div>
                                <small class="stat-change text-warning"><?php echo $stat_pending > 0 ? 'Awaiting review' : 'Queue is clear'; ?></small>
                            <?php else: ?><div class="stat-value stat-no-db">No database<br>connection</div><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 mb-3">
                    <div class="stat-card streak-card">
                        <div class="stat-icon"><i class="fas fa-user-plus"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">New This Month</p>
                            <?php if ($db_connected): ?>
                                <div class="stat-value"><?php echo number_format($stat_new_month); ?></div>
                                <small class="stat-change text-success"><?php echo date('F Y'); ?></small>
                            <?php else: ?><div class="stat-value stat-no-db">No database<br>connection</div><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ══ MEMBERS OVERVIEW + QUICK STATS ══ -->
            <div class="row mb-4">
                <div class="col-lg-8 mb-4">
                    <div class="card h-100">
                        <div class="card-header"><h5><i class="fas fa-users-cog"></i> Members Overview</h5></div>
                        <div class="card-body p-0" id="membersOverviewBody">
                            <div style="padding:24px;text-align:center;color:#6b6480;font-size:.85rem;">
                                <i class="fas fa-spinner fa-spin" style="font-size:1.2rem;margin-bottom:8px;display:block;"></i>Loading members…
                            </div>
                        </div>
                        <div class="card-footer"><a href="manage-members.php">Manage All Members &nbsp;<i class="fas fa-arrow-right" style="font-size:.65rem;"></i></a></div>
                    </div>
                </div>

                <!-- Quick Stats — Engagement Rate + Total Participation REMOVED -->
                <div class="col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-header"><h5><i class="fas fa-info-circle"></i> Quick Stats</h5></div>
                        <div class="card-body p-0">
                            <!-- Active Members -->
                            <div class="qs-live-row">
                                <div class="qs-box" style="background:linear-gradient(135deg,#60a5fa,#3b82f6);box-shadow:0 0 14px rgba(96,165,250,.3)">
                                    <span class="qs-num"><?php echo $db_connected ? number_format($stat_active) : '—'; ?></span>
                                    <span class="qs-lbl">Active</span>
                                </div>
                                <div class="qs-detail">
                                    <div class="qs-title">Active Members</div>
                                    <?php if ($db_connected): ?>
                                        <div class="qs-sub"><?php echo $stat_total > 0 ? round(($stat_active/$stat_total)*100) : 0; ?>% of total</div>
                                        <div class="admin-mini-bar"><div class="admin-mini-bar-fill" style="width:<?php echo $stat_total > 0 ? round(($stat_active/$stat_total)*100) : 0; ?>%;background:linear-gradient(90deg,#60a5fa,#3b82f6)"></div></div>
                                    <?php else: ?><div class="qs-sub no-db-text">No database connection</div><?php endif; ?>
                                </div>
                            </div>
                            <!-- Pending -->
                            <div class="qs-live-row">
                                <div class="qs-box" style="background:linear-gradient(135deg,#fbbf24,#f59e0b);box-shadow:0 0 14px rgba(251,191,36,.3)">
                                    <span class="qs-num"><?php echo $db_connected ? number_format($stat_pending) : '—'; ?></span>
                                    <span class="qs-lbl">Pending</span>
                                </div>
                                <div class="qs-detail">
                                    <div class="qs-title">Pending Approval</div>
                                    <?php if ($db_connected): ?>
                                        <div class="qs-sub"><?php echo $stat_pending > 0 ? 'Awaiting admin review' : 'Queue is clear'; ?></div>
                                        <div class="admin-mini-bar"><div class="admin-mini-bar-fill" style="width:<?php echo $stat_total > 0 ? min(100, round(($stat_pending/$stat_total)*100)) : 0; ?>%;background:linear-gradient(90deg,#fbbf24,#f59e0b)"></div></div>
                                    <?php else: ?><div class="qs-sub no-db-text">No database connection</div><?php endif; ?>
                                </div>
                            </div>
                            <!-- New This Month -->
                            <div class="qs-live-row">
                                <div class="qs-box" style="background:linear-gradient(135deg,#34d399,#10b981);box-shadow:0 0 14px rgba(52,211,153,.3)">
                                    <span class="qs-num"><?php echo $db_connected ? number_format($stat_new_month) : '—'; ?></span>
                                    <span class="qs-lbl">New</span>
                                </div>
                                <div class="qs-detail">
                                    <div class="qs-title">Joined This Month</div>
                                    <?php if ($db_connected): ?>
                                        <div class="qs-sub"><?php echo date('F Y'); ?></div>
                                        <div class="admin-mini-bar"><div class="admin-mini-bar-fill" style="width:<?php echo $stat_total > 0 ? min(100, round(($stat_new_month/max(1,$stat_total))*100)) : 0; ?>%;background:linear-gradient(90deg,#34d399,#10b981)"></div></div>
                                    <?php else: ?><div class="qs-sub no-db-text">No database connection</div><?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer"><a href="manage-members.php">View Full Report &nbsp;<i class="fas fa-arrow-right" style="font-size:.65rem;"></i></a></div>
                    </div>
                </div>
            </div>

            <!-- ══ LINE GRAPH — Members Joined Jan–Dec (bar+pie REMOVED) ══ -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="line-chart-card card">
                        <div class="card-header">
                            <h5><i class="fas fa-chart-line"></i> Member Growth — <?php echo $current_year; ?></h5>
                            <span class="year-pill"><?php echo $current_year; ?></span>
                        </div>
                        <div class="chart-canvas-wrap">
                            <?php if (!$has_chart_data): ?>
                            <div class="no-db-overlay">
                                <i class="fas fa-database"></i>
                                <p>No database connection</p>
                                <span>Member join data for <?php echo $current_year; ?> could not be loaded.</span>
                            </div>
                            <?php endif; ?>
                            <canvas id="memberGrowthChart" style="width:100%;height:100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ══ RECENT ACTIVITIES from audit_log ══ -->
            <div class="row">
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header"><h5><i class="fas fa-bell"></i> Recent Activities</h5></div>
                        <div class="card-body p-0 audit-act-wrap">
                            <?php if (!$db_connected): ?>
                                <div style="padding:24px;text-align:center;color:#6b6480;font-size:.84rem;">
                                    <i class="fas fa-database" style="font-size:1.4rem;display:block;margin-bottom:8px;opacity:.4;"></i>
                                    No database connection — activity log unavailable.
                                </div>
                            <?php elseif (empty($recent_activity)): ?>
                                <div style="padding:24px;text-align:center;color:#6b6480;font-size:.84rem;">No activity recorded yet.</div>
                            <?php else: ?>
                                <?php
                                $action_map = [
                                    'approve_member' => ['approved member',  'fas fa-user-check', '#34d399'],
                                    'decline_member' => ['declined member',  'fas fa-user-times', '#f87171'],
                                    'delete_member'  => ['deleted member',   'fas fa-user-minus', '#fbbf24'],
                                    'update_member'  => ['updated member',   'fas fa-user-edit',  '#60a5fa'],
                                ];
                                foreach ($recent_activity as $idx => $item):
                                    $badge_class = $idx === 0 ? 'admin-time-now' : ($idx <= 2 ? 'admin-time-mid' : 'admin-time-old');
                                    $act = isset($action_map[$item['action']]) ? $action_map[$item['action']] : [str_replace('_',' ',$item['action']), 'fas fa-bolt', '#a855f7'];
                                ?>
                                <div class="admin-activity-row">
                                    <span class="admin-time-badge <?php echo $badge_class; ?>"><?php echo time_ago($item['created_at']); ?></span>
                                    <div class="admin-activity-info">
                                        <div class="admin-activity-title">
                                            <i class="<?php echo $act[1]; ?>" style="color:<?php echo $act[2]; ?>;margin-right:5px;font-size:.8rem;"></i>
                                            <strong><?php echo htmlspecialchars($item['admin_name']); ?></strong>
                                            <?php echo $act[0]; ?>:
                                            <strong><?php echo htmlspecialchars($item['target_name'] ?? '—'); ?></strong>
                                        </div>
                                        <div class="admin-activity-sub"><?php echo date('M j, Y · g:i A', strtotime($item['created_at'])); ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
<script src="navbar.js"></script>
<script src="admin-script.js"></script>

<script>
function initials(name){ return (name||'?').split(' ').slice(0,2).map(function(w){return w[0];}).join('').toUpperCase(); }
function getRankBadge(r){ return ({1:'🥇 Gold',2:'🥈 Silver',3:'🥉 Bronze',4:'⚡ Rising',5:'⚡ Rising'})[r]||'⚡ Rising'; }

// ADDED: shared helper — shows photo in an .s-avatar element, falls back to initials span
function setAvatarEl(imgEl, iniEl, url, ini) {
    if (!imgEl || !iniEl) return;
    if (url) {
        imgEl.src           = url;
        imgEl.style.display = 'block';
        iniEl.style.display = 'none';
    } else {
        imgEl.src           = '';
        imgEl.style.display = 'none';
        iniEl.textContent   = ini;
        iniEl.style.display = 'flex';
    }
}

(function(){
    var name   = (document.querySelector('meta[name="member-name"]')   ||{}).content||'';
    var role   = (document.querySelector('meta[name="member-role"]')   ||{}).content||'';
    var avatar = (document.querySelector('meta[name="member-avatar"]') ||{}).content||'';
    var ini    = initials(name);

    document.querySelector('.user-name').textContent       = name;
    document.querySelector('.user-pts').textContent        = role.charAt(0).toUpperCase()+role.slice(1);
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

    if (role === 'Admin') {
        document.querySelectorAll('.admin-only').forEach(function(el){ el.style.display=''; });
    }
})();

async function loadTopMembers(){
    try {
        var res  = await fetch('get-dashboard-members.php');
        var data = await res.json();
        renderTopMembers(data.success ? data.members : []);
    } catch(e){ renderTopMembers([]); }
}
function renderTopMembers(members){
    var c = document.getElementById('membersOverviewBody');
    if (!c) return;
    if (!members.length){
        c.innerHTML='<div style="padding:24px;text-align:center;color:#6b6480;font-size:.85rem;"><i class="fas fa-users" style="font-size:1.5rem;margin-bottom:8px;display:block;"></i>No members found.</div>';
        return;
    }
    c.innerHTML='';
    members.forEach(function(m){
        var row=document.createElement('div');
        row.className='admin-member-row';
        row.innerHTML='<div class="admin-member-info"><div class="admin-member-name">'+m.name+' <span style="color:#a09bb5;font-size:.85rem;font-weight:500;">#'+m.rank+'</span></div><div class="admin-member-sub">'+getRankBadge(m.rank)+' Rank &bull; '+m.points.toLocaleString()+' pts</div></div><div class="admin-member-actions"><span class="badge-pill '+(m.status==='active'?'badge-success':'badge-warning')+'" style="font-size:.68rem;padding:3px 10px;border-radius:9999px;">'+(m.status==='active'?'Active':'Pending')+'</span><a href="manage-members.php" style="font-size:.75rem;color:var(--color-purple-400);text-decoration:none;margin-left:6px;">Edit</a></div>';
        c.appendChild(row);
    });
}

(function(){
    var sidebar=document.getElementById('sidebar');
    var overlay=document.getElementById('sidebarOverlay');
    function bp(){ return window.innerWidth>=993?'desktop':window.innerWidth>=641?'tablet':'mobile'; }
    function open(){ sidebar.classList.add('mobile-open'); overlay.classList.add('active'); overlay.style.display='block'; document.body.style.overflow='hidden'; }
    function close(){ sidebar.classList.remove('mobile-open'); overlay.classList.remove('active'); overlay.style.display='none'; document.body.style.overflow=''; }
    var mt=document.getElementById('menuToggle');
    if(mt) mt.addEventListener('click',function(e){ e.preventDefault(); e.stopPropagation(); bp()==='desktop'?sidebar.classList.toggle('collapsed'):(sidebar.classList.contains('mobile-open')?close():open()); });
    var sh=document.getElementById('sidebarHamburger');
    if(sh) sh.addEventListener('click',function(e){e.stopPropagation();open();});
    var mm=document.getElementById('mobileMenuToggle');
    if(mm) mm.addEventListener('click',function(e){e.stopPropagation();open();});
    var sc=document.getElementById('sidebarClose');
    if(sc) sc.addEventListener('click',function(e){e.stopPropagation();close();});
    if(overlay) overlay.addEventListener('click',function(e){e.stopPropagation();close();});
    document.addEventListener('keydown',function(e){ if(e.key==='Escape') close(); });
    window.addEventListener('resize',function(){ if(bp()==='desktop'){ close(); sidebar.classList.remove('mobile-open'); } });
})();

/* ── Logout: set the action for navbar.js modal confirm button ── */
window._doLogout = function () {
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    fetch('logout.php', {method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: 'csrf_token=' + encodeURIComponent(csrf)})
        .then(function (r) { r.ok ? window.location.href = '../log_in.php' : alert('Logout failed.'); })
        .catch(function () { alert('Network error.'); });
};

/* ════ LINE GRAPH — Jan–Dec member joins ════ */
(function(){
    var canvas = document.getElementById('memberGrowthChart');
    if (!canvas) return;
    var hasData = <?php echo $has_chart_data ? 'true' : 'false'; ?>;
    if (!hasData) return;

    var data   = <?php echo $chart_json; ?>;
    var labels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    var ctx    = canvas.getContext('2d');
    var grad   = ctx.createLinearGradient(0,0,0,260);
    grad.addColorStop(0,   'rgba(168,85,247,0.30)');
    grad.addColorStop(0.6, 'rgba(168,85,247,0.06)');
    grad.addColorStop(1,   'rgba(168,85,247,0.00)');

    new Chart(canvas,{
        type:'line',
        data:{
            labels:labels,
            datasets:[{
                label:'Members Joined',
                data:data,
                borderColor:'#a855f7',
                backgroundColor:grad,
                borderWidth:2.5,
                pointRadius:5,
                pointHoverRadius:8,
                pointBackgroundColor:'#a855f7',
                pointBorderColor:'#080012',
                pointBorderWidth:2,
                fill:true,
                tension:0.4,
                spanGaps:false
            }]
        },
        options:{
            responsive:true,
            maintainAspectRatio:false,
            interaction:{mode:'index',intersect:false},
            plugins:{
                legend:{display:false},
                tooltip:{
                    backgroundColor:'#0e0a1a',
                    borderColor:'rgba(168,85,247,.4)',
                    borderWidth:1,
                    titleColor:'#f0ecff',
                    bodyColor:'#a09bb5',
                    padding:12,
                    callbacks:{
                        label:function(c){
                            var v=c.parsed.y;
                            if(v===null||v===undefined) return ' No data';
                            return ' '+v+' member'+(v!==1?'s':'')+' joined';
                        }
                    }
                }
            },
            scales:{
                x:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b6480',font:{family:'Inter',size:12}}},
                y:{beginAtZero:true,grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b6480',font:{family:'Inter',size:12},stepSize:1,precision:0,callback:function(v){return Number.isInteger(v)?v:'';} }}
            }
        }
    });
})();

document.addEventListener('DOMContentLoaded', loadTopMembers);
</script>
</body>
</html>