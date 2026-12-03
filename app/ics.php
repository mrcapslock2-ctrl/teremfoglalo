<?php
declare(strict_types=1);

/* Calendar subscription feeds (iCalendar) for Google Naptár, Outlook, Apple Naptár. */

function ics_token(array $u): string
{
    if (!empty($u['ics_token'])) return $u['ics_token'];
    $t = bin2hex(random_bytes(20));
    update('users', ['ics_token' => $t], 'id = ?', [$u['id']]);
    return $t;
}

function ics_url(string $token, ?int $roomId = null): string
{
    return abs_url('ics', ['t' => $token] + ($roomId ? ['room' => $roomId] : []));
}

function google_calendar_add_url(string $icsUrl): string
{
    return 'https://calendar.google.com/calendar/r?cid=' . rawurlencode(preg_replace('#^https?://#', 'webcal://', $icsUrl));
}

function ics_esc(string $s): string
{
    return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\;", "\\,", "\\n", "\\n"], $s);
}

function ics_fold(string $line): string
{
    $out = '';
    while (strlen($line) > 74) {
        $cut = 74;
        while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) $cut--; // keep UTF-8 characters whole
        $out .= substr($line, 0, $cut) . "\r\n ";
        $line = substr($line, $cut);
    }
    return $out . $line . "\r\n";
}

function ics_utc(string $date, string $time): string
{
    return gmdate('Ymd\THis\Z', strtotime("$date $time:00"));
}

function ics_output(array $u, ?int $roomId): never
{
    $staff = is_staff($u);
    $p = [date('Y-m-d', strtotime('-60 days')), date('Y-m-d', strtotime('+365 days'))];
    $sql = "SELECT b.*, r.name AS room_name FROM bookings b JOIN rooms r ON r.id = b.room_id
            WHERE b.bdate BETWEEN ? AND ? AND (b.status = 'approved' OR (b.status = 'pending' AND b.user_id = ?))";
    $p[] = $u['id'];
    if ($roomId) { $sql .= ' AND b.room_id = ?'; $p[] = $roomId; }
    $rows = q($sql . ' ORDER BY b.bdate, b.start_time', $p)->fetchAll();
    $room = $roomId ? room($roomId) : null;
    $calName = 'Teremfoglaló – ' . ($room ? $room['name'] : 'összes terem');
    $host = parse_url(base_url(), PHP_URL_HOST) ?: 'teremfoglalo';

    $o = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Teremfoglalo//HU\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n";
    $o .= ics_fold('X-WR-CALNAME:' . ics_esc($calName));
    $o .= "X-WR-TIMEZONE:Europe/Budapest\r\nREFRESH-INTERVAL;VALUE=DURATION:PT1H\r\nX-PUBLISHED-TTL:PT1H\r\n";
    foreach ($rows as $b) {
        $own = (int)$b['user_id'] === (int)$u['id'];
        $show = $own || $staff;
        $pending = $b['status'] === 'pending';
        $title = $show ? $b['title'] : 'Foglalt';
        if (!$roomId) $title .= ' – ' . $b['room_name'];
        if ($pending) $title .= ' (engedélyezésre vár)';
        $desc = $show
            ? "Terem: {$b['room_name']}\nLétszám: {$b['headcount']} fő\nSzervező: {$b['organizer']}\nKapcsolattartó: {$b['contact_name']}, {$b['phone']}\nBeléptetés: {$b['entry_name']}\nSzolgáltatások: " . services_text($b['services']) . "\nAzonosító: {$b['ref']}"
            : "A terem ebben az időben foglalt.";
        $o .= "BEGIN:VEVENT\r\n";
        $o .= 'UID:' . $b['ref'] . '@' . $host . "\r\n";
        $o .= 'DTSTAMP:' . gmdate('Ymd\THis\Z', strtotime($b['updated_at'])) . "\r\n";
        $o .= 'DTSTART:' . ics_utc($b['bdate'], $b['start_time']) . "\r\n";
        $o .= 'DTEND:' . ics_utc($b['bdate'], $b['end_time']) . "\r\n";
        $o .= ics_fold('SUMMARY:' . ics_esc($title));
        $o .= ics_fold('LOCATION:' . ics_esc($b['room_name']));
        $o .= ics_fold('DESCRIPTION:' . ics_esc($desc));
        if ($show) $o .= ics_fold('URL:' . abs_url('booking', ['id' => $b['id']]));
        $o .= 'STATUS:' . ($pending ? 'TENTATIVE' : 'CONFIRMED') . "\r\nTRANSP:OPAQUE\r\nEND:VEVENT\r\n";
    }
    $o .= "END:VCALENDAR\r\n";
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: inline; filename="teremfoglalo.ics"');
    header('Cache-Control: no-cache, max-age=0');
    echo $o;
    exit;
}
