<section class="wrap section">
    <header class="page-head">
        <p class="kicker"><?= e(t('auth.kicker')) ?></p>
        <h1><?= e(t('login.title')) ?></h1>
        <p class="page-intro"><?= e(t('login.intro')) ?></p>
    </header>

    <?php if ($error !== null): ?>
        <div class="errors" role="alert"><p><?= e($error) ?></p></div>
    <?php endif; ?>

    <form method="POST" action="/login" class="sheet sheet--narrow">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <div class="field">
            <label for="field-username"><?= e(t('auth.username')) ?></label>
            <input type="text" id="field-username" name="username" required autocomplete="username" maxlength="30" value="<?= e($username) ?>">
        </div>
        <div class="field">
            <label for="field-password"><?= e(t('auth.password')) ?></label>
            <input type="password" id="field-password" name="password" required autocomplete="current-password">
        </div>

        <div class="sheet-foot">
            <button type="submit" class="btn btn--primary"><?= e(t('login.submit')) ?></button>
            <a href="/register?next=<?= e(urlencode($next)) ?>" class="link-arrow"><?= e(t('login.no_account')) ?></a>
        </div>
        <p class="hint hint--after"><?= e(t('login.demo')) ?></p>
    </form>
</section>
