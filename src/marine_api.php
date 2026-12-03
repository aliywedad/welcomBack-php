<?php
declare(strict_types=1);

/**
 * Pre-session conditions from Open-Meteo (no API key): swell, wind, sea temperature,
 * sky, rain over the last 48 h and the next tides. Cached 30 min in SQLite, with a
 * deterministic coastal fallback when the service is offline or rate-limited.
 */

/**
 * GET several JSON URLs at once (curl_multi), falling back to sequential streams
 * without the curl extension. Returns the decoded body per key, or null on failure.
 *
 * @param array<string, string> $urls
 * @return array<string, ?array>
 */
function http_get_json_parallel(array $urls, int $timeoutSec): array
{
    $results = array_fill_keys(array_keys($urls), null);

    if (!function_exists('curl_multi_init')) {
        $ctx = stream_context_create(['http' => [
            'timeout' => $timeoutSec,
            'header' => "User-Agent: SurfriderWaterWatch-NDI2026/1.0\r\n",
        ]]);
        foreach ($urls as $key => $url) {
            $body = @file_get_contents($url, false, $ctx);
            $decoded = is_string($body) ? json_decode($body, true) : null;
            $results[$key] = is_array($decoded) ? $decoded : null;
        }
        return $results;
    }

    $mh = curl_multi_init();
    $handles = [];
    foreach ($urls as $key => $url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => min(3, $timeoutSec),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => 'SurfriderWaterWatch-NDI2026/1.0',
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$key] = $ch;
    }

    $running = null;
    do {
        curl_multi_exec($mh, $running);
        if ($running > 0) {
            curl_multi_select($mh, 0.2);
        }
    } while ($running > 0);

    foreach ($handles as $key => $ch) {
        $body = curl_multi_getcontent($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_multi_remove_handle($mh, $ch);
        if ($code >= 200 && $code < 300 && is_string($body)) {
            $decoded = json_decode($body, true);
            $results[$key] = is_array($decoded) ? $decoded : null;
        }
    }
    curl_multi_close($mh);

    return $results;
}

/**
 * Indicative swell/wind values when Open-Meteo is unreachable. Sky, rain and tides
 * are left empty rather than invented.
 */
function deterministic_fallback_forecast(array $spot): array
{
    $seed = abs(crc32((string)$spot['slug']));
    return [
        'wave_height_m' => round(0.9 + (($seed % 14) * 0.1), 1),
        'wave_period_s' => 8 + ($seed % 6),
        'wave_direction_deg' => 250 + ($seed % 60),
        'wind_speed_kmh' => 10 + ($seed % 18),
        'wind_direction_deg' => 220 + ($seed % 90),
        'water_temp_c' => round(11.5 + (($seed % 35) * 0.1), 1),
        'air_temp_c' => null,
        'weather_code' => null,
        'rain_48h_mm' => null,
        'tides' => [],
        'source' => 'fallback',
        'updated_at' => date('Y-m-d H:i'),
    ];
}

function read_fresh_forecast_cache(array $spot): ?array
{
    $cachedJson = $spot['cached_forecast_json'] ?? null;
    $updatedAt = $spot['forecast_updated_at'] ?? null;
    if (!is_string($cachedJson) || !is_string($updatedAt)) {
        return null;
    }

    $age = time() - strtotime($updatedAt);
    $decoded = json_decode($cachedJson, true);
    // Entries written before tides/rain existed are refetched.
    if (!is_array($decoded) || !array_key_exists('tides', $decoded) || $age < 0 || $age >= FORECAST_CACHE_TTL_SECONDS) {
        return null;
    }

    if (($decoded['source'] ?? '') === 'live') {
        $decoded['source'] = 'cached';
    }
    return $decoded;
}

/**
 * High and low waters from an hourly sea-level series (Open-Meteo `sea_level_height_msl`,
 * unix times). Each turning point is refined with a parabola through the three samples
 * around it, so times are not rounded to the hour. Returns the next $limit future ones.
 *
 * @return list<array{type: string, ts: int, height_m: float}>
 */
function compute_tide_turning_points(array $times, array $levels, int $now, int $limit = 4): array
{
    $points = [];
    $n = min(count($times), count($levels));
    for ($i = 1; $i < $n - 1; $i++) {
        [$y0, $y1, $y2] = [$levels[$i - 1], $levels[$i], $levels[$i + 1]];
        if ($y0 === null || $y1 === null || $y2 === null) {
            continue;
        }
        $isHigh = $y1 >= $y0 && $y1 > $y2;
        $isLow = $y1 <= $y0 && $y1 < $y2;
        if (!$isHigh && !$isLow) {
            continue;
        }

        $curvature = $y0 - 2 * $y1 + $y2;
        $offset = $curvature != 0 ? 0.5 * ($y0 - $y2) / $curvature : 0.0; // in steps, within [-0.5, 0.5]
        $step = (int)$times[$i + 1] - (int)$times[$i];
        $ts = (int)round((int)$times[$i] + $offset * $step);
        if ($ts < $now) {
            continue;
        }

        $points[] = [
            'type' => $isHigh ? 'high' : 'low',
            'ts' => $ts,
            'height_m' => round($y1 - 0.25 * ($y0 - $y2) * $offset, 2),
        ];
        if (count($points) === $limit) {
            break;
        }
    }
    return $points;
}

function normalize_openmeteo_forecast(array $spot, ?array $marine, ?array $weather): array
{
    $fallback = deterministic_fallback_forecast($spot);
    if (isset($marine['current']) && is_array($marine['current'])) {
        $mc = $marine['current'];
        $wc = $weather['current'] ?? [];

        $rain = null;
        $hourlyRain = $weather['hourly']['precipitation'] ?? null;
        if (is_array($hourlyRain) && $hourlyRain !== []) {
            $rain = round(array_sum(array_map('floatval', array_filter($hourlyRain, 'is_numeric'))), 1);
        }

        $tides = compute_tide_turning_points(
            $marine['hourly']['time'] ?? [],
            $marine['hourly']['sea_level_height_msl'] ?? [],
            time()
        );

        return [
            'wave_height_m' => isset($mc['wave_height']) ? round((float)$mc['wave_height'], 1) : $fallback['wave_height_m'],
            'wave_period_s' => isset($mc['wave_period']) ? (int)round((float)$mc['wave_period']) : $fallback['wave_period_s'],
            'wave_direction_deg' => isset($mc['wave_direction']) ? (int)round((float)$mc['wave_direction']) : $fallback['wave_direction_deg'],
            'wind_speed_kmh' => isset($wc['wind_speed_10m']) ? (int)round((float)$wc['wind_speed_10m']) : $fallback['wind_speed_kmh'],
            'wind_direction_deg' => isset($wc['wind_direction_10m']) ? (int)round((float)$wc['wind_direction_10m']) : $fallback['wind_direction_deg'],
            'water_temp_c' => isset($mc['sea_surface_temperature']) ? round((float)$mc['sea_surface_temperature'], 1) : $fallback['water_temp_c'],
            'air_temp_c' => isset($wc['temperature_2m']) ? round((float)$wc['temperature_2m'], 1) : null,
            'weather_code' => isset($wc['weather_code']) ? (int)$wc['weather_code'] : null,
            'rain_48h_mm' => $rain,
            'tides' => $tides,
            'source' => 'live',
            'updated_at' => date('Y-m-d H:i'),
        ];
    }

    if (is_string($spot['cached_forecast_json'] ?? null)) {
        $decoded = json_decode((string)$spot['cached_forecast_json'], true);
        if (is_array($decoded)) {
            $decoded['source'] = 'stale';
            return $decoded + ['air_temp_c' => null, 'weather_code' => null, 'rain_48h_mm' => null, 'tides' => []];
        }
    }

    return $fallback;
}

/**
 * One marine URL and one weather URL for all the given spots: Open-Meteo accepts
 * comma-separated coordinates, so every spot is refreshed with only two requests.
 */
function build_openmeteo_urls(array $spots): array
{
    $lats = implode(',', array_map(static fn(array $s): string => number_format((float)$s['lat'], 4, '.', ''), $spots));
    $lons = implode(',', array_map(static fn(array $s): string => number_format((float)$s['lon'], 4, '.', ''), $spots));
    return [
        'marine' => "https://marine-api.open-meteo.com/v1/marine?latitude={$lats}&longitude={$lons}"
            . '&current=wave_height,wave_period,wave_direction,sea_surface_temperature'
            . '&hourly=sea_level_height_msl&past_hours=2&forecast_hours=36&timeformat=unixtime',
        'weather' => "https://api.open-meteo.com/v1/forecast?latitude={$lats}&longitude={$lons}"
            . '&current=wind_speed_10m,wind_direction_10m,temperature_2m,weather_code'
            . '&hourly=precipitation&past_hours=48&forecast_hours=0&timeformat=unixtime',
    ];
}

/**
 * Live readings stay fresh for the full TTL; a stale or estimated result (service down)
 * is only kept 5 minutes so the next visits try Open-Meteo again soon.
 */
function store_spot_forecast(PDO $pdo, int $spotId, array $forecast): void
{
    $storedAt = $forecast['source'] === 'live' ? time() : time() - FORECAST_CACHE_TTL_SECONDS + 300;
    $pdo->prepare('UPDATE spots SET cached_forecast_json = :json, forecast_updated_at = :ts WHERE id = :id')->execute([
        ':json' => json_encode($forecast, JSON_UNESCAPED_UNICODE),
        ':ts' => gmdate('Y-m-d\TH:i:s\Z', $storedAt),
        ':id' => $spotId,
    ]);
}

/**
 * Fetch, normalise and cache forecasts for the given spots (list order kept).
 *
 * @return array<int, array> forecast per spot id
 */
function fetch_spot_forecasts(PDO $pdo, array $spots): array
{
    $spots = array_values($spots);
    $raw = http_get_json_parallel(build_openmeteo_urls($spots), 6);

    // A single location comes back as an object, several as a list in request order.
    $perSpot = static function (?array $body) use ($spots): array {
        if ($body === null || isset($body['error'])) {
            return [];
        }
        return count($spots) === 1 ? [$body] : array_values($body);
    };
    $marine = $perSpot($raw['marine']);
    $weather = $perSpot($raw['weather']);

    $results = [];
    foreach ($spots as $i => $sp) {
        $forecast = normalize_openmeteo_forecast($sp, $marine[$i] ?? null, $weather[$i] ?? null);
        store_spot_forecast($pdo, (int)$sp['id'], $forecast);
        $results[(int)$sp['id']] = $forecast;
    }
    return $results;
}

function get_spot_forecast(PDO $pdo, array $spot, bool $forceRefresh = false): array
{
    if (!$forceRefresh) {
        $cached = read_fresh_forecast_cache($spot);
        if ($cached !== null) {
            return $cached;
        }
    }
    return fetch_spot_forecasts($pdo, [$spot])[(int)$spot['id']];
}

/**
 * Forecasts for every spot: cached ones as-is, the expired ones in one batch.
 */
function get_all_spot_forecasts(PDO $pdo, array $spots): array
{
    $results = [];
    $toFetch = [];
    foreach ($spots as $sp) {
        $cached = read_fresh_forecast_cache($sp);
        if ($cached !== null) {
            $results[(int)$sp['id']] = $cached;
        } else {
            $toFetch[] = $sp;
        }
    }
    if ($toFetch !== []) {
        $results += fetch_spot_forecasts($pdo, $toFetch);
    }
    return $results;
}
