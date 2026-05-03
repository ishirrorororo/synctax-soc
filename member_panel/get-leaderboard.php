<?php
/**
 * get-leaderboard.php  — Member Panel API
 * Drop-in replacement: keeps mysqli + limit param + medal field,
 * adds period filtering, standing card data, tier, initials.
 *
 * Place in the SAME directory as leaderboard.php (member panel root).
 */
require_once __DIR__ . '/member_guard.php';   // ← members, not admins

header('Content-Type: application/json');

// ── DB connection ──────────────────────────────────────────────────────────
try {
    $dbHost = 'localhost';
    $dbUser = 'root';
    $dbPass = '';
    $dbName = 'member';

    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

// ── Params ─────────────────────────────────────────────────────────────────
$limit  = isset($_GET['limit'])  ? max(1, min(100, (int)$_GET['limit'])) : 50;
$period = isset($_GET['period']) ? $_GET['period'] : 'all_time';
if (!in_array($period, ['all_time', 'this_month', 'this_week'], true)) {
    $period = 'all_time';
}

// ── Helpers ────────────────────────────────────────────────────────────────
function get_tier(int $pts): string {
    if ($pts >= 5000) return 'Platinum';
    if ($pts >= 3000) return 'Gold';
    if ($pts >= 1500) return 'Silver';
    if ($pts >= 500)  return 'Bronze';
    return 'Rising';
}

function get_initials(string $name): string {
    $words = array_filter(explode(' ', $name));
    return strtoupper(implode('', array_map(fn($w) => $w[0], array_slice($words, 0, 2))));
}

function get_medal(int $rank): string {
    return match($rank) { 1 => 'gold', 2 => 'silver', 3 => 'bronze', default => 'default' };
}

// ── Build query based on period ────────────────────────────────────────────
try {
    if ($period === 'all_time') {
        $query = "
            SELECT
                m.id,
                m.full_name,
                m.status,
                COALESCE(mp.total_points, m.points, 0) AS total_points
            FROM members m
            LEFT JOIN member_points mp ON mp.member_id = m.id
            WHERE m.role NOT IN ('admin', 'Admin')
              AND m.deleted_at IS NULL
              AND m.status = 'active'
            ORDER BY total_points DESC, m.full_name ASC
            LIMIT ?
        ";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $limit);

    } elseif ($period === 'this_month') {
        $query = "
            SELECT
                m.id,
                m.full_name,
                m.status,
                COALESCE(SUM(ph.points), 0) AS total_points
            FROM members m
            LEFT JOIN points_history ph
                   ON ph.member_id = m.id
                  AND YEAR(ph.created_at)  = YEAR(CURDATE())
                  AND MONTH(ph.created_at) = MONTH(CURDATE())
            WHERE m.role NOT IN ('admin', 'Admin')
              AND m.deleted_at IS NULL
              AND m.status = 'active'
            GROUP BY m.id, m.full_name, m.status
            ORDER BY total_points DESC, m.full_name ASC
            LIMIT ?
        ";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $limit);

    } else { // this_week — Monday to today
        $query = "
            SELECT
                m.id,
                m.full_name,
                m.status,
                COALESCE(SUM(ph.points), 0) AS total_points
            FROM members m
            LEFT JOIN points_history ph
                   ON ph.member_id = m.id
                  AND ph.created_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
            WHERE m.role NOT IN ('admin', 'Admin')
              AND m.deleted_at IS NULL
              AND m.status = 'active'
            GROUP BY m.id, m.full_name, m.status
            ORDER BY total_points DESC, m.full_name ASC
            LIMIT ?
        ";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $limit);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result) throw new Exception('Query failed: ' . $conn->error);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

// ── Total active members (for percentile denominator) ─────────────────────
$totResult    = $conn->query("
    SELECT COUNT(*) FROM members
    WHERE deleted_at IS NULL
      AND role NOT IN ('admin','Admin')
      AND status = 'active'
");
$total_active = $totResult ? (int)$totResult->fetch_row()[0] : 0;

// ── Build ranked list ──────────────────────────────────────────────────────
$current_member_id = (int)($_SESSION['member_id'] ?? 0);

$members = [];
$rank    = 1;
$my_rank = null;
$my_pts  = 0;

while ($row = $result->fetch_assoc()) {
    $pts  = (int)$row['total_points'];
    $isMe = ((int)$row['id'] === $current_member_id);
    $tier = get_tier($pts);

    $entry = [
        'id'       => (int)$row['id'],
        'rank'     => $rank,
        'medal'    => get_medal($rank),   // kept for backward-compat
        'name'     => $row['full_name'],
        'initials' => get_initials($row['full_name']),
        'points'   => $pts,
        'status'   => $row['status'],
        'tier'     => $tier,
        'is_me'    => $isMe,
    ];
    $members[] = $entry;

    if ($isMe) {
        $my_rank = $rank;
        $my_pts  = $pts;
    }
    $rank++;
}

$stmt->close();
$conn->close();

// ── My standing extras ─────────────────────────────────────────────────────
$my_tier     = get_tier($my_pts);
$my_name     = $_SESSION['member_name'] ?? '';
$my_initials = get_initials($my_name);

$tiers = [
    ['name' => 'Bronze',   'threshold' => 500],
    ['name' => 'Silver',   'threshold' => 1500],
    ['name' => 'Gold',     'threshold' => 3000],
    ['name' => 'Platinum', 'threshold' => 5000],
];
$next_tier_name = '';
$next_tier_pts  = 0;
$pts_to_next    = 0;
foreach ($tiers as $t) {
    if ($my_pts < $t['threshold']) {
        $next_tier_name = $t['name'];
        $next_tier_pts  = $t['threshold'];
        $pts_to_next    = $t['threshold'] - $my_pts;
        break;
    }
}

$percentile = null;
if ($my_rank && $total_active > 0) {
    $percentile = max(1, (int)ceil(($my_rank / $total_active) * 100));
}

// ── Response ───────────────────────────────────────────────────────────────
echo json_encode([
    'success'        => true,
    'period'         => $period,
    'total'          => count($members),   // kept for backward-compat
    'total_members'  => $total_active,
    'members'        => $members,
    'my_rank'        => $my_rank,
    'my_pts'         => $my_pts,
    'my_tier'        => $my_tier,
    'my_name'        => $my_name,
    'my_initials'    => $my_initials,
    'next_tier_name' => $next_tier_name,
    'next_tier_pts'  => $next_tier_pts,
    'pts_to_next'    => $pts_to_next,
    'percentile'     => $percentile,
], JSON_PRETTY_PRINT);
exit;
?>