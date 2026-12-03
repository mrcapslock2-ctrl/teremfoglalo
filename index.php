<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$r = get('r', 'home');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ---------- Public, data-free routes ----------
if ($r === 'appicon') {
    serve_app_icon(get('i', 'grid'), get('c', 'F28C28'));
    exit;
}

// ---------- First run ----------
try { migrate(); } catch (Throwable $e) {
    http_response_code(500);
    exit('Az adatbázis nem érhető el: ' . e($e->getMessage()));
}
if (!installed()) {
    if ($method === 'POST') {
        check_csrf();
        $name = post('name'); $email = mb_strtolower(post('email')); $p = post('password');
        $err = null;
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Add meg a nevet és egy érvényes e-mail címet.';
        elseif ($p !== post('password2')) $err = 'A két jelszó nem egyezik.';
        else $err = password_ok($p);
        if ($err) { flash($err, 'err'); redirect(url()); }
        $id = insert('users', ['email' => $email, 'name' => $name, 'password_hash' => password_hash($p, PASSWORD_DEFAULT), 'role' => 'foadmin', 'status' => 'active', 'created_at' => now()]);
        audit('invite', 'Telepítés – első Főadmin: ' . $email, $id);
        login_user(q1('SELECT * FROM users WHERE id = ?', [$id]), true);
        flash('Kész! A Frakció oldal működik. Hívd meg a munkatársakat a Felhasználók oldalon.');
        redirect(url('home'));
    }
    view('install', [], 'Telepítés', 'bare');
    exit;
}

// ---------- API: other apps can send a push through the Frakció ----------
if ($r === 'api_push') {
    $tok = $_SERVER['HTTP_X_FRAKCIO_TOKEN'] ?? '';
    if ($method !== 'POST' || !is_string($tok) || !hash_equals(api_token(), $tok)) json_out(['ok' => false, 'error' => 'Hibás token'], 403);
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $app = app_by_key((string)($in['app'] ?? ''));
    if (!$app) json_out(['ok' => false, 'error' => 'Ismeretlen alkalmazás'], 400);
    $ids = [];
    if (!empty($in['emails']) && is_array($in['emails'])) {
        $em = array_map(fn($x) => mb_strtolower((string)$x), $in['emails']);
        $inq = implode(',', array_fill(0, count($em), '?'));
        $ids = array_map('intval', q("SELECT id FROM users WHERE status = 'active' AND email IN ($inq)", $em)->fetchAll(PDO::FETCH_COLUMN));
    } elseif (!empty($in['roles']) && is_array($in['roles'])) {
        $ids = role_user_ids(array_values(array_intersect(array_keys(ROLES), $in['roles'])));
    } else {
        $ids = app_user_ids($app);
    }
    $ids = array_values(array_filter($ids, fn($id) => user_can_app(q1('SELECT * FROM users WHERE id = ?', [$id]), $app)));
    $res = send_notification($ids, $app, mb_substr((string)($in['title'] ?? ''), 0, 120), mb_substr((string)($in['body'] ?? ''), 0, 400), (string)($in['link'] ?? ''));
    audit('api_push', $app['name'] . ': ' . ($in['title'] ?? ''), null);
    json_out(['ok' => true, 'recipients' => $res[0], 'devices' => $res[1], 'delivered' => $res[2]]);
}

// ---------- Sign in / invitations ----------
if ($r === 'login') {
    if (current_user()) redirect(url('home'));
    if ($method === 'POST') {
        check_csrf();
        if (!login_throttle()) { flash('Túl sok sikertelen próbálkozás. Próbáld újra 15 perc múlva.', 'err'); redirect(url('login')); }
        $email = mb_strtolower(post('email'));
        $u = q1("SELECT * FROM users WHERE email = ?", [$email]);
        if ($u && $u['status'] === 'active' && $u['password_hash'] && password_verify(post('password'), $u['password_hash'])) {
            login_user($u, post('remember') === '1');
            audit('login', '', (int)$u['id']);
            $to = $_SESSION['after_login'] ?? url('home');
            unset($_SESSION['after_login']);
            redirect(is_string($to) && str_starts_with($to, '/') ? $to : url('home'));
        }
        login_throttle(true);
        audit('login_fail', $email, $u['id'] ?? null);
        flash('Hibás e-mail cím vagy jelszó.', 'err');
        $_SESSION['last_email'] = $email;
        redirect(url('login'));
    }
    view('login', ['apps' => all_apps()], 'Belépés', 'bare');
    exit;
}

if ($r === 'invite') {
    $token = get('t');
    $u = user_by_token($token);
    if (!$u) { view('message', ['title' => 'A link lejárt', 'text' => 'Ez a meghívó- vagy jelszólink már nem érvényes. Kérj újat a Főadmintól.'], 'Lejárt link', 'bare'); exit; }
    if ($method === 'POST') {
        check_csrf();
        $p = post('password');
        $err = $p !== post('password2') ? 'A két jelszó nem egyezik.' : password_ok($p);
        $name = post('name') ?: $u['name'];
        if ($err) { flash($err, 'err'); redirect(url('invite', ['t' => $token])); }
        update('users', ['password_hash' => password_hash($p, PASSWORD_DEFAULT), 'status' => 'active', 'token' => null, 'token_expires' => null, 'name' => $name], 'id = ?', [$u['id']]);
        audit('password', 'Meghívó / jelszólink', (int)$u['id']);
        login_user(q1('SELECT * FROM users WHERE id = ?', [$u['id']]), true);
        flash('Üdv a Frakció oldalon!');
        redirect(url('home'));
    }
    view('invite', ['u' => $u, 'token' => $token], 'Jelszó beállítása', 'bare');
    exit;
}

if ($r === 'forgot') {
    view('message', ['title' => 'Elfelejtett jelszó', 'text' => 'Szólj a Főadminnak: a Felhasználók oldalon egy kattintással készít neked új jelszólinket.'], 'Elfelejtett jelszó', 'bare');
    exit;
}

if ($r === 'logout') {
    if ($method === 'POST') { check_csrf(); audit('logout'); logout_user(); }
    redirect(url('login'));
}

// ---------- Everything below needs a signed-in user ----------
$me = require_login();

switch ($r) {

case 'home':
    $apps = visible_apps($me);
    $appIds = array_map(fn($a) => (int)$a['id'], $apps);
    $feed = q('SELECT m.*, a.name AS app_name, a.color AS app_color, a.icon AS app_icon, a.akey AS app_key FROM messages m LEFT JOIN apps a ON a.id = m.app_id ORDER BY m.id DESC LIMIT 30')->fetchAll();
    $feed = array_values(array_filter($feed, function ($m) use ($me, $appIds) {
        if ($m['app_id'] && !in_array((int)$m['app_id'], $appIds, true)) return false;
        $t = json_decode((string)$m['target'], true) ?: [];
        return !$t || in_array($me['role'], $t, true) || is_foadmin($me);
    }));
    view('home', ['apps' => $apps, 'feed' => array_slice($feed, 0, 8)], 'Kezdőlap');
    break;

case 'app':
    $app = app_by_key(get('k'));
    if (!$app || !user_can_app($me, $app)) { flash('Ehhez az alkalmazáshoz nincs hozzáférésed.', 'err'); redirect(url('home')); }
    audit('open_app', $app['name']);
    view('app', ['app' => $app], $app['name']);
    break;

// ----- Notifications -----
case 'notifications':
    if ($method === 'POST') {
        check_csrf();
        foreach (visible_apps($me) as $a) {
            $on = isset($_POST['n'][$a['id']]) ? 1 : 0;
            q('DELETE FROM notif_prefs WHERE user_id = ? AND app_id = ?', [$me['id'], $a['id']]);
            insert('notif_prefs', ['user_id' => $me['id'], 'app_id' => $a['id'], 'enabled' => $on]);
        }
        update('users', ['quiet' => post('quiet') === '1' ? 1 : 0], 'id = ?', [$me['id']]);
        flash('Értesítési beállítások elmentve.');
        redirect(url('notifications'));
    }
    $devices = q('SELECT id, ua, created_at FROM push_subs WHERE user_id = ? ORDER BY id DESC', [$me['id']])->fetchAll();
    view('notifications', ['apps' => visible_apps($me), 'devices' => $devices], 'Értesítések');
    break;

case 'push_key':
    json_out(['key' => vapid_public_key()]);

case 'push_subscribe':
    check_csrf();
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $ep = (string)($in['endpoint'] ?? ''); $k = $in['keys'] ?? [];
    if (!preg_match('#^https://#', $ep) || empty($k['p256dh']) || empty($k['auth'])) json_out(['ok' => false], 400);
    q('DELETE FROM push_subs WHERE endpoint = ?', [$ep]);
    insert('push_subs', ['user_id' => $me['id'], 'endpoint' => $ep, 'p256dh' => (string)$k['p256dh'], 'auth' => (string)$k['auth'], 'ua' => mb_substr(device_label($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250), 'created_at' => now()]);
    json_out(['ok' => true]);

case 'push_unsubscribe':
    check_csrf();
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    if (!empty($in['endpoint'])) q('DELETE FROM push_subs WHERE endpoint = ? AND user_id = ?', [(string)$in['endpoint'], $me['id']]);
    if (!empty($in['id'])) q('DELETE FROM push_subs WHERE id = ? AND user_id = ?', [(int)$in['id'], $me['id']]);
    json_out(['ok' => true]);

case 'push_test':
    check_csrf();
    $res = send_notification([(int)$me['id']], null, 'Próba', 'Működnek az értesítések ezen az eszközön. 🎉', '', true, true);
    json_out(['ok' => $res[2] > 0, 'devices' => $res[1], 'delivered' => $res[2]]);

// ----- Manual push message -----
case 'send':
    if (!can_push($me)) { flash('Üzenetet a Főadmin, az Admin, a Hivatalvezetés és a Sajtóosztály küldhet.', 'err'); redirect(url('home')); }
    if ($method === 'POST') {
        check_csrf();
        $title = mb_substr(post('title'), 0, 120); $body = mb_substr(post('body'), 0, 400);
        $roles = array_values(array_intersect(array_keys(ROLES), (array)($_POST['roles'] ?? [])));
        $app = app_by_id((int)post('app_id')) ?: null;
        if ($title === '' || !$roles) { flash('Adj meg címet és legalább egy címzett csoportot.', 'err'); redirect(url('send')); }
        $ids = role_user_ids($roles);
        if ($app) $ids = array_values(array_filter($ids, fn($id) => user_can_app(q1('SELECT * FROM users WHERE id = ?', [$id]), $app)));
        $res = send_notification($ids, $app, $title, $body, '', true, post('urgent') === '1');
        insert('messages', ['sender_id' => $me['id'], 'sender_label' => ROLES[$me['role']], 'app_id' => $app['id'] ?? null, 'title' => $title, 'body' => $body,
            'target' => json_encode($roles), 'recipients' => count($ids), 'devices' => $res[1], 'delivered' => $res[2], 'created_at' => now()]);
        audit('push_send', $title . ' → ' . implode(', ', array_map(fn($r) => ROLES[$r], $roles)));
        flash('Elküldve: ' . count($ids) . ' címzett, ' . $res[2] . '/' . $res[1] . ' eszközre megérkezett.' . ($res[1] === 0 ? ' (Még senki nem kapcsolta be a push értesítést ezek közül.)' : ''));
        redirect(url('send'));
    }
    $hist = q('SELECT m.*, u.name AS sender_name, a.name AS app_name, a.color AS app_color FROM messages m LEFT JOIN users u ON u.id = m.sender_id LEFT JOIN apps a ON a.id = m.app_id ORDER BY m.id DESC LIMIT 30')->fetchAll();
    $counts = [];
    foreach (q("SELECT role, COUNT(*) c FROM users WHERE status = 'active' GROUP BY role")->fetchAll() as $c) $counts[$c['role']] = (int)$c['c'];
    view('send', ['hist' => $hist, 'apps' => all_apps(), 'counts' => $counts], 'Üzenet küldése');
    break;

// ----- Profile -----
case 'profile':
    if ($method === 'POST') {
        check_csrf();
        $name = post('name');
        if ($name !== '') update('users', ['name' => mb_substr($name, 0, 120)], 'id = ?', [$me['id']]);
        if (post('password') !== '') {
            if (!password_verify(post('current'), (string)$me['password_hash'])) { flash('A jelenlegi jelszó nem stimmel.', 'err'); redirect(url('profile')); }
            $err = post('password') !== post('password2') ? 'A két új jelszó nem egyezik.' : password_ok(post('password'));
            if ($err) { flash($err, 'err'); redirect(url('profile')); }
            update('users', ['password_hash' => password_hash(post('password'), PASSWORD_DEFAULT)], 'id = ?', [$me['id']]);
            q('DELETE FROM remember WHERE user_id = ?', [$me['id']]);
            audit('password', 'Saját jelszócsere');
        }
        flash('Elmentve.');
        redirect(url('profile'));
    }
    view('profile', [], 'Profil');
    break;

// ----- Users (Főadmin) -----
case 'users':
    require_foadmin();
    $role = get('role');
    $sql = 'SELECT * FROM users' . (isset(ROLES[$role]) ? ' WHERE role = ?' : '') . ' ORDER BY status = \'disabled\', name, email';
    $users = q($sql, isset(ROLES[$role]) ? [$role] : [])->fetchAll();
    $counts = [];
    foreach (q('SELECT role, COUNT(*) c FROM users GROUP BY role')->fetchAll() as $c) $counts[$c['role']] = (int)$c['c'];
    view('users', ['users' => $users, 'role' => $role, 'counts' => $counts, 'apps' => all_apps()], 'Felhasználók');
    break;

case 'user_invite':
    require_foadmin();
    check_csrf();
    $email = mb_strtolower(post('email')); $name = post('name'); $role = post('role');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !isset(ROLES[$role])) { flash('Érvényes e-mail címet és szerepkört adj meg.', 'err'); redirect(url('users')); }
    if (q1('SELECT id FROM users WHERE email = ?', [$email])) { flash('Ezzel az e-mail címmel már van felhasználó.', 'err'); redirect(url('users')); }
    [$tok, $exp] = new_token(14);
    $id = insert('users', ['email' => $email, 'name' => $name, 'role' => $role, 'status' => 'invited', 'token' => $tok, 'token_expires' => $exp, 'created_at' => now()]);
    audit('invite', $email . ' (' . ROLES[$role] . ')');
    $_SESSION['show_link'] = ['id' => $id, 'url' => abs_url('invite', ['t' => $tok]), 'kind' => 'Meghívó'];
    redirect(url('user', ['id' => $id]));

case 'user':
    require_foadmin();
    $u = q1('SELECT * FROM users WHERE id = ?', [(int)get('id')]);
    if (!$u) redirect(url('users'));
    if ($method === 'POST') {
        check_csrf();
        $role = post('role');
        if (!isset(ROLES[$role])) $role = $u['role'];
        if ((int)$u['id'] === (int)$me['id'] && $role !== 'foadmin') { flash('A saját Főadmin jogodat nem veheted el.', 'err'); redirect(url('user', ['id' => $u['id']])); }
        $status = post('status') === 'disabled' ? 'disabled' : ($u['status'] === 'invited' ? 'invited' : 'active');
        if ((int)$u['id'] === (int)$me['id']) $status = 'active';
        update('users', ['name' => mb_substr(post('name'), 0, 120), 'role' => $role, 'status' => $status], 'id = ?', [$u['id']]);
        $rm = role_app_map();
        q('DELETE FROM user_apps WHERE user_id = ?', [$u['id']]);
        foreach (all_apps(false) as $a) {
            $want = isset($_POST['app'][$a['id']]) ? 1 : 0;
            $def = !empty($rm[$role][(int)$a['id']]) ? 1 : 0;
            if ($want !== $def) insert('user_apps', ['user_id' => $u['id'], 'app_id' => $a['id'], 'allowed' => $want]);
        }
        if ($status === 'disabled') { q('DELETE FROM remember WHERE user_id = ?', [$u['id']]); }
        audit('user_edit', $u['email'] . ' → ' . ROLES[$role] . ($status === 'disabled' ? ' (letiltva)' : ''));
        flash('Elmentve.');
        redirect(url('user', ['id' => $u['id']]));
    }
    $link = $_SESSION['show_link'] ?? null;
    if ($link && (int)$link['id'] !== (int)$u['id']) $link = null;
    unset($_SESSION['show_link']);
    view('user', ['u' => $u, 'apps' => all_apps(false), 'roleMap' => role_app_map(), 'ov' => user_overrides((int)$u['id']), 'link' => $link,
        'devices' => (int)qv('SELECT COUNT(*) FROM push_subs WHERE user_id = ?', [$u['id']])], $u['name'] ?: $u['email']);
    break;

case 'user_link':
    require_foadmin();
    check_csrf();
    $u = q1('SELECT * FROM users WHERE id = ?', [(int)post('id')]);
    if (!$u) redirect(url('users'));
    [$tok, $exp] = new_token(7);
    update('users', ['token' => $tok, 'token_expires' => $exp], 'id = ?', [$u['id']]);
    audit('reset_link', $u['email']);
    $_SESSION['show_link'] = ['id' => $u['id'], 'url' => abs_url('invite', ['t' => $tok]), 'kind' => $u['status'] === 'invited' ? 'Meghívó' : 'Jelszó-visszaállító'];
    redirect(url('user', ['id' => $u['id']]));

case 'user_delete':
    require_foadmin();
    check_csrf();
    $u = q1('SELECT * FROM users WHERE id = ?', [(int)post('id')]);
    if ($u && (int)$u['id'] !== (int)$me['id']) {
        foreach (['remember', 'user_apps', 'notif_prefs', 'push_subs'] as $t) q("DELETE FROM $t WHERE user_id = ?", [$u['id']]);
        q('DELETE FROM users WHERE id = ?', [$u['id']]);
        audit('user_edit', $u['email'] . ' törölve');
        flash('Felhasználó törölve.');
    }
    redirect(url('users'));

// ----- Settings (Főadmin) -----
case 'settings':
    require_foadmin();
    $tab = get('tab', 'apps');
    if ($method === 'POST') {
        check_csrf();
        $act = post('act');
        try {
            if ($act === 'apps') {
                foreach ((array)($_POST['a'] ?? []) as $id => $a) {
                    $id = (int)$id;
                    $data = [
                        'name' => mb_substr(trim((string)($a['name'] ?? '')), 0, 100),
                        'tab_label' => mb_substr(trim((string)($a['tab_label'] ?? '')), 0, 30),
                        'description' => mb_substr(trim((string)($a['description'] ?? '')), 0, 250),
                        'url' => trim((string)($a['url'] ?? '')),
                        'icon' => isset(ICONS[$a['icon'] ?? '']) ? $a['icon'] : 'grid',
                        'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($a['color'] ?? '')) ? $a['color'] : '#F28C28',
                        'open_mode' => ($a['open_mode'] ?? '') === 'tab' ? 'tab' : 'frame',
                        'sort' => (int)($a['sort'] ?? 0),
                        'active' => isset($a['active']) ? 1 : 0,
                    ];
                    if ($data['name'] === '' || !preg_match('#^https?://#', $data['url'])) continue;
                    if ($id > 0) update('apps', $data, 'id = ?', [$id]);
                    elseif (!empty($a['new'])) { $data['akey'] = app_slug($data['name']); $id = insert('apps', $data); }
                    if ($id > 0) {
                        q('DELETE FROM role_apps WHERE app_id = ?', [$id]);
                        foreach ((array)($a['roles'] ?? []) as $role) if (isset(ROLES[$role])) insert('role_apps', ['role' => $role, 'app_id' => $id]);
                    }
                }
                audit('apps_edit');
                flash('Alkalmazások elmentve.');
            } elseif ($act === 'app_delete') {
                $id = (int)post('id');
                foreach (['role_apps', 'user_apps', 'notif_prefs'] as $t) q("DELETE FROM $t WHERE app_id = ?", [$id]);
                q('UPDATE messages SET app_id = NULL WHERE app_id = ?', [$id]);
                q('DELETE FROM apps WHERE id = ?', [$id]);
                audit('apps_edit', 'Alkalmazás törölve');
                flash('Alkalmazás törölve.');
            } elseif ($act === 'update') {
                $f = $_FILES['zip'] ?? null;
                if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Nem érkezett meg a fájl (túl nagy, vagy nem választottál ki semmit).');
                $msg = update_apply($f['tmp_name'], (string)$f['name'], $me, post('notes'));
                audit('update', $msg);
                flash($msg);
            } elseif ($act === 'rollback') {
                $msg = update_rollback(post('file'), $me);
                audit('rollback', $msg);
                flash($msg);
            } elseif ($act === 'backup_delete') {
                update_delete_backup(post('file'));
                flash('Mentés törölve.');
            } elseif ($act === 'token') {
                set_setting('api_token', bin2hex(random_bytes(20)));
                flash('Új API kulcs készült. A régi már nem működik.');
            }
        } catch (Throwable $e) {
            flash($e->getMessage(), 'err');
        }
        redirect(url('settings', ['tab' => $tab]));
    }
    $vars = ['tab' => $tab];
    if ($tab === 'apps') { $vars['apps'] = all_apps(false); $vars['roleMap'] = role_app_map(); }
    if ($tab === 'update') { $vars['backups'] = update_backups_list(); $vars['hist'] = q('SELECT up.*, u.name FROM updates up LEFT JOIN users u ON u.id = up.uploaded_by ORDER BY up.id DESC LIMIT 15')->fetchAll(); }
    if ($tab === 'log') { $vars['log'] = q('SELECT a.*, u.name, u.email FROM audit a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 200')->fetchAll(); }
    if ($tab === 'api') { $vars['token'] = api_token(); $vars['apps'] = all_apps(); }
    view('settings', $vars, 'Beállítások');
    break;

default:
    http_response_code(404);
    view('message', ['title' => 'Nincs ilyen oldal', 'text' => 'Az oldal nem található.'], 'Nincs ilyen oldal');
}

// ---------- helpers used only here ----------
function app_slug(string $name): string
{
    $s = strtolower(strtr($name, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ö' => 'o', 'ő' => 'o', 'ú' => 'u', 'ü' => 'u', 'ű' => 'u', 'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ö' => 'o', 'Ő' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ű' => 'u']));
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-') ?: 'app';
    $base = $s; $i = 2;
    while (qv('SELECT COUNT(*) FROM apps WHERE akey = ?', [$s])) $s = $base . '-' . $i++;
    return $s;
}

function device_label(string $ua): string
{
    $os = str_contains($ua, 'iPhone') ? 'iPhone' : (str_contains($ua, 'iPad') ? 'iPad' : (str_contains($ua, 'Android') ? 'Android' : (str_contains($ua, 'Mac OS') ? 'Mac' : (str_contains($ua, 'Windows') ? 'Windows' : 'Eszköz'))));
    $br = str_contains($ua, 'Edg/') ? 'Edge' : (str_contains($ua, 'Firefox') ? 'Firefox' : (str_contains($ua, 'Chrome') ? 'Chrome' : (str_contains($ua, 'Safari') ? 'Safari' : '')));
    return trim($os . ($br ? ' · ' . $br : ''));
}

/** App icon for notifications: the glyph in white on the app colour, rendered once and cached. */
function serve_app_icon(string $icon, string $color): void
{
    $icon = isset(ICONS[$icon]) ? $icon : 'grid';
    $color = preg_match('/^[0-9A-Fa-f]{6}$/', $color) ? strtoupper($color) : 'F28C28';
    $glyph = ROOT . '/assets/glyphs/' . $icon . '.png';
    $cache = DATA_DIR . '/icons/' . $icon . '-' . $color . '.png';
    header('Cache-Control: public, max-age=604800');
    header('Content-Type: image/png');
    if (is_file($cache)) { readfile($cache); return; }
    if (!function_exists('imagecreatetruecolor') || !is_file($glyph)) { readfile(ROOT . '/assets/icon-192.png'); return; }
    $S = 192;
    $im = imagecreatetruecolor($S, $S);
    imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
    $c = imagecolorallocate($im, hexdec(substr($color, 0, 2)), hexdec(substr($color, 2, 2)), hexdec(substr($color, 4, 2)));
    $rad = 44;
    imagefilledrectangle($im, $rad, 0, $S - $rad - 1, $S - 1, $c);
    imagefilledrectangle($im, 0, $rad, $S - 1, $S - $rad - 1, $c);
    foreach ([[$rad, $rad], [$S - $rad - 1, $rad], [$rad, $S - $rad - 1], [$S - $rad - 1, $S - $rad - 1]] as [$x, $y]) imagefilledellipse($im, $x, $y, $rad * 2, $rad * 2, $c);
    $g = imagecreatefrompng($glyph);
    imagealphablending($im, true);
    imagecopy($im, $g, 0, 0, 0, 0, $S, $S);
    if (!is_dir(DATA_DIR . '/icons')) @mkdir(DATA_DIR . '/icons', 0775, true);
    imagepng($im, $cache);
    readfile($cache);
}
