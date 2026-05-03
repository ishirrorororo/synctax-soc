<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Meet the talented developers and contributors building the Synctax knowledge ecosystem">
    <title>Developers — Synctax Society</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="nav_footer.css">

    <style>
        /* ==============================================DEVELOPERS PAGE STYLES=============================================== */

        /* ===== HERO LOGO ===== */
        .hero-logo {
            margin: 1.5rem 0;
            text-align: center;
        }

        .hero-logo img {
            width: 700px;
            height: auto;
            filter: drop-shadow(0 0 20px rgba(168, 85, 247, 0.4));
            transition: transform 300ms ease;
        }

        .hero-logo img:hover {
            transform: scale(1.05);
        }

        /* ===== HERO BUTTONS ===== */

        .hero-buttons {
            margin-top: 2rem;
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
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
        .developers-hero {
            position: relative;
            padding: 80px 1.5rem 60px;
            text-align: center;
            overflow: hidden;
        }

        .developers-hero::before {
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

        .developers-hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
        }

        .developers-hero h1 {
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

        .developers-hero p {
            font-size: 1.05rem;
            color: #a09bb5;
            line-height: 1.7;
        }

        /* ===== SECTION STYLES ===== */
        .developers-section {
            padding: 80px 1.5rem;
            position: relative;
            z-index: 5;
        }

        .developers-section h2 {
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

        .developers-section p {
            font-size: 1.05rem;
            color: #a09bb5;
            line-height: 1.8;
            margin-bottom: 1.5rem;
        }

        .developers-section ul {
            list-style: none;
            padding: 0;
            margin-bottom: 1.5rem;
        }

        .developers-section ul li {
            font-size: 1.05rem;
            color: #a09bb5;
            line-height: 1.8;
            margin-bottom: 0.75rem;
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

        .mis-vis-img {
            width: 100%;
            height: 600px;
        }

        .mis-vis-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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

        /* ===== DEVELOPER CARDS ===== */

        .developer-card{
            padding: 2rem;
            border-radius: 16px;
            background: rgba(255,255,255,0.02);
            border: 1px solid rgba(255,255,255,0.08);
            backdrop-filter: blur(16px);
            transition: all 250ms ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 30px rgba(168,85,247,0.1);
            height: 100%;
        }

        .developer-card:hover{
            background: rgba(168,85,247,0.08);
            border-color: rgba(168,85,247,0.35);
            box-shadow: 0 0 60px rgba(168,85,247,0.2);
            transform: translateY(-6px);
        }

        /* glowing top line */

        .developer-card::before{
            content:"";
            position:absolute;
            top:0;
            left:50%;
            transform:translateX(-50%);
            width:60%;
            height:1px;
            background:linear-gradient(90deg,transparent,#a855f7,transparent);
            opacity:0;
            transition:opacity 250ms ease;
        }

        .developer-card:hover::before{
            opacity:1;
        }

        /* ===== AVATAR ===== */

        .developer-avatar{
            width:200px;
            height:200px;
            border-radius:50%;
            overflow:hidden;
            margin:0 auto 15px;
            background:#7c3aed;
            display:flex;
            align-items:center;
            justify-content:center;
            font-weight:700;
            font-size:1.2rem;
            color:white;
            box-shadow:0 0 20px rgba(168,85,247,0.35);
        }

        .developer-avatar img{
            width:100%;
            height:100%;
            object-fit:cover;
        }

        /* ===== TEXT ===== */

        .developer-card h4{
            text-align:center;
            font-weight:700;
            margin-bottom:5px;
            color:#f1f0f5;
        }

        .developer-role{
            text-align:center;
            color:#d8b4fe;
            font-size:0.9rem;
            margin-bottom:12px;
            font-weight:600;
        }

        .developer-bio{
            font-size:0.95rem;
            color:#a09bb5;
            line-height:1.6;
            text-align:center;
        }

        .developer-contribution{
            margin-top:12px;
            font-size:0.9rem;
            color:#a09bb5;
            line-height:1.6;
        }

        /* ===== CTA SECTION ===== */
        .cta-section-developers {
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

        .cta-section-developers::before {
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

        .cta-section-developers h2 {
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
        
        .cta-section-developers p {
            position: relative;
            z-index: 1;
            color: #a09bb5;
            margin-bottom: 2rem;
            font-size: 1.05rem;
            line-height: 1.7;
        }

        .cta-section-developers .btn {
            position: relative;
            z-index: 1;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .developers-hero {
                padding: 60px 1rem 40px;
            }

            .developers-section {
                padding: 60px 1rem;
            }

            .cta-section-developers {
                padding: 60px 1rem;
            }

            .initiative-card {
                padding: 1.5rem;
            }

            .developers-section h2 {
                text-align: center;
            }

            .developers-section p,
            .developers-section ul li {
                text-align: left;
            }
        }

        @media (max-width: 480px) {
            .developers-hero h1 {
                font-size: 1.8rem;
            }

            .developers-section h2 {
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
<!-- ======================================================== DEVELOPERS CONTENT BELOW ==============================-->

        <!-- ================= HERO SECTION ================= -->
        <section class="developers-hero">
            <div class="developers-hero-content">
                <h1>Meet Our Developers</h1>
                <p class="lead">The Synctax knowledge system is built and continuously improved by a passionate team of developers, researchers, and community contributors. Each brings unique expertise and perspectives to our shared mission of advancing collaborative learning and structured thinking.</p>
            </div>
        </section>

        <!-- ================= CORE DEVELOPERS SECTION ================= -->
        <section id="core-developers" class="developers-section">
            <div class="container">
                <h2>Core Development Team</h2>

                <div class="row g-4 justify-content-center">

                    <!-- Systems Analyst -->
                    <div class="col-md-6 col-lg-4">
                        <div class="developer-card">
                            <div class="developer-avatar">
                                <img src="assets/image/rosaldo.png" alt="Reisha Rosaldo">
                            </div>
                            <h4>Reisha Rosaldo</h4>
                            <div class="developer-role">Systems Analyst</div>
                            <p class="developer-bio">
                                Responsible for analyzing system requirements and translating them into technical specifications for the development team.
                            </p>
                            <div class="developer-contribution">
                                <strong>Contribution:</strong> Defined system requirements, created system flow diagrams, and ensured the platform met the objectives of Synctax Society.
                            </div>
                        </div>
                    </div>

                    <!-- Business Process Manager -->
                    <div class="col-md-6 col-lg-4">
                        <div class="developer-card">
                            <div class="developer-avatar">
                                <img src="assets/image/manreza.png" alt="Jennalyn Manreza">
                            </div>
                            <h4>Jennalyn Manreza</h4>
                            <div class="developer-role">Business Process Manager</div>
                            <p class="developer-bio">
                                Focuses on designing efficient workflows and ensuring that system processes are logical, structured, and user-friendly.
                            </p>
                            <div class="developer-contribution">
                                <strong>Contribution:</strong> Designed system workflows such as registration, approval processes, and user role management.
                            </div>
                        </div>
                    </div>

                    <!-- Back-End Programmer -->
                    <div class="col-md-6 col-lg-4">
                        <div class="developer-card">
                            <div class="developer-avatar">
                                <img src="assets/image/tabbu.png" alt="Christian Tabbu">
                            </div>
                            <h4>Christian Tabbu</h4>
                            <div class="developer-role">Back-End Programmer</div>
                            <p class="developer-bio">
                                Handles server-side logic, database management, and system security to ensure reliable system performance.
                            </p>
                            <div class="developer-contribution">
                                <strong>Contribution:</strong> Designed the database schema, implemented authentication, and connected the system to the MySQL database using PHP.
                            </div>
                        </div>
                    </div>

                    <!-- Front-End Programmer -->
                    <div class="col-md-6 col-lg-4">
                        <div class="developer-card">
                            <div class="developer-avatar">
                                <img src="assets/image/ocampo.png" alt="Allison Ocampo">
                            </div>
                            <h4>Allison Ocampo</h4>
                            <div class="developer-role">Front-End Programmer (UI/UX)</div>
                            <p class="developer-bio">
                                Designs and develops the visual interface of the website to ensure a clean, responsive, and user-friendly experience.
                            </p>
                            <div class="developer-contribution">
                                <strong>Contribution:</strong> Built the website layout, navigation system, interactive UI components, and responsive design.
                            </div>
                        </div>
                    </div>

                    <!-- Admin Programmer -->
                    <div class="col-md-6 col-lg-4">
                        <div class="developer-card">
                            <div class="developer-avatar">
                                <img src="assets/image/sanj.png" alt="Arnie San Juan">
                            </div>
                            <h4>Arnie San Juan</h4>
                            <div class="developer-role">Admin Programmer</div>
                            <p class="developer-bio">
                                Develops administrative tools that allow system managers to manage events, announcements, and user accounts efficiently.
                            </p>
                            <div class="developer-contribution">
                                <strong>Contribution:</strong> Built the admin dashboard, implemented CRUD functionality, and created role-based access for administrators.
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- ================= TEAM CULTURE SECTION ================= -->
        <section id="developer-culture" class="developers-section">
            <div class="container">
                <h2>What Drives Our Team</h2>

                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="developer-card">
                            <div class="feature-image">
                                <img src="assets/image/intellect.png" alt="Intellectual Rigor">
                            </div>
                            <h4 class="text-center">Intellectual Rigor</h4>
                            <p class="muted-text">We believe in evidence-based approaches and rigorous testing. Every feature is thoughtfully designed and validated before inclusion.</p>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="developer-card">
                            <div class="feature-image">
                                <img src="assets/image/collab.png" alt="Collaborative Spirit">
                            </div>
                            <h4 class="text-center">Collaborative Spirit</h4>
                            <p class="muted-text">We practice what we preach. Our team itself embodies collaborative learning, with regular knowledge-sharing sessions and peer feedback.</p>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="developer-card">
                            <div class="feature-image">
                                <img src="assets/image/user.png" alt="User-Centered Design">
                            </div>
                            <h4 class="text-center">User-Centered Design</h4>
                            <p class="muted-text">Every decision starts with the user. We conduct regular user research and remain focused on solving real problems for real people.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= CTA SECTION ================= -->
        <section class="developers-section">
            <div class="container">
                <div class="cta-section-developers">
                    <h2>Interested in Joining Us?</h2>
                    <p>We're always looking for talented developers, researchers, and community members who share our passion for collaborative learning and structured thinking.</p>
                    <a href="organization.php" class="btn btn-primary">Learn More About Synctax Society</a>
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