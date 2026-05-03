<?php
// api/points_api.php
// POST: assign points to one or many members (single + bulk)
// Requires admin session.

require_once __DIR__ . '/helpers.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

$member_ids  = $data['member_ids']  ?? [];
$points      = (int)($data['points']   ?? 0);
$category    = trim($data['category']  ?? 'Manual Adjustment');
$reason      = trim($data['reason']    ?? '');
$assigned_by = htmlspecialchars($_SESSION['member_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');

if (empty($member_ids) || !is_array($member_ids)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No members selected.']);
    exit;
}

if ($points === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Points cannot be zero.']);
    exit;
}

// Sanitize IDs to positive integers only
$member_ids = array_filter(array_map('intval', $member_ids), fn($id) => $id > 0);

if (empty($member_ids)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid member IDs.']);
    exit;
}

// Verify every member exists, is active, and is not an admin
$placeholders = implode(',', array_fill(0, count($member_ids), '?'));
$check = $pdo->prepare("
    SELECT id FROM members
    WHERE id IN ($placeholders)
      AND status = 'active'
      AND role NOT IN ('admin','Admin')
");
$check->execute(array_values($member_ids));
$validIds = array_column($check->fetchAll(), 'id');

if (empty($validIds)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'None of the selected members are valid.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $insertHistory = $pdo->prepare("
        INSERT INTO points_history (member_id, points, category, reason, assigned_by)
        VALUES (:member_id, :points, :category, :reason, :assigned_by)
    ");

    $upsertPoints = $pdo->prepare("
        INSERT INTO member_points (member_id, total_points)
        VALUES (:member_id, :points)
        ON DUPLICATE KEY UPDATE total_points = total_points + VALUES(total_points)
    ");

    foreach ($validIds as $mid) {
        $insertHistory->execute([
            ':member_id'   => $mid,
            ':points'      => $points,
            ':category'    => $category ?: 'Manual Adjustment',
            ':reason'      => $reason,
            ':assigned_by' => $assigned_by,
        ]);
        $upsertPoints->execute([
            ':member_id' => $mid,
            ':points'    => $points,
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success'  => true,
        'message'  => 'Points assigned to ' . count($validIds) . ' member(s).',
        'affected' => count($validIds),
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to assign points. Please try again.']);
}