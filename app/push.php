<?php
declare(strict_types=1);

/** Has the user muted this app's notifications? Default: on. */
function notif_enabled(int $uid, ?int $appId): bool
{
    if (!$appId) return true;
    $v = qv('SELECT enabled FROM notif_prefs WHERE user_id = ? AND app_id = ?', [$uid, $appId]);
    return $v === null ? true : (int)$v === 1;
}

function in_quiet_hours(): bool
{
    $h = (int)date('G');
    return $h >= 22 || $h < 7;
}

/**
 * Sends a notification. $app may be null (a general "Frakció" message).
 * $force: a manual message ignores per-app mute (but still respects quiet hours as "silent").
 * Returns [recipients, devices, delivered].
 */
function send_notification(array $userIds, ?array $app, string $title, string $body, string $link = '', bool $force = false, bool $urgent = false): array
{
    $userIds = array_values(array_unique(array_map('intval', $userIds)));
    if (!$userIds) return [0, 0, 0];
    $in = implode(',', array_fill(0, count($userIds), '?'));
    $users = [];
    foreach (q("SELECT id, quiet FROM users WHERE status = 'active' AND id IN ($in)", $userIds)->fetchAll() as $u) $users[(int)$u['id']] = $u;
    $subs = q("SELECT * FROM push_subs WHERE user_id IN ($in)", $userIds)->fetchAll();
    $appLabel = $app ? $app['name'] : 'Frakció';
    $icon = $app ? url('appicon', ['i' => $app['icon'], 'c' => ltrim($app['color'], '#')]) : url('appicon', ['i' => 'bell', 'c' => 'F23D4F']);
    $url = $link !== '' ? $link : ($app ? url('app', ['k' => $app['akey']]) : url('home'));
    $devices = 0; $ok = 0; $recips = [];
    foreach ($subs as $s) {
        $uid = (int)$s['user_id'];
        if (!isset($users[$uid])) continue;
        if (!$force && $app && !notif_enabled($uid, (int)$app['id'])) continue;
        $recips[$uid] = true;
        $silent = !$urgent && (int)$users[$uid]['quiet'] === 1 && in_quiet_hours();
        $msg = [
            'title' => $appLabel . ' · ' . $title,
            'body' => $body,
            'url' => base_url() . '/' . $url,
            'icon' => base_url() . '/' . $icon,
            'badge' => base_url() . '/assets/badge.png',
            'tag' => $app ? 'app-' . $app['akey'] : 'frakcio',
            'silent' => $silent,
        ];
        $devices++;
        $code = webpush_send($s, $msg);
        if ($code >= 200 && $code < 300) $ok++;
    }
    app_log("PUSH [$appLabel] → " . count($recips) . " fő, $devices eszköz, $ok sikeres | $title");
    return [count($recips), $devices, $ok];
}

function role_user_ids(array $roles): array
{
    if (!$roles) return [];
    $in = implode(',', array_fill(0, count($roles), '?'));
    return array_map('intval', q("SELECT id FROM users WHERE status = 'active' AND role IN ($in)", array_values($roles))->fetchAll(PDO::FETCH_COLUMN));
}

function api_token(): string
{
    $t = setting('api_token', '');
    if ($t === '') { $t = bin2hex(random_bytes(20)); set_setting('api_token', $t); }
    return $t;
}
