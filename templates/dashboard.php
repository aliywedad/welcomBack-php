<?php
$exportQuery = http_build_query(array_filter($filters, static fn($v) => $v !== ''));
$csvUrl = '/export?format=csv' . ($exportQuery !== '' ? '&' . $exportQuery : '');
$jsonUrl = '/export?format=json' . ($exportQuery !== '' ? '&' . $exportQuery : '');
$isFiltered = $exportQuery !== '';
$products = product_labels();
$pollution = pollution_labels();
$symptoms = symptom_labels();

// One-sentence summaries written above each chart (readable without the graphic)
$topSpot = null;
foreach ($analytics['spot_hours_chart'] as $row) {
    if ($topSpot === null || $row['value'] > $topSpot['value']) {
        $topSpot = $row;
    }
}
$topProduct = null;
foreach ($analytics['products_chart'] as $row) {
    if ($topProduct === null || $row['value'] > $topProduct['value']) {
        $topProduct = $row;
    }
}
$total = max(1, (int)$analytics['total_sessions']);
?>
<section class="wrap section">
    <header class="page-head page-head--row">
        <div>
            <p class="kicker"><?= e(t('dash.kicker')) ?></p>
            <h1><?= e(t('dash.title')) ?></h1>
            <p class="page-intro">
                <?= e(t('dash.intro')) ?>
                <?= $isFiltered ? e(t('dash.intro_filtered')) : '' ?>
            </p>
        </div>
        <p class="exports">
            <a href="<?= e($csvUrl) ?>" class="btn btn--plain btn--small"><?= e(t('dash.csv')) ?></a>
            <a href="<?= e($jsonUrl) ?>" class="btn btn--plain btn--small"><?= e(t('dash.json')) ?></a>
        </p>
    </header>

    <form method="GET" action="/dashboard" class="filters" aria-label="<?= e(t('dash.filters_label')) ?>">
        <div class="field">
            <label for="filter-spot"><?= e(t('dash.f_spot')) ?></label>
            <select id="filter-spot" name="spot">
                <option value=""><?= e(t('dash.all_m')) ?></option>
                <?php foreach ($spots as $sp): ?>
                    <option value="<?= e($sp['slug']) ?>"<?= $filters['spot'] === $sp['slug'] ? ' selected' : '' ?>><?= e($sp['city']) ?> — <?= e($sp['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="filter-from"><?= e(t('dash.from')) ?></label>
            <input type="date" id="filter-from" name="from" value="<?= e($filters['from']) ?>">
        </div>
        <div class="field">
            <label for="filter-to"><?= e(t('dash.to')) ?></label>
            <input type="date" id="filter-to" name="to" value="<?= e($filters['to']) ?>">
        </div>
        <div class="field">
            <label for="filter-pollution"><?= e(t('dash.f_obs')) ?></label>
            <select id="filter-pollution" name="pollution">
                <option value=""><?= e(t('dash.all_f')) ?></option>
                <?php foreach ($pollution as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $filters['pollution'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters-actions">
            <button type="submit" class="btn btn--ink btn--small"><?= e(t('dash.filter')) ?></button>
            <?php if ($isFiltered): ?>
                <a href="/dashboard" class="link-quiet"><?= e(t('dash.clear')) ?></a>
            <?php endif; ?>
        </div>
    </form>

    <dl class="stats">
        <div>
            <dt><?= e(t('stat.reports_short')) ?></dt>
            <dd class="num"><?= e((string)$analytics['total_sessions']) ?></dd>
        </div>
        <div>
            <dt><?= e(t('stat.time')) ?></dt>
            <dd class="num"><?= e(format_duration_hhmm((int)$analytics['total_minutes'])) ?></dd>
        </div>
        <div>
            <dt><?= e(t('stat.pollution_short')) ?></dt>
            <dd class="num"><?= e((string)$analytics['pollution_alerts']) ?> <span class="sub">/ <?= e((string)$analytics['total_sessions']) ?></span></dd>
        </div>
        <div>
            <dt><?= e(t('stat.symptoms_short')) ?></dt>
            <dd class="num"><?= e((string)$analytics['symptom_cases']) ?> <span class="sub">/ <?= e((string)$analytics['total_sessions']) ?></span></dd>
        </div>
    </dl>

    <div class="charts">
        <figure class="chart">
            <figcaption>
                <h2 class="h-small"><?= e(t('dash.chart1')) ?></h2>
                <?php if ($topSpot !== null): ?>
                    <p class="chart-summary"><?= e(t('dash.chart1_summary', ['spot' => $topSpot['label'], 'hours' => fmt_num($topSpot['value'], 1), 'n' => $topSpot['sessions']])) ?></p>
                <?php endif; ?>
            </figcaption>
            <?= render_svg_horizontal_bar_chart($analytics['spot_hours_chart'], t('dash.chart1_svg'), t('unit.h')) ?>
            <?php if ($analytics['spot_hours_chart'] !== []): ?>
                <details class="table-toggle">
                    <summary><?= e(t('dash.see_numbers')) ?></summary>
                    <table class="data data--compact">
                        <thead><tr><th scope="col"><?= e(t('col.spot')) ?></th><th scope="col" class="num"><?= e(t('col.hours')) ?></th><th scope="col" class="num"><?= e(t('col.sessions')) ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($analytics['spot_hours_chart'] as $row): ?>
                                <tr><td><?= e($row['label']) ?></td><td class="num"><?= e(fmt_num($row['value'], 2)) ?></td><td class="num"><?= e((string)$row['sessions']) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
            <?php endif; ?>
        </figure>

        <figure class="chart">
            <figcaption>
                <h2 class="h-small"><?= e(t('dash.chart2')) ?></h2>
                <?php if ($topProduct !== null): ?>
                    <p class="chart-summary"><?= e(t('dash.chart2_summary', ['product' => $topProduct['label'], 'n' => $topProduct['value'], 'total' => $analytics['total_sessions'], 'pct' => round($topProduct['value'] * 100 / $total)])) ?></p>
                <?php endif; ?>
            </figcaption>
            <?= render_svg_horizontal_bar_chart($analytics['products_chart'], t('dash.chart2_svg'), t('unit.reports'), t('unit.report')) ?>
            <?php if ($analytics['products_chart'] !== []): ?>
                <details class="table-toggle">
                    <summary><?= e(t('dash.see_numbers')) ?></summary>
                    <table class="data data--compact">
                        <thead><tr><th scope="col"><?= e(t('col.product')) ?></th><th scope="col" class="num"><?= e(t('col.reports')) ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($analytics['products_chart'] as $row): ?>
                                <tr><td><?= e($row['label']) ?></td><td class="num"><?= e((string)$row['value']) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
            <?php endif; ?>
        </figure>
    </div>

    <div class="section-head section-head--spaced">
        <h2><?= e(t('dash.reports')) ?> <span class="count">(<?= e((string)count($sessions)) ?>)</span></h2>
        <a href="/log" class="link-arrow"><?= e(t('dash.add')) ?></a>
    </div>

    <?php if ($sessions === []): ?>
        <p class="empty"><?= e(t('dash.none')) ?> <a href="/dashboard"><?= e(t('dash.show_all')) ?></a>.</p>
    <?php else: ?>
        <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('dash.list_label')) ?>">
            <table class="data data--cards">
                <thead>
                    <tr>
                        <th scope="col"><?= e(t('col.date')) ?></th>
                        <th scope="col"><?= e(t('col.spot')) ?></th>
                        <th scope="col"><?= e(t('col.surfer')) ?></th>
                        <th scope="col"><?= e(t('col.in_water')) ?></th>
                        <th scope="col" class="num" title="<?= e(t('col.swimmers')) ?>"><?= e(t('col.swimmers_short')) ?></th>
                        <th scope="col" class="num" title="<?= e(t('col.nautical')) ?>"><?= e(t('col.nautical_short')) ?></th>
                        <th scope="col" class="num" title="<?= e(t('col.boats_detail')) ?>"><?= e(t('col.boats')) ?> <span class="sub"><?= e(t('col.boats_abbr')) ?></span></th>
                        <th scope="col"><?= e(t('col.products')) ?></th>
                        <th scope="col"><?= e(t('col.observations')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $s): ?>
                        <?php
                        $prods = json_decode((string)$s['products_used'], true) ?: [];
                        $prodLabels = array_map(static fn($k) => $products[$k] ?? $k, $prods);
                        $pol = (string)$s['pollution_observed'];
                        ?>
                        <tr>
                            <td data-label="<?= e(t('col.date')) ?>" class="tnum nowrap"><?= e(fmt_date($s['session_date'])) ?></td>
                            <td data-label="<?= e(t('col.spot')) ?>" class="cell-wide">
                                <a href="/spot?slug=<?= e(urlencode($s['spot_slug'])) ?>"><?= e($s['spot_name']) ?></a>
                                <span class="sub block"><?= e($s['spot_city']) ?></span>
                            </td>
                            <td data-label="<?= e(t('col.surfer')) ?>"><?= e($s['waterman_name']) ?></td>
                            <td data-label="<?= e(t('col.in_water')) ?>" class="tnum nowrap"><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?> <span class="sub block"><?= e(format_duration_hhmm((int)$s['duration_minutes'])) ?></span></td>
                            <td data-label="<?= e(t('col.swimmers')) ?>" class="num"><?= e((string)$s['swimmers_count']) ?></td>
                            <td data-label="<?= e(t('col.nautical')) ?>" class="num"><?= e((string)$s['nautical_users_count']) ?></td>
                            <td data-label="<?= e(t('col.boats_detail')) ?>" class="num nowrap"><?= e((string)$s['boats_fishing']) ?>/<?= e((string)$s['boats_leisure']) ?>/<?= e((string)$s['boats_sailing']) ?></td>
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
