<?php
declare(strict_types=1);

function all_apps(bool $activeOnly = true): array
{
    return q('SELECT * FROM apps' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY sort, id')->fetchAll();
}

function app_by_key(string $k): ?array
{
    return q1('SELECT * FROM apps WHERE akey = ? AND active = 1', [$k]);
}

function app_by_id(?int $id): ?array
{
    return $id ? q1('SELECT * FROM apps WHERE id = ?', [$id]) : null;
}

/** role → [app_id => true] */
function role_app_map(): array
{
    $m = [];
    foreach (q('SELECT role, app_id FROM role_apps')->fetchAll() as $r) $m[$r['role']][(int)$r['app_id']] = true;
    return $m;
}

/** Per-user overrides: app_id => allowed (0/1). */
function user_overrides(int $uid): array
{
    $m = [];
    foreach (q('SELECT app_id, allowed FROM user_apps WHERE user_id = ?', [$uid])->fetchAll() as $r) $m[(int)$r['app_id']] = (int)$r['allowed'];
    return $m;
}

function user_can_app(array $u, array $app): bool
{
    static $roleMap = null;
    $roleMap ??= role_app_map();
    $ov = user_overrides((int)$u['id']);
    if (isset($ov[(int)$app['id']])) return $ov[(int)$app['id']] === 1;
    return !empty($roleMap[$u['role']][(int)$app['id']]);
}

function visible_apps(array $u): array
{
    return array_values(array_filter(all_apps(), fn($a) => user_can_app($u, $a)));
}

/** Users who may see the given app. */
function app_user_ids(array $app): array
{
    $ids = [];
    foreach (q("SELECT * FROM users WHERE status = 'active'")->fetchAll() as $u) {
        if (user_can_app($u, $app)) $ids[] = (int)$u['id'];
    }
    return $ids;
}

function app_tab_label(array $a): string
{
    return $a['tab_label'] !== '' ? $a['tab_label'] : $a['name'];
}

/** A page served over https cannot show an http:// app inside it. */
function app_frameable(array $a): bool
{
    if ($a['open_mode'] !== 'frame') return false;
    return !(is_https() && str_starts_with(strtolower($a['url']), 'http://'));
}

function app_host(array $a): string
{
    $p = parse_url($a['url']);
    return ($p['host'] ?? $a['url']) . (isset($p['port']) ? ':' . $p['port'] : '');
}
