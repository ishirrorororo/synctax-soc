<?php
// ============================================================
//  CONTACT FORM HANDLER
//  PHPMailer-master folder must be in the same directory
//  PHPMailer-master folder lives at ads_panel/PHPMailer-master/src/
// ============================================================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'ads_panel/PHPMailer-master/src/Exception.php';
require 'ads_panel/PHPMailer-master/src/PHPMailer.php';
require 'ads_panel/PHPMailer-master/src/SMTP.php';

$formSent  = false;
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Sanitize inputs ──
    $firstName = htmlspecialchars(trim($_POST['firstName'] ?? ''));
    $lastName  = htmlspecialchars(trim($_POST['lastName']  ?? ''));
    $email     = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $phone     = htmlspecialchars(trim($_POST['phone']   ?? ''));
    $subject   = htmlspecialchars(trim($_POST['subject'] ?? ''));
    $message   = htmlspecialchars(trim($_POST['message'] ?? ''));

    // ── Server-side validation ──
    if (!$firstName || !$lastName || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$subject || !$message) {
        $formError = 'Please fill in all required fields with a valid email address.';
    } else {
        try {
            $mail = new PHPMailer(true);

            // ── SMTP config ──────────────────────────────────────
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';       // or smtp.office365.com etc.
            $mail->SMTPAuth   = true;
            $mail->Username   = 'synctaxsociety@gmail.com'; // ← your Gmail address
            $mail->Password   = 'sksm znon haji fjic';  // ← Gmail App Password (not your real password)
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            // ─────────────────────────────────────────────────────

            // ── Sender & recipient ──
            $mail->setFrom($mail->Username, 'Synctax Society Contact Form');
            $mail->addReplyTo($email, "$firstName $lastName");
            $mail->addAddress('synctaxsociety@gmail.com', 'Synctax Society'); // ← receives the email

            // ── Email content ──
            $mail->isHTML(false);
            $mail->Subject = "Contact Form: $subject";
            $mail->Body    =
                "You have a new message from the Synctax Society contact form.\n\n" .
                "-------------------------------------------\n" .
                "Name    : $firstName $lastName\n" .
                "Email   : $email\n" .
                "Phone   : " . ($phone ?: 'Not provided') . "\n" .
                "Subject : $subject\n" .
                "-------------------------------------------\n\n" .
                "Message:\n$message\n\n" .
                "-------------------------------------------\n" .
                "Sent from contact.php on " . date('F j, Y \a\t g:i A');

            $mail->send();
            $formSent = true;

        } catch (Exception $e) {
            $formError = 'Message could not be sent. Please email us directly at synctaxsociety@gmail.com';
            // Uncomment below to debug SMTP errors during development:
            // $formError .= ' | Debug: ' . $mail->ErrorInfo;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — Synctax Society</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="nav_footer.css">

    <style>

        /* ===== CONTACT HERO — mirrors .gi-steps-section heading + .gi-sub ===== */
        .contact-hero {
            padding: 60px 0 60px;
            text-align: center;
        }

        .contact-hero h1 {
            font-family: 'Unbounded', sans-serif;
            font-size: clamp(2.2rem, 6vw, 4rem);
            font-weight: 800;
            letter-spacing: -1px;
            line-height: 1.1;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0;
        }

        .contact-hero p {
            color: var(--color-text-secondary);
            font-size: 1rem;
            max-width: 560px;
            margin: 16px auto 0;
            line-height: 1.7;
        }


        /* ===== CONTACT MAIN SECTION ===== */
        .contact-main-section {
            padding: 70px 0 80px;
        }

        .contact-info-label {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--color-purple-400);
            margin-bottom: 12px;
        }

        .contact-info-heading {
            font-family: 'Unbounded', sans-serif;
            font-size: clamp(1.5rem, 3vw, 2rem);
            font-weight: 800;
            color: var(--color-text-primary);
            letter-spacing: -0.5px;
            line-height: 1.2;
            margin-bottom: 14px;
        }

        .contact-info-desc {
            color: var(--color-text-secondary);
            font-size: 0.97rem;
            line-height: 1.7;
            margin-bottom: 32px;
        }

        .contact-info-item {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 18px 20px;
            background: var(--color-bg-elevated);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-lg);
            margin-bottom: 12px;
            transition: all var(--transition-base);
            backdrop-filter: blur(10px);
        }

        .contact-info-item:hover {
            border-color: var(--color-border-hover);
            box-shadow: var(--shadow-glow);
            transform: translateX(4px);
        }

        .contact-info-icon {
            width: 44px;
            height: 44px;
            background: rgba(168, 85, 247, 0.1);
            border: 1px solid rgba(168, 85, 247, 0.28);
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1rem;
            color: var(--color-purple-400);
            transition: all var(--transition-base);
        }

        .contact-info-item:hover .contact-info-icon {
            background: rgba(168, 85, 247, 0.18);
            transform: scale(1.08) rotate(-4deg);
        }

        .contact-info-item-title {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--color-purple-300);
            margin-bottom: 3px;
        }

        .contact-info-item-value {
            color: var(--color-text-primary);
            font-size: 0.93rem;
            font-weight: 500;
            margin: 0;
        }

        .contact-info-item-sub {
            color: var(--color-text-secondary);
            font-size: 0.83rem;
            margin: 2px 0 0;
        }

        .contact-social-row {
            display: flex;
            gap: 10px;
            margin-top: 26px;
            flex-wrap: wrap;
        }

        .contact-social-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-full);
            color: var(--color-text-secondary);
            font-size: 0.83rem;
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition-base);
        }

        .contact-social-btn:hover {
            border-color: var(--color-purple-500);
            color: var(--color-purple-300);
            background: rgba(168, 85, 247, 0.1);
            transform: translateY(-2px);
        }


        /* ===== FORM CARD ===== */
        .contact-form-card {
            background: var(--color-bg-elevated);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-xl);
            padding: 36px 36px;
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .contact-form-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--color-purple-500), var(--color-purple-700), transparent);
        }

        .contact-form-card:hover {
            border-color: var(--color-border-hover);
            box-shadow: var(--shadow-glow);
        }

        .contact-form-title {
            font-family: 'Unbounded', sans-serif;
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--color-text-primary);
            margin-bottom: 5px;
        }

        .contact-form-subtitle {
            color: var(--color-text-secondary);
            font-size: 0.88rem;
            margin-bottom: 26px;
        }

        .contact-form-label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--color-text-secondary);
            margin-bottom: 6px;
        }

        .contact-form-control {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-md);
            color: var(--color-text-primary);
            font-size: 0.93rem;
            padding: 11px 14px;
            transition: all var(--transition-base);
            width: 100%;
            font-family: var(--font-sans);
        }

        .contact-form-control::placeholder {
            color: var(--color-text-muted);
        }

        .contact-form-control:focus {
            outline: none;
            border-color: rgba(168, 85, 247, 0.55);
            background: rgba(168, 85, 247, 0.04);
            box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.08);
        }

        textarea.contact-form-control {
            resize: vertical;
            min-height: 116px;
        }

        .contact-form-select {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-md);
            color: var(--color-text-primary);
            font-size: 0.93rem;
            padding: 11px 36px 11px 14px;
            transition: all var(--transition-base);
            width: 100%;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='7' viewBox='0 0 12 7'%3E%3Cpath fill='none' stroke='%23a09bb5' stroke-width='1.5' stroke-linecap='round' d='M1 1l5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            font-family: var(--font-sans);
            cursor: pointer;
        }

        .contact-form-select:focus {
            outline: none;
            border-color: rgba(168, 85, 247, 0.55);
            background-color: rgba(168, 85, 247, 0.04);
            box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.08);
        }

        .contact-form-select option {
            background: #180326;
            color: var(--color-text-primary);
        }

        .contact-submit-btn {
            width: 100%;
            padding: 13px 24px;
            background: var(--gradient-primary);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius-full);
            color: #fff;
            font-weight: 700;
            font-size: 0.93rem;
            letter-spacing: 0.04em;
            cursor: pointer;
            transition: all var(--transition-base);
            box-shadow: 0 4px 20px rgba(168, 85, 247, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            margin-top: 4px;
        }

        .contact-submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(168, 85, 247, 0.5);
        }

        .contact-submit-btn:active {
            transform: translateY(0);
        }

        /* PHP feedback notices */
        .form-success {
            background: rgba(34, 197, 94, 0.08);
            border: 1px solid rgba(34, 197, 94, 0.28);
            border-radius: var(--radius-md);
            padding: 12px 18px;
            color: #86efac;
            font-size: 0.88rem;
            font-weight: 600;
            text-align: center;
            margin-top: 14px;
        }

        .form-error {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.28);
            border-radius: var(--radius-md);
            padding: 12px 18px;
            color: #fca5a5;
            font-size: 0.88rem;
            font-weight: 600;
            text-align: center;
            margin-top: 14px;
        }


        /* ===== MAP ===== */
        .contact-map-section {
            padding: 0 0 80px;
        }

        .contact-map-wrapper {
            border-radius: var(--radius-xl);
            overflow: hidden;
            border: 1px solid var(--color-border);
            box-shadow: var(--shadow-md);
        }

        .contact-map-wrapper iframe {
            display: block;
            width: 100%;
            height: 360px;
            filter: invert(88%) hue-rotate(200deg) saturate(0.45) brightness(0.88);
        }


        /* ===== CTA ===== */
        .contact-cta {
            padding: 80px 0;
        }

        .contact-cta h2 {
            font-family: 'Unbounded', sans-serif;
            font-size: clamp(1.6rem, 3.5vw, 2.2rem);
            font-weight: 800;
            color: var(--color-text-primary);
            margin-bottom: 12px;
        }

        .contact-cta p {
            color: var(--color-text-secondary);
            font-size: 1rem;
            max-width: 560px;
            margin: 0 auto 26px;
        }


        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .contact-form-card { padding: 26px 22px; margin-top: 36px; }
        }

        @media (max-width: 576px) {
            .contact-hero { padding: 36px 0 40px; }
            .contact-map-wrapper iframe { height: 240px; }
        }

    </style>

</head>
<body>

<?php include 'navbar.php'; ?>

<main>

    <!-- ================= HERO ================= -->
    <section class="contact-hero content-section">
        <div class="container">
            <h1>Contact Us</h1>
            <p>Have questions, ideas, or want to collaborate? Reach out — we respond promptly.</p>
        </div>
    </section>


    <!-- ================= GET IN TOUCH + FORM ================= -->
    <section class="contact-main-section content-section">
        <div class="container">
            <div class="row g-5 align-items-start">

                <!-- LEFT: Info -->
                <div class="col-lg-5">
                    <div class="contact-info-label">Get In Touch</div>
                    <h2 class="contact-info-heading">Let's Build<br>Something Together.</h2>
                    <p class="contact-info-desc">
                        Whether you're a student looking to join, an organization wanting to partner,
                        or just curious about what we do — drop us a message.
                    </p>

                    <div class="contact-info-item">
                        <div class="contact-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div>
                            <div class="contact-info-item-title">Location</div>
                            <p class="contact-info-item-value">Kolehiyo ng Lungsod ng Dasmariñas</p>
                            <p class="contact-info-item-sub">City of Dasmariñas, Cavite, Philippines</p>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="contact-info-icon"><i class="fas fa-envelope"></i></div>
                        <div>
                            <div class="contact-info-item-title">Email</div>
                            <p class="contact-info-item-value">synctaxsociety@gmail.com</p>
                            <p class="contact-info-item-sub">We reply within 24–48 hours</p>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="contact-info-icon"><i class="fas fa-clock"></i></div>
                        <div>
                            <div class="contact-info-item-title">Active Hours</div>
                            <p class="contact-info-item-value">Monday – Friday</p>
                            <p class="contact-info-item-sub">8:00 AM – 5:00 PM (PHT)</p>
                        </div>
                    </div>

                    <div class="contact-social-row">
                        <a href="#" class="contact-social-btn"><i class="fab fa-facebook-f"></i> Facebook</a>
                        <a href="#" class="contact-social-btn"><i class="fab fa-github"></i> GitHub</a>
                        <a href="#" class="contact-social-btn"><i class="fab fa-discord"></i> Discord</a>
                    </div>
                </div>

                <!-- RIGHT: Form -->
                <div class="col-lg-7">
                    <div class="contact-form-card">
                        <div class="contact-form-title">Send Us a Message</div>
                        <p class="contact-form-subtitle">Fill out the form and we'll get back to you as soon as possible.</p>

                        <?php if ($formSent): ?>
                            <!-- ── SUCCESS STATE: hide the form, show confirmation ── -->
                            <div class="form-success">
                                <i class="fas fa-check-circle me-2"></i>
                                Message sent! We'll get back to you within 24–48 hours.
                            </div>

                        <?php else: ?>
                            <!-- ── FORM (also shown on error so user can retry) ── -->
                            <?php if ($formError): ?>
                                <div class="form-error">
                                    <i class="fas fa-exclamation-circle me-2"></i>
                                    <?= $formError ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="contactus.php" novalidate>
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="contact-form-label">First Name *</label>
                                        <input type="text" class="contact-form-control" name="firstName" id="firstName"
                                               placeholder="Juan"
                                               value="<?= htmlspecialchars($_POST['firstName'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="contact-form-label">Last Name *</label>
                                        <input type="text" class="contact-form-control" name="lastName" id="lastName"
                                               placeholder="dela Cruz"
                                               value="<?= htmlspecialchars($_POST['lastName'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="contact-form-label">Email Address *</label>
                                        <input type="email" class="contact-form-control" name="email" id="email"
                                               placeholder="juan@email.com"
                                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="contact-form-label">Phone (optional)</label>
                                        <input type="tel" class="contact-form-control" name="phone" id="phone"
                                               placeholder="+63 9XX XXX XXXX"
                                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="contact-form-label">Subject *</label>
                                        <select class="contact-form-select" name="subject" id="subject" required>
                                            <option value="" disabled <?= empty($_POST['subject']) ? 'selected' : '' ?>>How can we help?</option>
                                            <option value="Membership Inquiry"     <?= ($_POST['subject'] ?? '') === 'Membership Inquiry'     ? 'selected' : '' ?>>Membership Inquiry</option>
                                            <option value="Partnership / Collaboration" <?= ($_POST['subject'] ?? '') === 'Partnership / Collaboration' ? 'selected' : '' ?>>Partnership / Collaboration</option>
                                            <option value="Event Information"      <?= ($_POST['subject'] ?? '') === 'Event Information'      ? 'selected' : '' ?>>Event Information</option>
                                            <option value="Technical Support"      <?= ($_POST['subject'] ?? '') === 'Technical Support'      ? 'selected' : '' ?>>Technical Support</option>
                                            <option value="Feedback / Suggestion"  <?= ($_POST['subject'] ?? '') === 'Feedback / Suggestion'  ? 'selected' : '' ?>>Feedback / Suggestion</option>
                                            <option value="Other"                  <?= ($_POST['subject'] ?? '') === 'Other'                  ? 'selected' : '' ?>>Other</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="contact-form-label">Message *</label>
                                        <textarea class="contact-form-control" name="message" id="message"
                                                  placeholder="Tell us what's on your mind..." required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="contact-submit-btn">
                                            <i class="fas fa-paper-plane"></i>
                                            Send Message
                                        </button>
                                    </div>
                                </div>
                            </form>

                        <?php endif; ?>

                    </div>
                </div>

            </div>
        </div>
    </section>


    <!-- ================= MAP ================= -->
    <section class="contact-map-section">
        <div class="container">
            <div class="contact-map-wrapper">
                <iframe
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3866.6!2d120.9338!3d14.3294!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397d6cde4f3d3e1%3A0x5c1b5bb13a6a9a7f!2sKolehiyo%20ng%20Lungsod%20ng%20Dasma%C3%B1as!5e0!3m2!1sen!2sph!4v1"
                    allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                    title="Synctax Society Location">
                </iframe>
            </div>
        </div>
    </section>


    <!-- ================= CTA ================= -->
    <section class="contact-cta content-section">
        <div class="container text-center">
            <h2>Ready to Join the Movement?</h2>
            <p>Step into a community where innovation meets ambition. Your journey starts here.</p>
            <div class="d-flex gap-3 justify-content-center flex-wrap">
                <a href="get_involved.php" class="btn btn-primary btn-lg">Get Involved</a>
                <a href="aboutus.php" class="btn btn-ghost btn-lg">Learn More</a>
            </div>
        </div>
    </section>

</main>

<?php include 'footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="nav_footer.js"></script>

    <script>
        //========================================== YOUR JS SCRIPT HERE

        // Client-side validation before submit
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const firstName = document.getElementById('firstName')?.value.trim();
            const lastName  = document.getElementById('lastName')?.value.trim();
            const email     = document.getElementById('email')?.value.trim();
            const subject   = document.getElementById('subject')?.value;
            const message   = document.getElementById('message')?.value.trim();

            if (!firstName || !lastName || !email || !subject || !message) {
                e.preventDefault();
                const btn = document.querySelector('.contact-submit-btn');
                btn.style.animation = 'shake 0.4s ease';
                setTimeout(() => btn.style.animation = '', 400);
            } else {
                // Show loading state while PHP processes
                const btn = document.querySelector('.contact-submit-btn');
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
                btn.disabled = true;
            }
        });

        // Shake keyframe
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                20% { transform: translateX(-6px); }
                40% { transform: translateX(6px); }
                60% { transform: translateX(-4px); }
                80% { transform: translateX(4px); }
            }
        `;
        document.head.appendChild(style);
    </script>

</body>
</html>