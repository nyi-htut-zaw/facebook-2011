<?php
declare(strict_types=1);

if (!defined('THEFACEBOOK_INIT')) {
    exit('Direct access not permitted.');
}

/**
 * Handle localhost-only PostgreSQL credential setup submission when .env cannot connect yet.
 */
function tf_handle_local_db_setup_post(): void
{
    if (PHP_SAPI === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    if (($_POST['_tf_db_setup'] ?? '') !== '1') {
        return;
    }
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($remote, ['127.0.0.1', '::1'], true) || tf_env('APP_ENV', 'development') !== 'development') {
        return;
    }

    $newHost = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
    $newPort = preg_replace('/[^0-9]/', '', (string)($_POST['db_port'] ?? '5432')) ?: '5432';
    $newName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['db_name'] ?? 'thefacebook')) ?: 'thefacebook';
    $newUser = trim((string)($_POST['db_user'] ?? 'postgres'));
    $newPass = (string)($_POST['db_pass'] ?? '');

    $envFile = TF_ROOT_DIR . DIRECTORY_SEPARATOR . '.env';
    $content = is_readable($envFile) ? (string)file_get_contents($envFile) : '';

    $updates = [
        'DB_HOST' => $newHost,
        'DB_PORT' => $newPort,
        'DB_NAME' => $newName,
        'DB_USER' => $newUser,
        'DB_PASS' => '"' . str_replace('"', '\"', $newPass) . '"',
    ];

    foreach ($updates as $k => $v) {
        if (preg_match('/^' . preg_quote($k, '/') . '=.*/m', $content)) {
            $content = (string)preg_replace('/^' . preg_quote($k, '/') . '=.*/m', $k . '=' . $v, $content);
        } else {
            $content .= PHP_EOL . $k . '=' . $v;
        }
        $rawVal = trim($v, '"');
        putenv("{$k}={$rawVal}");
        $_ENV[$k] = $rawVal;
    }

    file_put_contents($envFile, trim($content) . PHP_EOL);
    header('Location: index.php');
    exit;
}

/**
 * Singleton PostgreSQL PDO connection with automatic 2010-2011 schema migration & seeding.
 */
function tf_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    tf_handle_local_db_setup_post();

    if (!extension_loaded('pdo_pgsql')) {
        tf_render_db_error_page(
            'PHP extension "pdo_pgsql" is not enabled.',
            'Run start.bat (which uses .php-runtime/php.ini) or enable extension=pdo_pgsql in php.ini.'
        );
    }

    $host      = tf_env('DB_HOST', '127.0.0.1');
    $port      = tf_env('DB_PORT', '5432');
    $dbName    = tf_env('DB_NAME', 'thefacebook');
    $user      = tf_env('DB_USER', 'postgres');
    $pass      = tf_env('DB_PASS', 'postgres');
    $adminDb   = tf_env('DB_ADMIN_NAME', 'postgres');
    $bootstrap = strtolower(tf_env('AUTO_BOOTSTRAP_SCHEMA', 'true')) === 'true';
    $autoSeed  = strtolower(tf_env('AUTO_SEED_DEMO_DATA', 'true')) === 'true';

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbName);
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if ($bootstrap && (str_contains($msg, '3D000') || str_contains(strtolower($msg), 'does not exist'))) {
            try {
                $adminDsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $adminDb);
                $adminPdo = new PDO($adminDsn, $user, $pass, $options);
                $safeDbName = preg_replace('/[^a-zA-Z0-9_]/', '', $dbName);
                $adminPdo->exec('CREATE DATABASE "' . $safeDbName . '" ENCODING \'UTF8\'');
                $adminPdo = null;

                $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbName);
                $pdo = new PDO($dsn, $user, $pass, $options);
            } catch (Throwable $createErr) {
                tf_render_db_error_page($createErr->getMessage(), sprintf(
                    'Could not auto-create PostgreSQL database "%s" at %s:%s as user "%s".',
                    $dbName,
                    $host,
                    $port,
                    $user
                ));
            }
        } else {
            tf_render_db_error_page($msg, sprintf(
                'Enter your local PostgreSQL (%s:%s) credentials below to connect.',
                $host,
                $port
            ));
        }
    }

    if ($bootstrap) {
        tf_bootstrap_schema_if_needed($pdo, $autoSeed);
    }

    return $pdo;
}

function tf_bootstrap_schema_if_needed(PDO $pdo, bool $autoSeed): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $metaExists = $pdo->query("SELECT to_regclass('public.schema_meta')")->fetchColumn();
    $version    = null;
    if ($metaExists !== null && $metaExists !== false) {
        $vStmt = $pdo->query("SELECT meta_value FROM schema_meta WHERE meta_key = 'migration_version' LIMIT 1");
        $version = $vStmt ? $vStmt->fetchColumn() : null;
    }

    if ($version !== '2011_clean_v1') {
        $pdo->exec('DROP TABLE IF EXISTS schema_meta, notifications, chat_messages, messages, pokes, sponsored_ads, app_requests, event_attendees, events, comment_likes, post_comments, post_likes, feed_posts, page_likes, pages, group_posts, group_members, groups, photos, albums, wall_posts, invitations, friendships, user_courses, courses, users, schools CASCADE');

        $schemaPath = TF_ROOT_DIR . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'schema.sql';
        $sql = file_get_contents($schemaPath);
        if ($sql === false) {
            throw new RuntimeException('Cannot read sql/schema.sql');
        }
        $pdo->exec($sql);

        require_once TF_ROOT_DIR . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'seed_data.php';
        tf_seed_initial_data($pdo);
    }
}

function tf_render_db_error_page(string $technicalError, string $hint): never
{
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "[PostgreSQL Connection Error] {$technicalError}\nHint: {$hint}\n");
        exit(1);
    }

    http_response_code(500);
    $safeErr  = htmlspecialchars($technicalError, ENT_QUOTES, 'UTF-8');
    $safeHint = htmlspecialchars($hint, ENT_QUOTES, 'UTF-8');
    $curHost  = htmlspecialchars(tf_env('DB_HOST', '127.0.0.1'), ENT_QUOTES, 'UTF-8');
    $curPort  = htmlspecialchars(tf_env('DB_PORT', '5432'), ENT_QUOTES, 'UTF-8');
    $curName  = htmlspecialchars(tf_env('DB_NAME', 'thefacebook'), ENT_QUOTES, 'UTF-8');
    $curUser  = htmlspecialchars(tf_env('DB_USER', 'postgres'), ENT_QUOTES, 'UTF-8');

    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $canQuickSetup = in_array($remote, ['127.0.0.1', '::1'], true) && tf_env('APP_ENV', 'development') === 'development';

    $formHtml = '';
    if ($canQuickSetup) {
        $formHtml = <<<FORM
    <div style="border:1px solid #B7C4DF; background:#F7F9FC; padding:12px; margin:12px 0;">
      <div style="font-weight:bold; color:#3B5998; margin-bottom:8px;">Quick Local PostgreSQL Setup</div>
      <form method="post" action="index.php">
        <input type="hidden" name="_tf_db_setup" value="1">
        <table style="border-collapse:collapse; font-size:11px;">
          <tr><td style="padding:3px 8px 3px 0; width:130px;">Host:</td><td><input type="text" name="db_host" value="{$curHost}" required></td></tr>
          <tr><td style="padding:3px 8px 3px 0;">Port:</td><td><input type="text" name="db_port" value="{$curPort}" required></td></tr>
          <tr><td style="padding:3px 8px 3px 0;">Database:</td><td><input type="text" name="db_name" value="{$curName}" required></td></tr>
          <tr><td style="padding:3px 8px 3px 0;">Username:</td><td><input type="text" name="db_user" value="{$curUser}" required></td></tr>
          <tr><td style="padding:3px 8px 3px 0;"><strong>Password:</strong></td><td><input type="password" name="db_pass" placeholder="PostgreSQL password" autofocus></td></tr>
          <tr><td></td><td style="padding-top:8px;"><button type="submit" style="padding:4px 12px; background:#3B5998; color:#FFF; border:1px solid #1D2E53; cursor:pointer;">Connect &amp; Initialize Database</button></td></tr>
        </table>
      </form>
    </div>
FORM;
    }

    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>facebook | PostgreSQL Configuration</title>
<style>
body { font-family: "Lucida Grande", Tahoma, Verdana, Arial, sans-serif; font-size: 11px; background: #EDEFF4; color: #1D2A5B; margin: 0; padding: 20px; }
.wrap { width: 100%; max-width: 680px; margin: 0 auto; border: 1px solid #B3B3B3; background: #FFF; box-sizing: border-box; }
.hdr { background: #3B5998; color: #FFF; padding: 10px 14px; font-size: 20px; font-weight: bold; letter-spacing: -0.5px; }
.box { padding: 14px; line-height: 1.6; color: #333; }
pre { background: #F7F7F7; border: 1px solid #CCC; padding: 8px; overflow-x: auto; }
input { padding: 4px 6px; border: 1px solid #BDC7D8; max-width: 100%; }
</style>
</head>
<body>
<div class="wrap">
  <div class="hdr">facebook</div>
  <div class="box">
    <p><strong>PostgreSQL Connection Required:</strong> {$safeHint}</p>
    {$formHtml}
    <pre>{$safeErr}</pre>
  </div>
</div>
</body>
</html>
HTML;
    exit;
}
