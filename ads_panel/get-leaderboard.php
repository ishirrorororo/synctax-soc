<?php
require_once __DIR__ . '/auth_guard.php';

header('Content-Type: application/json');

try {
    $dbHost = 'localhost';
    $dbUser = 'root';
    $dbPass = '';
    $dbName = 'member';

    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    // ── Optional: limit via query param e.g. get-leaderboard.php?limit=10 ──
    $limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 20;

    // ── Query: All members ranked by points, excluding admins ──
    $query = "
        SELECT
            m.id,
            m.full_name,
            m.email,
            m.status,
            COALESCE(SUM(mp.total_points), 0) AS total_points
        FROM members m
        LEFT JOIN member_points mp ON m.id = mp.member_id
        WHERE m.role NOT IN ('admin', 'Admin')
        AND m.deleted_at IS NULL
        AND m.status IN ('active', 'inactive')
        GROUP BY m.id
        ORDER BY total_points DESC
        LIMIT ?
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }

    $members = [];
    $rank = 1;

    while ($row = $result->fetch_assoc()) {
        // Assign medal based on rank
        if ($rank === 1)      $medal = 'gold';
        elseif ($rank === 2)  $medal = 'silver';
        elseif ($rank === 3)  $medal = 'bronze';
        else                  $medal = 'default';

        $members[] = [
            'id'     => (int)$row['id'],
            'rank'   => $rank,
            'medal'  => $medal,
            'name'   => $row['full_name'],
            'email'  => $row['email'],
            'points' => (int)$row['total_points'],
            'status' => $row['status'],
        ];
        $rank++;
    }

    $stmt->close();
    $conn->close();

    echo json_encode([
        'success'  => true,
        'total'    => count($members),
        'members'  => $members
    ], JSON_PRETTY_PRINT);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
    exit;
}
?>