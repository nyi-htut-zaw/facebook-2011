<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    tf_redirect('home.php');
}

tf_verify_csrf();
$action    = (string)($_POST['action'] ?? '');
$returnUrl = trim((string)($_POST['return_url'] ?? 'home.php'));
if ($returnUrl === '' || str_contains($returnUrl, '://') || str_starts_with($returnUrl, '//')) {
    $returnUrl = 'home.php';
}

if ($action === 'create_post') {
    $postType     = (string)($_POST['post_type'] ?? 'status');
    if (!in_array($postType, ['status', 'photo', 'link', 'video'], true)) {
        $postType = 'status';
    }
    $content      = trim((string)($_POST['content'] ?? ''));
    $privacy      = (string)($_POST['privacy'] ?? 'everyone');
    if (!in_array($privacy, ['everyone', 'friends_of_friends', 'friends'], true)) {
        $privacy = 'everyone';
    }

    $targetUserId = !empty($_POST['target_user_id']) ? (int)$_POST['target_user_id'] : null;
    $groupId      = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;

    if ($targetUserId !== null && $targetUserId !== $myId) {
        $targetUser = tf_get_user($pdo, $targetUserId);
        if (!$targetUser || !tf_can_post_on_wall($pdo, $me, $targetUser)) {
            tf_set_flash('error', 'You do not have permission to post on that Wall.');
            tf_redirect($returnUrl);
        }
    }

    $mediaPath = '';
    $photoId   = null;
    $linkUrl   = '';
    $linkTitle = '';
    $linkDom   = '';
    $linkDesc  = '';
    $linkThumb = '';

    // Handle Photo upload
    if (isset($_FILES['photo_file']) && $_FILES['photo_file']['error'] === UPLOAD_ERR_OK) {
        $tmp  = (string)$_FILES['photo_file']['tmp_name'];
        $size = (int)$_FILES['photo_file']['size'];
        $info = @getimagesize($tmp);
        $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $mime = is_array($info) ? ($info['mime'] ?? '') : '';

        if ($size > 0 && $size <= 6 * 1024 * 1024 && isset($mimes[$mime])) {
            $photosDir = TF_ROOT_DIR . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'photos';
            if (!is_dir($photosDir)) {
                mkdir($photosDir, 0775, true);
            }
            $fname = 'photo_' . $myId . '_' . bin2hex(random_bytes(7)) . '.' . $mimes[$mime];
            if (move_uploaded_file($tmp, $photosDir . DIRECTORY_SEPARATOR . $fname)) {
                $mediaPath = 'uploads/photos/' . $fname;
                $postType  = 'photo';

                // Also add to user's Wall Photos album automatically!
                $albStmt = $pdo->prepare("SELECT id FROM albums WHERE user_id = :u ORDER BY id ASC LIMIT 1");
                $albStmt->execute([':u' => $myId]);
                $albumId = (int)($albStmt->fetchColumn() ?: 0);
                if ($albumId === 0) {
                    $cAlb = $pdo->prepare("INSERT INTO albums (user_id, title, description) VALUES (:u, 'Wall Photos', 'Photos shared on the stream') RETURNING id");
                    $cAlb->execute([':u' => $myId]);
                    $albumId = (int)$cAlb->fetchColumn();
                }
                $pIns = $pdo->prepare('INSERT INTO photos (album_id, user_id, image_path, caption) VALUES (:a, :u, :p, :c) RETURNING id');
                $pIns->execute([':a' => $albumId, ':u' => $myId, ':p' => $mediaPath, ':c' => $content]);
                $photoId = (int)$pIns->fetchColumn();
            }
        }
    }

    if ($postType === 'link') {
        $linkUrl   = trim((string)($_POST['link_url'] ?? ''));
        $linkTitle = trim((string)($_POST['link_title'] ?? ''));
        $linkDesc  = trim((string)($_POST['link_description'] ?? ''));
        if ($linkUrl !== '' && !preg_match('#^https?://#i', $linkUrl)) {
            $linkUrl = 'http://' . $linkUrl;
        }
        $host = (string)(parse_url($linkUrl, PHP_URL_HOST) ?: '');
        $linkDom = $host;
        if ($linkTitle === '') {
            $linkTitle = $host !== '' ? $host : $linkUrl;
        }
        $linkThumb = 'photo_card.php?theme=2&label=' . urlencode(mb_substr($linkTitle, 0, 22));
    } elseif ($postType === 'video') {
        $linkUrl   = trim((string)($_POST['video_url'] ?? ''));
        $linkTitle = trim((string)($_POST['video_title'] ?? 'Shared Video'));
        if ($linkUrl !== '' && !preg_match('#^https?://#i', $linkUrl)) {
            $linkUrl = 'http://' . $linkUrl;
        }
        $linkDom   = (string)(parse_url($linkUrl, PHP_URL_HOST) ?: 'video');
        $linkThumb = 'photo_card.php?theme=1&label=' . urlencode('▶ ' . mb_substr($linkTitle, 0, 18));
    }

    if ($content === '' && $mediaPath === '' && $linkUrl === '') {
        tf_set_flash('error', 'Please write something or attach a photo/link to share.');
        tf_redirect($returnUrl);
    }

    $ins = $pdo->prepare(
        'INSERT INTO feed_posts (
            author_id, target_user_id, group_id, post_type, content, media_path, photo_id,
            link_url, link_title, link_domain, link_description, link_thumb, privacy
        ) VALUES (
            :a, :tu, :g, :pt, :c, :mp, :pid,
            :lu, :lt, :ld, :ldesc, :lth, :priv
        ) RETURNING id'
    );
    $ins->execute([
        ':a'     => $myId,
        ':tu'    => $targetUserId,
        ':g'     => $groupId,
        ':pt'    => $postType,
        ':c'     => $content,
        ':mp'    => $mediaPath,
        ':pid'   => $photoId,
        ':lu'    => $linkUrl,
        ':lt'    => mb_substr($linkTitle, 0, 200),
        ':ld'    => mb_substr($linkDom, 0, 140),
        ':ldesc' => $linkDesc,
        ':lth'   => $linkThumb,
        ':priv'  => $privacy,
    ]);
    $newPostId = (int)$ins->fetchColumn();

    if ($targetUserId !== null && $targetUserId !== $myId) {
        tf_add_notification($pdo, $targetUserId, $myId, 'wall_post', $me['full_name'] . ' wrote on your Wall.', 'profile.php?id=' . $targetUserId . '#post-' . $newPostId);
    }

    tf_redirect($returnUrl);
}

if ($action === 'toggle_like') {
    $postId = (int)($_POST['post_id'] ?? 0);
    $chk = $pdo->prepare('SELECT author_id FROM feed_posts WHERE id = :id');
    $chk->execute([':id' => $postId]);
    $post = $chk->fetch();
    if ($post) {
        $ex = $pdo->prepare('SELECT 1 FROM post_likes WHERE post_id = :p AND user_id = :u');
        $ex->execute([':p' => $postId, ':u' => $myId]);
        if ($ex->fetch()) {
            $pdo->prepare('DELETE FROM post_likes WHERE post_id = :p AND user_id = :u')->execute([':p' => $postId, ':u' => $myId]);
        } else {
            $pdo->prepare('INSERT INTO post_likes (post_id, user_id) VALUES (:p, :u) ON CONFLICT DO NOTHING')->execute([':p' => $postId, ':u' => $myId]);
            tf_add_notification($pdo, (int)$post['author_id'], $myId, 'like_post', $me['full_name'] . ' likes your post.', 'home.php#post-' . $postId);
        }
    }
    tf_redirect($returnUrl . '#post-' . $postId);
}

if ($action === 'add_comment') {
    $postId  = (int)($_POST['post_id'] ?? 0);
    $content = trim((string)($_POST['content'] ?? ''));
    if ($postId > 0 && $content !== '') {
        $chk = $pdo->prepare('SELECT author_id FROM feed_posts WHERE id = :id');
        $chk->execute([':id' => $postId]);
        if ($post = $chk->fetch()) {
            $pdo->prepare('INSERT INTO post_comments (post_id, author_id, content) VALUES (:p, :a, :c)')
                ->execute([':p' => $postId, ':a' => $myId, ':c' => mb_substr($content, 0, 600)]);
            tf_add_notification($pdo, (int)$post['author_id'], $myId, 'comment', $me['full_name'] . ' commented on your post.', 'home.php#post-' . $postId);
        }
    }
    tf_redirect($returnUrl . '#post-' . $postId);
}

if ($action === 'toggle_comment_like') {
    $cmtId = (int)($_POST['comment_id'] ?? 0);
    $chk = $pdo->prepare('SELECT author_id, post_id FROM post_comments WHERE id = :id');
    $chk->execute([':id' => $cmtId]);
    if ($cm = $chk->fetch()) {
        $ex = $pdo->prepare('SELECT 1 FROM comment_likes WHERE comment_id = :c AND user_id = :u');
        $ex->execute([':c' => $cmtId, ':u' => $myId]);
        if ($ex->fetch()) {
            $pdo->prepare('DELETE FROM comment_likes WHERE comment_id = :c AND user_id = :u')->execute([':c' => $cmtId, ':u' => $myId]);
        } else {
            $pdo->prepare('INSERT INTO comment_likes (comment_id, user_id) VALUES (:c, :u) ON CONFLICT DO NOTHING')->execute([':c' => $cmtId, ':u' => $myId]);
            tf_add_notification($pdo, (int)$cm['author_id'], $myId, 'like_comment', $me['full_name'] . ' likes your comment.', 'home.php#post-' . (int)$cm['post_id']);
        }
        tf_redirect($returnUrl . '#post-' . (int)$cm['post_id']);
    }
}

if ($action === 'delete_post') {
    $postId = (int)($_POST['post_id'] ?? 0);
    $pdo->prepare('DELETE FROM feed_posts WHERE id = :id AND (author_id = :u1 OR target_user_id = :u2)')
        ->execute([':id' => $postId, ':u1' => $myId, ':u2' => $myId]);
    tf_redirect($returnUrl);
}

if ($action === 'delete_comment') {
    $cmtId = (int)($_POST['comment_id'] ?? 0);
    $stmt = $pdo->prepare(
        'SELECT c.id, c.author_id, fp.author_id AS post_owner
         FROM post_comments c JOIN feed_posts fp ON fp.id = c.post_id
         WHERE c.id = :id'
    );
    $stmt->execute([':id' => $cmtId]);
    if ($row = $stmt->fetch()) {
        if ((int)$row['author_id'] === $myId || (int)$row['post_owner'] === $myId) {
            $pdo->prepare('DELETE FROM post_comments WHERE id = :id')->execute([':id' => $cmtId]);
        }
    }
    tf_redirect($returnUrl);
}

tf_redirect($returnUrl);
