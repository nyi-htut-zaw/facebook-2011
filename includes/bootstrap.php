<?php
declare(strict_types=1);

/**
 * Single entry bootstrap included at the top of every .php page.
 */
define('THEFACEBOOK_INIT', true);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/social.php';
