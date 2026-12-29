<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/feed_renderer.php';

$pdo    = tf_db();
$me     = tf_require_login($pdo);
$myId   = (int)$me['id'];
$action = (string)($_GET['action'] ?? '');

if ($action === 'toggle_like' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $postId = (int)($_POST['post_id'] ?? 0);
    $chk = $pdo->prepare('SELECT author_id FROM feed_posts WHERE id = :id');
    $chk->execute([':id' => $postId]);
    $post = $chk->fetch();
    if (!$post) {
        tf_json(['ok' => false, 'error' => 'Post not found'], 404);
    }

    $ex = $pdo->prepare('SELECT 1 FROM post_likes WHERE post_id = :p AND user_id = :u');
    $ex->execute([':p' => $postId, ':u' => $myId]);
    $liked = false;
    if ($ex->fetch()) {
        $pdo->prepare('DELETE FROM post_likes WHERE post_id = :p AND user_id = :u')->execute([':p' => $postId, ':u' => $myId]);
    } else {
        $pdo->prepare('INSERT INTO post_likes (post_id, user_id) VALUES (:p, :u) ON CONFLICT DO NOTHING')->execute([':p' => $postId, ':u' => $myId]);
        $liked = true;
        tf_add_notification($pdo, (int)$post['author_id'], $myId, 'like_post', $me['full_name'] . ' likes your post.', 'home.php#post-' . $postId);
    }

    $lStmt = $pdo->prepare(
        'SELECT pl.user_id, u.full_name
         FROM post_likes pl JOIN users u ON u.id = pl.user_id
         WHERE pl.post_id = :p ORDER BY pl.created_at ASC'
    );
    $lStmt->execute([':p' => $postId]);
    $likes = $lStmt->fetchAll();

    tf_json([
        'ok'            => true,
        'liked'         => $liked,
        'like_count'    => count($likes),
        'sentence_html' => tf_format_likes_sentence($likes, $myId),
    ]);
}

if ($action === 'mark_notifs_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $pdo->prepare('UPDATE notifications SET is_read = TRUE WHERE user_id = :u AND is_read = FALSE')
        ->execute([':u' => $myId]);
    tf_json(['ok' => true]);
}

if ($action === 'search_suggest') {
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q === '') {
        tf_json(['ok' => true, 'items' => []]);
    }
    $like = '%' . $q . '%';
    $items = [];

    $uStmt = $pdo->prepare(
        'SELECT id, full_name, current_city, education_college, avatar_path, avatar_theme
         FROM users WHERE privacy_searchable = TRUE AND full_name ILIKE :q ORDER BY full_name ASC LIMIT 5'
    );
    $uStmt->execute([':q' => $like]);
    foreach ($uStmt->fetchAll() as $u) {
        $items[] = [
            'title'    => e((string)$u['full_name']),
            'subtitle' => e((string)($u['education_college'] !== '' ? $u['education_college'] : $u['current_city'])),
            'url'      => 'profile.php?id=' . (int)$u['id'],
            'avatar'   => e(tf_avatar_url($u)),
        ];
    }

    $gStmt = $pdo->prepare('SELECT id, name, category FROM groups WHERE name ILIKE :q LIMIT 2');
    $gStmt->execute([':q' => $like]);
    foreach ($gStmt->fetchAll() as $g) {
        $items[] = [
            'title'    => e((string)$g['name']),
            'subtitle' => 'Group · ' . e((string)$g['category']),
            'url'      => 'group.php?id=' . (int)$g['id'],
            'avatar'   => 'photo_card.php?theme=2&label=Group',
        ];
    }

    tf_json(['ok' => true, 'items' => $items]);
}

if ($action === 'chat_history') {
    $peerId = (int)($_GET['peer_id'] ?? 0);
    if ($peerId <= 0) {
        tf_json(['ok' => false], 400);
    }

    $pdo->prepare('UPDATE chat_messages SET is_read = TRUE WHERE sender_id = :p AND recipient_id = :me AND is_read = FALSE')
        ->execute([':p' => $peerId, ':me' => $myId]);

    $stmt = $pdo->prepare(
        'SELECT cm.*, u.first_name
         FROM chat_messages cm
         JOIN users u ON u.id = cm.sender_id
         WHERE (cm.sender_id = :a1 AND cm.recipient_id = :b1)
            OR (cm.sender_id = :b2 AND cm.recipient_id = :a2)
         ORDER BY cm.id ASC
         LIMIT 40'
    );
    $stmt->execute([':a1' => $myId, ':b1' => $peerId, ':b2' => $peerId, ':a2' => $myId]);
    $msgs = [];
    foreach ($stmt->fetchAll() as $r) {
        $msgs[] = [
            'id'           => (int)$r['id'],
            'is_me'        => (int)$r['sender_id'] === $myId,
            'sender_first' => e((string)$r['first_name']),
            'body_html'    => e((string)$r['body']),
        ];
    }
    tf_json(['ok' => true, 'messages' => $msgs]);
}

if ($action === 'chat_send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $peerId = (int)($_POST['peer_id'] ?? 0);
    $body   = trim((string)($_POST['body'] ?? ''));
    if ($peerId <= 0 || $peerId === $myId || $body === '') {
        tf_json(['ok' => false], 400);
    }

    $pdo->prepare('INSERT INTO chat_messages (sender_id, recipient_id, body) VALUES (:s, :r, :b)')
        ->execute([':s' => $myId, ':r' => $peerId, ':b' => mb_substr($body, 0, 500)]);

    tf_json(['ok' => true]);
}

tf_json(['ok' => false, 'error' => 'Unknown action'], 400);
