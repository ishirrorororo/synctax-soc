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

    // ── Total members (exclude admins and soft-deleted) ──
    $totalResult = $conn->query("
        SELECT COUNT(*) as total
        FROM members
        WHERE role NOT IN ('admin', 'Admin')
        AND deleted_at IS NULL
    ");
    $totalMembers = (int)$totalResult->fetch_assoc()['total'];

    // ── Active members ──
    $activeResult = $conn->query("
        SELECT COUNT(*) as total
        FROM members
        WHERE role NOT IN ('admin', 'Admin')
        AND deleted_at IS NULL
        AND status = 'active'
    ");
    $activeMembers = (int)$activeResult->fetch_assoc()['total'];

    // ── New members this month ──
    $newResult = $conn->query("
        SELECT COUNT(*) as total
        FROM members
        WHERE role NOT IN ('admin', 'Admin')
        AND deleted_at IS NULL
        AND MONTH(created_at) = MONTH(CURDATE())
        AND YEAR(created_at) = YEAR(CURDATE())
    ");
    $newThisMonth = (int)$newResult->fetch_assoc()['total'];

    // ── Top 5 members by points ──
    $query = "
        SELECT 
            m.id,
            m.full_name,
            COALESCE(SUM(mp.total_points), 0) as total_points,
            m.status
        FROM members m
        LEFT JOIN member_points mp ON m.id = mp.member_id
        WHERE m.role NOT IN ('admin', 'Admin')
        AND m.deleted_at IS NULL
        GROUP BY m.id
        ORDER BY total_points DESC
        LIMIT 5
    ";
    
    $result = $conn->query($query);

    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }

    $members = [];
    $rank = 1;

    while ($row = $result->fetch_assoc()) {
        $members[] = [
            'id'     => (int)$row['id'],
            'rank'   => $rank,
            'name'   => $row['full_name'],
            'points' => (int)$row['total_points'],
            'status' => $row['status']
        ];
        $rank++;
    }

    $conn->close();

    echo json_encode([
        'success'        => true,
        'total_members'  => $totalMembers,
        'active_members' => $activeMembers,
        'new_this_month' => $newThisMonth,
        'members'        => $members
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