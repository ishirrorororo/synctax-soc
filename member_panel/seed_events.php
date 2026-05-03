<?php
require_once __DIR__ . '/../api/db.php';

// Clear existing events first to avoid duplicates
$conn->query("DELETE FROM events");
$conn->query("ALTER TABLE events AUTO_INCREMENT = 1");

$events = [
    [1, 'CodeForward Bootcamp 2026',        'Bootcamp',  'Intensive multi-day bootcamp covering core programming skills for beginners and intermediate coders alike.', 'March 15–17, 2026', '9:00 AM – 3:00 PM',              'KLD AVR CB1, Kolehiyo Lungsod ng Dasmariñas', 'Synctax Society',               80,  200, 'assets2/image/event.png'],
    [2, 'AI Innovation Summit',              'Summit',    'Industry leaders and researchers discuss the latest breakthroughs and career opportunities in AI.',          'April 10, 2026',    '10:00 AM – 3:00 PM',             'City of Dasmariñas Arena, Cavite',            'Synctax Society & DICT Cavite', 150, 150, 'assets2/image/event2.png'],
    [3, 'Hackathon 2026',                    'Hackathon', '48-hour coding marathon. Build something amazing with your team and compete for exciting prizes.',           'May 2–3, 2026',     '48-Hour Challenge (starts 8 AM)', 'KLD 8th Floor CB1',                           'Synctax Society',               100, 250, 'assets2/image/event3.png'],
    [4, 'Web Development Workshop',          'Workshop',  'Hands-on training on responsive web design and modern frontend development.',                               'May 20, 2026',      'TBA',                            'KLD Computer Laboratory 2',                   'Synctax Society',               40,  100, 'assets2/image/event4.png'],
    [5, 'Cybersecurity Awareness Seminar',   'Seminar',   'Learn ethical hacking basics and digital safety strategies to protect yourself and your projects.',          'June 5, 2026',      'TBA',                            'KLD AVR CB2',                                 'Synctax Society & DICT Cavite', 60,  100, 'assets2/image/event5.png'],
    [6, 'Tech Leaders Forum',                'Talk',      'Industry professionals share insights on careers in IT and emerging tech trends.',                          'June 18, 2026',     'TBA',                            'Dasmariñas Convention Center',                'Synctax Society',               50,  75,  'assets2/image/event6.png'],
    [7, 'Mobile App Development Bootcamp',   'Bootcamp',  'Build Android applications and understand mobile UI/UX principles over two days.',                          'July 8–9, 2026',    'TBA',                            'KLD ICT Laboratory',                          'Synctax Society',               35,  150, 'assets2/image/event7.png'],
    [8, 'Startup Pitch Day',                 'Talk',      'Students pitch innovative tech startup ideas to local entrepreneurs and investors.',                         'July 22, 2026',     'TBA',                            'KLD Function Hall',                           'Synctax Society',               40,  75,  'assets2/image/event8.png'],
    [9, 'Open Source Contribution Day',      'Workshop',  'Collaborate on real-world open-source projects and grow your developer portfolio.',                          'August 5, 2026',    'TBA',                            'KLD Computer Lab 1',                          'Synctax Society',               30,  100, 'assets2/image/event9.png'],
];

$stmt = $conn->prepare("INSERT INTO events (id, title, category, description, date_label, time_label, location, organizer, capacity, points_reward, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

foreach ($events as $e) {
    $stmt->bind_param("isssssssiis", $e[0],$e[1],$e[2],$e[3],$e[4],$e[5],$e[6],$e[7],$e[8],$e[9],$e[10]);
    $stmt->execute();
}

echo "✅ All events seeded successfully into member_events!";