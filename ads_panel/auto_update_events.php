<?php
// ============================================================
//  ads_panel/auto_update_events.php
//  Intended to be called by a cron job (e.g. once per day).
//  Delegates entirely to the canonical autoUpdateStatuses()
//  in api/helpers.php — no logic lives here.
// ============================================================

require_once __DIR__ . '/../api/helpers.php';

try {
    $pdo_ev = pdo_events();
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Events DB connection failed.']);
    exit;
}

autoUpdateStatuses($pdo_ev);

echo json_encode(['success' => true]);
