<?php
// ============================================================
//  api/auth_api.php
//  Actions: get_csrf_token, login, logout
// ============================================================

require_once __DIR__ . '/helpers.php';

// ── IP ban check (skip for csrf token requests) ────────────────
if ($action !== 'get_csrf_token' && is_ip_banned($pdo, $clientIp)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'code' => 'banned', 'message' => 'Too many suspicious requests. Please try again later.']);
    exit;
}

// ── CSRF required for login ────────────────────────────────────
if ($action === 'login') {
    require_csrf();
}

// ============================================================
switch ($action) {

    // ── get_csrf_token ────────────────────────────────────────
    case 'get_csrf_token':
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        echo json_encode(['success' => true, 'csrf_token' => $_SESSION['csrf_token']]);
        break;

    // ── login ─────────────────────────────────────────────────
    case 'login':
        verify_captcha($data);
        check_global_rate_limit($pdo, 'login', $global_rate_limits['login']);
        check_rate_limit($pdo, 'login', $rate_limits['login'], $data['email'] ?? '');

        $email    = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        if (!$email || !$password) {
            echo json_encode(['success' => false, 'code' => 'missing', 'message' => 'Email and password are required.']);
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'code' => 'invalid_email', 'message' => 'Invalid email format.']);
            exit;
        }
        if (strlen($password) > 255) {
            echo json_encode(['success' => false, 'code' => 'bad_credentials', 'message' => 'Incorrect email or password.']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT * FROM members WHERE email=?');
        $stmt->execute([$email]);
        $member = $stmt->fetch();



        if (!$member || !password_verify($password, $member['password'])) {
            if ($member) {
                $newAttempts = min((int)$member['failed_login_attempts'] + 1, MAX_LOGIN_ATTEMPTS);
                if ($newAttempts >= MAX_LOGIN_ATTEMPTS) {
                    $lockedUntil = date('Y-m-d H:i:s', time() + LOGIN_LOCK_SECONDS);
                    $pdo->prepare("UPDATE members SET failed_login_attempts=?,login_locked_until=? WHERE id=?")
                        ->execute([$newAttempts, $lockedUntil, $member['id']]);
                    security_log($pdo, 'login_locked_triggered', "Locked after {$newAttempts} attempts", $email);
                } else {
                    $pdo->prepare("UPDATE members SET failed_login_attempts=? WHERE id=?")
                        ->execute([$newAttempts, $member['id']]);
                }
                security_log($pdo, 'login_failed', "Failed attempt #{$newAttempts}", $email);
            } else {
                security_log($pdo, 'login_unknown_email', 'Attempt for unregistered email', $email);
            }
            check_anomaly($pdo, $clientIp, $email);

            $verStmt = $pdo->prepare("SELECT id FROM email_verifications WHERE email=? AND expires_at>NOW()");
            $verStmt->execute([$email]);
            if ($verStmt->fetch()) {
                security_log($pdo, 'login_unverified_attempt', 'Login attempt on unverified email', $email);
            }

            echo json_encode(['success' => false, 'code' => 'bad_credentials', 'message' => 'Incorrect email or password.']);
            exit;
        }

        // Password is correct — now check if account is locked
        if (!empty($member['login_locked_until']) && strtotime($member['login_locked_until']) > time()) {
            $waitMins = ceil((strtotime($member['login_locked_until']) - time()) / 60);
            security_log($pdo, 'login_locked', 'Login on locked account with correct password', $email);
            echo json_encode([
                'success' => false,
                'code'    => 'account_locked',
                'message' => "Your account is temporarily locked due to too many failed attempts. Please try again in {$waitMins} minute(s).",
            ]);
            exit;
        }
        if ($member['status'] === 'inactive') {
            // ── Auto-reactivate if the timed inactivity period has elapsed ──
            if (!empty($member['inactive_until']) && strtotime($member['inactive_until']) <= time()) {
                $pdo->prepare(
                    "UPDATE members SET status='active', inactive_reason=NULL, inactive_until=NULL, inactive_set_by=NULL WHERE id=?"
                )->execute([$member['id']]);
                // Re-fetch the updated member and fall through to normal login
                $stmt2 = $pdo->prepare('SELECT * FROM members WHERE id=?');
                $stmt2->execute([$member['id']]);
                $member = $stmt2->fetch();
                // Reset attempts and continue to session creation below
                $pdo->prepare("UPDATE members SET failed_login_attempts=0,login_locked_until=NULL WHERE id=?")
                    ->execute([$member['id']]);
                security_log($pdo, 'auto_reactivated', 'Account auto-reactivated after timed inactivity', $email);
            } else {
                // Check if member has a pending renewal awaiting admin approval
                $renewStmt = $pdo->prepare(
                    "SELECT id FROM member_renewals WHERE member_id=? AND status='pending_admin' LIMIT 1"
                );
                $renewStmt->execute([$member['id']]);
                if ($renewStmt->fetch()) {
                    echo json_encode([
                        'success' => false,
                        'code'    => 'renewal_pending',
                        'message' => 'Your renewal request is pending admin approval. You will be notified once it is reviewed.',
                    ]);
                    exit;
                }

                // Still inactive — block login and return reason + until for the popup
                security_log($pdo, 'login_blocked_status', "Login on {$member['status']} account", $email);
                admin_notify($pdo, 'warning', 'Inactive Account Login Attempt',
                    "Member \"{$member['full_name']}\" ({$email}) tried to log in but their account is inactive.", $email);
                $reason = $member['inactive_reason'] ?? null;
                $until  = $member['inactive_until']  ?? null;
                echo json_encode([
                    'success'          => false,
                    'code'             => 'account_inactive',
                    'message'          => 'Your account is currently inactive.',
                    'inactive_reason'  => $reason ? htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') : null,
                    'inactive_until'   => $until,
                ]);
                exit;
            }
        }

        if ($member['status'] === 'pending') {
            security_log($pdo, 'login_blocked_status', 'Login on pending account', $email);
            echo json_encode(['success' => false, 'code' => 'pending',
                'message' => 'Your account is pending admin approval. You will be notified once approved.']);
            exit;
        }

        $pdo->prepare("UPDATE members SET failed_login_attempts=0,login_locked_until=NULL WHERE id=?")
            ->execute([$member['id']]);

        session_regenerate_id(true);
        $_SESSION['member_id']      = $member['id'];
        $_SESSION['member_name']    = $member['full_name'];
        $_SESSION['member_role']    = $member['role'];
        $_SESSION['member_status']  = $member['status'];
        $_SESSION['student_number'] = $member['student_number'] ?? '';
        $_SESSION['email']          = $member['email'] ?? '';
        $_SESSION['member_avatar']  = $member['avatar_url'] ?? '';
        $_SESSION['bound_ua_hash']  = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');

        $csrf_token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $csrf_token;

        security_log($pdo, 'login_success', 'Successful login', $email);

        echo json_encode([
            'success'    => true,
            'name'       => htmlspecialchars($member['full_name'], ENT_QUOTES, 'UTF-8'),
            'role'       => htmlspecialchars($member['role'],      ENT_QUOTES, 'UTF-8'),
            'csrf_token' => $csrf_token,
        ]);
        break;

    // ── logout ────────────────────────────────────────────────
    case 'logout':
        if (!empty($_SESSION['member_id'])) security_log($pdo, 'logout', 'Member logged out');
        session_destroy();
        echo json_encode(['success' => true]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        break;
}