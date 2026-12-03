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

/**
 * Water-quality indicator for a spot, combining the latest surfer reports with
 * the rain of the last 48 h (runoff and sewage overflows follow heavy rain).
 */
function compute_spot_water_status(array $spotSessions, ?float $rain48h = null): array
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

    $rank = ['ok' => 0, 'watch' => 1, 'alert' => 2];
    $level = 'ok';
    $label = t('status.ok');
    $details = [];

    if ($alerts > 0 || $symptoms > 0) {
        $level = 'alert';
        $label = t('status.alert');
        $details[] = t('status.alert_detail', ['alerts' => $alerts, 'symptoms' => $symptoms]);
    } elseif ($waste > 0) {
        $level = 'watch';
        $label = t('status.watch');
        $details[] = t('status.watch_detail', ['n' => $waste]);
    }

    if ($rain48h !== null && $rain48h >= RAIN_WATCH_MM) {
        $rainLevel = $rain48h >= RAIN_ALERT_MM ? 'alert' : 'watch';
        $details[] = t('status.rain_detail', ['mm' => fmt_num($rain48h, 0)]);
        if ($rank[$rainLevel] > $rank[$level]) {
            $level = $rainLevel;
            $label = t($rainLevel === 'alert' ? 'status.rain_alert' : 'status.rain_watch');
        }
    }

    if ($details === []) {
        $details[] = t('status.ok_detail');
    }

    return ['level' => $level, 'label' => $label, 'detail' => implode('. ', $details)];
}

function is_valid_iso_date(string $date): bool
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) === 1
        && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

/** Short month name for chart axes: "janv." / "Jan". */
function month_short_label(int $month): string
{
    $fr = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $en = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return (current_lang() === 'en' ? $en : $fr)[$month - 1];
}

/** Plain-language sky for a WMO weather code returned by Open-Meteo. */
function weather_label(?int $code): string
{
    if ($code === null) {
        return t('wx.unknown');
    }
    $key = match (true) {
        $code === 0 => 'clear',
        $code <= 3 => 'cloudy',
        $code <= 48 => 'fog',
        $code <= 57 => 'drizzle',
        $code <= 67 => 'rain',
        $code <= 77 => 'snow',
        $code <= 82 => 'showers',
        $code <= 86 => 'snow',
        default => 'storm',
    };
    return t('wx.' . $key);
}

/** "14:32" today, "demain 02:10" / "tomorrow 02:10" otherwise. */
function fmt_tide_time(int $ts): string
{
    $time = date('H:i', $ts);
    if (date('Y-m-d', $ts) === date('Y-m-d')) {
        return $time;
    }
    return t('tide.tomorrow', ['time' => $time]);
}

/** Tide turning points still ahead (cached forecasts can be up to 30 min old). */
function upcoming_tides(array $forecast): array
{
    $now = time();
    return array_values(array_filter(
        is_array($forecast['tides'] ?? null) ? $forecast['tides'] : [],
        static fn(array $p): bool => (int)$p['ts'] >= $now
    ));
}

/** Next tide turning point as "PM 14:32" / "HW 14:32", or null without tide data. */
function next_tide_label(array $forecast): ?string
{
    $next = upcoming_tides($forecast)[0] ?? null;
    if ($next === null) {
        return null;
    }
    return t($next['type'] === 'high' ? 'tide.high_short' : 'tide.low_short') . ' ' . fmt_tide_time((int)$next['ts']);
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
