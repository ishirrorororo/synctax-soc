<?php
// ============================================================
//  api/register_api.php
//  Actions: register, verify_email, send_confirm_code,
//           undo_registration_send, undo_registration_verify
// ============================================================

require_once __DIR__ . '/helpers.php';

// ── IP ban ─────────────────────────────────────────────────────
if (is_ip_banned($pdo, $clientIp)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'code' => 'banned', 'message' => 'Too many suspicious requests. Please try again later.']);
    exit;
}

// ── CSRF ───────────────────────────────────────────────────────
$csrf_actions = ['register', 'send_confirm_code', 'verify_email', 'undo_registration_send', 'undo_registration_verify'];
if (in_array($action, $csrf_actions)) {
    require_csrf();
}

// ============================================================
switch ($action) {

    // ── register ─────────────────────────────────────────────
    case 'register':
        verify_captcha($data);
        check_global_rate_limit($pdo, 'register', $global_rate_limits['register']);
        check_ip_rate_limit($pdo, 'register', $ip_rate_limits['register']);
        check_rate_limit($pdo, 'register', $rate_limits['register'], $data['email'] ?? '');

        $name          = trim($data['full_name']      ?? '');
        $email         = strtolower(trim($data['email'] ?? ''));
        $password      = $data['password']            ?? '';
        $studentNumber = trim($data['student_number'] ?? '');
        $course        = trim($data['course']         ?? '');
        $yearLevel     = trim($data['year_level']     ?? '');
        $section       = trim($data['section']        ?? '');

        if (!$name || !$email || !$password || !$studentNumber || !$course || !$yearLevel || !$section) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }
        if (strlen($name) > 100 || strlen($name) < 3) {
            $msg = strlen($name) > 100 ? 'Name is too long (max 100 characters).' : 'Full name must be at least 3 characters.';
            echo json_encode(['success' => false, 'field' => 'full_name', 'message' => $msg]);
            exit;
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'field' => 'email', 'message' => 'Invalid email address.']);
            exit;
        }
        if (!empty(ALLOWED_EMAIL_DOMAIN)) {
            $emailDomain = substr(strrchr($email, '@'), 1);
            if ($emailDomain !== ALLOWED_EMAIL_DOMAIN) {
                echo json_encode(['success' => false, 'field' => 'email',
                    'message' => 'Please use your KLD email address (@' . ALLOWED_EMAIL_DOMAIN . ').']);
                exit;
            }
        }
        if (!preg_match('/^\d{4}-\d-\d{6}$/', $studentNumber)) {
            echo json_encode(['success' => false, 'field' => 'student_number',
                'message' => 'Student number format must be xxxx-x-xxxxxx (e.g. 2024-1-123456).']);
            exit;
        }
        $pwError = validate_password($password);
        if ($pwError !== null) {
            echo json_encode(['success' => false, 'field' => 'password', 'message' => $pwError]);
            exit;
        }

        if (empty($_FILES['id_image']) || $_FILES['id_image']['error'] === UPLOAD_ERR_NO_FILE) {
            echo json_encode(['success' => false, 'field' => 'id_image',
                'message' => 'A photo of your school ID is required.']);
            exit;
        }
        $idImagePath = save_id_image($_FILES['id_image'], $email);
        if ($idImagePath === null) {
            echo json_encode(['success' => false, 'field' => 'id_image',
                'message' => 'Invalid or oversized ID image. Please upload a JPG, PNG or WEBP under 5 MB.']);
            exit;
        }

        check_per_email_daily_limit($pdo, $email, 'register');

        $existingMember = $pdo->prepare("SELECT id, status FROM members WHERE email=?");
        $existingMember->execute([$email]);
        $existingMemberRow = $existingMember->fetch();
        if ($existingMemberRow) {
            if ($existingMemberRow['status'] === 'pending') {
                echo json_encode(['success' => false, 'code' => 'already_registered',
                    'message' => 'This email is already registered and pending admin approval. Please wait or contact an admin.']);
            } else {
                echo json_encode(['success' => false, 'code' => 'already_registered',
                    'message' => 'This email is already registered. Please log in instead.']);
            }
            exit;
        }

        $dupSN = $pdo->prepare("SELECT id FROM members WHERE student_number=?");
        $dupSN->execute([$studentNumber]);
        if ($dupSN->fetch()) {
            echo json_encode(['success' => false, 'field' => 'student_number',
                'message' => 'This student number is already registered.']);
            exit;
        }

        $existingStmt = $pdo->prepare("SELECT expires_at,blocked_until FROM email_verifications WHERE email=?");
        $existingStmt->execute([$email]);
        $existing = $existingStmt->fetch();

        if ($existing) {
            if (!empty($existing['blocked_until']) && strtotime($existing['blocked_until']) > time()) {
                $waitMins = ceil((strtotime($existing['blocked_until']) - time()) / 60);
                echo json_encode(['success' => false, 'code' => 'blocked',
                    'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s) before trying again."]);
                exit;
            }
            if (strtotime($existing['expires_at']) > time() && empty($existing['blocked_until'])) {
                $expiresIn = max(0, strtotime($existing['expires_at']) - time());
                echo json_encode(['success' => true, 'pending_verification' => true, 'expires_in' => $expiresIn,
                    'message' => 'If this email is valid, a confirmation code has been sent.']);
                exit;
            }
            $pdo->prepare("DELETE FROM email_verifications WHERE email=?")->execute([$email]);
        }

        $code     = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hashed   = password_hash($password, PASSWORD_DEFAULT);
        $codeHash = password_hash($code, PASSWORD_DEFAULT);
        $expires  = date('Y-m-d H:i:s', strtotime('+' . CODE_EXPIRY_MINUTES . ' minutes'));

        $pdo->prepare(
            "INSERT INTO email_verifications
                 (email,full_name,student_number,course,year_level,section,password,code,id_image_path,attempts,expires_at,last_resent_at,blocked_until,created_at)
             VALUES (?,?,?,?,?,?,?,?,?,0,?,NOW(),NULL,NOW())"
        )->execute([$email, $name, $studentNumber, $course, $yearLevel, $section, $hashed, $codeHash, $idImagePath, $expires]);

        queue_or_send_email($pdo, $email, $name, $code);

        echo json_encode(['success' => true, 'pending_verification' => true,
            'expires_in' => CODE_EXPIRY_MINUTES * 60,
            'message' => 'If this email is valid, a confirmation code has been sent.']);
        break;

    // ── verify_email ─────────────────────────────────────────
    case 'verify_email':
        check_rate_limit($pdo, 'verify_email', $rate_limits['verify_email'], $data['email'] ?? '');

        $email = strtolower(trim($data['email'] ?? ''));
        $code  = str_pad(preg_replace('/\D/', '', $data['code'] ?? ''), 6, '0', STR_PAD_LEFT);

        if (!$email || !$code) {
            echo json_encode(['success' => false, 'message' => 'Email and confirmation code are required.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM email_verifications WHERE email=? AND expires_at > NOW()");
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row) {
            echo json_encode(['success' => false, 'code' => 'invalid', 'message' => 'Invalid or expired code. Please register again.']);
            exit;
        }

        if (!empty($row['blocked_until']) && strtotime($row['blocked_until']) > time()) {
            $waitMins = ceil((strtotime($row['blocked_until']) - time()) / 60);
            echo json_encode(['success' => false, 'code' => 'blocked',
                'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s) before trying again."]);
            exit;
        }

        if ((int)$row['attempts'] >= OTP_MAX_ATTEMPTS) {
            $blockedUntil = date('Y-m-d H:i:s', time() + OTP_BLOCK_SECONDS);
            $pdo->prepare("UPDATE email_verifications SET blocked_until=? WHERE email=?")
                ->execute([$blockedUntil, $email]);
            security_log($pdo, 'otp_exhausted', 'OTP attempts exhausted', $email);
            check_anomaly($pdo, $clientIp, $email);
            echo json_encode(['success' => false, 'code' => 'blocked',
                'message' => 'Too many incorrect attempts. Please wait ' . (OTP_BLOCK_SECONDS / 60) . ' minutes before trying again.']);
            exit;
        }

        if (!password_verify($code, $row['code'])) {
            $pdo->prepare("UPDATE email_verifications SET attempts=attempts+1 WHERE email=?")->execute([$email]);
            $remaining = max(0, (OTP_MAX_ATTEMPTS - 1) - (int)$row['attempts']);
            security_log($pdo, 'otp_wrong', "Wrong OTP, {$remaining} remaining", $email);
            check_anomaly($pdo, $clientIp, $email);
            echo json_encode(['success' => false, 'code' => 'wrong_code',
                'message' => "Incorrect code. {$remaining} attempt(s) remaining."]);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM email_verifications WHERE email=?")->execute([$email]);
            $dup = $pdo->prepare('SELECT id FROM members WHERE email=?');
            $dup->execute([$email]);
            if ($dup->fetch()) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'This email is already registered.']);
                exit;
            }
            $pdo->prepare(
                "INSERT INTO members (full_name,student_number,course,year_level,section,email,password,id_image_path,status,role,created_at)
                 VALUES (?,?,?,?,?,?,?,?,'pending','Member',NOW())"
            )->execute([$row['full_name'], $row['student_number'], $row['course'], $row['year_level'],
                        $row['section'], $row['email'], $row['password'], $row['id_image_path'] ?? null]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('verify_email tx failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
            exit;
        }

        session_regenerate_id(true);
        echo json_encode(['success' => true, 'message' => 'Email confirmed! Your account is now pending admin approval.']);
        break;

    // ── send_confirm_code (resend) ────────────────────────────
    case 'send_confirm_code':
        check_global_rate_limit($pdo, 'send_confirm_code', $global_rate_limits['send_confirm_code']);
        check_ip_rate_limit($pdo, 'send_confirm_code', $ip_rate_limits['send_confirm_code']);
        check_rate_limit($pdo, 'send_confirm_code', $rate_limits['send_confirm_code'], $data['email'] ?? '');

        $email = strtolower(trim($data['email'] ?? ''));
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Valid email is required.']);
            exit;
        }

        check_per_email_daily_limit($pdo, $email, 'register');

        $alreadyMember = $pdo->prepare("SELECT id, status FROM members WHERE email=?");
        $alreadyMember->execute([$email]);
        $alreadyMemberRow = $alreadyMember->fetch();
        if ($alreadyMemberRow) {
            if ($alreadyMemberRow['status'] === 'pending') {
                echo json_encode(['success' => false, 'code' => 'already_registered',
                    'message' => 'This email is already registered and pending admin approval.']);
            } else {
                echo json_encode(['success' => false, 'code' => 'already_registered',
                    'message' => 'This email is already registered. Please log in instead.']);
            }
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM email_verifications WHERE email=?");
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row) {
            echo json_encode(['success' => true, 'message' => 'If your email is pending verification, a new code has been sent.']);
            exit;
        }

        if (!empty($row['blocked_until']) && strtotime($row['blocked_until']) > time()) {
            $waitMins = ceil((strtotime($row['blocked_until']) - time()) / 60);
            echo json_encode(['success' => false, 'code' => 'blocked',
                'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s) before requesting a new code."]);
            exit;
        }

        $lastResent = strtotime($row['last_resent_at'] ?? $row['created_at']);
        $elapsed    = time() - $lastResent;
        if ($elapsed < RESEND_COOLDOWN_SECONDS) {
            $retryAfter = RESEND_COOLDOWN_SECONDS - $elapsed;
            echo json_encode(['success' => false, 'code' => 'resend_cooldown', 'retry_after' => $retryAfter,
                'message' => "Please wait {$retryAfter} second(s) before requesting another code."]);
            exit;
        }

        $newCode     = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $newCodeHash = password_hash($newCode, PASSWORD_DEFAULT);
        $expires     = date('Y-m-d H:i:s', strtotime('+' . CODE_EXPIRY_MINUTES . ' minutes'));
        $now         = date('Y-m-d H:i:s');

        $pdo->prepare(
            "UPDATE email_verifications SET code=?,attempts=0,expires_at=?,last_resent_at=?,blocked_until=NULL WHERE email=?"
        )->execute([$newCodeHash, $expires, $now, $email]);

        queue_or_send_email($pdo, $email, $row['full_name'], $newCode);

        echo json_encode(['success' => true, 'expires_in' => CODE_EXPIRY_MINUTES * 60,
            'message' => 'If your email is pending verification, a new code has been sent.']);
        break;

    // ── undo_registration_send ────────────────────────────────
    case 'undo_registration_send':
        check_ip_rate_limit($pdo, 'undo_registration_send', $ip_rate_limits['undo_registration_send']);
        check_rate_limit($pdo, 'undo_registration_send', $rate_limits['undo_registration_send'], $data['email'] ?? '');

        $urEmail  = strtolower(trim($data['email']  ?? ''));
        $urReason = trim($data['reason'] ?? 'No reason provided');

        if (!$urEmail || !filter_var($urEmail, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'A valid email address is required.']);
            exit;
        }

        $allowedReasons = ["Don't want to join anymore", 'Wrong credentials', 'Other'];
        if (!in_array($urReason, $allowedReasons, true)) $urReason = 'Other';

        check_per_email_daily_limit($pdo, $urEmail, 'undo_registration');

        $evStmt = $pdo->prepare("SELECT full_name FROM email_verifications WHERE email=? AND expires_at > NOW()");
        $evStmt->execute([$urEmail]);
        $evRow = $evStmt->fetch();

        $memStmt = $pdo->prepare("SELECT full_name FROM members WHERE email=? AND status='pending' AND deleted_at IS NULL");
        $memStmt->execute([$urEmail]);
        $memRow = $memStmt->fetch();

        $urName = $evRow['full_name'] ?? $memRow['full_name'] ?? null;

        if (!$urName) {
            $activeStmt = $pdo->prepare("SELECT status FROM members WHERE email=? AND deleted_at IS NULL LIMIT 1");
            $activeStmt->execute([$urEmail]);
            $activeRow = $activeStmt->fetch();
            if ($activeRow) {
                echo json_encode(['success' => false, 'code' => 'already_approved',
                    'message' => 'This account has already been approved. You cannot cancel an approved registration.']);
            } else {
                echo json_encode(['success' => false, 'code' => 'not_found',
                    'message' => 'No pending registration was found for this email address.']);
            }
            exit;
        }

        $existingUrStmt = $pdo->prepare("SELECT * FROM undo_registrations WHERE email=?");
        $existingUrStmt->execute([$urEmail]);
        $existingUr = $existingUrStmt->fetch();

        if ($existingUr) {
            if (!empty($existingUr['blocked_until']) && strtotime($existingUr['blocked_until']) > time()) {
                $waitMins = ceil((strtotime($existingUr['blocked_until']) - time()) / 60);
                echo json_encode(['success' => false, 'code' => 'blocked', 'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s)."]);
                exit;
            }
            if (strtotime($existingUr['expires_at']) > time()) {
                echo json_encode(['success' => true, 'expires_in' => max(0, strtotime($existingUr['expires_at']) - time()),
                    'message' => 'A cancellation code was already sent. Please check your email.']);
                exit;
            }
            $pdo->prepare("DELETE FROM undo_registrations WHERE email=?")->execute([$urEmail]);
        }

        $urCode     = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $urCodeHash = password_hash($urCode, PASSWORD_DEFAULT);
        $urExpires  = date('Y-m-d H:i:s', strtotime('+' . CODE_EXPIRY_MINUTES . ' minutes'));

        $pdo->prepare("INSERT INTO undo_registrations (email,code,reason,attempts,expires_at,created_at,blocked_until) VALUES (?,?,?,0,?,NOW(),NULL)")
            ->execute([$urEmail, $urCodeHash, $urReason, $urExpires]);

        record_email_send($pdo, $urEmail, 'undo_registration');
        send_undo_registration_email($urEmail, $urName, $urCode);

        echo json_encode(['success' => true, 'expires_in' => CODE_EXPIRY_MINUTES * 60,
            'message' => 'If this email has a pending registration, a cancellation code has been sent.']);
        break;

    // ── undo_registration_verify ──────────────────────────────
    case 'undo_registration_verify':
        check_rate_limit($pdo, 'undo_registration_verify', $rate_limits['undo_registration_verify'], $data['email'] ?? '');

        $urEmail = strtolower(trim($data['email'] ?? ''));
        $urCode  = str_pad(preg_replace('/\D/', '', $data['code'] ?? ''), 6, '0', STR_PAD_LEFT);

        if (!$urEmail || !$urCode) {
            echo json_encode(['success' => false, 'message' => 'Email and code are required.']);
            exit;
        }

        $urStmt = $pdo->prepare("SELECT * FROM undo_registrations WHERE email=? AND expires_at > NOW()");
        $urStmt->execute([$urEmail]);
        $ur = $urStmt->fetch();

        if (!$ur) {
            echo json_encode(['success' => false, 'code' => 'invalid', 'message' => 'Invalid or expired code. Please start over.']);
            exit;
        }
        if (!empty($ur['blocked_until']) && strtotime($ur['blocked_until']) > time()) {
            $waitMins = ceil((strtotime($ur['blocked_until']) - time()) / 60);
            echo json_encode(['success' => false, 'code' => 'blocked', 'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s)."]);
            exit;
        }
        if ((int)$ur['attempts'] >= OTP_MAX_ATTEMPTS) {
            $blockedUntil = date('Y-m-d H:i:s', time() + OTP_BLOCK_SECONDS);
            $pdo->prepare("UPDATE undo_registrations SET blocked_until=? WHERE email=?")->execute([$blockedUntil, $urEmail]);
            echo json_encode(['success' => false, 'code' => 'blocked', 'message' => 'Too many incorrect attempts. Please wait ' . (OTP_BLOCK_SECONDS / 60) . ' minutes.']);
            exit;
        }
        if (!password_verify($urCode, $ur['code'])) {
            $pdo->prepare("UPDATE undo_registrations SET attempts=attempts+1 WHERE email=?")->execute([$urEmail]);
            $remaining = max(0, (OTP_MAX_ATTEMPTS - 1) - (int)$ur['attempts']);
            echo json_encode(['success' => false, 'code' => 'wrong_code', 'message' => "Incorrect code. {$remaining} attempt(s) remaining."]);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM email_verifications WHERE email=?")->execute([$urEmail]);
            $pdo->prepare("DELETE FROM members WHERE email=? AND status='pending'")->execute([$urEmail]);
            $pdo->prepare("DELETE FROM undo_registrations WHERE email=?")->execute([$urEmail]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('undo_registration_verify tx failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Could not cancel registration. Please try again.']);
            exit;
        }

        security_log($pdo, 'undo_registration', "Registration cancelled, reason: {$ur['reason']}", $urEmail);
        echo json_encode(['success' => true, 'message' => 'Your registration has been cancelled successfully.']);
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