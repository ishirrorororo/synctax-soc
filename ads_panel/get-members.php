<?php
require_once __DIR__ . '/auth_guard.php';

header('Content-Type: application/json');

try {
    // ── Database connection ──
    $dbHost = 'localhost';
    $dbUser = 'root';
    $dbPass = '';
    $dbName = 'member';
    
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    // ── Query: Get all members with their current points (exclude admins) ──
    $query = "
        SELECT 
            m.id,
            m.full_name,
            m.email,
            m.status,
            COALESCE(mp.total_points, 0) as points
        FROM members m
        LEFT JOIN member_points mp ON m.id = mp.member_id
        WHERE m.deleted_at IS NULL
        AND m.role NOT IN ('admin', 'Admin')
        AND m.status = 'active'
        ORDER BY m.full_name ASC
    ";
    
    $result = $conn->query($query);

    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }

    $members = [];

    while ($row = $result->fetch_assoc()) {
        $members[] = [
            'id'     => (int)$row['id'],
            'name'   => $row['full_name'],
            'email'  => $row['email'],
            'status' => $row['status'],
            'points' => (int)$row['points']
        ];
    }

    $conn->close();

    echo json_encode([
        'success' => true,
        'members' => $members
    ]);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}
?>