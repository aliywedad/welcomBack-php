<?php
declare(strict_types=1);

/**
 * Surfer accounts: sign-up, login, logout, session user, brute-force throttling
 * and the honeypot field shared by public forms.
 */

const HONEYPOT_FIELD = 'website';

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) {
        return null;
    }
    $stmt = get_db()->prepare('SELECT id, username, is_admin, created_at FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch() ?: null;
    if ($user === null) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
}

function logout_user(): void
{
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
}

/** Only same-site absolute paths are accepted as a post-login destination. */
function safe_next(mixed $next): string
{
    if (!is_string($next) || !str_starts_with($next, '/') || str_starts_with($next, '//') || str_contains($next, '\\')) {
        return '/me';
    }
    return $next;
}

/** True when a bot filled the field hidden from humans. */
function honeypot_tripped(array $post): bool
{
    return trim((string)($post[HONEYPOT_FIELD] ?? '')) !== '';
}

function client_hash(): string
{
    return hash('sha256', 'waterwatch|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
}

function auth_throttled(PDO $pdo): bool
{
    $pdo->prepare('DELETE FROM auth_attempts WHERE attempted_at < :limit')
        ->execute([':limit' => time() - AUTH_WINDOW_SECONDS]);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM auth_attempts WHERE client_hash = :h');
    $stmt->execute([':h' => client_hash()]);
    return (int)$stmt->fetchColumn() >= AUTH_MAX_ATTEMPTS;
}

function record_auth_attempt(PDO $pdo): void
{
    $pdo->prepare('INSERT INTO auth_attempts (client_hash, attempted_at) VALUES (:h, :t)')
        ->execute([':h' => client_hash(), ':t' => time()]);
}

/**
 * @return array{ok: bool, errors: array<string, string>, user?: array}
 */
function register_user(PDO $pdo, array $post): array
{
    if (honeypot_tripped($post)) {
        return ['ok' => false, 'errors' => ['form' => t('err.spam')]];
    }
    if (auth_throttled($pdo)) {
        return ['ok' => false, 'errors' => ['form' => t('err.throttled')]];
    }

    $errors = [];
    $username = trim((string)($post['username'] ?? ''));
    $password = (string)($post['password'] ?? '');
    $confirm = (string)($post['password_confirm'] ?? '');

    if (!preg_match('/^[\p{L}\p{N} ._-]{3,30}$/u', $username)) {
        $errors['username'] = t('err.username');
    }
    if (mb_strlen($password, 'UTF-8') < 8 || strlen($password) > 200) {
        $errors['password'] = t('err.password');
    } elseif (!hash_equals($password, $confirm)) {
        $errors['password_confirm'] = t('err.password_confirm');
    }
    if (($post['consent'] ?? '') !== '1') {
        $errors['consent'] = t('err.consent');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $exists = $pdo->prepare('SELECT 1 FROM users WHERE username = :u');
    $exists->execute([':u' => $username]);
    if ($exists->fetchColumn()) {
        return ['ok' => false, 'errors' => ['username' => t('err.username_taken')]];
    }

    // Counted like a failed login so one client cannot mass-create accounts.
    record_auth_attempt($pdo);
    $pdo->prepare('INSERT INTO users (username, password_hash, created_at) VALUES (:u, :h, :c)')->execute([
        ':u' => $username,
        ':h' => password_hash($password, PASSWORD_DEFAULT),
        ':c' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);

    return ['ok' => true, 'errors' => [], 'user' => ['id' => (int)$pdo->lastInsertId(), 'username' => $username]];
}

/**
 * @return array{ok: bool, error?: string, user?: array}
 */
function attempt_login(PDO $pdo, array $post): array
{
    if (auth_throttled($pdo)) {
        return ['ok' => false, 'error' => t('err.throttled')];
    }

    $username = trim((string)($post['username'] ?? ''));
    $password = (string)($post['password'] ?? '');

    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = :u');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch() ?: null;

    // Verify against a real dummy hash for unknown users so response time does not reveal accounts.
    $dummyHash = '$2y$12$ybOajft4xhCAl5XPvSv65uen8gwjeogRQn5uWiIIBB5HpJXlTlIIC';
    $valid = password_verify($password, $user['password_hash'] ?? $dummyHash) && $user !== null;

    if (!$valid) {
        record_auth_attempt($pdo);
        return ['ok' => false, 'error' => t('err.login')];
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
            ->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
    }

    return ['ok' => true, 'user' => $user];
}

/** Hidden anti-bot field; humans never see or fill it (no JavaScript needed). */
function honeypot_field(): string
{
    return '<div class="hp" aria-hidden="true"><label for="hp-' . HONEYPOT_FIELD . '">' . e(t('hp.label')) . '</label>'
        . '<input type="text" id="hp-' . HONEYPOT_FIELD . '" name="' . HONEYPOT_FIELD . '" value="" tabindex="-1" autocomplete="off"></div>';
}
