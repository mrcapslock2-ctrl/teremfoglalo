<?php $last = $_SESSION['last_email'] ?? ''; unset($_SESSION['last_email']); ?>
<form method="post" class="authcard">
  <?= csrf_field() ?>
  <label>E-mail cím<input name="email" type="email" required autocomplete="username" value="<?= e($last) ?>" <?= $last ? '' : 'autofocus' ?>></label>
  <label>Jelszó<input name="password" type="password" required autocomplete="current-password" <?= $last ? 'autofocus' : '' ?>></label>
  <div class="row-between small">
    <label class="check"><input type="checkbox" name="remember" value="1" checked> Maradjak belépve 30 napig</label>
    <a href="<?= e(url('forgot')) ?>" class="link">Elfelejtett jelszó</a>
  </div>
  <button class="btn primary block">Belépés</button>
</form>
<?php if ($apps): ?>
<div class="reach">
  <div class="muted small">Ezzel a fiókkal eléred:</div>
  <div class="reach-row">
    <?php foreach (array_slice($apps, 0, 5) as $a): ?>
      <div class="reach-i"><span class="sq" style="background:<?= e($a['color']) ?>"><?= icon($a['icon'], 22, '#fff') ?></span><span><?= e(app_tab_label($a)) ?></span></div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
