<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/feed_renderer.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

$groupId = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM groups WHERE id = :id');
$st->execute([':id' => $groupId]);
$group = $st->fetch();

if (!$group) {
    tf_set_flash('error', 'Group not found.');
    tf_redirect('groups.php');
}

// Clear group's unread badge for current user
$pdo->prepare('UPDATE group_members SET unread_count = 0 WHERE group_id = :g AND user_id = :u')
    ->execute([':g' => $groupId, ':u' => $myId]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $act = (string)($_POST['action'] ?? '');
    if ($act === 'join') {
        $pdo->prepare(
            "INSERT INTO group_members (group_id, user_id, role) VALUES (:g, :u, 'member')
             ON CONFLICT (group_id, user_id) DO UPDATE SET role = 'member'"
        )->execute([':g' => $groupId, ':u' => $myId]);
    } elseif ($act === 'leave') {
        $pdo->prepare('DELETE FROM group_members WHERE group_id = :g AND user_id = :u')
            ->execute([':g' => $groupId, ':u' => $myId]);
    }
    tf_redirect('group.php?id=' . $groupId);
}

$memStmt = $pdo->prepare(
    "SELECT gm.role, u.id, u.full_name, u.avatar_path, u.avatar_theme
     FROM group_members gm JOIN users u ON u.id = gm.user_id
     WHERE gm.group_id = :g AND gm.role IN ('admin', 'member')
     ORDER BY u.full_name ASC"
);
$memStmt->execute([':g' => $groupId]);
$members = $memStmt->fetchAll();

$isMember = false;
foreach ($members as $m) {
    if ((int)$m['id'] === $myId) {
        $isMember = true;
        break;
    }
}

$pStmt = $pdo->prepare(
    'SELECT fp.*,
            au.full_name AS author_name, au.avatar_path AS author_avatar, au.avatar_theme AS author_theme,
            NULL AS target_name, g.name AS group_name
     FROM feed_posts fp
     JOIN users au ON au.id = fp.author_id
     JOIN groups g ON g.id = fp.group_id
     WHERE fp.group_id = :g
     ORDER BY fp.created_at DESC LIMIT 25'
);
$pStmt->execute([':g' => $groupId]);
$posts = tf_hydrate_feed_posts($pdo, $pStmt->fetchAll(), $myId);

$pageTitle        = (string)$group['name'];
$activeNav        = 'groups';
$activeGroupId    = $groupId;
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div>
        <div class="fb-feed-title"><?= e((string)$group['name']) ?></div>
        <div class="fb-muted"><?= e((string)$group['category']) ?> &middot; <?= count($members) ?> members</div>
    </div>
    <form action="group.php?id=<?= $groupId ?>" method="post">
        <?= tf_csrf_field() ?>
        <input type="hidden" name="action" value="<?= $isMember ? 'leave' : 'join' ?>">
        <button type="submit" class="<?= $isMember ? 'fb-btn-gray' : 'fb-btn-blue' ?>">
            <?= $isMember ? 'Leave Group' : '+ Join Group' ?>
        </button>
    </form>
</div>

<div class="fb-card">
    <div class="fb-card-body">
        <div><?= e((string)$group['description']) ?></div>
        <div style="display:flex; flex-wrap:wrap; gap:3px; margin-top:8px;">
            <?php foreach (array_slice($members, 0, 12) as $mb): ?>
                <a href="profile.php?id=<?= (int)$mb['id'] ?>" title="<?= e((string)$mb['full_name']) ?>">
                    <img src="<?= e(tf_avatar_url($mb)) ?>" alt="" style="width:32px; height:32px; object-fit:cover;">
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if ($isMember): ?>
    <?php tf_render_publisher($me, null, $groupId, 'group.php?id=' . $groupId); ?>
<?php endif; ?>

<?php tf_render_feed_stream($posts, $me, 'group.php?id=' . $groupId); ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
