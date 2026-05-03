<!DOCTYPE html>
<?php
require_once __DIR__ . '/auth_guard.php';
?>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin – Vote Manager · Synctax</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
 <link rel="stylesheet" href="admin-styles.css">
  <?php
    $csrf  = htmlspecialchars($_SESSION['csrf_token']  ?? '', ENT_QUOTES, 'UTF-8');
    $role  = htmlspecialchars($_SESSION['member_role'] ?? '', ENT_QUOTES, 'UTF-8');
    $name  = htmlspecialchars($_SESSION['member_name'] ?? '', ENT_QUOTES, 'UTF-8');
    $avatar = htmlspecialchars($_SESSION['member_avatar'] ?? '', ENT_QUOTES, 'UTF-8');
  ?>
  <meta name="csrf-token"  content="<?= $csrf ?>">
  <meta name="member-role" content="<?= $role ?>">
  <meta name="member-name" content="<?= $name ?>">
  <!-- ADDED: avatar path for JS sidebar/header init -->
  <meta name="member-avatar" content="<?= $avatar ?>">
 
<style>
  /* ── Close Button ── */
  .modal-xbtn {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: var(--color-text-muted);
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.2s, color 0.2s, border-color 0.2s, box-shadow 0.2s;
    font-size: 0.85rem;
    flex-shrink: 0;
  }

  .modal-xbtn:hover {
    background: rgba(168, 85, 247, 0.15);
    border-color: rgba(168, 85, 247, 0.4);
    color: var(--color-purple-400);
    box-shadow: 0 0 10px rgba(168, 85, 247, 0.2);
  }

  /* ── White Calendar Icon ── */
  input[type="date"]::-webkit-calendar-picker-indicator,
  input[type="time"]::-webkit-calendar-picker-indicator {
    filter: invert(1) brightness(2);
    cursor: pointer;
    opacity: 0.7;
    transition: opacity 0.2s;
  }

  input[type="date"]::-webkit-calendar-picker-indicator:hover,
  input[type="time"]::-webkit-calendar-picker-indicator:hover {
    opacity: 1;
  }

  .modal-footer {
    border-top: none !important;
  }
  .modal-head-title span {
    margin-left: 8px;
  }
  /* Hide native number input spinner */
  input[type="number"]::-webkit-inner-spin-button,
  input[type="number"]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    appearance: none;
    margin: 0;
  }

  input[type="number"] {
    -moz-appearance: textfield;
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
            <button class="btn-menu-toggle" id="menuToggle" aria-label="Toggle sidebar">
                <i class="fas fa-chevron-left toggle-arrow"></i>
            </button>
            <button class="btn-sidebar-hamburger" id="sidebarHamburger" aria-label="Expand sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <button class="btn-sidebar-close" id="sidebarClose" aria-label="Close sidebar">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="user-badge">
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
            <li class="nav-item"><a class="nav-link" href="index.php" data-label="Dashboard"><i class="fas fa-chart-line"></i><span class="nav-text">Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-members.php" data-label="Members"><i class="fas fa-users"></i><span class="nav-text">Manage Members</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-events.php" data-label="Events"><i class="fas fa-calendar-alt"></i><span class="nav-text">Manage Events</span></a></li>
            <li class="nav-item"><a class="nav-link" href="manage-announcements.php" data-label="Announcements"><i class="fas fa-bullhorn"></i><span class="nav-text">Manage Announcements</span></a></li>
            <li class="nav-item"><a class="nav-link active" href="manage-voting.php" data-label="Voting"><i class="fas fa-vote-yea"></i><span class="nav-text">Manage Voting</span></a></li>
            <li class="nav-item"><a class="nav-link" href="assign-points.php" data-label="Points"><i class="fas fa-star"></i><span class="nav-text">Assign Points</span></a></li>
            <li class="nav-item"><a class="nav-link" href="profile.php" data-label="Profile"><i class="fas fa-user-circle"></i><span class="nav-text">Profile</span></a></li>
        </ul>

        <div class="sidebar-footer">
            <button class="btn-logout" id="logoutBtn">
                <i class="fas fa-sign-out-alt"></i>
                <span class="nav-text logout-text">Logout</span>
            </button>
        </div>

    </nav>

  <!-- ══ MAIN ══ -->
  <div class="main-wrapper" id="mainWrapper">
    <header class="top-header">
            <button class="btn-menu-toggle-mobile" id="mobileMenuToggle" aria-label="Open sidebar"><i class="fas fa-bars"></i></button>
            <div class="header-left-group">
                <div class="header-tagline-block">
                    <div class="logo-img-wrap"><img src="assets/image/logo1.png" alt="Logo" onerror="this.style.display='none'"></div>
                    <span class="header-tagline-label">Synctax Society</span>
                    <span class="header-tagline">Admin Panel</span>
                </div>
            </div>
            <div class="header-user">
                <div class="s-avatar" id="headerAvatar">
                    <img class="av-photo" id="headerAvatarImg" src="" alt="Profile picture"
                        onerror="this.style.display='none';document.getElementById('headerAvatarIni').style.display='flex';">
                    <span class="av-ini" id="headerAvatarIni"></span>
                </div>
                <span class="header-username"></span>
            </div>
        </header>

    <div class="main-content">

      <!-- PAGE HEADER -->
      <div class="page-header">
        <h1>Vote Management</h1>
        <p>Create elections, manage candidates, control live voting results, and manage active polls.</p>
      </div>

      <!-- ADMIN TABS -->
      <div class="admin-tabs">
        <button class="admin-tab active"  id="tab-elections"  onclick="switchTab('elections')"><i class="fas fa-list-check"></i><span>Elections</span></button>
        <button class="admin-tab"         id="tab-candidates" onclick="switchTab('candidates')"><i class="fas fa-user-plus"></i><span>Candidates</span></button>
        <button class="admin-tab"         id="tab-results"    onclick="switchTab('results')"><i class="fas fa-chart-bar"></i><span>Results</span></button>
        <button class="admin-tab"         id="tab-polls"      onclick="switchTab('polls')"><i class="fas fa-square-poll-horizontal"></i><span>Polls</span></button>
        <button class="admin-tab"         id="tab-vstatus"    onclick="switchTab('vstatus')"><i class="fas fa-users-viewfinder"></i><span>Voting Status</span></button>
      </div>

      <!-- ══ PANEL: ELECTIONS ══ -->
      <div class="admin-panel active" id="panel-elections">
        <div class="ov-row">
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(0,229,160,.1);color:#00e5a0"><i class="fas fa-circle-check"></i></div>
            <div class="ov-label">Active Elections</div>
            <div class="ov-value green" id="ov-active"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(168,85,247,.1);color:var(--color-purple-400)"><i class="fas fa-users"></i></div>
            <div class="ov-label">Total Candidates</div>
            <div class="ov-value" id="ov-cands"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(96,165,250,.1);color:#60a5fa"><i class="fas fa-check-to-slot"></i></div>
            <div class="ov-label">Total Votes Cast</div>
            <div class="ov-value blue" id="ov-votes"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(245,158,11,.1);color:#f59e0b"><i class="fas fa-percent"></i></div>
            <div class="ov-label">Participation</div>
            <div class="ov-value amber" id="ov-part"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
        </div>
        <div class="a-card">
          <div class="a-card-head">
            <div class="a-card-title"><i class="fas fa-list-check"></i> All Elections</div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <div class="search-wrap"><i class="fas fa-search"></i><input type="text" placeholder="Search elections…" oninput="filterRows(this,'tb-elections')"></div>
              <button class="btn-primary-glow" style="padding:8px 16px;font-size:.82rem" onclick="openCreateElection()"><i class="fas fa-plus"></i> New Election</button>
            </div>
          </div>
          <div class="a-card-body flush"><div style="overflow-x:auto">
            <table class="a-table">
              <thead><tr><th>Election</th><th>Date Range</th><th>Positions</th><th>Votes</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody id="tb-elections"></tbody>
            </table>
          </div></div>
        </div>
      </div>

      <!-- ══ PANEL: CANDIDATES ══ -->
      <div class="admin-panel" id="panel-candidates">
        <div class="a-card">
          <div class="a-card-head">
            <div class="a-card-title"><i class="fas fa-user-plus"></i> All Candidates</div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <div class="search-wrap"><i class="fas fa-search"></i><input type="text" placeholder="Search candidates…" oninput="filterRows(this,'tb-candidates')"></div>
              <select class="f-sel" id="filter-elec" onchange="renderCandidates()" style="width:auto;padding:8px 12px;font-size:.82rem"><option value="">All Elections</option></select>
              <button class="btn-primary-glow" style="padding:8px 16px;font-size:.82rem" onclick="openAddCandidate()"><i class="fas fa-plus"></i> Add Candidate</button>
            </div>
          </div>
          <div class="a-card-body flush"><div style="overflow-x:auto">
            <table class="a-table">
              <thead><tr><th>Candidate</th><th>Position</th><th>Election</th><th>Platform</th><th>Actions</th></tr></thead>
              <tbody id="tb-candidates"></tbody>
            </table>
          </div></div>
        </div>
      </div>

      <!-- ══ PANEL: RESULTS ══ -->
      <div class="admin-panel" id="panel-results">
        <div class="a-card">

          <!-- Header: title + dropdown + button -->
          <div class="a-card-head" style="flex-wrap:wrap;gap:10px">
            <div class="a-card-title"><i class="fas fa-chart-bar"></i> Live Results</div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-left:auto">
              <select class="f-sel" id="rs-elec-sel" onchange="renderResults()" style="width:auto;padding:8px 14px;font-size:.82rem"></select>
              <button class="btn-primary-glow" style="padding:8px 16px;font-size:.82rem" onclick="openEditCounts()"><i class="fas fa-pen-to-square"></i> Edit Vote Counts</button>
            </div>
          </div>

          <!-- Stats strip: always visible, shows spinners until election selected -->
          <div id="rs-stats-strip" style="display:grid;grid-template-columns:repeat(4,1fr);border-top:1px solid var(--color-border);border-bottom:1px solid var(--color-border)">
            <div style="padding:14px 20px;border-right:1px solid var(--color-border)">
              <div style="font-size:.65rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--color-text-muted);margin-bottom:5px">Total Votes</div>
              <div id="rs-total" style="font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:var(--color-text-primary);line-height:1"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
            </div>
            <div style="padding:14px 20px;border-right:1px solid var(--color-border)">
              <div style="font-size:.65rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--color-text-muted);margin-bottom:5px">Participation</div>
              <div id="rs-part" style="font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:var(--accent-green);line-height:1"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
            </div>
            <div style="padding:14px 20px;border-right:1px solid var(--color-border)">
              <div style="font-size:.65rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--color-text-muted);margin-bottom:5px">Time Remaining</div>
              <div id="rs-time" style="font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:#60a5fa;line-height:1"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
            </div>
            <div style="padding:14px 20px">
              <div style="font-size:.65rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--color-text-muted);margin-bottom:5px">Status</div>
              <div id="rs-status" style="font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:var(--color-text-primary);line-height:1"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
            </div>
          </div>

          <!-- Position accordion groups — hidden until election selected -->
          <div id="rs-grid" style="padding:16px;display:flex;flex-direction:column;gap:10px">
            <div style="text-align:center;padding:32px;color:var(--color-text-muted);font-size:.85rem">
              <i class="fas fa-hand-pointer" style="display:block;font-size:1.4rem;margin-bottom:10px;opacity:.3"></i>
              Select an election above to view live results.
            </div>
          </div>

        </div>
      </div>

      <!-- ══ PANEL: POLLS ══ -->
      <div class="admin-panel" id="panel-polls">
        <div class="ov-row" style="margin-bottom:20px">
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(0,229,160,.1);color:#00e5a0"><i class="fas fa-square-poll-horizontal"></i></div>
            <div class="ov-label">Active Polls</div>
            <div class="ov-value green" id="poll-ov-active"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(96,165,250,.1);color:#60a5fa"><i class="fas fa-circle-check"></i></div>
            <div class="ov-label">Total Responses</div>
            <div class="ov-value blue" id="poll-ov-responses"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(168,85,247,.1);color:var(--color-purple-400)"><i class="fas fa-users"></i></div>
            <div class="ov-label">Unique Voters</div>
            <div class="ov-value" id="poll-ov-unique"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(245,158,11,.1);color:#f59e0b"><i class="fas fa-archive"></i></div>
            <div class="ov-label">Archived Polls</div>
            <div class="ov-value amber" id="poll-ov-archived"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
        </div>
        <div class="a-card">
          <div class="a-card-head">
            <div class="a-card-title"><i class="fas fa-square-poll-horizontal"></i> All Polls</div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <div class="search-wrap"><i class="fas fa-search"></i><input type="text" placeholder="Search polls…" oninput="filterRows(this,'tb-polls')"></div>
              <select class="f-sel" id="filter-poll-status" onchange="renderPolls()" style="width:auto;padding:8px 12px;font-size:.82rem">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="draft">Draft</option>
                <option value="archived">Archived</option>
              </select>
              <button class="btn-primary-glow" style="padding:8px 16px;font-size:.82rem" onclick="openCreatePoll()"><i class="fas fa-plus"></i> New Poll</button>
            </div>
          </div>
          <div class="a-card-body flush"><div style="overflow-x:auto">
            <table class="a-table">
              <thead><tr><th>Poll Question</th><th>Options</th><th>Responses</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody id="tb-polls"></tbody>
            </table>
          </div></div>
        </div>
        <div class="a-card" id="poll-results-card" style="display:none">
          <div class="a-card-head">
            <div class="a-card-title"><i class="fas fa-chart-pie"></i> Poll Results: <span id="poll-results-title" style="color:var(--color-text-secondary);font-weight:500"></span></div>
            <button class="btn-ghost" style="padding:7px 14px;font-size:.8rem" onclick="closePollResults()"><i class="fas fa-xmark"></i> Close</button>
          </div>
          <div class="a-card-body" id="poll-results-body"></div>
        </div>
      </div>

      <!-- ══ PANEL: VOTING STATUS ══ -->
      <div class="admin-panel" id="panel-vstatus">
        <div class="ov-row" style="margin-bottom:20px">
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(0,229,160,.1);color:#00e5a0"><i class="fas fa-circle-check"></i></div>
            <div class="ov-label">Voted</div>
            <div class="ov-value green" id="vs-ov-voted"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(255,77,106,.1);color:#ff4d6a"><i class="fas fa-circle-xmark"></i></div>
            <div class="ov-label">Not Yet Voted</div>
            <div class="ov-value" style="color:#ff4d6a" id="vs-ov-pending"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(245,158,11,.1);color:#f59e0b"><i class="fas fa-percent"></i></div>
            <div class="ov-label">Participation Rate</div>
            <div class="ov-value amber" id="vs-ov-rate"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
          <div class="ov-card">
            <div class="ov-icon" style="background:rgba(96,165,250,.1);color:#60a5fa"><i class="fas fa-users"></i></div>
            <div class="ov-label">Total Members</div>
            <div class="ov-value blue" id="vs-ov-total"><i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i></div>
          </div>
        </div>

        <div class="a-card" style="margin-bottom:20px">
          <div class="a-card-body" style="padding:18px 20px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
              <span style="font-size:.82rem;font-weight:700;color:var(--color-text-secondary);letter-spacing:.04em;text-transform:uppercase">Overall Participation</span>
              <span style="font-family:var(--font-display);font-size:1.1rem;font-weight:700;color:var(--accent-green)" id="vs-pct-label">—</span>
            </div>
            <div class="vs-progress-track">
              <div class="vs-progress-fill" id="vs-progress-fill" style="width:0%"></div>
            </div>
            <div style="display:flex;justify-content:space-between;margin-top:8px;font-size:.73rem;color:var(--color-text-muted)">
              <span id="vs-voted-label">— members voted</span>
              <span id="vs-pending-label">— yet to vote</span>
            </div>
          </div>
        </div>

        <div class="a-card">
          <div class="a-card-head">
            <div class="a-card-title"><i class="fas fa-users-viewfinder"></i> Member Voting Status</div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <div class="search-wrap"><i class="fas fa-search"></i><input type="text" placeholder="Search members…" oninput="filterRows(this,'tb-vstatus')"></div>
              <select class="f-sel" id="filter-vstatus-elec" onchange="renderVotingStatus()" style="width:auto;padding:8px 12px;font-size:.82rem"></select>
              <select class="f-sel" id="filter-vstatus-voted" onchange="renderVotingStatus()" style="width:auto;padding:8px 12px;font-size:.82rem">
                <option value="">All Members</option>
                <option value="voted">Voted</option>
                <option value="pending">Not Voted</option>
              </select>
              <button class="btn-primary-glow" style="padding:8px 16px;font-size:.82rem" onclick="exportVotingStatus()"><i class="fas fa-download"></i> Export</button>
            </div>
          </div>
          <div class="a-card-body flush"><div style="overflow-x:auto">
            <table class="a-table">
              <thead><tr><th>Member</th><th>Points</th><th>Voted</th><th>Voted At</th><th>Polls Answered</th><th>Influence</th><th>Actions</th></tr></thead>
              <tbody id="tb-vstatus"></tbody>
            </table>
          </div></div>
        </div>
      </div>

    </div><!-- /main-content -->
  </div><!-- /main-wrapper -->
</div><!-- /wrapper -->

<!-- ══ MODALS ══ -->

<!-- Create/Edit Election -->
<div class="modal-bg" id="modal-elec">
  <div class="modal-box">
    <div class="modal-head">
      <div class="modal-head-title"><i class="fas fa-list-check"></i><span id="elec-mtitle">Create Election</span></div>
      <button class="modal-xbtn" onclick="closeModal('modal-elec')"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="elec-eid">
      <div class="f-grp"><label class="f-lbl">Election Name</label><input class="f-input" id="elec-name" type="text" placeholder="e.g. Mid-Year Committee Leads"></div>
      <div class="f-row2">
        <div class="f-grp"><label class="f-lbl">Start Date</label><input class="f-input" id="elec-start" type="date"></div>
        <div class="f-grp"><label class="f-lbl">End Date</label><input class="f-input" id="elec-end" type="date"></div>
      </div>
      <div class="f-row2">
        <div class="f-grp"><label class="f-lbl">Start Time</label><input class="f-input" id="elec-start-time" type="time" value="08:00"></div>
        <div class="f-grp"><label class="f-lbl">End Time</label><input class="f-input" id="elec-end-time" type="time" value="17:00"></div>
      </div>
      <div class="f-row2">
        <div class="f-grp">
          <label class="f-lbl">Status</label>
          <select class="f-sel" id="elec-status"><option value="draft">Draft</option><option value="open">Open (Active)</option><option value="closed">Closed</option></select>
        </div>
        <div class="f-grp">
          <label class="f-lbl">Points per Vote</label>
          <div style="display:flex;align-items:stretch;border:1px solid rgba(255,255,255,0.08);border-radius:10px;overflow:hidden;background:rgba(255,255,255,0.04);height:42px">
            <input class="f-input" id="elec-points" type="number" min="0" value="5"
              style="border:none;border-radius:0;text-align:left;flex:1;background:transparent;-moz-appearance:textfield;-webkit-appearance:none;height:100%;box-sizing:border-box">
            <div style="display:flex;flex-direction:column;border-left:1px solid rgba(255,255,255,0.08);flex-shrink:0;width:28px">
              <button type="button" onclick="document.getElementById('elec-points').stepUp()"
                style="background:rgba(168,85,247,0.1);border:none;border-bottom:1px solid rgba(255,255,255,0.08);color:var(--color-purple-400);flex:1;cursor:pointer;font-size:.6rem;transition:background 0.2s;display:flex;align-items:center;justify-content:center;padding:0"
                onmouseover="this.style.background='rgba(168,85,247,0.25)'" onmouseout="this.style.background='rgba(168,85,247,0.1)'">▲</button>
              <button type="button" onclick="document.getElementById('elec-points').stepDown()"
                style="background:rgba(168,85,247,0.1);border:none;color:var(--color-purple-400);flex:1;cursor:pointer;font-size:.6rem;transition:background 0.2s;display:flex;align-items:center;justify-content:center;padding:0"
                onmouseover="this.style.background='rgba(168,85,247,0.25)'" onmouseout="this.style.background='rgba(168,85,247,0.1)'">▼</button>
            </div>
          </div>
        </div>
      </div>
      <div class="f-grp"><label class="f-lbl">Description <span style="color:var(--color-text-muted);font-weight:400;text-transform:none;letter-spacing:0">(optional)</span></label><textarea class="f-ta" id="elec-desc" placeholder="Brief description…"></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeModal('modal-elec')">Cancel</button>
      <button class="btn-primary-glow" style="padding:10px 22px;font-size:.84rem" onclick="saveElection()"><i class="fas fa-check"></i> Save Election</button>
    </div>
  </div>
</div>

<!-- Add/Edit Candidate -->
<div class="modal-bg" id="modal-cand">
  <div class="modal-box">
    <div class="modal-head">
      <div class="modal-head-title"><i class="fas fa-user-plus"></i><span id="cand-mtitle">Add Candidate</span></div>
      <button class="modal-xbtn" onclick="closeModal('modal-cand')"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="cand-cid">
      <!-- Photo upload row -->
      <div class="f-grp" style="display:flex;align-items:center;gap:18px">
        <!-- Circular preview -->
        <div id="cand-photo-preview"
             style="width:72px;height:72px;border-radius:50%;background:#a855f7;border:2px solid rgba(255,255,255,0.12);
                    display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden;
                    font-family:var(--font-display);font-size:1.1rem;font-weight:700;color:#fff;
                    position:relative;cursor:pointer;transition:opacity .2s"
             onclick="document.getElementById('cand-photo-input').click()"
             title="Click to upload photo">
          <span id="cand-photo-initials" style="pointer-events:none">?</span>
          <img id="cand-photo-img" src="" alt="" style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover;border-radius:50%">
          <div style="position:absolute;inset:0;background:rgba(0,0,0,0);border-radius:50%;
                      display:flex;align-items:center;justify-content:center;
                      opacity:0;transition:opacity .2s;font-size:.65rem;color:#fff;flex-direction:column;gap:2px"
               id="cand-photo-overlay">
            <i class="fas fa-camera" style="font-size:.9rem"></i>
          </div>
        </div>
        <div style="flex:1">
          <label class="f-lbl" style="margin-bottom:4px">Photo <span style="color:var(--color-text-muted);font-weight:400">(optional)</span></label>
          <div style="display:flex;align-items:center;gap:8px">
            <input type="file" id="cand-photo-input" accept="image/jpeg,image/png,image/gif,image/webp"
                   style="display:none" onchange="onPhotoSelected(this)">
            <button type="button" class="btn-ghost" style="padding:6px 14px;font-size:.8rem"
                    onclick="document.getElementById('cand-photo-input').click()">
              <i class="fas fa-upload" style="margin-right:5px"></i>Upload
            </button>
            <button type="button" id="cand-photo-clear" class="btn-ghost"
                    style="padding:6px 12px;font-size:.8rem;display:none;color:#ff4d6a;border-color:rgba(255,77,106,.3)"
                    onclick="resetPhotoField()">
              <i class="fas fa-xmark"></i> Remove
            </button>
          </div>
          <div id="cand-photo-name" style="font-size:.73rem;color:var(--color-text-muted);margin-top:5px"></div>
        </div>
      </div>
      <div class="f-row2">
        <div class="f-grp"><label class="f-lbl">Full Name</label><input class="f-input" id="cand-name" type="text" placeholder="e.g. Alex Lim" oninput="syncPhotoInitials()"></div>
        <div class="f-grp"><label class="f-lbl">Initials</label><input class="f-input" id="cand-ini" type="text" placeholder="AL" maxlength="3"></div>
      </div>
      <div class="f-row2">
        <div class="f-grp"><label class="f-lbl">Election</label><select class="f-sel" id="cand-elec" onchange="refreshPosOpts()"></select></div>
        <div class="f-grp">
          <label class="f-lbl">Position</label>
          <select class="f-sel" id="cand-pos" onchange="onPosChange()"></select>
          <input class="f-input" id="cand-pos-custom" type="text" placeholder="Type custom position…"
            style="display:none;margin-top:8px">
        </div>
      </div>
      <div class="f-grp">
        <label class="f-lbl">Avatar Color</label>
        <div style="display:flex;align-items:center;gap:12px">
          <input type="color" id="cand-color" value="#a855f7"
            style="width:42px;height:42px;border:1px solid rgba(255,255,255,0.08);border-radius:10px;background:rgba(255,255,255,0.04);cursor:pointer;padding:2px;flex-shrink:0">
          <div id="cand-color-preview"
            style="flex:1;height:42px;border-radius:10px;background:#a855f7;border:1px solid rgba(255,255,255,0.08);transition:background 0.2s;display:flex;align-items:center;padding:0 14px">
            <span id="cand-color-hex" style="font-size:.8rem;font-weight:600;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.4)">#a855f7</span>
          </div>
        </div>
      </div>
      <div class="f-grp"><label class="f-lbl">Platform / Tagline</label><textarea class="f-ta" id="cand-platform" placeholder="Candidate's campaign message…"></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeModal('modal-cand')">Cancel</button>
      <button class="btn-primary-glow" style="padding:10px 22px;font-size:.84rem" onclick="saveCandidate()"><i class="fas fa-check"></i> Save Candidate</button>
    </div>
  </div>
</div>

<!-- Edit Vote Counts -->
<div class="modal-bg" id="modal-vc">
  <div class="modal-box wide">
    <div class="modal-head">
      <div class="modal-head-title"><i class="fas fa-pen-to-square"></i> Edit Vote Counts</div>
      <button class="modal-xbtn" onclick="closeModal('modal-vc')"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <p style="font-size:.82rem;color:var(--color-text-muted);margin-bottom:16px">Adjust individual vote counts. Percentages recalculate automatically per position.</p>
      <div id="vc-body"></div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeModal('modal-vc')">Cancel</button>
      <button class="btn-primary-glow" style="padding:10px 22px;font-size:.84rem" onclick="saveCounts()"><i class="fas fa-check"></i> Apply Changes</button>
    </div>
  </div>
</div>

<!-- Create/Edit Poll -->
<div class="modal-bg" id="modal-poll">
  <div class="modal-box wide">
    <div class="modal-head">
      <div class="modal-head-title"><i class="fas fa-square-poll-horizontal"></i><span id="poll-mtitle">Create Poll</span></div>
      <button class="modal-xbtn" onclick="closeModal('modal-poll')"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="poll-pid">
      <div class="f-grp"><label class="f-lbl">Poll Question</label><input class="f-input" id="poll-question" type="text" placeholder="e.g. What should be the next event theme?"></div>
      <div class="f-row2">
        <div class="f-grp">
          <label class="f-lbl">Status</label>
          <select class="f-sel" id="poll-status">
            <option value="draft">Draft</option>
            <option value="active">Active</option>
            <option value="archived">Archived</option>
          </select>
        </div>
        <div class="f-grp">
          <label class="f-lbl">Points per Vote</label>
          <div style="display:flex;align-items:stretch;border:1px solid rgba(255,255,255,0.08);border-radius:10px;overflow:hidden;background:rgba(255,255,255,0.04);height:42px">
            <input class="f-input" id="poll-points" type="number" min="0" value="2"
              style="border:none;border-radius:0;text-align:left;flex:1;background:transparent;-moz-appearance:textfield;-webkit-appearance:none;height:100%;box-sizing:border-box">
            <div style="display:flex;flex-direction:column;border-left:1px solid rgba(255,255,255,0.08);flex-shrink:0;width:28px">
              <button type="button" onclick="document.getElementById('poll-points').stepUp()"
                style="background:rgba(168,85,247,0.1);border:none;border-bottom:1px solid rgba(255,255,255,0.08);color:var(--color-purple-400);flex:1;cursor:pointer;font-size:.6rem;transition:background 0.2s;display:flex;align-items:center;justify-content:center;padding:0"
                onmouseover="this.style.background='rgba(168,85,247,0.25)'"
                onmouseout="this.style.background='rgba(168,85,247,0.1)'">▲</button>
              <button type="button" onclick="document.getElementById('poll-points').stepDown()"
                style="background:rgba(168,85,247,0.1);border:none;color:var(--color-purple-400);flex:1;cursor:pointer;font-size:.6rem;transition:background 0.2s;display:flex;align-items:center;justify-content:center;padding:0"
                onmouseover="this.style.background='rgba(168,85,247,0.25)'"
                onmouseout="this.style.background='rgba(168,85,247,0.1)'">▼</button>
            </div>
          </div>
        </div>
      </div>
      <div class="f-grp">
        <label class="f-lbl">Poll Options</label>
        <div id="poll-options-list"></div>
        <button class="btn-ghost" style="margin-top:10px;padding:7px 14px;font-size:.8rem" onclick="addPollOptionField()"><i class="fas fa-plus"></i> Add Option</button>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeModal('modal-poll')">Cancel</button>
      <button class="btn-primary-glow" style="padding:10px 22px;font-size:.84rem" onclick="savePoll()"><i class="fas fa-check"></i> Save Poll</button>
    </div>
  </div>
</div>

<!-- Confirm Delete -->
<div class="modal-bg" id="modal-del">
  <div class="modal-box" style="max-width:380px">
    <div class="modal-body" style="padding:30px 22px 18px;text-align:center">
      <div class="danger-ring"><i class="fas fa-trash-can"></i></div>
      <div style="font-weight:700;font-size:1rem;margin-bottom:8px">Delete <span id="del-label">this item</span>?</div>
      <div style="font-size:.83rem;color:var(--color-text-muted)">This action cannot be undone.</div>
    </div>
    <div class="modal-footer" style="justify-content:center">
      <button class="btn-ghost" onclick="closeModal('modal-del')">Cancel</button>
      <button id="del-confirm-btn" class="btn-primary-glow"
        style="padding:10px 22px;font-size:.84rem;background:linear-gradient(135deg,#ef4444,#dc2626);box-shadow:0 4px 18px rgba(239,68,68,.3)">
        <i class="fas fa-trash-can"></i> Delete
      </button>
    </div>
  </div>
</div>

<div class="toast-wrap" id="toast-wrap"></div>

<!-- Member Participation Detail -->
<div class="modal-bg" id="modal-member-view">
  <div class="modal-box wide" style="max-width:680px">
    <div class="modal-head">
      <div class="modal-head-title"><i class="fas fa-eye"></i><span>Member Participation</span></div>
      <button class="modal-xbtn" onclick="closeModal('modal-member-view')"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="modal-body" style="padding:0">

      <!-- Member identity strip -->
      <div id="mv-identity" style="display:flex;align-items:center;gap:14px;padding:18px 22px;border-bottom:1px solid var(--color-border)">
        <div id="mv-avatar" style="width:46px;height:46px;border-radius:50%;background:var(--color-purple-400);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-size:.85rem;font-weight:700;color:#fff;flex-shrink:0"></div>
        <div style="flex:1;min-width:0">
          <div id="mv-name" style="font-weight:700;font-size:1rem"></div>
          <div id="mv-email" style="font-size:.78rem;color:var(--color-text-muted)"></div>
        </div>
        <div style="text-align:right;flex-shrink:0">
          <div style="font-size:.65rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--color-text-muted);margin-bottom:3px">Total Points</div>
          <div id="mv-points" style="font-family:var(--font-display);font-size:1.4rem;font-weight:800;color:var(--color-purple-400)">—</div>
          <div id="mv-points-breakdown" style="font-size:.65rem;color:var(--color-text-muted);margin-top:2px"></div>
        </div>
      </div>

      <!-- Loading state -->
      <div id="mv-loading" style="text-align:center;padding:40px;color:var(--color-text-muted)">
        <i class="fas fa-spinner fa-spin" style="font-size:1.2rem;margin-bottom:10px;display:block;opacity:.5"></i>
        Loading participation data…
      </div>

      <!-- Content (hidden until loaded) -->
      <div id="mv-content" style="display:none">

        <!-- Elections section -->
        <div style="padding:16px 22px 6px">
          <div style="font-size:.7rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--color-text-muted);margin-bottom:12px;display:flex;align-items:center;gap:8px">
            <i class="fas fa-list-check" style="color:var(--color-purple-400)"></i> Elections
          </div>
          <div id="mv-elections"></div>
        </div>

        <!-- Polls section -->
        <div style="padding:10px 22px 18px">
          <div style="font-size:.7rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--color-text-muted);margin:8px 0 12px;display:flex;align-items:center;gap:8px">
            <i class="fas fa-square-poll-horizontal" style="color:var(--color-purple-400)"></i> Polls
          </div>
          <div id="mv-polls"></div>
        </div>

      </div><!-- /mv-content -->
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeModal('modal-member-view')">Close</button>
    </div>
  </div>
</div>
<script src="navbar.js"></script>

<script>
/* ── Session ── */
const _mn=document.querySelector('meta[name="member-name"]');
const _mr=document.querySelector('meta[name="member-role"]');
const _mc=document.querySelector('meta[name="csrf-token"]');
const SESSION_NAME=_mn?_mn.content:'';
const SESSION_ROLE=_mr?_mr.content:'';
const CSRF_TOKEN  =_mc?_mc.content:'';
const avatar = (document.querySelector('meta[name="member-avatar"]') || {}).content || '';
function initials(n){return(n||'?').split(' ').slice(0,2).map(w=>w[0]).join('').toUpperCase();}
function setAvatarEl(imgEl, iniEl, url, ini) {
    if (!imgEl || !iniEl) return;
    if (url) {
        imgEl.src = url; imgEl.style.display = 'block'; iniEl.style.display = 'none';
    } else {
        imgEl.src = ''; imgEl.style.display = 'none';
        iniEl.textContent = ini; iniEl.style.display = 'flex';
    }
}
document.querySelector('.user-badge .user-name').textContent=SESSION_NAME;
document.querySelector('.user-badge .user-pts').textContent=SESSION_ROLE.charAt(0).toUpperCase()+SESSION_ROLE.slice(1);
document.querySelector('.header-username').textContent=SESSION_NAME;
setAvatarEl(
    document.getElementById('sidebarAvatarImg'),
    document.getElementById('sidebarAvatarIni'),
    avatar, initials(SESSION_NAME)
);
setAvatarEl(
    document.getElementById('headerAvatarImg'),
    document.getElementById('headerAvatarIni'),
    avatar, initials(SESSION_NAME)
);
if(SESSION_ROLE.toLowerCase()==='admin') document.querySelectorAll('.admin-only').forEach(el=>el.style.display='');
/* logout handled by navbar.js modal */
window._doLogout = function(){ window.location.href='logout.php'; };

/* ═══════════════════════════════
   API
═══════════════════════════════ */
const API_URL = 'backend/api/api-handler.php';

async function apiCall(action, method = 'GET', data = null) {
    // Support embedded query strings in action e.g. 'participation?election_id=1'
    const [base, qs] = action.split('?');
    const url = `${API_URL}?action=${base}${qs ? '&' + qs : ''}`;
    const options = { method, headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN } };
    if (data && method !== 'GET') options.body = JSON.stringify(data);
    try {
        const response = await fetch(url, options);
        return await response.json();
    } catch (error) {
        console.error(`API Error (${action}):`, error);
        return { success: false, message: 'Network error' };
    }
}

/* ── STATE ── */
let elections = [], candidates = [], polls = [], memberVotes = [];
let delType = null, delId = null;

const PM = {
  president:    {label:'Committee President', icon:'fa-crown'},
  vicepresident:{label:'Vice President',      icon:'fa-star'},
  secretary:    {label:'Secretary',           icon:'fa-pen-to-square'},
  treasurer:    {label:'Treasurer',           icon:'fa-coins'},
  chairperson:  {label:'Chairperson',         icon:'fa-gavel'}
};
const COLORS = ['var(--color-purple-400)','#00e5a0','#f59e0b','#60a5fa','#f472b6','#34d399','#fb923c','#ef4444','#06b6d4','#a78bfa'];

/* ═══════════════════════════════
   INIT
═══════════════════════════════ */
async function init() {
    try {
        const [resElec, resCand, resPolls] = await Promise.all([
            apiCall('elections'),
            apiCall('candidates'),
            apiCall('polls')
        ]);
        if (resElec.success)  elections  = resElec.data;
        if (resCand.success)  candidates = resCand.data;
        if (resPolls.success) polls      = resPolls.data;

        syncSelects();   // populates dropdowns AND auto-triggers renderResults()
        syncStats();     // fills Elections + Voting Status stat cards via participation API
        renderElections();
        renderCandidates();
        renderPolls();
    } catch (err) {
        toast('Failed to connect to API', 'bad');
        console.error(err);
    }
}
document.addEventListener('DOMContentLoaded', init);

/* ═══════════════════════════════
   TABS
═══════════════════════════════ */
function switchTab(n){
  document.querySelectorAll('.admin-tab').forEach(t=>t.classList.remove('active'));
  document.querySelectorAll('.admin-panel').forEach(p=>p.classList.remove('active'));
  document.getElementById('tab-'+n).classList.add('active');
  document.getElementById('panel-'+n).classList.add('active');
  if(n==='results')    renderResults();
  if(n==='candidates') renderCandidates();
  if(n==='polls')      renderPolls();
  if(n==='vstatus')    { syncSelects(); syncStats(); renderVotingStatus(); }
}

/* ═══════════════════════════════
   MODALS & TOAST
═══════════════════════════════ */
function openModal(id){document.getElementById(id).classList.add('open');document.body.style.overflow='hidden';}
function closeModal(id){document.getElementById(id).classList.remove('open');document.body.style.overflow='';}
document.querySelectorAll('.modal-bg').forEach(m=>m.addEventListener('click',e=>{if(e.target===m)closeModal(m.id);}));

function toast(msg,type='ok'){
  const ic={ok:'fa-circle-check',bad:'fa-circle-xmark',info:'fa-circle-info'};
  const el=document.createElement('div');
  el.className=`toast ${type}`;
  el.innerHTML=`<i class="fas ${ic[type]}"></i>${msg}`;
  const wrap=document.getElementById('toast-wrap');
  if(wrap){wrap.appendChild(el);setTimeout(()=>el.remove(),3200);}
}

/* ═══════════════════════════════
   SEARCH & DATES
═══════════════════════════════ */
function filterRows(inp,tid){
  const q=inp.value.toLowerCase();
  document.querySelectorAll(`#${tid} tr`).forEach(r=>r.style.display=r.textContent.toLowerCase().includes(q)?'':'none');
}
function fd(s){if(!s)return'—';const d=new Date(s);return d.toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});}
// Date + time: "Apr 17, 2026 · 2:57 AM"
function fdt(s){
  if(!s)return'—';
  const isDateOnly=/^\d{4}-\d{2}-\d{2}$/.test(s.trim());
  const d=isDateOnly?new Date(s+'T00:00:00'):new Date(s);
  return d.toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'})
    +' · '+d.toLocaleTimeString('en-US',{hour:'2-digit',minute:'2-digit'});
}

/* ═══════════════════════════════
   STATS & SELECTS
═══════════════════════════════ */
async function syncStats(){
  document.getElementById('ov-active').textContent = elections.filter(e=>e.status==='open').length;
  document.getElementById('ov-cands').textContent  = candidates.length;

  const vsEid = document.getElementById('filter-vstatus-elec')?.value;
  const partAction = vsEid ? 'participation?election_id=' + vsEid : 'participation';

  const res = await apiCall(partAction);
  if(res && res.success){
    const d = res.data;
    // Elections panel
    document.getElementById('ov-votes').textContent = d.voted;
    document.getElementById('ov-part').textContent  = d.percentage + '%';
    // Voting Status panel cards
    document.getElementById('vs-ov-voted').textContent    = d.voted;
    document.getElementById('vs-ov-pending').textContent  = d.not_voted;
    document.getElementById('vs-ov-rate').textContent     = d.percentage + '%';
    document.getElementById('vs-ov-total').textContent    = d.total_members;
    // Progress bar
    document.getElementById('vs-pct-label').textContent        = d.percentage + '%';
    document.getElementById('vs-progress-fill').style.width    = d.percentage + '%';
    document.getElementById('vs-voted-label').textContent      = `${d.voted} members voted`;
    document.getElementById('vs-pending-label').textContent    = `${d.not_voted} yet to vote`;
  }
}

function syncSelects(){
  ['cand-elec','filter-elec','rs-elec-sel','filter-vstatus-elec'].forEach(sid=>{
    const sel=document.getElementById(sid); if(!sel)return;
    const prev=sel.value;
    sel.innerHTML=sid==='filter-elec'?'<option value="">All Elections</option>':'<option value="">Select Election</option>';
    elections.forEach(e=>{const o=document.createElement('option');o.value=e.id;o.textContent=e.name;sel.appendChild(o);});
    if(prev) sel.value=prev;
  });

  // Auto-select the open election (or first) in Results dropdown, then render
  const rsSel=document.getElementById('rs-elec-sel');
  if(rsSel && !rsSel.value){
    const active=elections.find(e=>e.status==='open')||elections[0];
    if(active) rsSel.value=active.id;
  }
  // Always call renderResults — it handles the empty state itself
  if(rsSel && rsSel.value) renderResults();

  // Auto-select the open election (or first) in Voting Status dropdown
  const vsSel=document.getElementById('filter-vstatus-elec');
  if(vsSel && !vsSel.value){
    const active=elections.find(e=>e.status==='open')||elections[0];
    if(active) vsSel.value=active.id;
  }
}

/* ═══════════════════════════════
   ELECTIONS
═══════════════════════════════ */
function renderElections(){
  const tb=document.getElementById('tb-elections'); if(!tb)return;
  tb.innerHTML='';
  elections.forEach(e=>{
    const cs=candidates.filter(c=>c.election_id==e.id);
    const pc=[...new Set(cs.map(c=>c.position))].length;
    const vc=cs.reduce((s,c)=>s+(parseInt(c.votes)||0),0);
    const sb={open:'<span class="sbadge sbadge-open">Open</span>',closed:'<span class="sbadge sbadge-closed">Closed</span>',draft:'<span class="sbadge sbadge-draft">Draft</span>'};
    let ab='';
    if(e.status==='draft')     ab=`<button class="iact green" title="Start"  onclick="setStatus(${e.id},'open')"><i class="fas fa-play"></i></button>`;
    else if(e.status==='open') ab=`<button class="iact amber" title="End"    onclick="setStatus(${e.id},'closed')"><i class="fas fa-stop"></i></button>`;
    else                       ab=`<button class="iact green" title="Reopen" onclick="setStatus(${e.id},'open')"><i class="fas fa-rotate-right"></i></button>`;
    tb.innerHTML+=`<tr>
      <td>
        <div class="row-title">${e.name}</div>
        <div class="row-sub" style="display:flex;align-items:center;gap:6px;margin-top:2px">
          <span style="background:rgba(168,85,247,.12);color:var(--color-purple-400);border:1px solid rgba(168,85,247,.25);font-size:.65rem;font-weight:700;padding:1px 7px;border-radius:20px;letter-spacing:.04em">
            <i class="fas fa-star" style="font-size:.55rem;margin-right:2px"></i>${e.points_per_vote||5} pts
          </span>
        </div>
      </td>
      <td style="white-space:nowrap">
        <div style="display:flex;align-items:center;gap:5px;font-size:.8rem;color:var(--color-text-muted);margin-bottom:3px">
          <i class="fas fa-calendar-days" style="color:var(--color-purple-400);font-size:.75rem;flex-shrink:0"></i>
          <span>${fd(e.start_date)}</span><span style="opacity:.4">–</span><span>${fd(e.end_date)}</span>
        </div>
        <div style="display:flex;align-items:center;gap:5px;font-size:.76rem;color:var(--color-text-muted)">
          <i class="fas fa-clock" style="color:var(--color-purple-400);font-size:.7rem;flex-shrink:0"></i>
          <span>${e.start_time||'00:00'}</span><span style="opacity:.4">–</span><span>${e.end_time||'23:59'}</span>
        </div>
      </td>
      <td style="color:var(--color-text-secondary)">${pc} position${pc!==1?'s':''}</td>
      <td><span style="font-family:var(--font-display);font-size:.95rem;font-weight:700">${vc}</span><span style="font-size:.72rem;color:var(--color-text-muted);margin-left:3px">votes</span></td>
      <td>${sb[e.status]||''}</td>
      <td style="white-space:nowrap">${ab}<button class="iact" title="Edit" onclick="editElection(${e.id})"><i class="fas fa-pen"></i></button><button class="iact red" title="Delete" onclick="confirmDel('election',${e.id},'${e.name.replace(/'/g,"\\'")}')"><i class="fas fa-trash-can"></i></button></td>
    </tr>`;
  });
}

async function saveElection(){
  const id=document.getElementById('elec-eid').value;
  const data={
    id,
    name:             document.getElementById('elec-name').value,
    start_date:       document.getElementById('elec-start').value,
    end_date:         document.getElementById('elec-end').value,
    start_time:       document.getElementById('elec-start-time').value||'00:00:00',
    end_time:         document.getElementById('elec-end-time').value||'23:59:00',
    status:           document.getElementById('elec-status').value,
    points_per_vote:  parseInt(document.getElementById('elec-points').value)||5,
    description:      document.getElementById('elec-desc').value
  };
  const res=await apiCall('elections',id?'PUT':'POST',data);
  if(res.success){toast(res.message);closeModal('modal-elec');init();}
  else toast(res.message,'bad');
}

async function setStatus(id,status){
  const res=await apiCall('elections','PUT',{id,status});
  if(res.success){toast(`Election ${status}`);init();}
}

function editElection(id){
  const e=elections.find(x=>x.id==id);if(!e)return;
  document.getElementById('elec-mtitle').textContent='Edit Election';
  document.getElementById('elec-eid').value=id;
  document.getElementById('elec-name').value=e.name;
  document.getElementById('elec-start').value=e.start_date;
  document.getElementById('elec-end').value=e.end_date;
  document.getElementById('elec-start-time').value=(e.start_time||'00:00').substring(0,5);
  document.getElementById('elec-end-time').value=(e.end_time||'23:59').substring(0,5);
  document.getElementById('elec-status').value=e.status;
  document.getElementById('elec-points').value=e.points_per_vote||5;
  document.getElementById('elec-desc').value=e.description||'';
  openModal('modal-elec');
}

function openCreateElection(){
  document.getElementById('elec-mtitle').textContent='Create Election';
  document.getElementById('elec-eid').value='';
  ['elec-name','elec-desc'].forEach(i=>document.getElementById(i).value='');
  ['elec-start','elec-end'].forEach(i=>document.getElementById(i).value='');
  document.getElementById('elec-start-time').value='08:00';
  document.getElementById('elec-end-time').value='17:00';
  document.getElementById('elec-status').value='draft';
  document.getElementById('elec-points').value=5;
  openModal('modal-elec');
}

/* ═══════════════════════════════
   CANDIDATES
═══════════════════════════════ */
function renderCandidates(){
  const tb=document.getElementById('tb-candidates');if(!tb)return;
  const f=document.getElementById('filter-elec').value;
  tb.innerHTML='';
  candidates.filter(c=>!f||c.election_id==f).forEach(c=>{
    const e=elections.find(x=>x.id==c.election_id);
    const p=PM[c.position]||{label:c.position,icon:'fa-user'};
    tb.innerHTML+=`<tr>
      <td><div class="user-badge" style="margin:0;border-bottom:none"><div class="s-avatar" style="background:${c.color}">${c.initials}</div><div class="user-info"><div class="user-name">${c.name}</div><div class="user-pts">ID: #${c.id}</div></div></div></td>
      <td><div style="display:flex;align-items:center;gap:8px;color:var(--color-text-secondary)"><i class="fas ${p.icon}" style="opacity:.6"></i>${p.label}</div></td>
      <td style="color:var(--color-text-muted);font-size:.8rem">${e?e.name:'Unknown'}</td>
      <td style="max-width:200px">${c.platform
      ? `<button onclick="this.nextElementSibling.style.display=this.nextElementSibling.style.display==='block'?'none':'block';this.querySelector('i').style.transform=this.nextElementSibling.style.display==='block'?'rotate(180deg)':''"
          style="display:inline-flex;align-items:center;gap:6px;background:rgba(168,85,247,.1);border:1px solid rgba(168,85,247,.25);color:var(--color-purple-400);font-size:.75rem;font-weight:600;padding:3px 10px;border-radius:20px;cursor:pointer;transition:background .2s;white-space:nowrap"
          onmouseover="this.style.background='rgba(168,85,247,.2)'" onmouseout="this.style.background='rgba(168,85,247,.1)'">
          <i class="fas fa-comment-dots" style="font-size:.65rem"></i> Platform <i class="fas fa-chevron-down" style="font-size:.6rem;transition:transform .2s"></i>
        </button>
        <div style="display:none;margin-top:8px;background:rgba(255,255,255,0.03);border:1px solid var(--color-border);border-radius:8px;padding:8px 12px;font-size:.78rem;color:var(--color-text-muted);white-space:pre-wrap;line-height:1.5">${c.platform}</div>`
      : `<span style="color:var(--color-text-muted)">—</span>`
    }</td>
      <td style="white-space:nowrap"><button class="iact" title="Edit" onclick="editCandidate(${c.id})"><i class="fas fa-pen"></i></button><button class="iact red" title="Delete" onclick="confirmDel('candidate',${c.id},'${c.name.replace(/'/g,"\\'")}')"><i class="fas fa-trash-can"></i></button></td>
    </tr>`;
  });
}

async function saveCandidate(){
  const id=document.getElementById('cand-cid').value;
  const rawPos=document.getElementById('cand-pos').value;
  const position=rawPos==='__other__'?(document.getElementById('cand-pos-custom').value.trim()||'Other'):rawPos;

  // Build FormData so the photo file travels with the text fields
  const fd=new FormData();
  if(id) fd.append('id',id);
  fd.append('election_id',document.getElementById('cand-elec').value);
  fd.append('name',document.getElementById('cand-name').value);
  fd.append('initials',document.getElementById('cand-ini').value);
  fd.append('position',position);
  fd.append('color',document.getElementById('cand-color')?.value||'#a855f7');
  fd.append('platform',document.getElementById('cand-platform').value);

  const photoInput=document.getElementById('cand-photo-input');
  if(photoInput.files[0]) fd.append('photo',photoInput.files[0]);

  // Send as multipart — do NOT set Content-Type (browser sets boundary automatically)
  const [base]=('candidates').split('?');
  const url=`${API_URL}?action=${base}`;
  try{
    const resp=await fetch(url,{
      method: id?'PUT':'POST',
      headers:{'X-CSRF-Token':CSRF_TOKEN},
      body:fd
    });
    const res=await resp.json();
    if(res.success){toast(res.message);closeModal('modal-cand');init();}
    else toast(res.message,'bad');
  }catch(err){
    console.error('saveCandidate error:',err);
    toast('Network error saving candidate.','bad');
  }
}

function refreshPosOpts(current){
  const sel=document.getElementById('cand-pos');
  sel.innerHTML=Object.entries(PM).map(([v,p])=>`<option value="${v}">${p.label}</option>`).join('');
  sel.innerHTML+=`<option value="__other__">Other / Custom…</option>`;
  if(current && !PM[current]){
    sel.value='__other__';
    const ci=document.getElementById('cand-pos-custom');
    ci.style.display='';
    ci.value=current;
  } else if(current){
    sel.value=current;
  }
}

function onPosChange(){
  const sel=document.getElementById('cand-pos');
  const ci=document.getElementById('cand-pos-custom');
  if(sel.value==='__other__'){ci.style.display='';ci.focus();}
  else{ci.style.display='none';ci.value='';}
}

document.addEventListener('DOMContentLoaded',()=>{
  const colorInp=document.getElementById('cand-color');
  if(colorInp) colorInp.addEventListener('input',function(){
    document.getElementById('cand-color-preview').style.background=this.value;
    document.getElementById('cand-color-hex').textContent=this.value;
    // Keep preview circle color in sync when no photo is loaded
    const img=document.getElementById('cand-photo-img');
    if(img.style.display==='none'){
      document.getElementById('cand-photo-preview').style.background=this.value;
    }
  });

  // Hover overlay on photo preview circle
  const prev=document.getElementById('cand-photo-preview');
  const ovl =document.getElementById('cand-photo-overlay');
  if(prev&&ovl){
    prev.addEventListener('mouseenter',()=>{ ovl.style.background='rgba(0,0,0,.45)'; ovl.style.opacity='1'; });
    prev.addEventListener('mouseleave',()=>{ ovl.style.background='rgba(0,0,0,0)';  ovl.style.opacity='0'; });
  }
});

/* ── Photo upload helpers ── */

/** Called when user selects a file — shows preview immediately */
function onPhotoSelected(input){
  const file=input.files[0];
  if(!file) return;
  const nameEl=document.getElementById('cand-photo-name');
  nameEl.textContent=file.name+' ('+Math.round(file.size/1024)+' KB)';
  document.getElementById('cand-photo-clear').style.display='';
  const reader=new FileReader();
  reader.onload=e=>{
    const img=document.getElementById('cand-photo-img');
    img.src=e.target.result;
    img.style.display='block';
    document.getElementById('cand-photo-initials').style.display='none';
  };
  reader.readAsDataURL(file);
}

/** Clears the photo field back to initials state */
function resetPhotoField(){
  document.getElementById('cand-photo-input').value='';
  document.getElementById('cand-photo-name').textContent='';
  document.getElementById('cand-photo-clear').style.display='none';
  const img=document.getElementById('cand-photo-img');
  img.src=''; img.style.display='none';
  document.getElementById('cand-photo-initials').style.display='';
  syncPhotoInitials();
}

/** Keeps initials shown in the preview circle in sync with the Name field */
function syncPhotoInitials(){
  const name=document.getElementById('cand-name').value.trim();
  const ini=document.getElementById('cand-ini').value.trim();
  const display=ini||name.split(' ').map(w=>w[0]).join('').substring(0,2).toUpperCase()||'?';
  document.getElementById('cand-photo-initials').textContent=display;
}

/** Shows an existing photo URL in the preview (used by editCandidate) */
function loadExistingPhoto(url){
  if(!url){resetPhotoField();return;}
  const img=document.getElementById('cand-photo-img');
  img.src=url; img.style.display='block';
  document.getElementById('cand-photo-initials').style.display='none';
  document.getElementById('cand-photo-clear').style.display='';
  document.getElementById('cand-photo-name').textContent='Current photo';
}

function editCandidate(id){
  const c=candidates.find(x=>x.id==id);if(!c)return;
  document.getElementById('cand-mtitle').textContent='Edit Candidate';
  document.getElementById('cand-cid').value=id;
  document.getElementById('cand-elec').value=c.election_id;
  document.getElementById('cand-name').value=c.name;
  document.getElementById('cand-ini').value=c.initials;
  refreshPosOpts(c.position);
  const savedColor=c.color||'#a855f7';
  document.getElementById('cand-color').value=savedColor;
  document.getElementById('cand-color-preview').style.background=savedColor;
  document.getElementById('cand-color-hex').textContent=savedColor;
  document.getElementById('cand-platform').value=c.platform||'';
  // Photo preview: show existing photo or fall back to initials with avatar color
  document.getElementById('cand-photo-preview').style.background=savedColor;
  document.getElementById('cand-photo-initials').textContent=c.initials||'?';
  loadExistingPhoto(c.photo||null);
  openModal('modal-cand');
}

function openAddCandidate(){
  document.getElementById('cand-mtitle').textContent='Add Candidate';
  document.getElementById('cand-cid').value='';
  ['cand-name','cand-ini','cand-platform'].forEach(i=>document.getElementById(i).value='');
  refreshPosOpts();
  document.getElementById('cand-pos').value='president';
  document.getElementById('cand-pos-custom').style.display='none';
  document.getElementById('cand-pos-custom').value='';
  document.getElementById('cand-color').value='#a855f7';
  document.getElementById('cand-color-preview').style.background='#a855f7';
  document.getElementById('cand-color-hex').textContent='#a855f7';
  // Reset photo preview to blank initials state with default avatar color
  document.getElementById('cand-photo-preview').style.background='#a855f7';
  resetPhotoField();
  openModal('modal-cand');
}



/* ═══════════════════════════════
   RESULTS
═══════════════════════════════ */
const SPINNER = '<i class="fas fa-spinner fa-spin" style="font-size:.9rem;opacity:.4"></i>';

function rsResetStats(){
  ['rs-total','rs-part','rs-time','rs-status'].forEach(id => {
    document.getElementById(id).innerHTML = SPINNER;
  });
  document.getElementById('rs-time').style.color   = '#60a5fa';
  document.getElementById('rs-status').style.color = 'var(--color-text-primary)';
}

function rsShowEmpty(){
  document.getElementById('rs-grid').innerHTML =
    '<div style="text-align:center;padding:32px;color:var(--color-text-muted);font-size:.85rem">' +
    '<i class="fas fa-hand-pointer" style="display:block;font-size:1.4rem;margin-bottom:10px;opacity:.3"></i>' +
    'Select an election above to view live results.</div>';
}

async function renderResults(){
  const eid = document.getElementById('rs-elec-sel').value;

  // No election selected — reset everything and show placeholder
  if(!eid){
    rsResetStats();
    rsShowEmpty();
    return;
  }

  rsResetStats();
  document.getElementById('rs-grid').innerHTML =
    '<div style="text-align:center;padding:32px;color:var(--color-text-muted)">' + SPINNER + '</div>';

  // Parallel fetch
  const [res, partRes] = await Promise.all([
    apiCall('results?election_id=' + eid),
    apiCall('participation?election_id=' + eid)
  ]);

  if(!res || !res.success){
    document.getElementById('rs-grid').innerHTML =
      '<div style="text-align:center;padding:32px;color:var(--color-text-muted);font-size:.85rem">' +
      '<i class="fas fa-circle-exclamation" style="margin-right:6px"></i>Could not load results.</div>';
    return;
  }
  const data = res.data;

  // ── Total Votes ──
  document.getElementById('rs-total').textContent = data.total_votes;

  // ── Participation ──
  if(partRes && partRes.success){
    document.getElementById('rs-part').textContent = partRes.data.percentage + '%';
  } else {
    document.getElementById('rs-part').textContent = '—';
  }

  // ── Time Remaining — uses end_date + end_time for minute-level precision ──
  const timeEl = document.getElementById('rs-time');
  const endDt  = new Date(`${data.election.end_date}T${data.election.end_time||'23:59:00'}`);
  const diff   = endDt - new Date();
  if(diff > 0){
    const d = Math.floor(diff / 86400000), h = Math.floor((diff % 86400000) / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    timeEl.textContent  = d > 0 ? `${d}d ${h}h` : `${h}h ${m}m`;
    timeEl.style.color  = diff < 3600000 ? '#f59e0b' : '#60a5fa'; // amber warning under 1 hr
  } else {
    timeEl.textContent = 'Ended';
    timeEl.style.color = 'var(--color-text-muted)';
  }

  // ── Status ──
  const statusEl = document.getElementById('rs-status');
  const s        = data.election.status;
  statusEl.textContent = s.toUpperCase();
  statusEl.style.color = s === 'open' ? 'var(--accent-green)' : s === 'closed' ? '#ff4d6a' : 'var(--color-text-muted)';

  // ── Position accordion cards ──
  const wrap = document.getElementById('rs-grid');
  wrap.innerHTML = '';

  if(!data.candidates || !data.candidates.length){
    wrap.innerHTML = '<div style="text-align:center;padding:32px;color:var(--color-text-muted);font-size:.85rem">No candidates added to this election yet.</div>';
    return;
  }

  const positions = [...new Set(data.candidates.map(c => c.position))];

  positions.forEach((pos, pIdx) => {
    const cands    = data.candidates.filter(c => c.position === pos).sort((a,b) => b.votes - a.votes);
    const posTotal = cands.reduce((s,c) => s + (parseInt(c.votes) || 0), 0);
    const pm       = PM[pos] || {label: pos, icon: 'fa-user'};
    const leader   = cands[0];
    const accId    = `rs-acc-${pIdx}`;

    // Leader summary shown in the collapsed header
    const leaderSummary = leader && (parseInt(leader.votes)||0) > 0
      ? `<div style="display:flex;align-items:center;gap:8px">
           <div style="width:24px;height:24px;border-radius:50%;background:${leader.color};display:flex;align-items:center;justify-content:center;font-size:.55rem;font-weight:700;color:#fff;flex-shrink:0">${leader.initials}</div>
           <span style="font-size:.8rem;font-weight:600;color:var(--color-text-secondary)">${leader.name}</span>
           <span style="background:linear-gradient(135deg,var(--color-purple-400),#a855f7);color:#fff;font-size:.58rem;font-weight:800;letter-spacing:.05em;padding:2px 7px;border-radius:20px">LEADING</span>
           <span style="font-size:.75rem;color:var(--color-text-muted)">${posTotal} vote${posTotal!==1?'s':''}</span>
         </div>`
      : `<span style="font-size:.78rem;color:var(--color-text-muted)">No votes yet · ${cands.length} candidate${cands.length!==1?'s':''}</span>`;

    // Candidate rows (hidden by default, toggled by accordion)
    let rows = '';
    cands.forEach((c, i) => {
      const votes     = parseInt(c.votes) || 0;
      const pct       = posTotal > 0 ? Math.round((votes / posTotal) * 100) : 0;
      const isLeading = i === 0 && votes > 0;

      rows += `
        <div style="display:flex;align-items:center;gap:12px;padding:12px 0;${i < cands.length-1 ? 'border-bottom:1px solid var(--color-border)' : ''}">
          <div style="font-family:var(--font-display);font-size:.82rem;font-weight:700;color:var(--color-text-muted);width:18px;text-align:center;flex-shrink:0">${i+1}</div>
          <div style="width:34px;height:34px;border-radius:50%;background:${c.color};display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-size:.62rem;font-weight:700;color:#fff;flex-shrink:0">${c.initials}</div>
          <div style="flex:1;min-width:0">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:7px">
              <span style="font-weight:700;font-size:.9rem">${c.name}</span>
              ${isLeading ? '<span style="background:linear-gradient(135deg,var(--color-purple-400),#a855f7);color:#fff;font-size:.58rem;font-weight:800;letter-spacing:.05em;padding:2px 8px;border-radius:20px;flex-shrink:0">LEADING</span>' : ''}
            </div>
            <div style="background:rgba(255,255,255,0.07);border-radius:6px;height:7px;overflow:hidden">
              <div style="height:100%;width:${pct}%;background:${c.color};border-radius:6px;transition:width .6s ease"></div>
            </div>
          </div>
          <div style="text-align:right;flex-shrink:0;min-width:56px">
            <div style="font-family:var(--font-display);font-size:.95rem;font-weight:800">${votes}</div>
            <div style="font-size:.68rem;color:var(--color-text-muted);margin-top:1px">${pct}%</div>
          </div>
        </div>`;
    });

    wrap.innerHTML += `
      <div style="border:1px solid var(--color-border);border-radius:12px;overflow:hidden">

        <!-- Accordion header — click to toggle -->
        <div onclick="rsToggle('${accId}')"
             style="display:flex;align-items:center;justify-content:space-between;padding:13px 18px;
                    background:rgba(168,85,247,0.05);cursor:pointer;user-select:none;
                    transition:background .2s"
             onmouseover="this.style.background='rgba(168,85,247,0.1)'"
             onmouseout="this.style.background='rgba(168,85,247,0.05)'">
          <div style="display:flex;align-items:center;gap:10px;min-width:0;flex:1">
            <i class="fas ${pm.icon}" style="color:var(--color-purple-400);font-size:.85rem;flex-shrink:0"></i>
            <span style="font-weight:700;font-size:.88rem;color:var(--color-text-secondary);flex-shrink:0">${pm.label}</span>
            <div style="min-width:0;flex:1">${leaderSummary}</div>
          </div>
          <i id="${accId}-chevron" class="fas fa-chevron-down"
             style="color:var(--color-text-muted);font-size:.75rem;flex-shrink:0;transition:transform .25s;margin-left:12px"></i>
        </div>

        <!-- Candidate rows — collapsed by default -->
        <div id="${accId}" style="display:none;padding:0 18px 6px;border-top:1px solid var(--color-border)">
          ${rows}
        </div>

      </div>`;
  });
}

function rsToggle(id){
  const body    = document.getElementById(id);
  const chevron = document.getElementById(id + '-chevron');
  const open    = body.style.display !== 'none';
  body.style.display    = open ? 'none' : 'block';
  chevron.style.transform = open ? '' : 'rotate(180deg)';
}

/* ═══════════════════════════════
   EDIT VOTE COUNTS
═══════════════════════════════ */
function openEditCounts(){
  const eid=parseInt(document.getElementById('rs-elec-sel').value);if(!eid)return;
  const ecs=candidates.filter(c=>c.election_id==eid);
  const positions=[...new Set(ecs.map(c=>c.position))];
  let html='';
  positions.forEach((pos,pi)=>{
    const m=PM[pos]||{label:pos,icon:'fa-user'};
    html+=`<div style="font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--color-text-muted);display:flex;align-items:center;gap:6px;margin:${pi?'18px':0} 0 8px"><i class="fas ${m.icon}" style="color:var(--color-purple-400)"></i>${m.label}</div>`;
    ecs.filter(c=>c.position===pos).forEach(c=>{
      html+=`<div class="vc-row" style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
        <div class="s-avatar" style="background:${c.color};width:30px;height:30px;font-size:.65rem;flex-shrink:0">${c.initials}</div>
        <div style="flex:1;font-size:.88rem">${c.name}</div>
        <input class="f-input vc-inp" type="number" min="0" data-cid="${c.id}" value="${c.votes||0}" oninput="liveVcPct(this)" style="width:80px;text-align:center">
        <div class="vc-pct" id="vcp-${c.id}" style="width:40px;font-size:.8rem;color:var(--color-text-muted);text-align:right">—</div>
      </div>`;
    });
  });
  document.getElementById('vc-body').innerHTML=html;
  document.querySelectorAll('.vc-inp').forEach(i=>liveVcPct(i));
  openModal('modal-vc');
}

function liveVcPct(inp){
  const cid=parseInt(inp.dataset.cid);
  const cand=candidates.find(c=>c.id===cid);if(!cand)return;
  const sib=candidates.filter(c=>c.election_id===cand.election_id&&c.position===cand.position);
  let tot=0;
  sib.forEach(s=>{const el=document.querySelector(`.vc-inp[data-cid="${s.id}"]`);tot+=el?(parseInt(el.value)||0):(s.votes||0);});
  const pct=tot>0?Math.round(((parseInt(inp.value)||0)/tot)*100):0;
  const pel=document.getElementById('vcp-'+cid);if(pel)pel.textContent=pct+'%';
}

async function saveCounts(){
  const payload=[];
  document.querySelectorAll('.vc-inp').forEach(inp=>{
    const c=candidates.find(x=>x.id===parseInt(inp.dataset.cid));
    const votes=parseInt(inp.value)||0;
    if(c){c.votes=votes;payload.push({id:c.id,votes});}
  });
  const res=await apiCall('results','POST',{candidates:payload});
  if(res&&res.success){closeModal('modal-vc');renderResults();syncStats();toast('Vote counts updated.','ok');}
  else toast('Failed to save vote counts.','bad');
}

/* ═══════════════════════════════
   POLLS
═══════════════════════════════ */
async function syncPollStats(){
  const active  =polls.filter(p=>p.status==='active').length;
  const archived=polls.filter(p=>p.status==='archived').length;
  const total   =polls.reduce((s,p)=>s+p.options.reduce((ss,o)=>ss+(parseInt(o.votes)||0),0),0);
  document.getElementById('poll-ov-active').textContent   =active;
  document.getElementById('poll-ov-responses').textContent=total;
  document.getElementById('poll-ov-archived').textContent =archived;
  // Fetch true unique-voter count from backend (can't derive reliably from option.votes totals)
  document.getElementById('poll-ov-unique').textContent='…';
  const uRes=await apiCall('poll-unique-voters');
  document.getElementById('poll-ov-unique').textContent=
    (uRes&&uRes.success) ? uRes.data.unique_voters : (total>0?'—':'0');
}

async function setPollStatus(id,newStatus){
  const res=await apiCall('polls','PUT',{id,status:newStatus});
  if(res.success){
    toast(`Poll is now <strong>${newStatus}</strong>.`,newStatus==='active'?'ok':'info');
    const rp=await apiCall('polls');if(rp.success){polls=rp.data;renderPolls();}
  }else toast(res.message,'bad');
}

function pollOptsToggle(id){
  const panel=document.getElementById(id);const chev=document.getElementById(id+'-chev');
  const open=panel.style.display!=='none';
  panel.style.display=open?'none':'block';
  if(chev) chev.style.transform=open?'':'rotate(180deg)';
}

function renderPolls(){
  const tb=document.getElementById('tb-polls');if(!tb)return;
  const fs=document.getElementById('filter-poll-status').value;
  tb.innerHTML='';
  const filtered=fs?polls.filter(p=>p.status===fs):polls;
  if(!filtered.length){tb.innerHTML=`<tr><td colspan="5" style="text-align:center;padding:28px;color:var(--color-text-muted)">No polls found.</td></tr>`;syncPollStats();return;}
  filtered.forEach(p=>{
    const tv=p.options.reduce((s,o)=>s+(parseInt(o.votes)||0),0);
    const sb={active:'<span class="sbadge sbadge-open">Active</span>',draft:'<span class="sbadge sbadge-draft">Draft</span>',archived:'<span class="sbadge sbadge-closed">Archived</span>'};
    let toggleBtn='';
    if(p.status==='draft')       toggleBtn=`<button class="iact green" title="Activate"   onclick="setPollStatus(${p.id},'active')"><i class="fas fa-play"></i></button>`;
    else if(p.status==='active') toggleBtn=`<button class="iact amber" title="Archive"    onclick="setPollStatus(${p.id},'archived')"><i class="fas fa-archive"></i></button>`;
    else                         toggleBtn=`<button class="iact green" title="Reactivate" onclick="setPollStatus(${p.id},'active')"><i class="fas fa-rotate-right"></i></button>`;
    tb.innerHTML+=`<tr>
      <td><div class="row-title">${p.question}</div><div class="row-sub">${p.points_per_vote} pts per vote</div></td>
      <td style="color:var(--color-text-secondary)">${p.options.length} option${p.options.length!==1?'s':''}</td>
      <td><span style="font-family:var(--font-display);font-size:.95rem;font-weight:700">${tv}</span><span style="font-size:.72rem;color:var(--color-text-muted);margin-left:3px">votes</span></td>
      <td>${sb[p.status]||''}</td>
      <td style="white-space:nowrap">
        ${toggleBtn}
        <button class="iact" title="View Results" onclick="viewPollResults(${p.id})"><i class="fas fa-chart-bar"></i></button>
        <button class="iact" title="Edit"         onclick="editPoll(${p.id})"><i class="fas fa-pen"></i></button>
        <button class="iact red" title="Delete"   onclick="confirmDel('poll',${p.id},'${p.question.replace(/'/g,"\\'")}')"><i class="fas fa-trash-can"></i></button>
      </td>
    </tr>`;
  });
  syncPollStats();
}

const pollOptionColors=['#3b82f6','#10b981','#f59e0b','#a855f7','#ef4444','#06b6d4'];
function addPollOptionField(txt='',clr='',votes=0){
  const list=document.getElementById('poll-options-list');const idx=list.children.length;
  const c=clr||pollOptionColors[idx%pollOptionColors.length];
  const div=document.createElement('div');div.className='poll-option-field';
  div.style.cssText='display:flex;align-items:center;gap:8px;margin-bottom:8px';
  // Store existing vote count as data attribute so savePoll can preserve it
  div.dataset.votes=votes;
  div.innerHTML=`<input type="color" value="${c}" style="width:36px;height:36px;border:1px solid rgba(255,255,255,0.1);border-radius:6px;background:none;cursor:pointer;padding:2px;flex-shrink:0"><input class="f-input" type="text" placeholder="Option ${idx+1}" value="${txt}" style="flex:1">${votes>0?`<span style="font-size:.72rem;color:var(--color-text-muted);flex-shrink:0;white-space:nowrap">${votes}v</span>`:''}<button type="button" class="iact" onclick="this.parentElement.remove()" style="flex-shrink:0"><i class="fas fa-xmark"></i></button>`;
  list.appendChild(div);
}

async function savePoll(){
  const id=document.getElementById('poll-pid').value;
  const opts=[];
  document.querySelectorAll('#poll-options-list .poll-option-field').forEach(el=>{
    const inputs=el.querySelectorAll('input');
    const text=inputs[1].value.trim();
    // Preserve existing votes for unchanged options; new options start at 0
    const existingVotes=parseInt(el.dataset.votes)||0;
    if(text) opts.push({text,color:inputs[0].value,votes:existingVotes});
  });
  const data={id,question:document.getElementById('poll-question').value,status:document.getElementById('poll-status').value,points:document.getElementById('poll-points').value,options:opts};
  const res=await apiCall('polls',id?'PUT':'POST',data);
  if(res.success){toast(res.message);closeModal('modal-poll');init();}
  else toast(res.message,'bad');
}

function editPoll(id){
  const p=polls.find(x=>x.id==id);if(!p)return;
  document.getElementById('poll-mtitle').textContent='Edit Poll';
  document.getElementById('poll-pid').value=id;
  document.getElementById('poll-question').value=p.question;
  document.getElementById('poll-status').value=p.status;
  document.getElementById('poll-points').value=p.points_per_vote;
  document.getElementById('poll-options-list').innerHTML='';
  // Pass existing vote counts so they survive an edit
  p.options.forEach(o=>addPollOptionField(o.text,o.color,parseInt(o.votes)||0));
  openModal('modal-poll');
}

function openCreatePoll(){
  document.getElementById('poll-mtitle').textContent='Create Poll';
  document.getElementById('poll-pid').value='';
  document.getElementById('poll-question').value='';
  document.getElementById('poll-status').value='draft';
  document.getElementById('poll-points').value=2;
  document.getElementById('poll-options-list').innerHTML='';
  addPollOptionField();addPollOptionField();
  openModal('modal-poll');
}

async function viewPollResults(id){
  // Fetch fresh data directly from backend so votes are always up to date
  const res = await apiCall('polls');
  if(!res||!res.success){ toast('Could not load poll data.','bad'); return; }
  // Use == (loose) so numeric id from onclick matches string id from PHP JSON
  const p = res.data.find(x=>x.id==id);
  if(!p){ toast('Poll not found.','bad'); return; }

  const card  = document.getElementById('poll-results-card');
  const title = document.getElementById('poll-results-title');
  const body  = document.getElementById('poll-results-body');
  title.textContent = p.question;

  const total  = p.options.reduce((s,o)=>s+(parseInt(o.votes)||0),0);
  const sorted = [...p.options].sort((a,b)=>(parseInt(b.votes)||0)-(parseInt(a.votes)||0));

  let html = '';
  sorted.forEach((o,i)=>{
    const votes = parseInt(o.votes)||0;
    const pct   = total>0 ? Math.round((votes/total)*100) : 0;
    const isLeading = i===0 && votes>0;
    html += `
      <div style="margin-bottom:14px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
          <div style="display:flex;align-items:center;gap:8px">
            <div style="width:10px;height:10px;border-radius:50%;background:${o.color};flex-shrink:0"></div>
            <span style="font-size:.88rem;font-weight:600;color:var(--color-text-primary)">${o.text}</span>
            ${isLeading
              ? `<span style="background:linear-gradient(135deg,var(--color-purple-400),#a855f7);color:#fff;font-size:.58rem;font-weight:800;letter-spacing:.05em;padding:2px 8px;border-radius:20px">Leading</span>`
              : ''}
          </div>
          <span style="font-size:.8rem;color:var(--color-text-muted);white-space:nowrap">${pct}% · ${votes} vote${votes!==1?'s':''}</span>
        </div>
        <div style="background:rgba(255,255,255,0.07);border-radius:6px;height:8px;overflow:hidden">
          <div style="height:100%;width:${pct}%;background:${o.color};border-radius:6px;transition:width .5s ease"></div>
        </div>
      </div>`;
  });

  html += `<div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--color-border);font-size:.8rem;color:var(--color-text-muted)">
    Total responses: <strong style="color:var(--color-text-primary)">${total}</strong>
  </div>`;

  body.innerHTML = html;
  card.style.display = '';
  card.scrollIntoView({behavior:'smooth', block:'nearest'});
}

function closePollResults(){document.getElementById('poll-results-card').style.display='none';}

/* ═══════════════════════════════
   VOTING STATUS
═══════════════════════════════ */
async function renderVotingStatus(){
  const tb=document.getElementById('tb-vstatus');if(!tb)return;
  const eid=document.getElementById('filter-vstatus-elec').value;
  const fv=document.getElementById('filter-vstatus-voted').value;

  // Refresh stat cards to match the selected election
  syncStats();

  if(!eid){
    tb.innerHTML=`<tr><td colspan="7" style="text-align:center;padding:36px;color:var(--color-text-muted)">
      <i class="fas fa-hand-pointer" style="display:block;font-size:1.4rem;margin-bottom:10px;opacity:.3"></i>
      Select an election above to view voting status.
    </td></tr>`;
    return;
  }

  tb.innerHTML=`<tr><td colspan="7" style="text-align:center;padding:28px;color:var(--color-text-muted)"><i class="fas fa-spinner fa-spin" style="margin-right:6px"></i>Loading members…</td></tr>`;
  let action='voting-status';
  const params=[];
  if(eid) params.push('election_id='+eid);
  if(fv)  params.push('voted_filter='+fv);
  if(params.length) action+='?'+params.join('&');
  const res=await apiCall(action);
  if(!res||!res.success){
    tb.innerHTML=`<tr><td colspan="7" style="text-align:center;padding:28px;color:var(--color-text-muted)"><i class="fas fa-circle-exclamation" style="margin-right:6px"></i>Could not load member data.</td></tr>`;
    return;
  }

  // Fetch ALL members (unfiltered) so percentile is always relative to full roster
  let allForRank=res.data;
  if(fv){
    const allRes=await apiCall('voting-status?election_id='+eid);
    if(allRes&&allRes.success) allForRank=allRes.data;
  }

  // Only members who actually voted contribute to the ranked pool
  // Pending members always show — regardless of their points
  const ranked=[...allForRank]
    .filter(m=>m.voted==1)
    .sort((a,b)=>(parseInt(b.points_earned)||0)-(parseInt(a.points_earned)||0));
  const total=ranked.length;

  // Returns "Top X%" rounded up to nearest 5%, minimum Top 1%
  // Returns "—" for anyone who hasn't voted
  function influenceLabel(memberId){
    const idx=ranked.findIndex(m=>m.member_id==memberId);
    if(idx<0) return '—'; // not in ranked pool = hasn't voted
    if(total===0) return '—';
    const pct=Math.ceil(((idx+1)/total)*100);
    return 'Top '+Math.max(1,Math.ceil(pct/5)*5)+'%';
  }

  memberVotes=res.data; tb.innerHTML='';
  if(!memberVotes.length){
    tb.innerHTML=`<tr><td colspan="7" style="text-align:center;padding:28px;color:var(--color-text-muted)"><i class="fas fa-users" style="display:block;font-size:1.4rem;margin-bottom:8px;opacity:.3"></i>No members found${fv?' for this filter':''}.</td></tr>`;
    return;
  }
  memberVotes.forEach(m=>{
    const ini=(m.full_name||'?').substring(0,2).toUpperCase();
    const voted=m.voted==1;
    const badge=voted
      ?`<span style="display:inline-flex;align-items:center;gap:5px;background:rgba(0,229,160,.12);color:#00e5a0;border:1px solid rgba(0,229,160,.25);font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;letter-spacing:.04em"><i class="fas fa-circle-check" style="font-size:.6rem"></i>VOTED</span>`
      :`<span style="display:inline-flex;align-items:center;gap:5px;background:rgba(168,85,247,.1);color:var(--color-purple-400);border:1px solid rgba(168,85,247,.2);font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;letter-spacing:.04em"><i class="fas fa-clock" style="font-size:.6rem"></i>PENDING</span>`;
    const votedAt=m.voted_at?fdt(m.voted_at):'—';
    const pts=parseInt(m.points_earned)||0;
    const inf=influenceLabel(m.member_id);
    const infBadge=inf==='—'
      ?`<span style="color:var(--color-text-muted);font-size:.8rem">—</span>`
      :`<span style="display:inline-flex;align-items:center;background:rgba(168,85,247,.15);color:var(--color-purple-400);border:1px solid rgba(168,85,247,.3);font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;letter-spacing:.03em;white-space:nowrap">${inf}</span>`;
    tb.innerHTML+=`<tr>
      <td>
        <div style="display:flex;align-items:center;gap:10px">
          <div style="width:34px;height:34px;border-radius:50%;background:var(--color-purple-400);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-size:.65rem;font-weight:700;color:#fff;flex-shrink:0">${ini}</div>
          <div><div style="font-weight:600;font-size:.88rem">${m.full_name}</div><div style="font-size:.75rem;color:var(--color-text-muted)">${m.email}</div></div>
        </div>
      </td>
      <td><span style="font-family:var(--font-display);font-size:.88rem;font-weight:700;color:var(--color-purple-400)">${pts.toLocaleString()}</span><span style="font-size:.7rem;color:var(--color-text-muted);margin-left:3px">pts</span></td>
      <td>${badge}</td>
      <td style="font-size:.8rem;color:var(--color-text-muted);white-space:nowrap">${votedAt}</td>
      <td><span style="font-family:var(--font-display);font-size:.9rem;font-weight:700">${m.polls_answered||0}</span><span style="font-size:.7rem;color:var(--color-text-muted);margin-left:3px">polls</span></td>
      <td>${infBadge}</td>
      <td><button class="iact" title="View" onclick="viewMember(${m.member_id},'${(m.full_name||'').replace(/'/g,"\\'")}','${(m.email||'').replace(/'/g,"\\'")}')"><i class="fas fa-eye"></i></button></td>
    </tr>`;
  });
}

function exportVotingStatus(){
  const rows=[['Member','Email','Points Earned','Voted','Voted At','Polls Answered','Influence']];
  const ranked=[...memberVotes]
    .filter(m=>m.voted==1)
    .sort((a,b)=>(parseInt(b.points_earned)||0)-(parseInt(a.points_earned)||0));
  const total=ranked.length;
  function influenceLabelExport(memberId){
    const idx=ranked.findIndex(m=>m.member_id==memberId);
    if(idx<0||total===0) return '—';
    const pct=Math.ceil(((idx+1)/total)*100);
    return 'Top '+Math.max(1,Math.ceil(pct/5)*5)+'%';
  }
  memberVotes.forEach(m=>rows.push([
    m.full_name, m.email,
    m.points_earned||0,
    m.voted?'Yes':'No',
    m.voted_at||'',
    m.polls_answered||0,
    influenceLabelExport(m.member_id)
  ]));
  const csv=rows.map(r=>r.map(v=>`"${String(v).replace(/"/g,'""')}"`).join(',')).join('\n');
  const a=document.createElement('a');
  a.href='data:text/csv;charset=utf-8,'+encodeURIComponent(csv);
  a.download='voting_status.csv';a.click();
  toast('Voting status exported.','ok');
}

/* ═══════════════════════════════
   MEMBER DETAIL VIEW
═══════════════════════════════ */
async function viewMember(memberId, fullName, email) {
  // Populate identity strip immediately with what we already know
  const ini = (fullName||'?').substring(0,2).toUpperCase();
  document.getElementById('mv-avatar').textContent  = ini;
  document.getElementById('mv-name').textContent    = fullName || '—';
  document.getElementById('mv-email').textContent   = email    || '—';
  document.getElementById('mv-points').textContent  = '…';

  // Reset to loading state
  document.getElementById('mv-loading').style.display  = 'block';
  document.getElementById('mv-content').style.display  = 'none';
  document.getElementById('mv-elections').innerHTML    = '';
  document.getElementById('mv-polls').innerHTML        = '';

  openModal('modal-member-view');

  const res = await apiCall('member-detail?member_id=' + memberId);
  document.getElementById('mv-loading').style.display = 'none';

  if (!res || !res.success) {
    document.getElementById('mv-content').style.display = 'block';
    document.getElementById('mv-elections').innerHTML =
      '<div style="text-align:center;padding:20px;color:var(--color-text-muted);font-size:.83rem">' +
      '<i class="fas fa-circle-exclamation" style="margin-right:6px"></i>Could not load participation data.</div>';
    return;
  }

  const d = res.data;

  // Points — show total with breakdown tooltip (election pts + poll pts)
  const totalPts    = d.member.total_points          ?? 0;
  const elecPts     = d.member.election_points_earned ?? 0;
  const pollPts     = d.member.poll_points_earned     ?? 0;
  const ptsEl       = document.getElementById('mv-points');
  ptsEl.textContent = totalPts;
  ptsEl.title       = `Election votes: ${elecPts} pts  |  Poll votes: ${pollPts} pts`;
  // Append small breakdown line under the total if there are any points
  const ptsBreakdown = document.getElementById('mv-points-breakdown');
  if(ptsBreakdown){
    ptsBreakdown.textContent = (totalPts > 0)
      ? `${elecPts} election + ${pollPts} poll`
      : '';
  }

  // ── Elections ──
  const elecWrap = document.getElementById('mv-elections');
  if (!d.election_participation.length) {
    elecWrap.innerHTML = '<div style="font-size:.82rem;color:var(--color-text-muted);padding:6px 0">No elections found.</div>';
  } else {
    elecWrap.innerHTML = d.election_participation.map(ep => {
      const statusColor = ep.election_status === 'open'
        ? '#00e5a0' : ep.election_status === 'closed' ? '#ff4d6a' : 'var(--color-text-muted)';
      const votedBadge = ep.voted
        ? `<span style="display:inline-flex;align-items:center;gap:4px;background:rgba(0,229,160,.12);color:#00e5a0;border:1px solid rgba(0,229,160,.25);font-size:.65rem;font-weight:700;padding:2px 8px;border-radius:20px;letter-spacing:.04em;flex-shrink:0">
             <i class="fas fa-circle-check" style="font-size:.55rem"></i>VOTED
           </span>`
        : `<span style="display:inline-flex;align-items:center;gap:4px;background:rgba(168,85,247,.1);color:var(--color-purple-400);border:1px solid rgba(168,85,247,.2);font-size:.65rem;font-weight:700;padding:2px 8px;border-radius:20px;letter-spacing:.04em;flex-shrink:0">
             <i class="fas fa-clock" style="font-size:.55rem"></i>PENDING
           </span>`;
      const votedAt = ep.voted_at ? fdt(ep.voted_at) : '—';
      const ptsEarned = ep.voted
        ? `<span style="background:rgba(168,85,247,.12);color:var(--color-purple-400);border:1px solid rgba(168,85,247,.2);font-size:.63rem;font-weight:700;padding:1px 7px;border-radius:20px">
             <i class="fas fa-star" style="font-size:.5rem;margin-right:2px"></i>+${ep.points_per_vote} pts
           </span>` : '';
      return `
        <div style="display:flex;align-items:flex-start;gap:12px;padding:10px 14px;margin-bottom:8px;
                    border:1px solid var(--color-border);border-radius:10px;
                    background:rgba(255,255,255,0.02)">
          <i class="fas fa-list-check" style="color:${statusColor};margin-top:2px;flex-shrink:0;font-size:.85rem"></i>
          <div style="flex:1;min-width:0">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px">
              <span style="font-weight:600;font-size:.88rem">${ep.election_name}</span>
              ${votedBadge}
              ${ptsEarned}
            </div>
            <div style="font-size:.75rem;color:var(--color-text-muted);display:flex;align-items:center;gap:14px;flex-wrap:wrap">
              <span><i class="fas fa-calendar-days" style="margin-right:4px;opacity:.5"></i>${fd(ep.start_date)} – ${fd(ep.end_date)}</span>
              ${ep.voted ? `<span><i class="fas fa-clock" style="margin-right:4px;opacity:.5"></i>Voted: ${votedAt}</span>` : ''}
            </div>
          </div>
        </div>`;
    }).join('');
  }

  // ── Polls ──
  const pollWrap = document.getElementById('mv-polls');
  const answeredPolls = d.poll_participation.filter(p => p.answered);
  const unansweredPolls = d.poll_participation.filter(p => !p.answered);

  if (!d.poll_participation.length) {
    pollWrap.innerHTML = '<div style="font-size:.82rem;color:var(--color-text-muted);padding:6px 0">No polls found.</div>';
  } else {
    let html = '';

    if (answeredPolls.length) {
      html += answeredPolls.map(pp => {
        const ptsEarned = `<span style="background:rgba(168,85,247,.12);color:var(--color-purple-400);border:1px solid rgba(168,85,247,.2);font-size:.63rem;font-weight:700;padding:1px 7px;border-radius:20px">
             <i class="fas fa-star" style="font-size:.5rem;margin-right:2px"></i>+${pp.points_per_vote} pts
           </span>`;
        const answeredAt = pp.chosen_option?.answered_at ? fdt(pp.chosen_option.answered_at) : '—';
        return `
          <div style="display:flex;align-items:flex-start;gap:12px;padding:10px 14px;margin-bottom:8px;
                      border:1px solid var(--color-border);border-radius:10px;
                      background:rgba(255,255,255,0.02)">
            <div style="width:10px;height:10px;border-radius:50%;background:${pp.chosen_option?.color||'#a855f7'};flex-shrink:0;margin-top:5px"></div>
            <div style="flex:1;min-width:0">
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:5px">
                <span style="font-weight:600;font-size:.85rem">${pp.question}</span>
                <span style="display:inline-flex;align-items:center;gap:4px;background:rgba(0,229,160,.12);color:#00e5a0;border:1px solid rgba(0,229,160,.25);font-size:.63rem;font-weight:700;padding:2px 8px;border-radius:20px;letter-spacing:.04em;flex-shrink:0">
                  <i class="fas fa-circle-check" style="font-size:.55rem"></i>ANSWERED
                </span>
                ${ptsEarned}
              </div>
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <div style="display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,0.05);border:1px solid var(--color-border);border-radius:8px;padding:4px 10px">
                  <div style="width:8px;height:8px;border-radius:50%;background:${pp.chosen_option?.color||'#a855f7'};flex-shrink:0"></div>
                  <span style="font-size:.78rem;font-weight:600;color:var(--color-text-secondary)">${pp.chosen_option?.text||'—'}</span>
                </div>
                <span style="font-size:.72rem;color:var(--color-text-muted)"><i class="fas fa-clock" style="margin-right:4px;opacity:.5"></i>${answeredAt}</span>
              </div>
            </div>
          </div>`;
      }).join('');
    }

    if (unansweredPolls.length) {
      html += `<div style="font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--color-text-muted);margin:${answeredPolls.length?'14px':0} 0 8px;opacity:.7">Not Answered</div>`;
      html += unansweredPolls.map(pp => `
        <div style="display:flex;align-items:center;gap:12px;padding:8px 14px;margin-bottom:6px;
                    border:1px solid rgba(255,255,255,0.05);border-radius:10px;opacity:.5">
          <i class="fas fa-square-poll-horizontal" style="color:var(--color-text-muted);flex-shrink:0;font-size:.8rem"></i>
          <span style="font-size:.82rem;color:var(--color-text-muted)">${pp.question}</span>
        </div>`).join('');
    }

    pollWrap.innerHTML = html;
  }

  document.getElementById('mv-content').style.display = 'block';
}

/* ═══════════════════════════════
   DELETE
═══════════════════════════════ */
function confirmDel(type,id,name){
  delType=type;delId=id;
  document.getElementById('del-label').textContent=`"${name}"`;
  document.getElementById('del-confirm-btn').onclick=deleteItem;
  openModal('modal-del');
}

async function deleteItem(){
  if(!delId)return;
  const action=delType==='election'?'elections':(delType==='candidate'?'candidates':'polls');
  const res=await apiCall(action,'DELETE',{id:delId});
  if(res.success){
    if(delType==='poll') document.getElementById('poll-results-card').style.display='none';
    toast(res.message);closeModal('modal-del');init();
  }
  else toast(res.message,'bad');
}
</script>
</body>
</html>