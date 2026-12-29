<?php
declare(strict_types=1);

$theme = (int)($_GET['theme'] ?? 1);
$label = trim((string)($_GET['label'] ?? 'Album Photo'));
$safeLabel = htmlspecialchars(substr($label, 0, 32), ENT_QUOTES, 'UTF-8');

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');

// Theme 6 = Dark "Top Friends / Best Friends Stats" thumbnail (just like post #3 in the screenshot!)
if ($theme === 6) {
    echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="130" height="98" viewBox="0 0 130 98">
  <rect width="130" height="98" fill="#0B1017" stroke="#333" stroke-width="2"/>
  <text x="65" y="13" text-anchor="middle" font-family="Tahoma, sans-serif" font-size="8" font-weight="bold" fill="#8CC6FF">My Best Friends</text>
  <g fill="#D6E4FF" font-family="Tahoma, sans-serif" font-size="6.5">
    <rect x="8" y="20" width="8" height="8" fill="#D6823A"/><text x="20" y="27">1. Dhiman D.</text>
    <rect x="8" y="32" width="8" height="8" fill="#388E76"/><text x="20" y="39">2. Ratul G.</text>
    <rect x="8" y="44" width="8" height="8" fill="#6D83AB"/><text x="20" y="51">3. Biswarup</text>
    <rect x="8" y="56" width="8" height="8" fill="#C2556E"/><text x="20" y="63">4. Ayantan</text>
    <rect x="8" y="68" width="8" height="8" fill="#5C9658"/><text x="20" y="75">5. Rasti C.</text>
    <rect x="70" y="20" width="8" height="8" fill="#E08834"/><text x="82" y="27">6. Tuhin S.</text>
    <rect x="70" y="32" width="8" height="8" fill="#835EB3"/><text x="82" y="39">7. Ananya</text>
    <rect x="70" y="44" width="8" height="8" fill="#3B8BB5"/><text x="82" y="51">8. Rohan D.</text>
  </g>
  <rect x="6" y="83" width="118" height="10" fill="#1B2A4A"/>
  <text x="65" y="90" text-anchor="middle" font-family="Tahoma, sans-serif" font-size="6.5" fill="#BFD4FF">{$safeLabel}</text>
</svg>
SVG;
    exit;
}

$scenes = [
    1 => ['#1D2B53', '#7E2553', '#FF004D', '#FAEF5D'],
    2 => ['#0F2027', '#203A43', '#2C5364', '#76E5FC'],
    3 => ['#3E1F0D', '#8C4A19', '#E09F3E', '#FFF3B0'],
    4 => ['#132A13', '#31572C', '#4F772D', '#ECF39E'],
    5 => ['#2B193D', '#483D6B', '#C86D51', '#FFD28F'],
];
$c = $scenes[$theme] ?? $scenes[1];

echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="380" height="240" viewBox="0 0 380 240">
  <defs>
    <linearGradient id="sky" x1="0%" y1="0%" x2="0%" y2="100%">
      <stop offset="0%" stop-color="{$c[0]}"/>
      <stop offset="60%" stop-color="{$c[1]}"/>
      <stop offset="100%" stop-color="{$c[2]}"/>
    </linearGradient>
  </defs>
  <rect width="380" height="240" fill="url(#sky)"/>
  <circle cx="295" cy="68" r="28" fill="{$c[3]}" opacity="0.82"/>
  <polygon points="0,240 0,165 85,125 165,172 255,118 330,158 380,138 380,240" fill="#0E131F" opacity="0.65"/>
  <rect x="0" y="204" width="380" height="36" fill="#000000" opacity="0.48"/>
  <text x="14" y="226" font-family="Lucida Grande, Tahoma, sans-serif" font-size="13" font-weight="bold" fill="#FFFFFF">{$safeLabel}</text>
</svg>
SVG;
