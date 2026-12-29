<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $prof = in_array($_POST['privacy_profile'] ?? '', ['everyone', 'friends_of_friends', 'friends'], true) ? $_POST['privacy_profile'] : 'everyone';
    $wall = in_array($_POST['privacy_wall'] ?? '', ['everyone', 'friends'], true) ? $_POST['privacy_wall'] : 'friends';
    $srch = isset($_POST['privacy_searchable']) ? 'true' : 'false';
    $chat = isset($_POST['privacy_online_chat']) ? 'true' : 'false';

    $pdo->prepare(
        'UPDATE users SET privacy_profile = :p, privacy_wall = :w, privacy_searchable = :s, privacy_online_chat = :c WHERE id = :id'
    )->execute([':p' => $prof, ':w' => $wall, ':s' => $srch, ':c' => $chat, ':id' => $myId]);

    tf_set_flash('success', 'Privacy settings updated.');
    tf_redirect('privacy.php');
}

$me = tf_current_user($pdo, true) ?? $me;
$pageTitle        = 'Privacy Settings';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>🔒</span> <span>Privacy Settings</span></div>
</div>

<div class="fb-card">
    <div class="fb-card-hdr">Sharing on Facebook</div>
    <div class="fb-card-body">
        <form action="privacy.php" method="post">
            <?= tf_csrf_field() ?>
            <table class="fb-form-table">
                <tr>
                    <td class="fb-lbl">View My Full Profile:</td>
                    <td>
                        <select name="privacy_profile" class="fb-input">
                            <option value="everyone" <?= $me['privacy_profile'] === 'everyone' ? 'selected' : '' ?>>Everyone</option>
                            <option value="friends_of_friends" <?= $me['privacy_profile'] === 'friends_of_friends' ? 'selected' : '' ?>>Friends of Friends</option>
                            <option value="friends" <?= $me['privacy_profile'] === 'friends' ? 'selected' : '' ?>>Friends Only</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="fb-lbl">Post on My Wall:</td>
                    <td>
                        <select name="privacy_wall" class="fb-input">
                            <option value="everyone" <?= $me['privacy_wall'] === 'everyone' ? 'selected' : '' ?>>Everyone</option>
                            <option value="friends" <?= $me['privacy_wall'] === 'friends' ? 'selected' : '' ?>>Friends Only</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="fb-lbl">Directory Search:</td>
                    <td>
                        <label><input type="checkbox" name="privacy_searchable" value="1" <?= (bool)$me['privacy_searchable'] ? 'checked' : '' ?>> Allow people to find me in Search and Friend Finder</label>
                    </td>
                </tr>
                <tr>
                    <td class="fb-lbl">Chat Availability:</td>
                    <td>
                        <label><input type="checkbox" name="privacy_online_chat" value="1" <?= (bool)$me['privacy_online_chat'] ? 'checked' : '' ?>> Show me as online on Facebook Chat</label>
                    </td>
                </tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Save Privacy Settings</button></td></tr>
            </table>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
