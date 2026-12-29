<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/feed_renderer.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

$targetId = isset($_GET['id']) ? (int)$_GET['id'] : $myId;
if ($targetId <= 0) {
    $targetId = $myId;
}

$profile = tf_get_user($pdo, $targetId);
if (!$profile) {
    tf_set_flash('error', 'Profile not found.');
    tf_redirect('home.php');
}

$tab = (string)($_GET['tab'] ?? 'wall');
if (!in_array($tab, ['wall', 'info', 'photos', 'friends'], true)) {
    $tab = 'wall';
}

$isSelf      = ($myId === $targetId);
$fInfo       = tf_friendship_info($pdo, $myId, $targetId);
$canView     = tf_can_view_profile($pdo, $me, $profile);
$canPostWall = $canView && tf_can_post_on_wall($pdo, $me, $profile);

$friends       = tf_get_friends($pdo, $targetId);
$friendCount   = count($friends);
$mutualFriends = $isSelf ? [] : tf_get_mutual_friends($pdo, $myId, $targetId);

// Photos for 5-photo Photostream ribbon & Photos tab
$phStmt = $pdo->prepare('SELECT * FROM photos WHERE user_id = :u ORDER BY created_at DESC LIMIT 30');
$phStmt->execute([':u' => $targetId]);
$userPhotos = $phStmt->fetchAll();

// Wall stories
$wallPosts = [];
if ($canView && $tab === 'wall') {
    $wStmt = $pdo->prepare(
        'SELECT fp.*,
                au.full_name AS author_name, au.avatar_path AS author_avatar, au.avatar_theme AS author_theme,
                tu.full_name AS target_name,
                g.name AS group_name
         FROM feed_posts fp
         JOIN users au ON au.id = fp.author_id
         LEFT JOIN users tu ON tu.id = fp.target_user_id
         LEFT JOIN groups g ON g.id = fp.group_id
         WHERE (fp.author_id = :u1 AND fp.group_id IS NULL)
            OR fp.target_user_id = :u2
         ORDER BY fp.created_at DESC
         LIMIT 30'
    );
    $wStmt->execute([':u1' => $targetId, ':u2' => $targetId]);
    $wallPosts = tf_hydrate_feed_posts($pdo, $wStmt->fetchAll(), $myId);
}

$pageTitle        = (string)$profile['full_name'];
$hideLeftSidebar  = true; // Uses dedicated 2010-2011 Profile Left Column!
$showRightWidgets = true;

require __DIR__ . '/includes/header.php';
?>

<!-- Note: header.php opened <main class="fb-center-col">; wrap Profile Left + Profile Center inside a responsive flex layout -->
<div style="display:flex; gap:16px; align-items:flex-start; flex-wrap:wrap;">
    <!-- ==================== 2010-2011 PROFILE LEFT COLUMN (180px) ==================== -->
    <div style="width:180px; flex-shrink:0;">
        <div style="margin-bottom:8px; border:1px solid #CCCCCC; padding:3px; background:#FFF;">
            <img src="<?= e(tf_avatar_url($profile, 'profile')) ?>" alt="<?= e((string)$profile['full_name']) ?>" style="width:100%; height:auto; display:block;">
        </div>
        <?php if ($isSelf): ?>
            <div style="margin-bottom:10px; font-size:10px;">
                <a href="edit_profile.php?tab=picture">Change Picture</a>
            </div>
        <?php endif; ?>

        <!-- Profile Vertical Sub-Tabs (Wall, Info, Photos, Friends) -->
        <ul class="fb-left-nav">
            <li>
                <a href="profile.php?id=<?= $targetId ?>&amp;tab=wall" class="fb-left-item <?= $tab === 'wall' ? 'is-active' : '' ?>">
                    <span class="fb-left-label"><span class="fb-ico">📝</span> Wall</span>
                </a>
            </li>
            <li>
                <a href="profile.php?id=<?= $targetId ?>&amp;tab=info" class="fb-left-item <?= $tab === 'info' ? 'is-active' : '' ?>">
                    <span class="fb-left-label"><span class="fb-ico">ℹ️</span> Info</span>
                </a>
            </li>
            <li>
                <a href="profile.php?id=<?= $targetId ?>&amp;tab=photos" class="fb-left-item <?= $tab === 'photos' ? 'is-active' : '' ?>">
                    <span class="fb-left-label"><span class="fb-ico">🖼️</span> Photos</span>
                    <span class="fb-pill"><?= count($userPhotos) ?></span>
                </a>
            </li>
            <li>
                <a href="profile.php?id=<?= $targetId ?>&amp;tab=friends" class="fb-left-item <?= $tab === 'friends' ? 'is-active' : '' ?>">
                    <span class="fb-left-label"><span class="fb-ico">👥</span> Friends</span>
                    <span class="fb-pill"><?= $friendCount ?></span>
                </a>
            </li>
        </ul>

        <div class="fb-left-divider"></div>

        <!-- Relationship & Bio Mini Box -->
        <?php if ($canView): ?>
            <div style="font-size:11px; color:#555; margin-bottom:12px; line-height:1.45;">
                <?php if ($profile['bio'] !== ''): ?>
                    <div style="margin-bottom:6px;"><?= e((string)$profile['bio']) ?></div>
                <?php endif; ?>
                <?php if ($profile['relationship_status'] !== ''): ?>
                    <div><strong>Relationship:</strong> <?= e((string)$profile['relationship_status']) ?></div>
                <?php endif; ?>
                <?php if ($profile['hometown'] !== ''): ?>
                    <div><strong>From:</strong> <?= e((string)$profile['hometown']) ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Mutual Friends (when viewing another person) -->
        <?php if (!$isSelf && !empty($mutualFriends)): ?>
            <div class="fb-widget-hdr">
                <span><?= count($mutualFriends) ?> Mutual Friend<?= count($mutualFriends) === 1 ? '' : 's' ?></span>
            </div>
            <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:4px; margin-bottom:12px; text-align:center; font-size:10px;">
                <?php foreach (array_slice($mutualFriends, 0, 6) as $mf): ?>
                    <a href="profile.php?id=<?= (int)$mf['id'] ?>">
                        <img src="<?= e(tf_avatar_url($mf)) ?>" alt="" style="width:100%; aspect-ratio:1/1; object-fit:cover;">
                        <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= e((string)$mf['full_name']) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Friends Sample Box -->
        <div class="fb-widget-hdr">
            <span>Friends (<?= $friendCount ?>)</span>
            <a href="profile.php?id=<?= $targetId ?>&amp;tab=friends">See All</a>
        </div>
        <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:4px; text-align:center; font-size:10px;">
            <?php foreach (array_slice($friends, 0, 6) as $fr): ?>
                <a href="profile.php?id=<?= (int)$fr['id'] ?>">
                    <img src="<?= e(tf_avatar_url($fr)) ?>" alt="" style="width:100%; aspect-ratio:1/1; object-fit:cover;">
                    <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= e((string)$fr['first_name']) ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ==================== PROFILE CENTER STREAM / TABS ==================== -->
    <div style="flex:1; min-width:260px;">
        <div class="fb-profile-top">
            <div class="fb-profile-name-row">
                <h1 class="fb-profile-title"><?= e((string)$profile['full_name']) ?></h1>

                <!-- Top-Right Profile Action Buttons -->
                <div style="display:flex; flex-wrap:wrap; gap:5px;">
                    <?php if ($isSelf): ?>
                        <a href="edit_profile.php" class="fb-btn-gray">Edit Profile</a>
                    <?php else: ?>
                        <?php if ($fInfo['state'] === 'none'): ?>
                            <form action="reqs.php" method="post" style="margin:0;">
                                <?= tf_csrf_field() ?>
                                <input type="hidden" name="decision" value="send">
                                <input type="hidden" name="target_id" value="<?= $targetId ?>">
                                <button type="submit" class="fb-btn-gray">+ Add as Friend</button>
                            </form>
                        <?php elseif ($fInfo['state'] === 'outgoing_pending'): ?>
                            <span class="fb-btn-gray" style="opacity:0.75; cursor:default;">Friend Request Sent</span>
                        <?php elseif ($fInfo['state'] === 'incoming_pending'): ?>
                            <a href="reqs.php" class="fb-btn-blue">Respond to Request</a>
                        <?php elseif ($fInfo['state'] === 'friends'): ?>
                            <button type="button" class="fb-btn-gray js-open-chat"
                                    data-user-id="<?= $targetId ?>"
                                    data-user-name="<?= e((string)$profile['full_name']) ?>">💬 Chat</button>
                        <?php endif; ?>

                        <a href="messages.php?box=compose&amp;to=<?= $targetId ?>" class="fb-btn-gray">Send Message</a>

                        <form action="poke.php" method="post" style="margin:0;">
                            <?= tf_csrf_field() ?>
                            <input type="hidden" name="action" value="send">
                            <input type="hidden" name="target_id" value="<?= $targetId ?>">
                            <button type="submit" class="fb-btn-gray">👉 Poke</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2010-2011 Bio Summary Strip (Work · Education · City · Birthday) -->
            <div class="fb-profile-bio-strip">
                <?php
                $facts = [];
                if ($profile['work_employer'] !== '') {
                    $facts[] = '💼 ' . ($profile['work_position'] !== '' ? e((string)$profile['work_position']) . ' at ' : 'Works at ') . '<strong>' . e((string)$profile['work_employer']) . '</strong>';
                }
                if ($profile['education_college'] !== '') {
                    $facts[] = '🎓 Studied at <strong>' . e((string)$profile['education_college']) . '</strong>';
                }
                if ($profile['current_city'] !== '') {
                    $facts[] = '🏠 Lives in <strong>' . e((string)$profile['current_city']) . '</strong>';
                }
                if (!empty($profile['birthday'])) {
                    $facts[] = '🎂 Born on ' . e(tf_format_date((string)$profile['birthday']));
                }
                echo implode(' &nbsp;&middot;&nbsp; ', $facts);
                ?>
            </div>

            <!-- Iconic 2010-2011 5-Photo Horizontal Photostream Ribbon -->
            <?php if ($canView && !empty($userPhotos)): ?>
                <div class="fb-photostream">
                    <?php foreach (array_slice($userPhotos, 0, 5) as $ph): ?>
                        <a href="photos.php?photo=<?= (int)$ph['id'] ?>" title="<?= e((string)$ph['caption']) ?>">
                            <img src="<?= e((string)$ph['image_path']) ?>" alt="">
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$canView): ?>
            <div class="fb-card">
                <div class="fb-card-hdr">Limited Profile</div>
                <div class="fb-card-body">
                    <?= e((string)$profile['first_name']) ?> only shares full profile updates and photos with confirmed friends.
                </div>
            </div>
        <?php elseif ($tab === 'wall'): ?>
            <?php if ($canPostWall): ?>
                <?php tf_render_publisher($me, $targetId, null, 'profile.php?id=' . $targetId); ?>
            <?php endif; ?>
            <?php tf_render_feed_stream($wallPosts, $me, 'profile.php?id=' . $targetId); ?>

        <?php elseif ($tab === 'info'): ?>
            <div class="fb-card">
                <div class="fb-card-hdr">
                    <span>Basic &amp; Extended Information</span>
                    <?php if ($isSelf): ?><a href="edit_profile.php">Edit</a><?php endif; ?>
                </div>
                <div class="fb-card-body">
                    <table class="fb-form-table">
                        <tr><td class="fb-lbl">Education:</td><td><?= e($profile['education_college'] !== '' ? (string)$profile['education_college'] . ($profile['class_year'] !== '' ? " '" . $profile['class_year'] : '') : 'Not listed') ?></td></tr>
                        <tr><td class="fb-lbl">Work:</td><td><?= e($profile['work_employer'] !== '' ? ($profile['work_position'] !== '' ? $profile['work_position'] . ' at ' : '') . $profile['work_employer'] : 'Not listed') ?></td></tr>
                        <tr><td class="fb-lbl">Current City:</td><td><?= e($profile['current_city'] !== '' ? (string)$profile['current_city'] : 'Not listed') ?></td></tr>
                        <tr><td class="fb-lbl">Hometown:</td><td><?= e($profile['hometown'] !== '' ? (string)$profile['hometown'] : 'Not listed') ?></td></tr>
                        <tr><td class="fb-lbl">Sex:</td><td><?= e($profile['sex'] !== '' ? (string)$profile['sex'] : 'Not listed') ?></td></tr>
                        <tr><td class="fb-lbl">Birthday:</td><td><?= e(!empty($profile['birthday']) ? tf_format_date((string)$profile['birthday']) : 'Not listed') ?></td></tr>
                        <tr><td class="fb-lbl">Relationship:</td><td><?= e((string)$profile['relationship_status']) ?></td></tr>
                        <tr><td class="fb-lbl">Interests:</td><td><?= tf_render_csv_search_links((string)$profile['interests']) ?></td></tr>
                        <tr><td class="fb-lbl">Favorite Music:</td><td><?= tf_render_csv_search_links((string)$profile['favorite_music']) ?></td></tr>
                        <tr><td class="fb-lbl">Favorite Movies:</td><td><?= tf_render_csv_search_links((string)$profile['favorite_movies']) ?></td></tr>
                        <tr><td class="fb-lbl">Favorite Books:</td><td><?= tf_render_csv_search_links((string)$profile['favorite_books']) ?></td></tr>
                        <?php if ($profile['favorite_quotes'] !== ''): ?>
                            <tr><td class="fb-lbl">Favorite Quotes:</td><td><?= nl2br(e((string)$profile['favorite_quotes'])) ?></td></tr>
                        <?php endif; ?>
                        <tr><td class="fb-lbl">About:</td><td><?= $profile['bio'] !== '' ? nl2br(e((string)$profile['bio'])) : '<span class="fb-muted">None listed</span>' ?></td></tr>
                        <tr><td class="fb-lbl">Website:</td><td><?= $profile['website'] !== '' ? '<a href="' . e((string)$profile['website']) . '" target="_blank" rel="noopener">' . e((string)$profile['website']) . '</a>' : '<span class="fb-muted">None</span>' ?></td></tr>
                    </table>
                </div>
            </div>

        <?php elseif ($tab === 'photos'): ?>
            <div class="fb-card">
                <div class="fb-card-hdr">
                    <span><?= e((string)$profile['first_name']) ?>'s Photos (<?= count($userPhotos) ?>)</span>
                    <?php if ($isSelf): ?><a href="photos.php">+ Upload New Photo</a><?php endif; ?>
                </div>
                <div class="fb-card-body">
                    <?php if (empty($userPhotos)): ?>
                        <div class="fb-muted">No photos uploaded yet.</div>
                    <?php else: ?>
                        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(120px, 1fr)); gap:8px;">
                            <?php foreach ($userPhotos as $up): ?>
                                <a href="photos.php?photo=<?= (int)$up['id'] ?>" style="border:1px solid #CCC; padding:3px; display:block;">
                                    <img src="<?= e((string)$up['image_path']) ?>" alt="" style="width:100%; aspect-ratio:4/3; object-fit:cover; display:block;">
                                    <div class="fb-muted" style="font-size:10px; margin-top:3px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                        <?= e((string)$up['caption']) ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($tab === 'friends'): ?>
            <div class="fb-card">
                <div class="fb-card-hdr">
                    <span><?= e((string)$profile['first_name']) ?>'s Friends (<?= $friendCount ?>)</span>
                </div>
                <div class="fb-card-body">
                    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(175px, 1fr)); gap:8px;">
                        <?php foreach ($friends as $fr): ?>
                            <div style="border:1px solid #E5E5E5; padding:6px; display:flex; gap:8px; align-items:center;">
                                <a href="profile.php?id=<?= (int)$fr['id'] ?>">
                                    <img src="<?= e(tf_avatar_url($fr)) ?>" alt="" style="width:48px; height:48px; object-fit:cover;">
                                </a>
                                <div style="min-width:0;">
                                    <a href="profile.php?id=<?= (int)$fr['id'] ?>"><strong><?= e((string)$fr['full_name']) ?></strong></a>
                                    <div class="fb-muted" style="font-size:10px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                        <?= e((string)($fr['education_college'] ?: $fr['current_city'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
