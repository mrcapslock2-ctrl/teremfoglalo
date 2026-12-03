<?php
declare(strict_types=1);

const REMEMBER_COOKIE = 'FRREM';
const REMEMBER_DAYS = 30;

function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    try {
        $id = $_SESSION['uid'] ?? null;
        if (!$id) $id = remember_login();
        if ($id) $u = q1("SELECT * FROM users WHERE id = ? AND status = 'active'", [$id]);
    } catch (Throwable $e) {
        $u = null;
    }
    return $u;
}

function forget_current_user_cache(): void
{
    // current_user() keeps a static cache; a redirect follows every state change, so nothing to do.
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect(url('login'));
    }
    return $u;
}

function is_foadmin(?array $u = null): bool
{
    $u = $u ?? current_user();
    return $u && $u['role'] === 'foadmin';
}

function can_push(?array $u = null): bool
{
    $u = $u ?? current_user();
    return $u && in_array($u['role'], PUSH_SENDERS, true);
}

function require_foadmin(): array
{
    $u = require_login();
    if (!is_foadmin($u)) { http_response_code(403); exit('Ehhez Főadmin jogosultság kell.'); }
    return $u;
}

function login_user(array $u, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    update('users', ['last_login' => now()], 'id = ?', [$u['id']]);
    if ($remember) remember_set((int)$u['id']);
}

function logout_user(): void
{
    $c = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (is_string($c) && str_contains($c, ':')) {
        [$sel] = explode(':', $c, 2);
        q('DELETE FROM remember WHERE selector = ?', [$sel]);
    }
    remember_cookie('', time() - 3600);
    $_SESSION = [];
    session_regenerate_id(true);
}

function remember_cookie(string $value, int $expires): void
{
    setcookie(REMEMBER_COOKIE, $value, ['expires' => $expires, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
}

function remember_set(int $uid): void
{
    $sel = bin2hex(random_bytes(9));
    $val = bin2hex(random_bytes(24));
    $exp = time() + REMEMBER_DAYS * 86400;
    insert('remember', ['user_id' => $uid, 'selector' => $sel, 'hash' => hash('sha256', $val), 'expires' => date('Y-m-d H:i:s', $exp)]);
    remember_cookie("$sel:$val", $exp);
}

/** Logs in from the "stay signed in" cookie. Returns the user id or null. */
function remember_login(): ?int
{
    $c = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!is_string($c) || !str_contains($c, ':')) return null;
    [$sel, $val] = explode(':', $c, 2);
    $r = q1('SELECT * FROM remember WHERE selector = ?', [$sel]);
    if (!$r || $r['expires'] < now() || !hash_equals($r['hash'], hash('sha256', $val))) {
        if ($r) q('DELETE FROM remember WHERE id = ?', [$r['id']]);
        remember_cookie('', time() - 3600);
        return null;
    }
    // rotate the token
    q('DELETE FROM remember WHERE id = ?', [$r['id']]);
    q('DELETE FROM remember WHERE expires < ?', [now()]);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$r['user_id'];
    remember_set((int)$r['user_id']);
    return (int)$r['user_id'];
}

function new_token(int $days = 7): array
{
    return [bin2hex(random_bytes(24)), date('Y-m-d H:i:s', strtotime("+$days days"))];
}

function user_by_token(string $token): ?array
{
    if ($token === '' || strlen($token) < 20) return null;
    $u = q1('SELECT * FROM users WHERE token = ?', [$token]);
    if (!$u || !$u['token_expires'] || $u['token_expires'] < now() || $u['status'] === 'disabled') return null;
    return $u;
}

/** Simple brute-force brake per IP. */
function login_throttle(bool $failed = false): bool
{
    $f = DATA_DIR . '/lt_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $d = is_file($f) ? json_decode((string)file_get_contents($f), true) : ['n' => 0, 't' => time()];
    if (time() - $d['t'] > 900) $d = ['n' => 0, 't' => time()];
    if ($failed) { $d['n']++; @file_put_contents($f, json_encode($d)); }
    return $d['n'] < 10;
}

function password_ok(string $p): ?string
{
    if (mb_strlen($p) < 10) return 'A jelszó legalább 10 karakter legyen.';
    if (!preg_match('/\d/', $p) || !preg_match('/\pL/u', $p)) return 'A jelszóban legyen betű és szám is.';
    return null;
}
