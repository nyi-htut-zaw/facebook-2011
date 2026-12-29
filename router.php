<?php
declare(strict_types=1);
/**
 * Router for PHP's built-in development server:
 *   php -S localhost:8080 router.php
 * Enforces the same directory protection rules as .htaccess (blocking direct HTTP
 * access to .env, composer.json, /includes, /sql, and /scripts).
 */

$uriPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$normalized = ltrim(str_replace('\\', '/', $uriPath), '/');

if (
    str_starts_with($normalized, '.') ||
    str_starts_with($normalized, 'includes/') ||
    str_starts_with($normalized, 'sql/') ||
    str_starts_with($normalized, 'scripts/') ||
    in_array($normalized, ['composer.json', 'composer.lock', 'Dockerfile', 'docker-compose.yml', 'router.php'], true)
) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

$fullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
if ($normalized !== '' && is_file($fullPath)) {
    return false; // Let PHP serve static assets & public .php files normally
}

if ($normalized === '' || $normalized === '/') {
    require __DIR__ . '/index.php';
    return true;
}

http_response_code(404);
echo '404 Not Found';
return true;
