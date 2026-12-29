<?php
declare(strict_types=1);
/**
 * Initial Baseline Migration Data for PostgreSQL (Zero Demo Users)
 * Only inserts essential system-level defaults; all user accounts are created
 * organically via Sign Up on index.php.
 */

if (!defined('THEFACEBOOK_INIT')) {
    define('THEFACEBOOK_INIT', true);
    require_once __DIR__ . '/../includes/config.php';
    require_once __DIR__ . '/../includes/db.php';
}

function tf_seed_initial_data(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        // Essential system-level default Sponsored slot card (no user account dependency)
        $adCount = (int)$pdo->query('SELECT COUNT(*) FROM sponsored_ads')->fetchColumn();
        if ($adCount === 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO sponsored_ads (creator_id, title, target_url, badge_text, badge_bg, body)
                 VALUES (NULL, :t, :u, :bt, :bg, :b)'
            );
            $stmt->execute([
                ':t'  => '0.facebook.com',
                ':u'  => 'home.php',
                ':bt' => '0.facebook',
                ':bg' => '#3B5998',
                ':b'  => 'Fast, lightweight mobile access without image data charges.',
            ]);
        }

        // Record clean schema migration version so user-created accounts persist permanently
        $metaStmt = $pdo->prepare(
            "INSERT INTO schema_meta (meta_key, meta_value, updated_at)
             VALUES ('migration_version', '2011_clean_v1', NOW())
             ON CONFLICT (meta_key) DO UPDATE SET meta_value = EXCLUDED.meta_value, updated_at = NOW()"
        );
        $metaStmt->execute();

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// Backwards-compatible alias
function tf_seed_demo_data(PDO $pdo): void
{
    tf_seed_initial_data($pdo);
}
