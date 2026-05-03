<?php
require_once __DIR__ . '/../api/db.php';
header('Content-Type: application/json');

$input    = json_decode(file_get_contents('php://input'), true) ?? [];
$event_id = (int)($input['event_id'] ?? 0);

if (!$event_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid event.']);
    exit;
}

// Get points reward for this event
$stmt = $pdo->prepare("SELECT points_reward FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    echo json_encode(['success' => false, 'message' => 'Event not found.']);
    exit;
}

$points = $event['points_reward'];

// Get attendees who haven't been awarded points yet
$stmt = $pdo->prepare("
    SELECT user_id FROM registrations
    WHERE event_id = ? AND attended = 1 AND points_awarded = 0
");
$stmt->execute([$event_id]);
$attendees = $stmt->fetchAll(PDO::FETCH_ASSOC);

$awarded_count = 0;

foreach ($attendees as $row) {
    $uid = $row['user_id'];

    // Add points to member_points table
    $pdo->prepare("
        INSERT INTO member_points (member_id, total_points)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE total_points = total_points + VALUES(total_points)
    ")->execute([$uid, $points]);

    // Also log the transaction
    $pdo->prepare("
        INSERT INTO point_transactions (member_id, points, reason, created_at)
        VALUES (?, ?, ?, NOW())
    ")->execute([$uid, $points, 'Event attendance: event #' . $event_id]);

    // Mark as awarded in registrations
    $pdo->prepare("
        UPDATE registrations SET points_awarded = 1
        WHERE user_id = ? AND event_id = ?
    ")->execute([$uid, $event_id]);

    $awarded_count++;
}

echo json_encode([
    'success'       => true,
    'message'       => "Points awarded to $awarded_count member(s).",
    'points_given'  => $points,
    'awarded_count' => $awarded_count
]);