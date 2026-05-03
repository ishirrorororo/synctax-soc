<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Learn about Synctax's mission, vision, values, and key initiatives driving our knowledge ecosystem">
    <title>Organization — Synctax Society</title>

     <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="nav_footer.css">

    <style>
        /* ==============================================ORGANIZATION PAGE STYLES=============================================== */

        /* ===== HERO LOGO ===== */
        .hero-logo{
            display:flex;
            justify-content:center;
            margin-top: 10px;
        }
        .hero-logo img {
            width: 890px;
            height: auto;
            filter: drop-shadow(0 0 20px rgba(168, 85, 247, 0.4));
            transition: transform 300ms ease;
        }

        .hero-logo img:hover {
            transform: scale(1.05);
        }

        /* ===== HERO BUTTONS ===== */

        .hero-buttons{
            display:flex;
            justify-content:center;
            gap:16px;
            margin-top:20px;
            margin-bottom:20px;
        }

        .hero-btn {
            padding: 0.6rem 1.6rem;
            border-radius: 8px;
            border: 1px solid rgba(168, 85, 247, 0.4);
            background: transparent;
            color: #d8b4fe;
            font-weight: 500;
            transition: all 250ms ease;
        }

        .hero-btn:hover {
            background: rgba(168, 85, 247, 0.1);
            border-color: #a855f7;
            box-shadow: 0 0 15px rgba(168, 85, 247, 0.3);
            transform: translateY(-2px);
        }

        /* ===== HERO SECTION ===== */
        .organization-hero {
            position: relative;
            padding: 80px 1.5rem 60px;
            text-align: center;
            overflow: hidden;
        }

        .organization-hero::before {
            content: '';
            position: absolute;
            top: -20%;
            left: 50%;
            transform: translateX(-50%);
            width: 120%;
            height: 80%;
            background: radial-gradient(ellipse 80% 60% at 50% 0%, rgba(124, 58, 237, 0.15), transparent 70%);
            pointer-events: none;
            z-index: 0;
        }

        .organization-hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
        }

        .organization-hero h1 {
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

        .organization-hero p {
            font-size: 1.05rem;
            color: #a09bb5;
            line-height: 1.7;
        }

        /* ===== SECTION STYLES ===== */
        .organization-section {
            padding: 80px 1.5rem;
            position: relative;
            z-index: 5;
        }

        .organization-section h2 {
            font-size: clamp(1.8rem, 3vw, 2.5rem);
            font-weight: 800;
            margin-bottom: 2rem;
            color: #f1f0f5;
            background: linear-gradient(135deg, #a855f7, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 0 15px rgba(168, 85, 247, 0.15));
        }

        .organization-section p {
            font-size: 1.05rem;
            color: #a09bb5;
            line-height: 1.8;
            margin-bottom: 1.5rem;
        }

        .organization-section ul {
            list-style: none;
            padding: 0;
            margin-bottom: 1.5rem;
        }

        .organization-section ul li {
            font-size: 1.05rem;
            color: #a09bb5;
            line-height: 1.8;
            margin-bottom: 0.75rem;
        }

        /* ===== MISSION & VISION CARD (Like Initiative Card) ===== */
        .mission-vision-card {
            padding: 3rem;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            transition: all 250ms ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 30px rgba(168, 85, 247, 0.1);
            max-width: 900px;
            margin: 0 auto;
        }

        .mission-vision-card:hover {
            background: rgba(168, 85, 247, 0.06);
            border-color: rgba(169, 85, 247, 0.3);
            box-shadow: 0 0 60px rgba(168, 85, 247, 0.15);
            transform: translateY(-4px);
        }

        /* glowing top line like initiative */
        .mission-vision-card::before {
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

        .mission-vision-card:hover::before {
            opacity: 1;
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

        /* ===== INITIATIVE CARDS ===== */
        .initiative-card {
            padding: 2rem;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            transition: all 250ms ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 30px rgba(168, 85, 247, 0.1);
            height: 100%;
        }

        .initiative-card:hover {
            background: rgba(168, 85, 247, 0.08);
            border-color: rgba(169, 85, 247, 0.3);
            box-shadow: 0 0 60px rgba(168, 85, 247, 0.15);
            transform: translateY(-4px);
        }

        .initiative-card::before {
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

        .initiative-card:hover::before {
            opacity: 1;
        }

        .initiative-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #a855f7;
        }

        .initiative-card h5 {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            color: #d8b4fe;
            text-shadow: 0 0 10px rgba(168, 85, 247, 0.2);
        }

        .initiative-card p {
            font-size: 0.95rem;
            color: #a09bb5;
            line-height: 1.6;
            margin-bottom: 0;
        }

        .muted-text {
            color: #a09bb5;
            font-size: 1.05rem;
        }

        /* ===== CTA SECTION ===== */
        .cta-section-organization {
            position: relative;
            padding: 80px 1.5rem;
            text-align: center;
            border-radius: 16px;
            background: rgba(26, 36, 55, 1);
            border: 1px solid rgba(255, 255, 255, 0.08);
            overflow: hidden;
            box-shadow: 0 0 30px rgba(168, 85, 247, 0.1);
            max-width: 800px;
            margin: 0 auto;
        }

        .cta-section-organization::before {
            content: '';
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

        .cta-section-organization h2 {
            position: relative;
            z-index: 1;
            font-size: clamp(1.8rem, 3vw, 2.5rem);
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #a855f7, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 0 15px rgba(168, 85, 247, 0.15));
        }

        .cta-section-organization p {
            position: relative;
            z-index: 1;
            color: #a09bb5;
            margin-bottom: 2rem;
            font-size: 1.05rem;
            line-height: 1.7;
        }

        .cta-section-organization .btn {
            position: relative;
            z-index: 1;
        }

        /* ===== INITIATIVES CAROUSEL — push content clear of the prev button =====
           .carousel-btn.prev sits at left:20px with ~60px total width.
           Overriding left padding to 90px ensures the badge & text never overlap it.
        ===== */
        #initiatives .carousel-content {
            padding-left: 90px;
        }

        /* ===== MIS-VIS IMAGE (original) ===== */
        .mis-vis-img{
            width:100%;
            height:520px;
        }

        .mis-vis-img img{
            width:100%;
            height:100%;
            object-fit: cover;
        }

        /* ===== INITIATIVES CAROUSEL — fade transition (match events.php) ===== */
        #initiatives .carousel-slide {
            height: 400px;
            opacity: 0;
            transition: opacity 0.6s ease;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            display: block !important;
            pointer-events: none;
        }

        #initiatives .carousel-slide.active {
            opacity: 1;
            pointer-events: auto;
            position: relative;
        }

        #initiatives .carousel-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .organization-hero {
                padding: 60px 1rem 40px;
            }

            .organization-section {
                padding: 60px 1rem;
            }

            .cta-section-organization {
                padding: 60px 1rem;
            }

            .initiative-card {
                padding: 1.5rem;
            }

            .organization-section h2 {
                text-align: center;
            }

            .organization-section p,
            .organization-section ul li {
                text-align: left;
            }
        }

        @media (max-width: 480px) {
            .organization-hero h1 {
                font-size: 1.8rem;
            }

            .organization-section h2 {
                font-size: 1.6rem;
            }

            .initiative-icon {
                font-size: 2rem;
            }

            .initiative-card h5 {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'navbar.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

    <main>
<!-- ======================================================== ORGANIZATION CONTENT BELOW ==============================-->

        <!-- ================= HERO SECTION ================= -->
       <section class="organization-hero">
            <div class="organization-hero-content">

                <h1>About Our Organization</h1>
                <p class="lead"><b>Synctax Society</b> is a knowledge-driven technology society dedicated to fostering innovation, collaboration, and technical excellence within our college community.</p>
                <!-- Buttons -->
                <div class="hero-buttons">
                    <a href="#mission" class="btn hero-btn">Our Mission</a>
                    <a href="#vision" class="btn hero-btn">Our Vision</a>
                </div>
                <!-- Logo -->
                <div class="hero-logo">
                    <img src="assets/image/org.png" alt="Synctax Logo">
                </div>

                <p class="lead">
                     Built on the idea of synchronizing creativity with syntax, we bring together passionate minds who strive to learn, build, and grow in the ever-evolving world of technology.
                </p>

            </div>
        </section>

        <!-- ================= MISSION SECTION ================= -->
        <section id="mission" class="organization-section">
            <div class="container">
                <div class="row g-6">
                    <div class="col-md-6">

                        <!-- Title OUTSIDE -->
                        <div class="text-center mb-5">
                            <h2>Our Mission</h2>
                            <p class="lead">To create and maintain systems, resources, and communities that enable individuals and organizations to think more clearly, learn more effectively, and contribute meaningfully to a shared knowledge system.</p>
                        </div>

                        <!-- Container (like initiative-card) -->
                        <div class="mission-vision-card">

                            <p>To create a collaborative ecosystem where students:</p>

                            <ul>
                                <li>• Develop strong technical foundations</li>
                                <li>• Work on real-world projects</li>
                                <li>• Engage in continuous learning</li>
                                <li>• Transform ideas into functional solutions</li>
                                <li>• Bridge the gap between academics and industry</li>
                            </ul>

                        </div>
                    </div>
                    <div class="col-md-6 d-flex justify-content-center align-items-center">
                        <div class="mis-vis-img">
                            <img src="assets/image/mission.png" alt="Mission Icon">
                         </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= VISION SECTION ================= -->
        <section id="vision" class="organization-section">
            <div class="container">
                <div class="row g-6">
                    <div class="col-md-6 d-flex justify-content-center align-items-center">
                        <div class="mis-vis-img">
                            <img src="assets/image/vision.png" alt="Vision Icon">
                         </div>
                    </div>
                    <div class="col-md-6">
                        <!-- Title OUTSIDE -->
                        <div class="text-center mb-5">
                            <h2>Our Vision</h2>
                            <p class="lead">In this system, ideas are systematically documented, validated, and built upon — enabling unprecedented collaboration and innovation.</p>
                        </div>

                        <!-- Container (like initiative-card) -->
                        <div class="mission-vision-card">

                            <p>A world in which knowledge is organized, accessible, and continuously improved through collaborative effort.</p>

                            <p>We envision a global network of researchers, practitioners, and thinkers united by a commitment to structured inquiry and shared intellectual growth.</p>

                        </div>
                    </div>
                </div>         
            </div>
        </section>

        <!-- ================= VALUES SECTION ================= -->
         <section id="values" class="organization-section">
            <div class="container">
                <h2 class="text-center mb-5">Our Core Values</h2>

                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="initiative-card">
                            <h5>Collaborative Learning</h5>
                            <p>We believe that learning is most powerful when shared and built upon together.</p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="initiative-card">
                            <h5>Structured Thinking</h5>
                            <p>Clear frameworks and organized knowledge reduce confusion and accelerate understanding.</p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="initiative-card">
                            <h5>Shared Intellectual Resources</h5>
                            <p>Knowledge should be accessible and benefit all members of our community.</p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="initiative-card">
                            <h5>Continuous Improvement</h5>
                            <p>We embrace iterative refinement and learning from both successes and failures.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= INITIATIVES SECTION ================= -->
        <section id="initiatives" class="organization-section">
            <div class="container">
                <div class="text-center mb-5">
                    <h2>Key Initiatives</h2>
                    <p class="muted-text">Our strategic programs and projects advancing the Synctax knowledge ecosystem.</p>
                </div>

                <!-- INITIATIVES CAROUSEL — styled identically to index.php carousel -->
                <div class="carousel-wrapper">

                    <div class="carousel-slide active">
                        <img src="assets/image/framework.png" alt="Knowledge Framework Development">
                        <div class="carousel-content">
                            <span class="badge-featured">Frameworks</span>
                            <h3>Knowledge Framework Development</h3>
                            <p>Building comprehensive frameworks and taxonomies that organize complex domains of knowledge into learnable, interconnected systems.</p>
                        </div>
                    </div>

                    <div class="carousel-slide">
                        <img src="assets/image/community.png" alt="Community Building">
                        <div class="carousel-content">
                            <span class="badge-featured">Community</span>
                            <h3>Community Building</h3>
                            <p>Fostering engaged communities of learners and contributors who collaboratively develop and refine shared intellectual resources.</p>
                        </div>
                    </div>

                    <div class="carousel-slide">
                        <img src="assets/image/tool.png" alt="Tool Development">
                        <div class="carousel-content">
                            <span class="badge-featured">Tools</span>
                            <h3>Tool Development</h3>
                            <p>Creating software tools that make structured thinking more accessible and collaborative learning more efficient and intuitive.</p>
                        </div>
                    </div>

                    <div class="carousel-slide">
                        <img src="assets/image/research.png" alt="Research & Validation">
                        <div class="carousel-content">
                            <span class="badge-featured">Research</span>
                            <h3>Research &amp; Validation</h3>
                            <p>Conducting rigorous research to validate approaches, identify emerging patterns, and ensure our frameworks remain current and effective.</p>
                        </div>
                    </div>

                    <div class="carousel-slide">
                        <img src="assets/image/educational.png" alt="Educational Programs">
                        <div class="carousel-content">
                            <span class="badge-featured">Education</span>
                            <h3>Educational Programs</h3>
                            <p>Developing curricula and learning experiences that teach the principles and practices of structured thinking and collaborative inquiry.</p>
                        </div>
                    </div>

                    <div class="carousel-slide">
                        <img src="assets/image/publish.png" alt="Open Access Publishing">
                        <div class="carousel-content">
                            <span class="badge-featured">Publishing</span>
                            <h3>Open Access Publishing</h3>
                            <p>Publishing curated knowledge resources and research findings in open, accessible formats to advance collective understanding.</p>
                        </div>
                    </div>

                    <button class="carousel-btn prev" aria-label="Previous slide">&#10094;</button>
                    <button class="carousel-btn next" aria-label="Next slide">&#10095;</button>

                </div>

            </div>
        </section>

        <!-- ================= CTA SECTION ================= -->
        <section class="organization-section">
            <div class="container">
                <div class="cta-section-organization">
                    <h2>Join Our Mission</h2>
                    <p>Whether you're a researcher, developer, educator, or lifelong learner, there's a place for you in our ecosystem. Explore how our team brings this vision to life.</p>
                    <a href="developers.php" class="btn btn-primary">Meet Our Team</a>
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

        // ── Initiatives Carousel — identical logic to index.php ──
        const slides  = document.querySelectorAll('#initiatives .carousel-slide');
        const prevBtn = document.querySelector('#initiatives .carousel-btn.prev');
        const nextBtn = document.querySelector('#initiatives .carousel-btn.next');
        let currentIndex = 0;

        function showSlide(i) {
            slides.forEach(s => s.classList.remove('active'));
            slides[i].classList.add('active');
        }

        nextBtn.onclick = () => {
            currentIndex = (currentIndex + 1) % slides.length;
            showSlide(currentIndex);
        };

        prevBtn.onclick = () => {
            currentIndex = (currentIndex - 1 + slides.length) % slides.length;
            showSlide(currentIndex);
        };

        // Auto-rotate every 5 seconds — same as index.php
        setInterval(() => {
            currentIndex = (currentIndex + 1) % slides.length;
            showSlide(currentIndex);
        }, 5000);
    </script>
</body>
</html>