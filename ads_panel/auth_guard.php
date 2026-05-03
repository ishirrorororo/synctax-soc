<?php
require_once __DIR__ . '/../api/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID');
    session_start();
}

$is_logged_in = !empty($_SESSION['member_id']);
$is_admin     = isset($_SESSION['member_role']) && $_SESSION['member_role'] === 'Admin';

if (!$is_logged_in || !$is_admin) {
    $intended = urlencode($_SERVER['REQUEST_URI'] ?? '');
    header('Location: ../log_in.php?redirect=' . $intended);
    exit;
}

// ── Live DB status check ───────────────────────────────────────
// Verifies the admin's account is still active on every page load.
// This ensures that if an admin sets another admin's account to inactive
// mid-session, they are immediately kicked out on their next request.
try {
    $__pdo_status = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
    );
    $__st_status = $__pdo_status->prepare(
        "SELECT status, role FROM members WHERE id = ? AND deleted_at IS NULL LIMIT 1"
    );
    $__st_status->execute([(int)$_SESSION['member_id']]);
    $__row_status = $__st_status->fetch(PDO::FETCH_ASSOC);

    if (!$__row_status || $__row_status['status'] !== 'active' || $__row_status['role'] !== 'Admin') {
        // Account was deactivated or role changed — destroy session and redirect
        session_destroy();
        header('Location: ../log_in.php?reason=account_inactive');
        exit;
    }
    unset($__pdo_status, $__st_status, $__row_status);
} catch (Throwable $__e) {
    // DB unreachable — fail safe: allow through (don't lock out on transient errors)
    unset($__e);
}

if (isset($_SESSION['last_active'])) {
    if ((time() - $_SESSION['last_active']) > SESSION_TIMEOUT_SECONDS) {
        session_destroy();
        header('Location: ../log_in.php?reason=timeout');
        exit;
    }
}
$_SESSION['last_active'] = time();

// ADDED: Cache avatar_url in session so every page can read it without an extra DB query.
// Runs once per session. Cleared/refreshed by admin_profile_api.php on profile save.
if (!array_key_exists('member_avatar', $_SESSION) && !empty($_SESSION['member_id'])) {
    try {
        $__pdo_guard = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
        );
        $__st = $__pdo_guard->prepare('SELECT avatar_url FROM members WHERE id = ? LIMIT 1');
        $__st->execute([(int)$_SESSION['member_id']]);
        $__row = $__st->fetch(PDO::FETCH_ASSOC);
        $_SESSION['member_avatar'] = $__row['avatar_url'] ?? '';
        unset($__pdo_guard, $__st, $__row);
    } catch (Throwable $__e) {
        $_SESSION['member_avatar'] = ''; // fail gracefully — sidebars will show initials
        unset($__e);
    }
}