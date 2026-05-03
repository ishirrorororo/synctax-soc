<?php
// ═══════════════════════════════════════════════════════════════
//  session_boot.php
//
//  Call this ONCE right after you set $_SESSION['member_id']
//  on a successful login.  It records the new session in the
//  user_sessions table so it appears in "Active Sessions".
//
//  Usage (in your login handler):
//    require_once __DIR__ . '/session_boot.php';
//    registerSession($pdo);
// ═══════════════════════════════════════════════════════════════

declare(strict_types=1);

/**
 * Insert (or refresh) the current PHP session into user_sessions.
 *
 * @param PDO $pdo   An already-connected PDO instance.
 */
function registerSession(PDO $pdo): void
{
    if (empty($_SESSION['member_id'])) {
        return; // nothing to register
    }

    $userId = (int)$_SESSION['member_id'];
    $token  = hash('sha256', session_id());
    $ua     = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $ip     = $_SERVER['REMOTE_ADDR']     ?? null;

    try {
        $pdo->prepare("
            INSERT INTO user_sessions
                (user_id, session_token, user_agent, ip_address, last_active, created_at)
            VALUES
                (?, ?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                user_agent  = VALUES(user_agent),
                ip_address  = VALUES(ip_address),
                last_active = NOW()
        ")->execute([$userId, $token, $ua, $ip]);
    } catch (PDOException $e) {
        // Log but don't break the login flow
        error_log('[session_boot] Failed to register session: ' . $e->getMessage());
    }
}

/**
 * Remove the current session from user_sessions on logout.
 *
 * Call this BEFORE session_destroy() in your logout handler.
 *
 * @param PDO $pdo
 */
function deregisterSession(PDO $pdo): void
{
    $token = hash('sha256', session_id());
    try {
        $pdo->prepare("DELETE FROM user_sessions WHERE session_token = ?")
            ->execute([$token]);
    } catch (PDOException $e) {
        error_log('[session_boot] Failed to deregister session: ' . $e->getMessage());
    }
}
