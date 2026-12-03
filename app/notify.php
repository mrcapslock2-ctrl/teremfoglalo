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

function notify_new_booking(array $b, array $seriesDates = [], bool $modified = false): void
{
    $group = APPROVER_ROLES[$b['approver_role']] ?? 'Jóváhagyó';
    $box = mail_booking_box($b);
    if (count($seriesDates) > 1) {
        $box .= '<p><strong>Ismétlődő foglalás, ' . count($seriesDates) . ' alkalom:</strong><br>' . e(implode(', ', array_map('hu_short', $seriesDates))) . '</p>';
    }
    $kind = $modified ? 'Módosított rendezvénybejelentő' : (count($seriesDates) > 1 ? 'Új ismétlődő rendezvénybejelentő (' . count($seriesDates) . ' alkalom)' : 'Új rendezvénybejelentő');

    // 1) PDF to the approving office's address(es)
    $to = approver_emails($b['approver_role']);
    if ($to) {
        send_mail($to, $kind . ' – ' . $b['room_name'] . ', ' . hu_short($b['bdate']) . ' ' . $b['start_time'],
            '<p>' . e($kind) . ' érkezett jóváhagyásra (' . e($group) . ').</p>' . $box
            . '<p>Bejelentő: <strong>' . e($b['contact_name']) . '</strong>, ' . e($b['phone']) . ', ' . e($b['email']) . '</p>'
            . '<p>' . mail_button(abs_url('approvals'), 'Megnyitás és jóváhagyás') . '</p>', pdf_attachment($b));
    }

    // 2) Confirmation to the requester
    send_mail($b['email'], 'Rendezvénybejelentő beérkezett – ' . $b['room_name'] . ', ' . hu_short($b['bdate']) . ' ' . $b['start_time'],
        '<p>Kedves ' . e($b['contact_name']) . '!</p><p>Rendezvénybejelentődet megkaptuk, és továbbítottuk engedélyezésre (' . e($group) . '):</p>'
        . $box . '<p>Mellékelve küldjük a kitöltött bejelentőt. Az engedélyezésről külön értesítünk.</p>'
        . '<p>' . mail_button(abs_url('booking', ['id' => $b['id']]), 'Foglalás megtekintése') . '</p>', pdf_attachment($b));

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
    $subject = ($ok ? 'Rendezvényed engedélyezték' : 'Rendezvényed elutasították') . ' – ' . $b['room_name'] . ', ' . hu_short($b['bdate']);
    $body = '<p>Kedves ' . e($b['contact_name']) . '!</p>'
        . ($ok ? '<p><strong style="color:#155C3B">Rendezvényedet engedélyezték.</strong> A terem a tiéd.</p>'
               : '<p><strong style="color:#A12828">Rendezvényedet sajnos elutasították.</strong></p>'
                 . ($b['reject_reason'] ? '<p>Indoklás: ' . nl2br(e($b['reject_reason'])) . '</p>' : ''))
        . mail_booking_box($b)
        . '<p>' . mail_button(abs_url('booking', ['id' => $b['id']]), 'Foglalás megtekintése') . '</p>';
    send_mail($b['email'], $subject, $body, $ok ? pdf_attachment($b) : []);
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
        send_mail($to, 'Foglalás lemondva – ' . $b['room_name'] . ', ' . hu_short($b['bdate']), '<p>Az alábbi foglalást lemondták:</p>' . mail_booking_box($b));
    }
    push_to_users(array_diff(staff_ids_for_room($b['approver_role']), [(int)(current_user()['id'] ?? 0)]), [
        'title' => 'Foglalás lemondva',
        'body' => $b['title'] . ' · ' . $b['room_name'] . ' · ' . hu_short($b['bdate']) . ' ' . $b['start_time'],
        'url' => url('admin'),
        'tag' => 'booking-' . $b['id'],
    ]);
}

function send_invite(array $u): bool
{
    return send_mail($u['email'], 'Meghívó a Teremfoglalóba',
        '<p>Kedves ' . e($u['contact_name']) . '!</p><p>Létrehoztuk a fiókodat a Teremfoglaló rendszerben. Az alábbi gombra kattintva ellenőrizd az adataidat, és állítsd be a jelszavad.</p>'
        . '<p>' . mail_button(abs_url('invite', ['t' => $u['token']]), 'Fiók aktiválása') . '</p>'
        . '<p style="font-size:13px;color:#5A6070">A link 7 napig érvényes.</p>');
}

function notify_series_decision(string $series): void
{
    $rows = series_bookings($series);
    if (!$rows) return;
    $b = booking((int)$rows[0]['id']);
    $ok = array_filter($rows, fn($r) => $r['status'] === 'approved');
    $dates = implode(', ', array_map(fn($r) => hu_short($r['bdate']), $ok));
    send_mail($b['email'], 'Ismétlődő rendezvényed engedélyezték – ' . $b['room_name'],
        '<p>Kedves ' . e($b['contact_name']) . '!</p><p><strong style="color:#155C3B">Az ismétlődő foglalásodat engedélyezték</strong> (' . count($ok) . ' alkalom).</p>'
        . mail_booking_box($b) . '<p>Alkalmak: ' . e($dates) . '</p><p>' . mail_button(abs_url('booking', ['id' => $b['id']]), 'Foglalás megtekintése') . '</p>');
    push_to_users([(int)$b['user_id']], ['title' => 'Ismétlődő rendezvényed engedélyezték', 'body' => $b['title'] . ' · ' . $b['room_name'] . ' · ' . count($ok) . ' alkalom', 'url' => url('booking', ['id' => $b['id']])]);
}
