<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $act = (string)($_POST['action'] ?? '');

    if ($act === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        $cat  = trim((string)($_POST['category'] ?? 'Community'));
        $desc = trim((string)($_POST['description'] ?? ''));
        if ($name !== '') {
            $ins = $pdo->prepare('INSERT INTO pages (creator_id, name, category, description) VALUES (:c, :n, :cat, :d) RETURNING id');
            $ins->execute([':c' => $myId, ':n' => mb_substr($name, 0, 160), ':cat' => mb_substr($cat, 0, 80), ':d' => $desc]);
            $pid = (int)$ins->fetchColumn();
            $pdo->prepare("INSERT INTO page_likes (page_id, user_id, status) VALUES (:p, :u, 'liked')")->execute([':p' => $pid, ':u' => $myId]);
            tf_set_flash('success', 'Page "' . $name . '" created and liked!');
        }
        tf_redirect('pages.php');
    }

    if ($act === 'toggle_like') {
        $pid = (int)($_POST['page_id'] ?? 0);
        $chk = $pdo->prepare("SELECT status FROM page_likes WHERE page_id = :p AND user_id = :u");
        $chk->execute([':p' => $pid, ':u' => $myId]);
        $cur = $chk->fetchColumn();
        if ($cur === 'liked') {
            $pdo->prepare('DELETE FROM page_likes WHERE page_id = :p AND user_id = :u')->execute([':p' => $pid, ':u' => $myId]);
        } else {
            $pdo->prepare(
                "INSERT INTO page_likes (page_id, user_id, status) VALUES (:p, :u, 'liked')
                 ON CONFLICT (page_id, user_id) DO UPDATE SET status = 'liked'"
            )->execute([':p' => $pid, ':u' => $myId]);
        }
        tf_redirect('pages.php');
    }
}

$stmt = $pdo->prepare(
    "SELECT p.*,
            (SELECT COUNT(*) FROM page_likes pl WHERE pl.page_id = p.id AND pl.status = 'liked') AS fans_count,
            (SELECT status FROM page_likes pl2 WHERE pl2.page_id = p.id AND pl2.user_id = :me) AS my_status
     FROM pages p ORDER BY fans_count DESC, p.id ASC"
);
$stmt->execute([':me' => $myId]);
$pages = $stmt->fetchAll();

$pageTitle        = 'Pages';
$activeNav        = 'pages';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>📄</span> <span>Community &amp; Fan Pages</span></div>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">Pages &amp; Suggestions (<?= count($pages) ?>)</div>
    <div class="fb-card-body">
        <?php foreach ($pages as $pg): ?>
            <div style="display:flex; gap:10px; align-items:center; justify-content:space-between; flex-wrap:wrap; padding:8px 0; border-bottom:1px solid #EEE;">
                <div style="display:flex; gap:10px; align-items:center;">
                    <div style="width:48px; height:48px; background:<?= e((string)$pg['avatar_color']) ?>; color:#FFF; font-weight:bold; display:flex; align-items:center; justify-content:center; font-size:16px;">
                        <?= e(strtoupper(substr((string)$pg['name'], 0, 2))) ?>
                    </div>
                    <div>
                        <div style="font-weight:bold; color:#3B5998; font-size:12px;"><?= e((string)$pg['name']) ?></div>
                        <div class="fb-muted"><?= e((string)$pg['category']) ?> &middot; <?= (int)$pg['fans_count'] ?> people like this</div>
                        <div><?= e((string)$pg['description']) ?></div>
                    </div>
                </div>
                <form action="pages.php" method="post">
                    <?= tf_csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_like">
                    <input type="hidden" name="page_id" value="<?= (int)$pg['id'] ?>">
                    <button type="submit" class="<?= $pg['my_status'] === 'liked' ? 'fb-btn-gray' : 'fb-btn-blue' ?>">
                        <?= $pg['my_status'] === 'liked' ? '✓ Liked' : '👍 Like' ?>
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">Create a Page</div>
    <div class="fb-card-body">
        <form action="pages.php" method="post">
            <?= tf_csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <table class="fb-form-table">
                <tr><td class="fb-lbl">Page Name:</td><td><input type="text" name="name" class="fb-input" required></td></tr>
                <tr><td class="fb-lbl">Category:</td><td><input type="text" name="category" class="fb-input" value="Community"></td></tr>
                <tr><td class="fb-lbl">Description:</td><td><textarea name="description" rows="2" class="fb-input" style="width:100%;"></textarea></td></tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Create Page</button></td></tr>
            </table>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
