<?php
declare(strict_types=1);

/** First-run installer: writes config.php, creates the tables and the Főadmin account. */

$errors = [];
$v = fn(string $k, string $d = '') => e(post($k, $d));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    check_csrf();
    $hasConfig = $GLOBALS['CONFIG'] !== null;
    $driver = post('driver') === 'mysql' ? 'mysql' : 'sqlite';
    $dbc = ['driver' => $driver];
    if ($driver === 'mysql') {
        $dbc += ['host' => post('host', 'localhost'), 'port' => (int)post('port', '3306'), 'name' => post('name'), 'user' => post('user'), 'pass' => $_POST['pass'] ?? ''];
    }
    if ($hasConfig) $dbc = $GLOBALS['CONFIG']['db'];
    $email = mb_strtolower(post('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Adj meg érvényes e-mail címet.';
    if (post('contact_name') === '') $errors[] = 'Add meg a neved.';
    if (mb_strlen(post('password')) < 8) $errors[] = 'A jelszó legalább 8 karakter legyen.';
    if (!$hasConfig && !is_writable(ROOT)) $errors[] = 'A webapp mappája nem írható, így a config.php nem hozható létre. Állíts be írási jogot (755/775).';
    if (!$errors) {
        if (!$hasConfig) $GLOBALS['CONFIG'] = ['db' => $dbc, 'base_url' => post('base_url')];
        try {
            migrate();
            seed_defaults();
            if (!qv("SELECT COUNT(*) FROM users WHERE role = 'superadmin'")) {
                insert('users', [
                    'email' => $email, 'password_hash' => password_hash(post('password'), PASSWORD_DEFAULT), 'role' => 'superadmin',
                    'organizer' => post('organizer'), 'contact_name' => post('contact_name'), 'phone' => post('phone'), 'entry_name' => post('contact_name'),
                    'status' => 'active', 'created_at' => now(),
                ]);
            }
            if (!$hasConfig) {
                $cfg = "<?php\n// Teremfoglaló beállítások – a frissítések ezt a fájlt nem írják felül.\nreturn " . var_export($GLOBALS['CONFIG'], true) . ";\n";
                if (file_put_contents(ROOT . '/config.php', $cfg) === false) throw new RuntimeException('A config.php nem írható.');
                @chmod(ROOT . '/config.php', 0640);
            }
            $u = q1('SELECT * FROM users WHERE email = ?', [$email]);
            if ($u) login_user($u);
            flash('A telepítés kész. Állítsd be a levelezést és az értesítési címeket.');
            redirect(url('settings'));
        } catch (Throwable $e) {
            $errors[] = 'Adatbázis hiba: ' . $e->getMessage();
        }
    }
}
$pageTitle = 'Telepítés';
ob_start(); ?>
<div class="narrow">
  <h1>Teremfoglaló telepítése</h1>
  <p class="muted">Egyszer kell kitölteni. Utána ezt az oldalt senki nem éri el.</p>
  <?php foreach ($errors as $er): ?><div class="alert bad"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <?php if ($GLOBALS['CONFIG'] === null): ?>
    <section class="card stack">
      <h2>Adatbázis</h2>
      <label class="radio"><input type="radio" name="driver" value="mysql" <?= post('driver', 'mysql') === 'mysql' ? 'checked' : '' ?>> MySQL / MariaDB (Rackforest cPanelben létrehozott adatbázis)</label>
      <label class="radio"><input type="radio" name="driver" value="sqlite" <?= post('driver') === 'sqlite' ? 'checked' : '' ?>> SQLite (nem kell külön adatbázis, a data/ mappában tárolja)</label>
      <div class="grid2">
        <label>Szerver<input name="host" value="<?= $v('host', 'localhost') ?>"></label>
        <label>Port<input name="port" value="<?= $v('port', '3306') ?>"></label>
        <label>Adatbázis neve<input name="name" value="<?= $v('name') ?>"></label>
        <label>Felhasználó<input name="user" value="<?= $v('user') ?>"></label>
        <label>Jelszó<input type="password" name="pass"></label>
        <label>Webcím (nem kötelező)<input name="base_url" placeholder="https://terem.pelda.hu" value="<?= $v('base_url') ?>"></label>
      </div>
    </section>
    <?php endif; ?>
    <section class="card stack">
      <h2>Főadmin fiók</h2>
      <div class="grid2">
        <label>Neved *<input name="contact_name" required value="<?= $v('contact_name') ?>"></label>
        <label>E-mail *<input type="email" name="email" required value="<?= $v('email') ?>"></label>
        <label>Telefon<input name="phone" value="<?= $v('phone') ?>"></label>
        <label>Szervező<input name="organizer" value="<?= $v('organizer') ?>"></label>
        <label>Jelszó (min. 8 karakter) *<input type="password" name="password" required minlength="8"></label>
      </div>
    </section>
    <button class="btn primary big">Telepítés</button>
  </form>
</div>
<?php
$content = ob_get_clean();
require APP_DIR . '/views/layout.php';
