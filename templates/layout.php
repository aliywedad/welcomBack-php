<?php
$active = $activeRoute ?? '';
$lang = current_lang();
$me = current_user();
$navItems = [
    '/' => t('nav.spots'),
    '/dashboard' => t('nav.observatory'),
];
if ($me !== null) {
    $navItems['/me'] = t('nav.me');
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($pageTitle ?? APP_NAME) ?></title>
    <meta name="description" content="<?= e(t('meta.description')) ?>">
    <link rel="stylesheet" href="/assets/style.css?v=<?= e((string)@filemtime(ROOT_DIR . '/public/assets/style.css')) ?>">
</head>
<body>
    <a class="skip-link" href="#contenu"><?= e(t('skip')) ?></a>

    <header class="masthead">
        <div class="wrap masthead-top">
            <span><?= e(t('masthead.bulletin')) ?> &middot; <?= e(fmt_date(date('Y-m-d'), true)) ?></span>
            <span class="masthead-right">
                <span class="masthead-src"><?= e(t('masthead.sources')) ?></span>
                <nav class="lang" aria-label="<?= e(t('lang.label')) ?>">
                    <a href="<?= e(lang_switch_url('fr')) ?>" lang="fr" hreflang="fr"<?= $lang === 'fr' ? ' aria-current="true"' : '' ?>>FR</a>
                    <a href="<?= e(lang_switch_url('en')) ?>" lang="en" hreflang="en"<?= $lang === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
                </nav>
            </span>
        </div>
        <div class="wrap masthead-main">
            <a class="brand" href="/">
                <svg class="brand-mark" viewBox="0 0 48 28" aria-hidden="true" focusable="false">
                    <path d="M2 21c5.5 0 6.8-7.6 12.4-7.6 4.9 0 5 5.3 9.4 5.3 4.7 0 5.1-11.6 12.6-15.2 3.1-1.5 6.6-.9 9.6.5-3.6-.2-6.6 1.4-7.9 4.8-1.6 4.4-.6 12.2-7.6 13.5-4.6.9-6-4.4-10.6-4.4-4.8 0-6.3 3.1-17.9 3.1z" fill="currentColor"/>
                    <path d="M2 26h44" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
                <span class="brand-text">
                    <span class="brand-kicker">Surfrider</span>
                    <span class="brand-name">WaterWatch</span>
                </span>
            </a>

            <nav class="nav" aria-label="<?= e(t('nav.label')) ?>">
                <?php foreach ($navItems as $href => $label): ?>
                    <a href="<?= e($href) ?>"<?= $active === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
                <a href="/log" class="btn btn--primary btn--small"<?= $active === '/log' ? ' aria-current="page"' : '' ?>><?= e(t('nav.log')) ?></a>
                <?php if ($me !== null): ?>
                    <form method="POST" action="/logout" class="nav-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="nav-link-btn"><?= e(t('nav.logout', ['name' => $me['username']])) ?></button>
                    </form>
                <?php else: ?>
                    <a href="/login"<?= $active === '/login' ? ' aria-current="page"' : '' ?>><?= e(t('nav.login')) ?></a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main id="contenu">
        <?php $flash = consume_flash(); ?>
        <?php if ($flash !== null): ?>
            <div class="wrap">
                <p class="notice notice--<?= $flash['type'] === 'error' ? 'error' : 'ok' ?>" role="status">
                    <?= e($flash['message']) ?>
                </p>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="colophon">
        <div class="wrap colophon-inner">
            <div>
                <p class="colophon-title">Surfrider WaterWatch</p>
                <p><?= e(t('footer.p1')) ?></p>
                <p class="colophon-small">
                    <?= e(t('footer.forecasts')) ?> <a href="https://open-meteo.com/">Open-Meteo</a> (CC BY 4.0).
                    <?= e(t('footer.disclaimer')) ?>
                </p>
            </div>
            <ul class="colophon-links">
                <li><a href="/export?format=csv"><?= e(t('footer.csv')) ?></a></li>
                <li><a href="/export?format=json"><?= e(t('footer.json')) ?></a></li>
            </ul>
        </div>
    </footer>
</body>
</html>
