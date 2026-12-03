<?php
declare(strict_types=1);

/**
 * Front Controller — Surfrider WaterWatch (100% Pure PHP from scratch, zero JS).
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/i18n.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/icons.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/marine_api.php';
require_once __DIR__ . '/../src/svg_charts.php';
require_once __DIR__ . '/../src/session_service.php';

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Language switch (?lang=fr|en): remember the choice in the session, then redirect
// to the same URL without the parameter so links stay clean. French is the default.
if ($method === 'GET' && isset($_GET['lang']) && is_string($_GET['lang'])) {
    if (in_array($_GET['lang'], SUPPORTED_LANGS, true)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    $query = $_GET;
    unset($query['lang']);
    header('Location: ' . $uriPath . ($query !== [] ? '?' . http_build_query($query) : ''), true, 303);
    exit;
}

// Let PHP built-in dev server serve static files in /assets/ directly
if (PHP_SAPI === 'cli-server' && str_starts_with($uriPath, '/assets/')) {
    $file = __DIR__ . $uriPath;
    if (is_file($file)) {
        return false;
    }
}

function render_page(string $template, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    $templateFile = TEMPLATES_DIR . '/' . $template . '.php';
    ob_start();
    require $templateFile;
    $content = (string)ob_get_clean();
    require TEMPLATES_DIR . '/layout.php';
}

try {
    $pdo = get_db();
    $spots = fetch_all_spots($pdo);
    $spotsById = [];
    foreach ($spots as $sp) {
        $spotsById[(int)$sp['id']] = $sp;
    }

    // Route: GET /
    if ($uriPath === '/' && $method === 'GET') {
        $allSessions = fetch_filtered_sessions($pdo, []);
        $analytics = build_dashboard_analytics($allSessions);

        $sessionsBySpot = [];
        foreach ($allSessions as $s) {
            $sessionsBySpot[(int)$s['spot_id']][] = $s;
        }

        $forecastsById = get_all_spot_forecasts($pdo, $spots);
        $spotCards = [];
        foreach ($spots as $sp) {
            $forecast = $forecastsById[(int)$sp['id']];
            $spotSessions = $sessionsBySpot[(int)$sp['id']] ?? [];
            $status = compute_spot_water_status(array_slice($spotSessions, 0, 5));
            $spotCards[] = [
                'spot' => $sp,
                'forecast' => $forecast,
                'status' => $status,
                'session_count' => count($spotSessions),
            ];
        }

        render_page('home', [
            'pageTitle' => t('title.home') . ' — ' . APP_NAME,
            'activeRoute' => '/',
            'analytics' => $analytics,
            'spotCards' => $spotCards,
            'recentSessions' => array_slice($allSessions, 0, 5),
        ]);
        exit;
    }

    // Route: GET /spot
    if ($uriPath === '/spot' && $method === 'GET') {
        $slug = trim((string)($_GET['slug'] ?? ''));
        $spot = $slug !== '' ? fetch_spot_by_slug($pdo, $slug) : null;
        if ($spot === null) {
            http_response_code(404);
            render_page('not_found', [
                'pageTitle' => t('title.spot_404') . ' — ' . APP_NAME,
                'activeRoute' => '/',
            ]);
            exit;
        }

        $forecast = get_spot_forecast($pdo, $spot, false);
        $spotSessions = fetch_sessions_by_spot($pdo, (int)$spot['id'], 15);
        $status = compute_spot_water_status(array_slice($spotSessions, 0, 5));

        render_page('spot', [
            'pageTitle' => $spot['name'] . ' (' . $spot['city'] . ') — ' . APP_NAME,
            'activeRoute' => '/',
            'spot' => $spot,
            'forecast' => $forecast,
            'status' => $status,
            'spotSessions' => $spotSessions,
        ]);
        exit;
    }

    // Route: POST /spot/refresh
    if ($uriPath === '/spot/refresh' && $method === 'POST') {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            set_flash('error', t('flash.csrf'));
            header('Location: /', true, 303);
            exit;
        }
        $slug = trim((string)($_POST['slug'] ?? ''));
        $spot = $slug !== '' ? fetch_spot_by_slug($pdo, $slug) : null;
        if ($spot !== null) {
            get_spot_forecast($pdo, $spot, true);
            set_flash('success', t('flash.refreshed', ['spot' => $spot['name']]));
            header('Location: /spot?slug=' . urlencode($slug), true, 303);
            exit;
        }
        header('Location: /', true, 303);
        exit;
    }

    // Route: GET /log or POST /log
    if ($uriPath === '/log') {
        $errors = [];
        $old = [
            'spot_id' => '',
            'waterman_name' => '',
            'session_date' => date('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '10:30',
            'swimmers_count' => '0',
            'nautical_users_count' => '1',
            'boats_fishing' => '0',
            'boats_leisure' => '0',
            'boats_sailing' => '0',
            'products' => [],
            'pollution_observed' => 'aucune',
            'health_symptoms' => 'aucun',
            'notes' => '',
        ];

        if (!empty($_GET['spot'])) {
            $pre = fetch_spot_by_slug($pdo, (string)$_GET['spot']);
            if ($pre !== null) {
                $old['spot_id'] = (string)$pre['id'];
            }
        }

        if ($method === 'POST') {
            $old = array_merge($old, $_POST);
            if (!isset($_POST['products']) || !is_array($_POST['products'])) {
                $old['products'] = [];
            }

            if (!verify_csrf($_POST['csrf_token'] ?? null)) {
                $errors['csrf'] = t('err.csrf');
            } else {
                $result = validate_and_create_session($pdo, $_POST, $spotsById);
                if ($result['ok']) {
                    $durText = format_duration_hhmm((int)$result['duration']);
                    set_flash('success', t('flash.saved', ['duration' => $durText]));
                    header('Location: /dashboard', true, 303);
                    exit;
                }
                $errors = $result['errors'];
            }
        }

        render_page('log_form', [
            'pageTitle' => t('title.log') . ' — ' . APP_NAME,
            'activeRoute' => '/log',
            'spots' => $spots,
            'errors' => $errors,
            'old' => $old,
        ]);
        exit;
    }

    // Route: GET /dashboard
    if ($uriPath === '/dashboard' && $method === 'GET') {
        $filters = [
            'spot' => trim((string)($_GET['spot'] ?? '')),
            'from' => trim((string)($_GET['from'] ?? '')),
            'to' => trim((string)($_GET['to'] ?? '')),
            'pollution' => trim((string)($_GET['pollution'] ?? '')),
        ];

        $sessions = fetch_filtered_sessions($pdo, $filters);
        $analytics = build_dashboard_analytics($sessions);

        render_page('dashboard', [
            'pageTitle' => t('title.dashboard') . ' — ' . APP_NAME,
            'activeRoute' => '/dashboard',
            'spots' => $spots,
            'filters' => $filters,
            'sessions' => $sessions,
            'analytics' => $analytics,
        ]);
        exit;
    }

    // Route: GET /export
    if ($uriPath === '/export' && $method === 'GET') {
        $filters = [
            'spot' => trim((string)($_GET['spot'] ?? '')),
            'from' => trim((string)($_GET['from'] ?? '')),
            'to' => trim((string)($_GET['to'] ?? '')),
            'pollution' => trim((string)($_GET['pollution'] ?? '')),
        ];
        $sessions = fetch_filtered_sessions($pdo, $filters);
        $format = strtolower(trim((string)($_GET['format'] ?? 'csv')));

        if ($format === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="surfrider-sessions-' . gmdate('Ymd-His') . '.json"');
            echo json_encode([
                'exported_at' => gmdate('Y-m-d\TH:i:s\Z'),
                'source' => APP_NAME,
                'count' => count($sessions),
                'sessions' => array_map(static function (array $s): array {
                    $s['products_used'] = json_decode((string)$s['products_used'], true) ?? [];
                    return $s;
                }, $sessions),
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        }

        stream_csv_export($sessions);
        exit;
    }

    // 404 fallback
    http_response_code(404);
    render_page('not_found', [
        'pageTitle' => t('title.404') . ' — ' . APP_NAME,
        'activeRoute' => '',
    ]);
} catch (Throwable $ex) {
    log_app_error($ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Erreur serveur / Server error</title></head><body><h1>Erreur interne</h1><p>Une erreur est survenue. Veuillez réessayer.</p><p lang="en">Something went wrong. Please try again.</p></body></html>';
}
