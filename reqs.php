<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $dec = (string)($_POST['decision'] ?? '');

    if ($dec === 'send') {
        $targetId = (int)($_POST['target_id'] ?? 0);
        if ($targetId > 0 && $targetId !== $myId) {
            $info = tf_friendship_info($pdo, $myId, $targetId);
            if ($info['state'] === 'none') {
                $pdo->prepare("INSERT INTO friendships (requester_id, addressee_id, status) VALUES (:r, :a, 'pending')")
                    ->execute([':r' => $myId, ':a' => $targetId]);
                tf_add_notification($pdo, $targetId, $myId, 'friend_req', $me['full_name'] . ' sent you a friend request.', 'reqs.php');
                tf_set_flash('success', 'Friend request sent!');
            } elseif ($info['state'] === 'incoming_pending') {
                $pdo->prepare("UPDATE friendships SET status = 'accepted', updated_at = NOW() WHERE id = :id")
                    ->execute([':id' => (int)$info['row']['id']]);
                tf_add_notification($pdo, $targetId, $myId, 'friend_accept', $me['full_name'] . ' accepted your friend request.', 'profile.php?id=' . $myId);
                tf_set_flash('success', 'You are now friends!');
            }
            tf_redirect('profile.php?id=' . $targetId);
        }
    }

    if ($dec === 'accept' || $dec === 'reject') {
        $reqId = (int)($_POST['req_id'] ?? 0);
        $st = $pdo->prepare("SELECT * FROM friendships WHERE id = :id AND addressee_id = :me AND status = 'pending'");
        $st->execute([':id' => $reqId, ':me' => $myId]);
        if ($row = $st->fetch()) {
            if ($dec === 'accept') {
                $pdo->prepare("UPDATE friendships SET status = 'accepted', updated_at = NOW() WHERE id = :id")->execute([':id' => $reqId]);
                tf_add_notification($pdo, (int)$row['requester_id'], $myId, 'friend_accept', $me['full_name'] . ' accepted your friend request.', 'profile.php?id=' . $myId);
                tf_set_flash('success', 'Friend request confirmed!');
            } else {
                $pdo->prepare('DELETE FROM friendships WHERE id = :id')->execute([':id' => $reqId]);
            }
        }
        tf_redirect('reqs.php');
    }

    if ($dec === 'unfriend') {
        $targetId = (int)($_POST['target_id'] ?? 0);
        $pdo->prepare('DELETE FROM friendships WHERE (requester_id = :a1 AND addressee_id = :b1) OR (requester_id = :b2 AND addressee_id = :a2)')
            ->execute([':a1' => $myId, ':b1' => $targetId, ':b2' => $targetId, ':a2' => $myId]);
        tf_redirect('friends.php');
    }

    if ($dec === 'app_accept' || $dec === 'app_ignore') {
        $arId = (int)($_POST['app_req_id'] ?? 0);
        $newStatus = $dec === 'app_accept' ? 'accepted' : 'ignored';
        $pdo->prepare('UPDATE app_requests SET status = :s WHERE id = :id AND recipient_id = :me')
            ->execute([':s' => $newStatus, ':id' => $arId, ':me' => $myId]);
        tf_redirect('reqs.php');
    }
}

$inStmt = $pdo->prepare(
    "SELECT f.id AS req_id, u.id AS user_id, u.full_name, u.avatar_path, u.avatar_theme, u.education_college, u.current_city
     FROM friendships f JOIN users u ON u.id = f.requester_id
     WHERE f.addressee_id = :me AND f.status = 'pending' ORDER BY f.created_at DESC"
);
$inStmt->execute([':me' => $myId]);
$friendReqs = $inStmt->fetchAll();

$arStmt = $pdo->prepare(
    "SELECT ar.*, u.full_name AS sender_name, u.avatar_path, u.avatar_theme
     FROM app_requests ar JOIN users u ON u.id = ar.sender_id
     WHERE ar.recipient_id = :me AND ar.status = 'pending' ORDER BY ar.created_at DESC"
);
$arStmt->execute([':me' => $myId]);
$appReqs = $arStmt->fetchAll();

$pageTitle        = 'Requests';
$activeNav        = 'reqs';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>👥</span> <span>Requests &amp; Invitations</span></div>
</div>

<!-- Friend Requests -->
<div class="fb-card">
    <div class="fb-card-hdr">Friend Requests (<?= count($friendReqs) ?>)</div>
    <div class="fb-card-body">
        <?php if (empty($friendReqs)): ?>
            <div class="fb-muted">No pending friend requests. <a href="find_friends.php">Find more friends</a>.</div>
        <?php else: ?>
            <?php foreach ($friendReqs as $fr): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:8px 0; border-bottom:1px solid #EEE;">
                    <div style="display:flex; gap:10px; align-items:center;">
                        <a href="profile.php?id=<?= (int)$fr['user_id'] ?>">
                            <img src="<?= e(tf_avatar_url(['id' => $fr['user_id'], 'avatar_path' => $fr['avatar_path'], 'avatar_theme' => $fr['avatar_theme']])) ?>" alt="" style="width:50px; height:50px; object-fit:cover;">
                        </a>
                        <div>
                            <a href="profile.php?id=<?= (int)$fr['user_id'] ?>" style="font-size:12px;"><strong><?= e((string)$fr['full_name']) ?></strong></a>
                            <div class="fb-muted"><?= e((string)($fr['education_college'] ?: $fr['current_city'])) ?></div>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px;">
                        <form action="reqs.php" method="post" style="margin:0;">
                            <?= tf_csrf_field() ?>
                            <input type="hidden" name="req_id" value="<?= (int)$fr['req_id'] ?>">
                            <input type="hidden" name="decision" value="accept">
                            <button type="submit" class="fb-btn-blue">Confirm</button>
                        </form>
                        <form action="reqs.php" method="post" style="margin:0;">
                            <?= tf_csrf_field() ?>
                            <input type="hidden" name="req_id" value="<?= (int)$fr['req_id'] ?>">
                            <input type="hidden" name="decision" value="reject">
                            <button type="submit" class="fb-btn-gray">Not Now</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- App & Game Requests -->
<div class="fb-card" id="apps">
    <div class="fb-card-hdr" id="games">Application &amp; Game Requests (<?= count($appReqs) ?>)</div>
    <div class="fb-card-body">
        <?php if (empty($appReqs)): ?>
            <div class="fb-muted">No pending application or game requests.</div>
        <?php else: ?>
            <?php foreach ($appReqs as $ar): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:8px 0; border-bottom:1px solid #EEE;">
                    <div style="display:flex; gap:10px; align-items:center;">
                        <img src="<?= e(tf_avatar_url(['id' => $ar['sender_id'], 'avatar_path' => $ar['avatar_path'], 'avatar_theme' => $ar['avatar_theme']])) ?>" alt="" style="width:42px; height:42px; object-fit:cover;">
                        <div>
                            <div><strong><?= e((string)$ar['app_name']) ?></strong> <span class="fb-muted">(<?= e(ucfirst((string)$ar['req_type'])) ?>)</span></div>
                            <div>From <a href="profile.php?id=<?= (int)$ar['sender_id'] ?>"><?= e((string)$ar['sender_name']) ?></a>: <?= e((string)$ar['message']) ?></div>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px;">
                        <form action="reqs.php" method="post" style="margin:0;">
                            <?= tf_csrf_field() ?>
                            <input type="hidden" name="app_req_id" value="<?= (int)$ar['id'] ?>">
                            <input type="hidden" name="decision" value="app_accept">
                            <button type="submit" class="fb-btn-blue">Accept</button>
                        </form>
                        <form action="reqs.php" method="post" style="margin:0;">
                            <?= tf_csrf_field() ?>
                            <input type="hidden" name="app_req_id" value="<?= (int)$ar['id'] ?>">
                            <input type="hidden" name="decision" value="app_ignore">
                            <button type="submit" class="fb-btn-gray">Ignore</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
