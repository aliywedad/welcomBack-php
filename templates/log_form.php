<section class="section">
    <div class="container form-container">
        <div class="section-head">
            <div>
                <h1>Déclarer une session waterman</h1>
                <p class="section-desc">
                    Fiche numérique Surfrider : la durée de baignade (<code>hh:mm</code>) est calculée automatiquement côté serveur en PHP.
                </p>
            </div>
        </div>

        <?php if ($errors !== []): ?>
            <div class="alert alert-error error-summary" role="alert" aria-labelledby="error-summary-title">
                <?= svg_icon('alert-triangle', 'icon-md') ?>
                <div>
                    <h2 id="error-summary-title">Veuillez corriger les champs suivants :</h2>
                    <ul>
                        <?php foreach ($errors as $field => $msg): ?>
                            <li><a href="#field-<?= e($field) ?>"><?= e($msg) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="/log" class="glass-card surfrider-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <fieldset class="form-section">
                <legend>1. Identification du prélèvement &amp; horaire</legend>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="field-spot_id">Spot &amp; Ville <span class="req">*</span></label>
                        <select id="field-spot_id" name="spot_id" required<?= isset($errors['spot_id']) ? ' aria-invalid="true" aria-describedby="err-spot_id"' : '' ?>>
                            <option value="">-- Choisir un spot --</option>
                            <?php foreach ($spots as $sp): ?>
                                <option value="<?= e((string)$sp['id']) ?>"<?= (string)$old['spot_id'] === (string)$sp['id'] ? ' selected' : '' ?>>
                                    <?= e($sp['city']) ?> — <?= e($sp['name']) ?> (<?= e($sp['region']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['spot_id'])): ?>
                            <p id="err-spot_id" class="field-error"><?= e($errors['spot_id']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="field-waterman_name">Nom / Pseudo du waterman <span class="req">*</span></label>
                        <input
                            type="text"
                            id="field-waterman_name"
                            name="waterman_name"
                            maxlength="80"
                            required
                            placeholder="Ex. Camille L."
                            value="<?= e((string)$old['waterman_name']) ?>"
                            <?= isset($errors['waterman_name']) ? ' aria-invalid="true" aria-describedby="err-waterman_name"' : '' ?>
                        >
                        <?php if (isset($errors['waterman_name'])): ?>
                            <p id="err-waterman_name" class="field-error"><?= e($errors['waterman_name']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="field-session_date">Date de la session <span class="req">*</span></label>
                        <input
                            type="date"
                            id="field-session_date"
                            name="session_date"
                            required
                            value="<?= e((string)$old['session_date']) ?>"
                            <?= isset($errors['session_date']) ? ' aria-invalid="true" aria-describedby="err-session_date"' : '' ?>
                        >
                        <?php if (isset($errors['session_date'])): ?>
                            <p id="err-session_date" class="field-error"><?= e($errors['session_date']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="field-start_time">Heure début baignade <span class="req">*</span></label>
                        <input
                            type="time"
                            id="field-start_time"
                            name="start_time"
                            required
                            value="<?= e((string)$old['start_time']) ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="field-end_time">Heure fin baignade <span class="req">*</span></label>
                        <input
                            type="time"
                            id="field-end_time"
                            name="end_time"
                            required
                            value="<?= e((string)$old['end_time']) ?>"
                            <?= isset($errors['end_time']) ? ' aria-invalid="true" aria-describedby="err-end_time"' : '' ?>
                        >
                        <?php if (isset($errors['end_time'])): ?>
                            <p id="err-end_time" class="field-error"><?= e($errors['end_time']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </fieldset>

            <fieldset class="form-section">
                <legend>2. Fréquentation observée sur le spot</legend>

                <div class="form-grid-5">
                    <div class="form-group">
                        <label for="field-swimmers_count">Baigneurs</label>
                        <input type="number" id="field-swimmers_count" name="swimmers_count" min="0" max="5000" value="<?= e((string)$old['swimmers_count']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="field-nautical_users_count">Pratiquants nautiques</label>
                        <input type="number" id="field-nautical_users_count" name="nautical_users_count" min="0" max="5000" value="<?= e((string)$old['nautical_users_count']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="field-boats_fishing">Bateaux de pêche</label>
                        <input type="number" id="field-boats_fishing" name="boats_fishing" min="0" max="5000" value="<?= e((string)$old['boats_fishing']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="field-boats_leisure">Bateaux de loisir</label>
                        <input type="number" id="field-boats_leisure" name="boats_leisure" min="0" max="5000" value="<?= e((string)$old['boats_leisure']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="field-boats_sailing">Bateaux à voiles</label>
                        <input type="number" id="field-boats_sailing" name="boats_sailing" min="0" max="5000" value="<?= e((string)$old['boats_sailing']) ?>">
                    </div>
                </div>
            </fieldset>

            <fieldset class="form-section">
                <legend>3. Produits utilisés dans la journée par le waterman</legend>
                <p class="field-help">Sélectionnez tous les produits appliqués ou manipulés avant la mise à l'eau.</p>

                <div class="checkbox-grid">
                    <?php $oldProds = is_array($old['products'] ?? null) ? $old['products'] : []; ?>
                    <?php foreach (SURFRIDER_PRODUCTS as $key => $label): ?>
                        <label class="checkbox-pill" for="prod-<?= e($key) ?>">
                            <input
                                type="checkbox"
                                id="prod-<?= e($key) ?>"
                                name="products[]"
                                value="<?= e($key) ?>"
                                <?= in_array($key, $oldProds, true) ? ' checked' : '' ?>
                            >
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset class="form-section">
                <legend>4. État du milieu &amp; santé post-session</legend>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="field-pollution_observed">Pollution ou déchets observés</label>
                        <select id="field-pollution_observed" name="pollution_observed">
                            <?php foreach (POLLUTION_LEVELS as $key => $label): ?>
                                <option value="<?= e($key) ?>"<?= ($old['pollution_observed'] ?? 'aucune') === $key ? ' selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="field-health_symptoms">Symptômes ressentis après la session</label>
                        <select id="field-health_symptoms" name="health_symptoms">
                            <?php foreach (HEALTH_SYMPTOMS as $key => $label): ?>
                                <option value="<?= e($key) ?>"<?= ($old['health_symptoms'] ?? 'aucun') === $key ? ' selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="field-notes">Observations complémentaires (déchets, odeur, rejet pluvial, qualité des vagues)</label>
                    <textarea id="field-notes" name="notes" rows="3" maxlength="600" placeholder="Optionnel — décrivez ce que vous avez constaté sur le spot..."><?= e((string)($old['notes'] ?? '')) ?></textarea>
                </div>
            </fieldset>

            <div class="form-actions">
                <a href="/" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <?= svg_icon('check-circle', 'icon-sm') ?>
                    <span>Enregistrer le relevé Surfrider</span>
                </button>
            </div>
        </form>
    </div>
</section>
