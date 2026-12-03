<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$r = get('r');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ---------- First run: installer ----------
if ($CONFIG === null) {
    require APP_DIR . '/install.php';
    exit;
}

try {
    migrate();
} catch (Throwable $e) {
    http_response_code(500);
    exit('Adatbázis hiba: ' . e($e->getMessage()));
}

// Config exists (e.g. written by the server install script) but no Főadmin yet
if (!qv("SELECT COUNT(*) FROM users WHERE role = 'superadmin'")) {
    seed_defaults();
    require APP_DIR . '/install.php';
    exit;
}

// Fallback scheduler: reminders and the daily backup run after the page is sent
register_shutdown_function(function () {
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    try { run_scheduled_tasks(); } catch (Throwable $e) { app_log('Ütemező hiba: ' . $e->getMessage()); }
});

if ($method === 'POST' && !in_array($r, ['push_sub', 'push_unsub'], true)) check_csrf();

// Read-only while the Főadmin previews another role
if ($method === 'POST' && in_preview() && !in_array($r, ['preview_end', 'logout'], true)) {
    flash('Előnézetben semmi nem menthető. Lépj vissza a főadmin nézetbe.', 'bad');
    redirect($_SERVER['HTTP_REFERER'] ?? url());
}

switch ($r) {

// ---------- Auth ----------
case 'login':
    if (current_user()) redirect(url());
    $error = null;
    if ($method === 'POST') {
        if (!login_throttle()) {
            $error = 'Túl sok sikertelen próbálkozás. Próbáld újra 15 perc múlva.';
        } else {
            $u = q1("SELECT * FROM users WHERE email = ? AND status = 'active'", [mb_strtolower(post('email'))]);
            if ($u && $u['password_hash'] && password_verify(post('password'), $u['password_hash'])) {
                login_user($u);
                audit('login', '', $u);
                $to = $_SESSION['after_login'] ?? url();
                unset($_SESSION['after_login']);
                redirect(is_string($to) && str_contains($to, 'index.php') ? $to : url());
            }
            login_throttle(true);
            audit('login_failed', 'E-mail: ' . mb_substr(post('email'), 0, 100), null);
            $error = 'Hibás e-mail cím vagy jelszó.';
        }
    }
    view('login', ['error' => $error], 'Belépés');
    break;

case 'logout':
    if ($method === 'POST') { if (current_user()) audit('logout'); $_SESSION = []; session_destroy(); }
    redirect(url('login'));

case 'forgot':
    $sent = false;
    if ($method === 'POST') {
        $u = q1("SELECT * FROM users WHERE email = ? AND status = 'active'", [mb_strtolower(post('email'))]);
        if ($u) {
            [$tok, $exp] = new_token();
            update('users', ['token' => $tok, 'token_expires' => date('Y-m-d H:i:s', strtotime('+2 hours'))], 'id = ?', [$u['id']]);
            audit('password_reset', '', $u);
            tpl_mail('jelszo', $u['email'], ['{nev}' => $u['contact_name'], '{email}' => $u['email']], null, abs_url('invite', ['t' => $tok]));
        }
        $sent = true;
    }
    view('forgot', ['sent' => $sent], 'Elfelejtett jelszó');
    break;

case 'invite':
    $u = user_by_token(get('t'));
    if (!$u) { view('message', ['msg' => 'A link lejárt vagy érvénytelen. Kérj új meghívót az adminisztrátortól.'], 'Érvénytelen link'); break; }
    $errors = [];
    if ($method === 'POST') {
        $data = [
            'organizer' => post('organizer'), 'contact_name' => post('contact_name'),
            'phone' => post('phone'), 'entry_name' => post('entry_name') ?: post('contact_name'),
        ];
        foreach ($data as $k => $v) if ($v === '') $errors[] = 'Minden mező kitöltése kötelező.';
        if (mb_strlen(post('password')) < 8) $errors[] = 'A jelszó legalább 8 karakter legyen.';
        if (post('password') !== post('password2')) $errors[] = 'A két jelszó nem egyezik.';
        $errors = array_unique($errors);
        if (!$errors) {
            update('users', $data + ['password_hash' => password_hash(post('password'), PASSWORD_DEFAULT), 'status' => 'active', 'token' => null, 'token_expires' => null], 'id = ?', [$u['id']]);
            login_user(q1('SELECT * FROM users WHERE id = ?', [$u['id']]));
            audit('invite_accepted', $u['status'] === 'active' ? 'Új jelszó beállítva' : 'Meghívó elfogadva', $u);
            flash('Fiókod aktív. Üdv a Teremfoglalóban!');
            redirect(url());
        }
        $u = array_merge($u, $data);
    }
    view('invite', ['u' => $u, 'errors' => $errors, 'isReset' => $u['status'] === 'active'], 'Fiók aktiválása');
    break;

// ---------- Calendar ----------
case '':
case 'calendar':
    $me = require_login();
    try { process_holds(); } catch (Throwable $e) { app_log('Előfoglalás hiba: ' . $e->getMessage()); }
    $rooms = rooms();
    $roomId = (int)(get('room') ?: ($_SESSION['room'] ?? ($rooms[0]['id'] ?? 0)));
    if (!array_filter($rooms, fn($x) => (int)$x['id'] === $roomId)) $roomId = (int)($rooms[0]['id'] ?? 0);
    $_SESSION['room'] = $roomId;
    $wk = get('week') && strtotime(get('week')) ? get('week') : date('Y-m-d');
    $monday = date('Y-m-d', strtotime('monday this week', strtotime($wk)));
    $friday = date('Y-m-d', strtotime($monday . ' +4 days'));
    $events = $roomId ? week_bookings($roomId, $monday, $friday) : [];
    $openBookings = open_bookings_for($me);
    $pastBookings = past_bookings_for($me);
    view('calendar', compact('me', 'rooms', 'roomId', 'monday', 'friday', 'events', 'openBookings', 'pastBookings'), 'Naptár');
    break;

// ---------- New booking (rendezvénybejelentő) ----------
case 'new':
    $me = require_login();
    $errors = [];
    $edit = null;
    $editId = (int)(get('edit') ?: post('id'));
    if ($editId) {
        $edit = booking($editId);
        if (!$edit || !can_edit_booking($edit, $me)) { view('message', ['msg' => 'Ez a foglalás nem módosítható.'], 'Nem módosítható'); break; }
    }
    $in = $edit ? [
        'id' => $edit['id'], 'room_id' => $edit['room_id'], 'bdate' => $edit['bdate'], 'start_time' => $edit['start_time'], 'end_time' => $edit['end_time'],
        'headcount' => $edit['headcount'], 'title' => $edit['title'], 'organizer' => $edit['organizer'], 'contact_name' => $edit['contact_name'],
        'phone' => $edit['phone'], 'email' => $edit['email'], 'entry_name' => $edit['entry_name'],
        'services' => array_filter(explode(',', $edit['services'])), 'other_needs' => $edit['other_needs'],
    ] : [
        'room_id' => get('room'), 'bdate' => get('date', add_workdays(date('Y-m-d'), (int)setting('min_workdays', '5'))),
        'start_time' => get('start', '10:00'), 'end_time' => get('end', '12:00'), 'headcount' => get('headcount'),
        'title' => '', 'organizer' => $me['organizer'], 'contact_name' => $me['contact_name'], 'phone' => $me['phone'],
        'email' => $me['email'], 'entry_name' => $me['entry_name'], 'services' => [], 'other_needs' => '',
        'repeat' => 'none', 'repeat_until' => '',
    ];
    if ($edit && $edit['status'] === 'hold') {
        foreach (['organizer', 'contact_name', 'phone', 'email', 'entry_name'] as $k) if (trim((string)$in[$k]) === '') $in[$k] = $me[$k] ?? '';
        if ((int)$in['headcount'] < 1) $in['headcount'] = '';
    }
    if ($method === 'POST') {
        $in = $_POST;
        if ($edit) $in['id'] = $edit['id'];
        $isHold = post('mode') === 'hold' && (!$edit || $edit['status'] === 'hold');
        if (!$isHold) $in['mode'] = 'final';
        [$data, $errors] = validate_booking($in, $me);
        if (!$errors && $isHold && !$edit && active_holds_count($me) >= HOLD_MAX_PER_USER) {
            $errors[] = 'Egyszerre legfeljebb ' . HOLD_MAX_PER_USER . ' előfoglalásod lehet. Véglegesíts vagy engedj el egyet a meglévők közül.';
        }
        if (!$errors && $isHold) {
            if ($edit) {
                update('bookings', $data + ['updated_at' => now()], 'id = ?', [$edit['id']]);
                booking_log((int)$edit['id'], 'modified', 'Előfoglalást módosította', (int)$me['id']);
                flash('Előfoglalás mentve. ' . hold_left_text((string)$edit['hold_until']) . '-ig érvényes.');
                redirect(url('booking', ['id' => $edit['id']]));
            }
            $id = create_booking($data, $me, true);
            $b = booking($id);
            audit('booking_hold', $b['ref'] . ' – ' . $b['title'] . ' (' . $b['room_name'] . ', ' . $b['bdate'] . ' ' . $b['start_time'] . ')');
            try { tpl_mail('elofoglalas', $b['email'], tpl_vars_from_booking($b) + ['{lejar}' => hold_left_text((string)$b['hold_until'])], $b, abs_url('new', ['edit' => $id])); } catch (Throwable $e) { app_log('Értesítés hiba: ' . $e->getMessage()); }
            $_SESSION['sent_modal'] = ['id' => $id, 'count' => 1, 'hold' => true];
            redirect(url('calendar', ['room' => $b['room_id'], 'week' => $b['bdate']]));
        }
        if (!$errors && $edit) {
            $wasHold = $edit['status'] === 'hold';
            $changes = update_booking((int)$edit['id'], $data, $me);
            audit($wasHold ? 'booking_created' : 'booking_modified', $edit['ref'] . ' – ' . $data['title'] . ($wasHold ? ' (előfoglalásból)' : ''));
            if ($wasHold) $_SESSION['sent_modal'] = ['id' => $edit['id'], 'count' => 1];
            elseif ((int)$edit['user_id'] === (int)$me['id']) $_SESSION['sent_modal'] = ['id' => $edit['id'], 'count' => 1, 'mod' => true, 'changes' => $changes];
            else flash('A foglalást módosítottad. Újra jóváhagyásra került, a jóváhagyó és a bejelentő értesítést kapott.');
            redirect(url('booking', ['id' => $edit['id']]));
        }
        $repeat = in_array(post('repeat'), ['weekly', 'biweekly'], true) ? post('repeat') : 'none';
        $until = post('repeat_until');
        if (!$errors && $repeat !== 'none' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) || $until <= $data['bdate'])) {
            $errors[] = 'Ismétlődésnél add meg, meddig tartson (a első alkalom utáni dátum).';
        }
        if (!$errors) {
            if ($repeat === 'none') {
                $id = create_booking($data, $me);
                $b = booking($id);
                audit('booking_created', $b['ref'] . ' – ' . $b['title'] . ' (' . $b['room_name'] . ', ' . $b['bdate'] . ' ' . $b['start_time'] . ')');
                try { generate_booking_pdf($b); } catch (Throwable $e) { app_log('PDF hiba: ' . $e->getMessage()); }
                try { notify_new_booking($b); } catch (Throwable $e) { app_log('Értesítés hiba: ' . $e->getMessage()); }
                $_SESSION['sent_modal'] = ['id' => $id, 'count' => 1];
                redirect(url('calendar', ['room' => $b['room_id'], 'week' => $b['bdate']]));
            }
            [$ids, $skipped] = create_series($data, $me, $repeat === 'weekly' ? 7 : 14, $until);
            if ($ids) audit('booking_series', $data['title'] . ' – ' . count($ids) . ' alkalom, ' . $data['bdate'] . '-tól');
            if (!$ids) {
                $errors[] = 'Egyik alkalom sem foglalható, mert mindegyik ütközik egy engedélyezett foglalással.';
            } else {
                if ($skipped) flash('Ezek a napok kimaradtak, mert a terem akkor már foglalt: ' . implode(', ', array_map('hu_short', $skipped)) . '.', 'bad');
                $_SESSION['sent_modal'] = ['id' => $ids[0], 'count' => count($ids)];
                redirect(url('calendar', ['room' => $data['room_id'], 'week' => $data['bdate']]));
            }
        }
    }
    view('new', ['me' => $me, 'in' => $in, 'errors' => $errors, 'rooms' => rooms(), 'edit' => $edit], $edit ? 'Foglalás módosítása' : 'Rendezvénybejelentő');
    break;

case 'conflicts':
    require_login();
    $c = conflicts((int)get('room'), get('date'), get('start'), get('end'));
    json_out(['blocked' => blocked_reason((int)get('room'), get('date'), get('start'), get('end')), 'busy' => count(array_filter($c, fn($x) => in_array($x['status'], ['approved', 'hold'], true))) > 0, 'pending' => count(array_filter($c, fn($x) => $x['status'] === 'pending'))]);

// ---------- Booking view / PDF ----------
case 'booking':
    $me = require_login();
    $b = booking((int)get('id'));
    if (!$b || ((int)$b['user_id'] !== (int)$me['id'] && !is_staff($me))) { view('message', ['msg' => 'A foglalás nem található.'], 'Nem található'); break; }
    if ($method === 'POST' && post('action') === 'cancel') {
        if (cancel_booking((int)$b['id'], $me)) { audit('booking_cancelled', $b['ref'] . ' – ' . $b['title'] . ($b['status'] === 'hold' ? ' (előfoglalás elengedve)' : '')); flash($b['status'] === 'hold' ? 'Elengedted az előfoglalást, az időpont felszabadult.' : 'A foglalást lemondtad.'); }
        redirect(url('booking', ['id' => $b['id']]));
    }
    view('booking', ['me' => $me, 'b' => $b, 'logs' => booking_logs((int)$b['id']), 'isNew' => get('new') === '1'], 'Foglalás ' . $b['ref']);
    break;

case 'pdf':
    $me = require_login();
    $b = booking((int)get('id'));
    if (!$b || ((int)$b['user_id'] !== (int)$me['id'] && !is_staff($me))) { http_response_code(404); exit('Nem található.'); }
    $p = booking_pdf_path($b);
    try { $p = generate_booking_pdf($b); } catch (Throwable $e) { app_log('PDF hiba: ' . $e->getMessage()); if (!is_file($p)) { http_response_code(500); exit('A PDF most nem készíthető el.'); } }
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="rendezvenybejelento-' . $b['ref'] . '.pdf"');
    readfile($p);
    exit;

case 'my':
    $me = require_login();
    $list = q('SELECT b.*, r.name AS room_name, r.color AS room_color FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.user_id = ? ORDER BY b.bdate DESC, b.start_time DESC', [$me['id']])->fetchAll();
    view('my', compact('me', 'list'), 'Foglalásaim');
    break;

// ---------- Admin: bookings ----------
case 'admin':
    $me = require_role('is_staff');
    if ($method === 'POST') {
        $id = (int)post('id');
        $b = booking($id);
        if ($b && post('action') === 'resend') {
            $sent = send_mail($b['email'], 'Foglalás visszaigazolása – ' . $b['room_name'], '<p>Kedves ' . e($b['contact_name']) . '!</p><p>A foglalásod adatai:</p>' . mail_booking_box($b) . '<p>Állapot: <strong>' . e(STATUSES[$b['status']][0]) . '</strong></p>', pdf_attachment($b));
            booking_log($id, 'resent', 'Visszaigazolás újraküldve');
            flash($sent ? 'Visszaigazolás elküldve.' : 'Az e-mail küldése nem sikerült, nézd meg a levelezési beállításokat.', $sent ? 'ok' : 'bad');
        } elseif ($b && post('action') === 'cancel' && is_admin($me)) {
            cancel_booking($id, $me);
            audit('booking_cancelled', $b['ref'] . ' – ' . $b['title'] . ' (admin)');
            flash('Foglalás lemondva.');
        }
        redirect(url('admin', ['sel' => $id] + array_filter(['room' => get('room'), 'status' => get('status'), 'q' => get('q')])));
    }
    $where = ['1=1']; $p = [];
    if (get('room')) { $where[] = 'b.room_id = ?'; $p[] = (int)get('room'); }
    if (get('status')) { $where[] = 'b.status = ?'; $p[] = get('status'); }
    if (get('q') !== '') { $where[] = '(b.title LIKE ? OR b.contact_name LIKE ? OR b.email LIKE ? OR b.ref LIKE ?)'; $qq = '%' . get('q') . '%'; array_push($p, $qq, $qq, $qq, $qq); }
    if (get('from')) { $where[] = 'b.bdate >= ?'; $p[] = get('from'); }
    $list = q('SELECT b.*, r.name AS room_name, r.color AS room_color, u.contact_name AS creator_name, u.email AS creator_email
               FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN users u ON u.id = b.user_id
               WHERE ' . implode(' AND ', $where) . ' ORDER BY b.created_at DESC LIMIT 300', $p)->fetchAll();
    if (get('export') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="foglalasok-' . date('Ymd') . '.csv"');
        audit('export', 'Foglalások CSV (' . count($list) . ' sor)');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Azonosító', 'Terem', 'Dátum', 'Kezdés', 'Befejezés', 'Megnevezés', 'Létszám', 'Szervező', 'Kapcsolattartó', 'Telefon', 'E-mail', 'Beléptetés', 'Szolgáltatások', 'Egyéb', 'Állapot', 'Rögzítette', 'Rögzítve'], ';');
        foreach ($list as $b) fputcsv($out, [$b['ref'], $b['room_name'], $b['bdate'], $b['start_time'], $b['end_time'], $b['title'], $b['headcount'], $b['organizer'], $b['contact_name'], $b['phone'], $b['email'], $b['entry_name'], services_text($b['services']), $b['other_needs'], STATUSES[$b['status']][0] ?? $b['status'], $b['creator_name'], $b['created_at']], ';');
        exit;
    }
    $sel = get('sel') ? booking((int)get('sel')) : ($list ? booking((int)$list[0]['id']) : null);
    view('admin', ['me' => $me, 'list' => $list, 'sel' => $sel, 'logs' => $sel ? booking_logs((int)$sel['id']) : [], 'rooms' => rooms(false)], 'Összes foglalás');
    break;

// ---------- Approvals (Hivatalvezetés / Sajtóosztály) ----------
case 'approvals':
    $me = require_role('can_approve');
    $roomIds = approvable_room_ids($me) ?: [0];
    if ($method === 'POST') {
        $act = post('action');
        $n = 0;
        if ($act === 'bulk') {
            foreach ((array)($_POST['ids'] ?? []) as $id) if (decide_booking((int)$id, 'approve', $me)) $n++;
            flash($n ? "$n kérelem engedélyezve." : 'Nem jelöltél ki kérelmet.', $n ? 'ok' : 'bad');
        } elseif ($act === 'approve') {
            if (decide_booking((int)post('id'), 'approve', $me)) flash('Engedélyezve. A bejelentő értesítést kapott.');
        } elseif ($act === 'reject') {
            if (decide_booking((int)post('id'), 'reject', $me, post('reason'))) flash('Elutasítva. A bejelentő értesítést kapott.');
        } elseif ($act === 'approve_series') {
            foreach (q("SELECT id FROM bookings WHERE series_id = ? AND status = 'pending'", [post('series')])->fetchAll(PDO::FETCH_COLUMN) as $id) if (decide_booking((int)$id, 'approve', $me, '', false)) $n++;
            if ($n) { $first = q1("SELECT id FROM bookings WHERE series_id = ? ORDER BY bdate LIMIT 1", [post('series')]); notify_series_decision(post('series')); }
            flash($n ? "A sorozat $n alkalma engedélyezve." : 'Nincs engedélyezhető alkalom.', $n ? 'ok' : 'bad');
        } elseif ($act === 'reopen') {
            if (reopen_booking((int)post('id'), $me)) flash('A döntést visszavontad, a kérelem újra jóváhagyásra vár.');
        }
        redirect(url('approvals'));
    }
    $in = implode(',', array_fill(0, count($roomIds), '?'));
    $pending = q("SELECT b.*, r.name AS room_name, r.color AS room_color FROM bookings b JOIN rooms r ON r.id = b.room_id
                  WHERE b.status = 'pending' AND b.room_id IN ($in) ORDER BY b.bdate, b.start_time", $roomIds)->fetchAll();
    foreach ($pending as &$pb) {
        $pb['conflicts'] = conflicts((int)$pb['room_id'], $pb['bdate'], $pb['start_time'], $pb['end_time'], (int)$pb['id']);
    }
    unset($pb);
    $decided = q("SELECT b.*, r.name AS room_name, d.contact_name AS decider_name FROM bookings b JOIN rooms r ON r.id = b.room_id LEFT JOIN users d ON d.id = b.decided_by
                  WHERE b.status IN ('approved','rejected') AND b.room_id IN ($in) ORDER BY b.decided_at DESC LIMIT 20", $roomIds)->fetchAll();
    $myRooms = q("SELECT name FROM rooms WHERE id IN ($in) ORDER BY sort", $roomIds)->fetchAll(PDO::FETCH_COLUMN);
    view('approvals', compact('me', 'pending', 'decided', 'myRooms'), 'Jóváhagyás');
    break;

// ---------- Users ----------
case 'users':
    $me = require_role('is_admin');
    $errors = [];
    if ($method === 'POST') {
        $act = post('action');
        $id = (int)post('id');
        $role = array_key_exists(post('role'), ROLES) ? post('role') : 'user';
        if ($role === 'superadmin' && !is_superadmin($me)) $role = 'admin';
        $data = ['email' => mb_strtolower(post('email')), 'contact_name' => post('contact_name'), 'role' => $role];
        if ($act === 'save') {
            $data += ['organizer' => post('organizer'), 'phone' => post('phone'), 'entry_name' => post('entry_name')];
        }
        if (in_array($act, ['create', 'save'], true)) {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Érvénytelen e-mail cím.';
            if ($data['contact_name'] === '') $errors[] = 'A név megadása kötelező.';
            $dupe = qv('SELECT id FROM users WHERE email = ? AND id <> ?', [$data['email'], $id]);
            if ($dupe) $errors[] = 'Ezzel az e-mail címmel már van felhasználó.';
        }
        $target = $id ? q1('SELECT * FROM users WHERE id = ?', [$id]) : null;
        if ($target && $target['role'] === 'superadmin' && !is_superadmin($me)) $errors[] = 'Főadmint csak főadmin módosíthat.';
        if (!$errors) {
            if ($act === 'create') {
                [$tok, $exp] = new_token();
                $nid = insert('users', $data + ['status' => 'invited', 'token' => $tok, 'token_expires' => $exp, 'created_by' => $me['id'], 'created_at' => now()]);
                audit('user_created', $data['contact_name'] . ' <' . $data['email'] . '>, ' . ROLES[$data['role']]);
                $ok = send_invite(q1('SELECT * FROM users WHERE id = ?', [$nid]));
                flash($ok ? 'Felhasználó létrehozva, a meghívót elküldtük.' : 'Felhasználó létrehozva, de a meghívó e-mail nem ment ki. A meghívó link a felhasználó szerkesztésénél kimásolható.', $ok ? 'ok' : 'bad');
            } elseif ($act === 'save' && $target) {
                if ((int)$target['id'] === (int)$me['id']) $data['role'] = $me['role'];
                update('users', $data, 'id = ?', [$id]);
                audit('user_updated', $data['contact_name'] . ' <' . $data['email'] . '>' . ($target['role'] !== $data['role'] ? ', szerepkör: ' . ROLES[$target['role']] . ' → ' . ROLES[$data['role']] : ''));
                flash('Mentve.');
            } elseif ($act === 'resend' && $target && $target['status'] === 'invited') {
                [$tok, $exp] = new_token();
                update('users', ['token' => $tok, 'token_expires' => $exp], 'id = ?', [$id]);
                $ok = send_invite(q1('SELECT * FROM users WHERE id = ?', [$id]));
                audit('invite_resent', $target['email']);
                flash($ok ? 'Meghívó újraküldve.' : 'Az e-mail küldése nem sikerült.', $ok ? 'ok' : 'bad');
            } elseif ($act === 'disable' && $target && (int)$target['id'] !== (int)$me['id']) {
                update('users', ['status' => 'disabled'], 'id = ?', [$id]);
                audit('user_disabled', $target['contact_name'] . ' <' . $target['email'] . '>');
                q('DELETE FROM push_subs WHERE user_id = ?', [$id]);
                flash('Felhasználó letiltva. Korábbi foglalásai megmaradnak.');
            } elseif ($act === 'enable' && $target) {
                update('users', ['status' => $target['password_hash'] ? 'active' : 'invited'], 'id = ?', [$id]);
                audit('user_enabled', $target['contact_name'] . ' <' . $target['email'] . '>');
                flash('Felhasználó újra engedélyezve.');
            }
            redirect(url('users'));
        }
    }
    $users = q('SELECT u.*, c.contact_name AS creator FROM users u LEFT JOIN users c ON c.id = u.created_by ORDER BY u.status = \'disabled\', u.contact_name')->fetchAll();
    $edit = get('edit') ? q1('SELECT * FROM users WHERE id = ?', [(int)get('edit')]) : null;
    view('users', compact('me', 'users', 'edit', 'errors'), 'Felhasználók');
    break;

// ---------- Rooms ----------
case 'rooms':
    $me = require_role('is_admin');
    if ($method === 'POST' && post('action') === 'blackout_add') {
        $df = post('date_from'); $dt = post('date_to') ?: $df;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $df) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt) || $dt < $df) { flash('Adj meg érvényes kezdő és záró dátumot.', 'bad'); redirect(url('rooms')); }
        $tf = preg_match('/^\d{2}:\d{2}$/', post('time_from')) ? post('time_from') : null;
        $tt = preg_match('/^\d{2}:\d{2}$/', post('time_to')) ? post('time_to') : null;
        if (($tf xor $tt) || ($tf && $tt <= $tf)) { flash('Az időszaknál add meg a kezdés és a befejezés idejét is (vagy hagyd üresen az egész napot).', 'bad'); redirect(url('rooms')); }
        $rid = (int)post('room_id') ?: null;
        insert('blackouts', ['room_id' => $rid, 'date_from' => $df, 'date_to' => $dt, 'time_from' => $tf, 'time_to' => $tt, 'reason' => mb_substr(post('reason'), 0, 200), 'show_on_display' => post('show_on_display') === '1' ? 1 : 0, 'created_by' => $me['id'], 'created_at' => now()]);
        $clash = (int)qv("SELECT COUNT(*) FROM bookings WHERE status IN ('pending','approved') AND bdate BETWEEN ? AND ?" . ($rid ? ' AND room_id = ?' : ''), array_merge([$df, $dt], $rid ? [$rid] : []));
        audit('blackout_added', ($rid ? room($rid)['name'] : 'Minden terem') . " $df – $dt" . ($tf ? " $tf–$tt" : '') . ': ' . post('reason'));
        flash('Tiltott időszak felvéve.' . ($clash ? " Figyelem: erre az időszakra már $clash foglalás van, ezeket nézd át (Összes foglalás)." : ''), $clash ? 'bad' : 'ok');
        redirect(url('rooms'));
    }
    if ($method === 'POST' && post('action') === 'blackout_delete') {
        $b = q1('SELECT * FROM blackouts WHERE id = ?', [(int)post('id')]);
        if ($b) { q('DELETE FROM blackouts WHERE id = ?', [$b['id']]); audit('blackout_deleted', $b['date_from'] . ' – ' . $b['date_to'] . ': ' . $b['reason']); flash('Tiltott időszak törölve.'); }
        redirect(url('rooms'));
    }
    if ($method === 'POST' && post('action') === 'holidays') {
        set_setting('block_holidays', post('block_holidays') === '1' ? '1' : '0');
        audit('settings', 'Munkaszüneti napok tiltása: ' . (post('block_holidays') === '1' ? 'be' : 'ki'));
        flash('Mentve.');
        redirect(url('rooms'));
    }
    if ($method === 'POST') {
        $data = [
            'name' => post('name'), 'code' => post('code'),
            'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', post('color')) ? post('color') : '#14305C',
            'pdf_option' => array_key_exists(post('pdf_option'), PDF_ROOM_OPTIONS) ? post('pdf_option') : '',
            'approver_role' => array_key_exists(post('approver_role'), APPROVER_ROLES) ? post('approver_role') : 'hv',
            'sort' => (int)post('sort'), 'active' => post('active') === '1' ? 1 : 0,
        ];
        if ($data['name'] === '') { flash('A terem neve kötelező.', 'bad'); redirect(url('rooms')); }
        if ((int)post('id')) update('rooms', $data, 'id = ?', [(int)post('id')]); else insert('rooms', $data);
        audit('room_saved', $data['name'] . ' (jóváhagyó: ' . APPROVER_ROLES[$data['approver_role']] . ', ' . ($data['active'] ? 'foglalható' : 'rejtett') . ')');
        flash('Terem mentve.');
        redirect(url('rooms'));
    }
    view('rooms', ['me' => $me, 'list' => rooms(false), 'edit' => get('edit') ? room((int)get('edit')) : null, 'blackouts' => blackouts_upcoming(400)], 'Termek');
    break;

// ---------- Profile ----------
case 'profile':
    $me = require_login();
    if ($method === 'POST') {
        if (post('action') === 'password') {
            if (!password_verify(post('old'), (string)$me['password_hash'])) flash('A jelenlegi jelszó hibás.', 'bad');
            elseif (mb_strlen(post('new')) < 8) flash('Az új jelszó legalább 8 karakter legyen.', 'bad');
            else { update('users', ['password_hash' => password_hash(post('new'), PASSWORD_DEFAULT)], 'id = ?', [$me['id']]); audit('password'); flash('Jelszó módosítva.'); }
        } else {
            update('users', ['organizer' => post('organizer'), 'contact_name' => post('contact_name') ?: $me['contact_name'], 'phone' => post('phone'), 'entry_name' => post('entry_name')], 'id = ?', [$me['id']]);
            audit('profile');
            flash('Adataid mentve. A következő bejelentőnél már ezek szerepelnek.');
        }
        redirect(url('profile'));
    }
    view('profile', ['me' => $me, 'pushCount' => (int)qv('SELECT COUNT(*) FROM push_subs WHERE user_id = ?', [$me['id']])], 'Profil');
    break;

// ---------- Push ----------
case 'push_key':
    require_login();
    json_out(['key' => vapid_public_key()]);

case 'push_sub':
    $me = require_login();
    $j = json_decode((string)file_get_contents('php://input'), true) ?: [];
    if (!hash_equals(csrf_token(), (string)($j['csrf'] ?? ''))) json_out(['ok' => false], 400);
    $ep = (string)($j['endpoint'] ?? '');
    $k = $j['keys'] ?? [];
    if (!preg_match('#^https://#', $ep) || empty($k['p256dh']) || empty($k['auth'])) json_out(['ok' => false], 400);
    q('DELETE FROM push_subs WHERE endpoint = ?', [$ep]);
    insert('push_subs', ['user_id' => $me['id'], 'endpoint' => $ep, 'p256dh' => (string)$k['p256dh'], 'auth' => (string)$k['auth'], 'created_at' => now()]);
    json_out(['ok' => true]);

case 'push_unsub':
    $me = require_login();
    $j = json_decode((string)file_get_contents('php://input'), true) ?: [];
    if (!hash_equals(csrf_token(), (string)($j['csrf'] ?? ''))) json_out(['ok' => false], 400);
    q('DELETE FROM push_subs WHERE endpoint = ? AND user_id = ?', [(string)($j['endpoint'] ?? ''), $me['id']]);
    json_out(['ok' => true]);

case 'push_test':
    $me = require_login();
    push_to_users([(int)$me['id']], ['title' => 'Teszt értesítés', 'body' => 'A push értesítések működnek ezen az eszközön.', 'url' => url('profile')]);
    flash('Teszt értesítés elküldve.');
    redirect(url('profile'));

// ---------- Kijelző beállítások (hírszalag) ----------
case 'display_settings':
    $me = require_role('is_staff');
    if ($method === 'POST') {
        set_setting('ticker_text', mb_substr(post('ticker_text'), 0, 1000));
        set_setting('ticker_on', post('ticker_on') === '1' ? '1' : '0');
        audit('ticker', (post('ticker_on') === '1' ? 'BE: ' : 'KI: ') . mb_substr(post('ticker_text'), 0, 300));
        flash('Mentve. A kijelző egy percen belül átveszi.');
        redirect(url('display_settings'));
    }
    view('display_settings', ['me' => $me], 'Kijelző');
    break;

// ---------- Archiválás a főoldalról ----------
case 'archive':
    $me = require_login();
    if ($method !== 'POST') redirect(url('calendar'));
    $b = booking((int)post('id'));
    $ok = $b && (int)$b['user_id'] === (int)$me['id'] && !in_preview();
    if ($ok) {
        $undo = post('undo') === '1';
        update('bookings', ['archived' => $undo ? 0 : 1], 'id = ?', [$b['id']]);
        booking_log((int)$b['id'], $undo ? 'unarchived' : 'archived', $undo ? 'Visszahozva a főoldalra' : 'Archiválva a főoldalról', (int)$me['id']);
    }
    if (post('ajax') === '1') json_out(['ok' => $ok]);
    if ($ok) flash(post('undo') === '1' ? 'Visszahoztuk a főoldalra.' : 'Archiválva. A Foglalásaim oldalon továbbra is megtalálod.');
    redirect(url('calendar'));

// ---------- Kézi push üzenet ----------
case 'messages':
    $me = require_role('is_staff');
    $users = q("SELECT u.id, u.contact_name, u.email, u.role, (SELECT COUNT(*) FROM push_subs p WHERE p.user_id = u.id) AS devices
                FROM users u WHERE u.status = 'active' ORDER BY u.contact_name")->fetchAll();
    if ($method === 'POST' && !in_preview()) {
        $title = trim(mb_substr(post('title'), 0, 80));
        $body = trim(mb_substr(post('body'), 0, 300));
        $mode = post('target');
        $ids = []; $desc = '';
        if ($mode === 'all') { $ids = array_column($users, 'id'); $desc = 'Mindenki'; }
        elseif ($mode === 'roles') {
            $roles = array_values(array_intersect((array)($_POST['roles'] ?? []), array_keys(ROLES)));
            foreach ($users as $u) if (in_array($u['role'], $roles, true)) $ids[] = $u['id'];
            $desc = 'Szerepkör: ' . implode(', ', array_map(fn($r) => ROLES[$r], $roles));
        } elseif ($mode === 'people') {
            $pick = array_map('intval', (array)($_POST['people'] ?? []));
            foreach ($users as $u) if (in_array((int)$u['id'], $pick, true)) $ids[] = $u['id'];
            $desc = 'Kiválasztott: ' . count($ids) . ' fő';
        } elseif ($mode === 'bookers') {
            $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('bdate')) ? post('bdate') : date('Y-m-d');
            $rid = (int)post('room');
            $ids = q("SELECT DISTINCT user_id FROM bookings WHERE bdate = ? AND status IN ('pending','approved','hold')" . ($rid ? ' AND room_id = ?' : ''), $rid ? [$d, $rid] : [$d])->fetchAll(PDO::FETCH_COLUMN);
            $rm = $rid ? room($rid) : null;
            $desc = 'Foglalók: ' . hu_short($d) . ($rm ? ', ' . $rm['name'] : ', minden terem');
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($title === '' || $body === '') flash('Add meg az üzenet címét és szövegét.', 'bad');
        elseif (!$ids) flash('Nincs címzett a kiválasztott körben.', 'bad');
        else {
            $link = ['calendar' => url('calendar'), 'my' => url('my'), 'none' => url('calendar')][post('link')] ?? url('calendar');
            $mid = insert('push_messages', ['sender_id' => $me['id'], 'sender_name' => $me['contact_name'] . ' (' . ROLES[$me['role']] . ')', 'title' => $title, 'body' => $body,
                'url' => post('link'), 'target' => mb_substr($desc, 0, 500), 'created_at' => now()]);
            [$nu, $nd, $ok] = push_broadcast($ids, ['title' => $title, 'body' => $body, 'url' => $link, 'tag' => 'msg-' . $mid]);
            $mailed = 0;
            if (post('email') === '1') {
                $withPush = array_map('intval', q('SELECT DISTINCT user_id FROM push_subs')->fetchAll(PDO::FETCH_COLUMN));
                foreach ($users as $u) {
                    if (!in_array((int)$u['id'], $ids, true) || (post('email_all') !== '1' && in_array((int)$u['id'], $withPush, true))) continue;
                    if (tpl_mail('uzenet', $u['email'], ['{nev}' => $u['contact_name'], '{uzenet_cim}' => $title, '{uzenet}' => $body, '{kuldo}' => $me['contact_name'] . ', ' . ROLES[$me['role']]], null, abs_url('calendar'))) $mailed++;
                }
            }
            update('push_messages', ['users_count' => $nu, 'devices_count' => $nd, 'delivered' => $ok, 'emailed' => $mailed], 'id = ?', [$mid]);
            audit('push_message', $title . ' → ' . $desc . " ($nu fő, $ok eszköz" . ($mailed ? ", $mailed e-mail" : '') . ')');
            flash("Elküldve: $nu címzett, $ok eszközre kézbesítve" . ($mailed ? ", $mailed e-mail" : '') . '.' . ($nd > $ok ? ' ' . ($nd - $ok) . ' eszköz nem volt elérhető.' : ''));
        }
        redirect(url('messages'));
    }
    $history = q('SELECT * FROM push_messages ORDER BY id DESC LIMIT 30')->fetchAll();
    view('messages', ['me' => $me, 'users' => $users, 'history' => $history, 'rooms' => rooms()], 'Üzenet küldése');
    break;

// ---------- Napi feladatlista ----------
case 'daily':
    $me = require_role('is_staff');
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('d')) ? get('d') : date('Y-m-d');
    $bookings = day_duty_bookings($date);
    view('daily', compact('me', 'date', 'bookings'), 'Napi feladatlista');
    break;

case 'duties':
    $me = require_role('is_admin');
    if ($method === 'POST') {
        if (post('action') === 'test') {
            $n = send_daily_duties(true, $me['email']);
            flash($n ? 'A mai lista elküldve: ' . $me['email'] : 'A küldés nem sikerült, nézd meg a levelezési beállításokat.', $n ? 'ok' : 'bad');
        } else {
            $bad = [];
            foreach (duty_types() as $k => $l) {
                $raw = post('duty_' . $k);
                $ok = email_list($raw);
                foreach (array_filter(array_map('trim', preg_split('/[,;\s]+/', $raw) ?: [])) as $x) if (!in_array($x, $ok, true)) $bad[] = $x;
                set_setting('duty_emails_' . $k, implode(', ', $ok));
            }
            set_setting('duties_on', post('duties_on') === '1' ? '1' : '0');
            set_setting('duties_time', preg_match('/^\d{2}:\d{2}$/', post('duties_time')) ? post('duties_time') : '07:00');
            set_setting('feedback_on', post('feedback_on') === '1' ? '1' : '0');
            set_setting('feedback_emails', implode(', ', email_list(post('feedback_emails'))));
            audit('duty_settings');
            flash($bad ? 'Mentve, de ezeket nem értelmeztük e-mail címként: ' . implode(', ', $bad) : 'Mentve.', $bad ? 'bad' : 'ok');
        }
        redirect(url('duties'));
    }
    view('duties', ['me' => $me], 'Szolgáltatások és visszajelzés');
    break;

// ---------- Visszajelzés ----------
case 'feedback':
    $me = require_login();
    $b = booking((int)(get('id') ?: post('id')));
    if (!$b || ((int)$b['user_id'] !== (int)$me['id'] && !is_admin($me))) { view('message', ['msg' => 'Ehhez a foglaláshoz nem adhatsz visszajelzést.'], 'Visszajelzés'); break; }
    if ($b['status'] !== 'approved' || booking_open($b)) { view('message', ['msg' => 'Visszajelzést a rendezvény után lehet adni.'], 'Visszajelzés'); break; }
    if ($method === 'POST' && !in_preview()) {
        $held = post('held') !== '0';
        $issues = (array)($_POST['issues'] ?? []);
        save_feedback($b, $me, $held, max(0, min(5, (int)post('rating'))), array_map('strval', $issues), post('comment'));
        flash($held && ($issues || ((int)post('rating') && (int)post('rating') <= 2)) ? 'Köszönjük! A problémát továbbítottuk, hogy legközelebb rendben legyen.' : 'Köszönjük a visszajelzést!');
        redirect(post('back') === 'home' ? url('calendar') : url('booking', ['id' => $b['id']]));
    }
    view('feedback', compact('me', 'b'), 'Hogy sikerült?');
    break;

// ---------- Statisztika ----------
case 'stats':
    $me = require_role('is_staff');
    $month = preg_match('/^\d{4}-\d{2}$/', get('m')) ? get('m') : date('Y-m');
    $from = $month . '-01';
    $to = date('Y-m-t', strtotime($from));
    $all = q('SELECT b.*, r.name AS room_name, r.color AS room_color FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.bdate BETWEEN ? AND ?', [$from, $to])->fetchAll();
    $appr = array_values(array_filter($all, fn($b) => $b['status'] === 'approved'));
    $mins = fn($b) => max(0, (strtotime('2000-01-01 ' . $b['end_time']) - strtotime('2000-01-01 ' . $b['start_time'])) / 60);
    $workdays = 0;
    for ($t = strtotime($from); $t <= strtotime($to); $t = strtotime('+1 day', $t)) if ((int)date('N', $t) <= 5) $workdays++;
    $capacity = $workdays * 10 * 60; // 8:00–18:00 munkanapokon
    $rooms = [];
    foreach (rooms(false) as $rm) $rooms[$rm['id']] = ['name' => $rm['name'], 'color' => $rm['color'], 'n' => 0, 'min' => 0];
    $people = []; $wd = array_fill(1, 7, 0); $svc = array_fill_keys(array_keys(SERVICES), 0); $heads = 0;
    foreach ($appr as $b) {
        $m = $mins($b);
        if (isset($rooms[$b['room_id']])) { $rooms[$b['room_id']]['n']++; $rooms[$b['room_id']]['min'] += $m; }
        $k = $b['organizer'] ?: $b['contact_name'];
        $people[$k] = ($people[$k] ?? ['n' => 0, 'min' => 0]);
        $people[$k]['n']++; $people[$k]['min'] += $m;
        $wd[(int)date('N', strtotime($b['bdate']))]++;
        foreach (array_filter(explode(',', $b['services'])) as $sv) if (isset($svc[$sv])) $svc[$sv]++;
        $heads += (int)$b['headcount'];
    }
    uasort($people, fn($a, $b) => $b['n'] <=> $a['n'] ?: $b['min'] <=> $a['min']);
    $status = array_fill_keys(array_keys(STATUSES), 0);
    foreach ($all as $b) $status[$b['status']] = ($status[$b['status']] ?? 0) + 1;
    if (get('export') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="statisztika-' . $month . '.csv"');
        audit('export', 'Statisztika ' . $month);
        $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
        fputcsv($o, ['Teremfoglaló statisztika', $month], ';');
        fputcsv($o, [], ';'); fputcsv($o, ['Terem', 'Foglalások', 'Óra', 'Kihasználtság %'], ';');
        foreach ($rooms as $r) fputcsv($o, [$r['name'], $r['n'], round($r['min'] / 60, 1), $capacity ? round($r['min'] / $capacity * 100, 1) : 0], ';');
        fputcsv($o, [], ';'); fputcsv($o, ['Szervező', 'Foglalások', 'Óra'], ';');
        foreach ($people as $k => $p) fputcsv($o, [$k, $p['n'], round($p['min'] / 60, 1)], ';');
        fputcsv($o, [], ';'); fputcsv($o, ['Állapot', 'Darab'], ';');
        foreach ($status as $k => $n) fputcsv($o, [STATUSES[$k][0] ?? $k, $n], ';');
        fputcsv($o, [], ';'); fputcsv($o, ['Szolgáltatás', 'Igénylések'], ';');
        foreach ($svc as $k => $n) fputcsv($o, [SERVICES[$k], $n], ';');
        fputcsv($o, [], ';'); fputcsv($o, ['Visszajelzés', 'Dátum', 'Terem', 'Rendezvény', 'Megtartva', 'Értékelés', 'Probléma', 'Megjegyzés'], ';');
        foreach ($appr as $b) if ($b['fb_at']) fputcsv($o, ['', $b['bdate'], $b['room_name'], $b['title'], (int)$b['fb_held'] ? 'igen' : 'nem', $b['fb_rating'] ?: '', implode(', ', array_map(fn($k) => FEEDBACK_ISSUES[$k] ?? $k, array_filter(explode(',', (string)$b['fb_issues'])))), $b['fb_comment']], ';');
        exit;
    }
    $fb = ['held' => 0, 'missed' => 0, 'none' => 0, 'rsum' => 0, 'rn' => 0, 'issues' => array_fill_keys(array_keys(FEEDBACK_ISSUES), 0), 'rooms' => [], 'recent' => []];
    foreach ($appr as $b) {
        if (($b['bdate'] . ' ' . $b['end_time']) > date('Y-m-d H:i')) continue;
        if (!$b['fb_at']) { $fb['none']++; continue; }
        if (!(int)$b['fb_held']) { $fb['missed']++; $fb['recent'][] = $b; continue; }
        $fb['held']++;
        if ($b['fb_rating']) { $fb['rsum'] += (int)$b['fb_rating']; $fb['rn']++; }
        $iss = array_filter(explode(',', (string)$b['fb_issues']));
        foreach ($iss as $k) if (isset($fb['issues'][$k])) $fb['issues'][$k]++;
        if ($iss) $fb['rooms'][$b['room_name']] = ($fb['rooms'][$b['room_name']] ?? 0) + 1;
        if ($iss || $b['fb_comment']) $fb['recent'][] = $b;
    }
    usort($fb['recent'], fn($a, $b) => strcmp($b['fb_at'], $a['fb_at']));
    $fb['recent'] = array_slice($fb['recent'], 0, 8);
    view('stats', compact('me', 'month', 'rooms', 'people', 'wd', 'svc', 'status', 'capacity', 'workdays', 'appr', 'heads', 'fb'), 'Statisztika');
    break;

// ---------- E-mail szövegek ----------
case 'mail_templates':
    $me = require_role('is_superadmin');
    $key = isset(MAIL_TEMPLATES[get('k')]) ? get('k') : array_key_first(MAIL_TEMPLATES);
    if ($method === 'POST') {
        $key = isset(MAIL_TEMPLATES[post('k')]) ? post('k') : $key;
        $act = post('action');
        if ($act === 'reset') {
            foreach (['subject', 'body', 'button'] as $f) set_setting('tpl_' . $key . '_' . $f, '');
            audit('template_saved', MAIL_TEMPLATES[$key]['label'] . ' – visszaállítva alapra');
            flash('Az alapértelmezett szöveg visszaállítva.');
        } elseif ($act === 'save' || $act === 'test') {
            $d = MAIL_TEMPLATES[$key];
            foreach (['subject', 'body', 'button'] as $f) {
                $v = trim(str_replace("\r\n", "\n", (string)post($f)));
                set_setting('tpl_' . $key . '_' . $f, $v === trim($d[$f]) ? '' : mb_substr($v, 0, 5000));
            }
            if ($act === 'save') {
                audit('template_saved', $d['label']);
                flash('E-mail szöveg elmentve.');
            } else {
                $sb = tpl_sample_booking();
                [$subj, $html] = tpl_render($key, tpl_sample_vars($sb), $sb, abs_url(''));
                $ok = send_mail($me['email'], '[Próba] ' . $subj, $html);
                flash($ok ? 'Próba levél elküldve: ' . $me['email'] : 'A küldés nem sikerült.', $ok ? 'ok' : 'bad');
            }
        }
        redirect(url('mail_templates', ['k' => $key]));
    }
    $t = tpl_get($key);
    $sb = tpl_sample_booking();
    [$pSubject, $pHtml] = tpl_render($key, tpl_sample_vars($sb), $sb, '#');
    view('mail_templates', compact('me', 'key', 't', 'pSubject', 'pHtml'), 'E-mail szövegek');
    break;

// ---------- Tevékenységnapló ----------
case 'audit':
    $me = require_role('is_superadmin');
    $w = ['1=1']; $p = [];
    if (get('q') !== '') { $w[] = '(user_name LIKE ? OR detail LIKE ?)'; $qq = '%' . get('q') . '%'; array_push($p, $qq, $qq); }
    if (get('a') !== '' && isset(AUDIT_LABELS[get('a')])) { $w[] = 'action = ?'; $p[] = get('a'); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', get('from'))) { $w[] = 'created_at >= ?'; $p[] = get('from') . ' 00:00:00'; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', get('to'))) { $w[] = 'created_at <= ?'; $p[] = get('to') . ' 23:59:59'; }
    $where = implode(' AND ', $w);
    if (get('export') === 'csv') {
        audit('export', 'Tevékenységnapló CSV');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="tevekenysegnaplo-' . date('Ymd') . '.csv"');
        $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
        fputcsv($o, ['Időpont', 'Felhasználó', 'Művelet', 'Részletek', 'IP'], ';');
        foreach (q("SELECT * FROM audit_log WHERE $where ORDER BY id DESC LIMIT 20000", $p)->fetchAll() as $r) fputcsv($o, [$r['created_at'], $r['user_name'], AUDIT_LABELS[$r['action']] ?? $r['action'], $r['detail'], $r['ip']], ';');
        exit;
    }
    $page = max(1, (int)get('p'));
    $total = (int)qv("SELECT COUNT(*) FROM audit_log WHERE $where", $p);
    $rows = q("SELECT * FROM audit_log WHERE $where ORDER BY id DESC LIMIT 100 OFFSET " . (($page - 1) * 100), $p)->fetchAll();
    view('audit', compact('me', 'rows', 'total', 'page'), 'Tevékenységnapló');
    break;

// ---------- Adatmentés ----------
case 'data_backup':
    $me = require_role('is_superadmin');
    if (get('download')) {
        $f = data_backup_path(get('download'));
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($f) . '"');
        header('Content-Length: ' . filesize($f));
        readfile($f);
        exit;
    }
    if ($method === 'POST') {
        try {
            $act = post('action');
            if ($act === 'create') { $n = data_backup_create('manual'); audit('backup', $n); flash('Mentés elkészült: ' . $n); }
            elseif ($act === 'delete') { @unlink(data_backup_path(post('name'))); audit('backup_deleted', post('name')); flash('Mentés törölve.'); }
            elseif ($act === 'restore') { data_backup_restore(post('name')); audit('restore', post('name')); flash('Az adatok visszaállítva. A visszaállítás előtti állapotról is készült mentés („elotte”).'); }
        } catch (Throwable $e) { flash('Hiba: ' . $e->getMessage(), 'bad'); }
        redirect(url('data_backup'));
    }
    if (setting('cron_key', '') === '') set_setting('cron_key', bin2hex(random_bytes(16)));
    view('data_backup', ['me' => $me, 'list' => data_backups_list()], 'Adatmentés');
    break;

// ---------- Szerepkör-előnézet ----------
case 'preview':
    $me = require_role('is_superadmin');
    if ($method === 'POST' && isset(ROLES[post('role')]) && post('role') !== 'superadmin') {
        audit('preview', ROLES[post('role')]);
        $_SESSION['preview_role'] = post('role');
        redirect(url());
    }
    view('preview', ['me' => $me], 'Nézet szerepkörönként');
    break;

case 'preview_end':
    unset($_SESSION['preview_role']);
    redirect(url('preview'));

// ---------- Főadmin: settings ----------
case 'settings':
    if (is_admin(current_user()) && !is_superadmin(current_user())) redirect(url('users'));
    if (is_staff(current_user()) && !is_admin(current_user())) redirect(url('display_settings'));
    $me = require_role('is_superadmin');
    if ($method === 'POST') {
        $act = post('action');
        if ($act === 'test_mail') {
            $ok = send_mail($me['email'], 'Teszt levél – Teremfoglaló', '<p>Ha ezt olvasod, a levélküldés működik.</p>');
            flash($ok ? 'Teszt levél elküldve: ' . $me['email'] : 'A küldés nem sikerült. A részletek a data/app.log fájlban.', $ok ? 'ok' : 'bad');
        } elseif ($act === 'google_json') {
            $f = $_FILES['client_json'] ?? null;
            $j = ($f && $f['error'] === UPLOAD_ERR_OK && $f['size'] < 20000) ? json_decode((string)file_get_contents($f['tmp_name']), true) : null;
            $c = $j['web'] ?? $j['installed'] ?? null;
            if (!$c || empty($c['client_id']) || empty($c['client_secret'])) {
                flash('Ez nem a Google-tól letöltött kliens fájl (client_secret_….json).', 'bad');
                redirect(url('settings'));
            }
            set_setting('google_client_id', (string)$c['client_id']);
            set_setting('google_client_secret', (string)$c['client_secret']);
            redirect(google_auth_url());
        } elseif ($act === 'google_connect') {
            if (post('google_client_id') !== '') set_setting('google_client_id', post('google_client_id'));
            if (post('google_client_secret') !== '') set_setting('google_client_secret', post('google_client_secret'));
            if (!google_configured()) { flash('Add meg a Client ID-t és a Client secret-et.', 'bad'); redirect(url('settings')); }
            redirect(google_auth_url());
        } elseif ($act === 'google_disconnect') {
            google_disconnect();
            audit('google_disconnected');
            flash('Google fiók leválasztva.');
        } elseif ($act === 'mail') {
            $mode = in_array(post('mail_mode'), ['google', 'gmail', 'smtp', 'php'], true) ? post('mail_mode') : 'php';
            set_setting('mail_mode', $mode);
            foreach (['mail_from_name', 'gmail_user', 'mail_from', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user'] as $k) set_setting($k, post($k));
            if (post('gmail_app_password') !== '') set_setting('gmail_app_password', post('gmail_app_password'));
            if (post('smtp_pass') !== '') set_setting('smtp_pass', post('smtp_pass'));
            audit('mail_settings', 'Mód: ' . $mode);
            flash('Levelezési beállítások mentve. Küldj egy teszt levelet!');
        } else {
            foreach (['notify_emails_hv', 'notify_emails_sajto', 'min_workdays', 'vapid_subject'] as $k) set_setting($k, post($k));
            audit('settings', 'Címzettek: HV=' . post('notify_emails_hv') . ', Sajtó=' . post('notify_emails_sajto'));
            flash('Beállítások mentve.');
        }
        redirect(url('settings'));
    }
    view('settings', ['me' => $me], 'Beállítások');
    break;

// ---------- Főadmin: site updates ----------
case 'updates':
    $me = require_role('is_superadmin');
    if ($method === 'POST') {
        try {
            if (post('action') === 'clear_history') {
                q('DELETE FROM updates');
                flash('Az előzmények listája törölve.');
            } elseif (post('action') === 'delete_backup') {
                update_delete_backup(post('backup'));
                flash('Mentés törölve.');
            } elseif (post('action') === 'delete_old_backups') {
                $n = 0;
                foreach (array_slice(update_backups_list(), 1) as $bk) { update_delete_backup($bk['name']); $n++; }
                flash("$n régi mentés törölve, a legutóbbi megmaradt.");
            } elseif (post('action') === 'rollback') {
                flash(update_rollback(post('backup'), $me));
                audit('rollback', post('backup'));
            } else {
                $f = $_FILES['package'] ?? null;
                if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
                    $msg = [UPLOAD_ERR_INI_SIZE => 'A fájl nagyobb, mint amit a tárhely enged (upload_max_filesize).', UPLOAD_ERR_FORM_SIZE => 'A fájl túl nagy.', UPLOAD_ERR_NO_FILE => 'Nem választottál fájlt.'][$f['error'] ?? UPLOAD_ERR_NO_FILE] ?? 'A feltöltés nem sikerült.';
                    throw new RuntimeException($msg);
                }
                if (!preg_match('/\.zip$/i', (string)$f['name'])) throw new RuntimeException('Csak .zip fájl tölthető fel.');
                $msg = update_apply($f['tmp_name'], (string)$f['name'], $me, post('notes'));
                audit('update', $msg . ' – ' . $f['name']);
                flash($msg);
            }
        } catch (Throwable $e) {
            flash('Hiba: ' . $e->getMessage(), 'bad');
        }
        redirect(url('updates'));
    }
    $history = q('SELECT up.*, u.contact_name FROM updates up LEFT JOIN users u ON u.id = up.uploaded_by ORDER BY up.id DESC LIMIT 30')->fetchAll();
    view('updates', ['me' => $me, 'history' => $history, 'backups' => update_backups_list(), 'maxUpload' => ini_get('upload_max_filesize')], 'Frissítés');
    break;

// ---------- Naptár-előfizetés (ICS) – no login, secret token ----------
case 'ics':
    $t = get('t');
    $u = (strlen($t) === 40) ? q1("SELECT * FROM users WHERE ics_token = ? AND status = 'active'", [$t]) : null;
    if (!$u) { http_response_code(404); exit('Ismeretlen naptárlink.'); }
    ics_output($u, get('room') ? (int)get('room') : null);

case 'calendar_feeds':
    $me = require_login();
    if ($method === 'POST' && post('action') === 'reset_ics') {
        update('users', ['ics_token' => bin2hex(random_bytes(20))], 'id = ?', [$me['id']]);
        flash('Új naptárlinkek készültek. A régieket töröld a Google Naptárból, és add hozzá az újakat.');
        redirect(url('calendar_feeds'));
    }
    $token = ics_token($me);
    view('feeds', ['me' => $me, 'token' => $token, 'rooms' => rooms()], 'Saját naptárba');
    break;

// ---------- Kijelző (F11 signage) ----------
case 'display':
    require_role('is_staff');
    $now = time();
    $today = date('Y-m-d', $now);
    $hm = date('H:i', $now);
    $sel = "SELECT b.*, r.name AS room_name, r.color AS room_color FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.status = 'approved' AND r.active = 1";
    $upcoming = q("$sel AND (b.bdate > ? OR (b.bdate = ? AND b.start_time > ?)) AND b.bdate <= ? ORDER BY b.bdate, b.start_time", [$today, $today, $hm, date('Y-m-d', strtotime('+14 days', $now))])->fetchAll();
    $next = $upcoming[0] ?? null;
    $todayList = q("$sel AND b.bdate = ? AND b.end_time > ? ORDER BY b.start_time", [$today, $hm])->fetchAll();
    $later = []; $laterLabel = '';
    foreach ($upcoming as $u) {
        if ($u['bdate'] === $today) continue;
        $d = $u['bdate'];
        $later = array_values(array_filter($upcoming, fn($x) => $x['bdate'] === $d));
        $laterLabel = ($d === date('Y-m-d', strtotime('+1 day', $now)) ? 'Holnap – ' : hu_short($d) . ' – ') . HU_DAYS[(int)date('w', strtotime($d))];
        break;
    }
    $todayList = array_slice($todayList, 0, 7);
    $later = array_slice($later, 0, max(0, 6 - count($todayList)));
    if (!$later) $laterLabel = '';
    $roomsState = [];
    foreach (rooms() as $rm) {
        $rid = (int)$rm['id'];
        $cur = null; $nextToday = null; $nextLater = null;
        foreach ($todayList as $b) {
            if ((int)$b['room_id'] !== $rid) continue;
            if ($b['start_time'] <= $hm && $b['end_time'] > $hm) $cur = $b;
            elseif ($b['start_time'] > $hm && !$nextToday) $nextToday = $b;
        }
        foreach ($upcoming as $b) if ((int)$b['room_id'] === $rid && $b['bdate'] !== $today) { $nextLater = $b; break; }
        $laterTxt = $nextLater ? (($nextLater['bdate'] === date('Y-m-d', strtotime('+1 day', $now)) ? 'Holnap ' : hu_short($nextLater['bdate']) . ' ') . $nextLater['start_time'] . ' – ' . $nextLater['title']) : 'A következő napokban szabad';
        if ($cur) {
            $l1 = 'Most: ' . $cur['title'] . ' (' . $cur['end_time'] . '-ig)';
            $l2 = $nextToday ? 'Utána ' . $nextToday['start_time'] . ' – ' . $nextToday['title'] : 'Utána ma szabad';
        } elseif ($nextToday) {
            $l1 = 'Következő: ' . $nextToday['start_time'] . ' – ' . $nextToday['title'];
            $l2 = 'Addig szabad';
        } else {
            $l1 = 'Ma nincs több esemény';
            $l2 = $laterTxt;
        }
        $blockedNow = !$cur ? blocked_reason($rid, $today, $hm, date('H:i', $now + 60)) : null;
        if ($blockedNow) { $l1 = 'Nem foglalható: ' . $blockedNow; }
        $roomsState[] = ['name' => $rm['name'], 'color' => $rm['color'], 'free' => !$cur && !$blockedNow, 'blocked' => (bool)$blockedNow, 'line1' => $l1, 'line2' => $l2];
    }
    $today = $todayList;
    $ticker = setting('ticker_on', '0') === '1' ? trim(preg_replace('/\s*\R\s*/u', '   •   ', (string)setting('ticker_text', ''))) : '';
    // Upcoming blocked periods marked "show on display" (next 7 days) go on the ticker too
    $auto = [];
    foreach (blackouts_upcoming(7) as $bo) {
        if (!$bo['show_on_display']) continue;
        $when = $bo['date_from'] <= $today ? ($bo['date_to'] > $today ? 'Ma – ' . hu_short($bo['date_to']) : 'Ma') : hu_short($bo['date_from']) . ($bo['date_to'] !== $bo['date_from'] ? ' – ' . hu_short($bo['date_to']) : '');
        $auto[] = $when . ($bo['time_from'] ? ' ' . $bo['time_from'] . '–' . $bo['time_to'] : '') . ': ' . ($bo['room_name'] ?? 'minden terem') . ' nem foglalható' . ($bo['reason'] ? ' (' . $bo['reason'] . ')' : '');
    }
    if ($auto) $ticker = trim($ticker . ($ticker !== '' ? '   •   ' : '') . implode('   •   ', $auto));
    require APP_DIR . '/views/display.php';
    exit;

default:
    http_response_code(404);
    view('message', ['msg' => 'Az oldal nem található.'], 'Nem található');
}
