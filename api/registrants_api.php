<?php
// ============================================================
//  api/registrants_api.php
//  GET registrants for a given event_id.
//  Requires Admin login.
// ============================================================

require_once __DIR__ . '/helpers.php';

require_admin();

// ── Events DB — shared factory from api/db.php ────────────────
try {
    $pdo_ev = pdo_events();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Events database connection failed.']);
    exit;
}

$event_id = (int)($_GET['event_id'] ?? 0);
if (!$event_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Event ID is required.']);
    exit;
}

// ── Validate event exists ─────────────────────────────────────
$evStmt = $pdo_ev->prepare("SELECT title, capacity FROM events WHERE id = ?");
$evStmt->execute([$event_id]);
$event = $evStmt->fetch();

if (!$event) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Event not found.']);
    exit;
}

// ── Fetch registrants ─────────────────────────────────────────
try {
    $stmt = $pdo_ev->prepare("
        SELECT
            r.id,
            r.user_id,
            r.registered_at,
            r.attended,
            r.points_awarded,
            m.full_name AS name,
            m.email
        FROM registrations r
        JOIN members m ON m.id = r.user_id
        WHERE r.event_id = ?
        ORDER BY r.registered_at ASC
    ");
    $stmt->execute([$event_id]);
    $registrants = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'event'   => $event,
        'data'    => $registrants,
        'count'   => count($registrants),
    ]);

} catch (PDOException $e) {
    error_log('registrants_api error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load registrants.']);
}
