<?php
// ============================================================
//  api/member_manage_api.php
//  Actions: get_stats, get_pending, get_members, approve_member,
//           decline_member, update_member, delete_member,
//           get_audit_log, get_security_log,
//           get_notifications, mark_notifications_read
//  All require Admin role.
// ============================================================

require_once __DIR__ . '/helpers.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_admin();

// ── CSRF for write actions ─────────────────────────────────────
$csrf_actions = ['approve_member', 'decline_member', 'update_member', 'delete_member', 'mark_notifications_read', 'set_renewal_deadline', 'trigger_annual_reset'];
if (in_array($action, $csrf_actions)) {
    require_csrf();
}

// ============================================================
switch ($action) {

    // ── get_stats ─────────────────────────────────────────────
    case 'get_stats':
        $q = "AND deleted_at IS NULL AND role='Member'";
        echo json_encode([
            'success'  => true,
            'total'    => (int)$pdo->query("SELECT COUNT(*) FROM members WHERE (status='active' OR status='inactive') AND deleted_at IS NULL AND role='Member'")->fetchColumn(),
            'active'   => (int)$pdo->query("SELECT COUNT(*) FROM members WHERE status='active' $q")->fetchColumn(),
            'inactive' => (int)$pdo->query("SELECT COUNT(*) FROM members WHERE status='inactive' $q")->fetchColumn(),
            'pending'  => (int)$pdo->query("SELECT COUNT(*) FROM members WHERE status='pending' AND deleted_at IS NULL")->fetchColumn(),
            'month'    => (int)$pdo->query("SELECT COUNT(*) FROM members WHERE status!='pending' $q
                            AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn(),
        ]);
        break;

    // ── get_pending ───────────────────────────────────────────
    case 'get_pending':
        $stmt = $pdo->query("SELECT id,full_name,student_number,email,id_image_path,created_at FROM members WHERE status='pending' AND deleted_at IS NULL ORDER BY created_at DESC");
        echo json_encode(['success' => true, 'pending' => array_map(fn($r) => [
            'id'             => (int)$r['id'],
            'full_name'      => htmlspecialchars($r['full_name'],            ENT_QUOTES, 'UTF-8'),
            'student_number' => htmlspecialchars($r['student_number'] ?? '', ENT_QUOTES, 'UTF-8'),
            'email'          => htmlspecialchars($r['email'],                ENT_QUOTES, 'UTF-8'),
            'id_image_path'  => $r['id_image_path'] ?? null,
            'created_at'     => $r['created_at'],
        ], $stmt->fetchAll())]);
        break;

    // ── get_members ───────────────────────────────────────────
    case 'get_members':
        $stmt = $pdo->query("
            SELECT m.id, m.full_name, m.student_number, m.email, m.role, m.status, m.created_at,
                   m.course, m.year_level, m.section, m.id_image_path,
                   COALESCE(mp.total_points, 0) AS total_points
            FROM members m
            LEFT JOIN member_points mp ON mp.member_id = m.id
            WHERE m.status = 'active' AND m.deleted_at IS NULL
            ORDER BY m.full_name ASC
        ");
        echo json_encode(['success' => true, 'members' => array_map(fn($r) => [
            'id'             => (int)$r['id'],
            'full_name'      => htmlspecialchars($r['full_name'],            ENT_QUOTES, 'UTF-8'),
            'student_number' => htmlspecialchars($r['student_number'] ?? '', ENT_QUOTES, 'UTF-8'),
            'email'          => htmlspecialchars($r['email'],                ENT_QUOTES, 'UTF-8'),
            'role'           => htmlspecialchars($r['role'],                 ENT_QUOTES, 'UTF-8'),
            'status'         => $r['status'],
            'created_at'     => $r['created_at'],
            'total_points'   => (int)$r['total_points'],
            'course'         => htmlspecialchars($r['course']      ?? '', ENT_QUOTES, 'UTF-8'),
            'year_level'     => htmlspecialchars($r['year_level']  ?? '', ENT_QUOTES, 'UTF-8'),
            'section'        => htmlspecialchars($r['section']     ?? '', ENT_QUOTES, 'UTF-8'),
            'id_image_path'  => $r['id_image_path'] ?? null,
        ], $stmt->fetchAll())]);
        break;

    // ── approve_member ────────────────────────────────────────
    case 'approve_member':
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit; }

        // FIXED: fetch email alongside full_name so we can notify the member
        $prev = $pdo->prepare("SELECT full_name, email FROM members WHERE id=? AND status='pending'");
        $prev->execute([$id]);
        $target = $prev->fetch();

        // FIXED: DB update FIRST — this is the critical operation
        $stmt = $pdo->prepare("UPDATE members SET status='active' WHERE id=? AND status='pending'");
        $stmt->execute([$id]);
        $ok = $stmt->rowCount() > 0;

        if ($ok) {
            audit($pdo, 'approve_member', $id, $target['full_name'] ?? null, "Approved '{$target['full_name']}'.");

            // FIXED: email is sent AFTER commit, wrapped in try-catch — failure does NOT affect the response
            if (!empty($target['email']) && !empty($target['full_name'])) {
                try {
                    $mail = new PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host       = SMTP_HOST;
                    $mail->SMTPAuth   = true;
                    $mail->Username   = SMTP_USER;
                    $mail->Password   = SMTP_PASS;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = SMTP_PORT;
                    $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
                    $mail->addAddress($target['email'], $target['full_name']);
                    $mail->isHTML(true);
                    $mail->Subject = 'Your Synctax Society Membership Has Been Approved';
                    $safeName = htmlspecialchars($target['full_name'], ENT_QUOTES, 'UTF-8');
                    $mail->Body = "
                        <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;
                                    border:1px solid #e0e0e0;border-radius:8px;'>
                          <h2 style='color:#1a73e8;margin-bottom:8px;'>Membership Approved!</h2>
                          <p>Hi <strong>{$safeName}</strong>,</p>
                          <p>Great news! Your registration for <strong>Synctax Society</strong> has been
                             approved. You can now log in and access your member dashboard.</p>
                          <p style='color:#5f6368;font-size:13px;'>
                            If you have any questions, feel free to contact us.</p>
                        </div>";
                    $mail->AltBody = "Hi {$target['full_name']}, your Synctax Society membership has been approved. You can now log in.";
                    $mail->send();
                } catch (Exception $e) {
                    // FIXED: log the error only — does NOT stop execution or affect API response
                    error_log('approve_member email error: ' . $mail->ErrorInfo);
                }
            }
        }

        // FIXED: API response is always clean JSON, unaffected by email outcome
        echo json_encode(['success' => $ok]);
        exit;

    // ── decline_member ────────────────────────────────────────
    case 'decline_member':
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit; }

        $declineReason = trim($data['reason'] ?? '');

        // FIXED: fetch email alongside full_name so we can notify the member
        $prev = $pdo->prepare("SELECT full_name, email FROM members WHERE id=? AND status='pending'");
        $prev->execute([$id]);
        $target = $prev->fetch();

        // FIXED: DB delete FIRST — this is the critical operation
        $stmt = $pdo->prepare("DELETE FROM members WHERE id=? AND status='pending'");
        $stmt->execute([$id]);
        $ok = $stmt->rowCount() > 0;

        if ($ok) {
            audit($pdo, 'decline_member', $id, $target['full_name'] ?? null, "Declined '{$target['full_name']}'. Reason: " . ($declineReason ?: 'None provided') . ".");

            // Send decline email with reason and re-register notice
            if (!empty($target['email']) && !empty($target['full_name'])) {
                try {
                    $mail = new PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host       = SMTP_HOST;
                    $mail->SMTPAuth   = true;
                    $mail->Username   = SMTP_USER;
                    $mail->Password   = SMTP_PASS;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = SMTP_PORT;
                    $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
                    $mail->addAddress($target['email'], $target['full_name']);
                    $mail->isHTML(true);
                    $mail->Subject = 'Your Synctax Society Registration Was Not Approved';
                    $safeName   = htmlspecialchars($target['full_name'], ENT_QUOTES, 'UTF-8');
                    $safeReason = $declineReason
                        ? htmlspecialchars($declineReason, ENT_QUOTES, 'UTF-8')
                        : 'No specific reason was provided.';
                    $mail->Body = "
                        <div style='font-family:Arial,sans-serif;max-width:520px;margin:auto;padding:28px;
                                    border:1px solid #e0e0e0;border-radius:8px;'>
                          <h2 style='color:#e53935;margin-bottom:8px;'>Registration Update</h2>
                          <p>Hi <strong>{$safeName}</strong>,</p>
                          <p>Unfortunately, your registration for <strong>Synctax Society</strong>
                             was not approved at this time.</p>
                          <div style='background:#fff4f4;border-left:4px solid #e53935;padding:12px 16px;
                                      border-radius:4px;margin:16px 0;'>
                            <strong style='font-size:13px;color:#991b1b;'>Reason:</strong>
                            <p style='margin:6px 0 0;font-size:14px;color:#374151;'>{$safeReason}</p>
                          </div>
                          <p style='color:#374151;'>You are welcome to <strong>re-register again</strong>
                             whenever you are ready. Please address the concern above before resubmitting.</p>
                          <p style='color:#5f6368;font-size:13px;margin-top:20px;'>
                            If you believe this was an error or have any questions, please contact us directly.</p>
                          <p style='color:#5f6368;font-size:13px;'>
                            Thank you for your interest in the Synctax Society.</p>
                        </div>";
                    $mail->AltBody = "Hi {$target['full_name']}, your Synctax Society registration was not approved.\n\nReason: {$safeReason}\n\nYou are welcome to re-register again whenever you are ready. Please address the concern above before resubmitting.\n\nThank you for your interest in the Synctax Society.";
                    $mail->send();
                } catch (Exception $e) {
                    error_log('decline_member email error: ' . $mail->ErrorInfo);
                }
            }
        }

        echo json_encode(['success' => $ok]);
        exit;

    // ── update_member ─────────────────────────────────────────
    case 'update_member':
        $id             = (int)($data['id']     ?? 0);
        $role           = $data['role']          ?? 'Member';
        $status         = $data['status']        ?? 'active';
        $inactiveReason = trim($data['inactive_reason'] ?? '');
        $inactiveDur    = $data['inactive_until'] ?? 'manual'; // '1day'|'1week'|'1month'|'manual'

        if ($id <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit; }
        if ($id === (int)($_SESSION['member_id'] ?? 0)) {
            echo json_encode(['success' => false, 'message' => 'You cannot modify your own account.']); exit;
        }
        if (!in_array($role, ['Admin', 'Moderator', 'Member'], true) || !in_array($status, ['active', 'inactive'], true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid role or status.']); exit;
        }

        // Compute inactive_until datetime
        $inactiveUntilVal = null;
        if ($status === 'inactive') {
            switch ($inactiveDur) {
                case '1day':   $inactiveUntilVal = date('Y-m-d H:i:s', strtotime('+1 day'));   break;
                case '1week':  $inactiveUntilVal = date('Y-m-d H:i:s', strtotime('+1 week'));  break;
                case '1month': $inactiveUntilVal = date('Y-m-d H:i:s', strtotime('+1 month')); break;
                default:       $inactiveUntilVal = null; // manual
            }
        }
        $reasonVal    = ($status === 'inactive' && $inactiveReason !== '') ? $inactiveReason : null;
        $setByVal     = ($status === 'inactive') ? (int)($_SESSION['member_id'] ?? 0) : null;

        $prevStmt = $pdo->prepare('SELECT full_name,role,status FROM members WHERE id=?');
        $prevStmt->execute([$id]);
        $prev = $prevStmt->fetch();

        $pdo->prepare(
            'UPDATE members SET role=?, status=?, inactive_reason=?, inactive_until=?, inactive_set_by=? WHERE id=?'
        )->execute([$role, $status, $reasonVal, $inactiveUntilVal, $setByVal, $id]);

        if ($prev) {
            $changes = [];
            if ($prev['role']   !== $role)   $changes[] = "role '{$prev['role']}' → '{$role}'";
            if ($prev['status'] !== $status) $changes[] = "status '{$prev['status']}' → '{$status}'";
            if ($status === 'inactive' && $reasonVal) $changes[] = "reason set";
            audit($pdo, 'update_member', $id, $prev['full_name'],
                $changes ? "Updated {$prev['full_name']}: " . implode(', ', $changes) . '.' : "No changes to {$prev['full_name']}.");
        }
        echo json_encode(['success' => true]);
        break;

    // ── reactivate_member ─────────────────────────────────────
    case 'reactivate_member':
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit; }
        $pdo->prepare(
            "UPDATE members SET status='active', inactive_reason=NULL, inactive_until=NULL, inactive_set_by=NULL WHERE id=?"
        )->execute([$id]);
        $nameStmt = $pdo->prepare('SELECT full_name FROM members WHERE id=?');
        $nameStmt->execute([$id]);
        $nm = $nameStmt->fetch();
        audit($pdo, 'reactivate_member', $id, $nm['full_name'] ?? '', "Manually reactivated '{$nm['full_name']}'.");
        echo json_encode(['success' => true]);
        break;

    // ── get_inactive_members ──────────────────────────────────
    case 'get_inactive_members':
        $stmt = $pdo->query("
            SELECT m.id, m.full_name, m.student_number, m.email, m.role, m.course,
                   m.year_level, m.section, m.id_image_path, m.created_at,
                   m.inactive_reason, m.inactive_until, m.inactive_set_by,
                   COALESCE(mp.total_points, 0) AS total_points,
                   s.full_name AS set_by_name
            FROM members m
            LEFT JOIN member_points mp ON mp.member_id = m.id
            LEFT JOIN members s ON s.id = m.inactive_set_by
            WHERE m.status = 'inactive' AND m.deleted_at IS NULL
            ORDER BY m.full_name ASC
        ");
        echo json_encode(['success' => true, 'members' => array_map(fn($r) => [
            'id'             => (int)$r['id'],
            'full_name'      => htmlspecialchars($r['full_name'],            ENT_QUOTES, 'UTF-8'),
            'student_number' => htmlspecialchars($r['student_number'] ?? '', ENT_QUOTES, 'UTF-8'),
            'email'          => htmlspecialchars($r['email'],                ENT_QUOTES, 'UTF-8'),
            'role'           => htmlspecialchars($r['role'],                 ENT_QUOTES, 'UTF-8'),
            'course'         => htmlspecialchars($r['course']      ?? '',    ENT_QUOTES, 'UTF-8'),
            'year_level'     => htmlspecialchars($r['year_level']  ?? '',    ENT_QUOTES, 'UTF-8'),
            'section'        => htmlspecialchars($r['section']     ?? '',    ENT_QUOTES, 'UTF-8'),
            'id_image_path'  => $r['id_image_path'] ?? null,
            'created_at'     => $r['created_at'],
            'inactive_reason'=> $r['inactive_reason'] ? htmlspecialchars($r['inactive_reason'], ENT_QUOTES, 'UTF-8') : null,
            'inactive_until' => $r['inactive_until'],
            'set_by_name'    => $r['set_by_name'] ? htmlspecialchars($r['set_by_name'], ENT_QUOTES, 'UTF-8') : null,
            'total_points'   => (int)$r['total_points'],
        ], $stmt->fetchAll())]);
        break;

    // ── get_renewal_queue ─────────────────────────────────────
    case 'get_renewal_queue':
        $stmt = $pdo->query("
            SELECT r.id, r.member_id, r.student_number, r.course, r.year_level, r.section,
                   r.id_image_path, r.status, r.points_snapshot, r.submitted_at,
                   m.full_name, m.email, m.role,
                   m.course AS old_course, m.year_level AS old_year_level,
                   m.section AS old_section, m.student_number AS old_student_number,
                   m.id_image_path AS old_id_image_path
            FROM member_renewals r
            JOIN members m ON m.id = r.member_id
            WHERE r.status = 'pending_admin'
            ORDER BY r.submitted_at ASC
        ");
        echo json_encode(['success' => true, 'renewals' => array_map(fn($r) => [
            'id'                  => (int)$r['id'],
            'member_id'           => (int)$r['member_id'],
            'full_name'           => htmlspecialchars($r['full_name'],         ENT_QUOTES, 'UTF-8'),
            'email'               => htmlspecialchars($r['email'],             ENT_QUOTES, 'UTF-8'),
            'role'                => htmlspecialchars($r['role'],              ENT_QUOTES, 'UTF-8'),
            'student_number'      => htmlspecialchars($r['student_number'],    ENT_QUOTES, 'UTF-8'),
            'course'              => htmlspecialchars($r['course'],            ENT_QUOTES, 'UTF-8'),
            'year_level'          => htmlspecialchars($r['year_level'],        ENT_QUOTES, 'UTF-8'),
            'section'             => htmlspecialchars($r['section'],           ENT_QUOTES, 'UTF-8'),
            'id_image_path'       => $r['id_image_path'] ?? null,
            'old_course'          => htmlspecialchars($r['old_course']         ?? '', ENT_QUOTES, 'UTF-8'),
            'old_year_level'      => htmlspecialchars($r['old_year_level']     ?? '', ENT_QUOTES, 'UTF-8'),
            'old_section'         => htmlspecialchars($r['old_section']        ?? '', ENT_QUOTES, 'UTF-8'),
            'old_student_number'  => htmlspecialchars($r['old_student_number'] ?? '', ENT_QUOTES, 'UTF-8'),
            'old_id_image_path'   => $r['old_id_image_path'] ?? null,
            'points_snapshot'     => (int)$r['points_snapshot'],
            'submitted_at'        => $r['submitted_at'],
        ], $stmt->fetchAll())]);
        break;

    // ── approve_renewal ───────────────────────────────────────
    case 'approve_renewal':
        $rid = (int)($data['id'] ?? 0);
        if ($rid <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid renewal ID.']); exit; }
        $rStmt = $pdo->prepare("SELECT * FROM member_renewals WHERE id=? AND status='pending_admin'");
        $rStmt->execute([$rid]);
        $ren = $rStmt->fetch();
        if (!$ren) { echo json_encode(['success' => false, 'message' => 'Renewal not found.']); exit; }

        $pdo->beginTransaction();
        try {
            // Update member data and reactivate
            $pdo->prepare("
                UPDATE members SET
                  status='active', course=?, year_level=?, section=?, student_number=?,
                  id_image_path=COALESCE(?,id_image_path),
                  inactive_reason=NULL, inactive_until=NULL, inactive_set_by=NULL
                WHERE id=?
            ")->execute([
                $ren['course'], $ren['year_level'], $ren['section'], $ren['student_number'],
                $ren['id_image_path'], $ren['member_id']
            ]);
            // Reset points (history is preserved in points_history, snapshot in renewal)
            $pdo->prepare("UPDATE member_points SET total_points=0 WHERE member_id=?")->execute([$ren['member_id']]);
            // Mark renewal approved
            $adminId = (int)($_SESSION['member_id'] ?? 0);
            $pdo->prepare("UPDATE member_renewals SET status='approved', reviewed_at=NOW(), reviewed_by=? WHERE id=?")
                ->execute([$adminId, $rid]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('approve_renewal tx failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Could not approve renewal.']); exit;
        }
        $nmStmt = $pdo->prepare('SELECT full_name FROM members WHERE id=?');
        $nmStmt->execute([$ren['member_id']]);
        $nm = $nmStmt->fetch();
        audit($pdo, 'approve_renewal', $ren['member_id'], $nm['full_name'] ?? '', "Approved membership renewal for '{$nm['full_name']}'.");
        echo json_encode(['success' => true]);
        break;

    // ── decline_renewal ───────────────────────────────────────
    case 'decline_renewal':
        $rid = (int)($data['id'] ?? 0);
        if ($rid <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid renewal ID.']); exit; }
        $adminId      = (int)($_SESSION['member_id'] ?? 0);
        $renewalReason = trim($data['reason'] ?? '');

        $pdo->prepare("UPDATE member_renewals SET status='declined', reviewed_at=NOW(), reviewed_by=? WHERE id=? AND status='pending_admin'")
            ->execute([$adminId, $rid]);

        $rStmt2 = $pdo->prepare(
            "SELECT m.full_name, m.email, r.member_id FROM member_renewals r JOIN members m ON m.id=r.member_id WHERE r.id=?"
        );
        $rStmt2->execute([$rid]);
        $row2 = $rStmt2->fetch();

        if ($row2) {
            audit($pdo, 'decline_renewal', $row2['member_id'], $row2['full_name'],
                "Declined membership renewal for '{$row2['full_name']}'. Reason: " . ($renewalReason ?: 'None provided') . ".");

            // Send decline email with reason and re-submit notice
            if (!empty($row2['email'])) {
                try {
                    $rMail = new PHPMailer(true);
                    $rMail->isSMTP();
                    $rMail->Host       = SMTP_HOST;
                    $rMail->SMTPAuth   = true;
                    $rMail->Username   = SMTP_USER;
                    $rMail->Password   = SMTP_PASS;
                    $rMail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $rMail->Port       = SMTP_PORT;
                    $rMail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
                    $rMail->addAddress($row2['email'], $row2['full_name']);
                    $rMail->isHTML(true);
                    $rMail->Subject = 'Your Synctax Society Renewal Was Not Approved';
                    $safeName2   = htmlspecialchars($row2['full_name'], ENT_QUOTES, 'UTF-8');
                    $safeReason2 = $renewalReason
                        ? htmlspecialchars($renewalReason, ENT_QUOTES, 'UTF-8')
                        : 'No specific reason was provided.';
                    $rMail->Body = "
                        <div style='font-family:Arial,sans-serif;max-width:520px;margin:auto;padding:28px;
                                    border:1px solid #e0e0e0;border-radius:8px;'>
                          <h2 style='color:#e53935;margin-bottom:8px;'>Membership Renewal Update</h2>
                          <p>Hi <strong>{$safeName2}</strong>,</p>
                          <p>Unfortunately, your membership renewal request for <strong>Synctax Society</strong>
                             was not approved at this time.</p>
                          <div style='background:#fff4f4;border-left:4px solid #e53935;padding:12px 16px;
                                      border-radius:4px;margin:16px 0;'>
                            <strong style='font-size:13px;color:#991b1b;'>Reason:</strong>
                            <p style='margin:6px 0 0;font-size:14px;color:#374151;'>{$safeReason2}</p>
                          </div>
                          <p style='color:#374151;'>You are welcome to <strong>re-submit your renewal</strong>
                             whenever you are ready. Please address the concern above before resubmitting.</p>
                          <p style='color:#5f6368;font-size:13px;margin-top:20px;'>
                            If you believe this was an error or have any questions, please contact us directly.</p>
                          <p style='color:#5f6368;font-size:13px;'>
                            Thank you — Synctax Society</p>
                        </div>";
                    $rMail->AltBody = "Hi {$row2['full_name']}, your Synctax Society renewal was not approved.\n\nReason: {$safeReason2}\n\nYou are welcome to re-submit your renewal whenever you are ready.\n\nThank you — Synctax Society";
                    $rMail->send();
                } catch (Exception $e) {
                    error_log('decline_renewal email error: ' . ($rMail->ErrorInfo ?? $e->getMessage()));
                }
            }
        }
        echo json_encode(['success' => true]);
        break;

    // ── delete_member ─────────────────────────────────────────
    case 'delete_member':
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit; }
        if ($id === (int)($_SESSION['member_id'] ?? 0)) {
            echo json_encode(['success' => false, 'message' => 'You cannot delete your own account.']); exit;
        }
        $prevStmt = $pdo->prepare('SELECT full_name FROM members WHERE id=? AND deleted_at IS NULL');
        $prevStmt->execute([$id]);
        $target = $prevStmt->fetch();
        if (!$target) { echo json_encode(['success' => false, 'message' => 'Member not found.']); exit; }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM member_points  WHERE member_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM points_history WHERE member_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM members        WHERE id=?")->execute([$id]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('delete_member hard-delete failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Could not delete member. Please try again.']);
            exit;
        }

        audit($pdo, 'delete_member', $id, $target['full_name'], "Permanently deleted member '{$target['full_name']}'.");
        echo json_encode(['success' => true, 'message' => 'Member permanently deleted.']);
        break;

    // ── get_audit_log ─────────────────────────────────────────
    case 'get_audit_log':
        $limit  = min((int)($data['limit'] ?? 50), 200);
        $offset = max((int)($data['offset'] ?? 0), 0);
        $stmt   = $pdo->prepare('SELECT id,admin_name,action,target_name,detail,ip,created_at FROM audit_log ORDER BY created_at DESC LIMIT ? OFFSET ?');
        $stmt->execute([$limit, $offset]);
        $total  = (int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
        echo json_encode(['success' => true, 'log' => $stmt->fetchAll(), 'total' => $total]);
        break;

    // ── get_security_log ──────────────────────────────────────
    case 'get_security_log':
        $limit  = min((int)($data['limit'] ?? 50), 200);
        $offset = max((int)($data['offset'] ?? 0), 0);
        $filter = $data['event'] ?? '';
        if ($filter) {
            $stmt  = $pdo->prepare('SELECT id,event,detail,email,ip,user_agent,device_fp,no_fp_flag,created_at FROM security_log WHERE event=? ORDER BY created_at DESC LIMIT ? OFFSET ?');
            $stmt->execute([$filter, $limit, $offset]);
            $cStmt = $pdo->prepare('SELECT COUNT(*) FROM security_log WHERE event=?');
            $cStmt->execute([$filter]);
            $total = (int)$cStmt->fetchColumn();
        } else {
            $stmt  = $pdo->prepare('SELECT id,event,detail,email,ip,user_agent,device_fp,no_fp_flag,created_at FROM security_log ORDER BY created_at DESC LIMIT ? OFFSET ?');
            $stmt->execute([$limit, $offset]);
            $total = (int)$pdo->query('SELECT COUNT(*) FROM security_log')->fetchColumn();
        }
        echo json_encode(['success' => true, 'log' => $stmt->fetchAll(), 'total' => $total]);
        break;

    // ── get_notifications ─────────────────────────────────────
    case 'get_notifications':
        $limit  = min((int)($data['limit'] ?? 20), 100);
        $offset = max((int)($data['offset'] ?? 0), 0);
        $stmt   = $pdo->prepare(
            'SELECT id,type,title,message,email,is_read,created_at
             FROM admin_notifications ORDER BY created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute([$limit, $offset]);
        $unread = (int)$pdo->query("SELECT COUNT(*) FROM admin_notifications WHERE is_read=0")->fetchColumn();
        $total  = (int)$pdo->query("SELECT COUNT(*) FROM admin_notifications")->fetchColumn();
        echo json_encode(['success' => true, 'notifications' => $stmt->fetchAll(), 'unread' => $unread, 'total' => $total]);
        break;

    // ── mark_notifications_read ───────────────────────────────
    case 'mark_notifications_read':
        $ids = $data['ids'] ?? [];
        if ($ids === 'all') {
            $pdo->query("UPDATE admin_notifications SET is_read=1");
        } elseif (is_array($ids) && count($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $pdo->prepare("UPDATE admin_notifications SET is_read=1 WHERE id IN ({$placeholders})")
                ->execute(array_map('intval', $ids));
        }
        echo json_encode(['success' => true]);
        break;

    // ── get_renewal_deadline ──────────────────────────────────
    // Returns the current renewal deadline and whether the auto-reset
    // has already been executed for this deadline.
    case 'get_renewal_deadline':
        try {
            $dsStmt = $pdo->prepare(
                "SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('renewal_deadline','annual_reset_executed_at')"
            );
            $dsStmt->execute();
            $rows = $dsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
            echo json_encode([
                'success'              => true,
                'renewal_deadline'     => $rows['renewal_deadline']     ?? null,
                'reset_executed_at'    => $rows['annual_reset_executed_at'] ?? null,
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Could not read deadline.']);
        }
        break;

    // ── set_renewal_deadline ──────────────────────────────────
    // Admin sets (or clears) the renewal deadline datetime.
    // Clearing it (value = '') disables the annual reset timer.
    case 'set_renewal_deadline':
        $rawDeadline = trim($data['deadline'] ?? '');
        $adminId     = (int)($_SESSION['member_id'] ?? 0);

        if ($rawDeadline !== '') {
            // Validate it is a real datetime
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $rawDeadline);
            if (!$dt) {
                // Try without seconds (from datetime-local input)
                $dt = DateTime::createFromFormat('Y-m-d\TH:i', $rawDeadline);
            }
            if (!$dt) {
                echo json_encode(['success' => false, 'message' => 'Invalid deadline format. Use YYYY-MM-DD HH:MM:SS.']);
                exit;
            }
            $deadlineVal = $dt->format('Y-m-d H:i:s');
        } else {
            $deadlineVal = null; // clear
        }

        try {
            // Use INSERT … ON DUPLICATE KEY UPDATE for upsert
            $pdo->prepare(
                "INSERT INTO system_settings (setting_key, setting_value, updated_by)
                 VALUES ('renewal_deadline', ?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)"
            )->execute([$deadlineVal, $adminId]);

            // When admin sets a new deadline, clear the executed_at so the
            // reset can fire again when this new deadline expires.
            $pdo->prepare(
                "INSERT INTO system_settings (setting_key, setting_value, updated_by)
                 VALUES ('annual_reset_executed_at', NULL, ?)
                 ON DUPLICATE KEY UPDATE setting_value = NULL, updated_by = VALUES(updated_by)"
            )->execute([$adminId]);

            audit($pdo, 'set_renewal_deadline', null, null,
                $deadlineVal
                    ? "Annual renewal deadline set to {$deadlineVal}."
                    : "Annual renewal deadline cleared."
            );

            echo json_encode(['success' => true, 'deadline' => $deadlineVal]);
        } catch (PDOException $e) {
            error_log('set_renewal_deadline error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Could not save deadline.']);
        }
        break;

    // ── trigger_annual_reset (lazy-trigger, also callable manually) ──
    // Called automatically on every admin page load (via get_renewal_deadline
    // check in manage-members.php) when NOW() >= renewal_deadline and the
    // reset has not yet been executed for this deadline cycle.
    //
    // What it does:
    //   1. Resets ALL member points to 0 immediately when the deadline hits.
    //   2. Sets all active Members (non-admin, non-moderator) to inactive
    //      with reason "Annual membership renewal required."
    //   3. Records the execution time so it only runs once per deadline.
    case 'trigger_annual_reset':
        try {
            // Re-read deadline to confirm it has actually passed and reset not yet run
            $checkStmt = $pdo->prepare(
                "SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('renewal_deadline','annual_reset_executed_at')"
            );
            $checkStmt->execute();
            $settings = $checkStmt->fetchAll(PDO::FETCH_KEY_PAIR);

            $deadline   = $settings['renewal_deadline']         ?? null;
            $executedAt = $settings['annual_reset_executed_at'] ?? null;

            if (!$deadline) {
                echo json_encode(['success' => false, 'message' => 'No deadline set.']);
                exit;
            }
            if (strtotime($deadline) > time()) {
                echo json_encode(['success' => false, 'message' => 'Deadline has not passed yet.']);
                exit;
            }
            if ($executedAt !== null) {
                echo json_encode(['success' => true, 'already_done' => true, 'executed_at' => $executedAt]);
                exit;
            }

            $nowStr = date('Y-m-d H:i:s');

            $pdo->beginTransaction();

            // 1. Reset all member points to 0
            $pdo->prepare("UPDATE member_points SET total_points = 0")->execute();

            // 2. Add a reset entry in points_history for every member so there's a record
            $pdo->prepare("
                INSERT INTO points_history (member_id, points, category, reason, assigned_by)
                SELECT id, 0, 'Annual Reset', 'Annual membership renewal deadline reached — points reset to 0.', 'System'
                FROM members
                WHERE role NOT IN ('Admin','Moderator','admin') AND deleted_at IS NULL
            ")->execute();

            // 3. Set all active regular members to inactive
            $pdo->prepare("
                UPDATE members
                SET status          = 'inactive',
                    inactive_reason = 'Annual membership renewal required. Please renew your membership to continue accessing the portal.',
                    inactive_until  = NULL,
                    inactive_set_by = NULL
                WHERE role   NOT IN ('Admin','Moderator','admin')
                  AND status = 'active'
                  AND deleted_at IS NULL
            ")->execute();

            // 4. Mark the reset as executed so it doesn't fire again this cycle
            $pdo->prepare(
                "INSERT INTO system_settings (setting_key, setting_value, updated_by)
                 VALUES ('annual_reset_executed_at', ?, NULL)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
            )->execute([$nowStr]);

            $pdo->commit();

            audit($pdo, 'annual_reset', null, null,
                "Annual reset executed at {$nowStr}. All member points reset to 0 and active members set to inactive."
            );

            echo json_encode(['success' => true, 'executed_at' => $nowStr]);

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('trigger_annual_reset error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Reset failed. Please try again.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action: ' . htmlspecialchars($action, ENT_QUOTES, 'UTF-8')]);
        break;
}