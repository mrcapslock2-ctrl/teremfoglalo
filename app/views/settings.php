<?php
$s = fn($k, $d = '') => e(setting($k, $d));
$mode = mail_mode();
if (setting('mail_mode', '') === 'google' && !google_connected()) $mode = 'google';
$modeLabel = ['google' => 'Google fiók: ' . setting('google_email', ''), 'gmail' => 'Gmail alkalmazásjelszó: ' . setting('gmail_user', ''), 'smtp' => 'Saját levelezőszerver: ' . setting('smtp_host', ''), 'php' => 'A szerver beépített levélküldése (nem megbízható)'][mail_mode()];
?>
<div class="pagehead"><div><h1>Beállítások</h1><p class="muted">Csak a főadmin látja.</p></div></div>

<form method="post" class="card stack">
  <?= csrf_field() ?><input type="hidden" name="action" value="general">
  <h2>Hová menjen a kitöltött bejelentő (PDF)?</h2>
  <p class="muted small">Termenként a jóváhagyó csoport címére megy. Több címet vesszővel válassz el.</p>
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

  <div class="mailopts">
    <label class="choice block"><input type="radio" name="mm" value="google" <?= $mode === 'google' ? 'checked' : '' ?> data-show="m-google"><span><strong>Google fiókkal</strong> <span class="badge st-info">ajánlott</span><br><span class="muted small">Belépsz a Google fiókoddal, és a levelek arról a Gmail címről mennek. Jelszót nem kell megadni.</span></span></label>
    <label class="choice block"><input type="radio" name="mm" value="gmail" <?= $mode === 'gmail' ? 'checked' : '' ?> data-show="m-gmail"><span><strong>Gmail alkalmazásjelszóval</strong><br><span class="muted small">Gmail cím + egy 16 betűs alkalmazásjelszó. Gyors, ha a fiókodon be van kapcsolva a kétlépcsős azonosítás.</span></span></label>
    <label class="choice block"><input type="radio" name="mm" value="smtp" <?= $mode === 'smtp' ? 'checked' : '' ?> data-show="m-smtp"><span><strong>Saját levelezőszerver (SMTP)</strong><br><span class="muted small">Céges postafiók szerveradatokkal.</span></span></label>
  </div>

  <!-- Google -->
  <div id="m-google" class="mailpane stack" <?= $mode === 'google' ? '' : 'hidden' ?>>
    <?php if (google_connected()): ?>
      <div class="alert ok">Összekapcsolva: <strong><?= e(setting('google_email', '')) ?></strong>. A levelek erről a címről mennek.</div>
      <div class="row wr">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="test_mail"><button class="btn primary">Teszt levél küldése magamnak</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="google_connect"><button class="btn">Másik Google fiók</button></form>
        <form method="post" onsubmit="return confirm('Leválasztod a Google fiókot?')"><?= csrf_field() ?><input type="hidden" name="action" value="google_disconnect"><button class="btn danger">Leválasztás</button></form>
      </div>
    <?php else: ?>
      <form method="post" class="stack">
        <?= csrf_field() ?><input type="hidden" name="action" value="google_connect">
        <?php if (!google_configured()): ?>
          <div class="box small">
            <strong>Egyszeri előkészítés a Google-nál (kb. 5 perc)</strong>
            <ol>
              <li>Nyisd meg: <a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener">console.cloud.google.com</a>, és hozz létre egy projektet „Teremfoglaló” néven.</li>
              <li>Kapcsold be a <a href="https://console.cloud.google.com/apis/library/gmail.googleapis.com" target="_blank" rel="noopener">Gmail API</a>-t (Engedélyezés gomb).</li>
              <li><a href="https://console.cloud.google.com/auth/overview" target="_blank" rel="noopener">Google Auth Platform</a>: alkalmazás neve „Teremfoglaló”, típus <em>External</em>. A <em>Audience</em> résznél kattints a <em>Publish app</em> gombra (különben 7 naponta újra kell kapcsolni).</li>
              <li><a href="https://console.cloud.google.com/auth/clients/create" target="_blank" rel="noopener">Clients › Create client</a>: típus <em>Web application</em>, az <em>Authorized redirect URIs</em> mezőbe ezt másold be:<br><input class="ro mono" readonly value="<?= e(google_redirect_uri()) ?>" onclick="this.select()"></li>
              <li>A kapott <em>Client ID</em>-t és <em>Client secret</em>-et másold be ide:</li>
            </ol>
          </div>
          <div class="grid2">
            <label>Client ID<input name="google_client_id" required autocomplete="off" placeholder="…apps.googleusercontent.com"></label>
            <label>Client secret<input type="password" name="google_client_secret" required autocomplete="off"></label>
          </div>
        <?php else: ?>
          <p class="small muted">A Google alkalmazás be van állítva. <a href="#" onclick="document.getElementById('gkeys').hidden=false;return false">Kulcsok módosítása</a></p>
          <div class="grid2" id="gkeys" hidden>
            <label>Client ID<input name="google_client_id" value="<?= $s('google_client_id') ?>" autocomplete="off"></label>
            <label>Client secret<input type="password" name="google_client_secret" placeholder="•••••• (változatlan)" autocomplete="off"></label>
          </div>
        <?php endif; ?>
        <div><button class="btn primary big"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#0F2342" d="M21.6 12.2c0-.7-.1-1.4-.2-2H12v3.8h5.4a4.6 4.6 0 01-2 3v2.5h3.2c1.9-1.7 3-4.3 3-7.3z"/><path fill="#0F2342" d="M12 22c2.7 0 5-.9 6.6-2.4l-3.2-2.5c-.9.6-2 1-3.4 1-2.6 0-4.8-1.8-5.6-4.1H3.1v2.6A10 10 0 0012 22z"/><path fill="#0F2342" d="M6.4 14c-.2-.6-.3-1.3-.3-2s.1-1.4.3-2V7.4H3.1a10 10 0 000 9.2L6.4 14z"/><path fill="#0F2342" d="M12 5.9c1.5 0 2.8.5 3.8 1.5l2.8-2.8A10 10 0 003.1 7.4L6.4 10c.8-2.3 3-4.1 5.6-4.1z"/></svg> Összekapcsolás Google fiókkal</button></div>
        <p class="muted small">A Teremfoglaló csak levelet küldhet a fiókodról, a leveleidet nem látja.</p>
      </form>
    <?php endif; ?>
  </div>

  <!-- Gmail app password / SMTP -->
  <form method="post" class="stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="mail"><input type="hidden" name="mail_mode" id="mail_mode" value="<?= e($mode) ?>">
    <div id="m-gmail" class="mailpane stack" <?= $mode === 'gmail' ? '' : 'hidden' ?>>
      <div class="box small">
        <strong>Alkalmazásjelszó létrehozása</strong>
        <ol>
          <li>A Google fiókodon legyen bekapcsolva a kétlépcsős azonosítás.</li>
          <li>Nyisd meg: <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a>, név: „Teremfoglaló”, majd Létrehozás.</li>
          <li>A kapott 16 betűs jelszót másold be ide.</li>
        </ol>
      </div>
      <div class="grid2">
        <label>Gmail cím<input type="email" name="gmail_user" value="<?= $s('gmail_user') ?>" placeholder="valaki@gmail.com"></label>
        <label>Alkalmazásjelszó<input type="password" name="gmail_app_password" placeholder="<?= setting('gmail_app_password') ? '•••••• (változatlan)' : 'xxxx xxxx xxxx xxxx' ?>" autocomplete="new-password"></label>
      </div>
    </div>
    <div id="m-smtp" class="mailpane stack" <?= $mode === 'smtp' ? '' : 'hidden' ?>>
      <div class="grid2">
        <label>Feladó címe<input type="email" name="mail_from" value="<?= $s('mail_from') ?>" placeholder="teremfoglalo@pelda.hu"></label>
        <label>SMTP szerver<input name="smtp_host" value="<?= $s('smtp_host') ?>" placeholder="mail.pelda.hu"></label>
        <label>Port<input name="smtp_port" value="<?= $s('smtp_port', '465') ?>"></label>
        <label>Titkosítás<select name="smtp_secure"><?php foreach (['ssl' => 'SSL (465)', 'tls' => 'TLS / STARTTLS (587)', 'none' => 'Nincs'] as $k => $l): ?><option value="<?= $k ?>" <?= setting('smtp_secure', 'ssl') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
        <label>Felhasználó<input name="smtp_user" value="<?= $s('smtp_user') ?>" autocomplete="off"></label>
        <label>Jelszó<input type="password" name="smtp_pass" placeholder="<?= setting('smtp_pass') ? '•••••• (változatlan)' : '' ?>" autocomplete="new-password"></label>
      </div>
    </div>
    <div class="grid2"><label>Feladó neve (minden módnál)<input name="mail_from_name" value="<?= $s('mail_from_name', 'Teremfoglaló') ?>"></label></div>
    <div class="row wr" id="mail-save" <?= $mode === 'google' ? 'hidden' : '' ?>>
      <button class="btn primary">Mentés</button>
    </div>
  </form>
  <?php if (mail_mode() !== 'google'): ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="test_mail"><button class="btn">Teszt levél küldése magamnak</button></form>
  <?php endif; ?>
</section>
<script>
document.querySelectorAll('input[name=mm]').forEach(function (r) {
  r.addEventListener('change', function () {
    document.querySelectorAll('.mailpane').forEach(function (p) { p.hidden = p.id !== r.getAttribute('data-show'); });
    document.getElementById('mail_mode').value = r.value;
    document.getElementById('mail-save').hidden = r.value === 'google';
  });
});
</script>
