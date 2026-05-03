<?php
// ═══════════════════════════════════════════════════════════════
//  verify_email.php
//  Handles email change token clicks from verification emails.
//  User does NOT need to be logged in — the token is self-contained.
// ═══════════════════════════════════════════════════════════════

declare(strict_types=1);

// Start session so we can set a flash message and redirect
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Helpers ─────────────────────────────────────────────────────
function renderResult(bool $success, string $title, string $message, string $redirect = ''): void
{
    $color   = $success ? '#4ade80' : '#f87171';
    $icon    = $success ? '✓' : '✗';
    $btnText = $success ? 'Go to Login' : 'Try Again';
    $btnHref = $redirect ?: '../log_in.php';
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width,initial-scale=1">
      <title><?= htmlspecialchars($title) ?> – Synctax Society</title>
      <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{background:#0e0a1a;font-family:Inter,Arial,sans-serif;min-height:100vh;
             display:flex;align-items:center;justify-content:center;padding:24px;}
        .card{background:#1a1025;border:1px solid rgba(168,85,247,0.25);border-radius:20px;
              padding:48px 40px;max-width:460px;width:100%;text-align:center;
              box-shadow:0 24px 80px rgba(0,0,0,0.5);}
        .icon{width:72px;height:72px;border-radius:50%;margin:0 auto 24px;
              display:flex;align-items:center;justify-content:center;
              font-size:32px;font-weight:900;color:#fff;
              background:<?= $success ? 'linear-gradient(135deg,#16a34a,#4ade80)' : 'linear-gradient(135deg,#dc2626,#f87171)' ?>;}
        h1{font-size:1.6rem;font-weight:800;color:#fff;margin-bottom:12px;}
        p{font-size:0.9rem;color:#9ca3af;line-height:1.6;margin-bottom:28px;}
        a{display:inline-block;background:linear-gradient(135deg,#7c3aed,#a855f7);
          color:#fff;text-decoration:none;font-weight:700;font-size:0.9rem;
          padding:12px 30px;border-radius:999px;transition:opacity 0.15s;}
        a:hover{opacity:0.85;}
        .brand{margin-bottom:32px;}
        .brand-name{font-size:1.1rem;font-weight:900;color:#fff;letter-spacing:-0.3px;}
        .brand-sub{font-size:0.72rem;color:#6b7280;margin-top:2px;}
      </style>
    </head>
    <body>
      <div class="card">
        <div class="brand">
          <div class="brand-name">Synctax Society</div>
          <div class="brand-sub">Admin Panel</div>
        </div>
        <div class="icon"><?= $icon ?></div>
        <h1><?= htmlspecialchars($title) ?></h1>
        <p><?= nl2br(htmlspecialchars($message)) ?></p>
        <a href="<?= htmlspecialchars($btnHref) ?>"><?= htmlspecialchars($btnText) ?></a>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// ── DB connection ────────────────────────────────────────────────
try {
    $pdo = new PDO('mysql:host=localhost;dbname=member;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException) {
    renderResult(false, 'Server Error', "We couldn't connect to the database.\nPlease try again later.");
}

// ── Validate token parameter ─────────────────────────────────────
$rawToken = trim($_GET['token'] ?? '');

if (!$rawToken || strlen($rawToken) !== 64 || !ctype_xdigit($rawToken)) {
    renderResult(false, 'Invalid Link', "This verification link is invalid or has already been used.\nPlease request a new one from your profile settings.");
}

$tokenHash = hash('sha256', $rawToken);

// ── Look up the request ──────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT id, user_id, new_email, expires_at
    FROM   email_change_requests
    WHERE  token_hash = ?
");
$stmt->execute([$tokenHash]);
$request = $stmt->fetch();

if (!$request) {
    renderResult(false, 'Link Not Found', "This verification link is invalid or has already been used.\nPlease request a new one from your profile settings.");
}

// ── Check expiry ─────────────────────────────────────────────────
if (strtotime($request['expires_at']) < time()) {
    // Clean up expired record
    $pdo->prepare("DELETE FROM email_change_requests WHERE id = ?")->execute([$request['id']]);
    renderResult(false, 'Link Expired', "This verification link expired at " . date('g:i A', strtotime($request['expires_at'])) . ".\nPlease go back to your profile settings and request a new one.");
}

// ── Check the new email isn't already taken (race condition guard) ─
$conflict = $pdo->prepare("SELECT id FROM members WHERE email = ? AND id != ?");
$conflict->execute([$request['new_email'], $request['user_id']]);
if ($conflict->fetch()) {
    $pdo->prepare("DELETE FROM email_change_requests WHERE id = ?")->execute([$request['id']]);
    renderResult(false, 'Email Unavailable', "The email address " . $request['new_email'] . " is already in use.\nPlease choose a different address.");
}

// ── Apply the change ─────────────────────────────────────────────
try {
    $pdo->beginTransaction();

    $pdo->prepare("UPDATE members SET email = ? WHERE id = ?")
        ->execute([$request['new_email'], $request['user_id']]);

    $pdo->prepare("DELETE FROM email_change_requests WHERE id = ?")
        ->execute([$request['id']]);

    // Audit log
    $nameRow = $pdo->prepare("SELECT full_name FROM members WHERE id = ?");
    $nameRow->execute([$request['user_id']]);
    $memberName = $nameRow->fetchColumn() ?: '';

    $pdo->prepare("
        INSERT INTO audit_log (admin_id, admin_name, action, ip)
        VALUES (?, ?, 'email_changed_via_link', ?)
    ")->execute([$request['user_id'], $memberName, $_SERVER['REMOTE_ADDR'] ?? null]);

    $pdo->commit();

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('[verify_email] DB error: ' . $e->getMessage());
    renderResult(false, 'Server Error', "An error occurred while updating your email.\nPlease try again or contact support.");
}

// ── Success ──────────────────────────────────────────────────────
renderResult(
    true,
    'Email Verified!',
    "Your email address has been successfully updated to:\n{$request['new_email']}\n\nPlease log in with your new email address.",
    '../log_in.php'
);
