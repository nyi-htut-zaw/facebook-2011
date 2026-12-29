<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

$q = strtolower(trim((string)($_GET['q'] ?? '')));
$allFriends = tf_get_friends($pdo, $myId);
$friends = $q !== ''
    ? array_values(array_filter($allFriends, static fn($f) => str_contains(strtolower((string)$f['full_name']), $q)))
    : $allFriends;

$pageTitle        = 'Friends';
$activeNav        = 'friends';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>👥</span> <span>Edit Friends (<?= count($friends) ?>)</span></div>
    <a href="find_friends.php" class="fb-btn-blue">+ Find Friends</a>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">
        <form action="friends.php" method="get" style="display:flex; gap:6px; width:100%; max-width:340px;">
            <input type="text" name="q" value="<?= e($q) ?>" class="fb-input" placeholder="Search your friends...">
            <button type="submit" class="fb-btn-gray">Filter</button>
        </form>
    </div>
    <div class="fb-card-body">
        <?php if (empty($friends)): ?>
            <div class="fb-muted">No matching friends found.</div>
        <?php else: ?>
            <?php foreach ($friends as $fr): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:8px 0; border-bottom:1px solid #EEE;">
                    <div style="display:flex; gap:10px; align-items:center;">
                        <a href="profile.php?id=<?= (int)$fr['id'] ?>">
                            <img src="<?= e(tf_avatar_url($fr)) ?>" alt="" style="width:50px; height:50px; object-fit:cover;">
                        </a>
                        <div>
                            <a href="profile.php?id=<?= (int)$fr['id'] ?>" style="font-size:12px;"><strong><?= e((string)$fr['full_name']) ?></strong></a>
                            <div class="fb-muted"><?= e((string)($fr['education_college'] ?: $fr['current_city'])) ?></div>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px; flex-wrap:wrap;">
                        <button type="button" class="fb-btn-gray js-open-chat"
                                data-user-id="<?= (int)$fr['id'] ?>"
                                data-user-name="<?= e((string)$fr['full_name']) ?>">💬 Chat</button>
                        <a href="messages.php?box=compose&amp;to=<?= (int)$fr['id'] ?>" class="fb-btn-gray">Message</a>
                        <form action="reqs.php" method="post" data-confirm="Remove <?= e((string)$fr['full_name']) ?> from friends?" style="margin:0;">
                            <?= tf_csrf_field() ?>
                            <input type="hidden" name="decision" value="unfriend">
                            <input type="hidden" name="target_id" value="<?= (int)$fr['id'] ?>">
                            <button type="submit" class="fb-btn-gray">× Remove</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
