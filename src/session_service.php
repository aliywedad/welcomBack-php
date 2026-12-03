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
    if (!empty($filters['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filters['from'])) {
        $where[] = 's.session_date >= :from_date';
        $params[':from_date'] = (string)$filters['from'];
    }
    if (!empty($filters['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filters['to'])) {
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

function validate_and_create_session(PDO $pdo, array $post, array $spotsById): array
{
    $errors = [];

    $spotId = filter_var($post['spot_id'] ?? null, FILTER_VALIDATE_INT);
    if ($spotId === false || !isset($spotsById[$spotId])) {
        $errors['spot_id'] = 'Veuillez sélectionner un spot valide.';
    }

    $waterman = trim((string)($post['waterman_name'] ?? ''));
    if ($waterman === '' || mb_strlen($waterman, 'UTF-8') > 80) {
        $errors['waterman_name'] = 'Indiquez un nom ou pseudo de waterman (1 à 80 caractères).';
    }

    $sessionDate = trim((string)($post['session_date'] ?? ''));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sessionDate)) {
        $errors['session_date'] = 'Format de date invalide (AAAA-MM-JJ requis).';
    }

    $startTime = trim((string)($post['start_time'] ?? ''));
    $endTime = trim((string)($post['end_time'] ?? ''));
    $duration = compute_duration_minutes($startTime, $endTime);
    if ($duration === null) {
        $errors['end_time'] = 'L’heure de fin doit être postérieure à l’heure de début (format HH:MM).';
    }

    $intFields = [
        'swimmers_count' => 'Nombre de baigneurs',
        'nautical_users_count' => 'Pratiquants nautiques',
        'boats_fishing' => 'Bateaux de pêche',
        'boats_leisure' => 'Bateaux de loisir',
        'boats_sailing' => 'Bateaux à voiles',
    ];
    $counts = [];
    foreach ($intFields as $field => $label) {
        $raw = trim((string)($post[$field] ?? '0'));
        $val = filter_var($raw === '' ? '0' : $raw, FILTER_VALIDATE_INT);
        if ($val === false || $val < 0 || $val > 5000) {
            $errors[$field] = $label . ' doit être un entier entre 0 et 5000.';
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
        $errors['pollution_observed'] = 'Niveau de pollution invalide.';
    }

    $symptom = (string)($post['health_symptoms'] ?? 'aucun');
    if (!array_key_exists($symptom, HEALTH_SYMPTOMS)) {
        $errors['health_symptoms'] = 'Symptôme invalide.';
    }

    $notes = trim((string)($post['notes'] ?? ''));
    if (mb_strlen($notes, 'UTF-8') > 600) {
        $errors['notes'] = 'Les observations ne doivent pas dépasser 600 caractères.';
    }

    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $stmt = $pdo->prepare(
        'INSERT INTO sessions (
            spot_id, waterman_name, session_date, start_time, end_time, duration_minutes,
            swimmers_count, nautical_users_count, boats_fishing, boats_leisure, boats_sailing,
            products_used, pollution_observed, health_symptoms, notes, created_at
        ) VALUES (
            :spot_id, :waterman_name, :session_date, :start_time, :end_time, :duration_minutes,
            :swimmers_count, :nautical_users_count, :boats_fishing, :boats_leisure, :boats_sailing,
            :products_used, :pollution_observed, :health_symptoms, :notes, :created_at
        )'
    );

    $stmt->execute([
        ':spot_id' => $spotId,
        ':waterman_name' => $waterman,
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

    foreach (SURFRIDER_PRODUCTS as $key => $label) {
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
    ], ';');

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
            $s['waterman_name'],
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
            $s['notes'],
        ], ';');
    }

    fclose($out);
}
