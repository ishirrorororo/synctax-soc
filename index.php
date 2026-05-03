<!DOCTYPE html>
<?php
require_once __DIR__ . '/api/db.php';

$pdo_ev = pdo_events();

$stmt = $pdo_ev->query("
    SELECT * FROM events
    WHERE status != 'cancelled'
    ORDER BY FIELD(status, 'ongoing', 'upcoming', 'completed'), start_date ASC
    LIMIT 3
");
$carouselEvents = $stmt->fetchAll();

// ── Live member count from members DB ─────────────────────────
$memberCount = (int)$pdo->query("
    SELECT COUNT(*) FROM members WHERE status = 'active'
")->fetchColumn();

// ── Live stat counts from events DB ───────────────────────────
$statsStmt = $pdo_ev->query("
    SELECT
        COUNT(*)                    AS projects_completed,
        SUM(category = 'Workshop')  AS workshops_conducted,
        SUM(category = 'Hackathon') AS hackathons_participated
    FROM events
    WHERE status = 'completed'
");
$eventStats       = $statsStmt->fetch();
$projectsCount    = (int)($eventStats['projects_completed']      ?? 0);
$workshopCount    = (int)($eventStats['workshops_conducted']      ?? 0);
$hackathonCount   = (int)($eventStats['hackathons_participated']  ?? 0);

function publicImagePath(string $image): string {
    if (empty($image)) return 'assets/image/event.png';
    $path = 'assets/image/' . basename($image);
    $full = __DIR__ . '/' . $path;
    $bust = file_exists($full) ? filemtime($full) : time();
    return $path . '?v=' . $bust;
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Synctax Society</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="nav_footer.css">

    <style>
        
    .feature-icon-container i {
        color: #ffffffcc;
    }

    .featured-section .container > h1 {
        font-family: 'Unbounded', sans-serif !important;
        font-weight: 800;
        letter-spacing: -1px;
        line-height: 1.1;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    /* =====================================================
       HERO SECTION
    ====================================================== */

    .hero-raven-section {
        position: relative;
        min-height: 85vh;
        overflow: hidden;
        display: flex;
        align-items: stretch;
    }

    /* The raven image covers the entire hero like a background */
    .hero-raven-img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center 61%;
        z-index: 0;
        pointer-events: none;
        user-select: none;
        animation: ravenRise 1.6s cubic-bezier(0.22, 1, 0.36, 1) 0.2s both;
    }

    /* Subtle dark gradient so the bottom text is always readable */
    .hero-raven-section::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(
            to top,
            rgba(8, 4, 18, 0.08) 0%,
            rgba(8, 4, 18, 0.3) 35%,
            transparent 65%
        );
        z-index: 1;
        pointer-events: none;
    }

    /* Tagline pill — centered horizontally at the top of the hero */
    .hero-tagline-wrap {
        position: absolute;
        top: 100px;
        left: 0;
        right: 0;
        z-index: 2;
        display: flex;
        justify-content: center;
        animation: fadeUp 0.6s ease 0.5s both;
    }

    .hero-tagline {
        display: inline-block;
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #c084fc;
        border: 1px solid rgba(168, 85, 247, 0.45);
        background: rgba(168, 85, 247, 0.1);
        padding: 6px 18px;
        border-radius: 9999px;
    }

    /* Bottom row: sentence left, buttons right */
    .hero-bottom-row {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 2;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        padding: 0 48px 44px;
        gap: 24px;
    }

    .hero-desc {
        font-size: clamp(0.88rem, 1.6vw, 1rem);
        color: rgba(220, 200, 255, 0.80);
        max-width: 420px;
        line-height: 1.7;
        font-weight: 400;
        margin: 0;
        animation: fadeUp 0.7s ease 1.3s both;
    }

    .hero-cta {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: center;
        flex-shrink: 0;
        animation: fadeUp 0.7s ease 1.8s both;
    }

    /* =====================================================
       ANIMATIONS
    ====================================================== */

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(32px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeIn {
        from { opacity: 0; }
        to   { opacity: 1; }
    }
    @keyframes ravenRise {
        from { opacity: 1; transform: scale(0.97); }
        to   { opacity: 1; transform: scale(1); }
    }

    .stat-number { display: inline-block; }

    .card { transition: transform 0.25s ease, box-shadow 0.25s ease; }
    .card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 36px rgba(168, 85, 247, 0.18);
    }

    .navbar { transition: padding 0.3s ease, backdrop-filter 0.3s ease; }
    .navbar.scrolled {
        backdrop-filter: blur(18px);
        box-shadow: 0 2px 24px rgba(0,0,0,0.35);
    }

    .btn-primary { transition: transform 0.2s ease, box-shadow 0.2s ease; }
    .btn-primary:hover {
        transform: translateY(-2px) scale(1.03);
        box-shadow: 0 8px 24px rgba(168, 85, 247, 0.4);
    }

    .feature-icon-container { transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); }
    .card:hover .feature-icon-container { transform: scale(1.18) rotate(-4deg); }

    /* Scroll-reveal base */
    .reveal {
        opacity: 0;
        transform: translateY(36px);
        transition: opacity 0.65s ease, transform 0.65s ease;
    }
    .reveal.visible {
        opacity: 1;
        transform: translateY(0);
    }
    .reveal-group > * {
        opacity: 0;
        transform: translateY(28px);
        transition: opacity 0.55s ease, transform 0.55s ease;
    }
    .reveal-group.visible > *:nth-child(1) { opacity:1; transform:translateY(0); transition-delay: 0s; }
    .reveal-group.visible > *:nth-child(2) { opacity:1; transform:translateY(0); transition-delay: 0.1s; }
    .reveal-group.visible > *:nth-child(3) { opacity:1; transform:translateY(0); transition-delay: 0.2s; }
    .reveal-group.visible > *:nth-child(4) { opacity:1; transform:translateY(0); transition-delay: 0.3s; }
    .reveal-group.visible > *:nth-child(5) { opacity:1; transform:translateY(0); transition-delay: 0.4s; }
    .reveal-group.visible > *:nth-child(6) { opacity:1; transform:translateY(0); transition-delay: 0.5s; }

    /* CAROUSEL */
    .carousel-slide {
        height: 400px;
        opacity: 0;
        transition: opacity 0.6s ease;
        position: absolute;
        top: 0; left: 0;
        width: 100%;
        display: block !important;
        pointer-events: none;
    }

    .carousel-slide.active {
        opacity: 1;
        pointer-events: auto;
        position: relative;
    }

    .carousel-slide img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .carousel-content {
        padding-left: 90px;
    }

    .carousel-meta {
        display: flex;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .carousel-meta-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.85rem;
        color: rgba(255,255,255,0.75);
    }

    .carousel-meta-item i {
        color: var(--color-purple-400);
        font-size: 0.8rem;
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
        .hero-raven-section {
            min-height: 55vh;
        }
        .hero-raven-img {
            object-fit: contain;
            object-position: center 5%;
        }
        .hero-bottom-row {
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 0 24px 32px;
            gap: 16px;
        }
        .hero-desc {
            text-align: center;
        }
        .hero-cta {
            width: 100%;
            justify-content: center;
        }
        .hero-tagline-wrap {
            top: 48px;
        }
    }
    </style>

</head>
<body>
<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'navbar.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

    <main>

        <!-- ================= HERO ================= -->
        <section class="hero-raven-section">

            <!-- Full-cover raven image -->
            <img src="assets/image/raven_hero.png" alt="Synctax Society" class="hero-raven-img">

            <!-- Tagline pill: absolutely centered at the top -->
            <div class="hero-tagline-wrap">
                <div class="hero-tagline">Where Logic Synchronizes with Innovation</div>
            </div>

            <!-- Bottom bar: sentence left, buttons right -->
            <div class="hero-bottom-row">
                <div>
                    <p class="hero-desc">
                        Built by students who think differently —
                        creating, competing, and pushing the boundaries of what's possible in tech.
                    </p>
                </div>
                <div class="hero-cta">
                    <a href="get_involved.php" class="btn btn-primary btn-lg">Get Started</a>
                    <a href="aboutus.php" class="btn btn-ghost btn-lg">Learn More</a>
                </div>
            </div>

        </section>

        <!-- ================= STATS ================= -->
        <section class="content-section text-center" id="about">
            <div class="container">
                <div class="row g-4 reveal-group">
                    <div class="col-md-3 col-6">
                        <div class="card text-center p-4">
                            <h2 class="fw-bold text-purple"><span class="stat-number" data-target="<?= $memberCount ?>">0</span>+</h2>
                            <p>Members</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card text-center p-4">
                            <h2 class="fw-bold"><span class="stat-number" data-target="<?= $projectsCount ?>">0</span></h2>
                            <p>Projects Completed</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card text-center p-4">
                            <h2 class="fw-bold"><span class="stat-number" data-target="<?= $workshopCount ?>">0</span></h2>
                            <p>Workshops Conducted</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card text-center p-4">
                            <h2 class="fw-bold"><span class="stat-number" data-target="<?= $hackathonCount ?>">0</span></h2>
                            <p>Hackathons Participated</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= FEATURES ================= -->
        <section class="content-section text-center">
            <div class="container">
                <h1 class="mb-3 reveal">What We Offer</h1>
                <p class="mb-5 mx-auto reveal">Discover what makes Synctax Society a thriving community of innovators.</p>

                <div class="row g-4 justify-content-center reveal-group">
                    <div class="col-md-4 col-sm-6">
                        <div class="card p-4 h-100 text-center">
                            <div class="feature-icon-container mb-3"><i class="fas fa-chalkboard-teacher fs-1"></i></div>
                            <h5>Hands-On Workshops</h5>
                            <p>Interactive mentor-led sessions.</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="card p-4 h-100 text-center">
                            <div class="feature-icon-container mb-3"><i class="fas fa-laptop-code fs-1"></i></div>
                            <h5>Hackathon Events</h5>
                            <p>Build real-world solutions.</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="card p-4 h-100 text-center">
                            <div class="feature-icon-container mb-3"><i class="fas fa-users fs-1"></i></div>
                            <h5>Community Projects</h5>
                            <p>Open-source collaboration.</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="card p-4 h-100 text-center">
                            <div class="feature-icon-container mb-3"><i class="fas fa-user-graduate fs-1"></i></div>
                            <h5>Mentorship Program</h5>
                            <p>Guidance from experts.</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="card p-4 h-100 text-center">
                            <div class="feature-icon-container mb-3"><i class="fas fa-microphone fs-1"></i></div>
                            <h5>Tech Talks</h5>
                            <p>Insights from leaders.</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="card p-4 h-100 text-center">
                            <div class="feature-icon-container mb-3"><i class="fas fa-trophy fs-1"></i></div>
                            <h5>Competitions</h5>
                            <p>Sharpen your skills.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= FEATURED EVENT CAROUSEL ================= -->
        <section class="featured-section reveal">
            <div class="container">
                <h1 class="text-center mb-5">Events</h1>

                <div class="carousel-wrapper">

                    <?php if (empty($carouselEvents)): ?>
                        <div class="carousel-slide active">
                            <img src="assets/image/event.png" alt="No events">
                            <div class="carousel-content">
                                <span class="badge-featured">Coming Soon</span>
                                <h3>Stay Tuned</h3>
                                <p>New events will be announced soon.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($carouselEvents as $i => $event): ?>
                            <div class="carousel-slide <?= $i === 0 ? 'active' : '' ?>">
                                <img src="<?= publicImagePath($event['image']) ?>"
                                    alt="<?= htmlspecialchars($event['title']) ?>"
                                    onerror="this.src='assets/image/event.png'">
                                <div class="carousel-content">
                                    <span class="badge-featured"><?= htmlspecialchars($event['category']) ?></span>
                                    <h3><?= htmlspecialchars($event['title']) ?></h3>
                                    <div class="carousel-meta">
                                        <div class="carousel-meta-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <?= htmlspecialchars($event['date_label']) ?>
                                        </div>
                                        <div class="carousel-meta-item">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?= htmlspecialchars($event['location']) ?>
                                        </div>
                                        <div class="carousel-meta-item">
                                            <i class="fas fa-clock"></i>
                                            <?= htmlspecialchars($event['time_label'] ?: 'TBA') ?>
                                        </div>
                                    </div>
                                    <a href="log_in.php" class="btn btn-primary">Register Now</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <button class="carousel-btn prev" aria-label="Previous slide">&#10094;</button>
                    <button class="carousel-btn next" aria-label="Next slide">&#10095;</button>

                </div>
            </div>
        </section>

        <!-- ================= CTA ================= -->
        <section class="content-section text-center">
            <div class="container reveal">
                <h1>Ready to Join the Movement?</h1>
                <p>Step into a community where innovation meets ambition.
                Whether you're a beginner or an experienced developer, Synctax Society empowers
                you to learn, build, compete, and grow alongside like-minded individuals
                driven to shape the future of tech.</p>
                <a href="events.php" class="btn btn-primary btn-lg mt-3">Explore More</a>
            </div>
        </section>

    </main>

<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'footer.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="nav_footer.js"></script>

    <script>
        // Active nav link
        document.querySelectorAll('.nav-link').forEach(link => {
            if (link.href === window.location.href) {
                link.classList.add('active');
                link.setAttribute('aria-current', 'page');
            }
        });

        // Navbar scroll shrink
        window.addEventListener('scroll', () => {
            document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 40);
        });

        // Scroll reveal
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    entry.target.querySelectorAll('.stat-number').forEach(el => countUp(el));
                }
            });
        }, { threshold: 0.15 });

        document.querySelectorAll('.reveal, .reveal-group').forEach(el => revealObserver.observe(el));

        // Count-up animation
        function countUp(el) {
            if (el.dataset.counted) return;
            el.dataset.counted = true;
            const target = +el.dataset.target;
            const duration = 1400;
            const step = 16;
            const increment = target / (duration / step);
            let current = 0;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    el.textContent = target;
                    clearInterval(timer);
                } else {
                    el.textContent = Math.floor(current);
                }
            }, step);
        }

        // Carousel
        const slides = document.querySelectorAll(".carousel-slide");
        const nextBtn = document.querySelector(".carousel-btn.next");
        const prevBtn = document.querySelector(".carousel-btn.prev");
        let currentIndex = 0;
        let timer;

        function showSlide(i) {
            slides[currentIndex].classList.remove("active");
            currentIndex = (i + slides.length) % slides.length;
            slides[currentIndex].classList.add("active");
        }

        function startTimer() {
            clearInterval(timer);
            timer = setInterval(() => showSlide(currentIndex + 1), 5000);
        }

        nextBtn.onclick = () => { showSlide(currentIndex + 1); startTimer(); };
        prevBtn.onclick = () => { showSlide(currentIndex - 1); startTimer(); };
        startTimer();
    </script>

</body>
</html>