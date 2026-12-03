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
    $dirs = ['N', 'NE', 'E', 'SE', 'S', 'SO', 'O', 'NO'];
    $idx = (int)round((($degrees % 360) + 360) % 360 / 45) % 8;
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
            'label' => 'Vigilance sanitaire',
            'icon' => 'alert-triangle',
            'detail' => sprintf('%d alerte(s) pollution / %d symptôme(s) signalé(s)', $alerts, $symptoms),
        ];
    }

    if ($waste > 0) {
        return [
            'level' => 'watch',
            'label' => 'Déchets signalés',
            'icon' => 'droplet',
            'detail' => sprintf('%d observation(s) de macro-déchets récente(s)', $waste),
        ];
    }

    return [
        'level' => 'ok',
        'label' => 'Eau saine signalée',
        'icon' => 'shield-check',
        'detail' => 'Aucune anomalie sanitaire récente',
    ];
}
