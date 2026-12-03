<?php $s = fn($k, $d = '') => e(setting($k, $d)); ?>
<div class="pagehead"><div><h1>Beállítások</h1><p class="muted">Csak a főadmin látja.</p></div></div>
<form method="post" class="stack">
  <?= csrf_field() ?>
  <section class="card stack">
    <h2>Hová menjen a kitöltött bejelentő (PDF)?</h2>
    <p class="muted small">Termenként a jóváhagyó csoport címére megy. Több címet vesszővel válassz el.</p>
    <div class="grid2">
      <label>Hivatalvezetés e-mail címe(i)<input name="notify_emails_hv" value="<?= $s('notify_emails_hv') ?>" placeholder="titkarsag@pelda.hu"></label>
      <label>Sajtóosztály e-mail címe(i)<input name="notify_emails_sajto" value="<?= $s('notify_emails_sajto') ?>" placeholder="sajto@pelda.hu"></label>
    </div>
    <label>Hány munkanappal előtte kérjük a bejelentőt (csak tájékoztató)<input type="number" name="min_workdays" min="0" max="30" value="<?= $s('min_workdays', '5') ?>"></label>
  </section>
  <section class="card stack">
    <h2>Levélküldés</h2>
    <p class="muted small">Rackforesten a cPanelben létrehozott postafiók SMTP adatait add meg (általában mail.domain.hu, 465 SSL vagy 587 TLS). Ha az SMTP szerver üres, a PHP beépített levélküldését használjuk.</p>
    <div class="grid2">
      <label>Feladó címe<input type="email" name="mail_from" value="<?= $s('mail_from') ?>" placeholder="teremfoglalo@pelda.hu"></label>
      <label>Feladó neve<input name="mail_from_name" value="<?= $s('mail_from_name', 'Teremfoglaló') ?>"></label>
      <label>SMTP szerver<input name="smtp_host" value="<?= $s('smtp_host') ?>" placeholder="mail.pelda.hu"></label>
      <label>Port<input name="smtp_port" value="<?= $s('smtp_port', '465') ?>"></label>
      <label>Titkosítás<select name="smtp_secure"><?php foreach (['ssl' => 'SSL (465)', 'tls' => 'TLS / STARTTLS (587)', 'none' => 'Nincs'] as $k => $l): ?><option value="<?= $k ?>" <?= setting('smtp_secure', 'ssl') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
      <label>SMTP felhasználó<input name="smtp_user" value="<?= $s('smtp_user') ?>" autocomplete="off"></label>
      <label>SMTP jelszó<input type="password" name="smtp_pass" placeholder="<?= setting('smtp_pass') ? '•••••• (változatlan)' : '' ?>" autocomplete="new-password"></label>
    </div>
  </section>
  <section class="card stack">
    <h2>Push értesítések</h2>
    <label>Kapcsolattartó cím a push szolgáltatók felé<input name="vapid_subject" value="<?= $s('vapid_subject') ?>" placeholder="mailto:it@pelda.hu"></label>
    <p class="muted small">A titkosító kulcsokat a rendszer magától létrehozza. A push csak HTTPS-en működik.</p>
  </section>
  <div class="row"><button class="btn primary big">Mentés</button></div>
</form>
<form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="action" value="test_mail"><button class="btn">Teszt levél küldése magamnak</button></form>
