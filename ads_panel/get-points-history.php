<?php
// get-points-history.php
// Returns the 50 most recent point transactions with member names

header('Content-Type: application/json');
require_once __DIR__ . '/../api/db.php';

try {
    $limit = min((int)($_GET['limit'] ?? 50), 100);

    $sql = "
        SELECT
            ph.id,
            ph.member_id,
            m.full_name  AS name,
            ph.points,
            ph.category,
            ph.reason,
            ph.assigned_by,
            ph.created_at
        FROM points_history ph
        JOIN members m ON m.id = ph.member_id
        ORDER BY ph.created_at DESC
        LIMIT :limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $history = $stmt->fetchAll();

    echo json_encode(['success' => true, 'history' => $history]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}