<?php
declare(strict_types=1);

function rooms(bool $activeOnly = true): array
{
    return q('SELECT * FROM rooms' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY sort, id')->fetchAll();
}

function room(int $id): ?array
{
    return q1('SELECT * FROM rooms WHERE id = ?', [$id]);
}

function booking(int $id): ?array
{
    return q1('SELECT b.*, r.name AS room_name, r.color AS room_color, r.pdf_option, r.approver_role,
                      u.contact_name AS creator_name, u.email AS creator_email,
                      d.contact_name AS decider_name, d.role AS decider_role
               FROM bookings b
               JOIN rooms r ON r.id = b.room_id
               JOIN users u ON u.id = b.user_id
               LEFT JOIN users d ON d.id = b.decided_by
               WHERE b.id = ?', [$id]);
}

function booking_log(int $bookingId, string $action, string $detail = '', ?int $userId = null): void
{
    insert('booking_log', [
        'booking_id' => $bookingId,
        'user_id' => $userId ?? (current_user()['id'] ?? null),
        'action' => $action,
        'detail' => $detail,
        'created_at' => now(),
    ]);
}

function booking_logs(int $bookingId): array
{
    return q('SELECT l.*, u.contact_name FROM booking_log l LEFT JOIN users u ON u.id = l.user_id
              WHERE l.booking_id = ? ORDER BY l.id', [$bookingId])->fetchAll();
}

/** Other active bookings (pending or approved) that overlap the given slot. */
function conflicts(int $roomId, string $date, string $start, string $end, ?int $excludeId = null): array
{
    return q("SELECT b.*, u.contact_name AS creator_name FROM bookings b JOIN users u ON u.id = b.user_id
              WHERE b.room_id = ? AND b.bdate = ? AND b.status IN ('pending','approved')
                AND b.start_time < ? AND b.end_time > ? AND b.id <> ?
              ORDER BY b.start_time", [$roomId, $date, $end, $start, $excludeId ?? 0])->fetchAll();
}

function next_ref(): string
{
    $y = date('Y');
    $n = (int)qv('SELECT COUNT(*) FROM bookings WHERE ref LIKE ?', ["TF-$y-%"]) + 1;
    do {
        $ref = sprintf('TF-%s-%04d', $y, $n++);
    } while (qv('SELECT COUNT(*) FROM bookings WHERE ref = ?', [$ref]));
    return $ref;
}

/** Validates booking input. Returns [data, errors]. */
function validate_booking(array $in, array $user): array
{
    $err = [];
    $room = room((int)($in['room_id'] ?? 0));
    if (!$room || !$room['active']) $err[] = 'Válassz termet.';
    $title = trim((string)($in['title'] ?? ''));
    if ($title === '') $err[] = 'Add meg a rendezvény megnevezését.';
    $date = (string)($in['bdate'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) $err[] = 'Adj meg érvényes dátumot.';
    elseif ($date < date('Y-m-d')) $err[] = 'Múltbeli napra nem lehet foglalni.';
    $start = (string)($in['start_time'] ?? '');
    $end = (string)($in['end_time'] ?? '');
    if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) $err[] = 'Add meg a kezdés és a befejezés idejét.';
    elseif ($end <= $start) $err[] = 'A befejezésnek a kezdés után kell lennie.';
    $head = (int)($in['headcount'] ?? 0);
    if ($head < 1) $err[] = 'Add meg a tervezett létszámot.';
    $services = array_values(array_intersect(array_keys(SERVICES), (array)($in['services'] ?? [])));
    $data = [
        'room_id' => $room['id'] ?? 0,
        'title' => mb_substr($title, 0, 250),
        'bdate' => $date,
        'start_time' => $start,
        'end_time' => $end,
        'headcount' => $head,
        'organizer' => mb_substr(trim((string)($in['organizer'] ?? '')), 0, 250),
        'contact_name' => mb_substr(trim((string)($in['contact_name'] ?? '')), 0, 250),
        'phone' => mb_substr(trim((string)($in['phone'] ?? '')), 0, 50),
        'email' => mb_substr(trim((string)($in['email'] ?? $user['email'])), 0, 250),
        'entry_name' => mb_substr(trim((string)($in['entry_name'] ?? '')), 0, 250),
        'services' => implode(',', $services),
        'other_needs' => mb_substr(trim((string)($in['other_needs'] ?? '')), 0, 2000),
    ];
    foreach (['organizer' => 'a szervezőt', 'contact_name' => 'a kapcsolattartó nevét', 'phone' => 'a telefonszámot', 'entry_name' => 'a beléptetést intéző nevét'] as $k => $label) {
        if ($data[$k] === '') $err[] = 'Add meg ' . $label . '.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Adj meg érvényes e-mail címet.';
    if (!$err && ($why = blocked_reason((int)$data['room_id'], $date, $start, $end))) {
        $err[] = 'Erre az időpontra a terem nem foglalható: ' . $why . '.';
    }
    if (!$err) {
        foreach (conflicts((int)$data['room_id'], $date, $start, $end, isset($in['id']) ? (int)$in['id'] : null) as $c) {
            if ($c['status'] === 'approved') {
                $err[] = sprintf('A terem ebben az időben már foglalt (%s–%s). Válassz másik időpontot.', $c['start_time'], $c['end_time']);
                break;
            }
        }
    }
    return [$data, $err];
}

function create_booking(array $data, array $user): int
{
    $data += [
        'ref' => next_ref(),
        'user_id' => $user['id'],
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ];
    $id = insert('bookings', $data);
    booking_log($id, 'created', 'Bejelentőt beküldte', (int)$user['id']);
    return $id;
}

function decide_booking(int $id, string $decision, array $by, string $reason = '', bool $notify = true): bool
{
    $b = booking($id);
    if (!$b || $b['status'] !== 'pending') return false;
    if (!can_approve_room(['approver_role' => $b['approver_role']], $by)) return false;
    $status = $decision === 'approve' ? 'approved' : 'rejected';
    update('bookings', [
        'status' => $status,
        'reject_reason' => $status === 'rejected' ? $reason : null,
        'decided_by' => $by['id'],
        'decided_at' => now(),
        'updated_at' => now(),
    ], 'id = ?', [$id]);
    booking_log($id, $status, $status === 'approved' ? 'Engedélyezte' : ('Elutasította' . ($reason !== '' ? ': ' . $reason : '')), (int)$by['id']);
    audit($status === 'approved' ? 'booking_approved' : 'booking_rejected', $b['ref'] . ' – ' . $b['title'] . ($reason !== '' ? ' – ' . $reason : ''), $by);
    $b = booking($id);
    try { generate_booking_pdf($b); } catch (Throwable $e) { app_log('PDF hiba: ' . $e->getMessage()); }
    if ($notify) { try { notify_decision($b); } catch (Throwable $e) { app_log('Értesítés hiba: ' . $e->getMessage()); } }
    return true;
}

function reopen_booking(int $id, array $by): bool
{
    $b = booking($id);
    if (!$b || !in_array($b['status'], ['approved', 'rejected'], true)) return false;
    if (!can_approve_room(['approver_role' => $b['approver_role']], $by)) return false;
    update('bookings', ['status' => 'pending', 'decided_by' => null, 'decided_at' => null, 'reject_reason' => null, 'updated_at' => now()], 'id = ?', [$id]);
    booking_log($id, 'reopened', 'Döntés visszavonva', (int)$by['id']);
    audit('booking_reopened', $b['ref'] . ' – ' . $b['title'], $by);
    try { generate_booking_pdf(booking($id)); } catch (Throwable $e) { app_log('PDF hiba: ' . $e->getMessage()); }
    return true;
}

function cancel_booking(int $id, array $by): bool
{
    $b = booking($id);
    if (!$b || in_array($b['status'], ['cancelled', 'rejected'], true)) return false;
    if ((int)$b['user_id'] !== (int)$by['id'] && !is_admin($by)) return false;
    update('bookings', ['status' => 'cancelled', 'updated_at' => now()], 'id = ?', [$id]);
    booking_log($id, 'cancelled', 'Lemondta', (int)$by['id']);
    notify_cancelled(booking($id));
    return true;
}

/** Bookings of a room in a date range for the calendar (no cancelled/rejected). */
function week_bookings(int $roomId, string $from, string $to): array
{
    return q("SELECT b.*, u.contact_name AS creator_name FROM bookings b JOIN users u ON u.id = b.user_id
              WHERE b.room_id = ? AND b.bdate BETWEEN ? AND ? AND b.status IN ('pending','approved')
              ORDER BY b.bdate, b.start_time", [$roomId, $from, $to])->fetchAll();
}

function room_status_now(int $roomId): array
{
    $today = date('Y-m-d');
    $t = date('H:i');
    $cur = q1("SELECT * FROM bookings WHERE room_id = ? AND bdate = ? AND status IN ('pending','approved') AND start_time <= ? AND end_time > ? ORDER BY start_time", [$roomId, $today, $t, $t]);
    if ($cur) return [false, 'Szabad lesz ' . $cur['end_time'] . '-tól'];
    $next = q1("SELECT * FROM bookings WHERE room_id = ? AND bdate = ? AND status IN ('pending','approved') AND start_time > ? ORDER BY start_time", [$roomId, $today, $t]);
    return [true, $next ? 'Következő foglalás ' . $next['start_time'] : 'Ma nincs több foglalás'];
}

function can_edit_booking(array $b, array $u): bool
{
    if (!in_array($b['status'], ['pending', 'approved'], true)) return false;
    if ($b['bdate'] < date('Y-m-d')) return false;
    return (int)$b['user_id'] === (int)$u['id'] || is_admin($u);
}

/** Saves changes; the booking goes back to the approver. */
function update_booking(int $id, array $data, array $by): array
{
    $old = booking($id);
    $changes = [];
    $labels = ['room_id' => 'terem', 'bdate' => 'dátum', 'start_time' => 'kezdés', 'end_time' => 'befejezés', 'headcount' => 'létszám', 'title' => 'megnevezés', 'services' => 'szolgáltatások', 'other_needs' => 'egyéb igények', 'organizer' => 'szervező', 'entry_name' => 'beléptetés'];
    foreach ($labels as $k => $l) if ((string)$old[$k] !== (string)$data[$k]) $changes[] = $l;
    update('bookings', $data + ['status' => 'pending', 'decided_by' => null, 'decided_at' => null, 'reject_reason' => null, 'reminded_day' => 0, 'reminded_hour' => 0, 'updated_at' => now()], 'id = ?', [$id]);
    booking_log($id, 'modified', 'Módosította' . ($changes ? ' (' . implode(', ', $changes) . ')' : ''), (int)$by['id']);
    $b = booking($id);
    try { generate_booking_pdf($b); } catch (Throwable $e) { app_log('PDF hiba: ' . $e->getMessage()); }
    try { notify_new_booking($b, [], true, $changes); } catch (Throwable $e) { app_log('Értesítés hiba: ' . $e->getMessage()); }
    return $changes;
}

/** Creates a weekly / biweekly series. Returns [created ids, skipped dates]. */
function create_series(array $data, array $user, int $stepDays, string $until): array
{
    $series = 'S' . date('YmdHis') . bin2hex(random_bytes(3));
    $ids = []; $skipped = [];
    $d = $data['bdate'];
    for ($i = 0; $i < 52 && $d <= $until; $i++, $d = date('Y-m-d', strtotime("$d +$stepDays days"))) {
        $busy = array_filter(conflicts((int)$data['room_id'], $d, $data['start_time'], $data['end_time']), fn($c) => $c['status'] === 'approved');
        if ($busy || blocked_reason((int)$data['room_id'], $d, $data['start_time'], $data['end_time'])) { $skipped[] = $d; continue; }
        $ids[] = create_booking(['bdate' => $d, 'series_id' => $series] + $data, $user);
    }
    $dates = [];
    foreach ($ids as $id) {
        $b = booking($id);
        $dates[] = $b['bdate'];
        try { generate_booking_pdf($b); } catch (Throwable $e) { app_log('PDF hiba: ' . $e->getMessage()); }
    }
    if ($ids) {
        try { notify_new_booking(booking($ids[0]), $dates); } catch (Throwable $e) { app_log('Értesítés hiba: ' . $e->getMessage()); }
    }
    return [$ids, $skipped];
}

function series_bookings(?string $series): array
{
    if (!$series) return [];
    return q('SELECT id, bdate, start_time, end_time, status FROM bookings WHERE series_id = ? ORDER BY bdate', [$series])->fetchAll();
}

/** Has the event not ended yet? */
function booking_open(array $b): bool
{
    return ($b['bdate'] . ' ' . $b['end_time']) > date('Y-m-d H:i');
}

/** Package-tracking style status bar: Beküldve → Jóváhagyás → Engedélyezve → Rendezvény. */
function booking_tracker(array $b): string
{
    $group = APPROVER_ROLES[$b['approver_role'] ?? ''] ?? 'Jóváhagyó';
    $now = date('Y-m-d H:i');
    $start = $b['bdate'] . ' ' . $b['start_time'];
    $end = $b['bdate'] . ' ' . $b['end_time'];
    $when = hu_short($b['bdate']) . ' ' . $b['start_time'];
    $created = substr((string)$b['created_at'], 0, 10) === date('Y-m-d') ? 'ma ' . substr((string)$b['created_at'], 11, 5) : hu_short(substr((string)$b['created_at'], 0, 10));
    $decided = $b['decided_at'] ? hu_short(substr((string)$b['decided_at'], 0, 10)) : '';
    $mod = !empty($b['id']) ? (string)qv("SELECT MAX(created_at) FROM booking_log WHERE booking_id = ? AND action = 'modified'", [$b['id']]) : '';
    if ($mod) $created = substr($mod, 0, 10) === date('Y-m-d') ? 'ma ' . substr($mod, 11, 5) : hu_short(substr($mod, 0, 10));
    $s = [
        ['done', $mod ? 'Módosítva' : 'Beküldve', $created],
        ['todo', 'Jóváhagyás', $group],
        ['todo', 'Engedélyezve', 'értesítünk'],
        ['todo', 'Rendezvény', $when],
    ];
    $fill = 0; $bad = false;
    switch ($b['status']) {
        case 'pending':
            $s[1] = ['active', 'Jóváhagyásra vár', $group]; $fill = 1;
            break;
        case 'approved':
            $s[1] = ['done', 'Jóváhagyva', $group];
            $s[2] = ['done', 'Engedélyezve', $decided];
            $fill = 2;
            if ($now >= $end) { $s[3] = ['done', 'Lezajlott', $when]; $fill = 3; }
            elseif ($now >= $start) { $s[3] = ['active', 'Most zajlik', 'eddig: ' . $b['end_time']]; $fill = 3; }
            else $s[3] = ['next', 'Rendezvény', $when];
            break;
        case 'rejected':
            $s[1] = ['done', 'Elbírálva', $group];
            $s[2] = ['bad', 'Elutasítva', $decided];
            $s[3] = ['off', 'Rendezvény', 'elmarad'];
            $fill = 2; $bad = true;
            break;
        case 'cancelled':
            $s[1] = ['off', 'Jóváhagyás', ''];
            $s[2] = ['bad', 'Lemondva', ''];
            $s[3] = ['off', 'Rendezvény', 'elmarad'];
            $fill = 0; $bad = true;
            break;
    }
    $icons = [
        'done' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0F2342" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>',
        'bad' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>',
        'active' => '<span></span>', 'next' => '<span></span>', 'todo' => '', 'off' => '',
    ];
    $h = '<div class="trk' . ($bad ? ' trk-bad' : '') . '" role="list" aria-label="A foglalás állapota"><div class="trk-line"></div><div class="trk-fill" style="--f:' . ($fill * 25) . '%"></div>';
    foreach ($s as [$st, $label, $sub]) {
        $h .= '<div class="trk-step ' . $st . '" role="listitem"' . ($st === 'active' ? ' aria-current="step"' : '') . '><div class="trk-dot">' . $icons[$st] . '</div><div class="trk-l">' . e($label) . '</div><div class="trk-s">' . e($sub) . '</div></div>';
    }
    return $h . '</div>';
}

/** The user's own bookings that are still open (not ended) – one row per series. */
function open_bookings_for(array $user, int $limit = 6): array
{
    $rows = q("SELECT b.*, r.name AS room_name, r.color AS room_color, r.approver_role FROM bookings b JOIN rooms r ON r.id = b.room_id
               WHERE b.user_id = ? AND b.status IN ('pending', 'approved', 'rejected') AND b.archived = 0 AND b.bdate >= ? ORDER BY b.bdate, b.start_time", [$user['id'], date('Y-m-d')])->fetchAll();
    $out = []; $seen = [];
    foreach ($rows as $r) {
        if (!booking_open($r)) continue;
        if ($r['series_id']) {
            if (isset($seen[$r['series_id']])) { $out[$seen[$r['series_id']]]['_more']++; continue; }
            $seen[$r['series_id']] = count($out);
        }
        $r['_more'] = 0;
        $out[] = $r;
    }
    return array_slice($out, 0, $limit);
}

/** Elmúlt (lezajlott, elutasított, lemondott) saját események a főoldalra – az utolsó 30 napból, archiváltak nélkül. */
function past_bookings_for(array $user, int $limit = 8): array
{
    $rows = q("SELECT b.*, r.name AS room_name, r.color AS room_color, r.approver_role FROM bookings b JOIN rooms r ON r.id = b.room_id
               WHERE b.user_id = ? AND b.archived = 0 AND b.status IN ('approved', 'rejected', 'cancelled') AND b.bdate BETWEEN ? AND ?
               ORDER BY b.bdate DESC, b.start_time DESC", [$user['id'], date('Y-m-d', strtotime('-30 days')), date('Y-m-d')])->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        if (booking_open($r)) continue; // még nem zárult le: a fenti listában van
        $out[] = $r;
        if (count($out) >= $limit) break;
    }
    return $out;
}
