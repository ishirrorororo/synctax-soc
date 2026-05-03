<!DOCTYPE html>
<?php
require_once __DIR__ . '/api/db.php';

$pdo_ev = pdo_events();

// Fetch all events ordered by status priority then date
$stmt = $pdo_ev->query("
    SELECT * FROM events
    WHERE status != 'cancelled'
    ORDER BY FIELD(status, 'ongoing', 'upcoming', 'completed'), start_date ASC
    LIMIT 9
");
$allEvents = $stmt->fetchAll();

// First 3 go to carousel, all 9 go to grid
$carouselEvents = array_slice($allEvents, 0, 3);
$gridEvents     = $allEvents;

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
    <title>Events — Synctax Society</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="nav_footer.css">

    <style>
        /* ===== EVENTS CAROUSEL — match aboutus.php carousel style ===== */

        .carousel-slide {
            height: 400px;
            opacity: 0;
            transition: opacity 0.6s ease;
            position: absolute;
            top: 0; left: 0;
            width: 100%;
            display: block !important; /* override the display:none — use opacity instead */
            pointer-events: none;
        }

        .carousel-slide.active {
            opacity: 1;
            pointer-events: auto;
            position: relative; /* only the active one takes up space */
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

        /* cleaner detail row */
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

        /* ===== STATUS FILTER TABS ===== */
        .events-filter-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 0;
        }

        .events-filter-tabs {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .status-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .filter-tab {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* Active color variants per status */
        .ongoing-tab.active {
            border-color: rgba(52,211,153,0.5) !important;
            color: #34d399 !important;
            background: rgba(52,211,153,0.1) !important;
            box-shadow: 0 0 12px rgba(52,211,153,0.15);
        }
        .upcoming-tab.active {
            border-color: rgba(96,165,250,0.5) !important;
            color: #60a5fa !important;
            background: rgba(96,165,250,0.1) !important;
            box-shadow: 0 0 12px rgba(96,165,250,0.15);
        }
        .completed-tab.active {
            border-color: rgba(192,132,252,0.5) !important;
            color: #c084fc !important;
            background: rgba(192,132,252,0.1) !important;
            box-shadow: 0 0 12px rgba(192,132,252,0.15);
        }

        /* Section labels between groups */
        .events-section-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--color-text-muted);
            margin: 32px 0 16px;
        }
        .events-section-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--color-border);
        }
    </style>

</head>
<body>
<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'navbar.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

    <main>
<!-- ======================================================== EVENTS CONTENT BELOW ==============================-->

        <!-- ================= HERO SECTION ================= -->
        <section class="events-hero text-center">
            <div class="container">
                <h1 class="hero-title">Our Events</h1>
                <p class="hero-sub">
                   At Synctax Society, our events are designed to help members grow beyond the classroom. Whether you're a beginner learning the basics or an experienced coder looking for new challenges, our events create an environment where learning, creativity, and teamwork thrive.
                </p>
            </div>
        </section>

       <!-- ================= FEATURED CAROUSEL ================= -->
<section class="featured-section">
    <div class="container">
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
            <button class="carousel-btn prev">&#10094;</button>
            <button class="carousel-btn next">&#10095;</button>
        </div>
    </div>
</section>

      <!-- ================= EVENTS SECTION ================= -->
<section class="events-grid-section">
    <div class="container">
        <h2 class="section-title text-center mb-4">Events</h2>

        <!-- Filter bar -->
        <div class="events-filter-bar mb-5">
            <div class="events-filter-tabs" id="filterTabs">
                <button class="filter-tab active" data-filter="all">All</button>

                <button class="filter-tab ongoing-tab" data-filter="ongoing">
                    <span class="status-dot" style="background:#34d399;box-shadow:0 0 5px #34d399;"></span>
                    Ongoing
                </button>
                <button class="filter-tab upcoming-tab" data-filter="upcoming">
                    <span class="status-dot" style="background:#60a5fa;box-shadow:0 0 5px #60a5fa;"></span>
                    Upcoming
                </button>
                <button class="filter-tab completed-tab" data-filter="completed">
                    <span class="status-dot" style="background:#c084fc;"></span>
                    Completed
                </button>
            </div>
        </div>

        <!-- Ongoing group -->
        <div id="labelOngoing" class="events-section-label" style="display:none;">
            <span style="display:flex;align-items:center;gap:8px;">
                <span style="width:8px;height:8px;border-radius:50%;background:#34d399;box-shadow:0 0 6px #34d399;display:inline-block;"></span>
                Ongoing Events
            </span>
        </div>
        <div class="row g-4" id="ongoingGrid"></div>

        <!-- Upcoming group -->
        <div id="labelUpcoming" class="events-section-label" style="display:none;">
            <span style="display:flex;align-items:center;gap:8px;">
                <span style="width:8px;height:8px;border-radius:50%;background:#60a5fa;box-shadow:0 0 6px #60a5fa;display:inline-block;"></span>
                Upcoming Events
            </span>
        </div>
        <div class="row g-4" id="upcomingGrid"></div>

        <!-- Completed group -->
        <div id="labelCompleted" class="events-section-label" style="display:none;">
            <span style="display:flex;align-items:center;gap:8px;">
                <span style="width:8px;height:8px;border-radius:50%;background:#c084fc;display:inline-block;"></span>
                Completed Events
            </span>
        </div>
        <div class="row g-4" id="completedGrid"></div>

        <!-- Empty state -->
        <div id="noResults" style="display:none;text-align:center;padding:56px 20px;color:rgba(255,255,255,0.4);">
            <i class="fas fa-calendar-times" style="font-size:2rem;color:rgba(168,85,247,0.3);display:block;margin-bottom:12px;"></i>
            <p>No events in this category. Check back soon!</p>
        </div>

        <?php
        $grouped = ['ongoing' => [], 'upcoming' => [], 'completed' => []];
        foreach ($gridEvents as $event) {
            $s = $event['status'] ?? 'upcoming';
            if (isset($grouped[$s])) $grouped[$s][] = $event;
        }

        $statusColors = [
            'ongoing'   => ['bg' => 'rgba(52,211,153,0.2)',  'border' => 'rgba(52,211,153,0.4)',  'color' => '#34d399'],
            'upcoming'  => ['bg' => 'rgba(96,165,250,0.2)',  'border' => 'rgba(96,165,250,0.4)',  'color' => '#60a5fa'],
            'completed' => ['bg' => 'rgba(192,132,252,0.2)', 'border' => 'rgba(192,132,252,0.4)', 'color' => '#c084fc'],
        ];

        foreach ($grouped as $status => $events):
            foreach ($events as $event):
                $s = $statusColors[$status];
        ?>
                <div class="col-md-4 event-col" data-status="<?= $status ?>"
                    data-grid="<?= $status ?>Grid">
                    <div class="glass-card event-card" style="height:100%;">
                        <div style="position:relative;">
                            <img src="<?= publicImagePath($event['image']) ?>"
                                alt="<?= htmlspecialchars($event['title']) ?>"
                                onerror="this.src='assets/image/event.png'"
                                style="width:100%;height:220px;object-fit:cover;display:block;">
                            <span style="
                                position:absolute;top:10px;right:10px;
                                background:<?= $s['bg'] ?>;border:1px solid <?= $s['border'] ?>;
                                color:<?= $s['color'] ?>;font-size:0.62rem;font-weight:700;
                                padding:3px 10px;border-radius:9999px;text-transform:uppercase;
                                letter-spacing:0.05em;backdrop-filter:blur(4px);">
                                <?= ucfirst($status) ?>
                            </span>
                        </div>
                        <div class="p-4">
                            <h5><?= htmlspecialchars($event['title']) ?></h5>
                            <small><?= htmlspecialchars($event['date_label']) ?> • <?= htmlspecialchars($event['location']) ?></small>
                            <p><?= htmlspecialchars($event['description'] ?: '') ?></p>
                        </div>
                    </div>
                </div>
        <?php
            endforeach;
        endforeach;
        ?>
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
        // Carousel functionality
        const slides = document.querySelectorAll(".carousel-slide");
        const next   = document.querySelector(".next");
        const prev   = document.querySelector(".prev");
        let index    = 0;
        let timer;

        function showSlide(i) {
            slides[index].classList.remove("active");
            index = (i + slides.length) % slides.length;
            slides[index].classList.add("active");
        }

        function startTimer() {
            clearInterval(timer);
            timer = setInterval(() => showSlide(index + 1), 5000);
        }

        next.onclick = () => { showSlide(index + 1); startTimer(); };
        prev.onclick = () => { showSlide(index - 1); startTimer(); };
        startTimer();
    </script>

    <script>
        // ── Move cards into their correct grids on page load ──
        document.querySelectorAll('.event-col').forEach(col => {
            const gridId = col.dataset.grid;
            const grid   = document.getElementById(gridId);
            if (grid) grid.appendChild(col);
        });

        // ── Show section labels for groups that have cards ──
        ['ongoing', 'upcoming', 'completed'].forEach(status => {
            const grid  = document.getElementById(status + 'Grid');
            const label = document.getElementById('label' + status.charAt(0).toUpperCase() + status.slice(1));
            if (grid && grid.children.length > 0) label.style.display = 'flex';
        });

        // ── Filter tabs ──
        document.querySelectorAll('#filterTabs .filter-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('#filterTabs .filter-tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                applyFilter(tab.dataset.filter);
            });
        });

        function applyFilter(filter) {
            let anyVisible = false;

            ['ongoing', 'upcoming', 'completed'].forEach(status => {
                const grid  = document.getElementById(status + 'Grid');
                const label = document.getElementById('label' + status.charAt(0).toUpperCase() + status.slice(1));
                const hasCards = grid.children.length > 0;
                const show     = (filter === 'all' || filter === status) && hasCards;

                grid.style.display  = show ? '' : 'none';
                label.style.display = show ? 'flex' : 'none';

                if (show) anyVisible = true;
            });

            document.getElementById('noResults').style.display = anyVisible ? 'none' : 'block';
        }

        // Run once on load to set initial state
        applyFilter('all');
    </script>
</body>
</html>