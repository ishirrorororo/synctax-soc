<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID');
    session_start();
}

// CSRF check
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

// Destroy session
$_SESSION = [];
session_destroy();

header('Location: ../log_in.php');
exit;