<?php
// api/member_account_api.php
// Migrated from member_panel/account_center_api.php (mysqli → PDO)
// Actions: send_email_code, verify_email_code,
//          send_password_code, verify_password_code_only, set_new_password,
//          get_sessions, revoke_session, revoke_all_sessions

require_once __DIR__ . '/helpers.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_member();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

$user_id = (int)$_SESSION['member_id'];
$action  = trim($data['action'] ?? $action ?? '');

ensureMemberSessionsTable($pdo);
ensureVerificationCodesTable($pdo);
trackMemberSession($pdo, $user_id);

switch ($action) {
    case 'send_email_code':           handleSendEmailCode($pdo, $user_id);          break;
    case 'verify_email_code':         handleVerifyEmailCode($pdo, $user_id);        break;
    case 'send_password_code':        handleSendPasswordCode($pdo, $user_id);       break;
    case 'verify_password_code_only': handleVerifyPasswordCodeOnly($pdo, $user_id); break;
    case 'set_new_password':          handleSetNewPassword($pdo, $user_id);         break;
    case 'get_sessions':              handleGetSessions($pdo, $user_id);            break;
    case 'revoke_session':            handleRevokeSession($pdo, $user_id);          break;
    case 'revoke_all_sessions':       handleRevokeAllSessions($pdo, $user_id);      break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}

// ═══════════════════════════════════════════════════════════════
//  EMAIL CHANGE — step 1: send OTP to NEW email
// ═══════════════════════════════════════════════════════════════

function handleSendEmailCode(PDO $pdo, int $user_id): void
{
    $new_email = strtolower(trim($_POST['new_email'] ?? $GLOBALS['data']['new_email'] ?? ''));
    if (!$new_email || !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'A valid email address is required.']);
        return;
    }

    $chk = $pdo->prepare('SELECT id FROM members WHERE email = ? AND id != ?');
    $chk->execute([$new_email, $user_id]);
    if ($chk->fetch()) {
        echo json_encode(['success' => false, 'message' => 'That email is already used by another account.']);
        return;
    }

    $uStmt = $pdo->prepare('SELECT full_name FROM members WHERE id = ?');
    $uStmt->execute([$user_id]);
    $name = $uStmt->fetchColumn() ?: 'Member';

    [$code, $hash, $expires] = generateMemberOtp();
    deleteOldCodes($pdo, $user_id, 'email_change');

    $ins = $pdo->prepare(
        "INSERT INTO verification_codes (user_id, type, code, target_value, expires_at, created_at)
         VALUES (?, 'email_change', ?, ?, FROM_UNIXTIME(?), NOW())"
    );
    $ins->execute([$user_id, $hash, $new_email, $expires]);

    sendMemberOtpEmail($new_email, $name, $code, 'email');

    echo json_encode(['success' => true, 'message' => 'Code sent.', 'expires_at' => $expires, 'data' => []]);
}

// ── step 2: verify OTP → apply email change ───────────────────

function handleVerifyEmailCode(PDO $pdo, int $user_id): void
{
    $code          = trim($_POST['code']          ?? $GLOBALS['data']['code']          ?? '');
    $pending_email = trim($_POST['pending_email'] ?? $GLOBALS['data']['pending_email'] ?? '');

    if (!$code || !$pending_email) {
        echo json_encode(['success' => false, 'message' => 'Code and new email are required.']);
        return;
    }

    $record = fetchValidCode($pdo, $user_id, 'email_change', $pending_email);
    if (!$record) {
        echo json_encode(['success' => false, 'message' => 'Code is invalid or expired. Please request a new one.']);
        return;
    }

    if (!password_verify($code, $record['code'])) {
        handleBadAttempt($pdo, $record);
        return;
    }

    $pdo->prepare('UPDATE members SET email = ? WHERE id = ?')->execute([$pending_email, $user_id]);
    $_SESSION['email'] = $pending_email;
    deleteCodeById($pdo, $record['id']);
    echo json_encode(['success' => true, 'message' => 'Email updated successfully.']);
}

// ═══════════════════════════════════════════════════════════════
//  PASSWORD CHANGE — step 1: send OTP to current email
// ═══════════════════════════════════════════════════════════════

function handleSendPasswordCode(PDO $pdo, int $user_id): void
{
    $uStmt = $pdo->prepare('SELECT email, full_name FROM members WHERE id = ?');
    $uStmt->execute([$user_id]);
    $user = $uStmt->fetch();
    if (!$user) { echo json_encode(['success' => false, 'message' => 'User not found.']); return; }

    [$code, $hash, $expires] = generateMemberOtp();
    deleteOldCodes($pdo, $user_id, 'password_change');

    $ins = $pdo->prepare(
        "INSERT INTO verification_codes (user_id, type, code, target_value, expires_at, created_at)
         VALUES (?, 'password_change', ?, NULL, FROM_UNIXTIME(?), NOW())"
    );
    $ins->execute([$user_id, $hash, $expires]);

    sendMemberOtpEmail($user['email'], $user['full_name'] ?? 'Member', $code, 'password');

    echo json_encode(['success' => true, 'message' => 'Code sent.', 'expires_at' => $expires, 'data' => []]);
}

// ── step 2: verify OTP only, mark as verified ────────────────

function handleVerifyPasswordCodeOnly(PDO $pdo, int $user_id): void
{
    $code = trim($_POST['code'] ?? $GLOBALS['data']['code'] ?? '');
    if (!$code) { echo json_encode(['success' => false, 'message' => 'Verification code is required.']); return; }

    $record = fetchValidCode($pdo, $user_id, 'password_change');
    if (!$record) {
        echo json_encode(['success' => false, 'message' => 'Code is invalid or expired. Please request a new one.']);
        return;
    }

    if (!password_verify($code, $record['code'])) {
        handleBadAttempt($pdo, $record);
        return;
    }

    $verified = 'VERIFIED';
    $pdo->prepare("UPDATE verification_codes SET target_value = ? WHERE id = ?")
        ->execute([$verified, $record['id']]);

    echo json_encode(['success' => true, 'message' => 'Code verified. You may now set your new password.']);
}

// ── step 3: set new password ──────────────────────────────────

function handleSetNewPassword(PDO $pdo, int $user_id): void
{
    $newPw  = $_POST['new_password']     ?? $GLOBALS['data']['new_password']     ?? '';
    $confPw = $_POST['confirm_password'] ?? $GLOBALS['data']['confirm_password'] ?? '';

    if (strlen($newPw) < 8) { echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']); return; }
    if ($newPw !== $confPw)  { echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);                 return; }

    $stmt = $pdo->prepare(
        "SELECT id FROM verification_codes
          WHERE user_id = ? AND type = 'password_change'
            AND target_value = 'VERIFIED' AND expires_at > NOW()
          LIMIT 1"
    );
    $stmt->execute([$user_id]);
    $record = $stmt->fetch();

    if (!$record) {
        echo json_encode(['success' => false, 'message' => 'Session expired or code was not verified. Please start over.']);
        return;
    }

    $pdo->prepare('UPDATE members SET password = ? WHERE id = ?')
        ->execute([password_hash($newPw, PASSWORD_DEFAULT), $user_id]);

    deleteCodeById($pdo, $record['id']);
    echo json_encode(['success' => true, 'message' => 'Password updated successfully.']);
}

// ═══════════════════════════════════════════════════════════════
//  SESSIONS
// ═══════════════════════════════════════════════════════════════

function handleGetSessions(PDO $pdo, int $user_id): void
{
    $currentSid = session_id();

    $pdo->exec("DELETE FROM member_sessions WHERE last_active < DATE_SUB(NOW(), INTERVAL 30 DAY)");

    $stmt = $pdo->prepare(
        "SELECT id, session_id, ip_address, user_agent, last_active, created_at
           FROM member_sessions
          WHERE member_id = ?
          ORDER BY last_active DESC"
    );
    $stmt->execute([$user_id]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['is_current'] = ($row['session_id'] === $currentSid);
        unset($row['session_id']);
    }

    echo json_encode(['success' => true, 'message' => '', 'data' => $rows]);
}

function handleRevokeSession(PDO $pdo, int $user_id): void
{
    $id = (int)($_POST['session_id'] ?? $GLOBALS['data']['session_id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'Session ID required.']); return; }

    $del = $pdo->prepare('DELETE FROM member_sessions WHERE id = ? AND member_id = ?');
    $del->execute([$id, $user_id]);

    if ($del->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Session not found or already revoked.']);
        return;
    }
    echo json_encode(['success' => true, 'message' => 'Session revoked.']);
}

function handleRevokeAllSessions(PDO $pdo, int $user_id): void
{
    $currentSid = session_id();
    $del = $pdo->prepare('DELETE FROM member_sessions WHERE member_id = ? AND session_id != ?');
    $del->execute([$user_id, $currentSid]);
    echo json_encode(['success' => true, 'message' => 'All other sessions revoked.']);
}

// ═══════════════════════════════════════════════════════════════
//  SESSION TRACKING
// ═══════════════════════════════════════════════════════════════

function trackMemberSession(PDO $pdo, int $user_id): void
{
    $sid = session_id();
    $ip  = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    $ua  = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 512);
    $now = date('Y-m-d H:i:s');

    try {
        $pdo->prepare("
            INSERT INTO member_sessions
                (member_id, session_id, ip_address, user_agent, last_active, created_at)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                last_active = ?,
                ip_address  = ?,
                user_agent  = ?
        ")->execute([$user_id, $sid, $ip, $ua, $now, $now, $now, $ip, $ua]);
    } catch (PDOException $e) { /* non-fatal */ }
}

// ═══════════════════════════════════════════════════════════════
//  OTP / CODE HELPERS
// ═══════════════════════════════════════════════════════════════

function generateMemberOtp(): array
{
    $code    = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash    = password_hash($code, PASSWORD_DEFAULT);
    $expires = time() + 300; // 5 minutes
    return [$code, $hash, $expires];
}

function fetchValidCode(PDO $pdo, int $user_id, string $type, ?string $target = null): ?array
{
    if ($target !== null) {
        $s = $pdo->prepare(
            "SELECT * FROM verification_codes
              WHERE user_id = ? AND type = ? AND target_value = ? AND expires_at > NOW() LIMIT 1"
        );
        $s->execute([$user_id, $type, $target]);
    } else {
        $s = $pdo->prepare(
            "SELECT * FROM verification_codes
              WHERE user_id = ? AND type = ? AND expires_at > NOW() LIMIT 1"
        );
        $s->execute([$user_id, $type]);
    }
    return $s->fetch() ?: null;
}

function handleBadAttempt(PDO $pdo, array $record): void
{
    $attempts = $record['attempts'] + 1;
    if ($attempts >= 3) {
        $pdo->prepare('DELETE FROM verification_codes WHERE id = ?')->execute([$record['id']]);
        echo json_encode(['success' => false, 'message' => 'Too many incorrect attempts. Please request a new code.']);
        return;
    }
    $pdo->prepare('UPDATE verification_codes SET attempts = ? WHERE id = ?')
        ->execute([$attempts, $record['id']]);
    echo json_encode(['success' => false, 'message' => 'Incorrect code. ' . (3 - $attempts) . ' attempt(s) remaining.']);
}

function deleteOldCodes(PDO $pdo, int $user_id, string $type): void
{
    $pdo->prepare('DELETE FROM verification_codes WHERE user_id = ? AND type = ?')
        ->execute([$user_id, $type]);
}

function deleteCodeById(PDO $pdo, int $id): void
{
    $pdo->prepare('DELETE FROM verification_codes WHERE id = ?')->execute([$id]);
}

// ═══════════════════════════════════════════════════════════════
//  MAILER
// ═══════════════════════════════════════════════════════════════

function sendMemberOtpEmail(string $to, string $name, string $code, string $type): void
{
    $isEmail = ($type === 'email');
    $subject = $isEmail
        ? 'Verify Your New Email — Synctax Society'
        : 'Password Change Verification — Synctax Society';
    $action  = $isEmail
        ? 'confirm your new email address'
        : 'authorize a password change on your account';

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#0e0a1a;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#0e0a1a;padding:40px 20px;">
  <tr><td align="center">
    <table width="100%" cellpadding="0" cellspacing="0"
           style="max-width:480px;background:#1a1232;border:1px solid rgba(168,85,247,.3);border-radius:16px;overflow:hidden;">
      <tr>
        <td style="background:linear-gradient(135deg,#7c3aed,#a855f7);padding:28px 32px;text-align:center;">
          <p style="margin:0;font-size:22px;font-weight:800;color:#fff;">Synctax Society</p>
          <p style="margin:6px 0 0;font-size:12px;color:rgba(255,255,255,.75);text-transform:uppercase;letter-spacing:.08em;">Member Portal</p>
        </td>
      </tr>
      <tr>
        <td style="padding:32px;">
          <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#f1f0f5;">Hello, {$name} 👋</p>
          <p style="margin:0 0 24px;font-size:14px;color:#a09bb5;line-height:1.6;">
            We received a request to {$action}.<br>Use the code below to complete the process.
          </p>
          <div style="background:#0e0a1a;border:2px solid rgba(168,85,247,.5);border-radius:12px;padding:24px;text-align:center;margin-bottom:24px;">
            <p style="margin:0 0 6px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:#a855f7;">Verification Code</p>
            <p style="margin:0;font-size:40px;font-weight:800;letter-spacing:10px;color:#fff;font-family:'Courier New',monospace;">{$code}</p>
            <p style="margin:10px 0 0;font-size:12px;color:#6b7280;">Expires in <strong style="color:#f59e0b;">5 minutes</strong></p>
          </div>
          <p style="margin:0;font-size:12px;color:#6b7280;line-height:1.5;">
            If you did not make this request, you can safely ignore this email.
          </p>
        </td>
      </tr>
      <tr>
        <td style="padding:16px 32px;border-top:1px solid rgba(255,255,255,.06);text-align:center;">
          <p style="margin:0;font-size:11px;color:#4b5563;">© Synctax Society &nbsp;·&nbsp; Do not reply to this email</p>
        </td>
      </tr>
    </table>
  </td></tr>
</table>
</body></html>
HTML;

    $plain = "Hello {$name},\n\nYour verification code: {$code}\n\nExpires in 5 minutes.\n\nIf you didn't request this, ignore this email.\n\n— Synctax Society";

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPDebug  = 0;
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to, $name);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $plain;
        $mail->send();
    } catch (\Exception $e) {
        error_log('[member_account_api] mail error: ' . $mail->ErrorInfo);
        echo json_encode(['success' => false, 'message' => 'Failed to send email. Please try again later.']);
        exit;
    }
}

// ═══════════════════════════════════════════════════════════════
//  AUTO-CREATE TABLES (first-run safety)
// ═══════════════════════════════════════════════════════════════

function ensureMemberSessionsTable(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS member_sessions (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            member_id   INT          NOT NULL,
            session_id  VARCHAR(128) NOT NULL,
            ip_address  VARCHAR(64)  DEFAULT NULL,
            user_agent  TEXT         DEFAULT NULL,
            last_active DATETIME     NOT NULL,
            created_at  DATETIME     NOT NULL,
            UNIQUE KEY uq_session  (session_id),
            INDEX idx_member       (member_id),
            INDEX idx_last_active  (last_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function ensureVerificationCodesTable(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS verification_codes (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            user_id     INT NOT NULL,
            type        ENUM('email_change','password_change') NOT NULL,
            code        VARCHAR(255) NOT NULL,
            target_value VARCHAR(255) DEFAULT NULL,
            expires_at  DATETIME NOT NULL,
            attempts    INT DEFAULT 0,
            created_at  DATETIME NOT NULL,
            INDEX idx_user_id (user_id),
            INDEX idx_type    (type),
            INDEX idx_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}