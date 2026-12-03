<?php
declare(strict_types=1);

const SCHEMA_VERSION = 6;

function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $c = $CONFIG['db'] ?? ['driver' => 'sqlite'];
    if (($c['driver'] ?? 'sqlite') === 'mysql') {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)($c['port'] ?? 3306), $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec("SET time_zone = '+00:00'");
    } else {
        $pdo = new PDO('sqlite:' . DATA_DIR . '/teremfoglalo.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
    }
    return $pdo;
}

function db_driver(): string
{
    global $CONFIG;
    return $CONFIG['db']['driver'] ?? 'sqlite';
}

function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}

function q1(string $sql, array $p = []): ?array
{
    $r = q($sql, $p)->fetch();
    return $r ?: null;
}

function qv(string $sql, array $p = [])
{
    $r = q($sql, $p)->fetchColumn();
    return $r === false ? null : $r;
}

function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int)db()->lastInsertId();
}

function update(string $table, array $data, string $where, array $wp = []): void
{
    $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($data)));
    q("UPDATE $table SET $set WHERE $where", array_merge(array_values($data), $wp));
}

function setting(string $key, ?string $default = null): ?string
{
    $cache = &$GLOBALS['__settings_cache'];
    if ($cache === null) {
        $cache = [];
        try {
            foreach (q('SELECT k, v FROM settings')->fetchAll() as $r) $cache[$r['k']] = $r['v'];
        } catch (Throwable $e) { }
    }
    return $cache[$key] ?? $default;
}

function set_setting(string $key, string $value): void
{
    if (qv('SELECT COUNT(*) FROM settings WHERE k = ?', [$key])) {
        q('UPDATE settings SET v = ? WHERE k = ?', [$value, $key]);
    } else {
        q('INSERT INTO settings (k, v) VALUES (?, ?)', [$key, $value]);
    }
    if (isset($GLOBALS['__settings_cache'])) $GLOBALS['__settings_cache'][$key] = $value;
}

/** Creates tables and runs migrations. Safe to run repeatedly (also after an update). */
function migrate(): void
{
    $my = db_driver() === 'mysql';
    $id = $my ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $engine = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $s = fn(int $n = 255) => "VARCHAR($n)";

    $tables = [
        "CREATE TABLE IF NOT EXISTS settings (k {$s(100)} PRIMARY KEY, v TEXT)$engine",
        "CREATE TABLE IF NOT EXISTS users (
            id $id,
            email {$s()} NOT NULL UNIQUE,
            password_hash {$s()} NULL,
            role {$s(20)} NOT NULL DEFAULT 'user',
            organizer {$s()} NOT NULL DEFAULT '',
            contact_name {$s()} NOT NULL DEFAULT '',
            phone {$s(50)} NOT NULL DEFAULT '',
            entry_name {$s()} NOT NULL DEFAULT '',
            status {$s(20)} NOT NULL DEFAULT 'invited',
            token {$s(100)} NULL,
            token_expires {$s(19)} NULL,
            created_by INT NULL,
            created_at {$s(19)} NOT NULL,
            last_login {$s(19)} NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS rooms (
            id $id,
            name {$s()} NOT NULL,
            code {$s(20)} NOT NULL DEFAULT '',
            color {$s(20)} NOT NULL DEFAULT '#14305C',
            pdf_option {$s(20)} NOT NULL DEFAULT '',
            approver_role {$s(20)} NOT NULL DEFAULT 'hv',
            sort INT NOT NULL DEFAULT 0,
            active INT NOT NULL DEFAULT 1
        )$engine",
        "CREATE TABLE IF NOT EXISTS bookings (
            id $id,
            ref {$s(30)} NOT NULL,
            room_id INT NOT NULL,
            user_id INT NOT NULL,
            title {$s()} NOT NULL,
            bdate {$s(10)} NOT NULL,
            start_time {$s(5)} NOT NULL,
            end_time {$s(5)} NOT NULL,
            headcount INT NOT NULL DEFAULT 0,
            organizer {$s()} NOT NULL DEFAULT '',
            contact_name {$s()} NOT NULL DEFAULT '',
            phone {$s(50)} NOT NULL DEFAULT '',
            email {$s()} NOT NULL DEFAULT '',
            entry_name {$s()} NOT NULL DEFAULT '',
            services {$s()} NOT NULL DEFAULT '',
            other_needs TEXT,
            status {$s(20)} NOT NULL DEFAULT 'pending',
            reject_reason TEXT,
            decided_by INT NULL,
            decided_at {$s(19)} NULL,
            created_at {$s(19)} NOT NULL,
            updated_at {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS booking_log (
            id $id,
            booking_id INT NOT NULL,
            user_id INT NULL,
            action {$s(50)} NOT NULL,
            detail TEXT,
            created_at {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS push_subs (
            id $id,
            user_id INT NOT NULL,
            endpoint TEXT NOT NULL,
            p256dh {$s()} NOT NULL,
            auth {$s(100)} NOT NULL,
            created_at {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS blackouts (
            id $id,
            room_id INT NULL,
            date_from {$s(10)} NOT NULL,
            date_to {$s(10)} NOT NULL,
            time_from {$s(5)} NULL,
            time_to {$s(5)} NULL,
            reason {$s()} NOT NULL DEFAULT '',
            show_on_display INT NOT NULL DEFAULT 1,
            created_by INT NULL,
            created_at {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS audit_log (
            id $id,
            user_id INT NULL,
            user_name {$s()} NOT NULL DEFAULT '',
            action {$s(60)} NOT NULL,
            detail TEXT,
            ip {$s(60)} NOT NULL DEFAULT '',
            created_at {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS push_messages (
            id $id,
            sender_id INT NULL,
            sender_name {$s()} NOT NULL DEFAULT '',
            title {$s()} NOT NULL,
            body TEXT,
            url {$s(500)} NOT NULL DEFAULT '',
            target {$s(500)} NOT NULL DEFAULT '',
            users_count INT NOT NULL DEFAULT 0,
            devices_count INT NOT NULL DEFAULT 0,
            delivered INT NOT NULL DEFAULT 0,
            emailed INT NOT NULL DEFAULT 0,
            created_at {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS updates (
            id $id,
            version {$s(50)} NOT NULL,
            prev_version {$s(50)} NOT NULL,
            filename {$s()} NOT NULL,
            backup_file {$s()} NOT NULL,
            uploaded_by INT NULL,
            notes TEXT,
            created_at {$s(19)} NOT NULL
        )$engine",
    ];
    foreach ($tables as $t) db()->exec($t);

    $current = (int)(qv("SELECT v FROM settings WHERE k = 'schema_version'") ?? 0);
    if ($current < 2) {
        try { db()->exec('ALTER TABLE users ADD COLUMN ics_token VARCHAR(64) NULL'); } catch (Throwable $e) { /* already there */ }
    }
    if ($current < 3) {
        foreach (['series_id VARCHAR(40) NULL', 'reminded_day INT NOT NULL DEFAULT 0', 'reminded_hour INT NOT NULL DEFAULT 0'] as $col) {
            try { db()->exec('ALTER TABLE bookings ADD COLUMN ' . $col); } catch (Throwable $e) { /* already there */ }
        }
    }
    if ($current < 4) {
        foreach (['fb_held INT NULL', 'fb_rating INT NULL', 'fb_issues VARCHAR(200) NULL', 'fb_comment TEXT NULL', 'fb_at VARCHAR(19) NULL', 'fb_asked INT NOT NULL DEFAULT 0', 'duty_sent INT NOT NULL DEFAULT 0'] as $col) {
            try { db()->exec('ALTER TABLE bookings ADD COLUMN ' . $col); } catch (Throwable $e) { /* already there */ }
        }
        // Do not ask for feedback on events that ended before this version
        try { q("UPDATE bookings SET fb_asked = 1 WHERE bdate < ?", [date('Y-m-d')]); } catch (Throwable $e) { }
    }
    if ($current < 5) {
        try { db()->exec('ALTER TABLE bookings ADD COLUMN archived INT NOT NULL DEFAULT 0'); } catch (Throwable $e) { /* already there */ }
    }
    if ($current < 6) {
        foreach (['hold_until VARCHAR(19) NULL', 'hold_warned INT NOT NULL DEFAULT 0'] as $col) {
            try { db()->exec('ALTER TABLE bookings ADD COLUMN ' . $col); } catch (Throwable $e) { /* already there */ }
        }
    }
    // Further migrations: if ($current < 7) { ... } – keep each step idempotent.
    if ($current < SCHEMA_VERSION) {
        set_setting('schema_version', (string)SCHEMA_VERSION);
    }
}

function seed_defaults(): void
{
    if (!qv('SELECT COUNT(*) FROM rooms')) {
        $rooms = [
            ['Konferenciaterem', 'K', '#14305C', '', 'hv'],
            ['374 – Könyvtár', '374', '#C2570C', '374', 'hv'],
            ['661 – Sajtóterem', '661', '#0E7A66', '661', 'sajto'],
            ['742 – Stúdió', '742', '#6B3FB0', '', 'sajto'],
        ];
        foreach ($rooms as $i => $r) {
            insert('rooms', ['name' => $r[0], 'code' => $r[1], 'color' => $r[2], 'pdf_option' => $r[3], 'approver_role' => $r[4], 'sort' => $i, 'active' => 1]);
        }
    }
    if (setting('min_workdays') === null) set_setting('min_workdays', '5');
    if (setting('block_holidays') === null) set_setting('block_holidays', '1');
}
