<?php
declare(strict_types=1);

/*
 * Napi feladatlista (szolgáltatások felelőseinek) és utólagos visszajelzés.
 */

/** Feladatkörök: a nyomtatvány szolgáltatásai + az egyéb igények. */
function duty_types(): array
{
    return SERVICES + ['egyeb' => 'Egyéb igények'];
}

const FEEDBACK_ISSUES = [
    'hang' => 'Hangosítás', 'kivetito' => 'Kivetítő / prezentáció', 'internet' => 'Internet / wifi', 'klima' => 'Fűtés / klíma',
    'tisztasag' => 'Tisztaság', 'berendezes' => 'Bútorzat / berendezés', 'beleptetes' => 'Beléptetés', 'egyeb' => 'Egyéb',
];

function email_list(string $s): array
{
    return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\s]+/', $s) ?: []), fn($x) => filter_var($x, FILTER_VALIDATE_EMAIL))));
}

/** E-mail címek feladatkörönként. */
function duty_contacts(): array
{
    $out = [];
    foreach (duty_types() as $k => $l) $out[$k] = email_list((string)setting('duty_emails_' . $k, ''));
    return $out;
}

/** A booking feladatkörei (szolgáltatások + egyéb, ha van egyéb igény). */
function booking_duties(array $b): array
{
    $d = array_values(array_intersect(array_filter(explode(',', (string)$b['services'])), array_keys(SERVICES)));
    if (trim((string)($b['other_needs'] ?? '')) !== '') $d[] = 'egyeb';
    return $d;
}

/** A nap engedélyezett foglalásai, amelyekhez feladat tartozik. */
function day_duty_bookings(string $date): array
{
    $rows = q("SELECT b.*, r.name AS room_name, r.color AS room_color, r.approver_role FROM bookings b JOIN rooms r ON r.id = b.room_id
               WHERE b.bdate = ? AND b.status = 'approved' ORDER BY b.start_time, r.sort", [$date])->fetchAll();
    return array_values(array_filter($rows, fn($b) => booking_duties($b)));
}

/** Feladatlista HTML (e-mailbe) – csak a megadott feladatkörök. */
function duty_list_html(array $bookings, ?array $only = null): string
{
    $types = duty_types();
    $h = '';
    foreach ($bookings as $b) {
        $mine = booking_duties($b);
        if ($only !== null) $mine = array_values(array_intersect($mine, $only));
        if (!$mine) continue;
        $tags = '';
        foreach ($mine as $k) {
            if ($k === 'egyeb') continue;
            $tags .= '<span style="display:inline-block;background:#FFF1E3;color:#8A4A08;border-radius:999px;padding:3px 10px;margin:2px 4px 2px 0;font-size:13px;font-weight:bold">' . e($types[$k]) . '</span>';
        }
        $h .= '<div style="border:1px solid #E1E5EE;border-left:4px solid #F28C28;border-radius:8px;padding:12px 14px;margin:10px 0">'
            . '<div style="font-size:18px;font-weight:bold;color:#0F2342">' . e($b['start_time']) . '–' . e($b['end_time']) . ' · ' . e($b['room_name']) . '</div>'
            . '<div style="margin:2px 0 6px">' . e($b['title']) . ' · ' . (int)$b['headcount'] . ' fő</div>'
            . ($tags ? '<div>' . $tags . '</div>' : '')
            . (in_array('egyeb', $mine, true) ? '<div style="margin-top:6px;font-size:14px"><strong>Egyéb igény:</strong> ' . nl2br(e($b['other_needs'])) . '</div>' : '')
            . '<div style="margin-top:6px;font-size:13px;color:#4A4F5C">Kapcsolattartó: ' . e($b['contact_name']) . ', ' . e($b['phone']) . '</div>'
            . '</div>';
    }
    return $h;
}

/** Reggeli kiküldés: minden felelős a saját feladatköreinek mai listáját kapja. */
function send_daily_duties(bool $force = false, ?string $onlyTo = null): int
{
    $today = date('Y-m-d');
    if (!$force) {
        if (setting('duties_on', '1') !== '1') return 0;
        if (setting('duties_last_date', '') === $today) return 0;
        if (date('H:i') < (setting('duties_time', '07:00') ?: '07:00')) return 0;
        set_setting('duties_last_date', $today);
    }
    $bookings = day_duty_bookings($today);
    $sent = 0;
    // címzett => feladatkörei
    $who = [];
    foreach (duty_contacts() as $k => $mails) foreach ($mails as $m) $who[$m][] = $k;
    if ($onlyTo) $who = [$onlyTo => array_keys(duty_types())];
    foreach ($who as $mail => $kinds) {
        $mine = array_filter($bookings, fn($b) => array_intersect(booking_duties($b), $kinds));
        if (!$mine && !$onlyTo) continue;
        $list = $mine ? duty_list_html($mine, $kinds) : '<p><em>Mára nincs feladat.</em></p>';
        if (tpl_mail('napi_feladat', $mail, ['{datum}' => hu_date($today), '{datum_rovid}' => hu_short($today), '{darab}' => (string)count($mine), '{lista}' => $list], null, abs_url('daily'))) $sent++;
    }
    if ($bookings && !$onlyTo) {
        q("UPDATE bookings SET duty_sent = 1 WHERE bdate = ? AND status = 'approved'", [$today]);
        audit('duty_sent', hu_short($today) . ': ' . count($bookings) . ' rendezvény, ' . $sent . ' címzett', ['id' => null, 'contact_name' => 'Rendszer', 'email' => 'automatikus']);
    }
    return $sent;
}

/** Ha a reggeli lista után engedélyeznek / mondanak le egy mai rendezvényt. */
function notify_duty_change(array $b, bool $cancelled): void
{
    if ($b['bdate'] !== date('Y-m-d') || setting('duties_on', '1') !== '1') return;
    if ($cancelled ? empty($b['duty_sent']) : setting('duties_last_date', '') !== date('Y-m-d')) return;
    $kinds = booking_duties($b);
    if (!$kinds) return;
    $mails = [];
    foreach (duty_contacts() as $k => $list) if (in_array($k, $kinds, true)) foreach ($list as $m) $mails[$m][] = $k;
    foreach ($mails as $m => $ks) {
        if ($cancelled) tpl_mail('feladat_elmarad', $m, tpl_vars_from_booking($b), $b);
        else tpl_mail('feladat_uj', $m, tpl_vars_from_booking($b) + ['{lista}' => duty_list_html([$b], $ks)], $b);
    }
    if (!$cancelled) update('bookings', ['duty_sent' => 1], 'id = ?', [$b['id']]);
}

/* ---------- Visszajelzés ---------- */

/** Lezajlott, engedélyezett foglalások, amelyekről még nem kértünk visszajelzést. */
function send_feedback_requests(): void
{
    if (setting('feedback_on', '1') !== '1') return;
    $now = date('Y-m-d H:i');
    $rows = q("SELECT id FROM bookings WHERE status = 'approved' AND fb_asked = 0 AND fb_at IS NULL AND bdate BETWEEN ? AND ?", [date('Y-m-d', strtotime('-3 days')), date('Y-m-d')])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($rows as $id) {
        $b = booking((int)$id);
        if (!$b || ($b['bdate'] . ' ' . $b['end_time']) > $now) continue;
        update('bookings', ['fb_asked' => 1], 'id = ?', [$id]);
        // Ismétlődő sorozatnál legfeljebb hetente egyszer kérdezünk
        if ($b['series_id'] && qv("SELECT COUNT(*) FROM bookings WHERE series_id = ? AND id <> ? AND fb_asked = 1 AND bdate > ?", [$b['series_id'], $id, date('Y-m-d', strtotime($b['bdate'] . ' -6 days'))])) continue;
        tpl_mail('visszajelzes', $b['email'], tpl_vars_from_booking($b), $b, abs_url('feedback', ['id' => $b['id']]));
        push_to_users([(int)$b['user_id']], ['title' => 'Hogy sikerült?', 'body' => $b['title'] . ' · ' . $b['room_name'] . ' – két kattintás a visszajelzés', 'url' => url('feedback', ['id' => $b['id']]), 'tag' => 'fb-' . $b['id']]);
    }
}

/** Visszajelzésre váró saját foglalások (az elmúlt 7 napból). */
function feedback_pending_for(array $user): array
{
    $rows = q("SELECT b.*, r.name AS room_name, r.color AS room_color, r.approver_role FROM bookings b JOIN rooms r ON r.id = b.room_id
               WHERE b.user_id = ? AND b.status = 'approved' AND b.fb_at IS NULL AND b.bdate BETWEEN ? AND ? ORDER BY b.bdate DESC, b.start_time DESC",
        [$user['id'], date('Y-m-d', strtotime('-7 days')), date('Y-m-d')])->fetchAll();
    return array_slice(array_values(array_filter($rows, fn($b) => !booking_open($b))), 0, 3);
}

function feedback_emails(string $approverRole): array
{
    $l = email_list((string)setting('feedback_emails', ''));
    return $l ?: approver_emails($approverRole);
}

function save_feedback(array $b, array $me, bool $held, int $rating, array $issues, string $comment): void
{
    $issues = array_values(array_intersect($issues, array_keys(FEEDBACK_ISSUES)));
    if (!$held) { $issues = []; $rating = 0; }
    update('bookings', [
        'fb_held' => $held ? 1 : 0, 'fb_rating' => $rating ?: null, 'fb_issues' => implode(',', $issues),
        'fb_comment' => mb_substr(trim($comment), 0, 2000), 'fb_at' => now(), 'fb_asked' => 1,
    ], 'id = ?', [$b['id']]);
    $txt = $held ? 'megtartva' . ($rating ? ', ' . $rating . '/5' : '') . ($issues ? ', probléma: ' . implode(', ', array_map(fn($k) => FEEDBACK_ISSUES[$k], $issues)) : '') : 'elmaradt';
    booking_log((int)$b['id'], 'feedback', 'Visszajelzés: ' . $txt, (int)$me['id']);
    audit('feedback', $b['ref'] . ' – ' . $txt);
    if ($issues || ($held && $rating && $rating <= 2)) {
        $vars = tpl_vars_from_booking($b) + [
            '{problemak}' => $issues ? implode(', ', array_map(fn($k) => FEEDBACK_ISSUES[$k], $issues)) : 'alacsony értékelés (' . $rating . '/5)',
            '{megjegyzes}' => trim($comment) ?: '—',
        ];
        $to = feedback_emails($b['approver_role']);
        if ($to) tpl_mail('hibajelzes', $to, $vars, null, abs_url('booking', ['id' => $b['id']]));
        $ids = array_map('intval', q("SELECT id FROM users WHERE status = 'active' AND role IN ('admin', 'superadmin')")->fetchAll(PDO::FETCH_COLUMN));
        push_to_users($ids, ['title' => 'Probléma jelezve – ' . $b['room_name'], 'body' => $vars['{problemak}'] . ' · ' . $b['title'], 'url' => url('booking', ['id' => $b['id']])]);
    }
}

function feedback_summary_html(array $b): string
{
    if (empty($b['fb_at'])) return '';
    if (!(int)$b['fb_held']) return '<span class="badge st-bad">Elmaradt</span>' . ($b['fb_comment'] ? ' <span class="muted">' . e($b['fb_comment']) . '</span>' : '');
    $h = '<span class="badge st-ok">Megtartva</span>';
    if ($b['fb_rating']) $h .= ' <span class="stars" aria-label="' . (int)$b['fb_rating'] . ' / 5">' . str_repeat('★', (int)$b['fb_rating']) . '<span class="off">' . str_repeat('★', 5 - (int)$b['fb_rating']) . '</span></span>';
    foreach (array_filter(explode(',', (string)$b['fb_issues'])) as $k) $h .= ' <span class="badge st-pending">' . e(FEEDBACK_ISSUES[$k] ?? $k) . '</span>';
    if ($b['fb_comment']) $h .= '<div class="small muted" style="margin-top:4px">„' . e($b['fb_comment']) . '”</div>';
    return $h;
}
