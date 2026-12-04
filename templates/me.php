<?php
$pollution = pollution_labels();
$symptoms = symptom_labels();
$earned = count(array_filter($badges, static fn(array $b): bool => $b['earned']));
$daysSinceLast = $stats['last_session_date'] !== null
    ? (int)((strtotime(date('Y-m-d')) - strtotime($stats['last_session_date'])) / 86400)
    : null;
?>
<section class="wrap section">
    <header class="page-head page-head--row">
        <div>
            <p class="kicker"><?= e(t('me.kicker')) ?></p>
            <h1><?= e(t('me.title', ['name' => $user['username']])) ?></h1>
            <p class="page-intro">
                <?php if ($stats['sessions'] === 0): ?>
                    <?= e(t('me.intro_empty')) ?>
                <?php elseif ($daysSinceLast === 0): ?>
                    <?= e(t('me.intro_today')) ?>
                <?php else: ?>
                    <?= e(t('me.intro_since', ['n' => $daysSinceLast])) ?>
                <?php endif; ?>
            </p>
        </div>
        <p class="exports">
            <a href="/log" class="btn btn--primary btn--small"><?= e(t('nav.log')) ?></a>
            <?php if ($sessions !== []): ?>
                <a href="/log?repeat=<?= e((string)$sessions[0]['id']) ?>" class="btn btn--plain btn--small"><?= e(t('me.repeat_last')) ?></a>
            <?php endif; ?>
        </p>
    </header>

    <dl class="stats">
        <div>
            <dt><?= e(t('me.stat_sessions')) ?></dt>
            <dd class="num"><?= e((string)$stats['sessions']) ?></dd>
        </div>
        <div>
            <dt><?= e(t('stat.time')) ?></dt>
            <dd class="num"><?= e(format_duration_hhmm($stats['total_minutes'])) ?> <span class="sub"><?= e(t('me.avg', ['avg' => format_duration_hhmm($stats['avg_minutes'])])) ?></span></dd>
        </div>
        <div>
            <dt><?= e(t('me.stat_streak')) ?></dt>
            <dd class="num"><?= e((string)$stats['current_streak']) ?> <span class="sub"><?= e(t('me.weeks_best', ['best' => $stats['best_streak']])) ?></span></dd>
        </div>
        <div>
            <dt><?= e(t('me.stat_offseason')) ?></dt>
            <dd class="num"><?= e((string)$stats['off_season']) ?> <span class="sub">/ <?= e((string)$stats['sessions']) ?></span></dd>
        </div>
    </dl>

    <?php if ($stats['off_season'] > 0): ?>
        <p class="impact"><?= e(t('me.impact', ['n' => $stats['off_season'], 'reports' => $stats['reports']])) ?></p>
    <?php endif; ?>

    <div class="charts">
        <figure class="chart">
            <figcaption>
                <h2 class="h-small"><?= e(t('me.chart')) ?></h2>
                <?php if ($stats['favourite_spot'] !== null): ?>
                    <p class="chart-summary"><?= e(t('me.chart_summary', ['spot' => $stats['favourite_spot'], 'n' => $stats['spot_count']])) ?></p>
                <?php endif; ?>
            </figcaption>
            <?= render_svg_column_chart($stats['monthly'], t('me.chart_svg'), t('unit.h')) ?>
        </figure>

        <section class="chart" aria-labelledby="badges-titre">
            <h2 id="badges-titre" class="h-small"><?= e(t('me.badges', ['n' => $earned, 'total' => count($badges)])) ?></h2>
            <ul class="badges">
                <?php foreach ($badges as $b): ?>
                    <li class="badge<?= $b['earned'] ? ' badge--earned' : '' ?>">
                        <?= svg_icon($b['icon'], 'badge-icon') ?>
                        <span class="badge-text">
                            <strong><?= e(t('badge.' . $b['key'])) ?></strong>
                            <span class="sub"><?= e(t('badge.' . $b['key'] . '_desc', ['n' => $b['target']])) ?></span>
                            <?php if ($b['earned']): ?>
                                <span class="badge-state"><?= e(t('me.badge_earned')) ?></span>
                            <?php else: ?>
                                <span class="badge-progress">
                                    <progress max="<?= e((string)$b['target']) ?>" value="<?= e((string)$b['progress']) ?>"><?= e($b['progress'] . '/' . $b['target']) ?></progress>
                                    <span class="sub num"><?= e($b['progress'] . '/' . $b['target']) ?></span>
                                </span>
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <div class="section-head section-head--spaced">
        <h2><?= e(t('me.history')) ?> <span class="count">(<?= e((string)count($sessions)) ?>)</span></h2>
    </div>

    <?php if ($sessions === []): ?>
        <p class="empty"><?= e(t('me.none')) ?> <a href="/log"><?= e(t('home.first')) ?></a>.</p>
    <?php else: ?>
        <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('me.history')) ?>">
            <table class="data data--cards">
                <thead>
                    <tr>
                        <th scope="col"><?= e(t('col.date')) ?></th>
                        <th scope="col"><?= e(t('col.spot')) ?></th>
                        <th scope="col"><?= e(t('col.in_water')) ?></th>
                        <th scope="col"><?= e(t('col.observations')) ?></th>
                        <th scope="col"><span class="visually-hidden"><?= e(t('me.actions')) ?></span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $s): ?>
                        <?php $pol = (string)$s['pollution_observed']; ?>
                        <tr>
                            <td data-label="<?= e(t('col.date')) ?>" class="tnum nowrap"><?= e(fmt_date($s['session_date'])) ?></td>
                            <td data-label="<?= e(t('col.spot')) ?>" class="cell-wide">
                                <a href="/spot?slug=<?= e(urlencode($s['spot_slug'])) ?>"><?= e($s['spot_name']) ?></a>
                                <span class="sub block"><?= e($s['spot_city']) ?></span>
                            </td>
                            <td data-label="<?= e(t('col.in_water')) ?>" class="tnum nowrap"><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?> <span class="sub block"><?= e(format_duration_hhmm((int)$s['duration_minutes'])) ?></span></td>
                            <td data-label="<?= e(t('col.observations')) ?>" class="cell-wide">
                                <span class="tag <?= $pol === 'aucune' ? 'tag--ok' : 'tag--warn' ?>"><?= e($pol === 'aucune' ? t('tag.ok') : ($pollution[$pol] ?? $pol)) ?></span>
                                <?php if ($s['health_symptoms'] !== 'aucun'): ?>
                                    <span class="symptom"><?= e($symptoms[$s['health_symptoms']] ?? $s['health_symptoms']) ?></span>
                                <?php endif; ?>
                                <?php if ($s['notes'] !== ''): ?>
                                    <span class="note"><?= e($s['notes']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="<?= e(t('me.actions')) ?>" class="row-actions cell-wide">
                                <a href="/log?repeat=<?= e((string)$s['id']) ?>"><?= e(t('me.repeat')) ?></a>
                                <details class="confirm">
                                    <summary><?= e(t('me.delete')) ?></summary>
                                    <form method="POST" action="/me/delete">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="session_id" value="<?= e((string)$s['id']) ?>">
                                        <button type="submit" class="link-btn link-btn--danger"><?= e(t('me.delete_confirm')) ?></button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
