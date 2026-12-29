<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$id    = max(0, (int)($_GET['id'] ?? 0));
$theme = isset($_GET['t']) ? (int)$_GET['t'] : ($id % 24);
$size  = (string)($_GET['size'] ?? 'square');

$initials = 'FB';
if ($id > 0) {
    try {
        $pdo = tf_db();
        $st = $pdo->prepare('SELECT first_name, last_name, avatar_theme FROM users WHERE id = :id');
        $st->execute([':id' => $id]);
        if ($r = $st->fetch()) {
            $initials = strtoupper(substr((string)$r['first_name'], 0, 1) . substr((string)$r['last_name'], 0, 1));
            if (!isset($_GET['t'])) {
                $theme = (int)$r['avatar_theme'];
            }
        }
    } catch (Throwable) {
    }
}

// 24 distinct photo-toned palettes so the "Friends on Chat" mosaic looks vibrant and lifelike!
$palettes = [
    ['#1F1F1F', '#4A4A4A', '#DCDCDC', '#111111'], // 0: High-contrast B&W (like Dev in screenshot!)
    ['#1B2838', '#3A5A78', '#E4ECF2', '#223344'],
    ['#5A2D18', '#A65632', '#F7DFC8', '#3D1D0E'],
    ['#1E4D40', '#388E76', '#DDF5EE', '#12352B'],
    ['#3B4C6B', '#6D83AB', '#EBF0FA', '#26334A'],
    ['#8C4A19', '#D6823A', '#FFF0DB', '#5E2F0B'],
    ['#2A3F54', '#507294', '#E0ECF7', '#1B2A38'],
    ['#5B2C56', '#9B5293', '#F9E3F7', '#3B1A37'],
    ['#2D522B', '#5C9658', '#E2F5E1', '#1B361A'],
    ['#6B3A2A', '#B56B52', '#FCE8E1', '#452217'],
    ['#1E5470', '#3B8BB5', '#DFF3FC', '#12364A'],
    ['#752A3C', '#C2556E', '#FCE3E9', '#4D1825'],
    ['#3E4A26', '#768A4B', '#EEF5DF', '#273016'],
    ['#8F5219', '#E08834', '#FFF1E0', '#5C320A'],
    ['#252932', '#4D5566', '#E5E8EE', '#161920'],
    ['#4E356E', '#835EB3', '#EFE8FA', '#301F47'],
    ['#195959', '#359999', '#DDF7F7', '#0E3838'],
    ['#783E18', '#C4713B', '#FCEBDD', '#4D250B'],
    ['#283D66', '#4E6FA8', '#E3ECFA', '#182642'],
    ['#6E2B4E', '#B55387', '#FAE3EF', '#471931'],
    ['#384D3B', '#688C6D', '#E4F0E6', '#213023'],
    ['#9C451C', '#E8733C', '#FFEBE0', '#63290D'],
    ['#2E3B4E', '#5A708F', '#E6ECF5', '#1B2430'],
    ['#543828', '#8F634A', '#F5E8E0', '#362217'],
];
$p = $palettes[abs($theme) % count($palettes)];

$w = $size === 'profile' ? 180 : 80;
$h = $size === 'profile' ? 210 : 80;

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');

$safeInit = htmlspecialchars($initials, ENT_QUOTES, 'UTF-8');

if ($size === 'profile') {
    echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="180" height="210" viewBox="0 0 180 210">
  <defs>
    <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$p[1]}"/>
      <stop offset="100%" stop-color="{$p[0]}"/>
    </linearGradient>
  </defs>
  <rect width="180" height="210" fill="url(#bg)"/>
  <circle cx="135" cy="35" r="52" fill="#FFFFFF" opacity="0.08"/>
  <circle cx="90" cy="78" r="34" fill="{$p[2]}"/>
  <path d="M26 198 C28 136, 152 136, 154 198 Z" fill="{$p[2]}"/>
  <text x="90" y="86" text-anchor="middle" font-family="Lucida Grande, Tahoma, sans-serif" font-size="22" font-weight="bold" fill="{$p[3]}">{$safeInit}</text>
</svg>
SVG;
    exit;
}

echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80">
  <defs>
    <linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$p[1]}"/>
      <stop offset="100%" stop-color="{$p[0]}"/>
    </linearGradient>
  </defs>
  <rect width="80" height="80" fill="url(#g)"/>
  <circle cx="60" cy="18" r="24" fill="#FFFFFF" opacity="0.1"/>
  <circle cx="40" cy="30" r="15" fill="{$p[2]}"/>
  <path d="M12 78 C14 52, 66 52, 68 78 Z" fill="{$p[2]}"/>
  <text x="40" y="35" text-anchor="middle" font-family="Lucida Grande, Tahoma, sans-serif" font-size="11" font-weight="bold" fill="{$p[3]}">{$safeInit}</text>
</svg>
SVG;
