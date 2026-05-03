<?php
// ============================================================
//  api/log_in_api.php
//  Actions: forgot_password_verify, forgot_password_verify_otp,
//           forgot_password_resend, forgot_password_reset
// ============================================================

require_once __DIR__ . '/helpers.php';

// ── IP ban ─────────────────────────────────────────────────────
if (is_ip_banned($pdo, $clientIp)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'code' => 'banned', 'message' => 'Too many suspicious requests. Please try again later.']);
    exit;
}

// ── CSRF ───────────────────────────────────────────────────────
$csrf_actions = ['forgot_password_verify', 'forgot_password_verify_otp', 'forgot_password_resend', 'forgot_password_reset'];
if (in_array($action, $csrf_actions)) {
    require_csrf();
}

// ============================================================
switch ($action) {

    // ── forgot_password_verify (Step 1) ──────────────────────
    case 'forgot_password_verify':
        verify_captcha($data);
        check_ip_rate_limit($pdo, 'forgot_password_verify', $ip_rate_limits['forgot_password_verify']);
        check_rate_limit($pdo, 'forgot_password_verify', $rate_limits['forgot_password_verify'], $data['email'] ?? '');

        $fpName   = trim($data['full_name']      ?? '');
        $fpEmail  = strtolower(trim($data['email'] ?? ''));
        $fpStuNum = trim($data['student_number'] ?? '');

        if (!$fpName || !$fpEmail || !$fpStuNum) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }
        if (!filter_var($fpEmail, FILTER_VALIDATE_EMAIL) || strlen($fpEmail) > 254) {
            echo json_encode(['success' => false, 'message' => 'The details you entered do not match our records. Please check and try again.']);
            exit;
        }
        if (!preg_match('/^\d{4}-\d-\d{6}$/', $fpStuNum)) {
            echo json_encode(['success' => false, 'message' => 'The details you entered do not match our records. Please check and try again.']);
            exit;
        }

        $fpStmt = $pdo->prepare("SELECT id, full_name, email, student_number FROM members WHERE email=? AND deleted_at IS NULL AND status='active' LIMIT 1");
        $fpStmt->execute([$fpEmail]);
        $fpMember = $fpStmt->fetch();

        $nameMatch   = $fpMember && (strtolower(trim($fpMember['full_name']))      === strtolower($fpName));
        $stuNumMatch = $fpMember && (strtolower(trim($fpMember['student_number'])) === strtolower($fpStuNum));

        if (!$fpMember || !$nameMatch || !$stuNumMatch) {
            security_log($pdo, 'fp_identity_fail', "Identity mismatch name={$fpName} sn={$fpStuNum}", $fpEmail);
            check_anomaly($pdo, $clientIp, $fpEmail);
            echo json_encode(['success' => false, 'message' => 'The details you entered do not match our records. Please check and try again.']);
            exit;
        }

        check_per_email_daily_limit($pdo, $fpEmail, 'forgot_password');

        $existingTok = $pdo->prepare("SELECT expires_at, last_resent_at, blocked_until FROM password_reset_tokens WHERE email=?");
        $existingTok->execute([$fpEmail]);
        $tok = $existingTok->fetch();

        if ($tok) {
            if (!empty($tok['blocked_until']) && strtotime($tok['blocked_until']) > time()) {
                $waitMins = ceil((strtotime($tok['blocked_until']) - time()) / 60);
                echo json_encode(['success' => false, 'code' => 'blocked', 'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s) before trying again."]);
                exit;
            }
            $lastSent = strtotime($tok['last_resent_at'] ?? $tok['created_at'] ?? 'now');
            if (time() - $lastSent < RESEND_COOLDOWN_SECONDS) {
                $expiresIn = max(0, strtotime($tok['expires_at']) - time());
                echo json_encode(['success' => true, 'expires_in' => $expiresIn, 'message' => 'A reset code was already sent. Please check your email.']);
                exit;
            }
            $pdo->prepare("DELETE FROM password_reset_tokens WHERE email=?")->execute([$fpEmail]);
        }

        $fpCode     = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $fpCodeHash = password_hash($fpCode, PASSWORD_DEFAULT);
        $fpExpires  = date('Y-m-d H:i:s', strtotime('+' . CODE_EXPIRY_MINUTES . ' minutes'));

        $pdo->prepare("INSERT INTO password_reset_tokens (email,code,attempts,expires_at,created_at,last_resent_at,blocked_until) VALUES (?,?,0,?,NOW(),NOW(),NULL)")
            ->execute([$fpEmail, $fpCodeHash, $fpExpires]);

        queue_or_send_forgot_password_email($pdo, $fpEmail, $fpMember['full_name'], $fpCode);
        security_log($pdo, 'fp_otp_sent', 'Forgot-password OTP issued', $fpEmail);

        echo json_encode(['success' => true, 'expires_in' => CODE_EXPIRY_MINUTES * 60, 'message' => 'A password reset code has been sent to your email.']);
        break;

    // ── forgot_password_verify_otp (Step 2) ──────────────────
    case 'forgot_password_verify_otp':
        check_rate_limit($pdo, 'forgot_password_verify_otp', $rate_limits['forgot_password_verify_otp'], $data['email'] ?? '');

        $fpEmail = strtolower(trim($data['email'] ?? ''));
        $fpCode  = str_pad(preg_replace('/\D/', '', $data['code'] ?? ''), 6, '0', STR_PAD_LEFT);

        if (!$fpEmail || !$fpCode) {
            echo json_encode(['success' => false, 'message' => 'Email and code are required.']);
            exit;
        }

        $tokStmt = $pdo->prepare("SELECT * FROM password_reset_tokens WHERE email=? AND expires_at > NOW()");
        $tokStmt->execute([$fpEmail]);
        $tok = $tokStmt->fetch();

        if (!$tok) {
            echo json_encode(['success' => false, 'code' => 'invalid', 'message' => 'Invalid or expired code. Please start over.']);
            exit;
        }
        if (!empty($tok['blocked_until']) && strtotime($tok['blocked_until']) > time()) {
            $waitMins = ceil((strtotime($tok['blocked_until']) - time()) / 60);
            echo json_encode(['success' => false, 'code' => 'blocked', 'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s)."]);
            exit;
        }
        if ((int) $tok['attempts'] >= OTP_MAX_ATTEMPTS) {
            $blockedUntil = date('Y-m-d H:i:s', time() + OTP_BLOCK_SECONDS);
            $pdo->prepare("UPDATE password_reset_tokens SET blocked_until=? WHERE email=?")->execute([$blockedUntil, $fpEmail]);
            security_log($pdo, 'fp_otp_exhausted', 'Reset OTP attempts exhausted', $fpEmail);
            check_anomaly($pdo, $clientIp, $fpEmail);
            echo json_encode(['success' => false, 'code' => 'blocked', 'message' => 'Too many incorrect attempts. Please wait ' . (OTP_BLOCK_SECONDS / 60) . ' minutes.']);
            exit;
        }
        if (!password_verify($fpCode, $tok['code'])) {
            $pdo->prepare("UPDATE password_reset_tokens SET attempts=attempts+1 WHERE email=?")->execute([$fpEmail]);
            $remaining = max(0, (OTP_MAX_ATTEMPTS - 1) - (int) $tok['attempts']);
            security_log($pdo, 'fp_otp_wrong', "Wrong reset OTP, {$remaining} remaining", $fpEmail);
            check_anomaly($pdo, $clientIp, $fpEmail);
            echo json_encode(['success' => false, 'code' => 'wrong_code', 'message' => "Incorrect code. {$remaining} attempt(s) remaining."]);
            exit;
        }

        $pdo->prepare("UPDATE password_reset_tokens SET attempts=-1 WHERE email=?")->execute([$fpEmail]);
        security_log($pdo, 'fp_otp_verified', 'Reset OTP verified', $fpEmail);
        echo json_encode(['success' => true, 'message' => 'Code verified. You can now set a new password.']);
        break;

    // ── forgot_password_resend (Step 2 resend) ────────────────
    case 'forgot_password_resend':
        check_ip_rate_limit($pdo, 'forgot_password_resend', $ip_rate_limits['forgot_password_resend']);
        check_rate_limit($pdo, 'forgot_password_resend', $rate_limits['forgot_password_resend'], $data['email'] ?? '');

        $fpEmail = strtolower(trim($data['email'] ?? ''));
        if (!$fpEmail || !filter_var($fpEmail, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Valid email is required.']);
            exit;
        }

        check_per_email_daily_limit($pdo, $fpEmail, 'forgot_password');

        $tokStmt = $pdo->prepare("SELECT * FROM password_reset_tokens WHERE email=?");
        $tokStmt->execute([$fpEmail]);
        $tok = $tokStmt->fetch();

        if (!$tok) {
            echo json_encode(['success' => false, 'code' => 'no_session', 'message' => 'No active reset session found. Please start over.']);
            exit;
        }
        if (!empty($tok['blocked_until']) && strtotime($tok['blocked_until']) > time()) {
            $waitMins = ceil((strtotime($tok['blocked_until']) - time()) / 60);
            echo json_encode(['success' => false, 'code' => 'blocked', 'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s)."]);
            exit;
        }
        $lastSent = strtotime($tok['last_resent_at'] ?? $tok['created_at'] ?? 'now');
        $elapsed  = time() - $lastSent;
        if ($elapsed < RESEND_COOLDOWN_SECONDS) {
            $retryAfter = RESEND_COOLDOWN_SECONDS - $elapsed;
            echo json_encode(['success' => false, 'code' => 'resend_cooldown', 'retry_after' => $retryAfter,
                'message' => "Please wait {$retryAfter} second(s) before requesting another code."]);
            exit;
        }

        $memStmt = $pdo->prepare("SELECT full_name FROM members WHERE email=? LIMIT 1");
        $memStmt->execute([$fpEmail]);
        $memRow  = $memStmt->fetch();
        $memName = $memRow['full_name'] ?? 'Member';

        $newCode     = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $newCodeHash = password_hash($newCode, PASSWORD_DEFAULT);
        $newExpires  = date('Y-m-d H:i:s', strtotime('+' . CODE_EXPIRY_MINUTES . ' minutes'));
        $now         = date('Y-m-d H:i:s');

        $pdo->prepare("UPDATE password_reset_tokens SET code=?,attempts=0,expires_at=?,last_resent_at=?,blocked_until=NULL WHERE email=?")
            ->execute([$newCodeHash, $newExpires, $now, $fpEmail]);

        queue_or_send_forgot_password_email($pdo, $fpEmail, $memName, $newCode);

        echo json_encode(['success' => true, 'expires_in' => CODE_EXPIRY_MINUTES * 60, 'message' => 'A new reset code has been sent to your email.']);
        break;

    // ── forgot_password_reset (Step 3) ────────────────────────
    case 'forgot_password_reset':
        check_rate_limit($pdo, 'forgot_password_reset', $rate_limits['forgot_password_reset'], $data['email'] ?? '');

        $fpEmail   = strtolower(trim($data['email']    ?? ''));
        $fpNewPass = $data['password'] ?? '';

        if (!$fpEmail || !$fpNewPass) {
            echo json_encode(['success' => false, 'message' => 'Email and new password are required.']);
            exit;
        }
        $pwErr = validate_password($fpNewPass);
        if ($pwErr !== null) {
            echo json_encode(['success' => false, 'message' => $pwErr]);
            exit;
        }

        $tokStmt = $pdo->prepare("SELECT * FROM password_reset_tokens WHERE email=? AND expires_at > NOW() AND attempts=-1");
        $tokStmt->execute([$fpEmail]);
        $tok = $tokStmt->fetch();

        if (!$tok) {
            security_log($pdo, 'fp_reset_invalid_token', 'Reset attempted without valid verified token', $fpEmail);
            echo json_encode(['success' => false, 'message' => 'Your reset session is invalid or expired. Please start over.']);
            exit;
        }

        $memStmt = $pdo->prepare("SELECT id FROM members WHERE email=? AND deleted_at IS NULL AND status='active' LIMIT 1");
        $memStmt->execute([$fpEmail]);
        $memRow = $memStmt->fetch();

        if (!$memRow) {
            echo json_encode(['success' => false, 'message' => 'Account not found or inactive.']);
            exit;
        }

        $newHash = password_hash($fpNewPass, PASSWORD_DEFAULT);

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE members SET password=?,failed_login_attempts=0,login_locked_until=NULL WHERE id=?")
                ->execute([$newHash, $memRow['id']]);
            $pdo->prepare("DELETE FROM password_reset_tokens WHERE email=?")->execute([$fpEmail]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('forgot_password_reset tx failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Could not update password. Please try again.']);
            exit;
        }

        security_log($pdo, 'fp_password_reset', 'Password successfully reset via forgot-password', $fpEmail);
        session_regenerate_id(true);
        echo json_encode(['success' => true, 'message' => 'Password updated successfully.']);
        break;

    // ── get_csrf_token ────────────────────────────────────────
    case 'get_csrf_token':
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        echo json_encode(['success' => true, 'csrf_token' => $_SESSION['csrf_token']]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action: ' . htmlspecialchars($action, ENT_QUOTES, 'UTF-8')]);
        break;
}