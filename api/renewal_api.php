<?php
// ============================================================
//  api/renewal_api.php
//  Actions: submit_renewal, verify_renewal_otp, resend_renewal_otp
//  Called by: renew.php (member-facing renewal page)
// ============================================================

require_once __DIR__ . '/helpers.php';

if (is_ip_banned($pdo, $clientIp)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'code' => 'banned', 'message' => 'Too many suspicious requests.']);
    exit;
}

// ── CSRF check — handles both JSON (header) and multipart (POST field) ──
$csrf_actions = ['submit_renewal', 'verify_renewal_otp', 'resend_renewal_otp'];
if (in_array($action, $csrf_actions, true)) {
    $token_from_header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $token_from_post   = $data['csrf_token'] ?? '';
    $token_session     = $_SESSION['csrf_token'] ?? '';

    $supplied = $token_from_header ?: $token_from_post;

    if (empty($token_session)) {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please refresh the page.']);
        exit;
    }
    if (empty($supplied) || !hash_equals($token_session, $supplied)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token. Please refresh the page.']);
        exit;
    }
}

switch ($action) {

    // ── submit_renewal ────────────────────────────────────────
    // Member submits renewal form → save data, issue OTP
    case 'submit_renewal':
        check_rate_limit($pdo, 'submit_renewal', 5, $data['email'] ?? '');

        $email         = strtolower(trim($data['email']         ?? ''));
        $studentNumber = trim($data['student_number'] ?? '');
        $course        = trim($data['course']         ?? '');
        $yearLevel     = trim($data['year_level']     ?? '');
        $section       = trim($data['section']        ?? '');

        if (!$email || !$studentNumber || !$course || !$yearLevel || !$section) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']); exit;
        }
        if (!preg_match('/^\d{4}-\d-\d{6}$/', $studentNumber)) {
            echo json_encode(['success' => false, 'field' => 'student_number',
                'message' => 'Student number format must be xxxx-x-xxxxxx.']); exit;
        }

        // Validate member exists and is inactive
        $mStmt = $pdo->prepare("SELECT id, full_name, status, student_number FROM members WHERE email=? AND deleted_at IS NULL");
        $mStmt->execute([$email]);
        $member = $mStmt->fetch();
        if (!$member) {
            echo json_encode(['success' => false, 'message' => 'No account found with this email.']); exit;
        }
        if ($member['status'] !== 'inactive') {
            echo json_encode(['success' => false, 'code' => 'not_inactive',
                'message' => 'Your account is not currently inactive. No renewal is needed.']); exit;
        }

        // Check for duplicate student_number (excluding this member)
        $dupStmt = $pdo->prepare("SELECT id FROM members WHERE student_number=? AND id!=? AND deleted_at IS NULL");
        $dupStmt->execute([$studentNumber, $member['id']]);
        if ($dupStmt->fetch()) {
            echo json_encode(['success' => false, 'field' => 'student_number',
                'message' => 'This student number is already registered to another account.']); exit;
        }

        // Handle ID image upload — required for renewal
        if (empty($_FILES['id_image']) || $_FILES['id_image']['error'] === UPLOAD_ERR_NO_FILE) {
            echo json_encode(['success' => false, 'field' => 'id_image',
                'message' => 'School ID photo is required for renewal.']); exit;
        }
        $idImagePath = save_id_image($_FILES['id_image'], $email);
        if ($idImagePath === null) {
            echo json_encode(['success' => false, 'field' => 'id_image',
                'message' => 'Invalid or oversized ID image. Please upload a JPG, PNG or WEBP under 5 MB.']); exit;
        }

        // Snapshot current points
        $ptStmt = $pdo->prepare("SELECT total_points FROM member_points WHERE member_id=?");
        $ptStmt->execute([$member['id']]);
        $ptRow = $ptStmt->fetch();
        $pointsSnapshot = $ptRow ? (int)$ptRow['total_points'] : 0;

        // Check if a pending_otp renewal already exists
        $existStmt = $pdo->prepare("SELECT id, otp_expires_at, otp_blocked_until FROM member_renewals WHERE member_id=? AND status='pending_otp'");
        $existStmt->execute([$member['id']]);
        $existing = $existStmt->fetch();

        if ($existing) {
            if (!empty($existing['otp_blocked_until']) && strtotime($existing['otp_blocked_until']) > time()) {
                $waitMins = ceil((strtotime($existing['otp_blocked_until']) - time()) / 60);
                echo json_encode(['success' => false, 'code' => 'blocked',
                    'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s)."]); exit;
            }
            if (strtotime($existing['otp_expires_at']) > time()) {
                $expiresIn = max(0, strtotime($existing['otp_expires_at']) - time());
                echo json_encode(['success' => true, 'pending_verification' => true,
                    'expires_in' => $expiresIn, 'member_id' => $member['id'],
                    'message' => 'A verification code was already sent. Please check your email.']); exit;
            }
            // Expired — delete and reissue
            $pdo->prepare("DELETE FROM member_renewals WHERE id=?")->execute([$existing['id']]);
        }

        // Delete any older declined/approved renewals for this member to avoid clutter
        $pdo->prepare("DELETE FROM member_renewals WHERE member_id=? AND status IN ('approved','declined')")->execute([$member['id']]);

        $code       = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codeHash   = password_hash($code, PASSWORD_DEFAULT);
        $expires    = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        $pdo->prepare("
            INSERT INTO member_renewals
              (member_id, student_number, course, year_level, section, id_image_path,
               otp_code, otp_attempts, otp_expires_at, status, points_snapshot, submitted_at)
            VALUES (?,?,?,?,?,?,?,0,?,'pending_otp',?,NOW())
        ")->execute([
            $member['id'], $studentNumber, $course, $yearLevel, $section, $idImagePath,
            $codeHash, $expires, $pointsSnapshot
        ]);

        // Send OTP via existing email helper
        queue_or_send_email($pdo, $email, $member['full_name'], $code, 'renewal_otp');

        echo json_encode(['success' => true, 'pending_verification' => true,
            'expires_in' => 900, 'member_id' => $member['id'],
            'message' => 'A 6-digit verification code has been sent to your email.']);
        break;

    // ── verify_renewal_otp ────────────────────────────────────
    case 'verify_renewal_otp':
        $email    = strtolower(trim($data['email'] ?? ''));
        $code     = str_pad(preg_replace('/\D/', '', $data['code'] ?? ''), 6, '0', STR_PAD_LEFT);

        if (!$email || !$code) {
            echo json_encode(['success' => false, 'message' => 'Email and code are required.']); exit;
        }

        $mStmt = $pdo->prepare("SELECT id FROM members WHERE email=? AND status='inactive' AND deleted_at IS NULL");
        $mStmt->execute([$email]);
        $member = $mStmt->fetch();
        if (!$member) {
            echo json_encode(['success' => false, 'message' => 'No inactive account found for this email.']); exit;
        }

        $rStmt = $pdo->prepare("SELECT * FROM member_renewals WHERE member_id=? AND status='pending_otp' AND otp_expires_at > NOW()");
        $rStmt->execute([$member['id']]);
        $ren = $rStmt->fetch();
        if (!$ren) {
            echo json_encode(['success' => false, 'code' => 'invalid',
                'message' => 'Invalid or expired code. Please submit the renewal form again.']); exit;
        }

        if (!empty($ren['otp_blocked_until']) && strtotime($ren['otp_blocked_until']) > time()) {
            $waitMins = ceil((strtotime($ren['otp_blocked_until']) - time()) / 60);
            echo json_encode(['success' => false, 'code' => 'blocked',
                'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s)."]); exit;
        }

        if ((int)$ren['otp_attempts'] >= 5) {
            $blockedUntil = date('Y-m-d H:i:s', time() + 900);
            $pdo->prepare("UPDATE member_renewals SET otp_blocked_until=? WHERE id=?")->execute([$blockedUntil, $ren['id']]);
            echo json_encode(['success' => false, 'code' => 'blocked',
                'message' => 'Too many incorrect attempts. Please wait 15 minutes.']); exit;
        }

        if (!password_verify($code, $ren['otp_code'])) {
            $pdo->prepare("UPDATE member_renewals SET otp_attempts=otp_attempts+1 WHERE id=?")->execute([$ren['id']]);
            $remaining = max(0, 4 - (int)$ren['otp_attempts']);
            echo json_encode(['success' => false, 'code' => 'wrong_code',
                'message' => "Incorrect code. {$remaining} attempt(s) remaining."]); exit;
        }

        // OTP verified → move to pending_admin
        $pdo->prepare("UPDATE member_renewals SET status='pending_admin', otp_code='verified' WHERE id=?")->execute([$ren['id']]);

        echo json_encode(['success' => true,
            'message' => 'Email verified! Your renewal is now pending admin approval.']);
        break;

    // ── resend_renewal_otp ────────────────────────────────────
    case 'resend_renewal_otp':
        check_rate_limit($pdo, 'resend_renewal_otp', 5, $data['email'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        if (!$email) { echo json_encode(['success' => false, 'message' => 'Email required.']); exit; }

        $mStmt = $pdo->prepare("SELECT id, full_name FROM members WHERE email=? AND status='inactive' AND deleted_at IS NULL");
        $mStmt->execute([$email]);
        $member = $mStmt->fetch();
        if (!$member) { echo json_encode(['success' => false, 'message' => 'No inactive account found.']); exit; }

        $rStmt = $pdo->prepare("SELECT * FROM member_renewals WHERE member_id=? AND status='pending_otp'");
        $rStmt->execute([$member['id']]);
        $ren = $rStmt->fetch();
        if (!$ren) { echo json_encode(['success' => false, 'message' => 'No pending renewal found. Please submit again.']); exit; }

        if (!empty($ren['otp_blocked_until']) && strtotime($ren['otp_blocked_until']) > time()) {
            $waitMins = ceil((strtotime($ren['otp_blocked_until']) - time()) / 60);
            echo json_encode(['success' => false, 'code' => 'blocked',
                'message' => "Too many incorrect attempts. Please wait {$waitMins} minute(s)."]); exit;
        }

        $newCode     = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $newCodeHash = password_hash($newCode, PASSWORD_DEFAULT);
        $expires     = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        $pdo->prepare("UPDATE member_renewals SET otp_code=?, otp_attempts=0, otp_expires_at=?, otp_blocked_until=NULL WHERE id=?")
            ->execute([$newCodeHash, $expires, $ren['id']]);

        queue_or_send_email($pdo, $email, $member['full_name'], $newCode, 'renewal_otp');

        echo json_encode(['success' => true, 'expires_in' => 900,
            'message' => 'A new verification code has been sent to your email.']);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        break;
}