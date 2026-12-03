<?php
declare(strict_types=1);

/* Blocked periods (maintenance, sitting days…) and Hungarian public holidays. */

/** Hungarian public holidays of a year: date => name. */
function hu_holidays(int $year): array
{
    $easter = easter_date_hu($year);
    $d = fn(int $offset) => date('Y-m-d', strtotime("$easter $offset days"));
    $h = [
        "$year-01-01" => 'Újév',
        "$year-03-15" => 'Nemzeti ünnep',
        $d(-2) => 'Nagypéntek',
        $easter => 'Húsvétvasárnap',
        $d(1) => 'Húsvéthétfő',
        "$year-05-01" => 'A munka ünnepe',
        $d(49) => 'Pünkösdvasárnap',
        $d(50) => 'Pünkösdhétfő',
        "$year-08-20" => 'Államalapítás ünnepe',
        "$year-10-23" => 'Nemzeti ünnep',
        "$year-11-01" => 'Mindenszentek',
        "$year-12-24" => 'Szenteste',
        "$year-12-25" => 'Karácsony',
        "$year-12-26" => 'Karácsony',
    ];
    ksort($h);
    return $h;
}

/** Easter Sunday (Gregorian, anonymous algorithm) – works without the calendar extension. */
function easter_date_hu(int $y): string
{
    $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100;
    $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4;
    $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $month = intdiv($h + $l - 7 * $m + 114, 31); $day = (($h + $l - 7 * $m + 114) % 31) + 1;
    return sprintf('%04d-%02d-%02d', $y, $month, $day);
}

function holiday_name(string $date): ?string
{
    if (setting('block_holidays', '1') !== '1') return null;
    return hu_holidays((int)substr($date, 0, 4))[$date] ?? null;
}

/** Blackouts touching a date (for one room or all rooms). */
function blackouts_on(string $date, ?int $roomId = null): array
{
    $sql = 'SELECT b.*, r.name AS room_name FROM blackouts b LEFT JOIN rooms r ON r.id = b.room_id WHERE b.date_from <= ? AND b.date_to >= ?';
    $p = [$date, $date];
    if ($roomId !== null) { $sql .= ' AND (b.room_id IS NULL OR b.room_id = ?)'; $p[] = $roomId; }
    return q($sql . ' ORDER BY b.time_from', $p)->fetchAll();
}

/** Returns the reason text if the slot can't be booked, otherwise null. */
function blocked_reason(int $roomId, string $date, string $start, string $end): ?string
{
    if ($hn = holiday_name($date)) return 'munkaszüneti nap (' . $hn . ')';
    foreach (blackouts_on($date, $roomId) as $b) {
        if ($b['time_from'] && $b['time_to'] && !($b['time_from'] < $end && $b['time_to'] > $start)) continue;
        return ($b['reason'] ?: 'nem foglalható') . ($b['time_from'] ? ' (' . $b['time_from'] . '–' . $b['time_to'] . ')' : '');
    }
    return null;
}

function blackouts_upcoming(int $days = 60): array
{
    return q('SELECT b.*, r.name AS room_name FROM blackouts b LEFT JOIN rooms r ON r.id = b.room_id WHERE b.date_to >= ? AND b.date_from <= ? ORDER BY b.date_from',
        [date('Y-m-d'), date('Y-m-d', strtotime("+$days days"))])->fetchAll();
}
