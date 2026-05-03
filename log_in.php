<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Synctax Society – Log In</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="nav_footer.css">
    <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
</head>
<body>

<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['member_id'])) {
    $role = $_SESSION['member_role'] ?? 'Member';
    header('Location: ' . ($role === 'Admin' ? 'ads_panel/index.php' : 'member_panel/index.php'));
    exit;
}
$redirect = $_GET['redirect'] ?? '';
$reason   = $_GET['reason']   ?? '';

// ── Read flash data set by member_guard.php on forced logout ─────────────────
if (session_status() === PHP_SESSION_NONE) session_start();

$forcedInactiveReason = null;
$forcedInactiveUntil  = null;

if ($reason === 'account_inactive') {
    $forcedInactiveReason = $_SESSION['_forced_inactive_reason'] ?? null;
    $forcedInactiveUntil  = $_SESSION['_forced_inactive_until']  ?? null;
    // Clear the flash so it doesn't persist on refresh
    unset($_SESSION['_forced_inactive_reason'], $_SESSION['_forced_inactive_until']);
}

$jsInactiveReason = json_encode($forcedInactiveReason, JSON_HEX_TAG | JSON_HEX_QUOT);
$jsInactiveUntil  = json_encode($forcedInactiveUntil,  JSON_HEX_TAG | JSON_HEX_QUOT);
?>

<!-- ===================================================== DO NOT TOUCH ============================================================ -->
<?php include 'navbar.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ======================================================== -->

    <main>
        <section class="register-section py-5">
            <div class="register-container">
                <div class="register-card">
                    <div class="register-card-body p-4 p-md-5">

                        <h2 class="register-card-title text-center mb-4">
                            <i class="fas fa-sign-in-alt me-2"></i>Log In
                        </h2>

                        <?php if ($reason === 'timeout'): ?>
                        <div class="alert alert-warning d-flex align-items-center gap-2 mb-3" role="alert">
                            <i class="fas fa-clock"></i>
                            <span>Your session expired due to inactivity. Please log in again.</span>
                        </div>
                        <?php endif; ?>

                        <?php if ($reason === 'account_inactive'): ?>
                        <div class="alert alert-warning d-flex align-items-center gap-2 mb-3" role="alert">
                            <i class="fas fa-user-slash"></i>
                            <span>Your account was set to <strong>inactive</strong> while you were logged in. You have been signed out.</span>
                        </div>
                        <?php endif; ?>

                        <?php if ($reason === 'account_pending'): ?>
                        <div class="alert alert-info d-flex align-items-center gap-2 mb-3" role="alert">
                            <i class="fas fa-hourglass-half"></i>
                            <span>Your account is still pending admin approval.</span>
                        </div>
                        <?php endif; ?>

                        <?php if ($reason === 'account_removed'): ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2 mb-3" role="alert">
                            <i class="fas fa-user-times"></i>
                            <span>Your account was not found. Please contact the administrator.</span>
                        </div>
                        <?php endif; ?>

                        <div class="alert alert-danger d-flex align-items-center gap-2 mb-3"
                             id="rateLimitBanner" role="alert" style="display:none!important;">
                            <i class="fas fa-ban"></i>
                            <span id="rateLimitMsg">Too many login attempts. Please wait 15 minutes.</span>
                        </div>

                        <form id="loginForm" novalidate>
                            <input type="hidden" id="redirectTarget"
                                   value="<?= htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label for="loginEmail" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control border-start-0"
                                           id="loginEmail" placeholder="Enter your email"
                                           required autocomplete="email"
                                           aria-describedby="loginEmailError">
                                </div>
                                <div class="invalid-feedback" id="loginEmailError" aria-live="polite"></div>
                            </div>

                            <div class="mb-4">
                                <label for="loginPassword" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password"
                                           class="form-control border-start-0 border-end-0"
                                           id="loginPassword" placeholder="Enter your password"
                                           required autocomplete="current-password"
                                           aria-describedby="loginPasswordError">
                                    <button type="button"
                                            class="btn btn-outline-secondary border-start-0 toggle-password"
                                            data-target="loginPassword"
                                            aria-label="Toggle password visibility">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback" id="loginPasswordError" aria-live="polite"></div>
                            </div>

                            <div class="mb-3 d-flex justify-content-center">
                                <div class="h-captcha" data-sitekey="10000000-ffff-ffff-ffff-000000000001" id="hcaptchaWidget"></div>
                            </div>
                            <div class="invalid-feedback d-block text-center mb-2" id="captchaError" aria-live="polite"></div>

                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3" id="loginBtn">
                                <i class="fas fa-sign-in-alt me-2"></i>Log In
                            </button>
                        </form>

                        <div class="text-center">
                            <small>
                                <a href="forgot_password.php" class="text-decoration-none">Forgot your password?</a>
                            </small>
                        </div>
                        <div class="text-center mt-2">
                            <small class="no-account-text">
                                Don't have an account?
                                <a href="register.php" class="text-decoration-none">Register here</a>
                            </small>
                        </div>

                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- ── Generic status modal (errors) ── -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center py-5">
                    <div id="statusModalIcon" class="mb-3"></div>
                    <h5 class="modal-title mb-2" id="statusModalTitle">Notice</h5>
                    <p class="text-secondary mb-4" id="statusModalMsg"></p>
                    <button class="btn btn-primary w-100" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Inactive account modal ── -->
    <div class="modal fade" id="inactiveModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center py-5 px-4">
                    <div class="mb-3">
                        <i class="fas fa-user-slash" style="font-size:3rem;color:#f59e0b;"></i>
                    </div>
                    <h5 class="modal-title mb-2">Account Inactive</h5>
                    <p class="text-secondary mb-2">
                        Your account has been set to <strong>inactive</strong> by an administrator.
                    </p>
                    <div id="inactiveReasonBox" style="display:none;background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.3);border-radius:10px;padding:14px 16px;margin-bottom:12px;text-align:left;">
                        <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#f59e0b;margin-bottom:6px;"><i class="fas fa-info-circle"></i> Reason</div>
                        <div id="inactiveReasonText" style="font-size:0.88rem;color:#fde68a;line-height:1.5;"></div>
                    </div>
                    <div id="inactiveUntilBox" style="display:none;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);border-radius:10px;padding:12px 16px;margin-bottom:12px;text-align:left;">
                        <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#f87171;margin-bottom:4px;"><i class="fas fa-clock"></i> Duration</div>
                        <div id="inactiveUntilText" style="font-size:0.88rem;color:#fca5a5;"></div>
                    </div>
                    <p class="text-secondary mb-4" style="font-size:0.84rem;" id="inactiveFootnote">
                        Please contact your organization admin for more information.
                    </p>
                    <div class="d-grid gap-2">
                        <a id="inactiveRenewBtn" href="/web_rebuild/renew.php" class="btn btn-warning" style="display:none;">Renew Membership</a>
                        <button class="btn btn-secondary" data-bs-dismiss="modal">OK, I understand</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- ===================================================== DO NOT TOUCH ============================================================ -->
<?php include 'footer.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ======================================================== -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="nav_footer.js"></script>
    <script>
'use strict';

const API = `${window.location.origin}/web_rebuild/api/auth_api.php`;
let csrfToken = '';

async function initCsrfToken() {
    try {
        const res  = await fetch(API, {
            method: 'POST', credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'get_csrf_token' }),
        });
        const json = await res.json();
        if (json.success && json.csrf_token) csrfToken = json.csrf_token;
    } catch (err) { console.warn('CSRF fetch failed:', err); }
}

(async function boot() { await initCsrfToken(); })();

document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', function () {
        const input = document.getElementById(this.dataset.target);
        const icon  = this.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    });
});

function clearErrors() {
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
    document.querySelectorAll('[aria-invalid]').forEach(el => el.removeAttribute('aria-invalid'));
    document.getElementById('rateLimitBanner').style.setProperty('display', 'none', 'important');
}

function showFieldError(inputEl, errorId, msg) {
    document.getElementById(errorId).textContent = msg;
    inputEl.setAttribute('aria-invalid', 'true');
    inputEl.focus();
}

function showStatusModal(iconHtml, title, msg) {
    document.getElementById('statusModalIcon').innerHTML    = iconHtml;
    document.getElementById('statusModalTitle').textContent = title;
    document.getElementById('statusModalMsg').textContent   = msg;
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}

let isSubmitting = false;

document.getElementById('loginForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    if (isSubmitting) return;

    clearErrors();

    const emailInput    = document.getElementById('loginEmail');
    const passwordInput = document.getElementById('loginPassword');
    const captchaError  = document.getElementById('captchaError');

    const email    = emailInput.value.trim();
    const password = passwordInput.value;

    if (!email) { showFieldError(emailInput, 'loginEmailError', 'Email is required.'); return; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showFieldError(emailInput, 'loginEmailError', 'Invalid email format.'); return; }
    if (!password) { showFieldError(passwordInput, 'loginPasswordError', 'Password is required.'); return; }

    const captchaToken = (typeof hcaptcha !== 'undefined') ? hcaptcha.getResponse() : '';
    if (typeof hcaptcha !== 'undefined' && !captchaToken) {
        captchaError.textContent = 'Please complete the CAPTCHA.';
        return;
    } else { captchaError.textContent = ''; }

    if (!csrfToken) await initCsrfToken();
    if (!csrfToken) {
        showStatusModal('<i class="fas fa-exclamation-circle" style="font-size:2.5rem;color:#ef4444;"></i>',
            'Session Error', 'Session not ready yet. Please refresh and try again.');
        return;
    }

    isSubmitting = true;
    const btn = document.getElementById('loginBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Logging in…';
    btn.disabled  = true;

    try {
        const res = await fetch(API, {
            method: 'POST', credentials: 'include',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify({ action: 'login', email, password, captcha_token: captchaToken }),
        });

        if (res.status === 429) {
            const banner  = document.getElementById('rateLimitBanner');
            document.getElementById('rateLimitMsg').textContent = 'Too many login attempts from your IP. Please wait 15 minutes.';
            banner.style.removeProperty('display');
            return;
        }

        const json = await res.json();

        // Dismiss any previously open modal before handling response
        document.querySelectorAll('.modal.show').forEach(el => {
            const m = bootstrap.Modal.getInstance(el);
            if (m) m.hide();
        });

        if (json.success) {
            const redirectTarget = document.getElementById('redirectTarget').value;
            const isAdmin        = json.role === 'Admin';
            const defaultDest    = isAdmin ? 'ads_panel/index.php' : 'member_panel/index.php';

            // Only honour the redirect if it belongs to the correct panel for this role.
            // This prevents an Admin being sent to member_panel/ via a stale redirect param.
            const safeRedirect = (redirectTarget.startsWith('/') &&
                (isAdmin
                    ? redirectTarget.includes('ads_panel')
                    : redirectTarget.includes('member_panel')))
                ? redirectTarget
                : '';

            window.location.href = safeRedirect || defaultDest;
        } else {
            if (typeof hcaptcha !== 'undefined') hcaptcha.reset();

            // ── Inactive account: show dedicated modal ────────
            if (json.code === 'account_inactive') {
                // Populate reason box
                const reasonBox  = document.getElementById('inactiveReasonBox');
                const reasonText = document.getElementById('inactiveReasonText');
                const untilBox   = document.getElementById('inactiveUntilBox');
                const untilText  = document.getElementById('inactiveUntilText');
                const renewBtn   = document.getElementById('inactiveRenewBtn');
                const footnote   = document.getElementById('inactiveFootnote');

                // Reset state from any previous showing
                reasonBox.style.display = 'none';
                untilBox.style.display  = 'none';
                renewBtn.style.display  = 'none';
                reasonText.textContent  = '';
                untilText.textContent   = '';
                footnote.textContent    = 'Please contact the organization if you believe this is a mistake.';

                if (json.inactive_reason) {
                    reasonText.textContent = json.inactive_reason;
                    reasonBox.style.display = '';
                    // Show "Renew Membership" button for annual renewal
                    if (json.inactive_reason.toLowerCase().includes('annual') ||
                        json.inactive_reason.toLowerCase().includes('renew')) {
                        renewBtn.style.display = '';
                        footnote.textContent = 'Your membership requires annual renewal. Click below to renew.';
                    }
                }
                if (json.inactive_until) {
                    const until = new Date(json.inactive_until.replace(' ', 'T'));
                    const now   = new Date();
                    const diffMs = until - now;
                    let durationStr = '';
                    if (diffMs > 0) {
                        const days  = Math.floor(diffMs / 86400000);
                        const hours = Math.floor((diffMs % 86400000) / 3600000);
                        if (days > 0) durationStr = `Inactive for approximately ${days} more day${days !== 1 ? 's' : ''}`;
                        else durationStr = `Inactive for approximately ${hours} more hour${hours !== 1 ? 's' : ''}`;
                        durationStr += ` (until ${until.toLocaleDateString('en-PH', {year:'numeric',month:'long',day:'numeric'})})`;
                    } else {
                        durationStr = 'Your inactivity period has ended — please try logging in again.';
                    }
                    untilText.textContent = durationStr;
                    untilBox.style.display = '';
                } else {
                    untilText.textContent = 'Duration: Until manually reactivated by an admin.';
                    untilBox.style.display = '';
                }
                new bootstrap.Modal(document.getElementById('inactiveModal')).show();
                return;
            }

            showStatusModal(
                '<i class="fas fa-exclamation-circle" style="font-size:2.5rem;color:#ef4444;"></i>',
                'Login Failed',
                json.message || 'Something went wrong.'
            );
        }
    } catch (err) {
        console.error(err);
        if (typeof hcaptcha !== 'undefined') hcaptcha.reset();
        showStatusModal('<i class="fas fa-wifi" style="font-size:2.5rem;color:#ef4444;"></i>',
            'Network Error', 'Could not reach the server.');
    } finally {
        isSubmitting  = false;
        btn.innerHTML = '<i class="fas fa-sign-in-alt me-2"></i>Log In';
        btn.disabled  = false;
    }
});

// ── Auto-open inactive modal if redirected from a guarded page ──
<?php if ($reason === 'account_inactive'): ?>
(function () {
    const inactiveReason = <?= $jsInactiveReason ?>;
    const inactiveUntil  = <?= $jsInactiveUntil ?>;

    const reasonBox  = document.getElementById('inactiveReasonBox');
    const reasonText = document.getElementById('inactiveReasonText');
    const untilBox   = document.getElementById('inactiveUntilBox');
    const untilText  = document.getElementById('inactiveUntilText');
    const renewBtn   = document.getElementById('inactiveRenewBtn');
    const footnote   = document.getElementById('inactiveFootnote');

    // Reset state
    reasonBox.style.display = 'none';
    untilBox.style.display  = 'none';
    renewBtn.style.display  = 'none';
    reasonText.textContent  = '';
    untilText.textContent   = '';
    footnote.textContent    = 'Your session was ended because an administrator set your account to inactive. Contact the organization if you believe this is a mistake.';

    if (inactiveReason) {
        reasonText.textContent  = inactiveReason;
        reasonBox.style.display = '';
        if (inactiveReason.toLowerCase().includes('annual') || inactiveReason.toLowerCase().includes('renew')) {
            renewBtn.style.display = '';
            footnote.textContent   = 'Your membership requires annual renewal. Click below to renew.';
        }
    }

    if (inactiveUntil) {
        const until  = new Date(inactiveUntil.replace(' ', 'T'));
        const now    = new Date();
        const diffMs = until - now;
        let durationStr = '';
        if (diffMs > 0) {
            const days  = Math.floor(diffMs / 86400000);
            const hours = Math.floor((diffMs % 86400000) / 3600000);
            durationStr = days > 0
                ? `Inactive for approximately ${days} more day${days !== 1 ? 's' : ''}`
                : `Inactive for approximately ${hours} more hour${hours !== 1 ? 's' : ''}`;
            durationStr += ` (until ${until.toLocaleDateString('en-PH', {year:'numeric',month:'long',day:'numeric'})})`;
        } else {
            durationStr = 'Your inactivity period has ended — please try logging in again.';
        }
        untilText.textContent  = durationStr;
        untilBox.style.display = '';
    } else {
        untilText.textContent  = 'Duration: Until manually reactivated by an admin.';
        untilBox.style.display = '';
    }

    document.addEventListener('DOMContentLoaded', function () {
        new bootstrap.Modal(document.getElementById('inactiveModal')).show();
    });
})();
<?php endif; ?>
    </script>
</body>
</html>