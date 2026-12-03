<?php
declare(strict_types=1);

const SCHEMA_VERSION = 1;

function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $c = $CONFIG['db'] ?? ['driver' => 'sqlite'];
    if (($c['driver'] ?? 'sqlite') === 'mysql') {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)($c['port'] ?? 3306), $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    } else {
        $pdo = new PDO('sqlite:' . DATA_DIR . '/frakcio.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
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
    q('INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($data));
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
    if ((int)qv('SELECT COUNT(*) FROM settings WHERE k = ?', [$key]) > 0) {
        q('UPDATE settings SET v = ? WHERE k = ?', [$value, $key]);
    } else {
        q('INSERT INTO settings (k, v) VALUES (?, ?)', [$key, $value]);
    }
    if (isset($GLOBALS['__settings_cache'])) $GLOBALS['__settings_cache'][$key] = $value;
}

function installed(): bool
{
    try {
        return (int)qv("SELECT COUNT(*) FROM users WHERE role = 'foadmin'") > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/** Creates tables. Safe to run repeatedly (also after an update). */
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
            name {$s()} NOT NULL DEFAULT '',
            password_hash {$s()} NULL,
            role {$s(20)} NOT NULL DEFAULT 'munkatars',
            status {$s(20)} NOT NULL DEFAULT 'invited',
            token {$s(100)} NULL,
            token_expires {$s(19)} NULL,
            quiet INT NOT NULL DEFAULT 1,
            created_at {$s(19)} NOT NULL,
            last_login {$s(19)} NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS remember (
            id $id, user_id INT NOT NULL, selector {$s(40)} NOT NULL, hash {$s(100)} NOT NULL, expires {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS apps (
            id $id,
            akey {$s(40)} NOT NULL UNIQUE,
            name {$s(100)} NOT NULL,
            tab_label {$s(30)} NOT NULL DEFAULT '',
            description {$s()} NOT NULL DEFAULT '',
            url {$s()} NOT NULL DEFAULT '',
            icon {$s(20)} NOT NULL DEFAULT 'grid',
            color {$s(20)} NOT NULL DEFAULT '#F28C28',
            open_mode {$s(10)} NOT NULL DEFAULT 'frame',
            sort INT NOT NULL DEFAULT 0,
            active INT NOT NULL DEFAULT 1
        )$engine",
        "CREATE TABLE IF NOT EXISTS role_apps (role {$s(20)} NOT NULL, app_id INT NOT NULL, PRIMARY KEY (role, app_id))$engine",
        "CREATE TABLE IF NOT EXISTS user_apps (user_id INT NOT NULL, app_id INT NOT NULL, allowed INT NOT NULL, PRIMARY KEY (user_id, app_id))$engine",
        "CREATE TABLE IF NOT EXISTS notif_prefs (user_id INT NOT NULL, app_id INT NOT NULL, enabled INT NOT NULL, PRIMARY KEY (user_id, app_id))$engine",
        "CREATE TABLE IF NOT EXISTS push_subs (
            id $id, user_id INT NOT NULL, endpoint TEXT NOT NULL, p256dh {$s()} NOT NULL, auth {$s(100)} NOT NULL,
            ua {$s()} NOT NULL DEFAULT '', created_at {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS messages (
            id $id, sender_id INT NULL, sender_label {$s(100)} NOT NULL DEFAULT '', app_id INT NULL,
            title {$s()} NOT NULL, body TEXT, link {$s()} NOT NULL DEFAULT '', target {$s()} NOT NULL DEFAULT '',
            recipients INT NOT NULL DEFAULT 0, devices INT NOT NULL DEFAULT 0, delivered INT NOT NULL DEFAULT 0,
            created_at {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS audit (
            id $id, user_id INT NULL, action {$s(40)} NOT NULL, detail {$s()} NOT NULL DEFAULT '', ip {$s(60)} NOT NULL DEFAULT '', created_at {$s(19)} NOT NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS updates (
            id $id, version {$s(40)} NOT NULL, prev_version {$s(40)} NOT NULL, filename {$s()} NOT NULL,
            backup_file {$s()} NOT NULL, uploaded_by INT NULL, notes TEXT, created_at {$s(19)} NOT NULL
        )$engine",
    ];
    foreach ($tables as $sql) db()->exec($sql);

    if ((int)qv('SELECT COUNT(*) FROM apps') === 0) seed_apps();
    set_setting('schema_version', (string)SCHEMA_VERSION);
}

function seed_apps(): void
{
    $apps = [
        ['termek', 'Teremfoglaló', 'Termek', 'Tárgyalók foglalása, rendezvénybejelentő és jóváhagyás', 'https://teremfoglalo.mpszotar.hu', 'cal', '#F28C28', 'frame'],
        ['kozlemenyek', 'Közleménytár', 'Közlemények', 'Sajtóközlemények keresése, archívum és megosztás', 'https://kozlemenytar.mpszotar.hu', 'meg', '#14A37F', 'frame'],
        ['hirek', 'Azbeszthírek', 'Hírek', 'Hírfigyelés és összefoglalók az azbeszt témában', 'https://azbeszthirek.mpszotar.hu', 'news', '#3B6CF0', 'frame'],
        ['kereso', 'Magyar Péter kereső', 'Kereső', 'Keresés Magyar Péter nyilatkozataiban és megszólalásaiban', 'http://keress.mpszotar.hu:8080', 'srch', '#8B5CF6', 'tab'],
    ];
    $roleDefault = [
        'termek' => ['foadmin', 'admin', 'hv', 'sajto', 'munkatars'],
        'kozlemenyek' => ['foadmin', 'admin', 'hv', 'sajto', 'munkatars'],
        'hirek' => ['foadmin', 'admin', 'hv', 'sajto', 'munkatars'],
        'kereso' => ['foadmin', 'admin', 'hv', 'sajto'],
    ];
    foreach ($apps as $i => [$k, $n, $t, $d, $u, $ic, $c, $m]) {
        $aid = insert('apps', ['akey' => $k, 'name' => $n, 'tab_label' => $t, 'description' => $d, 'url' => $u, 'icon' => $ic, 'color' => $c, 'open_mode' => $m, 'sort' => $i + 1, 'active' => 1]);
        foreach ($roleDefault[$k] as $r) insert('role_apps', ['role' => $r, 'app_id' => $aid]);
    }
}
