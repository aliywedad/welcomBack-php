<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <div class="pill-badge">
                <?= svg_icon('shield-check', 'icon-sm') ?>
                <span>Surveillance littorale toute l'année • Données citoyennes</span>
            </div>
            <h1>Préparez votre session.<br>Protégez l'océan.</h1>
            <p class="hero-lead">
                Consultez la houle, le vent et les alertes sanitaires en un coup d'œil avant d'aller à l'eau, puis enregistrez votre session en 30 secondes pour alimenter l'observatoire <strong>Surfrider Foundation</strong>.
            </p>
            <div class="hero-actions">
                <a href="/log" class="btn btn-primary">
                    <?= svg_icon('plus-circle', 'icon-sm') ?>
                    <span>Déclarer ma session</span>
                </a>
                <a href="/dashboard" class="btn btn-secondary">
                    <?= svg_icon('bar-chart', 'icon-sm') ?>
                    <span>Voir l'observatoire &amp; exports</span>
                </a>
            </div>
        </div>

        <aside class="hero-panel glass-card" aria-label="Indicateurs clés de l'observatoire">
            <div class="panel-header">
                <span class="status-dot" aria-hidden="true"></span>
                <span>Synthèse observatoire Surfrider</span>
            </div>
            <div class="kpi-grid">
                <div class="kpi-box">
                    <span class="kpi-label">Sessions relevées</span>
                    <strong class="kpi-value mono"><?= e((string)$analytics['total_sessions']) ?></strong>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Exposition cumulée</span>
                    <strong class="kpi-value mono"><?= e(number_format((float)$analytics['total_hours'], 1, ',', ' ')) ?> h</strong>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Spots suivis</span>
                    <strong class="kpi-value mono"><?= e((string)count($spotCards)) ?></strong>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Alertes signalées</span>
                    <strong class="kpi-value mono <?= $analytics['pollution_alerts'] > 0 ? 'text-warn' : 'text-ok' ?>">
                        <?= e((string)$analytics['pollution_alerts']) ?>
                    </strong>
                </div>
            </div>
            <p class="panel-footnote">
                Données issues des fiches waterman (baigneurs, bateaux, produits cosmétiques/chimiques, déchets et symptômes).
            </p>
        </aside>
    </div>
</section>

<section class="section" aria-labelledby="spots-heading">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 id="spots-heading">Conditions des spots &amp; état sanitaire</h2>
                <p class="section-desc">
                    Prévisions marines (Open-Meteo Marine avec cache 30 min &amp; repli local) croisées avec les derniers retours terrain des surfeurs.
                </p>
            </div>
            <a href="/log" class="btn btn-outline">
                <?= svg_icon('plus-circle', 'icon-sm') ?>
                <span>Ajouter un relevé</span>
            </a>
        </div>

        <div class="spots-grid">
            <?php foreach ($spotCards as $card): ?>
                <?php
                $sp = $card['spot'];
                $fc = $card['forecast'];
                $st = $card['status'];
                $isLive = ($fc['source'] ?? '') === 'live';
                ?>
                <article class="spot-card glass-card">
                    <div class="spot-card-top">
                        <div>
                            <p class="spot-region">
                                <?= svg_icon('map-pin', 'icon-xs') ?>
                                <span><?= e($sp['city']) ?> • <?= e($sp['region']) ?></span>
                            </p>
                            <h3 class="spot-name"><?= e($sp['name']) ?></h3>
                        </div>
                        <span class="status-badge status-<?= e($st['level']) ?>">
                            <?= svg_icon($st['icon'], 'icon-xs') ?>
                            <span><?= e($st['label']) ?></span>
                        </span>
                    </div>

                    <div class="telemetry-row">
                        <div class="telemetry-item">
                            <span class="telemetry-label"><?= svg_icon('waves', 'icon-xs') ?> Houle</span>
                            <strong class="mono"><?= e((string)$fc['wave_height_m']) ?> m · <?= e((string)$fc['wave_period_s']) ?> s</strong>
                        </div>
                        <div class="telemetry-item">
                            <span class="telemetry-label"><?= svg_icon('wind', 'icon-xs') ?> Vent</span>
                            <strong class="mono"><?= e((string)$fc['wind_speed_kmh']) ?> km/h <?= e(cardinal_direction((float)$fc['wind_direction_deg'])) ?></strong>
                        </div>
                        <div class="telemetry-item">
                            <span class="telemetry-label"><?= svg_icon('thermometer', 'icon-xs') ?> Eau</span>
                            <strong class="mono"><?= e((string)$fc['water_temp_c']) ?> °C</strong>
                        </div>
                    </div>

                    <p class="spot-meta">
                        <strong>Fond :</strong> <?= e($sp['seabed_type']) ?> ·
                        <strong>Relevés :</strong> <span class="mono"><?= e((string)$card['session_count']) ?></span>
                    </p>
                    <p class="telemetry-source">
                        <span class="source-tag source-<?= e($fc['source']) ?>"><?= $isLive ? 'DIRECT' : 'CACHE / LOCAL' ?></span>
                        <span><?= e($fc['source_label']) ?> (<?= e($fc['updated_at']) ?>)</span>
                    </p>

                    <div class="spot-card-actions">
                        <a href="/spot?slug=<?= e(urlencode($sp['slug'])) ?>" class="btn btn-secondary btn-sm">
                            <span>Détails &amp; historique</span>
                            <?= svg_icon('arrow-right', 'icon-xs') ?>
                        </a>
                        <a href="/log?spot=<?= e(urlencode($sp['slug'])) ?>" class="btn btn-primary btn-sm">
                            <span>Déclarer ici</span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" aria-labelledby="how-heading">
    <div class="container">
        <h2 id="how-heading">Comment fonctionne le suivi Surfrider ?</h2>
        <div class="steps-grid">
            <div class="step-card glass-card">
                <span class="step-num mono">01</span>
                <h3>Avant la mise à l'eau</h3>
                <p>Consultez houle, période, vent, nature du fond marin et alertes sanitaires récentes pour choisir votre spot en sécurité.</p>
            </div>
            <div class="step-card glass-card">
                <span class="step-num mono">02</span>
                <h3>Après la session (30 s)</h3>
                <p>Remplacez la fiche papier : durée automatique, fréquentation du plan d'eau, produits utilisés et observations de pollution.</p>
            </div>
            <div class="step-card glass-card">
                <span class="step-num mono">03</span>
                <h3>Expertise &amp; plaidoyer</h3>
                <p>Les données alimentent les graphiques de l'observatoire et s'exportent en CSV/JSON pour soutenir une surveillance européenne toute l'année.</p>
            </div>
        </div>
    </div>
</section>
