<?php
// ============================================================
//  api/config.php
//  Single source of truth for ALL configuration.
//  Merged from: ads_panel/config.php + member_panel/config.php
//
//  Keep this file OUT of version control (.gitignore it).
//  Both ads_panel/ and member_panel/ files now point here.
// ============================================================

// ── DATABASE — main (member) ──────────────────────────────────
define('DB_HOST',    '127.0.0.1');
define('DB_NAME',    'member');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── DATABASE — events (member_events) ────────────────────────
// Kept as a named constant so every api file that opens
// a second PDO connection can reference it from one place.
define('DB_EVENTS_NAME', 'member');

// ── SMTP / EMAIL ──────────────────────────────────────────────
define('SMTP_HOST',      'smtp.gmail.com');
define('SMTP_PORT',      587);
define('SMTP_USER',      'aocampo@kld.edu.ph');
define('SMTP_PASS',      'fotz jhzt bfqy uweu');   // 16-char Gmail App Password
define('SMTP_FROM',      SMTP_USER);
define('SMTP_FROM_NAME', 'Allison Ocampo');

// ── AVATAR / FILE UPLOADS ─────────────────────────────────────
// Canonical paths used by member_panel and api avatar handlers.
// __DIR__ resolves to the api/ folder at runtime.
define('AVATAR_UPLOAD_DIR', __DIR__ . '/../ads_panel/uploads/avatars/');
define('AVATAR_UPLOAD_URL', 'uploads/avatars/');
define('AVATAR_MAX_SIZE',   2 * 1024 * 1024);   // 2 MB

// ── APP SETTINGS ──────────────────────────────────────────────
define('CODE_EXPIRY_MINUTES',     15);
define('RATE_WINDOW_SECONDS',     15 * 60);
define('OTP_MAX_ATTEMPTS',         5);
define('OTP_BLOCK_SECONDS',       15 * 60);
define('RESEND_COOLDOWN_SECONDS', 60);
define('LOGIN_LOCK_SECONDS',      15 * 60);
define('MAX_LOGIN_ATTEMPTS',       5);
if (!defined('SESSION_TIMEOUT_SECONDS')) {
    define('SESSION_TIMEOUT_SECONDS', 2 * 60 * 60);
}

// ── RESPONSE TIMING PADDING ───────────────────────────────────
// Pads all sensitive endpoints to a random window to defeat
// statistical timing attacks. Values are in milliseconds.
define('MIN_RESPONSE_MS', 400);
define('MAX_RESPONSE_MS', 700);

// ── CAPTCHA (hCaptcha) ────────────────────────────────────────
define('CAPTCHA_ENABLED', true);
define('CAPTCHA_SECRET',  '0x0000000000000000000000000000000000000000'); // test secret
define('CAPTCHA_SITEKEY', '10000000-ffff-ffff-ffff-000000000001');       // test sitekey

// ── EMAIL ABUSE PREVENTION ────────────────────────────────────
define('DAILY_EMAIL_CAP_PER_DOMAIN', 50);
define('DAILY_EMAIL_CAP_GLOBAL',    500);
define('EMAIL_QUEUE_ENABLED',       false);
define('EMAIL_PER_ADDR_DAILY_CAP',   5);

// ── ANOMALY DETECTION ─────────────────────────────────────────
define('ANOMALY_WINDOW_SECONDS',           15 * 60);
define('ANOMALY_DISTINCT_EMAIL_THRESHOLD', 10);
define('ANOMALY_OTP_FAIL_THRESHOLD',        8);
define('ANOMALY_BAN_SECONDS',              60 * 60);

// ── TIMEZONE ──────────────────────────────────────────────────
define('APP_TIMEZONE', 'Asia/Manila');

// ── CORS / DOMAIN ─────────────────────────────────────────────
define('ALLOWED_ORIGIN', 'http://localhost');
define('ALLOWED_DOMAIN', 'localhost');

// ── EMAIL DOMAIN RESTRICTION ──────────────────────────────────
define('ALLOWED_EMAIL_DOMAIN', 'kld.edu.ph');