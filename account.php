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

    if ($act === 'name') {
        $fn = trim((string)($_POST['first_name'] ?? ''));
        $ln = trim((string)($_POST['last_name'] ?? ''));
        if ($fn !== '' && $ln !== '') {
            $pdo->prepare('UPDATE users SET first_name = :fn, last_name = :ln, full_name = :full, updated_at = NOW() WHERE id = :id')
                ->execute([':fn' => $fn, ':ln' => $ln, ':full' => $fn . ' ' . $ln, ':id' => $myId]);
            tf_set_flash('success', 'Your name has been updated.');
        }
        tf_redirect('account.php');
    }

    if ($act === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $n1  = (string)($_POST['new_password'] ?? '');
        $n2  = (string)($_POST['confirm_password'] ?? '');
        if (!password_verify($cur, (string)$me['password_hash'])) {
            tf_set_flash('error', 'Current password incorrect.');
        } elseif (strlen($n1) < 6 || $n1 !== $n2) {
            tf_set_flash('error', 'New passwords must match and be at least 6 characters.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                ->execute([':h' => password_hash($n1, PASSWORD_BCRYPT), ':id' => $myId]);
            tf_set_flash('success', 'Password updated.');
        }
        tf_redirect('account.php');
    }
}

$me = tf_current_user($pdo, true) ?? $me;
$pageTitle        = 'Account Settings';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title">Account Settings</div>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">Account Name &amp; Email</div>
    <div class="fb-card-body">
        <form action="account.php" method="post">
            <?= tf_csrf_field() ?>
            <input type="hidden" name="action" value="name">
            <table class="fb-form-table">
                <tr><td class="fb-lbl">Email:</td><td><strong><?= e((string)$me['email']) ?></strong></td></tr>
                <tr><td class="fb-lbl">First Name:</td><td><input type="text" name="first_name" class="fb-input" value="<?= e((string)$me['first_name']) ?>" required></td></tr>
                <tr><td class="fb-lbl">Last Name:</td><td><input type="text" name="last_name" class="fb-input" value="<?= e((string)$me['last_name']) ?>" required></td></tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Save Name</button></td></tr>
            </table>
        </form>
    </div>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">Change Password</div>
    <div class="fb-card-body">
        <form action="account.php" method="post">
            <?= tf_csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <table class="fb-form-table">
                <tr><td class="fb-lbl">Current Password:</td><td><input type="password" name="current_password" class="fb-input" required></td></tr>
                <tr><td class="fb-lbl">New Password:</td><td><input type="password" name="new_password" class="fb-input" minlength="6" required></td></tr>
                <tr><td class="fb-lbl">Confirm Password:</td><td><input type="password" name="confirm_password" class="fb-input" minlength="6" required></td></tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Change Password</button></td></tr>
            </table>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
