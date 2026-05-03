<?php
// ============================================================
//  award_badges.php
//  Include this file anywhere you want badges auto-checked.
//  Called after: login, event attendance update, points update.
//
//  Usage:
//    require_once __DIR__ . '/award_badges.php';
//    award_badges($pdo, $member_id);
// ============================================================

function award_badges(PDO $pdo, int $member_id): array {
    // Fetch member data needed for all badge types
    $stmt = $pdo->prepare("
        SELECT m.events_attended,
               m.created_at,
               COALESCE(mp.total_points, 0) AS total_points
        FROM members m
        LEFT JOIN member_points mp ON mp.member_id = m.id
        WHERE m.id = ? AND m.deleted_at IS NULL AND m.status = 'active'
    ");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch();
    if (!$member) return [];

    $events_attended = (int)$member['events_attended'];
    $total_points    = (int)$member['total_points'];

    // Months since account creation (join date)
    $joinDate     = new DateTime($member['created_at']);
    $now          = new DateTime();
    $months_since = (int)$joinDate->diff($now)->days / 30;

    // Fetch all active badges
    $badges = $pdo->prepare("SELECT * FROM badges WHERE is_active = 1");
    $badges->execute();
    $allBadges = $badges->fetchAll();

    // Fetch already-earned badge IDs for this member
    $earned = $pdo->prepare("SELECT badge_id FROM member_badges WHERE member_id = ?");
    $earned->execute([$member_id]);
    $earnedIds = array_column($earned->fetchAll(), 'badge_id');

    $newlyAwarded = [];

    foreach ($allBadges as $badge) {
        if (in_array($badge['id'], $earnedIds)) continue; // already earned

        $qualifies = false;

        switch ($badge['category']) {
            case 'event':
                $qualifies = $events_attended >= $badge['threshold'];
                break;

            case 'points':
                $qualifies = $total_points >= $badge['threshold'];
                break;

            case 'system':
                // first_login: always qualifies when this function is called (they are logged in)
                // event_participant: same as event threshold 1
                if ($badge['slug'] === 'first_login') {
                    $qualifies = true;
                } elseif ($badge['slug'] === 'event_participant') {
                    $qualifies = $events_attended >= 1;
                }
                break;

            case 'duration':
                $qualifies = $months_since >= $badge['threshold'];
                break;
        }

        if ($qualifies) {
            try {
                $pdo->prepare(
                    "INSERT IGNORE INTO member_badges (member_id, badge_id, earned_at)
                     VALUES (?, ?, NOW())"
                )->execute([$member_id, $badge['id']]);
                $newlyAwarded[] = $badge;
            } catch (PDOException $e) {
                error_log('award_badges failed: ' . $e->getMessage());
            }
        }
    }

    return $newlyAwarded; // returns newly awarded badges so you can notify the user
}