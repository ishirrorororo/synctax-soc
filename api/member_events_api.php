<?php
// api/member_events_api.php
// Merged from: member_panel/get_events.php, register_event.php, cancel_event.php
// Migrated from mysqli to PDO
// Actions (POST): register_event, cancel_event
// GET: returns all events with registration status for the logged-in member

require_once __DIR__ . '/helpers.php';

require_member();

$user_id = (int)$_SESSION['member_id'];

// Events DB — shared factory from api/db.php
try {
    $pdo_ev = pdo_events();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Events database connection failed.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ── GET: list events with the member's registration status ────
if ($method === 'GET') {
    // Auto-update event statuses based on today's date
    autoUpdateStatuses($pdo_ev);

    // GET query
    $stmt = $pdo_ev->prepare("
        SELECT
            e.*,
            COUNT(DISTINCT r.id) AS registered_count,
            MAX(CASE WHEN r.user_id = ? THEN 1 ELSE 0 END) AS is_registered,
            MAX(CASE WHEN r.user_id = ? THEN r.attended ELSE 0 END) AS member_attended,
            MAX(CASE WHEN r.user_id = ? THEN r.points_awarded ELSE 0 END) AS member_points_awarded
        FROM events e
        LEFT JOIN registrations r ON e.id = r.event_id
        GROUP BY e.id
        ORDER BY
            FIELD(e.status, 'ongoing', 'upcoming', 'completed', 'cancelled'),
            e.start_date ASC
    ");
    $stmt->execute([$user_id, $user_id, $user_id]);
    $events = $stmt->fetchAll();
    
    // Attach highlights
    $hStmt  = $pdo_ev->query("SELECT * FROM event_highlights ORDER BY event_id, sort_order");
    $highlights = [];
    foreach ($hStmt->fetchAll() as $row) {
        $highlights[$row['event_id']][] = $row['highlight'];
    }
    foreach ($events as &$event) {
        $event['highlights'] = $highlights[$event['id']] ?? [];
        $event['is_registered'] = (bool)$event['is_registered'];
    }

    echo json_encode(['success' => true, 'data' => $events]);
    exit;
}

// ── POST: register_event / cancel_event ───────────────────────
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// CSRF validation for all POST actions
require_csrf();

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    $body = $_POST;
}
$data = $body;
$action = $body['action'] ?? '';

$event_id = (int)($data['event_id'] ?? 0);
if (!$event_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid event.']);
    exit;
}

switch ($action) {

    // ── register_event ────────────────────────────────────────
    case 'register_event':
        // Fetch event first — check existence AND status before anything else
        $evStmt = $pdo_ev->prepare("SELECT id, status, capacity FROM events WHERE id = ?");
        $evStmt->execute([$event_id]);
        $event = $evStmt->fetch();

        if (!$event) {
            echo json_encode(['success' => false, 'message' => 'Event not found.']);
            break;
        }

        if (in_array($event['status'], ['ongoing', 'completed', 'cancelled'])) {
            echo json_encode(['success' => false, 'message' => 'Registration is no longer available for this event.']);
            break;
        }

        // Check if already registered
        $check = $pdo_ev->prepare("SELECT id FROM registrations WHERE user_id = ? AND event_id = ?");
        $check->execute([$user_id, $event_id]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Already registered.']);
            break;
        }

        // Check capacity
        $cntStmt = $pdo_ev->prepare("SELECT COUNT(*) FROM registrations WHERE event_id = ?");
        $cntStmt->execute([$event_id]);
        $count = (int)$cntStmt->fetchColumn();

        if ($count >= (int)$event['capacity']) {
            echo json_encode(['success' => false, 'message' => 'Event is full.']);
            break;
        }

        $insert = $pdo_ev->prepare("INSERT INTO registrations (user_id, event_id) VALUES (?, ?)");
        if ($insert->execute([$user_id, $event_id])) {
            echo json_encode(['success' => true, 'message' => 'Registered!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Registration failed.']);
        }
        break;

    // ── cancel_event ──────────────────────────────────────────
    case 'cancel_event':
        // Fetch event first — block cancellation on ongoing/completed/cancelled
        $evStmt = $pdo_ev->prepare("SELECT status FROM events WHERE id = ?");
        $evStmt->execute([$event_id]);
        $evRow = $evStmt->fetch();

        if (!$evRow) {
            echo json_encode(['success' => false, 'message' => 'Event not found.']);
            break;
        }

        if (in_array($evRow['status'], ['ongoing', 'completed', 'cancelled'])) {
            echo json_encode(['success' => false, 'message' => 'You cannot cancel a registration for an event that is already ongoing or completed.']);
            break;
        }

        $check = $pdo_ev->prepare("SELECT id FROM registrations WHERE user_id = ? AND event_id = ?");
        $check->execute([$user_id, $event_id]);
        if (!$check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'You are not registered for this event.']);
            break;
        }

        $delete = $pdo_ev->prepare("DELETE FROM registrations WHERE user_id = ? AND event_id = ?");
        if ($delete->execute([$user_id, $event_id])) {
            echo json_encode(['success' => true, 'message' => 'Registration cancelled.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cancellation failed.']);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}

// autoUpdateStatuses() lives in api/helpers.php — included above.