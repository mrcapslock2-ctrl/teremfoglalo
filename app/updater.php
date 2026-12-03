<?php
declare(strict_types=1);

/*
 * Site updates from the Főadmin screen: upload a .zip with the new version.
 * The current files are backed up first, config.php, data/ and backups/ are never touched,
 * then database migrations run. Any backup can be restored with one click.
 */

const UPDATE_PROTECTED = ['config.php', 'data/', 'backups/'];

function backups_dir(): string
{
    $d = ROOT . '/backups';
    if (!is_dir($d)) @mkdir($d, 0775, true);
    if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
    return $d;
}

function update_is_protected(string $rel): bool
{
    foreach (UPDATE_PROTECTED as $p) {
        if ($rel === rtrim($p, '/') || str_starts_with($rel, $p)) return true;
    }
    return false;
}

/** Returns [entries map rel => zip index, prefix, version] or throws. */
function update_inspect(ZipArchive $zip): array
{
    $names = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $n = (string)$zip->getNameIndex($i);
        if ($n === '' || str_contains($n, '..') || str_contains($n, '\\') || $n[0] === '/' || preg_match('/^[A-Za-z]:/', $n)) {
            throw new RuntimeException('A csomag érvénytelen elérési utat tartalmaz: ' . $n);
        }
        if (str_starts_with($n, '__MACOSX/') || str_ends_with($n, '.DS_Store')) continue;
        $names[$n] = $i;
    }
    $prefix = '';
    if (!isset($names['VERSION'])) {
        foreach ($names as $n => $_) {
            if (preg_match('#^([^/]+/)VERSION$#', $n, $m)) { $prefix = $m[1]; break; }
        }
        if ($prefix === '') throw new RuntimeException('A csomagban nincs VERSION fájl, ez nem Frakció frissítés.');
    }
    $entries = [];
    foreach ($names as $n => $i) {
        if ($prefix !== '' && !str_starts_with($n, $prefix)) continue;
        $rel = substr($n, strlen($prefix));
        if ($rel === '' || str_ends_with($rel, '/')) continue;
        $entries[$rel] = $i;
    }
    if (!isset($entries['index.php'])) throw new RuntimeException('A csomagból hiányzik az index.php.');
    if (!isset($entries['app/apps.php'])) throw new RuntimeException('Ez nem a Frakció oldal csomagja (talán a Teremfoglalóé?). A Frakció oldal nem frissült.');
    $version = trim((string)$zip->getFromIndex($entries['VERSION']));
    if (!preg_match('/^[0-9A-Za-z.\-_]{1,40}$/', $version)) throw new RuntimeException('Érvénytelen verziószám a VERSION fájlban.');
    return [$entries, $prefix, $version];
}

function update_backup(string $label): string
{
    $file = backups_dir() . '/backup-' . date('Ymd-His') . '-v' . preg_replace('/[^0-9A-Za-z.\-]/', '', $label) . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Nem sikerült biztonsági mentést készíteni.');
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(ROOT) + 1));
        if (update_is_protected($rel) || !$f->isFile()) continue;
        $zip->addFile($f->getPathname(), $rel);
    }
    $zip->close();
    return $file;
}

function update_extract(ZipArchive $zip, array $entries): int
{
    $n = 0;
    foreach ($entries as $rel => $i) {
        if (update_is_protected($rel)) continue;
        $dest = ROOT . '/' . $rel;
        $dir = dirname($dest);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) throw new RuntimeException('Nem írható mappa: ' . $rel);
        $data = $zip->getFromIndex($i);
        if ($data === false) throw new RuntimeException('Nem olvasható fájl a csomagban: ' . $rel);
        $tmp = $dest . '.tmp-' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $data) === false || !@rename($tmp, $dest)) {
            @unlink($tmp);
            throw new RuntimeException('Nem sikerült felülírni: ' . $rel . ' (fájljogosultság?)');
        }
        $n++;
    }
    if (function_exists('opcache_reset')) @opcache_reset();
    return $n;
}

/** Applies an uploaded zip. Returns a summary string. */
function update_apply(string $zipPath, string $origName, array $by, string $notes = ''): string
{
    if (!class_exists('ZipArchive')) throw new RuntimeException('A tárhelyen nincs ZIP támogatás (php-zip).');
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) throw new RuntimeException('A feltöltött fájl nem érvényes ZIP.');
    [$entries, , $version] = update_inspect($zip);
    $prev = APP_VERSION;
    $backup = update_backup($prev);
    try {
        $count = update_extract($zip, $entries);
    } catch (Throwable $e) {
        // Put the old files back if writing failed half-way
        $bz = new ZipArchive();
        if ($bz->open($backup) === true) {
            $all = [];
            for ($i = 0; $i < $bz->numFiles; $i++) $all[(string)$bz->getNameIndex($i)] = $i;
            update_extract($bz, $all);
            $bz->close();
        }
        throw $e;
    }
    $zip->close();
    migrate();
    insert('updates', [
        'version' => $version, 'prev_version' => $prev, 'filename' => mb_substr($origName, 0, 250),
        'backup_file' => basename($backup), 'uploaded_by' => $by['id'], 'notes' => $notes, 'created_at' => now(),
    ]);
    app_log("FRISSÍTÉS $prev → $version ($count fájl) – {$by['email']}");
    return "Frissítve: $prev → $version ($count fájl).";
}

function update_rollback(string $backupName, array $by): string
{
    $file = backups_dir() . '/' . basename($backupName);
    if (!preg_match('/^backup-[0-9A-Za-z.\-]+\.zip$/', basename($backupName)) || !is_file($file)) throw new RuntimeException('A mentés nem található.');
    $zip = new ZipArchive();
    if ($zip->open($file) !== true) throw new RuntimeException('A mentés sérült.');
    $all = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $n = (string)$zip->getNameIndex($i);
        if (str_contains($n, '..')) continue;
        $all[$n] = $i;
    }
    $prev = APP_VERSION;
    $restoredVersion = isset($all['VERSION']) ? trim((string)$zip->getFromIndex($all['VERSION'])) : '?';
    $safety = update_backup($prev);
    update_extract($zip, $all);
    $zip->close();
    migrate();
    insert('updates', [
        'version' => $restoredVersion, 'prev_version' => $prev, 'filename' => 'Visszaállítás: ' . basename($file),
        'backup_file' => basename($safety), 'uploaded_by' => $by['id'], 'notes' => 'Visszaállítás mentésből', 'created_at' => now(),
    ]);
    app_log("VISSZAÁLLÍTÁS $prev → $restoredVersion – {$by['email']}");
    return "Visszaállítva a(z) $restoredVersion verzióra.";
}

function update_backups_list(): array
{
    $out = [];
    foreach (glob(backups_dir() . '/backup-*.zip') ?: [] as $f) {
        $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
    }
    usort($out, fn($a, $b) => $b['time'] <=> $a['time']);
    return $out;
}

function update_delete_backup(string $name): void
{
    $name = basename($name);
    if (!preg_match('/^backup-[0-9A-Za-z.\-]+\.zip$/', $name)) throw new RuntimeException('Érvénytelen mentésnév.');
    $f = backups_dir() . '/' . $name;
    if (is_file($f) && !@unlink($f)) throw new RuntimeException('A mentés nem törölhető (fájljogosultság).');
}
