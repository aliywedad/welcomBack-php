<?php
declare(strict_types=1);

/**
 * Marine & Wind telemetry fetcher using Open-Meteo APIs with SQLite 30-min cache
 * and deterministic coastal fallback when offline or rate-limited.
 */

function http_get_json(string $url, int $timeoutSec = 2): ?array
{
    $body = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => $timeoutSec,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => 'SurfriderWaterWatch-NDI2026/1.0',
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code < 200 || $code >= 300) {
            $body = false;
        }
    }

    if ($body === false) {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => $timeoutSec,
                'header' => "User-Agent: SurfriderWaterWatch-NDI2026/1.0\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
    }

    if (!is_string($body) || $body === '') {
        return null;
    }

    $decoded = json_decode($body, true);
    return is_array($decoded) ? $decoded : null;
}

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
        'source' => 'fallback',
        'source_label' => 'Estimation côtière locale (hors-ligne)',
        'updated_at' => gmdate('Y-m-d H:i') . ' UTC',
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
    if (!is_array($decoded) || $age < 0 || $age >= FORECAST_CACHE_TTL_SECONDS) {
        return null;
    }

    if (($decoded['source'] ?? '') === 'live') {
        $decoded['source'] = 'cached';
        $decoded['source_label'] = 'Cache télémétrie Open-Meteo';
    }
    return $decoded;
}

function normalize_openmeteo_forecast(array $spot, ?array $marine, ?array $wind): array
{
    $fallback = deterministic_fallback_forecast($spot);
    if (isset($marine['current']) && is_array($marine['current'])) {
        $mc = $marine['current'];
        $wc = $wind['current'] ?? [];
        return [
            'wave_height_m' => isset($mc['wave_height']) ? round((float)$mc['wave_height'], 1) : $fallback['wave_height_m'],
            'wave_period_s' => isset($mc['wave_period']) ? (int)round((float)$mc['wave_period']) : $fallback['wave_period_s'],
            'wave_direction_deg' => isset($mc['wave_direction']) ? (int)round((float)$mc['wave_direction']) : $fallback['wave_direction_deg'],
            'wind_speed_kmh' => isset($wc['wind_speed_10m']) ? (int)round((float)$wc['wind_speed_10m']) : $fallback['wind_speed_kmh'],
            'wind_direction_deg' => isset($wc['wind_direction_10m']) ? (int)round((float)$wc['wind_direction_10m']) : $fallback['wind_direction_deg'],
            'water_temp_c' => isset($mc['sea_surface_temperature']) ? round((float)$mc['sea_surface_temperature'], 1) : $fallback['water_temp_c'],
            'source' => 'live',
            'source_label' => 'Direct Open-Meteo Marine',
            'updated_at' => gmdate('Y-m-d H:i') . ' UTC',
        ];
    }

    if (is_string($spot['cached_forecast_json'] ?? null)) {
        $decoded = json_decode((string)$spot['cached_forecast_json'], true);
        if (is_array($decoded)) {
            $decoded['source'] = 'stale';
            $decoded['source_label'] = 'Dernier relevé en cache (source distante indisponible)';
            return $decoded;
        }
    }

    return $fallback;
}

function build_spot_openmeteo_urls(array $spot): array
{
    $lat = number_format((float)$spot['lat'], 4, '.', '');
    $lon = number_format((float)$spot['lon'], 4, '.', '');
    return [
        'marine' => "https://marine-api.open-meteo.com/v1/marine?latitude={$lat}&longitude={$lon}&current=wave_height,wave_period,wave_direction,sea_surface_temperature",
        'wind' => "https://api.open-meteo.com/v1/forecast?latitude={$lat}&longitude={$lon}&current=wind_speed_10m,wind_direction_10m",
    ];
}

function get_spot_forecast(PDO $pdo, array $spot, bool $forceRefresh = false): array
{
    if (!$forceRefresh) {
        $cached = read_fresh_forecast_cache($spot);
        if ($cached !== null) {
            return $cached;
        }
    }

    $urls = build_spot_openmeteo_urls($spot);
    $marine = http_get_json($urls['marine'], 2);
    $wind = http_get_json($urls['wind'], 2);
    $forecast = normalize_openmeteo_forecast($spot, $marine, $wind);

    $stmt = $pdo->prepare(
        'UPDATE spots SET cached_forecast_json = :json, forecast_updated_at = :ts WHERE id = :id'
    );
    $stmt->execute([
        ':json' => json_encode($forecast, JSON_UNESCAPED_UNICODE),
        ':ts' => gmdate('Y-m-d\TH:i:s\Z'),
        ':id' => (int)$spot['id'],
    ]);

    return $forecast;
}

/**
 * Fetch forecasts for all spots concurrently via curl_multi when cache is cold/expired.
 */
function get_all_spot_forecasts(PDO $pdo, array $spots): array
{
    $results = [];
    $toFetch = [];

    foreach ($spots as $sp) {
        $id = (int)$sp['id'];
        $cached = read_fresh_forecast_cache($sp);
        if ($cached !== null) {
            $results[$id] = $cached;
        } else {
            $toFetch[$id] = $sp;
        }
    }

    if ($toFetch === [] || !function_exists('curl_multi_init')) {
        foreach ($toFetch as $id => $sp) {
            $results[$id] = get_spot_forecast($pdo, $sp, false);
        }
        return $results;
    }

    $mh = curl_multi_init();
    $handles = [];

    foreach ($toFetch as $id => $sp) {
        foreach (build_spot_openmeteo_urls($sp) as $kind => $url) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_USERAGENT => 'SurfriderWaterWatch-NDI2026/1.0',
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[] = ['id' => $id, 'kind' => $kind, 'ch' => $ch];
        }
    }

    $running = null;
    do {
        curl_multi_exec($mh, $running);
        if ($running > 0) {
            curl_multi_select($mh, 0.2);
        }
    } while ($running > 0);

    $rawById = [];
    foreach ($handles as $h) {
        $body = curl_multi_getcontent($h['ch']);
        $code = (int)curl_getinfo($h['ch'], CURLINFO_HTTP_CODE);
        curl_multi_remove_handle($mh, $h['ch']);
        curl_close($h['ch']);
        if ($code >= 200 && $code < 300 && is_string($body) && $body !== '') {
            $rawById[$h['id']][$h['kind']] = json_decode($body, true);
        }
    }
    curl_multi_close($mh);

    $updateStmt = $pdo->prepare(
        'UPDATE spots SET cached_forecast_json = :json, forecast_updated_at = :ts WHERE id = :id'
    );
    $nowIso = gmdate('Y-m-d\TH:i:s\Z');

    foreach ($toFetch as $id => $sp) {
        $forecast = normalize_openmeteo_forecast(
            $sp,
            $rawById[$id]['marine'] ?? null,
            $rawById[$id]['wind'] ?? null
        );
        $updateStmt->execute([
            ':json' => json_encode($forecast, JSON_UNESCAPED_UNICODE),
            ':ts' => $nowIso,
            ':id' => $id,
        ]);
        $results[$id] = $forecast;
    }

    return $results;
}
