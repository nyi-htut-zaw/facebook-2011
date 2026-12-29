<?php
declare(strict_types=1);

if (!defined('THEFACEBOOK_INIT')) {
    exit('Direct access not permitted.');
}

$pdo         = tf_db();
$currentUser = tf_current_user($pdo);
$flashes     = tf_get_flashes();
$docTitle    = isset($pageTitle) && $pageTitle !== '' ? 'Facebook | ' . $pageTitle : 'Facebook';
$activeNav   = $activeNav ?? 'feed';

$counts      = null;
$myGroups    = [];
$chatFriends = [];
$jewelReqs   = [];
$jewelMsgs   = [];
$jewelNotifs = [];

if ($currentUser) {
    $myId   = (int)$currentUser['id'];
    $counts = tf_global_counts($pdo, $myId);

    // Left sidebar groups
    $gStmt = $pdo->prepare(
        "SELECT g.id, g.name, g.icon_key, gm.unread_count
         FROM group_members gm
         JOIN groups g ON g.id = gm.group_id
         WHERE gm.user_id = :u AND gm.role IN ('admin', 'member')
         ORDER BY g.id ASC LIMIT 5"
    );
    $gStmt->execute([':u' => $myId]);
    $myGroups = $gStmt->fetchAll();

    // Friends on Chat mosaic + bottom chat roster
    $chatFriends = tf_get_friends($pdo, $myId, 24);

    // Jewel dropdown previews
    $jrStmt = $pdo->prepare(
        "SELECT f.id AS req_id, u.id AS user_id, u.full_name, u.avatar_path, u.avatar_theme, u.education_college
         FROM friendships f JOIN users u ON u.id = f.requester_id
         WHERE f.addressee_id = :u AND f.status = 'pending'
         ORDER BY f.created_at DESC LIMIT 5"
    );
    $jrStmt->execute([':u' => $myId]);
    $jewelReqs = $jrStmt->fetchAll();

    $jmStmt = $pdo->prepare(
        'SELECT m.id, m.subject, m.body, m.is_read, m.created_at, u.id AS sender_id, u.full_name, u.avatar_path, u.avatar_theme
         FROM messages m JOIN users u ON u.id = m.sender_id
         WHERE m.recipient_id = :u AND m.deleted_by_recipient = FALSE
         ORDER BY m.created_at DESC LIMIT 5'
    );
    $jmStmt->execute([':u' => $myId]);
    $jewelMsgs = $jmStmt->fetchAll();

    $jnStmt = $pdo->prepare(
        'SELECT n.*, u.avatar_path, u.avatar_theme
         FROM notifications n LEFT JOIN users u ON u.id = n.actor_id
         WHERE n.user_id = :u
         ORDER BY n.created_at DESC LIMIT 6'
    );
    $jnStmt->execute([':u' => $myId]);
    $jewelNotifs = $jnStmt->fetchAll();
}

$groupIcons = [
    'laptop' => '💻',
    'music'  => '🎸',
    'grad'   => '🏛️',
    'camera' => '📷',
    'star'   => '⭐',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(tf_csrf_token()) ?>">
    <title><?= e($docTitle) ?></title>
    <link rel="stylesheet" href="assets/css/fb2011.css?v=4">
</head>
<body>
<?php if ($currentUser): ?>
    <!-- ==================== 2010-2011 TOP #3B5998 BLUE BAR ==================== -->
    <header class="fb-topbar">
        <div class="fb-topbar-inner">
            <div class="fb-brand-zone">
                <button type="button" class="fb-mobile-drawer-btn" id="fb-drawer-toggle">☰</button>
                <a href="home.php" class="fb-brand-logo">facebook</a>

                <!-- 3 Iconic Notification Jewels -->
                <div class="fb-jewels">
                    <!-- 1. Friend Requests Jewel -->
                    <div class="fb-jewel-wrap">
                        <button type="button" class="fb-jewel-btn <?= $counts['friend_requests'] > 0 ? 'has-unread' : '' ?>" data-jewel="reqs" title="Friend Requests">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><circle cx="6" cy="5" r="2.6"/><path d="M1.5 13.5c0-2.5 2-4 4.5-4s4.5 1.5 4.5 4z"/><circle cx="11.5" cy="5.5" r="2"/><path d="M9.5 13.5c.2-1.8 1.5-3 3.3-3 1.2 0 2.2.7 2.5 2z"/></svg>
                            <?php if ($counts['friend_requests'] > 0): ?>
                                <span class="fb-jewel-count"><?= (int)$counts['friend_requests'] ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="fb-jewel-dropdown" id="jewel-reqs">
                            <div class="fb-jewel-hdr">
                                <span>Friend Requests</span>
                                <a href="find_friends.php" style="font-weight:normal; font-size:10px;">Find Friends</a>
                            </div>
                            <div class="fb-jewel-list">
                                <?php if (empty($jewelReqs)): ?>
                                    <div style="padding:12px; color:#777; text-align:center;">No new friend requests.</div>
                                <?php else: ?>
                                    <?php foreach ($jewelReqs as $jr): ?>
                                        <div class="fb-jewel-item">
                                            <img src="<?= e(tf_avatar_url(['id' => $jr['user_id'], 'avatar_path' => $jr['avatar_path'], 'avatar_theme' => $jr['avatar_theme']])) ?>" alt="" style="width:40px; height:40px; object-fit:cover;">
                                            <div style="flex:1; min-width:0;">
                                                <a href="profile.php?id=<?= (int)$jr['user_id'] ?>"><strong><?= e((string)$jr['full_name']) ?></strong></a>
                                                <div class="fb-muted" style="font-size:10px;"><?= e((string)$jr['education_college']) ?></div>
                                                <div style="margin-top:4px;">
                                                    <form action="reqs.php" method="post" style="display:inline;">
                                                        <?= tf_csrf_field() ?>
                                                        <input type="hidden" name="req_id" value="<?= (int)$jr['req_id'] ?>">
                                                        <input type="hidden" name="decision" value="accept">
                                                        <button type="submit" class="fb-btn-blue" style="padding:2px 8px;">Confirm</button>
                                                    </form>
                                                    <form action="reqs.php" method="post" style="display:inline;">
                                                        <?= tf_csrf_field() ?>
                                                        <input type="hidden" name="req_id" value="<?= (int)$jr['req_id'] ?>">
                                                        <input type="hidden" name="decision" value="reject">
                                                        <button type="submit" class="fb-btn-gray" style="padding:2px 8px;">Not Now</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="fb-jewel-ftr"><a href="reqs.php">See All Friend Requests</a></div>
                        </div>
                    </div>

                    <!-- 2. Messages Jewel -->
                    <div class="fb-jewel-wrap">
                        <button type="button" class="fb-jewel-btn <?= $counts['unread_messages'] > 0 ? 'has-unread' : '' ?>" data-jewel="msgs" title="Messages">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><path d="M2 3h12v8H6l-3.5 2.8V11H2z"/></svg>
                            <?php if ($counts['unread_messages'] > 0): ?>
                                <span class="fb-jewel-count"><?= (int)$counts['unread_messages'] ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="fb-jewel-dropdown" id="jewel-msgs">
                            <div class="fb-jewel-hdr">
                                <span>Messages</span>
                                <a href="messages.php?box=compose" style="font-weight:normal; font-size:10px;">Send a New Message</a>
                            </div>
                            <div class="fb-jewel-list">
                                <?php if (empty($jewelMsgs)): ?>
                                    <div style="padding:12px; color:#777; text-align:center;">No messages yet.</div>
                                <?php else: ?>
                                    <?php foreach ($jewelMsgs as $jm): ?>
                                        <a href="messages.php?box=read&amp;id=<?= (int)$jm['id'] ?>" class="fb-jewel-item" style="text-decoration:none; color:#333; <?= !(bool)$jm['is_read'] ? 'background:#EEF2FA;' : '' ?>">
                                            <img src="<?= e(tf_avatar_url(['id' => $jm['sender_id'], 'avatar_path' => $jm['avatar_path'], 'avatar_theme' => $jm['avatar_theme']])) ?>" alt="" style="width:38px; height:38px; object-fit:cover;">
                                            <div style="flex:1; min-width:0;">
                                                <div style="color:#3B5998; font-weight:bold;"><?= e((string)$jm['full_name']) ?></div>
                                                <div style="font-weight:<?= !(bool)$jm['is_read'] ? 'bold' : 'normal' ?>;"><?= e(mb_strimwidth((string)$jm['subject'] . ' - ' . (string)$jm['body'], 0, 58, '...')) ?></div>
                                                <div class="fb-muted" style="font-size:10px;"><?= e(tf_time_ago((string)$jm['created_at'])) ?></div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="fb-jewel-ftr"><a href="messages.php">See All Messages</a></div>
                        </div>
                    </div>

                    <!-- 3. Notifications Globe Jewel -->
                    <div class="fb-jewel-wrap">
                        <button type="button" class="fb-jewel-btn <?= $counts['notifications'] > 0 ? 'has-unread' : '' ?>" data-jewel="notifs" title="Notifications">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><path d="M8 1.5a6.5 6.5 0 100 13 6.5 6.5 0 000-13zm0 1.5c1.1 0 2.1.4 2.9 1H8.5v2H6V4.2c.6-.8 1.3-1.2 2-1.2zm-3.5 3h2.5v2.5H4.2A4.9 4.9 0 014.5 6zm.3 4H7v2.8A5 5 0 014.8 10zm4.2 2.9V9.5h2.8a5 5 0 01-2.8 3.4z"/></svg>
                            <?php if ($counts['notifications'] > 0): ?>
                                <span class="fb-jewel-count" id="fb-notif-badge"><?= (int)$counts['notifications'] ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="fb-jewel-dropdown" id="jewel-notifs">
                            <div class="fb-jewel-hdr">
                                <span>Notifications</span>
                                <a href="notifications.php" style="font-weight:normal; font-size:10px;">Mark All Read</a>
                            </div>
                            <div class="fb-jewel-list">
                                <?php if (empty($jewelNotifs)): ?>
                                    <div style="padding:12px; color:#777; text-align:center;">No notifications yet.</div>
                                <?php else: ?>
                                    <?php foreach ($jewelNotifs as $jn): ?>
                                        <a href="<?= e((string)$jn['link_url']) ?>" class="fb-jewel-item" style="text-decoration:none; color:#333; <?= !(bool)$jn['is_read'] ? 'background:#EEF2FA;' : '' ?>">
                                            <img src="<?= e(tf_avatar_url(['id' => (int)($jn['actor_id'] ?? 0), 'avatar_path' => $jn['avatar_path'] ?? '', 'avatar_theme' => $jn['avatar_theme'] ?? 0])) ?>" alt="" style="width:34px; height:34px; object-fit:cover;">
                                            <div style="flex:1; min-width:0;">
                                                <div><?= e((string)$jn['message']) ?></div>
                                                <div class="fb-muted" style="font-size:10px;"><?= e(tf_time_ago((string)$jn['created_at'])) ?></div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="fb-jewel-ftr"><a href="notifications.php">See All Notifications</a></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- White Search Bar -->
            <div class="fb-search-zone">
                <form action="search.php" method="get" class="fb-search-form" autocomplete="off">
                    <input type="text" name="q" id="fb-top-search" class="fb-search-input"
                           value="<?= e((string)($_GET['q'] ?? '')) ?>" placeholder="Search">
                    <button type="submit" class="fb-search-btn" title="Search">🔍</button>
                    <div class="fb-search-suggest" id="fb-search-suggest"></div>
                </form>
            </div>

            <!-- Right Global Links: Home | Profile | Account ▾ -->
            <nav class="fb-topnav-links">
                <a href="home.php" class="fb-topnav-link">Home</a>
                <a href="profile.php?id=<?= (int)$currentUser['id'] ?>" class="fb-topnav-link">Profile</a>
                <div class="fb-account-wrap">
                    <a href="#account" class="fb-topnav-link" id="fb-account-toggle">Account &#9662;</a>
                    <div class="fb-account-menu" id="fb-account-menu">
                        <a href="friends.php">Edit Friends</a>
                        <a href="account.php">Account Settings</a>
                        <a href="privacy.php">Privacy Settings</a>
                        <a href="ads.php">Manage Ads</a>
                        <a href="faq.php">Help Center</a>
                        <div class="fb-account-sep"></div>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <!-- ==================== 3-COLUMN SHELL ==================== -->
    <div class="fb-shell">
        <?php if (empty($hideLeftSidebar)): ?>
        <!-- LEFT SIDEBAR (179px) -->
        <aside class="fb-left-col" id="fb-left-drawer">
            <div class="fb-mini-profile">
                <a href="profile.php?id=<?= (int)$currentUser['id'] ?>">
                    <img src="<?= e(tf_avatar_url($currentUser)) ?>" alt="">
                </a>
                <div>
                    <a href="profile.php?id=<?= (int)$currentUser['id'] ?>" class="fb-mini-name">
                        <?= e((string)$currentUser['first_name']) ?><br><?= e((string)$currentUser['last_name']) ?>
                    </a>
                    <a href="edit_profile.php" class="fb-mini-edit">Edit My Profile</a>
                </div>
            </div>

            <!-- Primary Nav -->
            <ul class="fb-left-nav">
                <li>
                    <a href="home.php" class="fb-left-item <?= $activeNav === 'feed' ? 'is-active' : '' ?>">
                        <span class="fb-left-label"><span class="fb-ico">📰</span> News Feed</span>
                    </a>
                </li>
                <li>
                    <a href="messages.php" class="fb-left-item <?= $activeNav === 'messages' ? 'is-active' : '' ?>">
                        <span class="fb-left-label"><span class="fb-ico">💬</span> Messages</span>
                        <?php if ($counts['unread_messages'] > 0): ?>
                            <span class="fb-pill"><?= (int)$counts['unread_messages'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="events.php" class="fb-left-item <?= $activeNav === 'events' ? 'is-active' : '' ?>">
                        <span class="fb-left-label"><span class="fb-ico">📅</span> Events</span>
                        <?php if ($counts['event_invites'] > 0): ?>
                            <span class="fb-pill"><?= (int)$counts['event_invites'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="photos.php" class="fb-left-item <?= $activeNav === 'photos' ? 'is-active' : '' ?>">
                        <span class="fb-left-label"><span class="fb-ico">🖼️</span> Photos</span>
                    </a>
                </li>
                <li>
                    <a href="friends.php" class="fb-left-item <?= $activeNav === 'friends' ? 'is-active' : '' ?>">
                        <span class="fb-left-label"><span class="fb-ico">👥</span> Friends</span>
                    </a>
                </li>
            </ul>

            <div class="fb-left-divider"></div>

            <!-- Groups List (just like the screenshot!) -->
            <ul class="fb-left-nav">
                <?php foreach ($myGroups as $grp): ?>
                    <li>
                        <a href="group.php?id=<?= (int)$grp['id'] ?>" class="fb-left-item <?= ($activeGroupId ?? 0) === (int)$grp['id'] ? 'is-active' : '' ?>">
                            <span class="fb-left-label">
                                <span class="fb-ico"><?= $groupIcons[$grp['icon_key']] ?? '⭐' ?></span>
                                <?= e((string)$grp['name']) ?>
                            </span>
                            <?php if ((int)$grp['unread_count'] > 0): ?>
                                <span class="fb-pill"><?= (int)$grp['unread_count'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li>
                    <a href="groups.php#create" class="fb-left-item">
                        <span class="fb-left-label"><span class="fb-ico">➕</span> Create Group...</span>
                    </a>
                </li>
                <li>
                    <a href="groups.php" class="fb-left-item <?= $activeNav === 'groups' ? 'is-active' : '' ?>">
                        <span class="fb-left-label" style="padding-left:22px; color:#3B5998;">See All</span>
                        <span class="fb-pill"><?= (int)$counts['total_groups'] ?></span>
                    </a>
                </li>
            </ul>

            <div class="fb-left-divider"></div>

            <!-- Apps / Pages / Game Requests -->
            <ul class="fb-left-nav">
                <li>
                    <a href="pages.php" class="fb-left-item <?= $activeNav === 'pages' ? 'is-active' : '' ?>">
                        <span class="fb-left-label"><span class="fb-ico">📄</span> Pages</span>
                    </a>
                </li>
                <li>
                    <a href="reqs.php#apps" class="fb-left-item <?= $activeNav === 'reqs' ? 'is-active' : '' ?>">
                        <span class="fb-left-label"><span class="fb-ico">🧩</span> App Requests</span>
                        <?php if ($counts['app_requests'] > 0): ?>
                            <span class="fb-pill"><?= (int)$counts['app_requests'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="reqs.php#games" class="fb-left-item">
                        <span class="fb-left-label"><span class="fb-ico">🎲</span> Game Requests</span>
                        <?php if ($counts['game_requests'] > 0): ?>
                            <span class="fb-pill"><?= (int)$counts['game_requests'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="find_friends.php" class="fb-left-item <?= $activeNav === 'find_friends' ? 'is-active' : '' ?>">
                        <span class="fb-left-label"><span class="fb-ico">🔎</span> Find Friends</span>
                    </a>
                </li>
            </ul>

            <!-- Friends on Chat Mosaic Grid! -->
            <div class="fb-chat-mosaic-box">
                <input type="text" id="fb-mosaic-filter" class="fb-chat-filter-input" placeholder="Friends on Chat">
                <?php if (!empty($chatFriends)): ?>
                    <div class="fb-chat-mosaic" id="fb-chat-mosaic">
                        <?php foreach ($chatFriends as $cf): ?>
                            <div class="fb-mosaic-tile js-open-chat"
                                 data-user-id="<?= (int)$cf['id'] ?>"
                                 data-user-name="<?= e((string)$cf['full_name']) ?>"
                                 title="Chat with <?= e((string)$cf['full_name']) ?>">
                                <img src="<?= e(tf_avatar_url($cf)) ?>" alt="<?= e((string)$cf['full_name']) ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="fb-muted" style="font-size:10px; padding:2px 4px;">
                        No friends online yet.
                    </div>
                <?php endif; ?>
            </div>
        </aside>
        <?php endif; ?>

        <!-- CENTER CONTENT COLUMN -->
        <main class="fb-center-col">
            <?php foreach ($flashes as $fl): ?>
                <div class="fb-flash <?= $fl['type'] === 'error' ? 'fb-flash-error' : '' ?>">
                    <?= e((string)$fl['message']) ?>
                </div>
            <?php endforeach; ?>
<?php else: ?>
    <!-- Guest Top #3B5998 Bar (for Forgot Password, About, Help, Terms when logged out) -->
    <header class="fb-topbar">
        <div class="fb-topbar-inner" style="justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:12px;">
                <a href="index.php" class="fb-brand-logo">facebook</a>
                <a href="index.php" class="fb-btn-green" style="padding:2px 10px; font-size:11px; text-decoration:none;">Sign Up</a>
            </div>
            <div>
                <a href="index.php" class="fb-topnav-link">Log In</a>
            </div>
        </div>
    </header>
    <div style="max-width:980px; margin:0 auto; padding:12px;">
        <?php foreach ($flashes as $fl): ?>
            <div class="fb-flash <?= $fl['type'] === 'error' ? 'fb-flash-error' : '' ?>">
                <?= e((string)$fl['message']) ?>
            </div>
        <?php endforeach; ?>
<?php endif; ?>
