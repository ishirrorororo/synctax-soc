<?php require_once __DIR__ . '/member_guard.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings — Synctax</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
<?php
$csrf           = htmlspecialchars($_SESSION['csrf_token']    ?? '', ENT_QUOTES, 'UTF-8');
$role           = htmlspecialchars($_SESSION['member_role']   ?? '', ENT_QUOTES, 'UTF-8');
$name           = htmlspecialchars($_SESSION['member_name']   ?? '', ENT_QUOTES, 'UTF-8');
$email          = htmlspecialchars($_SESSION['email']         ?? '', ENT_QUOTES, 'UTF-8');
$student_number = htmlspecialchars($_SESSION['student_number'] ?? '', ENT_QUOTES, 'UTF-8');
?>
    <meta name="csrf-token"          content="<?= $csrf ?>">
    <meta name="member-role"         content="<?= $role ?>">
    <meta name="member-name"         content="<?= $name ?>">
    <meta name="member-email"        content="<?= $email ?>">
    <meta name="member-student-number" content="<?= $student_number ?>">
<style>
.ac-page{max-width:620px;margin:0 auto}

/* ── Tabs ────────────────────────────────────────────────── */
.ac-tabs{display:flex;gap:6px;padding:6px;background:rgba(0,0,0,.3);border-radius:14px;margin-bottom:24px}
.ac-tab{flex:1;padding:10px 12px;border-radius:10px;background:transparent;border:none;
        color:var(--color-text-muted);font-size:.8rem;font-weight:600;cursor:pointer;
        transition:all .15s;display:flex;align-items:center;justify-content:center;
        gap:6px;font-family:var(--font-sans)}
.ac-tab i{font-size:.85rem}
.ac-tab:hover{background:rgba(168,85,247,.1);color:var(--color-text-secondary)}
.ac-tab.active{background:var(--gradient-primary);color:#fff;box-shadow:0 4px 14px rgba(168,85,247,.35)}
.ac-tab-content{display:none}.ac-tab-content.active{display:block}

/* ── Card ────────────────────────────────────────────────── */
.ac-card{background:rgba(14,10,26,.85);border:1px solid var(--color-border);
         border-radius:var(--border-radius);padding:24px;margin-bottom:20px}
.ac-card-header{display:flex;align-items:center;gap:10px;margin-bottom:20px;
                padding-bottom:14px;border-bottom:1px solid rgba(255,255,255,.06)}
.ac-card-icon{width:38px;height:38px;border-radius:10px;background:rgba(168,85,247,.15);
              border:1px solid rgba(168,85,247,.3);display:flex;align-items:center;
              justify-content:center;color:var(--color-purple-400);font-size:.95rem}
.ac-card-header h3{margin:0;font-size:1rem;font-weight:700;color:var(--color-text-primary)}

/* ── Fields ──────────────────────────────────────────────── */
.ac-field{margin-bottom:16px}
.ac-label{display:block;font-size:.78rem;font-weight:600;color:var(--color-text-secondary);margin-bottom:6px}
.ac-input{width:100%;padding:10px 14px;background:rgba(255,255,255,.04);
          border:1px solid rgba(168,85,247,.2);border-radius:10px;
          color:var(--color-text-primary);font-size:.9rem;transition:border-color .15s;
          font-family:var(--font-sans)}
.ac-input:focus{outline:none;border-color:var(--color-purple-500);box-shadow:0 0 0 3px rgba(168,85,247,.1)}
.ac-input:disabled{opacity:.5;cursor:not-allowed;background:rgba(0,0,0,.2)}

/* ── Password eye ────────────────────────────────────────── */
.pw-wrap{position:relative}
.pw-wrap .ac-input{padding-right:44px}
.pw-eye{position:absolute;right:12px;top:50%;transform:translateY(-50%);
        background:none;border:none;color:var(--color-text-muted);cursor:pointer;
        font-size:.9rem;padding:4px}
.pw-eye:hover{color:var(--color-purple-400)}

/* ── OTP ─────────────────────────────────────────────────── */
.ac-otp-input{letter-spacing:8px;font-size:1.4rem;font-weight:800;text-align:center;
              background:rgba(0,0,0,.3);border:2px solid rgba(168,85,247,.4);border-radius:12px;
              padding:14px;font-family:'Courier New',monospace;color:#fff;width:100%}
.ac-otp-input:focus{border-color:var(--color-purple-500);box-shadow:0 0 0 3px rgba(168,85,247,.15);outline:none}

/* ── Timer ───────────────────────────────────────────────── */
.ac-timer{font-size:.78rem;color:var(--color-text-muted);text-align:center;margin-top:10px}
.ac-timer.warning{color:#f59e0b}.ac-timer.expired{color:#f87171}

/* ── Info banner ─────────────────────────────────────────── */
.ac-info{display:flex;align-items:flex-start;gap:10px;background:rgba(168,85,247,.07);
         border:1px solid rgba(168,85,247,.2);border-radius:10px;padding:12px 14px;margin-bottom:18px}
.ac-info i{color:var(--color-purple-400);font-size:.88rem;margin-top:2px;flex-shrink:0}
.ac-info p{margin:0;font-size:.8rem;color:var(--color-text-secondary);line-height:1.55}

/* ── Buttons ─────────────────────────────────────────────── */
.ac-btn{width:100%;padding:12px 18px;border-radius:10px;background:var(--gradient-primary);
        color:#fff;border:none;font-weight:700;font-size:.88rem;cursor:pointer;
        transition:all .15s;display:flex;align-items:center;justify-content:center;
        gap:8px;font-family:var(--font-sans);box-shadow:0 4px 16px rgba(168,85,247,.25);margin-top:6px}
.ac-btn:hover{box-shadow:0 6px 24px rgba(168,85,247,.5);transform:translateY(-1px)}
.ac-btn:disabled{opacity:.5;cursor:not-allowed;transform:none;box-shadow:none}
.ac-btn-ghost{background:rgba(255,255,255,.05);color:var(--color-text-secondary);
              border:1px solid rgba(168,85,247,.25);box-shadow:none}
.ac-btn-ghost:hover{background:rgba(168,85,247,.1);border-color:var(--color-purple-400);
                    color:var(--color-purple-300);box-shadow:none;transform:none}
.ac-btn-danger{background:linear-gradient(135deg,#dc2626,#b91c1c);
               box-shadow:0 4px 16px rgba(220,38,38,.25)}
.ac-btn-danger:hover{box-shadow:0 6px 24px rgba(220,38,38,.5)}
.ac-btn-sm{width:auto;padding:7px 16px;font-size:.78rem;border-radius:8px;margin-top:0}

/* ── Sessions ────────────────────────────────────────────── */
.sessions-list{display:flex;flex-direction:column;gap:10px}
.session-item{display:flex;align-items:center;gap:14px;padding:14px 16px;
              background:rgba(255,255,255,.02);border:1px solid rgba(168,85,247,.12);
              border-radius:12px;transition:border-color .15s}
.session-item:hover{border-color:rgba(168,85,247,.28);background:rgba(168,85,247,.04)}
.session-item.current{border-color:rgba(74,222,128,.3);background:rgba(74,222,128,.04)}
.session-icon{width:40px;height:40px;border-radius:10px;background:rgba(168,85,247,.15);
              border:1px solid rgba(168,85,247,.25);display:flex;align-items:center;
              justify-content:center;font-size:1rem;color:var(--color-purple-400);flex-shrink:0}
.session-info{flex:1;min-width:0}
.session-name{font-size:.85rem;font-weight:600;color:var(--color-text-primary);
              display:flex;align-items:center;gap:8px;margin-bottom:3px}
.session-badge{font-size:.6rem;font-weight:800;text-transform:uppercase;padding:2px 7px;
               border-radius:99px;background:rgba(74,222,128,.12);
               border:1px solid rgba(74,222,128,.3);color:#4ade80}
.session-meta{font-size:.72rem;color:var(--color-text-muted);line-height:1.5}
.sessions-loading,.sessions-empty{text-align:center;padding:24px;
                                   color:var(--color-text-muted);font-size:.85rem}
.danger-zone{background:rgba(220,38,38,.05);border:1px solid rgba(220,38,38,.2);
             border-radius:12px;padding:16px 18px;margin-top:16px;display:flex;
             align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.danger-zone-text h4{margin:0 0 4px;font-size:.9rem;font-weight:700;color:#f87171}
.danger-zone-text p{margin:0;font-size:.78rem;color:var(--color-text-muted)}

@media(max-width:500px){
  .ac-tabs{flex-wrap:wrap}
  .danger-zone{flex-direction:column;align-items:flex-start}
}
</style>
</head>
<body>

<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="wrapper">

    <!-- ═══ SIDEBAR ═══════════════════════════════════════════════════════════ -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo-wordmark">
                <span class="logo-text">Synctax Society</span>
                <span class="logo-sub">Member Panel</span>
            </div>
            <button class="btn-menu-toggle" id="menuToggle" aria-label="Toggle sidebar"><i class="fas fa-chevron-left toggle-arrow"></i></button>
            <button class="btn-sidebar-close" id="sidebarClose" aria-label="Close sidebar"><i class="fas fa-times"></i></button>
        </div>
        <div class="user-badge">
            <div class="s-avatar" id="sidebar-avatar">
                <img id="sidebar-avatar-img" style="display:none;width:100%;height:100%;object-fit:cover;border-radius:50%;">
                <span id="sidebar-avatar-text">?</span>
            </div>
            <div class="user-info">
                <div class="user-name" id="sidebar-name">Loading…</div>
                <div class="user-pts" id="sidebar-points">Member</div>
            </div>
        </div>
        <ul class="nav-menu">
            <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="leaderboard.php"><i class="fas fa-ranking-star"></i><span class="nav-text">Leaderboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="events.php"><i class="fas fa-calendar-alt"></i><span class="nav-text">Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="vote.php"><i class="fas fa-vote-yea"></i><span class="nav-text">Voting</span></a></li>
            <li class="nav-item"><a class="nav-link" href="announcements.php"><i class="fas fa-bell"></i><span class="nav-text">Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link active" href="profile.php"><i class="fas fa-user-circle"></i><span class="nav-text">Profile</span></a></li>
        </ul>
        <button class="btn-logout" id="logoutBtn"><i class="fas fa-sign-out-alt"></i><span class="nav-text logout-text">Logout</span></button>
    </nav>

    <!-- ═══ MAIN ══════════════════════════════════════════════════════════════ -->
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
            <div style="display:flex;gap:10px;align-items:center;">
                <a href="profile.php" style="background:rgba(255,255,255,.05);color:var(--color-text-secondary);border:1px solid rgba(168,85,247,.3);border-radius:var(--radius-full);padding:8px 18px;font-weight:600;font-size:.82rem;display:inline-flex;align-items:center;gap:6px;text-decoration:none;transition:var(--transition);">
                    <i class="fas fa-arrow-left"></i> Back to Profile
                </a>
            </div>
        </header>

        <main class="main-content">
            <div class="ac-page">

                <div class="page-header">
                    <h1 style="background:var(--gradient-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">Account Settings</h1>
                    <p>Manage your email, password, and active sessions</p>
                </div>

                <!-- Tabs -->
                <div class="ac-tabs">
                    <button class="ac-tab active" data-tab="password"><i class="fas fa-lock"></i> Password</button>
                    <button class="ac-tab" data-tab="sessions"><i class="fas fa-shield-halved"></i> Sessions</button>
                </div>

                <!-- ══ PASSWORD TAB ═══════════════════════════════════════════ -->
                <div class="ac-tab-content active" id="tab-password">
                    <div class="ac-card">
                        <div class="ac-card-header">
                            <div class="ac-card-icon"><i class="fas fa-lock"></i></div>
                            <h3>Change Password</h3>
                        </div>

                        <!-- PW Step 1: request code -->
                        <div id="pw-step1">
                            <div class="ac-info">
                                <i class="fas fa-circle-info"></i>
                                <p>A 6-digit verification code will be sent to your <strong>current email</strong> address. You must verify it before setting a new password.</p>
                            </div>
                            <button class="ac-btn" id="ac-send-pw-btn">
                                <i class="fas fa-key"></i> Send Verification Code
                            </button>
                        </div>

                        <!-- PW Step 2: enter & confirm OTP -->
                        <div id="pw-step2" style="display:none;">
                            <div class="ac-info">
                                <i class="fas fa-circle-info"></i>
                                <p>Enter the 6-digit code sent to your email to proceed.</p>
                            </div>
                            <div class="ac-field">
                                <label class="ac-label" for="ac-pw-code">Verification Code</label>
                                <input type="text" class="ac-otp-input" id="ac-pw-code"
                                       placeholder="000000" maxlength="6" inputmode="numeric">
                            </div>
                            <div class="ac-timer" id="ac-pw-timer">Code expires in 5:00</div>
                            <button class="ac-btn" id="ac-verify-pw-code-btn" style="margin-top:14px;">
                                <i class="fas fa-shield-check"></i> Confirm Code
                            </button>
                            <button class="ac-btn ac-btn-ghost" id="ac-cancel-pw-btn">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>

                        <!-- PW Step 3: set new password (only shown after code verified) -->
                        <div id="pw-step3" style="display:none;">
                            <div class="ac-info" style="background:rgba(74,222,128,.07);border-color:rgba(74,222,128,.25);">
                                <i class="fas fa-circle-check" style="color:#4ade80;"></i>
                                <p style="color:#4ade80;">Code verified! Now set your new password below.</p>
                            </div>
                            <div class="ac-field">
                                <label class="ac-label" for="ac-new-pw">New Password</label>
                                <div class="pw-wrap">
                                    <input type="password" class="ac-input" id="ac-new-pw" placeholder="Min. 8 characters">
                                    <button type="button" class="pw-eye" onclick="togglePw('ac-new-pw',this)"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <div class="ac-field">
                                <label class="ac-label" for="ac-confirm-pw">Confirm New Password</label>
                                <div class="pw-wrap">
                                    <input type="password" class="ac-input" id="ac-confirm-pw" placeholder="Repeat password">
                                    <button type="button" class="pw-eye" onclick="togglePw('ac-confirm-pw',this)"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <button class="ac-btn" id="ac-set-pw-btn">
                                <i class="fas fa-check"></i> Update Password
                            </button>
                            <button class="ac-btn ac-btn-ghost" id="ac-cancel-pw3-btn">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ══ SESSIONS TAB ═══════════════════════════════════════════ -->
                <div class="ac-tab-content" id="tab-sessions">
                    <div class="ac-card">
                        <div class="ac-card-header">
                            <div class="ac-card-icon"><i class="fas fa-shield-halved"></i></div>
                            <h3>Active Sessions</h3>
                        </div>
                        <div class="ac-info">
                            <i class="fas fa-circle-info"></i>
                            <p>All devices currently logged into your account. Revoke any session you don't recognise.</p>
                        </div>
                        <div class="sessions-list" id="sessions-list">
                            <div class="sessions-loading"><i class="fas fa-spinner fa-spin"></i> Loading…</div>
                        </div>
                        <div class="danger-zone">
                            <div class="danger-zone-text">
                                <h4><i class="fas fa-triangle-exclamation"></i> Revoke All Other Sessions</h4>
                                <p>Sign out of every device except this one.</p>
                            </div>
                            <button class="ac-btn ac-btn-danger ac-btn-sm" id="revoke-all-btn">
                                <i class="fas fa-right-from-bracket"></i> Revoke All
                            </button>
                        </div>
                    </div>
                </div>

            </div><!-- /ac-page -->
        </main>
    </div>
</div>

<!-- Toast -->
<div class="toast-wrap" id="toastWrap"></div>

<!-- Logout modal -->
<div id="logoutModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.6);backdrop-filter:blur(4px);align-items:center;justify-content:center;">
    <div style="background:#1a1525;border:1px solid rgba(168,85,247,.3);border-radius:16px;padding:28px 32px;max-width:380px;width:90%;text-align:center;">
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
<script src="script.js"></script>
<script>
'use strict';

const $     = id  => document.getElementById(id);
const qs    = sel => document.querySelector(sel);
const qsAll = sel => document.querySelectorAll(sel);

let profile      = {};
let verifiedPwCode = ''; // holds the verified OTP so step 3 can send it

/* ════════════════════════════════════════════════════════════
   UTILS
════════════════════════════════════════════════════════════ */
function showToast(msg, type = 'success') {
    const icons = { success:'circle-check', danger:'circle-xmark', info:'circle-info' };
    const t = document.createElement('div');
    t.className = `toast-msg ${type}`;
    t.innerHTML = `<i class="fas fa-${icons[type] || 'circle-check'}"></i> ${msg}`;
    $('toastWrap').appendChild(t);
    setTimeout(() => t.remove(), 3800);
}

function setBtnLoading(btn, loading, orig) {
    btn.disabled  = loading;
    btn.innerHTML = loading ? '<i class="fas fa-spinner fa-spin"></i> Please wait…' : orig;
}

function togglePw(inputId, btn) {
    const inp = $(inputId);
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    btn.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
}

/* ── Timer — synced to server expires_at timestamp ──────── */
function startTimer(elId, expiresAt, onExpire) {
    stopTimer(elId);
    const el = $(elId);

    function tick() {
        const secsLeft = Math.floor((new Date(expiresAt * 1000) - Date.now()) / 1000);
        if (secsLeft <= 0) {
            stopTimer(elId);
            el.className   = 'ac-timer expired';
            el.textContent = 'Code expired';
            if (onExpire) onExpire();
            return;
        }
        const m = Math.floor(secsLeft / 60);
        const s = secsLeft % 60;
        el.textContent = `Code expires in ${m}:${String(s).padStart(2, '0')}`;
        el.className   = 'ac-timer' + (secsLeft <= 60 ? ' warning' : '');
    }

    tick(); /* immediate first render */
    window['_timer_' + elId] = setInterval(tick, 1000);
}

function stopTimer(elId) {
    clearInterval(window['_timer_' + elId]);
}

/* ════════════════════════════════════════════════════════════
   PROFILE LOAD
════════════════════════════════════════════════════════════ */
async function loadProfile() {
    const metaName  = qs('meta[name="member-name"]')?.content  || '';
    const metaEmail = qs('meta[name="member-email"]')?.content || '';
    try {
        const res  = await fetch('../api/member_account_api.php', { credentials: 'include', cache: 'no-store' });
        const json = await res.json();
        profile = (json.success && json.data && typeof json.data === 'object') ? json.data : { full_name: metaName, email: metaEmail };
    } catch {
        profile = { full_name: metaName, email: metaEmail };
    }
    const name = profile.full_name || metaName || '—';
    const ini  = name.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();
    $('sidebar-avatar-text').textContent = ini;
    $('sidebar-name').textContent        = name;
}

/* ════════════════════════════════════════════════════════════
   TABS
════════════════════════════════════════════════════════════ */
qsAll('.ac-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        qsAll('.ac-tab').forEach(t => t.classList.remove('active'));
        qsAll('.ac-tab-content').forEach(c => c.classList.remove('active'));
        tab.classList.add('active');
        $('tab-' + tab.dataset.tab).classList.add('active');
        if (tab.dataset.tab === 'sessions') loadSessions();
    });
});



/* ════════════════════════════════════════════════════════════
   PASSWORD CHANGE  (3-step: request → verify code → set password)
════════════════════════════════════════════════════════════ */
function resetPwFlow() {
    stopTimer('ac-pw-timer');
    $('pw-step1').style.display = 'block';
    $('pw-step2').style.display = 'none';
    $('pw-step3').style.display = 'none';
    $('ac-pw-code').value    = '';
    $('ac-new-pw').value     = '';
    $('ac-confirm-pw').value = '';
    $('ac-pw-timer').textContent = 'Code expires in 5:00';
    $('ac-pw-timer').className   = 'ac-timer';
    verifiedPwCode = '';
    const btn = $('ac-send-pw-btn');
    btn.disabled  = false;
    btn.innerHTML = '<i class="fas fa-key"></i> Send Verification Code';
}

/* Step 1 → send code */
$('ac-send-pw-btn').addEventListener('click', async function () {
    const orig = this.innerHTML;
    setBtnLoading(this, true, orig);
    try {
        const json = await fetch('../api/member_account_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'send_password_code' }),
        }).then(r => r.json());

        if (!json.success) {
            showToast(json.message || 'Failed to send code.', 'danger');
            setBtnLoading(this, false, orig);
        } else {
            $('pw-step1').style.display = 'none';
            $('pw-step2').style.display = 'block';
            startTimer('ac-pw-timer', json.expires_at, () => {
                showToast('Code expired. Please request a new one.', 'danger');
                resetPwFlow();
            });
            showToast('Verification code sent! Check your email.', 'success');
        }
    } catch {
        showToast('Network error. Please try again.', 'danger');
        setBtnLoading(this, false, orig);
    }
});

/* Step 2 → verify code only */
$('ac-verify-pw-code-btn').addEventListener('click', async function () {
    const code = $('ac-pw-code').value.trim();
    if (code.length !== 6) { showToast('Please enter the 6-digit code.', 'danger'); return; }
    const orig = this.innerHTML;
    setBtnLoading(this, true, orig);
    try {
        const json = await fetch('../api/member_account_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'verify_password_code_only', code }),
        }).then(r => r.json());

        if (!json.success) {
            showToast(json.message || 'Invalid code.', 'danger');
            setBtnLoading(this, false, orig);
        } else {
            /* Code is valid — store it and move to step 3 */
            verifiedPwCode = code;
            stopTimer('ac-pw-timer');
            $('pw-step2').style.display = 'none';
            /* ── Clear password fields before showing step 3 to prevent autofill carry-over ── */
            $('ac-new-pw').value     = '';
            $('ac-confirm-pw').value = '';
            $('pw-step3').style.display = 'block';
            $('ac-new-pw').focus();
        }
    } catch {
        showToast('Network error. Please try again.', 'danger');
        setBtnLoading(this, false, orig);
    }
});

/* Step 3 → set new password */
$('ac-set-pw-btn').addEventListener('click', async function () {
    const newPw  = $('ac-new-pw').value;
    const confPw = $('ac-confirm-pw').value;
    if (newPw.length < 8)  { showToast('Password must be at least 8 characters.', 'danger'); return; }
    if (newPw !== confPw)  { showToast('Passwords do not match.', 'danger'); return; }
    const orig = this.innerHTML;
    setBtnLoading(this, true, orig);
    try {
        const json = await fetch('../api/member_account_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action:           'set_new_password',
                code:             verifiedPwCode,
                new_password:     newPw,
                confirm_password: confPw,
            }),
        }).then(r => r.json());

        if (!json.success) {
            showToast(json.message || 'Failed to update password.', 'danger');
            setBtnLoading(this, false, orig);
        } else {
            showToast('Password updated successfully!', 'success');
            resetPwFlow();
        }
    } catch {
        showToast('Network error. Please try again.', 'danger');
        setBtnLoading(this, false, orig);
    }
});

$('ac-cancel-pw-btn').addEventListener('click',  resetPwFlow);
$('ac-cancel-pw3-btn').addEventListener('click', resetPwFlow);

/* ════════════════════════════════════════════════════════════
   SESSIONS
════════════════════════════════════════════════════════════ */
function deviceIcon(ua) {
    if (!ua) return 'fa-desktop';
    ua = ua.toLowerCase();
    if (/android|iphone|ipad|mobile/.test(ua)) return 'fa-mobile-screen-button';
    if (/tablet/.test(ua))                      return 'fa-tablet-screen-button';
    return 'fa-desktop';
}
function browserName(ua) {
    if (!ua) return 'Unknown Browser';
    if (/edg\//i.test(ua))   return 'Microsoft Edge';
    if (/opr\//i.test(ua))   return 'Opera';
    if (/chrome/i.test(ua))  return 'Google Chrome';
    if (/firefox/i.test(ua)) return 'Mozilla Firefox';
    if (/safari/i.test(ua))  return 'Safari';
    return 'Browser';
}
function osName(ua) {
    if (!ua) return '';
    if (/windows nt 10/i.test(ua)) return 'Windows 10/11';
    if (/windows nt/i.test(ua))    return 'Windows';
    if (/mac os x/i.test(ua))      return 'macOS';
    if (/android/i.test(ua))       return 'Android';
    if (/iphone|ipad/i.test(ua))   return 'iOS';
    if (/linux/i.test(ua))         return 'Linux';
    return '';
}
function timeAgo(dateStr) {
    if (!dateStr) return '';
    const diff = Math.floor((Date.now() - new Date(dateStr).getTime()) / 1000);
    if (diff < 60)     return 'just now';
    if (diff < 3600)   return Math.floor(diff / 60) + ' min ago';
    if (diff < 86400)  return Math.floor(diff / 3600) + ' hr ago';
    if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
    return new Date(dateStr).toLocaleDateString();
}

async function loadSessions() {
    const list = $('sessions-list');
    list.innerHTML = '<div class="sessions-loading"><i class="fas fa-spinner fa-spin"></i> Loading sessions…</div>';
    try {
        const json = await fetch('../api/member_account_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'get_sessions' }),
        }).then(r => r.json());

        if (!json.success || !json.data?.length) {
            list.innerHTML = '<div class="sessions-empty"><i class="fas fa-circle-check" style="color:#4ade80;margin-right:6px;"></i> No active sessions found.</div>';
            return;
        }

        list.innerHTML = json.data.map(s => `
            <div class="session-item ${s.is_current ? 'current' : ''}" id="session-${s.id}">
                <div class="session-icon"><i class="fas ${deviceIcon(s.user_agent)}"></i></div>
                <div class="session-info">
                    <div class="session-name">
                        ${browserName(s.user_agent)}
                        ${s.is_current ? '<span class="session-badge">This device</span>' : ''}
                    </div>
                    <div class="session-meta">
                        ${osName(s.user_agent) ? osName(s.user_agent) + ' &bull; ' : ''}
                        ${s.ip_address || 'Unknown IP'} &bull;
                        Last active: ${timeAgo(s.last_active)}
                    </div>
                </div>
                ${!s.is_current ? `
                <div>
                    <button class="ac-btn ac-btn-danger ac-btn-sm"
                            onclick="revokeSession(${s.id}, this)">
                        <i class="fas fa-xmark"></i> Revoke
                    </button>
                </div>` : ''}
            </div>
        `).join('');
    } catch {
        list.innerHTML = '<div class="sessions-empty" style="color:#f87171;">Failed to load sessions.</div>';
    }
}

async function revokeSession(sessionId, btn) {
    const orig = btn.innerHTML;
    setBtnLoading(btn, true, orig);
    try {
        const json = await fetch('../api/member_account_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'revoke_session', session_id: sessionId }),
        }).then(r => r.json());

        if (!json.success) {
            showToast(json.message || 'Failed to revoke.', 'danger');
            setBtnLoading(btn, false, orig);
        } else {
            document.getElementById('session-' + sessionId)?.remove();
            showToast('Session revoked.', 'success');
            if (!document.querySelector('.session-item:not(.current)')) {
                const cur = document.querySelector('.session-item.current');
                if (!cur) $('sessions-list').innerHTML = '<div class="sessions-empty"><i class="fas fa-circle-check" style="color:#4ade80;margin-right:6px;"></i> No other active sessions.</div>';
            }
        }
    } catch {
        showToast('Network error.', 'danger');
        setBtnLoading(btn, false, orig);
    }
}

$('revoke-all-btn').addEventListener('click', async function () {
    if (!confirm('Revoke all other sessions? You will stay logged in on this device.')) return;
    const orig = this.innerHTML;
    setBtnLoading(this, true, orig);
    try {
        const json = await fetch('../api/member_account_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'revoke_all_sessions' }),
        }).then(r => r.json());
        if (!json.success) { showToast(json.message || 'Failed.', 'danger'); }
        else { showToast('All other sessions revoked.', 'success'); loadSessions(); }
    } catch { showToast('Network error.', 'danger'); }
    finally   { setBtnLoading(this, false, orig); }
});

/* ════════════════════════════════════════════════════════════
   LOGOUT
════════════════════════════════════════════════════════════ */
const logoutModal = $('logoutModal');
$('logoutBtn').addEventListener('click',    () => logoutModal.style.display = 'flex');
$('logoutCancel').addEventListener('click', () => logoutModal.style.display = 'none');
logoutModal.addEventListener('click', e => { if (e.target === logoutModal) logoutModal.style.display = 'none'; });
$('logoutConfirm').addEventListener('click', () => {
    const csrf = qs('meta[name="csrf-token"]');
    fetch('logout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'csrf_token=' + encodeURIComponent(csrf ? csrf.content : ''),
    }).finally(() => { window.location.href = '../log_in.php'; });
});

/* Boot */
loadProfile();
</script>
</body>
</html>