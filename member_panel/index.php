<?php
require_once __DIR__ . '/member_guard.php';
require_once __DIR__ . '/../api/db.php';

// ── Fetch member data ──
$member_id   = (int)$_SESSION['member_id'];
$member_name = $_SESSION['member_name'] ?? 'Member';
$member_role = $_SESSION['member_role'] ?? '';

// Initials for avatar
$initials = implode('', array_map(
    fn($w) => strtoupper($w[0]),
    array_slice(explode(' ', trim($member_name)), 0, 2)
));

// ── Total points — same COALESCE logic as leaderboard ──
$stmt = $pdo->prepare("
    SELECT COALESCE(mp.total_points, m.points, 0) AS total_points,
           (SELECT COUNT(*) FROM registrations r WHERE r.user_id = m.id AND r.attended = 1) AS events_attended
    FROM members m
    LEFT JOIN member_points mp ON mp.member_id = m.id
    WHERE m.id = ?
");
$stmt->execute([$member_id]);
$member_row     = $stmt->fetch(PDO::FETCH_ASSOC);
$total_points   = (int)($member_row['total_points'] ?? 0);
$events_attended = (int)($member_row['events_attended'] ?? 0);

// ── Rank — identical logic to profile API & leaderboard (count members with MORE points) ──
$stmtRank = $pdo->prepare("
    SELECT COUNT(*) + 1 AS my_rank
    FROM (
        SELECT m.id, COALESCE(mp.total_points, m.points, 0) AS pts
        FROM members m
        LEFT JOIN member_points mp ON mp.member_id = m.id
        WHERE m.role NOT IN ('admin','Admin')
          AND m.deleted_at IS NULL
          AND m.status = 'active'
          AND m.id != ?
    ) ranked
    WHERE pts > ?
");
$stmtRank->execute([$member_id, $total_points]);
$my_rank = (int)($stmtRank->fetch()['my_rank'] ?? 1);

// ── Tier — exact thresholds from get-leaderboard.php ──
function get_dashboard_tier(int $pts): string {
    if ($pts >= 5000) return 'Platinum';
    if ($pts >= 3000) return 'Gold';
    if ($pts >= 1500) return 'Silver';
    if ($pts >= 500)  return 'Bronze';
    return 'Rising';
}

// ── Next tier data — same as leaderboard ──
$tier_thresholds = [
    ['name' => 'Bronze',   'threshold' => 500],
    ['name' => 'Silver',   'threshold' => 1500],
    ['name' => 'Gold',     'threshold' => 3000],
    ['name' => 'Platinum', 'threshold' => 5000],
];
$my_tier        = get_dashboard_tier($total_points);
$next_tier_name = 'Platinum';
$next_tier_pts  = 5000;
$pts_to_next    = 0;
foreach ($tier_thresholds as $t) {
    if ($total_points < $t['threshold']) {
        $next_tier_name = $t['name'];
        $next_tier_pts  = $t['threshold'];
        $pts_to_next    = $t['threshold'] - $total_points;
        break;
    }
}

// ── Tier progression bar fill % ──
$tier_starts = ['Rising' => 0, 'Bronze' => 500, 'Silver' => 1500, 'Gold' => 3000, 'Platinum' => 5000];
$tier_start_pts = $tier_starts[$my_tier] ?? 0;
if ($pts_to_next > 0) {
    $tier_range      = $next_tier_pts - $tier_start_pts;
    $tier_fill_pct   = $tier_range > 0 ? min(100, round((($total_points - $tier_start_pts) / $tier_range) * 100)) : 100;
} else {
    $tier_fill_pct = 100; // Platinum — maxed
}

// ── Level — derived from points (not hardcoded) ──
function get_dashboard_level(int $pts): array {
    // Each level requires 50 pts more than the previous (Level 1 = 0-99, etc.)
    // Simple: level = floor(pts / 100) + 1, capped display, with progress to next
    $level        = max(1, (int)floor($pts / 100) + 1);
    $level_start  = ($level - 1) * 100;
    $level_end    = $level * 100;
    $progress_pct = min(100, (int)(($pts - $level_start) / 100 * 100));
    return ['level' => $level, 'progress' => $progress_pct];
}
$level_data     = get_dashboard_level($total_points);
$my_level       = $level_data['level'];
$level_progress = $level_data['progress'];

// ── Total active members (for percentile) ──
$totalStmt    = $pdo->query("SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND role NOT IN ('admin','Admin') AND status = 'active'");
$total_active = (int)($totalStmt->fetchColumn() ?? 1);
$percentile   = $total_active > 0 ? max(1, (int)ceil(($my_rank / $total_active) * 100)) : 100;

// ── Upcoming events from member_events DB ──
$upcoming_events = [];
try {
    $pdo_ev = pdo_events();
    $evStmt = $pdo_ev->prepare("
        SELECT id, title, start_date, start_time, end_time, location, category, type, status
        FROM events
        WHERE status IN ('upcoming','ongoing')
          AND start_date >= CURDATE()
        ORDER BY start_date ASC
        LIMIT 5
    ");
    $evStmt->execute();
    $upcoming_events = $evStmt->fetchAll();
} catch (Exception $e) {
    $upcoming_events = [];
}

// ── Real recent activity from points_history ──
$recentStmt = $pdo->prepare("
    SELECT points, category, reason, assigned_by, created_at
    FROM points_history
    WHERE member_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$recentStmt->execute([$member_id]);
$recentActivity = $recentStmt->fetchAll();

// ── Points earned this month (positive only)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(points), 0) as month_points
    FROM points_history
    WHERE member_id = ?
    AND points > 0
    AND MONTH(created_at) = MONTH(NOW())
    AND YEAR(created_at) = YEAR(NOW())
");
$stmt->execute([$member_id]);
$month_points = $stmt->fetch()['month_points'] ?? 0;

// ── Jan–Dec chart data: get all years that have data ──────────────────────
$yearStmt = $pdo->prepare("
    SELECT DISTINCT YEAR(created_at) as yr
    FROM points_history
    WHERE member_id = ? AND points > 0
    ORDER BY yr DESC
");
$yearStmt->execute([$member_id]);
$availableYears = array_column($yearStmt->fetchAll(), 'yr');

// Always include current year even if no data yet
$currentYear = (int)date('Y');
if (!in_array($currentYear, $availableYears)) {
    array_unshift($availableYears, $currentYear);
}

// Build full Jan–Dec data for each year
$chartDataByYear = [];
foreach ($availableYears as $yr) {
    $mStmt = $pdo->prepare("
        SELECT MONTH(created_at) as m, COALESCE(SUM(points), 0) as total
        FROM points_history
        WHERE member_id = ? AND points > 0 AND YEAR(created_at) = ?
        GROUP BY m
    ");
    $mStmt->execute([$member_id, $yr]);
    $rows = $mStmt->fetchAll();

    // Fill all 12 months (0 for months with no data)
    $monthly = array_fill(1, 12, 0);
    foreach ($rows as $row) {
        $monthly[(int)$row['m']] = (int)$row['total'];
    }
    $chartDataByYear[$yr] = array_values($monthly); // 0-indexed Jan=0..Dec=11
}

// ── Points history for the history tab ──────────────────────────
$histStmt = $pdo->prepare("
    SELECT id, points, category, reason, assigned_by, created_at
    FROM points_history
    WHERE member_id = ?
    ORDER BY created_at DESC
    LIMIT 50
");
$histStmt->execute([$member_id]);
$pointsHistory = $histStmt->fetchAll();

// ── Badges ───────────────────────────────────────────────────────────────────
require_once __DIR__ . '/award_badges.php';
award_badges($pdo, $member_id);

$badgeStmt = $pdo->prepare("
    SELECT b.*,
           mb.earned_at
    FROM badges b
    LEFT JOIN member_badges mb
           ON mb.badge_id = b.id AND mb.member_id = ?
    WHERE b.is_active = 1
    ORDER BY b.sort_order ASC
");
$badgeStmt->execute([$member_id]);
$allBadges   = $badgeStmt->fetchAll();
$earnedCount = count(array_filter($allBadges, fn($b) => $b['earned_at'] !== null));
$totalBadges = count($allBadges);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Synctax Society</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
<?php
$csrf  = htmlspecialchars($_SESSION['csrf_token']  ?? '', ENT_QUOTES, 'UTF-8');
$role  = htmlspecialchars($member_role, ENT_QUOTES, 'UTF-8');
$name  = htmlspecialchars($member_name, ENT_QUOTES, 'UTF-8');
?>
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $role ?>">
    <meta name="member-name" content="<?= $name ?>">

    <style>
        /* ── Stat cards ── */
        .stat-card {
            border-radius: 16px; padding: 20px 22px;
            display: flex; align-items: center; gap: 16px;
            border: 1px solid var(--color-border);
            position: relative; overflow: hidden;
            transition: all 0.25s ease; height: 100%;
        }
        .stat-card::before {
            content: ''; position: absolute;
            top: 0; left: 0; right: 0; height: 2px;
            border-radius: 16px 16px 0 0;
        }
        .stat-card:hover {
            transform: translateY(-4px); border-color: var(--color-border-hover);
            box-shadow: 0 0 30px rgba(168,85,247,0.15), 0 8px 30px rgba(0,0,0,0.3);
        }
        .points-card  { background: linear-gradient(135deg, rgba(234,179,8,0.08), rgba(168,85,247,0.05)); }
        .points-card::before  { background: linear-gradient(90deg, #eab308, #f59e0b); }
        .rank-card    { background: linear-gradient(135deg, rgba(96,165,250,0.08), rgba(168,85,247,0.05)); }
        .rank-card::before    { background: linear-gradient(90deg, #60a5fa, #818cf8); }
        .level-card   { background: linear-gradient(135deg, rgba(249,115,22,0.08), rgba(168,85,247,0.05)); }
        .level-card::before   { background: linear-gradient(90deg, #f97316, #ef4444); }
        .streak-card  { background: linear-gradient(135deg, rgba(52,211,153,0.08), rgba(168,85,247,0.05)); }
        .streak-card::before  { background: linear-gradient(90deg, #34d399, #10b981); }

        .stat-icon {
            width: 52px; height: 52px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; flex-shrink: 0;
        }
        .points-card .stat-icon  { background: rgba(234,179,8,0.15);  color: #fbbf24; box-shadow: 0 0 20px rgba(234,179,8,0.2); }
        .rank-card .stat-icon    { background: rgba(96,165,250,0.15);  color: #60a5fa; box-shadow: 0 0 20px rgba(96,165,250,0.2); }
        .level-card .stat-icon   { background: rgba(249,115,22,0.15);  color: #fb923c; box-shadow: 0 0 20px rgba(249,115,22,0.2); }
        .streak-card .stat-icon  { background: rgba(52,211,153,0.15);  color: #34d399; box-shadow: 0 0 20px rgba(52,211,153,0.2); }

        .stat-label { font-size: 0.68rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--color-text-muted); margin: 0 0 4px; }
        .stat-value { font-size: 1.8rem; font-weight: 800; line-height: 1; color: var(--color-text-primary); font-family: 'Unbounded', sans-serif; margin-bottom: 6px; }
        .stat-change { font-size: 0.72rem; font-weight: 600; display: flex; align-items: center; gap: 4px; }
        .c-green  { color: #34d399; }
        .c-blue   { color: #60a5fa; }
        .c-yellow { color: #fbbf24; }

        .rank-progress-wrap { margin-top: 6px; }
        .rank-bar-track { height: 4px; background: rgba(255,255,255,0.07); border-radius: 2px; overflow: hidden; }
        .rank-bar-fill { height: 100%; border-radius: 2px; background: linear-gradient(90deg, #f97316, #ef4444); transition: width 1s ease; }

        /* ── Panel cards ── */
        .panel-card {
            background: var(--color-bg-elevated);
            border: 1px solid var(--color-border);
            border-radius: 16px;
            box-shadow: 0 0 30px rgba(168,85,247,0.06);
            overflow: visible;
        }
        .panel-header {
            padding: 16px 20px; font-size: 0.78rem; font-weight: 700;
            letter-spacing: 0.06em; text-transform: uppercase;
            color: var(--color-text-secondary); border-bottom: 1px solid var(--color-border);
            display: flex; align-items: center; gap: 8px;
            background: rgba(168,85,247,0.03);
            border-radius: 16px 16px 0 0;
        }
        .panel-header i { color: var(--color-purple-400); }
        .panel-footer {
            padding: 12px 20px; border-top: 1px solid var(--color-border);
            background: rgba(168,85,247,0.02);
            border-radius: 0 0 16px 16px;
        }

        /* ── Activity list ── */
        .activity-list { padding: 8px 0; }
        .activity-item {
            display: flex; align-items: flex-start; gap: 14px;
            padding: 13px 20px; border-bottom: 1px solid rgba(255,255,255,0.04);
            transition: background 0.15s;
        }
        .activity-item:last-child { border-bottom: none; }
        .activity-item:hover { background: rgba(168,85,247,0.04); }
        .activity-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; flex-shrink: 0; margin-top: 1px; }
        .ai-purple { background: rgba(168,85,247,0.15); color: #c084fc; }
        .ai-yellow { background: rgba(234,179,8,0.15);  color: #fbbf24; }
        .ai-green  { background: rgba(52,211,153,0.15); color: #34d399; }
        .ai-blue   { background: rgba(96,165,250,0.15); color: #60a5fa; }
        .ai-red    { background: rgba(239,68,68,0.15);  color: #f87171; }
        .activity-body { flex: 1; min-width: 0; }
        .activity-body h6 { font-size: 0.84rem; font-weight: 600; color: var(--color-text-primary); margin: 0 0 3px; }
        .activity-body p  { font-size: 0.74rem; color: var(--color-text-muted); margin: 0; }
        .activity-pts {
            font-size: 0.72rem; font-weight: 700; color: #a855f7; white-space: nowrap;
            background: rgba(168,85,247,0.1); border: 1px solid rgba(168,85,247,0.2);
            padding: 2px 8px; border-radius: 999px; align-self: center; flex-shrink: 0;
        }
        .badge-time { font-size: 0.64rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; padding: 2px 8px; border-radius: 999px; white-space: nowrap; }
        .bt-today     { background: rgba(168,85,247,0.15); color: #c084fc; }
        .bt-yesterday { background: rgba(96,165,250,0.12); color: #60a5fa; }
        .bt-older     { background: rgba(255,255,255,0.05); color: var(--color-text-muted); }

        /* ── Events ── */
        .event-item {
            display: flex; align-items: center; gap: 14px; padding: 13px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.04); transition: background 0.15s;
        }
        .event-item:last-child { border-bottom: none; }
        .event-item:hover { background: rgba(168,85,247,0.04); }
        .event-date {
            width: 44px; height: 44px; border-radius: 12px;
            background: var(--gradient-primary);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            flex-shrink: 0; box-shadow: 0 0 15px rgba(168,85,247,0.3);
        }
        .event-date .day   { font-size: 1rem; font-weight: 800; color: #fff; line-height: 1; font-family: 'Unbounded', sans-serif; }
        .event-date .month { font-size: 0.52rem; font-weight: 700; color: rgba(255,255,255,0.75); letter-spacing: 0.08em; text-transform: uppercase; }
        .event-details { flex: 1; min-width: 0; }
        .event-details h6 { font-size: 0.82rem; font-weight: 700; color: var(--color-text-primary); margin: 0 0 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .event-details p  { font-size: 0.7rem; color: var(--color-text-muted); margin: 0 0 4px; }
        .eb { font-size: 0.6rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; padding: 2px 7px; border-radius: 999px; display: inline-block; }
        .eb-bootcamp { background: rgba(168,85,247,0.15); color: #c084fc; border: 1px solid rgba(168,85,247,0.3); }
        .eb-summit   { background: rgba(251,191,36,0.12);  color: #fbbf24; border: 1px solid rgba(251,191,36,0.3); }
        .eb-hackathon{ background: rgba(239,68,68,0.12);   color: #f87171; border: 1px solid rgba(239,68,68,0.3); }
        .eb-workshop { background: rgba(52,211,153,0.12);  color: #34d399; border: 1px solid rgba(52,211,153,0.3); }
        .eb-seminar  { background: rgba(96,165,250,0.12);  color: #60a5fa; border: 1px solid rgba(96,165,250,0.3); }

        /* ── Rank progression card ── */
        .rank-progress-card {
            background: var(--color-bg-elevated); border: 1px solid var(--color-border);
            border-radius: 16px; padding: 20px; margin-bottom: 16px;
            box-shadow: 0 0 30px rgba(168,85,247,0.06);
        }
        .rank-tiers { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .rank-tier { display: flex; flex-direction: column; align-items: center; gap: 4px; font-size: 0.62rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--color-text-muted); }
        .rank-tier.active { color: #c084fc; }
        .rank-tier-dot { width: 10px; height: 10px; border-radius: 50%; background: rgba(255,255,255,0.1); border: 2px solid rgba(255,255,255,0.15); }
        .rank-tier.active .rank-tier-dot { background: #a855f7; border-color: #c084fc; box-shadow: 0 0 8px rgba(168,85,247,0.6); }
        .rank-tier.done .rank-tier-dot   { background: rgba(168,85,247,0.4); border-color: rgba(168,85,247,0.6); }
        .rank-full-bar  { height: 8px; background: rgba(255,255,255,0.06); border-radius: 4px; overflow: hidden; margin-bottom: 8px; }
        .rank-full-fill { height: 100%; width: 48%; background: linear-gradient(90deg, #7c3aed, #a855f7, #c084fc); border-radius: 4px; box-shadow: 0 0 10px rgba(168,85,247,0.5); transition: width 1.2s ease; }
        .rank-label-row { display: flex; justify-content: space-between; font-size: 0.68rem; color: var(--color-text-muted); }
        .rank-label-row span:first-child { color: #c084fc; font-weight: 600; }

        /* ── Badges ── */
        .badges-strip {
            display: flex; gap: 10px; flex-wrap: wrap;
            padding: 16px 20px; overflow: visible;
        }
        .badge-item {
            display: flex; flex-direction: column; align-items: center; gap: 5px;
            font-size: 0.62rem; color: var(--color-text-muted); text-align: center;
            width: 60px; position: relative; cursor: default;
        }
        .badge-icon {
            width: 42px; height: 42px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; transition: transform 0.2s;
        }
        .badge-icon:hover { transform: scale(1.15); }
        .bi-earned { box-shadow: 0 0 12px rgba(168,85,247,0.3); }
        .bi-locked { filter: grayscale(1); opacity: 0.35; }
        .badge-earned-label { font-size: 0.55rem; color: #34d399; font-weight: 700; letter-spacing: 0.03em; }
        .badge-locked-label { font-size: 0.55rem; color: var(--color-text-muted); font-weight: 600; }

        /* ── Badge tooltip (opens downward) ── */
        .badge-item .badge-tooltip {
            display: none; position: absolute;
            top: calc(100% + 8px); left: 50%;
            transform: translateX(-50%);
            background: #1a1525;
            border: 1px solid rgba(168,85,247,0.3); border-radius: 10px;
            padding: 10px 12px; width: 180px; z-index: 9999;
            box-shadow: 0 8px 24px rgba(0,0,0,0.4);
            text-align: left; pointer-events: none;
        }
        .badge-item:hover .badge-tooltip { display: block; }
        .badge-tooltip::before {
            content: ''; position: absolute;
            bottom: 100%; left: 50%;
            transform: translateX(-50%);
            border: 6px solid transparent;
            border-bottom-color: rgba(168,85,247,0.3);
        }
        .badge-tooltip-name { font-size: 0.76rem; font-weight: 700; color: #f1f0f5; margin-bottom: 4px; }
        .badge-tooltip-desc { font-size: 0.68rem; color: #a09bb5; line-height: 1.4; margin-bottom: 6px; }
        .badge-tooltip-how  { font-size: 0.64rem; color: #7c6fa0; line-height: 1.35; }
        .badge-tooltip-date { font-size: 0.62rem; color: #34d399; font-weight: 600; margin-top: 5px; }

        /* ── Quick actions ── */
        .quick-actions { display: flex; gap: 10px; flex-wrap: wrap; padding: 14px 20px; }
        .qa-btn {
            display: flex; align-items: center; gap: 7px; padding: 8px 16px; border-radius: 999px;
            font-size: 0.76rem; font-weight: 600; border: 1px solid var(--color-border);
            background: rgba(168,85,247,0.06); color: var(--color-text-secondary);
            text-decoration: none; transition: all 0.2s; cursor: pointer;
        }
        .qa-btn:hover { background: rgba(168,85,247,0.14); border-color: rgba(168,85,247,0.4); color: var(--color-text-primary); text-decoration: none; transform: translateY(-1px); }
        .qa-btn i { color: var(--color-purple-400); font-size: 0.72rem; }

        /* ── Points section tabs ── */
        .pts-section-tabs {
            display: flex; gap: 0;
            border-bottom: 1px solid var(--color-border);
            background: rgba(168,85,247,0.03);
            border-radius: 16px 16px 0 0;
        }
        .pts-tab-btn {
            padding: 13px 20px; font-size: 0.78rem; font-weight: 700;
            letter-spacing: 0.06em; text-transform: uppercase;
            color: var(--color-text-muted); border: none; background: transparent;
            cursor: pointer; border-bottom: 2px solid transparent;
            margin-bottom: -1px; display: flex; align-items: center; gap: 7px;
            transition: color 0.2s, border-color 0.2s;
        }
        .pts-tab-btn i { color: inherit; font-size: 0.72rem; }
        .pts-tab-btn.active { color: #c084fc; border-bottom-color: #a855f7; }
        .pts-tab-btn:hover:not(.active) { color: var(--color-text-secondary); }
        .pts-tab-pane { display: none; }
        .pts-tab-pane.active { display: block; }

        /* ── Year selector ── */
        .chart-top-bar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 20px 0; flex-wrap: wrap; gap: 10px;
        }
        .chart-year-label {
            font-size: 1.05rem; font-weight: 800; color: var(--color-text-primary);
            font-family: 'Unbounded', sans-serif; letter-spacing: 0.02em;
        }
        .year-nav { display: flex; align-items: center; gap: 6px; }
        .year-nav-btn {
            width: 30px; height: 30px; border-radius: 8px; border: 1px solid var(--color-border);
            background: rgba(168,85,247,0.08); color: var(--color-text-secondary);
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; font-size: 0.8rem; transition: all 0.15s;
        }
        .year-nav-btn:hover:not(:disabled) { background: rgba(168,85,247,0.2); color: #c084fc; border-color: rgba(168,85,247,0.4); }
        .year-nav-btn:disabled { opacity: 0.3; cursor: not-allowed; }
        .year-display {
            font-size: 0.9rem; font-weight: 700; color: #c084fc;
            min-width: 46px; text-align: center;
            font-family: 'Unbounded', sans-serif;
        }

        /* ── History table ── */
        .hist-table-wrap { overflow-x: auto; padding: 0; }
        .hist-table {
            width: 100%; border-collapse: collapse;
            font-size: 0.8rem; color: var(--color-text-secondary);
        }
        .hist-table th {
            padding: 10px 16px; text-align: left;
            font-size: 0.66rem; font-weight: 700;
            letter-spacing: 0.08em; text-transform: uppercase;
            color: var(--color-text-muted);
            border-bottom: 1px solid var(--color-border);
            background: rgba(168,85,247,0.03);
            white-space: nowrap;
        }
        .hist-table td {
            padding: 11px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            vertical-align: middle;
        }
        .hist-table tr:last-child td { border-bottom: none; }
        .hist-table tr:hover td { background: rgba(168,85,247,0.04); }
        .pts-positive { color: #34d399; font-weight: 700; }
        .pts-negative { color: #f87171; font-weight: 700; }
        .hist-category-badge {
            font-size: 0.62rem; font-weight: 700; letter-spacing: 0.04em;
            padding: 2px 8px; border-radius: 999px; white-space: nowrap;
            background: rgba(168,85,247,0.12); color: #c084fc;
            border: 1px solid rgba(168,85,247,0.25);
        }
        .hist-empty {
            text-align: center; padding: 40px 20px;
            color: var(--color-text-muted); font-size: 0.84rem;
        }
        .hist-empty i { font-size: 2rem; color: rgba(168,85,247,0.25); display: block; margin-bottom: 10px; }

        /* ── Chart wrap ── */
        .chart-wrap { padding: 16px 20px; }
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
                <span class="header-username"><?= htmlspecialchars($member_name) ?></span>
            </div>
        </header>

        <main class="main-content">

            <!-- Page header -->
            <div class="page-header">
                <h1 style="font-size:1.7rem;font-weight:800;color:var(--color-text-primary);">
                    Welcome back, <span style="background:var(--gradient-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;"><?= htmlspecialchars($member_name) ?></span>!
                </h1>
                <p style="color:var(--color-text-secondary);font-size:0.86rem;margin-top:4px;">
                    Here's what's happening with your account today
                </p>
            </div>

            <!-- ── Stat cards ── -->
            <div class="row mb-3">
                <div class="col-lg-3 col-sm-6 mb-3">
                    <div class="stat-card points-card">
                        <div class="stat-icon"><i class="fas fa-star"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Total Points</p>
                            <div class="stat-value"><?= number_format($total_points) ?></div>
                            <small class="stat-change c-green"><i class="fas fa-arrow-up"></i> +<?= number_format($month_points) ?> this month</small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 mb-3">
                    <div class="stat-card rank-card">
                        <div class="stat-icon"><i class="fas fa-medal"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Your Rank</p>
                            <div class="stat-value" style="font-size:1.4rem;">#<?= number_format($my_rank) ?></div>
                            <small class="stat-change c-blue">Top <?= $percentile ?>% of members</small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 mb-3">
                    <div class="stat-card level-card">
                        <div class="stat-icon"><i class="fas fa-fire"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Level</p>
                            <div class="stat-value"><?= $my_level ?></div>
                            <div class="rank-progress-wrap">
                                <div class="rank-bar-track">
                                    <div class="rank-bar-fill" style="width:<?= $level_progress ?>%;"></div>
                                </div>
                                <small class="stat-change c-yellow" style="margin-top:4px;"><?= $level_progress ?>% to next level</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 mb-3">
                    <div class="stat-card streak-card">
                        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="stat-content">
                            <p class="stat-label">Events Attended</p>
                            <div class="stat-value"><?= number_format($events_attended) ?></div>
                            <small class="stat-change c-green"><i class="fas fa-star"></i> <?= $my_tier ?> Tier</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Rank progression ── -->
            <div class="rank-progress-card mb-3">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <span style="font-size:0.72rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--color-text-muted);">
                        <i class="fas fa-trophy" style="color:var(--color-purple-400);margin-right:6px;"></i>Rank Progression
                    </span>
                    <span style="font-size:0.72rem;color:var(--color-text-muted);">
                        <?= number_format($total_points) ?> / <?= number_format($next_tier_pts) ?> pts to <?= htmlspecialchars($next_tier_name) ?>
                    </span>
                </div>
                <div class="rank-tiers">
                    <?php
                    $all_tiers = ['Rising', 'Bronze', 'Silver', 'Gold', 'Platinum'];
                    $current_tier_index = array_search($my_tier, $all_tiers);
                    foreach ($all_tiers as $i => $t):
                        $css_class = 'rank-tier';
                        if ($i < $current_tier_index) $css_class .= ' done';
                        elseif ($i === $current_tier_index) $css_class .= ' active';
                    ?>
                    <div class="<?= $css_class ?>"><div class="rank-tier-dot"></div><?= htmlspecialchars($t) ?></div>
                    <?php endforeach; ?>
                </div>
                <div class="rank-full-bar">
                    <div class="rank-full-fill" style="width:<?= $tier_fill_pct ?>%;"></div>
                </div>
                <div class="rank-label-row">
                    <span><?= htmlspecialchars($my_tier) ?> — <?= number_format($total_points) ?> pts</span>
                    <span><?= number_format($pts_to_next) ?> pts needed for <?= htmlspecialchars($next_tier_name) ?></span>
                </div>
            </div>

            <!-- ── Quick actions ── -->
            <div class="panel-card mb-3">
                <div class="panel-header"><i class="fas fa-bolt"></i> Quick Actions</div>
                <div class="quick-actions">
                    <a href="events.php" class="qa-btn"><i class="fas fa-calendar-alt"></i> Browse Events</a>
                    <a href="leaderboard.php" class="qa-btn"><i class="fas fa-ranking-star"></i> View Leaderboard</a>
                    <a href="vote.php" class="qa-btn"><i class="fas fa-vote-yea"></i> Active Votes</a>
                    <a href="announcements.php" class="qa-btn"><i class="fas fa-bell"></i> Announcements</a>
                    <a href="profile.php" class="qa-btn"><i class="fas fa-user-circle"></i> My Profile</a>
                </div>
            </div>

            <!-- ── Activity + Upcoming Events ── -->
            <div class="row mb-3">
                <div class="col-lg-8 mb-3">
                    <div class="panel-card" style="height:100%;">
                        <div class="panel-header"><i class="fas fa-history"></i> Recent Activity</div>
                        <div class="activity-list">
                            <?php if (empty($recentActivity)): ?>
                            <div class="hist-empty">
                                <i class="fas fa-inbox"></i>
                                No recent activity yet. Start earning points!
                            </div>
                            <?php else: ?>
                            <?php foreach ($recentActivity as $act):
                                $pts     = (int)$act['points'];
                                $ptsStr  = ($pts >= 0 ? '+' : '') . number_format($pts);
                                $cat     = htmlspecialchars($act['category'] ?? 'Activity', ENT_QUOTES, 'UTF-8');
                                $reason  = htmlspecialchars($act['reason'] ?? $cat, ENT_QUOTES, 'UTF-8');
                                $by      = htmlspecialchars($act['assigned_by'] ?? '', ENT_QUOTES, 'UTF-8');
                                $actDate = strtotime($act['created_at']);
                                $today   = strtotime('today');
                                $yest    = strtotime('yesterday');
                                if ($actDate >= $today) {
                                    $timeLabel = '<span class="badge-time bt-today">Today</span>';
                                } elseif ($actDate >= $yest) {
                                    $timeLabel = '<span class="badge-time bt-yesterday">Yesterday</span>';
                                } else {
                                    $daysAgo   = (int)floor((time() - $actDate) / 86400);
                                    $timeLabel = '<span class="badge-time bt-older">' . $daysAgo . ' days ago</span>';
                                }
                                // Pick icon color by category
                                $iconColors = [
                                    'attendance' => ['ai-green',  'fa-calendar-check'],
                                    'event'      => ['ai-blue',   'fa-calendar-alt'],
                                    'badge'      => ['ai-purple', 'fa-shield-halved'],
                                    'manual'     => ['ai-yellow', 'fa-star'],
                                    'penalty'    => ['ai-red',    'fa-minus-circle'],
                                ];
                                $catLower   = strtolower($cat);
                                $iconClass  = 'ai-purple';
                                $iconFa     = 'fa-star';
                                foreach ($iconColors as $k => $v) {
                                    if (str_contains($catLower, $k)) { [$iconClass, $iconFa] = $v; break; }
                                }
                            ?>
                            <div class="activity-item">
                                <div class="activity-icon <?= $iconClass ?>"><i class="fas <?= $iconFa ?>"></i></div>
                                <div class="activity-body">
                                    <h6><?= $reason ?: $cat ?></h6>
                                    <p><?= $cat ?><?= $by ? ' &bull; by ' . $by : '' ?> &bull; <?= $timeLabel ?></p>
                                </div>
                                <span class="activity-pts <?= $pts < 0 ? 'pts-negative' : '' ?>"><?= $ptsStr ?> pts</span>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="panel-footer">
                            <a href="profile.php" style="font-size:0.74rem;color:var(--color-purple-400);text-decoration:none;display:flex;align-items:center;gap:5px;">
                                View Full History <i class="fas fa-arrow-right" style="font-size:0.62rem;"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 mb-3">
                    <div class="panel-card" style="display:flex;flex-direction:column;height:100%;">
                        <div class="panel-header"><i class="fas fa-calendar-check"></i> Upcoming Events</div>
                        <div style="flex:1;">
                            <?php if (empty($upcoming_events)): ?>
                            <div class="hist-empty" style="padding:24px 20px;">
                                <i class="fas fa-calendar-xmark"></i>
                                No upcoming events right now.
                            </div>
                            <?php else: ?>
                            <?php
                            $event_type_css = [
                                'bootcamp'  => 'eb-bootcamp',
                                'summit'    => 'eb-summit',
                                'hackathon' => 'eb-hackathon',
                                'workshop'  => 'eb-workshop',
                                'seminar'   => 'eb-seminar',
                            ];
                            foreach ($upcoming_events as $ev):
                                $evDate    = strtotime($ev['start_date']);
                                $evDay     = date('d', $evDate);
                                $evMonth   = strtoupper(date('M', $evDate));
                                $evTitle   = htmlspecialchars($ev['title'], ENT_QUOTES, 'UTF-8');
                                $evLoc     = htmlspecialchars($ev['location'] ?? '', ENT_QUOTES, 'UTF-8');
                                $evType    = strtolower($ev['type'] ?? $ev['category'] ?? 'event');
                                $evTypeLbl = ucfirst($evType);
                                $evCss     = $event_type_css[$evType] ?? 'eb-seminar';
                                $timeStr   = '';
                                if (!empty($ev['start_time'])) {
                                    $timeStr = ' &bull; ' . date('gA', strtotime($ev['start_time']));
                                    if (!empty($ev['end_time'])) $timeStr .= '–' . date('gA', strtotime($ev['end_time']));
                                }
                            ?>
                            <div class="event-item">
                                <div class="event-date"><span class="day"><?= $evDay ?></span><span class="month"><?= $evMonth ?></span></div>
                                <div class="event-details">
                                    <h6><?= $evTitle ?></h6>
                                    <p><?= $evLoc ?><?= $timeStr ?></p>
                                    <span class="eb <?= $evCss ?>"><?= $evTypeLbl ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="panel-footer">
                            <a href="events.php" style="font-size:0.74rem;color:var(--color-purple-400);text-decoration:none;display:flex;align-items:center;gap:5px;">
                                View All Events <i class="fas fa-arrow-right" style="font-size:0.62rem;"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ══════════════════════════════════════════════════════════════
                 POINTS SECTION — Line chart (Jan–Dec) + History tab
            ══════════════════════════════════════════════════════════════ -->
            <div class="row mb-3">
                <div class="col-lg-8 mb-3">
                    <div class="panel-card">

                        <!-- Two tabs: Overview chart | Points History -->
                        <div class="pts-section-tabs">
                            <button class="pts-tab-btn active" data-tab="chart">
                                <i class="fas fa-chart-line"></i> Points Overview
                            </button>
                            <button class="pts-tab-btn" data-tab="history">
                                <i class="fas fa-list-ul"></i> Points History
                            </button>
                        </div>

                        <!-- TAB: Chart -->
                        <div class="pts-tab-pane active" id="tabChart">
                            <div class="chart-top-bar">
                                <div class="chart-year-label" id="chartYearLabel"><?= $currentYear ?></div>
                                <div class="year-nav">
                                    <button class="year-nav-btn" id="yearPrev" title="Previous year">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <span class="year-display" id="yearDisplay"><?= $currentYear ?></span>
                                    <button class="year-nav-btn" id="yearNext" title="Next year">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="chart-wrap">
                                <canvas id="pointsChart"></canvas>
                            </div>
                        </div>

                        <!-- TAB: Points History -->
                        <div class="pts-tab-pane" id="tabHistory">
                            <div class="hist-table-wrap">
                                <?php if (empty($pointsHistory)): ?>
                                <div class="hist-empty">
                                    <i class="fas fa-inbox"></i>
                                    No points transactions yet.
                                </div>
                                <?php else: ?>
                                <table class="hist-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Points</th>
                                            <th>Category</th>
                                            <th>Reason</th>
                                            <th>Assigned By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pointsHistory as $h):
                                            $pts      = (int)$h['points'];
                                            $ptsClass = $pts >= 0 ? 'pts-positive' : 'pts-negative';
                                            $ptsStr   = ($pts >= 0 ? '+' : '') . number_format($pts);
                                            $date     = date('M j, Y · g:i A', strtotime($h['created_at']));
                                            $reason   = htmlspecialchars($h['reason'] ?? '—', ENT_QUOTES, 'UTF-8');
                                            $by       = htmlspecialchars($h['assigned_by'] ?? '—', ENT_QUOTES, 'UTF-8');
                                            $cat      = htmlspecialchars($h['category'], ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr>
                                            <td style="white-space:nowrap;color:var(--color-text-muted);font-size:0.75rem;"><?= $date ?></td>
                                            <td class="<?= $ptsClass ?>"><?= $ptsStr ?></td>
                                            <td><span class="hist-category-badge"><?= $cat ?></span></td>
                                            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= $reason ?>"><?= $reason ?></td>
                                            <td style="white-space:nowrap;"><?= $by ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Achievements doughnut -->
                <div class="col-lg-4 mb-3">
                    <div class="panel-card">
                        <div class="panel-header"><i class="fas fa-circle-half-stroke"></i> Achievements</div>
                        <div class="chart-wrap" style="text-align:center;">
                            <canvas id="achievementsChart"></canvas>
                            <p style="font-size:0.72rem;color:var(--color-text-muted);margin-top:10px;">
                                <?= $earnedCount ?> of <?= $totalBadges ?> badges unlocked
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Badges & Achievements ── -->
            <div class="panel-card mb-3">
                <div class="panel-header">
                    <i class="fas fa-shield-halved"></i> Badges &amp; Achievements
                    <span style="margin-left:auto;font-size:0.68rem;font-weight:600;color:var(--color-text-muted);text-transform:none;letter-spacing:0;">
                        <?= $earnedCount ?> / <?= $totalBadges ?> earned
                    </span>
                </div>

                <?php $earnedBadges = array_filter($allBadges, fn($b) => $b['earned_at'] !== null); ?>

                <?php if (empty($earnedBadges)): ?>
                <div class="hist-empty">
                    <i class="fas fa-shield-halved"></i>
                    No badges earned yet. Start attending events and earning points!
                </div>
                <?php else: ?>
                <div class="badges-strip">
                    <?php foreach ($earnedBadges as $badge):
                        $icon     = htmlspecialchars($badge['icon'],        ENT_QUOTES, 'UTF-8');
                        $name     = htmlspecialchars($badge['name'],        ENT_QUOTES, 'UTF-8');
                        $desc     = htmlspecialchars($badge['description'], ENT_QUOTES, 'UTF-8');
                        $color    = htmlspecialchars($badge['color'],       ENT_QUOTES, 'UTF-8');
                        $bg       = htmlspecialchars($badge['bg_color'],    ENT_QUOTES, 'UTF-8');
                        $earnedAt = date('M j, Y', strtotime($badge['earned_at']));
                    ?>
                    <div class="badge-item">
                        <div class="badge-icon bi-earned"
                            style="background:<?= $bg ?>;color:<?= $color ?>;box-shadow:0 0 12px <?= $bg ?>;">
                            <i class="<?= $icon ?>"></i>
                        </div>
                        <span><?= $name ?></span>
                        <span class="badge-earned-label">✓ Earned</span>

                        <!-- Tooltip -->
                        <div class="badge-tooltip">
                            <div class="badge-tooltip-name"><?= $name ?></div>
                            <div class="badge-tooltip-desc"><?= $desc ?></div>
                            <div class="badge-tooltip-date"><i class="fas fa-check-circle"></i> Earned <?= $earnedAt ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>

<!-- Logout Confirmation Modal -->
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
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
<script src="script.js?v=2"></script>
<script>
// ── Points data from PHP ──────────────────────────────────────────────────────
const CHART_DATA_BY_YEAR = <?= json_encode($chartDataByYear, JSON_NUMERIC_CHECK) ?>;
const AVAILABLE_YEARS    = <?= json_encode(array_values($availableYears)) ?>;
const MONTH_LABELS       = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

let currentYear = <?= $currentYear ?>;
let pointsChart = null;

// ── Build / update the line chart ────────────────────────────────────────────
function buildChart(year) {
    const data = CHART_DATA_BY_YEAR[year] ?? Array(12).fill(0);
    const ctx  = document.getElementById('pointsChart').getContext('2d');

    if (pointsChart) {
        pointsChart.data.datasets[0].data = data;
        pointsChart.options.plugins.title.text = year + ' — Points Earned Per Month';
        pointsChart.update('active');
        return;
    }

    pointsChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: MONTH_LABELS,
            datasets: [{
                label: 'Points Earned',
                data:  data,
                fill:  true,
                backgroundColor: (ctx) => {
                    const gradient = ctx.chart.ctx.createLinearGradient(0, 0, 0, 280);
                    gradient.addColorStop(0, 'rgba(168,85,247,0.25)');
                    gradient.addColorStop(1, 'rgba(168,85,247,0.01)');
                    return gradient;
                },
                borderColor:          '#a855f7',
                pointBackgroundColor: '#c084fc',
                pointBorderColor:     '#1a1525',
                pointBorderWidth:     2,
                pointRadius:          5,
                pointHoverRadius:     7,
                borderWidth:          2.5,
                tension:              0.4,
            }]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                title: {
                    display: true,
                    text: year + ' — Points Earned Per Month',
                    color: '#a09bb5',
                    font: { size: 11, weight: '600' },
                    padding: { bottom: 14 },
                },
                tooltip: {
                    backgroundColor: 'rgba(14,10,26,0.95)',
                    borderColor: 'rgba(168,85,247,0.3)',
                    borderWidth: 1,
                    titleColor: '#f1f0f5',
                    bodyColor:  '#a09bb5',
                    padding: 10,
                    callbacks: {
                        label: ctx => ' ' + ctx.parsed.y.toLocaleString() + ' pts',
                    }
                }
            },
            scales: {
                x: {
                    grid:  { color: 'rgba(255,255,255,0.04)' },
                    ticks: { color: '#6b6480', font: { size: 11 } }
                },
                y: {
                    beginAtZero: true,
                    grid:  { color: 'rgba(255,255,255,0.04)' },
                    ticks: {
                        color: '#6b6480', font: { size: 11 },
                        callback: v => v.toLocaleString()
                    }
                }
            }
        }
    });
}

// ── Year navigation ───────────────────────────────────────────────────────────
function updateYearUI() {
    document.getElementById('yearDisplay').textContent    = currentYear;
    document.getElementById('chartYearLabel').textContent = currentYear;
    document.getElementById('yearPrev').disabled =
        !AVAILABLE_YEARS.includes(currentYear - 1) && !CHART_DATA_BY_YEAR[currentYear - 1];
    document.getElementById('yearNext').disabled = currentYear >= new Date().getFullYear();
    buildChart(currentYear);
}

document.getElementById('yearPrev').addEventListener('click', () => {
    currentYear--;
    if (!CHART_DATA_BY_YEAR[currentYear]) CHART_DATA_BY_YEAR[currentYear] = Array(12).fill(0);
    updateYearUI();
});
document.getElementById('yearNext').addEventListener('click', () => {
    if (currentYear < new Date().getFullYear()) {
        currentYear++;
        if (!CHART_DATA_BY_YEAR[currentYear]) CHART_DATA_BY_YEAR[currentYear] = Array(12).fill(0);
        updateYearUI();
    }
});

// ── Tab switching ─────────────────────────────────────────────────────────────
document.querySelectorAll('.pts-tab-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.pts-tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.pts-tab-pane').forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        const paneId = 'tab' + this.dataset.tab.charAt(0).toUpperCase() + this.dataset.tab.slice(1);
        document.getElementById(paneId).classList.add('active');
        if (this.dataset.tab === 'chart' && pointsChart) {
            setTimeout(() => pointsChart.resize(), 50);
        }
    });
});

// ── Achievements doughnut ─────────────────────────────────────────────────────
const ctx2 = document.getElementById('achievementsChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: ['Unlocked', 'Locked'],
        datasets: [{
            data: [<?= $earnedCount ?>, <?= $totalBadges - $earnedCount ?>],
            backgroundColor: ['rgba(168,85,247,0.8)', 'rgba(255,255,255,0.06)'],
            borderColor:     ['#a855f7', 'rgba(255,255,255,0.08)'],
            borderWidth: 2, hoverOffset: 6,
        }]
    },
    options: {
        responsive: true, cutout: '72%',
        plugins: {
            legend: { position: 'bottom', labels: { color: '#a09bb5', font: { size: 11 }, padding: 14 } },
            tooltip: {
                backgroundColor: 'rgba(14,10,26,0.95)',
                borderColor: 'rgba(168,85,247,0.3)', borderWidth: 1,
                titleColor: '#f1f0f5', bodyColor: '#a09bb5',
            }
        }
    }
});

// ── Init chart ────────────────────────────────────────────────────────────────
updateYearUI();

// ── Logout modal ──────────────────────────────────────────────────────────────
const logoutModal = document.getElementById('logoutModal');
document.getElementById('logoutBtn').addEventListener('click', () => logoutModal.style.display = 'flex');
document.getElementById('logoutCancel').addEventListener('click', () => logoutModal.style.display = 'none');
document.getElementById('logoutConfirm').addEventListener('click', () => {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (!csrfMeta) return;
    fetch('logout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'csrf_token=' + encodeURIComponent(csrfMeta.content)
    }).finally(() => { window.location.href = '../log_in.php'; });
});
logoutModal.addEventListener('click', e => { if (e.target === logoutModal) logoutModal.style.display = 'none'; });
</script>
</body>
</html>