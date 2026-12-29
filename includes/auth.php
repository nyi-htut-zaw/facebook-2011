<?php
declare(strict_types=1);

if (!defined('THEFACEBOOK_INIT')) {
    exit('Direct access not permitted.');
}

function tf_current_user(PDO $pdo, bool $refresh = false): ?array
{
    static $cached = false;
    if ($cached !== false && !$refresh) {
        return $cached;
    }

    $uid = (int)($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        $cached = null;
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
    $stmt->execute([':id' => $uid]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        $cached = null;
        return null;
    }

    $now = time();
    if (($now - (int)($_SESSION['last_heartbeat'] ?? 0)) >= 90) {
        $pdo->prepare('UPDATE users SET last_active = NOW() WHERE id = :id')->execute([':id' => $uid]);
        $_SESSION['last_heartbeat'] = $now;
    }

    $cached = $user;
    return $user;
}

function tf_require_login(PDO $pdo): array
{
    $user = tf_current_user($pdo);
    if ($user === null) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            tf_json(['ok' => false, 'error' => 'Authentication required'], 401);
        }
        tf_redirect('index.php');
    }
    return $user;
}

function tf_login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['last_heartbeat'] = 0;
}

function tf_logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
}
