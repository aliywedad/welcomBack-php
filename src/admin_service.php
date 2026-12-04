<?php
declare(strict_types=1);

/**
 * Administration: pollution / litter alerts, moderation of reports and accounts,
 * and creation of admin accounts. Every function here assumes the caller already
 * checked that the current user is an admin (see require_admin() in index.php).
 */

const ALERT_KINDS = ['dechets', 'bacterio', 'chimique', 'symptome'];

/** SQL condition that makes a report an alert: pollution seen or a symptom declared. */
const ALERT_WHERE = "(s.pollution_observed <> 'aucune' OR s.health_symptoms <> 'aucun')";

function is_admin(?array $user): bool
{
    return $user !== null && (int)($user['is_admin'] ?? 0) === 1;
}

function count_new_alerts(PDO $pdo, ?string $kind = null): int
{
    $sql = 'SELECT COUNT(*) FROM sessions s WHERE ' . ALERT_WHERE . ' AND s.alert_handled_at IS NULL';
    $params = [];
    if ($kind === 'symptome') {
        $sql .= " AND s.health_symptoms <> 'aucun'";
    } elseif ($kind !== null) {
        $sql .= ' AND s.pollution_observed = :k';
        $params[':k'] = $kind;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

/** Kinds carried by one report, e.g. ['dechets', 'symptome']. */
function alert_kinds_of(array $session): array
{
    $kinds = [];
    if (($session['pollution_observed'] ?? 'aucune') !== 'aucune') {
        $kinds[] = (string)$session['pollution_observed'];
    }
    if (($session['health_symptoms'] ?? 'aucun') !== 'aucun') {
        $kinds[] = 'symptome';
    }
    return $kinds;
}

/**
 * @param string $status new|handled|all
 * @param string $kind   ''|dechets|bacterio|chimique|symptome
 */
function fetch_alerts(PDO $pdo, string $status, string $kind, int $limit = 200): array
{
    $where = [ALERT_WHERE];
    $params = [];
    if ($status === 'new') {
        $where[] = 's.alert_handled_at IS NULL';
    } elseif ($status === 'handled') {
        $where[] = 's.alert_handled_at IS NOT NULL';
    }
    if ($kind === 'symptome') {
        $where[] = "s.health_symptoms <> 'aucun'";
    } elseif (in_array($kind, ALERT_KINDS, true)) {
        $where[] = 's.pollution_observed = :kind';
        $params[':kind'] = $kind;
    }

    $stmt = $pdo->prepare(
        'SELECT s.*, sp.slug AS spot_slug, sp.name AS spot_name, sp.city AS spot_city,
                u.username AS handled_by_name
         FROM sessions s
         INNER JOIN spots sp ON sp.id = s.spot_id
         LEFT JOIN users u ON u.id = s.alert_handled_by
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY (s.alert_handled_at IS NULL) DESC, s.created_at DESC, s.id DESC
         LIMIT :lim'
    );
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function set_alert_handled(PDO $pdo, int $sessionId, int $adminId, bool $handled): bool
{
    if ($handled) {
        $stmt = $pdo->prepare(
            'UPDATE sessions SET alert_handled_at = :t, alert_handled_by = :a
             WHERE id = :id AND alert_handled_at IS NULL'
        );
        $stmt->execute([':t' => gmdate('Y-m-d\TH:i:s\Z'), ':a' => $adminId, ':id' => $sessionId]);
    } else {
        $stmt = $pdo->prepare('UPDATE sessions SET alert_handled_at = NULL, alert_handled_by = NULL WHERE id = :id');
        $stmt->execute([':id' => $sessionId]);
    }
    return $stmt->rowCount() === 1;
}

/** Mark every open alert of a given kind (or all kinds) as handled. */
function handle_all_alerts(PDO $pdo, int $adminId, string $kind): int
{
    $sql = 'UPDATE sessions SET alert_handled_at = :t, alert_handled_by = :a
            WHERE id IN (SELECT s.id FROM sessions s WHERE ' . ALERT_WHERE . ' AND s.alert_handled_at IS NULL';
    $params = [':t' => gmdate('Y-m-d\TH:i:s\Z'), ':a' => $adminId];
    if ($kind === 'symptome') {
        $sql .= " AND s.health_symptoms <> 'aucun'";
    } elseif (in_array($kind, ALERT_KINDS, true)) {
        $sql .= ' AND s.pollution_observed = :k';
        $params[':k'] = $kind;
    }
    $stmt = $pdo->prepare($sql . ')');
    $stmt->execute($params);
    return $stmt->rowCount();
}

function admin_delete_session(PDO $pdo, int $sessionId): bool
{
    $stmt = $pdo->prepare('DELETE FROM sessions WHERE id = :id');
    $stmt->execute([':id' => $sessionId]);
    return $stmt->rowCount() === 1;
}

function fetch_admin_sessions(PDO $pdo, string $query, int $limit = 200): array
{
    $sql = 'SELECT s.*, sp.slug AS spot_slug, sp.name AS spot_name, sp.city AS spot_city
            FROM sessions s INNER JOIN spots sp ON sp.id = s.spot_id';
    $params = [];
    if ($query !== '') {
        // Search name, notes and spot; % and _ typed by the admin are matched literally.
        $like = '%' . addcslashes($query, '%_!') . '%';
        $sql .= " WHERE s.waterman_name LIKE :q1 ESCAPE '!' OR s.notes LIKE :q2 ESCAPE '!'
                  OR sp.name LIKE :q3 ESCAPE '!' OR sp.city LIKE :q4 ESCAPE '!'";
        $params = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
    }
    $sql .= ' ORDER BY s.created_at DESC, s.id DESC LIMIT :lim';
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function fetch_admin_users(PDO $pdo): array
{
    return $pdo->query(
        'SELECT u.id, u.username, u.is_admin, u.created_at,
                COUNT(s.id) AS session_count, MAX(s.session_date) AS last_session
         FROM users u LEFT JOIN sessions s ON s.user_id = u.id
         GROUP BY u.id
         ORDER BY u.is_admin DESC, u.created_at DESC'
    )->fetchAll();
}

function count_admins(PDO $pdo): int
{
    return (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_admin = 1')->fetchColumn();
}

/**
 * Promote or demote an account. An admin cannot change their own role,
 * and the last admin can never be demoted.
 *
 * @return string|null error message, or null on success
 */
function set_user_admin(PDO $pdo, int $targetId, bool $makeAdmin, int $actorId): ?string
{
    if ($targetId === $actorId) {
        return t('admin.err.self');
    }
    if (!$makeAdmin && count_admins($pdo) <= 1) {
        return t('admin.err.last_admin');
    }
    $stmt = $pdo->prepare('UPDATE users SET is_admin = :a WHERE id = :id');
    $stmt->execute([':a' => $makeAdmin ? 1 : 0, ':id' => $targetId]);
    return $stmt->rowCount() === 1 ? null : t('admin.err.not_found');
}

/**
 * Delete an account. Its reports are kept (anonymous, the name stays on the report)
 * unless $withSessions is true, e.g. for spam.
 *
 * @return string|null error message, or null on success
 */
function admin_delete_user(PDO $pdo, int $targetId, int $actorId, bool $withSessions): ?string
{
    if ($targetId === $actorId) {
        return t('admin.err.self');
    }
    $stmt = $pdo->prepare('SELECT is_admin FROM users WHERE id = :id');
    $stmt->execute([':id' => $targetId]);
    $isAdmin = $stmt->fetchColumn();
    if ($isAdmin === false) {
        return t('admin.err.not_found');
    }
    if ((int)$isAdmin === 1 && count_admins($pdo) <= 1) {
        return t('admin.err.last_admin');
    }

    $pdo->beginTransaction();
    if ($withSessions) {
        $pdo->prepare('DELETE FROM sessions WHERE user_id = :id')->execute([':id' => $targetId]);
    }
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $targetId]);
    $pdo->commit();
    return null;
}

/**
 * Create an admin account (from the admin page or the command line).
 *
 * @return array{ok: bool, errors: array<string, string>}
 */
function create_admin_account(PDO $pdo, string $username, string $password, ?string $confirm = null): array
{
    $username = trim($username);
    $errors = [];
    if (!preg_match('/^[\p{L}\p{N} ._-]{3,30}$/u', $username)) {
        $errors['username'] = t('err.username');
    }
    if (mb_strlen($password, 'UTF-8') < 10 || strlen($password) > 200) {
        $errors['password'] = t('admin.err.password');
    } elseif ($confirm !== null && !hash_equals($password, $confirm)) {
        $errors['password_confirm'] = t('err.password_confirm');
    }
    if ($errors === []) {
        $exists = $pdo->prepare('SELECT 1 FROM users WHERE username = :u');
        $exists->execute([':u' => $username]);
        if ($exists->fetchColumn()) {
            $errors['username'] = t('err.username_taken');
        }
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $pdo->prepare('INSERT INTO users (username, password_hash, is_admin, created_at) VALUES (:u, :h, 1, :c)')->execute([
        ':u' => $username,
        ':h' => password_hash($password, PASSWORD_DEFAULT),
        ':c' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);
    return ['ok' => true, 'errors' => []];
}

/**
 * First admin for a hosted deployment: if SURFRIDER_ADMIN_USER and SURFRIDER_ADMIN_PASSWORD
 * are set and no admin exists yet, create that account (or promote it if it already exists).
 */
function bootstrap_admin_from_env(PDO $pdo): void
{
    $user = trim((string)getenv('SURFRIDER_ADMIN_USER'));
    $password = (string)getenv('SURFRIDER_ADMIN_PASSWORD');
    if ($user === '' || $password === '' || count_admins($pdo) > 0) {
        return;
    }
    $stmt = $pdo->prepare('UPDATE users SET is_admin = 1 WHERE username = :u AND is_admin = 0');
    $stmt->execute([':u' => $user]);
    if ($stmt->rowCount() === 0) {
        $result = create_admin_account($pdo, $user, $password);
        if (!$result['ok']) {
            log_app_error('Admin bootstrap failed: ' . implode(' ', $result['errors']));
        }
    }
}

function build_admin_stats(PDO $pdo): array
{
    $one = static fn(string $sql): int => (int)$pdo->query($sql)->fetchColumn();
    return [
        'new_alerts' => count_new_alerts($pdo),
        'new_litter' => count_new_alerts($pdo, 'dechets'),
        'sessions' => $one('SELECT COUNT(*) FROM sessions'),
        'sessions_week' => (static function () use ($pdo): int {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM sessions WHERE created_at >= :since');
            $stmt->execute([':since' => gmdate('Y-m-d', strtotime('-7 days'))]);
            return (int)$stmt->fetchColumn();
        })(),
        'users' => $one('SELECT COUNT(*) FROM users'),
        'admins' => $one('SELECT COUNT(*) FROM users WHERE is_admin = 1'),
    ];
}
