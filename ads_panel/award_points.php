<?php
// ads_panel/award_points.php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../api/db.php';  // gives us $pdo (members DB) and pdo_events()

header('Content-Type: application/json');

$input    = json_decode(file_get_contents('php://input'), true) ?? [];
$event_id = (int)($input['event_id'] ?? 0);

if (!$event_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Event ID required.']);
    exit;
}

try {
    $pdo_ev = pdo_events();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Events DB connection failed.']);
    exit;
}

try {
    // Fetch event
    $evStmt = $pdo_ev->prepare("SELECT points_reward FROM events WHERE id = ?");
    $evStmt->execute([$event_id]);
    $event = $evStmt->fetch();

    if (!$event) {
        echo json_encode(['success' => false, 'message' => 'Event not found.']);
        exit;
    }

    $points = (int)$event['points_reward'];

    if ($points <= 0) {
        echo json_encode(['success' => false, 'message' => 'This event has no points reward set.']);
        exit;
    }

    // Get eligible attendees
    $regStmt = $pdo_ev->prepare("
        SELECT DISTINCT user_id FROM registrations
        WHERE event_id = ? AND attended = 1 AND points_awarded = 0
    ");
    $regStmt->execute([$event_id]);
    $userIds = array_column($regStmt->fetchAll(), 'user_id');

    if (empty($userIds)) {
        echo json_encode(['success' => false, 'message' => 'No eligible members. Points may have already been awarded or attendance not saved.']);
        exit;
    }

    $awarded = 0;
    $errors  = [];

    foreach ($userIds as $uid) {
        $uid = (int)$uid;

        try {
            // Update members.points
            $pdo->prepare("
                UPDATE members SET points = points + ? WHERE id = ?
            ")->execute([$points, $uid]);

            // Update member_points (MySQL 5.7 + 8.0 safe)
            $pdo->prepare("
                INSERT INTO member_points (member_id, total_points)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE total_points = total_points + ?
            ")->execute([$uid, $points, $points]);

            // Log to points_history
            $pdo->prepare("
                INSERT INTO points_history (member_id, points, category, reason, assigned_by, created_at)
                VALUES (?, ?, 'Event Attendance', ?, 'System', NOW())
            ")->execute([$uid, $points, 'Attended event #' . $event_id]);

            // Mark as awarded
            $pdo_ev->prepare("
                UPDATE registrations SET points_awarded = 1
                WHERE user_id = ? AND event_id = ?
            ")->execute([$uid, $event_id]);

            $awarded++;

        } catch (PDOException $inner) {
            $errors[] = "uid=$uid: " . $inner->getMessage();
            error_log('award_points error: ' . $inner->getMessage());
        }
    }

    if (!empty($errors)) {
        error_log('award_points partial errors: ' . implode(' | ', $errors));
    }

    echo json_encode([
        'success' => $awarded > 0,
        'message' => $awarded > 0
            ? "$awarded member(s) awarded $points pts each."
            : 'No points were awarded. Check server error log.',
    ]);

} catch (PDOException $e) {
    error_log('award_points fatal: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to award points: ' . $e->getMessage()]);
}