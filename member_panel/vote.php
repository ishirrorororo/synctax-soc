<?php require_once __DIR__ . '/member_guard.php'; ?>
<?php
$member_id   = (int)$_SESSION['member_id'];
$member_name = $_SESSION['member_name'] ?? 'Member';
$member_role = $_SESSION['member_role'] ?? 'Member';
$csrf        = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');

// Generate initials from full name
$parts    = explode(' ', trim($member_name));
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting - Synctax Society</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= htmlspecialchars($member_role, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="member-name" content="<?= htmlspecialchars($member_name, ENT_QUOTES, 'UTF-8') ?>">

    <style>
    /* ── Election cards styled like announcement cards ── */
    .election-card {
        display: flex;
        align-items: center;
        gap: 16px;
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.07);
        border-left: 3px solid var(--color-purple-400, #a855f7);
        border-radius: 12px;
        padding: 18px 20px;
        margin-bottom: 12px;
        cursor: pointer;
        transition: background 0.2s, border-color 0.2s, transform 0.15s;
        position: relative;
    }
    .election-card:hover {
        background: rgba(168, 85, 247, 0.06);
        border-color: rgba(168, 85, 247, 0.3);
        border-left-color: #a855f7;
        transform: translateX(2px);
    }
    .election-card.selected {
        background: rgba(168, 85, 247, 0.1);
        border-color: rgba(168, 85, 247, 0.4);
        border-left-color: #a855f7;
    }
    .election-card.closed {
        opacity: 0.5;
        cursor: not-allowed;
        border-left-color: rgba(255, 255, 255, 0.2);
    }
    .election-card.closed:hover {
        background: rgba(255, 255, 255, 0.03);
        border-left-color: rgba(255, 255, 255, 0.2);
        transform: none;
    }
    .election-card-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: rgba(168, 85, 247, 0.15);
        color: #a855f7;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .election-card.closed .election-card-icon {
        background: rgba(255, 255, 255, 0.05);
        color: var(--color-text-muted, #6b7280);
    }
    .election-card-body {
        flex: 1;
        min-width: 0;
    }
    .election-card .election-title {
        font-weight: 700;
        font-size: 0.95rem;
        color: var(--color-text-primary, #f1f0f5);
        margin-bottom: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .election-card .election-date {
        font-size: 0.78rem;
        color: var(--color-text-muted, #6b7280);
        display: flex;
        align-items: center;
        gap: 5px;
        flex-wrap: wrap;
    }
    .election-card .election-date .date-sep {
        opacity: 0.4;
    }
    /* Time remaining pill */
    .election-time-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        margin-left: 4px;
    }
    .election-time-pill.active {
        background: rgba(0, 229, 160, 0.12);
        color: #00e5a0;
    }
    .election-time-pill.ending-soon {
        background: rgba(245, 158, 11, 0.12);
        color: #f59e0b;
    }
    .election-time-pill.ended {
        background: rgba(255, 255, 255, 0.06);
        color: var(--color-text-muted, #6b7280);
    }
    /* Voted / Not voted badge on card */
    .election-voted-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        margin-top: 5px;
        width: fit-content;
    }
    .election-voted-badge.voted {
        background: rgba(0, 229, 160, 0.12);
        color: #00e5a0;
    }
    .election-voted-badge.not-voted {
        background: rgba(255, 77, 106, 0.1);
        color: #ff4d6a;
    }
    .election-card-right {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 6px;
        flex-shrink: 0;
    }

    /* ── Larger candidate cards for better photo visibility ── */
    .candidates-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 16px;
    }
    .candidate-card {
        padding: 24px 16px 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 10px;
    }
    .candidate-avatar {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        font-size: 1.6rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        flex-shrink: 0;
        overflow: hidden;
    }
    .candidate-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
        display: block;
    }
    .candidate-name {
        font-size: 0.92rem;
        font-weight: 700;
        margin-top: 2px;
    }
    .candidate-pos {
        font-size: 0.75rem;
    }
    .candidate-platform {
        font-size: 0.75rem;
        line-height: 1.4;
    }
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
                <div class="user-name"><?= htmlspecialchars($member_name) ?></div>
                <div class="user-pts">Member</div>
            </div>
        </div>

        <ul class="nav-menu" id="navMenu">
            <li class="nav-item">
                <a class="nav-link" href="index.php" data-label="Dashboard">
                    <i class="fas fa-chart-line"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="leaderboard.php" data-label="Leaderboard">
                    <i class="fas fa-ranking-star"></i>
                    <span class="nav-text">Leaderboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="events.php" data-label="Events">
                    <i class="fas fa-calendar-alt"></i>
                    <span class="nav-text">Events</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="vote.php" data-label="Voting">
                    <i class="fas fa-vote-yea"></i>
                    <span class="nav-text">Voting</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="announcements.php" data-label="Announcements">
                    <i class="fas fa-bell"></i>
                    <span class="nav-text">Announcements</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="profile.php" data-label="Profile">
                    <i class="fas fa-user-circle"></i>
                    <span class="nav-text">Profile</span>
                </a>
            </li>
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
                <span class="header-username"><?= htmlspecialchars($member_name) ?></span>
            </div>
        </header>

        <main class="main-content">

            <div class="page-header">
                <h1 style="font-size:1.7rem;font-weight:800;color:var(--color-text-primary);">Member Voting</h1>
                <p style="color:var(--color-text-secondary);font-size:0.86rem;margin-top:4px;">Cast your vote and shape the future of Synctax Society. Your voice matters.</p>
            </div>

            <!-- STEPPER -->
            <div class="stepper" id="stepper">
                <div class="step-item active" data-step="1">
                    <div class="step-circle">1</div>
                    <div class="step-label">Select Election</div>
                </div>
                <div class="step-item" data-step="2">
                    <div class="step-circle">2</div>
                    <div class="step-label">View Candidates</div>
                </div>
                <div class="step-item" data-step="3">
                    <div class="step-circle">3</div>
                    <div class="step-label">Confirm Vote</div>
                </div>
                <div class="step-item" data-step="4">
                    <div class="step-circle">4</div>
                    <div class="step-label">Results</div>
                </div>
            </div>

            <!-- ── STEP 1: SELECT ELECTION ── -->
            <div class="step-view active" id="view-1">
                <div class="section-title">Select an Election</div>
                <div class="section-sub">Choose from the available elections below.</div>

                <div id="elections-wrap">
                    <div style="text-align:center;padding:30px;color:var(--color-text-muted);">
                        <i class="fas fa-spinner fa-spin" style="font-size:1.5rem;margin-bottom:10px;display:block;"></i>
                        Loading elections…
                    </div>
                </div>

                <div class="btn-row">
                    <button class="btn-primary-glow" id="btnStep1Next" onclick="goToStep(2)" disabled>
                        View Candidates <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                    <button class="btn-primary-glow" id="btnStep1Results" onclick="goToStep(4)" style="display:none;background:linear-gradient(135deg,#7c3aed,#a855f7);">
                        <i class="fas fa-chart-bar mr-2"></i> Review Results
                    </button>
                </div>

                <!-- ACTIVE POLLS -->
                <hr class="divider">
                <div class="section-title" style="margin-bottom:6px;">Active Polls</div>
                <div class="section-sub">Quick community polls — your input shapes our events.</div>

                <div class="polls-grid">

                    <div class="poll-carousel-wrap">
                        <button class="poll-arrow poll-arrow-left" id="pollPrev" onclick="slidePoll(-1)">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="poll-arrow poll-arrow-right" id="pollNext" onclick="slidePoll(1)">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                        <div class="poll-viewport">
                            <div class="poll-track" id="pollTrack">
                                <div class="poll-slide card-dark" style="display:flex;align-items:center;justify-content:center;color:var(--color-text-muted);">
                                    <i class="fas fa-spinner fa-spin" style="margin-right:8px;"></i> Loading polls…
                                </div>
                            </div>
                        </div>
                        <div class="poll-dots" id="pollDots"></div>
                    </div>

                    <!-- Voting stats -->
                    <div class="card-dark voting-stats-card">
                        <div class="voting-stats-title">Voting Stats</div>
                        <div class="voting-stat-item">
                            <span class="voting-stat-label">Total Votes Cast</span>
                            <span class="voting-stat-value" id="stat-total-votes">—</span>
                        </div>
                        <div class="voting-stat-item">
                            <span class="voting-stat-label">Voting Points Earned</span>
                            <span class="voting-stat-value accent" id="stat-points">—</span>
                        </div>
                        <div class="voting-stat-item">
                            <span class="voting-stat-label">Polls Participated</span>
                            <span class="voting-stat-value" id="stat-polls">—</span>
                        </div>
                        <div class="voting-stat-item">
                            <span class="voting-stat-label">Your Status</span>
                            <span class="voting-stat-value" id="stat-voted-status">—</span>
                        </div>
                    </div>

                </div>
            </div>

            <!-- ── STEP 2: VIEW CANDIDATES ── -->
            <div class="step-view" id="view-2">
                <div class="section-title">View Candidates</div>
                <div class="section-sub" id="step2-sub">Select one candidate per position.</div>

                <div id="candidates-wrap">
                    <div style="text-align:center;padding:30px;color:var(--color-text-muted);">
                        <i class="fas fa-spinner fa-spin" style="font-size:1.5rem;margin-bottom:10px;display:block;"></i>
                        Loading candidates…
                    </div>
                </div>

                <div class="btn-row">
                    <button class="btn-ghost" onclick="goToStep(1)"><i class="fas fa-arrow-left mr-2"></i> Back</button>
                    <button class="btn-primary-glow" id="btnStep2Next" onclick="goToStep(3)" disabled>
                        Review Votes <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </div>

            <!-- ── STEP 3: CONFIRM VOTE ── -->
            <div class="step-view" id="view-3">
                <div class="section-title">Confirm Your Vote</div>
                <div class="section-sub" id="step3-sub">Please review your selections before submitting.</div>

                <div class="confirm-note">
                    <i class="fas fa-triangle-exclamation"></i>
                    <span>Your vote is <strong>final and anonymous</strong>. Once submitted, it cannot be changed. Please review carefully.</span>
                </div>

                <div class="card-dark" style="margin-bottom:20px;">
                    <table class="confirm-table">
                        <thead>
                            <tr>
                                <th>Position</th>
                                <th>Your Selection</th>
                            </tr>
                        </thead>
                        <tbody id="confirmBody"></tbody>
                    </table>
                </div>

                <div class="btn-row">
                    <button class="btn-ghost" onclick="goToStep(2)"><i class="fas fa-arrow-left mr-2"></i> Back</button>
                    <button class="btn-primary-glow" id="btnSubmitVote" onclick="submitVote()">
                        <i class="fas fa-check-circle mr-2"></i> Submit Vote
                    </button>
                </div>
            </div>

            <!-- ── STEP 4: RESULTS ── -->
            <div class="step-view" id="view-4">
                <div class="results-header">
                    <div class="results-icon"><i class="fas fa-trophy"></i></div>
                    <div class="results-title">Vote Submitted!</div>
                    <div class="results-sub">Your vote has been recorded. Here's a live summary of the results.</div>
                </div>

                <div class="stats-row">
                    <div class="stat-card"><div class="stat-label">Total Votes Cast</div><div class="stat-value" id="rs-total">—</div></div>
                    <div class="stat-card"><div class="stat-label">Participation Rate</div><div class="stat-value accent" id="rs-part">—</div></div>
                    <div class="stat-card"><div class="stat-label">Time Remaining</div><div class="stat-value" style="font-size:1rem;color:var(--accent-green);" id="rs-time">—</div></div>
                    <div class="stat-card"><div class="stat-label">Status</div><div class="stat-value accent" id="rs-status">—</div></div>
                </div>

                <div id="results-wrap">
                    <div style="text-align:center;padding:30px;color:var(--color-text-muted);">
                        <i class="fas fa-spinner fa-spin" style="font-size:1.5rem;margin-bottom:10px;display:block;"></i>
                        Loading results…
                    </div>
                </div>

                <div class="btn-row" style="justify-content:center;">
                    <button class="btn-ghost" onclick="resetFlow()"><i class="fas fa-rotate-left mr-2"></i> Back to Voting</button>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- ══ LOGOUT MODAL ══ -->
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
/* ══════════════════════════════════════
   CONFIG
══════════════════════════════════════ */
const API_URL   = '../ads_panel/backend/api/api-handler.php';
const MEMBER_ID = <?= $member_id ?>;

const PM = {
    president:     { label: 'Committee President', icon: 'fa-crown' },
    vicepresident: { label: 'Vice President',       icon: 'fa-star' },
    secretary:     { label: 'Secretary',            icon: 'fa-pen-to-square' },
    treasurer:     { label: 'Treasurer',            icon: 'fa-coins' },
    chairperson:   { label: 'Chairperson',          icon: 'fa-gavel' }
};

/* ── STATE ── */
let currentStep        = 1;
let selectedElectionId = null;
let allElections       = [];
let allCandidates      = [];
let allPolls           = [];
let selections         = {};
let answeredPolls      = [];
let memberHasVoted     = false;  // tracks if this member voted in any open election
let votedElections     = {};     // map of election_id => true for all elections member has voted in
let currentPoll        = 0;
let totalPolls         = 0;

/* ══════════════════════════════════════
   API HELPER
══════════════════════════════════════ */
async function api(action, method = 'GET', data = null) {
    const [base, qs] = action.split('?');
    const url = `${API_URL}?action=${base}${qs ? '&' + qs : ''}`;
    const opts = { method, headers: { 'Content-Type': 'application/json' } };
    if (data && method !== 'GET') opts.body = JSON.stringify(data);
    try {
        const res = await fetch(url, opts);
        return await res.json();
    } catch (err) {
        console.error('API error:', err);
        return { success: false, message: 'Network error' };
    }
}

/* ══════════════════════════════════════
   INIT
══════════════════════════════════════ */
async function init() {
    const [resElec, resCand, resPolls] = await Promise.all([
        api('elections'),
        api('candidates'),
        api('polls')
    ]);

    allElections  = resElec.success  ? resElec.data  : [];
    allCandidates = resCand.success  ? resCand.data  : [];
    allPolls      = resPolls.success ? resPolls.data.filter(p => p.status === 'active') : [];

    renderElections();
    renderPolls();
    renderVotingStats(); // called after allPolls + allElections are populated
}

document.addEventListener('DOMContentLoaded', init);

/* ══════════════════════════════════════
   VOTING STATS — fully live
══════════════════════════════════════ */
async function renderVotingStats() {
    // Always scope has_voted to the current open election (Watch #1 fix)
    const openElec = allElections.find(e => e.status === 'open');
    const statusUrl = openElec
        ? 'member-status?member_id=' + MEMBER_ID + '&election_id=' + openElec.id
        : 'member-status?member_id=' + MEMBER_ID;

    const resMember = await api(statusUrl);
    if (!resMember.success) return;

    const d          = resMember.data;
    answeredPolls    = d.answered_polls || [];
    memberHasVoted   = d.has_voted;
    votedElections   = d.voted_elections || {};
    const pollsCount = answeredPolls.length;

    // Polls Participated
    document.getElementById('stat-polls').textContent = pollsCount;

    // Voting Points Earned — use authoritative backend total so archived polls still count (Bug #2 fix)
    // Shows poll pts + election pts separately so the member sees the full picture (Watch #2 fix)
    const pollPts     = d.poll_points_earned     || 0;
    const electionPts = d.election_points_earned || 0;
    const totalPts    = d.total_points           || (pollPts + electionPts);
    const ptsEl       = document.getElementById('stat-points');
    ptsEl.textContent = totalPts + ' pts';
    ptsEl.title       = `Poll votes: ${pollPts} pts  |  Election votes: ${electionPts} pts`;

    // Total Votes Cast from open election (openElec already declared above)
    if (openElec) {
        const part = await api('participation?election_id=' + openElec.id);
        if (part.success) {
            document.getElementById('stat-total-votes').textContent = part.data.voted;
        }
    }

    // Status logic — three states
    const totalPollCount = allPolls.length;
    const openElecCount  = allElections.filter(e => e.status === 'open').length;
    const allPollsDone   = totalPollCount > 0 && pollsCount >= totalPollCount;
    const electionDone   = memberHasVoted || openElecCount === 0;

    const statusEl = document.getElementById('stat-voted-status');
    let label, color;

    if (electionDone && allPollsDone) {
        label = '✓ Complete Vote';
        color = '#00e5a0';
    } else if (!electionDone && pollsCount === 0) {
        label = '✗ Incomplete Vote';
        color = '#ff4d6a';
    } else {
        const parts = [];
        if (electionDone) parts.push('Election ✓');
        else              parts.push('Election ✗');
        if (allPollsDone) parts.push('Polls ✓');
        else              parts.push(`Polls ${pollsCount}/${totalPollCount}`);
        label = parts.join(' · ');
        color = '#f59e0b';
    }

    statusEl.textContent = label;
    statusEl.style.cssText = `color:${color};font-size:.82rem;font-weight:700`;

    // Re-render elections so voted/not-voted badges update live
    renderElections();
}

/* ══════════════════════════════════════
   UTILITIES
══════════════════════════════════════ */
function fd(s) {
    if (!s) return '—';
    return new Date(s).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

// Returns time remaining pill HTML for an election
function timePill(e) {
    if (e.status !== 'open') return '';
    const endStr = e.end_date + 'T' + (e.end_time || '23:59:00');
    const end  = new Date(endStr);
    const diff = end - new Date();
    if (diff <= 0) return `<span class="election-time-pill ended"><i class="fas fa-clock"></i> Ended</span>`;
    const days  = Math.floor(diff / 86400000);
    const hours = Math.floor((diff % 86400000) / 3600000);
    const mins  = Math.floor((diff % 3600000) / 60000);
    let text, cls;
    if (days > 0) {
        text = `${days}d ${hours}h left`;
        cls  = days <= 1 ? 'ending-soon' : 'active';
    } else if (hours > 0) {
        text = `${hours}h ${mins}m left`;
        cls  = 'ending-soon';
    } else {
        text = `${mins}m left`;
        cls  = 'ending-soon';
    }
    return `<span class="election-time-pill ${cls}"><i class="fas fa-clock"></i> ${text}</span>`;
}

// Returns true if an open-status election has actually passed its end datetime
function isElectionExpired(e) {
    if (e.status !== 'open') return false;
    const endStr = e.end_date + 'T' + (e.end_time || '23:59:00');
    return new Date(endStr) <= new Date();
}

// Returns voted/not-voted badge HTML for an election (per-election)
function votedBadge(electionId, isOpen) {
    if (!isOpen) return ''; // only show on open elections (not expired)
    const hasVoted = votedElections[electionId] === true;
    if (hasVoted) {
        return `<span class="election-voted-badge voted"><i class="fas fa-check-circle"></i> Voted</span>`;
    }
    return `<span class="election-voted-badge not-voted"><i class="fas fa-circle-xmark"></i> Not Yet Voted</span>`;
}

/* ══════════════════════════════════════
   STEP 1 — ELECTIONS
══════════════════════════════════════ */
function renderElections() {
    const wrap = document.getElementById('elections-wrap');
    wrap.innerHTML = '';

    if (allElections.length === 0) {
        wrap.innerHTML = `<div style="text-align:center;padding:30px;color:var(--color-text-muted);">No elections available at this time.</div>`;
        return;
    }

    const open   = allElections.filter(e => e.status === 'open');
    const others = allElections.filter(e => e.status !== 'open');

    [...open, ...others].forEach(e => {
        const expired      = isElectionExpired(e);
        // Treat as "effectively closed" if status is not open OR the datetime has passed
        const effectiveClosed = e.status !== 'open' || expired;
        const hasVotedHere = votedElections[e.id] === true;

        const div = document.createElement('div');
        div.className   = 'election-card' + (effectiveClosed ? ' closed' : '');
        div.dataset.eid = e.id;

        // Determine right-side badge label
        let badgeLabel, badgeClass;
        if (e.status === 'open' && expired) {
            badgeLabel = 'Closed';
            badgeClass = 'badge-closed';
        } else if (e.status === 'open') {
            badgeLabel = 'Open';
            badgeClass = 'badge-open';
        } else if (e.status === 'draft') {
            badgeLabel = 'Draft';
            badgeClass = 'badge-closed';
        } else {
            badgeLabel = 'Closed';
            badgeClass = 'badge-closed';
        }

        div.innerHTML = `
            <div class="election-card-icon">
                <i class="fas ${effectiveClosed ? 'fa-lock' : 'fa-vote-yea'}"></i>
            </div>
            <div class="election-card-body">
                <div class="election-title">${e.name}</div>
                <div class="election-date">
                    <i class="fas fa-calendar-days"></i>
                    ${fd(e.start_date)} – ${fd(e.end_date)}
                    ${timePill(e)}
                </div>
                ${votedBadge(e.id, !effectiveClosed)}
            </div>
            <div class="election-card-right">
                <span class="${badgeClass}">${badgeLabel}</span>
            </div>`;

        if (!effectiveClosed) {
            // Open & not expired — can select to vote (unless already voted)
            div.onclick = () => selectElection(div, e.id, hasVotedHere);
            if (hasVotedHere) {
                div.title = 'You have already voted in this election.';
            }
        } else {
            div.title = expired && e.status === 'open' ? 'This election has ended' : 'This election is closed';
        }

        wrap.appendChild(div);
    });
}

function selectElection(el, eid, alreadyVoted) {
    document.querySelectorAll('.election-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    selectedElectionId = eid;

    const btnNext    = document.getElementById('btnStep1Next');
    const btnResults = document.getElementById('btnStep1Results');

    if (alreadyVoted) {
        // Already voted — disable View Candidates, show Review Results
        btnNext.disabled  = true;
        btnNext.style.display    = 'none';
        btnResults.style.display = 'inline-flex';
    } else {
        // Not yet voted — enable View Candidates, hide Review Results
        btnNext.disabled         = false;
        btnNext.style.display    = 'inline-flex';
        btnResults.style.display = 'none';
    }
}

/* ══════════════════════════════════════
   STEP 2 — CANDIDATES
══════════════════════════════════════ */
// Returns avatar HTML — photo if available, initials fallback
const PHOTO_BASE = '../ads_panel/backend/api/';
function candAvatar(c, cls = 'candidate-avatar') {
    if (c.photo) {
        return `<div class="${cls}" style="background:${c.color};overflow:hidden;padding:0;">
                    <img src="${PHOTO_BASE}${c.photo}" alt="${c.initials}"
                         style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block;"
                         onerror="this.parentElement.innerHTML='${c.initials}'">
                </div>`;
    }
    return `<div class="${cls}" style="background:${c.color}">${c.initials}</div>`;
}

function renderCandidates() {
    const wrap = document.getElementById('candidates-wrap');
    wrap.innerHTML = '';
    selections = {};

    const elec  = allElections.find(e => e.id == selectedElectionId);
    const cands = allCandidates.filter(c => c.election_id == selectedElectionId);

    if (elec) document.getElementById('step2-sub').textContent = elec.name + ' · Select one candidate per position.';

    if (cands.length === 0) {
        wrap.innerHTML = `<div style="text-align:center;padding:30px;color:var(--color-text-muted);">No candidates found for this election.</div>`;
        return;
    }

    const positions = [...new Set(cands.map(c => c.position))];
    positions.forEach(pos => {
        selections[pos] = null;
        const pm = PM[pos] || { label: pos, icon: 'fa-user' };
        let cards = '';
        cands.filter(c => c.position === pos).forEach(c => {
            cards += `
                <div class="candidate-card" data-cid="${c.id}" data-pos="${pos}" onclick="selectCandidate(this, '${pos}', ${c.id})">
                    <div class="check-ring"><i class="fas fa-check"></i></div>
                    ${candAvatar(c, 'candidate-avatar')}
                    <div class="candidate-name">${c.name}</div>
                    <div class="candidate-pos">${pm.label}</div>
                    <div class="candidate-platform">${c.platform ? '"' + c.platform + '"' : ''}</div>
                </div>`;
        });
        wrap.innerHTML += `
            <div class="position-group">
                <div class="position-label">
                    <i class="fas ${pm.icon}" style="color:var(--color-purple-400);"></i> ${pm.label}
                </div>
                <div class="candidates-grid">${cards}</div>
            </div>`;
    });

    document.getElementById('btnStep2Next').disabled = true;
}

function selectCandidate(el, position, cid) {
    document.querySelectorAll(`.candidate-card[data-pos="${position}"]`).forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    selections[position] = cid;
    const allSelected = Object.values(selections).every(v => v !== null);
    document.getElementById('btnStep2Next').disabled = !allSelected;
}

/* ══════════════════════════════════════
   STEP 3 — CONFIRM
══════════════════════════════════════ */
function buildConfirm() {
    const elec = allElections.find(e => e.id == selectedElectionId);
    if (elec) document.getElementById('step3-sub').textContent = elec.name + ' · Please review your selections before submitting.';

    const tbody = document.getElementById('confirmBody');
    tbody.innerHTML = '';
    for (const [pos, cid] of Object.entries(selections)) {
        if (!cid) continue;
        const cand = allCandidates.find(c => c.id == cid);
        const pm   = PM[pos] || { label: pos, icon: 'fa-user' };
        if (!cand) continue;
        tbody.innerHTML += `
            <tr>
                <td>
                    <span style="display:flex;align-items:center;gap:8px;font-size:.85rem;color:var(--color-text-muted);">
                        <i class="fas ${pm.icon}" style="color:var(--color-purple-400);"></i> ${pm.label}
                    </span>
                </td>
                <td>
                    <div class="confirm-candidate">
                        ${candAvatar(cand, 'confirm-avatar')}
                        <span style="font-weight:600;">${cand.name}</span>
                    </div>
                </td>
            </tr>`;
    }
}

/* ══════════════════════════════════════
   SUBMIT VOTE
══════════════════════════════════════ */
async function submitVote() {
    const btn = document.getElementById('btnSubmitVote');
    btn.disabled  = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Submitting…';

    const votes = Object.entries(selections)
        .filter(([, cid]) => cid)
        .map(([, cid]) => ({ candidate_id: cid }));

    const res = await api('submit-vote', 'POST', {
        member_id:   MEMBER_ID,
        election_id: selectedElectionId,
        votes
    });

    if (res.success) {
        goToStep(4);
        renderResults();
        renderVotingStats(); // refresh stats + election badges after voting
    } else {
        alert(res.message || 'Failed to submit vote. Please try again.');
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-check-circle mr-2"></i> Submit Vote';
    }
}

/* ══════════════════════════════════════
   STEP 4 — RESULTS
══════════════════════════════════════ */
async function renderResults() {
    if (!selectedElectionId) return;

    const [resR, resPart] = await Promise.all([
        api('results?election_id=' + selectedElectionId),
        api('participation?election_id=' + selectedElectionId)
    ]);

    if (resR.success) {
        document.getElementById('rs-total').textContent  = resR.data.total_votes;
        document.getElementById('rs-status').textContent = resR.data.election.status.toUpperCase();

        const end  = new Date(resR.data.election.end_date);
        const diff = end - new Date();
        document.getElementById('rs-time').textContent = diff > 0
            ? Math.floor(diff / 86400000) + 'd ' + Math.floor((diff % 86400000) / 3600000) + 'h'
            : 'Ended';

        const wrap = document.getElementById('results-wrap');
        wrap.innerHTML = '';
        const positions = [...new Set(resR.data.candidates.map(c => c.position))];
        positions.forEach(pos => {
            const pm    = PM[pos] || { label: pos, icon: 'fa-user' };
            const cands = resR.data.candidates.filter(c => c.position === pos).sort((a, b) => b.votes - a.votes);
            const total = cands.reduce((s, c) => s + parseInt(c.votes || 0), 0);
            let bars = '';
            cands.forEach((c, i) => {
                const pct      = total > 0 ? Math.round((parseInt(c.votes || 0) / total) * 100) : 0;
                const isWinner = i === 0 && parseInt(c.votes || 0) > 0;
                bars += `
                    <div class="result-bar-row">
                        <div class="result-bar-label">
                            <span class="name">${c.name}${isWinner ? ' <span class="winner-tag">Leading</span>' : ''}</span>
                            <span class="pct">${pct}%</span>
                        </div>
                        <div class="result-bar-outer">
                            <div class="result-bar-inner${isWinner ? ' winner' : ''}" style="width:${pct}%;background:${c.color}"></div>
                        </div>
                    </div>`;
            });
            wrap.innerHTML += `
                <div class="card-dark" style="margin-bottom:16px;">
                    <div style="font-weight:700;font-size:.85rem;letter-spacing:.08em;text-transform:uppercase;color:var(--color-text-muted);margin-bottom:16px;display:flex;align-items:center;gap:8px;">
                        <i class="fas ${pm.icon}" style="color:var(--color-purple-400);"></i> ${pm.label}
                    </div>
                    ${bars}
                </div>`;
        });
    }

    if (resPart.success) {
        document.getElementById('rs-part').textContent = resPart.data.percentage + '%';
    }
}

/* ══════════════════════════════════════
   POLLS
══════════════════════════════════════ */
function renderPolls() {
    const track = document.getElementById('pollTrack');
    const dots  = document.getElementById('pollDots');
    track.innerHTML = '';
    dots.innerHTML  = '';

    if (allPolls.length === 0) {
        track.innerHTML = `<div class="poll-slide card-dark" style="display:flex;align-items:center;justify-content:center;color:var(--color-text-muted);">No active polls at this time.</div>`;
        document.getElementById('pollPrev').style.display = 'none';
        document.getElementById('pollNext').style.display = 'none';
        return;
    }

    totalPolls = allPolls.length;

    allPolls.forEach((p, i) => {
        const alreadyAnswered = answeredPolls.includes(p.id);
        const totalVotes      = p.options.reduce((s, o) => s + parseInt(o.votes || 0), 0);

        let opts = '';
        p.options.forEach(o => {
            const pct = totalVotes > 0 ? Math.round((parseInt(o.votes || 0) / totalVotes) * 100) : 0;
            opts += `
                <div class="poll-option">
                    <label class="poll-vote-btn" data-oid="${o.id}"
                        onclick="${alreadyAnswered ? 'return false' : 'selectPollOption(this)'}">
                        <i class="fas fa-circle" style="font-size:.45rem;"></i> ${o.text}
                    </label>
                    <div class="poll-bar-outer">
                        <div class="poll-bar-inner" style="width:${pct}%;background:${o.color || 'var(--color-purple-400)'};"></div>
                    </div>
                    <div class="poll-pct">${pct}% · ${o.votes || 0} votes</div>
                </div>`;
        });

        const counterHtml = i === 0
            ? `<span class="poll-slide-num" id="pollCounter">1 / ${totalPolls}</span>`
            : `<span class="poll-slide-num"></span>`;

        track.innerHTML += `
            <div class="poll-slide card-dark" data-pid="${p.id}">
                <div class="poll-slide-header">
                    ${counterHtml}
                    <div style="font-weight:600;font-size:.97rem;">${p.question}</div>
                </div>
                ${opts}
                <div class="poll-slide-footer">
                    ${alreadyAnswered
                        ? `<span style="color:#00e5a0;font-size:.85rem;"><i class="fas fa-check-circle"></i> Already answered</span>`
                        : `<button class="btn-primary-glow" style="padding:9px 22px;font-size:.85rem;" onclick="submitPollVote(${p.id}, this)">Submit Vote</button>`
                    }
                </div>
            </div>`;

        dots.innerHTML += `<span class="poll-dot${i === 0 ? ' active' : ''}" onclick="goToPoll(${i})"></span>`;
    });

    goToPoll(0);
}

function selectPollOption(el) {
    const slide = el.closest('.poll-slide');
    slide.querySelectorAll('.poll-vote-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
}

async function submitPollVote(pollId, btn) {
    const slide  = btn.closest('.poll-slide');
    const active = slide.querySelector('.poll-vote-btn.active');
    if (!active) { alert('Please select an option first.'); return; }

    btn.disabled  = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    const res = await api('poll-vote', 'POST', {
        member_id:   MEMBER_ID,
        poll_id:     pollId,
        option_id:   parseInt(active.dataset.oid),
        election_id: selectedElectionId || 0
    });

    if (res.success) {
        answeredPolls.push(pollId);
        const footer = btn.closest('.poll-slide-footer');
        footer.innerHTML = `<span style="color:#00e5a0;font-size:.85rem;">
            <i class="fas fa-check-circle"></i> Answer recorded!
            ${res.data?.points_earned > 0 ? `<span style="margin-left:8px;">+${res.data.points_earned} pts earned!</span>` : ''}
        </span>`;
        slide.querySelectorAll('.poll-vote-btn').forEach(b => b.style.pointerEvents = 'none');
        renderVotingStats(); // refresh all stats live after poll answer
    } else {
        alert(res.message || 'Failed to submit poll vote.');
        btn.disabled  = false;
        btn.innerHTML = 'Submit Vote';
    }
}

function goToPoll(idx) {
    currentPoll = idx;
    document.getElementById('pollTrack').style.transform = `translateX(-${idx * 100}%)`;
    document.querySelectorAll('.poll-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
    const counter = document.getElementById('pollCounter');
    if (counter) counter.textContent = `${idx + 1} / ${totalPolls}`;
    document.getElementById('pollPrev').disabled = idx === 0;
    document.getElementById('pollNext').disabled = idx === totalPolls - 1;
}

function slidePoll(dir) {
    goToPoll(Math.max(0, Math.min(totalPolls - 1, currentPoll + dir)));
}

/* ══════════════════════════════════════
   STEPPER
══════════════════════════════════════ */
function goToStep(n) {
    document.getElementById('view-' + currentStep).classList.remove('active');
    document.querySelectorAll('.step-item').forEach(el => {
        const s = parseInt(el.dataset.step);
        el.classList.remove('active', 'done');
        if (s < n)  el.classList.add('done');
        if (s === n) el.classList.add('active');
    });
    currentStep = n;
    document.getElementById('view-' + n).classList.add('active');
    if (n === 2) renderCandidates();
    if (n === 3) buildConfirm();
    if (n === 4) renderResults();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetFlow() {
    selections         = {};
    selectedElectionId = null;
    const btnNext    = document.getElementById('btnStep1Next');
    const btnResults = document.getElementById('btnStep1Results');
    btnNext.disabled         = true;
    btnNext.style.display    = 'inline-flex';
    btnResults.style.display = 'none';
    document.querySelectorAll('.election-card').forEach(c => c.classList.remove('selected'));
    goToStep(1);
}

/* ══════════════════════════════════════
   LOGOUT
══════════════════════════════════════ */
const logoutModal = document.getElementById('logoutModal');

document.getElementById('logoutBtn').addEventListener('click', () => {
    logoutModal.style.display = 'flex';
});
document.getElementById('logoutCancel').addEventListener('click', () => {
    logoutModal.style.display = 'none';
});
document.getElementById('logoutConfirm').addEventListener('click', () => {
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
logoutModal.addEventListener('click', e => {
    if (e.target === logoutModal) logoutModal.style.display = 'none';
});
</script>

</body>
</html>