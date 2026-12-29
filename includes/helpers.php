<?php
declare(strict_types=1);

if (!defined('THEFACEBOOK_INIT')) {
    exit('Direct access not permitted.');
}

if (!function_exists('mb_strlen')) {
    function mb_strlen(string $string, ?string $encoding = null): int { return strlen($string); }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string {
        return $length === null ? substr($string, $start) : substr($string, $start, $length);
    }
}
if (!function_exists('mb_strimwidth')) {
    function mb_strimwidth(string $string, int $start, int $width, string $trim_marker = '', ?string $encoding = null): string {
        $slice = substr($string, $start);
        if (strlen($slice) <= $width) return $slice;
        $cut = max(0, $width - strlen($trim_marker));
        return substr($slice, 0, $cut) . $trim_marker;
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function tf_redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function tf_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function tf_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function tf_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(tf_csrf_token()) . '">';
}

function tf_verify_csrf(): void
{
    $submitted = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected  = (string)($_SESSION['csrf_token'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            tf_json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
        }
        http_response_code(403);
        exit('Invalid or expired session token. Please refresh the page.');
    }
}

function tf_set_flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function tf_get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * 2010-2011 Relative Timestamp ("23 minutes ago", "2 hours ago", "Yesterday at 4:15pm")
 */
function tf_time_ago(?string $dtStr): string
{
    if ($dtStr === null || trim($dtStr) === '') {
        return '';
    }
    $ts = strtotime($dtStr);
    if ($ts === false) {
        return $dtStr;
    }
    $diff = max(0, time() - $ts);
    if ($diff < 45) {
        return 'about a few seconds ago';
    }
    if ($diff < 3600) {
        $mins = max(1, (int)floor($diff / 60));
        return $mins === 1 ? 'about a minute ago' : $mins . ' minutes ago';
    }
    if ($diff < 86400) {
        $hrs = max(1, (int)floor($diff / 3600));
        return $hrs === 1 ? 'about an hour ago' : $hrs . ' hours ago';
    }
    if ($diff < 172800) {
        return 'Yesterday at ' . date('g:ia', $ts);
    }
    return date('F j \a\t g:ia', $ts);
}

function tf_format_date(?string $dateStr): string
{
    if ($dateStr === null || trim($dateStr) === '') {
        return '';
    }
    $ts = strtotime($dateStr);
    return $ts === false ? $dateStr : date('F j, Y', $ts);
}

function tf_format_event_time(?string $dtStr): string
{
    if ($dtStr === null || trim($dtStr) === '') {
        return '';
    }
    $ts = strtotime($dtStr);
    return $ts === false ? $dtStr : date('l g:ia', $ts);
}

function tf_avatar_url(array $user, string $size = 'square'): string
{
    $path = trim((string)($user['avatar_path'] ?? ''));
    if ($path !== '' && is_file(TF_ROOT_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path))) {
        return $path;
    }
    $uid   = (int)($user['id'] ?? 0);
    $theme = (int)($user['avatar_theme'] ?? ($uid % 24));
    return 'avatar.php?id=' . $uid . '&t=' . $theme . '&size=' . urlencode($size);
}

/**
 * Safely linkifies URLs inside plain-text post bodies (like Shreyak's post in the screenshot).
 */
function tf_format_post_text(string $text): string
{
    $escaped = e($text);
    $linked = (string)preg_replace(
        '~(https?://[^\s<]+)~i',
        '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>',
        $escaped
    );
    return nl2br($linked);
}

function tf_render_csv_search_links(string $text): string
{
    $trimmed = trim($text);
    if ($trimmed === '') {
        return '<span class="fb-muted">None listed</span>';
    }
    $items = array_filter(array_map('trim', explode(',', $trimmed)), static fn($v) => $v !== '');
    $out = [];
    foreach ($items as $it) {
        $out[] = '<a href="search.php?q=' . urlencode($it) . '">' . e($it) . '</a>';
    }
    return implode(', ', $out);
}
