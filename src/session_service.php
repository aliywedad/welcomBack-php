<?php
declare(strict_types=1);

/**
 * Spot queries, session validation, analytics aggregation, and Surfrider CSV/JSON exports.
 */

function fetch_all_spots(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM spots ORDER BY city ASC, name ASC')->fetchAll();
}

function fetch_spot_by_slug(PDO $pdo, string $slug): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM spots WHERE slug = :slug LIMIT 1');
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function fetch_sessions_by_spot(PDO $pdo, int $spotId, int $limit = 10): array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM sessions WHERE spot_id = :spot_id ORDER BY session_date DESC, start_time DESC, id DESC LIMIT :lim'
    );
    $stmt->bindValue(':spot_id', $spotId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function fetch_filtered_sessions(PDO $pdo, array $filters): array
{
    $where = [];
    $params = [];

    if (!empty($filters['spot'])) {
        $where[] = 'sp.slug = :spot';
        $params[':spot'] = (string)$filters['spot'];
    }
    if (!empty($filters['from']) && is_valid_iso_date((string)$filters['from'])) {
        $where[] = 's.session_date >= :from_date';
        $params[':from_date'] = (string)$filters['from'];
    }
    if (!empty($filters['to']) && is_valid_iso_date((string)$filters['to'])) {
        $where[] = 's.session_date <= :to_date';
        $params[':to_date'] = (string)$filters['to'];
    }
    if (!empty($filters['pollution']) && array_key_exists((string)$filters['pollution'], POLLUTION_LEVELS)) {
        $where[] = 's.pollution_observed = :pollution';
        $params[':pollution'] = (string)$filters['pollution'];
    }

    $sql = 'SELECT s.*, sp.slug AS spot_slug, sp.name AS spot_name, sp.city AS spot_city, sp.region AS spot_region
            FROM sessions s
            INNER JOIN spots sp ON sp.id = s.spot_id';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY s.session_date DESC, s.start_time DESC, s.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function validate_and_create_session(PDO $pdo, array $post, array $spotsById, array $user): array
{
    if (honeypot_tripped($post)) {
        return ['ok' => false, 'errors' => ['form' => t('err.spam')]];
    }

    $recent = $pdo->prepare('SELECT COUNT(*) FROM sessions WHERE user_id = :u AND created_at >= :since');
    $recent->execute([':u' => $user['id'], ':since' => gmdate('Y-m-d\TH:i:s\Z', time() - 86400)]);
    if ((int)$recent->fetchColumn() >= MAX_SESSIONS_PER_DAY) {
        return ['ok' => false, 'errors' => ['form' => t('err.rate', ['n' => MAX_SESSIONS_PER_DAY])]];
    }

    $errors = [];

    $spotId = filter_var($post['spot_id'] ?? null, FILTER_VALIDATE_INT);
    if ($spotId === false || !isset($spotsById[$spotId])) {
        $errors['spot_id'] = t('err.spot');
    }

    $sessionDate = trim((string)($post['session_date'] ?? ''));
    $today = date('Y-m-d');
    if (!is_valid_iso_date($sessionDate) || $sessionDate < '2000-01-01') {
        $errors['session_date'] = t('err.date');
    } elseif ($sessionDate > $today) {
        $errors['session_date'] = t('err.date_future');
    }

    $startTime = trim((string)($post['start_time'] ?? ''));
    $endTime = trim((string)($post['end_time'] ?? ''));
    $duration = compute_duration_minutes($startTime, $endTime);
    if ($duration === null) {
        $errors['end_time'] = t('err.time');
    } elseif ($sessionDate === $today && $endTime > date('H:i')) {
        $errors['end_time'] = t('err.time_future');
    }

    if (!isset($errors['session_date']) && !isset($errors['end_time'])) {
        // A surfer cannot be in the water twice at the same time.
        $overlap = $pdo->prepare(
            'SELECT 1 FROM sessions WHERE user_id = :u AND session_date = :d AND start_time < :end AND end_time > :start LIMIT 1'
        );
        $overlap->execute([':u' => $user['id'], ':d' => $sessionDate, ':start' => $startTime, ':end' => $endTime]);
        if ($overlap->fetchColumn()) {
            $errors['end_time'] = t('err.overlap');
        }
    }

    $intFields = [
        'swimmers_count' => t('count.swimmers'),
        'nautical_users_count' => t('count.nautical'),
        'boats_fishing' => t('count.fishing'),
        'boats_leisure' => t('count.leisure'),
        'boats_sailing' => t('count.sailing'),
    ];
    $counts = [];
    foreach ($intFields as $field => $label) {
        $raw = trim((string)($post[$field] ?? '0'));
        $val = filter_var($raw === '' ? '0' : $raw, FILTER_VALIDATE_INT);
        if ($val === false || $val < 0 || $val > 5000) {
            $errors[$field] = t('err.count', ['label' => $label]);
            $counts[$field] = 0;
        } else {
            $counts[$field] = $val;
        }
    }

    $rawProducts = $post['products'] ?? [];
    $selectedProducts = [];
    if (is_array($rawProducts)) {
        foreach ($rawProducts as $key) {
            if (is_string($key) && array_key_exists($key, SURFRIDER_PRODUCTS)) {
                $selectedProducts[] = $key;
            }
        }
    }
    $selectedProducts = array_values(array_unique($selectedProducts));

    $pollution = (string)($post['pollution_observed'] ?? 'aucune');
    if (!array_key_exists($pollution, POLLUTION_LEVELS)) {
        $errors['pollution_observed'] = t('err.pollution');
    }

    $symptom = (string)($post['health_symptoms'] ?? 'aucun');
    if (!array_key_exists($symptom, HEALTH_SYMPTOMS)) {
        $errors['health_symptoms'] = t('err.symptom');
    }

    $notes = trim((string)($post['notes'] ?? ''));
    if (mb_strlen($notes, 'UTF-8') > 600) {
        $errors['notes'] = t('err.notes');
    }

    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $stmt = $pdo->prepare(
        'INSERT INTO sessions (
            spot_id, user_id, waterman_name, session_date, start_time, end_time, duration_minutes,
            swimmers_count, nautical_users_count, boats_fishing, boats_leisure, boats_sailing,
            products_used, pollution_observed, health_symptoms, notes, created_at
        ) VALUES (
            :spot_id, :user_id, :waterman_name, :session_date, :start_time, :end_time, :duration_minutes,
            :swimmers_count, :nautical_users_count, :boats_fishing, :boats_leisure, :boats_sailing,
            :products_used, :pollution_observed, :health_symptoms, :notes, :created_at
        )'
    );

    $stmt->execute([
        ':spot_id' => $spotId,
        ':user_id' => $user['id'],
        ':waterman_name' => $user['username'],
        ':session_date' => $sessionDate,
        ':start_time' => $startTime,
        ':end_time' => $endTime,
        ':duration_minutes' => $duration,
        ':swimmers_count' => $counts['swimmers_count'],
        ':nautical_users_count' => $counts['nautical_users_count'],
        ':boats_fishing' => $counts['boats_fishing'],
        ':boats_leisure' => $counts['boats_leisure'],
        ':boats_sailing' => $counts['boats_sailing'],
        ':products_used' => json_encode($selectedProducts, JSON_UNESCAPED_UNICODE),
        ':pollution_observed' => $pollution,
        ':health_symptoms' => $symptom,
        ':notes' => $notes,
        ':created_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);

    return ['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'duration' => $duration];
}

function build_dashboard_analytics(array $sessions): array
{
    $totalSessions = count($sessions);
    $totalMinutes = 0;
    $pollutionAlerts = 0;
    $symptomCases = 0;
    $spotHours = [];
    $productCounts = [];

    foreach (product_labels() as $key => $label) {
        $productCounts[$key] = ['label' => $label, 'value' => 0];
    }

    foreach ($sessions as $s) {
        $mins = (int)$s['duration_minutes'];
        $totalMinutes += $mins;

        if (($s['pollution_observed'] ?? 'aucune') !== 'aucune') {
            $pollutionAlerts++;
        }
        if (($s['health_symptoms'] ?? 'aucun') !== 'aucun') {
            $symptomCases++;
        }

        $spotLabel = $s['spot_city'] . ' — ' . $s['spot_name'];
        if (!isset($spotHours[$spotLabel])) {
            $spotHours[$spotLabel] = ['label' => $spotLabel, 'value' => 0.0, 'sessions' => 0];
        }
        $spotHours[$spotLabel]['value'] += round($mins / 60, 2);
        $spotHours[$spotLabel]['sessions']++;

        $prods = json_decode((string)$s['products_used'], true);
        if (is_array($prods)) {
            foreach ($prods as $p) {
                if (isset($productCounts[$p])) {
                    $productCounts[$p]['value']++;
                }
            }
        }
    }

    $nonZeroProducts = array_values(array_filter(
        $productCounts,
        static fn(array $r): bool => $r['value'] > 0
    ));

    return [
        'total_sessions' => $totalSessions,
        'total_minutes' => $totalMinutes,
        'total_hours' => round($totalMinutes / 60, 1),
        'pollution_alerts' => $pollutionAlerts,
        'symptom_cases' => $symptomCases,
        'spot_hours_chart' => array_values($spotHours),
        'products_chart' => $nonZeroProducts,
    ];
}

function stream_csv_export(array $sessions): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="surfrider-sessions-' . gmdate('Ymd-His') . '.csv"');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'wb');
    // UTF-8 BOM for clean Excel opening
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'ID',
        'Ville',
        'Spot',
        'Région',
        'ID surfeur',
        'Waterman',
        'Date',
        'Heure début',
        'Heure fin',
        'Durée (hh:mm)',
        'Durée (minutes)',
        'Baigneurs',
        'Pratiquants nautiques',
        'Bateaux pêche',
        'Bateaux loisir',
        'Bateaux voiles',
        'Produits utilisés',
        'Pollution observée',
        'Symptômes signalés',
        'Notes',
    ], ';', '"', '');

    foreach ($sessions as $s) {
        $prods = json_decode((string)$s['products_used'], true);
        $prodNames = [];
        if (is_array($prods)) {
            foreach ($prods as $pk) {
                $prodNames[] = SURFRIDER_PRODUCTS[$pk] ?? $pk;
            }
        }

        fputcsv($out, [
            $s['id'],
            $s['spot_city'],
            $s['spot_name'],
            $s['spot_region'],
            $s['user_id'] ?? '',
            csv_safe((string)$s['waterman_name']),
            $s['session_date'],
            $s['start_time'],
            $s['end_time'],
            format_duration_hhmm((int)$s['duration_minutes']),
            $s['duration_minutes'],
            $s['swimmers_count'],
            $s['nautical_users_count'],
            $s['boats_fishing'],
            $s['boats_leisure'],
            $s['boats_sailing'],
            implode(', ', $prodNames),
            POLLUTION_LEVELS[$s['pollution_observed']] ?? $s['pollution_observed'],
            HEALTH_SYMPTOMS[$s['health_symptoms']] ?? $s['health_symptoms'],
            csv_safe((string)$s['notes']),
        ], ';', '"', '');
    }

    fclose($out);
}

/**
 * Neutralise spreadsheet formulas (CSV injection): a cell starting with = + - @ or a
 * control character is prefixed with an apostrophe so Excel/LibreOffice show it as text.
 */
function csv_safe(string $value): string
{
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

function fetch_user_sessions(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT s.*, sp.slug AS spot_slug, sp.name AS spot_name, sp.city AS spot_city
         FROM sessions s INNER JOIN spots sp ON sp.id = s.spot_id
         WHERE s.user_id = :u
         ORDER BY s.session_date DESC, s.start_time DESC, s.id DESC'
    );
    $stmt->execute([':u' => $userId]);
    return $stmt->fetchAll();
}

function fetch_user_session(PDO $pdo, int $userId, int $sessionId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM sessions WHERE id = :id AND user_id = :u');
    $stmt->execute([':id' => $sessionId, ':u' => $userId]);
    return $stmt->fetch() ?: null;
}

function delete_user_session(PDO $pdo, int $userId, int $sessionId): bool
{
    $stmt = $pdo->prepare('DELETE FROM sessions WHERE id = :id AND user_id = :u');
    $stmt->execute([':id' => $sessionId, ':u' => $userId]);
    return $stmt->rowCount() === 1;
}

/**
 * Personal logbook figures for one surfer. $sessions are newest first.
 */
function build_surfer_stats(array $sessions): array
{
    $totalMinutes = 0;
    $spots = [];
    $offSeason = 0;
    $reports = 0;
    $weeks = [];
    $months = [];

    foreach ($sessions as $s) {
        $minutes = (int)$s['duration_minutes'];
        $totalMinutes += $minutes;
        $spotLabel = $s['spot_name'];
        $spots[$spotLabel] = ($spots[$spotLabel] ?? 0) + 1;

        $ts = strtotime($s['session_date']);
        if (!in_array((int)date('n', $ts), BATHING_SEASON_MONTHS, true)) {
            $offSeason++;
        }
        if ($s['pollution_observed'] !== 'aucune' || $s['health_symptoms'] !== 'aucun') {
            $reports++;
        }
        $weeks[date('o-W', $ts)] = true;
        $monthKey = substr($s['session_date'], 0, 7);
        $months[$monthKey] = ($months[$monthKey] ?? 0) + $minutes;
    }

    // Weekly streak: consecutive ISO weeks with at least one session. The current
    // week may still be empty without breaking the streak.
    $monday = strtotime('monday this week');
    $cursor = isset($weeks[date('o-W', $monday)]) ? $monday : strtotime('-1 week', $monday);
    $currentStreak = 0;
    while (isset($weeks[date('o-W', $cursor)])) {
        $currentStreak++;
        $cursor = strtotime('-1 week', $cursor);
    }

    $bestStreak = 0;
    $run = 0;
    $previous = null;
    $weekKeys = array_keys($weeks);
    usort($weekKeys, static fn(string $a, string $b): int => strcmp($a, $b));
    foreach ($weekKeys as $key) {
        [$y, $w] = array_map('intval', explode('-', $key));
        $mondayTs = (new DateTimeImmutable())->setISODate($y, $w)->setTime(0, 0)->getTimestamp();
        $run = ($previous !== null && date('o-W', strtotime('-1 week', $mondayTs)) === $previous) ? $run + 1 : 1;
        $bestStreak = max($bestStreak, $run);
        $previous = $key;
    }

    arsort($spots);

    // Hours per month over the last 12 months, oldest first.
    $monthly = [];
    $first = new DateTimeImmutable('first day of this month');
    for ($i = 11; $i >= 0; $i--) {
        $m = $first->modify("-{$i} months");
        $monthly[] = [
            'label' => month_short_label((int)$m->format('n')),
            'value' => round(($months[$m->format('Y-m')] ?? 0) / 60, 1),
        ];
    }

    return [
        'sessions' => count($sessions),
        'total_minutes' => $totalMinutes,
        'avg_minutes' => $sessions === [] ? 0 : intdiv($totalMinutes, count($sessions)),
        'spot_count' => count($spots),
        'favourite_spot' => array_key_first($spots),
        'off_season' => $offSeason,
        'reports' => $reports,
        'current_streak' => $currentStreak,
        'best_streak' => $bestStreak,
        'monthly' => $monthly,
        'last_session_date' => $sessions[0]['session_date'] ?? null,
    ];
}

/**
 * Badges unlocked by logging sessions. Each entry: key, icon, target, progress, earned.
 */
function build_surfer_badges(array $stats): array
{
    $rules = [
        'first' => ['icon' => 'check-circle', 'target' => 1, 'value' => $stats['sessions']],
        'regular' => ['icon' => 'bar-chart', 'target' => 10, 'value' => $stats['sessions']],
        'hours' => ['icon' => 'clock', 'target' => 10, 'value' => intdiv($stats['total_minutes'], 60)],
        'explorer' => ['icon' => 'map-pin', 'target' => 3, 'value' => $stats['spot_count']],
        'winter' => ['icon' => 'thermometer', 'target' => 5, 'value' => $stats['off_season']],
        'streak' => ['icon' => 'refresh', 'target' => 4, 'value' => $stats['best_streak']],
        'lookout' => ['icon' => 'alert-triangle', 'target' => 1, 'value' => $stats['reports']],
    ];

    $badges = [];
    foreach ($rules as $key => $rule) {
        $badges[] = [
            'key' => $key,
            'icon' => $rule['icon'],
            'target' => $rule['target'],
            'progress' => min($rule['value'], $rule['target']),
            'earned' => $rule['value'] >= $rule['target'],
        ];
    }
    return $badges;
}

/** Keys of the badges a surfer has earned. */
function earned_badge_keys(PDO $pdo, int $userId): array
{
    $badges = build_surfer_badges(build_surfer_stats(fetch_user_sessions($pdo, $userId)));
    return array_column(array_filter($badges, static fn(array $b): bool => $b['earned']), 'key');
}
