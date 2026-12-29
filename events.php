<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/right_widgets.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'quick_create' || $action === 'create') {
        $title = trim((string)($_POST['title'] ?? ''));
        $loc   = trim((string)($_POST['location'] ?? 'Campus Grounds'));
        $time  = trim((string)($_POST['event_time'] ?? ''));
        $desc  = trim((string)($_POST['description'] ?? ''));

        if ($title !== '') {
            $ts = strtotime($time);
            $isoTime = $ts !== false ? date('Y-m-d H:i:sP', $ts) : date('Y-m-d H:i:sP', strtotime('+2 days 18:00'));

            $ins = $pdo->prepare(
                'INSERT INTO events (creator_id, title, location, event_time, description)
                 VALUES (:c, :t, :l, :et, :d) RETURNING id'
            );
            $ins->execute([
                ':c'  => $myId,
                ':t'  => mb_substr($title, 0, 180),
                ':l'  => mb_substr($loc, 0, 160),
                ':et' => $isoTime,
                ':d'  => $desc,
            ]);
            $evId = (int)$ins->fetchColumn();

            $pdo->prepare("INSERT INTO event_attendees (event_id, user_id, rsvp) VALUES (:e, :u, 'attending')")
                ->execute([':e' => $evId, ':u' => $myId]);

            tf_set_flash('success', 'Event "' . $title . '" created!');
            tf_redirect('events.php?id=' . $evId);
        }
    }

    if ($action === 'rsvp') {
        $evId = (int)($_POST['event_id'] ?? 0);
        $rsvp = (string)($_POST['rsvp'] ?? 'attending');
        if ($evId > 0 && in_array($rsvp, ['attending', 'maybe', 'declined'], true)) {
            $pdo->prepare(
                'INSERT INTO event_attendees (event_id, user_id, rsvp, updated_at)
                 VALUES (:e, :u, :r, NOW())
                 ON CONFLICT (event_id, user_id) DO UPDATE SET rsvp = EXCLUDED.rsvp, updated_at = NOW()'
            )->execute([':e' => $evId, ':u' => $myId, ':r' => $rsvp]);
            tf_set_flash('success', 'Your RSVP has been updated to: ' . ucfirst($rsvp) . '.');
            tf_redirect('events.php?id=' . $evId);
        }
    }
}

$selectedId = (int)($_GET['id'] ?? 0);
$selectedEvent = null;
$attendees = [];
if ($selectedId > 0) {
    $st = $pdo->prepare(
        'SELECT e.*, u.full_name AS host_name,
                (SELECT rsvp FROM event_attendees ea WHERE ea.event_id = e.id AND ea.user_id = :me) AS my_rsvp
         FROM events e JOIN users u ON u.id = e.creator_id WHERE e.id = :id'
    );
    $st->execute([':me' => $myId, ':id' => $selectedId]);
    $selectedEvent = $st->fetch() ?: null;

    if ($selectedEvent) {
        $atStmt = $pdo->prepare(
            'SELECT ea.rsvp, u.id, u.full_name, u.avatar_path, u.avatar_theme
             FROM event_attendees ea JOIN users u ON u.id = ea.user_id
             WHERE ea.event_id = :e ORDER BY ea.rsvp ASC, u.full_name ASC'
        );
        $atStmt->execute([':e' => $selectedId]);
        $attendees = $atStmt->fetchAll();
    }
}

$allStmt = $pdo->prepare(
    'SELECT e.*, u.full_name AS host_name,
            (SELECT rsvp FROM event_attendees ea WHERE ea.event_id = e.id AND ea.user_id = :me) AS my_rsvp,
            (SELECT COUNT(*) FROM event_attendees ea2 WHERE ea2.event_id = e.id AND ea2.rsvp = \'attending\') AS going_count
     FROM events e JOIN users u ON u.id = e.creator_id
     ORDER BY e.event_time ASC'
);
$allStmt->execute([':me' => $myId]);
$events = $allStmt->fetchAll();

$pageTitle        = 'Events';
$activeNav        = 'events';
$showRightWidgets = true;

require __DIR__ . '/includes/header.php';
?>

<div class="fb-feed-header">
    <div class="fb-feed-title"><span>📅</span> <span>Events</span></div>
    <a href="events.php#create" class="fb-btn-blue">+ Create an Event</a>
</div>

<?php if ($selectedEvent): ?>
<div class="fb-card">
    <div class="fb-card-hdr" style="background:<?= e((string)$selectedEvent['cover_color']) ?>; color:#FFF;">
        <span><?= e((string)$selectedEvent['title']) ?></span>
        <a href="events.php" style="color:#D8DFEA; font-size:11px;">&laquo; All Events</a>
    </div>
    <div class="fb-card-body">
        <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
            <div>
                <div><strong>Time:</strong> <?= e(date('l, F j, Y \a\t g:ia', strtotime((string)$selectedEvent['event_time']))) ?></div>
                <div><strong>Location:</strong> <?= e((string)$selectedEvent['location']) ?></div>
                <div><strong>Created By:</strong> <a href="profile.php?id=<?= (int)$selectedEvent['creator_id'] ?>"><?= e((string)$selectedEvent['host_name']) ?></a></div>
            </div>
            <div>
                <form action="events.php?id=<?= (int)$selectedEvent['id'] ?>" method="post" style="display:flex; gap:5px; flex-wrap:wrap;">
                    <?= tf_csrf_field() ?>
                    <input type="hidden" name="action" value="rsvp">
                    <input type="hidden" name="event_id" value="<?= (int)$selectedEvent['id'] ?>">
                    <button type="submit" name="rsvp" value="attending" class="<?= $selectedEvent['my_rsvp'] === 'attending' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">I'm Attending</button>
                    <button type="submit" name="rsvp" value="maybe" class="<?= $selectedEvent['my_rsvp'] === 'maybe' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">Maybe</button>
                    <button type="submit" name="rsvp" value="declined" class="<?= $selectedEvent['my_rsvp'] === 'declined' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">No</button>
                </form>
            </div>
        </div>
        <?php if ($selectedEvent['description'] !== ''): ?>
            <p style="border-top:1px solid #EEE; padding-top:8px;"><?= nl2br(e((string)$selectedEvent['description'])) ?></p>
        <?php endif; ?>

        <div style="border-top:1px solid #EEE; padding-top:8px;">
            <strong>Guest List (<?= count($attendees) ?>):</strong>
            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:6px;">
                <?php foreach ($attendees as $at): ?>
                    <a href="profile.php?id=<?= (int)$at['id'] ?>" style="display:inline-flex; align-items:center; gap:5px; border:1px solid #E5E5E5; padding:3px 6px;">
                        <img src="<?= e(tf_avatar_url($at)) ?>" alt="" style="width:24px; height:24px; object-fit:cover;">
                        <span><?= e((string)$at['full_name']) ?> <span class="fb-muted">(<?= e((string)$at['rsvp']) ?>)</span></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="fb-card">
    <div class="fb-card-hdr">Upcoming Events &amp; Invitations (<?= count($events) ?>)</div>
    <div class="fb-card-body">
        <?php foreach ($events as $ev): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:8px 0; border-bottom:1px solid #EEE;">
                <div>
                    <a href="events.php?id=<?= (int)$ev['id'] ?>" style="font-size:12px;"><strong><?= e((string)$ev['title']) ?></strong></a>
                    <div class="fb-muted">
                        <?= e(date('l, M j \a\t g:ia', strtotime((string)$ev['event_time']))) ?> &middot;
                        <?= e((string)$ev['location']) ?> &middot;
                        <?= (int)$ev['going_count'] ?> attending
                    </div>
                </div>
                <form action="events.php" method="post" style="display:flex; gap:4px;">
                    <?= tf_csrf_field() ?>
                    <input type="hidden" name="action" value="rsvp">
                    <input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                    <button type="submit" name="rsvp" value="attending" class="<?= $ev['my_rsvp'] === 'attending' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">Attending</button>
                    <button type="submit" name="rsvp" value="maybe" class="<?= $ev['my_rsvp'] === 'maybe' ? 'fb-btn-blue' : 'fb-btn-gray' ?>">Maybe</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="fb-card" id="create">
    <div class="fb-card-hdr">Create a New Event</div>
    <div class="fb-card-body">
        <form action="events.php" method="post">
            <?= tf_csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <table class="fb-form-table">
                <tr><td class="fb-lbl">What are you planning?</td><td><input type="text" name="title" class="fb-input" required></td></tr>
                <tr><td class="fb-lbl">Where?</td><td><input type="text" name="location" class="fb-input" placeholder="e.g. College Street Coffee House"></td></tr>
                <tr><td class="fb-lbl">When?</td><td><input type="datetime-local" name="event_time" class="fb-input" value="<?= date('Y-m-d\T18:00', strtotime('+3 days')) ?>" required></td></tr>
                <tr><td class="fb-lbl">More Info:</td><td><textarea name="description" rows="3" class="fb-input" style="width:100%;"></textarea></td></tr>
                <tr><td></td><td><button type="submit" class="fb-btn-blue">Create Event</button></td></tr>
            </table>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
