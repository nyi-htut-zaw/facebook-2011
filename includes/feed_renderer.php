<?php
declare(strict_types=1);

if (!defined('THEFACEBOOK_INIT')) {
    exit('Direct access not permitted.');
}

/**
 * Renders the multi-mode 2010-2011 Publisher ("Share: Status | Photo | Link | Video")
 */
function tf_render_publisher(array $me, ?int $targetUserId = null, ?int $groupId = null, string $returnUrl = 'home.php'): void
{
    $placeholder = "What's on your mind?";
    if ($targetUserId !== null && $targetUserId !== (int)$me['id']) {
        $placeholder = 'Write something...';
    } elseif ($groupId !== null) {
        $placeholder = 'Write something to this group...';
    }
    ?>
    <div class="fb-publisher" id="fb-publisher">
        <form action="post_action.php" method="post" enctype="multipart/form-data">
            <?= tf_csrf_field() ?>
            <input type="hidden" name="action" value="create_post">
            <input type="hidden" name="post_type" id="fb-post-type" value="status">
            <input type="hidden" name="return_url" value="<?= e($returnUrl) ?>">
            <?php if ($targetUserId !== null): ?>
                <input type="hidden" name="target_user_id" value="<?= $targetUserId ?>">
            <?php endif; ?>
            <?php if ($groupId !== null): ?>
                <input type="hidden" name="group_id" value="<?= $groupId ?>">
            <?php endif; ?>

            <div class="fb-share-tabs">
                <span class="fb-share-label">Share:</span>
                <button type="button" class="fb-share-tab is-active" data-type="status">
                    <span class="fb-ico">💬</span> Status
                </button>
                <button type="button" class="fb-share-tab" data-type="photo">
                    <span class="fb-ico">🖼️</span> Photo
                </button>
                <button type="button" class="fb-share-tab" data-type="link">
                    <span class="fb-ico">🔗</span> Link
                </button>
                <button type="button" class="fb-share-tab" data-type="video">
                    <span class="fb-ico">🎬</span> Video
                </button>
            </div>

            <div class="fb-composer-frame">
                <textarea name="content" id="fb-composer-text" class="fb-composer-textarea"
                          placeholder="<?= e($placeholder) ?>"></textarea>

                <!-- Photo upload panel -->
                <div class="fb-composer-extra" id="fb-extra-photo">
                    <div style="margin-bottom:4px; font-weight:bold; color:#3B5998;">Upload a Photo from your computer:</div>
                    <input type="file" name="photo_file" accept="image/jpeg,image/png,image/gif,image/webp">
                </div>

                <!-- Link attachment panel -->
                <div class="fb-composer-extra" id="fb-extra-link">
                    <div style="margin-bottom:4px;">
                        <input type="text" name="link_url" class="fb-input" style="width:100%; margin-bottom:4px;" placeholder="http://example.com/article">
                        <input type="text" name="link_title" class="fb-input" style="width:100%; margin-bottom:4px;" placeholder="Link Title (optional)">
                        <input type="text" name="link_description" class="fb-input" style="width:100%;" placeholder="Short description (optional)">
                    </div>
                </div>

                <!-- Video attachment panel -->
                <div class="fb-composer-extra" id="fb-extra-video">
                    <div>
                        <input type="text" name="video_url" class="fb-input" style="width:100%; margin-bottom:4px;" placeholder="Video URL (YouTube or MP4 link)">
                        <input type="text" name="video_title" class="fb-input" style="width:100%;" placeholder="Video Title">
                    </div>
                </div>

                <div class="fb-composer-footer">
                    <select name="privacy" style="border:1px solid #BDC7D8; padding:2px 4px; font-size:11px;">
                        <option value="everyone">🔒 Everyone</option>
                        <option value="friends_of_friends">👥 Friends of Friends</option>
                        <option value="friends">👤 Friends Only</option>
                    </select>
                    <button type="submit" class="fb-btn-blue">Share</button>
                </div>
            </div>
        </form>
    </div>
    <?php
}

/**
 * Renders an array of hydrated 2010-2011 Feed/Wall Stories with #EDEFF4 Like & Comment Threads!
 */
function tf_render_feed_stream(array $posts, array $me, string $returnUrl = 'home.php'): void
{
    $myId = (int)$me['id'];

    if (empty($posts)) {
        echo '<div class="fb-card"><div class="fb-card-body fb-muted">No stories in this stream yet. Share an update above!</div></div>';
        return;
    }

    foreach ($posts as $post):
        $pid       = (int)$post['id'];
        $authorId  = (int)$post['author_id'];
        $targetId  = !empty($post['target_user_id']) ? (int)$post['target_user_id'] : 0;
        $groupId   = !empty($post['group_id']) ? (int)$post['group_id'] : 0;
        $canDelete = ($authorId === $myId || $targetId === $myId);
        $comments  = $post['comments'] ?? [];
        $totalCmts = count($comments);
        $collapseCmts = $totalCmts > 2;
    ?>
        <div class="fb-story" id="post-<?= $pid ?>" data-post-id="<?= $pid ?>">
            <div class="fb-story-avatar">
                <a href="profile.php?id=<?= $authorId ?>">
                    <img src="<?= e(tf_avatar_url(['id' => $authorId, 'avatar_path' => $post['author_avatar'] ?? '', 'avatar_theme' => $post['author_theme'] ?? 0])) ?>" alt="">
                </a>
            </div>
            <div class="fb-story-main">
                <div class="fb-story-actor">
                    <a href="profile.php?id=<?= $authorId ?>"><?= e((string)$post['author_name']) ?></a>
                    <?php if ($targetId > 0 && $targetId !== $authorId && !empty($post['target_name'])): ?>
                        <span class="fb-muted">&#9658;</span>
                        <a href="profile.php?id=<?= $targetId ?>"><?= e((string)$post['target_name']) ?></a>
                    <?php elseif ($groupId > 0 && !empty($post['group_name'])): ?>
                        <span class="fb-muted">&#9658;</span>
                        <a href="group.php?id=<?= $groupId ?>"><?= e((string)$post['group_name']) ?></a>
                    <?php endif; ?>
                </div>

                <?php if (trim((string)$post['content']) !== ''): ?>
                    <div class="fb-story-text"><?= tf_format_post_text((string)$post['content']) ?></div>
                <?php endif; ?>

                <?php if ($post['post_type'] === 'photo' && $post['media_path'] !== ''): ?>
                    <div class="fb-attach-photo">
                        <a href="<?= !empty($post['photo_id']) ? 'photos.php?photo=' . (int)$post['photo_id'] : e((string)$post['media_path']) ?>">
                            <img src="<?= e((string)$post['media_path']) ?>" alt="Shared photo">
                        </a>
                    </div>
                <?php elseif (($post['post_type'] === 'link' || $post['post_type'] === 'video') && $post['link_url'] !== ''): ?>
                    <div class="fb-attach-link">
                        <div class="fb-attach-thumb">
                            <a href="<?= e((string)$post['link_url']) ?>">
                                <img src="<?= e($post['link_thumb'] !== '' ? (string)$post['link_thumb'] : 'photo_card.php?theme=2&label=' . urlencode($post['post_type'] === 'video' ? '▶ Video' : 'Shared Link')) ?>" alt="">
                            </a>
                        </div>
                        <div class="fb-attach-meta">
                            <a class="fb-attach-title" href="<?= e((string)$post['link_url']) ?>">
                                <?= $post['post_type'] === 'video' ? '&#9658; ' : '' ?><?= e($post['link_title'] !== '' ? (string)$post['link_title'] : (string)$post['link_url']) ?>
                            </a>
                            <?php if ($post['link_domain'] !== ''): ?>
                                <div class="fb-attach-domain"><?= e((string)$post['link_domain']) ?></div>
                            <?php endif; ?>
                            <?php if ($post['link_description'] !== ''): ?>
                                <div class="fb-attach-desc"><?= e((string)$post['link_description']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Action Meta Bar: "23 minutes ago · Like · Comment" -->
                <div class="fb-story-actions">
                    <span><?= e(tf_time_ago((string)$post['created_at'])) ?></span>
                    &middot;
                    <form action="post_action.php" method="post" class="js-like-form" data-post-id="<?= $pid ?>" style="display:inline;">
                        <?= tf_csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_like">
                        <input type="hidden" name="post_id" value="<?= $pid ?>">
                        <input type="hidden" name="return_url" value="<?= e($returnUrl) ?>">
                        <button type="submit" class="fb-link-action js-like-btn"><?= $post['viewer_liked'] ? 'Unlike' : 'Like' ?></button>
                    </form>
                    &middot;
                    <button type="button" class="fb-link-action js-focus-comment" data-target="cmt-input-<?= $pid ?>">Comment</button>
                    <?php if ($canDelete): ?>
                        &middot;
                        <form action="post_action.php" method="post" data-confirm="Delete this post?" style="display:inline;">
                            <?= tf_csrf_field() ?>
                            <input type="hidden" name="action" value="delete_post">
                            <input type="hidden" name="post_id" value="<?= $pid ?>">
                            <input type="hidden" name="return_url" value="<?= e($returnUrl) ?>">
                            <button type="submit" class="fb-link-action">Delete</button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- #EDEFF4 Like & Comment Stack -->
                <div class="fb-ufi">
                    <div class="fb-ufi-nub"></div>

                    <!-- Likes Summary Row -->
                    <div class="fb-ufi-row js-likes-row" id="likes-row-<?= $pid ?>" style="<?= $post['like_count'] > 0 ? '' : 'display:none;' ?>">
                        <span style="color:#3B5998;">&#128077;</span>
                        <span class="js-likes-text">
                            <?php
                            if ($post['like_count'] > 0) {
                                echo tf_format_likes_sentence($post['likes'], $myId);
                            }
                            ?>
                        </span>
                    </div>

                    <!-- "View all X comments" expander when > 2 comments -->
                    <?php if ($collapseCmts): ?>
                        <div class="fb-ufi-row js-expand-comments" data-post-id="<?= $pid ?>" style="cursor:pointer;">
                            <span style="color:#6D84B4;">&#128172;</span>
                            <a href="#post-<?= $pid ?>" onclick="return false;">View all <?= $totalCmts ?> comments</a>
                        </div>
                    <?php endif; ?>

                    <!-- Comment List -->
                    <div class="js-comments-list" id="comments-list-<?= $pid ?>">
                        <?php foreach ($comments as $idx => $cm):
                            $hidden = ($collapseCmts && $idx < ($totalCmts - 2));
                            $cid    = (int)$cm['id'];
                        ?>
                            <div class="fb-ufi-row fb-comment-item <?= $hidden ? 'js-hidden-cmt-' . $pid : '' ?>"
                                 style="<?= $hidden ? 'display:none;' : '' ?>">
                                <a href="profile.php?id=<?= (int)$cm['author_id'] ?>">
                                    <img src="<?= e(tf_avatar_url(['id' => $cm['author_id'], 'avatar_path' => $cm['author_avatar'], 'avatar_theme' => $cm['author_theme']])) ?>" alt="">
                                </a>
                                <div class="fb-comment-body">
                                    <div>
                                        <a href="profile.php?id=<?= (int)$cm['author_id'] ?>"><strong><?= e((string)$cm['author_name']) ?></strong></a>
                                        <?= e((string)$cm['content']) ?>
                                    </div>
                                    <div class="fb-comment-meta">
                                        <?= e(tf_time_ago((string)$cm['created_at'])) ?>
                                        &middot;
                                        <form action="post_action.php" method="post" style="display:inline;">
                                            <?= tf_csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_comment_like">
                                            <input type="hidden" name="comment_id" value="<?= $cid ?>">
                                            <input type="hidden" name="return_url" value="<?= e($returnUrl) ?>">
                                            <button type="submit" class="fb-link-action" style="font-size:10px;">
                                                <?= !empty($cm['viewer_liked']) ? 'Unlike' : 'Like' ?>
                                            </button>
                                        </form>
                                        <?php if ((int)$cm['like_count'] > 0): ?>
                                            &middot; <span style="color:#3B5998;">&#128077; <?= (int)$cm['like_count'] ?></span>
                                        <?php endif; ?>
                                        <?php if ((int)$cm['author_id'] === $myId || $authorId === $myId): ?>
                                            &middot;
                                            <form action="post_action.php" method="post" style="display:inline;">
                                                <?= tf_csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_comment">
                                                <input type="hidden" name="comment_id" value="<?= $cid ?>">
                                                <input type="hidden" name="return_url" value="<?= e($returnUrl) ?>">
                                                <button type="submit" class="fb-link-action" style="font-size:10px;">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Inline "Write a comment..." Box -->
                    <div class="fb-ufi-row">
                        <form action="post_action.php" method="post" class="js-comment-form" data-post-id="<?= $pid ?>">
                            <?= tf_csrf_field() ?>
                            <input type="hidden" name="action" value="add_comment">
                            <input type="hidden" name="post_id" value="<?= $pid ?>">
                            <input type="hidden" name="return_url" value="<?= e($returnUrl) ?>">
                            <input type="text" name="content" id="cmt-input-<?= $pid ?>" class="fb-comment-input"
                                   placeholder="Write a comment..." maxlength="600" autocomplete="off" required>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php
    endforeach;
}

function tf_format_likes_sentence(array $likes, int $viewerId): string
{
    $count = count($likes);
    if ($count === 0) {
        return '';
    }
    $viewerLiked = false;
    $others = [];
    foreach ($likes as $l) {
        if ((int)$l['user_id'] === $viewerId) {
            $viewerLiked = true;
        } else {
            $others[] = '<a href="profile.php?id=' . (int)$l['user_id'] . '">' . e((string)$l['full_name']) . '</a>';
        }
    }

    if ($viewerLiked && empty($others)) {
        return 'You like this.';
    }
    if ($viewerLiked && count($others) === 1) {
        return 'You and ' . $others[0] . ' like this.';
    }
    if ($viewerLiked) {
        return 'You, ' . $others[0] . ' and ' . (count($others) - 1) . ' other' . (count($others) - 1 === 1 ? '' : 's') . ' like this.';
    }
    if (count($others) === 1) {
        return $others[0] . ' likes this.';
    }
    if (count($others) === 2) {
        return $others[0] . ' and ' . $others[1] . ' like this.';
    }
    return $others[0] . ', ' . $others[1] . ' and ' . (count($others) - 2) . ' other' . (count($others) - 2 === 1 ? '' : 's') . ' like this.';
}
