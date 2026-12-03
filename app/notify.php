<?php
declare(strict_types=1);

function staff_ids_for_room(string $approverRole): array
{
    return array_map('intval', q("SELECT id FROM users WHERE status = 'active' AND role IN (?, 'admin', 'superadmin')", [$approverRole])->fetchAll(PDO::FETCH_COLUMN));
}

function approver_emails(string $approverRole): array
{
    $cfg = setting('notify_emails_' . $approverRole, '') ?? '';
    $list = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $cfg) ?: [])));
    // No address set: the connected Google mailbox receives everything
    if (!$list && mail_mode() === 'google' && setting('google_email', '')) $list = [setting('google_email', '')];
    return $list;
}

function pdf_attachment(array $b): array
{
    $p = booking_pdf_path($b);
    return is_file($p) ? [$p => 'rendezvenybejelento-' . $b['ref'] . '.pdf'] : [];
}

function notify_new_booking(array $b, array $seriesDates = [], bool $modified = false, array $changes = []): void
{
    $group = APPROVER_ROLES[$b['approver_role']] ?? 'Jóváhagyó';
    $kind = $modified ? 'Módosított rendezvénybejelentő' : (count($seriesDates) > 1 ? 'Új ismétlődő rendezvénybejelentő (' . count($seriesDates) . ' alkalom)' : 'Új rendezvénybejelentő');

    $vars = tpl_vars_from_booking($b) + ['{tipus}' => $kind, '{alkalmak}' => implode(', ', array_map('hu_short', $seriesDates)), '{alkalmak_szama}' => (string)count($seriesDates), '{valtozasok}' => $changes ? implode(', ', $changes) : 'adatok'];
    $bx = $b + ['_extra' => count($seriesDates) > 1 ? '<p><strong>Ismétlődő foglalás, ' . count($seriesDates) . ' alkalom:</strong><br>' . e(implode(', ', array_map('hu_short', $seriesDates))) . '</p>' : ''];

    // 1) PDF to the approving office's address(es)
    $to = approver_emails($b['approver_role']);
    if ($to) tpl_mail('uj_jovahagyonak', $to, $vars, $bx, abs_url('approvals'), pdf_attachment($b));

    // 2) Confirmation to the requester
    tpl_mail($modified ? 'modositas' : 'visszaigazolas', $b['email'], $vars, $bx, abs_url('booking', ['id' => $b['id']]), pdf_attachment($b));

    // 3) Push to approvers of this room + admins
    $ids = array_diff(staff_ids_for_room($b['approver_role']), [(int)$b['user_id']]);
    push_to_users($ids, [
        'title' => $kind . ' érkezett',
        'body' => $b['title'] . ' · ' . $b['room_name'] . ' · ' . hu_short($b['bdate']) . ' ' . $b['start_time'] . '–' . $b['end_time'] . ' · ' . $b['headcount'] . ' fő · ' . $b['contact_name'],
        'url' => url('approvals'),
        'tag' => 'booking-' . $b['id'],
    ]);
}

function notify_decision(array $b): void
{
    $ok = $b['status'] === 'approved';
    if ($ok) { try { notify_duty_change($b, false); } catch (Throwable $e) { app_log('Feladat értesítés hiba: ' . $e->getMessage()); } }
    tpl_mail($ok ? 'engedelyezve' : 'elutasitva', $b['email'], tpl_vars_from_booking($b), $b, abs_url('booking', ['id' => $b['id']]), $ok ? pdf_attachment($b) : []);
    push_to_users([(int)$b['user_id']], [
        'title' => $ok ? 'Rendezvényed engedélyezték' : 'Rendezvényed elutasították',
        'body' => $b['title'] . ' · ' . $b['room_name'] . ' · ' . hu_short($b['bdate']) . ' ' . $b['start_time'] . '–' . $b['end_time'],
        'url' => url('booking', ['id' => $b['id']]),
        'tag' => 'booking-' . $b['id'],
    ]);
}

function notify_cancelled(array $b): void
{
    $to = approver_emails($b['approver_role']);
    if ($to) {
        tpl_mail('lemondva', $to, tpl_vars_from_booking($b), $b);
    }
    try { notify_duty_change($b, true); } catch (Throwable $e) { app_log('Feladat értesítés hiba: ' . $e->getMessage()); }
    push_to_users(array_diff(staff_ids_for_room($b['approver_role']), [(int)(current_user()['id'] ?? 0)]), [
        'title' => 'Foglalás lemondva',
        'body' => $b['title'] . ' · ' . $b['room_name'] . ' · ' . hu_short($b['bdate']) . ' ' . $b['start_time'],
        'url' => url('admin'),
        'tag' => 'booking-' . $b['id'],
    ]);
}

function send_invite(array $u): bool
{
    return tpl_mail('meghivo', $u['email'], ['{nev}' => $u['contact_name'], '{email}' => $u['email']], null, abs_url('invite', ['t' => $u['token']]));
}

function notify_series_decision(string $series): void
{
    $rows = series_bookings($series);
    if (!$rows) return;
    $b = booking((int)$rows[0]['id']);
    $ok = array_filter($rows, fn($r) => $r['status'] === 'approved');
    $dates = implode(', ', array_map(fn($r) => hu_short($r['bdate']), $ok));
    tpl_mail('sorozat_engedelyezve', $b['email'], tpl_vars_from_booking($b) + ['{alkalmak}' => $dates, '{alkalmak_szama}' => (string)count($ok)], $b, abs_url('booking', ['id' => $b['id']]));
    push_to_users([(int)$b['user_id']], ['title' => 'Ismétlődő rendezvényed engedélyezték', 'body' => $b['title'] . ' · ' . $b['room_name'] . ' · ' . count($ok) . ' alkalom', 'url' => url('booking', ['id' => $b['id']])]);
}

/** Sends a templated e-mail. */
function tpl_mail(string $key, $to, array $vars, ?array $b = null, string $url = '', array $attach = []): bool
{
    [$subject, $html] = tpl_render($key, $vars, $b, $url);
    return send_mail($to, $subject, $html, $attach);
}
