<?php
declare(strict_types=1);

const ROLES = [
    'foadmin' => 'Főadmin',
    'admin' => 'Admin',
    'hv' => 'Hivatalvezetés',
    'sajto' => 'Sajtóosztály',
    'munkatars' => 'Munkatárs',
];
const ROLE_COLORS = [
    'foadmin' => '#F23D4F',
    'admin' => '#F28C28',
    'hv' => '#E9C46A',
    'sajto' => '#8B5CF6',
    'munkatars' => '#14A37F',
];
/** Who may send manual push messages. */
const PUSH_SENDERS = ['foadmin', 'admin', 'hv', 'sajto'];

const ICONS = [
    'home' => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
    'cal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
    'meg' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15 9a4 4 0 0 1 0 6M18 6a8 8 0 0 1 0 12"/>',
    'news' => '<path d="M4 5h13v14H6a2 2 0 0 1-2-2V5z"/><path d="M17 9h3v8a2 2 0 0 1-2 2"/><path d="M8 9h5M8 13h5M8 17h3"/>',
    'srch' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
    'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>',
    'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.3-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.8c2 .7 3.2 2.5 3.6 5.2"/>',
    'send' => '<path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4z"/>',
    'cog' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    'out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
    'ext' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14L21 3"/>',
    'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
    'doc' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
    'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
    'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    'phone' => '<rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/>',
    'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    'back' => '<path d="M15 18l-6-6 6-6"/>',
    'reload' => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
];
const ICON_LABELS = ['cal' => 'Naptár', 'meg' => 'Hangszóró', 'news' => 'Újság', 'srch' => 'Nagyító', 'doc' => 'Dokumentum', 'chart' => 'Grafikon', 'star' => 'Csillag', 'mail' => 'Levél', 'users' => 'Emberek', 'grid' => 'Rács', 'phone' => 'Telefon', 'shield' => 'Pajzs'];

function icon(string $name, int $size = 20, string $stroke = 'currentColor', float $w = 2): string
{
    $p = ICONS[$name] ?? ICONS['grid'];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="' . e($stroke) . '" stroke-width="' . $w . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function base_url(): string
{
    global $CONFIG;
    if (!empty($CONFIG['base_url'])) return rtrim($CONFIG['base_url'], '/');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return (is_https() ? 'https' : 'http') . '://' . $host . $dir;
}

function url(string $route = '', array $params = []): string
{
    $q = $route !== '' ? ['r' => $route] + $params : $params;
    return 'index.php' . ($q ? '?' . http_build_query($q) : '');
}

function abs_url(string $route = '', array $params = []): string
{
    return base_url() . '/' . url($route, $params);
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Érvénytelen kérés (lejárt az oldal). Töltsd újra az oldalt, és próbáld újra.');
    }
}

function post(string $k, string $d = ''): string
{
    $v = $_POST[$k] ?? $d;
    return is_string($v) ? trim($v) : $d;
}

function get(string $k, string $d = ''): string
{
    $v = $_GET[$k] ?? $d;
    return is_string($v) ? trim($v) : $d;
}

function view(string $name, array $vars = [], ?string $title = null, string $layout = 'layout'): void
{
    extract($vars);
    $pageTitle = $title;
    ob_start();
    require APP_DIR . '/views/' . $name . '.php';
    $content = ob_get_clean();
    require APP_DIR . '/views/' . $layout . '.php';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $s = '';
    foreach (array_slice($parts, 0, 2) as $p) $s .= mb_substr($p, 0, 1);
    return mb_strtoupper($s ?: '?');
}

const HU_MONTHS = ['január', 'február', 'március', 'április', 'május', 'június', 'július', 'augusztus', 'szeptember', 'október', 'november', 'december'];
const HU_DAYS = ['vasárnap', 'hétfő', 'kedd', 'szerda', 'csütörtök', 'péntek', 'szombat'];

function hu_today(): string
{
    return mb_convert_case(HU_DAYS[(int)date('w')], MB_CASE_TITLE) . ', ' . HU_MONTHS[(int)date('n') - 1] . ' ' . (int)date('j') . '.';
}

function ago(?string $dt): string
{
    if (!$dt) return '';
    $d = time() - strtotime($dt);
    if ($d < 60) return 'most';
    if ($d < 3600) return floor($d / 60) . ' perce';
    if ($d < 86400) return floor($d / 3600) . ' órája';
    if ($d < 7 * 86400) return floor($d / 86400) . ' napja';
    return date('Y.m.d.', strtotime($dt));
}

function greeting(): string
{
    $h = (int)date('G');
    return $h < 9 ? 'Jó reggelt' : ($h < 18 ? 'Jó napot' : 'Jó estét');
}

function first_name(string $name): string
{
    $p = preg_split('/\s+/u', trim($name)) ?: [];
    return count($p) > 1 ? end($p) : ($p[0] ?? '');
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function app_log(string $msg): void
{
    @file_put_contents(DATA_DIR . '/app.log', '[' . now() . '] ' . $msg . "\n", FILE_APPEND);
}

function audit(string $action, string $detail = '', ?int $uid = null): void
{
    try {
        $u = $uid ?? (current_user()['id'] ?? null);
        insert('audit', ['user_id' => $u, 'action' => $action, 'detail' => mb_substr($detail, 0, 250), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'created_at' => now()]);
    } catch (Throwable $e) { }
}

const AUDIT_LABELS = [
    'login' => 'Belépés', 'login_fail' => 'Sikertelen belépés', 'logout' => 'Kilépés', 'open_app' => 'Alkalmazás megnyitása',
    'invite' => 'Meghívás', 'user_edit' => 'Felhasználó módosítása', 'password' => 'Jelszó beállítása', 'reset_link' => 'Jelszó-visszaállító link',
    'push_send' => 'Push üzenet', 'apps_edit' => 'Alkalmazások módosítása', 'update' => 'Frissítés', 'rollback' => 'Visszaállítás', 'api_push' => 'Push alkalmazásból',
];
