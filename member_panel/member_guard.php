<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID');
    session_start();
}

$is_logged_in = !empty($_SESSION['member_id']);
$is_active    = isset($_SESSION['member_role']);

if (!$is_logged_in || !$is_active) {
    $intended = urlencode($_SERVER['REQUEST_URI'] ?? '');
    header('Location: ../log_in.php?redirect=' . $intended);
    exit;
}

define('MEMBER_SESSION_TIMEOUT', 2 * 60 * 60);

if (isset($_SESSION['last_active'])) {
    if ((time() - $_SESSION['last_active']) > MEMBER_SESSION_TIMEOUT) {
        session_destroy();
        header('Location: ../log_in.php?reason=timeout');
        exit;
    }
}
$_SESSION['last_active'] = time();

// ── Re-validate account status against the database ──────────────────────────
// Throttled to once every 60 seconds per session to avoid hammering the DB on
// pages that make many sub-requests. Set to 0 to check on every single request.
define('MEMBER_STATUS_CHECK_INTERVAL', 60); // seconds

$now       = time();
$lastCheck = $_SESSION['_status_checked_at'] ?? 0;

if (($now - $lastCheck) >= MEMBER_STATUS_CHECK_INTERVAL) {
    try {
        require_once __DIR__ . '/../api/config.php';

        $__pdo_member = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
        );

        $__st = $__pdo_member->prepare(
            'SELECT status, inactive_reason, inactive_until
             FROM members
             WHERE id = ? AND deleted_at IS NULL
             LIMIT 1'
        );
        $__st->execute([(int)$_SESSION['member_id']]);
        $__row = $__st->fetch(PDO::FETCH_ASSOC);

        if (!$__row) {
            // Account was hard-deleted
            session_destroy();
            header('Location: ../log_in.php?reason=account_removed');
            exit;
        }

        if ($__row['status'] === 'inactive') {
            // Admin deactivated the account while the member was logged in.
            // Pass the reason/until through a flash session so log_in.php
            // can show the same informative popup that appears on a failed login.
            $inactiveReason = $__row['inactive_reason'] ?? null;
            $inactiveUntil  = $__row['inactive_until']  ?? null;
            session_destroy();

            // Rebuild a minimal session just to carry the flash data
            session_name('PHPSESSID');
            session_start();
            $_SESSION['_forced_inactive_reason'] = $inactiveReason;
            $_SESSION['_forced_inactive_until']  = $inactiveUntil;

            header('Location: ../log_in.php?reason=account_inactive');
            exit;
        }

        if ($__row['status'] === 'pending') {
            session_destroy();
            header('Location: ../log_in.php?reason=account_pending');
            exit;
        }

        // Still active — record the time of this check
        $_SESSION['_status_checked_at'] = $now;

        unset($__pdo_member, $__st, $__row);

    } catch (Throwable $__e) {
        // DB unreachable — fail open so a transient error doesn't lock everyone out.
        // Do NOT update _status_checked_at so we retry on the next request.
        error_log('[member_guard] DB status check failed: ' . $__e->getMessage());
        unset($__e);
    }
}

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}