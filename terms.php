<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = tf_db();
$me  = tf_current_user($pdo);

$pageTitle = 'Terms';
require __DIR__ . '/includes/header.php';
?>
<div class="fb-card">
    <div class="fb-card-hdr">Statement of Rights and Responsibilities (Educational Edition)</div>
    <div class="fb-card-body" style="line-height:1.6;">
        This local web application is an educational software engineering recreation of the 2010–2011 social network architecture powered by PHP and PostgreSQL. You control your content and visibility settings from <a href="privacy.php">Privacy Settings</a>.
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
