<?php
/**
 * sidebar_avatar.php
 * Place in: /member_panel/sidebar_avatar.php
 *
 * Shared include — renders the .s-avatar element for the sidebar user-badge.
 * Reads avatar_url from $_SESSION['member_avatar'] (set at login and after profile update).
 * Falls back to initials if no avatar exists.
 *
 * Usage: replace every <div class="s-avatar">...</div> in sidebar user-badge with:
 *   <?php include __DIR__ . '/sidebar_avatar.php'; ?>
 *
 * Requires:
 *   - $initials  (string, already htmlspecialchars'd)
 *   - $_SESSION['member_avatar'] (set by auth_api.php and member_profile_api.php)
 */

$_sa_url = $_SESSION['member_avatar'] ?? '';

// Build a web-accessible URL from the stored relative path
// stored as e.g. "uploads/avatars/avatar_3_1714000000.jpg"
// served from member_panel/ → need to go up one level
$_sa_src = '';
if ($_sa_url !== '') {
    // If already a full URL or absolute path, use as-is
    if (strpos($_sa_url, 'http') === 0 || strpos($_sa_url, '/') === 0) {
        $_sa_src = htmlspecialchars($_sa_url, ENT_QUOTES, 'UTF-8');
    } else {
        // Relative path stored from root: prepend "../" to reach it from member_panel/
        $_sa_src = htmlspecialchars('../' . $_sa_url, ENT_QUOTES, 'UTF-8');
    }
}
?>
<div class="s-avatar" style="overflow:hidden;position:relative;">
<?php if ($_sa_src !== ''): ?>
    <img src="<?= $_sa_src ?>"
         alt="Avatar"
         style="width:100%;height:100%;object-fit:cover;border-radius:inherit;display:block;"
         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
    <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center;"><?= $initials ?></span>
<?php else: ?>
    <?= $initials ?>
<?php endif; ?>
</div>
