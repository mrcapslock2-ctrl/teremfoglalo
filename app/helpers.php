<?php
declare(strict_types=1);

const SERVICES = [
    'hang' => 'Hangosítás',
    'kivetito' => 'Kivetítő',
    'prezentacio' => 'Prezentáció',
    'tolmacs' => 'Tolmácsolás',
    'video' => 'Videó',
    'hatter' => 'Háttér',
    'gepeles' => 'Hanganyag gépelése',
    'masolas' => 'Másolás',
];

const PDF_ROOM_OPTIONS = [
    '' => '— nincs a nyomtatványon (névvel írjuk rá) —',
    'vii' => 'VII. Tárgyaló',
    '661' => '661. Tárgyaló',
    '374' => '374. Tárgyaló',
    'frakcio' => 'Parlamenti Frakcióiroda',
];

const ROLES = [
    'user' => 'Munkatárs',
    'admin' => 'Admin',
    'hv' => 'Hivatalvezetés',
    'sajto' => 'Sajtóosztály',
    'superadmin' => 'Főadmin',
];

/** Who approves a room's bookings (rooms.approver_role). */
const APPROVER_ROLES = [
    'hv' => 'Hivatalvezetés',
    'sajto' => 'Sajtóosztály',
];

const STATUSES = [
    'pending' => ['Engedélyezésre vár', 'st-pending'],
    'approved' => ['Engedélyezve', 'st-ok'],
    'rejected' => ['Elutasítva', 'st-bad'],
    'cancelled' => ['Lemondva', 'st-muted'],
    'hold' => ['Előfoglalás', 'st-hold'],
    'expired' => ['Lejárt előfoglalás', 'st-muted'],
];

const HU_MONTHS = ['', 'január', 'február', 'március', 'április', 'május', 'június', 'július', 'augusztus', 'szeptember', 'október', 'november', 'december'];
const HU_MONTHS_SHORT = ['', 'jan.', 'febr.', 'márc.', 'ápr.', 'máj.', 'jún.', 'júl.', 'aug.', 'szept.', 'okt.', 'nov.', 'dec.'];
const HU_DAYS = ['vasárnap', 'hétfő', 'kedd', 'szerda', 'csütörtök', 'péntek', 'szombat'];

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function base_url(): string
{
    global $CONFIG;
    if (!empty($CONFIG['base_url'])) return rtrim($CONFIG['base_url'], '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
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

function view(string $name, array $vars = [], ?string $title = null): void
{
    extract($vars);
    $pageTitle = $title;
    ob_start();
    require APP_DIR . '/views/' . $name . '.php';
    $content = ob_get_clean();
    require APP_DIR . '/views/layout.php';
}

function hu_date(string $ymd, bool $weekday = true): string
{
    $t = strtotime($ymd);
    $s = date('Y', $t) . '. ' . HU_MONTHS[(int)date('n', $t)] . ' ' . (int)date('j', $t) . '.';
    return $weekday ? $s . ', ' . HU_DAYS[(int)date('w', $t)] : $s;
}

function hu_short(string $ymd): string
{
    $t = strtotime($ymd);
    return HU_MONTHS_SHORT[(int)date('n', $t)] . ' ' . (int)date('j', $t) . '.';
}

function hu_dt(?string $dt): string
{
    if (!$dt) return '';
    return date('Y. m. d. H:i', strtotime($dt));
}

/** Adds N working days (Mon–Fri) to a date. */
function add_workdays(string $ymd, int $n): string
{
    $t = strtotime($ymd);
    while ($n > 0) {
        $t = strtotime('+1 day', $t);
        $w = (int)date('N', $t);
        if ($w <= 5) $n--;
    }
    return date('Y-m-d', $t);
}

function services_text(string $csv): string
{
    $out = [];
    foreach (array_filter(explode(',', $csv)) as $k) if (isset(SERVICES[$k])) $out[] = SERVICES[$k];
    return $out ? implode(', ', $out) : '—';
}

function status_badge(string $st): string
{
    [$label, $cls] = STATUSES[$st] ?? [$st, 'st-muted'];
    return '<span class="badge ' . $cls . '">' . e($label) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $s = '';
    foreach (array_slice($parts, 0, 2) as $p) $s .= mb_substr($p, 0, 1);
    return mb_strtoupper($s ?: '?');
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
