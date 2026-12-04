<?php
declare(strict_types=1);

/**
 * Consistent inline SVG icon helpers (Lucide-style 24x24 stroke icons, zero emojis).
 */

function svg_icon(string $name, string $class = 'icon', string $label = ''): string
{
    $paths = [
        'waves' => '<path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/>',
        'compass' => '<circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
        'plus-circle' => '<circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/>',
        'bar-chart' => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
        'wind' => '<path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/><path d="M9.6 4.6A2 2 0 1 1 11 8H2"/><path d="M12.6 19.4A2 2 0 1 0 14 16H2"/>',
        'thermometer' => '<path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'map-pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'shield-check' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/>',
        'alert-triangle' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'check-circle' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'anchor' => '<circle cx="12" cy="5" r="3"/><line x1="12" x2="12" y1="22" y2="8"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/>',
        'droplet' => '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
        'filter' => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'log-in' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/>',
        'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'refresh' => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M3 21v-5h5"/>',
    ];

    $body = $paths[$name] ?? $paths['waves'];
    $safeClass = htmlspecialchars($class, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    if ($label !== '') {
        $safeLabel = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $aria = 'role="img" aria-label="' . $safeLabel . '"';
    } else {
        $aria = 'aria-hidden="true" focusable="false"';
    }

    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="%s" %s>%s</svg>',
        $safeClass,
        $aria,
        $body
    );
}

/**
 * Seamless periodic wave path (cubic curves) spanning $width user units,
 * closed down to $height. The pattern repeats every $period units, so a
 * translateX of -1440 loops without a visible seam.
 */
function wave_path(float $base, float $amp, float $period, float $width = 2880, float $height = 80): string
{
    $q = $period / 4;
    $d = sprintf('M0 %.1f C%.1f %.1f %.1f %.1f %.1f %.1f', $base, $q, $base - $amp, 3 * $q, $base + $amp, $period, $base);
    for ($x = $period; $x < $width; $x += $period) {
        $d .= sprintf(' S%.1f %.1f %.1f %.1f', $x + 3 * $q, $base + $amp, $x + $period, $base);
    }
    return $d . sprintf(' L%.1f %.1f L0 %.1f Z', $width, $height, $height);
}

/**
 * Layered ocean edge drawn by PHP: two drifting swells behind a still front wave.
 * 'down' = deep water above, page below. 'up' = page above, sea floor (footer) below.
 * Motion is pure CSS and switched off for prefers-reduced-motion.
 */
function svg_wave_edge(string $variant = 'down'): string
{
    $variant = $variant === 'up' ? 'up' : 'down';
    return '<svg class="wave-edge wave-edge--' . $variant . '" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
        . '<path class="w-back" d="' . wave_path(28, 16, 720) . '"/>'
        . '<path class="w-mid" d="' . wave_path(44, 13, 480) . '"/>'
        . '<path class="w-front" d="' . wave_path(60, 10, 360) . '"/>'
        . '</svg>';
}

/**
 * Bathymetric contour lines (decorative): one irregular loop drawn at several depths.
 */
function svg_contours(): string
{
    $loop = 'M0 -100C56 -98 104 -54 98 4C92 62 46 104 -10 99C-68 94 -105 44 -97 -11C-89 -64 -52 -102 0 -100Z';
    $rings = '';
    foreach ([0.3, 0.55, 0.8, 1.05, 1.3, 1.55, 1.8, 2.05, 2.3] as $i => $s) {
        $rings .= sprintf('<path d="%s" transform="rotate(%d) scale(%.2f %.2f)"/>', $loop, $i * 7, $s * 1.15, $s);
    }
    return '<svg class="contours" viewBox="-300 -260 600 520" aria-hidden="true" focusable="false"><g>' . $rings . '</g></svg>';
}
