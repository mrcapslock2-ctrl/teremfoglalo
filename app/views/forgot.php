<div class="narrow">
  <form method="post" class="card stack">
    <?= csrf_field() ?>
    <h1>Elfelejtett jelszó</h1>
    <?php if ($sent): ?>
      <div class="alert ok">Ha ezzel a címmel van fiók, elküldtük a jelszó-beállító linket.</div>
    <?php else: ?>
      <label>E-mail cím<input type="email" name="email" required></label>
      <button class="btn primary big">Link küldése</button>
    <?php endif; ?>
    <a class="small" href="<?= e(url('login')) ?>">Vissza a belépéshez</a>
  </form>
</div>
