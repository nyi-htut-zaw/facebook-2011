<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

$tab = (string)($_GET['tab'] ?? 'basic');
if (!in_array($tab, ['basic', 'work', 'interests', 'picture'], true)) {
    $tab = 'basic';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $sec = (string)($_POST['section'] ?? 'basic');

    if ($sec === 'basic') {
        $bday = trim((string)($_POST['birthday'] ?? ''));
        $bdayParam = ($bday !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $bday)) ? $bday : null;
        $pdo->prepare(
            'UPDATE users
             SET current_city = :cc, hometown = :ht, sex = :sx, birthday = :bd,
                 relationship_status = :rs, bio = :bio, favorite_quotes = :fq, website = :web, updated_at = NOW()
             WHERE id = :id'
        )->execute([
            ':cc'  => trim((string)($_POST['current_city'] ?? '')),
            ':ht'  => trim((string)($_POST['hometown'] ?? '')),
            ':sx'  => in_array($_POST['sex'] ?? '', ['Male', 'Female'], true) ? $_POST['sex'] : '',
            ':bd'  => $bdayParam,
            ':rs'  => trim((string)($_POST['relationship_status'] ?? 'Single')),
            ':bio' => trim((string)($_POST['bio'] ?? '')),
            ':fq'  => trim((string)($_POST['favorite_quotes'] ?? '')),
            ':web' => trim((string)($_POST['website'] ?? '')),
            ':id'  => $myId,
        ]);
        tf_set_flash('success', 'Basic profile information saved.');
        tf_redirect('edit_profile.php?tab=basic');
    }

    if ($sec === 'work') {
        $pdo->prepare(
            'UPDATE users
             SET work_employer = :emp, work_position = :pos, education_college = :col,
                 education_highschool = :hs, class_year = :yr, updated_at = NOW()
             WHERE id = :id'
        )->execute([
            ':emp' => trim((string)($_POST['work_employer'] ?? '')),
            ':pos' => trim((string)($_POST['work_position'] ?? '')),
            ':col' => trim((string)($_POST['education_college'] ?? '')),
            ':hs'  => trim((string)($_POST['education_highschool'] ?? '')),
            ':yr'  => trim((string)($_POST['class_year'] ?? '')),
            ':id'  => $myId,
        ]);
        tf_set_flash('success', 'Education and Work updated.');
        tf_redirect('edit_profile.php?tab=work');
    }

    if ($sec === 'interests') {
        $pdo->prepare(
            'UPDATE users
             SET interests = :int, favorite_music = :mus, favorite_movies = :mov,
                 favorite_books = :bks, favorite_tv = :tv, favorite_games = :gms, updated_at = NOW()
             WHERE id = :id'
        )->execute([
            ':int' => trim((string)($_POST['interests'] ?? '')),
            ':mus' => trim((string)($_POST['favorite_music'] ?? '')),
            ':mov' => trim((string)($_POST['favorite_movies'] ?? '')),
            ':bks' => trim((string)($_POST['favorite_books'] ?? '')),
            ':tv'  => trim((string)($_POST['favorite_tv'] ?? '')),
            ':gms' => trim((string)($_POST['favorite_games'] ?? '')),
            ':id'  => $myId,
        ]);
        tf_set_flash('success', 'Arts, Entertainment & Interests saved.');
        tf_redirect('edit_profile.php?tab=interests');
    }

    if ($sec === 'picture') {
        if (isset($_POST['remove_picture'])) {
            $pdo->prepare("UPDATE users SET avatar_path = '', updated_at = NOW() WHERE id = :id")->execute([':id' => $myId]);
            tf_set_flash('success', 'Reverted to default portrait.');
            tf_redirect('edit_profile.php?tab=picture');
        }
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $tmp = (string)$_FILES['avatar']['tmp_name'];
            $info = @getimagesize($tmp);
            $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
            $mime = is_array($info) ? ($info['mime'] ?? '') : '';
            if ((int)$_FILES['avatar']['size'] <= 4 * 1024 * 1024 && isset($mimes[$mime])) {
                if (!is_dir(TF_UPLOAD_DIR)) {
                    mkdir(TF_UPLOAD_DIR, 0775, true);
                }
                $fname = 'avatar_' . $myId . '_' . bin2hex(random_bytes(6)) . '.' . $mimes[$mime];
                if (move_uploaded_file($tmp, TF_UPLOAD_DIR . DIRECTORY_SEPARATOR . $fname)) {
                    $pdo->prepare('UPDATE users SET avatar_path = :p, updated_at = NOW() WHERE id = :id')
                        ->execute([':p' => 'uploads/avatars/' . $fname, ':id' => $myId]);
                    tf_set_flash('success', 'Profile picture updated!');
                }
            } else {
                tf_set_flash('error', 'Please upload a valid JPG, PNG, GIF, or WEBP image under 4 MB.');
            }
        }
        tf_redirect('edit_profile.php?tab=picture');
    }
}

$me = tf_current_user($pdo, true) ?? $me;

$pageTitle        = 'Edit Profile';
$showRightWidgets = true;
require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><?= e((string)$me['full_name']) ?> &rsaquo; Edit Profile</div>
    <a href="profile.php?id=<?= $myId ?>" class="fb-btn-gray">View My Profile</a>
</div>

<div style="display:flex; flex-wrap:wrap; gap:4px; margin-bottom:12px; border-bottom:1px solid #D8DFEA; padding-bottom:6px;">
    <a href="edit_profile.php?tab=basic" class="<?= $tab === 'basic' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">Basic Information</a>
    <a href="edit_profile.php?tab=work" class="<?= $tab === 'work' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">Education &amp; Work</a>
    <a href="edit_profile.php?tab=interests" class="<?= $tab === 'interests' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">Arts &amp; Interests</a>
    <a href="edit_profile.php?tab=picture" class="<?= $tab === 'picture' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">Profile Picture</a>
</div>

<?php if ($tab === 'basic'): ?>
<div class="fb-card">
    <div class="fb-card-hdr">Basic Information</div>
    <div class="fb-card-body">
        <form action="edit_profile.php?tab=basic" method="post">
            <?= tf_csrf_field() ?>
            <input type="hidden" name="section" value="basic">
            <table class="fb-form-table">
                <tr><td class="fb-lbl">Current City:</td><td><input type="text" name="current_city" class="fb-input" value="<?= e((string)$me['current_city']) ?>"></td></tr>
                <tr><td class="fb-lbl">Hometown:</td><td><input type="text" name="hometown" class="fb-input" value="<?= e((string)$me['hometown']) ?>"></td></tr>
                <tr>
                    <td class="fb-lbl">I am:</td>
                    <td>
                        <select name="sex" class="fb-input" style="width:140px;">
                            <option value="">--</option>
                            <option value="Male" <?= $me['sex'] === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= $me['sex'] === 'Female' ? 'selected' : '' ?>>Female</option>
                        </select>
                    </td>
                </tr>
                <tr><td class="fb-lbl">Birthday:</td><td><input type="date" name="birthday" class="fb-input" value="<?= e((string)($me['birthday'] ?? '')) ?>"></td></tr>
                <tr>
                    <td class="fb-lbl">Relationship:</td>
                    <td>
                        <select name="relationship_status" class="fb-input">
                            <?php foreach (['Single', 'In a Relationship', 'Engaged', 'Married', "It's Complicated"] as $rs): ?>
                                <option value="<?= e($rs) ?>" <?= $me['relationship_status'] === $rs ? 'selected' : '' ?>><?= e($rs) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr><td class="fb-lbl">About Me:</td><td><textarea name="bio" rows="3" class="fb-input" style="width:100%;"><?= e((string)$me['bio']) ?></textarea></td></tr>
                <tr><td class="fb-lbl">Favorite Quotations:</td><td><textarea name="favorite_quotes" rows="2" class="fb-input" style="width:100%;"><?= e((string)$me['favorite_quotes']) ?></textarea></td></tr>
                <tr><td class="fb-lbl">Website:</td><td><input type="text" name="website" class="fb-input" value="<?= e((string)$me['website']) ?>"></td></tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Save Changes</button></td></tr>
            </table>
        </form>
    </div>
</div>
<?php elseif ($tab === 'work'): ?>
<div class="fb-card">
    <div class="fb-card-hdr">Education and Work</div>
    <div class="fb-card-body">
        <form action="edit_profile.php?tab=work" method="post">
            <?= tf_csrf_field() ?>
            <input type="hidden" name="section" value="work">
            <table class="fb-form-table">
                <tr><td class="fb-lbl">Employer:</td><td><input type="text" name="work_employer" class="fb-input" value="<?= e((string)$me['work_employer']) ?>"></td></tr>
                <tr><td class="fb-lbl">Position:</td><td><input type="text" name="work_position" class="fb-input" value="<?= e((string)$me['work_position']) ?>"></td></tr>
                <tr><td class="fb-lbl">College / University:</td><td><input type="text" name="education_college" class="fb-input" value="<?= e((string)$me['education_college']) ?>"></td></tr>
                <tr><td class="fb-lbl">Class Year:</td><td><input type="text" name="class_year" class="fb-input" style="width:100px;" value="<?= e((string)$me['class_year']) ?>"></td></tr>
                <tr><td class="fb-lbl">High School:</td><td><input type="text" name="education_highschool" class="fb-input" value="<?= e((string)$me['education_highschool']) ?>"></td></tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Save Changes</button></td></tr>
            </table>
        </form>
    </div>
</div>
<?php elseif ($tab === 'interests'): ?>
<div class="fb-card">
    <div class="fb-card-hdr">Arts, Entertainment &amp; Interests (comma-separated)</div>
    <div class="fb-card-body">
        <form action="edit_profile.php?tab=interests" method="post">
            <?= tf_csrf_field() ?>
            <input type="hidden" name="section" value="interests">
            <table class="fb-form-table">
                <tr><td class="fb-lbl">Interests:</td><td><textarea name="interests" rows="2" class="fb-input" style="width:100%;"><?= e((string)$me['interests']) ?></textarea></td></tr>
                <tr><td class="fb-lbl">Music:</td><td><textarea name="favorite_music" rows="2" class="fb-input" style="width:100%;"><?= e((string)$me['favorite_music']) ?></textarea></td></tr>
                <tr><td class="fb-lbl">Movies:</td><td><textarea name="favorite_movies" rows="2" class="fb-input" style="width:100%;"><?= e((string)$me['favorite_movies']) ?></textarea></td></tr>
                <tr><td class="fb-lbl">Books:</td><td><textarea name="favorite_books" rows="2" class="fb-input" style="width:100%;"><?= e((string)$me['favorite_books']) ?></textarea></td></tr>
                <tr><td class="fb-lbl">Television:</td><td><textarea name="favorite_tv" rows="2" class="fb-input" style="width:100%;"><?= e((string)$me['favorite_tv']) ?></textarea></td></tr>
                <tr><td class="fb-lbl">Games:</td><td><textarea name="favorite_games" rows="2" class="fb-input" style="width:100%;"><?= e((string)$me['favorite_games']) ?></textarea></td></tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Save Changes</button></td></tr>
            </table>
        </form>
    </div>
</div>
<?php elseif ($tab === 'picture'): ?>
<div class="fb-card">
    <div class="fb-card-hdr">Profile Picture</div>
    <div class="fb-card-body" style="display:flex; gap:16px; flex-wrap:wrap; align-items:flex-start;">
        <img src="<?= e(tf_avatar_url($me, 'profile')) ?>" alt="" style="width:150px; border:1px solid #CCC; padding:3px;">
        <div style="flex:1; min-width:220px;">
            <p style="margin-top:0;">Select an image file on your computer (4 MB max):</p>
            <form action="edit_profile.php?tab=picture" method="post" enctype="multipart/form-data">
                <?= tf_csrf_field() ?>
                <input type="hidden" name="section" value="picture">
                <div style="margin-bottom:10px;"><input type="file" name="avatar" accept="image/*" required></div>
                <button type="submit" class="fb-btn-blue">Upload Picture</button>
            </form>
            <?php if ($me['avatar_path'] !== ''): ?>
                <form action="edit_profile.php?tab=picture" method="post" style="margin-top:10px;">
                    <?= tf_csrf_field() ?>
                    <input type="hidden" name="section" value="picture">
                    <input type="hidden" name="remove_picture" value="1">
                    <button type="submit" class="fb-btn-gray">Remove Picture</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
