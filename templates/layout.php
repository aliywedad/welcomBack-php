<?php
$active = $activeRoute ?? '';
$lang = current_lang();
$me = current_user();
// Admins see how many litter / pollution alerts are waiting, on every page.
$adminAlerts = is_admin($me) ? count_new_alerts(get_db()) : null;

// One list feeds both navigations: top app bar (wide screens) and bottom bar (phones).
$navItems = [
    ['href' => '/', 'label' => t('nav.spots'), 'icon' => 'waves'],
    ['href' => '/dashboard', 'label' => t('nav.observatory'), 'icon' => 'bar-chart'],
    ['href' => '/log', 'label' => t('nav.log_short'), 'icon' => 'plus-circle', 'mobileOnly' => true],
];
$navItems[] = $me !== null
    ? ['href' => '/me', 'label' => t('nav.me'), 'icon' => 'user']
    : ['href' => '/login', 'label' => t('nav.login'), 'icon' => 'log-in', 'mobileOnly' => true];
if ($adminAlerts !== null) {
    $navItems[] = ['href' => '/admin', 'label' => t('nav.admin'), 'icon' => 'shield-check', 'badge' => $adminAlerts];
}
$current = static fn(string $href): string => $active === $href ? ' aria-current="page"' : '';
$badge = static function (array $item): string {
    if (($item['badge'] ?? 0) < 1) {
        return '';
    }
    $n = (int)$item['badge'];
    return '<span class="badge-count">' . e((string)$n) . '<span class="visually-hidden"> — ' . e(t('nav.admin_alerts', ['n' => $n])) . '</span></span>';
};
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#F4FBFA">
    <title><?= e($pageTitle ?? APP_NAME) ?></title>
    <meta name="description" content="<?= e(t('meta.description')) ?>">
    <link rel="stylesheet" href="/assets/style.css?v=<?= e((string)@filemtime(ROOT_DIR . '/public/assets/style.css')) ?>">
</head>
<body>
    <a class="skip-link" href="#contenu"><?= e(t('skip')) ?></a>

    <header class="topbar">
        <div class="wrap topbar-inner">
            <a class="brand" href="/">
                <span class="brand-mark"><?= svg_icon('waves', 'icon') ?></span>
                <span class="brand-text">
                    <span class="brand-name">WaterWatch</span>
                    <span class="brand-kicker">Surfrider</span>
                </span>
            </a>

            <nav class="nav" aria-label="<?= e(t('nav.label')) ?>">
                <?php foreach ($navItems as $item): ?>
                    <?php if (!empty($item['mobileOnly'])) { continue; } ?>
                    <a href="<?= e($item['href']) ?>" class="nav-link"<?= $current($item['href']) ?>><?= e($item['label']) ?><?= $badge($item) ?></a>
                <?php endforeach; ?>
                <a href="/log" class="btn btn--primary"<?= $current('/log') ?>><?= svg_icon('plus-circle', 'icon') ?><?= e(t('nav.log')) ?></a>
            </nav>

            <div class="topbar-actions">
                <form method="POST" action="/lang" class="segmented" aria-label="<?= e(t('lang.label')) ?>">
                    <input type="hidden" name="back" value="<?= e((string)($_SERVER['REQUEST_URI'] ?? '/')) ?>">
                    <button type="submit" name="lang" value="fr" lang="fr" aria-pressed="<?= $lang === 'fr' ? 'true' : 'false' ?>" title="Français">FR</button>
                    <button type="submit" name="lang" value="en" lang="en" aria-pressed="<?= $lang === 'en' ? 'true' : 'false' ?>" title="English">EN</button>
                </form>
                <?php if ($me !== null): ?>
                    <form method="POST" action="/logout" class="nav-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="icon-btn" title="<?= e(t('nav.logout', ['name' => $me['username']])) ?>">
                            <?= svg_icon('log-out', 'icon') ?><span class="visually-hidden"><?= e(t('nav.logout', ['name' => $me['username']])) ?></span>
                        </button>
                    </form>
                <?php else: ?>
                    <a href="/login" class="btn btn--text topbar-login"<?= $current('/login') ?>><?= e(t('nav.login')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="contenu">
        <?php $flash = consume_flash(); ?>
        <?php if ($flash !== null): ?>
            <div class="wrap">
                <p class="notice notice--<?= in_array($flash['type'], ['error', 'alert'], true) ? e($flash['type']) : 'ok' ?>" role="status">
                    <?= svg_icon($flash['type'] === 'error' ? 'alert-triangle' : ($flash['type'] === 'alert' ? 'shield-check' : 'check-circle'), 'icon') ?>
                    <span><?= e($flash['message']) ?></span>
                </p>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="colophon">
        <div class="wrap colophon-inner">
            <div>
                <p class="colophon-title"><?= svg_icon('waves', 'icon') ?> Surfrider WaterWatch</p>
                <p><?= e(t('footer.p1')) ?></p>
                <p class="colophon-small">
                    <?= e(t('footer.forecasts')) ?> <a href="https://open-meteo.com/">Open-Meteo</a> (CC BY 4.0).
                    <?= e(t('footer.disclaimer')) ?>
                </p>
            </div>
            <ul class="colophon-links">
                <li><a href="/export?format=csv"><?= svg_icon('download', 'icon') ?><?= e(t('footer.csv')) ?></a></li>
                <li><a href="/export?format=json"><?= svg_icon('download', 'icon') ?><?= e(t('footer.json')) ?></a></li>
            </ul>
        </div>
    </footer>

    <nav class="navbar" aria-label="<?= e(t('nav.label')) ?>">
        <?php foreach ($navItems as $item): ?>
            <a href="<?= e($item['href']) ?>" class="navbar-item"<?= $current($item['href']) ?>>
                <span class="navbar-icon"><?= svg_icon($item['icon'], 'icon') ?><?= $badge($item) ?></span>
                <span class="navbar-label"><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</body>
</html>
