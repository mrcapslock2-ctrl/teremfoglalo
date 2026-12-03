<div class="narrow">
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <h1><?= $isReset ? 'Új jelszó beállítása' : 'Meghívó elfogadása' ?></h1>
    <p class="muted"><?= $isReset ? 'Ellenőrizd az adataidat, és adj meg új jelszót.' : 'Az adminisztrátor létrehozta a fiókodat. Add meg az adataidat – ezekkel töltjük ki a rendezvénybejelentőt –, majd állítsd be a jelszavad.' ?></p>
    <?php foreach ($errors as $er): ?><div class="alert bad"><?= e($er) ?></div><?php endforeach; ?>
    <section class="card stack">
      <h2>A rendezvénybejelentőhöz</h2>
      <label>A rendezvény szervezője *<input name="organizer" required value="<?= e($u['organizer']) ?>"></label>
      <div class="grid2">
        <label>Kapcsolattartó neve *<input name="contact_name" required value="<?= e($u['contact_name']) ?>"></label>
        <label>Telefonszám *<input type="tel" name="phone" required value="<?= e($u['phone']) ?>"></label>
      </div>
      <label>E-mail cím<input value="<?= e($u['email']) ?>" readonly class="ro"></label>
      <label>A beléptetést intéző neve *<input name="entry_name" required value="<?= e($u['entry_name'] ?: $u['contact_name']) ?>"></label>
    </section>
    <section class="card stack">
      <h2>Jelszó beállítása</h2>
      <div class="grid2">
        <label>Jelszó (min. 8 karakter) *<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Jelszó újra *<input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
      </div>
    </section>
    <button class="btn primary big">Fiók aktiválása</button>
  </form>
</div>
