<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

$pdo->prepare('UPDATE notifications SET is_read = TRUE WHERE user_id = :u AND is_read = FALSE')
    ->execute([':u' => $myId]);

$stmt = $pdo->prepare(
    'SELECT n.*, u.full_name AS actor_name, u.avatar_path, u.avatar_theme
     FROM notifications n
     LEFT JOIN users u ON u.id = n.actor_id
     WHERE n.user_id = :u
     ORDER BY n.created_at DESC
     LIMIT 50'
);
$stmt->execute([':u' => $myId]);
$notifs = $stmt->fetchAll();

$pageTitle        = 'Notifications';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>🌐</span> <span>Your Notifications</span></div>
</div>

<div class="fb-card">
    <div class="fb-card-body">
        <?php if (empty($notifs)): ?>
            <div class="fb-muted">You have no notifications yet.</div>
        <?php else: ?>
            <?php foreach ($notifs as $n): ?>
                <a href="<?= e((string)$n['link_url']) ?>" style="display:flex; gap:10px; align-items:center; padding:7px 4px; border-bottom:1px solid #EEE; color:#333; text-decoration:none;">
                    <img src="<?= e(tf_avatar_url(['id' => (int)($n['actor_id'] ?? 0), 'avatar_path' => $n['avatar_path'] ?? '', 'avatar_theme' => $n['avatar_theme'] ?? 0])) ?>" alt="" style="width:36px; height:36px; object-fit:cover;">
                    <div>
                        <div><?= e((string)$n['message']) ?></div>
                        <div class="fb-muted" style="font-size:10px;"><?= e(tf_time_ago((string)$n['created_at'])) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
