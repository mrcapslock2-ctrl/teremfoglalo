<?php $me = current_user(); ?>
<h1 class="disp h1">Profil</h1>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <div class="row"><span class="avatar lg" style="background:<?= e(ROLE_COLORS[$me['role']]) ?>"><?= e(initials($me['name'] ?: $me['email'])) ?></span><div><b><?= e($me['email']) ?></b><div class="muted small"><?= e(ROLES[$me['role']]) ?></div></div></div>
  <label>Név<input name="name" value="<?= e($me['name']) ?>" autocomplete="name"></label>
  <div class="sec">Jelszócsere</div>
  <label>Jelenlegi jelszó<input name="current" type="password" autocomplete="current-password"></label>
  <label>Új jelszó<input name="password" type="password" minlength="10" autocomplete="new-password"></label>
  <label>Új jelszó még egyszer<input name="password2" type="password" minlength="10" autocomplete="new-password"></label>
  <p class="muted small">Ha nem akarsz jelszót cserélni, hagyd üresen. Csere után a többi eszközön újra be kell lépni.</p>
  <button class="btn primary">Mentés</button>
</form>
