<!DOCTYPE html>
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




</head>
<body>
<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'navbar.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->


    <!-- ✅ MAIN TAG ADDED — required for page transition to work -->
    <main>
        <section class="faq-section">
            <div class="container">
                <div class="faq-wrapper">

                    <!-- LEFT -->
                    <div class="faq-left">
                        <h1 class="faq-title">FAQ</h1>
                        <p class="faq-contact">
                            Still curious?<br>
                            <a href="get_involved.php">Contact Us</a>
                        </p>
                    </div>

                    <!-- RIGHT -->
                    <div class="faq-right">
                        <div class="accordion" id="faqAccordion">

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq1">
                                    <span>What is Synctax Society?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq1" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        Synctax Society is a knowledge-based student organization at
                                        KLD that promotes collaboration, innovation, and technical growth.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq2">
                                    <span>Who can join the organization?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq2" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        Officially enrolled BSCS and BSIS students are eligible to join.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq3">
                                    <span>Is prior programming experience required?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq3" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        No. Beginners are welcome, and advanced students can further
                                        enhance their skills through workshops and projects.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq4">
                                    <span>What activities does the organization conduct?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq4" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        We host hackathons, coding workshops, tech talks,
                                        mentoring sessions, and collaborative development projects.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq5">
                                    <span>Are there membership fees?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq5" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        Membership fees, if any, are minimal and are announced
                                        during the recruitment period.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq6">
                                    <span>Can I join even if I'm a first-year student?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq6" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        Yes. First-year students are highly encouraged to join
                                        to build early technical and leadership experience.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq7">
                                    <span>How will I know if my membership is approved?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq7" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        You will receive a confirmation email once your documents
                                        and registration have been verified.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq8">
                                    <span>How do I register as a member?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq8" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        You can register through our official website by clicking the
                                        <strong>Register</strong> button on the navigation bar and completing
                                        the membership application form.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq9">
                                    <span>What documents are required for membership?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq9" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        Typically, you will need a valid student ID and proof of enrollment.
                                        Specific document requirements are announced during each recruitment period.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq10">
                                    <span>Does joining affect my academic standing?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq10" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        Membership is designed to complement your studies. We schedule
                                        activities so they do not conflict with academic requirements, and
                                        participation can even strengthen your technical skills for coursework.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq11">
                                    <span>Are events and workshops open to non-members?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq11" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        Some events are open to the general student body, while others are
                                        exclusive to members. Event details and eligibility are posted on
                                        our Announcements page.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq12">
                                    <span>Can I hold a leadership position in the organization?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq12" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        Yes. Officer elections are held each academic year and are open to
                                        active members who meet the eligibility requirements set by the
                                        organization's constitution.
                                    </div>
                                </div>
                            </div>

                            <div class="faq-item">
                                <button class="faq-question collapsed"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faq13">
                                    <span>How can I stay updated on upcoming events and announcements?</span>
                                    <div class="icon"></div>
                                </button>
                                <div id="faq13" class="collapse" data-bs-parent="#faqAccordion">
                                    <div class="faq-answer">
                                        You can follow us through our official website's Announcements page
                                        and our social media channels. Registered members also receive
                                        updates directly via email.
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </div>
        </section>
    </main>
    <!-- ✅ END MAIN TAG -->


<!-- ===================================================== DO NOT TOUCH ================================================================ -->
<?php include 'footer.php'; ?>
<!-- ===================================================== DO NOT TOUCH END ================================================================ -->

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script src="nav_footer.js"></script>

    <script>
        //========================================== YOUR JS SCRIPT HERE
    </script>

</body>
</html>