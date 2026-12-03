<?php
/** Attributes + message helpers for inline, accessible field errors. */
$invalid = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="err-' . e($field) . '"' : '';
};
$errorMsg = static function (string $field) use ($errors): string {
    return isset($errors[$field])
        ? '<p class="field-error" id="err-' . e($field) . '">' . e($errors[$field]) . '</p>'
        : '';
};
$oldProds = is_array($old['products'] ?? null) ? $old['products'] : [];
$counts = [
    'swimmers_count' => [t('count.swimmers'), t('count.swimmers_help')],
    'nautical_users_count' => [t('count.nautical'), t('count.nautical_help')],
    'boats_fishing' => [t('count.fishing'), ''],
    'boats_leisure' => [t('count.leisure'), t('count.leisure_help')],
    'boats_sailing' => [t('count.sailing'), ''],
];
$req = '<span class="req" aria-hidden="true">*</span>';
?>
<section class="wrap section">
    <header class="page-head">
        <p class="kicker"><?= e(t('log.kicker')) ?></p>
        <h1><?= e(t('log.title')) ?></h1>
        <p class="page-intro"><?= e(t('log.intro')) ?></p>
        <?php if ($repeatOf !== null): ?>
            <p class="hint hint--box"><?= e(t('log.repeat_note', ['date' => fmt_date($repeatOf['session_date'])])) ?></p>
        <?php endif; ?>
    </header>

    <?php if ($errors !== []): ?>
        <div class="errors" role="alert" aria-labelledby="errors-titre">
            <h2 id="errors-titre"><?= e(t('log.not_saved')) ?></h2>
            <ul>
                <?php foreach ($errors as $field => $msg): ?>
                    <li><?php if ($field === 'csrf' || $field === 'form'): ?><?= e($msg) ?><?php else: ?><a href="#field-<?= e($field) ?>"><?= e($msg) ?></a><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="/log" class="sheet" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?= honeypot_field() ?>

        <fieldset>
            <legend><span class="sheet-num">1</span> <?= e(t('log.s1')) ?></legend>

            <div class="grid-2">
                <div class="field">
                    <label for="field-spot_id"><?= e(t('log.spot')) ?> <?= $req ?></label>
                    <select id="field-spot_id" name="spot_id" required<?= $invalid('spot_id') ?>>
                        <option value=""><?= e(t('log.choose_spot')) ?></option>
                        <?php foreach ($spots as $sp): ?>
                            <option value="<?= e((string)$sp['id']) ?>"<?= (string)$old['spot_id'] === (string)$sp['id'] ? ' selected' : '' ?>>
                                <?= e($sp['city']) ?> — <?= e($sp['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $errorMsg('spot_id') ?>
                </div>

                <div class="field">
                    <span class="field-label"><?= e(t('log.name')) ?></span>
                    <p class="field-static"><?= e($user['username']) ?> <span class="label-help"><?= e(t('log.name_help')) ?></span></p>
                </div>
            </div>

            <div class="grid-3">
                <div class="field">
                    <label for="field-session_date"><?= e(t('log.date')) ?> <?= $req ?></label>
                    <input type="date" id="field-session_date" name="session_date" required min="2000-01-01" max="<?= e(date('Y-m-d')) ?>"
                           value="<?= e((string)$old['session_date']) ?>"<?= $invalid('session_date') ?>>
                    <?= $errorMsg('session_date') ?>
                </div>
                <div class="field">
                    <label for="field-start_time"><?= e(t('log.start')) ?> <?= $req ?></label>
                    <input type="time" id="field-start_time" name="start_time" required
                           value="<?= e((string)$old['start_time']) ?>"<?= isset($errors['end_time']) ? ' aria-describedby="err-end_time"' : '' ?>>
                </div>
                <div class="field">
                    <label for="field-end_time"><?= e(t('log.end')) ?> <?= $req ?></label>
                    <input type="time" id="field-end_time" name="end_time" required
                           value="<?= e((string)$old['end_time']) ?>"<?= $invalid('end_time') ?>>
                    <?= $errorMsg('end_time') ?>
                </div>
            </div>
        </fieldset>

        <fieldset>
            <legend><span class="sheet-num">2</span> <?= e(t('log.s2')) ?></legend>
            <p class="hint"><?= e(t('log.s2_hint')) ?></p>

            <div class="grid-counts">
                <?php foreach ($counts as $field => [$label, $help]): ?>
                    <div class="field">
                        <label for="field-<?= e($field) ?>"><?= e($label) ?><?php if ($help !== ''): ?> <span class="label-help"><?= e($help) ?></span><?php endif; ?></label>
                        <input type="number" inputmode="numeric" id="field-<?= e($field) ?>" name="<?= e($field) ?>" min="0" max="5000"
                               value="<?= e((string)$old[$field]) ?>"<?= $invalid($field) ?>>
                        <?= $errorMsg($field) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset>
            <legend><span class="sheet-num">3</span> <?= e(t('log.s3')) ?></legend>
            <p class="hint"><?= e(t('log.s3_hint')) ?></p>

            <ul class="checks">
                <?php foreach (product_labels() as $key => $label): ?>
                    <li>
                        <input type="checkbox" id="prod-<?= e($key) ?>" name="products[]" value="<?= e($key) ?>"<?= in_array($key, $oldProds, true) ? ' checked' : '' ?>>
                        <label for="prod-<?= e($key) ?>"><?= e($label) ?></label>
                    </li>
                <?php endforeach; ?>
            </ul>
        </fieldset>

        <fieldset>
            <legend><span class="sheet-num">4</span> <?= e(t('log.s4')) ?></legend>

            <div class="grid-2">
                <div class="field">
                    <label for="field-pollution_observed"><?= e(t('log.pollution')) ?></label>
                    <select id="field-pollution_observed" name="pollution_observed"<?= $invalid('pollution_observed') ?>>
                        <?php foreach (pollution_labels() as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= ($old['pollution_observed'] ?? 'aucune') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $errorMsg('pollution_observed') ?>
                </div>
                <div class="field">
                    <label for="field-health_symptoms"><?= e(t('log.symptom')) ?></label>
                    <select id="field-health_symptoms" name="health_symptoms"<?= $invalid('health_symptoms') ?>>
                        <?php foreach (symptom_labels() as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= ($old['health_symptoms'] ?? 'aucun') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $errorMsg('health_symptoms') ?>
                </div>
            </div>

            <div class="field">
                <label for="field-notes"><?= e(t('log.notes')) ?> <span class="label-help"><?= e(t('log.notes_help')) ?></span></label>
                <textarea id="field-notes" name="notes" rows="3" maxlength="600"<?= $invalid('notes') ?>><?= e((string)($old['notes'] ?? '')) ?></textarea>
                <p class="hint"><?= e(t('log.notes_hint')) ?></p>
                <?= $errorMsg('notes') ?>
            </div>
        </fieldset>

        <div class="sheet-foot">
            <button type="submit" class="btn btn--primary"><?= e(t('log.submit')) ?></button>
            <a href="/" class="link-quiet"><?= e(t('log.cancel')) ?></a>
        </div>
    </form>
</section>
