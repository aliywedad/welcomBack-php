<?php
declare(strict_types=1);

/**
 * Create the first admin (or promote an existing account) from the command line.
 * The admin role can never be obtained through the public site.
 *
 *   docker compose exec surfrider php bin/make-admin.php <pseudo>              promote an existing account
 *   docker compose exec surfrider php bin/make-admin.php <pseudo> <password>   create a new admin account
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
require_once $root . '/src/config.php';
require_once $root . '/src/i18n.php';
require_once $root . '/src/helpers.php';
require_once $root . '/src/db.php';
require_once $root . '/src/admin_service.php';

$username = trim((string)($argv[1] ?? ''));
$password = (string)($argv[2] ?? '');
if ($username === '') {
    fwrite(STDERR, "Usage: php bin/make-admin.php <pseudo> [password]\n");
    exit(1);
}

$pdo = get_db();
$stmt = $pdo->prepare('UPDATE users SET is_admin = 1 WHERE username = :u AND is_admin = 0');
$stmt->execute([':u' => $username]);
if ($stmt->rowCount() === 1) {
    echo "OK: « {$username} » est maintenant administrateur.\n";
    exit(0);
}

$check = $pdo->prepare('SELECT is_admin FROM users WHERE username = :u');
$check->execute([':u' => $username]);
if ($check->fetchColumn() !== false) {
    echo "OK: « {$username} » est déjà administrateur.\n";
    exit(0);
}

if ($password === '') {
    fwrite(STDERR, "Ce compte n'existe pas. Donnez un mot de passe (10 caractères min.) pour le créer.\n");
    exit(1);
}
$result = create_admin_account($pdo, $username, $password);
if (!$result['ok']) {
    fwrite(STDERR, 'Erreur : ' . implode(' ', $result['errors']) . "\n");
    exit(1);
}
echo "OK: compte administrateur « {$username} » créé.\n";
