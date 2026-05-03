<!DOCTYPE html>
<?php
require_once __DIR__ . '/auth_guard.php';
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements — Synctax Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <?php
    $csrf  = htmlspecialchars($_SESSION['csrf_token']   ?? '', ENT_QUOTES, 'UTF-8');
    $role  = htmlspecialchars($_SESSION['member_role']  ?? '', ENT_QUOTES, 'UTF-8');
    $name  = htmlspecialchars($_SESSION['member_name']  ?? '', ENT_QUOTES, 'UTF-8');
    $avatar = htmlspecialchars($_SESSION['member_avatar'] ?? '', ENT_QUOTES, 'UTF-8');
    ?>
    <meta name="csrf-token"  content="<?= $csrf ?>">
    <meta name="member-role" content="<?= $role ?>">
    <meta name="member-name" content="<?= $name ?>">
    <meta name="member-avatar" content="<?= $avatar ?>">
    <style>
        .icon-group {
            margin-bottom: 15px;
        }
        .icon-group h4 {
            font-size: 13px;
            margin-bottom: 6px;
            color: #aaa;
        }
        .icon-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }
        .icon-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 10px;
            border-radius: 10px;
            border: 1px solid #333;
            cursor: pointer;
            transition: 0.2s;
        }
        .icon-box i {
            font-size: 18px;
        }
        .icon-box span {
            font-size: 11px;
            margin-top: 4px;
        }
        .icon-box:hover {
            background: rgba(255,255,255,0.05);
        }
        #iconPicker input[type="radio"] {
            display: none;
        }
        #iconPicker input[type="radio"]:checked + .icon-box {
            border-color: #a855f7;
            background: rgba(168,85,247,0.15);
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
            <li class="nav-item">
                <a class="nav-link" href="index.php" data-label="Dashboard">
                    <i class="fas fa-chart-line"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-members.php" data-label="Members">
                    <i class="fas fa-users"></i>
                    <span class="nav-text">Manage Members</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-events.php" data-label="Events">
                    <i class="fas fa-calendar-alt"></i>
                    <span class="nav-text">Manage Events</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="manage-announcements.php" data-label="Announcements">
                    <i class="fas fa-bullhorn"></i>
                    <span class="nav-text">Manage Announcements</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-voting.php" data-label="Voting">
                    <i class="fas fa-vote-yea"></i>
                    <span class="nav-text">Manage Voting</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="assign-points.php" data-label="Points">
                    <i class="fas fa-star"></i>
                    <span class="nav-text">Assign Points</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="profile.php" data-label="Profile">
                    <i class="fas fa-user-circle"></i>
                    <span class="nav-text">Profile</span>
                </a>
            </li>
            <li class="nav-item admin-only" style="display:none;">
                <a class="nav-link" href="#" id="auditLogLink" data-label="Audit Log">
                    <i class="fas fa-clipboard-list"></i>
                    <span class="nav-text">Audit Log</span>
                </a>
            </li>
        </ul>

        <button class="btn-logout" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text logout-text">Logout</span>
        </button>
    </nav>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ══ MAIN WRAPPER ══ -->
    <div class="main-wrapper" id="mainWrapper">

        <header class="top-header">
            <button class="btn-menu-toggle-mobile" id="mobileMenuToggle" aria-label="Open sidebar">
                <i class="fas fa-bars"></i>
            </button>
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
                <div class="s-avatar" id="headerAvatar">
                    <img class="av-photo" id="headerAvatarImg" src="" alt="Profile picture"
                         onerror="this.style.display='none';document.getElementById('headerAvatarIni').style.display='flex';">
                    <span class="av-ini" id="headerAvatarIni"></span>
                </div>
                <span class="header-username"></span>
            </div>
        </header>

        <main class="main-content">

            <!-- ===== PAGE HEADER (UPDATED) ===== -->
            <div class="page-header">
                <div style="display:flex; align-items:center; justify-content:space-between; width:100%; flex-wrap:wrap; gap:12px;">
                    <div>
                        <h1 style="font-size:1.75rem;font-weight:800;font-family:'Unbounded',sans-serif;background:var(--gradient-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;margin:0;">
                            Announcements
                        </h1>
                        <p style="color:var(--color-text-secondary);font-size:0.85rem;margin-top:4px;margin-bottom:0;">
                            Post, edit, pin, and remove announcements for your members and public visitors.
                        </p>
                    </div>
                    <button class="btn-add-ann" id="openCreateModal">
                        <i class="fas fa-plus"></i> New Announcement
                    </button>
                </div>
            </div>

            <!-- Stat chips -->
            <div class="ann-stats" id="annStats">
                <div class="ann-stat-box">
                    <div class="ann-stat-icon"><i class="fas fa-layer-group"></i></div>
                    <div class="ann-stat-info">
                        <div class="num" id="statTotal">—</div>
                        <div class="lbl">Total</div>
                    </div>
                </div>
                <div class="ann-stat-box">
                    <div class="ann-stat-icon" style="background:rgba(167,139,250,0.12);border-color:rgba(167,139,250,0.2);color:#a78bfa;">
                        <i class="fas fa-thumbtack"></i>
                    </div>
                    <div class="ann-stat-info">
                        <div class="num" id="statPinned">—</div>
                        <div class="lbl">Pinned</div>
                    </div>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="ann-toolbar">
                <div class="filter-tabs" id="filterTabs">
                    <button class="filter-tab active" data-filter="all">All</button>
                    <button class="filter-tab" data-filter="new">New</button>
                    <button class="filter-tab" data-filter="event">Events</button>
                    <button class="filter-tab" data-filter="update">Updates</button>
                    <button class="filter-tab" data-filter="important">Important</button>
                    <button class="filter-tab" data-filter="academic">Academic</button>
                </div>
                <div class="ann-search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" class="ann-search-input" id="annSearch" placeholder="Search announcements…">
                </div>
            </div>

            <div class="announcement-list" id="announcementList"></div>
            <div class="ann-empty" id="annEmpty" style="display:none;">
                <i class="fas fa-inbox"></i>
                <p>No announcements found.</p>
            </div>

        </main>
    </div>
</div>

<!-- ══ CREATE / EDIT MODAL ══ -->
<div class="modal-overlay" id="createModal">
    <div class="modal-box">
        <div class="modal-head">
            <h5 id="modalTitle"><i class="fas fa-plus-circle"></i> New Announcement</h5>
            <button class="btn-modal-x" id="closeCreateModal"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="f-grp">
                <label class="f-lbl"><span class="req">*</span> Title</label>
                <input type="text" class="f-input" id="fTitle" placeholder="Announcement title…">
            </div>
            <div class="f-grp">
                <label class="f-lbl"><span class="req">*</span> Type</label>
                <select class="f-sel" id="fType">
                    <option value="new">New</option>
                    <option value="event">Event</option>
                    <option value="update">Update</option>
                    <option value="important">Important</option>
                    <option value="academic">Academic</option>
                </select>
            </div>
            <div class="f-grp">
                <label class="f-lbl">Icon</label>
                <div class="icon-picker" id="iconPicker"></div>
            </div>
            <div class="f-grp">
                <label class="f-lbl"><span class="req">*</span> Display Visibility</label>
                <div class="vis-options">
                    <div class="vis-option">
                        <input type="radio" name="visibility" id="vis-public" value="public" checked>
                        <label class="vis-label" for="vis-public">
                            <i class="fas fa-globe"></i>
                            <span>Public</span>
                            <small>Visible to everyone on the public site</small>
                        </label>
                    </div>
                    <div class="vis-option">
                        <input type="radio" name="visibility" id="vis-members" value="private">
                        <label class="vis-label" for="vis-members">
                            <i class="fas fa-users"></i>
                            <span>Members Only</span>
                            <small>Only visible in the member portal</small>
                        </label>
                    </div>
                    <div class="vis-option">
                        <input type="radio" name="visibility" id="vis-both" value="both">
                        <label class="vis-label" for="vis-both">
                            <i class="fas fa-layer-group"></i>
                            <span>Both</span>
                            <small>Shown on both public and member pages</small>
                        </label>
                    </div>
                </div>
            </div>
            <div class="f-grp">
                <label class="f-lbl"><span class="req">*</span> Preview Text</label>
                <input type="text" class="f-input" id="fPreview" placeholder="Short summary shown in the list…">
            </div>
            <div class="f-grp">
                <label class="f-lbl"><span class="req">*</span> Full Content</label>
                <textarea class="f-ta" id="fBody" rows="5" placeholder="Full announcement content…"></textarea>
            </div>
            <div class="toggle-row">
                <div class="toggle-row-info">
                    <i class="fas fa-thumbtack"></i>
                    <div>
                        <span>Pin this announcement</span>
                        <small>Pinned announcements appear at the top of the list</small>
                    </div>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" id="fPin">
                    <span class="toggle-slider"></span>
                </label>
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn-cancel-modal" id="closeCreateModal2">Cancel</button>
            <button class="btn-save-modal" id="saveAnnBtn">
                <i class="fas fa-paper-plane"></i> <span id="saveBtnText">Publish</span>
            </button>
        </div>
    </div>
</div>

<!-- ══ DELETE MODAL ══ -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box delete-modal-box">
        <div class="modal-body" style="padding:32px 24px 24px;">
            <div class="delete-ring"><i class="fas fa-trash-alt"></i></div>
            <h5>Delete Announcement?</h5>
            <p>You are about to delete:</p>
            <p class="ann-to-delete" id="deleteTargetTitle">—</p>
            <p style="font-size:0.82rem;margin-top:8px;color:var(--color-text-muted);">This action cannot be undone.</p>
        </div>
        <div class="modal-foot" style="justify-content:center;">
            <button class="btn-cancel-modal" id="closeDeleteModal">Cancel</button>
            <button class="btn-confirm-delete" id="confirmDeleteBtn"><i class="fas fa-trash-alt"></i> Delete</button>
        </div>
    </div>
</div>

<!-- ══ DETAIL POPUP ══ -->
<div class="detail-overlay" id="detailOverlay">
    <div class="detail-box">
        <div class="detail-top-bar"></div>
        <div class="detail-head">
            <div class="detail-head-icon" id="dIcon"></div>
            <div class="detail-head-info">
                <div class="detail-badges" id="dBadges"></div>
                <div class="detail-title" id="dTitle"></div>
                <div class="detail-meta" id="dMeta"></div>
            </div>
            <button class="btn-detail-x" id="closeDetailBtn"><i class="fas fa-times"></i></button>
        </div>
        <div class="detail-body">
            <div class="detail-preview-block" id="dPreview"></div>
            <div class="detail-section-label">
                <i class="fas fa-align-left" style="color:var(--color-purple-400);"></i> Full Announcement
            </div>
            <div class="detail-full-body" id="dBody"></div>
        </div>
    </div>
</div>

<!-- TOAST -->
<div class="toast-wrap" id="toastWrap"></div>

<script src="navbar.js"></script>
<script>
const API = '../api/announcements_api.php';

const metaName = document.querySelector('meta[name="member-name"]');
const metaRole = document.querySelector('meta[name="member-role"]');
const name = metaName ? metaName.content : '';
const role = metaRole ? metaRole.content : '';
const avatar = (document.querySelector('meta[name="member-avatar"]') || {}).content || '';
const ini    = initials(name);

document.querySelector('.user-name').textContent = name;
document.querySelector('.user-pts').textContent = role.charAt(0).toUpperCase() + role.slice(1);
document.querySelector('.header-username').textContent = name;

setAvatarEl(
    document.getElementById('sidebarAvatarImg'),
    document.getElementById('sidebarAvatarIni'),
    avatar, ini
);
setAvatarEl(
    document.getElementById('headerAvatarImg'),
    document.getElementById('headerAvatarIni'),
    avatar, ini
);

/* ══════════════════════════════════════════════════════
   STATE
══════════════════════════════════════════════════════ */
let announcements   = [];
let editingId       = null;
let deleteTargetId  = null;
let currentFilter   = 'all';
let currentSearch   = '';
let selectedIcon    = 'fa-bullhorn';

/* ══════════════════════════════════════════════════════
   API HELPERS
══════════════════════════════════════════════════════ */
async function apiFetch(method, body = null) {
    const opts = { method, headers: { 'Content-Type': 'application/json' } };
    if (body) opts.body = JSON.stringify(body);
    const res  = await fetch(API, opts);
    return res.json();
}

/* ══════════════════════════════════════════════════════
   LOAD FROM DB
══════════════════════════════════════════════════════ */
async function loadAnnouncements() {
    try {
        const res = await apiFetch('GET');
        if (res.success) {
            announcements = res.data.map(row => ({
                id:         parseInt(row.id),
                title:      row.title,
                type:       row.type,
                icon:       row.icon || 'fa-bullhorn',
                visibility: row.audience,
                pinned:     row.is_pinned == 1,
                preview:    row.preview,
                body:       row.content,
                date:       row.date,
                ts:         parseInt(row.ts),
            }));
            renderList();
            updateStats();
        } else {
            toast('Failed to load announcements.', 'danger');
        }
    } catch (e) {
        toast('Network error loading announcements.', 'danger');
        console.error(e);
    }
}

/* ══════════════════════════════════════════════════════
   ICON PICKER
══════════════════════════════════════════════════════ */
const iconGroups = {
    General: [
        { icon: 'fa-bullhorn', label: 'Announcement' },
        { icon: 'fa-comment', label: 'Message' },
        { icon: 'fa-thumbtack', label: 'Reminder' }
    ],
    Events: [
        { icon: 'fa-calendar-alt', label: 'Event' },
        { icon: 'fa-trophy', label: 'Achievement' },
        { icon: 'fa-graduation-cap', label: 'Academic' }
    ],
    Alerts: [
        { icon: 'fa-exclamation-triangle', label: 'Alert' },
        { icon: 'fa-exclamation-circle', label: 'Important' },
        { icon: 'fa-bell', label: 'Notification' }
    ],
    Community: [
        { icon: 'fa-heart', label: 'Community' },
        { icon: 'fa-users', label: 'Members' },
        { icon: 'fa-star', label: 'Highlight' }
    ]
};

function renderIconPicker(current = 'fa-bullhorn') {
    selectedIcon = current;
    let html = '';
    Object.keys(iconGroups).forEach(group => {
        html += `<div class="icon-group"><h4>${group}</h4><div class="icon-grid">`;
        iconGroups[group].forEach(item => {
            html += `
                <label>
                    <input type="radio" name="icon" value="${item.icon}" ${item.icon === current ? 'checked' : ''}>
                    <div class="icon-box">
                        <i class="fas ${item.icon}"></i>
                        <span>${item.label}</span>
                    </div>
                </label>
            `;
        });
        html += `</div></div>`;
    });
    document.getElementById('iconPicker').innerHTML = html;
    document.querySelectorAll('#iconPicker input[name="icon"]').forEach(inp => {
        inp.addEventListener('change', () => { selectedIcon = inp.value; });
    });
}

/* ══════════════════════════════════════════════════════
   HELPERS
══════════════════════════════════════════════════════ */
function typeBadgeHtml(type) {
    const map = { new:'badge-new', event:'badge-event', update:'badge-update', important:'badge-important', academic:'badge-academic' };
    return `<span class="badge-pill ${map[type] || 'badge-new'}">${type.toUpperCase()}</span>`;
}
function visChipHtml(vis) {
    const map = {
        public:  '<i class="fas fa-globe"></i> Public',
        private: '<i class="fas fa-users"></i> Members Only',
        both:    '<i class="fas fa-layer-group"></i> Both'
    };
    return `<span class="vis-chip ${vis}">${map[vis] || vis}</span>`;
}
function toast(msg, type = 'success') {
    const wrap = document.getElementById('toastWrap');
    const el   = document.createElement('div');
    el.className   = `toast-msg ${type}`;
    el.innerHTML   = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${msg}`;
    wrap.appendChild(el);
    setTimeout(() => {
        el.style.opacity   = '0';
        el.style.transform = 'translateY(12px)';
        el.style.transition = 'all 0.3s';
        setTimeout(() => el.remove(), 300);
    }, 3000);
}
function updateStats() {
    document.getElementById('statTotal').textContent  = announcements.length;
    document.getElementById('statPinned').textContent = announcements.filter(a => a.pinned).length;
}

/* ══════════════════════════════════════════════════════
   RENDER LIST
══════════════════════════════════════════════════════ */
function renderList() {
    const q = currentSearch.toLowerCase();
    let filtered = announcements.filter(a => {
        const matchType   = currentFilter === 'all' || a.type === currentFilter;
        const matchSearch = !q || a.title.toLowerCase().includes(q) || a.preview.toLowerCase().includes(q);
        return matchType && matchSearch;
    });
    filtered.sort((a, b) => b.pinned - a.pinned || b.ts - a.ts);

    const list  = document.getElementById('announcementList');
    const empty = document.getElementById('annEmpty');

    if (!filtered.length) {
        list.innerHTML = '';
        empty.style.display = 'block';
        return;
    }
    empty.style.display = 'none';

    list.innerHTML = filtered.map(a => `
        <div class="announcement-item ann-type-${a.type}${a.pinned ? ' pinned' : ''}" data-id="${a.id}">
            <div class="announcement-header" onclick="toggleBody(${a.id}, event)">
                <div class="announcement-avatar"><i class="fas ${a.icon}"></i></div>
                <div class="announcement-main">
                    <div class="announcement-title-row">
                        <span class="announcement-title">
                            ${a.pinned ? '<i class="fas fa-thumbtack pin-icon"></i>' : ''}
                            ${a.title}
                        </span>
                        ${typeBadgeHtml(a.type)}
                        ${visChipHtml(a.visibility)}
                    </div>
                    <div class="announcement-preview">${a.preview}</div>
                    <div class="announcement-meta">
                        <span class="announcement-time"><i class="fas fa-clock"></i>${a.date}</span>
                    </div>
                </div>
                <button class="announcement-toggle" id="toggle-${a.id}" aria-label="Expand">
                    <i class="fas fa-chevron-down"></i>
                </button>
            </div>
            <div class="announcement-body" id="body-${a.id}">${a.body}</div>
            <div class="admin-actions">
                <span class="actions-label">Actions</span>
                <button class="btn-action btn-pin" onclick="pinAnn(${a.id})">
                    <i class="fas fa-thumbtack"></i>${a.pinned ? 'Unpin' : 'Pin'}
                </button>
                <button class="btn-action btn-edit ml-auto" onclick="openEditModal(${a.id})">
                    <i class="fas fa-pen"></i> Edit
                </button>
                <button class="btn-action btn-delete" onclick="openDeleteModal(${a.id})">
                    <i class="fas fa-trash-alt"></i> Delete
                </button>
            </div>
        </div>
    `).join('');
}

/* ══════════════════════════════════════════════════════
   TOGGLE BODY (accordion)
══════════════════════════════════════════════════════ */
function toggleBody(id, e) {
    if (e.target.closest('.admin-actions') || e.target.closest('.announcement-toggle')) return;
    const body   = document.getElementById(`body-${id}`);
    const btn    = document.getElementById(`toggle-${id}`);
    const isOpen = body.classList.contains('open');
    document.querySelectorAll('.announcement-body.open').forEach(b => b.classList.remove('open'));
    document.querySelectorAll('.announcement-toggle').forEach(b => b.classList.remove('open'));
    if (!isOpen) { body.classList.add('open'); btn.classList.add('open'); }
}

/* ══════════════════════════════════════════════════════
   PIN TOGGLE
══════════════════════════════════════════════════════ */
async function pinAnn(id) {
    const a = announcements.find(x => x.id === id); if (!a) return;
    try {
        const res = await apiFetch('PATCH', { id });
        if (res.success) {
            a.pinned = res.is_pinned === 1;
            renderList(); updateStats();
            toast(a.pinned ? `"${a.title}" pinned!` : `"${a.title}" unpinned.`);
        } else {
            toast('Failed to update pin.', 'danger');
        }
    } catch (e) {
        toast('Network error.', 'danger');
    }
}

/* ══════════════════════════════════════════════════════
   CREATE / EDIT MODAL
══════════════════════════════════════════════════════ */
function openCreateModal() {
    editingId = null;
    document.getElementById('modalTitle').innerHTML   = '<i class="fas fa-plus-circle"></i> New Announcement';
    document.getElementById('saveBtnText').textContent = 'Publish';
    document.getElementById('fTitle').value   = '';
    document.getElementById('fType').value    = 'new';
    document.getElementById('fPreview').value = '';
    document.getElementById('fBody').value    = '';
    document.getElementById('fPin').checked   = false;
    document.querySelector('input[name="visibility"][value="public"]').checked = true;
    renderIconPicker('fa-bullhorn');
    document.getElementById('createModal').classList.add('active');
}

function openEditModal(id) {
    editingId = id;
    const a = announcements.find(x => x.id === id);
    document.getElementById('modalTitle').innerHTML   = '<i class="fas fa-pen"></i> Edit Announcement';
    document.getElementById('saveBtnText').textContent = 'Save Changes';
    document.getElementById('fTitle').value   = a.title;
    document.getElementById('fType').value    = a.type;
    document.getElementById('fPreview').value = a.preview;
    document.getElementById('fBody').value    = a.body;
    document.getElementById('fPin').checked   = a.pinned;
    const visEl = document.querySelector(`input[name="visibility"][value="${a.visibility}"]`);
    if (visEl) visEl.checked = true;
    renderIconPicker(a.icon);
    document.getElementById('createModal').classList.add('active');
}

function closeCreateModal() {
    document.getElementById('createModal').classList.remove('active');
}

document.getElementById('openCreateModal').addEventListener('click', openCreateModal);
document.getElementById('closeCreateModal').addEventListener('click', closeCreateModal);
document.getElementById('closeCreateModal2').addEventListener('click', closeCreateModal);
document.getElementById('createModal').addEventListener('click', e => {
    if (e.target === e.currentTarget) closeCreateModal();
});

/* ══════════════════════════════════════════════════════
   SAVE — POST (create) or PUT (edit)
══════════════════════════════════════════════════════ */
document.getElementById('saveAnnBtn').addEventListener('click', async () => {
    const title   = document.getElementById('fTitle').value.trim();
    const preview = document.getElementById('fPreview').value.trim();
    const body    = document.getElementById('fBody').value.trim();

    if (!title || !preview || !body) {
        toast('Please fill in all required fields.', 'danger');
        return;
    }

    const type       = document.getElementById('fType').value;
    const is_pinned  = document.getElementById('fPin').checked ? 1 : 0;
    const visEl      = document.querySelector('input[name="visibility"]:checked');
    const audience   = visEl ? visEl.value : 'public';

    const payload = { title, preview, content: body, type, icon: selectedIcon, audience, is_pinned };

    try {
        if (editingId) {
            payload.id = editingId;
            const res = await apiFetch('PUT', payload);
            if (res.success) {
                const a = announcements.find(x => x.id === editingId);
                Object.assign(a, { title, type, pinned: !!is_pinned, visibility: audience, preview, body, icon: selectedIcon });
                toast(`"${title}" updated!`);
            } else {
                toast(res.message || 'Update failed.', 'danger'); return;
            }
        } else {
            const res = await apiFetch('POST', payload);
            if (res.success) {
                const row = res.data;
                announcements.unshift({
                    id:         parseInt(row.id),
                    title:      row.title,
                    type:       row.type,
                    icon:       row.icon || 'fa-bullhorn',
                    visibility: row.audience,
                    pinned:     row.is_pinned == 1,
                    preview:    row.preview,
                    body:       row.content,
                    date:       row.date,
                    ts:         parseInt(row.ts),
                });
                toast(`"${title}" published!`);
            } else {
                toast(res.message || 'Create failed.', 'danger'); return;
            }
        }
        closeCreateModal();
        renderList();
        updateStats();
    } catch (e) {
        toast('Network error.', 'danger');
        console.error(e);
    }
});

/* ══════════════════════════════════════════════════════
   DELETE
══════════════════════════════════════════════════════ */
function openDeleteModal(id) {
    deleteTargetId = id;
    const a = announcements.find(x => x.id === id);
    document.getElementById('deleteTargetTitle').textContent = `"${a.title}"`;
    document.getElementById('deleteModal').classList.add('active');
}
function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('active');
}

document.getElementById('closeDeleteModal').addEventListener('click', closeDeleteModal);
document.getElementById('deleteModal').addEventListener('click', e => {
    if (e.target === e.currentTarget) closeDeleteModal();
});
document.getElementById('confirmDeleteBtn').addEventListener('click', async () => {
    const a = announcements.find(x => x.id === deleteTargetId);
    const title = a ? a.title : '';
    try {
        const res = await apiFetch('DELETE', { id: deleteTargetId });
        if (res.success) {
            announcements = announcements.filter(x => x.id !== deleteTargetId);
            closeDeleteModal();
            renderList();
            updateStats();
            toast(`"${title}" deleted.`, 'danger');
        } else {
            toast(res.message || 'Delete failed.', 'danger');
        }
    } catch (e) {
        toast('Network error.', 'danger');
    }
});

/* ══════════════════════════════════════════════════════
   FILTER + SEARCH
══════════════════════════════════════════════════════ */
document.getElementById('filterTabs').addEventListener('click', e => {
    const tab = e.target.closest('.filter-tab'); if (!tab) return;
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    currentFilter = tab.dataset.filter;
    renderList();
});
document.getElementById('annSearch').addEventListener('input', function () {
    currentSearch = this.value;
    renderList();
});

/* ══════════════════════════════════════════════════════
   DETAIL POPUP
══════════════════════════════════════════════════════ */
const detailOverlay = document.getElementById('detailOverlay');
const TYPE_COLORS   = {
    new:       { bg: 'rgba(168,85,247,0.18)',  color: '#c084fc' },
    event:     { bg: 'rgba(52,211,153,0.15)',  color: '#34d399' },
    update:    { bg: 'rgba(251,191,36,0.15)',  color: '#fbbf24' },
    important: { bg: 'rgba(248,113,113,0.15)', color: '#f87171' },
    academic:  { bg: 'rgba(45,212,191,0.15)',  color: '#2dd4bf' },
};
const TYPE_LABELS = { new:'New', event:'Event', update:'Update', important:'Important', academic:'Academic' };
const VIS_LABELS  = { public:'Public', private:'Members Only', both:'Both' };

function openDetailPopup(id) {
    const a = announcements.find(x => x.id === id); if (!a) return;
    const tc   = TYPE_COLORS[a.type] || TYPE_COLORS.new;
    const dIcon = document.getElementById('dIcon');
    dIcon.style.background = tc.bg;
    dIcon.style.color      = tc.color;
    dIcon.innerHTML        = `<i class="fas ${a.icon}"></i>`;

    document.getElementById('dBadges').innerHTML =
        `<span class="badge-pill badge-${a.type}">${TYPE_LABELS[a.type] || a.type}</span>` +
        (a.pinned
            ? `<span class="badge-pill" style="background:rgba(167,139,250,0.15);color:#a78bfa;border-color:rgba(167,139,250,0.35);">
                   <i class="fas fa-thumbtack" style="font-size:9px;margin-right:3px;"></i>Pinned
               </span>` : '') +
        (a.visibility
            ? `<span class="badge-pill" style="background:rgba(255,255,255,0.05);color:var(--color-text-muted);border-color:var(--color-border);font-size:0.6rem;">
                   ${VIS_LABELS[a.visibility] || a.visibility}
               </span>` : '');

    document.getElementById('dTitle').innerHTML = (a.pinned ? `<i class="fas fa-thumbtack pin-icon"></i>` : '') + a.title;
    document.getElementById('dMeta').innerHTML  = `<span><i class="fas fa-clock"></i>${a.date}</span>`;
    document.getElementById('dPreview').textContent = a.preview;
    document.getElementById('dBody').textContent    = a.body;
    detailOverlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeDetailPopup() {
    detailOverlay.classList.remove('open');
    document.body.style.overflow = '';
}

document.getElementById('closeDetailBtn').addEventListener('click', closeDetailPopup);
detailOverlay.addEventListener('click', e => { if (e.target === detailOverlay) closeDetailPopup(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDetailPopup(); });

document.getElementById('announcementList').addEventListener('click', e => {
    if (e.target.closest('.admin-actions') || e.target.closest('.announcement-toggle')) return;
    const item = e.target.closest('.announcement-item');
    if (item) openDetailPopup(parseInt(item.dataset.id));
});

/* ══════════════════════════════════════════════════════
   INIT
══════════════════════════════════════════════════════ */
renderIconPicker();
loadAnnouncements();

/* ── Helpers ── */
function initials(name) {
    return (name || '?').split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();
}
function setAvatarEl(imgEl, iniEl, url, ini) {
    if (!imgEl || !iniEl) return;
    if (url) {
        imgEl.src = url; imgEl.style.display = 'block'; iniEl.style.display = 'none';
    } else {
        imgEl.src = ''; imgEl.style.display = 'none';
        iniEl.textContent = ini; iniEl.style.display = 'flex';
    }
}
</script>
</body>
</html>