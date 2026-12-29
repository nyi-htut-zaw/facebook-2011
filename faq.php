<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = tf_db();
$me  = tf_current_user($pdo);

$pageTitle = 'Help Center';
require __DIR__ . '/includes/header.php';
?>
<div class="fb-card">
    <div class="fb-card-hdr">Help Center &amp; Tips</div>
    <div class="fb-card-body" style="line-height:1.6;">
        <p><strong>How do I chat live with friends?</strong><br>Click any friend thumbnail in the bottom-left <em>Friends on Chat</em> mosaic or open the bottom-right <em>Chat</em> bar.</p>
        <p><strong>How do Top News and Most Recent differ?</strong><br><em>Top News</em> ranks stories by total likes and comment conversations, while <em>Most Recent</em> shows updates in strict chronological order.</p>
        <p><strong>How do I share Photos, Links, or Videos?</strong><br>Click <em>Photo</em>, <em>Link</em>, or <em>Video</em> above the <em>"What's on your mind?"</em> publisher box on News Feed or any Wall.</p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
