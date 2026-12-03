<form method="post" class="authcard">
  <?= csrf_field() ?>
  <div class="authcard-t"><?= $u['status'] === 'invited' ? 'Üdv a Frakció oldalon!' : 'Új jelszó beállítása' ?></div>
  <p class="muted small">Fiók: <b><?= e($u['email']) ?></b> · <?= e(ROLES[$u['role']] ?? '') ?></p>
  <label>Neved<input name="name" value="<?= e($u['name']) ?>" required autocomplete="name"></label>
  <label>Jelszó<input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
  <label>Jelszó még egyszer<input name="password2" type="password" required minlength="10" autocomplete="new-password"></label>
  <p class="muted small">Legalább 10 karakter, betű és szám is legyen benne.</p>
  <button class="btn primary block">Mentés és belépés</button>
</form>
