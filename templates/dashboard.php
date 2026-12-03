<?php
$exportQuery = http_build_query(array_filter($filters, static fn($v) => $v !== ''));
$csvUrl = '/export?format=csv' . ($exportQuery !== '' ? '&' . $exportQuery : '');
$jsonUrl = '/export?format=json' . ($exportQuery !== '' ? '&' . $exportQuery : '');
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h1>Observatoire &amp; extraction Surfrider</h1>
                <p class="section-desc">
                    Visualisation des temps d'exposition, produits utilisés et alertes littorales pour appuyer le plaidoyer européen toute l'année.
                </p>
            </div>
            <div class="export-actions">
                <a href="<?= e($csvUrl) ?>" class="btn btn-secondary">
                    <?= svg_icon('download', 'icon-sm') ?>
                    <span>Export CSV</span>
                </a>
                <a href="<?= e($jsonUrl) ?>" class="btn btn-primary">
                    <?= svg_icon('download', 'icon-sm') ?>
                    <span>Export JSON</span>
                </a>
            </div>
        </div>

        <form method="GET" action="/dashboard" class="filter-bar glass-card" aria-label="Filtrer les relevés Surfrider">
            <div class="filter-field">
                <label for="filter-spot">Spot</label>
                <select id="filter-spot" name="spot">
                    <option value="">Tous les spots</option>
                    <?php foreach ($spots as $sp): ?>
                        <option value="<?= e($sp['slug']) ?>"<?= $filters['spot'] === $sp['slug'] ? ' selected' : '' ?>>
                            <?= e($sp['city']) ?> — <?= e($sp['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-field">
                <label for="filter-from">Du</label>
                <input type="date" id="filter-from" name="from" value="<?= e($filters['from']) ?>">
            </div>

            <div class="filter-field">
                <label for="filter-to">Au</label>
                <input type="date" id="filter-to" name="to" value="<?= e($filters['to']) ?>">
            </div>

            <div class="filter-field">
                <label for="filter-pollution">État du milieu</label>
                <select id="filter-pollution" name="pollution">
                    <option value="">Tous les états</option>
                    <?php foreach (POLLUTION_LEVELS as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $filters['pollution'] === $key ? ' selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary btn-sm">
                    <?= svg_icon('filter', 'icon-xs') ?>
                    <span>Filtrer</span>
                </button>
                <a href="/dashboard" class="btn btn-secondary btn-sm">Réinitialiser</a>
            </div>
        </form>

        <div class="kpi-grid kpi-grid-4">
            <div class="kpi-box glass-card">
                <span class="kpi-label">Sessions filtrées</span>
                <strong class="kpi-value mono"><?= e((string)$analytics['total_sessions']) ?></strong>
            </div>
            <div class="kpi-box glass-card">
                <span class="kpi-label">Exposition totale à l'eau</span>
                <strong class="kpi-value mono"><?= e(format_duration_hhmm((int)$analytics['total_minutes'])) ?></strong>
                <span class="kpi-sub"><?= e(number_format((float)$analytics['total_hours'], 1, ',', ' ')) ?> heures cumulées</span>
            </div>
            <div class="kpi-box glass-card">
                <span class="kpi-label">Observations pollution / déchets</span>
                <strong class="kpi-value mono <?= $analytics['pollution_alerts'] > 0 ? 'text-warn' : 'text-ok' ?>">
                    <?= e((string)$analytics['pollution_alerts']) ?>
                </strong>
            </div>
            <div class="kpi-box glass-card">
                <span class="kpi-label">Symptômes déclarés</span>
                <strong class="kpi-value mono <?= $analytics['symptom_cases'] > 0 ? 'text-danger' : 'text-ok' ?>">
                    <?= e((string)$analytics['symptom_cases']) ?>
                </strong>
            </div>
        </div>

        <div class="charts-grid">
            <article class="glass-card chart-card">
                <h2>Exposition cumulée par spot (en heures)</h2>
                <p class="chart-sub">Graphique SVG généré côté serveur en PHP pur (trié par durée décroissante).</p>
                <?= render_svg_horizontal_bar_chart(
                    $analytics['spot_hours_chart'],
                    'Heures d exposition cumulées par spot',
                    'h',
                    '#22C55E',
                    '#38BDF8'
                ) ?>
                <?php if ($analytics['spot_hours_chart'] !== []): ?>
                    <details class="a11y-table-toggle">
                        <summary>Voir les valeurs détaillées (tableau accessible)</summary>
                        <table class="data-table compact-table">
                            <thead>
                                <tr><th>Spot</th><th>Heures cumulées</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($analytics['spot_hours_chart'] as $row): ?>
                                    <tr>
                                        <td><?= e($row['label']) ?></td>
                                        <td class="mono"><?= e(number_format((float)$row['value'], 2, ',', ' ')) ?> h</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </details>
                <?php endif; ?>
            </article>

            <article class="glass-card chart-card">
                <h2>Produits déclarés avant mise à l'eau</h2>
                <p class="chart-sub">Fréquence des produits chimiques et cosmétiques recensés dans les sessions.</p>
                <?= render_svg_horizontal_bar_chart(
                    $analytics['products_chart'],
                    'Fréquence des produits utilisés par les watermen',
                    'sessions',
                    '#38BDF8',
                    '#F59E0B'
                ) ?>
                <?php if ($analytics['products_chart'] !== []): ?>
                    <details class="a11y-table-toggle">
                        <summary>Voir les valeurs détaillées (tableau accessible)</summary>
                        <table class="data-table compact-table">
                            <thead>
                                <tr><th>Produit</th><th>Sessions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($analytics['products_chart'] as $row): ?>
                                    <tr>
                                        <td><?= e($row['label']) ?></td>
                                        <td class="mono"><?= e((string)$row['value']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </details>
                <?php endif; ?>
            </article>
        </div>

        <div class="section-head section-head-spaced">
            <h2>Journal complet des sessions (<?= e((string)count($sessions)) ?>)</h2>
            <a href="/log" class="btn btn-primary btn-sm">
                <?= svg_icon('plus-circle', 'icon-xs') ?>
                <span>Nouvelle session</span>
            </a>
        </div>

        <?php if ($sessions === []): ?>
            <div class="glass-card empty-box">
                <p>Aucune session ne correspond aux filtres sélectionnés.</p>
                <a href="/dashboard" class="btn btn-secondary">Afficher toutes les sessions</a>
            </div>
        <?php else: ?>
            <div class="table-wrap glass-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Spot (Ville)</th>
                            <th>Waterman</th>
                            <th>Horaires &amp; Durée</th>
                            <th>Fréquentation (Baign. / Naut. / Bat.)</th>
                            <th>Produits</th>
                            <th>Pollution &amp; Santé</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessions as $s): ?>
                            <?php
                            $prods = json_decode((string)$s['products_used'], true) ?: [];
                            $prodLabels = array_map(static fn($k) => SURFRIDER_PRODUCTS[$k] ?? $k, $prods);
                            $totalBoats = (int)$s['boats_fishing'] + (int)$s['boats_leisure'] + (int)$s['boats_sailing'];
                            $pol = (string)$s['pollution_observed'];
                            ?>
                            <tr>
                                <td class="mono"><?= e($s['session_date']) ?></td>
                                <td>
                                    <a href="/spot?slug=<?= e(urlencode($s['spot_slug'])) ?>" class="table-link">
                                        <strong><?= e($s['spot_name']) ?></strong>
                                    </a>
                                    <div class="muted-text"><?= e($s['spot_city']) ?></div>
                                </td>
                                <td><?= e($s['waterman_name']) ?></td>
                                <td class="mono">
                                    <?= e($s['start_time']) ?> → <?= e($s['end_time']) ?>
                                    <div class="muted-text"><?= e(format_duration_hhmm((int)$s['duration_minutes'])) ?></div>
                                </td>
                                <td class="mono">
                                    <?= e((string)$s['swimmers_count']) ?> / <?= e((string)$s['nautical_users_count']) ?> / <?= e((string)$totalBoats) ?>
                                    <div class="muted-text">P:<?= e((string)$s['boats_fishing']) ?> L:<?= e((string)$s['boats_leisure']) ?> V:<?= e((string)$s['boats_sailing']) ?></div>
                                </td>
                                <td><?= $prodLabels !== [] ? e(implode(', ', $prodLabels)) : '<span class="muted-text">Aucun</span>' ?></td>
                                <td>
                                    <span class="tag <?= $pol === 'aucune' ? 'tag-ok' : 'tag-warn' ?>">
                                        <?= e(POLLUTION_LEVELS[$pol] ?? $pol) ?>
                                    </span>
                                    <?php if (($s['health_symptoms'] ?? 'aucun') !== 'aucun'): ?>
                                        <div class="symptom-note"><?= e(HEALTH_SYMPTOMS[$s['health_symptoms']] ?? $s['health_symptoms']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($s['notes'] !== ''): ?>
                                        <div class="table-note"><?= e($s['notes']) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
