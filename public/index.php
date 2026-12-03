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
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/marine_api.php';
require_once __DIR__ . '/../src/svg_charts.php';
require_once __DIR__ . '/../src/session_service.php';

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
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

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

/** Logged-in surfer, or a redirect to the login page that comes back here afterwards. */
function require_user(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('ok', t('flash.login_required'));
        redirect('/login?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    }
    return $user;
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
            $status = compute_spot_water_status(array_slice($spotSessions, 0, 5), $forecast['rain_48h_mm'] ?? null);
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
        $status = compute_spot_water_status(array_slice($spotSessions, 0, 5), $forecast['rain_48h_mm'] ?? null);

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
            redirect('/');
        }
        $slug = trim((string)($_POST['slug'] ?? ''));
        $spot = $slug !== '' ? fetch_spot_by_slug($pdo, $slug) : null;
        if ($spot !== null) {
            get_spot_forecast($pdo, $spot, true);
            set_flash('success', t('flash.refreshed', ['spot' => $spot['name']]));
            redirect('/spot?slug=' . urlencode($slug));
        }
        redirect('/');
    }

    // Route: GET|POST /register
    if ($uriPath === '/register') {
        if (current_user() !== null) {
            redirect('/me');
        }
        $errors = [];
        $old = ['username' => ''];
        $next = safe_next($_POST['next'] ?? $_GET['next'] ?? null);

        if ($method === 'POST') {
            $old['username'] = trim((string)($_POST['username'] ?? ''));
            if (!verify_csrf($_POST['csrf_token'] ?? null)) {
                $errors['form'] = t('err.csrf');
            } else {
                $result = register_user($pdo, $_POST);
                if ($result['ok']) {
                    login_user($result['user']);
                    set_flash('success', t('flash.welcome', ['name' => $result['user']['username']]));
                    redirect($next);
                }
                $errors = $result['errors'];
            }
        }

        render_page('register', [
            'pageTitle' => t('title.register') . ' — ' . APP_NAME,
            'activeRoute' => '/login',
            'errors' => $errors,
            'old' => $old,
            'next' => $next,
        ]);
        exit;
    }

    // Route: GET|POST /login
    if ($uriPath === '/login') {
        if (current_user() !== null) {
            redirect('/me');
        }
        $error = null;
        $username = '';
        $next = safe_next($_POST['next'] ?? $_GET['next'] ?? null);

        if ($method === 'POST') {
            $username = trim((string)($_POST['username'] ?? ''));
            if (!verify_csrf($_POST['csrf_token'] ?? null)) {
                $error = t('err.csrf');
            } else {
                $result = attempt_login($pdo, $_POST);
                if ($result['ok']) {
                    login_user($result['user']);
                    redirect($next);
                }
                $error = $result['error'];
            }
        }

        render_page('login', [
            'pageTitle' => t('title.login') . ' — ' . APP_NAME,
            'activeRoute' => '/login',
            'error' => $error,
            'username' => $username,
            'next' => $next,
        ]);
        exit;
    }

    // Route: POST /logout
    if ($uriPath === '/logout' && $method === 'POST') {
        if (verify_csrf($_POST['csrf_token'] ?? null)) {
            logout_user();
            set_flash('success', t('flash.logged_out'));
        }
        redirect('/');
    }

    // Route: GET /log or POST /log
    if ($uriPath === '/log') {
        $user = require_user();
        $errors = [];

        // Default times: a 1h30 session that just ended (or yesterday morning just after midnight).
        $now = time();
        $endTs = $now - ($now % 300);
        $startTs = $endTs - 90 * 60;
        if (date('Y-m-d', $startTs) !== date('Y-m-d', $endTs)) {
            $startTs = strtotime('yesterday 09:00');
            $endTs = strtotime('yesterday 10:30');
        }

        $old = [
            'spot_id' => '',
            'session_date' => date('Y-m-d', $endTs),
            'start_time' => date('H:i', $startTs),
            'end_time' => date('H:i', $endTs),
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

        $mySessions = fetch_user_sessions($pdo, (int)$user['id']);
        if ($mySessions !== []) {
            $old['spot_id'] = (string)$mySessions[0]['spot_id'];
        }

        // "Same as last time": copy where and who/what from one of my previous reports.
        $repeatId = filter_var($_GET['repeat'] ?? null, FILTER_VALIDATE_INT);
        $repeatOf = $repeatId !== false ? fetch_user_session($pdo, (int)$user['id'], (int)$repeatId) : null;
        if ($repeatOf !== null) {
            foreach (['spot_id', 'swimmers_count', 'nautical_users_count', 'boats_fishing', 'boats_leisure', 'boats_sailing'] as $field) {
                $old[$field] = (string)$repeatOf[$field];
            }
            $old['products'] = json_decode((string)$repeatOf['products_used'], true) ?: [];
        }

        if (!empty($_GET['spot'])) {
            $pre = fetch_spot_by_slug($pdo, (string)$_GET['spot']);
            if ($pre !== null) {
                $old['spot_id'] = (string)$pre['id'];
            }
        }

        if ($method === 'POST') {
            $old = array_merge($old, array_intersect_key($_POST, $old));
            if (!isset($_POST['products']) || !is_array($_POST['products'])) {
                $old['products'] = [];
            }

            if (!verify_csrf($_POST['csrf_token'] ?? null)) {
                $errors['csrf'] = t('err.csrf');
            } else {
                $badgesBefore = earned_badge_keys($pdo, (int)$user['id']);
                $result = validate_and_create_session($pdo, $_POST, $spotsById, $user);
                if ($result['ok']) {
                    $message = t('flash.saved', ['duration' => format_duration_hhmm((int)$result['duration'])]);
                    $newBadges = array_diff(earned_badge_keys($pdo, (int)$user['id']), $badgesBefore);
                    if ($newBadges !== []) {
                        $names = array_map(static fn(string $k): string => t('badge.' . $k), $newBadges);
                        $message .= ' ' . t('flash.new_badges', ['badges' => implode(', ', $names)]);
                    }
                    set_flash('success', $message);
                    redirect('/me');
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
            'user' => $user,
            'repeatOf' => $repeatOf,
        ]);
        exit;
    }

    // Route: GET /me — personal logbook
    if ($uriPath === '/me' && $method === 'GET') {
        $user = require_user();
        $mySessions = fetch_user_sessions($pdo, (int)$user['id']);
        $stats = build_surfer_stats($mySessions);

        render_page('me', [
            'pageTitle' => t('title.me') . ' — ' . APP_NAME,
            'activeRoute' => '/me',
            'user' => $user,
            'sessions' => $mySessions,
            'stats' => $stats,
            'badges' => build_surfer_badges($stats),
        ]);
        exit;
    }

    // Route: POST /me/delete — remove one of my own reports
    if ($uriPath === '/me/delete' && $method === 'POST') {
        $user = require_user();
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            set_flash('error', t('flash.csrf'));
        } elseif ($sessionId !== false && delete_user_session($pdo, (int)$user['id'], (int)$sessionId)) {
            set_flash('success', t('flash.deleted'));
        }
        redirect('/me');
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
