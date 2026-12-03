<h1 class="disp h1">Felhasználók</h1>
<div class="chips filter">
  <a href="<?= e(url('users')) ?>" class="fchip <?= $role === '' ? 'on' : '' ?>">Mind <?= array_sum($counts) ?></a>
  <?php foreach (ROLES as $k => $l): ?><a href="<?= e(url('users', ['role' => $k])) ?>" class="fchip <?= $role === $k ? 'on' : '' ?>" style="--c:<?= e(ROLE_COLORS[$k]) ?>"><?= e($l) ?> <?= (int)($counts[$k] ?? 0) ?></a><?php endforeach; ?>
</div>
<input class="search" placeholder="Keresés név vagy e-mail alapján" data-filter=".urow">
<div class="ulist">
<?php foreach ($users as $u): $c = ROLE_COLORS[$u['role']] ?? '#888'; ?>
  <a class="card urow <?= $u['status'] === 'disabled' ? 'dim' : '' ?>" href="<?= e(url('user', ['id' => $u['id']])) ?>" data-text="<?= e(mb_strtolower($u['name'] . ' ' . $u['email'])) ?>">
    <span class="avatar" style="background:<?= e($c) ?>"><?= e(initials($u['name'] ?: $u['email'])) ?></span>
    <span class="grow"><b><?= e($u['name'] ?: '(név nélkül)') ?></b><span class="muted small block"><?= e($u['email']) ?><?= $u['status'] === 'invited' ? ' · meghívva' : ($u['status'] === 'disabled' ? ' · letiltva' : '') ?></span></span>
    <span class="pill" style="--c:<?= e($c) ?>"><?= e(ROLES[$u['role']] ?? $u['role']) ?></span>
  </a>
<?php endforeach; ?>
</div>
<form method="post" action="<?= e(url('user_invite')) ?>" class="card stack" style="margin-top:18px">
  <?= csrf_field() ?>
  <div class="sec">Új munkatárs meghívása</div>
  <label>Név<input name="name" placeholder="pl. Kovács Anna"></label>
  <label>E-mail cím<input name="email" type="email" required></label>
  <label>Szerepkör<select name="role"><?php foreach (ROLES as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === 'munkatars' ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <p class="muted small">Kapsz egy meghívólinket. Küldd el neki (e-mailben, Signalon, ahogy szoktad). A linken beállítja a jelszavát, és már bent is van.</p>
  <button class="btn primary">Meghívó készítése</button>
</form>
