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
require_once __DIR__ . '/../src/admin_service.php';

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

// Language switch from the FR | EN buttons. It is a POST so that browsers never trigger it on
// their own (link prefetching on hover used to flip the language back). Back to the same page.
if ($method === 'POST' && $uriPath === '/lang') {
    $choice = (string)($_POST['lang'] ?? '');
    if (in_array($choice, SUPPORTED_LANGS, true)) {
        remember_lang($choice);
    }
    $back = (string)($_POST['back'] ?? '/');
    $safe = str_starts_with($back, '/') && !str_starts_with($back, '//') && !str_contains($back, '\\')
        && !str_starts_with($back, '/lang');
    header('Location: ' . ($safe ? $back : '/'), true, 303);
    exit;
}

// Old ?lang=fr|en links (browser history, address-bar autocomplete, prefetch) must never change
// the language: only the FR | EN buttons do. Strip the parameter and keep the saved choice.
if ($method === 'GET' && isset($_GET['lang'])) {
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

/** Logged-in admin; anyone else gets a 403 page (and visitors are sent to log in first). */
function require_admin(): array
{
    $user = require_user();
    if (!is_admin($user)) {
        http_response_code(403);
        render_page('forbidden', ['pageTitle' => t('title.403') . ' — ' . APP_NAME, 'activeRoute' => '']);
        exit;
    }
    return $user;
}

/** Back to the admin page the action came from (tab and filters kept), never elsewhere. */
function admin_back(): never
{
    $back = (string)($_POST['back'] ?? '');
    redirect(str_starts_with($back, '/admin') && !str_contains($back, '//') ? $back : '/admin');
}

try {
    $pdo = get_db();
    bootstrap_admin_from_env($pdo);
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
                    $flag = $pdo->prepare('SELECT is_admin FROM users WHERE id = :id');
                    $flag->execute([':id' => $result['user']['id']]);
                    if ((int)$flag->fetchColumn() === 1 && ($newAlerts = count_new_alerts($pdo)) > 0) {
                        set_flash('alert', t('admin.flash.login_alerts', ['n' => $newAlerts, 'litter' => count_new_alerts($pdo, 'dechets')]));
                        redirect('/admin');
                    }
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

    // Route: GET /admin — alerts inbox, reports, accounts (admins only)
    if ($uriPath === '/admin' && $method === 'GET') {
        $admin = require_admin();
        $tab = in_array($_GET['tab'] ?? '', ['alerts', 'sessions', 'users'], true) ? $_GET['tab'] : 'alerts';
        $status = in_array($_GET['status'] ?? '', ['new', 'handled', 'all'], true) ? $_GET['status'] : 'new';
        $kind = in_array($_GET['kind'] ?? '', ALERT_KINDS, true) ? $_GET['kind'] : '';
        $query = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60, 'UTF-8');

        render_page('admin', [
            'pageTitle' => t('title.admin') . ' — ' . APP_NAME,
            'activeRoute' => '/admin',
            'admin' => $admin,
            'tab' => $tab,
            'status' => $status,
            'kind' => $kind,
            'query' => $query,
            'stats' => build_admin_stats($pdo),
            'alerts' => $tab === 'alerts' ? fetch_alerts($pdo, $status, $kind) : [],
            'adminSessions' => $tab === 'sessions' ? fetch_admin_sessions($pdo, $query) : [],
            'users' => $tab === 'users' ? fetch_admin_users($pdo) : [],
            'createErrors' => $_SESSION['admin_create_errors'] ?? [],
            'createOld' => $_SESSION['admin_create_old'] ?? '',
        ]);
        unset($_SESSION['admin_create_errors'], $_SESSION['admin_create_old']);
        exit;
    }

    // Route: POST /admin/alert — mark one alert handled / reopen it, or handle all
    if ($uriPath === '/admin/alert' && $method === 'POST') {
        $admin = require_admin();
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            set_flash('error', t('flash.csrf'));
            admin_back();
        }
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'handle_all') {
            $kind = in_array($_POST['kind'] ?? '', ALERT_KINDS, true) ? (string)$_POST['kind'] : '';
            $n = handle_all_alerts($pdo, (int)$admin['id'], $kind);
            set_flash('success', t('admin.flash.handled_all', ['n' => $n]));
        } else {
            $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
            if ($sessionId !== false && set_alert_handled($pdo, (int)$sessionId, (int)$admin['id'], $action === 'handle')) {
                set_flash('success', t($action === 'handle' ? 'admin.flash.handled' : 'admin.flash.reopened'));
            }
        }
        admin_back();
    }

    // Route: POST /admin/session/delete — remove any report (spam, test, duplicate)
    if ($uriPath === '/admin/session/delete' && $method === 'POST') {
        require_admin();
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            set_flash('error', t('flash.csrf'));
        } elseif ($sessionId !== false && admin_delete_session($pdo, (int)$sessionId)) {
            set_flash('success', t('flash.deleted'));
        }
        admin_back();
    }

    // Route: POST /admin/user — promote, demote or delete an account
    if ($uriPath === '/admin/user' && $method === 'POST') {
        $admin = require_admin();
        $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $action = (string)($_POST['action'] ?? '');
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            set_flash('error', t('flash.csrf'));
        } elseif ($targetId === false) {
            set_flash('error', t('admin.err.not_found'));
        } else {
            $error = match ($action) {
                'promote' => set_user_admin($pdo, (int)$targetId, true, (int)$admin['id']),
                'demote' => set_user_admin($pdo, (int)$targetId, false, (int)$admin['id']),
                'delete' => admin_delete_user($pdo, (int)$targetId, (int)$admin['id'], ($_POST['with_sessions'] ?? '') === '1'),
                default => t('admin.err.not_found'),
            };
            set_flash($error === null ? 'success' : 'error', $error ?? t('admin.flash.user_' . $action));
        }
        admin_back();
    }

    // Route: POST /admin/create — create a new admin account
    if ($uriPath === '/admin/create' && $method === 'POST') {
        require_admin();
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            set_flash('error', t('flash.csrf'));
            redirect('/admin?tab=users');
        }
        $username = (string)($_POST['username'] ?? '');
        $result = create_admin_account($pdo, $username, (string)($_POST['password'] ?? ''), (string)($_POST['password_confirm'] ?? ''));
        if ($result['ok']) {
            set_flash('success', t('admin.flash.created', ['name' => trim($username)]));
        } else {
            $_SESSION['admin_create_errors'] = $result['errors'];
            $_SESSION['admin_create_old'] = mb_substr(trim($username), 0, 30, 'UTF-8');
        }
        redirect('/admin?tab=users#creer-admin');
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
