<?php
require_once __DIR__ . '/member_guard.php';
require_once __DIR__ . '/../api/db.php';

$session_member_id   = $_SESSION['member_id'];
$session_member_name = $_SESSION['member_name'] ?? 'Member';
$session_member_role = $_SESSION['member_role'] ?? '';

$initials = implode('', array_map(
    fn($w) => strtoupper($w[0]),
    array_slice(explode(' ', trim($session_member_name)), 0, 2)
));

$csrf         = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
$role         = htmlspecialchars($session_member_role, ENT_QUOTES, 'UTF-8');
$name         = htmlspecialchars($session_member_name, ENT_QUOTES, 'UTF-8');
$initialsHtml = htmlspecialchars($initials ?: 'ME', ENT_QUOTES, 'UTF-8');

// ── View mode: ?member_id=N  → profile, else leaderboard ─────
$view_id   = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;
$view_mode = $view_id > 0 ? 'profile' : 'leaderboard';

// ── Profile data ──────────────────────────────────────────────
$profile         = null;
$profile_rank    = 0;
$allBadges       = [];
$earnedCount     = 0;
$totalBadges     = 0;
$chartData       = [];
$totalYearPts    = 0;
$profileInitials = '?';
$isMe            = false;
$memberSince     = '';
$currentYear     = (int)date('Y');

if ($view_mode === 'profile') {
    $stmt = $pdo->prepare("
        SELECT m.id, m.full_name, m.course, m.year_level, m.section,
               m.position, m.department, m.bio, m.avatar_url,
               m.events_attended, m.created_at,
               COALESCE(mp.total_points, 0) AS total_points
        FROM members m
        LEFT JOIN member_points mp ON mp.member_id = m.id
        WHERE m.id = ?
          AND m.status = 'active'
          AND m.deleted_at IS NULL
          AND LOWER(m.role) = 'member'
    ");
    $stmt->execute([$view_id]);
    $profile = $stmt->fetch();

    if (!$profile) {
        header('Location: leaderboard.php');
        exit;
    }

    $rankStmt = $pdo->prepare("
        SELECT COUNT(*) + 1 AS rank_pos
        FROM members m2
        LEFT JOIN member_points mp2 ON mp2.member_id = m2.id
        WHERE m2.status = 'active' AND m2.deleted_at IS NULL
          AND LOWER(m2.role) = 'member'
          AND COALESCE(mp2.total_points, 0) > ?
    ");
    $rankStmt->execute([$profile['total_points']]);
    $profile_rank = (int)$rankStmt->fetchColumn();

    $allBadgeStmt = $pdo->prepare("
        SELECT b.*,
               (SELECT mb2.earned_at FROM member_badges mb2
                WHERE mb2.badge_id = b.id AND mb2.member_id = ?) AS earned_at
        FROM badges b
        WHERE b.is_active = 1
        ORDER BY b.sort_order ASC
    ");
    $allBadgeStmt->execute([$view_id]);
    $allBadges   = $allBadgeStmt->fetchAll();
    $earnedCount = count(array_filter($allBadges, fn($b) => $b['earned_at'] !== null));
    $totalBadges = count($allBadges);

    $chartStmt = $pdo->prepare("
        SELECT MONTH(created_at) AS m, COALESCE(SUM(points), 0) AS total
        FROM points_history
        WHERE member_id = ? AND points > 0 AND YEAR(created_at) = ?
        GROUP BY m
    ");
    $chartStmt->execute([$view_id, $currentYear]);
    $monthlyPts = array_fill(1, 12, 0);
    foreach ($chartStmt->fetchAll() as $row) {
        $monthlyPts[(int)$row['m']] = (int)$row['total'];
    }
    $chartData    = array_values($monthlyPts);
    $totalYearPts = array_sum($chartData);

    $profileInitials = implode('', array_map(
        fn($w) => strtoupper($w[0]),
        array_slice(explode(' ', trim($profile['full_name'])), 0, 2)
    )) ?: '?';

    $isMe        = $view_id === $session_member_id;
    $memberSince = date('F Y', strtotime($profile['created_at']));
}

// ── Member directory — always fetched (powers the search) ─────
$members = $pdo->query("
    SELECT m.id, m.full_name, m.course, m.year_level, m.section,
           m.position, m.avatar_url, m.events_attended, m.created_at,
           COALESCE(mp.total_points, 0) AS total_points,
           (SELECT COUNT(*) FROM member_badges mb WHERE mb.member_id = m.id) AS badge_count
    FROM members m
    LEFT JOIN member_points mp ON mp.member_id = m.id
    WHERE m.status = 'active'
      AND m.deleted_at IS NULL
      AND LOWER(m.role) = 'member'
    ORDER BY total_points DESC
")->fetchAll();

foreach ($members as $i => &$m) { $m['rank'] = $i + 1; }
unset($m);

$totalMembers = count($members);

// JSON array for JS search
$membersJson = json_encode(array_map(fn($m) => [
    'id'       => (int)$m['id'],
    'name'     => $m['full_name'],
    'course'   => $m['course'] ?? '',
    'year'     => $m['year_level'] ?? '',
    'rank'     => (int)$m['rank'],
    'pts'      => (int)$m['total_points'],
    'events'   => (int)$m['events_attended'],
    'badges'   => (int)$m['badge_count'],
    'avatar'   => $m['avatar_url'] ?? '',
    'is_me'    => $m['id'] === $session_member_id,
    'initials' => implode('', array_map(fn($w) => strtoupper($w[0]),
                    array_slice(explode(' ', trim($m['full_name'])), 0, 2))) ?: '?',
], $members), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$pageTitle = $view_mode === 'profile'
    ? htmlspecialchars($profile['full_name'], ENT_QUOTES) . ' — Synctax Society'
    : 'Leaderboard — Synctax Society';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $role ?>">
    <meta name="member-name" content="<?= $name ?>">
<style>
/* ── Shared panel ─────────────────────────────────────────── */
.panel-card{background:var(--color-bg-elevated);border:1px solid var(--color-border);border-radius:18px;box-shadow:0 0 28px rgba(168,85,247,.05);overflow:visible;margin-bottom:20px}
.panel-header{padding:14px 22px;font-size:.74rem;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--color-text-secondary);border-bottom:1px solid var(--color-border);display:flex;align-items:center;gap:8px;background:rgba(168,85,247,.025);border-radius:18px 18px 0 0}
.panel-header i{color:var(--color-purple-400)}
.panel-header-right{font-size:.72rem;color:var(--color-text-muted);font-weight:500;margin-left:auto;text-transform:none;letter-spacing:0}

/* ── Member search bar ────────────────────────────────────── */
.member-search-section{position:relative;margin-bottom:22px}
.member-search-outer{display:flex;align-items:center;background:rgba(255,255,255,.04);border:1px solid rgba(168,85,247,.25);border-radius:14px;transition:border-color .18s,box-shadow .18s}
.member-search-outer:focus-within{border-color:var(--color-purple-500);box-shadow:0 0 0 3px rgba(168,85,247,.12)}
.member-search-icon{padding:0 14px 0 18px;color:var(--color-text-muted);font-size:.88rem;pointer-events:none;flex-shrink:0}
#memberSearchInput{flex:1;background:transparent;border:none;outline:none;padding:13px 0;color:var(--color-text-primary);font-size:.9rem;font-family:var(--font-sans)}
#memberSearchInput::placeholder{color:var(--color-text-muted)}
.member-search-clear{padding:0 16px;color:var(--color-text-muted);cursor:pointer;font-size:.82rem;display:none;background:none;border:none;transition:color .15s;align-items:center}
.member-search-clear:hover{color:var(--color-text-primary)}
.member-search-clear.visible{display:flex}

/* dropdown */
.member-search-dropdown{position:absolute;top:calc(100% + 6px);left:0;right:0;background:#1a1525;border:1px solid rgba(168,85,247,.25);border-radius:14px;box-shadow:0 16px 48px rgba(0,0,0,.55);z-index:999;display:none;max-height:380px;overflow-y:auto}
.member-search-dropdown.open{display:block}
.msd-item{display:flex;align-items:center;gap:12px;padding:11px 16px;cursor:pointer;transition:background .12s;border-bottom:1px solid rgba(255,255,255,.04);text-decoration:none;color:inherit}
.msd-item:last-child{border-bottom:none}
.msd-item:hover,.msd-item.focused{background:rgba(168,85,247,.1)}
.msd-avatar{width:38px;height:38px;border-radius:50%;background:var(--gradient-primary);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.8rem;color:#fff;border:2px solid rgba(168,85,247,.3);overflow:hidden;position:relative;flex-shrink:0}
.msd-avatar img{width:100%;height:100%;object-fit:cover;position:absolute;inset:0;border-radius:50%}
.msd-info{flex:1;min-width:0}
.msd-name{font-size:.86rem;font-weight:700;color:var(--color-text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.msd-sub{font-size:.7rem;color:var(--color-text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.msd-rank{font-size:.7rem;font-weight:800;color:var(--color-purple-400);font-family:var(--font-display);flex-shrink:0}
.msd-rank.r1{color:#fbbf24}.msd-rank.r2{color:#94a3b8}.msd-rank.r3{color:#d97706}
.msd-you{font-size:.58rem;font-weight:700;background:rgba(168,85,247,.12);border:1px solid rgba(168,85,247,.28);color:var(--color-purple-300);padding:1px 7px;border-radius:999px;flex-shrink:0}
.msd-empty{padding:24px 16px;text-align:center;color:var(--color-text-muted);font-size:.83rem}
.msd-empty i{display:block;font-size:1.4rem;margin-bottom:8px;opacity:.25}

/* ── Directory grid (Enter results) ──────────────────────── */
@keyframes fadeSlideIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
.dir-results-wrap{animation:fadeSlideIn .25s ease}
.dir-results-header{font-size:.76rem;color:var(--color-text-muted);margin-bottom:14px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.dir-results-header strong{color:var(--color-purple-300)}
.dir-results-back{display:inline-flex;align-items:center;gap:6px;padding:5px 14px;border-radius:999px;border:1px solid rgba(168,85,247,.2);background:rgba(168,85,247,.07);color:var(--color-purple-300);font-size:.73rem;font-weight:600;cursor:pointer;transition:all .15s;margin-left:auto}
.dir-results-back:hover{background:rgba(168,85,247,.15);border-color:rgba(168,85,247,.45)}
.members-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(196px,1fr));gap:14px}
.member-card{background:rgba(255,255,255,.025);border:1px solid rgba(168,85,247,.12);border-radius:18px;padding:22px 16px 16px;text-align:center;cursor:pointer;transition:all .22s ease;position:relative;overflow:hidden;text-decoration:none;display:block;color:inherit}
.member-card::after{content:'';position:absolute;inset:0;background:radial-gradient(circle at 50% 0%,rgba(168,85,247,.08),transparent 70%);opacity:0;transition:opacity .22s;border-radius:18px}
.member-card:hover{border-color:rgba(168,85,247,.42);transform:translateY(-5px);box-shadow:0 16px 44px rgba(168,85,247,.17);text-decoration:none;color:inherit}
.member-card:hover::after{opacity:1}
.mc-rank{position:absolute;top:10px;left:12px;font-size:.65rem;font-weight:800;color:var(--color-purple-400);font-family:var(--font-display)}
.mc-rank.r1{color:#fbbf24}.mc-rank.r2{color:#94a3b8}.mc-rank.r3{color:#d97706}
.mc-you{position:absolute;top:10px;right:10px;font-size:.57rem;font-weight:700;color:var(--color-purple-300);background:rgba(168,85,247,.12);padding:2px 7px;border-radius:999px;border:1px solid rgba(168,85,247,.28)}
.mc-avatar{width:66px;height:66px;border-radius:50%;background:var(--gradient-primary);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.25rem;color:#fff;margin:0 auto 12px;border:3px solid rgba(168,85,247,.32);box-shadow:0 0 20px rgba(168,85,247,.22);overflow:hidden;position:relative;transition:box-shadow .22s}
.member-card:hover .mc-avatar{box-shadow:0 0 32px rgba(168,85,247,.45);border-color:rgba(168,85,247,.6)}
.mc-avatar img{width:100%;height:100%;object-fit:cover;border-radius:50%;position:absolute;inset:0}
.mc-name{font-weight:700;font-size:.87rem;color:var(--color-text-primary);margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mc-course{font-size:.69rem;color:var(--color-text-muted);margin-bottom:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mc-stats{display:flex;justify-content:center;gap:14px;margin-bottom:12px}
.mc-stat{text-align:center}
.mc-stat-val{font-size:.84rem;font-weight:800;color:var(--color-purple-300);font-family:var(--font-display);line-height:1.1}
.mc-stat-lbl{font-size:.59rem;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.06em}
.mc-view-pill{display:inline-flex;align-items:center;gap:5px;padding:5px 14px;border-radius:999px;background:rgba(168,85,247,.09);border:1px solid rgba(168,85,247,.22);color:var(--color-purple-300);font-size:.69rem;font-weight:700;transition:all .15s}
.member-card:hover .mc-view-pill{background:rgba(168,85,247,.2);border-color:rgba(168,85,247,.5)}
.dir-empty{grid-column:1/-1;text-align:center;padding:56px 20px;color:var(--color-text-muted);font-size:.88rem}
.dir-empty i{font-size:2.4rem;display:block;margin-bottom:12px;opacity:.22}

/* ── Leaderboard styles ───────────────────────────────────── */
.lb-standing-card{background:linear-gradient(135deg,rgba(168,85,247,.1),rgba(124,58,237,.05));border:1px solid rgba(168,85,247,.28);border-radius:var(--radius-lg);padding:18px 22px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:22px;box-shadow:var(--shadow-glow);transition:var(--transition)}
.lb-standing-card:hover{border-color:rgba(168,85,247,.45);box-shadow:var(--shadow-glow-strong);transform:translateY(-2px)}
.lb-standing-left{display:flex;align-items:center;gap:14px}
.lb-standing-rank{width:54px;height:54px;border-radius:var(--radius-md);background:rgba(168,85,247,.2);border:1px solid rgba(168,85,247,.35);display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0}
.lb-standing-rank .rank-num{font-family:var(--font-display);font-size:1.3rem;font-weight:800;color:var(--color-purple-400);line-height:1}
.lb-standing-rank .rank-lbl{font-size:.58rem;color:var(--color-text-muted);font-weight:600;letter-spacing:.08em;text-transform:uppercase;margin-top:2px}
.lb-standing-info .standing-name{font-size:.95rem;font-weight:700;color:var(--color-text-primary);margin-bottom:3px}
.lb-standing-info .standing-sub{font-size:.76rem;color:var(--color-text-secondary)}
.lb-standing-mid{display:flex;gap:24px}
.lb-standing-stat{text-align:center}
.lb-standing-stat .sv{font-family:var(--font-display);font-size:1.1rem;font-weight:800;color:var(--color-purple-400)}
.lb-standing-stat .sl{font-size:.65rem;color:var(--color-text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.06em;margin-top:2px}
.lb-standing-right{text-align:right}
.lb-standing-right .pts-next{font-size:.82rem;font-weight:700;color:var(--warning-color);display:block;margin-bottom:2px}
.lb-standing-right .pts-next-sub{font-size:.72rem;color:var(--color-text-muted)}
.lb-col-heads{display:flex;align-items:center;gap:13px;padding:7px 18px;background:rgba(255,255,255,.02);border-bottom:1px solid var(--color-border);font-size:.65rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--color-text-muted)}
.lbch-rank{width:30px;flex-shrink:0;text-align:center}
.lbch-av{width:36px;flex-shrink:0}
.lbch-name{flex:1}
.lbch-bdg{min-width:90px;text-align:center}
.lbch-pts{min-width:90px;text-align:right}

/* clickable lb row */
.lb-row{display:flex;align-items:center;gap:13px;padding:10px 18px;cursor:pointer;transition:background .14s,transform .14s;border-bottom:1px solid rgba(255,255,255,.03);text-decoration:none;color:inherit}
.lb-row:last-child{border-bottom:none}
.lb-row:hover{background:rgba(168,85,247,.08) !important;transform:translateX(3px)}
.lb-row .lb-badge{min-width:90px;text-align:center;align-self:center}
.lb-row .lb-pts{min-width:90px;text-align:right;align-self:center}
.lb-row .lb-name{flex:1}
.lb-row.top1{background:rgba(251,191,36,.04)}
.lb-row.top2{background:rgba(148,163,184,.025)}
.lb-row.top3{background:rgba(205,124,47,.035)}
.lb-row.top1 .lb-rank{color:#fbbf24}
.lb-row.top2 .lb-rank{color:#94a3b8}
.lb-row.top3 .lb-rank{color:#cd7c2f}
.lb-row-arrow{color:var(--color-text-muted);font-size:.68rem;flex-shrink:0;opacity:0;transition:opacity .14s;margin-left:2px}
.lb-row:hover .lb-row-arrow{opacity:1}

/* podium clickable */
.podium-slot{cursor:pointer;transition:transform .18s}
.podium-slot:hover{transform:translateY(-5px)}
@keyframes floatCrown{0%,100%{transform:translateX(-50%) translateY(0)}50%{transform:translateX(-50%) translateY(-5px)}}
.podium-crown{position:absolute;left:50%;transform:translateX(-50%);animation:floatCrown 3s ease-in-out infinite;filter:drop-shadow(0 2px 8px rgba(251,191,36,.7))}
.podium-wrap{position:relative;background:var(--glass-bg);border:1px solid var(--glass-border);border-radius:var(--radius-lg);padding:32px 20px 0;overflow:hidden}
.podium-wrap::before{content:'';position:absolute;top:0;left:50%;transform:translateX(-50%);width:260px;height:80px;background:radial-gradient(ellipse at 50% 0%,rgba(245,158,11,.13) 0%,transparent 70%);pointer-events:none}
.podium-wrap .podium{margin-bottom:0;padding:0}
.lb-section-label{display:flex;align-items:center;gap:8px;font-size:.65rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--color-text-muted);margin-bottom:12px}
.lb-section-label::after{content:'';flex:1;height:1px;background:var(--color-border)}
.lb-skeleton{padding:18px;text-align:center;color:var(--color-text-muted);font-size:.84rem}
.lb-skeleton i{display:block;font-size:1.4rem;margin-bottom:8px;opacity:.4}
.lb-not-ranked{background:rgba(168,85,247,.05);border:1px dashed rgba(168,85,247,.25);border-radius:var(--radius-lg);padding:16px 22px;margin-bottom:22px;font-size:.84rem;color:var(--color-text-muted);text-align:center}
.badge-plat{background:rgba(192,132,252,.15);color:#c084fc;border:1px solid rgba(192,132,252,.3)}
.badge-gold{background:rgba(245,158,11,.12);color:#f59e0b;border:1px solid rgba(245,158,11,.3)}
.badge-silv{background:rgba(148,163,184,.12);color:#94a3b8;border:1px solid rgba(148,163,184,.3)}
.badge-brnz{background:rgba(205,124,47,.12);color:#cd7c2f;border:1px solid rgba(205,124,47,.3)}
.badge-rise{background:rgba(96,165,250,.12);color:#60a5fa;border:1px solid rgba(96,165,250,.3)}
.lb-empty{padding:40px 20px;text-align:center;color:var(--color-text-muted)}
.lb-empty i{font-size:2rem;margin-bottom:12px;display:block;opacity:.35}
.lb-top20-note{text-align:center;font-size:.72rem;color:var(--color-text-muted);padding:14px 0 8px;border-top:1px solid var(--color-border);margin-top:4px}
.lb-top20-note i{margin-right:4px;opacity:.6}

/* ── Profile view ─────────────────────────────────────────── */
@keyframes profileFadeIn{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:translateY(0)}}
.profile-view{animation:profileFadeIn .32s ease}
.profile-back{display:inline-flex;align-items:center;gap:7px;padding:7px 16px;border-radius:999px;border:1px solid rgba(168,85,247,.2);background:rgba(168,85,247,.07);color:var(--color-purple-300);font-size:.76rem;font-weight:600;text-decoration:none;margin-bottom:22px;transition:all .15s;width:fit-content}
.profile-back:hover{background:rgba(168,85,247,.15);border-color:rgba(168,85,247,.45);color:var(--color-purple-200);text-decoration:none}
.profile-hero{border-radius:22px;border:1px solid rgba(168,85,247,.18);overflow:hidden;margin-bottom:22px;position:relative}
.profile-hero-bg{height:112px;background:linear-gradient(135deg,rgba(168,85,247,.28) 0%,rgba(124,58,237,.2) 40%,rgba(59,130,246,.14) 100%);position:relative}
.profile-hero-bg::before{content:'';position:absolute;inset:0;background:repeating-linear-gradient(45deg,rgba(168,85,247,.05) 0px,rgba(168,85,247,.05) 1px,transparent 1px,transparent 28px)}
.profile-hero-body{background:var(--color-bg-elevated);padding:0 28px 26px;position:relative}
.profile-hero-avatar{width:96px;height:96px;border-radius:50%;background:var(--gradient-primary);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:2.1rem;color:#fff;border:4px solid var(--color-bg-elevated);box-shadow:0 0 0 3px rgba(168,85,247,.4),0 8px 32px rgba(168,85,247,.3);overflow:hidden;position:relative;margin-top:-48px;margin-bottom:14px}
.profile-hero-avatar img{width:100%;height:100%;object-fit:cover;border-radius:50%;position:absolute;inset:0}
.profile-rank-crown{position:absolute;top:-8px;left:50%;transform:translateX(-50%);font-size:1rem;line-height:1;filter:drop-shadow(0 2px 4px rgba(0,0,0,.5));z-index:1}
.profile-hero-info{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap}
.phi-name{font-size:1.5rem;font-weight:800;color:var(--color-text-primary);font-family:var(--font-display);margin-bottom:6px;line-height:1.2;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.phi-you-tag{font-size:.62rem;font-weight:700;background:rgba(168,85,247,.15);border:1px solid rgba(168,85,247,.3);color:var(--color-purple-300);padding:2px 10px;border-radius:999px;font-family:var(--font-sans);vertical-align:middle}
.phi-tags{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px}
.phi-tag{display:inline-flex;align-items:center;gap:5px;padding:3px 11px;border-radius:999px;font-size:.71rem;font-weight:600;border:1px solid}
.phi-tag-course{background:rgba(96,165,250,.1);color:#60a5fa;border-color:rgba(96,165,250,.22)}
.phi-tag-year{background:rgba(52,211,153,.1);color:#34d399;border-color:rgba(52,211,153,.22)}
.phi-tag-section{background:rgba(251,191,36,.1);color:#fbbf24;border-color:rgba(251,191,36,.22)}
.phi-tag-pos{background:rgba(168,85,247,.1);color:#c084fc;border-color:rgba(168,85,247,.22)}
.phi-bio{font-size:.84rem;color:var(--color-text-secondary);line-height:1.65;font-style:italic;max-width:560px;padding:10px 14px;background:rgba(168,85,247,.04);border-left:2px solid rgba(168,85,247,.3);border-radius:0 8px 8px 0;margin-top:8px}
.phi-since{font-size:.7rem;color:var(--color-text-muted);margin-top:10px;display:flex;align-items:center;gap:5px}
.phi-since i{color:var(--color-purple-400)}
.phi-stats{display:flex;gap:12px;flex-wrap:wrap;align-self:flex-end;padding-bottom:2px}
.phi-stat{text-align:center;background:rgba(255,255,255,.03);border:1px solid rgba(168,85,247,.12);border-radius:14px;padding:12px 20px;min-width:82px}
.phi-stat-val{font-size:1.2rem;font-weight:800;color:var(--color-purple-300);font-family:var(--font-display);line-height:1}
.phi-stat-val.gold{color:#fbbf24}.phi-stat-val.silver{color:#94a3b8}.phi-stat-val.bronze{color:#d97706}
.phi-stat-lbl{font-size:.6rem;font-weight:700;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.07em;margin-top:3px}
.info-rows{padding:6px 0}
.info-row{display:flex;align-items:center;gap:12px;padding:12px 22px;border-bottom:1px solid rgba(255,255,255,.04)}
.info-row:last-child{border-bottom:none}
.info-row-icon{width:32px;height:32px;border-radius:9px;background:rgba(168,85,247,.09);display:flex;align-items:center;justify-content:center;color:var(--color-purple-400);font-size:.78rem;flex-shrink:0}
.info-row-lbl{font-size:.66rem;font-weight:700;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.06em;margin-bottom:1px}
.info-row-val{font-size:.82rem;color:var(--color-text-secondary);font-weight:500}
.chart-wrap{padding:18px 20px}
.chart-mini-stats{display:flex;gap:10px;padding:0 20px 18px;flex-wrap:wrap}
.cms{flex:1;min-width:90px;border-radius:12px;padding:10px 14px;text-align:center}
.cms-val{font-size:.98rem;font-weight:800;font-family:var(--font-display);line-height:1}
.cms-lbl{font-size:.6rem;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:.06em;margin-top:3px}
.badges-grid-wrap{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px;padding:16px 20px}
.badge-tile{border-radius:14px;border:1px solid;padding:14px 12px;display:flex;flex-direction:column;align-items:center;gap:7px;text-align:center;transition:transform .18s;position:relative}
.badge-tile:hover{transform:translateY(-3px)}
.badge-tile.locked{opacity:.38;filter:grayscale(1)}
.badge-icon-box{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem}
.badge-tile-name{font-size:.71rem;font-weight:700;line-height:1.3}
.badge-tile-desc{font-size:.62rem;color:var(--color-text-muted);line-height:1.4}
.badge-earned-tag{font-size:.58rem;font-weight:700;color:#34d399;display:flex;align-items:center;gap:3px}
.badge-locked-tag{font-size:.58rem;color:var(--color-text-muted)}
.badge-check{position:absolute;top:8px;right:8px;width:16px;height:16px;background:#34d399;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.46rem;color:#0a0a14}
.badges-empty{grid-column:1/-1;text-align:center;padding:28px;color:var(--color-text-muted);font-size:.82rem}
.badges-empty i{font-size:1.8rem;display:block;margin-bottom:8px;opacity:.22}
@media(max-width:600px){.profile-hero-info{flex-direction:column}.phi-stats{align-self:flex-start}.lb-standing-mid{display:none}}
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
                <div class="user-pts"><?= $role ?></div>
            </div>
        </div>

        <ul class="nav-menu" id="navMenu">
            <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link active" href="leaderboard.php"><i class="fas fa-ranking-star"></i><span class="nav-text">Leaderboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="events.php"><i class="fas fa-calendar-alt"></i><span class="nav-text">Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="vote.php"><i class="fas fa-vote-yea"></i><span class="nav-text">Voting</span></a></li>
            <li class="nav-item"><a class="nav-link" href="announcements.php"><i class="fas fa-bell"></i><span class="nav-text">Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link" href="badges.php"><i class="fas fa-shield-halved"></i><span class="nav-text">Badges</span></a></li>
            <li class="nav-item"><a class="nav-link" href="profile.php"><i class="fas fa-user-circle"></i><span class="nav-text">Profile</span></a></li>
        </ul>

        <button class="btn-logout" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text logout-text">Logout</span>
        </button>
    </nav>

    <!-- ══ MAIN ══ -->
    <div class="main-wrapper" id="mainWrapper">

        <header class="top-header">
            <button class="btn-menu-toggle-mobile" id="mobileMenuToggle" aria-label="Open menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="header-left-group">
                <div class="header-tagline-block">
                    <div class="logo-img-wrap">
                        <img src="assets2/image/logo1.png" alt="Logo">
                    </div>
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

<?php if ($view_mode === 'profile'): ?>
<!-- ══ PROFILE VIEW ══════════════════════════════════════════ -->
        <div class="profile-view">

        <a href="leaderboard.php" class="profile-back">
            <i class="fas fa-arrow-left"></i> Back to Leaderboard
        </a>

        <!-- Hero -->
        <div class="profile-hero">
            <div class="profile-hero-bg"></div>
            <div class="profile-hero-body">
                <div class="profile-hero-avatar">
                    <?php if ($profile_rank <= 3): ?>
                    <div class="profile-rank-crown"><?= $profile_rank === 1 ? '👑' : ($profile_rank === 2 ? '🥈' : '🥉') ?></div>
                    <?php endif; ?>
                    <?= htmlspecialchars($profileInitials, ENT_QUOTES) ?>
                    <?php if (!empty($profile['avatar_url'])): ?>
                    <img src="../ads_panel/<?= htmlspecialchars($profile['avatar_url'], ENT_QUOTES) ?>" alt="">
                    <?php endif; ?>
                </div>

                <div class="profile-hero-info">
                    <div>
                        <div class="phi-name">
                            <?= htmlspecialchars($profile['full_name'], ENT_QUOTES) ?>
                            <?php if ($isMe): ?><span class="phi-you-tag">You</span><?php endif; ?>
                        </div>
                        <div class="phi-tags">
                            <?php if ($profile['course']): ?>
                            <span class="phi-tag phi-tag-course"><i class="fas fa-graduation-cap"></i><?= htmlspecialchars($profile['course'], ENT_QUOTES) ?></span>
                            <?php endif; ?>
                            <?php if ($profile['year_level']): ?>
                            <span class="phi-tag phi-tag-year"><i class="fas fa-layer-group"></i>Year <?= htmlspecialchars($profile['year_level'], ENT_QUOTES) ?></span>
                            <?php endif; ?>
                            <?php if ($profile['section']): ?>
                            <span class="phi-tag phi-tag-section"><i class="fas fa-door-open"></i><?= htmlspecialchars($profile['section'], ENT_QUOTES) ?></span>
                            <?php endif; ?>
                            <?php if ($profile['position']): ?>
                            <span class="phi-tag phi-tag-pos"><i class="fas fa-briefcase"></i><?= htmlspecialchars($profile['position'], ENT_QUOTES) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($profile['bio'])): ?>
                        <div class="phi-bio"><?= htmlspecialchars($profile['bio'], ENT_QUOTES) ?></div>
                        <?php endif; ?>
                        <div class="phi-since"><i class="fas fa-calendar-check"></i> Member since <?= $memberSince ?></div>
                    </div>

                    <div class="phi-stats">
                        <?php $rankColor = $profile_rank === 1 ? 'gold' : ($profile_rank === 2 ? 'silver' : ($profile_rank === 3 ? 'bronze' : '')); ?>
                        <div class="phi-stat">
                            <div class="phi-stat-val <?= $rankColor ?>">#<?= $profile_rank ?></div>
                            <div class="phi-stat-lbl">Rank</div>
                        </div>
                        <div class="phi-stat">
                            <div class="phi-stat-val"><?= number_format($profile['total_points']) ?></div>
                            <div class="phi-stat-lbl">Points</div>
                        </div>
                        <div class="phi-stat">
                            <div class="phi-stat-val"><?= (int)$profile['events_attended'] ?></div>
                            <div class="phi-stat-lbl">Events</div>
                        </div>
                        <div class="phi-stat">
                            <div class="phi-stat-val"><?= $earnedCount ?></div>
                            <div class="phi-stat-lbl">Badges</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Info + Chart -->
        <div class="row">
            <div class="col-lg-4 mb-3">
                <div class="panel-card h-100">
                    <div class="panel-header"><i class="fas fa-id-card"></i> Member Info</div>
                    <div class="info-rows">
                        <?php
                        $infoItems = [
                            ['fa-graduation-cap', 'Course',     $profile['course']],
                            ['fa-layer-group',    'Year Level', $profile['year_level']],
                            ['fa-door-open',      'Section',    $profile['section']],
                            ['fa-briefcase',      'Position',   $profile['position']],
                            ['fa-building',       'Department', $profile['department']],
                        ];
                        $hasAny = false;
                        foreach ($infoItems as [$icon, $label, $val]):
                            if (!$val) continue; $hasAny = true;
                        ?>
                        <div class="info-row">
                            <div class="info-row-icon"><i class="fas <?= $icon ?>"></i></div>
                            <div>
                                <div class="info-row-lbl"><?= $label ?></div>
                                <div class="info-row-val"><?= htmlspecialchars($val, ENT_QUOTES) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (!$hasAny): ?>
                        <div style="padding:22px;text-align:center;color:var(--color-text-muted);font-size:.81rem;font-style:italic;">No info available.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-8 mb-3">
                <div class="panel-card h-100">
                    <div class="panel-header">
                        <i class="fas fa-chart-line"></i> Points Overview
                        <span style="margin-left:auto;font-size:.7rem;color:var(--color-text-muted);text-transform:none;letter-spacing:0;font-weight:500;"><?= $currentYear ?></span>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="pointsChart" style="max-height:210px;"></canvas>
                    </div>
                    <div class="chart-mini-stats">
                        <div class="cms" style="background:rgba(168,85,247,.07);border:1px solid rgba(168,85,247,.14);">
                            <div class="cms-val" style="color:var(--color-purple-300);"><?= number_format($totalYearPts) ?></div>
                            <div class="cms-lbl"><?= $currentYear ?> Total</div>
                        </div>
                        <div class="cms" style="background:rgba(52,211,153,.07);border:1px solid rgba(52,211,153,.14);">
                            <div class="cms-val" style="color:#34d399;"><?= number_format($profile['total_points']) ?></div>
                            <div class="cms-lbl">All-Time</div>
                        </div>
                        <?php if (max($chartData) > 0):
                            $peakIdx   = array_search(max($chartData), $chartData);
                            $peakNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                        ?>
                        <div class="cms" style="background:rgba(251,191,36,.07);border:1px solid rgba(251,191,36,.14);">
                            <div class="cms-val" style="color:#fbbf24;"><?= $peakNames[$peakIdx] ?></div>
                            <div class="cms-lbl">Peak Month</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Badges -->
        <div class="panel-card">
            <div class="panel-header">
                <i class="fas fa-shield-halved"></i> Badges &amp; Achievements
                <span style="margin-left:auto;font-size:.7rem;color:var(--color-text-muted);text-transform:none;letter-spacing:0;font-weight:500;"><?= $earnedCount ?> / <?= $totalBadges ?> earned</span>
            </div>
            <?php if (empty($allBadges)): ?>
            <div class="badges-empty"><i class="fas fa-shield-halved"></i>No badges configured yet.</div>
            <?php else: ?>
            <div class="badges-grid-wrap">
                <?php foreach ($allBadges as $b):
                    $isEarned   = $b['earned_at'] !== null;
                    $earnedDate = $isEarned ? date('M j, Y', strtotime($b['earned_at'])) : null;
                    $bColor  = htmlspecialchars($b['color'],        ENT_QUOTES);
                    $bBg     = htmlspecialchars($b['bg_color'],     ENT_QUOTES);
                    $bBorder = htmlspecialchars($b['border_color'], ENT_QUOTES);
                ?>
                <div class="badge-tile <?= $isEarned ? '' : 'locked' ?>" style="background:<?= $bBg ?>;border-color:<?= $bBorder ?>;">
                    <?php if ($isEarned): ?><div class="badge-check"><i class="fas fa-check"></i></div><?php endif; ?>
                    <div class="badge-icon-box" style="background:<?= $bBg ?>;<?= $isEarned ? "box-shadow:0 0 14px {$bBg};" : '' ?>">
                        <i class="<?= htmlspecialchars($b['icon'], ENT_QUOTES) ?>" style="color:<?= $bColor ?>;"></i>
                    </div>
                    <div class="badge-tile-name" style="color:<?= $bColor ?>;"><?= htmlspecialchars($b['name'], ENT_QUOTES) ?></div>
                    <div class="badge-tile-desc"><?= htmlspecialchars($b['description'], ENT_QUOTES) ?></div>
                    <?php if ($isEarned): ?>
                    <div class="badge-earned-tag"><i class="fas fa-check-circle"></i><?= $earnedDate ?></div>
                    <?php else: ?>
                    <div class="badge-locked-tag"><i class="fas fa-lock"></i> Not earned</div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        </div><!-- /profile-view -->

<?php else: /* LEADERBOARD VIEW */ ?>
<!-- ══ LEADERBOARD VIEW ══════════════════════════════════════ -->
            <div class="page-header">
                <h1>Leaderboard</h1>
                <p>See how you stack up against other members</p>
            </div>

            <!-- ── Member Search Bar ── -->
            <div class="member-search-section" id="memberSearchSection">
                <div class="member-search-outer">
                    <span class="member-search-icon"><i class="fas fa-search"></i></span>
                    <input type="text" id="memberSearchInput"
                           placeholder="Search member… press Enter to see all results"
                           autocomplete="off" spellcheck="false">
                    <button class="member-search-clear" id="memberSearchClear" title="Clear">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="member-search-dropdown" id="memberSearchDropdown"></div>
            </div>

            <!-- ── Directory Results (Enter key) ── -->
            <div id="directoryResults" style="display:none;"></div>

            <!-- ── Leaderboard (hidden when directory shown) ── -->
            <div id="leaderboardContent">

                <div id="standingCard">
                    <div class="lb-skeleton"><i class="fas fa-spinner fa-spin"></i> Loading your standing…</div>
                </div>

                <div class="lb-filters">
                    <button class="lb-filter active" data-period="all_time">All Time</button>
                    <button class="lb-filter"        data-period="this_month">This Month</button>
                    <button class="lb-filter"        data-period="this_week">This Week</button>
                </div>

                <div class="lb-section-label">Top 3 Members</div>
                <div class="podium-wrap mb-4" id="podiumWrap">
                    <div class="lb-skeleton" style="padding:40px 20px;"><i class="fas fa-spinner fa-spin"></i> Loading podium…</div>
                </div>

                <div class="lb-section-label">Full Rankings</div>
                <div class="panel-card">
                    <div class="panel-header">
                        <i class="fas fa-list-ol"></i> All Members
                        <span class="panel-header-right" id="totalCountLabel"></span>
                    </div>
                    <div class="lb-col-heads">
                        <span class="lbch-rank">#</span>
                        <span class="lbch-av"></span>
                        <span class="lbch-name">Member</span>
                        <span class="lbch-bdg">Tier</span>
                        <span class="lbch-pts">Points</span>
                    </div>
                    <div id="rankingsBody" style="padding:6px 0;">
                        <div class="lb-skeleton"><i class="fas fa-spinner fa-spin"></i> Loading rankings…</div>
                    </div>
                </div>

            </div><!-- /leaderboardContent -->
<?php endif; ?>

        </main>
    </div>
</div>

<!-- Logout Modal -->
<div id="logoutModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.6);backdrop-filter:blur(4px);align-items:center;justify-content:center;">
    <div style="background:#1a1525;border:1px solid rgba(168,85,247,.3);border-radius:16px;padding:28px 32px;max-width:380px;width:90%;text-align:center;box-shadow:0 0 40px rgba(168,85,247,.15);">
        <div style="width:52px;height:52px;border-radius:14px;background:rgba(239,68,68,.15);color:#f87171;display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 16px;"><i class="fas fa-sign-out-alt"></i></div>
        <h5 style="color:#f1f0f5;font-weight:700;margin-bottom:8px;">Logout</h5>
        <p style="color:#a09bb5;font-size:.85rem;margin-bottom:24px;">Are you sure you want to logout?</p>
        <div style="display:flex;gap:10px;justify-content:center;">
            <button id="logoutCancel"  style="padding:9px 24px;border-radius:999px;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.05);color:#a09bb5;font-size:.82rem;font-weight:600;cursor:pointer;">Cancel</button>
            <button id="logoutConfirm" style="padding:9px 24px;border-radius:999px;border:none;background:linear-gradient(135deg,#a855f7,#7c3aed);color:#fff;font-size:.82rem;font-weight:600;cursor:pointer;">Yes, Logout</button>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<?php if ($view_mode === 'profile'): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
<?php endif; ?>
<script src="script.js"></script>
<script>
/* ════════ SHARED ════════════════════════════════════════════ */
function escHtml(s) {
    return String(s).replace(/[&<>"']/g, function(c){
        return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
}
// Logout
(function(){
    var modal = document.getElementById('logoutModal');
    document.getElementById('logoutBtn').onclick = function(){ modal.style.display='flex'; };
    document.getElementById('logoutCancel').onclick = function(){ modal.style.display='none'; };
    document.getElementById('logoutConfirm').onclick = function(){
        var c = document.querySelector('meta[name="csrf-token"]');
        if(!c) return;
        fetch('logout.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'csrf_token='+encodeURIComponent(c.content)})
            .finally(function(){ window.location.href='../log_in.php'; });
    };
    modal.onclick = function(e){ if(e.target===modal) modal.style.display='none'; };
})();

<?php if ($view_mode === 'profile'): ?>
/* ════════ PROFILE: Points chart ════════════════════════════ */
(function(){
    var data   = <?= json_encode($chartData, JSON_NUMERIC_CHECK) ?>;
    var labels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    var ctx    = document.getElementById('pointsChart').getContext('2d');
    new Chart(ctx, {
        type:'line',
        data:{
            labels:labels,
            datasets:[{
                label:'Points Earned', data:data, fill:true,
                backgroundColor:function(c){
                    var g=c.chart.ctx.createLinearGradient(0,0,0,220);
                    g.addColorStop(0,'rgba(168,85,247,.22)');
                    g.addColorStop(1,'rgba(168,85,247,.01)');
                    return g;
                },
                borderColor:'#a855f7',pointBackgroundColor:'#c084fc',
                pointBorderColor:'#0e0a1a',pointBorderWidth:2,
                pointRadius:5,pointHoverRadius:7,borderWidth:2.5,tension:0.4
            }]
        },
        options:{
            responsive:true,
            interaction:{mode:'index',intersect:false},
            plugins:{
                legend:{display:false},
                tooltip:{backgroundColor:'rgba(14,10,26,.95)',borderColor:'rgba(168,85,247,.3)',borderWidth:1,titleColor:'#f1f0f5',bodyColor:'#a09bb5',padding:10,
                    callbacks:{label:function(c){return ' '+c.parsed.y.toLocaleString()+' pts';}}}
            },
            scales:{
                x:{grid:{color:'rgba(255,255,255,.04)'},ticks:{color:'#6b6480',font:{size:11}}},
                y:{beginAtZero:true,grid:{color:'rgba(255,255,255,.04)'},ticks:{color:'#6b6480',font:{size:11},callback:function(v){return v.toLocaleString();}}}
            }
        }
    });
})();

<?php else: /* leaderboard JS */ ?>
/* ════════ MEMBER DIRECTORY DATA ════════════════════════════ */
var ALL_MEMBERS = <?= $membersJson ?>;

/* ════════ SEARCH ════════════════════════════════════════════ */
var searchInput      = document.getElementById('memberSearchInput');
var searchDropdown   = document.getElementById('memberSearchDropdown');
var searchClear      = document.getElementById('memberSearchClear');
var directoryResults = document.getElementById('directoryResults');
var lbContent        = document.getElementById('leaderboardContent');
var focusedIdx       = -1;

function rcls(r){ return r===1?'r1':r===2?'r2':r===3?'r3':''; }

function dropdownAvatarHtml(m){
    var img = m.avatar ? '<img src="../ads_panel/'+escHtml(m.avatar)+'" alt="" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0;border-radius:50%;">' : '';
    return '<div class="msd-avatar">'+escHtml(m.initials)+img+'</div>';
}

function filterMembers(q){
    q = q.toLowerCase().trim();
    if(!q) return [];
    return ALL_MEMBERS.filter(function(m){
        return m.name.toLowerCase().includes(q) || (m.course||'').toLowerCase().includes(q);
    });
}

function openDropdown(results){
    focusedIdx = -1;
    if(!results.length){
        searchDropdown.innerHTML = '<div class="msd-empty"><i class="fas fa-users-slash"></i>No members found.</div>';
    } else {
        var html = '';
        results.slice(0,8).forEach(function(m){
            var sub = [m.course, m.year?'Year '+m.year:''].filter(Boolean).join(' · ') || 'No course set';
            var youTag = m.is_me ? '<span class="msd-you">You</span>' : '';
            html += '<a class="msd-item" href="leaderboard.php?member_id='+m.id+'">'
                  + dropdownAvatarHtml(m)
                  + '<div class="msd-info"><div class="msd-name">'+escHtml(m.name)+'</div><div class="msd-sub">'+escHtml(sub)+' · '+m.pts.toLocaleString()+' pts</div></div>'
                  + '<span class="msd-rank '+rcls(m.rank)+'">#'+m.rank+'</span>'
                  + youTag
                  + '</a>';
        });
        searchDropdown.innerHTML = html;
    }
    searchDropdown.classList.add('open');
}

function closeDropdown(){ searchDropdown.classList.remove('open'); focusedIdx=-1; }

searchInput.addEventListener('input', function(){
    var q = this.value.trim();
    searchClear.classList.toggle('visible', q.length>0);
    if(!q){ closeDropdown(); return; }
    openDropdown(filterMembers(q));
});

searchInput.addEventListener('keydown', function(e){
    var items = searchDropdown.querySelectorAll('.msd-item');
    if(e.key==='ArrowDown'){
        e.preventDefault();
        focusedIdx = Math.min(focusedIdx+1, items.length-1);
        items.forEach(function(el,i){ el.classList.toggle('focused',i===focusedIdx); });
        return;
    }
    if(e.key==='ArrowUp'){
        e.preventDefault();
        focusedIdx = Math.max(focusedIdx-1, 0);
        items.forEach(function(el,i){ el.classList.toggle('focused',i===focusedIdx); });
        return;
    }
    if(e.key==='Enter'){
        e.preventDefault();
        if(focusedIdx>=0 && items[focusedIdx]){
            window.location.href = items[focusedIdx].getAttribute('href');
            return;
        }
        // Enter with no selection → show directory grid
        closeDropdown();
        showDirectoryResults(filterMembers(this.value.trim()), this.value.trim());
        return;
    }
    if(e.key==='Escape'){ closeDropdown(); }
});

searchClear.addEventListener('click', function(){
    searchInput.value = '';
    searchClear.classList.remove('visible');
    closeDropdown();
    showLeaderboard();
    searchInput.focus();
});

document.addEventListener('click', function(e){
    if(!e.target.closest('#memberSearchSection')) closeDropdown();
});

/* ════════ DIRECTORY GRID ════════════════════════════════════ */
function cardAvatarHtml(m){
    var img = m.avatar ? '<img src="../ads_panel/'+escHtml(m.avatar)+'" alt="">' : '';
    return '<div class="mc-avatar">'+escHtml(m.initials)+img+'</div>';
}

function showDirectoryResults(results, query){
    lbContent.style.display = 'none';
    directoryResults.style.display = 'block';

    var countLabel = results.length
        ? 'Showing <strong>'+results.length+'</strong> result'+(results.length!==1?'s':'')+' for "<strong>'+escHtml(query)+'</strong>"'
        : 'No results for "<strong>'+escHtml(query)+'</strong>"';

    var cards = '';
    results.forEach(function(m){
        var sub = m.course ? escHtml(m.course)+(m.year?' · Yr '+escHtml(m.year):'') : 'No course set';
        var youTag = m.is_me ? '<span class="mc-you">You</span>' : '';
        cards += '<a class="member-card" href="leaderboard.php?member_id='+m.id+'">'
               + '<span class="mc-rank '+rcls(m.rank)+'">#'+m.rank+'</span>'
               + youTag
               + cardAvatarHtml(m)
               + '<div class="mc-name">'+escHtml(m.name)+'</div>'
               + '<div class="mc-course">'+sub+'</div>'
               + '<div class="mc-stats">'
               +   '<div class="mc-stat"><div class="mc-stat-val">'+m.pts.toLocaleString()+'</div><div class="mc-stat-lbl">Points</div></div>'
               +   '<div class="mc-stat"><div class="mc-stat-val">'+m.events+'</div><div class="mc-stat-lbl">Events</div></div>'
               +   '<div class="mc-stat"><div class="mc-stat-val">'+m.badges+'</div><div class="mc-stat-lbl">Badges</div></div>'
               + '</div>'
               + '<div class="mc-view-pill"><i class="fas fa-eye"></i> View Profile</div>'
               + '</a>';
    });

    if(!results.length){
        cards = '<div class="dir-empty"><i class="fas fa-users-slash"></i>No members match your search.</div>';
    }

    directoryResults.innerHTML =
        '<div class="dir-results-wrap">'
      + '<div class="dir-results-header">'+countLabel+'<span class="dir-results-back" id="dirBackBtn"><i class="fas fa-arrow-left"></i> Back to Leaderboard</span></div>'
      + '<div class="members-grid">'+cards+'</div>'
      + '</div>';

    document.getElementById('dirBackBtn').addEventListener('click', function(){
        searchInput.value='';
        searchClear.classList.remove('visible');
        showLeaderboard();
    });
}

function showLeaderboard(){
    directoryResults.style.display = 'none';
    lbContent.style.display = 'block';
}

/* ════════ LEADERBOARD ═══════════════════════════════════════ */
var DISPLAY_LIMIT = 20;

function tierCls(tier){
    return {Platinum:'badge-plat',Gold:'badge-gold',Silver:'badge-silv',Bronze:'badge-brnz',Rising:'badge-rise'}[tier]||'badge-rise';
}
function podiumAvStyle(rank){
    if(rank===1) return 'background:linear-gradient(135deg,#fbbf24,#f59e0b);border-color:rgba(251,191,36,.35);';
    if(rank===2) return 'background:linear-gradient(135deg,#cbd5e1,#94a3b8);border-color:rgba(148,163,184,.3);';
    if(rank===3) return 'background:linear-gradient(135deg,#d97706,#b45309);border-color:rgba(180,83,9,.3);';
    return '';
}
function rowTopCls(r){ return r===1?'top1':r===2?'top2':r===3?'top3':''; }

function renderStanding(data){
    var el = document.getElementById('standingCard');
    if(!el) return;
    if(!data.my_rank){
        el.innerHTML='<div class="lb-not-ranked"><i class="fas fa-info-circle" style="margin-right:6px;color:var(--color-purple-400);"></i>You don\'t appear on the leaderboard yet.</div>';
        return;
    }
    var nxt = data.pts_to_next>0
        ? '<span class="pts-next"><i class="fas fa-bolt" style="font-size:.7rem;"></i> +'+data.pts_to_next.toLocaleString()+' pts to '+data.next_tier_name+'</span><span class="pts-next-sub">'+data.next_tier_name+' threshold: '+data.next_tier_pts.toLocaleString()+' pts</span>'
        : '<span class="pts-next" style="color:var(--success-color);"><i class="fas fa-crown" style="font-size:.7rem;"></i> Max tier reached!</span>';
    var pct = data.percentile ? 'Top '+data.percentile+'%' : '—';
    el.innerHTML='<div class="lb-standing-card">'
        +'<div class="lb-standing-left"><div class="lb-standing-rank"><span class="rank-num">'+data.my_rank+'</span><span class="rank-lbl">Rank</span></div>'
        +'<div class="lb-standing-info"><div class="standing-name">Your Standing</div><div class="standing-sub">'+escHtml(data.my_name)+' &nbsp;·&nbsp; '+data.my_tier+'</div></div></div>'
        +'<div class="lb-standing-mid"><div class="lb-standing-stat"><div class="sv">'+data.my_pts.toLocaleString()+'</div><div class="sl">Points</div></div>'
        +'<div class="lb-standing-stat"><div class="sv">'+pct+'</div><div class="sl">Percentile</div></div></div>'
        +'<div class="lb-standing-right">'+nxt+'</div></div>';
}

function renderPodium(members){
    var wrap = document.getElementById('podiumWrap');
    if(!wrap) return;
    var top3 = members.slice(0,3);
    if(!top3.length){ wrap.innerHTML='<div class="lb-empty"><i class="fas fa-trophy"></i>No members yet.</div>'; return; }

    var slots=[];
    if(top3[1]) slots.push({m:top3[1],rc:'rank-2'});
    if(top3[0]) slots.push({m:top3[0],rc:'rank-1'});
    if(top3[2]) slots.push({m:top3[2],rc:'rank-3'});
    while(slots.length<3) slots.push(null);
    if(top3.length===1) slots=[null,{m:top3[0],rc:'rank-1'},null];

    var html='<div class="podium">';
    slots.forEach(function(s){
        if(!s){ html+='<div class="podium-slot" style="opacity:.25;cursor:default;"><div class="podium-avatar">—</div><div class="podium-name">—</div><div class="podium-pts">—</div><div class="podium-block"></div></div>'; return; }
        var crown = s.rc==='rank-1' ? '<span class="podium-crown">👑</span>' : '';
        html+='<div class="podium-slot '+s.rc+'" onclick="window.location.href=\'leaderboard.php?member_id='+s.m.id+'\'" title="View '+escHtml(s.m.name)+'\'s profile">'
            +'<div class="podium-avatar">'+crown+escHtml(s.m.initials)+'</div>'
            +'<div class="podium-name">'+escHtml(s.m.name)+(s.m.is_me?' <span class="you-tag">YOU</span>':'')+'</div>'
            +'<div class="podium-pts">'+s.m.points.toLocaleString()+' pts</div>'
            +'<div class="podium-block">'+s.m.rank+'</div>'
            +'</div>';
    });
    html+='</div>';
    wrap.innerHTML=html;
}

function renderRankings(members, total){
    var body  = document.getElementById('rankingsBody');
    var label = document.getElementById('totalCountLabel');
    var top20 = members.slice(0, DISPLAY_LIMIT);
    if(label) label.textContent='Top '+top20.length+' of '+total+' member'+(total!==1?'s':'');
    if(!body) return;
    if(!top20.length){ body.innerHTML='<div class="lb-empty"><i class="fas fa-users"></i>No ranked members yet.</div>'; return; }

    var html='';
    top20.forEach(function(m){
        var tc   = rowTopCls(m.rank);
        var you  = m.is_me ? ' <span class="you-tag">YOU</span>' : '';
        var avSt = m.is_me ? 'style="background:var(--gradient-primary);border-color:rgba(168,85,247,.5);"' : 'style="'+podiumAvStyle(m.rank)+'"';
        var bc   = tierCls(m.tier);
        html += '<a class="lb-row '+tc+(m.is_me?' is-you':'')+'" href="leaderboard.php?member_id='+m.id+'" title="View '+escHtml(m.name)+'\'s profile">'
              + '<span class="lb-rank">'+m.rank+'</span>'
              + '<div class="lb-avatar" '+avSt+'>'+escHtml(m.initials)+'</div>'
              + '<span class="lb-name">'+escHtml(m.name)+you+'</span>'
              + '<span class="lb-badge '+bc+'">'+m.tier+'</span>'
              + '<span class="lb-pts">'+m.points.toLocaleString()+' pts</span>'
              + '<i class="fas fa-chevron-right lb-row-arrow"></i>'
              + '</a>';
    });
    if(total>DISPLAY_LIMIT) html+='<div class="lb-top20-note"><i class="fas fa-info-circle"></i>Showing top '+DISPLAY_LIMIT+' members only.</div>';
    body.innerHTML=html;
}

async function loadLeaderboard(period){
    document.getElementById('podiumWrap').innerHTML  ='<div class="lb-skeleton" style="padding:40px 20px;"><i class="fas fa-spinner fa-spin"></i> Loading podium…</div>';
    document.getElementById('rankingsBody').innerHTML='<div class="lb-skeleton"><i class="fas fa-spinner fa-spin"></i> Loading rankings…</div>';
    try{
        var res  = await fetch('get-leaderboard.php?period='+encodeURIComponent(period));
        var data = await res.json();
        if(!data.success) throw new Error(data.message||'Server error');
        renderStanding(data);
        renderPodium(data.members);
        renderRankings(data.members, data.total_members);
    } catch(err){
        var e='<div class="lb-empty"><i class="fas fa-database"></i>Could not load leaderboard. '+escHtml(err.message)+'</div>';
        document.getElementById('podiumWrap').innerHTML=e;
        document.getElementById('rankingsBody').innerHTML=e;
    }
}

document.querySelectorAll('.lb-filter').forEach(function(btn){
    btn.addEventListener('click', function(){
        document.querySelectorAll('.lb-filter').forEach(function(b){ b.classList.remove('active'); });
        btn.classList.add('active');
        loadLeaderboard(btn.dataset.period);
    });
});

document.addEventListener('DOMContentLoaded', function(){ loadLeaderboard('all_time'); });
<?php endif; ?>
</script>
</body>
</html>