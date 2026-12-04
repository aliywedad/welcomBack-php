<?php
$source = (string)($forecast['source'] ?? '');
$sourceText = in_array($source, ['live', 'cached', 'stale', 'fallback'], true) ? t('spot.src.' . $source) : '';
$products = product_labels();
$pollution = pollution_labels();
$symptoms = symptom_labels();
$lon = (float)$spot['lon'];
$rain = isset($forecast['rain_48h_mm']) ? (float)$forecast['rain_48h_mm'] : null;
$tides = upcoming_tides($forecast);
?>
<section class="wrap section spot-page">
    <nav class="crumbs" aria-label="<?= e(t('crumbs')) ?>">
        <a href="/"><?= e(t('nav.spots')) ?></a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e($spot['name']) ?></span>
    </nav>

    <header class="spot-head">
        <p class="kicker"><?= e($spot['city']) ?> &middot; <?= e($spot['region']) ?></p>
        <h1><?= e($spot['name']) ?></h1>
        <p class="spot-coords num"><?= e(number_format((float)$spot['lat'], 4, '.', '')) ?>&deg;N, <?= e(number_format(abs($lon), 4, '.', '')) ?>&deg;<?= e($lon < 0 ? t('coord.w') : t('coord.e')) ?></p>
    </header>

    <div class="spot-grid">
        <div>
            <h2 class="h-small"><?= e(t('spot.conditions')) ?></h2>
            <dl class="facts">
                <div>
                    <dt><?= e(t('spot.swell')) ?></dt>
                    <dd class="num">
                        <span class="fact-big"><?= e(fmt_num($forecast['wave_height_m'], 1)) ?>&nbsp;m</span>
                        <span class="fact-line">
                            <?= svg_dir_arrow($forecast['wave_direction_deg'] ?? null, t('dir.swell')) ?>
                            <?= e(t('spot.period_sector', ['period' => $forecast['wave_period_s'], 'dir' => cardinal_direction((float)$forecast['wave_direction_deg'])])) ?>
                        </span>
                    </dd>
                </div>
                <div>
                    <dt><?= e(t('spot.wind')) ?></dt>
                    <dd class="num">
                        <span class="fact-big"><?= e((string)$forecast['wind_speed_kmh']) ?>&nbsp;km/h</span>
                        <span class="fact-line">
                            <?= svg_dir_arrow($forecast['wind_direction_deg'] ?? null, t('dir.wind')) ?>
                            <?= e(t('spot.sector', ['dir' => cardinal_direction((float)$forecast['wind_direction_deg']), 'deg' => $forecast['wind_direction_deg']])) ?>
                        </span>
                    </dd>
                </div>
                <div>
                    <dt><?= e(t('spot.water')) ?></dt>
                    <dd class="num"><span class="fact-big"><?= e(fmt_num($forecast['water_temp_c'], 1)) ?>&nbsp;°C</span></dd>
                </div>
                <div>
                    <dt><?= e(t('spot.seabed')) ?></dt>
                    <dd><?= e(td($spot['seabed_type'])) ?></dd>
                </div>
                <div>
                    <dt><?= e(t('spot.weather')) ?></dt>
                    <dd>
                        <?= e(weather_label($forecast['weather_code'] ?? null)) ?><?php if (($forecast['air_temp_c'] ?? null) !== null): ?>, <span class="num"><?= e(fmt_num($forecast['air_temp_c'], 1)) ?>&nbsp;°C</span><?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt><?= e(t('spot.rain')) ?></dt>
                    <dd>
                        <?php if ($rain === null): ?>
                            <span class="sub"><?= e(t('spot.unavailable')) ?></span>
                        <?php else: ?>
                            <span class="num"><?= e(fmt_num($rain, 1)) ?>&nbsp;mm</span>
                            <span class="fact-line"><?= e(t($rain >= RAIN_ALERT_MM ? 'spot.rain_alert' : ($rain >= RAIN_WATCH_MM ? 'spot.rain_watch' : 'spot.rain_ok'))) ?></span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt><?= e(t('spot.tide')) ?></dt>
                    <dd>
                        <?php if ($tides === []): ?>
                            <span class="sub"><?= e(t('spot.unavailable')) ?></span>
                        <?php else: ?>
                            <span class="tide-trend"><?= e(t($tides[0]['type'] === 'high' ? 'tide.rising' : 'tide.falling')) ?></span>
                            <ul class="tides">
                                <?php foreach ($tides as $tp): ?>
                                    <li>
                                        <span class="tides-type"><?= e(t($tp['type'] === 'high' ? 'tide.high' : 'tide.low')) ?></span>
                                        <span class="num"><?= e(fmt_tide_time((int)$tp['ts'])) ?></span>
                                        <span class="sub num"><?= e(($tp['height_m'] >= 0 ? '+' : '−') . fmt_num(abs((float)$tp['height_m']), 1)) ?>&nbsp;m</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <span class="fact-line"><?= e(t('spot.tide_best', ['note' => td($spot['tide_note'])])) ?></span>
                    </dd>
                </div>
                <div>
                    <dt><?= e(t('spot.webcam')) ?></dt>
                    <dd>
                        <?php if (!empty($spot['webcam_url'])): ?>
                            <a href="<?= e($spot['webcam_url']) ?>" rel="noopener noreferrer external" target="_blank"><?= e(t('spot.webcam_open')) ?></a>
                            <span class="sub block"><?= e(td($spot['webcam_label'])) ?> · <?= e(t('spot.webcam_ext')) ?></span>
                        <?php else: ?>
                            <?= e(td($spot['webcam_label'])) ?>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
            <p class="footnote"><?= e(t('spot.source', ['state' => $sourceText, 'time' => $forecast['updated_at']])) ?> <?= e(t('spot.tide_disclaimer')) ?></p>
        </div>

        <aside class="panel panel--<?= e($status['level']) ?>" aria-labelledby="etat-titre">
            <h2 id="etat-titre" class="h-small"><?= e(t('spot.flags_title')) ?></h2>
            <p class="state state--<?= e($status['level']) ?> state--large"><?= e($status['label']) ?></p>
            <p><?= e($status['detail']) ?>.</p>
            <div class="panel-actions">
                <a href="/log?spot=<?= e(urlencode($spot['slug'])) ?>" class="btn btn--primary"><?= e(t('spot.log_here')) ?></a>
                <form method="POST" action="/spot/refresh">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="slug" value="<?= e($spot['slug']) ?>">
                    <button type="submit" class="btn btn--plain"><?= e(t('spot.refresh')) ?></button>
                </form>
            </div>
        </aside>
    </div>

    <div class="section-head section-head--spaced">
        <h2><?= e(t('spot.reports_title')) ?> <span class="count">(<?= e((string)count($spotSessions)) ?>)</span></h2>
        <a href="/dashboard?spot=<?= e(urlencode($spot['slug'])) ?>" class="link-arrow"><?= e(t('spot.analyse')) ?></a>
    </div>

    <?php if ($spotSessions === []): ?>
        <p class="empty"><?= e(t('spot.none')) ?> <a href="/log?spot=<?= e(urlencode($spot['slug'])) ?>"><?= e(t('spot.be_first')) ?></a>.</p>
    <?php else: ?>
        <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('spot.reports_title')) ?>">
            <table class="data data--cards">
                <thead>
                    <tr>
                        <th scope="col"><?= e(t('col.date')) ?></th>
                        <th scope="col"><?= e(t('col.surfer')) ?></th>
                        <th scope="col"><?= e(t('col.in_water')) ?></th>
                        <th scope="col" class="num" title="<?= e(t('col.swimmers')) ?>"><?= e(t('col.swimmers_short')) ?></th>
                        <th scope="col" class="num" title="<?= e(t('col.nautical')) ?>"><?= e(t('col.nautical_short')) ?></th>
                        <th scope="col" class="num"><?= e(t('col.boats')) ?></th>
                        <th scope="col"><?= e(t('col.products')) ?></th>
                        <th scope="col"><?= e(t('col.observations')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($spotSessions as $s): ?>
                        <?php
                        $prods = json_decode((string)$s['products_used'], true) ?: [];
                        $prodLabels = array_map(static fn($k) => $products[$k] ?? $k, $prods);
                        $totalBoats = (int)$s['boats_fishing'] + (int)$s['boats_leisure'] + (int)$s['boats_sailing'];
                        $pol = (string)$s['pollution_observed'];
                        ?>
                        <tr>
                            <td data-label="<?= e(t('col.date')) ?>" class="tnum nowrap"><?= e(fmt_date($s['session_date'])) ?></td>
                            <td data-label="<?= e(t('col.surfer')) ?>"><?= e($s['waterman_name']) ?></td>
                            <td data-label="<?= e(t('col.in_water')) ?>" class="tnum nowrap"><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?> <span class="sub"><?= e(format_duration_hhmm((int)$s['duration_minutes'])) ?></span></td>
                            <td data-label="<?= e(t('col.swimmers')) ?>" class="num"><?= e((string)$s['swimmers_count']) ?></td>
                            <td data-label="<?= e(t('col.nautical')) ?>" class="num"><?= e((string)$s['nautical_users_count']) ?></td>
                            <td data-label="<?= e(t('col.boats')) ?>" class="num"><?= e((string)$totalBoats) ?></td>
                            <td data-label="<?= e(t('col.products')) ?>" class="cell-wide"><?= $prodLabels !== [] ? e(implode(', ', $prodLabels)) : '<span class="sub">' . e(t('none')) . '</span>' ?></td>
                            <td data-label="<?= e(t('col.observations')) ?>" class="cell-wide">
                                <span class="tag <?= $pol === 'aucune' ? 'tag--ok' : 'tag--warn' ?>"><?= e($pol === 'aucune' ? t('tag.ok') : ($pollution[$pol] ?? $pol)) ?></span>
                                <?php if (($s['health_symptoms'] ?? 'aucun') !== 'aucun'): ?>
                                    <span class="symptom"><?= e($symptoms[$s['health_symptoms']] ?? $s['health_symptoms']) ?></span>
                                <?php endif; ?>
                                <?php if ($s['notes'] !== ''): ?>
                                    <span class="note"><?= e($s['notes']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
