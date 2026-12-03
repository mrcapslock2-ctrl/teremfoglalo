<div class="narrow">
  <form method="post" class="card stack">
    <?= csrf_field() ?>
    <h1>Belépés</h1>
    <?php if ($error): ?><div class="alert bad"><?= e($error) ?></div><?php endif; ?>
    <label>E-mail cím<input type="email" name="email" required autocomplete="username" value="<?= e(post('email')) ?>"></label>
    <label>Jelszó<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn primary big">Belépés</button>
    <a class="small" href="<?= e(url('forgot')) ?>">Elfelejtetted a jelszavad?</a>
    <p class="muted small">Fiókot az adminisztrátor hoz létre, a meghívót e-mailben kapod meg.</p>
  </form>
</div>
