<?php
declare(strict_types=1);

if (!defined('THEFACEBOOK_INIT')) {
    exit('Direct access not permitted.');
}

define('TF_ROOT_DIR', dirname(__DIR__));
define('TF_UPLOAD_DIR', TF_ROOT_DIR . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'avatars');

/**
 * Lightweight pure-PHP .env loader (no external framework or Composer package needed).
 */
function tf_load_dotenv(string $path): void
{
    if (!is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }
        // Only set from .env if not already overridden by OS/Docker environment variables
        if (getenv($key) === false && !isset($_ENV[$key])) {
            putenv("{$key}={$val}");
            $_ENV[$key] = $val;
        }
    }
}

tf_load_dotenv(TF_ROOT_DIR . DIRECTORY_SEPARATOR . '.env');

function tf_env(string $key, string $default = ''): string
{
    $val = $_ENV[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    return (string)$val;
}

date_default_timezone_set('America/New_York');

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $sessionName = tf_env('SESSION_NAME', 'thefacebook_2004_sid');
    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 7,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
