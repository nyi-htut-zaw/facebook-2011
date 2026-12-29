<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

$q    = trim((string)($_GET['q'] ?? ''));
$like = '%' . $q . '%';

$uStmt = $pdo->prepare(
    'SELECT * FROM users
     WHERE (privacy_searchable = TRUE OR id = :me)
       AND (:empty = 1 OR full_name ILIKE :q1 OR current_city ILIKE :q2 OR education_college ILIKE :q3
            OR work_employer ILIKE :q4 OR interests ILIKE :q5 OR favorite_music ILIKE :q6)
     ORDER BY full_name ASC LIMIT 30'
);
$uStmt->execute([
    ':me'    => $myId,
    ':empty' => $q === '' ? 1 : 0,
    ':q1'    => $like, ':q2' => $like, ':q3' => $like,
    ':q4'    => $like, ':q5' => $like, ':q6' => $like,
]);
$people = $uStmt->fetchAll();

$gStmt = $pdo->prepare('SELECT * FROM groups WHERE :empty = 1 OR name ILIKE :q1 OR description ILIKE :q2 LIMIT 10');
$gStmt->execute([':empty' => $q === '' ? 1 : 0, ':q1' => $like, ':q2' => $like]);
$groups = $gStmt->fetchAll();

$pStmt = $pdo->prepare('SELECT * FROM pages WHERE :empty = 1 OR name ILIKE :q1 OR description ILIKE :q2 LIMIT 10');
$pStmt->execute([':empty' => $q === '' ? 1 : 0, ':q1' => $like, ':q2' => $like]);
$pages = $pStmt->fetchAll();

$pageTitle        = 'Search';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>🔍</span> <span>Search Results<?= $q !== '' ? ' for "' . e($q) . '"' : '' ?></span></div>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">People (<?= count($people) ?>)</div>
    <div class="fb-card-body">
        <?php if (empty($people)): ?>
            <div class="fb-muted">No matching people found.</div>
        <?php else: ?>
            <?php foreach ($people as $u): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:8px 0; border-bottom:1px solid #EEE;">
                    <div style="display:flex; gap:10px; align-items:center;">
                        <a href="profile.php?id=<?= (int)$u['id'] ?>">
                            <img src="<?= e(tf_avatar_url($u)) ?>" alt="" style="width:50px; height:50px; object-fit:cover;">
                        </a>
                        <div>
                            <a href="profile.php?id=<?= (int)$u['id'] ?>" style="font-size:12px;"><strong><?= e((string)$u['full_name']) ?></strong></a>
                            <div class="fb-muted">
                                <?= e((string)($u['education_college'] ?: $u['work_employer'])) ?>
                                <?= $u['current_city'] !== '' ? ' &middot; ' . e((string)$u['current_city']) : '' ?>
                            </div>
                        </div>
                    </div>
                    <a href="profile.php?id=<?= (int)$u['id'] ?>" class="fb-btn-gray">View Profile</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($groups) || !empty($pages)): ?>
<div class="fb-card">
    <div class="fb-card-hdr">Groups &amp; Pages</div>
    <div class="fb-card-body">
        <?php foreach ($groups as $g): ?>
            <div style="padding:5px 0; border-bottom:1px solid #EEE;">
                <span class="fb-pill">Group</span>
                <a href="group.php?id=<?= (int)$g['id'] ?>" style="margin-left:6px;"><strong><?= e((string)$g['name']) ?></strong></a>
                <span class="fb-muted">&middot; <?= e((string)$g['category']) ?></span>
            </div>
        <?php endforeach; ?>
        <?php foreach ($pages as $pg): ?>
            <div style="padding:5px 0; border-bottom:1px solid #EEE;">
                <span class="fb-pill">Page</span>
                <a href="pages.php" style="margin-left:6px;"><strong><?= e((string)$pg['name']) ?></strong></a>
                <span class="fb-muted">&middot; <?= e((string)$pg['category']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
