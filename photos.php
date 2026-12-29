<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $albumTitle = trim((string)($_POST['album_title'] ?? 'My Album'));
    $caption    = trim((string)($_POST['caption'] ?? ''));

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $tmp = (string)$_FILES['photo']['tmp_name'];
        $info = @getimagesize($tmp);
        $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $mime = is_array($info) ? ($info['mime'] ?? '') : '';
        if ((int)$_FILES['photo']['size'] <= 6 * 1024 * 1024 && isset($mimes[$mime])) {
            $dir = TF_ROOT_DIR . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'photos';
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $fname = 'album_' . $myId . '_' . bin2hex(random_bytes(7)) . '.' . $mimes[$mime];
            if (move_uploaded_file($tmp, $dir . DIRECTORY_SEPARATOR . $fname)) {
                $relPath = 'uploads/photos/' . $fname;

                $albStmt = $pdo->prepare('SELECT id FROM albums WHERE user_id = :u AND LOWER(title) = LOWER(:t) LIMIT 1');
                $albStmt->execute([':u' => $myId, ':t' => $albumTitle !== '' ? $albumTitle : 'My Photos']);
                $albumId = (int)($albStmt->fetchColumn() ?: 0);
                if ($albumId === 0) {
                    $cAlb = $pdo->prepare('INSERT INTO albums (user_id, title) VALUES (:u, :t) RETURNING id');
                    $cAlb->execute([':u' => $myId, ':t' => $albumTitle !== '' ? $albumTitle : 'My Photos']);
                    $albumId = (int)$cAlb->fetchColumn();
                }

                $pIns = $pdo->prepare('INSERT INTO photos (album_id, user_id, image_path, caption) VALUES (:a, :u, :p, :c) RETURNING id');
                $pIns->execute([':a' => $albumId, ':u' => $myId, ':p' => $relPath, ':c' => $caption]);
                $newPhotoId = (int)$pIns->fetchColumn();

                // Also post to News Feed!
                $pdo->prepare(
                    "INSERT INTO feed_posts (author_id, post_type, content, media_path, photo_id)
                     VALUES (:a, 'photo', :c, :m, :pid)"
                )->execute([':a' => $myId, ':c' => $caption, ':m' => $relPath, ':pid' => $newPhotoId]);

                tf_set_flash('success', 'Photo uploaded and shared to News Feed!');
                tf_redirect('photos.php?photo=' . $newPhotoId);
            }
        }
    }
    tf_set_flash('error', 'Please choose a valid image file (JPG/PNG/GIF/WEBP, max 6 MB).');
    tf_redirect('photos.php');
}

$viewPhotoId = (int)($_GET['photo'] ?? 0);
$singlePhoto = null;
if ($viewPhotoId > 0) {
    $st = $pdo->prepare(
        'SELECT p.*, a.title AS album_title, u.full_name
         FROM photos p
         JOIN albums a ON a.id = p.album_id
         JOIN users u ON u.id = p.user_id
         WHERE p.id = :id'
    );
    $st->execute([':id' => $viewPhotoId]);
    $singlePhoto = $st->fetch() ?: null;
}

$allPhotosStmt = $pdo->query(
    'SELECT p.*, u.full_name, a.title AS album_title
     FROM photos p
     JOIN users u ON u.id = p.user_id
     JOIN albums a ON a.id = p.album_id
     ORDER BY p.created_at DESC LIMIT 36'
);
$allPhotos = $allPhotosStmt->fetchAll();

$pageTitle        = 'Photos';
$activeNav        = 'photos';
$showRightWidgets = true;

require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>🖼️</span> <span>Photos</span></div>
</div>

<?php if ($singlePhoto): ?>
    <!-- 2010 Theater Dark Photo Card -->
    <div class="fb-card" style="border-color:#222;">
        <div style="background:#1A1A1A; padding:14px; text-align:center;">
            <img src="<?= e((string)$singlePhoto['image_path']) ?>" alt="" style="max-height:420px; width:auto; max-width:100%; border:1px solid #444;">
        </div>
        <div class="fb-card-body">
            <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                <div>
                    From album <strong><?= e((string)$singlePhoto['album_title']) ?></strong> by
                    <a href="profile.php?id=<?= (int)$singlePhoto['user_id'] ?>"><strong><?= e((string)$singlePhoto['full_name']) ?></strong></a>
                </div>
                <a href="photos.php">&laquo; Back to All Photos</a>
            </div>
            <?php if ($singlePhoto['caption'] !== ''): ?>
                <div style="margin-top:6px; font-size:12px; color:#111;"><?= e((string)$singlePhoto['caption']) ?></div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Upload Photo Box -->
<div class="fb-card">
    <div class="fb-card-hdr">Upload a New Photo</div>
    <div class="fb-card-body">
        <form action="photos.php" method="post" enctype="multipart/form-data">
            <?= tf_csrf_field() ?>
            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
                <input type="text" name="album_title" class="fb-input" value="Campus &amp; Friends 2011" placeholder="Album Name">
                <input type="file" name="photo" accept="image/*" required>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <input type="text" name="caption" class="fb-input" style="flex:1;" placeholder="Write a caption for this photo...">
                <button type="submit" class="fb-btn-blue">Upload &amp; Share</button>
            </div>
        </form>
    </div>
</div>

<!-- Network Photo Stream Grid -->
<div class="fb-card">
    <div class="fb-card-hdr">Recent Photos from Friends &amp; Albums (<?= count($allPhotos) ?>)</div>
    <div class="fb-card-body">
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(140px, 1fr)); gap:10px;">
            <?php foreach ($allPhotos as $ph): ?>
                <a href="photos.php?photo=<?= (int)$ph['id'] ?>" style="border:1px solid #D8DFEA; padding:4px; display:block; text-decoration:none;">
                    <img src="<?= e((string)$ph['image_path']) ?>" alt="" style="width:100%; aspect-ratio:4/3; object-fit:cover; display:block;">
                    <div style="font-weight:bold; color:#3B5998; margin-top:4px; font-size:11px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        <?= e((string)$ph['album_title']) ?>
                    </div>
                    <div class="fb-muted" style="font-size:10px;">by <?= e((string)$ph['full_name']) ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
