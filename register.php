<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Synctax Society - Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="nav_footer.css">

    <!-- hCaptcha script -->
    <script src="https://js.hcaptcha.com/1/api.js" async defer></script>

    <style>
        #otpStep { display: none; }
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
        .toggle-password {
            display:flex; align-items:center; padding:0 12px;
            background:transparent; border:1px solid #460457;
            border-left:none; border-radius:0 0.375rem 0.375rem 0;
            cursor:pointer; color:#6c757d; transition:color .15s;
        }
        .toggle-password:hover { color:#0d6efd; }
        .toggle-password:focus { outline:none; box-shadow:0 0 0 3px rgba(13,110,253,.15); z-index:3; }

        /* ── ID Upload ── */
        .id-upload-zone {
            border: 2px dashed #460457;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: border-color .2s, background .2s;
            position: relative;
            background: transparent;
        }
        .id-upload-zone:hover, .id-upload-zone.drag-over {
            border-color: #0d6efd;
            background: rgba(13,110,253,.04);
        }
        .id-upload-zone input[type="file"] {
            position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
        }
        .id-upload-zone .upload-icon { font-size: 2rem; color: #460457; margin-bottom: 6px; }
        .id-upload-zone .upload-label { font-size: .85rem; color: #6c757d; }
        .id-upload-zone .upload-label strong { color: #460457; }
        #idPreviewWrap { margin-top: 10px; display: none; text-align: center; }
        #idPreviewWrap img {
            max-height: 160px; border-radius: 8px;
            border: 1px solid #dee2e6; object-fit: cover; max-width: 100%;
        }
        #idPreviewWrap .remove-img {
            display: block; margin: 6px auto 0; font-size: .78rem;
            color: #dc3545; cursor: pointer; background: none; border: none; padding: 0;
        }

        /* ── hCaptcha centering ── */
        .h-captcha {
            display: flex;
            justify-content: center;
            margin-bottom: 0.5rem;
        }
    </style>

    <style>
        /* Modal Policy Styles */
        .modal .policy-content {
            font-size: 0.9rem;
            line-height: 1.6;
        }

        .modal .policy-content h3 {
            color: #6f42c1;
            font-size: 1.1rem;
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
            font-weight: 600;
        }

        .modal .policy-content h4 {
            color: #6f42c1;
            font-size: 1rem;
            margin-top: 1rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .modal .policy-content ul {
            padding-left: 1.5rem;
            margin-bottom: 1rem;
        }

        .modal .policy-content li {
            margin-bottom: 0.25rem;
        }

        .modal .policy-content p {
            margin-bottom: 1rem;
        }

        .modal .policy-highlight {
            background: rgba(255, 255, 255, 0.05);
            border-left: 4px solid #6f42c1;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 0.25rem;
        }

        .modal .policy-highlight ul {
            margin: 0.5rem 0 0 0;
        }

        .modal-header .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
        }

        /* Modal dark theme styling */
        .modal-content {
            background: #000000;
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .modal-header {
            background: rgba(0, 0, 0, 0.8);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .modal-header .modal-title {
            color: #ffffff;
        }

        .modal-body {
            background: #000000;
        }

        .modal-footer {
            background: rgba(0, 0, 0, 0.8);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .modal .policy-content a {
            color: #6f42c1;
        }

        .modal .policy-content a:hover {
            color: #5a32a3;
        }

        /* Dropdown styling for better contrast */
        .form-control {
            background-color: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: #e9ecef !important;
        }

        .form-control:focus {
            background-color: rgba(255, 255, 255, 0.15) !important;
            border-color: #0d6efd !important;
            color: #e9ecef !important;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25) !important;
        }

        .form-control option {
            background-color: #1a1a2e !important;
            color: #e9ecef !important;
        }

        /* Specific styling for select elements */
        select.form-control {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='white' viewBox='0 0 12 12' width='12' height='12'%3e%3cpath d='M6 8L2 4h8l-4 4z'/%3e%3c/svg%3e") !important;
            background-repeat: no-repeat !important;
            background-position: right 0.75rem center !important;
            background-size: 12px !important;
            padding-right: 2.5rem !important;
        }

        select.form-control:focus {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='%236f42c1' viewBox='0 0 12 12' width='12' height='12'%3e%3cpath d='M6 8L2 4h8l-4 4z'/%3e%3c/svg%3e") !important;
        }

        /* Ensure input fields also have proper contrast */
        input.form-control {
            background-color: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: #e9ecef !important;
        }

        input.form-control:focus {
            background-color: rgba(255, 255, 255, 0.15) !important;
            border-color: #0d6efd !important;
            color: #e9ecef !important;
        }

        input.form-control::placeholder {
            color: rgba(255, 255, 255, 0.6) !important;
        }
    </style>
</head>
<body>

<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'navbar.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

    <main>
        <section class="register-section py-5">
            <div class="register-container">
                <div class="register-card">
                    <div class="register-card-body p-4 p-md-5">

                        <!-- STEP 1: Registration Form -->
                        <div id="registerStep">
                            <h2 class="register-card-title text-center mb-4">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </h2>

                            <form id="registerForm" novalidate>

                                <!-- Full Name -->
                                <div class="mb-3">
                                    <label for="fullName" class="form-label">Full Name</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control border-start-0" id="fullName"
                                               placeholder="Enter your full name" required maxlength="100"
                                               aria-describedby="fullNameError">
                                    </div>
                                    <div class="invalid-feedback" id="fullNameError" aria-live="polite"></div>
                                </div>

                                <!-- Student Number -->
                                <div class="mb-3">
                                    <label for="studentNumber" class="form-label">Student Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0"><i class="fas fa-id-card"></i></span>
                                        <input type="text" class="form-control border-start-0" id="studentNumber"
                                               placeholder="e.g. 2024-1-123456" required maxlength="13"
                                               aria-describedby="studentNumberError">
                                    </div>
                                    <div class="invalid-feedback" id="studentNumberError" aria-live="polite"></div>
                                </div>

                                <!-- Course / Year / Section -->
                                <div class="row mb-3">
                                    <div class="col-md-4 mb-3 mb-md-0">
                                        <label for="course" class="form-label">Course</label>
                                        <div class="input-group">
                                            <span class="input-group-text border-end-0"><i class="fas fa-graduation-cap"></i></span>
                                            <select class="form-control border-start-0" id="course" required
                                                    aria-describedby="courseError">
                                                <option value="" selected disabled>Select Course</option>
                                                <option value="BS Computer Science" data-ini="BSCS">BS Computer Science</option>
                                                <option value="BS Information Systems" data-ini="BSIS">BS Information Systems</option>
                                                <!-- <option value="BS Psychology" data-ini="BSP">BS Psychology</option> 
                                                <option value="BS Social Work" data-ini="BSSW">BS Social Work</option>
                                                <option value="BS Civil Engineering" data-ini="BSCE">BS Civil Engineering</option>
                                                <option value="BS Nursing" data-ini="BSN">BS Nursing</option>
                                                <option value="BS Midwifery" data-ini="BSM">BS Midwifery</option>
                                                <option value="BS Life Sciences" data-ini="BSLS">BS Life Sciences</option>-->
                                            </select>
                                        </div>
                                        <div class="invalid-feedback" id="courseError" aria-live="polite"></div>
                                    </div>
                                    <div class="col-md-4 mb-3 mb-md-0">
                                        <label for="yearLevel" class="form-label" selected disabled>Year Level</label>
                                        <div class="input-group">
                                            <span class="input-group-text border-end-0"><i class="fas fa-calendar-alt"></i></span>
                                            <select class="form-control border-start-0" id="yearLevel" required
                                                    aria-describedby="yearLevelError">
                                                <option value="" selected disabled>Select Year</option>
                                                <option value="1">1st Year</option>
                                                <option value="2">2nd Year</option>
                                                <option value="3">3rd Year</option>
                                                <option value="4">4th Year</option>
                                            </select>
                                        </div>
                                        <div class="invalid-feedback" id="yearLevelError" aria-live="polite"></div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="section" class="form-label">Section</label>
                                        <div class="input-group">
                                            <span class="input-group-text border-end-0"><i class="fas fa-users"></i></span>
                                            <input type="text" class="form-control border-start-0" id="section"
                                                   placeholder="e.g. BSCS-1A" required maxlength="20"
                                                   aria-describedby="sectionError">
                                        </div>
                                        <div class="invalid-feedback" id="sectionError" aria-live="polite"></div>
                                    </div>
                                </div>

                                <!-- Email -->
                                <div class="mb-3">
                                    <label for="registerEmail" class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control border-start-0" id="registerEmail"
                                               placeholder="Enter your kld email" required maxlength="254"
                                               aria-describedby="registerEmailError">
                                    </div>
                                    <div class="invalid-feedback" id="registerEmailError" aria-live="polite"></div>
                                </div>

                                <!-- Password -->
                                <div class="mb-3">
                                    <label for="registerPassword" class="form-label">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control border-start-0 border-end-0"
                                               id="registerPassword" placeholder="Create a strong password" required
                                               aria-describedby="registerPasswordError">
                                        <button type="button" class="toggle-password"
                                                data-target="registerPassword" aria-label="Toggle password visibility">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength m-2" id="passwordStrength">
                                        <div class="password-strength-bar" id="strengthBar"></div>
                                    </div>
                                    <div class="d-flex justify-content-end px-2 mb-1">
                                        <small id="strengthLabel" class="text-muted" aria-live="polite"></small>
                                    </div>
                                    <div class="password-requirements" id="passwordRequirements">
                                        <small data-req="length"><i class="fas fa-circle"></i> At least 8 characters</small>
                                        <small data-req="uppercase"><i class="fas fa-circle"></i> One uppercase letter</small>
                                        <small data-req="lowercase"><i class="fas fa-circle"></i> One lowercase letter</small>
                                        <small data-req="number"><i class="fas fa-circle"></i> One number</small>
                                        <small data-req="specialChar"><i class="fas fa-circle"></i> One special character (!@#$%^&*)</small>
                                    </div>
                                    <div class="invalid-feedback" id="registerPasswordError" aria-live="polite"></div>
                                </div>

                                <!-- Confirm Password -->
                                <div class="mb-3">
                                    <label for="confirmPassword" class="form-label">Confirm Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text border-end-0"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control border-start-0 border-end-0"
                                               id="confirmPassword" placeholder="Confirm your password" required
                                               aria-describedby="confirmPasswordError">
                                        <button type="button" class="toggle-password"
                                                data-target="confirmPassword" aria-label="Toggle confirm password visibility">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="invalid-feedback" id="confirmPasswordError" aria-live="polite"></div>
                                </div>

                                <!-- Student ID Image Upload -->
                                <div class="mb-3">
                                    <label class="form-label">
                                        Student ID Photo
                                        <span class="text-danger ms-1">*</span>
                                    </label>
                                    <p class="text-white mb-2" style="font-size:.82rem;">
                                        <i class="fas fa-circle-info me-1 text-warning"></i>
                                        Please upload a clear photo of your <strong>school ID</strong> or <strong>COR</strong>. This will be reviewed by an administrator before your account is approved.
                                    </p>
                                    <div class="id-upload-zone" id="idUploadZone">
                                        <input type="file" id="idImageInput" accept="image/jpeg,image/png,image/webp"
                                               aria-describedby="idImageError">
                                        <div class="upload-icon"><i class="fas fa-id-card"></i></div>
                                        <div class="upload-label">
                                            <strong>Click to upload</strong> or drag &amp; drop your ID here<br>
                                            <span style="font-size:.78rem;">JPG, PNG or WEBP &mdash; max 5 MB</span>
                                        </div>
                                    </div>
                                    <div id="idPreviewWrap">
                                        <img id="idPreviewImg" src="" alt="ID Preview">
                                        <button type="button" class="remove-img" id="removeIdImg">
                                            <i class="fas fa-times me-1"></i>Remove image
                                        </button>
                                    </div>
                                    <div class="invalid-feedback d-block" id="idImageError" aria-live="polite"></div>
                                </div>

                                <!-- Terms -->
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="agreeTerms">
                                        <label class="form-check-label" for="agreeTerms">
                                            I agree to the <button type="button" class="btn btn-link p-0 text-decoration-underline" data-bs-toggle="modal" data-bs-target="#termsModal">Terms & Conditions</button>
                                        </label>
                                    </div>
                                    <div class="invalid-feedback" id="agreeTermsError" aria-live="polite"></div>
                                </div>

                                <!-- Privacy -->
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="agreePrivacy">
                                        <label class="form-check-label" for="agreePrivacy">
                                            I agree to the <button type="button" class="btn btn-link p-0 text-decoration-underline" data-bs-toggle="modal" data-bs-target="#privacyModal">Data Privacy Policy</button>
                                        </label>
                                    </div>
                                    <div class="invalid-feedback" id="agreePrivacyError" aria-live="polite"></div>
                                </div>

                                <!-- ── hCaptcha widget ── -->
                                <div class="mb-3">
                                    <div class="h-captcha" data-sitekey="<?php echo defined('CAPTCHA_SITE_KEY') ? htmlspecialchars(CAPTCHA_SITE_KEY, ENT_QUOTES, 'UTF-8') : '10000000-ffff-ffff-ffff-000000000001'; ?>"></div>
                                    <div class="invalid-feedback d-block text-center" id="captchaError" aria-live="polite"></div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2 mb-3" id="registerBtn">
                                    <i class="fas fa-user-plus me-2"></i>Register
                                </button>
                            </form>

                            <div class="text-center">
                                <small class="no-account-text">
                                    Already have an account? <a href="log_in.php" class="text-decoration-none">Log in here</a>
                                </small>
                            </div>
                        </div><!-- /registerStep -->

                        <!-- STEP 2: OTP Verification -->
                        <div id="otpStep">
                            <div class="text-center mb-4">
                                <div class="otp-icon"><i class="fas fa-envelope-open-text"></i></div>
                                <h2 class="register-card-title mb-2">Check your email</h2>
                                <p class="text-secondary mb-0">We sent a 6-digit confirmation code to</p>
                                <p class="fw-semibold" id="otpEmailDisplay"></p>
                                <p class="text-secondary" style="font-size:.85rem;">Enter the code below to verify your email address.</p>
                            </div>

                            <div class="otp-inputs" id="otpInputs">
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="Digit 1">
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="Digit 2">
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="Digit 3">
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="Digit 4">
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="Digit 5">
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="Digit 6">
                            </div>

                            <div class="invalid-feedback d-block text-center mb-3" id="otpError" aria-live="polite"></div>

                            <button class="btn btn-primary w-100 py-2 mb-3" id="verifyBtn">
                                <i class="fas fa-check-circle me-2"></i>Verify Email
                            </button>

                            <div class="text-center">
                                <p id="otpTimer" class="text-muted mb-1">Code expires in <span id="timerCount">15:00</span></p>
                                <button class="btn btn-link p-0" id="resendBtn" disabled>
                                    <i class="fas fa-redo me-1"></i>Resend code
                                    <span id="resendCooldownLabel"></span>
                                </button>
                            </div>

                            <div class="text-center mt-3">
                                <button class="btn btn-link p-0 text-secondary" id="backToRegisterBtn" style="font-size:.85rem;">
                                    <i class="fas fa-arrow-left me-1"></i>Back to registration
                                </button>
                            </div>
                        </div><!-- /otpStep -->

                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Success Modal -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center py-5">
                    <div class="success-icon mb-3"><i class="fas fa-check-circle"></i></div>
                    <h5 class="modal-title mb-2">Registration Submitted!</h5>
                    <p class="text-secondary mb-1">Email verified successfully.</p>
                    <p class="text-secondary mb-4" style="font-size:0.85rem;">Your account is currently <strong>pending admin approval</strong>. Once approved, you'll be able to log in with your credentials.</p>
                    <p class="text-muted" style="font-size:0.8rem;">Redirecting in <span id="redirectCountdown">3</span>s…</p>
                    <a href="log_in.php" class="btn btn-primary w-100">Go to Login</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Error Modal -->
    <div class="modal fade" id="errorModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center py-5">
                    <div class="error-icon mb-3"><i class="fas fa-exclamation-circle"></i></div>
                    <h5 class="modal-title mb-2">Registration Failed</h5>
                    <p class="text-secondary mb-4" id="errorModalMsg">Something went wrong. Please try again.</p>
                    <button class="btn btn-primary w-100" data-bs-dismiss="modal">Try Again</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Terms and Conditions Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="termsModalLabel">
                        <i class="fas fa-file-contract me-2"></i>Terms and Conditions
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="policy-content">
                        <div class="policy-section">
                            <h3><i class="fas fa-scroll"></i> Terms and Conditions</h3>
                            <h4>Synctax – Technology Society</h4>
                            <p><strong>Effective Date:</strong> <?php echo date('F j, Y'); ?></p>
                            <p>By accessing, registering, or participating in Synctax activities, events, or digital platforms, you agree to be bound by the following Terms and Conditions.</p>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-users"></i> 1. Membership Eligibility</h3>
                            <p>Membership is open to currently enrolled students of [Insert College/University Name] who express interest in technology, innovation, and collaborative development.</p>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-handshake"></i> 2. Code of Conduct</h3>
                            <p>Members agree to uphold professionalism, respect, and integrity. The following are strictly prohibited:</p>
                            <ul>
                                <li>Harassment, discrimination, or abusive behavior</li>
                                <li>Plagiarism or intellectual property violations</li>
                                <li>Unauthorized use of organizational resources</li>
                                <li>Disruptive conduct during events</li>
                            </ul>
                            <p>Violations may result in suspension or termination of membership.</p>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-lightbulb"></i> 3. Intellectual Property</h3>
                            <p>Projects, materials, and content created during official Synctax activities remain the intellectual property of their respective creators unless otherwise agreed in writing. Synctax may showcase projects for educational and promotional purposes with proper attribution.</p>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-calendar-alt"></i> 4. Event Participation</h3>
                            <p>Participation in workshops, hackathons, and competitions is voluntary. Synctax reserves the right to modify schedules, venues, or formats due to unforeseen circumstances.</p>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-shield-alt"></i> 5. Limitation of Liability</h3>
                            <p>Synctax shall not be held liable for:</p>
                            <ul>
                                <li>Personal injury during voluntary activities</li>
                                <li>Loss of personal belongings during events</li>
                                <li>Technical disruptions beyond reasonable control</li>
                            </ul>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-sync-alt"></i> 6. Amendments</h3>
                            <p>Synctax reserves the right to update these Terms and Conditions at any time. Continued participation constitutes acceptance of any revisions.</p>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-gavel"></i> 7. Governing Law</h3>
                            <p>These Terms and Conditions shall be governed by and interpreted in accordance with the laws of the Republic of the Philippines.</p>
                        </div>
                        <div class="terms-contact-info">
                            <h4><i class="fas fa-envelope me-2"></i>Contact Us</h4>
                            <p>If you have any questions, concerns, or requests regarding these Terms and Conditions, please contact us:</p>
                            <p>
                                <strong>Synctax Society</strong><br>
                                Email: <a href="mailto:support@synctaxsociety.com">support@synctaxsociety.com</a><br>
                                Website: <a href="index.php">www.synctaxsociety.com</a><br>
                                Office Hours: Monday - Friday, 9:00 AM - 5:00 PM
                            </p>
                            <p style="margin-bottom: 0;">We typically respond to inquiries within 30 days. Please include relevant details and documentation to help us process your request efficiently.</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                        <i class="fas fa-check me-2"></i>I Agree
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Privacy Policy Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1" aria-labelledby="privacyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="privacyModalLabel">
                        <i class="fas fa-shield-alt me-2"></i>Data Privacy Policy
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="policy-content">
                        <div class="policy-section">
                            <h3><i class="fas fa-info-circle"></i> Introduction</h3>
                            <p>Welcome to Synctax Society. We are committed to protecting your privacy and ensuring you have a positive experience on our website and services. This Data Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website and use our services.</p>
                            <p>Please read this privacy policy carefully. If you do not agree with our policies and practices, please do not use our Services.</p>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-database"></i> What Information We Collect</h3>
                            <h4>1. Information You Provide Directly</h4>
                            <ul>
                                <li><strong>Account Registration:</strong> Full name, email address, password, phone number, and profile information</li>
                                <li><strong>Communication:</strong> Any messages, comments, feedback, or inquiries you send to us</li>
                                <li><strong>Event Participation:</strong> Information provided when registering for events, workshops, or competitions</li>
                                <li><strong>Survey Responses:</strong> Your responses to surveys, questionnaires, or feedback forms</li>
                            </ul>
                            <h4>2. Information Collected Automatically</h4>
                            <ul>
                                <li><strong>Log Data:</strong> IP address, browser type, operating system, referring URL, pages visited, and timestamps</li>
                                <li><strong>Device Information:</strong> Device type, device identifiers, and mobile network information</li>
                                <li><strong>Cookies & Similar Technologies:</strong> We use cookies and similar tracking technologies to enhance your experience</li>
                            </ul>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-cogs"></i> How We Use Your Information</h3>
                            <ul>
                                <li>To create and manage your account</li>
                                <li>To provide, maintain, and improve our Services</li>
                                <li>To send you technical notices, updates, and support messages</li>
                                <li>To respond to your inquiries and customer support requests</li>
                                <li>To communicate about events, announcements, and news</li>
                                <li>To comply with legal obligations and regulations</li>
                            </ul>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-lock"></i> Data Security</h3>
                            <p>We take the security of your personal data very seriously and implement appropriate technical and organizational measures to protect your information.</p>
                            <div class="policy-highlight">
                                <p><strong>Security Measures Include:</strong></p>
                                <ul style="margin: 10px 0 0 0; padding-left: 20px;">
                                    <li>SSL/TLS encryption for data in transit</li>
                                    <li>Secure password hashing for stored credentials</li>
                                    <li>Regular security audits and vulnerability assessments</li>
                                    <li>Access controls and authentication mechanisms</li>
                                </ul>
                            </div>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-user-check"></i> Your Rights and Choices</h3>
                            <ul>
                                <li><strong>Right to Access:</strong> Request access to the personal information we hold about you</li>
                                <li><strong>Right to Rectification:</strong> Request correction of inaccurate or incomplete information</li>
                                <li><strong>Right to Erasure:</strong> Request deletion of your personal information (subject to legal obligations)</li>
                                <li><strong>Right to Data Portability:</strong> Receive your data in a structured, commonly used format</li>
                            </ul>
                        </div>
                        <div class="policy-section">
                            <h3><i class="fas fa-envelope"></i> Contact Us</h3>
                            <p>
                                <strong>Synctax Society</strong><br>
                                Email: <a href="mailto:privacy@synctaxsociety.com">privacy@synctaxsociety.com</a><br>
                                Website: <a href="index.php">www.synctaxsociety.com</a><br>
                                Office Hours: Monday - Friday, 9:00 AM - 5:00 PM
                            </p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                        <i class="fas fa-check me-2"></i>I Agree
                    </button>
                </div>
            </div>
        </div>
    </div>

<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'footer.php'; ?>
<!-- ── Floating Undo Button ── -->
<div id="undoRegBtn" style="
    position:fixed; bottom:24px; right:24px; z-index:9999;
    background:#1e1e2e; border:1px solid rgba(255,255,255,0.12);
    border-radius:99px; padding:10px 18px; cursor:pointer;
    box-shadow:0 4px 20px rgba(0,0,0,0.4);
    display:flex; align-items:center; gap:8px;
    font-family:Inter,sans-serif; font-size:0.82rem; font-weight:600;
    color:#cbd5e1; transition:background .2s, transform .2s;
" onmouseenter="this.style.background='#2d2d44'" onmouseleave="this.style.background='#1e1e2e'">
    <i class="fas fa-undo" style="color:#f59e0b;font-size:0.85rem;"></i>
    Cancel Registration
</div>

<!-- ── Undo Registration Modal ── -->
<div id="undoModal" style="
    display:none; position:fixed; inset:0; z-index:10000;
    background:rgba(0,0,0,0.65); align-items:center; justify-content:center;
">
    <div style="
        background:#1e1e2e; border:1px solid rgba(255,255,255,0.12);
        border-radius:16px; padding:32px 28px; max-width:420px; width:90%;
        font-family:Inter,sans-serif; box-shadow:0 16px 48px rgba(0,0,0,0.6);
        position:relative;
    ">
        <button onclick="closeUndoModal()" style="
            position:absolute; top:14px; right:16px; background:transparent;
            border:none; color:#94a3b8; font-size:1.1rem; cursor:pointer;
        "><i class="fas fa-times"></i></button>

        <!-- Step 1: Reason + Email -->
        <div id="undoStep1">
            <div style="text-align:center;margin-bottom:20px;">
                <i class="fas fa-user-minus" style="font-size:2.5rem;color:#f59e0b;margin-bottom:10px;display:block;"></i>
                <h5 style="color:#f1f5f9;font-weight:700;margin:0 0 6px;">Cancel Registration</h5>
                <p style="color:#94a3b8;font-size:0.85rem;margin:0;">Tell us why you want to cancel and confirm your registered email.</p>
            </div>

            <label style="display:block;font-size:0.8rem;font-weight:600;color:#94a3b8;margin-bottom:6px;">Reason for cancelling</label>
            <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;" id="undoReasonGroup">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:10px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.1);color:#cbd5e1;font-size:0.85rem;">
                    <input type="radio" name="undoReason" value="Don't want to join anymore" style="accent-color:#f59e0b;">
                    Don't want to join anymore
                </label>
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:10px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.1);color:#cbd5e1;font-size:0.85rem;">
                    <input type="radio" name="undoReason" value="Wrong credentials" style="accent-color:#f59e0b;">
                    Wrong credentials
                </label>
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:10px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.1);color:#cbd5e1;font-size:0.85rem;">
                    <input type="radio" name="undoReason" value="Other" style="accent-color:#f59e0b;">
                    Other
                </label>
            </div>
            <div id="undoReasonErr" style="color:#f87171;font-size:0.78rem;margin-bottom:10px;display:none;">Please select a reason.</div>

            <label style="display:block;font-size:0.8rem;font-weight:600;color:#94a3b8;margin-bottom:6px;">Registered Email</label>
            <input type="email" id="undoEmail" placeholder="Enter your registered email"
                style="width:100%;padding:10px 14px;background:rgba(255,255,255,0.05);
                border:1px solid rgba(255,255,255,0.15);border-radius:8px;color:#f1f5f9;
                font-size:0.88rem;outline:none;margin-bottom:6px;">
            <div id="undoEmailErr" style="color:#f87171;font-size:0.78rem;margin-bottom:14px;display:none;"></div>

            <button onclick="sendUndoCode()" id="undoSendBtn" style="
                width:100%;padding:11px;background:#f59e0b;border:none;border-radius:8px;
                color:#1e1e2e;font-weight:700;font-size:0.9rem;cursor:pointer;transition:opacity .2s;
            ">
                <i class="fas fa-envelope me-2"></i>Send Cancellation Code
            </button>
        </div>

        <!-- Step 2: OTP input -->
        <div id="undoStep2" style="display:none;">
            <div style="text-align:center;margin-bottom:20px;">
                <i class="fas fa-envelope-open-text" style="font-size:2.5rem;color:#6366f1;margin-bottom:10px;display:block;"></i>
                <h5 style="color:#f1f5f9;font-weight:700;margin:0 0 6px;">Enter Cancellation Code</h5>
                <p style="color:#94a3b8;font-size:0.85rem;margin:0;">
                    A 6-digit code was sent to <strong id="undoEmailDisplay" style="color:#f1f5f9;"></strong>.
                    Enter it below to confirm cancellation.
                </p>
            </div>

            <div style="display:flex;gap:8px;justify-content:center;margin-bottom:16px;" id="undoOtpInputs">
                <input type="text" inputmode="numeric" maxlength="1" class="undo-otp-digit"
                    style="width:44px;height:52px;text-align:center;font-size:1.4rem;font-weight:700;
                    background:rgba(255,255,255,0.05);border:2px solid rgba(255,255,255,0.15);
                    border-radius:8px;color:#f1f5f9;outline:none;" aria-label="Digit 1">
                <input type="text" inputmode="numeric" maxlength="1" class="undo-otp-digit"
                    style="width:44px;height:52px;text-align:center;font-size:1.4rem;font-weight:700;
                    background:rgba(255,255,255,0.05);border:2px solid rgba(255,255,255,0.15);
                    border-radius:8px;color:#f1f5f9;outline:none;" aria-label="Digit 2">
                <input type="text" inputmode="numeric" maxlength="1" class="undo-otp-digit"
                    style="width:44px;height:52px;text-align:center;font-size:1.4rem;font-weight:700;
                    background:rgba(255,255,255,0.05);border:2px solid rgba(255,255,255,0.15);
                    border-radius:8px;color:#f1f5f9;outline:none;" aria-label="Digit 3">
                <input type="text" inputmode="numeric" maxlength="1" class="undo-otp-digit"
                    style="width:44px;height:52px;text-align:center;font-size:1.4rem;font-weight:700;
                    background:rgba(255,255,255,0.05);border:2px solid rgba(255,255,255,0.15);
                    border-radius:8px;color:#f1f5f9;outline:none;" aria-label="Digit 4">
                <input type="text" inputmode="numeric" maxlength="1" class="undo-otp-digit"
                    style="width:44px;height:52px;text-align:center;font-size:1.4rem;font-weight:700;
                    background:rgba(255,255,255,0.05);border:2px solid rgba(255,255,255,0.15);
                    border-radius:8px;color:#f1f5f9;outline:none;" aria-label="Digit 5">
                <input type="text" inputmode="numeric" maxlength="1" class="undo-otp-digit"
                    style="width:44px;height:52px;text-align:center;font-size:1.4rem;font-weight:700;
                    background:rgba(255,255,255,0.05);border:2px solid rgba(255,255,255,0.15);
                    border-radius:8px;color:#f1f5f9;outline:none;" aria-label="Digit 6">
            </div>
            <div id="undoOtpErr" style="color:#f87171;font-size:0.8rem;text-align:center;margin-bottom:10px;min-height:18px;"></div>

            <div style="text-align:center;font-size:0.8rem;color:#94a3b8;margin-bottom:14px;">
                Expires in <span id="undoTimerDisplay" style="font-weight:700;color:#f1f5f9;">15:00</span>
            </div>

            <button onclick="verifyUndoCode()" id="undoVerifyBtn" style="
                width:100%;padding:11px;background:#ef4444;border:none;border-radius:8px;
                color:#fff;font-weight:700;font-size:0.9rem;cursor:pointer;margin-bottom:10px;
            ">
                <i class="fas fa-trash me-2"></i>Cancel My Registration
            </button>
            <div style="text-align:center;">
                <button id="undoResendBtn" onclick="sendUndoCode(true)" style="
                    background:transparent;border:none;color:#6366f1;font-size:0.8rem;
                    cursor:pointer;" disabled>
                    <i class="fas fa-redo me-1"></i>Resend code
                    <span id="undoResendLabel"></span>
                </button>
            </div>
            <div style="text-align:center;margin-top:8px;">
                <button onclick="showUndoStep(1)" style="background:transparent;border:none;color:#94a3b8;font-size:0.78rem;cursor:pointer;">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </button>
            </div>
        </div>

        <!-- Step 3: Success -->
        <div id="undoStep3" style="display:none;text-align:center;padding:16px 0;">
            <i class="fas fa-check-circle" style="font-size:3rem;color:#00cc88;margin-bottom:12px;display:block;"></i>
            <h5 style="color:#f1f5f9;font-weight:700;margin-bottom:8px;">Registration Cancelled</h5>
            <p style="color:#94a3b8;font-size:0.85rem;">
                Your pending registration has been removed. You are welcome to register again anytime.
            </p>
            <a href="register.php" style="
                display:inline-block;margin-top:16px;padding:10px 24px;
                background:#6366f1;border-radius:8px;color:#fff;
                font-weight:600;font-size:0.88rem;text-decoration:none;
            ">Back to Register</a>
        </div>
    </div>
</div>

<script>
(function() {
'use strict';

// ── Modal Agreement Functionality ──────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    const termsAgreeBtn = document.querySelector('#termsModal .btn-primary');
    if (termsAgreeBtn) {
        termsAgreeBtn.addEventListener('click', function() {
            document.getElementById('agreeTerms').checked = true;
            document.getElementById('agreeTerms').dispatchEvent(new Event('change'));
        });
    }

    const privacyAgreeBtn = document.querySelector('#privacyModal .btn-primary');
    if (privacyAgreeBtn) {
        privacyAgreeBtn.addEventListener('click', function() {
            document.getElementById('agreePrivacy').checked = true;
            document.getElementById('agreePrivacy').dispatchEvent(new Event('change'));
        });
    }
});

const UNDO_API           = `${window.location.origin}/web_rebuild/api/register_api.php`;
const CODE_EXPIRY_SECS   = 15 * 60;
const RESEND_COOLDOWN    = 60;

let undoCsrfToken  = '';
let undoTimerInt   = null;
let undoResendInt  = null;
let isUndoSending  = false;
let isUndoVerify   = false;

async function getUndoCsrf() {
    if (undoCsrfToken) return;
    try {
        const r = await fetch(UNDO_API, {
            method:'POST', credentials:'include',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ action:'get_csrf_token' }),
        });
        const j = await r.json();
        if (j.success && j.csrf_token) undoCsrfToken = j.csrf_token;
    } catch(e) { console.warn('undo csrf failed', e); }
}

async function undoApiFetch(body) {
    await getUndoCsrf();
    return fetch(UNDO_API, {
        method:'POST', credentials:'include',
        headers:{'Content-Type':'application/json','X-CSRF-Token':undoCsrfToken},
        body: JSON.stringify(body),
    }).then(r => r.json());
}

document.getElementById('undoRegBtn').addEventListener('click', () => {
    document.getElementById('undoModal').style.display = 'flex';
    showUndoStep(1);
    getUndoCsrf();
});

window.closeUndoModal = function() {
    document.getElementById('undoModal').style.display = 'none';
    clearUndoTimers();
};

document.getElementById('undoModal').addEventListener('click', function(e) {
    if (e.target === this) closeUndoModal();
});

window.showUndoStep = function(n) {
    [1,2,3].forEach(i => {
        document.getElementById('undoStep'+i).style.display = (i===n) ? 'block' : 'none';
    });
    if (n === 1) clearUndoTimers();
};

function clearUndoTimers() {
    clearInterval(undoTimerInt);
    clearInterval(undoResendInt);
    undoTimerInt  = null;
    undoResendInt = null;
}

function startUndoTimer(secs) {
    clearInterval(undoTimerInt);
    let remaining = secs;
    const el = document.getElementById('undoTimerDisplay');
    function tick() {
        const m = String(Math.floor(remaining/60)).padStart(2,'0');
        const s = String(remaining%60).padStart(2,'0');
        if (el) el.textContent = `${m}:${s}`;
        if (remaining-- <= 0) { clearInterval(undoTimerInt); if (el) el.textContent = 'Expired'; }
    }
    tick();
    undoTimerInt = setInterval(tick, 1000);
}

function startUndoResendCooldown(secs) {
    clearInterval(undoResendInt);
    const btn   = document.getElementById('undoResendBtn');
    const label = document.getElementById('undoResendLabel');
    btn.disabled = true;
    let remaining = secs;
    function tick() {
        if (label) label.textContent = ` (${remaining}s)`;
        if (remaining-- <= 0) {
            clearInterval(undoResendInt);
            undoResendInt = null;
            if (label) label.textContent = '';
            btn.disabled = false;
        }
    }
    tick();
    undoResendInt = setInterval(tick, 1000);
}

function initUndoOtpInputs() {
    const digits = document.querySelectorAll('.undo-otp-digit');
    digits.forEach((input, idx) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/,'');
            document.getElementById('undoOtpErr').textContent = '';
            if (input.value && idx < digits.length-1) digits[idx+1].focus();
        });
        input.addEventListener('keydown', e => {
            if (e.key === 'Backspace' && !input.value && idx > 0) digits[idx-1].focus();
            if (e.key === 'Enter') verifyUndoCode();
        });
        input.addEventListener('paste', e => {
            e.preventDefault();
            const pasted = (e.clipboardData||window.clipboardData).getData('text').replace(/\D/g,'').slice(0,6);
            pasted.split('').forEach((c,i) => { if(digits[i]) digits[i].value = c; });
            const next = [...digits].findIndex(d => !d.value);
            (digits[next] || digits[digits.length-1]).focus();
        });
    });
}
initUndoOtpInputs();

window.sendUndoCode = async function(isResend = false) {
    if (isUndoSending) return;

    const reasonEl  = document.querySelector('input[name="undoReason"]:checked');
    const emailEl   = document.getElementById('undoEmail');
    const emailErr  = document.getElementById('undoEmailErr');
    const reasonErr = document.getElementById('undoReasonErr');
    const btn       = document.getElementById('undoSendBtn');

    if (!isResend) {
        let valid = true;
        if (!reasonEl) {
            reasonErr.style.display = 'block';
            valid = false;
        } else { reasonErr.style.display = 'none'; }

        const email = emailEl.value.trim();
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            emailErr.textContent = 'A valid email is required.';
            emailErr.style.display = 'block';
            valid = false;
        } else { emailErr.style.display = 'none'; }
        if (!valid) return;
    }

    isUndoSending = true;
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending…'; }
    const resendBtn = document.getElementById('undoResendBtn');
    if (resendBtn) resendBtn.disabled = true;

    const email  = document.getElementById('undoEmail').value.trim();
    const reason = reasonEl ? reasonEl.value : 'Other';

    try {
        const json = await undoApiFetch({ action:'undo_registration_send', email, reason });

        if (json.success) {
            document.getElementById('undoEmailDisplay').textContent = email;
            showUndoStep(2);
            startUndoTimer(json.expires_in || CODE_EXPIRY_SECS);
            startUndoResendCooldown(RESEND_COOLDOWN);
            document.querySelector('.undo-otp-digit').focus();
        } else if (json.code === 'already_approved') {
            emailErr.textContent   = json.message;
            emailErr.style.display = 'block';
        } else if (json.code === 'not_found') {
            emailErr.textContent   = json.message;
            emailErr.style.display = 'block';
        } else if (json.code === 'blocked') {
            emailErr.textContent   = json.message;
            emailErr.style.display = 'block';
        } else if (json.code === 'rate_limited') {
            emailErr.textContent   = 'Too many attempts. Please wait before trying again.';
            emailErr.style.display = 'block';
        } else {
            emailErr.textContent   = json.message || 'Something went wrong. Please try again.';
            emailErr.style.display = 'block';
        }

    } catch(e) {
        emailErr.textContent   = 'Network error. Please try again.';
        emailErr.style.display = 'block';

    } finally {
        isUndoSending = false;
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-envelope me-2"></i>Send Cancellation Code'; }
    }
};

window.verifyUndoCode = async function() {
    if (isUndoVerify) return;
    const digits  = document.querySelectorAll('.undo-otp-digit');
    const code    = [...digits].map(d => d.value).join('');
    const errEl   = document.getElementById('undoOtpErr');
    const btn     = document.getElementById('undoVerifyBtn');

    if (code.length < 6) {
        errEl.textContent = 'Please enter all 6 digits.';
        digits.forEach(d => d.style.borderColor = '#ef4444');
        return;
    }

    isUndoVerify = true;
    btn.disabled  = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Verifying…';
    errEl.textContent = '';

    const email = document.getElementById('undoEmail').value.trim();

    try {
        const json = await undoApiFetch({ action:'undo_registration_verify', email, code });
        if (json.success) {
            clearUndoTimers();
            showUndoStep(3);
        } else {
            digits.forEach(d => { d.style.borderColor='#ef4444'; });
            errEl.textContent = json.message || 'Incorrect code. Please try again.';
            if (json.code === 'blocked') {
                btn.disabled = true;
                document.getElementById('undoResendBtn').disabled = true;
            }
        }
    } catch(e) {
        errEl.textContent = 'Network error. Please try again.';
    } finally {
        isUndoVerify = false;
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-trash me-2"></i>Cancel My Registration';
    }
};

})();
</script>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="nav_footer.js"></script>

    <script>
'use strict';

const CODE_EXPIRY_MINUTES = 15;
const API = `${window.location.origin}/web_rebuild/api/register_api.php`;
const SPECIAL_CHAR_REGEX  = /[!@#$%^&*]/;
const EMAIL_REGEX         = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const STUDENT_NUM_REGEX   = /^\d{4}-\d-\d{6}$/;

// ── CSRF token ────────────────────────────────────────────────
let csrfToken = '';
let csrfReady = false;

async function initCsrfToken() {
    try {
        const res  = await fetch(API, {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'get_csrf_token' }),
        });
        const json = await res.json();
        if (json.success && json.csrf_token) {
            csrfToken = json.csrf_token;
            csrfReady = true;
        }
    } catch (e) {
        console.warn('Could not fetch CSRF token:', e);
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

// ── Device fingerprint ────────────────────────────────────────
async function initDeviceFingerprint() {
    try {
        let deviceId = localStorage.getItem('_did');
        if (!deviceId) {
            deviceId = Array.from(crypto.getRandomValues(new Uint8Array(16)))
                .map(b => b.toString(16).padStart(2, '0')).join('');
            localStorage.setItem('_did', deviceId);
        }
        const signals = [
            deviceId,
            `${screen.width}x${screen.height}`,
            Intl.DateTimeFormat().resolvedOptions().timeZone,
            navigator.language,
        ].join('|');
        const msgBuffer  = new TextEncoder().encode(signals);
        const hashBuffer = await crypto.subtle.digest('SHA-256', msgBuffer);
        const fp         = Array.from(new Uint8Array(hashBuffer))
            .map(b => b.toString(16).padStart(2, '0')).join('').slice(0, 32);
        const expires = new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toUTCString();
        document.cookie = `DEVICE_FP=${fp}; expires=${expires}; path=/; SameSite=Strict`;
    } catch (e) {
        console.warn('Device fingerprint init failed:', e);
    }
}

// ── Boot ──────────────────────────────────────────────────────
(async function boot() {
    await Promise.all([initCsrfToken(), initDeviceFingerprint()]);
    restoreOtpState();
})();

// ── Element refs ──────────────────────────────────────────────
const fullNameInput        = document.getElementById('fullName');
const studentNumberInput   = document.getElementById('studentNumber');
const courseInput          = document.getElementById('course');
const yearLevelInput       = document.getElementById('yearLevel');
const sectionInput         = document.getElementById('section');
const emailInput           = document.getElementById('registerEmail');
const passwordInput        = document.getElementById('registerPassword');
const confirmPasswordInput = document.getElementById('confirmPassword');
const agreeTermsInput      = document.getElementById('agreeTerms');
const agreePrivacyInput    = document.getElementById('agreePrivacy');
const registerBtn          = document.getElementById('registerBtn');
const strengthBar          = document.getElementById('strengthBar');
const strengthLabel        = document.getElementById('strengthLabel');
const captchaError         = document.getElementById('captchaError');
const registerStep         = document.getElementById('registerStep');
const otpStep              = document.getElementById('otpStep');
const otpEmailDisplay      = document.getElementById('otpEmailDisplay');
const otpDigits            = document.querySelectorAll('.otp-digit');
const otpError             = document.getElementById('otpError');
const verifyBtn            = document.getElementById('verifyBtn');
const resendBtn            = document.getElementById('resendBtn');
const backToRegisterBtn    = document.getElementById('backToRegisterBtn');
const timerCount           = document.getElementById('timerCount');
const otpTimerEl           = document.getElementById('otpTimer');

// ── ID Image upload refs ──────────────────────────────────────
const idUploadZone  = document.getElementById('idUploadZone');
const idImageInput  = document.getElementById('idImageInput');
const idPreviewWrap = document.getElementById('idPreviewWrap');
const idPreviewImg  = document.getElementById('idPreviewImg');
const removeIdImg   = document.getElementById('removeIdImg');
const idImageError  = document.getElementById('idImageError');
const MAX_ID_SIZE   = 5 * 1024 * 1024; // 5 MB

function previewIdImage(file) {
    idImageError.textContent = '';
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        idImageError.textContent = 'Only JPG, PNG, or WEBP images are allowed.';
        idImageInput.value = '';
        return;
    }
    if (file.size > MAX_ID_SIZE) {
        idImageError.textContent = 'Image must be 5 MB or smaller.';
        idImageInput.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = e => {
        idPreviewImg.src = e.target.result;
        idPreviewWrap.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

idImageInput.addEventListener('change', () => {
    if (idImageInput.files[0]) previewIdImage(idImageInput.files[0]);
});

idUploadZone.addEventListener('dragover', e => {
    e.preventDefault();
    idUploadZone.classList.add('drag-over');
});
idUploadZone.addEventListener('dragleave', () => idUploadZone.classList.remove('drag-over'));
idUploadZone.addEventListener('drop', e => {
    e.preventDefault();
    idUploadZone.classList.remove('drag-over');
    const file = e.dataTransfer.files[0];
    if (file) {
        const dt = new DataTransfer();
        dt.items.add(file);
        idImageInput.files = dt.files;
        previewIdImage(file);
    }
});

removeIdImg.addEventListener('click', () => {
    idImageInput.value = '';
    idPreviewImg.src = '';
    idPreviewWrap.style.display = 'none';
    idImageError.textContent = '';
});

let isSubmitting      = false;
let isVerifying       = false;
let pendingEmail      = '';
let timerInterval     = null;
let resendCooldownInt = null;

// ── Restore OTP step on page reload ──────────────────────────
function restoreOtpState() {
    const saved   = sessionStorage.getItem('pendingOtpEmail');
    const savedAt = parseInt(sessionStorage.getItem('pendingOtpSentAt') || '0', 10);
    const expiry  = parseInt(sessionStorage.getItem('pendingOtpExpiry') || (CODE_EXPIRY_MINUTES * 60).toString(), 10);
    if (!saved || !savedAt) return;
    const remaining = expiry - Math.floor((Date.now() - savedAt) / 1000);
    if (remaining <= 0) {
        sessionStorage.removeItem('pendingOtpEmail');
        sessionStorage.removeItem('pendingOtpSentAt');
        sessionStorage.removeItem('pendingOtpExpiry');
        return;
    }
    pendingEmail = saved;
    otpEmailDisplay.textContent = saved;
    registerStep.style.display  = 'none';
    otpStep.style.display       = 'block';
    otpDigits[0].focus();
    startOtpTimer(remaining);
}

// ── Toggle password ───────────────────────────────────────────
document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', function () {
        const input = document.getElementById(this.dataset.target);
        const icon  = this.querySelector('i');
        input.type  = input.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    });
});

// ── Password strength ─────────────────────────────────────────
function checkPasswordRequirements(password) {
    return {
        length:      password.length >= 8,
        uppercase:   /[A-Z]/.test(password),
        lowercase:   /[a-z]/.test(password),
        number:      /[0-9]/.test(password),
        specialChar: SPECIAL_CHAR_REGEX.test(password),
    };
}

function updatePasswordStrength() {
    const password = passwordInput.value;
    const status   = checkPasswordRequirements(password);
    document.querySelectorAll('#passwordRequirements small').forEach(el => {
        el.classList.toggle('valid', !!status[el.dataset.req]);
    });
    const total = Object.values(status).filter(Boolean).length;
    strengthBar.style.width = (total / 5) * 100 + '%';
    const map = [
        null,
        ['#ff6666', 'Weak'], ['#ff6666', 'Weak'],
        ['#ffaa00', 'Fair'],
        ['#66cc66', 'Good'],
        ['#00cc88', 'Strong'],
    ];
    if (!password) {
        strengthBar.style.background = '';
        strengthLabel.textContent    = '';
    } else {
        strengthBar.style.background = map[total][0];
        strengthLabel.textContent    = map[total][1];
        strengthLabel.style.color    = map[total][0];
    }
}
passwordInput.addEventListener('input', updatePasswordStrength);


function clearErrors() {
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
    document.querySelectorAll('[aria-invalid]').forEach(el => el.removeAttribute('aria-invalid'));
}

function showError(inputEl, errorId, msg) {
    const el = document.getElementById(errorId);
    if (el) el.textContent = msg;
    if (inputEl) inputEl.setAttribute('aria-invalid', 'true');
}

function showGenericError(message) {
    const msgEl = document.getElementById('errorModalMsg');
    if (msgEl) msgEl.textContent = message;
    new bootstrap.Modal(document.getElementById('errorModal')).show();
}

// ── OTP timer ─────────────────────────────────────────────────
function startOtpTimer(seconds = 900) {
    clearInterval(timerInterval);
    resendBtn.disabled = true;
    otpTimerEl.classList.remove('expired');
    otpTimerEl.innerHTML = 'Code expires in <span id="timerCount">15:00</span>';
    const timerCountEl = document.getElementById('timerCount');
    let remaining = seconds;
    function tick() {
        const m = String(Math.floor(remaining / 60)).padStart(2, '0');
        const s = String(remaining % 60).padStart(2, '0');
        timerCountEl.textContent = `${m}:${s}`;
        if (remaining <= 0) {
            clearInterval(timerInterval);
            timerCountEl.textContent = '00:00';
            otpTimerEl.classList.add('expired');
            otpTimerEl.innerHTML = 'Code expired. Please resend.';
            if (!resendCooldownInt) resendBtn.disabled = false;
            return;
        }
        remaining--;
    }
    tick();
    timerInterval = setInterval(tick, 1000);
}

function startResendCooldown(seconds) {
    clearInterval(resendCooldownInt);
    resendBtn.disabled = true;
    let remaining = seconds;
    function tick() {
        const label = document.getElementById('resendCooldownLabel');
        if (label) label.textContent = ` (${remaining}s)`;
        if (remaining-- <= 0) {
            clearInterval(resendCooldownInt);
            resendCooldownInt = null;
            const label2 = document.getElementById('resendCooldownLabel');
            if (label2) label2.textContent = '';
            resendBtn.disabled = false;
        }
    }
    tick();
    resendCooldownInt = setInterval(tick, 1000);
}

// ── Show/hide steps ───────────────────────────────────────────
function showOtpStep(email, expiresIn = CODE_EXPIRY_MINUTES * 60) {
    pendingEmail = email;
    otpEmailDisplay.textContent = email;
    registerStep.style.display  = 'none';
    otpStep.style.display       = 'block';
    otpDigits.forEach(d => { d.value = ''; d.classList.remove('is-invalid'); });
    otpError.textContent = '';
    sessionStorage.setItem('pendingOtpEmail',  email);
    sessionStorage.setItem('pendingOtpSentAt', Date.now().toString());
    sessionStorage.setItem('pendingOtpExpiry', expiresIn.toString());
    startOtpTimer(expiresIn);
    startResendCooldown(60);
    otpDigits[0].focus();
}

function showRegisterStep() {
    clearInterval(timerInterval);
    clearInterval(resendCooldownInt);
    resendCooldownInt = null;
    const label = document.getElementById('resendCooldownLabel');
    if (label) label.textContent = '';
    sessionStorage.removeItem('pendingOtpEmail');
    sessionStorage.removeItem('pendingOtpSentAt');
    sessionStorage.removeItem('pendingOtpExpiry');
    otpStep.style.display      = 'none';
    registerStep.style.display = 'block';
    clearErrors();
    otpDigits.forEach(d => { d.value = ''; d.classList.remove('is-invalid'); });
    otpError.textContent = '';
    pendingEmail = '';
    // Reset hCaptcha when going back to the form
    if (typeof hcaptcha !== 'undefined') hcaptcha.reset();
}

// ── OTP digit behaviour ───────────────────────────────────────
otpDigits.forEach((input, idx) => {
    input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/, '');
        input.classList.remove('is-invalid');
        otpError.textContent = '';
        if (input.value && idx < otpDigits.length - 1) otpDigits[idx + 1].focus();
    });
    input.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !input.value && idx > 0) otpDigits[idx - 1].focus();
        if (e.key === 'Enter') verifyOtp();
    });
    input.addEventListener('paste', e => {
        e.preventDefault();
        const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
        pasted.split('').forEach((char, i) => { if (otpDigits[i]) otpDigits[i].value = char; });
        const nextEmpty = [...otpDigits].findIndex(d => !d.value);
        (otpDigits[nextEmpty] || otpDigits[otpDigits.length - 1]).focus();
    });
});

// ── Register form submit ──────────────────────────────────────
document.getElementById('registerForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    if (isSubmitting) return;
    isSubmitting = true;
    registerBtn.disabled = true;
    clearErrors();

    const fullName        = fullNameInput.value.trim();
    const studentNumber   = studentNumberInput.value.trim();
    const email           = emailInput.value.trim();
    const password        = passwordInput.value;
    const confirmPassword = confirmPasswordInput.value;
    const agreeTerms      = agreeTermsInput.checked;
    const agreePrivacy    = agreePrivacyInput.checked;

    let valid = true, firstInvalid = null;
    const setErr = (el, errId, msg) => { showError(el, errId, msg); firstInvalid = firstInvalid || el; valid = false; };

    if (!fullName)                setErr(fullNameInput, 'fullNameError', 'Full name is required');
    else if (fullName.length < 3)   setErr(fullNameInput, 'fullNameError', 'Full name must be at least 3 characters');
    else if (fullName.length > 100) setErr(fullNameInput, 'fullNameError', 'Full name must be 100 characters or fewer');

    if (!studentNumber)
        setErr(studentNumberInput, 'studentNumberError', 'Student number is required');
    else if (!STUDENT_NUM_REGEX.test(studentNumber))
        setErr(studentNumberInput, 'studentNumberError', 'Format must be xxxx-x-xxxxxx (e.g. 2024-1-123456)');

    const course     = courseInput.value;
    const yearLevel  = yearLevelInput.value;
    const section    = sectionInput.value;

    if (!course)     setErr(courseInput,     'courseError',     'Please select your course');
    if (!yearLevel)  setErr(yearLevelInput,  'yearLevelError',  'Please select your year level');
    if (!section)    setErr(sectionInput,    'sectionError',    'Section is required');

    // ── ID image validation ───────────────────────────────────
    const idFile = idImageInput.files[0];
    if (!idFile) {
        idImageError.textContent = 'Please upload a photo of your school ID.';
        firstInvalid = firstInvalid || idUploadZone;
        valid = false;
    } else if (!['image/jpeg', 'image/png', 'image/webp'].includes(idFile.type)) {
        idImageError.textContent = 'Only JPG, PNG, or WEBP images are allowed.';
        firstInvalid = firstInvalid || idUploadZone;
        valid = false;
    } else if (idFile.size > MAX_ID_SIZE) {
        idImageError.textContent = 'Image must be 5 MB or smaller.';
        firstInvalid = firstInvalid || idUploadZone;
        valid = false;
    }

    if (!email)                        setErr(emailInput, 'registerEmailError', 'Email is required');
    else if (!EMAIL_REGEX.test(email)) setErr(emailInput, 'registerEmailError', 'Invalid email format');
    else if (email.length > 254)       setErr(emailInput, 'registerEmailError', 'Email address is too long');

    const ps = checkPasswordRequirements(password);
    if (!ps.length || !ps.uppercase || !ps.lowercase || !ps.number || !ps.specialChar)
        setErr(passwordInput, 'registerPasswordError', 'Password must be 8+ chars with uppercase, lowercase, number, and special character (!@#$%^&*)');

    if (!confirmPassword) {
        setErr(confirmPasswordInput, 'confirmPasswordError', 'Please confirm your password');
    } else if (password !== confirmPassword) {
        if (password.trim() === confirmPassword.trim()) {
            setErr(confirmPasswordInput, 'confirmPasswordError', 'Passwords only differ by leading or trailing spaces. Please enter both exactly.');
        } else {
            setErr(confirmPasswordInput, 'confirmPasswordError', 'Passwords do not match');
        }
    }

    if (!agreeTerms)   { showError(agreeTermsInput,   'agreeTermsError',   'You must agree to the Terms & Conditions'); valid = false; }
    if (!agreePrivacy) { showError(agreePrivacyInput, 'agreePrivacyError', 'You must agree to the Data Privacy Policy'); valid = false; }

    // ── hCaptcha validation ───────────────────────────────────
    // Gets the token if hcaptcha is loaded; empty string if not yet loaded
    const captchaToken = (typeof hcaptcha !== 'undefined') ? hcaptcha.getResponse() : '';
    if (!captchaToken) {
        captchaError.textContent = 'Please complete the CAPTCHA verification.';
        firstInvalid = firstInvalid || document.querySelector('.h-captcha');
        valid = false;
    } else {
        captchaError.textContent = '';
    }

    if (!valid) {
        if (firstInvalid) firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        isSubmitting = false;
        registerBtn.disabled = false;
        return;
    }

    if (!csrfToken) await initCsrfToken();
    if (!csrfToken) {
        showGenericError('Session not ready yet. Please wait a moment and try again.');
        isSubmitting = false;
        registerBtn.disabled = false;
        return;
    }

    registerBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending code…';

    try {
        const fd = new FormData();
        fd.append('action',         'register');
        fd.append('full_name',      fullName);
        fd.append('student_number', studentNumber);
        fd.append('course',         course);
        fd.append('year_level',     yearLevel);
        fd.append('section',        section);
        fd.append('email',          email);
        fd.append('password',       password);
        fd.append('captcha_token',  captchaToken);
        fd.append('id_image',       idFile);

        const res = await fetch(API, {
            method:      'POST',
            credentials: 'include',
            headers:     { 'X-CSRF-Token': csrfToken },
            body:        fd,
        });

        if (res.status === 429) {
            showGenericError('Too many attempts. Please wait before trying again.');
            return;
        }

        const json = await res.json();

        if (json.success && json.pending_verification) {
            showOtpStep(email, json.expires_in || (CODE_EXPIRY_MINUTES * 60));
        } else if (json.code === 'already_registered') {
            showGenericError(json.message);
        } else if (json.code === 'captcha_required' || json.code === 'captcha_failed') {
            if (typeof hcaptcha !== 'undefined') hcaptcha.reset();
            captchaError.textContent = json.message || 'CAPTCHA failed. Please try again.';
        } else if (json.code === 'blocked') {
            showGenericError(json.message || 'This email is temporarily blocked.');
        } else if (!json.success) {
            if (json.field) {
                const fieldMap = {
                    email:          { input: emailInput,         error: 'registerEmailError' },
                    password:       { input: passwordInput,      error: 'registerPasswordError' },
                    full_name:      { input: fullNameInput,      error: 'fullNameError' },
                    student_number: { input: studentNumberInput, error: 'studentNumberError' },
                    id_image:       { input: idUploadZone,       error: 'idImageError' },
                };
                const t = fieldMap[json.field];
                if (t) { showError(t.input, t.error, json.message); t.input.focus(); }
                else showGenericError(json.message);
            } else {
                showGenericError(json.message || 'Registration failed.');
            }
        }
    } catch (err) {
        showGenericError('Network error. Please check your connection and try again.');
    } finally {
        isSubmitting          = false;
        registerBtn.innerHTML = '<i class="fas fa-user-plus me-2"></i>Register';
        registerBtn.disabled  = false;
        // Always reset captcha after a submit attempt
        if (typeof hcaptcha !== 'undefined') hcaptcha.reset();
    }
});

// ── Verify OTP ────────────────────────────────────────────────
async function verifyOtp() {
    if (isVerifying) return;
    const code = [...otpDigits].map(d => d.value).join('');
    if (code.length < 6) {
        otpError.textContent = 'Please enter all 6 digits.';
        otpDigits.forEach(d => d.classList.add('is-invalid'));
        return;
    }
    isVerifying = true;
    verifyBtn.innerHTML  = '<i class="fas fa-spinner fa-spin me-2"></i>Verifying…';
    verifyBtn.disabled   = true;
    otpError.textContent = '';

    try {
        const response = await apiFetch({ action: 'verify_email', email: pendingEmail, code });

        if (!response) {
            throw new Error('No response from server');
        }

        let json;
        try {
            json = await response.json();
        } catch (parseErr) {
            console.error('Failed to parse response:', parseErr, response.status, response.statusText);
            throw new Error(`Invalid response from server: ${response.statusText}`);
        }

        if (json && json.success) {
            clearInterval(timerInterval);
            clearInterval(resendCooldownInt);
            sessionStorage.removeItem('pendingOtpEmail');
            sessionStorage.removeItem('pendingOtpSentAt');
            sessionStorage.removeItem('pendingOtpExpiry');
            const modal = new bootstrap.Modal(document.getElementById('successModal'));
            modal.show();
            let cd = 3;
            const cdEl = document.getElementById('redirectCountdown');
            const t = setInterval(() => {
                if (cdEl) cdEl.textContent = --cd;
                if (cd <= 0) { clearInterval(t); window.location.href = 'log_in.php'; }
            }, 1000);
        } else if (json) {
            otpDigits.forEach(d => d.classList.add('is-invalid'));
            if (json.code === 'blocked') {
                otpError.textContent = json.message || 'This account is temporarily blocked.';
                resendBtn.disabled   = true;
                clearInterval(timerInterval);
                clearInterval(resendCooldownInt);
                const label = document.getElementById('resendCooldownLabel');
                if (label) label.textContent = '';
                otpTimerEl.classList.add('expired');
                otpTimerEl.innerHTML = 'Account blocked. Please wait before trying again.';
            } else if (json.code === 'invalid' || json.code === 'expired') {
                otpError.textContent = json.message || 'Code expired. Resend or go back to register.';
                resendBtn.disabled   = false;
                clearInterval(timerInterval);
                otpTimerEl.classList.add('expired');
                otpTimerEl.innerHTML = 'Code expired. Resend or go back to register.';
            } else {
                otpError.textContent = json.message || 'Incorrect code. Please try again.';
            }
        } else {
            throw new Error('Empty response from server');
        }
    } catch (err) {
        console.error('OTP verification error:', err);
        otpError.textContent = 'Server connection failed. Please check your internet and try again.';
        otpDigits.forEach(d => d.classList.add('is-invalid'));
    } finally {
        isVerifying         = false;
        verifyBtn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Verify Email';
        verifyBtn.disabled  = false;
    }
}
verifyBtn.addEventListener('click', verifyOtp);

// ── Resend code ───────────────────────────────────────────────
resendBtn.addEventListener('click', async () => {
    resendBtn.disabled = true;
    const resendIcon = resendBtn.querySelector('i');
    if (resendIcon) resendIcon.className = 'fas fa-spinner fa-spin me-1';
    otpError.textContent = '';
    otpDigits.forEach(d => { d.value = ''; d.classList.remove('is-invalid'); });

    try {
        const response = await apiFetch({ action: 'send_confirm_code', email: pendingEmail });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const json = await response.json();

        if (json.success) {
            const expiresIn = json.expires_in || (CODE_EXPIRY_MINUTES * 60);
            sessionStorage.setItem('pendingOtpSentAt', Date.now().toString());
            sessionStorage.setItem('pendingOtpExpiry', expiresIn.toString());
            startOtpTimer(expiresIn);
            startResendCooldown(60);
            otpDigits[0].focus();
        } else if (json.code === 'resend_cooldown') {
            otpError.textContent = json.message || 'Please wait before requesting another code.';
            startResendCooldown(json.retry_after || 60);
        } else if (json.code === 'already_registered') {
            otpError.textContent = json.message || 'This email is already registered.';
            resendBtn.disabled   = true;
        } else if (json.code === 'blocked') {
            otpError.textContent = json.message || 'This email is blocked. Please wait.';
            resendBtn.disabled   = true;
        } else {
            otpError.textContent = json.message || 'Could not resend code. Try again later.';
            resendBtn.disabled   = false;
        }
    } catch (err) {
        console.error('Resend code error:', err);
        otpError.textContent = 'Network error. Please check your connection and try again.';
        resendBtn.disabled   = false;
    } finally {
        if (resendIcon) resendIcon.className = 'fas fa-redo me-1';
    }
});

// ── Back to register ──────────────────────────────────────────
backToRegisterBtn.addEventListener('click', showRegisterStep);
</script>

</body>
</html>