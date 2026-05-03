<?php require_once __DIR__ . '/member_guard.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events - Synctax Society</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
<?php
$csrf  = htmlspecialchars($_SESSION['csrf_token']  ?? '', ENT_QUOTES, 'UTF-8');
$role  = htmlspecialchars($_SESSION['member_role'] ?? '', ENT_QUOTES, 'UTF-8');
$name  = htmlspecialchars($_SESSION['member_name'] ?? '', ENT_QUOTES, 'UTF-8');

// Generate initials from the RAW session value (before escaping)
$initials = implode('', array_map(
    fn($w) => strtoupper($w[0]),
    array_filter(explode(' ', trim($_SESSION['member_name'] ?? '')))
));
$initials = htmlspecialchars($initials ?: 'ME', ENT_QUOTES, 'UTF-8');

// Fetch real points from DB
require_once __DIR__ . '/../api/db.php';
$member_points_display = '0 pts';
if (!empty($_SESSION['member_id'])) {
    $stmt = $pdo->prepare('SELECT COALESCE(mp.total_points, m.points, 0) AS pts
                           FROM members m
                           LEFT JOIN member_points mp ON mp.member_id = m.id
                           WHERE m.id = ? LIMIT 1');
    $stmt->execute([$_SESSION['member_id']]);
    $pts = $stmt->fetchColumn();
    $member_points_display = number_format((int)($pts ?? 0)) . ' pts';
}
?>
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $role ?>">
    <meta name="member-name" content="<?= $name ?>">

    <style>
        /* ── Stats strip ── */
        .events-stats-strip {
            display: grid; grid-template-columns: repeat(4, 1fr);
            gap: 13px; margin-bottom: 24px;
        }

        .events-stats-strip .stat-card { height: auto; flex-direction: column; align-items: flex-start; gap: 5px; padding: 15px 16px; }
        .events-stats-strip .stat-card {
            border-radius: 16px;
            border: 1px solid var(--color-border);
            position: relative;
            overflow: hidden;
            transition: all 0.25s ease;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            background: rgba(14, 10, 26, 0.15) !important;
        }
        .events-stats-strip .stat-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 2px;
            border-radius: 16px 16px 0 0;
        }
        .events-stats-strip .stat-card:hover {
            transform: translateY(-4px);
            border-color: var(--color-border-hover);
            box-shadow: 0 0 30px rgba(168,85,247,0.15), 0 8px 30px rgba(0,0,0,0.3);
        }

        /* Card 1 — Total Events (purple) */
        .events-stats-strip .stat-card:nth-child(1) {
            background: linear-gradient(135deg, rgba(168,85,247,0.08), rgba(168,85,247,0.05));
        }
        .events-stats-strip .stat-card:nth-child(1)::before {
            background: linear-gradient(90deg, #a855f7, #7c3aed);
        }

        /* Card 2 — Registered (green) */
        .events-stats-strip .stat-card:nth-child(2) {
            background: linear-gradient(135deg, rgba(52,211,153,0.08), rgba(168,85,247,0.05));
        }
        .events-stats-strip .stat-card:nth-child(2)::before {
            background: linear-gradient(90deg, #34d399, #10b981);
        }

        /* Card 3 — Available Pts (yellow) */
        .events-stats-strip .stat-card:nth-child(3) {
            background: linear-gradient(135deg, rgba(234,179,8,0.08), rgba(168,85,247,0.05));
        }
        .events-stats-strip .stat-card:nth-child(3)::before {
            background: linear-gradient(90deg, #eab308, #f59e0b);
        }

        /* Card 4 — Total Spots (blue) */
        .events-stats-strip .stat-card:nth-child(4) {
            background: linear-gradient(135deg, rgba(96,165,250,0.08), rgba(168,85,247,0.05));
        }
        .events-stats-strip .stat-card:nth-child(4)::before {
            background: linear-gradient(90deg, #60a5fa, #818cf8);
        }
        .events-stats-strip .stat-icon { width: 38px; height: 38px; font-size: 1rem; border-radius: 10px; }
        .events-stats-strip .stat-value { font-size: 1.35rem; }

        /* ── Filter bar ── */

        .events-filter-tabs { display: flex; gap: 7px; flex-wrap: wrap; }
        .events-search {
            position: relative;
            flex: 1;           /* ← grows to fill remaining space */
            min-width: 160px;  /* ← won't shrink too small */
            max-width: 420px;  /* ← cap it so it doesn't get absurdly wide */
        }
        .events-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--color-text-muted); font-size: 0.78rem; pointer-events: none; }
        .events-search input {
            background: var(--color-surface); border: 1px solid var(--color-border);
            color: var(--color-text-primary); border-radius: var(--radius-full);
            padding: 8px 14px 8px 34px; font-size: 0.8rem;
            width: 100%;       /* ← fill its flex container instead of fixed px */
            font-family: var(--font-sans); outline: none; transition: all var(--transition-base);
        }
        .events-search input:focus {
            border-color: rgba(168,85,247,0.5);
            box-shadow: 0 0 0 3px rgba(168,85,247,0.1);
            background: rgba(168,85,247,0.05);
            width: 100%; /* ← remove the old expand-on-focus width jump */
        }
        .events-search input::placeholder { color: var(--color-text-muted); }

        /* ── Section label ── */
        .events-section-label {
            display: flex; align-items: center; gap: 8px;
            font-size: 0.65rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase;
            color: var(--color-text-muted); margin-bottom: 14px;
        }
        .events-section-label::after { content: ''; flex: 1; height: 1px; background: var(--color-border); }

        /* ── Card enhancements ── */
        .card-spots-bar { margin: 10px 0 12px; }
        .card-spots-top { display: flex; justify-content: space-between; font-size: 0.68rem; color: var(--color-text-muted); margin-bottom: 5px; }
        .card-spots-top .spots-filled { color: var(--color-purple-400); font-weight: 600; }
        .card-spots-bar-bg { height: 5px; border-radius: var(--radius-full); background: rgba(255,255,255,0.06); overflow: hidden; }
        .card-spots-bar-fill { height: 100%; border-radius: var(--radius-full); background: var(--gradient-primary); transition: width 0.6s ease; box-shadow: 0 0 8px rgba(168,85,247,0.35); }
        .card-spots-bar-fill.almost-full { background: linear-gradient(90deg,#f59e0b,#ef4444); box-shadow: 0 0 8px rgba(239,68,68,0.3); }

        .card-footer-row { display: flex; align-items: center; gap: 8px; margin-top: 4px; }
        .card-pts-badge {
            display: inline-flex; align-items: center; gap: 4px;
            background: rgba(168,85,247,0.12); border: 1px solid rgba(168,85,247,0.25);
            color: var(--color-purple-400); font-size: 0.68rem; font-weight: 700;
            padding: 4px 10px; border-radius: var(--radius-full); white-space: nowrap; flex-shrink: 0;
        }
        .card-footer-row .btn-register-now,
        .card-footer-row .btn-registered { flex: 1; }

        .badge-almost-full {
            font-size: 0.58rem; font-weight: 700; padding: 2px 8px;
            border-radius: var(--radius-full); color: #fff;
            background: rgba(239,68,68,0.85); border: 1px solid rgba(239,68,68,0.4);
            text-transform: uppercase; letter-spacing: 0.05em;
        }

        .card-img-wrap.is-registered::after {
            content: '✓ Registered'; position: absolute; inset: 0;
            background: rgba(16,185,129,0.22); display: flex; align-items: center; justify-content: center;
            font-family: var(--font-display); font-size: 0.82rem; font-weight: 800;
            color: #6ee7b7; letter-spacing: 0.04em; border-radius: inherit;
        }

        /* "More info" link on card */
        .card-info-link {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 0.72rem; font-weight: 600; color: var(--color-purple-400);
            background: none; border: none; cursor: pointer; padding: 0;
            font-family: var(--font-sans); margin-bottom: 8px;
            transition: color var(--transition-fast);
        }
        .card-info-link:hover { color: var(--color-purple-300); }

        /* ── Event cards — translucent glass like dashboard ── */
        .event-card {
            background: rgba(14, 10, 26, 0.4);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--color-border);
            border-top: 2px solid #a855f7;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.25s ease;
            position: relative;
            cursor: pointer;
            animation: fadeInUp 0.4s ease both;
        }
        .event-card:hover {
            transform: translateY(-4px);
            border-color: rgba(168,85,247,0.35);
            border-top-color: #a855f7;
            box-shadow: 0 0 30px rgba(168,85,247,0.15), 0 8px 30px rgba(0,0,0,0.3);
        }
        .card-body-inner {
            background: transparent;
            padding: 14px 16px;
        }

        /* Card stagger */
        .event-card { animation: fadeInUp 0.4s ease both; cursor: pointer; }
        .event-card:nth-child(1) { animation-delay:.05s; }
        .event-card:nth-child(2) { animation-delay:.10s; }
        .event-card:nth-child(3) { animation-delay:.15s; }
        .event-card:nth-child(4) { animation-delay:.20s; }
        .event-card:nth-child(5) { animation-delay:.25s; }
        .event-card:nth-child(6) { animation-delay:.30s; }
        .event-card:nth-child(7) { animation-delay:.35s; }
        .event-card:nth-child(8) { animation-delay:.40s; }
        .event-card:nth-child(9) { animation-delay:.45s; }

        .no-results { display: none; grid-column: 1/-1; text-align: center; padding: 56px 20px; color: var(--color-text-muted); }

        /* ══════════════════════════════════════
           EVENT DETAIL MODAL
        ══════════════════════════════════════ */
        .event-modal-overlay {
            display: none; position: fixed; inset: 0; z-index: 9000;
            background: rgba(4,0,10,0.88);
            backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
            align-items: center; justify-content: center; padding: 20px;
        }
        .event-modal-overlay.open { display: flex; }

        .event-modal-box {
            background: var(--color-bg-elevated);
            border: 1px solid rgba(168,85,247,0.25);
            border-radius: var(--radius-xl);
            width: 100%; max-width: 680px;
            max-height: 90vh;
            display: flex; flex-direction: column;
            box-shadow: 0 0 100px rgba(168,85,247,0.18), 0 30px 80px rgba(0,0,0,0.7);
            animation: modalIn 0.3s cubic-bezier(0.34,1.56,0.64,1) both;
            overflow: hidden; position: relative;
        }
        .event-modal-box::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
            background: var(--gradient-primary); box-shadow: 0 0 20px rgba(168,85,247,0.6);
        }

        /* Modal image hero */
        .event-modal-img {
            width: 100%; height: 200px; object-fit: cover; display: block; flex-shrink: 0;
        }
        .event-modal-img-wrap { position: relative; flex-shrink: 0; }
        .event-modal-img-overlay {
            position: absolute; inset: 0;
            background: linear-gradient(to bottom, transparent 40%, rgba(8,0,18,0.85) 100%);
        }
        .event-modal-img-badges {
            position: absolute; top: 12px; left: 14px; display: flex; gap: 6px;
        }
        .event-modal-close {
            position: absolute; top: 12px; right: 14px;
            width: 34px; height: 34px; border-radius: var(--radius-md);
            border: 1px solid rgba(255,255,255,0.15);
            background: rgba(8,0,18,0.7);
            color: #fff; display: flex; align-items: center; justify-content: center;
            cursor: pointer; font-size: 0.86rem; transition: all var(--transition-base);
            font-family: var(--font-sans); backdrop-filter: blur(4px);
        }
        .event-modal-close:hover { background: rgba(248,113,113,0.25); border-color: rgba(248,113,113,0.5); color: #fca5a5; }

        /* Modal body */
        .event-modal-body { padding: 20px 22px 0; overflow-y: auto; flex: 1; }

        .event-modal-title {
            font-family: var(--font-display); font-size: 1.15rem; font-weight: 800;
            color: var(--color-text-primary); margin-bottom: 4px; line-height: 1.3;
        }
        .event-modal-tagline { font-size: 0.82rem; color: var(--color-text-secondary); margin-bottom: 16px; }

        /* Info grid */
        .event-modal-info-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 18px;
        }
        .event-modal-info-item {
            display: flex; align-items: flex-start; gap: 10px;
            background: var(--color-surface); border: 1px solid var(--color-border);
            border-radius: var(--radius-md); padding: 11px 13px;
        }
        .event-modal-info-item i {
            color: var(--color-purple-400); font-size: 0.8rem; margin-top: 2px; flex-shrink: 0; width: 14px;
        }
        .event-modal-info-item .info-label { font-size: 0.62rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--color-text-muted); margin-bottom: 2px; }
        .event-modal-info-item .info-val   { font-size: 0.82rem; font-weight: 600; color: var(--color-text-primary); }

        /* Description */
        .event-modal-section-label {
            font-size: 0.65rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase;
            color: var(--color-text-muted); margin-bottom: 8px;
            display: flex; align-items: center; gap: 8px;
        }
        .event-modal-section-label::after { content: ''; flex: 1; height: 1px; background: var(--color-border); }

        .event-modal-desc {
            font-size: 0.86rem; color: var(--color-text-secondary); line-height: 1.75;
            margin-bottom: 18px;
        }

        /* Spots bar in modal */
        .event-modal-spots { margin-bottom: 18px; }
        .event-modal-spots-top { display: flex; justify-content: space-between; font-size: 0.72rem; color: var(--color-text-muted); margin-bottom: 6px; }
        .event-modal-spots-top strong { color: var(--color-purple-400); }
        .event-modal-bar-bg { height: 7px; border-radius: var(--radius-full); background: rgba(255,255,255,0.06); overflow: hidden; }
        .event-modal-bar-fill { height: 100%; border-radius: var(--radius-full); background: var(--gradient-primary); box-shadow: 0 0 10px rgba(168,85,247,0.4); }
        .event-modal-bar-fill.almost-full { background: linear-gradient(90deg,#f59e0b,#ef4444); }

        /* Highlights / what you'll learn */
        .event-modal-highlights { display: flex; flex-direction: column; gap: 7px; margin-bottom: 18px; }
        .event-modal-highlight-item {
            display: flex; align-items: center; gap: 10px;
            font-size: 0.82rem; color: var(--color-text-secondary);
        }
        .event-modal-highlight-item i { color: var(--color-purple-400); font-size: 0.72rem; flex-shrink: 0; }

        /* Modal footer */
        .event-modal-footer {
            padding: 16px 22px; border-top: 1px solid var(--color-border);
            display: flex; align-items: center; gap: 10px;
            background: rgba(168,85,247,0.03); flex-shrink: 0;
        }
        .event-modal-pts {
            display: inline-flex; align-items: center; gap: 5px;
            background: rgba(168,85,247,0.12); border: 1px solid rgba(168,85,247,0.25);
            color: var(--color-purple-400); font-size: 0.76rem; font-weight: 700;
            padding: 8px 14px; border-radius: var(--radius-full); white-space: nowrap;
        }
        .event-modal-footer .btn-register-now,
        .event-modal-footer .btn-registered { flex: 1; padding: 10px 20px; font-size: 0.84rem; }

        .btn-cancel {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 8px 16px; border-radius: var(--radius-full);
            background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3);
            color: #f87171; font-size: 0.78rem; font-weight: 700;
            cursor: pointer; font-family: var(--font-sans);
            transition: all var(--transition-base);
        }
        .btn-cancel:hover {
            background: rgba(239,68,68,0.2); border-color: rgba(239,68,68,0.5);
        }
        .btn-cancel:disabled { opacity: 0.5; cursor: not-allowed; }

        .btn-full {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            flex: 1; padding: 8px 16px; border-radius: var(--radius-full);
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.1);
            color: var(--color-text-muted); font-size: 0.78rem; font-weight: 700;
            cursor: not-allowed; font-family: var(--font-sans);
        }

        .badge-full {
            font-size: 0.58rem; font-weight: 700; padding: 2px 8px;
            border-radius: var(--radius-full); color: #fff;
            background: rgba(100,100,100,0.7); border: 1px solid rgba(255,255,255,0.15);
            text-transform: uppercase; letter-spacing: 0.05em;
        }

        .cancel-confirm-overlay {
            display: none; position: fixed; inset: 0; z-index: 99999;
            background: rgba(4,0,10,0.7);
            backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
            align-items: center; justify-content: center; padding: 20px;
        }
        .cancel-confirm-overlay.open { display: flex; }

        .cancel-confirm-box {
            background: var(--color-bg-elevated);
            border: 1px solid rgba(239,68,68,0.3);
            border-radius: var(--radius-xl);
            padding: 28px 24px;
            width: 100%; max-width: 360px;
            text-align: center;
            box-shadow: 0 0 60px rgba(239,68,68,0.15), 0 20px 60px rgba(0,0,0,0.6);
            animation: modalIn 0.3s cubic-bezier(0.34,1.56,0.64,1) both;
        }

        .cancel-confirm-icon {
            width: 48px; height: 48px; border-radius: 50%;
            background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.3);
            color: #f87171; font-size: 1.1rem;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 14px;
        }

        .cancel-confirm-title {
            font-family: var(--font-display); font-size: 1rem; font-weight: 800;
            color: var(--color-text-primary); margin-bottom: 8px;
        }

        .cancel-confirm-desc {
            font-size: 0.84rem; color: var(--color-text-secondary);
            line-height: 1.6; margin-bottom: 22px;
        }

        .cancel-confirm-desc strong { color: var(--color-text-primary); }

        .cancel-confirm-btns {
            display: flex; gap: 10px;
        }

        .cancel-confirm-no {
            flex: 1; padding: 10px 16px; border-radius: var(--radius-full);
            background: var(--color-surface); border: 1px solid var(--color-border);
            color: var(--color-text-secondary); font-size: 0.82rem; font-weight: 600;
            cursor: pointer; font-family: var(--font-sans);
            transition: all var(--transition-base);
        }
        .cancel-confirm-no:hover { border-color: rgba(255,255,255,0.2); color: var(--color-text-primary); }

        .cancel-confirm-yes {
            flex: 1; padding: 10px 16px; border-radius: var(--radius-full);
            background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.4);
            color: #f87171; font-size: 0.82rem; font-weight: 700;
            cursor: pointer; font-family: var(--font-sans);
            transition: all var(--transition-base);
        }
        .cancel-confirm-yes:hover { background: rgba(239,68,68,0.25); border-color: rgba(239,68,68,0.6); }

        @media (max-width: 768px) {
            .events-stats-strip { grid-template-columns: 1fr 1fr; }
            .events-filter-bar { flex-direction: column; align-items: flex-start; }
            .events-search input, .events-search { width: 100%; }
            .event-modal-info-grid { grid-template-columns: 1fr; }
            .event-modal-box { max-height: 95vh; }
        }

        .status-dot {
            display: inline-block;
            width: 7px; height: 7px;
            border-radius: 50%;
            margin-right: 3px;
            flex-shrink: 0;
        }

        .filter-tab {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .cancelled-tab.active { border-color: rgba(248,113,113,0.5); color: #f87171; background: rgba(248,113,113,0.1); }

        /* Cancelled event card — red accent instead of purple */
        #cancelledGrid .event-card {
            border-top-color: #f87171;
            opacity: 0.85;
        }
        #cancelledGrid .event-card:hover {
            border-color: rgba(248,113,113,0.35);
            border-top-color: #f87171;
            box-shadow: 0 0 30px rgba(248,113,113,0.12), 0 8px 30px rgba(0,0,0,0.3);
        }

        .ev-status-select.upcoming  { border-color: rgba(96,165,250,0.3);  color: #60a5fa; }
        .ev-status-select.ongoing   { border-color: rgba(52,211,153,0.3);  color: #34d399; }
        .ev-status-select.completed { border-color: rgba(168,85,247,0.3);  color: var(--color-purple-400); }
        .ev-status-select.cancelled { border-color: rgba(239,68,68,0.3);   color: #f87171; }

        .cat-opt {
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--color-text-secondary);
            cursor: pointer;
            font-family: var(--font-sans);
            transition: background 0.1s;
        }
        .cat-opt:hover  { background: rgba(255,255,255,0.06); color: var(--color-text-primary); }
        .cat-opt.selected { color: var(--color-purple-400); }

        /* Attended overlay on completed cards */
        .card-img-wrap.is-attended::after {
            content: '✓ Attended'; position: absolute; inset: 0;
            background: rgba(74,222,128,0.2); display: flex; align-items: center; justify-content: center;
            font-family: var(--font-display); font-size: 0.82rem; font-weight: 800;
            color: #4ade80; letter-spacing: 0.04em; border-radius: inherit;
        }

        .card-attended-badge {
            display: inline-flex; align-items: center; gap: 5px;
            background: rgba(74,222,128,0.12); border: 1px solid rgba(74,222,128,0.3);
            color: #4ade80; font-size: 0.68rem; font-weight: 700;
            padding: 4px 10px; border-radius: var(--radius-full); white-space: nowrap;
        }

        .card-pts-earned {
            display: inline-flex; align-items: center; gap: 4px;
            background: rgba(251,191,36,0.12); border: 1px solid rgba(251,191,36,0.3);
            color: #fbbf24; font-size: 0.68rem; font-weight: 700;
            padding: 4px 10px; border-radius: var(--radius-full); white-space: nowrap;
        }

        /* Modal attended banner */
        .event-modal-attended-banner {
            display: flex; align-items: center; gap: 10px;
            background: rgba(74,222,128,0.08); border: 1px solid rgba(74,222,128,0.25);
            border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 18px;
        }
        .event-modal-attended-banner i { color: #4ade80; font-size: 1rem; flex-shrink: 0; }
        .event-modal-attended-banner .att-text { font-size: 0.84rem; color: var(--color-text-secondary); }
        .event-modal-attended-banner .att-text strong { color: #4ade80; }

    </style>
</head>
<body>

<div id="sidebarOverlay" class="sidebar-overlay"></div>

<div class="wrapper">

    <!-- ══ SIDEBAR ══ -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="logo-brand">
                <div class="logo-wordmark">
                    <span class="logo-text">Synctax Society</span>
                    <span class="logo-sub">Member Panel</span>
                </div>
            </a>
            <button class="btn-menu-toggle" id="menuToggle" aria-label="Toggle sidebar">
                <i class="fas fa-chevron-left toggle-arrow"></i>
            </button>
            <button class="btn-sidebar-close" id="sidebarClose" aria-label="Close sidebar">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="user-badge">
            <?php include __DIR__ . '/sidebar_avatar.php'; ?>
            <div class="user-info">
                <div class="user-name"><?= $name ?></div>
                <div class="user-pts"><?= $member_points_display ?></div>
            </div>
        </div>
        <ul class="nav-menu" id="navMenu">
            <li class="nav-item"><a class="nav-link" href="index.php" data-label="Dashboard"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="leaderboard.php" data-label="Leaderboard"><i class="fas fa-ranking-star"></i><span class="nav-text">Leaderboard</span></a></li>
            <li class="nav-item"><a class="nav-link active" href="events.php" data-label="Events"><i class="fas fa-calendar-alt"></i><span class="nav-text">Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="vote.php" data-label="Voting"><i class="fas fa-vote-yea"></i><span class="nav-text">Voting</span></a></li>
            <li class="nav-item"><a class="nav-link" href="announcements.php" data-label="Announcements"><i class="fas fa-bell"></i><span class="nav-text">Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link" href="badges.php" data-label="Badges"><i class="fas fa-shield-halved"></i><span class="nav-text">Badges</span></a></li>
            <li class="nav-item"><a class="nav-link" href="profile.php" data-label="Profile"><i class="fas fa-user-circle"></i><span class="nav-text">Profile</span></a></li>
        </ul>
        <button class="btn-logout" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text logout-text">Logout</span>
        </button>
    </nav>

    <!-- ══ MAIN ══ -->
    <div class="main-wrapper" id="mainWrapper">

        <header class="top-header">
            <button class="btn-menu-toggle-mobile" id="mobileMenuToggle" aria-label="Open menu"><i class="fas fa-bars"></i></button>
            <div class="header-left-group">
                <div class="header-tagline-block">
                    <div class="logo-img-wrap"><img src="assets2/image/logo1.png" alt="Logo"></div>
                    <span class="header-tagline-label">Synctax Society</span>
                    <span class="header-tagline">Where Logic Synchronizes with Innovation</span>
                </div>
            </div>
            <div class="header-user">
                <?php include __DIR__ . '/sidebar_avatar.php'; ?>
                <span class="header-username"><?= $name ?></span>
            </div>
        </header>

        <main class="main-content">

            <div class="page-header">
                <h1>Events</h1>
                <p>Browse and register for upcoming Synctax Society events</p>
            </div>

            <!-- Stats strip -->
            <div class="events-stats-strip">
                <div class="stat-card events-card">
                    <div class="stat-icon" style="background:rgba(168,85,247,0.14);border:1px solid rgba(168,85,247,0.25);color:var(--color-purple-400);"><i class="fas fa-calendar-alt"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Total Events</div>
                        <div class="stat-value" id="statTotalEvents">—</div>
                        <span class="stat-change" id="statTotalEventsLabel">Loading…</span>
                    </div>
                </div>
                <div class="stat-card" id="statRegistered" onclick="filterRegistered()" style="cursor:pointer;">
                    <div class="stat-icon" style="background:rgba(52,211,153,0.12);border:1px solid rgba(52,211,153,0.25);color:#34d399;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Registered</div>
                        <div class="stat-value" id="statRegisteredCount">0</div>
                        <span class="stat-change c-green" id="statRegisteredLabel">View my events</span>
                    </div>
                </div>
                <div class="stat-card points-card">
                    <div class="stat-icon" style="background:rgba(234,179,8,0.15);color:#fbbf24;box-shadow:0 0 20px rgba(234,179,8,0.2);"><i class="fas fa-star"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Available Pts</div>
                        <div class="stat-value" id="statTotalPts">—</div>
                        <span class="stat-change">Across all events</span>
                    </div>
                </div>
                <div class="stat-card member-card">
                    <div class="stat-icon" style="background:rgba(96,165,250,0.15);color:#60a5fa;box-shadow:0 0 20px rgba(96,165,250,0.2);"><i class="fas fa-users"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Total Spots</div>
                        <div class="stat-value" id="statTotalSpots">—</div>
                        <span class="stat-change" id="statSpotsRemaining">Loading…</span>
                    </div>
                </div>
            </div>

            <!-- Filter bar -->
            <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:22px;">
                <!-- Row 1: tabs + category dropdown -->
                <div style="display:flex;flex-wrap:wrap;gap:7px;align-items:center;" id="filterTabs">
                    <button class="filter-tab active" data-cat="all" data-type="all">All</button>
                    <button class="filter-tab status-tab ongoing-tab" data-status="ongoing" data-type="status">
                        <span class="status-dot" style="background:#34d399;box-shadow:0 0 5px #34d399;"></span> Ongoing
                    </button>
                    <button class="filter-tab status-tab upcoming-tab" data-status="upcoming" data-type="status">
                        <span class="status-dot" style="background:#60a5fa;box-shadow:0 0 5px #60a5fa;"></span> Upcoming
                    </button>
                    <button class="filter-tab status-tab completed-tab" data-status="completed" data-type="status">
                        <span class="status-dot" style="background:#c084fc;"></span> Completed
                    </button>
                    <button class="filter-tab status-tab cancelled-tab" data-status="cancelled" data-type="status">
                        <span class="status-dot" style="background:#f87171;box-shadow:0 0 5px #f87171;"></span> Cancelled
                    </button>

                    <div style="position:relative;" id="catDropWrap">
                        <button id="catDropBtn" onclick="toggleCatDropdown()"
                                style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px 6px 14px;border-radius:var(--radius-full);border:1px solid var(--color-border);background:transparent;font-size:0.78rem;font-weight:600;color:var(--color-text-muted);cursor:pointer;font-family:var(--font-sans);transition:all var(--transition-base);">
                            <i class="fas fa-filter" style="font-size:0.65rem;"></i>
                            <span id="catDropLabel">Category</span>
                            <i class="fas fa-chevron-down" id="catDropChevron" style="font-size:0.6rem;transition:transform 0.2s;"></i>
                        </button>
                        <div id="catDropMenu"
                            style="display:none;position:absolute;top:calc(100% + 6px);left:0;background:var(--color-bg-elevated);border:1px solid var(--color-border);border-radius:14px;padding:6px;box-shadow:0 8px 32px rgba(0,0,0,0.4);z-index:999;min-width:150px;">
                            <div class="cat-opt" data-cat="all"       onclick="selectCategory(this,'all',       'Category')">All categories</div>
                            <div class="cat-opt" data-cat="Bootcamp"  onclick="selectCategory(this,'Bootcamp',  'Bootcamp')">Bootcamp</div>
                            <div class="cat-opt" data-cat="Summit"    onclick="selectCategory(this,'Summit',    'Summit')">Summit</div>
                            <div class="cat-opt" data-cat="Hackathon" onclick="selectCategory(this,'Hackathon', 'Hackathon')">Hackathon</div>
                            <div class="cat-opt" data-cat="Workshop"  onclick="selectCategory(this,'Workshop',  'Workshop')">Workshop</div>
                            <div class="cat-opt" data-cat="Seminar"   onclick="selectCategory(this,'Seminar',   'Seminar')">Seminar</div>
                            <div class="cat-opt" data-cat="Talk"      onclick="selectCategory(this,'Talk',      'Talk')">Talk</div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: search (full width) -->
                <div class="events-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search by title, location, category…">
                </div>
            </div>

            <!-- Ongoing -->
            <div class="events-section-label" id="labelOngoing" style="display:none;">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span style="width:8px;height:8px;border-radius:50%;background:#34d399;box-shadow:0 0 6px #34d399;display:inline-block;"></span>
                    Ongoing Events
                </span>
            </div>
            <div class="events-grid" id="ongoingGrid" style="margin-bottom:32px;"></div>

            <!-- Upcoming -->
            <div class="events-section-label" id="labelUpcoming" style="display:none;">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span style="width:8px;height:8px;border-radius:50%;background:#60a5fa;box-shadow:0 0 6px #60a5fa;display:inline-block;"></span>
                    Upcoming Events
                </span>
            </div>
            <div class="events-grid" id="upcomingGrid" style="margin-bottom:32px;"></div>

            <!-- Completed -->
            <div class="events-section-label" id="labelCompleted" style="display:none;">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span style="width:8px;height:8px;border-radius:50%;background:#c084fc;display:inline-block;"></span>
                    Completed Events
                </span>
            </div>
            <div class="events-grid" id="completedGrid" style="margin-bottom:32px;"></div>

            <!-- Cancelled -->
            <div class="events-section-label" id="labelCancelled" style="display:none;">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span style="width:8px;height:8px;border-radius:50%;background:#f87171;box-shadow:0 0 6px #f87171;display:inline-block;"></span>
                    Cancelled Events
                </span>
            </div>
            <div class="events-grid" id="cancelledGrid" style="margin-bottom:32px;"></div>
            <div class="no-results" id="noResults" style="display:none;text-align:center;padding:56px 20px;color:var(--color-text-muted);">
                <div class="empty-icon"><i class="fas fa-calendar-times" style="font-size:1.5rem;color:var(--color-purple-500);"></i></div>
                <h6 style="font-family:var(--font-display);font-size:0.88rem;color:var(--color-text-secondary);margin-bottom:5px;">No events found</h6>
                <p style="font-size:0.82rem;">Try a different category or search term.</p>
            </div>

        </main>
    </div>
</div>

<!-- ══════════════════════════════════════
     EVENT DETAIL MODAL
══════════════════════════════════════ -->
<div class="event-modal-overlay" id="eventModal" onclick="handleOverlayClick(event)">
    <div class="event-modal-box" id="eventModalBox">

        <!-- Image hero -->
        <div class="event-modal-img-wrap">
            <img src="" alt="" class="event-modal-img" id="modalImg">
            <div class="event-modal-img-overlay"></div>
            <div class="event-modal-img-badges" id="modalImgBadges"></div>
            <button class="event-modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        </div>

        <!-- Scrollable body -->
        <div class="event-modal-body" id="modalBody">
            <div class="event-modal-title" id="modalTitle"></div>
            <div class="event-modal-tagline" id="modalTagline"></div>

            <div class="event-modal-info-grid" id="modalInfoGrid"></div>

            <div class="event-modal-section-label">About this Event</div>
            <div class="event-modal-desc" id="modalDesc"></div>

            <div class="event-modal-section-label">What to Expect</div>
            <div class="event-modal-highlights" id="modalHighlights"></div>

            <div class="event-modal-section-label">Availability</div>
            <div class="event-modal-spots" id="modalSpots"></div>
        </div>

        <!-- Register Confirmation Dialog -->
        <div class="cancel-confirm-overlay" id="registerConfirm">
            <div class="cancel-confirm-box" style="border-color: rgba(168,85,247,0.3);">
                <div class="cancel-confirm-icon" style="background:rgba(168,85,247,0.12);border-color:rgba(168,85,247,0.3);color:var(--color-purple-400);">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="cancel-confirm-title">Confirm Registration</div>
                <div class="cancel-confirm-desc">Register for <strong id="registerConfirmTitle"></strong>? Your spot will be reserved.</div>
                <div class="cancel-confirm-btns">
                    <button class="cancel-confirm-no" onclick="closeRegisterConfirm()">Not Now</button>
                    <button class="cancel-confirm-yes" id="registerConfirmYes"
                        style="background:rgba(168,85,247,0.15);border-color:rgba(168,85,247,0.4);color:var(--color-purple-400);">
                        Yes, Register
                    </button>
                </div>
            </div>
        </div>

        <!-- Cancel Confirmation Dialog -->
        <div class="cancel-confirm-overlay" id="cancelConfirm">
            <div class="cancel-confirm-box">
                <div class="cancel-confirm-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="cancel-confirm-title">Cancel Registration?</div>
                <div class="cancel-confirm-desc">Your spot for <strong id="cancelConfirmTitle"></strong> will be released.</div>
                <div class="cancel-confirm-btns">
                    <button class="cancel-confirm-no" onclick="closeCancelConfirm()">Keep Registration</button>
                    <button class="cancel-confirm-yes" id="cancelConfirmYes">Yes, Cancel</button>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="event-modal-footer" id="modalFooter"></div>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<!-- Logout Confirmation Modal -->
<div id="logoutModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.6);backdrop-filter:blur(4px);align-items:center;justify-content:center;">
    <div style="background:#1a1525;border:1px solid rgba(168,85,247,0.3);border-radius:16px;padding:28px 32px;max-width:380px;width:90%;text-align:center;box-shadow:0 0 40px rgba(168,85,247,0.15);">
        <div style="width:52px;height:52px;border-radius:14px;background:rgba(239,68,68,0.15);color:#f87171;display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 16px;">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h5 style="color:#f1f0f5;font-weight:700;margin-bottom:8px;">Logout</h5>
        <p style="color:#a09bb5;font-size:0.85rem;margin-bottom:24px;">Are you sure you want to logout?</p>
        <div style="display:flex;gap:10px;justify-content:center;">
            <button id="logoutCancel" style="padding:9px 24px;border-radius:999px;border:1px solid rgba(255,255,255,0.1);background:rgba(255,255,255,0.05);color:#a09bb5;font-size:0.82rem;font-weight:600;cursor:pointer;">Cancel</button>
            <button id="logoutConfirm" style="padding:9px 24px;border-radius:999px;border:none;background:linear-gradient(135deg,#a855f7,#7c3aed);color:#fff;font-size:0.82rem;font-weight:600;cursor:pointer;">Yes, Logout</button>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="script.js"></script>

<script>
// ── Load events from database ──
let EVENTS = {};
let currentOpenModalId = null;

async function loadEvents() {
    try {
        const res  = await fetch('../api/member_events_api.php');
        const data = await res.json();
        if (!data.success) { console.error('API error:', data.message); return; }

        EVENTS = {};
        data.data.forEach(e => {
            EVENTS[e.id] = {
                title:         e.title,
                tagline:       `${e.date_label} · ${e.category} · +${e.points_reward} pts`,
                image:         e.image,
                category:      e.category,
                points:        parseInt(e.points_reward),
                date:          e.date_label,
                time:          e.time_label,
                location:      e.location,
                organizer:     e.organizer,
                capacity:      `${e.capacity} slots`,
                registered:    parseInt(e.registered_count),
                spots:         parseInt(e.capacity),
                almostFull:    (e.registered_count / e.capacity) >= 0.75,
                preRegistered: e.is_registered == 1,
                desc:          e.description,
                highlights:    e.highlights || [],
                status:        e.status,
                memberAttended:      e.member_attended == 1,
                memberPointsAwarded: e.member_points_awarded == 1,
            };
        });
        renderCards();

        // Re-render modal if it's still open so buttons stay fresh
        if (currentOpenModalId !== null) {
            openModal(currentOpenModalId);
        }

    } catch (err) {
        console.error('loadEvents error:', err);
    }
}

function openRegisterConfirm(id, title) {
    document.getElementById('registerConfirmTitle').textContent = title;
    document.getElementById('registerConfirmYes').onclick = () => {
        closeRegisterConfirm();
        registerFromModal(id, title);
    };
    document.getElementById('registerConfirm').classList.add('open');
}

function closeRegisterConfirm() {
    document.getElementById('registerConfirm').classList.remove('open');
}

function openCancelConfirm(id, title) {
    document.getElementById('cancelConfirmTitle').textContent = title;
    document.getElementById('cancelConfirmYes').onclick = () => cancelEvent(id, title);
    document.getElementById('cancelConfirm').classList.add('open');
}

function closeCancelConfirm() {
    document.getElementById('cancelConfirm').classList.remove('open');
}

async function cancelEvent(id, title) {
    closeCancelConfirm();

    const modalBtn = document.getElementById('modalCancelBtn');
    if (modalBtn) {
        modalBtn.disabled  = true;
        modalBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling…';
    }

    try {
        const res  = await fetch('../api/member_events_api.php', {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content ?? ''
            },
            body:    JSON.stringify({ action: 'cancel_event', event_id: Number(id) }),
        });
        const raw  = await res.text();
        const data = JSON.parse(raw);

        if (data.success) {
            if (EVENTS[id]) EVENTS[id].preRegistered = false;
            showToast('Cancelled 🚫', `Your registration for "${title}" has been removed.`);
            await loadEvents();
            closeModal();
        } else {
            if (modalBtn) {
                modalBtn.disabled  = false;
                modalBtn.innerHTML = '<i class="fas fa-times"></i> Cancel';
            }
            showToast('Oops', data.message);
        }
    } catch (err) {
        console.error('Cancel error:', err);
        showToast('Error', 'Something went wrong. Please try again.');
    }
}

function renderCards() {
    // Clear all grids
    document.querySelectorAll('.event-card').forEach(c => c.remove());
    ['ongoingGrid','upcomingGrid','completedGrid','cancelledGrid'].forEach(id => {
    document.getElementById(id).innerHTML = '';
    });

    const grouped = { ongoing: [], upcoming: [], completed: [], cancelled: [] };

    Object.entries(EVENTS).forEach(([id, e]) => {
        if (grouped[e.status] !== undefined) {
            grouped[e.status].push([id, e]);
        }
    });

    // Render each group
    Object.entries(grouped).forEach(([status, entries]) => {
        const gridId   = status + 'Grid';
        const labelId  = 'label' + status.charAt(0).toUpperCase() + status.slice(1);
        const grid     = document.getElementById(gridId);
        const label    = document.getElementById(labelId);

        if (entries.length === 0) {
            label.style.display = 'none';
            return;
        }

        label.style.display = 'flex';

        entries.forEach(([id, e], index) => {
            const pct         = Math.round((e.registered / e.spots) * 100);
            const isFull      = e.registered >= e.spots;
            const almostCls   = e.almostFull ? 'almost-full' : '';
            const almostBadge = isFull
                ? `<span class="badge-full">Full</span>`
                : e.almostFull
                    ? `<span class="badge-almost-full">Almost Full</span>`
                    : '';
            const regCls = e.preRegistered ? 'is-registered' : (e.memberAttended ? 'is-attended' : '');

            // Completed/ongoing/cancelled events — no register button
            const isCompleted = status === 'completed';
            const isOngoing   = status === 'ongoing';
            const isCancelled = status === 'cancelled';

            let btnHtml;
            if (isCancelled) {
                btnHtml = `<button class="btn-full" disabled style="background:rgba(239,68,68,0.08);border-color:rgba(239,68,68,0.2);color:#f87171;">
                            <i class="fas fa-ban"></i> Cancelled
                        </button>`;
            } else if (isOngoing) {
                btnHtml = `<button class="btn-full" disabled>
                            <i class="fas fa-bolt"></i> In Progress
                        </button>`;
            } else if (isCompleted) {
                if (e.memberAttended) {
                    btnHtml = `<span class="card-attended-badge"><i class="fas fa-check-circle"></i> Attended</span>
                            <span class="card-pts-earned"><i class="fas fa-star"></i> +${e.points} pts earned</span>`;
                } else {
                    btnHtml = `<button class="btn-full" disabled>
                                <i class="fas fa-flag-checkered"></i> Completed
                            </button>`;
                }
            } else if (e.preRegistered) {
                btnHtml = `<button class="btn-registered" disabled data-id="${id}">
                            <i class="fas fa-check"></i> Registered
                        </button>`;
            } else if (isFull) {
                btnHtml = `<button class="btn-full" disabled>
                            <i class="fas fa-lock"></i> Full
                        </button>`;
            } else {
                btnHtml = `<button class="btn-register-now" data-id="${id}"
                            data-title="${e.title.replace(/'/g, "\\'")}">
                            View & Register
                        </button>`;
}

            const card = document.createElement('div');
            card.className            = 'event-card';
            card.dataset.cat          = e.category;
            card.dataset.title        = e.title.toLowerCase();
            card.dataset.status       = e.status;
            card.id                   = `card-${id}`;
            card.onclick              = () => openModal(parseInt(id));
            card.style.animationDelay = `${index * 0.05 + 0.05}s`;

            card.innerHTML = `
                <div class="card-img-wrap ${regCls}">
                    <img src="${e.image}" alt="${e.title}" loading="lazy">
                    <div class="card-badges">
                        <span class="badge-cat">${e.category}</span>
                        <span class="badge-pts-tag">+${e.points} pts</span>
                        ${almostBadge}
                    </div>
                    <span class="ev-badge-status ${e.status}">${e.status.charAt(0).toUpperCase() + e.status.slice(1)}</span>
                </div>
                <div class="card-body-inner">
                    <div class="card-title">${e.title}</div>
                    <div class="card-desc">${e.desc}</div>
                    <div class="card-meta">
                        <div class="meta-item"><i class="fas fa-calendar-alt"></i><span>${e.date}</span></div>
                        <div class="meta-item"><i class="fas fa-clock"></i><span>${e.time}</span></div>
                        <div class="meta-item"><i class="fas fa-map-marker-alt"></i><span>${e.location}</span></div>
                    </div>
                    <div class="card-spots-bar">
                        <div class="card-spots-top">
                            <span>${e.registered} / ${e.spots} registered</span>
                            <span class="spots-filled" style="${e.almostFull ? 'color:var(--warning-color)' : ''}">${pct}% full</span>
                        </div>
                        <div class="card-spots-bar-bg">
                            <div class="card-spots-bar-fill ${almostCls}" style="width:${pct}%"></div>
                        </div>
                    </div>
                    <div class="card-footer-row">
                        <span class="card-pts-badge"><i class="fas fa-bolt"></i> +${e.points} pts</span>
                        ${btnHtml}
                    </div>
                </div>
            `;

            grid.appendChild(card);
        });
    });

    applyFilter();

    // Update registered stat card
    const registeredEvents = Object.values(EVENTS).filter(e => e.preRegistered);
    document.getElementById('statRegisteredCount').textContent = registeredEvents.length;
    const label = registeredEvents.length === 1
        ? registeredEvents[0].title
        : registeredEvents.length === 0
            ? 'View my events'
            : `${registeredEvents.length} events`;
    document.getElementById('statRegisteredLabel').textContent = label;

    // Update dynamic stats
    const allEvents    = Object.values(EVENTS);
    const activeEvents = allEvents.filter(e => ['ongoing','upcoming'].includes(e.status));

    const totalEvents  = allEvents.length;
    const ongoingCount = allEvents.filter(e => e.status === 'ongoing').length;
    const upcomingCount= allEvents.filter(e => e.status === 'upcoming').length;
    document.getElementById('statTotalEvents').textContent = totalEvents;
    document.getElementById('statTotalEventsLabel').textContent =
        `${ongoingCount} ongoing · ${upcomingCount} upcoming`;

    const totalPts = activeEvents.reduce((sum, e) => sum + (e.points || 0), 0);
    document.getElementById('statTotalPts').textContent = totalPts.toLocaleString();

    const totalSpots     = activeEvents.reduce((sum, e) => sum + (e.spots || 0), 0);
    const totalRegistered= activeEvents.reduce((sum, e) => sum + (e.registered || 0), 0);
    const remaining      = totalSpots - totalRegistered;
    document.getElementById('statTotalSpots').textContent    = totalSpots.toLocaleString();
    document.getElementById('statSpotsRemaining').textContent= `${remaining.toLocaleString()} remaining`;
}

let showingRegistered = false;

function filterRegistered() {
    const statCard = document.getElementById('statRegistered');

    if (showingRegistered) {
        showingRegistered = false;
        statCard.style.border = '';
        statCard.style.background = '';
        document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
        document.querySelector('.filter-tab[data-cat="all"]').classList.add('active');
        activeCategory = 'all';
        activeStatus   = 'all';
        document.getElementById('searchInput').value = '';
        applyFilter();
        return;
    }

    showingRegistered = true;
    statCard.style.border = '1px solid rgba(52,211,153,0.5)';
    statCard.style.background = 'rgba(52,211,153,0.07)';
    document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('searchInput').value = '';

    const cards = document.querySelectorAll('.event-card');
    let visible = 0;
    cards.forEach(card => {
        const id   = parseInt(card.id.replace('card-', ''));
        const show = EVENTS[id]?.preRegistered === true;
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    // Update section label visibility
    ['ongoing','upcoming','completed','cancelled'].forEach(status => {
        const grid  = document.getElementById(status + 'Grid');
        const label = document.getElementById('label' + status.charAt(0).toUpperCase() + status.slice(1));
        const hasVisible = [...grid.querySelectorAll('.event-card')]
            .some(c => c.style.display !== 'none');
        if (label) label.style.display = hasVisible ? 'flex' : 'none';
    });

    document.getElementById('noResults').style.display = visible === 0 ? 'block' : 'none';
}

// ── Card button click handler (event delegation) ──
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-register-now');
    if (!btn) return;
    e.stopPropagation();
    const id = parseInt(btn.dataset.id);
    openModal(id);
});

function toggleCatDropdown() {
    const menu    = document.getElementById('catDropMenu');
    const chevron = document.getElementById('catDropChevron');
    const btn     = document.getElementById('catDropBtn');
    const isOpen  = menu.style.display !== 'none';
    menu.style.display = isOpen ? 'none' : 'block';
    chevron.style.transform = isOpen ? '' : 'rotate(180deg)';
    btn.style.background    = isOpen ? 'transparent' : 'rgba(255,255,255,0.05)';
}

function selectCategory(el, cat, label) {
    activeCategory = cat === 'all' ? 'all' : cat;
    document.querySelectorAll('.cat-opt').forEach(o => o.classList.remove('selected'));
    el.classList.add('selected');

    const btn = document.getElementById('catDropBtn');
    const lbl = document.getElementById('catDropLabel');
    lbl.textContent       = label;
    btn.style.color       = cat === 'all' ? 'var(--color-text-muted)' : 'var(--color-purple-400)';
    btn.style.borderColor = cat === 'all' ? 'var(--color-border)'     : 'rgba(168,85,247,0.4)';
    btn.style.background  = cat === 'all' ? 'transparent'             : 'rgba(168,85,247,0.08)';

    // Deactivate status tabs since we're filtering by category
    if (cat !== 'all') {
        document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
        activeStatus = 'all';
    }

    toggleCatDropdown();
    applyFilter();
}

// Close dropdown on outside click
document.addEventListener('click', e => {
    const wrap = document.getElementById('catDropWrap');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('catDropMenu').style.display = 'none';
        document.getElementById('catDropChevron').style.transform = '';
    }
});

// Load on page start
loadEvents();

// Refresh event data every 60 seconds so statuses stay current
// (e.g. an upcoming event that flips to ongoing mid-session)
setInterval(loadEvents, 60000);

// ── Modal open/close ──
function openModal(id) {
    const e = EVENTS[id];
    if (!e) return;

    document.getElementById('modalImg').src = e.image;
    document.getElementById('modalImg').alt = e.title;

    const almostHtml = e.almostFull ? `<span class="badge-almost-full">Almost Full</span>` : '';
    document.getElementById('modalImgBadges').innerHTML =
        `<span class="badge-cat">${e.category}</span><span class="badge-pts-tag">+${e.points} pts</span>${almostHtml}`;

    document.getElementById('modalTitle').textContent   = e.title;
    document.getElementById('modalTagline').textContent = e.tagline;

    document.getElementById('modalInfoGrid').innerHTML = `
        <div class="event-modal-info-item">
            <i class="fas fa-calendar-alt"></i>
            <div><div class="info-label">Date</div><div class="info-val">${e.date}</div></div>
        </div>
        <div class="event-modal-info-item">
            <i class="fas fa-clock"></i>
            <div><div class="info-label">Time</div><div class="info-val">${e.time}</div></div>
        </div>
        <div class="event-modal-info-item">
            <i class="fas fa-map-marker-alt"></i>
            <div><div class="info-label">Location</div><div class="info-val">${e.location}</div></div>
        </div>
        <div class="event-modal-info-item">
            <i class="fas fa-users"></i>
            <div><div class="info-label">Organizer</div><div class="info-val">${e.organizer}</div></div>
        </div>
    `;

    document.getElementById('modalDesc').textContent = e.desc;

    // Add this right after document.getElementById('modalDesc').textContent = e.desc;
    // Insert attended banner for completed + attended events
    const existingBanner = document.getElementById('modalAttendedBanner');
    if (existingBanner) existingBanner.remove();

    if (e.status === 'completed' && e.memberAttended) {
        const banner = document.createElement('div');
        banner.id = 'modalAttendedBanner';
        banner.className = 'event-modal-attended-banner';
        banner.innerHTML = `
            <i class="fas fa-check-circle"></i>
            <div class="att-text">
                You attended this event and ${e.memberPointsAwarded
                    ? `earned <strong>+${e.points} pts</strong> — already credited to your account.`
                    : `are eligible for <strong>+${e.points} pts</strong> — points will be awarded by the admin.`}
            </div>
        `;
        // Insert before the highlights section
        document.getElementById('modalHighlights').parentNode.insertBefore(
            banner,
            document.getElementById('modalHighlights')
        );
    }

    document.getElementById('modalHighlights').innerHTML = e.highlights
        .map(h => `<div class="event-modal-highlight-item"><i class="fas fa-check-circle"></i><span>${h}</span></div>`)
        .join('');

    const pct        = Math.round((e.registered / e.spots) * 100);
    const fillClass  = e.almostFull ? 'almost-full' : '';
    const spotsColor = e.almostFull ? 'color:var(--warning-color);' : '';
    document.getElementById('modalSpots').innerHTML = `
        <div class="event-modal-spots-top">
            <span>${e.registered} / ${e.spots} registered &nbsp;·&nbsp; ${e.capacity}</span>
            <strong style="${spotsColor}">${pct}% full</strong>
        </div>
        <div class="event-modal-bar-bg">
            <div class="event-modal-bar-fill ${fillClass}" style="width:${pct}%"></div>
        </div>
    `;

    const isFull      = e.registered >= e.spots;
    const isOngoing   = e.status === 'ongoing';
    const isCompleted = e.status === 'completed';
    const isCancelled = e.status === 'cancelled';

    const btnHtml = (isCompleted || isOngoing || isCancelled)
        ? `<button class="btn-full" disabled style="${isCancelled ? 'background:rgba(239,68,68,0.08);border-color:rgba(239,68,68,0.2);color:#f87171;' : ''}">
               <i class="fas fa-${isCompleted ? 'flag-checkered' : isCancelled ? 'ban' : 'bolt'}"></i>
               ${isCompleted ? 'Completed' : isCancelled ? 'Event Cancelled' : 'In Progress'}
           </button>`
        : e.preRegistered
            ? `<button class="btn-registered" disabled>
                    <i class="fas fa-check"></i> Registered
               </button>
               ${e.status === 'upcoming'
                   ? `<button class="btn-cancel" id="modalCancelBtn"
                           onclick="openCancelConfirm(${id}, '${e.title.replace(/'/g, "\\'")}')">
                           <i class="fas fa-times"></i> Cancel
                      </button>`
                   : ''
               }`
            : isFull
                ? `<button class="btn-full" disabled>
                        <i class="fas fa-lock"></i> Event Full
                   </button>`
                : `<button class="btn-register-now" id="modalRegBtn"
                        onclick="openRegisterConfirm(${id}, '${e.title.replace(/'/g, "\\'")}')">
                        Register Now
                   </button>`;

    document.getElementById('modalFooter').innerHTML = `
        <span class="event-modal-pts"><i class="fas fa-bolt"></i> +${e.points} pts on attendance</span>
        ${btnHtml}
    `;

    currentOpenModalId = id;
    document.getElementById('eventModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    currentOpenModalId = null;
    document.getElementById('eventModal').classList.remove('open');
    document.body.style.overflow = '';
}

function handleOverlayClick(e) {
    if (e.target === document.getElementById('eventModal')) closeModal();
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

// ── Register from modal ──
async function registerFromModal(id, title) {
    const modalBtn = document.getElementById('modalRegBtn');
    if (!modalBtn || modalBtn.disabled) return;

    modalBtn.disabled  = true;
    modalBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registering…';

    try {
        const res  = await fetch('../api/member_events_api.php', {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content ?? ''
            },
            body:    JSON.stringify({ action: 'register_event', event_id: Number(id) }),
        });

        const raw  = await res.text();
        const data = JSON.parse(raw);

        if (data.success) {
            if (EVENTS[id]) EVENTS[id].preRegistered = true;

            document.getElementById('modalFooter').innerHTML = `
                <span class="event-modal-pts"><i class="fas fa-bolt"></i> +${EVENTS[id].points} pts on attendance</span>
                <button class="btn-registered" disabled>
                    <i class="fas fa-check"></i> Registered
                </button>
                <button class="btn-cancel" id="modalCancelBtn"
                    onclick="openCancelConfirm(${id}, '${title.replace(/'/g, "\\'")}')">
                    <i class="fas fa-times"></i> Cancel
                </button>
            `;

            const cardBtn = document.querySelector(`.btn-register-now[data-id="${id}"]`);
            if (cardBtn) {
                cardBtn.className = 'btn-registered';
                cardBtn.innerHTML = '<i class="fas fa-check"></i> Registered';
                cardBtn.disabled  = true;
            }

            const card = document.getElementById(`card-${id}`);
            if (card) card.querySelector('.card-img-wrap').classList.add('is-registered');

            showToast('Registered! 🎉', `You've joined ${title}`);
            await loadEvents(); // Refreshes cards + modal via currentOpenModalId

        } else {
            modalBtn.disabled  = false;
            modalBtn.className = 'btn-register-now';
            modalBtn.innerHTML = 'Register Now';
            showToast('Oops', data.message);
        }

    } catch (err) {
        console.error('Error:', err);
        modalBtn.disabled  = false;
        modalBtn.className = 'btn-register-now';
        modalBtn.innerHTML = 'Register Now';
        showToast('Error', 'Something went wrong. Please try again.');
    }
}

function showToast(title, desc) {
    const c = document.getElementById('toastContainer');
    const t = document.createElement('div');
    t.className = 'toast-item';
    t.innerHTML = `<div class="toast-title">${title}</div><div class="toast-desc">${desc}</div>`;
    c.appendChild(t);
    setTimeout(() => { t.style.cssText += 'opacity:0;transition:opacity 0.4s'; setTimeout(() => t.remove(), 400); }, 3500);
}

// ── Filter + Search ──
let activeCategory = 'all';
let activeStatus   = 'all';

// In your existing filter-tab click listener, add these two lines after setting activeCategory/activeStatus:
document.getElementById('catDropLabel').textContent = 'Category';
document.getElementById('catDropBtn').style.color       = 'var(--color-text-muted)';
document.getElementById('catDropBtn').style.borderColor = 'var(--color-border)';
document.getElementById('catDropBtn').style.background  = 'transparent';
document.querySelectorAll('.cat-opt').forEach(o => o.classList.remove('selected'));

document.querySelectorAll('.filter-tab').forEach(btn => {
    btn.addEventListener('click', () => {
        showingRegistered = false;
        document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const type = btn.dataset.type;

        if (type === 'all') {
            activeCategory = 'all';
            activeStatus   = 'all';
        } else if (type === 'status') {
            activeCategory = 'all';
            activeStatus   = btn.dataset.status;
        } else if (type === 'category') {
            activeStatus   = 'all';
            activeCategory = btn.dataset.cat;
        }

        applyFilter();
    });
});
document.getElementById('searchInput').addEventListener('input', applyFilter);

function applyFilter() {
    const query = document.getElementById('searchInput').value.toLowerCase().trim();
    const cards = document.querySelectorAll('.event-card');
    let visible = 0;

    cards.forEach(card => {
        const id = parseInt(card.id.replace('card-', ''));
        const e  = EVENTS[id];
        if (!e) return;

        const matchesStatus   = activeStatus   === 'all' || e.status === activeStatus;
        const matchesCategory = activeCategory === 'all' || e.category === activeCategory;
        const matchesSearch   = !query || (
            e.title.toLowerCase().includes(query)     ||
            e.location.toLowerCase().includes(query)  ||
            e.category.toLowerCase().includes(query)  ||
            e.date.toLowerCase().includes(query)      ||
            e.organizer.toLowerCase().includes(query) ||
            e.desc.toLowerCase().includes(query)
        );

        const show = matchesStatus && matchesCategory && matchesSearch;
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    // Hide/show section labels based on visible cards
    ['ongoing', 'upcoming', 'completed', 'cancelled'].forEach(status => {
        const grid  = document.getElementById(status + 'Grid');
        const label = document.getElementById('label' + status.charAt(0).toUpperCase() + status.slice(1));
        if (!grid || !label) return;
        const hasVisible = [...grid.querySelectorAll('.event-card')]
            .some(c => c.style.display !== 'none');
        const statusMatch = activeStatus === 'all' || activeStatus === status;
        label.style.display = (statusMatch && hasVisible) ? 'flex' : 'none';
        grid.style.display  = statusMatch ? '' : 'none';
    });

    document.getElementById('noResults').style.display = visible === 0 ? 'block' : 'none';
}

// ── Logout modal ──
const logoutModal = document.getElementById('logoutModal');

document.getElementById('logoutBtn').addEventListener('click', function () {
    logoutModal.style.display = 'flex';
});
document.getElementById('logoutCancel').addEventListener('click', function () {
    logoutModal.style.display = 'none';
});
document.getElementById('logoutConfirm').addEventListener('click', function () {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (!csrfMeta) return;
    fetch('logout.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'csrf_token=' + encodeURIComponent(csrfMeta.content)
    })
    .then(()  => { window.location.href = '../log_in.php'; })
    .catch(() => { window.location.href = '../log_in.php'; });
});
logoutModal.addEventListener('click', function (e) {
    if (e.target === logoutModal) logoutModal.style.display = 'none';
});
</script>

</body>
</html>