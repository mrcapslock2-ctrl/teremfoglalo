<form method="post" class="authcard">
  <?= csrf_field() ?>
  <div class="authcard-t">Első indítás</div>
  <p class="muted small">Hozd létre az első Főadmin fiókot. Ő tud majd mindenkit meghívni és beállítani, ki mit lát.</p>
  <label>Név<input name="name" required autocomplete="name"></label>
  <label>E-mail cím<input name="email" type="email" required autocomplete="email"></label>
  <label>Jelszó<input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
  <label>Jelszó még egyszer<input name="password2" type="password" required minlength="10" autocomplete="new-password"></label>
  <p class="muted small">Legalább 10 karakter, betű és szám is legyen benne.</p>
  <button class="btn primary block">Létrehozás és belépés</button>
</form>
