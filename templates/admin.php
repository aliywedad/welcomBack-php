<?php
$pollution = pollution_labels();
$back = (string)($_SERVER['REQUEST_URI'] ?? '/admin');
$csrf = csrf_token();

/** Admin page URL keeping the current tab/filters, with some values replaced. */
$url = static function (array $changes) use ($tab, $status, $kind, $query): string {
    $params = array_merge(['tab' => $tab, 'status' => $status, 'kind' => $kind, 'q' => $query], $changes);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    if (($params['tab'] ?? '') === 'alerts') {
        unset($params['tab']);
    }
    if (($params['status'] ?? '') === 'new') {
        unset($params['status']);
    }
    return '/admin' . ($params !== [] ? '?' . http_build_query($params) : '');
};

/** "3 déc. 2026, 14:05" in local time from a stored UTC timestamp. */
$when = static function (?string $iso): string {
    $ts = $iso !== null ? strtotime($iso) : false;
    return $ts === false ? '' : fmt_date(date('Y-m-d', $ts)) . ', ' . date('H:i', $ts);
};

$kindTag = static fn(string $k): string => $k === 'dechets' ? 'tag--litter' : 'tag--alert';
$hidden = static fn(): string => '<input type="hidden" name="csrf_token" value="' . e($csrf) . '">'
    . '<input type="hidden" name="back" value="' . e($back) . '">';
$tabs = [
    'alerts' => t('admin.tab.alerts'),
    'sessions' => t('admin.tab.sessions'),
    'users' => t('admin.tab.users'),
];
?>
<section class="wrap section admin">
    <header class="page-head page-head--row">
        <div>
            <p class="kicker"><?= e(t('admin.kicker')) ?></p>
            <h1><?= e(t('admin.title')) ?></h1>
            <p class="page-intro"><?= e(t('admin.intro')) ?></p>
        </div>
    </header>

    <dl class="stats">
        <div class="<?= $stats['new_alerts'] > 0 ? 'stat--alert' : '' ?>">
            <dt><?= e(t('admin.stat.new')) ?></dt>
            <dd class="num"><?= e((string)$stats['new_alerts']) ?> <span class="sub"><?= e(t('admin.stat.litter', ['n' => $stats['new_litter']])) ?></span></dd>
        </div>
        <div>
            <dt><?= e(t('admin.stat.sessions')) ?></dt>
            <dd class="num"><?= e((string)$stats['sessions']) ?> <span class="sub"><?= e(t('admin.stat.week', ['n' => $stats['sessions_week']])) ?></span></dd>
        </div>
        <div>
            <dt><?= e(t('admin.stat.users')) ?></dt>
            <dd class="num"><?= e((string)$stats['users']) ?> <span class="sub"><?= e(t('admin.stat.admins', ['n' => $stats['admins']])) ?></span></dd>
        </div>
    </dl>

    <nav class="tabs" aria-label="<?= e(t('admin.tabs')) ?>">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?= e($url(['tab' => $key, 'status' => 'new', 'kind' => '', 'q' => ''])) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
                <?= e($label) ?>
                <?php if ($key === 'alerts' && $stats['new_alerts'] > 0): ?>
                    <span class="alert-count"><?= e((string)$stats['new_alerts']) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'alerts'): ?>
        <div class="admin-filters">
            <div class="chips" role="group" aria-label="<?= e(t('admin.filter.status')) ?>">
                <span class="chips-label"><?= e(t('admin.filter.status')) ?></span>
                <?php foreach (['new', 'handled', 'all'] as $st): ?>
                    <a href="<?= e($url(['status' => $st])) ?>" class="chip"<?= $status === $st ? ' aria-current="true"' : '' ?>><?= e(t('admin.status.' . $st)) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="chips" role="group" aria-label="<?= e(t('admin.filter.kind')) ?>">
                <span class="chips-label"><?= e(t('admin.filter.kind')) ?></span>
                <a href="<?= e($url(['kind' => ''])) ?>" class="chip"<?= $kind === '' ? ' aria-current="true"' : '' ?>><?= e(t('admin.kind.all')) ?></a>
                <?php foreach (ALERT_KINDS as $k): ?>
                    <a href="<?= e($url(['kind' => $k])) ?>" class="chip"<?= $kind === $k ? ' aria-current="true"' : '' ?>><?= e(t('admin.kind.' . $k)) ?></a>
                <?php endforeach; ?>
            </div>
            <?php if ($status === 'new' && $alerts !== []): ?>
                <form method="POST" action="/admin/alert" class="admin-bulk">
                    <?= $hidden() ?>
                    <input type="hidden" name="action" value="handle_all">
                    <input type="hidden" name="kind" value="<?= e($kind) ?>">
                    <button type="submit" class="btn btn--plain btn--small"><?= e(t('admin.handle_all')) ?></button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($alerts === []): ?>
            <p class="empty"><?= e(t('admin.no_alerts')) ?></p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.tab.alerts')) ?>">
                <table class="data admin-table">
                    <thead>
                        <tr>
                            <th scope="col"><?= e(t('admin.col.received')) ?></th>
                            <th scope="col"><?= e(t('col.spot')) ?></th>
                            <th scope="col"><?= e(t('col.surfer')) ?></th>
                            <th scope="col"><?= e(t('admin.col.alert')) ?></th>
                            <th scope="col"><?= e(t('col.observations')) ?></th>
                            <th scope="col"><?= e(t('admin.col.state')) ?></th>
                            <th scope="col"><?= e(t('admin.col.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alerts as $a): ?>
                            <?php $isNew = $a['alert_handled_at'] === null; ?>
                            <tr class="<?= $isNew ? 'row--new' : 'row--handled' ?>">
                                <td class="tnum nowrap"><?= e($when($a['created_at'])) ?><span class="sub block"><?= e(t('admin.session_on', ['date' => fmt_date($a['session_date'])])) ?></span></td>
                                <td><a href="/spot?slug=<?= e(urlencode($a['spot_slug'])) ?>"><?= e($a['spot_name']) ?></a><span class="sub block"><?= e($a['spot_city']) ?></span></td>
                                <td><?= e($a['waterman_name']) ?></td>
                                <td>
                                    <?php foreach (alert_kinds_of($a) as $k): ?>
                                        <span class="tag <?= e($kindTag($k)) ?>"><?= e(t('admin.kind.' . $k)) ?></span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php if ($a['pollution_observed'] !== 'aucune'): ?>
                                        <span class="block"><?= e($pollution[$a['pollution_observed']] ?? $a['pollution_observed']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($a['notes'] !== ''): ?>
                                        <span class="note"><?= e($a['notes']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isNew): ?>
                                        <span class="state state--alert"><?= e(t('admin.state.new')) ?></span>
                                    <?php else: ?>
                                        <span class="state state--ok"><?= e(t('admin.state.handled_short')) ?></span>
                                        <span class="sub block"><?= e($a['handled_by_name'] !== null
                                            ? t('admin.state.handled', ['name' => $a['handled_by_name'], 'date' => $when($a['alert_handled_at'])])
                                            : t('admin.state.handled_anon', ['date' => $when($a['alert_handled_at'])])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="row-actions">
                                    <form method="POST" action="/admin/alert" class="inline-form">
                                        <?= $hidden() ?>
                                        <input type="hidden" name="session_id" value="<?= e((string)$a['id']) ?>">
                                        <input type="hidden" name="action" value="<?= $isNew ? 'handle' : 'reopen' ?>">
                                        <button type="submit" class="<?= $isNew ? 'btn btn--ink btn--small' : 'link-btn' ?>"><?= e(t($isNew ? 'admin.handle' : 'admin.reopen')) ?></button>
                                    </form>
                                    <details class="confirm">
                                        <summary><?= e(t('admin.delete')) ?></summary>
                                        <form method="POST" action="/admin/session/delete">
                                            <?= $hidden() ?>
                                            <input type="hidden" name="session_id" value="<?= e((string)$a['id']) ?>">
                                            <button type="submit" class="link-btn link-btn--danger"><?= e(t('admin.delete_session_confirm')) ?></button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'sessions'): ?>
        <form method="GET" action="/admin" class="admin-search" role="search">
            <input type="hidden" name="tab" value="sessions">
            <div class="field">
                <label for="admin-q"><?= e(t('admin.search')) ?></label>
                <input type="search" id="admin-q" name="q" maxlength="60" value="<?= e($query) ?>">
            </div>
            <button type="submit" class="btn btn--ink btn--small"><?= e(t('admin.search_btn')) ?></button>
            <?php if ($query !== ''): ?>
                <a href="/admin?tab=sessions" class="link-quiet"><?= e(t('dash.clear')) ?></a>
            <?php endif; ?>
        </form>
        <p class="footnote"><?= e(t('admin.sessions_limit')) ?></p>

        <?php if ($adminSessions === []): ?>
            <p class="empty"><?= e(t('admin.no_sessions')) ?></p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.tab.sessions')) ?>">
                <table class="data admin-table">
                    <thead>
                        <tr>
                            <th scope="col"><?= e(t('col.date')) ?></th>
                            <th scope="col"><?= e(t('col.spot')) ?></th>
                            <th scope="col"><?= e(t('col.surfer')) ?></th>
                            <th scope="col"><?= e(t('col.in_water')) ?></th>
                            <th scope="col"><?= e(t('col.observations')) ?></th>
                            <th scope="col"><?= e(t('admin.col.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($adminSessions as $s): ?>
                            <?php $pol = (string)$s['pollution_observed']; ?>
                            <tr>
                                <td class="tnum nowrap"><?= e(fmt_date($s['session_date'])) ?></td>
                                <td><a href="/spot?slug=<?= e(urlencode($s['spot_slug'])) ?>"><?= e($s['spot_name']) ?></a><span class="sub block"><?= e($s['spot_city']) ?></span></td>
                                <td><?= e($s['waterman_name']) ?></td>
                                <td class="tnum nowrap"><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?> <span class="sub"><?= e(format_duration_hhmm((int)$s['duration_minutes'])) ?></span></td>
                                <td>
                                    <?php if ($pol !== 'aucune' || $s['health_symptoms'] !== 'aucun'): ?>
                                        <?php foreach (alert_kinds_of($s) as $k): ?>
                                            <span class="tag <?= e($kindTag($k)) ?>"><?= e(t('admin.kind.' . $k)) ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="tag tag--ok"><?= e(t('tag.ok')) ?></span>
                                    <?php endif; ?>
                                    <?php if ($s['notes'] !== ''): ?>
                                        <span class="note"><?= e($s['notes']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="row-actions">
                                    <details class="confirm">
                                        <summary><?= e(t('admin.delete')) ?></summary>
                                        <form method="POST" action="/admin/session/delete">
                                            <?= $hidden() ?>
                                            <input type="hidden" name="session_id" value="<?= e((string)$s['id']) ?>">
                                            <button type="submit" class="link-btn link-btn--danger"><?= e(t('admin.delete_session_confirm')) ?></button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="admin-users">
            <div>
                <h2 class="h-small"><?= e(t('admin.users_title')) ?></h2>
                <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.users_title')) ?>">
                    <table class="data admin-table">
                        <thead>
                            <tr>
                                <th scope="col"><?= e(t('admin.col.user')) ?></th>
                                <th scope="col"><?= e(t('admin.col.role')) ?></th>
                                <th scope="col"><?= e(t('admin.col.joined')) ?></th>
                                <th scope="col" class="num"><?= e(t('col.reports')) ?></th>
                                <th scope="col"><?= e(t('admin.col.actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <?php $isMe = (int)$u['id'] === (int)$admin['id']; $uIsAdmin = (int)$u['is_admin'] === 1; ?>
                                <tr>
                                    <td><strong><?= e($u['username']) ?></strong><?= $isMe ? ' <span class="sub">' . e(t('admin.you')) . '</span>' : '' ?></td>
                                    <td><span class="tag <?= $uIsAdmin ? 'tag--role' : 'tag--plain' ?>"><?= e(t($uIsAdmin ? 'admin.role.admin' : 'admin.role.surfer')) ?></span></td>
                                    <td class="tnum nowrap"><?= e(fmt_date($u['created_at'])) ?></td>
                                    <td class="num"><?= e((string)$u['session_count']) ?></td>
                                    <td class="row-actions">
                                        <?php if (!$isMe): ?>
                                            <form method="POST" action="/admin/user" class="inline-form">
                                                <?= $hidden() ?>
                                                <input type="hidden" name="user_id" value="<?= e((string)$u['id']) ?>">
                                                <input type="hidden" name="action" value="<?= $uIsAdmin ? 'demote' : 'promote' ?>">
                                                <button type="submit" class="link-btn"><?= e(t($uIsAdmin ? 'admin.demote' : 'admin.promote')) ?></button>
                                            </form>
                                            <details class="confirm">
                                                <summary><?= e(t('admin.delete_user')) ?></summary>
                                                <form method="POST" action="/admin/user" class="confirm-box">
                                                    <?= $hidden() ?>
                                                    <input type="hidden" name="user_id" value="<?= e((string)$u['id']) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <span class="check-inline">
                                                        <input type="checkbox" id="ws-<?= e((string)$u['id']) ?>" name="with_sessions" value="1">
                                                        <label for="ws-<?= e((string)$u['id']) ?>"><?= e(t('admin.with_sessions')) ?></label>
                                                    </span>
                                                    <button type="submit" class="link-btn link-btn--danger"><?= e(t('admin.delete_user_confirm')) ?></button>
                                                </form>
                                            </details>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <form method="POST" action="/admin/create" class="sheet sheet--narrow admin-create" id="creer-admin" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <h2><?= e(t('admin.create_title')) ?></h2>
                <p class="hint"><?= e(t('admin.create_hint')) ?></p>
                <?php foreach (['username' => ['text', 'username'], 'password' => ['password', 'new-password'], 'password_confirm' => ['password', 'new-password']] as $field => [$type, $ac]): ?>
                    <div class="field">
                        <label for="ac-<?= e($field) ?>"><?= e(t('admin.f.' . $field)) ?></label>
                        <input type="<?= e($type) ?>" id="ac-<?= e($field) ?>" name="<?= e($field) ?>" autocomplete="<?= e($ac) ?>" required
                            <?= $field === 'username' ? 'maxlength="30" value="' . e($createOld) . '"' : 'maxlength="200"' ?>
                            <?= isset($createErrors[$field]) ? 'aria-invalid="true" aria-describedby="ac-err-' . e($field) . '"' : '' ?>>
                        <?php if (isset($createErrors[$field])): ?>
                            <p class="field-error" id="ac-err-<?= e($field) ?>"><?= e($createErrors[$field]) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <button type="submit" class="btn btn--primary"><?= e(t('admin.create_btn')) ?></button>
            </form>
        </div>
    <?php endif; ?>
</section>
