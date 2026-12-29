<?php
declare(strict_types=1);
/**
 * CLI Database Migration Utility:
 *   .\setup_db.bat           -> Ensure schema & baseline system data exist
 *   .\setup_db.bat --reset   -> Drop & recreate clean schema (zero pre-seeded users)
 */

define('THEFACEBOOK_INIT', true);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../sql/seed_data.php';

$reset = in_array('--reset', $argv ?? [], true);
$pdo   = tf_db();

if ($reset) {
    fwrite(STDOUT, "Dropping existing tables...\n");
    $pdo->exec('DROP TABLE IF EXISTS schema_meta, notifications, chat_messages, messages, pokes, sponsored_ads, app_requests, event_attendees, events, comment_likes, post_comments, post_likes, feed_posts, page_likes, pages, group_posts, group_members, groups, photos, albums, wall_posts, invitations, friendships, user_courses, courses, users, schools CASCADE');
}

fwrite(STDOUT, "Applying 2010-2011 sql/schema.sql...\n");
$schemaSql = file_get_contents(__DIR__ . '/../sql/schema.sql');
if ($schemaSql === false) {
    fwrite(STDERR, "Failed to read sql/schema.sql\n");
    exit(1);
}
$pdo->exec($schemaSql);

fwrite(STDOUT, "Inserting essential baseline system metadata (no demo users)...\n");
tf_seed_initial_data($pdo);

fwrite(STDOUT, "Done! Clean PostgreSQL schema is ready. Open http://localhost:8080 to sign up your first user.\n");
