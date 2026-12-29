<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $title = trim((string)($_POST['title'] ?? ''));
    $url   = trim((string)($_POST['target_url'] ?? 'home.php'));
    $badge = trim((string)($_POST['badge_text'] ?? 'PROMO'));
    $color = trim((string)($_POST['badge_bg'] ?? '#3B5998'));
    $body  = trim((string)($_POST['body'] ?? ''));

    if ($title !== '' && $body !== '') {
        $pdo->prepare(
            'INSERT INTO sponsored_ads (creator_id, title, target_url, badge_text, badge_bg, body)
             VALUES (:c, :t, :u, :bt, :bg, :b)'
        )->execute([
            ':c'  => $myId,
            ':t'  => mb_substr($title, 0, 120),
            ':u'  => $url !== '' ? mb_substr($url, 0, 500) : 'home.php',
            ':bt' => mb_substr($badge, 0, 20),
            ':bg' => preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#3B5998',
            ':b'  => mb_substr($body, 0, 240),
        ]);
        tf_set_flash('success', 'Your Sponsored Card is now live in the right sidebar!');
        tf_redirect('ads.php');
    }
}

$ads = $pdo->query('SELECT * FROM sponsored_ads ORDER BY id DESC')->fetchAll();

$pageTitle        = 'Sponsored Ads';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>📣</span> <span>Create a Sponsored Ad</span></div>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">Design Your Right-Column Sponsored Card</div>
    <div class="fb-card-body">
        <form action="ads.php" method="post">
            <?= tf_csrf_field() ?>
            <table class="fb-form-table">
                <tr><td class="fb-lbl">Headline:</td><td><input type="text" name="title" class="fb-input" placeholder="e.g. Campus Music Fest 2011" required></td></tr>
                <tr><td class="fb-lbl">Destination URL:</td><td><input type="text" name="target_url" class="fb-input" value="events.php"></td></tr>
                <tr><td class="fb-lbl">Badge Text:</td><td><input type="text" name="badge_text" class="fb-input" style="width:140px;" value="FEST 2011"></td></tr>
                <tr><td class="fb-lbl">Badge Color:</td><td><input type="color" name="badge_bg" value="#3B5998"></td></tr>
                <tr><td class="fb-lbl">Ad Copy:</td><td><textarea name="body" rows="3" class="fb-input" style="width:100%;" placeholder="Short description shown next to the badge..." required></textarea></td></tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Publish Ad</button></td></tr>
            </table>
        </form>
    </div>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">Active Sponsored Cards (<?= count($ads) ?>)</div>
    <div class="fb-card-body">
        <?php foreach ($ads as $ad): ?>
            <div style="padding:8px 0; border-bottom:1px solid #EEE;">
                <strong><?= e((string)$ad['title']) ?></strong>
                <div class="fb-ad-card">
                    <div class="fb-ad-badge" style="background:<?= e((string)$ad['badge_bg']) ?>;"><?= e((string)$ad['badge_text']) ?></div>
                    <div><?= e((string)$ad['body']) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
