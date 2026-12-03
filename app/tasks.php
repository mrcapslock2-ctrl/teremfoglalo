<?php
declare(strict_types=1);

/*
 * Scheduled jobs: daily data backup and booking reminders.
 * They run from cron.php (if the server has a cron job) and, as a fallback,
 * at most every 5 minutes after an ordinary page request.
 */

const DATA_BACKUP_KEEP = 14;

function run_scheduled_tasks(bool $force = false): void
{
    $last = (int)(setting('tasks_last_run', '0') ?? 0);
    if (!$force && time() - $last < 300) return;
    set_setting('tasks_last_run', (string)time());
    try { process_holds(); } catch (Throwable $e) { app_log('Előfoglalás hiba: ' . $e->getMessage()); }
    try { send_reminders(); } catch (Throwable $e) { app_log('Emlékeztető hiba: ' . $e->getMessage()); }
    try { send_daily_duties(); } catch (Throwable $e) { app_log('Napi feladatlista hiba: ' . $e->getMessage()); }
    try { send_feedback_requests(); } catch (Throwable $e) { app_log('Visszajelzés-kérés hiba: ' . $e->getMessage()); }
    try {
        if (setting('backup_last_date', '') !== date('Y-m-d')) {
            data_backup_create('auto');
            set_setting('backup_last_date', date('Y-m-d'));
            q('DELETE FROM audit_log WHERE created_at < ?', [date('Y-m-d H:i:s', strtotime('-2 years'))]);
        }
    } catch (Throwable $e) { app_log('Adatmentés hiba: ' . $e->getMessage()); }
}

/* ---------- Reminders ---------- */

function send_reminders(): void
{
    $now = time();
    // Day-before reminder: from 16:00 on the previous day
    if ((int)date('G', $now) >= 16) {
        $tomorrow = date('Y-m-d', strtotime('+1 day', $now));
        foreach (q("SELECT id FROM bookings WHERE status = 'approved' AND bdate = ? AND reminded_day = 0", [$tomorrow])->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $b = booking((int)$id);
            update('bookings', ['reminded_day' => 1], 'id = ?', [$id]);
            remind($b, 'Holnap: ' . $b['title'], 'Emlékeztető: holnap ' . $b['start_time'] . '-kor kezdődik a rendezvényed.');
        }
    }
    // One-hour reminder
    $today = date('Y-m-d', $now);
    $from = date('H:i', $now);
    $to = date('H:i', $now + 3600);
    if ($to > $from) {
        foreach (q("SELECT id FROM bookings WHERE status = 'approved' AND bdate = ? AND start_time > ? AND start_time <= ? AND reminded_hour = 0", [$today, $from, $to])->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $b = booking((int)$id);
            update('bookings', ['reminded_hour' => 1], 'id = ?', [$id]);
            remind($b, 'Hamarosan: ' . $b['title'], 'Emlékeztető: ' . $b['start_time'] . '-kor kezdődik a rendezvényed.');
        }
    }
}

function remind(array $b, string $title, string $lead): void
{
    tpl_mail(str_starts_with($title, 'Holnap') ? 'emlekezteto_nap' : 'emlekezteto_ora', $b['email'], tpl_vars_from_booking($b), $b, abs_url('booking', ['id' => $b['id']]));
    push_to_users([(int)$b['user_id']], [
        'title' => $title,
        'body' => $b['room_name'] . ' · ' . hu_short($b['bdate']) . ' ' . $b['start_time'] . '–' . $b['end_time'],
        'url' => url('booking', ['id' => $b['id']]),
        'tag' => 'remind-' . $b['id'],
    ]);
}

/* ---------- Data backup (database + PDFs) ---------- */

function data_backup_tables(): array
{
    return ['settings', 'users', 'rooms', 'bookings', 'booking_log', 'push_subs', 'updates', 'blackouts', 'audit_log'];
}

function data_backup_create(string $kind = 'manual'): string
{
    $file = backups_dir() . '/adatmentes-' . date('Ymd-His') . '-' . ($kind === 'auto' ? 'auto' : 'kezi') . '.zip';
    $data = ['_meta' => ['created' => now(), 'version' => APP_VERSION]];
    foreach (data_backup_tables() as $t) $data[$t] = q("SELECT * FROM $t")->fetchAll();
    $zip = new ZipArchive();
    if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('A mentés nem hozható létre.');
    $zip->addFromString('adatbazis.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    foreach (glob(DATA_DIR . '/pdf/*.pdf') ?: [] as $pdf) $zip->addFile($pdf, 'pdf/' . basename($pdf));
    $zip->addFromString('OLVASSEL.txt', "Teremfoglaló adatmentés\nKészült: " . now() . "\nTartalom: adatbazis.json (minden adat), pdf/ (a kitöltött bejelentők)\nVisszaállítás: Beállítások › Adatmentés › Visszaállítás\n");
    $zip->close();
    // Keep the newest automatic backups only
    $auto = array_values(array_filter(data_backups_list(), fn($b) => str_contains($b['name'], '-auto')));
    foreach (array_slice($auto, DATA_BACKUP_KEEP) as $old) @unlink(backups_dir() . '/' . $old['name']);
    app_log('ADATMENTÉS ' . basename($file));
    return basename($file);
}

function data_backups_list(): array
{
    $out = [];
    foreach (glob(backups_dir() . '/adatmentes-*.zip') ?: [] as $f) $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
    usort($out, fn($a, $b) => $b['time'] <=> $a['time']);
    return $out;
}

function data_backup_path(string $name): string
{
    $name = basename($name);
    if (!preg_match('/^adatmentes-[0-9]{8}-[0-9]{6}-(auto|kezi|elotte)\.zip$/', $name)) throw new RuntimeException('Érvénytelen mentésnév.');
    $f = backups_dir() . '/' . $name;
    if (!is_file($f)) throw new RuntimeException('A mentés nem található.');
    return $f;
}

function data_backup_restore(string $name): void
{
    $f = data_backup_path($name);
    $zip = new ZipArchive();
    if ($zip->open($f) !== true) throw new RuntimeException('A mentés sérült.');
    $data = json_decode((string)$zip->getFromName('adatbazis.json'), true);
    if (!is_array($data) || !isset($data['bookings'], $data['users'])) throw new RuntimeException('A mentésben nincs érvényes adatbázis.');
    // Safety copy of the current state first
    $safety = data_backup_create('manual');
    @rename(backups_dir() . '/' . $safety, backups_dir() . '/' . str_replace('-kezi.zip', '-elotte.zip', $safety));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach (data_backup_tables() as $t) {
            $pdo->exec("DELETE FROM $t");
            foreach ($data[$t] ?? [] as $row) {
                $cols = array_keys($row);
                $st = $pdo->prepare("INSERT INTO $t (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')');
                $st->execute(array_values($row));
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw new RuntimeException('A visszaállítás nem sikerült, semmi nem változott: ' . $e->getMessage());
    }
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $n = (string)$zip->getNameIndex($i);
        if (preg_match('#^pdf/([A-Za-z0-9-]+\.pdf)$#', $n, $m)) @file_put_contents(DATA_DIR . '/pdf/' . $m[1], $zip->getFromIndex($i));
    }
    $zip->close();
    migrate();
}
