<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Synctax Society – Forgot Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="nav_footer.css">
    <script src="https://js.hcaptcha.com/1/api.js" async defer></script>

    <style>
        /* ── OTP inputs ── */
        #otpStep  { display: none; }
        #resetStep{ display: none; }

        .otp-icon { font-size: 3rem; color: var(--bs-primary, #0d6efd); margin-bottom: 1rem; }
        .otp-inputs { display:flex; gap:10px; justify-content:center; margin:1.5rem 0; }
        .otp-inputs input {
            width:48px; height:56px; text-align:center; font-size:1.5rem; font-weight:700;
            border:2px solid #dee2e6; border-radius:8px; transition:border-color .2s;
        }
        .otp-inputs input:focus {
            outline:none; border-color:var(--bs-primary,#0d6efd);
            box-shadow:0 0 0 3px rgba(13,110,253,.15);
        }
        .otp-inputs input.is-invalid { border-color:#dc3545; }
        #otpTimer { font-size:0.85rem; }
        #otpTimer.expired { color:#dc3545; }
        #resendBtn:disabled { opacity:.5; cursor:not-allowed; }

        /* ── Password toggle ── */
        .toggle-password {
            display:flex; align-items:center; padding:0 12px;
            background:transparent; border:1px solid #460457;
            border-left:none; border-radius:0 0.375rem 0.375rem 0;
            cursor:pointer; color:#6c757d; transition:color .15s;
        }
        .toggle-password:hover { color:#0d6efd; }
        .toggle-password:focus { outline:none; box-shadow:0 0 0 3px rgba(13,110,253,.15); z-index:3; }

        /* ── Password strength (reused from register) ── */
        .password-strength { height:4px; background:#e9ecef; border-radius:2px; overflow:hidden; }
        .password-strength-bar { height:100%; width:0; transition:width .3s,background .3s; border-radius:2px; }
        .password-requirements { display:flex; flex-direction:column; gap:4px; font-size:0.8rem; margin-top:6px; }
        .password-requirements small { color:#6c757d; transition:color .2s; }
        .password-requirements small.valid { color:#00cc88; }
        .password-requirements small.valid i { color:#00cc88; }

        /* ── Step progress indicator ── */
        .step-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
            margin-bottom: 1.75rem;
        }
        .step-dot {
            width: 32px; height: 32px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.8rem; font-weight: 700;
            background: #e9ecef; color: #6c757d;
            transition: background .3s, color .3s;
            position: relative; z-index: 1;
        }
        .step-dot.active   { background: #0d6efd; color: #fff; }
        .step-dot.complete { background: #00cc88; color: #fff; }
        .step-line {
            flex: 1; max-width: 60px; height: 2px;
            background: #e9ecef; transition: background .3s;
        }
        .step-line.complete { background: #00cc88; }
    </style>
</head>
<body>

<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['member_id'])) {
    $role = $_SESSION['member_role'] ?? 'Member';
    header('Location: ' . ($role === 'Admin' ? 'ads_panel/index.php' : 'member_panel/index.php'));
    exit;
}
?>

<!-- ===================================================== DO NOT TOUCH ============================================================ -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="index.php">
                <div class="logo-img"><img src="assets/image/logo1.png" alt="Synctax Society Logo"></div>
                <span>Synctax Society</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="aboutus.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="events.php">Events</a></li>
                    <li class="nav-item"><a class="nav-link" href="announcement.php">Announcements</a></li>
                    <li class="nav-item"><a class="nav-link" href="FAQ.php">FAQ</a></li>
                    <li class="nav-item"><a class="nav-link" href="get_involved.php">GET INVOLVED</a></li>
                </ul>
            </div>
            <div class="navbar-actions">
                <a href="log_in.php" class="btn btn-ghost">Log In</a>
                <a href="register.php" class="btn btn-primary">Register</a>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </nav>
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title">
                <div class="d-flex align-items-center gap-2">
                    <div class="logo-img" style="width:35px;height:35px;font-size:1rem;">
                        <img src="assets/image/logo1.png" alt="Logo">
                    </div>
                    Synctax
                </div>
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <ul class="navbar-nav flex-column w-100">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="aboutus.php">About</a></li>
                <li class="nav-item"><a class="nav-link" href="events.php">Events</a></li>
                <li class="nav-item"><a class="nav-link" href="announcement.php">Announcements</a></li>
                <li class="nav-item"><a class="nav-link" href="FAQ.php">FAQ</a></li>
                <li class="nav-item"><a class="nav-link" href="get_involved.php">Get Involved</a></li>
            </ul>
            <div class="offcanvas-actions">
                <a href="log_in.php" class="btn btn-ghost">Log In</a>
                <a href="register.php" class="btn btn-primary">Register</a>
            </div>
        </div>
    </div>
<!-- ===================================================== DO NOT TOUCH END ======================================================== -->

    <main>
        <section class="register-section py-5">
            <div class="register-container">
                <div class="register-card">
                    <div class="register-card-body p-4 p-md-5">

                        <!-- Step progress indicator -->
                        <div class="step-indicator" id="stepIndicator">
                            <div class="step-dot active" id="dot1">1</div>
                            <div class="step-line" id="line1"></div>
                            <div class="step-dot" id="dot2">2</div>
                            <div class="step-line" id="line2"></div>
                            <div class="step-dot" id="dot3">3</div>
                        </div>

                        <!-- ══ STEP 1: Identity Verification ══ -->
                        <div id="verifyStep">
                            <h2 class="register-card-title text-center mb-1">
                                <i class="fas fa-key me-2"></i>Forgot Password
                            </h2>
                            <p class="text-center text-secondary mb-4" style="font-size:.9rem;">
                                Enter your details exactly as registered. All three fields must match.
                            </p>

                            <form id="verifyIdentityForm" novalidate>

                                <!-- Full Name -->
                                <div class="mb-3">
                                    <label for="fpFullName" class="form-label">Full Name</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0">
                                            <i class="fas fa-user"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0"
                                               id="fpFullName" placeholder="Enter your full name"
                                               required maxlength="100"
                                               autocomplete="name"
                                               aria-describedby="fpFullNameError">
                                    </div>
                                    <div class="invalid-feedback" id="fpFullNameError" aria-live="polite"></div>
                                </div>

                                <!-- KLD Email -->
                                <div class="mb-3">
                                    <label for="fpEmail" class="form-label">KLD Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0">
                                            <i class="fas fa-envelope"></i>
                                        </span>
                                        <input type="email" class="form-control border-start-0"
                                               id="fpEmail" placeholder="Enter your KLD email"
                                               required maxlength="254"
                                               autocomplete="email"
                                               aria-describedby="fpEmailError">
                                    </div>
                                    <div class="invalid-feedback" id="fpEmailError" aria-live="polite"></div>
                                </div>

                                <!-- Student Number -->
                                <div class="mb-4">
                                    <label for="fpStudentNumber" class="form-label">Student Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0">
                                            <i class="fas fa-id-card"></i>
                                        </span>
                                        <input type="text" class="form-control border-start-0"
                                               id="fpStudentNumber" placeholder="e.g. 2024-1-123456"
                                               required maxlength="13"
                                               aria-describedby="fpStudentNumberError">
                                    </div>
                                    <div class="invalid-feedback" id="fpStudentNumberError" aria-live="polite"></div>
                                </div>

                                <!-- hCaptcha -->
                                <div class="mb-3 d-flex justify-content-center">
                                    <div class="h-captcha"
                                         data-sitekey="10000000-ffff-ffff-ffff-000000000001"
                                         id="fpCaptchaWidget"></div>
                                </div>
                                <div class="invalid-feedback d-block text-center mb-2"
                                     id="fpCaptchaError" aria-live="polite"></div>

                                <button type="submit" class="btn btn-primary w-100 py-2 mb-3"
                                        id="verifyIdentityBtn">
                                    <i class="fas fa-arrow-right me-2"></i>Continue
                                </button>
                            </form>

                            <div class="text-center">
                                <small>
                                    Remember your password?
                                    <a href="log_in.php" class="text-decoration-none">Log in here</a>
                                </small>
                            </div>
                        </div><!-- /verifyStep -->

                        <!-- ══ STEP 2: OTP Verification ══ -->
                        <div id="otpStep">
                            <div class="text-center mb-4">
                                <div class="otp-icon"><i class="fas fa-envelope-open-text"></i></div>
                                <h2 class="register-card-title mb-2">Check your email</h2>
                                <p class="text-secondary mb-0">We sent a 6-digit code to</p>
                                <p class="fw-semibold" id="fpOtpEmailDisplay"></p>
                                <p class="text-secondary" style="font-size:.85rem;">
                                    Enter the code below to proceed with resetting your password.
                                </p>
                            </div>

                            <div class="otp-inputs" id="fpOtpInputs">
                                <input type="text" inputmode="numeric" maxlength="1"
                                       class="fp-otp-digit" aria-label="Digit 1">
                                <input type="text" inputmode="numeric" maxlength="1"
                                       class="fp-otp-digit" aria-label="Digit 2">
                                <input type="text" inputmode="numeric" maxlength="1"
                                       class="fp-otp-digit" aria-label="Digit 3">
                                <input type="text" inputmode="numeric" maxlength="1"
                                       class="fp-otp-digit" aria-label="Digit 4">
                                <input type="text" inputmode="numeric" maxlength="1"
                                       class="fp-otp-digit" aria-label="Digit 5">
                                <input type="text" inputmode="numeric" maxlength="1"
                                       class="fp-otp-digit" aria-label="Digit 6">
                            </div>

                            <div class="invalid-feedback d-block text-center mb-3"
                                 id="fpOtpError" aria-live="polite"></div>

                            <button class="btn btn-primary w-100 py-2 mb-3" id="fpVerifyOtpBtn">
                                <i class="fas fa-check-circle me-2"></i>Verify Code
                            </button>

                            <div class="text-center">
                                <p id="otpTimer" class="text-muted mb-1">
                                    Code expires in <span id="fpTimerCount">15:00</span>
                                </p>
                                <button class="btn btn-link p-0" id="fpResendBtn" disabled>
                                    <i class="fas fa-redo me-1"></i>Resend code
                                    <span id="fpResendCooldownLabel"></span>
                                </button>
                            </div>

                            <div class="text-center mt-3">
                                <button class="btn btn-link p-0 text-secondary" id="fpBackToVerifyBtn"
                                        style="font-size:.85rem;">
                                    <i class="fas fa-arrow-left me-1"></i>Back
                                </button>
                            </div>
                        </div><!-- /otpStep -->

                        <!-- ══ STEP 3: New Password ══ -->
                        <div id="resetStep">
                            <h2 class="register-card-title text-center mb-2">
                                <i class="fas fa-lock me-2"></i>Set New Password
                            </h2>
                            <p class="text-center text-secondary mb-4" style="font-size:.9rem;">
                                Choose a strong password for your account.
                            </p>

                            <form id="resetPasswordForm" novalidate>

                                <!-- New Password -->
                                <div class="mb-3">
                                    <label for="fpNewPassword" class="form-label">New Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                        <input type="password"
                                               class="form-control border-start-0 border-end-0"
                                               id="fpNewPassword"
                                               placeholder="Create a strong password" required
                                               aria-describedby="fpNewPasswordError">
                                        <button type="button" class="toggle-password"
                                                data-target="fpNewPassword"
                                                aria-label="Toggle password visibility">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength m-2" id="fpPasswordStrength">
                                        <div class="password-strength-bar" id="fpStrengthBar"></div>
                                    </div>
                                    <div class="d-flex justify-content-end px-2 mb-1">
                                        <small id="fpStrengthLabel" class="text-muted" aria-live="polite"></small>
                                    </div>
                                    <div class="password-requirements" id="fpPasswordRequirements">
                                        <small data-req="length">
                                            <i class="fas fa-circle"></i> At least 8 characters</small>
                                        <small data-req="uppercase">
                                            <i class="fas fa-circle"></i> One uppercase letter</small>
                                        <small data-req="lowercase">
                                            <i class="fas fa-circle"></i> One lowercase letter</small>
                                        <small data-req="number">
                                            <i class="fas fa-circle"></i> One number</small>
                                        <small data-req="specialChar">
                                            <i class="fas fa-circle"></i> One special character (!@#$%^&*)</small>
                                    </div>
                                    <div class="invalid-feedback" id="fpNewPasswordError" aria-live="polite"></div>
                                </div>

                                <!-- Confirm New Password -->
                                <div class="mb-4">
                                    <label for="fpConfirmPassword" class="form-label">Confirm New Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                        <input type="password"
                                               class="form-control border-start-0 border-end-0"
                                               id="fpConfirmPassword"
                                               placeholder="Confirm your new password" required
                                               aria-describedby="fpConfirmPasswordError">
                                        <button type="button" class="toggle-password"
                                                data-target="fpConfirmPassword"
                                                aria-label="Toggle confirm password visibility">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="invalid-feedback" id="fpConfirmPasswordError" aria-live="polite"></div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2"
                                        id="fpResetBtn">
                                    <i class="fas fa-save me-2"></i>Save New Password
                                </button>
                            </form>
                        </div><!-- /resetStep -->

                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- ── Status Modal (errors / notices) ── -->
    <div class="modal fade" id="fpStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center py-5">
                    <div id="fpStatusModalIcon" class="mb-3"></div>
                    <h5 class="modal-title mb-2" id="fpStatusModalTitle">Notice</h5>
                    <p class="text-secondary mb-4" id="fpStatusModalMsg"></p>
                    <button class="btn btn-primary w-100" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Success Modal ── -->
    <div class="modal fade" id="fpSuccessModal" tabindex="-1" aria-hidden="true"
         data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center py-5">
                    <div class="mb-3">
                        <i class="fas fa-check-circle" style="font-size:3rem;color:#00cc88;"></i>
                    </div>
                    <h5 class="modal-title mb-2">Password Changed!</h5>
                    <p class="text-secondary mb-4">
                        Your password has been updated successfully. You can now log in with your new password.
                    </p>
                    <p class="text-muted" style="font-size:0.8rem;">
                        Redirecting in <span id="fpRedirectCountdown">3</span>s…
                    </p>
                    <a href="log_in.php" class="btn btn-primary w-100">Go to Log In</a>
                </div>
            </div>
        </div>
    </div>

<!-- ===================================================== DO NOT TOUCH ============================================================ -->
    <footer class="footer">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-12 footer-brand">
                    <a href="index.php" class="navbar-brand">
                        <div class="logo-img" style="width:50px;height:50px;">
                            <img src="assets/image/logo1.png" alt="Logo">
                        </div>
                        <span>Synctax Society</span>
                    </a>
                    <p class="footer-description">A knowledge-based student organization dedicated to
                    building better programmers and fostering innovation through collaborative learning
                    and real-world projects.</p>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-4 footer-section">
                    <h5>Quick Links</h5>
                    <ul class="footer-links">
                        <li><a href="index.php"><i class="fas fa-arrow-right"></i> Home</a></li>
                        <li><a href="events.php"><i class="fas fa-arrow-right"></i> Events</a></li>
                        <li><a href="aboutus.php"><i class="fas fa-arrow-right"></i> About Us</a></li>
                        <li><a href="announcement.php"><i class="fas fa-arrow-right"></i> Announcements</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-3 col-sm-4 footer-section">
                    <h5>&nbsp;</h5>
                    <ul class="footer-links">
                        <li><a href="FAQ.php"><i class="fas fa-arrow-right"></i> FAQ</a></li>
                        <li><a href="get_involved.php"><i class="fas fa-arrow-right"></i> GET INVOLVED</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-4 footer-section">
                    <h5>Legal</h5>
                    <ul class="footer-links">
                        <li><a href="data-privacy-policy.php">
                            <i class="fas fa-arrow-right"></i> Data Privacy Policy</a></li>
                        <li><a href="terms_condition.php">
                            <i class="fas fa-arrow-right"></i> Terms &amp; Conditions</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-divider">
                <div class="footer-bottom">
                    <p>&copy; 2026 Synctax Society. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>
<!-- ===================================================== DO NOT TOUCH END ======================================================== -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="nav_footer.js"></script>

    <script>
'use strict';

/* =========================================================
   CONFIG
========================================================= */
const API                = `${window.location.origin}/web_rebuild/api/log_in_api.php`;
const CODE_EXPIRY_MINUTES = 15;
const SPECIAL_CHAR_REGEX  = /[!@#$%^&*]/;
const EMAIL_REGEX         = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const STUDENT_NUM_REGEX   = /^\d{4}-\d-\d{6}$/;

/* =========================================================
   CSRF
========================================================= */
let csrfToken = '';

async function initCsrfToken() {
    try {
        const res  = await fetch(API, {
            method:      'POST',
            credentials: 'include',
            headers:     { 'Content-Type': 'application/json' },
            body:        JSON.stringify({ action: 'get_csrf_token' }),
        });
        const json = await res.json();
        if (json.success && json.csrf_token) csrfToken = json.csrf_token;
    } catch (e) {
        console.warn('CSRF fetch failed:', e);
    }
}

function apiFetch(body) {
    return fetch(API, {
        method:      'POST',
        credentials: 'include',
        headers:     { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
        body:        JSON.stringify(body),
    });
}

/* =========================================================
   BOOT
========================================================= */
(async function boot() {
    await initCsrfToken();
})();

/* =========================================================
   STATE
========================================================= */
let pendingEmail      = '';
let isSubmitting      = false;
let isVerifying       = false;
let isResetting       = false;
let timerInterval     = null;
let resendCooldownInt = null;

/* =========================================================
   ELEMENT REFS
========================================================= */
const verifyStep        = document.getElementById('verifyStep');
const otpStep           = document.getElementById('otpStep');
const resetStep         = document.getElementById('resetStep');
const fpOtpEmailDisplay = document.getElementById('fpOtpEmailDisplay');
const fpOtpDigits       = document.querySelectorAll('.fp-otp-digit');
const fpOtpError        = document.getElementById('fpOtpError');
const fpVerifyOtpBtn    = document.getElementById('fpVerifyOtpBtn');
const fpResendBtn       = document.getElementById('fpResendBtn');
const fpTimerCount      = document.getElementById('fpTimerCount');
const fpOtpTimerEl      = document.getElementById('otpTimer');
const dot1 = document.getElementById('dot1');
const dot2 = document.getElementById('dot2');
const dot3 = document.getElementById('dot3');
const line1 = document.getElementById('line1');
const line2 = document.getElementById('line2');

/* =========================================================
   STEP PROGRESS INDICATOR
========================================================= */
function setStep(step) {
    // Reset all
    [dot1, dot2, dot3].forEach(d => d.className = 'step-dot');
    [line1, line2].forEach(l => l.className = 'step-line');

    if (step >= 1) dot1.classList.add('active');
    if (step >  1) { dot1.classList.replace('active','complete'); line1.classList.add('complete'); }
    if (step >= 2) dot2.classList.add('active');
    if (step >  2) { dot2.classList.replace('active','complete'); line2.classList.add('complete'); }
    if (step >= 3) dot3.classList.add('active');
}

/* =========================================================
   SHOW/HIDE STEPS
========================================================= */
function showVerifyStep() {
    verifyStep.style.display = 'block';
    otpStep.style.display    = 'none';
    resetStep.style.display  = 'none';
    setStep(1);
    clearTimers();
    sessionStorage.removeItem('fp_pending_email');
    sessionStorage.removeItem('fp_otp_sent_at');
    sessionStorage.removeItem('fp_otp_expiry');
    pendingEmail = '';
    if (typeof hcaptcha !== 'undefined') hcaptcha.reset();
}

function showOtpStep(email, expiresIn = CODE_EXPIRY_MINUTES * 60) {
    pendingEmail = email;
    fpOtpEmailDisplay.textContent = email;
    verifyStep.style.display = 'none';
    otpStep.style.display    = 'block';
    resetStep.style.display  = 'none';
    setStep(2);

    fpOtpDigits.forEach(d => { d.value = ''; d.classList.remove('is-invalid'); });
    fpOtpError.textContent = '';

    sessionStorage.setItem('fp_pending_email', email);
    sessionStorage.setItem('fp_otp_sent_at',   Date.now().toString());
    sessionStorage.setItem('fp_otp_expiry',     expiresIn.toString());

    startOtpTimer(expiresIn);
    startResendCooldown(60);
    fpOtpDigits[0].focus();
}

function showResetStep() {
    verifyStep.style.display = 'none';
    otpStep.style.display    = 'none';
    resetStep.style.display  = 'block';
    setStep(3);
    clearTimers();
    sessionStorage.removeItem('fp_pending_email');
    sessionStorage.removeItem('fp_otp_sent_at');
    sessionStorage.removeItem('fp_otp_expiry');
    document.getElementById('fpNewPassword').value     = '';
    document.getElementById('fpConfirmPassword').value = '';
    document.getElementById('fpNewPassword').focus();
}

/* =========================================================
   TIMERS
========================================================= */
function clearTimers() {
    clearInterval(timerInterval);
    clearInterval(resendCooldownInt);
    resendCooldownInt = null;
    const label = document.getElementById('fpResendCooldownLabel');
    if (label) label.textContent = '';
}

function startOtpTimer(seconds = 900) {
    clearInterval(timerInterval);
    fpResendBtn.disabled = true;
    fpOtpTimerEl.classList.remove('expired');
    fpOtpTimerEl.innerHTML = 'Code expires in <span id="fpTimerCount">15:00</span>';
    const el = document.getElementById('fpTimerCount');
    let remaining = seconds;

    function tick() {
        const m = String(Math.floor(remaining / 60)).padStart(2, '0');
        const s = String(remaining % 60).padStart(2, '0');
        if (el) el.textContent = `${m}:${s}`;
        if (remaining <= 0) {
            clearInterval(timerInterval);
            if (el) el.textContent = '00:00';
            fpOtpTimerEl.classList.add('expired');
            fpOtpTimerEl.innerHTML = 'Code expired. Please resend.';
            if (!resendCooldownInt) fpResendBtn.disabled = false;
            return;
        }
        remaining--;
    }
    tick();
    timerInterval = setInterval(tick, 1000);
}

function startResendCooldown(seconds) {
    clearInterval(resendCooldownInt);
    fpResendBtn.disabled = true;
    let remaining = seconds;

    function tick() {
        const label = document.getElementById('fpResendCooldownLabel');
        if (label) label.textContent = ` (${remaining}s)`;
        if (remaining-- <= 0) {
            clearInterval(resendCooldownInt);
            resendCooldownInt = null;
            const l2 = document.getElementById('fpResendCooldownLabel');
            if (l2) l2.textContent = '';
            fpResendBtn.disabled = false;
        }
    }
    tick();
    resendCooldownInt = setInterval(tick, 1000);
}

/* =========================================================
   ERROR HELPERS
========================================================= */
function clearErrors() {
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
    document.querySelectorAll('[aria-invalid]').forEach(el => el.removeAttribute('aria-invalid'));
}

function showFieldError(inputEl, errorId, msg) {
    const el = document.getElementById(errorId);
    if (el) el.textContent = msg;
    if (inputEl) inputEl.setAttribute('aria-invalid', 'true');
}

function showStatusModal(iconHtml, title, msg) {
    document.getElementById('fpStatusModalIcon').innerHTML  = iconHtml;
    document.getElementById('fpStatusModalTitle').textContent = title;
    document.getElementById('fpStatusModalMsg').textContent   = msg;
    new bootstrap.Modal(document.getElementById('fpStatusModal')).show();
}

/* =========================================================
   PASSWORD STRENGTH
========================================================= */
function checkPasswordRequirements(password) {
    return {
        length:      password.length >= 8,
        uppercase:   /[A-Z]/.test(password),
        lowercase:   /[a-z]/.test(password),
        number:      /[0-9]/.test(password),
        specialChar: SPECIAL_CHAR_REGEX.test(password),
    };
}

document.getElementById('fpNewPassword').addEventListener('input', function () {
    const password = this.value;
    const status   = checkPasswordRequirements(password);
    document.querySelectorAll('#fpPasswordRequirements small').forEach(el => {
        el.classList.toggle('valid', !!status[el.dataset.req]);
    });
    const total = Object.values(status).filter(Boolean).length;
    const bar   = document.getElementById('fpStrengthBar');
    const label = document.getElementById('fpStrengthLabel');
    bar.style.width = (total / 5) * 100 + '%';
    const map = [
        null,
        ['#ff6666','Weak'],['#ff6666','Weak'],
        ['#ffaa00','Fair'],
        ['#66cc66','Good'],
        ['#00cc88','Strong'],
    ];
    if (!password) {
        bar.style.background = '';
        label.textContent    = '';
    } else {
        bar.style.background = map[total][0];
        label.textContent    = map[total][1];
        label.style.color    = map[total][0];
    }
});

/* =========================================================
   PASSWORD TOGGLE
========================================================= */
document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', function () {
        const input = document.getElementById(this.dataset.target);
        const icon  = this.querySelector('i');
        input.type  = input.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    });
});

/* =========================================================
   STEP 1 — Identity Verification Submit
========================================================= */
document.getElementById('verifyIdentityForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    if (isSubmitting) return;

    clearErrors();

    const fullNameInput    = document.getElementById('fpFullName');
    const emailInput       = document.getElementById('fpEmail');
    const studentNumInput  = document.getElementById('fpStudentNumber');
    const captchaError     = document.getElementById('fpCaptchaError');

    const fullName     = fullNameInput.value.trim();
    const email        = emailInput.value.trim();
    const studentNum   = studentNumInput.value.trim();

    let valid = true;

    if (!fullName) {
        showFieldError(fullNameInput, 'fpFullNameError', 'Full name is required.');
        valid = false;
    } else if (fullName.length < 3) {
        showFieldError(fullNameInput, 'fpFullNameError', 'Full name must be at least 3 characters.');
        valid = false;
    }

    if (!email) {
        showFieldError(emailInput, 'fpEmailError', 'Email is required.');
        valid = false;
    } else if (!EMAIL_REGEX.test(email)) {
        showFieldError(emailInput, 'fpEmailError', 'Invalid email format.');
        valid = false;
    }

    if (!studentNum) {
        showFieldError(studentNumInput, 'fpStudentNumberError', 'Student number is required.');
        valid = false;
    } else if (!STUDENT_NUM_REGEX.test(studentNum)) {
        showFieldError(studentNumInput, 'fpStudentNumberError', 'Format must be xxxx-x-xxxxxx (e.g. 2024-1-123456).');
        valid = false;
    }

    const captchaToken = (typeof hcaptcha !== 'undefined') ? hcaptcha.getResponse() : '';
    if (typeof hcaptcha !== 'undefined' && !captchaToken) {
        captchaError.textContent = 'Please complete the CAPTCHA.';
        valid = false;
    } else {
        captchaError.textContent = '';
    }

    if (!valid) return;

    isSubmitting = true;
    const btn = document.getElementById('verifyIdentityBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Checking…';
    btn.disabled  = true;

    if (!csrfToken) await initCsrfToken();
    if (!csrfToken) {
        showStatusModal(
            '<i class="fas fa-exclamation-circle" style="font-size:2.5rem;color:#ef4444;"></i>',
            'Session Error',
            'Session not ready. Please refresh and try again.'
        );
        isSubmitting  = false;
        btn.innerHTML = '<i class="fas fa-arrow-right me-2"></i>Continue';
        btn.disabled  = false;
        return;
    }

    try {
        const res = await apiFetch({
            action:         'forgot_password_verify',
            full_name:      fullName,
            email:          email,
            student_number: studentNum,
            captcha_token:  captchaToken,
        });

        if (res.status === 429) {
            showStatusModal(
                '<i class="fas fa-ban" style="font-size:2.5rem;color:#ef4444;"></i>',
                'Too Many Attempts',
                'Too many requests. Please wait before trying again.'
            );
            return;
        }

        const json = await res.json();

        if (json.success) {
            showOtpStep(email, json.expires_in || CODE_EXPIRY_MINUTES * 60);
        } else {
            // Deliberate vague message to prevent account enumeration
            showStatusModal(
                '<i class="fas fa-exclamation-circle" style="font-size:2.5rem;color:#ef4444;"></i>',
                'Information Does Not Match',
                json.message || 'The details you entered do not match our records. Please check and try again.'
            );
            if (typeof hcaptcha !== 'undefined') hcaptcha.reset();
        }

    } catch (err) {
        console.error(err);
        showStatusModal(
            '<i class="fas fa-wifi" style="font-size:2.5rem;color:#ef4444;"></i>',
            'Network Error',
            'Could not reach the server. Please check your connection.'
        );
    } finally {
        isSubmitting  = false;
        btn.innerHTML = '<i class="fas fa-arrow-right me-2"></i>Continue';
        btn.disabled  = false;
    }
});

/* =========================================================
   OTP DIGIT BEHAVIOUR
========================================================= */
fpOtpDigits.forEach((input, idx) => {
    input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/, '');
        input.classList.remove('is-invalid');
        fpOtpError.textContent = '';
        if (input.value && idx < fpOtpDigits.length - 1) fpOtpDigits[idx + 1].focus();
    });
    input.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !input.value && idx > 0) fpOtpDigits[idx - 1].focus();
        if (e.key === 'Enter') verifyFpOtp();
    });
    input.addEventListener('paste', e => {
        e.preventDefault();
        const pasted = (e.clipboardData || window.clipboardData)
            .getData('text').replace(/\D/g, '').slice(0, 6);
        pasted.split('').forEach((char, i) => { if (fpOtpDigits[i]) fpOtpDigits[i].value = char; });
        const nextEmpty = [...fpOtpDigits].findIndex(d => !d.value);
        (fpOtpDigits[nextEmpty] || fpOtpDigits[fpOtpDigits.length - 1]).focus();
    });
});

/* =========================================================
   STEP 2 — Verify OTP
========================================================= */
async function verifyFpOtp() {
    if (isVerifying) return;
    const code = [...fpOtpDigits].map(d => d.value).join('');
    if (code.length < 6) {
        fpOtpError.textContent = 'Please enter all 6 digits.';
        fpOtpDigits.forEach(d => d.classList.add('is-invalid'));
        return;
    }

    isVerifying = true;
    fpVerifyOtpBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Verifying…';
    fpVerifyOtpBtn.disabled  = true;
    fpOtpError.textContent   = '';

    try {
        const res  = await apiFetch({
            action: 'forgot_password_verify_otp',
            email:  pendingEmail,
            code:   code,
        });
        const json = await res.json();

        if (json.success) {
            clearTimers();
            showResetStep();
        } else {
            fpOtpDigits.forEach(d => d.classList.add('is-invalid'));
            if (json.code === 'blocked') {
                fpOtpError.textContent = json.message;
                fpResendBtn.disabled   = true;
                clearTimers();
                fpOtpTimerEl.classList.add('expired');
                fpOtpTimerEl.innerHTML = 'Too many incorrect attempts.';
            } else {
                fpOtpError.textContent = json.message || 'Incorrect code. Please try again.';
            }
        }
    } catch (err) {
        fpOtpError.textContent = 'Network error. Please try again.';
    } finally {
        isVerifying             = false;
        fpVerifyOtpBtn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Verify Code';
        fpVerifyOtpBtn.disabled  = false;
    }
}
fpVerifyOtpBtn.addEventListener('click', verifyFpOtp);

/* =========================================================
   STEP 2 — Resend OTP
========================================================= */
fpResendBtn.addEventListener('click', async () => {
    fpResendBtn.disabled = true;
    const icon = fpResendBtn.querySelector('i');
    if (icon) icon.className = 'fas fa-spinner fa-spin me-1';
    fpOtpError.textContent = '';
    fpOtpDigits.forEach(d => { d.value = ''; d.classList.remove('is-invalid'); });

    try {
        const res  = await apiFetch({ action: 'forgot_password_resend', email: pendingEmail });
        const json = await res.json();

        if (json.success) {
            const expiresIn = json.expires_in || CODE_EXPIRY_MINUTES * 60;
            sessionStorage.setItem('fp_otp_sent_at', Date.now().toString());
            sessionStorage.setItem('fp_otp_expiry',  expiresIn.toString());
            startOtpTimer(expiresIn);
            startResendCooldown(60);
            fpOtpDigits[0].focus();
        } else if (json.code === 'resend_cooldown') {
            fpOtpError.textContent = json.message;
            startResendCooldown(json.retry_after || 60);
        } else if (json.code === 'blocked') {
            fpOtpError.textContent = json.message || 'This request is blocked. Please wait.';
            fpResendBtn.disabled   = true;
        } else {
            fpOtpError.textContent = json.message || 'Could not resend code. Try again later.';
            fpResendBtn.disabled   = false;
        }
    } catch (err) {
        fpOtpError.textContent = 'Network error. Please try again.';
        fpResendBtn.disabled   = false;
    } finally {
        if (icon) icon.className = 'fas fa-redo me-1';
    }
});

/* =========================================================
   STEP 2 — Back to Verify
========================================================= */
document.getElementById('fpBackToVerifyBtn').addEventListener('click', showVerifyStep);

/* =========================================================
   STEP 3 — Reset Password
========================================================= */
document.getElementById('resetPasswordForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    if (isResetting) return;

    clearErrors();

    const newPwInput  = document.getElementById('fpNewPassword');
    const confPwInput = document.getElementById('fpConfirmPassword');
    const newPw       = newPwInput.value;
    const confPw      = confPwInput.value;

    const ps = checkPasswordRequirements(newPw);
    let valid = true;

    if (!newPw || !ps.length || !ps.uppercase || !ps.lowercase || !ps.number || !ps.specialChar) {
        showFieldError(newPwInput, 'fpNewPasswordError',
            'Password must be 8+ chars with uppercase, lowercase, number, and special character (!@#$%^&*).');
        valid = false;
    }

    if (!confPw) {
        showFieldError(confPwInput, 'fpConfirmPasswordError', 'Please confirm your new password.');
        valid = false;
    } else if (newPw !== confPw) {
        showFieldError(confPwInput, 'fpConfirmPasswordError', 'Passwords do not match.');
        valid = false;
    }

    if (!valid) return;

    isResetting = true;
    const btn   = document.getElementById('fpResetBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving…';
    btn.disabled  = true;

    try {
        const res  = await apiFetch({
            action:   'forgot_password_reset',
            email:    pendingEmail,
            password: newPw,
        });
        const json = await res.json();

        if (json.success) {
            const modal = new bootstrap.Modal(document.getElementById('fpSuccessModal'));
            modal.show();
            let cd   = 3;
            const el = document.getElementById('fpRedirectCountdown');
            const t  = setInterval(() => {
                if (el) el.textContent = --cd;
                if (cd <= 0) { clearInterval(t); window.location.href = 'log_in.php'; }
            }, 1000);
        } else {
            showStatusModal(
                '<i class="fas fa-exclamation-circle" style="font-size:2.5rem;color:#ef4444;"></i>',
                'Reset Failed',
                json.message || 'Could not reset password. Please try again.'
            );
        }
    } catch (err) {
        showStatusModal(
            '<i class="fas fa-wifi" style="font-size:2.5rem;color:#ef4444;"></i>',
            'Network Error',
            'Could not reach the server.'
        );
    } finally {
        isResetting   = false;
        btn.innerHTML = '<i class="fas fa-save me-2"></i>Save New Password';
        btn.disabled  = false;
    }
});

/* =========================================================
   INIT — restore OTP step if page was refreshed mid-flow
========================================================= */
(function restoreState() {
    const saved   = sessionStorage.getItem('fp_pending_email');
    const sentAt  = parseInt(sessionStorage.getItem('fp_otp_sent_at') || '0', 10);
    const expiry  = parseInt(sessionStorage.getItem('fp_otp_expiry')  || (CODE_EXPIRY_MINUTES * 60).toString(), 10);
    if (!saved || !sentAt) { setStep(1); return; }
    const remaining = expiry - Math.floor((Date.now() - sentAt) / 1000);
    if (remaining <= 0) {
        sessionStorage.removeItem('fp_pending_email');
        sessionStorage.removeItem('fp_otp_sent_at');
        sessionStorage.removeItem('fp_otp_expiry');
        setStep(1);
        return;
    }
    pendingEmail = saved;
    fpOtpEmailDisplay.textContent = saved;
    verifyStep.style.display = 'none';
    otpStep.style.display    = 'block';
    setStep(2);
    startOtpTimer(remaining);
})();
    </script>
</body>
</html>