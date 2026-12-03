<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="/">Spots</a>
            <span aria-hidden="true">/</span>
            <span><?= e($spot['city']) ?> — <?= e($spot['name']) ?></span>
        </nav>

        <div class="spot-hero glass-card">
            <div class="spot-hero-main">
                <p class="spot-region">
                    <?= svg_icon('map-pin', 'icon-xs') ?>
                    <span><?= e($spot['city']) ?> · <?= e($spot['region']) ?> (<?= e((string)$spot['lat']) ?>, <?= e((string)$spot['lon']) ?>)</span>
                </p>
                <h1><?= e($spot['name']) ?></h1>
                <p class="spot-detail-note">
                    <strong>Fond marin :</strong> <?= e($spot['seabed_type']) ?> ·
                    <strong>Marée :</strong> <?= e($spot['tide_note']) ?> ·
                    <strong>Point de vue :</strong> <?= e($spot['webcam_label']) ?>
                </p>
                <div class="spot-status-bar">
                    <span class="status-badge status-<?= e($status['level']) ?>">
                        <?= svg_icon($status['icon'], 'icon-xs') ?>
                        <span><?= e($status['label']) ?></span>
                    </span>
                    <span class="status-detail"><?= e($status['detail']) ?></span>
                </div>
            </div>

            <div class="spot-hero-actions">
                <a href="/log?spot=<?= e(urlencode($spot['slug'])) ?>" class="btn btn-primary">
                    <?= svg_icon('plus-circle', 'icon-sm') ?>
                    <span>Déclarer une session ici</span>
                </a>
                <form method="POST" action="/spot/refresh">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="slug" value="<?= e($spot['slug']) ?>">
                    <button type="submit" class="btn btn-secondary">
                        <?= svg_icon('refresh', 'icon-sm') ?>
                        <span>Actualiser la météo marine</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="kpi-grid kpi-grid-4">
            <div class="kpi-box glass-card">
                <span class="kpi-label"><?= svg_icon('waves', 'icon-xs') ?> Hauteur &amp; période</span>
                <strong class="kpi-value mono"><?= e((string)$forecast['wave_height_m']) ?> m / <?= e((string)$forecast['wave_period_s']) ?> s</strong>
                <span class="kpi-sub">Direction <?= e(cardinal_direction((float)$forecast['wave_direction_deg'])) ?> (<?= e((string)$forecast['wave_direction_deg']) ?>°)</span>
            </div>
            <div class="kpi-box glass-card">
                <span class="kpi-label"><?= svg_icon('wind', 'icon-xs') ?> Vent 10m</span>
                <strong class="kpi-value mono"><?= e((string)$forecast['wind_speed_kmh']) ?> km/h</strong>
                <span class="kpi-sub">Secteur <?= e(cardinal_direction((float)$forecast['wind_direction_deg'])) ?> (<?= e((string)$forecast['wind_direction_deg']) ?>°)</span>
            </div>
            <div class="kpi-box glass-card">
                <span class="kpi-label"><?= svg_icon('thermometer', 'icon-xs') ?> Température de l'eau</span>
                <strong class="kpi-value mono"><?= e((string)$forecast['water_temp_c']) ?> °C</strong>
                <span class="kpi-sub">Source : <?= e($forecast['source_label']) ?></span>
            </div>
            <div class="kpi-box glass-card">
                <span class="kpi-label"><?= svg_icon('clock', 'icon-xs') ?> Dernière mise à jour</span>
                <strong class="kpi-value mono"><?= e($forecast['updated_at']) ?></strong>
                <span class="kpi-sub">État : <?= e($forecast['source']) ?></span>
            </div>
        </div>

        <div class="section-head section-head-spaced">
            <h2>Derniers relevés des watermen sur ce spot (<?= e((string)count($spotSessions)) ?>)</h2>
            <a href="/dashboard?spot=<?= e(urlencode($spot['slug'])) ?>" class="btn btn-outline btn-sm">
                <span>Filtrer dans l'observatoire</span>
                <?= svg_icon('arrow-right', 'icon-xs') ?>
            </a>
        </div>

        <?php if ($spotSessions === []): ?>
            <div class="glass-card empty-box">
                <p>Aucune session enregistrée pour ce spot pour le moment.</p>
                <a href="/log?spot=<?= e(urlencode($spot['slug'])) ?>" class="btn btn-primary">Être le premier à déclarer</a>
            </div>
        <?php else: ?>
            <div class="table-wrap glass-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Waterman</th>
                            <th>Créneau (Durée)</th>
                            <th>Fréquentation</th>
                            <th>Produits déclarés</th>
                            <th>Milieu &amp; santé</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($spotSessions as $s): ?>
                            <?php
                            $prods = json_decode((string)$s['products_used'], true) ?: [];
                            $prodLabels = array_map(static fn($k) => SURFRIDER_PRODUCTS[$k] ?? $k, $prods);
                            $totalBoats = (int)$s['boats_fishing'] + (int)$s['boats_leisure'] + (int)$s['boats_sailing'];
                            $pol = (string)$s['pollution_observed'];
                            ?>
                            <tr>
                                <td class="mono"><?= e($s['session_date']) ?></td>
                                <td><strong><?= e($s['waterman_name']) ?></strong></td>
                                <td class="mono"><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?> (<?= e(format_duration_hhmm((int)$s['duration_minutes'])) ?>)</td>
                                <td>
                                    <?= e((string)$s['swimmers_count']) ?> baign. ·
                                    <?= e((string)$s['nautical_users_count']) ?> naut. ·
                                    <?= e((string)$totalBoats) ?> bat.
                                </td>
                                <td><?= $prodLabels !== [] ? e(implode(', ', $prodLabels)) : '<span class="muted-text">Aucun</span>' ?></td>
                                <td>
                                    <span class="tag <?= $pol === 'aucune' ? 'tag-ok' : 'tag-warn' ?>">
                                        <?= e(POLLUTION_LEVELS[$pol] ?? $pol) ?>
                                    </span>
                                    <?php if (($s['health_symptoms'] ?? 'aucun') !== 'aucun'): ?>
                                        <div class="symptom-note">Symptôme : <?= e(HEALTH_SYMPTOMS[$s['health_symptoms']] ?? $s['health_symptoms']) ?></div>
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
