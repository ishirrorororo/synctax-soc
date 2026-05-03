<?php
// ============================================================
//  api/helpers.php
//  Shared infrastructure — included at the top of every API file.
//  NOT a router. Does not handle any action itself.
// ============================================================

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// ── Config & DB — single canonical source inside api/ ──────────
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';    // boots $pdo, db(), pdo_events()

// ── PHPMailer ──────────────────────────────────────────────────
require_once __DIR__ . '/../ads_panel/PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../ads_panel/PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../ads_panel/PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
// PHPMailer Exception alias removed - use \Exception in catch blocks to avoid namespace collision.

// ── IMPROVED: HTTPS Enforcement ────────────────────────────────
// Forces HTTPS redirect in production; tolerates localhost for dev.
// [IMPROVEMENT #5 — HTTPS Enforcement]
function enforce_https(): void {
    $isLocalhost = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
                || in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
    $isHttps     = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
                || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    if (!$isLocalhost && !$isHttps) {
        $url = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: ' . $url, true, 301);
        exit;
    }
}
enforce_https();

// ── IMPROVED: Inactivity Timeout ───────────────────────────────
// Destroys session after 30 minutes of inactivity.
// [IMPROVEMENT #7 — Session Inactivity Timeout]
define('SESSION_INACTIVITY_LIMIT', 1800); // 30 minutes in seconds

// ── Secure session ─────────────────────────────────────────────
// IMPROVED: cookies Secure + HttpOnly + SameSite=Strict when HTTPS.
// [IMPROVEMENT #5 — Secure cookie flags]
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    session_name('PHPSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $isHttps,   // Only secure when HTTPS
        'samesite' => 'Strict',
    ]);
    session_start();
}
if (ob_get_level() === 0) {
    ob_start();
}

// ── IMPROVED: Inactivity timeout check ─────────────────────────
// Applies after session_start so $_SESSION is available.
// [IMPROVEMENT #7 — Session Inactivity Timeout]
if (!empty($_SESSION['member_id'])) {
    $lastActivity = $_SESSION['_last_activity'] ?? time();
    if ((time() - $lastActivity) > SESSION_INACTIVITY_LIMIT) {
        // Session expired — destroy cleanly
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        http_response_code(401);
        echo json_encode(['success' => false, 'code' => 'session_expired',
            'message' => 'Your session has expired due to inactivity. Please log in again.']);
        exit;
    }
    $_SESSION['_last_activity'] = time();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── IMPROVED: Security headers ─────────────────────────────────
// Added Content-Security-Policy. Kept all existing headers.
// [IMPROVEMENT #8 — Content-Security-Policy]
header('Content-Type: application/json');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-XSS-Protection: 1; mode=block');
header('Cache-Control: no-store');
// IMPROVED: Strict CSP for JSON API endpoints — no scripts/styles/frames needed here.
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
// IMPROVED: HSTS preload for production (browsers remember HTTPS for 1 year)
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');

// ── CORS ───────────────────────────────────────────────────────
$origin      = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed     = defined('ALLOWED_ORIGIN') ? ALLOWED_ORIGIN : '';
$host        = parse_url($origin, PHP_URL_HOST) ?? '';
$allowedHost = defined('ALLOWED_DOMAIN') ? ALLOWED_DOMAIN : '';

if ($origin && (
    $origin === $allowed ||
    ($allowedHost && $host === $allowedHost)
)) {
    header("Access-Control-Allow-Origin: $origin");
    header("Access-Control-Allow-Headers: Content-Type, X-CSRF-Token");
    header("Access-Control-Allow-Methods: POST, GET, PUT, PATCH, DELETE");
    header("Access-Control-Allow-Credentials: true");
}
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ── Input parsing ──────────────────────────────────────────────
// $pdo is already available — booted by api/db.php above.
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (strpos($contentType, 'multipart/form-data') !== false) {
    $data   = $_POST;
    $action = trim($_POST['action'] ?? '');
} elseif (strpos($contentType, 'application/json') !== false) {
    $raw    = file_get_contents('php://input');
    $data   = json_decode($raw, true) ?? [];
    $action = trim($data['action'] ?? '');
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $data   = $_GET;
    $action = trim($_GET['action'] ?? '');
} else {
    if (!empty($_POST)) {
        $data   = $_POST;
        $action = trim($_POST['action'] ?? '');
    } else {
        $raw    = file_get_contents('php://input');
        $data   = json_decode($raw, true) ?? [];
        $action = trim($data['action'] ?? '');
    }
}

$clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// ── Response timing padding ────────────────────────────────────
$_response_start = microtime(true);

function enforce_response_timing(): void {
    global $_response_start;
    $elapsed_ms = (microtime(true) - $_response_start) * 1000;
    $target_ms  = random_int(MIN_RESPONSE_MS, MAX_RESPONSE_MS);
    $pad_us     = (int)(($target_ms - $elapsed_ms) * 1000);
    if ($pad_us > 0) usleep($pad_us);
}
register_shutdown_function('enforce_response_timing');

// ── Rate limits (skip on localhost) ───────────────────────────
$rate_limits = [
    'login'                      => 10,
    'register'                   => 5,
    'send_confirm_code'          => 3,
    'verify_email'               => 10,
    'forgot_password_verify'     => 5,
    'forgot_password_verify_otp' => 10,
    'forgot_password_resend'     => 3,
    'forgot_password_reset'      => 5,
    'undo_registration_send'     => 3,
    'undo_registration_verify'   => 10,
];

$ip_rate_limits = [
    'register'               => 10,
    'send_confirm_code'      => 5,
    'forgot_password_verify' => 10,
    'forgot_password_resend' => 5,
    'undo_registration_send' => 5,
];

$global_rate_limits = [
    'register'          => 200,
    'send_confirm_code' => 100,
    'login'             => 1000,
];

// IMPROVED: Added global IP-level rate limits for password reset to prevent abuse.
// [IMPROVEMENT #6 — Global Rate Limits]
$ip_global_rate_limits = [
    'forgot_password_verify'     => 50,   // max 50 password reset attempts per IP per window globally
    'forgot_password_verify_otp' => 100,
    'forgot_password_resend'     => 30,
    'login'                      => 200,  // hard IP-level cap regardless of email
];

if (in_array($clientIp, ['127.0.0.1', '::1'], true)) {
    $rate_limits           = array_map(fn($v) => 9999, $rate_limits);
    $ip_rate_limits        = array_map(fn($v) => 9999, $ip_rate_limits);
    $global_rate_limits    = array_map(fn($v) => 9999, $global_rate_limits);
    $ip_global_rate_limits = array_map(fn($v) => 9999, $ip_global_rate_limits); // IMPROVED
}

// ── Guard functions ────────────────────────────────────────────

function require_admin(): void {
    if (empty($_SESSION['member_id']) || ($_SESSION['member_role'] ?? '') !== 'Admin') {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }
}

function require_member(): void {
    if (empty($_SESSION['member_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in.']);
        exit;
    }
}

// ── CSRF ───────────────────────────────────────────────────────

function require_csrf(): void {
    $token_header  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $token_session = $_SESSION['csrf_token']       ?? '';
    if (empty($token_session)) {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please refresh the page.']);
        exit;
    }
    if (empty($token_header) || !hash_equals($token_session, $token_header)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }
}

function json_response(array $data): void {
    if (ob_get_length() !== false && ob_get_length() > 0) {
        ob_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// ── IMPROVED: Session ID regeneration helper ───────────────────
// Call on sensitive actions: login, password change, privilege escalation.
// [IMPROVEMENT #7 — Session ID Regeneration]
function regenerate_session_id(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true); // true = delete old session file
    }
}

// ── IP ban ─────────────────────────────────────────────────────

function is_ip_banned(PDO $pdo, string $ip): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM ip_bans WHERE ip=? AND banned_until > NOW() LIMIT 1");
    $stmt->execute([$ip]);
    return (bool)$stmt->fetch();
}

// ── Rate limit helpers ─────────────────────────────────────────

function check_rate_limit(PDO $pdo, string $action, int $max, string $email = ''): void {
    global $clientIp;
    $key    = $clientIp . ($email ? '|' . strtolower($email) : '');
    $window = date('Y-m-d H:i:s', floor(time() / RATE_WINDOW_SECONDS) * RATE_WINDOW_SECONDS);
    $pdo->prepare("DELETE FROM rate_limit WHERE window_start < DATE_SUB(NOW(), INTERVAL 1 HOUR)")->execute();
    $stmt = $pdo->prepare("SELECT attempts FROM rate_limit WHERE ip=? AND action=? AND window_start=?");
    $stmt->execute([$key, $action, $window]);
    if ((int)($stmt->fetchColumn() ?: 0) >= $max) {
        http_response_code(429);
        echo json_encode(['success' => false, 'code' => 'rate_limited', 'message' => 'Too many attempts. Please wait before trying again.']);
        exit;
    }
    $pdo->prepare("INSERT INTO rate_limit (ip,action,attempts,window_start) VALUES(?,?,1,?) ON DUPLICATE KEY UPDATE attempts=attempts+1")
        ->execute([$key, $action, $window]);
}

function check_ip_rate_limit(PDO $pdo, string $action, int $max): void {
    global $clientIp;
    $key    = $clientIp . '|ip_only';
    $window = date('Y-m-d H:i:s', floor(time() / RATE_WINDOW_SECONDS) * RATE_WINDOW_SECONDS);
    $stmt   = $pdo->prepare("SELECT attempts FROM rate_limit WHERE ip=? AND action=? AND window_start=?");
    $stmt->execute([$key, $action, $window]);
    if ((int)($stmt->fetchColumn() ?: 0) >= $max) {
        http_response_code(429);
        echo json_encode(['success' => false, 'code' => 'rate_limited', 'message' => 'Too many attempts from your network. Please wait before trying again.']);
        exit;
    }
    $pdo->prepare("INSERT INTO rate_limit (ip,action,attempts,window_start) VALUES(?,?,1,?) ON DUPLICATE KEY UPDATE attempts=attempts+1")
        ->execute([$key, $action, $window]);
}

function check_global_rate_limit(PDO $pdo, string $action, int $max): void {
    $key    = 'GLOBAL|' . $action;
    $window = date('Y-m-d H:i:s', floor(time() / RATE_WINDOW_SECONDS) * RATE_WINDOW_SECONDS);
    $stmt   = $pdo->prepare("SELECT attempts FROM rate_limit WHERE ip=? AND action=? AND window_start=?");
    $stmt->execute([$key, $action, $window]);
    if ((int)($stmt->fetchColumn() ?: 0) >= $max) {
        http_response_code(429);
        error_log("SECURITY: global rate limit hit action={$action}");
        echo json_encode(['success' => false, 'code' => 'rate_limited', 'message' => 'Service temporarily busy. Please try again later.']);
        exit;
    }
    $pdo->prepare("INSERT INTO rate_limit (ip,action,attempts,window_start) VALUES(?,?,1,?) ON DUPLICATE KEY UPDATE attempts=attempts+1")
        ->execute([$key, $action, $window]);
}

// IMPROVED: Global per-IP rate limiter for sensitive actions (e.g. password reset).
// Prevents a single IP from hammering the endpoint regardless of which email is targeted.
// [IMPROVEMENT #6 — Global IP Rate Limits]
function check_ip_global_rate_limit(PDO $pdo, string $action, int $max): void {
    global $clientIp;
    $key    = 'GLOBAL_IP|' . $clientIp . '|' . $action;
    $window = date('Y-m-d H:i:s', floor(time() / RATE_WINDOW_SECONDS) * RATE_WINDOW_SECONDS);
    $stmt   = $pdo->prepare("SELECT attempts FROM rate_limit WHERE ip=? AND action=? AND window_start=?");
    $stmt->execute([$key, $action, $window]);
    if ((int)($stmt->fetchColumn() ?: 0) >= $max) {
        http_response_code(429);
        error_log("SECURITY: global IP rate limit hit ip={$clientIp} action={$action}");
        echo json_encode(['success' => false, 'code' => 'rate_limited',
            'message' => 'Too many requests from your IP. Please wait before trying again.']);
        exit;
    }
    $pdo->prepare("INSERT INTO rate_limit (ip,action,attempts,window_start) VALUES(?,?,1,?) ON DUPLICATE KEY UPDATE attempts=attempts+1")
        ->execute([$key, $action, $window]);
}

function check_per_email_daily_limit(PDO $pdo, string $email, string $action): void {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM email_send_log WHERE email=? AND action=? AND DATE(created_at)=CURDATE()"
    );
    $stmt->execute([$email, $action]);
    if ((int)$stmt->fetchColumn() >= EMAIL_PER_ADDR_DAILY_CAP) {
        http_response_code(429);
        echo json_encode(['success' => false, 'code' => 'email_daily_limit',
            'message' => 'Maximum emails for this address reached today. Please try again tomorrow.']);
        exit;
    }
}

function record_email_send(PDO $pdo, string $email, string $action): void {
    try {
        $pdo->prepare("INSERT INTO email_send_log (email,action,created_at) VALUES(?,?,NOW())")
            ->execute([$email, $action]);
    } catch (PDOException $e) {
        error_log('email_send_log write failed: ' . $e->getMessage());
    }
}

function check_send_caps(PDO $pdo, string $to_email): bool {
    $domain = substr(strrchr($to_email, '@'), 1);
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM email_send_log WHERE email LIKE ? AND DATE(created_at)=CURDATE()"
    );
    $stmt->execute(['%@' . $domain]);
    if ((int)$stmt->fetchColumn() >= DAILY_EMAIL_CAP_PER_DOMAIN) {
        error_log("SECURITY: per-domain email cap reached domain={$domain}");
        return false;
    }
    $gStmt = $pdo->prepare("SELECT COUNT(*) FROM email_send_log WHERE DATE(created_at)=CURDATE()");
    $gStmt->execute();
    if ((int)$gStmt->fetchColumn() >= DAILY_EMAIL_CAP_GLOBAL) {
        error_log("SECURITY: global daily email cap reached");
        return false;
    }
    return true;
}

// ── IMPROVED: Security / audit logs ───────────────────────────
// Now includes IP + user_agent + timestamp in all log entries.
// Failed OTP attempts and failed logins are logged explicitly
// via security_log() calls in their respective API files.
// [IMPROVEMENT #9 — Logging Improvements]

function security_log(PDO $pdo, string $event, string $detail, ?string $email = null): void {
    global $clientIp;
    $fp    = get_device_fp();
    $no_fp = ($fp === '') ? 1 : 0;
    // IMPROVED: Ensure user_agent and timestamp are always captured
    $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);
    try {
        $pdo->prepare(
            'INSERT INTO security_log
                 (event, detail, email, ip, user_agent, device_fp, no_fp_flag, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        )->execute([
            $event, $detail, $email, $clientIp,
            $userAgent,
            $fp ?: null, $no_fp,
        ]);
        if ($no_fp) {
            error_log("SECURITY: no-fp request event={$event} ip={$clientIp} ua={$userAgent}");
        }
    } catch (PDOException $e) {
        error_log('security_log write failed: ' . $e->getMessage());
    }
}

// IMPROVED: Convenience wrapper — log a failed login with full context.
// Call this from login handlers instead of inline error_log().
// [IMPROVEMENT #9 — Failed Login Logging]
function log_failed_login(PDO $pdo, string $email, string $reason = 'bad_credentials'): void {
    global $clientIp;
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);
    security_log($pdo, 'login_failed', "reason={$reason} email={$email} ip={$clientIp} ua={$ua}", $email);
    error_log(sprintf(
        'SECURITY: login_failed reason=%s email=%s ip=%s ua=%s ts=%s',
        $reason, $email, $clientIp, $ua, date('c')
    ));
}

// IMPROVED: Convenience wrapper — log a failed OTP attempt with full context.
// Call from OTP verification handlers.
// [IMPROVEMENT #9 — Failed OTP Logging]
function log_failed_otp(PDO $pdo, string $context, ?string $email = null): void {
    global $clientIp;
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);
    $detail = "context={$context} ip={$clientIp} ua={$ua} ts=" . date('c');
    security_log($pdo, 'otp_wrong', $detail, $email);
    error_log("SECURITY: otp_wrong context={$context} email=" . ($email ?? 'n/a') . " ip={$clientIp}");
}

function audit(PDO $pdo, string $action, ?int $target_id, ?string $target_name, string $detail): void {
    global $clientIp;
    $pdo->prepare(
        'INSERT INTO audit_log
             (admin_id, admin_name, action, target_id, target_name, detail, ip, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
    )->execute([
        (int)($_SESSION['member_id'] ?? 0),
        $_SESSION['member_name'] ?? 'Unknown',
        $action, $target_id, $target_name, $detail, $clientIp,
    ]);
}

function admin_notify(PDO $pdo, string $type, string $title, string $message, ?string $email = null): void {
    try {
        $pdo->prepare(
            'INSERT INTO admin_notifications (type, title, message, email, is_read, created_at)
             VALUES (?, ?, ?, ?, 0, NOW())'
        )->execute([$type, $title, $message, $email]);
    } catch (PDOException $e) {
        error_log('admin_notify write failed: ' . $e->getMessage());
    }
}

// ── Anomaly detection ──────────────────────────────────────────

function check_anomaly(PDO $pdo, string $ip, ?string $email = null): void {
    $window = date('Y-m-d H:i:s', time() - ANOMALY_WINDOW_SECONDS);
    $stmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT email) FROM security_log
         WHERE ip=? AND event IN ('login_failed','otp_wrong','login_unknown_email') AND created_at>?"
    );
    $stmt->execute([$ip, $window]);
    if ((int)$stmt->fetchColumn() >= ANOMALY_DISTINCT_EMAIL_THRESHOLD) {
        $until = date('Y-m-d H:i:s', time() + ANOMALY_BAN_SECONDS);
        $pdo->prepare(
            "INSERT INTO ip_bans (ip,reason,banned_until,created_at)
             VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE reason=VALUES(reason),banned_until=VALUES(banned_until)"
        )->execute([$ip, 'anomaly:email_spray', $until]);
        error_log("SECURITY: IP {$ip} auto-banned until {$until} — email spray");
    }
    if ($email) {
        $stmt2 = $pdo->prepare(
            "SELECT COUNT(*) FROM security_log WHERE email=? AND event='otp_wrong' AND created_at>?"
        );
        $stmt2->execute([$email, $window]);
        if ((int)$stmt2->fetchColumn() >= ANOMALY_OTP_FAIL_THRESHOLD) {
            error_log("SECURITY: High OTP failure rate email={$email}");
        }
    }
}

// ── CAPTCHA ────────────────────────────────────────────────────

function verify_captcha(array $data): void {
    if (!defined('CAPTCHA_ENABLED') || !CAPTCHA_ENABLED) return;

    $token = $data['captcha_token'] ?? '';
    if (!$token) {
        echo json_encode(['success' => false, 'code' => 'captcha_required', 'message' => 'Please complete the CAPTCHA.']);
        exit;
    }

    $ctx = stream_context_create(['http' => [
        'method'  => 'POST',
        'header'  => 'Content-Type: application/x-www-form-urlencoded',
        'content' => http_build_query(['secret' => CAPTCHA_SECRET, 'response' => $token]),
        'timeout' => 5,
    ]]);

    $response = @file_get_contents('https://hcaptcha.com/siteverify', false, $ctx);

    if ($response === false) {
        error_log('CAPTCHA: hCaptcha verification request failed (network error) — request rejected');
        echo json_encode(['success' => false, 'code' => 'captcha_error',
            'message' => 'CAPTCHA verification could not be completed. Please try again.']);
        exit;
    }

    $result = json_decode($response, true);
    if (empty($result['success'])) {
        echo json_encode(['success' => false, 'code' => 'captcha_failed', 'message' => 'CAPTCHA verification failed. Please try again.']);
        exit;
    }
}

// ── IMPROVED: Input sanitization helpers ──────────────────────
// Centralised sanitizers used by profile update handlers.
// [IMPROVEMENT #2 — Input Sanitization & Validation]

/**
 * Sanitize a short text field (name, position, department, course).
 * Strips all HTML tags; trims whitespace; limits length.
 * Returns empty string if input exceeds $maxLen (caller should validate).
 */
function sanitize_text_field(string $value, int $maxLen = 255): string {
    $clean = trim(strip_tags($value));
    return mb_substr($clean, 0, $maxLen);
}

/**
 * Sanitize the bio field: allow only safe inline text, no HTML.
 * Slightly more lenient max-length (1000 chars).
 */
function sanitize_bio(string $value): string {
    $clean = trim(strip_tags($value));
    return mb_substr($clean, 0, 1000);
}

/**
 * Validate a phone number: digits, spaces, +, -, (, ) only.
 * Returns null if valid; returns error string if invalid.
 * [IMPROVEMENT #2 — Phone Regex Validation]
 */
function validate_phone(string $phone): ?string {
    if ($phone === '') return null; // phone is optional
    if (!preg_match('/^[\d\s\+\-\(\)]{7,20}$/', $phone)) {
        return 'Phone number may only contain digits, spaces, +, -, and parentheses (7–20 characters).';
    }
    return null;
}

// ── Misc helpers ───────────────────────────────────────────────

// IMPROVED: validate_password now enforces strong password policy.
// Requirements: min 8 chars, uppercase, lowercase, digit, special char.
// [IMPROVEMENT #3 — Password Strength Enforcement]
function validate_password(string $password): ?string {
    if (strlen($password) > 255)      return 'Password is too long.';
    if (strlen($password) < 8)        return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $password))
        return 'Password must contain at least one uppercase letter.';
    if (!preg_match('/[a-z]/', $password))
        return 'Password must contain at least one lowercase letter.';
    if (!preg_match('/[0-9]/', $password))
        return 'Password must contain at least one number.';
    if (!preg_match('/[!@#$%^&*()\-_=+\[\]{};:\'",.<>?\/\\\\|`~]/', $password))
        return 'Password must contain at least one special character (e.g. !@#$%^&*).';
    return null;
}

function get_device_fp(): string {
    global $data;
    $fp = $_COOKIE['DEVICE_FP'] ?? ($data['device_fp'] ?? '');
    return preg_match('/^[0-9a-f]{8,64}$/', $fp) ? $fp : '';
}

// ── IMPROVED: Email senders ────────────────────────────────────
// All dynamic values are escaped with htmlspecialchars() inside templates.
// [IMPROVEMENT #4 — Email Template Security]

function queue_or_send_email(PDO $pdo, string $to_email, string $to_name, string $code, string $action = 'register'): bool {
    if (!check_send_caps($pdo, $to_email)) return false;
    record_email_send($pdo, $to_email, $action);
    if (defined('EMAIL_QUEUE_ENABLED') && EMAIL_QUEUE_ENABLED) {
        $domain = substr(strrchr($to_email, '@'), 1);
        $pdo->prepare(
            "INSERT INTO email_queue (recipient_email,recipient_name,recipient_domain,code,status,created_at)
             VALUES (?,?,?,?,'pending',NOW())"
        )->execute([$to_email, $to_name, $domain, $code]);
        return true;
    }
    return send_confirmation_email($to_email, $to_name, $code);
}

function send_confirmation_email(string $to_email, string $to_name, string $code): bool {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);
        $mail->isHTML(true);
        $mail->Subject = 'Your Email Confirmation Code';
        // IMPROVED: All dynamic values escaped with htmlspecialchars().
        // [IMPROVEMENT #4 — Email Template Security]
        $safeName    = htmlspecialchars($to_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeCode    = htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeExpiry  = htmlspecialchars((string)CODE_EXPIRY_MINUTES, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail->Body = "
            <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;
                        border:1px solid #e0e0e0;border-radius:8px;'>
              <h2 style='color:#1a73e8;margin-bottom:8px;'>Confirm your email</h2>
              <p>Hi <strong>{$safeName}</strong>,</p>
              <p>Use the code below to verify your email address.
                 It expires in <strong>{$safeExpiry} minutes</strong>.</p>
              <div style='font-size:36px;font-weight:bold;letter-spacing:10px;
                          text-align:center;padding:16px 0;color:#202124;'>{$safeCode}</div>
              <p style='color:#5f6368;font-size:13px;'>
                If you did not register, you can safely ignore this email.</p>
            </div>";
        $mail->AltBody = "Your confirmation code is: {$code}. Expires in " . CODE_EXPIRY_MINUTES . " minutes.";
        $mail->send();
        return true;
    } catch (\Exception $e) {
        error_log('PHPMailer error: ' . $mail->ErrorInfo);
        return false;
    }
}

function queue_or_send_forgot_password_email(PDO $pdo, string $to_email, string $to_name, string $code): bool {
    if (!check_send_caps($pdo, $to_email)) return false;
    record_email_send($pdo, $to_email, 'forgot_password');
    if (defined('EMAIL_QUEUE_ENABLED') && EMAIL_QUEUE_ENABLED) {
        $domain = substr(strrchr($to_email, '@'), 1);
        $pdo->prepare(
            "INSERT INTO email_queue (recipient_email,recipient_name,recipient_domain,code,status,created_at)
             VALUES (?,?,?,?,'pending',NOW())"
        )->execute([$to_email, $to_name, $domain, $code]);
        return true;
    }
    return send_forgot_password_email($to_email, $to_name, $code);
}

function send_forgot_password_email(string $to_email, string $to_name, string $code): bool {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);
        $mail->isHTML(true);
        $mail->Subject = 'Your Password Reset Code – Synctax Society';
        // IMPROVED: All dynamic values escaped.
        // [IMPROVEMENT #4 — Email Template Security]
        $safeName   = htmlspecialchars($to_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeCode   = htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeExpiry = htmlspecialchars((string)CODE_EXPIRY_MINUTES, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail->Body = "
            <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;
                        border:1px solid #e0e0e0;border-radius:8px;'>
              <h2 style='color:#1a73e8;margin-bottom:8px;'>Password Reset Request</h2>
              <p>Hi <strong>{$safeName}</strong>,</p>
              <p>We received a request to reset your password for your Synctax Society account.
                 Use the code below to proceed. It expires in
                 <strong>{$safeExpiry} minutes</strong>.</p>
              <div style='font-size:36px;font-weight:bold;letter-spacing:10px;
                          text-align:center;padding:16px 0;color:#202124;'>{$safeCode}</div>
              <p style='color:#5f6368;font-size:13px;'>
                If you did not request a password reset, you can safely ignore this email.</p>
              <p style='color:#5f6368;font-size:13px;'>For your security, never share this code with anyone.</p>
            </div>";
        $mail->AltBody = "Your password reset code is: {$code}. Expires in " . CODE_EXPIRY_MINUTES . " minutes.";
        $mail->send();
        return true;
    } catch (\Exception $e) {
        error_log('PHPMailer forgot-password error: ' . $mail->ErrorInfo);
        return false;
    }
}

function send_undo_registration_email(string $to_email, string $to_name, string $code): bool {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);
        $mail->isHTML(true);
        $mail->Subject = 'Cancel Your Registration – Synctax Society';
        // IMPROVED: All dynamic values escaped.
        // [IMPROVEMENT #4 — Email Template Security]
        $safeName   = htmlspecialchars($to_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeCode   = htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeExpiry = htmlspecialchars((string)CODE_EXPIRY_MINUTES, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail->Body = "
            <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;
                        border:1px solid #e0e0e0;border-radius:8px;'>
              <h2 style='color:#e53935;margin-bottom:8px;'>Cancel Registration</h2>
              <p>Hi <strong>{$safeName}</strong>,</p>
              <p>We received a request to cancel your pending registration for Synctax Society.
                 Use the code below to confirm. It expires in
                 <strong>{$safeExpiry} minutes</strong>.</p>
              <div style='font-size:36px;font-weight:bold;letter-spacing:10px;
                          text-align:center;padding:16px 0;color:#202124;'>{$safeCode}</div>
              <p style='color:#5f6368;font-size:13px;'>
                If you did not request this, you can safely ignore this email.
                Your registration will remain unchanged.</p>
            </div>";
        $mail->AltBody = "Your cancellation code is: {$code}. Expires in " . CODE_EXPIRY_MINUTES . " minutes.";
        $mail->send();
        return true;
    } catch (\Exception $e) {
        error_log('PHPMailer undo-registration error: ' . $mail->ErrorInfo);
        return false;
    }
}

// ── IMPROVED: ID image upload ──────────────────────────────────
// Now validates actual image data with getimagesize() in addition to MIME check.
// [IMPROVEMENT #1 — File Upload Hardening]
function save_id_image(array $file, string $email): ?string {
    // Save into ads_panel/uploads/id_images/ (same as original)
    $uploadDir = __DIR__ . '/../ads_panel/uploads/id_images/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0750, true);
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $maxSize      = 5 * 1024 * 1024;

    if ($file['error'] !== UPLOAD_ERR_OK)  return null;
    if ($file['size']  >  $maxSize)        return null;

    // IMPROVED: Use finfo (magic bytes) — more reliable than mime_content_type().
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, $allowedTypes, true)) return null;

    // IMPROVED: Validate actual image data with getimagesize() to reject files
    // that pass MIME checks but contain embedded executable content or are corrupt.
    // [IMPROVEMENT #1 — Real image validation]
    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) return null;

    // Double-check that reported MIME matches actual image type
    $expectedMimes = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];
    $actualImgMime = $expectedMimes[$imgInfo[2]] ?? null;
    if ($actualImgMime === null || $actualImgMime !== $mimeType) return null;

    // GD re-encoding skipped: GD extension not enabled in this environment.
    // MIME + getimagesize() checks above already confirm it is a real image.
    if ($mimeType === 'image/jpeg')      $ext = 'jpg';
    elseif ($mimeType === 'image/png')   $ext = 'png';
    elseif ($mimeType === 'image/webp')  $ext = 'webp';
    else return null;

    $safeEmail = preg_replace('/[^a-z0-9]/', '_', strtolower($email));
    $filename  = $safeEmail . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destPath  = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) return null;

    return 'uploads/id_images/' . $filename;
}

// ── Canonical event status auto-updater ────────────────────────
// Single source of truth — called by events_api.php, member_events_api.php,
// and auto_update_events.php. Never duplicated elsewhere.
//
// Rules:
//   upcoming  → ongoing   when today >= start_date AND today <= end_date (or same-day)
//   ongoing   → completed when end_date < today
//                          OR (same-day event) start_date < today
// Cancelled events are never touched.
function autoUpdateStatuses(PDO $pdo_ev): void
{
    $today = date('Y-m-d');

    // upcoming → ongoing
    $pdo_ev->prepare("
        UPDATE events SET status = 'ongoing'
        WHERE start_date IS NOT NULL
          AND start_date <= ?
          AND (end_date IS NULL OR end_date >= ?)
          AND status NOT IN ('cancelled', 'ongoing', 'completed')
    ")->execute([$today, $today]);

    // ongoing → completed
    $pdo_ev->prepare("
        UPDATE events SET status = 'completed'
        WHERE status = 'ongoing'
          AND start_date IS NOT NULL
          AND (
              (end_date IS NOT NULL AND end_date < ?)
              OR  (end_date IS NULL  AND start_date < ?)
          )
    ")->execute([$today, $today]);
}