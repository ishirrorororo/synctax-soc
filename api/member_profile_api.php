<?php
/**
 * member_profile_api.php
 * Place in:  /api/member_profile_api.php
 * (profile.php fetches: ../api/member_profile_api.php)
 *
 * GET  → profile data + real rank/points/level (matches leaderboard)
 * POST → save edited profile / avatar
 */

/* ── Session ─────────────────────────────────────────────── */
if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID');
    session_start();
}
if (empty($_SESSION['member_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

header('Content-Type: application/json');
header('Cache-Control: no-store');

/* ── DB — same credentials as get-leaderboard.php ───────── */
$conn = new mysqli('localhost', 'root', '', 'member');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $conn->connect_error]);
    exit;
}
$conn->set_charset('utf8mb4');

$memberId = (int) $_SESSION['member_id'];

/* ── Tier helpers — exact same thresholds as get-leaderboard.php ── */
function getTier(int $pts): string {
    if ($pts >= 5000) return 'Platinum';
    if ($pts >= 3000) return 'Gold';
    if ($pts >= 1500) return 'Silver';
    if ($pts >= 500)  return 'Bronze';
    return 'Rising';
}
function getNextTier(int $pts): array {
    foreach ([
        ['name'=>'Bronze',   'pts'=>500],
        ['name'=>'Silver',   'pts'=>1500],
        ['name'=>'Gold',     'pts'=>3000],
        ['name'=>'Platinum', 'pts'=>5000],
    ] as $t) {
        if ($pts < $t['pts']) return ['name'=>$t['name'], 'pts'=>$t['pts'], 'diff'=>$t['pts']-$pts];
    }
    return ['name'=>'Platinum','pts'=>5000,'diff'=>0];
}

/* ════════════════════════════════════════════════════════════
   GET — fetch profile + live stats
════════════════════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    /* 1. Member base info */
    $stmt = $conn->prepare("
        SELECT id, full_name, email, student_number, avatar_url,
               course, year_level, section, bio, events_attended
        FROM members
        WHERE id = ? AND deleted_at IS NULL
    ");
    $stmt->bind_param('i', $memberId);
    $stmt->execute();
    $member = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$member) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Member not found.']);
        exit;
    }

    /* 2. Total points — COALESCE(mp.total_points, m.points, 0)
          same as the leaderboard all_time query */
    $stmtPts = $conn->prepare("
        SELECT COALESCE(mp.total_points, m.points, 0) AS total_points
        FROM members m
        LEFT JOIN member_points mp ON mp.member_id = m.id
        WHERE m.id = ?
    ");
    $stmtPts->bind_param('i', $memberId);
    $stmtPts->execute();
    $totalPoints = (int) $stmtPts->get_result()->fetch_assoc()['total_points'];
    $stmtPts->close();

    /* 3. Rank — count active non-admin members with MORE points */
    $stmtRank = $conn->prepare("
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
    $stmtRank->bind_param('ii', $memberId, $totalPoints);
    $stmtRank->execute();
    $rank = (int) $stmtRank->get_result()->fetch_assoc()['my_rank'];
    $stmtRank->close();

    /* 4. Participation history — events the member actually attended */
    $stmtHist = $conn->prepare("
        SELECT
            e.id AS event_id,
            e.title,
            e.date_label,
            e.time_label,
            e.category,
            e.points_reward,
            r.points_awarded
        FROM registrations r
        JOIN events e ON e.id = r.event_id
        WHERE r.user_id = ? AND r.attended = 1
        ORDER BY e.start_date DESC
        LIMIT 20
    ");
    $stmtHist->bind_param('i', $memberId);
    $stmtHist->execute();
    $histRows = $stmtHist->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtHist->close();

    /* 5. Percentile */
    $totRes      = $conn->query("SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND role NOT IN ('admin','Admin') AND status='active'");
    $totalActive = (int) $totRes->fetch_row()[0];
    $percentile  = ($totalActive > 0) ? max(1, (int)ceil(($rank / $totalActive) * 100)) : null;

    $conn->close();

    $tier     = getTier($totalPoints);
    $nextTier = getNextTier($totalPoints);

    echo json_encode([
        'success' => true,
        'data'    => [
            'full_name'             => $member['full_name'],
            'email'                 => $member['email'],
            'student_number'        => $member['student_number'],
            'avatar_url'            => $member['avatar_url'],
            'course'                => $member['course'],
            'year_level'            => $member['year_level'],
            'section'               => $member['section'],
            'bio'                   => $member['bio'],
            'total_points'          => $totalPoints,
            'rank'                  => $rank,
            'level'                 => $tier,
            'events_attended'       => (int) $member['events_attended'],
            'next_tier_name'        => $nextTier['name'],
            'next_tier_pts'         => $nextTier['pts'],
            'pts_to_next'           => $nextTier['diff'],
            'percentile'            => $percentile,
            'participation_history' => array_map(fn($e) => [
            'event_id'      => (int)$e['event_id'],
            'title'          => $e['title']         ?? 'Event',
            'date_label'     => $e['date_label']    ?? '',
            'time_label'     => $e['time_label']    ?? '',
            'category'       => $e['category']      ?? '',
            'points_reward'  => (int)($e['points_reward']  ?? 0),
            'points_awarded' => (bool)($e['points_awarded'] ?? false),
        ], $histRows),
        ],
    ]);
    exit;
}

/* ════════════════════════════════════════════════════════════
   POST — save edited profile
════════════════════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = trim($_POST['action'] ?? '');
    if ($action !== 'update_profile') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        exit;
    }

    $fullName  = trim($_POST['full_name']  ?? '');
    $course    = trim($_POST['course']     ?? '');
    $yearLevel = trim($_POST['year_level'] ?? '');
    $section   = trim($_POST['section']    ?? '');
    $bio       = mb_substr(trim($_POST['bio'] ?? ''), 0, 160);

    if ($fullName === '') {
        echo json_encode(['success' => false, 'message' => 'Full name is required.']);
        exit;
    }

    /* Avatar */
    $newAvatarUrl = null;
    $removeAvatar = !empty($_POST['remove_avatar']);

    if (!$removeAvatar && isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $file     = $_FILES['avatar'];
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mimeType, ['image/jpeg','image/png','image/gif','image/webp'], true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid image type.']); exit;
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Image must be under 2 MB.']); exit;
        }
        $ext       = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename  = 'avatar_' . $memberId . '_' . time() . '.' . $ext;
        $uploadDir = __DIR__ . '/../uploads/avatars/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            $newAvatarUrl = 'uploads/avatars/' . $filename;
        }
    }

    /* Update row */
    if ($removeAvatar) {
        $stmt = $conn->prepare("UPDATE members SET full_name=?,course=?,year_level=?,section=?,bio=?,avatar_url=NULL WHERE id=?");
        $stmt->bind_param('sssssi', $fullName,$course,$yearLevel,$section,$bio,$memberId);
    } elseif ($newAvatarUrl !== null) {
        $stmt = $conn->prepare("UPDATE members SET full_name=?,course=?,year_level=?,section=?,bio=?,avatar_url=? WHERE id=?");
        $stmt->bind_param('ssssssi', $fullName,$course,$yearLevel,$section,$bio,$newAvatarUrl,$memberId);
    } else {
        $stmt = $conn->prepare("UPDATE members SET full_name=?,course=?,year_level=?,section=?,bio=? WHERE id=?");
        $stmt->bind_param('sssssi', $fullName,$course,$yearLevel,$section,$bio,$memberId);
    }
    $stmt->execute();
    $stmt->close();

    $_SESSION['member_name'] = $fullName;
    // Sync avatar to session so sidebar updates immediately on next page load
    if ($removeAvatar) {
        $_SESSION['member_avatar'] = '';
    } elseif ($newAvatarUrl !== null) {
        $_SESSION['member_avatar'] = $newAvatarUrl;
    }

    /* Re-fetch with live stats */
    $stmtM = $conn->prepare("
        SELECT m.full_name, m.email, m.student_number, m.avatar_url,
               m.course, m.year_level, m.section, m.bio, m.events_attended,
               COALESCE(mp.total_points, m.points, 0) AS total_points
        FROM members m
        LEFT JOIN member_points mp ON mp.member_id = m.id
        WHERE m.id = ?
    ");
    $stmtM->bind_param('i', $memberId);
    $stmtM->execute();
    $updated = $stmtM->get_result()->fetch_assoc();
    $stmtM->close();

    $tp2 = (int) $updated['total_points'];

    $stmtRk2 = $conn->prepare("
        SELECT COUNT(*) + 1 AS my_rank
        FROM (
            SELECT m.id, COALESCE(mp.total_points, m.points, 0) AS pts
            FROM members m
            LEFT JOIN member_points mp ON mp.member_id = m.id
            WHERE m.role NOT IN ('admin','Admin')
              AND m.deleted_at IS NULL AND m.status='active' AND m.id != ?
        ) r WHERE pts > ?
    ");
    $stmtRk2->bind_param('ii', $memberId, $tp2);
    $stmtRk2->execute();
    $rank2 = (int) $stmtRk2->get_result()->fetch_assoc()['my_rank'];
    $stmtRk2->close();
    $conn->close();

    $nt2 = getNextTier($tp2);
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated.',
        'data'    => [
            'full_name'       => $updated['full_name'],
            'email'           => $updated['email'],
            'student_number'  => $updated['student_number'],
            'avatar_url'      => $updated['avatar_url'],
            'course'          => $updated['course'],
            'year_level'      => $updated['year_level'],
            'section'         => $updated['section'],
            'bio'             => $updated['bio'],
            'total_points'    => $tp2,
            'rank'            => $rank2,
            'level'           => getTier($tp2),
            'events_attended' => (int) $updated['events_attended'],
            'next_tier_name'  => $nt2['name'],
            'next_tier_pts'   => $nt2['pts'],
            'pts_to_next'     => $nt2['diff'],
        ],
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed.']);