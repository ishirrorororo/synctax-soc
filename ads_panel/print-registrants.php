<?php
require_once __DIR__ . '/auth_guard.php';

// Load config constants without triggering db.php (avoids SESSION_TIMEOUT_SECONDS redefinition)
if (!defined('DB_HOST')) {
    require_once __DIR__ . '/../api/config.php';
}

try {
    $pdo_ev = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_EVENTS_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die('DB connection failed: ' . $e->getMessage());
}

$event_id = (int)($_GET['event_id'] ?? 0);
if (!$event_id) die('Invalid event.');

$evStmt = $pdo_ev->prepare("SELECT title, date_label, time_label, location, organizer, capacity FROM " . DB_EVENTS_NAME . ".events WHERE id = ?");
$evStmt->execute([$event_id]);
$event = $evStmt->fetch();
if (!$event) die('Event not found.');

// Cross-database JOIN: explicitly prefix both databases
$regStmt = $pdo_ev->prepare("
    SELECT r.id, u.full_name AS name, u.email, u.student_number, r.registered_at, r.attended
    FROM " . DB_EVENTS_NAME . ".registrations r
    JOIN " . DB_NAME . ".members u ON u.id = r.user_id
    WHERE r.event_id = ?
    ORDER BY u.full_name ASC
");
$regStmt->execute([$event_id]);
$registrants = $regStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign-in Sheet – <?= htmlspecialchars($event['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            font-size: 13px;
            color: #1a1a1a;
            background: #fff;
            padding: 32px 40px;
        }

        /* ── Header ── */
        .sheet-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            border-bottom: 2.5px solid #5b21b6;
            padding-bottom: 14px;
            margin-bottom: 18px;
            gap: 24px;
        }
        .org-name {
            font-family: 'Unbounded', sans-serif;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #6d28d9;
            margin-bottom: 6px;
        }
        .event-title {
            font-family: 'Unbounded', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #1a1a1a;
            line-height: 1.2;
            margin-bottom: 10px;
        }
        .event-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
        }
        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 11.5px;
            color: #444;
        }
        .meta-label {
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.08em;
            color: #6d28d9;
        }
        .sheet-qr-area {
            text-align: center;
            flex-shrink: 0;
        }
        .qr-box {
            width: 72px;
            height: 72px;
            border: 1.5px solid #7c3aed;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            color: #6d28d9;
            text-align: center;
            line-height: 1.4;
        }

        /* ── Stats strip ── */
        .stats-strip {
            display: flex;
            gap: 0;
            border: 1px solid #ddd6fe;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        .stat-box {
            flex: 1;
            padding: 10px 16px;
            border-right: 1px solid #ddd6fe;
            text-align: center;
        }
        .stat-box:last-child { border-right: none; }
        .stat-box-label {
            font-family: 'Unbounded', sans-serif;
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6d28d9;
            margin-bottom: 3px;
        }
        .stat-box-value {
            font-size: 18px;
            font-weight: 800;
            color: #1a1a1a;
        }

        /* ── Instructions ── */
        .instructions {
            font-size: 11px;
            color: #555;
            background: #f5f3ff;
            border: 1px solid #ddd6fe;
            border-radius: 6px;
            padding: 8px 14px;
            margin-bottom: 18px;
            line-height: 1.7;
        }
        .instructions strong { color: #5b21b6; }

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead tr {
            background: #5b21b6;
            color: #fff;
        }
        thead th {
            padding: 9px 12px;
            font-family: 'Unbounded', sans-serif;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            text-align: left;
        }
        thead th.center { text-align: center; }
        tbody tr { border-bottom: 1px solid #ede9fe; }
        tbody tr:nth-child(even) { background: #faf5ff; }
        tbody tr:last-child { border-bottom: none; }
        tbody td {
            padding: 10px 12px;
            font-size: 12px;
            color: #222;
            vertical-align: middle;
        }
        tbody td.center { text-align: center; }
        .num-cell { color: #6d28d9; font-size: 11px; width: 32px; }
        .sig-cell { width: 180px; }
        .sig-line {
            border-bottom: 1px solid #7c3aed;
            height: 22px;
            margin: 0 8px;
        }
        .attended-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            background: #ede9fe;
            color: #5b21b6;
            border: 1px solid #a78bfa;
        }

        /* ── Footer ── */
        .sheet-footer {
            margin-top: 28px;
            padding-top: 14px;
            border-top: 1px solid #ddd6fe;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 24px;
        }
        .sign-block { flex: 1; }
        .sign-block-label {
            font-family: 'Unbounded', sans-serif;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6d28d9;
            margin-bottom: 28px;
        }
        .sign-block-line {
            border-top: 1px solid #5b21b6;
            padding-top: 5px;
            font-size: 10px;
            color: #888;
        }
        .printed-on {
            font-size: 9.5px;
            color: #6d28d9;
            text-align: right;
        }

        /* ── Print buttons ── */
        .no-print {
            display: flex;
            gap: 10px;
            margin-bottom: 24px;
        }
        .no-print button:first-child {
            padding: 9px 20px;
            border-radius: 9999px;
            background: #5b21b6;
            color: #fff;
            border: none;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
        }
        .no-print button:last-child {
            padding: 9px 20px;
            border-radius: 9999px;
            background: #fff;
            color: #5b21b6;
            border: 1px solid #7c3aed;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
        }

        /* ── Print ── */
        @media print {
            body { padding: 18px 24px; }
            .no-print { display: none !important; }
            tbody tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>

<!-- Print / Close buttons (hidden on print) -->
<div class="no-print" style="display:flex;gap:10px;margin-bottom:24px;">
    <button onclick="window.print()" style="padding:9px 20px;border-radius:6px;background:#1a1a1a;color:#fff;border:none;font-weight:700;font-size:13px;cursor:pointer;">
        🖨️ Print / Save as PDF
    </button>
    <button onclick="window.close()" style="padding:9px 20px;border-radius:6px;background:#f0f0f0;color:#333;border:1px solid #ddd;font-weight:700;font-size:13px;cursor:pointer;">
        ✕ Close
    </button>
</div>

<!-- Sheet header -->
<!-- Sheet header -->
<div class="sheet-header">
    <div style="display:flex;align-items:flex-start;gap:16px;">
        <!-- Logo -->
        <img src="<?= htmlspecialchars(dirname($_SERVER['PHP_SELF']) . '/../assets/image/print_logo.png') ?>"
            alt="Synctax Society"
            style="width:100px;height:100px;object-fit:contain;flex-shrink:0;margin-top:2px;"
            onerror="this.style.display='none'">
        <div>
            <div class="org-name">Synctax Society — Attendance Sheet</div>
            <div class="event-title"><?= htmlspecialchars($event['title']) ?></div>
            <div class="event-meta">
                <?php if ($event['date_label']): ?>
                <div class="meta-item">
                    <span class="meta-label">Date</span>
                    <?= htmlspecialchars($event['date_label']) ?>
                </div>
                <?php endif; ?>
                <?php if ($event['time_label']): ?>
                <div class="meta-item">
                    <span class="meta-label">Time</span>
                    <?= htmlspecialchars($event['time_label']) ?>
                </div>
                <?php endif; ?>
                <?php if ($event['location']): ?>
                <div class="meta-item">
                    <span class="meta-label">Venue</span>
                    <?= htmlspecialchars($event['location']) ?>
                </div>
                <?php endif; ?>
                <?php if ($event['organizer']): ?>
                <div class="meta-item">
                    <span class="meta-label">Organizer</span>
                    <?= htmlspecialchars($event['organizer']) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="sheet-qr-area">
        <div class="qr-box">QR<br>code<br>here</div>
        <div style="font-size:9px;color:#aaa;margin-top:4px;">optional</div>
    </div>
</div>

<!-- Stats strip -->
<?php $attended_so_far = count(array_filter($registrants, fn($r) => $r['attended'])); ?>
<div class="stats-strip">
    <div class="stat-box">
        <div class="stat-box-label">Registered</div>
        <div class="stat-box-value"><?= count($registrants) ?></div>
    </div>
    <div class="stat-box">
        <div class="stat-box-label">Capacity</div>
        <div class="stat-box-value"><?= (int)$event['capacity'] ?></div>
    </div>
    <div class="stat-box">
        <div class="stat-box-label">Confirmed attended</div>
        <div class="stat-box-value"><?= $attended_so_far ?></div>
    </div>
    <div class="stat-box">
        <div class="stat-box-label">Pending</div>
        <div class="stat-box-value"><?= count($registrants) - $attended_so_far ?></div>
    </div>
</div>

<!-- Instructions -->
<div class="instructions">
    <strong>Instructions for members:</strong> Please print your name clearly, write your student ID, and sign in the signature column to confirm your attendance.
    Attendance is required for points to be credited to your account.
</div>

<!-- Registrants table -->
<table>
    <thead>
        <tr>
            <th class="center">#</th>
            <th>Full Name</th>
            <th>Student ID</th>
            <th>Email</th>
            <th class="center">Pre-confirmed</th>
            <th>Signature</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($registrants)): ?>
        <tr>
            <td colspan="6" style="text-align:center;padding:24px;color:#aaa;">No registrants yet.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($registrants as $i => $r): ?>
        <tr>
            <td class="num-cell center"><?= $i + 1 ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($r['name']) ?></td>
            <td style="color:#555;font-size:11px;">
                <?= htmlspecialchars($r['student_number'] ?: '—') ?>
            </td>
            <td style="color:#555;font-size:11px;"><?= htmlspecialchars($r['email']) ?></td>
            <td class="center">
                <?php if ($r['attended']): ?>
                <span class="attended-badge">✓ Yes</span>
                <?php else: ?>
                <span style="color:#ccc;font-size:11px;">—</span>
                <?php endif; ?>
            </td>
            <td class="sig-cell"><div class="sig-line"></div></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<!-- Footer -->
<div class="sheet-footer">
    <div class="sign-block">
        <div class="sign-block-label">Event officer / facilitator</div>
        <div class="sign-block-line">Signature over printed name &amp; date</div>
    </div>
    <div class="sign-block">
        <div class="sign-block-label">Noted by</div>
        <div class="sign-block-line">Signature over printed name &amp; date</div>
    </div>
    <div class="printed-on">
        Printed: <?= date('F j, Y · g:i A') ?><br>
        Event ID #<?= $event_id ?>
    </div>
</div>

</body>
</html>