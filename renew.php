<?php
// renew.php — Annual membership renewal page
require_once __DIR__ . '/api/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Renew Membership – Synctax Society</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --color-primary: #a855f7;
            --color-primary-dark: #7c3aed;
            --color-bg: #0f0f13;
            --color-card: rgba(255,255,255,0.04);
            --color-border: rgba(168,85,247,0.18);
            --color-text: #e2e8f0;
            --color-muted: #94a3b8;
        }
        * { box-sizing: border-box; }
        body {
            background: var(--color-bg);
            color: var(--color-text);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 2rem 1rem;
        }
        .renew-card {
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--color-border);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            width: 100%; max-width: 520px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        }
        .renew-logo {
            font-family: 'Unbounded', sans-serif;
            font-size: 1.3rem; font-weight: 800;
            background: linear-gradient(135deg, #a855f7, #7c3aed);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            text-align: center; margin-bottom: 0.25rem;
        }
        .renew-sub { text-align: center; color: var(--color-muted); font-size: 0.85rem; margin-bottom: 2rem; }
        .step-indicator {
            display: flex; gap: 8px; align-items: center; justify-content: center;
            margin-bottom: 2rem;
        }
        .step-dot {
            width: 10px; height: 10px; border-radius: 50%;
            background: rgba(168,85,247,0.2); border: 1px solid rgba(168,85,247,0.3);
            transition: all 0.3s;
        }
        .step-dot.active { background: #a855f7; border-color: #a855f7; }
        .step-dot.done   { background: #34d399; border-color: #34d399; }
        .form-group label { font-size: 0.82rem; font-weight: 600; color: var(--color-muted); margin-bottom: 6px; display: block; }
        .form-input {
            width: 100%; background: rgba(255,255,255,0.05);
            border: 1px solid rgba(168,85,247,0.2); border-radius: 10px;
            color: var(--color-text); padding: 10px 14px; font-size: 0.88rem;
            outline: none; transition: border-color 0.2s; font-family: 'Inter', sans-serif;
        }
        .form-input:focus { border-color: rgba(168,85,247,0.6); }
        .form-input.is-invalid { border-color: rgba(239,68,68,0.6); }
        .invalid-msg { color: #f87171; font-size: 0.78rem; margin-top: 4px; display: none; }
        .invalid-msg.show { display: block; }
        select.form-input { cursor: pointer; }
        select.form-input option { background: #1e1e2e; }
        .btn-renew {
            width: 100%; padding: 12px;
            background: linear-gradient(135deg, #a855f7, #7c3aed);
            border: none; border-radius: 10px;
            color: #fff; font-weight: 700; font-size: 0.9rem;
            cursor: pointer; transition: opacity 0.2s; margin-top: 8px;
        }
        .btn-renew:hover { opacity: 0.88; }
        .btn-renew:disabled { opacity: 0.5; cursor: not-allowed; }
        .alert-box {
            border-radius: 10px; padding: 12px 16px;
            font-size: 0.84rem; margin-bottom: 1rem; display: none;
        }
        .alert-box.success { background: rgba(52,211,153,0.1); border: 1px solid rgba(52,211,153,0.3); color: #34d399; }
        .alert-box.error   { background: rgba(239,68,68,0.1);  border: 1px solid rgba(239,68,68,0.25);  color: #f87171; }
        .alert-box.info    { background: rgba(168,85,247,0.1); border: 1px solid rgba(168,85,247,0.25); color: #c084fc; }
        /* OTP inputs */
        .otp-inputs { display: flex; gap: 10px; justify-content: center; margin: 1.5rem 0; }
        .otp-inputs input {
            width: 50px; height: 56px; text-align: center;
            font-size: 1.4rem; font-weight: 700;
            background: rgba(255,255,255,0.05);
            border: 2px solid rgba(168,85,247,0.3); border-radius: 10px;
            color: var(--color-text); outline: none; font-family: 'Inter', sans-serif;
            transition: border-color 0.2s;
        }
        .otp-inputs input:focus { border-color: rgba(168,85,247,0.8); }
        .otp-inputs input.is-invalid { border-color: #f87171; }
        .countdown { font-size: 0.8rem; color: var(--color-muted); text-align: center; margin-bottom: 8px; }
        .countdown span { color: var(--color-primary); font-weight: 600; }
        .resend-link {
            color: var(--color-primary); font-size: 0.82rem;
            cursor: pointer; text-align: center; display: block; margin-top: 4px;
        }
        .resend-link:hover { text-decoration: underline; }
        .resend-link.disabled { color: var(--color-muted); cursor: default; pointer-events: none; }
        .back-link { text-align: center; margin-top: 1.25rem; font-size: 0.82rem; color: var(--color-muted); }
        .back-link a { color: var(--color-primary); }
        .id-upload-zone {
            border: 2px dashed rgba(168,85,247,0.3); border-radius: 10px;
            padding: 20px; text-align: center; cursor: pointer;
            transition: border-color 0.2s; position: relative; margin-bottom: 0;
        }
        .id-upload-zone:hover { border-color: rgba(168,85,247,0.6); }
        .id-upload-zone input[type="file"] {
            position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
        }
        .upload-preview { max-height: 120px; border-radius: 8px; margin-top: 10px; display: none; }
        .success-screen { text-align: center; padding: 1rem 0; }
        .success-icon { font-size: 3.5rem; color: #34d399; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="renew-card">
        <div class="renew-logo">Synctax</div>
        <div class="renew-sub">Annual Membership Renewal</div>

        <div class="step-indicator">
            <div class="step-dot active" id="dot1"></div>
            <div class="step-dot" id="dot2"></div>
            <div class="step-dot" id="dot3"></div>
        </div>

        <!-- Step 1: Renewal Form -->
        <div id="stepForm">
            <div class="alert-box" id="formAlert"></div>
            <p style="font-size:0.85rem;color:var(--color-muted);margin-bottom:1.5rem;">
                Please fill in your updated academic information. Your points history will be saved and your badges will be kept. Points will reset after renewal is approved.
            </p>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" class="form-input" id="renewEmail" placeholder="Your registered email">
                <div class="invalid-msg" id="emailErr"></div>
            </div>
            <div class="form-group">
                <label>Student Number</label>
                <input type="text" class="form-input" id="renewStudentNumber" placeholder="xxxx-x-xxxxxx">
                <div class="invalid-msg" id="snErr"></div>
            </div>
            <div class="form-group">
                <label>Course</label>
                <select class="form-input" id="renewCourse">
                    <option value="">— Select Course —</option>
                    <option>BS Computer Science</option>
                    <option>BS Information Technology</option>
                    <option>BS Information Systems</option>
                    <option>BS Computer Engineering</option>
                    <option>BS Electronics Engineering</option>
                </select>
                <div class="invalid-msg" id="courseErr"></div>
            </div>
            <div class="form-group">
                <label>Year Level</label>
                <select class="form-input" id="renewYearLevel">
                    <option value="">— Select Year Level —</option>
                    <option value="1">1st Year</option>
                    <option value="2">2nd Year</option>
                    <option value="3">3rd Year</option>
                    <option value="4">4th Year</option>
                    <option value="5">5th Year</option>
                </select>
                <div class="invalid-msg" id="ylErr"></div>
            </div>
            <div class="form-group">
                <label>Section</label>
                <input type="text" class="form-input" id="renewSection" placeholder="e.g. BSCS 201">
                <div class="invalid-msg" id="secErr"></div>
            </div>
            <div class="form-group">
                <label>School ID Photo <span style="font-weight:400;color:#f87171;">*</span></label>
                <div class="id-upload-zone" id="idUploadZone">
                    <input type="file" id="idImageInput" accept="image/jpeg,image/png,image/webp" onchange="previewId(this)">
                    <i class="fas fa-id-card" id="idUploadIcon" style="font-size:1.5rem;color:#a855f7;margin-bottom:8px;display:block;"></i>
                    <div id="idUploadLabel" style="font-size:0.82rem;color:var(--color-muted);">Click to upload or drag & drop<br><small>JPG, PNG, WEBP — max 5MB</small></div>
                    <img class="upload-preview" id="idPreview" src="" alt="ID Preview">
                </div>
                <div class="invalid-msg" id="idErr"></div>
            </div>
            <button class="btn-renew" id="submitBtn" onclick="submitRenewal()">
                <i class="fas fa-paper-plane"></i> Send Verification Code
            </button>
            <div class="back-link">
                Already active? <a href="log_in.php">Log in</a>
            </div>
        </div>

        <!-- Step 2: OTP Verification -->
        <div id="stepOtp" style="display:none;">
            <div class="alert-box" id="otpAlert"></div>
            <p style="font-size:0.85rem;color:var(--color-muted);text-align:center;margin-bottom:0.5rem;">
                A 6-digit verification code was sent to<br>
                <strong id="otpEmailLabel" style="color:var(--color-text);"></strong>
            </p>
            <div class="otp-inputs" id="otpInputs">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
            </div>
            <div class="countdown" id="countdown"></div>
            <a class="resend-link disabled" id="resendLink" onclick="resendOtp()">Resend code</a>
            <button class="btn-renew" id="verifyBtn" onclick="verifyOtp()">
                <i class="fas fa-check-circle"></i> Verify & Submit Renewal
            </button>
            <div class="back-link">
                <a href="#" onclick="goBack()">← Change information</a>
            </div>
        </div>

        <!-- Step 3: Success -->
        <div id="stepSuccess" style="display:none;">
            <div class="success-screen">
                <div class="success-icon"><i class="fas fa-check-circle"></i></div>
                <h5 style="font-weight:700;margin-bottom:0.5rem;">Renewal Submitted!</h5>
                <p style="color:var(--color-muted);font-size:0.87rem;margin-bottom:1.5rem;">
                    Your renewal is now pending admin review. You'll be able to log in once an admin approves your renewal.
                </p>
                <a href="log_in.php" class="btn-renew" style="display:inline-block;text-decoration:none;text-align:center;padding:12px 28px;width:auto;">
                    <i class="fas fa-sign-in-alt"></i> Back to Login
                </a>
            </div>
        </div>
    </div>

<script>
const RENEW_API = `${window.location.origin}/web_rebuild/api/renewal_api.php`;
const AUTH_API  = `${window.location.origin}/web_rebuild/api/auth_api.php`;

let csrfToken    = '';
let currentEmail = '';
let countdownTimer = null;

// ── Fetch CSRF token from server session ─────────────────
async function getCsrf() {
    if (csrfToken) return csrfToken;
    try {
        const r = await fetch(`${AUTH_API}?action=get_csrf_token`, { credentials: 'include' });
        const j = await r.json();
        csrfToken = j.csrf_token || '';
    } catch (e) {
        console.error('CSRF fetch failed', e);
    }
    return csrfToken;
}

function showAlert(boxId, type, msg) {
    const el = document.getElementById(boxId);
    el.className = `alert-box ${type}`;
    el.textContent = msg;
    el.style.display = '';
}
function clearAlert(boxId) { document.getElementById(boxId).style.display = 'none'; }

// ── Image preview ─────────────────────────────────────────
function previewId(input) {
    const file = input.files[0];
    if (!file) return;
    const img = document.getElementById('idPreview');
    img.src = URL.createObjectURL(file);
    img.style.display = 'block';
    document.getElementById('idUploadIcon').style.display = 'none';
    document.getElementById('idUploadLabel').style.display = 'none';
}

function setStep(n) {
    document.getElementById('stepForm').style.display    = n === 1 ? '' : 'none';
    document.getElementById('stepOtp').style.display     = n === 2 ? '' : 'none';
    document.getElementById('stepSuccess').style.display = n === 3 ? '' : 'none';
    ['dot1','dot2','dot3'].forEach((id, i) => {
        const el = document.getElementById(id);
        el.className = 'step-dot' + (i + 1 < n ? ' done' : i + 1 === n ? ' active' : '');
    });
}

function goBack() { clearCountdown(); setStep(1); }

// ── OTP inputs auto-advance ──────────────────────────────
document.querySelectorAll('#otpInputs input').forEach((input, i, arr) => {
    input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/g, '').slice(-1);
        if (input.value && i < arr.length - 1) arr[i + 1].focus();
    });
    input.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !input.value && i > 0) arr[i - 1].focus();
    });
    input.addEventListener('paste', e => {
        e.preventDefault();
        const paste = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
        arr.forEach((inp, j) => { inp.value = paste[j] || ''; inp.classList.remove('is-invalid'); });
        const last = Math.min(paste.length, arr.length) - 1;
        if (last >= 0) arr[last].focus();
    });
});

function getOtpCode() {
    return Array.from(document.querySelectorAll('#otpInputs input')).map(i => i.value).join('');
}

function startCountdown(seconds) {
    clearCountdown();
    const el = document.getElementById('countdown');
    const resend = document.getElementById('resendLink');
    resend.classList.add('disabled');
    let remaining = seconds;
    el.innerHTML = `Code expires in <span id="cdTime">${formatTime(remaining)}</span>`;
    countdownTimer = setInterval(() => {
        remaining--;
        const ct = document.getElementById('cdTime');
        if (ct) ct.textContent = formatTime(remaining);
        if (remaining <= 0) {
            clearCountdown();
            el.textContent = 'Code expired. Please submit the form again.';
            resend.classList.remove('disabled');
        } else if (remaining <= 120) {
            resend.classList.remove('disabled');
        }
    }, 1000);
}

function clearCountdown() {
    if (countdownTimer) { clearInterval(countdownTimer); countdownTimer = null; }
}

function formatTime(s) {
    const m = Math.floor(s / 60), sec = s % 60;
    return `${m}:${sec.toString().padStart(2,'0')}`;
}

// ── Submit renewal form ──────────────────────────────────
async function submitRenewal() {
    clearAlert('formAlert');

    const email     = document.getElementById('renewEmail').value.trim();
    const sn        = document.getElementById('renewStudentNumber').value.trim();
    const course    = document.getElementById('renewCourse').value;
    const yearLevel = document.getElementById('renewYearLevel').value;
    const section   = document.getElementById('renewSection').value.trim();
    const idFile    = document.getElementById('idImageInput').files[0];

    // Validate
    let valid = true;
    const fields = [
        ['emailErr',  email,     'Email is required.'],
        ['snErr',     sn,        'Student number is required.'],
        ['courseErr', course,    'Please select your course.'],
        ['ylErr',     yearLevel, 'Please select your year level.'],
        ['secErr',    section,   'Section is required.'],
    ];
    fields.forEach(([errId, val, msg]) => {
        const el = document.getElementById(errId);
        if (!val) { el.textContent = msg; el.classList.add('show'); valid = false; }
        else el.classList.remove('show');
    });
    const idErr = document.getElementById('idErr');
    if (!idFile) {
        idErr.textContent = 'School ID photo is required.';
        idErr.classList.add('show');
        valid = false;
    } else {
        idErr.classList.remove('show');
    }
    if (!valid) return;

    if (!/^\d{4}-\d-\d{6}$/.test(sn)) {
        const el = document.getElementById('snErr');
        el.textContent = 'Format: xxxx-x-xxxxxx (e.g. 2024-1-123456)';
        el.classList.add('show');
        return;
    }

    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';

    try {
        const csrf = await getCsrf();
        if (!csrf) {
            showAlert('formAlert', 'error', 'Could not get session token. Please refresh the page.');
            return;
        }

        // Use FormData so file upload works
        const fd = new FormData();
        fd.append('action',         'submit_renewal');
        fd.append('csrf_token',     csrf);           // POST field for CSRF
        fd.append('email',          email);
        fd.append('student_number', sn);
        fd.append('course',         course);
        fd.append('year_level',     yearLevel);
        fd.append('section',        section);
        if (idFile) fd.append('id_image', idFile);

        const res = await fetch(RENEW_API, {
            method: 'POST',
            credentials: 'include',
            headers: { 'X-CSRF-Token': csrf },      // also send as header (belt and suspenders)
            body: fd
        });

        const text = await res.text();
        let json;
        try { json = JSON.parse(text); }
        catch (e) {
            console.error('Non-JSON response:', text);
            showAlert('formAlert', 'error', 'Server error. Check console for details.');
            return;
        }

        if (json.success) {
            currentEmail = email;
            document.getElementById('otpEmailLabel').textContent = email;
            setStep(2);
            startCountdown(json.expires_in || 900);
        } else {
            showAlert('formAlert', 'error', json.message || 'Submission failed. Please try again.');
        }
    } catch (e) {
        console.error(e);
        showAlert('formAlert', 'error', 'Network error. Please try again.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Verification Code';
    }
}

// ── Verify OTP ───────────────────────────────────────────
async function verifyOtp() {
    clearAlert('otpAlert');
    const code = getOtpCode();
    if (code.length < 6) {
        showAlert('otpAlert', 'error', 'Please enter the complete 6-digit code.');
        return;
    }
    const btn = document.getElementById('verifyBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';

    try {
        const csrf = await getCsrf();
        const res = await fetch(RENEW_API, {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrf
            },
            body: JSON.stringify({
                action:     'verify_renewal_otp',
                csrf_token: csrf,
                email:      currentEmail,
                code:       code
            })
        });

        const text = await res.text();
        let json;
        try { json = JSON.parse(text); }
        catch (e) { showAlert('otpAlert', 'error', 'Server error.'); return; }

        if (json.success) {
            clearCountdown();
            setStep(3);
        } else {
            if (json.code === 'wrong_code' || json.code === 'blocked') {
                document.querySelectorAll('#otpInputs input').forEach(i => {
                    i.value = '';
                    i.classList.add('is-invalid');
                });
                setTimeout(() => {
                    document.querySelectorAll('#otpInputs input').forEach(i => i.classList.remove('is-invalid'));
                }, 1200);
            }
            showAlert('otpAlert', 'error', json.message || 'Verification failed.');
        }
    } catch (e) {
        showAlert('otpAlert', 'error', 'Network error. Please try again.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Verify & Submit Renewal';
    }
}

// ── Resend OTP ───────────────────────────────────────────
async function resendOtp() {
    clearAlert('otpAlert');
    document.getElementById('resendLink').classList.add('disabled');
    try {
        const csrf = await getCsrf();
        const res = await fetch(RENEW_API, {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrf
            },
            body: JSON.stringify({
                action:     'resend_renewal_otp',
                csrf_token: csrf,
                email:      currentEmail
            })
        });

        const text = await res.text();
        let json;
        try { json = JSON.parse(text); }
        catch (e) { showAlert('otpAlert', 'error', 'Server error.'); return; }

        if (json.success) {
            showAlert('otpAlert', 'success', 'New code sent! Please check your email.');
            startCountdown(json.expires_in || 900);
        } else {
            showAlert('otpAlert', 'error', json.message || 'Could not resend code.');
            document.getElementById('resendLink').classList.remove('disabled');
        }
    } catch (e) {
        showAlert('otpAlert', 'error', 'Network error.');
        document.getElementById('resendLink').classList.remove('disabled');
    }
}
</script>
</body>
</html>