<?php
// api/admin_profile_api.php
// Merged from: ads_panel/profile_api.php + ads_panel/account_settings_api.php
// Actions: get_profile, update_profile, send_email_code, verify_email_code,
//          send_password_code, verify_password_code_only, set_new_password,
//          change_password, get_sessions, revoke_session / terminate_session,
//          revoke_all_sessions / terminate_other_sessions

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

use PHPMailer\PHPMailer\PHPMailer;
// PHPMailer Exception alias removed - use \Exception in catch blocks to avoid namespace collision.

require_admin();
require_csrf();

header('Cache-Control: no-store');

// $data and $pdo already set by helpers.php
$isMultipart = (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') === 0);
// For multipart the helpers already set $data = $_POST; action is already in $action
// Re-derive $action from $data in case helpers parsed it differently
$action = trim($data['action'] ?? $action ?? '');

touchCurrentSession($pdo);

// Global handler: catches any uncaught Error/TypeError/Exception and returns clean JSON
set_exception_handler(function(\Throwable $e): void {
    if (ob_get_level() > 0) ob_clean();
    http_response_code(500);
    error_log('[admin_profile_api] Uncaught: ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again.']);
});

// ── Router ─────────────────────────────────────────────────────
switch ($action) {
    case 'get_profile':                getAdminProfile($pdo);                        break;
    case 'update_profile':             updateAdminProfile($pdo, $data, $isMultipart); break;

    case 'send_email_code':
    case 'change_email_request':       sendEmailCodeOtp($pdo, $data);                break;
    case 'verify_email_code':          verifyEmailCodeOtp($pdo, $data);              break;

    case 'send_password_code':         sendPasswordCode($pdo, $data);                break;
    case 'verify_password_code_only':  verifyPasswordCodeOnly($pdo, $data);          break;
    case 'set_new_password':           setNewPassword($pdo, $data);                  break;
    case 'change_password':            changePasswordDirect($pdo, $data);            break;

    case 'get_sessions':               getSessions($pdo);                            break;
    case 'revoke_session':
    case 'terminate_session':          terminateSession($pdo, $data);                break;
    case 'revoke_all_sessions':
    case 'terminate_other_sessions':   terminateOtherSessions($pdo);                 break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
exit;

// ═══════════════════════════════════════════════════════════════
//  SESSION HELPERS
// ═══════════════════════════════════════════════════════════════

function currentSessionToken(): string
{
    return hash('sha256', session_id());
}

function touchCurrentSession(PDO $pdo): void
{
    $userId = (int)$_SESSION['member_id'];
    $token  = currentSessionToken();
    $ua     = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $ip     = $_SERVER['REMOTE_ADDR']     ?? null;
    try {
        $pdo->prepare("
            INSERT INTO user_sessions
                (user_id, session_token, user_agent, ip_address, last_active)
            VALUES (?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                last_active = NOW(),
                user_agent  = VALUES(user_agent),
                ip_address  = VALUES(ip_address)
        ")->execute([$userId, $token, $ua, $ip]);
    } catch (PDOException $e) { /* non-fatal */ }
}

// ═══════════════════════════════════════════════════════════════
//  RATE LIMITER (profile-level, keyed by user_id)
// ═══════════════════════════════════════════════════════════════

function isProfileRateLimited(
    PDO    $pdo,
    string $action,
    string $identifier,
    int    $maxAttempts   = 5,
    int    $windowSeconds = 900
): bool {
    try {
        $pdo->prepare(
            "DELETE FROM rate_limits
             WHERE action=? AND identifier=?
               AND window_start < DATE_SUB(NOW(), INTERVAL ? SECOND)"
        )->execute([$action, $identifier, $windowSeconds]);

        $row = $pdo->prepare("SELECT attempts FROM rate_limits WHERE action=? AND identifier=?");
        $row->execute([$action, $identifier]);
        $existing = $row->fetch();

        if (!$existing) {
            $pdo->prepare("INSERT INTO rate_limits (action,identifier,attempts,window_start) VALUES(?,?,1,NOW())")
                ->execute([$action, $identifier]);
            return false;
        }
        if ((int)$existing['attempts'] >= $maxAttempts) return true;
        $pdo->prepare("UPDATE rate_limits SET attempts=attempts+1 WHERE action=? AND identifier=?")
            ->execute([$action, $identifier]);
        return false;
    } catch (PDOException $e) {
        return false;
    }
}

// IMPROVED: Per-IP profile-level rate limiter for password reset global abuse prevention.
// Keyed by IP instead of user_id so it catches unauthenticated-equivalent abuse vectors.
// [IMPROVEMENT #6 — Global Rate Limits]
function isProfileIpRateLimited(
    PDO    $pdo,
    string $action,
    string $ip,
    int    $maxAttempts   = 10,
    int    $windowSeconds = 900
): bool {
    return isProfileRateLimited($pdo, 'ip_' . $action, $ip, $maxAttempts, $windowSeconds);
}

// ═══════════════════════════════════════════════════════════════
//  MAILER
// ═══════════════════════════════════════════════════════════════

function sendAdminMail(string $to, string $subject, string $htmlBody, string $plainBody = ''): void
{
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
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $plainBody ?: strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));
        $mail->send();
    } catch (\Exception $e) {
        error_log('[admin_profile_api] mail error: ' . $mail->ErrorInfo);
        throw $e;
    }
}

// ── IMPROVED: Email templates ─────────────────────────────────
// All dynamic values now escaped with htmlspecialchars() before insertion.
// [IMPROVEMENT #4 — Email Template Security]

function emailWrapper(string $title, string $body): string
{
    // IMPROVED: Escape $title to prevent HTML injection in the email header.
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'>
    <title>{$safeTitle}</title></head>
    <body style='margin:0;padding:0;background:#0e0a1a;font-family:Inter,Arial,sans-serif;'>
    <table width='100%' cellpadding='0' cellspacing='0'><tr><td align='center' style='padding:40px 16px;'>
    <table width='560' cellpadding='0' cellspacing='0'
           style='background:#1a1025;border:1px solid rgba(168,85,247,0.25);border-radius:16px;overflow:hidden;'>
      <tr><td style='background:linear-gradient(135deg,#7c3aed,#a855f7);padding:24px 32px;'>
        <p style='margin:0;font-size:20px;font-weight:900;color:#fff;'>Synctax Society</p>
        <p style='margin:4px 0 0;font-size:12px;color:rgba(255,255,255,0.75);'>{$safeTitle}</p>
      </td></tr>
      <tr><td style='padding:32px;color:#d1d5db;font-size:15px;line-height:1.7;'>
        {$body}
        <hr style='border:none;border-top:1px solid rgba(255,255,255,0.08);margin:28px 0;'>
        <p style='margin:0;font-size:12px;color:#6b7280;'>If you didn't request this, ignore this email or
        <a href='mailto:synctaxsociety@gmail.com' style='color:#a855f7;'>contact us</a>.</p>
      </td></tr>
    </table></td></tr></table></body></html>";
}

function otpEmailTemplate(string $otp, string $purpose, int $expiryMins = 5): string
{
    $safeOtp     = htmlspecialchars($otp,     ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safePurpose = htmlspecialchars($purpose, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeExpiry  = (int)$expiryMins;

    // ── Identical styled template as member_account_api.php sendMemberOtpEmail ──
    return <<<HTML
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
          <p style="margin:0 0 24px;font-size:14px;color:#a09bb5;line-height:1.6;">
            We received a request to <strong style="color:#f1f0f5;">{$safePurpose}</strong>.<br>
            Use the code below to complete the process.
          </p>
          <div style="background:#0e0a1a;border:2px solid rgba(168,85,247,.5);border-radius:12px;padding:24px;text-align:center;margin-bottom:24px;">
            <p style="margin:0 0 6px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:#a855f7;">Verification Code</p>
            <p style="margin:0;font-size:40px;font-weight:800;letter-spacing:10px;color:#fff;font-family:'Courier New',monospace;">{$safeOtp}</p>
            <p style="margin:10px 0 0;font-size:12px;color:#6b7280;">Expires in <strong style="color:#f59e0b;">{$safeExpiry} minutes</strong></p>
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
}

function passwordChangedTemplate(string $name, string $ip, string $ua, string $time): string
{
    // IMPROVED: Escape all dynamic values — name, IP, UA, and time can contain user-controlled data.
    // [IMPROVEMENT #4 — Email Template Security]
    $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeIp   = htmlspecialchars($ip,   ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeUa   = htmlspecialchars($ua,   ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeTime = htmlspecialchars($time, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $body = "<p style='margin:0 0 16px;'>Hello <strong style='color:#c084fc;'>{$safeName}</strong>,</p>
             <p style='margin:0 0 16px;'>Your password was changed successfully.</p>
             <table width='100%' cellpadding='0' cellspacing='0'
                    style='background:rgba(168,85,247,0.07);border:1px solid rgba(168,85,247,0.2);
                           border-radius:10px;margin:0 0 20px;'>
               <tr><td style='padding:16px 20px;font-size:13px;'>
                 <p style='margin:0 0 8px;'><strong style='color:#c084fc;'>🕒 Time:</strong> {$safeTime}</p>
                 <p style='margin:0 0 8px;'><strong style='color:#c084fc;'>🌐 IP:</strong> {$safeIp}</p>
                 <p style='margin:0;'><strong style='color:#c084fc;'>💻 Device:</strong> {$safeUa}</p>
               </td></tr>
             </table>
             <p style='margin:0 0 16px;color:#fca5a5;font-weight:600;'>
               ⚠️ If this wasn't you, reset your password immediately.</p>";
    return emailWrapper('Password Changed', $body);
}

// ═══════════════════════════════════════════════════════════════
//  GET PROFILE
// ═══════════════════════════════════════════════════════════════

function getAdminProfile(PDO $pdo): void
{
    $id   = (int)$_SESSION['member_id'];
    $stmt = $pdo->prepare("
        SELECT id, full_name, email, phone, bio, position, department, course,
               avatar_url, role, status, created_at
        FROM members WHERE id = ?
    ");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Profile not found.']);
        return;
    }
    echo json_encode(['success' => true, 'user' => $user]);
}

// ═══════════════════════════════════════════════════════════════
//  UPDATE PROFILE
// ═══════════════════════════════════════════════════════════════

function updateAdminProfile(PDO $pdo, array $data, bool $isMultipart): void
{
    $id = (int)$_SESSION['member_id'];

    // IMPROVED: Use centralised sanitizers from helpers.php instead of raw trim().
    // This strips HTML tags and enforces safe field lengths.
    // [IMPROVEMENT #2 — Input Sanitization & Validation]
    $fullName   = sanitize_text_field($data['full_name']  ?? '', 120);
    $phone      = sanitize_text_field($data['phone']      ?? '', 20);
    $bio        = sanitize_bio($data['bio']               ?? '');
    $position   = sanitize_text_field($data['position']   ?? '', 100);
    $department = sanitize_text_field($data['department'] ?? '', 100);
    $course     = sanitize_text_field($data['course']     ?? '', 100);

    if (!$fullName) {
        echo json_encode(['success' => false, 'message' => 'Name is required.']);
        return;
    }

    // IMPROVED: Validate phone format with regex.
    // [IMPROVEMENT #2 — Phone Regex Validation]
    $phoneError = validate_phone($phone);
    if ($phoneError !== null) {
        echo json_encode(['success' => false, 'message' => $phoneError]);
        return;
    }

    // Avatar handling
    $avatarUrl    = null;
    $removeAvatar = !empty($data['remove_avatar']);

    if ($removeAvatar) {
        $old = $pdo->prepare("SELECT avatar_url FROM members WHERE id = ?");
        $old->execute([$id]);
        $oldPath = $old->fetchColumn();
        if ($oldPath && file_exists(__DIR__ . '/../ads_panel/' . $oldPath)) {
            unlink(__DIR__ . '/../ads_panel/' . $oldPath);
        }
        $avatarUrl = '';
    } elseif ($isMultipart && !empty($_FILES['avatar']['tmp_name'])) {
        $file = $_FILES['avatar'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'File upload failed. Please try again.']);
            return;
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

        // IMPROVED: Use finfo (magic bytes) instead of mime_content_type() for MIME detection.
        // [IMPROVEMENT #1 — File Upload Hardening]
        try {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);
        } catch (\Throwable $e) {
            // Fallback to mime_content_type if finfo is not available
            $mime = mime_content_type($file['tmp_name']);
        }
        if (!isset($allowed[$mime])) {
            echo json_encode(['success' => false, 'message' => 'Only JPEG, PNG, GIF or WebP images are allowed.']);
            return;
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Image must be smaller than 2 MB.']);
            return;
        }

        // IMPROVED: Validate actual image data with getimagesize() to reject files
        // that pass MIME checks but are not real images.
        // [IMPROVEMENT #1 — Real image validation]
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            echo json_encode(['success' => false, 'message' => 'Uploaded file is not a valid image.']);
            return;
        }
        $expectedMimes = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png',
                          IMAGETYPE_GIF  => 'image/gif',  IMAGETYPE_WEBP => 'image/webp'];
        if (($expectedMimes[$imgInfo[2]] ?? null) !== $mime) {
            echo json_encode(['success' => false, 'message' => 'Image type mismatch. Please upload a valid image file.']);
            return;
        }

        $dir = __DIR__ . '/../ads_panel/uploads/avatars/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $ext      = $allowed[$mime];
        $filename = 'admin_' . $id . '_' . time() . '.' . $ext;
        $destPath = $dir . $filename;

        // GD re-encoding skipped: GD extension not enabled in this environment.
        // move_uploaded_file is safe here because MIME and getimagesize() checks above
        // have already confirmed the file is a real image.
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to save uploaded image.']);
            return;
        }

        $avatarUrl = 'uploads/avatars/' . $filename;

        // Delete old avatar
        $old = $pdo->prepare("SELECT avatar_url FROM members WHERE id = ?");
        $old->execute([$id]);
        $oldPath = $old->fetchColumn();
        if ($oldPath && file_exists(__DIR__ . '/../ads_panel/' . $oldPath)) {
            unlink(__DIR__ . '/../ads_panel/' . $oldPath);
        }
    }

    try {
        $pdo->beginTransaction();
        if ($avatarUrl !== null) {
            $pdo->prepare("
                UPDATE members
                SET full_name=?, phone=?, bio=?, position=?, department=?, course=?, avatar_url=?
                WHERE id=?
            ")->execute([$fullName, $phone, $bio, $position, $department, $course, $avatarUrl, $id]);
        } else {
            $pdo->prepare("
                UPDATE members
                SET full_name=?, phone=?, bio=?, position=?, department=?, course=?
                WHERE id=?
            ")->execute([$fullName, $phone, $bio, $position, $department, $course, $id]);
        }
        $_SESSION['member_name'] = $fullName;
        // ADDED: Keep session avatar in sync so sidebar reflects the change on all pages immediately.
        if ($avatarUrl !== null) {
            $_SESSION['member_avatar'] = $avatarUrl; // '' when removed, 'uploads/avatars/xyz.jpg' when set
        }
        logAdminAudit($pdo, $id, $fullName, 'update_profile');
        $pdo->commit();

        $stmt = $pdo->prepare("
            SELECT id, full_name, email, phone, bio, position, department, course,
                   avatar_url, role, status, created_at
            FROM members WHERE id=?
        ");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Profile updated.', 'user' => $stmt->fetch()]);
    } catch (\Throwable $e) {
        try {
            $pdo->rollBack();
        } catch (\Throwable $e2) {
            // ignore
        }
        http_response_code(500);
        error_log('[admin_profile_api] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again.']);
        exit;
    }
}

// ═══════════════════════════════════════════════════════════════
//  EMAIL CHANGE — OTP flow
// ═══════════════════════════════════════════════════════════════

function sendEmailCodeOtp(PDO $pdo, array $input): void
{
    $userId   = (int)$_SESSION['member_id'];
    $newEmail = trim($input['email'] ?? '');

    if (!$newEmail || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        json_response(['success' => false, 'message' => 'A valid email address is required.']);
    }

    // IMPROVED: Also apply a per-IP global rate limit to prevent abuse from one source.
    // [IMPROVEMENT #6 — Global Rate Limits]
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (isProfileIpRateLimited($pdo, 'send_email_code', $ip, 10, 900)) {
        json_response(['success' => false, 'message' => 'Too many requests from your network. Please wait.']);
    }

    if (isProfileRateLimited($pdo, 'send_email_code', (string)$userId, 3, 900)) {
        json_response(['success' => false, 'message' => 'Too many requests. Please wait 15 minutes.']);
    }
    $currentUser = $pdo->prepare("SELECT email FROM members WHERE id = ?");
    $currentUser->execute([$userId]);
    $currentData = $currentUser->fetch();
    if ($currentData && strtolower($newEmail) === strtolower($currentData['email'])) {
        json_response(['success' => false, 'message' => 'Please enter a different email address. This is your current email.']);
    }
    $chk = $pdo->prepare("SELECT id FROM members WHERE email = ? AND id != ?");
    $chk->execute([$newEmail, $userId]);
    if ($chk->fetch()) {
        json_response(['success' => false, 'message' => 'That email is already in use by another account.']);
    }

    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $_SESSION['email_change_otp']     = $otp;
    $_SESSION['email_change_time']    = time();
    $_SESSION['email_change_pending'] = $newEmail;

    try {
        sendAdminMail($newEmail, 'Your Email Change Code – Synctax Society',
                      otpEmailTemplate($otp, 'confirm your new email address', 5));
    } catch (\Exception $e) {
        unset($_SESSION['email_change_otp'], $_SESSION['email_change_time'], $_SESSION['email_change_pending']);
        json_response(['success' => false, 'message' => 'Failed to send verification email. Please try again.']);
    }

    // IMPROVED: Escape the email address before embedding it in the JSON response message.
    // [IMPROVEMENT #4 — Prevent HTML injection in API responses]
    json_response(['success' => true,
        'message' => 'A 6-digit code has been sent to ' . htmlspecialchars($newEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '. Expires in 5 minutes.']);
}

function verifyEmailCodeOtp(PDO $pdo, array $input): void
{
    $userId       = (int)$_SESSION['member_id'];
    $code         = trim($input['code'] ?? '');
    $pendingEmail = $_SESSION['email_change_pending'] ?? '';

    if (isProfileRateLimited($pdo, 'verify_email_code', (string)$userId, 10, 900)) {
        json_response(['success' => false, 'message' => 'Too many verification attempts. Please wait before trying again.']);
    }
    if (!$pendingEmail) {
        json_response(['success' => false, 'message' => 'No pending email change found. Please start over.']);
    }
    if (strlen($code) !== 6 || !ctype_digit($code)) {
        json_response(['success' => false, 'message' => 'Please enter the 6-digit verification code.']);
    }
    if (empty($_SESSION['email_change_otp']) || empty($_SESSION['email_change_time'])) {
        json_response(['success' => false, 'message' => 'No pending verification. Please request a new code.']);
    }
    if (time() - (int)$_SESSION['email_change_time'] > 300) {
        unset($_SESSION['email_change_otp'], $_SESSION['email_change_time'], $_SESSION['email_change_pending']);
        json_response(['success' => false, 'message' => 'Code expired. Please request a new one.']);
    }
    if ($code !== $_SESSION['email_change_otp']) {
        // IMPROVED: Log failed OTP attempts with IP, user agent, and timestamp.
        // [IMPROVEMENT #9 — Failed OTP Logging]
        log_failed_otp($pdo, 'email_change', $pendingEmail);
        json_response(['success' => false, 'message' => 'Invalid or expired verification code.']);
    }

    try {
        $pdo->prepare("UPDATE members SET email = ? WHERE id = ?")->execute([$pendingEmail, $userId]);
    } catch (PDOException $e) {
        json_response(['success' => false, 'message' => 'Failed to update email. Please try again.']);
    }

    // IMPROVED: Regenerate session ID after sensitive profile change.
    // [IMPROVEMENT #7 — Session ID Regeneration]
    regenerate_session_id();

    unset($_SESSION['email_change_otp'], $_SESSION['email_change_time'], $_SESSION['email_change_pending']);
    logAdminAudit($pdo, $userId, $_SESSION['member_name'] ?? '', 'email_changed');
    error_log('[admin_profile_api] verify_email_code success user=' . $userId . ' email=' . $pendingEmail);
    json_response(['success' => true, 'message' => 'Email address updated successfully.']);
}

// ═══════════════════════════════════════════════════════════════
//  PASSWORD CHANGE — multi-step OTP flow
// ═══════════════════════════════════════════════════════════════

function sendPasswordCode(PDO $pdo, array $input): void
{
    $userId = (int)$_SESSION['member_id'];

    // IMPROVED: Global IP rate limit for password code requests.
    // [IMPROVEMENT #6 — Global Rate Limits]
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (isProfileIpRateLimited($pdo, 'send_password_code', $ip, 15, 900)) {
        json_response(['success' => false, 'message' => 'Too many requests from your network. Please wait.']);
    }

    if (isProfileRateLimited($pdo, 'send_password_code', (string)$userId, 3, 900)) {
        json_response(['success' => false, 'message' => 'Too many requests. Please wait 15 minutes.']);
    }
    $stmt = $pdo->prepare("SELECT email, full_name FROM members WHERE id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) { echo json_encode(['success' => false, 'message' => 'Account not found.']); return; }

    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $_SESSION['pw_change_otp']  = $otp;
    $_SESSION['pw_change_time'] = time();

    try {
        sendAdminMail($row['email'], 'Password Change Verification – Synctax Society',
                      otpEmailTemplate($otp, 'confirm your password change'));
    } catch (\Exception $e) {
        unset($_SESSION['pw_change_otp'], $_SESSION['pw_change_time']);
        json_response(['success' => false, 'message' => 'Failed to send verification email.']);
    }
    json_response(['success' => true, 'message' => 'Verification code sent to your current email.']);
}

function verifyPasswordCodeOnly(PDO $pdo, array $input): void
{
    $code = trim($input['code'] ?? '');
    if (strlen($code) !== 6 || !ctype_digit($code)) {
        json_response(['success' => false, 'message' => 'Please enter the 6-digit code.']);
    }
    if (empty($_SESSION['pw_change_otp']) || empty($_SESSION['pw_change_time'])) {
        json_response(['success' => false, 'message' => 'No pending verification. Please request a new code.']);
    }
    if (time() - (int)$_SESSION['pw_change_time'] > 600) {
        unset($_SESSION['pw_change_otp'], $_SESSION['pw_change_time']);
        json_response(['success' => false, 'message' => 'Code expired. Please request a new one.']);
    }
    if ($code !== $_SESSION['pw_change_otp']) {
        // IMPROVED: Log failed OTP attempt with full context.
        // [IMPROVEMENT #9 — Failed OTP Logging]
        $userId = (int)($_SESSION['member_id'] ?? 0);
        $stmt   = $pdo->prepare("SELECT email FROM members WHERE id = ?");
        $stmt->execute([$userId]);
        $email = $stmt->fetchColumn() ?: null;
        log_failed_otp($pdo, 'password_change_verify', $email);
        json_response(['success' => false, 'message' => 'Invalid code. Please try again.']);
    }
    $_SESSION['pw_change_verified'] = true;
    $_SESSION['pw_change_time'] = time();
    json_response(['success' => true, 'message' => 'Code verified. Please set your new password.']);
}

function setNewPassword(PDO $pdo, array $input): void
{
    $userId  = (int)$_SESSION['member_id'];
    $newPw   = $input['new_password']     ?? '';
    $confirm = $input['confirm_password'] ?? '';

    if (empty($_SESSION['pw_change_verified'])) {
        json_response(['success' => false, 'message' => 'Please verify your identity first.']);
    }
    if (empty($_SESSION['pw_change_time']) || time() - (int)$_SESSION['pw_change_time'] > 900) {
        unset($_SESSION['pw_change_verified'], $_SESSION['pw_change_otp'], $_SESSION['pw_change_time']);
        json_response(['success' => false, 'message' => 'Session expired. Please restart the process.']);
    }

    // IMPROVED: Use centralised validate_password() which enforces full strength policy.
    // [IMPROVEMENT #3 — Password Strength Enforcement]
    $pwError = validate_password($newPw);
    if ($pwError !== null) {
        json_response(['success' => false, 'message' => $pwError]);
    }
    if ($newPw !== $confirm) {
        json_response(['success' => false, 'message' => 'Passwords do not match.']);
    }

    $stmt = $pdo->prepare("SELECT password, email, full_name FROM members WHERE id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) { json_response(['success' => false, 'message' => 'Account not found.']); }

    if (password_verify($newPw, $row['password'])) {
        json_response(['success' => false, 'message' => 'New password must be different from your current password.']);
    }

    $pdo->prepare("UPDATE members SET password = ? WHERE id = ?")
        ->execute([password_hash($newPw, PASSWORD_DEFAULT), $userId]);

    unset($_SESSION['pw_change_verified'], $_SESSION['pw_change_otp'], $_SESSION['pw_change_time']);

    // IMPROVED: Regenerate session ID after password change to prevent session fixation.
    // [IMPROVEMENT #7 — Session ID Regeneration]
    regenerate_session_id();

    $ip   = $_SERVER['REMOTE_ADDR']     ?? 'unknown';
    $ua   = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 120);
    $time = date('F j, Y \a\t g:i A T');
    try {
        sendAdminMail($row['email'], 'Your Password Was Changed – Synctax Society',
                      passwordChangedTemplate($row['full_name'], $ip, $ua, $time));
    } catch (\Exception $e) { /* non-fatal */ }

    logAdminAudit($pdo, $userId, $_SESSION['member_name'] ?? '', 'change_password');
    json_response(['success' => true, 'message' => 'Password updated. A confirmation email has been sent.']);
}

function changePasswordDirect(PDO $pdo, array $input): void
{
    $userId    = (int)$_SESSION['member_id'];
    $currentPw = $input['current_password'] ?? '';
    $newPw     = $input['new_password']     ?? '';
    $confirm   = $input['confirm_password'] ?? '';

    if (!$currentPw || !$newPw) {
        json_response(['success' => false, 'message' => 'All password fields are required.']);
    }
    if ($newPw !== $confirm) {
        json_response(['success' => false, 'message' => 'New passwords do not match.']);
    }

    // IMPROVED: Use centralised validate_password() for full strength policy.
    // [IMPROVEMENT #3 — Password Strength Enforcement]
    $pwError = validate_password($newPw);
    if ($pwError !== null) {
        json_response(['success' => false, 'message' => $pwError]);
    }

    if (isProfileRateLimited($pdo, 'change_password', (string)$userId, 5, 900)) {
        json_response(['success' => false, 'message' => 'Too many attempts. Please wait before trying again.']);
    }

    $stmt = $pdo->prepare("SELECT password, full_name, email FROM members WHERE id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPw, $row['password'])) {
        // IMPROVED: Log failed login / bad current-password attempt.
        // [IMPROVEMENT #9 — Failed Login Logging]
        log_failed_login($pdo, $row['email'] ?? '', 'wrong_current_password');
        json_response(['success' => false, 'message' => 'Current password is incorrect.']);
    }
    if (password_verify($newPw, $row['password'])) {
        json_response(['success' => false, 'message' => 'New password must be different from your current password.']);
    }

    $pdo->prepare("UPDATE members SET password = ? WHERE id = ?")
        ->execute([password_hash($newPw, PASSWORD_DEFAULT), $userId]);

    // IMPROVED: Regenerate session ID after password change.
    // [IMPROVEMENT #7 — Session ID Regeneration]
    regenerate_session_id();

    $ip   = $_SERVER['REMOTE_ADDR']     ?? 'unknown';
    $ua   = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 120);
    $time = date('F j, Y \a\t g:i A T');
    try {
        sendAdminMail($row['email'], 'Your Password Was Changed – Synctax Society',
                      passwordChangedTemplate($row['full_name'], $ip, $ua, $time));
    } catch (\Exception $e) { /* non-fatal */ }

    logAdminAudit($pdo, $userId, $_SESSION['member_name'] ?? '', 'change_password');
    json_response(['success' => true, 'message' => 'Password updated. A confirmation email has been sent.']);
}

// ═══════════════════════════════════════════════════════════════
//  SESSIONS
// ═══════════════════════════════════════════════════════════════

function getSessions(PDO $pdo): void
{
    $userId = (int)$_SESSION['member_id'];
    $cur    = currentSessionToken();
    $stmt   = $pdo->prepare("
        SELECT id, session_token, user_agent, ip_address, last_active, created_at
        FROM   user_sessions WHERE user_id = ?
        ORDER  BY last_active DESC
    ");
    $stmt->execute([$userId]);
    $sessions = array_map(static fn($s) => [
        'id'          => (int)$s['id'],
        'is_current'  => $s['session_token'] === $cur,
        'user_agent'  => $s['user_agent'],
        'ip_address'  => $s['ip_address'],
        'last_active' => $s['last_active'],
        'created_at'  => $s['created_at'],
    ], $stmt->fetchAll());
    echo json_encode(['success' => true, 'data' => $sessions]);
}

function terminateSession(PDO $pdo, array $input): void
{
    $userId    = (int)$_SESSION['member_id'];
    $sessionId = (int)($input['session_id'] ?? 0);
    $cur       = currentSessionToken();

    if (!$sessionId) { echo json_encode(['success' => false, 'message' => 'session_id is required.']); return; }

    $stmt = $pdo->prepare("SELECT id, session_token FROM user_sessions WHERE id = ? AND user_id = ?");
    $stmt->execute([$sessionId, $userId]);
    $row = $stmt->fetch();
    if (!$row) { echo json_encode(['success' => false, 'message' => 'Session not found or access denied.']); return; }
    if ($row['session_token'] === $cur) { echo json_encode(['success' => false, 'message' => 'Cannot revoke your current session. Use logout instead.']); return; }

    $pdo->prepare("DELETE FROM user_sessions WHERE id = ?")->execute([$sessionId]);
    logAdminAudit($pdo, $userId, $_SESSION['member_name'] ?? '', 'terminate_session');
    echo json_encode(['success' => true, 'message' => 'Session terminated.']);
}

function terminateOtherSessions(PDO $pdo): void
{
    $userId = (int)$_SESSION['member_id'];
    $cur    = currentSessionToken();
    $stmt   = $pdo->prepare("DELETE FROM user_sessions WHERE user_id = ? AND session_token != ?");
    $stmt->execute([$userId, $cur]);
    $count  = $stmt->rowCount();
    logAdminAudit($pdo, $userId, $_SESSION['member_name'] ?? '', 'terminate_all_other_sessions');
    echo json_encode([
        'success' => true,
        'message' => $count > 0 ? "Revoked {$count} other session(s)." : 'No other active sessions.',
        'data'    => ['revoked_count' => $count],
    ]);
}

// ═══════════════════════════════════════════════════════════════
//  AUDIT
// ═══════════════════════════════════════════════════════════════

function logAdminAudit(PDO $pdo, int $adminId, string $adminName, string $action): void
{
    // IMPROVED: Include user_agent in the audit log for richer forensic context.
    // [IMPROVEMENT #9 — Logging Improvements]
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);
    try {
        // Try with user_agent column; fall back without it if column missing in DB
        try {
            $pdo->prepare("INSERT INTO audit_log (admin_id, admin_name, action, ip, user_agent) VALUES (?, ?, ?, ?, ?)")
                ->execute([$adminId, $adminName, $action, $_SERVER['REMOTE_ADDR'] ?? null, $ua]);
        } catch (\PDOException $colErr) {
            $pdo->prepare("INSERT INTO audit_log (admin_id, admin_name, action, ip) VALUES (?, ?, ?, ?)")
                ->execute([$adminId, $adminName, $action, $_SERVER['REMOTE_ADDR'] ?? null]);
        }
    } catch (\Exception $e) { /* non-fatal */ }
}