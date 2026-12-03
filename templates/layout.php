<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <title><?= e($pageTitle ?? APP_NAME) ?></title>
    <meta name="description" content="<?= e(APP_SUBTITLE) ?> — Application 100 % PHP from scratch pour la Nuit de l'Info 2026 (Sujet Surfrider).">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Aller au contenu principal</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="/">
                <span class="brand-mark"><?= svg_icon('waves', 'icon-brand') ?></span>
                <span class="brand-text">
                    <span class="brand-name"><?= e(APP_NAME) ?></span>
                    <span class="brand-tag">Observatoire Surfrider • 100% PHP</span>
                </span>
            </a>

            <nav class="main-nav" aria-label="Navigation principale">
                <a href="/" class="nav-link<?= ($activeRoute ?? '') === '/' ? ' is-active' : '' ?>"<?= ($activeRoute ?? '') === '/' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('compass', 'icon-sm') ?>
                    <span>Spots</span>
                </a>
                <a href="/dashboard" class="nav-link<?= ($activeRoute ?? '') === '/dashboard' ? ' is-active' : '' ?>"<?= ($activeRoute ?? '') === '/dashboard' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('bar-chart', 'icon-sm') ?>
                    <span>Observatoire</span>
                </a>
                <a href="/log" class="nav-cta<?= ($activeRoute ?? '') === '/log' ? ' is-active' : '' ?>"<?= ($activeRoute ?? '') === '/log' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('plus-circle', 'icon-sm') ?>
                    <span>Déclarer une session</span>
                </a>
            </nav>
        </div>
    </header>

    <main id="main-content" class="site-main">
        <?php $flash = consume_flash(); ?>
        <?php if ($flash !== null): ?>
            <div class="container">
                <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status" aria-live="polite">
                    <?= svg_icon($flash['type'] === 'error' ? 'alert-triangle' : 'check-circle', 'icon-md') ?>
                    <p><?= e($flash['message']) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <p class="footer-title"><?= e(APP_NAME) ?> — Nuit de l'Info 2026</p>
                <p class="footer-meta">Sujet 3 (Surfrider Foundation) • Défi <strong>Re-bienvenue au PHP</strong> (PHP 8 from scratch, PDO SQLite, 0 octet de JavaScript).</p>
            </div>
            <div class="footer-links">
                <a href="/export?format=csv" class="footer-link">
                    <?= svg_icon('download', 'icon-sm') ?>
                    <span>Export CSV</span>
                </a>
                <a href="/export?format=json" class="footer-link">
                    <?= svg_icon('download', 'icon-sm') ?>
                    <span>Export JSON</span>
                </a>
            </div>
        </div>
    </footer>
</body>
</html>
