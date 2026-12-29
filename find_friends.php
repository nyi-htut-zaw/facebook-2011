<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

$suggestions = tf_get_friend_suggestions($pdo, $myId, 24);

$pageTitle        = 'Find Friends';
$activeNav        = 'find_friends';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>🔎</span> <span>People You May Know</span></div>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">Suggested Friends Based on Mutual Connections (<?= count($suggestions) ?>)</div>
    <div class="fb-card-body">
        <?php if (empty($suggestions)): ?>
            <div class="fb-muted">You are already connected with everyone currently in the directory!</div>
        <?php else: ?>
            <?php foreach ($suggestions as $sg): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:8px 0; border-bottom:1px solid #EEE;">
                    <div style="display:flex; gap:10px; align-items:center;">
                        <a href="profile.php?id=<?= (int)$sg['id'] ?>">
                            <img src="<?= e(tf_avatar_url($sg)) ?>" alt="" style="width:50px; height:50px; object-fit:cover;">
                        </a>
                        <div>
                            <a href="profile.php?id=<?= (int)$sg['id'] ?>" style="font-size:12px;"><strong><?= e((string)$sg['full_name']) ?></strong></a>
                            <div class="fb-muted">
                                <?= (int)$sg['mutual_count'] ?> mutual friend<?= (int)$sg['mutual_count'] === 1 ? '' : 's' ?>
                                <?= $sg['education_college'] !== '' ? ' &middot; ' . e((string)$sg['education_college']) : '' ?>
                            </div>
                        </div>
                    </div>
                    <form action="reqs.php" method="post" style="margin:0;">
                        <?= tf_csrf_field() ?>
                        <input type="hidden" name="decision" value="send">
                        <input type="hidden" name="target_id" value="<?= (int)$sg['id'] ?>">
                        <button type="submit" class="fb-btn-gray">+ Add as Friend</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
