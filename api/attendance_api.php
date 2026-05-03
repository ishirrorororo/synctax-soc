<?php
// api/attendance_api.php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

require_admin();

header('Content-Type: application/json');

try {
    $pdo_ev = pdo_events();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB connection failed.']);
    exit;
}

$input     = json_decode(file_get_contents('php://input'), true) ?? [];
$event_id  = (int)($input['event_id'] ?? 0);
$attendees = $input['attendees'] ?? [];

if (!$event_id || empty($attendees) || !is_array($attendees)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

// ── Save attendance (transactional) ──────────────────────────
try {
    $pdo_ev->beginTransaction();

    $stmt = $pdo_ev->prepare("
        UPDATE registrations SET attended = ? WHERE id = ? AND event_id = ?
    ");

    $attended_count = 0;
    foreach ($attendees as $a) {
        $reg_id   = (int)($a['reg_id']  ?? 0);
        $attended = (int)($a['attended'] ?? 0);
        if (!$reg_id) continue;
        $stmt->execute([$attended, $reg_id, $event_id]);
        if ($attended) $attended_count++;
    }

    $pdo_ev->commit();

} catch (PDOException $e) {
    $pdo_ev->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save attendance.']);
    exit;
}

// ── Sync members.events_attended (outside transaction, best-effort) ──
try {
    $affectedUsers = $pdo_ev->prepare("
        SELECT DISTINCT user_id FROM registrations WHERE event_id = ?
    ");
    $affectedUsers->execute([$event_id]);
    $userIds = $affectedUsers->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($userIds)) {
        $syncStmt = $pdo->prepare("
            UPDATE members
            SET events_attended = (
                SELECT COUNT(*) FROM registrations
                WHERE user_id = ? AND attended = 1
            )
            WHERE id = ?
        ");
        foreach ($userIds as $uid) {
            $syncStmt->execute([(int)$uid, (int)$uid]);
        }
    }
} catch (PDOException $e) {
    error_log('attendance sync error: ' . $e->getMessage());
}

echo json_encode([
    'success'        => true,
    'message'        => 'Attendance saved.',
    'attended_count' => $attended_count,
]);