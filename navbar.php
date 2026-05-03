<style>
    /* ── Center the navbar navigation items ── */
    .navbar-nav {
        left: 50% !important;
        transform: translateX(-50%) !important;
        position: absolute !important;
        gap: 0.5rem !important;  /* remove gap between items — padding on links is enough */
    }

    .navbar .nav-link {
        font-size: 1rem !important;    /* slightly smaller so 7 items fit */
        padding: 0.5rem 0.7rem !important; /* tighter left/right padding per item */
    }

    /* Keep the underline hover indicator aligned to the tighter padding */
    .navbar .nav-link::after {
        width: 0;
    }
    .navbar .nav-link:hover::after,
    .navbar .nav-link.active::after {
        width: calc(100% - 1.4rem);
    }

    /* Hide active underline when hovering a different link */
    .navbar-nav:has(.nav-link:hover) .nav-link.active:not(:hover)::after {
        width: 0;
    }
</style>

<!-- ===================================================== DO NOT TOUCH ================================================================ -->
    <div>
    <!-- ================= NAVBAR ================= -->
        <nav class="navbar navbar-expand-lg">
            <div class="container-fluid px-4">
                <a class="navbar-brand" href="index.php">
                    <div class="logo-img">
                        <img src="assets/image/logo1.png" alt="Synctax Society Logo">
                    </div>
                    <span>Synctax Society</span>
                </a>

                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav">
                        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                        <li class="nav-item"><a class="nav-link" href="aboutus.php">About</a></li>
                        <li class="nav-item"><a class="nav-link" href="events.php">Events</a></li>
                        <li class="nav-item"><a class="nav-link" href="announcement.php">Announcements</a></li>
                        <li class="nav-item"><a class="nav-link" href="contactus.php">Contact Us</a></li>
                        <li class="nav-item"><a class="nav-link" href="FAQ.php">FAQ</a></li>
                        <li class="nav-item"><a class="nav-link" href="get_involved.php">Get Involved</a></li>
                    </ul>
                </div>

                <div class="navbar-actions">
                    <a href="log_in.php" class="btn btn-ghost">Log In</a>
                    <a href="register.php" class="btn btn-primary">Register</a>
                </div>

                <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-controls="mobileMenu" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>
        </nav>

        <!-- Mobile Offcanvas Menu -->
        <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title" id="mobileMenuLabel">
                    <div class="d-flex align-items-center gap-2">
                        <div class="logo-img" style="width: 35px; height: 35px; font-size: 1rem;">
                            <img src="assets/image/logo1.png" alt="Logo">
                        </div>
                        Synctax
                    </div>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body">
                <ul class="navbar-nav flex-column w-100">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="aboutus.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="events.php">Events</a></li>
                    <li class="nav-item"><a class="nav-link" href="announcement.php">Announcements</a></li>
                    <li class="nav-item"><a class="nav-link" href="contactus.php">Contact Us</a></li>
                    <li class="nav-item"><a class="nav-link" href="FAQ.php">FAQ</a></li>
                    <li class="nav-item"><a class="nav-link" href="get_involved.php">Get Involved</a></li>
                </ul>
                <div class="offcanvas-actions">
                    <a href="log_in.php" class="btn btn-ghost">Log In</a>
                    <a href="register.php" class="btn btn-primary">Register</a>
                </div>
            </div>
        </div>
    </div>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

<script>
    // ── Auto-highlight active nav link based on current page ──
    document.querySelectorAll('.nav-link').forEach(link => {
        if (link.href === window.location.href) {
            link.classList.add('active');
            link.setAttribute('aria-current', 'page');
        }
    });

    // ── Navbar scroll shrink ──
    window.addEventListener('scroll', () => {
        document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 40);
    });
</script>