<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $action = (string)($_POST['action'] ?? 'create');

    if ($action === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        $cat  = trim((string)($_POST['category'] ?? 'Common Interest'));
        $icon = trim((string)($_POST['icon_key'] ?? 'star'));
        $desc = trim((string)($_POST['description'] ?? ''));
        if ($name !== '') {
            $ins = $pdo->prepare(
                'INSERT INTO groups (creator_id, name, category, icon_key, description)
                 VALUES (:c, :n, :cat, :ic, :d) RETURNING id'
            );
            $ins->execute([
                ':c'   => $myId,
                ':n'   => mb_substr($name, 0, 160),
                ':cat' => mb_substr($cat, 0, 80),
                ':ic'  => in_array($icon, ['laptop', 'music', 'grad', 'camera', 'star'], true) ? $icon : 'star',
                ':d'   => $desc,
            ]);
            $gid = (int)$ins->fetchColumn();
            $pdo->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (:g, :u, 'admin')")
                ->execute([':g' => $gid, ':u' => $myId]);
            tf_set_flash('success', 'Group "' . $name . '" created!');
            tf_redirect('group.php?id=' . $gid);
        }
    }

    if ($action === 'accept_invite' || $action === 'decline_invite') {
        $gid = (int)($_POST['group_id'] ?? 0);
        if ($action === 'accept_invite') {
            $pdo->prepare("UPDATE group_members SET role = 'member' WHERE group_id = :g AND user_id = :u")
                ->execute([':g' => $gid, ':u' => $myId]);
            tf_redirect('group.php?id=' . $gid);
        } else {
            $pdo->prepare("DELETE FROM group_members WHERE group_id = :g AND user_id = :u AND role = 'invited'")
                ->execute([':g' => $gid, ':u' => $myId]);
            tf_redirect('groups.php');
        }
    }
}

$invStmt = $pdo->prepare(
    "SELECT g.* FROM group_members gm JOIN groups g ON g.id = gm.group_id WHERE gm.user_id = :u AND gm.role = 'invited'"
);
$invStmt->execute([':u' => $myId]);
$invites = $invStmt->fetchAll();

$allStmt = $pdo->prepare(
    "SELECT g.*,
            (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = g.id AND gm.role IN ('admin','member')) AS member_count,
            (SELECT role FROM group_members gm2 WHERE gm2.group_id = g.id AND gm2.user_id = :me) AS my_role
     FROM groups g ORDER BY member_count DESC, g.id ASC"
);
$allStmt->execute([':me' => $myId]);
$groups = $allStmt->fetchAll();

$pageTitle        = 'Groups';
$activeNav        = 'groups';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>👪</span> <span>Groups</span></div>
    <a href="#create" class="fb-btn-blue">+ Create Group</a>
</div>

<?php if (!empty($invites)): ?>
<div class="fb-card">
    <div class="fb-card-hdr">Group Invitations (<?= count($invites) ?>)</div>
    <div class="fb-card-body">
        <?php foreach ($invites as $iv): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:6px 0;">
                <div>
                    <a href="group.php?id=<?= (int)$iv['id'] ?>"><strong><?= e((string)$iv['name']) ?></strong></a>
                    <div class="fb-muted"><?= e((string)$iv['description']) ?></div>
                </div>
                <div style="display:flex; gap:5px;">
                    <form action="groups.php" method="post" style="margin:0;">
                        <?= tf_csrf_field() ?>
                        <input type="hidden" name="action" value="accept_invite">
                        <input type="hidden" name="group_id" value="<?= (int)$iv['id'] ?>">
                        <button type="submit" class="fb-btn-blue">Join Group</button>
                    </form>
                    <form action="groups.php" method="post" style="margin:0;">
                        <?= tf_csrf_field() ?>
                        <input type="hidden" name="action" value="decline_invite">
                        <input type="hidden" name="group_id" value="<?= (int)$iv['id'] ?>">
                        <button type="submit" class="fb-btn-gray">Ignore</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="fb-card">
    <div class="fb-card-hdr">All Groups (<?= count($groups) ?>)</div>
    <div class="fb-card-body">
        <?php foreach ($groups as $g): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:8px 0; border-bottom:1px solid #EEE;">
                <div>
                    <a href="group.php?id=<?= (int)$g['id'] ?>" style="font-size:12px;"><strong><?= e((string)$g['name']) ?></strong></a>
                    <span class="fb-muted">&middot; <?= e((string)$g['category']) ?> &middot; <?= (int)$g['member_count'] ?> members</span>
                    <div class="fb-muted" style="margin-top:2px;"><?= e((string)$g['description']) ?></div>
                </div>
                <a href="group.php?id=<?= (int)$g['id'] ?>" class="fb-btn-gray"><?= $g['my_role'] ? 'Open Group' : 'View Group' ?></a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="fb-card" id="create">
    <div class="fb-card-hdr">Create a New Group</div>
    <div class="fb-card-body">
        <form action="groups.php" method="post">
            <?= tf_csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <table class="fb-form-table">
                <tr><td class="fb-lbl">Group Name:</td><td><input type="text" name="name" class="fb-input" required></td></tr>
                <tr>
                    <td class="fb-lbl">Icon:</td>
                    <td>
                        <select name="icon_key" class="fb-input" style="width:160px;">
                            <option value="laptop">💻 Laptop / Tech</option>
                            <option value="music">🎸 Guitar / Music</option>
                            <option value="grad">🏛️ Campus / College</option>
                            <option value="camera">📷 Camera / Photo</option>
                            <option value="star">⭐ Star / General</option>
                        </select>
                    </td>
                </tr>
                <tr><td class="fb-lbl">Category:</td><td><input type="text" name="category" class="fb-input" value="Common Interest"></td></tr>
                <tr><td class="fb-lbl">Description:</td><td><textarea name="description" rows="3" class="fb-input" style="width:100%;"></textarea></td></tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Create Group</button></td></tr>
            </table>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
