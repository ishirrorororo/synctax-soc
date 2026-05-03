<?php
// ============================================================
//  api/db.php
//  Single database bootstrap for the entire project.
//  Merged from: ads_panel/db.php + member_panel/config.php (db parts)
//
//  Provides:
//    $pdo        — PDO connection to `member` DB  (used by all api/ files)
//    db()        — mysqli singleton to `member` DB (used by member_panel/ files)
//    pdo_events()— PDO connection to `member_events` DB (lazy, cached)
//    ensureVerificationTable() — from member_panel/config.php
//    jsonResponse()            — from member_panel/config.php
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config.php';

date_default_timezone_set(APP_TIMEZONE);

// ── PDO — member DB (used by all api/ files & ads_panel) ─────

if (!isset($pdo)) {
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        // Try localhost fallback (XAMPP quirk with 127.0.0.1 vs localhost socket)
        try {
            $pdo = new PDO(
                'mysql:host=localhost;dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e2) {
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            $response = json_encode(['success' => false, 'message' => 'Database connection failed.']);
            if (ob_get_level() > 0) ob_end_clean();
            echo $response;
            exit;
        }
    }
}

// ── PDO factory — member_events DB (lazy, cached) ────────────
// Called by: api/events_api.php, api/member_events_api.php,
//            api/member_profile_api.php, api/registrants_api.php

function pdo_events(): PDO {
    static $pdo_ev = null;
    if ($pdo_ev !== null) return $pdo_ev;

    try {
        $pdo_ev = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_EVENTS_NAME . ';charset=' . DB_CHARSET,
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        // Try localhost fallback
        try {
            $pdo_ev = new PDO(
                'mysql:host=localhost;dbname=' . DB_EVENTS_NAME . ';charset=' . DB_CHARSET,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e2) {
            error_log('Events DB connection failed: ' . $e->getMessage());
            // Throw so callers that wrap in try/catch (e.g. member_profile_api.php)
            // can handle gracefully. Callers that need events DB will propagate the error.
            throw new PDOException('Secondary database connection failed: ' . $e2->getMessage());
        }
    }
    return $pdo_ev;
}

// ── mysqli singleton — member DB (used by member_panel/ files) ─
// Kept for backward compatibility with member_panel/*.php files
// that call db() directly. All new code should use $pdo instead.

function db(): mysqli {
    static $conn = null;
    if ($conn !== null) return $conn;

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    } catch (Exception $e) {
        // Try localhost fallback
        try {
            $conn = new mysqli('localhost', DB_USER, DB_PASS, DB_NAME);
        } catch (Exception $e2) {
            error_log('mysqli connection failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
            exit;
        }
    }
    $conn->set_charset(DB_CHARSET);
    return $conn;
}

// ── Helper: ensure verification_codes table exists ────────────
// Originally in member_panel/config.php. Used by account_center.php,
// change_password.php, and member_account_api.php.

function ensureVerificationTable(): void {
    $conn = db();
    $conn->query("
        CREATE TABLE IF NOT EXISTS verification_codes (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            user_id      INT NOT NULL,
            type         ENUM('email_change', 'password_change') NOT NULL,
            code         VARCHAR(255) NOT NULL,
            target_value VARCHAR(255) DEFAULT NULL,
            expires_at   DATETIME NOT NULL,
            attempts     INT DEFAULT 0,
            created_at   DATETIME NOT NULL,
            INDEX idx_user_id (user_id),
            INDEX idx_type    (type),
            INDEX idx_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

// ── Helper: unified JSON response (member_panel style) ────────
// Used by member_panel/ files that call jsonResponse() directly.
// The api/ files use their own inline echo + exit pattern, which is
// also fine — both are consistent with the response envelope.

if (!function_exists('jsonResponse')) {
    function jsonResponse(bool $success, string $message = '', array $data = []): never {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
        echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
        exit;
    }
}