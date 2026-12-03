<?php
$invalid = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="err-' . e($field) . '"' : '';
};
$errorMsg = static function (string $field) use ($errors): string {
    return isset($errors[$field])
        ? '<p class="field-error" id="err-' . e($field) . '">' . e($errors[$field]) . '</p>'
        : '';
};
?>
<section class="wrap section">
    <header class="page-head">
        <p class="kicker"><?= e(t('auth.kicker')) ?></p>
        <h1><?= e(t('register.title')) ?></h1>
        <p class="page-intro"><?= e(t('register.intro')) ?></p>
    </header>

    <?php if (isset($errors['form'])): ?>
        <div class="errors" role="alert"><p><?= e($errors['form']) ?></p></div>
    <?php endif; ?>

    <form method="POST" action="/register" class="sheet sheet--narrow" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <?= honeypot_field() ?>

        <div class="field">
            <label for="field-username"><?= e(t('auth.username')) ?> <span class="label-help"><?= e(t('register.username_help')) ?></span></label>
            <input type="text" id="field-username" name="username" required autocomplete="username" minlength="3" maxlength="30"
                   value="<?= e($old['username']) ?>"<?= $invalid('username') ?>>
            <?= $errorMsg('username') ?>
        </div>
        <div class="field">
            <label for="field-password"><?= e(t('auth.password')) ?> <span class="label-help"><?= e(t('register.password_help')) ?></span></label>
            <input type="password" id="field-password" name="password" required autocomplete="new-password" minlength="8"<?= $invalid('password') ?>>
            <?= $errorMsg('password') ?>
        </div>
        <div class="field">
            <label for="field-password_confirm"><?= e(t('register.confirm')) ?></label>
            <input type="password" id="field-password_confirm" name="password_confirm" required autocomplete="new-password"<?= $invalid('password_confirm') ?>>
            <?= $errorMsg('password_confirm') ?>
        </div>

        <ul class="checks checks--single">
            <li>
                <input type="checkbox" id="field-consent" name="consent" value="1" required<?= $invalid('consent') ?>>
                <label for="field-consent"><?= e(t('register.consent')) ?></label>
            </li>
        </ul>
        <?= $errorMsg('consent') ?>

        <div class="sheet-foot">
            <button type="submit" class="btn btn--primary"><?= e(t('register.submit')) ?></button>
            <a href="/login?next=<?= e(urlencode($next)) ?>" class="link-quiet"><?= e(t('register.have_account')) ?></a>
        </div>
    </form>
</section>
