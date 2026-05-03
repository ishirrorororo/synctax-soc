<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us — Synctax Society</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="nav_footer.css">

    <style>
        /* ==============================================ABOUT US PAGE STYLES=============================================== */

            /* Gradients */
            --gradient-primary: linear-gradient(135deg, var(--color-purple-500), var(--color-purple-700));
            --gradient-subtle: linear-gradient(135deg, rgba(168, 85, 247, 0.1), rgba(124, 58, 237, 0.05));
            --gradient-hero: radial-gradient(ellipse 80% 60% at 50% 0%, rgba(124, 58, 237, 0.15), transparent 70%);
            --gradient-cta: radial-gradient(ellipse 60% 50% at 50% 50%, rgba(168, 85, 247, 0.1), transparent 70%);

            /* Glass */
            --glass-bg: rgba(255, 255, 255, 0.02);
            --glass-border: rgba(255, 255, 255, 0.08);
            --glass-blur: 16px;

            /* Transitions */
            --transition-fast: 150ms ease;
            --transition-base: 250ms ease;

            /* Shadows */
            --shadow-glow: 0 0 30px rgba(168, 85, 247, 0.1);
            --shadow-glow-strong: 0 0 60px rgba(168, 85, 247, 0.15);
        }

        /* ===== HERO SECTION ===== */
        .hero-section {
            position: relative;
            min-height: 70vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 80px 1.5rem 60px;
            overflow: hidden;
        }

        .hero-glow {
            position: absolute;
            top: -20%;
            left: 50%;
            transform: translateX(-50%);
            width: 120%;
            height: 80%;
            background: var(--gradient-hero);
            pointer-events: none;
            z-index: 0;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero-section h1 {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1.5rem;
            color: #f1f0f5;
            background: linear-gradient(135deg, #a855f7, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 0 20px rgba(168, 85, 247, 0.2));
        }

        .hero-section p {
            font-size: 1.1rem;
            color: #a09bb5;
            margin-bottom: 2rem;
            line-height: 1.7;
            max-width: 600px;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 3rem;
        }

        .hero-image-wrapper {
            margin-top: 2rem;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 60px rgba(168, 85, 247, 0.15);
        }

        .hero-image-wrapper img {
            width: 100%;
            display: block;
            border-radius: 16px;
        }

        /* ===== FEATURES SECTION ===== */
        .features-section {
            padding: 80px 1.5rem;
            position: relative;
            z-index: 5;
        }

        .section-title {
            font-size: clamp(1.8rem, 3vw, 2.5rem);
            font-weight: 800;
            text-align: center;
            margin-bottom: 1rem;
            color: #f1f0f5;
            background: linear-gradient(135deg, #a855f7, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 0 15px rgba(168, 85, 247, 0.15));
        }

        .section-subtitle {
            text-align: center;
            color: #a09bb5;
            max-width: 600px;
            margin: 0 auto 3rem;
            font-size: 1.05rem;
            line-height: 1.7;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-card {
            padding: 2rem;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            transition: all 250ms ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 30px rgba(168, 85, 247, 0.1);
        }

        .feature-card:hover {
            background: rgba(168, 85, 247, 0.08);
            border-color: rgba(169, 85, 247, 0.3);
            box-shadow: 0 0 60px rgba(168, 85, 247, 0.15);
            transform: translateY(-4px);
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60%;
            height: 1px;
            background: linear-gradient(90deg, transparent, #a855f7, transparent);
            opacity: 0;
            transition: opacity 250ms ease;
        }

        .feature-card:hover::before {
            opacity: 1;
        }

        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .feature-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            color: #d8b4fe;
            text-shadow: 0 0 10px rgba(168, 85, 247, 0.2);
        }

        .feature-text {
            font-size: 0.95rem;
            color: #a09bb5;
            line-height: 1.7;
        }

        /* ===== FEATURE IMAGES ===== */

        .feature-image {
            width: 100%;
            height: 180px;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 1.2rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .feature-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 250ms ease;
        }

        .feature-card:hover .feature-image img {
            transform: scale(1.05);
        }

        /* ===== CTA SECTION ===== */
        .cta-section {
            padding: 80px 1.5rem;
            text-align: center;
            position: relative;
            z-index: 5;
        }

        .cta-glow {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 500px;
            height: 300px;
            background: radial-gradient(ellipse 60% 50% at 50% 50%, rgba(168, 85, 247, 0.1), transparent 70%);
            pointer-events: none;
            border-radius: 50%;
            z-index: 0;
        }

        .cta-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
        }

        .cta-section h2 {
            font-size: clamp(1.8rem, 3vw, 2.5rem);
            font-weight: 800;
            margin-bottom: 1rem;
            color: #f1f0f5;
            background: linear-gradient(135deg, #a855f7, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 0 15px rgba(168, 85, 247, 0.15));
        }

        .cta-section p {
            color: #a09bb5;
            margin-bottom: 2rem;
            font-size: 1.05rem;
            line-height: 1.7;
        }

        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .hero-section {
                padding: 60px 1rem 40px;
            }

            .features-section {
                padding: 60px 1rem;
            }

            .cta-section {
                padding: 60px 1rem;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .hero-buttons, .cta-buttons {
                flex-direction: column;
                gap: 0.75rem;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .hero-section h1 {
                font-size: 1.8rem;
            }

            .section-title {
                font-size: 1.6rem;
            }

            .feature-icon {
                font-size: 2rem;
            }

            .hero-buttons, .cta-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'navbar.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

    <main>
<!-- ======================================================== ABOUT US CONTENT BELOW ==============================-->

        <!-- ================= HERO SECTION ================= -->
        <section class="hero-section">
            <div class="hero-glow"></div>
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6 mb-4 mb-lg-0">
                        <div class="hero-content">
                            <h1>Building a Shared <span>Knowledge System</span></h1>
                            <p>At Synctax, we believe technology is not just about writing code, it's about solving problems, building impactful solutions, and shaping the future.</p>
                            <div class="hero-buttons">
                                <a href="organization.php" class="btn btn-primary">Learn About Us</a>
                                <a href="developers.php" class="btn btn-ghost">Meet the Developers</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="hero-image-wrapper">
                            <img src="assets/image/abtimg.png" alt="Technology">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= FOCUS AREAS SECTION ================= -->
        <section id="concepts" class="features-section">
            <div class="container">
                <h2 class="section-title">Our Focus Areas</h2>
                <p class="section-subtitle">We cultivate and emphasize the value of precision, thoughtful structure, and a collaborative environment where ideas are examined, refined, and developed together.</p>

                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-image">
                            <img src="assets/image/collaboration.png" alt="Collaborative Learning">
                        </div>
                        <h4 class="feature-title">Collaborative Learning</h4>
                        <p class="feature-text">
                            Fostering healthy learning environments where ideas are shared, refined, and built upon together.
                        </p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-image">
                            <img src="assets/image/structured.png" alt="Structured Thinking">
                        </div>
                        <h4 class="feature-title">Structured Thinking</h4>
                        <p class="feature-text">
                            Organizing knowledge into clear frameworks that enhance understanding and application.
                        </p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-image">
                            <img src="assets/image/shared.png" alt="Shared Intellectual Resources">
                        </div>
                        <h4 class="feature-title">Shared Intellectual Resources</h4>
                        <p class="feature-text">
                            Building a commons of knowledge resources that benefits all members of our community.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= CTA SECTION ================= -->
        <section id="cta" class="cta-section">
            <div class="cta-glow"></div>
            <div class="cta-content">
                <h2>Discover Our Synchronized System</h2>
                <p>Explore the mission, vision, and values that drive Synctax, and meet the talented developers building this platform.</p>
                <div class="cta-buttons">
                    <a href="organization.php" class="btn btn-primary">Organization Details</a>
                    <a href="developers.php" class="btn btn-ghost">Our Team</a>
                </div>
            </div>
        </section>

<!-- ======================================================================== END MAIN =======================================================-->
    </main>

<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'footer.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script src="nav_footer.js"></script>

    <script>
        // Add smooth scroll behavior
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const href = this.getAttribute('href');
                if (href !== '#' && document.querySelector(href)) {
                    e.preventDefault();
                    const target = document.querySelector(href);
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Set active nav link based on current page
        document.querySelectorAll('.nav-link').forEach(link => {
            if (link.href === window.location.href) {
                link.classList.add('active');
                link.setAttribute('aria-current', 'page');
            }
        });
    </script>
</body>
</html>