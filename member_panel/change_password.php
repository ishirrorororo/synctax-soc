<?php
require_once __DIR__ . '/../api/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID');
    session_start();
}

if (empty($_SESSION['member_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required']);
    exit;
}

$user_id = (int) $_SESSION['member_id'];
$mysqli  = db();

try {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$current || !$new || !$confirm) throw new Exception('All fields are required.');
    if ($new !== $confirm)               throw new Exception('Passwords do not match.');
    if (strlen($new) < 6)                throw new Exception('Password must be at least 6 characters.');

    $stmt = $mysqli->prepare('SELECT password FROM members WHERE id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row || !password_verify($current, $row['password'])) {
        throw new Exception('Current password is incorrect.');
    }

    $hash   = password_hash($new, PASSWORD_DEFAULT);
    $update = $mysqli->prepare('UPDATE members SET password = ? WHERE id = ?');
    $update->bind_param('si', $hash, $user_id);

    if (!$update->execute()) throw new Exception('Could not update password. Please try again.');

    echo json_encode(['success' => true, 'message' => 'Password updated successfully.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}