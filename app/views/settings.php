<?php require __DIR__ . '/_tabs.php'; ?>
<?php
$s = fn($k, $d = '') => e(setting($k, $d));
$modeLabel = ['google' => 'Google fiók: ' . setting('google_email', ''), 'gmail' => 'Gmail alkalmazásjelszó: ' . setting('gmail_user', ''), 'smtp' => 'Saját levelezőszerver: ' . setting('smtp_host', ''), 'php' => 'A szerver beépített levélküldése (nem megbízható)'][mail_mode()];
?>
<div class="pagehead"><div><h1>Beállítások</h1><p class="muted">Csak a főadmin látja.</p></div></div>

<form method="post" class="card stack">
  <?= csrf_field() ?><input type="hidden" name="action" value="general">
  <h2>Hová menjen a kitöltött bejelentő (PDF)?</h2>
  <p class="muted small">Termenként a jóváhagyó csoport címére megy. Több címet vesszővel válassz el. Ha üresen hagyod, a lent összekapcsolt Google postafiókba érkezik.</p>
  <div class="grid2">
    <label>Hivatalvezetés e-mail címe(i)<input name="notify_emails_hv" value="<?= $s('notify_emails_hv') ?>" placeholder="titkarsag@pelda.hu"></label>
    <label>Sajtóosztály e-mail címe(i)<input name="notify_emails_sajto" value="<?= $s('notify_emails_sajto') ?>" placeholder="sajto@pelda.hu"></label>
  </div>
  <div class="grid2">
    <label>Hány munkanappal előtte kérjük a bejelentőt (tájékoztató)<input type="number" name="min_workdays" min="0" max="30" value="<?= $s('min_workdays', '5') ?>"></label>
    <label>Kapcsolattartó cím a push szolgáltatók felé<input name="vapid_subject" value="<?= $s('vapid_subject') ?>" placeholder="mailto:it@pelda.hu"></label>
  </div>
  <div class="row"><button class="btn primary">Mentés</button></div>
</form>

<section class="card stack">
  <div class="row between">
    <h2>Levélküldés</h2>
    <span class="badge <?= mail_mode() === 'php' ? 'st-pending' : 'st-ok' ?>">Jelenleg: <?= e($modeLabel) ?></span>
  </div>

  <?php if (google_connected()): ?>
    <div class="gbox ok">
      <span class="gicon" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#155C3B" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg></span>
      <div><strong>A levelek innen mennek, és ide jönnek: <?= e(setting('google_email', '')) ?></strong>
      <div class="muted small">A válaszok és – ha lent nincs más cím megadva – a bejelentők is ebbe a postafiókba érkeznek.</div></div>
    </div>
    <div class="row wr">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="test_mail"><button class="btn primary">Teszt levél küldése</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="google_connect"><button class="btn">Másik Google fiók</button></form>
      <form method="post" onsubmit="return confirm('Leválasztod a Google fiókot?')"><?= csrf_field() ?><input type="hidden" name="action" value="google_disconnect"><button class="btn danger">Leválasztás</button></form>
    </div>
  <?php elseif (google_configured()): ?>
    <form method="post" class="gbox">
      <?= csrf_field() ?><input type="hidden" name="action" value="google_connect">
      <div><strong>Lépj be azzal a Google fiókkal, amelyikről a levelek menjenek.</strong>
      <div class="muted small">Utána a levelek onnan mennek, és a válaszok oda jönnek. Jelszót nem kell megadni.</div></div>
      <button class="btn primary big gbtn"><?= google_logo() ?> Belépés Google fiókkal</button>
    </form>
  <?php else: ?>
    <form method="post" enctype="multipart/form-data" class="gbox">
      <?= csrf_field() ?><input type="hidden" name="action" value="google_json">
      <div><strong>Levélküldés Google fiókkal</strong>
      <div class="muted small">Töltsd fel a Google-tól kapott kapcsolati fájlt (<span class="mono">client_secret_….json</span>), utána belépsz a Google fiókoddal, és kész.</div>
      <input type="file" name="client_json" accept=".json,application/json" required class="mt-s"></div>
      <button class="btn primary big gbtn"><?= google_logo() ?> Belépés Google fiókkal</button>
    </form>
    <details class="small">
      <summary>Honnan van a kapcsolati fájl?</summary>
      <ol>
        <li><a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener">console.cloud.google.com</a> – új projekt „Teremfoglaló” néven.</li>
        <li>A <a href="https://console.cloud.google.com/apis/library/gmail.googleapis.com" target="_blank" rel="noopener">Gmail API</a> bekapcsolása.</li>
        <li><a href="https://console.cloud.google.com/auth/overview" target="_blank" rel="noopener">Google Auth Platform</a>: típus External, majd Audience › Publish app.</li>
        <li><a href="https://console.cloud.google.com/auth/clients/create" target="_blank" rel="noopener">Create client</a> › Web application, átirányítási cím: <span class="mono"><?= e(google_redirect_uri()) ?></span> › a kész kliensnél „Download JSON”.</li>
      </ol>
    </details>
  <?php endif; ?>

  <details class="small" <?= in_array(mail_mode(), ['gmail', 'smtp'], true) ? 'open' : '' ?>>
    <summary>Más levelezési mód (Gmail alkalmazásjelszó vagy saját szerver)</summary>
    <form method="post" class="stack mt-s">
      <?= csrf_field() ?><input type="hidden" name="action" value="mail">
      <label>Mód<select name="mail_mode" id="mm-select">
        <option value="gmail" <?= mail_mode() === 'gmail' ? 'selected' : '' ?>>Gmail alkalmazásjelszóval</option>
        <option value="smtp" <?= mail_mode() === 'smtp' ? 'selected' : '' ?>>Saját levelezőszerver (SMTP)</option>
      </select></label>
      <div class="grid2" data-mm="gmail">
        <label>Gmail cím<input type="email" name="gmail_user" value="<?= $s('gmail_user') ?>" placeholder="valaki@gmail.com"></label>
        <label>Alkalmazásjelszó (<a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">létrehozás</a>)<input type="password" name="gmail_app_password" placeholder="<?= setting('gmail_app_password') ? '•••••• (változatlan)' : 'xxxx xxxx xxxx xxxx' ?>" autocomplete="new-password"></label>
      </div>
      <div class="grid2" data-mm="smtp" hidden>
        <label>Feladó címe<input type="email" name="mail_from" value="<?= $s('mail_from') ?>"></label>
        <label>SMTP szerver<input name="smtp_host" value="<?= $s('smtp_host') ?>" placeholder="mail.pelda.hu"></label>
        <label>Port<input name="smtp_port" value="<?= $s('smtp_port', '465') ?>"></label>
        <label>Titkosítás<select name="smtp_secure"><?php foreach (['ssl' => 'SSL (465)', 'tls' => 'TLS / STARTTLS (587)', 'none' => 'Nincs'] as $k => $l): ?><option value="<?= $k ?>" <?= setting('smtp_secure', 'ssl') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
        <label>Felhasználó<input name="smtp_user" value="<?= $s('smtp_user') ?>" autocomplete="off"></label>
        <label>Jelszó<input type="password" name="smtp_pass" placeholder="<?= setting('smtp_pass') ? '•••••• (változatlan)' : '' ?>" autocomplete="new-password"></label>
      </div>
      <label>Feladó neve<input name="mail_from_name" value="<?= $s('mail_from_name', 'Teremfoglaló') ?>"></label>
      <div class="row wr"><button class="btn primary">Mentés</button></div>
    </form>
    <?php if (in_array(mail_mode(), ['gmail', 'smtp'], true)): ?>
      <form method="post" class="mt-s"><?= csrf_field() ?><input type="hidden" name="action" value="test_mail"><button class="btn">Teszt levél küldése</button></form>
    <?php endif; ?>
  </details>
</section>
<script>
(function () {
  var sel = document.getElementById('mm-select');
  if (!sel) return;
  function upd() { document.querySelectorAll('[data-mm]').forEach(function (d) { d.hidden = d.getAttribute('data-mm') !== sel.value; }); }
  sel.addEventListener('change', upd); upd();
})();
</script>
