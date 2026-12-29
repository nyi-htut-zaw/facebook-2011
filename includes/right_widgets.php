<?php
declare(strict_types=1);

if (!defined('THEFACEBOOK_INIT')) {
    exit('Direct access not permitted.');
}

/**
 * Renders the 5 iconic 2010-2011 Right-Sidebar Widgets:
 * 1. Events ("What are you planning?" + Invitations + Upcoming + Birthdays)
 * 2. Find More Friends (6-mugshot strip + Find Friends button)
 * 3. Sponsored / Create an Ad (0.facebook.com + user ads)
 * 4. Requests (friend requests, group invitations, page suggestions, app/game requests)
 * 5. Pokes (Name · Poke Back)
 */
function tf_render_right_widgets(PDO $pdo, array $me, array $counts): void
{
    $myId = (int)$me['id'];

    // 1. Upcoming Events
    $evStmt = $pdo->prepare(
        "SELECT e.id, e.title, e.event_time, e.location, ea.rsvp
         FROM events e
         LEFT JOIN event_attendees ea ON ea.event_id = e.id AND ea.user_id = :u
         WHERE e.event_time >= NOW() - INTERVAL '6 hours'
           AND (ea.rsvp IS NULL OR ea.rsvp <> 'declined')
         ORDER BY e.event_time ASC
         LIMIT 3"
    );
    $evStmt->execute([':u' => $myId]);
    $upcomingEvents = $evStmt->fetchAll();

    // Friends' birthdays (show upcoming birthdays)
    $bdayStmt = $pdo->prepare(
        "SELECT u.id, u.full_name, u.birthday
         FROM friendships f
         JOIN users u ON u.id = CASE WHEN f.requester_id = :u1 THEN f.addressee_id ELSE f.requester_id END
         WHERE (f.requester_id = :u2 OR f.addressee_id = :u3)
           AND f.status = 'accepted'
           AND u.birthday IS NOT NULL
         ORDER BY EXTRACT(MONTH FROM u.birthday) = EXTRACT(MONTH FROM CURRENT_DATE) DESC, u.id ASC
         LIMIT 2"
    );
    $bdayStmt->execute([':u1' => $myId, ':u2' => $myId, ':u3' => $myId]);
    $birthdays = $bdayStmt->fetchAll();

    // 2. People You May Know ("Find More Friends")
    $suggestions = tf_get_friend_suggestions($pdo, $myId, 6);

    // 3. Sponsored Ad
    $adStmt = $pdo->query('SELECT * FROM sponsored_ads ORDER BY id ASC LIMIT 2');
    $ads = $adStmt->fetchAll();

    // 5. Active Pokes
    $pkStmt = $pdo->prepare(
        'SELECT p.id AS poke_id, u.id AS user_id, u.full_name
         FROM pokes p
         JOIN users u ON u.id = p.poker_id
         WHERE p.poked_id = :u AND p.is_active = TRUE
         ORDER BY p.created_at DESC LIMIT 4'
    );
    $pkStmt->execute([':u' => $myId]);
    $pokes = $pkStmt->fetchAll();
    ?>

    <aside class="fb-right-col">
        <!-- 1. EVENTS WIDGET -->
        <div class="fb-widget">
            <div class="fb-widget-hdr">
                <span>Events</span>
                <a href="events.php">See All</a>
            </div>
            <div class="fb-widget-body">
                <form action="events.php" method="post" id="fb-quick-event-form">
                    <?= tf_csrf_field() ?>
                    <input type="hidden" name="action" value="quick_create">
                    <input type="text" name="title" class="fb-plan-input" id="fb-plan-trigger"
                           placeholder="What are you planning?" autocomplete="off" required>
                    <div id="fb-plan-extra" style="display:none; margin-bottom:8px; background:#F7F8FA; border:1px solid #D8DFEA; padding:6px;">
                        <input type="text" name="location" class="fb-plan-input" placeholder="Where? (e.g. Campus Auditorium)">
                        <input type="datetime-local" name="event_time" class="fb-plan-input" value="<?= date('Y-m-d\T18:00', strtotime('+2 days')) ?>">
                        <button type="submit" class="fb-btn-blue" style="width:100%;">Create Event</button>
                    </div>
                </form>

                <?php if ($counts['event_invites'] > 0): ?>
                    <div style="margin-bottom:6px;">
                        <span>📅</span>
                        <a href="events.php"><strong><?= (int)$counts['event_invites'] ?></strong> event invitation<?= $counts['event_invites'] === 1 ? '' : 's' ?></a>
                    </div>
                <?php endif; ?>

                <?php foreach ($upcomingEvents as $ev): ?>
                    <div style="margin-bottom:6px; line-height:1.3;">
                        <div>
                            <span>📆</span>
                            <a href="events.php?id=<?= (int)$ev['id'] ?>"><strong><?= e((string)$ev['title']) ?></strong></a>
                        </div>
                        <div class="fb-muted" style="padding-left:16px; font-size:10px;">
                            <?= e(tf_format_event_time((string)$ev['event_time'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($birthdays)): ?>
                    <div style="margin-top:7px; padding-top:5px; border-top:1px solid #EFEFEF; font-size:10px;">
                        <span>🎁</span> <span class="fb-muted">Birthdays:</span>
                        <?php foreach ($birthdays as $idx => $bd): ?>
                            <?= $idx > 0 ? ', ' : '' ?><a href="profile.php?id=<?= (int)$bd['id'] ?>"><?= e((string)$bd['full_name']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. FIND MORE FRIENDS WIDGET -->
        <div class="fb-widget">
            <div class="fb-widget-hdr">
                <span>Find More Friends</span>
                <a href="find_friends.php">See All</a>
            </div>
            <div class="fb-widget-body">
                <?php if (!empty($suggestions)): ?>
                    <div style="font-weight:bold; color:#3B5998; margin-bottom:4px;">
                        <?= e((string)$me['first_name']) ?>, More Friends Are Waiting
                    </div>
                    <div class="fb-pymk-strip">
                        <?php foreach ($suggestions as $sg): ?>
                            <a href="profile.php?id=<?= (int)$sg['id'] ?>" title="<?= e((string)$sg['full_name']) ?>">
                                <img src="<?= e(tf_avatar_url($sg)) ?>" alt="<?= e((string)$sg['full_name']) ?>">
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <div class="fb-muted" style="font-size:10px; margin-bottom:6px;">
                        Connect with people on Facebook using the friend finder.
                    </div>
                <?php else: ?>
                    <div class="fb-muted" style="font-size:10px; margin-bottom:6px;">
                        Search for classmates and colleagues as new members join.
                    </div>
                <?php endif; ?>
                <a href="find_friends.php" class="fb-btn-gray">Find Friends</a>
            </div>
        </div>

        <!-- 3. SPONSORED / CREATE AN AD WIDGET -->
        <div class="fb-widget">
            <div class="fb-widget-hdr">
                <span>Sponsored</span>
                <a href="ads.php">Create an Ad</a>
            </div>
            <div class="fb-widget-body">
                <?php foreach ($ads as $ad): ?>
                    <div style="margin-bottom:10px;">
                        <a href="<?= e((string)$ad['target_url']) ?>"><strong><?= e((string)$ad['title']) ?></strong></a>
                        <div class="fb-ad-card">
                            <a href="<?= e((string)$ad['target_url']) ?>" class="fb-ad-badge" style="background:<?= e((string)$ad['badge_bg']) ?>; text-decoration:none;">
                                <?= e((string)$ad['badge_text']) ?>
                            </a>
                            <div style="font-size:10px; color:#444; line-height:1.35;">
                                <?= e((string)$ad['body']) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 4. REQUESTS WIDGET -->
        <div class="fb-widget">
            <div class="fb-widget-hdr">
                <span>Requests</span>
                <a href="reqs.php">See All</a>
            </div>
            <div class="fb-widget-body">
                <ul class="fb-req-list">
                    <li><span>👥</span> <a href="reqs.php"><strong><?= (int)$counts['friend_requests'] ?></strong> friend request<?= $counts['friend_requests'] === 1 ? '' : 's' ?></a></li>
                    <li><span>👪</span> <a href="groups.php"><strong><?= (int)$counts['group_invites'] ?></strong> group invitation<?= $counts['group_invites'] === 1 ? '' : 's' ?></a></li>
                    <li><span>📄</span> <a href="pages.php"><strong><?= (int)$counts['page_suggests'] ?></strong> Page suggestion<?= $counts['page_suggests'] === 1 ? '' : 's' ?></a></li>
                    <li><span>🧩</span> <a href="reqs.php#apps"><strong><?= (int)$counts['app_requests'] ?></strong> application request<?= $counts['app_requests'] === 1 ? '' : 's' ?></a></li>
                    <li><span>🎮</span> <a href="reqs.php#games"><strong><?= (int)$counts['game_requests'] ?></strong> game request<?= $counts['game_requests'] === 1 ? '' : 's' ?></a></li>
                </ul>
            </div>
        </div>

        <!-- 5. POKES WIDGET -->
        <div class="fb-widget">
            <div class="fb-widget-hdr">
                <span>Pokes</span>
            </div>
            <div class="fb-widget-body">
                <?php if (empty($pokes)): ?>
                    <div class="fb-muted" style="font-size:10px;">No active pokes right now.</div>
                <?php else: ?>
                    <?php foreach ($pokes as $pk): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:3px 0;">
                            <div>
                                <span>👉</span>
                                <a href="profile.php?id=<?= (int)$pk['user_id'] ?>"><?= e((string)$pk['full_name']) ?></a>
                                &middot;
                                <form action="poke.php" method="post" style="display:inline;">
                                    <?= tf_csrf_field() ?>
                                    <input type="hidden" name="action" value="poke_back">
                                    <input type="hidden" name="poke_id" value="<?= (int)$pk['poke_id'] ?>">
                                    <input type="hidden" name="target_id" value="<?= (int)$pk['user_id'] ?>">
                                    <button type="submit" class="fb-link-action">Poke Back</button>
                                </form>
                            </div>
                            <form action="poke.php" method="post" style="display:inline;">
                                <?= tf_csrf_field() ?>
                                <input type="hidden" name="action" value="dismiss">
                                <input type="hidden" name="poke_id" value="<?= (int)$pk['poke_id'] ?>">
                                <button type="submit" class="fb-link-action" title="Hide poke">&times;</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </aside>
    <?php
}
