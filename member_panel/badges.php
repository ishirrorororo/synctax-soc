<?php
require_once __DIR__ . '/member_guard.php';
require_once __DIR__ . '/../api/db.php';

$member_id   = $_SESSION['member_id'];
$member_name = $_SESSION['member_name'] ?? 'Member';
$member_role = $_SESSION['member_role'] ?? '';

$initials = implode('', array_map(
    fn($w) => strtoupper($w[0]),
    array_slice(explode(' ', trim($member_name)), 0, 2)
));

// ── Member stats needed for progress calculation ──────────────
$stmt = $pdo->prepare("
    SELECT m.events_attended,
           m.created_at,
           COALESCE(mp.total_points, 0) AS total_points
    FROM members m
    LEFT JOIN member_points mp ON mp.member_id = m.id
    WHERE m.id = ?
");
$stmt->execute([$member_id]);
$memberStats = $stmt->fetch();

$events_attended = (int)($memberStats['events_attended'] ?? 0);
$total_points    = (int)($memberStats['total_points']    ?? 0);
$joinDate        = new DateTime($memberStats['created_at'] ?? 'now');
$months_since    = (int)($joinDate->diff(new DateTime())->days / 30);

// ── Fetch all active badges ───────────────────────────────────
$allBadges = $pdo->prepare("SELECT * FROM badges WHERE is_active = 1 ORDER BY sort_order ASC");
$allBadges->execute();
$allBadges = $allBadges->fetchAll();

// ── Fetch earned badge IDs for this member ───────────────────
$earnedStmt = $pdo->prepare(
    "SELECT badge_id, earned_at FROM member_badges WHERE member_id = ?"
);
$earnedStmt->execute([$member_id]);
$earnedMap = [];
foreach ($earnedStmt->fetchAll() as $row) {
    $earnedMap[(int)$row['badge_id']] = $row['earned_at'];
}

// ── Build badge data with progress ───────────────────────────
$badges       = [];
$totalEarned  = 0;

foreach ($allBadges as $b) {
    $bid    = (int)$b['id'];
    $earned = isset($earnedMap[$bid]);
    if ($earned) $totalEarned++;

    // Calculate current value and progress % for this badge
    switch ($b['category']) {
        case 'event':
            $current   = $events_attended;
            $max       = (int)$b['threshold'];
            $pct       = $max > 0 ? min(100, round($current / $max * 100)) : 0;
            $prog_text = "{$current} / {$max} events";
            break;
        case 'points':
            $current   = $total_points;
            $max       = (int)$b['threshold'];
            $pct       = $max > 0 ? min(100, round($current / $max * 100)) : 0;
            $prog_text = number_format($current) . ' / ' . number_format($max) . ' pts';
            break;
        case 'system':
            // system badges are either earned or not — 0 or 100
            $pct       = $earned ? 100 : 0;
            $prog_text = $earned ? 'Completed' : 'Not yet triggered';
            break;
        case 'duration':
            $current   = $months_since;
            $max       = (int)$b['threshold'];
            $pct       = $max > 0 ? min(100, round($current / $max * 100)) : 0;
            $prog_text = "{$current} / {$max} months";
            break;
        default:
            $pct = 0; $prog_text = '';
    }

    $badges[] = [
        'id'           => $bid,
        'slug'         => $b['slug'],
        'name'         => htmlspecialchars($b['name'],        ENT_QUOTES, 'UTF-8'),
        'description'  => htmlspecialchars($b['description'], ENT_QUOTES, 'UTF-8'),
        'how_to_earn'  => htmlspecialchars($b['how_to_earn'], ENT_QUOTES, 'UTF-8'),
        'icon'         => htmlspecialchars($b['icon'],        ENT_QUOTES, 'UTF-8'),
        'color'        => htmlspecialchars($b['color'],       ENT_QUOTES, 'UTF-8'),
        'bg_color'     => htmlspecialchars($b['bg_color'],    ENT_QUOTES, 'UTF-8'),
        'border_color' => htmlspecialchars($b['border_color'],ENT_QUOTES, 'UTF-8'),
        'category'     => $b['category'],
        'threshold'    => (int)$b['threshold'],
        'earned'       => $earned,
        'earned_at'    => $earned ? $earnedMap[$bid] : null,
        'pct'          => $pct,
        'prog_text'    => $prog_text,
    ];
}

$totalBadges = count($badges);

$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
$roleHtml = htmlspecialchars($member_role, ENT_QUOTES, 'UTF-8');
$nameHtml = htmlspecialchars($member_name, ENT_QUOTES, 'UTF-8');

// Category labels
$catLabels = [
    'event'    => ['label' => 'Event-Based',    'icon' => 'fas fa-calendar-check', 'color' => '#34d399'],
    'points'   => ['label' => 'Points-Based',   'icon' => 'fas fa-star',           'color' => '#c084fc'],
    'system'   => ['label' => 'System-Based',   'icon' => 'fas fa-bolt',           'color' => '#60a5fa'],
    'duration' => ['label' => 'Duration-Based', 'icon' => 'fas fa-clock',          'color' => '#f87171'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Badges & Achievements – Synctax Society</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">

    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $roleHtml ?>">
    <meta name="member-name" content="<?= $nameHtml ?>">

    <style>
    /* ── Summary bar ── */
    .badges-summary {
        display: flex; align-items: center; gap: 20px;
        background: var(--color-bg-elevated);
        border: 1px solid var(--color-border);
        border-radius: 16px; padding: 20px 24px;
        margin-bottom: 24px;
        box-shadow: 0 0 30px rgba(168,85,247,0.06);
        flex-wrap: wrap;
    }
    .badges-summary-icon {
        width: 56px; height: 56px; border-radius: 14px;
        background: linear-gradient(135deg, rgba(168,85,247,0.2), rgba(124,58,237,0.1));
        border: 1px solid rgba(168,85,247,0.3);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem; color: #c084fc;
        box-shadow: 0 0 20px rgba(168,85,247,0.2);
        flex-shrink: 0;
    }
    .badges-summary-text { flex: 1; min-width: 200px; }
    .badges-summary-text h3 {
        font-family: 'Unbounded', sans-serif;
        font-size: 1.5rem; font-weight: 800;
        color: var(--color-text-primary); margin: 0 0 4px;
    }
    .badges-summary-text p {
        font-size: 0.82rem; color: var(--color-text-muted); margin: 0;
    }
    .badges-overall-bar {
        flex: 1; min-width: 160px;
    }
    .badges-overall-bar-label {
        display: flex; justify-content: space-between;
        font-size: 0.72rem; color: var(--color-text-muted); margin-bottom: 6px;
    }
    .badges-overall-bar-label strong { color: #c084fc; }
    .badges-bar-track {
        height: 8px; background: rgba(255,255,255,0.06);
        border-radius: 4px; overflow: hidden;
    }
    .badges-bar-fill {
        height: 100%; border-radius: 4px;
        background: linear-gradient(90deg, #7c3aed, #a855f7, #c084fc);
        box-shadow: 0 0 10px rgba(168,85,247,0.5);
        transition: width 1.2s ease;
    }

    /* ── Filter tabs ── */
    .badge-filter-tabs {
        display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px;
    }
    .badge-filter-tab {
        padding: 7px 18px; border-radius: 999px;
        border: 1px solid var(--color-border);
        background: transparent; color: var(--color-text-muted);
        font-size: 0.78rem; font-weight: 600;
        cursor: pointer; transition: all 0.2s;
        font-family: 'Plus Jakarta Sans', sans-serif;
        display: flex; align-items: center; gap: 6px;
    }
    .badge-filter-tab:hover { border-color: rgba(168,85,247,0.4); color: var(--color-text-secondary); }
    .badge-filter-tab.active {
        background: linear-gradient(135deg, #a855f7, #7c3aed);
        border-color: transparent; color: #fff;
        box-shadow: 0 0 16px rgba(168,85,247,0.35);
    }
    .badge-filter-tab .tab-count {
        background: rgba(255,255,255,0.15);
        border-radius: 999px; padding: 1px 7px;
        font-size: 0.68rem; font-weight: 700;
    }
    .badge-filter-tab:not(.active) .tab-count {
        background: rgba(168,85,247,0.12);
        color: #c084fc;
    }

    /* ── Category section label ── */
    .badge-category-label {
        display: flex; align-items: center; gap: 9px;
        font-size: 0.7rem; font-weight: 700;
        letter-spacing: 0.1em; text-transform: uppercase;
        color: var(--color-text-muted); margin-bottom: 14px; margin-top: 6px;
    }
    .badge-category-label i { font-size: 0.75rem; }
    .badge-category-label::after {
        content: ''; flex: 1; height: 1px;
        background: var(--color-border);
    }

    /* ── Badge grid ── */
    .badges-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 14px;
        margin-bottom: 28px;
    }

    /* ── Badge card ── */
    .badge-card {
        background: var(--color-bg-elevated);
        border: 1px solid var(--color-border);
        border-radius: 16px; padding: 20px 16px;
        text-align: center;
        cursor: pointer;
        transition: all 0.22s ease;
        position: relative; overflow: hidden;
        display: flex; flex-direction: column; align-items: center; gap: 10px;
    }
    .badge-card::before {
        content: ''; position: absolute;
        top: 0; left: 0; right: 0; height: 2px;
        border-radius: 16px 16px 0 0;
        opacity: 0; transition: opacity 0.2s;
    }
    .badge-card:hover {
        transform: translateY(-5px);
        border-color: var(--color-border-hover);
        box-shadow: 0 8px 30px rgba(0,0,0,0.3), 0 0 20px rgba(168,85,247,0.1);
    }
    .badge-card:hover::before { opacity: 1; }
    .badge-card.earned { border-color: rgba(168,85,247,0.25); }
    .badge-card.locked { opacity: 0.72; }

    .badge-card-icon-wrap {
        width: 64px; height: 64px; border-radius: 18px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.5rem;
        border: 1px solid;
        transition: transform 0.2s, box-shadow 0.2s;
        flex-shrink: 0;
    }
    .badge-card:hover .badge-card-icon-wrap {
        transform: scale(1.1);
    }
    .badge-card.locked .badge-card-icon-wrap {
        filter: grayscale(1); opacity: 0.45;
    }

    .badge-card-name {
        font-size: 0.82rem; font-weight: 700;
        color: var(--color-text-primary); line-height: 1.3;
    }
    .badge-card.locked .badge-card-name { color: var(--color-text-muted); }

    .badge-card-cat {
        font-size: 0.62rem; font-weight: 700; letter-spacing: 0.06em;
        text-transform: uppercase; padding: 2px 8px; border-radius: 999px;
        background: rgba(168,85,247,0.1); color: #c084fc;
        border: 1px solid rgba(168,85,247,0.2);
    }

    /* Progress bar on card */
    .badge-card-progress { width: 100%; }
    .badge-prog-track {
        height: 5px; background: rgba(255,255,255,0.06);
        border-radius: 3px; overflow: hidden; margin-bottom: 4px;
    }
    .badge-prog-fill {
        height: 100%; border-radius: 3px;
        transition: width 1s ease;
    }
    .badge-prog-text {
        font-size: 0.65rem; color: var(--color-text-muted); font-weight: 600;
    }

    /* Earned check badge */
    .badge-earned-check {
        position: absolute; top: 10px; right: 10px;
        width: 22px; height: 22px; border-radius: 50%;
        background: linear-gradient(135deg, #34d399, #10b981);
        display: flex; align-items: center; justify-content: center;
        font-size: 0.6rem; color: #fff;
        box-shadow: 0 0 10px rgba(52,211,153,0.4);
    }
    .badge-earned-date {
        font-size: 0.62rem; color: #34d399; font-weight: 600;
    }

    /* Lock icon for locked */
    .badge-lock-icon {
        position: absolute; top: 10px; right: 10px;
        font-size: 0.7rem; color: var(--color-text-muted);
        opacity: 0.6;
    }

    /* ── Detail modal ── */
    .badge-modal-overlay {
        display: none; position: fixed; inset: 0; z-index: 9100;
        background: rgba(4,0,10,0.88);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        align-items: center; justify-content: center; padding: 20px;
    }
    .badge-modal-overlay.open { display: flex; }

    .badge-modal-box {
        background: var(--color-bg-elevated);
        border: 1px solid rgba(168,85,247,0.25);
        border-radius: 24px; width: 100%; max-width: 460px;
        box-shadow: 0 0 80px rgba(168,85,247,0.2), 0 30px 80px rgba(0,0,0,0.7);
        animation: bdgModalIn 0.3s cubic-bezier(0.34,1.56,0.64,1) both;
        overflow: hidden; position: relative;
    }
    @keyframes bdgModalIn {
        from { opacity:0; transform:translateY(28px) scale(0.94); }
        to   { opacity:1; transform:translateY(0) scale(1); }
    }
    .badge-modal-top-bar {
        height: 3px;
        background: linear-gradient(90deg, #7c3aed, #a855f7, #c084fc);
        box-shadow: 0 0 20px rgba(168,85,247,0.5);
    }
    .badge-modal-body { padding: 28px 28px 24px; }

    .badge-modal-icon-wrap {
        width: 80px; height: 80px; border-radius: 22px;
        display: flex; align-items: center; justify-content: center;
        font-size: 2rem; border: 1px solid; margin: 0 auto 16px;
        box-shadow: 0 0 30px rgba(168,85,247,0.2);
        transition: transform 0.3s;
    }
    .badge-modal-box:hover .badge-modal-icon-wrap { transform: scale(1.05); }

    .badge-modal-name {
        font-family: 'Unbounded', sans-serif;
        font-size: 1.1rem; font-weight: 800;
        color: var(--color-text-primary);
        text-align: center; margin-bottom: 6px;
    }
    .badge-modal-cat {
        text-align: center; margin-bottom: 14px;
    }
    .badge-modal-cat span {
        font-size: 0.65rem; font-weight: 700; letter-spacing: 0.08em;
        text-transform: uppercase; padding: 3px 12px; border-radius: 999px;
        background: rgba(168,85,247,0.12); color: #c084fc;
        border: 1px solid rgba(168,85,247,0.25);
    }

    .badge-modal-section-label {
        font-size: 0.64rem; font-weight: 700; letter-spacing: 0.1em;
        text-transform: uppercase; color: var(--color-text-muted);
        margin-bottom: 6px; display: flex; align-items: center; gap: 6px;
    }
    .badge-modal-section-label::after {
        content: ''; flex: 1; height: 1px; background: var(--color-border);
    }
    .badge-modal-desc {
        font-size: 0.85rem; color: var(--color-text-secondary);
        line-height: 1.7; margin-bottom: 18px;
    }
    .badge-modal-how {
        background: rgba(168,85,247,0.05);
        border: 1px solid rgba(168,85,247,0.12);
        border-radius: 12px; padding: 14px 16px;
        font-size: 0.82rem; color: var(--color-text-secondary);
        line-height: 1.65; margin-bottom: 18px;
        position: relative;
    }
    .badge-modal-how::before {
        content: '';
        position: absolute; left: 0; top: 0; bottom: 0;
        width: 3px; border-radius: 3px 0 0 3px;
        background: linear-gradient(180deg, #a855f7, #7c3aed);
    }

    /* Progress section in modal */
    .badge-modal-progress { margin-bottom: 18px; }
    .badge-modal-prog-label {
        display: flex; justify-content: space-between;
        font-size: 0.74rem; margin-bottom: 7px;
    }
    .badge-modal-prog-label span { color: var(--color-text-muted); }
    .badge-modal-prog-label strong { color: #c084fc; font-weight: 700; }
    .badge-modal-prog-track {
        height: 8px; background: rgba(255,255,255,0.06);
        border-radius: 4px; overflow: hidden;
    }
    .badge-modal-prog-fill {
        height: 100%; border-radius: 4px;
        transition: width 1s ease;
        box-shadow: 0 0 10px rgba(168,85,247,0.4);
    }

    .badge-modal-earned-banner {
        background: rgba(52,211,153,0.08);
        border: 1px solid rgba(52,211,153,0.25);
        border-radius: 10px; padding: 10px 14px;
        display: flex; align-items: center; gap: 10px;
        font-size: 0.8rem; color: #34d399; font-weight: 600;
        margin-bottom: 16px;
    }
    .badge-modal-earned-banner i { font-size: 1rem; }

    .badge-modal-close {
        position: absolute; top: 14px; right: 16px;
        width: 32px; height: 32px; border-radius: 9px;
        border: 1px solid var(--color-border);
        background: var(--color-surface);
        color: var(--color-text-muted);
        display: flex; align-items: center; justify-content: center;
        cursor: pointer; font-size: 0.82rem; transition: all 0.2s;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .badge-modal-close:hover {
        background: rgba(248,113,113,0.12);
        border-color: rgba(248,113,113,0.35);
        color: #fca5a5;
    }

    /* ── Empty state ── */
    .badges-empty {
        text-align: center; padding: 48px 20px;
        color: var(--color-text-muted);
    }
    .badges-empty i {
        font-size: 2.5rem; color: rgba(168,85,247,0.2);
        display: block; margin-bottom: 12px;
    }

    @media (max-width: 640px) {
        .badges-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
        .badge-card { padding: 14px 10px; }
        .badge-card-icon-wrap { width: 52px; height: 52px; font-size: 1.2rem; border-radius: 14px; }
        .badge-modal-box { border-radius: 16px; }
        .badge-modal-body { padding: 20px; }
        .badges-summary { gap: 14px; }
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
                <div class="user-name"><?= htmlspecialchars($member_name) ?></div>
                <div class="user-pts"><?= htmlspecialchars($member_role) ?></div>
            </div>
        </div>

        <ul class="nav-menu" id="navMenu">
            <li class="nav-item"><a class="nav-link" href="index.php" data-label="Dashboard"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="leaderboard.php" data-label="Leaderboard"><i class="fas fa-ranking-star"></i><span class="nav-text">Leaderboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="events.php" data-label="Events"><i class="fas fa-calendar-alt"></i><span class="nav-text">Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="vote.php" data-label="Voting"><i class="fas fa-vote-yea"></i><span class="nav-text">Voting</span></a></li>
            <li class="nav-item"><a class="nav-link" href="announcements.php" data-label="Announcements"><i class="fas fa-bell"></i><span class="nav-text">Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link active" href="badges.php" data-label="Badges"><i class="fas fa-shield-halved"></i><span class="nav-text">Badges</span></a></li>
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
                    <div class="logo-img-wrap"><img src="assets2/image/logo1.png" alt="Logo"></div>
                    <span class="header-tagline-label">Synctax Society</span>
                    <span class="header-tagline">Where Logic Synchronizes with Innovation</span>
                </div>
            </div>
            <div class="header-user">
                <?php include __DIR__ . '/sidebar_avatar.php'; ?>
                <span class="header-username"><?= htmlspecialchars($member_name) ?></span>
            </div>
        </header>

        <main class="main-content">

            <!-- Page header -->
            <div class="page-header">
                <h1 style="font-size:1.7rem;font-weight:800;color:var(--color-text-primary);">
                    <i class="fas fa-shield-halved" style="background:var(--gradient-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;margin-right:8px;"></i>
                    Badges &amp; <span style="background:var(--gradient-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">Achievements</span>
                </h1>
                <p style="color:var(--color-text-secondary);font-size:0.86rem;margin-top:4px;">
                    Track your progress and unlock badges by participating in events, earning points, and being an active member.
                </p>
            </div>

            <!-- ── Summary bar ── -->
            <?php $overallPct = $totalBadges > 0 ? round($totalEarned / $totalBadges * 100) : 0; ?>
            <div class="badges-summary">
                <div class="badges-summary-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="badges-summary-text">
                    <h3><?= $totalEarned ?> / <?= $totalBadges ?></h3>
                    <p>Badges earned &bull; <?= $overallPct ?>% complete</p>
                </div>
                <div class="badges-overall-bar">
                    <div class="badges-overall-bar-label">
                        <span>Overall Progress</span>
                        <strong><?= $overallPct ?>%</strong>
                    </div>
                    <div class="badges-bar-track">
                        <div class="badges-bar-fill" style="width:<?= $overallPct ?>%;"></div>
                    </div>
                </div>
                <!-- Quick stats -->
                <div style="display:flex;gap:18px;flex-wrap:wrap;flex-shrink:0;">
                    <div style="text-align:center;">
                        <div style="font-family:'Unbounded',sans-serif;font-size:1.2rem;font-weight:800;color:#34d399;"><?= $events_attended ?></div>
                        <div style="font-size:0.64rem;color:var(--color-text-muted);font-weight:600;text-transform:uppercase;letter-spacing:0.06em;">Events</div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-family:'Unbounded',sans-serif;font-size:1.2rem;font-weight:800;color:#c084fc;"><?= number_format($total_points) ?></div>
                        <div style="font-size:0.64rem;color:var(--color-text-muted);font-weight:600;text-transform:uppercase;letter-spacing:0.06em;">Points</div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-family:'Unbounded',sans-serif;font-size:1.2rem;font-weight:800;color:#f87171;"><?= $months_since ?></div>
                        <div style="font-size:0.64rem;color:var(--color-text-muted);font-weight:600;text-transform:uppercase;letter-spacing:0.06em;">Months</div>
                    </div>
                </div>
            </div>

            <!-- ── Filter tabs ── -->
            <?php
            $categoryCounts = ['all' => $totalBadges];
            foreach ($badges as $b) {
                $categoryCounts[$b['category']] = ($categoryCounts[$b['category']] ?? 0) + 1;
            }
            $earnedCountByFilter = ['all' => $totalEarned];
            foreach ($badges as $b) {
                if ($b['earned']) {
                    $earnedCountByFilter[$b['category']] = ($earnedCountByFilter[$b['category']] ?? 0) + 1;
                }
            }
            ?>
            <div class="badge-filter-tabs" id="filterTabs">
                <button class="badge-filter-tab active" data-filter="all">
                    <i class="fas fa-th-large"></i> All
                    <span class="tab-count"><?= $totalEarned ?>/<?= $totalBadges ?></span>
                </button>
                <?php foreach ($catLabels as $cat => $info): ?>
                <?php $cnt = $categoryCounts[$cat] ?? 0; if (!$cnt) continue; ?>
                <button class="badge-filter-tab" data-filter="<?= $cat ?>">
                    <i class="<?= $info['icon'] ?>" style="color:<?= $info['color'] ?>;"></i>
                    <?= $info['label'] ?>
                    <span class="tab-count"><?= $earnedCountByFilter[$cat] ?? 0 ?>/<?= $cnt ?></span>
                </button>
                <?php endforeach; ?>
                <button class="badge-filter-tab" data-filter="earned">
                    <i class="fas fa-check-circle" style="color:#34d399;"></i> Earned
                    <span class="tab-count"><?= $totalEarned ?></span>
                </button>
                <button class="badge-filter-tab" data-filter="locked">
                    <i class="fas fa-lock" style="color:#f87171;"></i> Locked
                    <span class="tab-count"><?= $totalBadges - $totalEarned ?></span>
                </button>
            </div>

            <!-- ── Badge sections by category ── -->
            <?php foreach ($catLabels as $cat => $info):
                $catBadges = array_filter($badges, fn($b) => $b['category'] === $cat);
                if (empty($catBadges)) continue;
            ?>
            <div class="badge-category-section" data-section="<?= $cat ?>">
                <div class="badge-category-label" style="color:<?= $info['color'] ?>;">
                    <i class="<?= $info['icon'] ?>" style="color:<?= $info['color'] ?>;"></i>
                    <?= $info['label'] ?>
                </div>
                <div class="badges-grid" id="grid-<?= $cat ?>">
                    <?php foreach ($catBadges as $b): ?>
                    <div class="badge-card <?= $b['earned'] ? 'earned' : 'locked' ?>"
                         data-badge-id="<?= $b['id'] ?>"
                         data-category="<?= $b['category'] ?>"
                         data-earned="<?= $b['earned'] ? '1' : '0' ?>"
                         style="--bc: <?= $b['color'] ?>;"
                         onclick="openBadgeModal(<?= $b['id'] ?>)">

                        <?php if ($b['earned']): ?>
                        <div class="badge-earned-check"><i class="fas fa-check"></i></div>
                        <?php else: ?>
                        <div class="badge-lock-icon"><i class="fas fa-lock"></i></div>
                        <?php endif; ?>

                        <div class="badge-card-icon-wrap"
                             style="background:<?= $b['bg_color'] ?>;
                                    border-color:<?= $b['border_color'] ?>;
                                    color:<?= $b['color'] ?>;
                                    <?= $b['earned'] ? 'box-shadow:0 0 18px '.$b['color'].'55;' : '' ?>">
                            <i class="<?= $b['icon'] ?>"></i>
                        </div>

                        <div class="badge-card-name"><?= $b['name'] ?></div>

                        <div class="badge-card-cat"><?= $catLabels[$b['category']]['label'] ?></div>

                        <!-- Progress bar -->
                        <div class="badge-card-progress">
                            <div class="badge-prog-track">
                                <div class="badge-prog-fill"
                                     style="width:<?= $b['pct'] ?>%;
                                            background:<?= $b['earned'] ? 'linear-gradient(90deg,'.$b['color'].','.$b['color'].'aa)' : 'linear-gradient(90deg,rgba(168,85,247,0.5),rgba(168,85,247,0.3))' ?>;">
                                </div>
                            </div>
                            <div class="badge-prog-text">
                                <?php if ($b['earned'] && $b['earned_at']): ?>
                                    <span style="color:#34d399;"><i class="fas fa-check" style="font-size:0.55rem;"></i> Earned <?= date('M j, Y', strtotime($b['earned_at'])) ?></span>
                                <?php else: ?>
                                    <?= $b['prog_text'] ?> &bull; <?= $b['pct'] ?>%
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Top accent bar color -->
                        <style>
                        .badge-card[data-badge-id="<?= $b['id'] ?>"]:hover::before,
                        .badge-card[data-badge-id="<?= $b['id'] ?>"].earned::before {
                            background: <?= $b['color'] ?>; opacity:1;
                        }
                        </style>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="badges-empty" id="badgesEmpty" style="display:none;">
                <i class="fas fa-search"></i>
                <p>No badges match this filter.</p>
            </div>

        </main>
    </div>
</div>

<!-- ══ Badge Detail Modal ══ -->
<div class="badge-modal-overlay" id="badgeModal" onclick="handleModalClick(event)">
    <div class="badge-modal-box" id="badgeModalBox">
        <div class="badge-modal-top-bar"></div>
        <button class="badge-modal-close" onclick="closeBadgeModal()">
            <i class="fas fa-times"></i>
        </button>
        <div class="badge-modal-body">
            <!-- Filled by JS -->
            <div class="badge-modal-icon-wrap" id="modalIcon"></div>
            <div class="badge-modal-name"    id="modalName"></div>
            <div class="badge-modal-cat"     id="modalCat"></div>

            <!-- Earned banner (shown only if earned) -->
            <div class="badge-modal-earned-banner" id="modalEarnedBanner" style="display:none;">
                <i class="fas fa-check-circle"></i>
                <span id="modalEarnedText"></span>
            </div>

            <div class="badge-modal-section-label">About this badge</div>
            <div class="badge-modal-desc" id="modalDesc"></div>

            <div class="badge-modal-section-label">How to earn</div>
            <div class="badge-modal-how"  id="modalHow"></div>

            <div class="badge-modal-progress" id="modalProgress">
                <div class="badge-modal-section-label">Your Progress</div>
                <div class="badge-modal-prog-label">
                    <span id="modalProgText"></span>
                    <strong id="modalProgPct"></strong>
                </div>
                <div class="badge-modal-prog-track">
                    <div class="badge-modal-prog-fill" id="modalProgFill"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Logout modal -->
<div id="logoutModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.6);backdrop-filter:blur(4px);align-items:center;justify-content:center;">
    <div style="background:#1a1525;border:1px solid rgba(168,85,247,0.3);border-radius:16px;padding:28px 32px;max-width:380px;width:90%;text-align:center;box-shadow:0 0 40px rgba(168,85,247,0.15);">
        <div style="width:52px;height:52px;border-radius:14px;background:rgba(239,68,68,0.15);color:#f87171;display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 16px;"><i class="fas fa-sign-out-alt"></i></div>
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
<script src="script.js?v=2"></script>
<script>
// ── All badge data from PHP ───────────────────────────────────────────────────
const BADGES = <?= json_encode($badges, JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) ?>;

const CAT_LABELS = {
    event:    'Event-Based',
    points:   'Points-Based',
    system:   'System-Based',
    duration: 'Duration-Based',
};

// ── Filter logic ──────────────────────────────────────────────────────────────
document.querySelectorAll('.badge-filter-tab').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.badge-filter-tab').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        filterBadges(this.dataset.filter);
    });
});

function filterBadges(filter) {
    let anyVisible = false;

    document.querySelectorAll('.badge-category-section').forEach(section => {
        const cat    = section.dataset.section;
        const cards  = section.querySelectorAll('.badge-card');
        let secVisible = false;

        cards.forEach(card => {
            const cardCat    = card.dataset.category;
            const cardEarned = card.dataset.earned === '1';
            let show = false;

            if      (filter === 'all')    show = true;
            else if (filter === 'earned') show = cardEarned;
            else if (filter === 'locked') show = !cardEarned;
            else                          show = (cardCat === filter);

            card.style.display = show ? '' : 'none';
            if (show) secVisible = true;
        });

        section.style.display = secVisible ? '' : 'none';
        if (secVisible) anyVisible = true;
    });

    document.getElementById('badgesEmpty').style.display = anyVisible ? 'none' : 'block';
}

// ── Badge modal ───────────────────────────────────────────────────────────────
function openBadgeModal(badgeId) {
    const b = BADGES.find(x => x.id === badgeId);
    if (!b) return;

    // Icon
    const iconEl = document.getElementById('modalIcon');
    iconEl.innerHTML = `<i class="${b.icon}"></i>`;
    iconEl.style.cssText = `
        background:${b.bg_color};
        border-color:${b.border_color};
        color:${b.color};
        ${b.earned ? 'box-shadow:0 0 30px '+b.color+'55;' : 'filter:grayscale(0.5)'}
    `;

    // Top bar colour
    document.querySelector('.badge-modal-top-bar').style.background =
        `linear-gradient(90deg, ${b.color}88, ${b.color}, ${b.color}88)`;

    document.getElementById('modalName').textContent = b.name;
    document.getElementById('modalCat').innerHTML =
        `<span>${CAT_LABELS[b.category] ?? b.category}</span>`;
    document.getElementById('modalDesc').textContent = b.description;
    document.getElementById('modalHow').textContent  = b.how_to_earn;

    // Earned banner
    const earnedBanner = document.getElementById('modalEarnedBanner');
    if (b.earned && b.earned_at) {
        const dt = new Date(b.earned_at.replace(' ', 'T'));
        document.getElementById('modalEarnedText').textContent =
            `Earned on ${dt.toLocaleDateString('en-US',{month:'long',day:'numeric',year:'numeric'})}`;
        earnedBanner.style.display = 'flex';
    } else {
        earnedBanner.style.display = 'none';
    }

    // Progress
    const progSection = document.getElementById('modalProgress');
    if (b.category === 'system' && b.earned) {
        progSection.style.display = 'none';
    } else {
        progSection.style.display = 'block';
        document.getElementById('modalProgText').textContent = b.prog_text;
        document.getElementById('modalProgPct').textContent  = b.pct + '%';
        const fill = document.getElementById('modalProgFill');
        fill.style.width      = '0%';
        fill.style.background = b.earned
            ? `linear-gradient(90deg,${b.color},${b.color}aa)`
            : 'linear-gradient(90deg,rgba(168,85,247,0.6),rgba(168,85,247,0.3))';
        // Animate after paint
        setTimeout(() => { fill.style.width = b.pct + '%'; }, 60);
    }

    document.getElementById('badgeModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeBadgeModal() {
    document.getElementById('badgeModal').classList.remove('open');
    document.body.style.overflow = '';
}

function handleModalClick(e) {
    if (e.target === document.getElementById('badgeModal')) closeBadgeModal();
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeBadgeModal();
});

// ── Logout ────────────────────────────────────────────────────────────────────
const logoutModal = document.getElementById('logoutModal');
document.getElementById('logoutBtn').addEventListener('click', () => logoutModal.style.display = 'flex');
document.getElementById('logoutCancel').addEventListener('click', () => logoutModal.style.display = 'none');
document.getElementById('logoutConfirm').addEventListener('click', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    fetch('logout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'csrf_token=' + encodeURIComponent(csrf),
    }).finally(() => { window.location.href = '../log_in.php'; });
});
logoutModal.addEventListener('click', e => {
    if (e.target === logoutModal) logoutModal.style.display = 'none';
});
</script>
</body>
</html>