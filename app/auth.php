<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['uid'] ?? null;
    try {
        $u = $id ? q1("SELECT * FROM users WHERE id = ? AND status = 'active'", [$id]) : null;
    } catch (Throwable $e) {
        $u = null;
    }
    // Főadmin "view as" preview: the role is swapped for display only (read-only, see index.php)
    if ($u && $u['role'] === 'superadmin' && !empty($_SESSION['preview_role']) && isset(ROLES[$_SESSION['preview_role']])) {
        $u['real_role'] = 'superadmin';
        $u['role'] = $_SESSION['preview_role'];
    }
    return $u;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect(url('login'));
    }
    return $u;
}

function is_staff(?array $u = null): bool
{
    $u = $u ?? current_user();
    return $u && in_array($u['role'], ['admin', 'hv', 'sajto', 'superadmin'], true);
}

/** Has an approver role at all (sees the approval screen). */
function can_approve(?array $u = null): bool
{
    $u = $u ?? current_user();
    return $u && in_array($u['role'], ['hv', 'sajto', 'superadmin'], true);
}

/** May decide on bookings of this room. */
function can_approve_room(array $room, ?array $u = null): bool
{
    $u = $u ?? current_user();
    if (!$u) return false;
    return $u['role'] === 'superadmin' || $u['role'] === ($room['approver_role'] ?? 'hv');
}

/** Room ids the user may approve. */
function approvable_room_ids(array $u): array
{
    if ($u['role'] === 'superadmin') return array_map('intval', q('SELECT id FROM rooms')->fetchAll(PDO::FETCH_COLUMN));
    return array_map('intval', q('SELECT id FROM rooms WHERE approver_role = ?', [$u['role']])->fetchAll(PDO::FETCH_COLUMN));
}

function is_admin(?array $u = null): bool
{
    $u = $u ?? current_user();
    return $u && in_array($u['role'], ['admin', 'superadmin'], true);
}

function is_superadmin(?array $u = null): bool
{
    $u = $u ?? current_user();
    return $u && $u['role'] === 'superadmin';
}

function require_role(callable $check): array
{
    $u = require_login();
    if (!$check($u)) {
        http_response_code(403);
        view('message', ['msg' => 'Ehhez az oldalhoz nincs jogosultságod.'], 'Nincs jogosultság');
        exit;
    }
    return $u;
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    update('users', ['last_login' => now()], 'id = ?', [$u['id']]);
}

function new_token(): array
{
    return [bin2hex(random_bytes(24)), date('Y-m-d H:i:s', strtotime('+7 days'))];
}

function user_by_token(string $token): ?array
{
    if ($token === '' || strlen($token) < 20) return null;
    $u = q1('SELECT * FROM users WHERE token = ?', [$token]);
    if (!$u || !$u['token_expires'] || $u['token_expires'] < now() || $u['status'] === 'disabled') return null;
    return $u;
}

/** Simple brute-force brake per session + IP. */
function login_throttle(bool $failed = false): bool
{
    $key = 'lt_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $f = DATA_DIR . '/' . $key;
    $d = is_file($f) ? json_decode((string)file_get_contents($f), true) : ['n' => 0, 't' => time()];
    if (time() - $d['t'] > 900) $d = ['n' => 0, 't' => time()];
    if ($failed) { $d['n']++; @file_put_contents($f, json_encode($d)); }
    return $d['n'] < 10;
}

function in_preview(): bool
{
    $u = current_user();
    return $u && ($u['real_role'] ?? '') === 'superadmin';
}
