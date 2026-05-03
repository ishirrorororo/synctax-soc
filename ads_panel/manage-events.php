<!DOCTYPE html>
<?php require_once __DIR__ . '/auth_guard.php'; ?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events – Synctax Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <?php
    $csrf = htmlspecialchars($_SESSION['csrf_token']   ?? '', ENT_QUOTES, 'UTF-8');
    $role = htmlspecialchars($_SESSION['member_role']  ?? '', ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars($_SESSION['member_name']  ?? '', ENT_QUOTES, 'UTF-8');
    // ADDED:
    $avatar = htmlspecialchars($_SESSION['member_avatar'] ?? '', ENT_QUOTES, 'UTF-8');
    ?>
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $role ?>">
    <meta name="member-name" content="<?= $name ?>">
    <!-- ADDED: avatar path for JS sidebar/header init -->
    <meta name="member-avatar" content="<?= $avatar ?>">
    <style>
        /* ── Skeleton animation ── */
        @keyframes skeletonPulse {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.4; }
        }

        /* ── Status dropdown ── */
        .ev-status-select-wrap {
            position: relative;
            flex: 1;
        }

        .ev-status-select-wrap::after {
            content: '\f078';
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            font-size: 0.6rem;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            color: var(--arrow-color, var(--color-text-muted));
        }

        .ev-status-select {
            width: 100%;
            appearance: none;
            -webkit-appearance: none;
            border-radius: var(--radius-full);
            padding: 6px 28px 6px 12px;
            font-size: 0.74rem;
            font-weight: 600;
            font-family: var(--font-sans);
            cursor: pointer;
            transition: all var(--transition-fast);
            outline: none;
            /* Force dark background so browser doesn't override */
            background-color: var(--color-bg-elevated);
            color-scheme: dark;
        }

        /* Color per status — border, text AND arrow color all match */
        .ev-status-select.upcoming  {
            border: 1px solid rgba(96,165,250,0.4);
            color: #60a5fa;
            background-color: rgba(96,165,250,0.08);
        }
        .ev-status-select.upcoming  + * { color: #60a5fa; } /* arrow */

        .ev-status-select.ongoing   {
            border: 1px solid rgba(52,211,153,0.4);
            color: #34d399;
            background-color: rgba(52,211,153,0.08);
        }

        .ev-status-select.completed {
            border: 1px solid rgba(168,85,247,0.4);
            color: var(--color-purple-400);
            background-color: rgba(168,85,247,0.08);
        }

        .ev-status-select.cancelled {
            border: 1px solid rgba(239,68,68,0.4);
            color: #f87171;
            background-color: rgba(239,68,68,0.08);
        }

        .ev-status-select:hover {
            filter: brightness(1.15);
        }

        /* Force dropdown options to use dark theme */
        .ev-status-select option {
            background-color: #0e0a1a;
            color: #f0ecff;
        }
        .ev-status-select.upcoming  { border-color: rgba(96,165,250,0.3);  color: #60a5fa; }
        .ev-status-select.ongoing   { border-color: rgba(52,211,153,0.3);  color: #34d399; }
        .ev-status-select.completed { border-color: rgba(168,85,247,0.3);  color: var(--color-purple-400); }
        .ev-status-select.cancelled { border-color: rgba(239,68,68,0.3);   color: #f87171; }

        /* ── Mobile responsive additions ── */
        @media (max-width: 640px) {
            .ev-filter-bar-wrap {
                flex-direction: column;
                align-items: stretch !important;
            }
            .ev-filter-bar-wrap .ev-filter-tabs {
                overflow-x: auto;
                white-space: nowrap;
                padding-bottom: 4px;
            }
            .ev-filter-bar-wrap .ev-search-create {
                flex-direction: column;
                gap: 8px !important;
            }
            .ev-filter-bar-wrap .ev-search-create input {
                width: 100% !important;
            }
            .ev-filter-bar-wrap .ev-search-create button {
                width: 100%;
                justify-content: center;
            }
            .ev-card-actions {
                flex-wrap: wrap;
            }
            .ev-status-select-wrap {
                flex: 1 1 100%;
                order: -1;
            }
            .ev-grid {
                grid-template-columns: 1fr !important;
            }
            .ev-modal {
                margin: 0 !important;
                border-radius: var(--radius-lg) var(--radius-lg) 0 0 !important;
                max-height: 92vh !important;
            }
            .ev-modal-backdrop {
                align-items: flex-end !important;
            }
            .f-row2 {
                grid-template-columns: 1fr !important;
            }
            .ev-modal-foot {
                flex-wrap: wrap;
                gap: 8px;
            }
            .ev-modal-foot button {
                flex: 1;
                justify-content: center;
            }
            #registrantsModal .ev-modal-foot {
                flex-direction: column;
            }
            #registrantsModal .ev-modal-foot > div {
                flex-wrap: wrap;
                gap: 6px;
            }
            #registrantsModal .ev-modal-foot > div button {
                flex: 1;
                min-width: 120px;
            }
            .reg-toolbar {
                flex-wrap: wrap;
            }
            .reg-toolbar input {
                min-width: 100% !important;
                max-width: 100% !important;
            }
            .ev-table-wrap {
                overflow-x: auto;
            }
            .row.mb-4 > [class*="col-"] {
                flex: 0 0 50%;
                max-width: 50%;
            }
        }

        .ev-tab[data-filter="ongoing"].active   { border-color: rgba(52,211,153,0.5);  color: #34d399;  background: rgba(52,211,153,0.1);  }
        .ev-tab[data-filter="upcoming"].active  { border-color: rgba(96,165,250,0.5);  color: #60a5fa;  background: rgba(96,165,250,0.1);  }
        .ev-tab[data-filter="completed"].active { border-color: rgba(192,132,252,0.5); color: #c084fc;  background: rgba(192,132,252,0.1); }
        .ev-tab[data-filter="cancelled"].active { border-color: rgba(248,113,113,0.5); color: #f87171;  background: rgba(248,113,113,0.1); }
    
        .cat-opt {
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--color-text-secondary);
            cursor: pointer;
            font-family: var(--font-sans);
            transition: background 0.1s;
        }
        .cat-opt:hover { background: rgba(255,255,255,0.06); color: var(--color-text-primary); }
        .cat-opt.selected { color: var(--color-purple-400); }

        @media (max-width: 400px) {
            .row.mb-4 > [class*="col-"] {
                flex: 0 0 100%;
                max-width: 100%;
            }
        }

        @media (max-width: 640px) {
            .ev-search-create {
                flex-direction: row !important;
            }
            .ev-search-create button {
                width: auto !important;
                flex-shrink: 0 !important;
                padding: 9px 14px !important;
                font-size: 0.78rem !important;
            }
            .ev-search-create button i + * {
                display: none; /* hide "Create Event" text, keep just the + icon */
            }
        }

        @media (max-width: 768px) {
            .ev-stat-grid { grid-template-columns: repeat(2, 1fr) !important; }
        }
        @media (max-width: 400px) {
            .ev-stat-grid { grid-template-columns: 1fr !important; }
        }

        /* Stat card — dashboard-style translucent cards */
        .ev-stat-card {
            border-radius: 16px;
            border: 1px solid var(--color-border);
            position: relative;
            overflow: hidden;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px 20px;
        }
        .ev-stat-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 2px;
            border-radius: 16px 16px 0 0;
        }
        .ev-stat-card:hover {
            transform: translateY(-4px);
            border-color: rgba(168,85,247,0.3);
            box-shadow: 0 0 30px rgba(168,85,247,0.15), 0 8px 30px rgba(0,0,0,0.3);
        }

        .ev-stat-purple { background: linear-gradient(135deg, rgba(168,85,247,0.08), rgba(168,85,247,0.03)); }
        .ev-stat-purple::before { background: linear-gradient(90deg, #a855f7, #7c3aed); }

        .ev-stat-blue { background: linear-gradient(135deg, rgba(96,165,250,0.08), rgba(168,85,247,0.03)); }
        .ev-stat-blue::before { background: linear-gradient(90deg, #60a5fa, #818cf8); }

        .ev-stat-yellow { background: linear-gradient(135deg, rgba(234,179,8,0.08), rgba(168,85,247,0.03)); }
        .ev-stat-yellow::before { background: linear-gradient(90deg, #eab308, #f59e0b); }

        .ev-stat-green { background: linear-gradient(135deg, rgba(52,211,153,0.08), rgba(168,85,247,0.03)); }
        .ev-stat-green::before { background: linear-gradient(90deg, #34d399, #10b981); }

        .ev-stat-icon {
            width: 48px; height: 48px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; flex-shrink: 0;
        }

    </style>
</head>
<body>
<div class="wrapper">

    <!-- ══ SIDEBAR ══ -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="logo-brand">
                <div class="logo-wordmark">
                    <span class="logo-text">Synctax Society</span>
                    <span class="logo-sub">Admin Panel</span>
                </div>
            </a>
            <button class="btn-menu-toggle"       id="menuToggle"      aria-label="Toggle sidebar"><i class="fas fa-chevron-left toggle-arrow"></i></button>
            <button class="btn-sidebar-hamburger" id="sidebarHamburger" aria-label="Expand sidebar"><i class="fas fa-bars"></i></button>
            <button class="btn-sidebar-close"     id="sidebarClose"    aria-label="Close sidebar"><i class="fas fa-times"></i></button>
        </div>

        <div class="user-badge">
            <!-- ADDED: structured avatar — shows photo when available, initials as fallback -->
            <div class="s-avatar" id="sidebarAvatar">
                <img class="av-photo" id="sidebarAvatarImg" src="" alt="Profile picture"
                     onerror="this.style.display='none';document.getElementById('sidebarAvatarIni').style.display='flex';">
                <span class="av-ini" id="sidebarAvatarIni"></span>
            </div>
            <div class="user-info">
                <div class="user-name"></div>
                <div class="user-pts"></div>
            </div>
        </div>

        <ul class="nav-menu">
            <li class="nav-item"><a class="nav-link" href="index.php"                data-label="Dashboard">   <i class="fas fa-chart-line"></i>    <span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-members.php"        data-label="Members">     <i class="fas fa-users"></i>          <span class="nav-text">Manage Members</span></a></li>
            <li class="nav-item"><a class="nav-link active" href="manage-events.php"  data-label="Events">      <i class="fas fa-calendar-alt"></i>   <span class="nav-text">Manage Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-announcements.php"  data-label="Announcements"><i class="fas fa-bullhorn"></i>       <span class="nav-text">Manage Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-voting.php"         data-label="Voting">      <i class="fas fa-vote-yea"></i>       <span class="nav-text">Manage Voting</span></a></li>
            <li class="nav-item"><a class="nav-link" href="assign-points.php"         data-label="Points">      <i class="fas fa-star"></i>           <span class="nav-text">Assign Points</span></a></li>
            <li class="nav-item"><a class="nav-link" href="profile.php"               data-label="Profile">     <i class="fas fa-user-circle"></i>    <span class="nav-text">Profile</span></a></li>
            <li class="nav-item admin-only" style="display:none;"><a class="nav-link" href="#" id="auditLogLink" data-label="Audit Log"><i class="fas fa-clipboard-list"></i><span class="nav-text">Audit Log</span></a></li>
        </ul>

        <button class="btn-logout" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text logout-text">Logout</span>
        </button>
    </nav>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ══ MAIN ══ -->
    <div class="main-wrapper" id="mainWrapper">

        <header class="top-header">
            <button class="btn-menu-toggle-mobile" id="mobileMenuToggle" aria-label="Open sidebar"><i class="fas fa-bars"></i></button>
            <div class="header-left-group">
                <div class="header-tagline-block">
                    <div class="logo-img-wrap">
                        <img src="assets/image/logo1.png" alt="Logo" onerror="this.style.display='none'">
                    </div>
                    <span class="header-tagline-label">Synctax Society</span>
                    <span class="header-tagline">Admin Panel</span>
                </div>
            </div>
            <div class="header-user">
                <!-- ADDED: header avatar with photo/initials fallback -->
                <div class="s-avatar" id="headerAvatar">
                    <img class="av-photo" id="headerAvatarImg" src="" alt="Profile picture"
                         onerror="this.style.display='none';document.getElementById('headerAvatarIni').style.display='flex';">
                    <span class="av-ini" id="headerAvatarIni"></span>
                </div>
                <span class="header-username"></span>
            </div>
        </header>

        <main class="main-content">

            <!-- Page header -->
            <div class="page-header">
                <h1 style="font-size:1.75rem;font-weight:800;font-family:'Unbounded',sans-serif;background:linear-gradient(135deg,#a855f7,#7c3aed);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">Events</h1>
                <p style="color:var(--color-text-secondary);font-size:0.85rem;margin-top:4px;">Manage organization events</p>
            </div>

            <!-- ── Stat cards ── -->
            <div class="ev-stat-grid" style="display:grid;grid-template-columns:repeat(4,1fr);gap:13px;margin-bottom:24px;">
                <div class="ev-stat-card ev-stat-purple">
                    <div class="ev-stat-icon" style="background:rgba(168,85,247,0.15);color:#c084fc;box-shadow:0 0 20px rgba(168,85,247,0.2);"><i class="fas fa-calendar-alt"></i></div>
                    <div><div class="ev-stat-label">Total Events</div><div class="ev-stat-value" id="statTotal">0</div></div>
                </div>
                <div class="ev-stat-card ev-stat-blue">
                    <div class="ev-stat-icon" style="background:rgba(96,165,250,0.15);color:#60a5fa;box-shadow:0 0 20px rgba(96,165,250,0.2);"><i class="fas fa-clock"></i></div>
                    <div><div class="ev-stat-label">Upcoming</div><div class="ev-stat-value" id="statUpcoming">0</div></div>
                </div>
                <div class="ev-stat-card ev-stat-yellow">
                    <div class="ev-stat-icon" style="background:rgba(234,179,8,0.15);color:#fbbf24;box-shadow:0 0 20px rgba(234,179,8,0.2);"><i class="fas fa-users"></i></div>
                    <div><div class="ev-stat-label">Total Registrants</div><div class="ev-stat-value" id="statRegistrants">0</div></div>
                </div>
                <div class="ev-stat-card ev-stat-green">
                    <div class="ev-stat-icon" style="background:rgba(52,211,153,0.15);color:#34d399;box-shadow:0 0 20px rgba(52,211,153,0.2);"><i class="fas fa-check-circle"></i></div>
                    <div><div class="ev-stat-label">Completed</div><div class="ev-stat-value" id="statCompleted">0</div></div>
                </div>
            </div>

            <!-- ── Filter bar + Search + Create ── -->
            <div class="ev-filter-bar-wrap" style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px;">
                <!-- Row 1: tabs + category dropdown -->
                <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                    <button class="ev-tab active" data-filter="all" data-type="all">All</button>
                    <button class="ev-tab" data-filter="ongoing" data-type="status" style="display:inline-flex;align-items:center;gap:5px;">
                        <span style="width:7px;height:7px;border-radius:50%;background:#34d399;box-shadow:0 0 5px #34d399;display:inline-block;flex-shrink:0;"></span> Ongoing
                    </button>
                    <button class="ev-tab" data-filter="upcoming" data-type="status" style="display:inline-flex;align-items:center;gap:5px;">
                        <span style="width:7px;height:7px;border-radius:50%;background:#60a5fa;box-shadow:0 0 5px #60a5fa;display:inline-block;flex-shrink:0;"></span> Upcoming
                    </button>
                    <button class="ev-tab" data-filter="completed" data-type="status" style="display:inline-flex;align-items:center;gap:5px;">
                        <span style="width:7px;height:7px;border-radius:50%;background:#c084fc;display:inline-block;flex-shrink:0;"></span> Completed
                    </button>
                    <button class="ev-tab" data-filter="cancelled" data-type="status" style="display:inline-flex;align-items:center;gap:5px;">
                        <span style="width:7px;height:7px;border-radius:50%;background:#f87171;display:inline-block;flex-shrink:0;"></span> Cancelled
                    </button>
                    <div style="position:relative;" id="catDropWrap">
                        <button id="catDropBtn" onclick="toggleCatDropdown()"
                                style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px 6px 14px;border-radius:9999px;border:1px solid var(--color-border);background:transparent;font-size:0.78rem;font-weight:600;color:var(--color-text-muted);cursor:pointer;font-family:var(--font-sans);transition:all 0.15s;"
                                onmouseover="this.style.background='rgba(255,255,255,0.05)'"
                                onmouseout="if(document.getElementById('catDropMenu').style.display==='none')this.style.background='transparent'">
                            <i class="fas fa-filter" style="font-size:0.7rem;"></i>
                            <span id="catDropLabel">Category</span>
                            <i class="fas fa-chevron-down" id="catDropChevron" style="font-size:0.6rem;transition:transform 0.2s;"></i>
                        </button>
                        <div id="catDropMenu"
                            style="display:none;position:absolute;top:calc(100% + 6px);left:0;background:var(--color-bg-elevated);border:1px solid var(--color-border);border-radius:14px;padding:6px;box-shadow:0 8px 32px rgba(0,0,0,0.4);z-index:999;min-width:150px;">
                            <div class="cat-opt" data-cat="all"       onclick="selectCategory(this,'all',       'Category')">All categories</div>
                            <div class="cat-opt" data-cat="workshop"  onclick="selectCategory(this,'workshop',  'Workshop')">Workshop</div>
                            <div class="cat-opt" data-cat="hackathon" onclick="selectCategory(this,'hackathon', 'Hackathon')">Hackathon</div>
                            <div class="cat-opt" data-cat="bootcamp"  onclick="selectCategory(this,'bootcamp',  'Bootcamp')">Bootcamp</div>
                            <div class="cat-opt" data-cat="talk"      onclick="selectCategory(this,'talk',      'Talk')">Talk</div>
                            <div class="cat-opt" data-cat="seminar"   onclick="selectCategory(this,'seminar',   'Seminar')">Seminar</div>
                            <div class="cat-opt" data-cat="summit"    onclick="selectCategory(this,'summit',    'Summit')">Summit</div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: search + create (always full width, side by side) -->
                <div class="ev-search-create" style="display:flex;align-items:center;gap:10px;">
                    <div style="position:relative;flex:1;">
                        <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--color-text-muted);font-size:0.78rem;pointer-events:none;"></i>
                        <input type="text" id="eventSearch" placeholder="Search by title, location, category…"
                            style="background:var(--color-surface);border:1px solid var(--color-border);color:var(--color-text-primary);border-radius:9999px;padding:8px 14px 8px 34px;font-size:0.8rem;width:100%;font-family:var(--font-sans);outline:none;transition:border-color 0.2s;">
                    </div>
                    <button onclick="openCreateModal()"
                            style="background:var(--gradient-primary);border:none;border-radius:9999px;padding:9px 22px;font-size:0.82rem;font-weight:700;color:#fff;font-family:var(--font-sans);cursor:pointer;box-shadow:0 0 18px rgba(168,85,247,0.35);white-space:nowrap;flex-shrink:0;display:flex;align-items:center;gap:6px;"
                            onmouseover="this.style.filter='brightness(1.15)'" onmouseout="this.style.filter=''">
                        <i class="fas fa-plus"></i> Create Event
                    </button>
                </div>
            </div>

            <!-- ── ONGOING events grid ── -->
            <div class="ev-section-label">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span style="width:8px;height:8px;border-radius:50%;background:#34d399;box-shadow:0 0 6px #34d399;display:inline-block;"></span>
                    Ongoing Events
                </span>
                <span class="ev-count-tag" id="ongoingCount">0 events</span>
            </div>
            <div class="ev-grid" id="ongoingGrid" style="margin-bottom:32px;"></div>

            <!-- ── UPCOMING events grid ── -->
            <div class="ev-section-label">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span style="width:8px;height:8px;border-radius:50%;background:#60a5fa;box-shadow:0 0 6px #60a5fa;display:inline-block;"></span>
                    Upcoming Events
                </span>
                <span class="ev-count-tag" id="upcomingCount">0 events</span>
            </div>
            <div class="ev-grid" id="upcomingGrid" style="margin-bottom:32px;"></div>

            <!-- ── COMPLETED events table ── -->
            <div class="ev-section-label" style="margin-top:8px;">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span style="width:8px;height:8px;border-radius:50%;background:#c084fc;display:inline-block;"></span>
                    Completed Events
                </span>
                <span class="ev-count-tag" id="completedCount">0 events</span>
            </div>
            <div class="ev-table-wrap mb-4">
                <table class="ev-table">
                    <colgroup>
                        <col style="width:35%">
                        <col style="width:13%">
                        <col style="width:13%">
                        <col style="width:12%">
                        <col style="width:13%">
                        <col style="width:14%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Event</th><th>Date</th><th>Category</th><th>Registrants</th><th>Points</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="completedTableBody"></tbody>
                </table>
            </div>

            <!-- ── CANCELLED events table ── -->
            <div class="ev-section-label" style="margin-top:8px;">
                <span style="display:flex;align-items:center;gap:8px;">
                    <span style="width:8px;height:8px;border-radius:50%;background:#f87171;display:inline-block;"></span>
                    Cancelled Events
                </span>
                <span class="ev-count-tag" id="cancelledCount">0 events</span>
            </div>
            <div class="ev-table-wrap mb-4">
                <table class="ev-table">
                    <colgroup>
                        <col style="width:35%">
                        <col style="width:13%">
                        <col style="width:13%">
                        <col style="width:12%">
                        <col style="width:13%">
                        <col style="width:14%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Event</th><th>Date</th><th>Category</th><th>Registrants</th><th>Points</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="cancelledTableBody"></tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<!-- ══ CREATE / EDIT EVENT MODAL ══ -->
<div class="ev-modal-backdrop" id="eventModal">
    <div class="ev-modal">
        <div class="ev-modal-head">
            <div class="ev-modal-title"><i class="fas fa-calendar-plus"></i> Create New Event</div>
            <button class="ev-modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="ev-modal-body">

            <div class="f-row2">
                <div class="f-grp">
                    <label class="f-lbl">Event Title <span style="color:#fca5a5">*</span></label>
                    <input type="text" id="fTitle" class="f-input" placeholder="e.g. Python Workshop">
                </div>
                <div class="f-grp">
                    <label class="f-lbl">Category</label>
                    <select id="fCategory" class="f-sel">
                        <option value="Workshop">Workshop</option>
                        <option value="Hackathon">Hackathon</option>
                        <option value="Bootcamp">Bootcamp</option>
                        <option value="Talk">Talk</option>
                        <option value="Seminar">Seminar</option>
                        <option value="Summit">Summit</option>
                        <option value="Competition">Competition</option>
                    </select>
                </div>
            </div>

            <div class="f-grp">
                <label class="f-lbl" style="display:flex;justify-content:space-between;align-items:center;">
                    Description
                    <span id="descCount" style="font-weight:400;font-size:0.72rem;color:var(--color-text-muted);">0/300</span>
                </label>
                <textarea id="fDesc" class="f-ta" maxlength="300" placeholder="Brief description of the event..."></textarea>
            </div>

            <div class="f-row2">
                <!-- Date picker -->
                <div class="f-grp">
                    <label class="f-lbl">Date</label>
                    <div style="position:relative;">
                        <input type="text" id="fDateLabel" class="f-input" placeholder="e.g. March 15–17, 2026"
                            onclick="toggleDatePicker()" style="cursor:pointer;padding-right:36px;">
                        <input type="hidden" id="fStartDate">
                        <input type="hidden" id="fEndDate">
                        <i class="fas fa-calendar-alt" onclick="toggleDatePicker()"
                           style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:var(--color-purple-400);cursor:pointer;font-size:0.85rem;"></i>
                    </div>
                    <div id="datePicker" style="display:none;position:absolute;z-index:9999;margin-top:6px;background:var(--color-bg-elevated);border:1px solid var(--color-border);border-radius:14px;padding:16px;box-shadow:0 8px 40px rgba(0,0,0,0.5);min-width:280px;max-width:calc(100vw - 32px);">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                            <button onclick="prevMonth()" style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:1rem;padding:4px 8px;border-radius:6px;" onmouseover="this.style.background='rgba(255,255,255,0.07)'" onmouseout="this.style.background='none'"><i class="fas fa-chevron-left"></i></button>
                            <span id="calMonthYear" style="font-weight:700;font-size:0.88rem;color:var(--color-text-primary);font-family:var(--font-sans);"></span>
                            <button onclick="nextMonth()" style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:1rem;padding:4px 8px;border-radius:6px;" onmouseover="this.style.background='rgba(255,255,255,0.07)'" onmouseout="this.style.background='none'"><i class="fas fa-chevron-right"></i></button>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:2px;margin-bottom:4px;">
                            <div style="text-align:center;font-size:0.65rem;font-weight:700;color:var(--color-text-muted);padding:4px 0;">Su</div>
                            <div style="text-align:center;font-size:0.65rem;font-weight:700;color:var(--color-text-muted);padding:4px 0;">Mo</div>
                            <div style="text-align:center;font-size:0.65rem;font-weight:700;color:var(--color-text-muted);padding:4px 0;">Tu</div>
                            <div style="text-align:center;font-size:0.65rem;font-weight:700;color:var(--color-text-muted);padding:4px 0;">We</div>
                            <div style="text-align:center;font-size:0.65rem;font-weight:700;color:var(--color-text-muted);padding:4px 0;">Th</div>
                            <div style="text-align:center;font-size:0.65rem;font-weight:700;color:var(--color-text-muted);padding:4px 0;">Fr</div>
                            <div style="text-align:center;font-size:0.65rem;font-weight:700;color:var(--color-text-muted);padding:4px 0;">Sa</div>
                        </div>
                        <div id="calDays" style="display:grid;grid-template-columns:repeat(7,1fr);gap:2px;"></div>
                        <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--color-border);display:flex;align-items:center;gap:8px;">
                            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:0.75rem;color:var(--color-text-secondary);">
                                <input type="checkbox" id="dateRangeToggle" onchange="toggleDateRange()" style="accent-color:var(--color-purple-400);cursor:pointer;">
                                Multi-day event
                            </label>
                            <span id="dateRangeHint" style="font-size:0.72rem;color:var(--color-text-muted);display:none;">Select end date</span>
                        </div>
                        <div style="margin-top:10px;display:flex;justify-content:flex-end;gap:8px;">
                            <button onclick="clearDate()" style="padding:6px 14px;border-radius:9999px;background:none;border:1px solid var(--color-border);color:var(--color-text-muted);font-size:0.75rem;font-family:var(--font-sans);cursor:pointer;">Clear</button>
                            <button onclick="toggleDatePicker()" style="padding:6px 14px;border-radius:9999px;background:var(--gradient-primary);border:none;color:#fff;font-size:0.75rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">Done</button>
                        </div>
                    </div>
                </div>

                <!-- Time picker -->
                <div class="f-grp">
                    <label class="f-lbl">Time</label>
                    <div style="position:relative;">
                        <input type="text" id="fTimeLabel" class="f-input" placeholder="e.g. 9:00 AM – 3:00 PM" readonly
                               onclick="toggleTimePicker()" style="cursor:pointer;padding-right:36px;">
                        <i class="fas fa-clock" onclick="toggleTimePicker()"
                           style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:var(--color-purple-400);cursor:pointer;font-size:0.85rem;"></i>
                    </div>
                    <div id="timePicker" style="display:none;position:absolute;z-index:9999;margin-top:6px;background:var(--color-bg-elevated);border:1px solid var(--color-border);border-radius:14px;padding:16px;box-shadow:0 8px 40px rgba(0,0,0,0.5);min-width:260px;max-width:calc(100vw - 32px);">
                        <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--color-text-muted);margin-bottom:12px;">Start time</div>
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
                            <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
                                <button onclick="adjustTime('startH',1)"  style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:0.85rem;" onmouseover="this.style.color='var(--color-purple-400)'" onmouseout="this.style.color='var(--color-text-secondary)'"><i class="fas fa-chevron-up"></i></button>
                                <div id="startHDisplay" style="font-size:1.5rem;font-weight:800;font-family:var(--font-display);color:var(--color-text-primary);min-width:40px;text-align:center;">09</div>
                                <button onclick="adjustTime('startH',-1)" style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:0.85rem;" onmouseover="this.style.color='var(--color-purple-400)'" onmouseout="this.style.color='var(--color-text-secondary)'"><i class="fas fa-chevron-down"></i></button>
                            </div>
                            <div style="font-size:1.5rem;font-weight:800;color:var(--color-text-muted);">:</div>
                            <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
                                <button onclick="adjustTime('startM',1)"  style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:0.85rem;" onmouseover="this.style.color='var(--color-purple-400)'" onmouseout="this.style.color='var(--color-text-secondary)'"><i class="fas fa-chevron-up"></i></button>
                                <div id="startMDisplay" style="font-size:1.5rem;font-weight:800;font-family:var(--font-display);color:var(--color-text-primary);min-width:40px;text-align:center;">00</div>
                                <button onclick="adjustTime('startM',-1)" style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:0.85rem;" onmouseover="this.style.color='var(--color-purple-400)'" onmouseout="this.style.color='var(--color-text-secondary)'"><i class="fas fa-chevron-down"></i></button>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:4px;margin-left:4px;">
                                <button id="startAmBtn" onclick="setAmPm('start','AM')" style="padding:4px 10px;border-radius:6px;background:var(--gradient-primary);border:none;color:#fff;font-size:0.72rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">AM</button>
                                <button id="startPmBtn" onclick="setAmPm('start','PM')" style="padding:4px 10px;border-radius:6px;background:none;border:1px solid var(--color-border);color:var(--color-text-muted);font-size:0.72rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">PM</button>
                            </div>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
                            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:0.75rem;color:var(--color-text-secondary);">
                                <input type="checkbox" id="timeRangeToggle" onchange="toggleTimeRange()" style="accent-color:var(--color-purple-400);cursor:pointer;">
                                Add end time
                            </label>
                        </div>
                        <div id="endTimeSection" style="display:none;">
                            <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--color-text-muted);margin-bottom:12px;">End time</div>
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
                                <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
                                    <button onclick="adjustTime('endH',1)"  style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:0.85rem;" onmouseover="this.style.color='var(--color-purple-400)'" onmouseout="this.style.color='var(--color-text-secondary)'"><i class="fas fa-chevron-up"></i></button>
                                    <div id="endHDisplay" style="font-size:1.5rem;font-weight:800;font-family:var(--font-display);color:var(--color-text-primary);min-width:40px;text-align:center;">05</div>
                                    <button onclick="adjustTime('endH',-1)" style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:0.85rem;" onmouseover="this.style.color='var(--color-purple-400)'" onmouseout="this.style.color='var(--color-text-secondary)'"><i class="fas fa-chevron-down"></i></button>
                                </div>
                                <div style="font-size:1.5rem;font-weight:800;color:var(--color-text-muted);">:</div>
                                <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
                                    <button onclick="adjustTime('endM',1)"  style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:0.85rem;" onmouseover="this.style.color='var(--color-purple-400)'" onmouseout="this.style.color='var(--color-text-secondary)'"><i class="fas fa-chevron-up"></i></button>
                                    <div id="endMDisplay" style="font-size:1.5rem;font-weight:800;font-family:var(--font-display);color:var(--color-text-primary);min-width:40px;text-align:center;">00</div>
                                    <button onclick="adjustTime('endM',-1)" style="background:none;border:none;color:var(--color-text-secondary);cursor:pointer;font-size:0.85rem;" onmouseover="this.style.color='var(--color-purple-400)'" onmouseout="this.style.color='var(--color-text-secondary)'"><i class="fas fa-chevron-down"></i></button>
                                </div>
                                <div style="display:flex;flex-direction:column;gap:4px;margin-left:4px;">
                                    <button id="endAmBtn" onclick="setAmPm('end','AM')" style="padding:4px 10px;border-radius:6px;background:none;border:1px solid var(--color-border);color:var(--color-text-muted);font-size:0.72rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">AM</button>
                                    <button id="endPmBtn" onclick="setAmPm('end','PM')" style="padding:4px 10px;border-radius:6px;background:var(--gradient-primary);border:none;color:#fff;font-size:0.72rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">PM</button>
                                </div>
                            </div>
                        </div>
                        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:10px;border-top:1px solid var(--color-border);">
                            <button onclick="clearTime()" style="padding:6px 14px;border-radius:9999px;background:none;border:1px solid var(--color-border);color:var(--color-text-muted);font-size:0.75rem;font-family:var(--font-sans);cursor:pointer;">Clear</button>
                            <button onclick="applyTime()" style="padding:6px 14px;border-radius:9999px;background:var(--gradient-primary);border:none;color:#fff;font-size:0.75rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">Done</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="f-row2">
                <div class="f-grp">
                    <label class="f-lbl">Location</label>
                    <input type="text" id="fLocation" class="f-input" placeholder="e.g. Room 301, CS Building">
                </div>
                <div class="f-grp">
                    <label class="f-lbl">Organizer</label>
                    <input type="text" id="fOrganizer" class="f-input" placeholder="e.g. Synctax Society">
                </div>
            </div>

            <div class="f-row2">
                <div class="f-grp">
                    <label class="f-lbl">Max Registrants</label>
                    <input type="number" id="fCapacity" class="f-input" placeholder="e.g. 50">
                </div>
                <div class="f-grp">
                    <label class="f-lbl">Points Reward</label>
                    <input type="number" id="fPoints" class="f-input" placeholder="e.g. 100">
                </div>
            </div>

            <div class="f-row2">
                <div class="f-grp">
                    <label class="f-lbl">Event Image</label>
                    <div id="imageUploadArea" onclick="document.getElementById('fImageFile').click()"
                         style="border:1.5px dashed var(--color-border);border-radius:10px;padding:14px;text-align:center;cursor:pointer;transition:all 0.2s;background:var(--color-surface);"
                         onmouseover="this.style.borderColor='var(--color-purple-400)'"
                         onmouseout="this.style.borderColor='var(--color-border)'">
                        <div id="imagePreviewWrap" style="display:none;margin-bottom:10px;">
                            <img id="imagePreview" src="" alt="Preview" style="max-height:120px;max-width:100%;border-radius:8px;object-fit:cover;">
                        </div>
                        <div id="imageUploadPlaceholder">
                            <i class="fas fa-cloud-upload-alt" style="font-size:1.4rem;color:var(--color-text-muted);margin-bottom:6px;display:block;"></i>
                            <div style="font-size:0.78rem;color:var(--color-text-muted);">Click to upload image</div>
                            <div style="font-size:0.7rem;color:var(--color-text-muted);margin-top:3px;">JPG, PNG, WebP · max 2MB</div>
                        </div>
                        <input type="file" id="fImageFile" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="handleImageSelect(this)">
                    </div>
                    <input type="text" id="fImage" style="display:none;">
                    <div id="imageFileName" style="font-size:0.72rem;color:var(--color-text-muted);margin-top:6px;text-align:center;"></div>
                </div>
                <div class="f-grp">
                    <label class="f-lbl">Status</label>
                    <input type="hidden" id="fStatus" value="upcoming">
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer;margin-top:6px;">
                        <div id="cancelToggle" onclick="toggleCancelStatus()"
                             style="width:40px;height:22px;border-radius:9999px;background:var(--color-surface);border:1px solid var(--color-border);position:relative;cursor:pointer;transition:all 0.2s;flex-shrink:0;">
                            <div id="cancelToggleThumb"
                                 style="width:16px;height:16px;border-radius:50%;background:var(--color-text-muted);position:absolute;top:2px;left:2px;transition:all 0.2s;"></div>
                        </div>
                        <span id="cancelToggleLabel" style="font-size:0.8rem;color:var(--color-text-muted);font-weight:600;">Mark as Cancelled</span>
                    </label>
                    <div style="font-size:0.71rem;color:var(--color-text-muted);margin-top:6px;">Upcoming → Ongoing → Completed are set automatically based on event dates.</div>
                </div>
            </div>

        </div>
        <div class="ev-modal-foot">
            <button class="btn-cancel" onclick="closeModal()">Cancel</button>
            <button class="btn-save"><i class="fas fa-check"></i> Create Event</button>
        </div>
    </div>
</div>

<!-- ══ DELETE CONFIRMATION MODAL ══ -->
<div class="ev-modal-backdrop" id="deleteModal">
    <div class="ev-modal" style="max-width:400px;">
        <div class="ev-modal-head">
            <div class="ev-modal-title"><i class="fas fa-trash"></i> Delete Event</div>
            <button class="ev-modal-close" onclick="closeDeleteModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="ev-modal-body" style="text-align:center;padding:24px;">
            <div style="width:52px;height:52px;border-radius:50%;background:rgba(239,68,68,0.12);border:1px solid rgba(239,68,68,0.3);color:#f87171;font-size:1.2rem;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div style="font-family:'Unbounded',sans-serif;font-size:0.95rem;font-weight:800;margin-bottom:8px;">Are you sure?</div>
            <div style="font-size:0.84rem;color:var(--color-text-secondary);">
                You are about to delete <strong id="deleteEventTitle"></strong>.
                This will also remove all registrations for this event.
            </div>
        </div>
        <div class="ev-modal-foot">
            <button class="btn-cancel" onclick="closeDeleteModal()">Keep Event</button>
            <button id="confirmDeleteBtn" style="background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.4);color:#f87171;border-radius:9999px;padding:9px 22px;font-size:0.82rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">
                <i class="fas fa-trash"></i> Yes, Delete
            </button>
        </div>
    </div>
</div>

<!-- ══ REGISTRANTS MODAL ══ -->
<div class="ev-modal-backdrop" id="registrantsModal">
    <div class="ev-modal" style="max-width:740px;width:95%;">
        <div class="ev-modal-head">
            <div class="ev-modal-title">
                <i class="fas fa-users"></i>
                <span id="registrantsModalTitle">Registrants</span>
                <span id="registrantsCount" style="font-size:0.72rem;font-weight:600;padding:3px 10px;border-radius:9999px;background:rgba(168,85,247,0.15);border:1px solid rgba(168,85,247,0.3);color:var(--color-purple-400);margin-left:4px;"></span>
            </div>
            <button class="ev-modal-close" onclick="closeRegistrantsModal()"><i class="fas fa-times"></i></button>
        </div>

        <!-- Toolbar -->
        <div class="reg-toolbar" style="display:flex;align-items:center;gap:10px;padding:12px 20px;border-bottom:1px solid var(--color-border);flex-wrap:wrap;">
            <button id="btnMarkAll" onclick="markAllPresent()" style="display:flex;align-items:center;gap:6px;padding:7px 14px;border-radius:9999px;background:rgba(52,211,153,0.12);border:1px solid rgba(52,211,153,0.3);color:#34d399;font-size:0.78rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">
                <i class="fas fa-check-double"></i> Mark all present
            </button>
            <input type="text" id="registrantsSearch" placeholder="Search name or email…"
                   oninput="filterRegistrants(this.value)"
                   style="flex:1;min-width:160px;max-width:260px;padding:7px 12px;border-radius:9999px;background:var(--color-surface);border:1px solid var(--color-border);color:var(--color-text-primary);font-size:0.78rem;font-family:var(--font-sans);outline:none;">
            <button id="btnClearAll" onclick="clearAllPresent()" style="display:flex;align-items:center;gap:6px;padding:7px 14px;border-radius:9999px;background:rgba(255,255,255,0.04);border:1px solid var(--color-border);color:var(--color-text-muted);font-size:0.78rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">
                <i class="fas fa-times"></i> Clear all
            </button>
            <div style="flex:1;"></div>
            <button id="btnPrintSheet" onclick="printSignInSheet()" style="display:flex;align-items:center;gap:6px;padding:7px 14px;border-radius:9999px;background:rgba(96,165,250,0.12);border:1px solid rgba(96,165,250,0.3);color:#60a5fa;font-size:0.78rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">
                <i class="fas fa-print"></i> Print sign-in sheet
            </button>
        </div>

        <!-- Table -->
        <div class="ev-modal-body" style="padding:0;max-height:420px;overflow-y:auto;overflow-x:auto;">
            <table class="ev-table" style="min-width:560px;">
                <thead style="position:sticky;top:0;z-index:2;">
                    <tr>
                        <th style="width:40px;">#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th style="width:90px;text-align:center;">Attended</th>
                    </tr>
                </thead>
                <tbody id="registrantsTableBody">
                    <tr><td colspan="5" style="text-align:center;padding:32px;color:var(--color-text-muted);">Loading...</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="ev-modal-foot" style="justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <button id="btnSaveAttendance" onclick="saveAttendance(currentEventId)" style="display:flex;align-items:center;gap:6px;padding:9px 20px;border-radius:9999px;background:rgba(52,211,153,0.15);border:1px solid rgba(52,211,153,0.4);color:#34d399;font-size:0.82rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">
                    <i class="fas fa-save"></i> Save attendance
                </button>
                <button id="btnAwardPoints" onclick="awardPoints()" style="display:none;align-items:center;gap:6px;padding:9px 20px;border-radius:9999px;background:var(--gradient-primary);border:none;color:#fff;font-size:0.82rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;box-shadow:0 0 18px rgba(168,85,247,0.35);">
                    <i class="fas fa-bolt"></i> Award points to attendees
                </button>
                <button id="btnExportCSV" onclick="exportCSV()" style="display:flex;align-items:center;gap:6px;padding:9px 20px;border-radius:9999px;background:rgba(96,165,250,0.12);border:1px solid rgba(96,165,250,0.3);color:#60a5fa;font-size:0.82rem;font-weight:700;font-family:var(--font-sans);cursor:pointer;">
                    <i class="fas fa-file-csv"></i> Export CSV
                </button>
            </div>
            <button class="btn-cancel" onclick="closeRegistrantsModal()">Close</button>
        </div>

        <input type="hidden" id="fEndTime">

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="navbar.js"></script>
<script src="admin-script.js"></script>
<script>

// ── User info ────────────────────────────────────────────────
const metaName  = document.querySelector('meta[name="member-name"]');
const metaRole  = document.querySelector('meta[name="member-role"]');
const adminName = metaName ? metaName.content : '';
const adminRole = metaRole ? metaRole.content : '';
// ADDED:
const adminAvatar = (document.querySelector('meta[name="member-avatar"]') || {}).content || '';
const adminIni    = initials(adminName);

document.querySelector('.user-name').textContent       = adminName;
document.querySelector('.user-pts').textContent        = adminRole.charAt(0).toUpperCase() + adminRole.slice(1);
document.querySelector('.header-username').textContent = adminName;

// ADDED: sidebar avatar
setAvatarEl(
    document.getElementById('sidebarAvatarImg'),
    document.getElementById('sidebarAvatarIni'),
    adminAvatar, adminIni
);
// ADDED: header avatar
setAvatarEl(
    document.getElementById('headerAvatarImg'),
    document.getElementById('headerAvatarIni'),
    adminAvatar, adminIni
);

function initials(n) {
    return (n || '?').split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();
}
// ADDED: show photo in .s-avatar, fall back to initials span
function setAvatarEl(imgEl, iniEl, url, ini) {
    if (!imgEl || !iniEl) return;
    if (url) {
        imgEl.src = url; imgEl.style.display = 'block'; iniEl.style.display = 'none';
    } else {
        imgEl.src = ''; imgEl.style.display = 'none';
        iniEl.textContent = ini; iniEl.style.display = 'flex';
    }
}

// ── State ────────────────────────────────────────────────────
let EVENTS             = [];
let editingId          = null;
let deletingId         = null;
let activeFilter       = 'all';
let activeStatusFilter = 'all';
let formDirty          = false;

// ── Validation toast ─────────────────────────────────────────
function showValidationError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (field) {
        field.style.borderColor = 'rgba(239,68,68,0.6)';
        field.style.boxShadow   = '0 0 0 3px rgba(239,68,68,0.15)';
        setTimeout(() => { field.style.borderColor = ''; field.style.boxShadow = ''; }, 2500);
    }
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:99999;display:flex;flex-direction:column;gap:8px;max-width:calc(100vw - 40px);';
        document.body.appendChild(container);
    }
    const t = document.createElement('div');
    t.style.cssText = 'background:var(--color-bg-elevated);border:1px solid rgba(239,68,68,0.4);border-radius:12px;padding:12px 16px;min-width:220px;box-shadow:0 8px 32px rgba(0,0,0,0.4);display:flex;align-items:center;gap:10px;';
    t.innerHTML = `
        <div style="width:28px;height:28px;border-radius:50%;background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="fas fa-exclamation" style="color:#f87171;font-size:0.7rem;"></i>
        </div>
        <div>
            <div style="font-weight:700;font-size:0.82rem;color:#f87171;margin-bottom:1px;">Required field</div>
            <div style="font-size:0.76rem;color:var(--color-text-secondary);">${message}</div>
        </div>`;
    container.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity 0.4s'; setTimeout(() => t.remove(), 400); }, 3000);
}

// ── Calendar state ───────────────────────────────────────────
let calDate      = new Date();
let calStartDate = null;
let calEndDate   = null;
let calIsRange   = false;
let calSelecting = 'start';

function toggleDatePicker() {
    const picker = document.getElementById('datePicker');
    const open   = picker.style.display === 'none';
    document.getElementById('timePicker').style.display = 'none';
    picker.style.display = open ? 'block' : 'none';
    if (open) renderCalendar();
}

function toggleTimePicker() {
    const picker = document.getElementById('timePicker');
    const open   = picker.style.display === 'none';
    document.getElementById('datePicker').style.display = 'none';
    picker.style.display = open ? 'block' : 'none';
}

document.addEventListener('click', function(e) {
    const datePicker = document.getElementById('datePicker');
    const timePicker = document.getElementById('timePicker');
    if (datePicker && !datePicker.contains(e.target) && !e.target.closest('[onclick*="toggleDatePicker"]')) datePicker.style.display = 'none';
    if (timePicker && !timePicker.contains(e.target) && !e.target.closest('[onclick*="toggleTimePicker"]')) timePicker.style.display = 'none';
});

function renderCalendar() {
    const year  = calDate.getFullYear();
    const month = calDate.getMonth();
    const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    document.getElementById('calMonthYear').textContent = `${months[month]} ${year}`;

    const firstDay    = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const grid        = document.getElementById('calDays');
    grid.innerHTML    = '';

    for (let i = 0; i < firstDay; i++) grid.appendChild(document.createElement('div'));

    for (let d = 1; d <= daysInMonth; d++) {
        const cellDate = new Date(year, month, d);
        const btn      = document.createElement('button');
        btn.textContent = d;
        btn.style.cssText = 'width:100%;aspect-ratio:1;border:none;border-radius:8px;font-size:0.78rem;font-family:var(--font-sans);cursor:pointer;transition:all 0.15s;background:none;color:var(--color-text-secondary);';

        const isStart = calStartDate && cellDate.toDateString() === calStartDate.toDateString();
        const isEnd   = calEndDate   && cellDate.toDateString() === calEndDate.toDateString();
        const inRange = calStartDate && calEndDate && cellDate > calStartDate && cellDate < calEndDate;
        const isToday = cellDate.toDateString() === new Date().toDateString();

        if (isStart || isEnd)     { btn.style.background = 'linear-gradient(135deg,#a855f7,#7c3aed)'; btn.style.color = '#fff'; btn.style.fontWeight = '700'; }
        else if (inRange)         { btn.style.background = 'rgba(168,85,247,0.15)'; btn.style.color = 'var(--color-purple-400)'; }
        else if (isToday)         { btn.style.border = '1px solid rgba(168,85,247,0.4)'; btn.style.color = 'var(--color-purple-400)'; }

        btn.onmouseover = () => { if (!isStart && !isEnd) btn.style.background = 'rgba(168,85,247,0.12)'; };
        btn.onmouseout  = () => { if (!isStart && !isEnd && !inRange) btn.style.background = 'none'; else if (inRange) btn.style.background = 'rgba(168,85,247,0.15)'; };
        btn.onclick     = () => selectCalDate(cellDate);
        grid.appendChild(btn);
    }
}

function selectCalDate(date) {
    if (!calIsRange) { calStartDate = date; calEndDate = null; updateDateLabel(); renderCalendar(); return; }
    if (calSelecting === 'start' || !calStartDate) {
        calStartDate = date; calEndDate = null; calSelecting = 'end';
        document.getElementById('dateRangeHint').style.display = 'inline';
    } else {
        if (date < calStartDate) { calEndDate = calStartDate; calStartDate = date; } else { calEndDate = date; }
        calSelecting = 'start';
        document.getElementById('dateRangeHint').style.display = 'none';
        updateDateLabel();
    }
    renderCalendar();
}

function updateDateLabel() {
    if (!calStartDate) return;

    // Save real dates for DB
    const fmt = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
    document.getElementById('fStartDate').value = fmt(calStartDate);
    document.getElementById('fEndDate').value   = fmt(calEndDate || calStartDate);

    if (calEndDate && calIsRange) {
        if (calStartDate.getMonth() === calEndDate.getMonth() && calStartDate.getFullYear() === calEndDate.getFullYear()) {
            document.getElementById('fDateLabel').value = `${calStartDate.toLocaleDateString('en-US',{month:'long'})} ${calStartDate.getDate()}–${calEndDate.getDate()}, ${calStartDate.getFullYear()}`;
        } else {
            document.getElementById('fDateLabel').value = `${calStartDate.toLocaleDateString('en-US',{month:'short',day:'numeric'})} – ${calEndDate.toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'})}`;
        }
    } else {
        document.getElementById('fDateLabel').value = calStartDate.toLocaleDateString('en-US',{month:'long',day:'numeric',year:'numeric'});
    }
}

function toggleDateRange() {
    calIsRange = document.getElementById('dateRangeToggle').checked;
    calEndDate = null; calSelecting = 'start';
    document.getElementById('dateRangeHint').style.display = 'none';
    renderCalendar(); updateDateLabel();
}

function prevMonth() { calDate.setMonth(calDate.getMonth() - 1); renderCalendar(); }
function nextMonth() { calDate.setMonth(calDate.getMonth() + 1); renderCalendar(); }

function clearDate() {
    calStartDate = null; calEndDate = null;
    document.getElementById('fDateLabel').value = '';
    document.getElementById('dateRangeToggle').checked = false;
    calIsRange = false; renderCalendar();
}

// ── Time picker state ────────────────────────────────────────
let timeState = { startH:9, startM:0, startAmPm:'AM', endH:5, endM:0, endAmPm:'PM', hasEnd:false };

function adjustTime(part, delta) {
    if      (part === 'startH') { timeState.startH = ((timeState.startH - 1 + delta + 12) % 12) + 1; document.getElementById('startHDisplay').textContent = String(timeState.startH).padStart(2,'0'); }
    else if (part === 'startM') { timeState.startM = (timeState.startM + delta * 5 + 60) % 60;        document.getElementById('startMDisplay').textContent = String(timeState.startM).padStart(2,'0'); }
    else if (part === 'endH')   { timeState.endH   = ((timeState.endH   - 1 + delta + 12) % 12) + 1; document.getElementById('endHDisplay').textContent   = String(timeState.endH).padStart(2,'0');   }
    else if (part === 'endM')   { timeState.endM   = (timeState.endM   + delta * 5 + 60) % 60;        document.getElementById('endMDisplay').textContent   = String(timeState.endM).padStart(2,'0');   }
}

function setAmPm(which, val) {
    const prefix = which === 'start' ? 'start' : 'end';
    timeState[prefix + 'AmPm'] = val;
    ['Am','Pm'].forEach(ap => {
        const btn = document.getElementById(`${prefix}${ap}Btn`);
        const active = (val === ap.toUpperCase());
        btn.style.background = active ? 'linear-gradient(135deg,#a855f7,#7c3aed)' : 'none';
        btn.style.border     = active ? 'none' : '1px solid var(--color-border)';
        btn.style.color      = active ? '#fff'  : 'var(--color-text-muted)';
    });
}

function toggleTimeRange() {
    timeState.hasEnd = document.getElementById('timeRangeToggle').checked;
    document.getElementById('endTimeSection').style.display = timeState.hasEnd ? 'block' : 'none';
}

function applyTime() {
    const start = `${timeState.startH}:${String(timeState.startM).padStart(2,'0')} ${timeState.startAmPm}`;

    // Convert end time to 24hr format for DB
    let endH24 = timeState.endH;
    if (timeState.endAmPm === 'PM' && timeState.endH !== 12) endH24 += 12;
    if (timeState.endAmPm === 'AM' && timeState.endH === 12) endH24 = 0;
    const endTime24 = `${String(endH24).padStart(2,'0')}:${String(timeState.endM).padStart(2,'0')}:00`;

    // Store for form submission
    document.getElementById('fEndTime').value = timeState.hasEnd ? endTime24 : '';

    document.getElementById('fTimeLabel').value = timeState.hasEnd
        ? `${start} – ${timeState.endH}:${String(timeState.endM).padStart(2,'0')} ${timeState.endAmPm}`
        : start;
    document.getElementById('timePicker').style.display = 'none';
}

function clearTime() {
    timeState = { startH:9, startM:0, startAmPm:'AM', endH:5, endM:0, endAmPm:'PM', hasEnd:false };
    document.getElementById('startHDisplay').textContent = '09';
    document.getElementById('startMDisplay').textContent = '00';
    document.getElementById('endHDisplay').textContent   = '05';
    document.getElementById('endMDisplay').textContent   = '00';
    document.getElementById('timeRangeToggle').checked   = false;
    document.getElementById('endTimeSection').style.display = 'none';
    setAmPm('start','AM'); setAmPm('end','PM');
    document.getElementById('fTimeLabel').value = '';
}

// ── Loading skeleton ─────────────────────────────────────────
function showLoadingSkeleton() {
    const skeletonHTML = Array(3).fill(`
        <div style="background:var(--color-bg-elevated);border:1px solid var(--color-border);border-radius:16px;overflow:hidden;">
            <div style="height:160px;background:rgba(255,255,255,0.04);animation:skeletonPulse 1.5s ease-in-out infinite;"></div>
            <div style="padding:16px;">
                <div style="height:14px;background:rgba(255,255,255,0.06);border-radius:4px;margin-bottom:10px;width:70%;animation:skeletonPulse 1.5s ease-in-out infinite;"></div>
                <div style="height:10px;background:rgba(255,255,255,0.04);border-radius:4px;margin-bottom:6px;animation:skeletonPulse 1.5s ease-in-out infinite;"></div>
                <div style="height:10px;background:rgba(255,255,255,0.04);border-radius:4px;width:85%;margin-bottom:16px;animation:skeletonPulse 1.5s ease-in-out infinite;"></div>
                <div style="height:32px;background:rgba(255,255,255,0.03);border-radius:8px;animation:skeletonPulse 1.5s ease-in-out infinite;"></div>
            </div>
        </div>`).join('');
    const og = document.getElementById('ongoingGrid');
    const ug = document.getElementById('upcomingGrid');
    if (og) og.innerHTML = skeletonHTML;
    if (ug) ug.innerHTML = skeletonHTML;
}

// ── Load events ──────────────────────────────────────────────
async function loadEvents() {
    showLoadingSkeleton();
    try {
        const res  = await fetch('../api/events_api.php');
        const data = await res.json();
        if (!data.success) { console.error('Failed to load events:', data.message); return; }
        EVENTS = data.data;
        updateStats(data.stats);
        renderOngoingCards();
        renderUpcomingCards();
        renderCompletedTable();
        renderCancelledTable();
        setupClickableStats();
        applyFilter();
    } catch (err) {
        console.error('loadEvents error:', err);
    }
}

// ── Stat cards ───────────────────────────────────────────────
function updateStats(stats) {
    document.getElementById('statTotal').textContent       = stats.total;
    document.getElementById('statUpcoming').textContent    = stats.upcoming;
    document.getElementById('statRegistrants').textContent = stats.total_regs;
    document.getElementById('statCompleted').textContent   = stats.completed;
}

function setupClickableStats() {
    [{ id:'statUpcoming', filter:'upcoming' }, { id:'statCompleted', filter:'completed' }].forEach(({ id, filter }) => {
        const el   = document.getElementById(id);
        const card = el?.closest('.ev-stat-card');
        if (!card) return;
        card.style.cursor = 'pointer';
        card.addEventListener('mouseenter', () => card.style.transform = 'translateY(-3px)');
        card.addEventListener('mouseleave', () => card.style.transform = '');
        card.addEventListener('click', () => {
            document.querySelectorAll('.ev-tab').forEach(t => t.classList.remove('active'));
            document.querySelector(`.ev-tab[data-filter="${filter}"]`)?.classList.add('active');
            activeFilter = filter;
            applyFilter();
            document.getElementById('eventsGrid').scrollIntoView({ behavior:'smooth', block:'start' });
        });
    });
}

// ── Render upcoming cards ────────────────────────────────────
function buildEventCard(e) {
    const pct      = e.capacity > 0 ? Math.round((e.registered_count / e.capacity) * 100) : 0;
    const barColor = pct >= 100 ? '#ef4444' : pct >= 75 ? 'linear-gradient(90deg,#f59e0b,#ef4444)' : 'var(--gradient-primary)';
    const pctColor = pct >= 100 ? '#f87171' : pct >= 75 ? '#f59e0b' : 'var(--color-purple-400)';
    const pctLabel = pct >= 100 ? '🔴 Full' : pct >= 75 ? '🟠 Almost Full' : `${pct}%`;
    const card     = document.createElement('div');
    card.className        = 'ev-card';
    card.dataset.category = e.category.toLowerCase();
    card.dataset.status   = e.status.toLowerCase();
    card.dataset.id       = e.id;
    card.innerHTML = `
        <div class="ev-card-img">
            <img src="${e.image ? e.image.replace('assets2/','assets/') : 'assets/image/event.png'}" alt="${e.title}" onerror="this.src='assets/image/event.png'">
            <div class="ev-card-badges">
                <span class="ev-badge-cat">${e.category}</span>
                <span class="ev-badge-pts">+${e.points_reward} pts</span>
            </div>
            <span class="ev-badge-status ${e.status.toLowerCase()}">${capitalize(e.status)}</span>
        </div>
        <div class="ev-card-body">
            <div class="ev-card-title">${e.title}</div>
            <div class="ev-card-desc">${e.description || ''}</div>
            <div class="ev-meta">
                <div class="ev-meta-row"><i class="fas fa-calendar"></i> ${e.date_label}</div>
                <div class="ev-meta-row"><i class="fas fa-clock"></i> ${e.time_label || 'TBA'}</div>
                <div class="ev-meta-row"><i class="fas fa-map-marker-alt"></i> ${e.location}</div>
            </div>
            <div class="ev-reg-row">
                <span>Registrants</span>
                <span style="color:${pctColor};font-weight:700;">${e.registered_count}/${e.capacity} · ${pctLabel}</span>
            </div>
            <div class="ev-bar-track">
                <div class="ev-bar-fill" style="width:${pct}%;background:${barColor};${pct>=100?'box-shadow:0 0 8px rgba(239,68,68,0.4);':''}"></div>
            </div>
        </div>
        <div class="ev-card-actions">
            <button class="ev-btn-reg" onclick="openRegistrantsModal(${e.id},'${escQ(e.title)}','${e.status}')">
                <i class="fas fa-users"></i> ${e.registered_count} Registrants
            </button>
            <div style="display:flex;align-items:center;gap:6px;">
                <button title="Edit" onclick="openEditModal(${e.id})"
                    style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(251,191,36,0.35);background:rgba(251,191,36,0.1);color:#fbbf24;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.78rem;transition:all 0.15s;"
                    onmouseover="this.style.background='rgba(251,191,36,0.22)';this.style.borderColor='rgba(251,191,36,0.6)'"
                    onmouseout="this.style.background='rgba(251,191,36,0.1)';this.style.borderColor='rgba(251,191,36,0.35)'">
                    <i class="fas fa-pen"></i>
                </button>
                <button title="Delete" onclick="openDeleteModal(${e.id},'${escQ(e.title)}')"
                    style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(239,68,68,0.35);background:rgba(239,68,68,0.1);color:#f87171;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.78rem;transition:all 0.15s;"
                    onmouseover="this.style.background='rgba(239,68,68,0.22)';this.style.borderColor='rgba(239,68,68,0.6)'"
                    onmouseout="this.style.background='rgba(239,68,68,0.1)';this.style.borderColor='rgba(239,68,68,0.35)'">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>`;
    return card;
}

function renderOngoingCards() {
    const grid   = document.getElementById('ongoingGrid');
    const events = EVENTS.filter(e => e.status === 'ongoing');
    document.getElementById('ongoingCount').textContent = `${events.length} events`;
    grid.innerHTML = '';
    if (events.length === 0) {
        grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:40px 20px;">
            <i class="fas fa-play-circle" style="font-size:2rem;color:rgba(52,211,153,0.2);display:block;margin-bottom:12px;"></i>
            <div style="font-size:0.84rem;color:var(--color-text-muted);">No ongoing events</div>
        </div>`;
        return;
    }
    events.forEach(e => grid.appendChild(buildEventCard(e)));
}

function renderUpcomingCards() {
    const grid   = document.getElementById('upcomingGrid');
    const events = EVENTS.filter(e => e.status === 'upcoming');
    document.getElementById('upcomingCount').textContent = `${events.length} events`;
    grid.innerHTML = '';
    if (events.length === 0) {
        grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:40px 20px;">
            <i class="fas fa-calendar-times" style="font-size:2rem;color:rgba(96,165,250,0.2);display:block;margin-bottom:12px;"></i>
            <div style="font-size:0.84rem;color:var(--color-text-muted);">No upcoming events</div>
            <p style="font-size:0.78rem;color:var(--color-text-muted);margin-top:6px;">Get started by creating your first event.</p>
            <button onclick="openCreateModal()" style="margin-top:12px;background:var(--gradient-primary);border:none;border-radius:9999px;padding:9px 22px;font-size:0.82rem;font-weight:700;color:#fff;font-family:var(--font-sans);cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                <i class="fas fa-plus"></i> Create Event
            </button>
        </div>`;
        return;
    }
    events.forEach(e => grid.appendChild(buildEventCard(e)));
}

// ── Render completed table ───────────────────────────────────
function renderCompletedTable() {
    const tbody     = document.getElementById('completedTableBody');
    const completed = EVENTS.filter(e => e.status === 'completed');

    document.getElementById('completedCount').textContent = `${completed.length} events`;
    tbody.innerHTML = '';

    if (completed.length === 0) {
        tbody.innerHTML = `
            <tr><td colspan="6" style="text-align:center;padding:40px;">
                <i class="fas fa-check-circle" style="font-size:1.8rem;color:rgba(52,211,153,0.2);display:block;margin-bottom:10px;"></i>
                <div style="font-size:0.84rem;color:var(--color-text-secondary);margin-bottom:4px;font-weight:600;">No completed events yet</div>
                <div style="font-size:0.78rem;color:var(--color-text-muted);">Events marked as Completed will appear here.</div>
            </td></tr>`;
        return;
    }

    completed.forEach(e => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><div class="ev-table-title">${e.title}</div><div class="ev-table-sub">${e.location}</div></td>
            <td>${e.date_label}</td>
            <td><span class="badge badge-secondary">${e.category}</span></td>
            <td>${e.registered_count}/${e.capacity}</td>
            <td>
                <span style="display:inline-flex;align-items:center;gap:5px;background:rgba(168,85,247,0.12);border:1px solid rgba(168,85,247,0.28);color:var(--color-purple-400);font-size:0.74rem;font-weight:700;padding:4px 10px;border-radius:9999px;white-space:nowrap;">
                    <i class="fas fa-bolt" style="font-size:0.65rem;"></i> +${e.points_reward} pts
                </span>
            </td>
            <td>
                <div style="display:flex;align-items:center;gap:6px;">
                    <button title="View registrants" onclick="openRegistrantsModal(${e.id},'${escQ(e.title)}','${e.status}')"
                        style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(96,165,250,0.35);background:rgba(96,165,250,0.1);color:#60a5fa;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.78rem;transition:all 0.15s;"
                        onmouseover="this.style.background='rgba(96,165,250,0.22)';this.style.borderColor='rgba(96,165,250,0.6)'"
                        onmouseout="this.style.background='rgba(96,165,250,0.1)';this.style.borderColor='rgba(96,165,250,0.35)'">
                        <i class="fas fa-users"></i>
                    </button>
                    <button title="Edit" onclick="openEditModal(${e.id})"
                        style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(251,191,36,0.35);background:rgba(251,191,36,0.1);color:#fbbf24;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.78rem;transition:all 0.15s;"
                        onmouseover="this.style.background='rgba(251,191,36,0.22)';this.style.borderColor='rgba(251,191,36,0.6)'"
                        onmouseout="this.style.background='rgba(251,191,36,0.1)';this.style.borderColor='rgba(251,191,36,0.35)'">
                        <i class="fas fa-pen"></i>
                    </button>
                    <button title="Delete" onclick="openDeleteModal(${e.id},'${escQ(e.title)}')"
                        style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(239,68,68,0.35);background:rgba(239,68,68,0.1);color:#f87171;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.78rem;transition:all 0.15s;"
                        onmouseover="this.style.background='rgba(239,68,68,0.22)';this.style.borderColor='rgba(239,68,68,0.6)'"
                        onmouseout="this.style.background='rgba(239,68,68,0.1)';this.style.borderColor='rgba(239,68,68,0.35)'">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>`;
        tbody.appendChild(row);
    });
}

function renderCancelledTable() {
    const tbody  = document.getElementById('cancelledTableBody');
    const events = EVENTS.filter(e => e.status === 'cancelled');
    document.getElementById('cancelledCount').textContent = `${events.length} events`;
    tbody.innerHTML = '';
    if (events.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:36px;">
            <i class="fas fa-ban" style="font-size:1.6rem;color:rgba(239,68,68,0.2);display:block;margin-bottom:8px;"></i>
            <div style="font-size:0.82rem;color:var(--color-text-secondary);font-weight:600;">No cancelled events</div>
        </td></tr>`;
        return;
    }
    events.forEach(e => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><div class="ev-table-title">${e.title}</div><div class="ev-table-sub">${e.location}</div></td>
            <td>${e.date_label}</td>
            <td><span class="badge badge-secondary">${e.category}</span></td>
            <td>${e.registered_count}/${e.capacity}</td>
            <td>
                <span style="display:inline-flex;align-items:center;gap:5px;background:rgba(168,85,247,0.12);border:1px solid rgba(168,85,247,0.28);color:var(--color-purple-400);font-size:0.74rem;font-weight:700;padding:4px 10px;border-radius:9999px;white-space:nowrap;">
                    <i class="fas fa-bolt" style="font-size:0.65rem;"></i> +${e.points_reward} pts
                </span>
            </td>
            <td>
                <div style="display:flex;align-items:center;gap:6px;">
                    <button title="View registrants" onclick="openRegistrantsModal(${e.id},'${escQ(e.title)}','${e.status}')"
                        style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(96,165,250,0.35);background:rgba(96,165,250,0.1);color:#60a5fa;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.78rem;transition:all 0.15s;"
                        onmouseover="this.style.background='rgba(96,165,250,0.22)';this.style.borderColor='rgba(96,165,250,0.6)')"
                        onmouseout="this.style.background='rgba(96,165,250,0.1)';this.style.borderColor='rgba(96,165,250,0.35)'">
                        <i class="fas fa-users"></i>
                    </button>
                    <button title="Edit" onclick="openEditModal(${e.id})"
                        style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(251,191,36,0.35);background:rgba(251,191,36,0.1);color:#fbbf24;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.78rem;transition:all 0.15s;"
                        onmouseover="this.style.background='rgba(251,191,36,0.22)';this.style.borderColor='rgba(251,191,36,0.6)'"
                        onmouseout="this.style.background='rgba(251,191,36,0.1)';this.style.borderColor='rgba(251,191,36,0.35)'">
                        <i class="fas fa-pen"></i>
                    </button>
                    <button title="Delete" onclick="openDeleteModal(${e.id},'${escQ(e.title)}')"
                        style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(239,68,68,0.35);background:rgba(239,68,68,0.1);color:#f87171;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.78rem;transition:all 0.15s;"
                        onmouseover="this.style.background='rgba(239,68,68,0.22)';this.style.borderColor='rgba(239,68,68,0.6)'"
                        onmouseout="this.style.background='rgba(239,68,68,0.1)';this.style.borderColor='rgba(239,68,68,0.35)'">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>`;
        tbody.appendChild(row);
    });
}

// ── Filter tabs ──────────────────────────────────────────────
document.querySelectorAll('.ev-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.ev-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');

        const type = tab.dataset.type;
        if (type === 'all') {
            activeFilter       = 'all';
            activeStatusFilter = 'all';
        } else if (type === 'status') {
            activeStatusFilter = tab.dataset.filter;
            activeFilter       = 'all';
        } else if (type === 'category') {
            activeFilter       = tab.dataset.filter;
            activeStatusFilter = 'all';
        }

        applyFilter();
    });
});

function applyFilter() {
    const q = document.getElementById('eventSearch').value.toLowerCase().trim();

    // Filter cards in ongoing and upcoming grids
    document.querySelectorAll('.ev-card').forEach(card => {
        const matchesCategory = activeCategoryFilter === 'all' || card.dataset.category === activeCategoryFilter;
        const matchesStatus   = activeStatusFilter === 'all' || card.dataset.status === activeStatusFilter;
        const title    = card.querySelector('.ev-card-title')?.textContent.toLowerCase() || '';
        const location = card.querySelector('.ev-meta-row:nth-child(3)')?.textContent.toLowerCase() || '';
        const category = card.dataset.category?.toLowerCase() || '';
        const matchesSearch = !q || title.includes(q) || location.includes(q) || category.includes(q);
        card.style.display = (matchesCategory && matchesStatus && matchesSearch) ? '' : 'none';
    });

    // Ongoing — hide section if status filter excludes it OR no cards visible
    const ongoingGrid  = document.getElementById('ongoingGrid');
    const ongoingLabel = ongoingGrid?.previousElementSibling;
    const ongoingVisible = (activeStatusFilter === 'all' || activeStatusFilter === 'ongoing')
        && [...(ongoingGrid?.querySelectorAll('.ev-card') || [])].some(c => c.style.display !== 'none');
    if (ongoingGrid)  ongoingGrid.style.display  = ongoingVisible ? '' : 'none';
    if (ongoingLabel) ongoingLabel.style.display = ongoingVisible ? '' : 'none';

    // Upcoming — hide section if status filter excludes it OR no cards visible
    const upcomingGrid  = document.getElementById('upcomingGrid');
    const upcomingLabel = upcomingGrid?.previousElementSibling;
    const upcomingVisible = (activeStatusFilter === 'all' || activeStatusFilter === 'upcoming')
        && [...(upcomingGrid?.querySelectorAll('.ev-card') || [])].some(c => c.style.display !== 'none');
    if (upcomingGrid)  upcomingGrid.style.display  = upcomingVisible ? '' : 'none';
    if (upcomingLabel) upcomingLabel.style.display = upcomingVisible ? '' : 'none';

    // Completed — table sections still use status filter only (no card visibility check)
    const completedWrap  = document.getElementById('completedTableBody')?.closest('.ev-table-wrap');
    const completedLabel = completedWrap?.previousElementSibling;
    const showCompleted  = activeStatusFilter === 'all' || activeStatusFilter === 'completed';
    if (completedWrap)  completedWrap.style.display  = showCompleted ? '' : 'none';
    if (completedLabel) completedLabel.style.display = showCompleted ? '' : 'none';

    // Cancelled — same
    const cancelledWrap  = document.getElementById('cancelledTableBody')?.closest('.ev-table-wrap');
    const cancelledLabel = cancelledWrap?.previousElementSibling;
    const showCancelled  = activeStatusFilter === 'all' || activeStatusFilter === 'cancelled';
    if (cancelledWrap)  cancelledWrap.style.display  = showCancelled ? '' : 'none';
    if (cancelledLabel) cancelledLabel.style.display = showCancelled ? '' : 'none';
}

let activeCategoryFilter = 'all';

function toggleCatDropdown() {
    const menu    = document.getElementById('catDropMenu');
    const chevron = document.getElementById('catDropChevron');
    const btn     = document.getElementById('catDropBtn');
    const isOpen  = menu.style.display !== 'none';
    menu.style.display = isOpen ? 'none' : 'block';
    chevron.style.transform = isOpen ? '' : 'rotate(180deg)';
    btn.style.background    = isOpen ? 'transparent' : 'rgba(255,255,255,0.05)';
}

function selectCategory(el, cat, label) {
    activeCategoryFilter = cat;
    document.querySelectorAll('.cat-opt').forEach(o => o.classList.remove('selected'));
    el.classList.add('selected');
    const btn = document.getElementById('catDropBtn');
    const lbl = document.getElementById('catDropLabel');
    lbl.textContent = label;
    btn.style.color       = cat === 'all' ? 'var(--color-text-muted)' : 'var(--color-purple-400)';
    btn.style.borderColor = cat === 'all' ? 'var(--color-border)'     : 'rgba(168,85,247,0.4)';
    btn.style.background  = cat === 'all' ? 'transparent'             : 'rgba(168,85,247,0.08)';
    toggleCatDropdown();
    applyFilter();
}

// Close dropdown on outside click
document.addEventListener('click', e => {
    const wrap = document.getElementById('catDropWrap');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('catDropMenu').style.display = 'none';
        document.getElementById('catDropChevron').style.transform = '';
    }
});

// ── Search ───────────────────────────────────────────────────
document.getElementById('eventSearch').addEventListener('input', applyFilter);

// ── Create modal ─────────────────────────────────────────────
function openCreateModal() {
    editingId = null;
    clearForm();
    document.querySelector('.ev-modal-title').innerHTML = '<i class="fas fa-calendar-plus"></i> Create New Event';
    document.querySelector('.btn-save').innerHTML       = '<i class="fas fa-check"></i> Create Event';
    document.getElementById('eventModal').classList.add('active');
}

// ── Edit modal ───────────────────────────────────────────────
async function openEditModal(id) {
    try {
        const res  = await fetch(`../api/events_api.php?id=${id}`);
        const data = await res.json();
        if (!data.success) { alert('Failed to load event.'); return; }

        const e = data.data;
        editingId = id;

        document.getElementById('fTitle').value     = e.title         || '';
        document.getElementById('fCategory').value  = e.category      || 'Workshop';
        document.getElementById('fDesc').value       = e.description   || '';
        document.getElementById('descCount').textContent = `${(e.description||'').length}/300`;
        // Reset calendar state first
        calStartDate = null;
        calEndDate = null;

        document.getElementById('fDateLabel').value = e.date_label || '';
        document.getElementById('fStartDate').value = e.start_date || '';
        document.getElementById('fEndDate').value   = e.end_date   || '';

        // Sync calendar visuals if dates exist
        if (e.start_date) calStartDate = new Date(e.start_date + 'T00:00:00');
        if (e.end_date)   calEndDate   = new Date(e.end_date   + 'T00:00:00');
        document.getElementById('fTimeLabel').value  = e.time_label    || '';
        document.getElementById('fLocation').value   = e.location      || '';
        document.getElementById('fOrganizer').value  = e.organizer     || '';
        document.getElementById('fCapacity').value   = e.capacity      || '';
        document.getElementById('fPoints').value     = e.points_reward || '';
        document.getElementById('fImage').value      = e.image         || '';
        setCancelToggle(e.status === 'cancelled');

        if (e.image) {
            document.getElementById('imagePreview').src                         = e.image.replace('assets2/','assets/');
            document.getElementById('imagePreviewWrap').style.display           = 'block';
            document.getElementById('imageUploadPlaceholder').style.display     = 'none';
            document.getElementById('imageFileName').textContent                = e.image.split('/').pop();
        } else {
            clearImageUpload();
        }

        document.querySelector('.ev-modal-title').innerHTML = '<i class="fas fa-pen"></i> Edit Event';
        document.querySelector('.btn-save').innerHTML       = '<i class="fas fa-check"></i> Save Changes';
        document.getElementById('eventModal').classList.add('active');

    } catch (err) {
        console.error('openEditModal error:', err);
        alert('Failed to load event data.');
    }
}

// ── Save (create or edit) ────────────────────────────────────
document.querySelector('.btn-save').addEventListener('click', async () => {
    // ── Force re-parse fDateLabel into fStartDate/fEndDate before saving ──
    const raw = document.getElementById('fDateLabel').value.trim();

    const single = raw.match(/^([A-Za-z]+)\s+(\d{1,2}),\s*(\d{4})$/);
    if (single) {
        const d = new Date(`${single[1]} ${single[2]}, ${single[3]}`);
        if (!isNaN(d)) {
            const fmt = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
            document.getElementById('fStartDate').value = fmt(d);
            document.getElementById('fEndDate').value   = fmt(d);
        }
    }

    const multiSameMonth = raw.match(/^([A-Za-z]+)\s+(\d{1,2})[–-](\d{1,2}),\s*(\d{4})$/);
    if (multiSameMonth) {
        const start = new Date(`${multiSameMonth[1]} ${multiSameMonth[2]}, ${multiSameMonth[4]}`);
        const end   = new Date(`${multiSameMonth[1]} ${multiSameMonth[3]}, ${multiSameMonth[4]}`);
        if (!isNaN(start) && !isNaN(end)) {
            const fmt = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
            document.getElementById('fStartDate').value = fmt(start);
            document.getElementById('fEndDate').value   = fmt(end);
        }
    }

    const crossMonth = raw.match(/^([A-Za-z]+)\s+(\d{1,2})\s*[–-]\s*([A-Za-z]+)\s+(\d{1,2}),\s*(\d{4})$/);
    if (crossMonth) {
        const start = new Date(`${crossMonth[1]} ${crossMonth[2]}, ${crossMonth[5]}`);
        const end   = new Date(`${crossMonth[3]} ${crossMonth[4]}, ${crossMonth[5]}`);
        if (!isNaN(start) && !isNaN(end)) {
            const fmt = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
            document.getElementById('fStartDate').value = fmt(start);
            document.getElementById('fEndDate').value   = fmt(end);
        }
    }

    const title = document.getElementById('fTitle').value.trim();
    if (!title)                                            { showValidationError('fTitle',    'Event title is required.');   return; }
    if (!document.getElementById('fDateLabel').value.trim()) { showValidationError('fDateLabel','Please select a date.');      return; }
    if (!document.getElementById('fLocation').value.trim())  { showValidationError('fLocation', 'Location is required.');      return; }

    const isEdit    = editingId !== null;
    const fileInput = document.getElementById('fImageFile');
    const hasFile   = fileInput.files.length > 0;
    const saveBtn   = document.querySelector('.btn-save');
    saveBtn.disabled  = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

    try {
        let res;
        if (hasFile) {
            const fd = new FormData();
            fd.append('title',         document.getElementById('fTitle').value.trim());
            fd.append('category',      document.getElementById('fCategory').value);
            fd.append('description',   document.getElementById('fDesc').value.trim());
            fd.append('date_label',    document.getElementById('fDateLabel').value.trim());
            fd.append('time_label',    document.getElementById('fTimeLabel').value.trim());
            fd.append('location',      document.getElementById('fLocation').value.trim());
            fd.append('organizer',     document.getElementById('fOrganizer').value.trim());
            fd.append('capacity',      document.getElementById('fCapacity').value || 0);
            fd.append('points_reward', document.getElementById('fPoints').value   || 0);
            fd.append('status',     document.getElementById('fStatus').value);
            fd.append('start_date', document.getElementById('fStartDate').value);
            fd.append('end_date',   document.getElementById('fEndDate').value);
            fd.append('end_time', document.getElementById('fEndTime').value || '');
            fd.append('image_upload', fileInput.files[0]);
            fd.append('_method', isEdit ? 'PUT' : 'POST');
            if (isEdit) fd.append('id', editingId);
            res = await fetch('../api/events_api.php', { method:'POST', body:fd });
        } else {
            const payload = {
                title:         document.getElementById('fTitle').value.trim(),
                category:      document.getElementById('fCategory').value,
                description:   document.getElementById('fDesc').value.trim(),
                date_label:    document.getElementById('fDateLabel').value.trim(),
                time_label:    document.getElementById('fTimeLabel').value.trim(),
                location:      document.getElementById('fLocation').value.trim(),
                organizer:     document.getElementById('fOrganizer').value.trim(),
                capacity:      parseInt(document.getElementById('fCapacity').value)  || 0,
                points_reward: parseInt(document.getElementById('fPoints').value)    || 0,
                image:         document.getElementById('fImage').value.trim(),
                status:        document.getElementById('fStatus').value,
                start_date:    document.getElementById('fStartDate').value,
                end_date:      document.getElementById('fEndDate').value,
                end_time:      document.getElementById('fEndTime').value || null,
            };
            if (isEdit) payload.id = editingId;
            res = await fetch('../api/events_api.php', { method:isEdit?'PUT':'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
        }

        const data = await res.json();
        if (data.success) {
            formDirty = false;
            closeModal();
            await loadEvents();
            showToast(isEdit ? 'Event updated! ✅' : 'Event created! ✅', data.message || '');
        } else {
            alert(data.message || 'Something went wrong.');
        }
    } catch (err) {
        console.error('Save error:', err);
        alert('Network error. Please try again.');
    } finally {
        saveBtn.disabled  = false;
        saveBtn.innerHTML = isEdit ? '<i class="fas fa-check"></i> Save Changes' : '<i class="fas fa-check"></i> Create Event';
    }
});

// ── Quick status change ──────────────────────────────────────
async function quickChangeStatus(id, status, selectEl) {
    selectEl.className = `ev-status-select ${status}`;
    // Update arrow color to match
    const arrowColors = { upcoming:'#60a5fa', ongoing:'#34d399', completed:'#c084fc', cancelled:'#f87171' };
    selectEl.closest('.ev-status-select-wrap').style.setProperty('--arrow-color', arrowColors[status] || 'var(--color-text-muted)');
    try {
        const res  = await fetch('../api/events_api.php', { method:'PATCH', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id,status}) });
        const data = await res.json();
        if (data.success) { showToast('Status updated ✅', `Event moved to ${capitalize(status)}.`); await loadEvents(); }
        else              { showToast('Failed', data.message || 'Could not update status.'); await loadEvents(); }
    } catch (err) {
        console.error('quickChangeStatus error:', err);
        showToast('Error', 'Something went wrong.');
        await loadEvents();
    }
}

// ── Delete modal ─────────────────────────────────────────────
function openDeleteModal(id, title) {
    deletingId = id;
    document.getElementById('deleteEventTitle').textContent = title;
    document.getElementById('deleteModal').classList.add('active');
}

function closeDeleteModal() {
    deletingId = null;
    document.getElementById('deleteModal').classList.remove('active');
}

document.getElementById('confirmDeleteBtn').addEventListener('click', async () => {
    if (!deletingId) return;
    const btn = document.getElementById('confirmDeleteBtn');
    btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting…';
    try {
        const res  = await fetch('../api/events_api.php', { method:'DELETE', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id:deletingId}) });
        const data = await res.json();
        if (data.success) { closeDeleteModal(); await loadEvents(); showToast('Event deleted. 🗑️',''); }
        else               alert(data.message || 'Delete failed.');
    } catch (err) {
        console.error('Delete error:', err);
        alert('Network error. Please try again.');
    } finally {
        btn.disabled = false; btn.innerHTML = '<i class="fas fa-trash"></i> Yes, Delete';
    }
});

// ── Registrants modal ────────────────────────────────────────
let currentEventId     = null;
let currentEventStatus = null;

async function openRegistrantsModal(eventId, title, status) {
    currentEventId     = eventId;
    currentEventStatus = status || 'upcoming';

    document.getElementById('registrantsModalTitle').textContent = title;
    document.getElementById('registrantsCount').textContent      = '';
    document.getElementById('registrantsTableBody').innerHTML    =
        `<tr><td colspan="5" style="text-align:center;padding:32px;color:var(--color-text-muted);"><i class="fas fa-spinner fa-spin" style="margin-right:8px;"></i>Loading...</td></tr>`;

    const searchInput = document.getElementById('registrantsSearch');
    if (searchInput) searchInput.value = '';

    const awardBtn = document.getElementById('btnAwardPoints');
    if (currentEventStatus === 'completed') {
        awardBtn.style.display    = 'flex';
        awardBtn.disabled         = false;
        awardBtn.innerHTML        = '<i class="fas fa-bolt"></i> Award points to attendees';
        awardBtn.style.background = 'var(--gradient-primary)';
        awardBtn.style.border     = 'none';
        awardBtn.style.color      = '#fff';
        awardBtn.style.boxShadow  = '0 4px 16px rgba(168,85,247,0.3)';
    } else {
        awardBtn.style.display = 'none';
    }

    document.getElementById('registrantsModal').classList.add('active');

    try {
        const res   = await fetch(`../api/registrants_api.php?event_id=${eventId}`);
        const data  = await res.json();
        const tbody = document.getElementById('registrantsTableBody');

        if (!data.success || data.data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;padding:32px;color:var(--color-text-muted);">No registrants yet.</td></tr>`;
            document.getElementById('registrantsCount').textContent = '0';
            return;
        }

        document.getElementById('registrantsCount').textContent = data.data.length;

        // ── Auto-disable award button if all attended members already awarded ──
        if (currentEventStatus === 'completed') {
            const attended   = data.data.filter(r => r.attended);
            const allAwarded = attended.length > 0 && attended.every(r => r.points_awarded == 1);
            if (allAwarded) {
                awardBtn.disabled         = true;
                awardBtn.innerHTML        = '<i class="fas fa-check"></i> Points awarded';
                awardBtn.style.background = 'rgba(52,211,153,0.15)';
                awardBtn.style.border     = '1px solid rgba(52,211,153,0.4)';
                awardBtn.style.color      = '#34d399';
                awardBtn.style.boxShadow  = 'none';
            }
        }

        tbody.innerHTML = data.data.map((r, i) => `
            <tr id="reg-row-${r.id}" class="${r.attended ? 'att-row-attended' : ''}">
                <td style="color:var(--color-text-muted);font-size:0.78rem;">${i + 1}</td>
                <td class="att-name" style="font-weight:${r.attended?'600':'400'};color:${r.attended?'var(--color-text-primary)':'var(--color-text-secondary)'};">${r.name}</td>
                <td style="font-size:0.78rem;color:var(--color-text-muted);">${r.email}</td>
                <td style="font-size:0.78rem;color:var(--color-text-muted);">${new Date(r.registered_at).toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'})}</td>
                <td style="text-align:center;">
                    <input type="checkbox" class="att-check" data-reg-id="${r.id}" data-user-id="${r.user_id}"
                           ${r.attended?'checked':''} onchange="toggleRowHighlight(this)">
                </td>
            </tr>`).join('');

    } catch (err) {
        console.error('Registrants error:', err);
        document.getElementById('registrantsTableBody').innerHTML =
            `<tr><td colspan="5" style="text-align:center;padding:32px;color:#f87171;"><i class="fas fa-exclamation-triangle" style="margin-right:8px;"></i>Failed to load registrants.</td></tr>`;
    }
}

function closeRegistrantsModal() {
    document.getElementById('registrantsModal').classList.remove('active');
    currentEventId = null; currentEventStatus = null;
}

function toggleRowHighlight(checkbox) {
    const row      = checkbox.closest('tr');
    const nameCell = row.querySelector('.att-name') || row.cells[1];
    if (checkbox.checked) {
        row.classList.add('att-row-attended');
        if (nameCell) { nameCell.style.fontWeight = '600'; nameCell.style.color = 'var(--color-text-primary)'; }
    } else {
        row.classList.remove('att-row-attended');
        if (nameCell) { nameCell.style.fontWeight = '400'; nameCell.style.color = 'var(--color-text-secondary)'; }
    }
}

function markAllPresent()  { document.querySelectorAll('.att-check').forEach(cb => { cb.checked = true;  toggleRowHighlight(cb); }); }
function clearAllPresent() { document.querySelectorAll('.att-check').forEach(cb => { cb.checked = false; toggleRowHighlight(cb); }); }

async function saveAttendance(eventId) {
    const checkboxes = document.querySelectorAll('.att-check');
    if (!checkboxes.length) return;

    const attendees = [];
    checkboxes.forEach(cb => attendees.push({ reg_id: cb.dataset.regId, attended: cb.checked ? 1 : 0 }));

    const btn = document.getElementById('btnSaveAttendance');
    btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

    try {
        const res  = await fetch('../api/attendance_api.php', {method: 'POST',headers: {'Content-Type': 'application/json'},body: JSON.stringify({event_id: eventId,attendees: attendees})});
        const data = await res.json();
        if (data.success) {
            showToast('Attendance saved ✅', `${data.attended_count} member(s) marked as attended.`);
            if (currentEventStatus === 'completed') document.getElementById('btnAwardPoints').style.display = 'flex';
        } else {
            showToast('Error', data.message || 'Failed to save attendance.');
        }
    } catch (err) {
        console.error('saveAttendance error:', err);
        showToast('Error', 'Something went wrong. Please try again.');
    } finally {
        btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save attendance';
    }
}

async function awardPoints() {
    const btn = document.getElementById('btnAwardPoints');
    btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Awarding…';
    try {
        const res = await fetch('award_points.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({event_id:currentEventId}) });
        const data = await res.json();
        if (data.success) {
            showToast('Points awarded! 🎉', data.message);
            btn.innerHTML            = '<i class="fas fa-check"></i> Points awarded';
            btn.style.background     = 'rgba(52,211,153,0.15)';
            btn.style.border         = '1px solid rgba(52,211,153,0.4)';
            btn.style.color          = '#34d399';
            btn.style.boxShadow      = 'none';
        } else {
            showToast('Error', data.message || 'Failed to award points.');
            btn.disabled  = false;
            btn.innerHTML = '<i class="fas fa-bolt"></i> Award points to attendees';
        }
    } catch (err) {
        console.error('awardPoints error:', err);
        showToast('Error', 'Something went wrong. Please try again.');
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-bolt"></i> Award points to attendees';
    }
}

function printSignInSheet() {
    if (currentEventId) window.open(`print-registrants.php?event_id=${currentEventId}`, '_blank');
}

function filterRegistrants(query) {
    const q = query.toLowerCase().trim();
    document.querySelectorAll('#registrantsTableBody tr').forEach(row => {
        if (row.cells.length < 3) return;
        const name  = row.cells[1].textContent.toLowerCase();
        const email = row.cells[2].textContent.toLowerCase();
        row.style.display = (!q || name.includes(q) || email.includes(q)) ? '' : 'none';
    });
}

function exportCSV() {
    const rows  = document.querySelectorAll('#registrantsTableBody tr');
    const event = document.getElementById('registrantsModalTitle').textContent.trim();
    const lines = [['#','Name','Email','Registered','Attended']];
    rows.forEach(row => {
        if (row.cells.length < 5) return;
        const attended = row.querySelector('.att-check')?.checked ? 'Yes' : 'No';
        if (row.cells[1].textContent.trim()) lines.push([row.cells[0].textContent.trim(), row.cells[1].textContent.trim(), row.cells[2].textContent.trim(), row.cells[3].textContent.trim(), attended]);
    });
    const csv  = lines.map(r => r.map(c => `"${c.replace(/"/g,'""')}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type:'text/csv' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href = url; a.download = `registrants-${event.replace(/[^a-z0-9]/gi,'-').toLowerCase()}.csv`;
    a.click(); URL.revokeObjectURL(url);
}

document.getElementById('fDateLabel').addEventListener('input', function () {
    const raw = this.value.trim();

    // Try single-day: "April 22, 2026"
    const single = raw.match(/^([A-Za-z]+)\s+(\d{1,2}),\s*(\d{4})$/);
    if (single) {
        const d = new Date(`${single[1]} ${single[2]}, ${single[3]}`);
        if (!isNaN(d)) {
            const fmt = d.toISOString().split('T')[0];
            document.getElementById('fStartDate').value = fmt;
            document.getElementById('fEndDate').value   = fmt;
        }
        return;
    }

    // Try multi-day same month: "March 15–17, 2026"
    const multi = raw.match(/^([A-Za-z]+)\s+(\d{1,2})[–-](\d{1,2}),\s*(\d{4})$/);
    if (multi) {
        const start = new Date(`${multi[1]} ${multi[2]}, ${multi[4]}`);
        const end   = new Date(`${multi[1]} ${multi[3]}, ${multi[4]}`);
        if (!isNaN(start) && !isNaN(end)) {
            document.getElementById('fStartDate').value = start.toISOString().split('T')[0];
            document.getElementById('fEndDate').value   = end.toISOString().split('T')[0];
        }
        return;
    }

    // Try multi-day different months: "Mar 15 – Apr 3, 2026"
    const crossMonth = raw.match(/^([A-Za-z]+)\s+(\d{1,2})\s*[–-]\s*([A-Za-z]+)\s+(\d{1,2}),\s*(\d{4})$/);
    if (crossMonth) {
        const start = new Date(`${crossMonth[1]} ${crossMonth[2]}, ${crossMonth[5]}`);
        const end   = new Date(`${crossMonth[3]} ${crossMonth[4]}, ${crossMonth[5]}`);
        if (!isNaN(start) && !isNaN(end)) {
            document.getElementById('fStartDate').value = start.toISOString().split('T')[0];
            document.getElementById('fEndDate').value   = end.toISOString().split('T')[0];
        }
        return;
    }

    // If nothing matched, clear the hidden fields
    document.getElementById('fStartDate').value = '';
    document.getElementById('fEndDate').value   = '';
});

// ── Image upload ─────────────────────────────────────────────
function handleImageSelect(input) {
    const file = input.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) { showToast('File too large','Image must be under 2MB.'); input.value = ''; return; }
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('imagePreview').src                     = e.target.result;
        document.getElementById('imagePreviewWrap').style.display       = 'block';
        document.getElementById('imageUploadPlaceholder').style.display = 'none';
        document.getElementById('imageFileName').textContent            = file.name;
    };
    reader.readAsDataURL(file);
}

function clearImageUpload() {
    document.getElementById('fImageFile').value                     = '';
    document.getElementById('fImage').value                         = '';
    document.getElementById('imagePreview').src                     = '';
    document.getElementById('imagePreviewWrap').style.display       = 'none';
    document.getElementById('imageUploadPlaceholder').style.display = 'block';
    document.getElementById('imageFileName').textContent            = '';
}

// ── Description character counter ────────────────────────────
document.getElementById('fDesc').addEventListener('input', function() {
    const count   = this.value.length;
    const counter = document.getElementById('descCount');
    counter.textContent = `${count}/300`;
    counter.style.color = count >= 280 ? '#f87171' : count >= 240 ? '#f59e0b' : 'var(--color-text-muted)';
});

// ── Modal helpers ────────────────────────────────────────────
function closeModal() {
    if (formDirty && !confirm('You have unsaved changes. Are you sure you want to close?')) return;
    document.getElementById('eventModal').classList.remove('active');
    editingId = null; formDirty = false;
    clearForm();
}

function clearForm() {
    ['fTitle','fDesc','fDateLabel','fTimeLabel','fLocation','fOrganizer','fCapacity','fPoints','fImage','fStartDate','fEndDate']
    .forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    document.getElementById('fCategory').value      = 'Workshop';
    setCancelToggle(false);
    document.getElementById('descCount').textContent = '0/300';
    clearImageUpload();
    clearDate();
    clearTime();
}

document.getElementById('eventModal').addEventListener('input',  () => formDirty = true);
document.getElementById('eventModal').addEventListener('change', () => formDirty = true);
document.getElementById('eventModal').addEventListener('click',  function(e) { if (e.target === this) closeModal(); });
document.getElementById('deleteModal').addEventListener('click', function(e) { if (e.target === this) closeDeleteModal(); });
document.getElementById('registrantsModal').addEventListener('click', function(e) { if (e.target === this) closeRegistrantsModal(); });

// ── Toast ────────────────────────────────────────────────────
function showToast(title, desc) {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = 'position:fixed;bottom:24px;right:20px;z-index:99999;display:flex;flex-direction:column;gap:8px;max-width:calc(100vw - 40px);';
        document.body.appendChild(container);
    }
    const t = document.createElement('div');
    t.style.cssText = 'background:var(--color-bg-elevated);border:1px solid rgba(168,85,247,0.3);border-radius:12px;padding:12px 16px;min-width:220px;box-shadow:0 8px 32px rgba(0,0,0,0.4);';
    t.innerHTML = `<div style="font-weight:700;font-size:0.84rem;color:var(--color-text-primary);margin-bottom:2px;">${title}</div><div style="font-size:0.78rem;color:var(--color-text-secondary);">${desc}</div>`;
    container.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity 0.4s'; setTimeout(() => t.remove(), 400); }, 3000);
}

// ── Cancel toggle ─────────────────────────────────────────────
function setCancelToggle(cancelled) {
    const toggle = document.getElementById('cancelToggle');
    const thumb  = document.getElementById('cancelToggleThumb');
    const label  = document.getElementById('cancelToggleLabel');
    const hidden = document.getElementById('fStatus');
    if (cancelled) {
        toggle.style.background   = 'rgba(239,68,68,0.2)';
        toggle.style.borderColor  = 'rgba(239,68,68,0.5)';
        thumb.style.background    = '#f87171';
        thumb.style.left          = '20px';
        label.style.color         = '#f87171';
        label.textContent         = 'Cancelled';
        hidden.value              = 'cancelled';
    } else {
        toggle.style.background   = 'var(--color-surface)';
        toggle.style.borderColor  = 'var(--color-border)';
        thumb.style.background    = 'var(--color-text-muted)';
        thumb.style.left          = '2px';
        label.style.color         = 'var(--color-text-muted)';
        label.textContent         = 'Mark as Cancelled';
        hidden.value              = 'upcoming'; // API's resolveStatus will correct this
    }
}

function toggleCancelStatus() {
    const current = document.getElementById('fStatus').value;
    setCancelToggle(current !== 'cancelled');
}

// ── Helpers ──────────────────────────────────────────────────
function capitalize(str) { return str ? str.charAt(0).toUpperCase() + str.slice(1) : ''; }
function escQ(str)       { return (str || '').replace(/'/g,"\\'").replace(/"/g,'&quot;'); }

// ── Init ─────────────────────────────────────────────────────
loadEvents();

</script>
</body>
</html>