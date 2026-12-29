<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/feed_renderer.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

$sort = ($_GET['sort'] ?? 'top') === 'recent' ? 'recent' : 'top';

// Order clause: "Top News" ranks by engagement + recency; "Most Recent" is strict chronological!
$orderSql = $sort === 'top'
    ? 'ORDER BY ((SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = fp.id) * 2 + (SELECT COUNT(*) FROM post_comments pc WHERE pc.post_id = fp.id) * 3) DESC, fp.created_at DESC'
    : 'ORDER BY fp.created_at DESC';

// Fetch News Feed stories from me, my friends, or my joined groups
$feedStmt = $pdo->prepare(
    "SELECT fp.*,
            au.full_name AS author_name, au.avatar_path AS author_avatar, au.avatar_theme AS author_theme,
            tu.full_name AS target_name,
            g.name AS group_name
     FROM feed_posts fp
     JOIN users au ON au.id = fp.author_id
     LEFT JOIN users tu ON tu.id = fp.target_user_id
     LEFT JOIN groups g ON g.id = fp.group_id
     WHERE fp.author_id = :u1
        OR fp.target_user_id = :u2
        OR fp.author_id IN (
            SELECT CASE WHEN requester_id = :u3 THEN addressee_id ELSE requester_id END
            FROM friendships WHERE (requester_id = :u4 OR addressee_id = :u5) AND status = 'accepted'
        )
        OR fp.group_id IN (
            SELECT group_id FROM group_members WHERE user_id = :u6 AND role IN ('admin', 'member')
        )
        OR fp.privacy = 'everyone'
     {$orderSql}
     LIMIT 35"
);
$feedStmt->execute([
    ':u1' => $myId, ':u2' => $myId, ':u3' => $myId,
    ':u4' => $myId, ':u5' => $myId, ':u6' => $myId,
]);
$rawPosts = $feedStmt->fetchAll();
$posts    = tf_hydrate_feed_posts($pdo, $rawPosts, $myId);

$totalStories = count($posts);

$pageTitle        = 'Home';
$activeNav        = 'feed';
$showRightWidgets = true;

require __DIR__ . '/includes/header.php';
?>

<!-- News Feed Header Bar: "News Feed" on left | "Top News · Most Recent [count]" on right -->
<div class="fb-feed-header">
    <div class="fb-feed-title">
        <span>📰</span>
        <span>News Feed</span>
    </div>
    <div class="fb-feed-sort">
        <a href="home.php?sort=top" class="<?= $sort === 'top' ? 'is-active' : '' ?>">Top News</a>
        <span>&middot;</span>
        <a href="home.php?sort=recent" class="<?= $sort === 'recent' ? 'is-active' : '' ?>">Most Recent</a>
        <span class="fb-count-chip"><?= $totalStories ?></span>
    </div>
</div>

<!-- Multi-Mode 2010 Publisher: Share: Status | Photo | Link | Video -->
<?php tf_render_publisher($me, null, null, 'home.php?sort=' . $sort); ?>

<!-- Stream Stories -->
<?php tf_render_feed_stream($posts, $me, 'home.php?sort=' . $sort); ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
