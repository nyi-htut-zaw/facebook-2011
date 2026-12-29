<?php
declare(strict_types=1);

if (!defined('THEFACEBOOK_INIT')) {
    exit('Direct access not permitted.');
}

function tf_get_user(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT u.*, p.full_name AS partner_name
         FROM users u
         LEFT JOIN users p ON p.id = u.partner_user_id
         WHERE u.id = :id'
    );
    $stmt->execute([':id' => $userId]);
    return $stmt->fetch() ?: null;
}

function tf_friendship_info(PDO $pdo, int $viewerId, int $targetId): array
{
    if ($viewerId === $targetId) {
        return ['state' => 'self', 'row' => null];
    }
    $stmt = $pdo->prepare(
        'SELECT * FROM friendships
         WHERE (requester_id = :u1 AND addressee_id = :u2)
            OR (requester_id = :u2b AND addressee_id = :u1b)
         LIMIT 1'
    );
    $stmt->execute([':u1' => $viewerId, ':u2' => $targetId, ':u2b' => $targetId, ':u1b' => $viewerId]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['state' => 'none', 'row' => null];
    }
    if ($row['status'] === 'accepted') {
        return ['state' => 'friends', 'row' => $row];
    }
    return ((int)$row['requester_id'] === $viewerId)
        ? ['state' => 'outgoing_pending', 'row' => $row]
        : ['state' => 'incoming_pending', 'row' => $row];
}

function tf_get_friends(PDO $pdo, int $userId, ?int $limit = null): array
{
    $sql = "SELECT u.id, u.first_name, u.last_name, u.full_name, u.avatar_path, u.avatar_theme,
                   u.current_city, u.education_college, u.work_employer, u.work_position, u.birthday, u.last_active
            FROM friendships f
            JOIN users u ON u.id = CASE WHEN f.requester_id = :u1 THEN f.addressee_id ELSE f.requester_id END
            WHERE (f.requester_id = :u2 OR f.addressee_id = :u3)
              AND f.status = 'accepted'
            ORDER BY u.full_name ASC";
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int)$limit;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':u1' => $userId, ':u2' => $userId, ':u3' => $userId]);
    return $stmt->fetchAll();
}

function tf_count_friends(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM friendships WHERE (requester_id = :u1 OR addressee_id = :u2) AND status = 'accepted'"
    );
    $stmt->execute([':u1' => $userId, ':u2' => $userId]);
    return (int)$stmt->fetchColumn();
}

function tf_get_mutual_friends(PDO $pdo, int $userA, int $userB): array
{
    if ($userA === $userB) {
        return [];
    }
    $stmt = $pdo->prepare(
        "SELECT u.id, u.full_name, u.avatar_path, u.avatar_theme
         FROM users u
         WHERE u.id IN (
             SELECT CASE WHEN requester_id = :a1 THEN addressee_id ELSE requester_id END
             FROM friendships WHERE (requester_id = :a2 OR addressee_id = :a3) AND status = 'accepted'
         )
         AND u.id IN (
             SELECT CASE WHEN requester_id = :b1 THEN addressee_id ELSE requester_id END
             FROM friendships WHERE (requester_id = :b2 OR addressee_id = :b3) AND status = 'accepted'
         )
         ORDER BY u.full_name ASC"
    );
    $stmt->execute([':a1' => $userA, ':a2' => $userA, ':a3' => $userA, ':b1' => $userB, ':b2' => $userB, ':b3' => $userB]);
    return $stmt->fetchAll();
}

/**
 * People You May Know ("Find More Friends" widget in right sidebar!)
 */
function tf_get_friend_suggestions(PDO $pdo, int $userId, int $limit = 6): array
{
    $stmt = $pdo->prepare(
        "SELECT u.id, u.first_name, u.last_name, u.full_name, u.avatar_path, u.avatar_theme,
                u.education_college, u.current_city,
                (
                    SELECT COUNT(*) FROM friendships f1
                    JOIN friendships f2
                      ON (CASE WHEN f1.requester_id = :m1 THEN f1.addressee_id ELSE f1.requester_id END)
                       = (CASE WHEN f2.requester_id = u.id THEN f2.addressee_id ELSE f2.requester_id END)
                    WHERE (f1.requester_id = :m2 OR f1.addressee_id = :m3) AND f1.status = 'accepted'
                      AND (f2.requester_id = u.id OR f2.addressee_id = u.id) AND f2.status = 'accepted'
                ) AS mutual_count
         FROM users u
         WHERE u.id <> :me
           AND u.privacy_searchable = TRUE
           AND u.id NOT IN (
               SELECT CASE WHEN requester_id = :e1 THEN addressee_id ELSE requester_id END
               FROM friendships WHERE requester_id = :e2 OR addressee_id = :e3
           )
         ORDER BY mutual_count DESC, u.id ASC
         LIMIT " . (int)$limit
    );
    $stmt->execute([
        ':m1' => $userId, ':m2' => $userId, ':m3' => $userId,
        ':me' => $userId,
        ':e1' => $userId, ':e2' => $userId, ':e3' => $userId,
    ]);
    return $stmt->fetchAll();
}

function tf_add_notification(PDO $pdo, int $recipientId, int $actorId, string $type, string $message, string $linkUrl): void
{
    if ($recipientId <= 0 || $recipientId === $actorId) {
        return;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, actor_id, notif_type, message, link_url)
         VALUES (:u, :a, :t, :m, :l)'
    );
    $stmt->execute([
        ':u' => $recipientId,
        ':a' => $actorId,
        ':t' => $type,
        ':m' => $message,
        ':l' => $linkUrl,
    ]);
}

function tf_can_view_profile(PDO $pdo, array $viewer, array $target): bool
{
    $vid = (int)$viewer['id'];
    $tid = (int)$target['id'];
    if ($vid === $tid) return true;

    $rule = (string)($target['privacy_profile'] ?? 'everyone');
    if ($rule === 'everyone') return true;

    $f = tf_friendship_info($pdo, $vid, $tid);
    if ($f['state'] === 'friends') return true;

    if ($rule === 'friends_of_friends') {
        return !empty(tf_get_mutual_friends($pdo, $vid, $tid));
    }
    return false;
}

function tf_can_post_on_wall(PDO $pdo, array $viewer, array $target): bool
{
    $vid = (int)$viewer['id'];
    $tid = (int)$target['id'];
    if ($vid === $tid) return true;

    $rule = (string)($target['privacy_wall'] ?? 'friends');
    if ($rule === 'everyone') return true;

    $f = tf_friendship_info($pdo, $vid, $tid);
    return $f['state'] === 'friends';
}

/**
 * Hydrate an array of feed_posts rows with likes, viewer_liked, and comments (+ comment likes!).
 */
function tf_hydrate_feed_posts(PDO $pdo, array $posts, int $viewerId): array
{
    if (empty($posts)) {
        return [];
    }
    $postIds = array_map(static fn($p) => (int)$p['id'], $posts);
    $ph = implode(',', array_fill(0, count($postIds), '?'));

    // Fetch post likes
    $lStmt = $pdo->prepare(
        "SELECT pl.post_id, pl.user_id, u.full_name
         FROM post_likes pl
         JOIN users u ON u.id = pl.user_id
         WHERE pl.post_id IN ({$ph})
         ORDER BY pl.created_at ASC"
    );
    $lStmt->execute($postIds);
    $likesByPost = [];
    foreach ($lStmt->fetchAll() as $lr) {
        $likesByPost[(int)$lr['post_id']][] = $lr;
    }

    // Fetch comments + comment like counts + viewer liked comment
    $cStmt = $pdo->prepare(
        "SELECT c.*, u.full_name AS author_name, u.avatar_path AS author_avatar, u.avatar_theme AS author_theme,
                (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.id) AS like_count,
                EXISTS(SELECT 1 FROM comment_likes cl2 WHERE cl2.comment_id = c.id AND cl2.user_id = ?) AS viewer_liked
         FROM post_comments c
         JOIN users u ON u.id = c.author_id
         WHERE c.post_id IN ({$ph})
         ORDER BY c.created_at ASC"
    );
    $cStmt->execute(array_merge([$viewerId], $postIds));
    $commentsByPost = [];
    foreach ($cStmt->fetchAll() as $cr) {
        $commentsByPost[(int)$cr['post_id']][] = $cr;
    }

    foreach ($posts as &$post) {
        $pid = (int)$post['id'];
        $pLikes = $likesByPost[$pid] ?? [];
        $post['likes'] = $pLikes;
        $post['like_count'] = count($pLikes);
        $post['viewer_liked'] = false;
        foreach ($pLikes as $pl) {
            if ((int)$pl['user_id'] === $viewerId) {
                $post['viewer_liked'] = true;
                break;
            }
        }
        $post['comments'] = $commentsByPost[$pid] ?? [];
        $post['comment_count'] = count($post['comments']);
    }
    unset($post);

    return $posts;
}

/**
 * Counts for Top Jewel Icons, Left Navigation Pills, and Right Sidebar Requests Widget!
 */
function tf_global_counts(PDO $pdo, int $userId): array
{
    $q = static function (string $sql) use ($pdo, $userId): int {
        $s = $pdo->prepare($sql);
        $s->execute([':u' => $userId]);
        return (int)$s->fetchColumn();
    };

    $unreadMsgs   = $q('SELECT COUNT(*) FROM messages WHERE recipient_id = :u AND deleted_by_recipient = FALSE AND is_read = FALSE');
    $unreadChats  = $q('SELECT COUNT(*) FROM chat_messages WHERE recipient_id = :u AND is_read = FALSE');
    $friendReqs   = $q("SELECT COUNT(*) FROM friendships WHERE addressee_id = :u AND status = 'pending'");
    $notifs       = $q('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND is_read = FALSE');
    $eventInvites = $q("SELECT COUNT(*) FROM event_attendees ea JOIN events e ON e.id = ea.event_id WHERE ea.user_id = :u AND ea.rsvp = 'invited' AND e.event_time >= NOW() - INTERVAL '1 day'");
    $groupInvites = $q("SELECT COUNT(*) FROM group_members WHERE user_id = :u AND role = 'invited'");
    $pageSuggests = $q("SELECT COUNT(*) FROM page_likes WHERE user_id = :u AND status = 'suggested'");
    $appReqs      = $q("SELECT COUNT(*) FROM app_requests WHERE recipient_id = :u AND req_type = 'app' AND status = 'pending'");
    $gameReqs     = $q("SELECT COUNT(*) FROM app_requests WHERE recipient_id = :u AND req_type = 'game' AND status = 'pending'");
    $activePokes  = $q('SELECT COUNT(*) FROM pokes WHERE poked_id = :u AND is_active = TRUE');
    $totalGroups  = $q("SELECT COUNT(*) FROM group_members WHERE user_id = :u AND role IN ('admin', 'member')");

    return [
        'unread_messages' => $unreadMsgs,
        'unread_chats'    => $unreadChats,
        'friend_requests' => $friendReqs,
        'notifications'   => $notifs,
        'event_invites'   => $eventInvites,
        'group_invites'   => $groupInvites,
        'page_suggests'   => $pageSuggests,
        'app_requests'    => $appReqs,
        'game_requests'   => $gameReqs,
        'active_pokes'    => $activePokes,
        'total_groups'    => $totalGroups,
    ];
}
