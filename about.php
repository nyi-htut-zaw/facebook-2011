<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = tf_db();
$me  = tf_current_user($pdo);

$pageTitle = 'About';
require __DIR__ . '/includes/header.php';
?>
<div class="fb-card">
    <div class="fb-card-hdr">About This 2010–2011 Classic Edition</div>
    <div class="fb-card-body" style="line-height:1.6;">
        <p style="margin-top:0;">
            This project is a full-stack recreation of the iconic <strong>2010–2011 3-Column Facebook</strong> experience,
            built using classic server-rendered <strong>PHP 8</strong>, plain <strong>HTML/CSS + Vanilla JS/AJAX</strong>,
            and a 16-table <strong>PostgreSQL</strong> relational database.
        </p>
        <ul>
            <li><strong>News Feed (`Top News` &middot; `Most Recent`):</strong> Multi-mode publisher (`Status`, `Photo`, `Link`, `Video`) and `#EDEFF4` Like/Comment threads.</li>
            <li><strong>Top Notification Jewels &amp; Live Search:</strong> Friend Requests, Messages, and Notifications popovers plus instant AJAX search autocomplete.</li>
            <li><strong>Friends on Chat Mosaic &amp; Live Bottom-Right Chat Bar:</strong> Real-time 1-on-1 chat backed by PostgreSQL polling.</li>
            <li><strong>Events, Groups, Pages, Photos, Pokes &amp; Sponsored Cards:</strong> Complete social ecosystem.</li>
        </ul>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
