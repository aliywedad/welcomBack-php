<?php
declare(strict_types=1);

/**
 * Shared sanitization, formatting, CSRF, and water-quality helpers.
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function log_app_error(string $message): void
{
    if (!is_dir(DATA_DIR)) {
        @mkdir(DATA_DIR, 0750, true);
    }
    $line = '[' . gmdate('Y-m-d\TH:i:s\Z') . '] ' . $message . PHP_EOL;
    @file_put_contents(LOG_PATH, $line, FILE_APPEND);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals((string)$_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function consume_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function format_duration_hhmm(int $minutes): string
{
    $minutes = max(0, $minutes);
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return sprintf('%02dh%02d', $h, $m);
}

function compute_duration_minutes(string $start, string $end): ?int
{
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $start, $m1)) {
        return null;
    }
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $end, $m2)) {
        return null;
    }
    $startMin = ((int)$m1[1]) * 60 + (int)$m1[2];
    $endMin = ((int)$m2[1]) * 60 + (int)$m2[2];
    if ($endMin <= $startMin) {
        return null;
    }
    return $endMin - $startMin;
}

function cardinal_direction(?float $degrees): string
{
    if ($degrees === null) {
        return 'N/A';
    }
    $dirs = current_lang() === 'en'
        ? ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW']
        : ['N', 'NE', 'E', 'SE', 'S', 'SO', 'O', 'NO'];
    $norm = fmod(fmod($degrees, 360.0) + 360.0, 360.0);
    $idx = (int)round($norm / 45) % 8;
    return $dirs[$idx];
}

function compute_spot_water_status(array $spotSessions): array
{
    $alerts = 0;
    $waste = 0;
    $symptoms = 0;

    foreach ($spotSessions as $s) {
        $pol = $s['pollution_observed'] ?? 'aucune';
        if ($pol === 'bacterio' || $pol === 'chimique') {
            $alerts++;
        } elseif ($pol === 'dechets') {
            $waste++;
        }
        if (($s['health_symptoms'] ?? 'aucun') !== 'aucun') {
            $symptoms++;
        }
    }

    if ($alerts > 0 || $symptoms > 0) {
        return [
            'level' => 'alert',
            'label' => t('status.alert'),
            'icon' => 'alert-triangle',
            'detail' => t('status.alert_detail', ['alerts' => $alerts, 'symptoms' => $symptoms]),
        ];
    }

    if ($waste > 0) {
        return [
            'level' => 'watch',
            'label' => t('status.watch'),
            'icon' => 'droplet',
            'detail' => t('status.watch_detail', ['n' => $waste]),
        ];
    }

    return [
        'level' => 'ok',
        'label' => t('status.ok'),
        'icon' => 'shield-check',
        'detail' => t('status.ok_detail'),
    ];
}


/**
 * Number in the current language: "1,3" (fr) or "1.3" (en).
 */
function fmt_num(float|int|string|null $value, int $decimals = 1): string
{
    return current_lang() === 'en'
        ? number_format((float)$value, $decimals, '.', ',')
        : number_format((float)$value, $decimals, ',', "\u{202F}");
}

/**
 * Date in the current language, without the intl extension.
 * fr: "3 déc. 2026" / "jeudi 3 décembre 2026" — en: "3 Dec 2026" / "Thursday 3 December 2026".
 */
function fmt_date(string $date, bool $long = false): string
{
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    if (current_lang() === 'en') {
        return date($long ? 'l j F Y' : 'j M Y', $ts);
    }
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $short = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $m = (int)date('n', $ts) - 1;
    if ($long) {
        return $days[(int)date('w', $ts)] . ' ' . date('j', $ts) . ' ' . $months[$m] . ' ' . date('Y', $ts);
    }
    return date('j', $ts) . ' ' . $short[$m] . ' ' . date('Y', $ts);
}

/**
 * Small inline SVG compass arrow drawn server-side. $fromDeg is the meteorological
 * direction the wind/swell comes FROM; the arrow points where it goes.
 */
function svg_dir_arrow(float|int|null $fromDeg, string $what): string
{
    if ($fromDeg === null) {
        return '';
    }
    $from = fmod(fmod((float)$fromDeg, 360.0) + 360.0, 360.0);
    $to = fmod($from + 180.0, 360.0);
    $label = t('dir.label', ['what' => $what, 'dir' => cardinal_direction($from), 'deg' => (int)round($from)]);

    return sprintf(
        '<svg class="dir" viewBox="0 0 24 24" width="22" height="22" role="img" aria-label="%1$s">'
        . '<title>%1$s</title>'
        . '<circle cx="12" cy="12" r="10.5" fill="none" stroke="currentColor" stroke-opacity=".35"/>'
        . '<path d="M12 3.5l4.2 8.3h-3v8.7h-2.4v-8.7h-3z" fill="currentColor" transform="rotate(%2$.0f 12 12)"/>'
        . '</svg>',
        e($label),
        $to
    );
}
