<?php
$spotTotal = count($spotCards);
$flagged = count(array_filter($spotCards, static fn(array $c): bool => $c['status']['level'] !== 'ok'));
$lastUpdate = $spotCards[0]['forecast']['updated_at'] ?? null;
$hasEstimate = (bool)array_filter($spotCards, static fn(array $c): bool => ($c['forecast']['source'] ?? '') === 'fallback');
$pollution = pollution_labels();
$levelCounts = ['ok' => 0, 'watch' => 0, 'alert' => 0];
foreach ($spotCards as $c) {
    $levelCounts[$c['status']['level']] = ($levelCounts[$c['status']['level']] ?? 0) + 1;
}
?>

<section class="hero" aria-labelledby="hero-titre">
<div class="wrap lead">
    <div class="lead-text">
        <p class="kicker"><?= e(t('home.bulletin', ['date' => fmt_date(date('Y-m-d'), true)])) ?></p>
        <h1 id="hero-titre"><?= e(t('home.title')) ?></h1>
        <p class="lead-intro">
            <?php if ($flagged > 0): ?>
                <strong><?= e(t('home.flagged', ['total' => $spotTotal, 'n' => $flagged])) ?></strong>
            <?php else: ?>
                <?= e(t('home.none_flagged', ['total' => $spotTotal])) ?>
            <?php endif; ?>
            <?= e(t('home.intro')) ?>
        </p>
        <p class="lead-actions">
            <a href="/log" class="btn btn--primary"><?= e(t('home.cta')) ?></a>
            <a href="/dashboard" class="link-arrow"><?= e(t('home.see_obs')) ?></a>
            <?php if (current_user() === null): ?>
                <a href="/register" class="link-arrow"><?= e(t('home.join')) ?></a>
            <?php else: ?>
                <a href="/me" class="link-arrow"><?= e(t('nav.me')) ?></a>
            <?php endif; ?>
        </p>
    </div>

    <aside class="status-panel" aria-labelledby="status-titre">
        <h2 id="status-titre" class="status-title"><?= e(t('home.status_title')) ?></h2>
        <div class="status-bar" aria-hidden="true">
            <?php foreach (['ok', 'watch', 'alert'] as $lvl): ?>
                <?php if ($levelCounts[$lvl] > 0): ?>
                    <span class="status-seg status-seg--<?= e($lvl) ?>" style="flex: <?= e((string)$levelCounts[$lvl]) ?>"></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <ul class="status-legend">
            <?php foreach (['ok', 'watch', 'alert'] as $lvl): ?>
                <li class="status-key status-key--<?= e($lvl) ?>"><span class="num"><?= e((string)$levelCounts[$lvl]) ?></span> <?= e(t('status.' . $lvl)) ?></li>
            <?php endforeach; ?>
        </ul>
        <dl class="ledger" aria-label="<?= e(t('home.ledger')) ?>">
        <div>
            <dt><?= e(t('stat.reports')) ?></dt>
            <dd class="num"><?= e((string)$analytics['total_sessions']) ?></dd>
        </div>
        <div>
            <dt><?= e(t('stat.hours')) ?></dt>
            <dd class="num"><?= e(fmt_num($analytics['total_hours'], 1)) ?></dd>
        </div>
        <div>
            <dt><?= e(t('stat.pollution')) ?></dt>
            <dd class="num"><?= e((string)$analytics['pollution_alerts']) ?></dd>
        </div>
        <div>
            <dt><?= e(t('stat.symptoms')) ?></dt>
            <dd class="num"><?= e((string)$analytics['symptom_cases']) ?></dd>
        </div>
    </dl>
    </aside>
</div>
</section>

<section class="section wrap" aria-labelledby="spots-titre">
    <div class="section-head">
        <h2 id="spots-titre"><?= e(t('home.spots_title')) ?></h2>
        <?php if ($lastUpdate !== null): ?>
            <p class="section-note"><?= e(t('home.updated', ['time' => $lastUpdate])) ?></p>
        <?php endif; ?>
    </div>

    <table class="board">
        <caption class="visually-hidden"><?= e(t('home.board_caption')) ?></caption>
        <thead>
            <tr>
                <th scope="col"><?= e(t('col.spot')) ?></th>
                <th scope="col"><?= e(t('col.swell')) ?></th>
                <th scope="col"><?= e(t('col.wind')) ?></th>
                <th scope="col"><?= e(t('col.water')) ?></th>
                <th scope="col"><?= e(t('col.tide')) ?></th>
                <th scope="col"><?= e(t('col.rain')) ?></th>
                <th scope="col"><?= e(t('col.reports')) ?></th>
                <th scope="col"><?= e(t('col.flags')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($spotCards as $card): ?>
                <?php
                $sp = $card['spot'];
                $fc = $card['forecast'];
                $st = $card['status'];
                $isEstimate = ($fc['source'] ?? '') === 'fallback';
                ?>
                <tr>
                    <th scope="row" class="cell-spot">
                        <a href="/spot?slug=<?= e(urlencode($sp['slug'])) ?>" class="spot-link"><?= e($sp['name']) ?></a>
                        <span class="spot-place"><?= e($sp['city']) ?>, <?= e($sp['region']) ?></span>
                    </th>
                    <td data-label="<?= e(t('col.swell')) ?>" class="num">
                        <?= e(fmt_num($fc['wave_height_m'], 1)) ?>&nbsp;m
                        <span class="sub"><?= e((string)$fc['wave_period_s']) ?>&nbsp;s</span><span class="swell" aria-hidden="true"><span style="--h: <?= e(number_format(min(1.0, max(0.04, (float)$fc['wave_height_m'] / 3)), 2, '.', '')) ?>"></span></span><?php if ($isEstimate): ?><span class="estimate" title="<?= e(t('home.estimate_title')) ?>">*</span><?php endif; ?>
                    </td>
                    <td data-label="<?= e(t('col.wind')) ?>" class="num cell-wind">
                        <?= svg_dir_arrow($fc['wind_direction_deg'] ?? null, t('dir.wind')) ?>
                        <span><?= e((string)$fc['wind_speed_kmh']) ?>&nbsp;km/h <span class="sub"><?= e(cardinal_direction((float)$fc['wind_direction_deg'])) ?></span></span>
                    </td>
                    <td data-label="<?= e(t('col.water')) ?>" class="num"><?= e(fmt_num($fc['water_temp_c'], 1)) ?>&nbsp;°C</td>
                    <?php $tideLabel = next_tide_label($fc); ?>
                    <td data-label="<?= e(t('col.tide')) ?>" class="num nowrap"><?= $tideLabel !== null ? e($tideLabel) : '<span class="sub">—</span>' ?></td>
                    <td data-label="<?= e(t('col.rain')) ?>" class="num nowrap"><?= isset($fc['rain_48h_mm']) ? e(fmt_num($fc['rain_48h_mm'], 1)) . '&nbsp;mm' : '<span class="sub">—</span>' ?></td>
                    <td data-label="<?= e(t('col.reports')) ?>" class="num"><?= e((string)$card['session_count']) ?></td>
                    <td data-label="<?= e(t('col.flags')) ?>">
                        <span class="state state--<?= e($st['level']) ?>"><?= e($st['label']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($hasEstimate): ?>
        <p class="footnote"><?= e(t('home.estimate_note')) ?></p>
    <?php endif; ?>
</section>

<section class="section section--band" aria-labelledby="fiches-titre">
    <div class="wrap split">
        <div>
            <div class="section-head">
                <h2 id="fiches-titre"><?= e(t('home.latest')) ?></h2>
                <a href="/dashboard" class="link-arrow"><?= e(t('home.all')) ?></a>
            </div>
            <?php if ($recentSessions === []): ?>
                <p class="empty"><?= e(t('home.no_reports')) ?> <a href="/log"><?= e(t('home.first')) ?></a>.</p>
            <?php else: ?>
                <ol class="logbook">
                    <?php foreach ($recentSessions as $s): ?>
                        <?php $pol = (string)$s['pollution_observed']; ?>
                        <li>
                            <span class="logbook-date num"><?= e(fmt_date($s['session_date'])) ?></span>
                            <span class="logbook-main">
                                <strong><?= e($s['waterman_name']) ?></strong> <?= e(t('home.at')) ?>
                                <a href="/spot?slug=<?= e(urlencode($s['spot_slug'])) ?>"><?= e($s['spot_name']) ?></a>,
                                <span class="num"><?= e(format_duration_hhmm((int)$s['duration_minutes'])) ?></span> <?= e(t('home.in_water')) ?>
                                <?php if ($s['notes'] !== ''): ?>
                                    <q class="logbook-note"><?= e($s['notes']) ?></q>
                                <?php endif; ?>
                            </span>
                            <span class="tag <?= $pol === 'aucune' ? 'tag--ok' : 'tag--warn' ?>">
                                <?= e($pol === 'aucune' ? t('tag.ok') : ($pollution[$pol] ?? $pol)) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>

        <aside class="about" aria-labelledby="pourquoi-titre">
            <h2 id="pourquoi-titre"><?= e(t('home.why_title')) ?></h2>
            <p><?= e(t('home.why_1')) ?></p>
            <p><?= e(t('home.why_2')) ?></p>
            <p><a href="/log" class="link-arrow"><?= e(t('nav.log')) ?></a></p>
        </aside>
    </div>
</section>
