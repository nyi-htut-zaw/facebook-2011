<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

$box = (string)($_GET['box'] ?? 'inbox');
if (!in_array($box, ['inbox', 'sent', 'compose', 'read'], true)) {
    $box = 'inbox';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'send') {
        $toId    = (int)($_POST['recipient_id'] ?? 0);
        $subject = trim((string)($_POST['subject'] ?? ''));
        $body    = trim((string)($_POST['body'] ?? ''));
        $parent  = (int)($_POST['parent_id'] ?? 0);

        if ($toId > 0 && $toId !== $myId && $body !== '') {
            $pdo->prepare(
                'INSERT INTO messages (sender_id, recipient_id, subject, body, parent_id)
                 VALUES (:s, :r, :sub, :b, :p)'
            )->execute([
                ':s'   => $myId,
                ':r'   => $toId,
                ':sub' => $subject !== '' ? mb_substr($subject, 0, 180) : '(no subject)',
                ':b'   => $body,
                ':p'   => $parent > 0 ? $parent : null,
            ]);
            tf_set_flash('success', 'Message sent.');
            tf_redirect('messages.php?box=sent');
        }
    }

    if ($action === 'delete') {
        $mid = (int)($_POST['message_id'] ?? 0);
        $pdo->prepare('UPDATE messages SET deleted_by_recipient = TRUE WHERE id = :id AND recipient_id = :u')->execute([':id' => $mid, ':u' => $myId]);
        $pdo->prepare('UPDATE messages SET deleted_by_sender = TRUE WHERE id = :id AND sender_id = :u')->execute([':id' => $mid, ':u' => $myId]);
        tf_redirect('messages.php');
    }
}

$pageTitle        = 'Messages';
$activeNav        = 'messages';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>💬</span> <span>Messages</span></div>
    <div style="display:flex; gap:5px;">
        <a href="messages.php?box=inbox" class="<?= $box === 'inbox' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">Inbox</a>
        <a href="messages.php?box=sent" class="<?= $box === 'sent' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">Sent</a>
        <a href="messages.php?box=compose" class="<?= $box === 'compose' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">+ New Message</a>
    </div>
</div>

<?php if ($box === 'inbox'): ?>
    <?php
    $st = $pdo->prepare(
        'SELECT m.*, u.full_name AS sender_name, u.avatar_path, u.avatar_theme
         FROM messages m JOIN users u ON u.id = m.sender_id
         WHERE m.recipient_id = :u AND m.deleted_by_recipient = FALSE
         ORDER BY m.created_at DESC'
    );
    $st->execute([':u' => $myId]);
    $rows = $st->fetchAll();
    ?>
    <div class="fb-card">
        <div class="fb-card-body">
            <?php if (empty($rows)): ?>
                <div class="fb-muted">No messages in your inbox.</div>
            <?php else: ?>
                <?php foreach ($rows as $m): ?>
                    <div style="display:flex; gap:10px; align-items:center; justify-content:space-between; padding:8px 4px; border-bottom:1px solid #EEE; <?= !(bool)$m['is_read'] ? 'background:#EEF2FA;' : '' ?>">
                        <a href="messages.php?box=read&amp;id=<?= (int)$m['id'] ?>" style="display:flex; gap:10px; align-items:center; flex:1; text-decoration:none; color:#333;">
                            <img src="<?= e(tf_avatar_url(['id' => $m['sender_id'], 'avatar_path' => $m['avatar_path'], 'avatar_theme' => $m['avatar_theme']])) ?>" alt="" style="width:40px; height:40px; object-fit:cover;">
                            <div>
                                <div style="color:#3B5998; font-weight:bold;"><?= e((string)$m['sender_name']) ?></div>
                                <div style="font-weight:<?= !(bool)$m['is_read'] ? 'bold' : 'normal' ?>;"><?= e((string)$m['subject']) ?></div>
                                <div class="fb-muted" style="font-size:10px;"><?= e(tf_time_ago((string)$m['created_at'])) ?></div>
                            </div>
                        </a>
                        <form action="messages.php" method="post">
                            <?= tf_csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
                            <button type="submit" class="fb-link-action" title="Delete">&times;</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($box === 'sent'): ?>
    <?php
    $st = $pdo->prepare(
        'SELECT m.*, u.full_name AS recipient_name
         FROM messages m JOIN users u ON u.id = m.recipient_id
         WHERE m.sender_id = :u AND m.deleted_by_sender = FALSE
         ORDER BY m.created_at DESC'
    );
    $st->execute([':u' => $myId]);
    $rows = $st->fetchAll();
    ?>
    <div class="fb-card">
        <div class="fb-card-body">
            <?php if (empty($rows)): ?>
                <div class="fb-muted">No sent messages yet.</div>
            <?php else: ?>
                <div class="fb-table-scroll">
                    <table class="fb-table">
                        <thead><tr><th>To</th><th>Subject</th><th>Sent</th></tr></thead>
                        <tbody>
                            <?php foreach ($rows as $m): ?>
                                <tr>
                                    <td><a href="profile.php?id=<?= (int)$m['recipient_id'] ?>"><?= e((string)$m['recipient_name']) ?></a></td>
                                    <td><a href="messages.php?box=read&amp;id=<?= (int)$m['id'] ?>"><?= e((string)$m['subject']) ?></a></td>
                                    <td class="fb-muted"><?= e(tf_time_ago((string)$m['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($box === 'compose'): ?>
    <?php
    $toId = (int)($_GET['to'] ?? 0);
    $usersStmt = $pdo->prepare('SELECT id, full_name FROM users WHERE id <> :me ORDER BY full_name ASC');
    $usersStmt->execute([':me' => $myId]);
    $allUsers = $usersStmt->fetchAll();
    ?>
    <div class="fb-card">
        <div class="fb-card-hdr">Send a New Message</div>
        <div class="fb-card-body">
            <form action="messages.php" method="post">
                <?= tf_csrf_field() ?>
                <input type="hidden" name="action" value="send">
                <table class="fb-form-table">
                    <tr>
                        <td class="fb-lbl">To:</td>
                        <td>
                            <select name="recipient_id" class="fb-input" required>
                                <option value="">Select Friend...</option>
                                <?php foreach ($allUsers as $au): ?>
                                    <option value="<?= (int)$au['id'] ?>" <?= $toId === (int)$au['id'] ? 'selected' : '' ?>><?= e((string)$au['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr><td class="fb-lbl">Subject:</td><td><input type="text" name="subject" class="fb-input" style="width:100%;" required></td></tr>
                    <tr><td class="fb-lbl">Message:</td><td><textarea name="body" rows="5" class="fb-input" style="width:100%;" required></textarea></td></tr>
                    <tr><td></td><td><button type="submit" class="fb-btn-blue">Send</button></td></tr>
                </table>
            </form>
        </div>
    </div>

<?php elseif ($box === 'read'): ?>
    <?php
    $mid = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare(
        'SELECT m.*, su.full_name AS sender_name, su.avatar_path, su.avatar_theme, ru.full_name AS recipient_name
         FROM messages m
         JOIN users su ON su.id = m.sender_id
         JOIN users ru ON ru.id = m.recipient_id
         WHERE m.id = :id AND (m.sender_id = :u1 OR m.recipient_id = :u2)'
    );
    $st->execute([':id' => $mid, ':u1' => $myId, ':u2' => $myId]);
    $msg = $st->fetch();
    if ($msg):
        if ((int)$msg['recipient_id'] === $myId && !(bool)$msg['is_read']) {
            $pdo->prepare('UPDATE messages SET is_read = TRUE WHERE id = :id')->execute([':id' => $mid]);
        }
        $replyTo = (int)$msg['sender_id'] === $myId ? (int)$msg['recipient_id'] : (int)$msg['sender_id'];
        $replySub = str_starts_with((string)$msg['subject'], 'Re:') ? (string)$msg['subject'] : 'Re: ' . $msg['subject'];
    ?>
        <div class="fb-card">
            <div class="fb-card-hdr"><?= e((string)$msg['subject']) ?></div>
            <div class="fb-card-body">
                <div style="display:flex; gap:10px; align-items:flex-start; margin-bottom:12px;">
                    <img src="<?= e(tf_avatar_url(['id' => $msg['sender_id'], 'avatar_path' => $msg['avatar_path'], 'avatar_theme' => $msg['avatar_theme']])) ?>" alt="" style="width:44px; height:44px; object-fit:cover;">
                    <div>
                        <div><a href="profile.php?id=<?= (int)$msg['sender_id'] ?>"><strong><?= e((string)$msg['sender_name']) ?></strong></a> to <?= e((string)$msg['recipient_name']) ?></div>
                        <div class="fb-muted" style="font-size:10px;"><?= e(tf_time_ago((string)$msg['created_at'])) ?></div>
                    </div>
                </div>
                <div style="padding:8px 0; border-top:1px solid #EEE; border-bottom:1px solid #EEE; margin-bottom:12px;">
                    <?= nl2br(e((string)$msg['body'])) ?>
                </div>
                <form action="messages.php" method="post">
                    <?= tf_csrf_field() ?>
                    <input type="hidden" name="action" value="send">
                    <input type="hidden" name="recipient_id" value="<?= $replyTo ?>">
                    <input type="hidden" name="parent_id" value="<?= (int)$msg['id'] ?>">
                    <input type="hidden" name="subject" value="<?= e($replySub) ?>">
                    <textarea name="body" rows="3" class="fb-input" style="width:100%; margin-bottom:6px;" placeholder="Write a reply..." required></textarea>
                    <button type="submit" class="fb-btn-blue">Reply</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
