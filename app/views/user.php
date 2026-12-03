<?php $me = current_user(); $c = ROLE_COLORS[$u['role']] ?? '#888'; ?>
<a class="back" href="<?= e(url('users')) ?>"><?= icon('back', 16) ?> Felhasználók</a>
<?php if ($link): ?>
  <div class="card linkbox">
    <b><?= e($link['kind']) ?> link – küldd el neki:</b>
    <div class="copyrow"><input readonly value="<?= e($link['url']) ?>" id="theLink"><button class="btn primary sm" data-copy="#theLink">Másolás</button></div>
    <div class="muted small">A link <?= $link['kind'] === 'Meghívó' ? '14' : '7' ?> napig érvényes, és csak egyszer használható.</div>
  </div>
<?php endif; ?>
<form method="post" class="stack">
  <?= csrf_field() ?>
  <div class="card">
    <div class="row"><span class="avatar lg" style="background:<?= e($c) ?>"><?= e(initials($u['name'] ?: $u['email'])) ?></span>
      <div class="grow"><b class="disp" style="font-size:19px"><?= e($u['name'] ?: '(név nélkül)') ?></b><div class="muted small"><?= e($u['email']) ?></div>
      <div class="muted small"><?= $u['status'] === 'invited' ? 'Meghívva, még nem lépett be' : ($u['last_login'] ? 'Utoljára belépett: ' . e(ago($u['last_login'])) : 'Még nem lépett be') ?> · <?= (int)$devices ?> eszközön van push</div></div></div>
    <label>Név<input name="name" value="<?= e($u['name']) ?>"></label>
    <label>Szerepkör
      <select name="role" id="roleSel"><?php foreach (ROLES as $k => $l): ?><option value="<?= e($k) ?>" <?= $u['role'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    </label>
    <p class="muted small">A szerepkör az alapbeállítás: meghatározza, mely kártyákat látja. Lent egyenként eltérhetsz tőle.</p>
  </div>

  <div class="sec">Mely alkalmazásokat látja?</div>
  <script>window.ROLE_MAP = <?= json_encode(array_map(fn($m) => array_keys($m), $roleMap)) ?>;</script>
  <?php foreach ($apps as $a): $def = !empty($roleMap[$u['role']][(int)$a['id']]); $on = isset($ov[(int)$a['id']]) ? $ov[(int)$a['id']] === 1 : $def; ?>
    <label class="card toggle-row" style="--c:<?= e($a['color']) ?>">
      <span class="sq sm" style="background:<?= e($a['color']) ?>"><?= icon($a['icon'], 16, '#fff') ?></span>
      <span class="grow"><b><?= e($a['name']) ?></b><span class="muted small block ovnote" data-app="<?= (int)$a['id'] ?>"><?= isset($ov[(int)$a['id']]) ? 'Egyéni eltérés a szerepkörtől' : 'Szerepkör szerint' ?></span></span>
      <input type="checkbox" class="tgl appchk" name="app[<?= (int)$a['id'] ?>]" value="1" data-app="<?= (int)$a['id'] ?>" <?= $on ? 'checked' : '' ?>>
    </label>
  <?php endforeach; ?>
  <p class="muted small">Hogy egy alkalmazáson belül ki mit csinálhat (pl. a Teremfoglalóban ki hagyhat jóvá), azt továbbra is az adott alkalmazásban állítod.</p>

  <?php if ((int)$u['id'] !== (int)$me['id']): ?>
  <label class="card toggle-row" style="--c:#F23D4F">
    <span class="grow"><b>Letiltva</b><span class="muted small block">Nem tud belépni, de az adatai megmaradnak</span></span>
    <input type="checkbox" class="tgl" name="status" value="disabled" <?= $u['status'] === 'disabled' ? 'checked' : '' ?>>
  </label>
  <?php endif; ?>
  <button class="btn primary">Mentés</button>
</form>

<div class="btns" style="margin-top:14px">
  <form method="post" action="<?= e(url('user_link')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn"><?= icon('lock', 15) ?> <?= $u['status'] === 'invited' ? 'Új meghívólink' : 'Jelszó-visszaállító link' ?></button></form>
  <?php if ((int)$u['id'] !== (int)$me['id']): ?>
  <form method="post" action="<?= e(url('user_delete')) ?>" onsubmit="return confirm('Biztosan törlöd? Ez nem vonható vissza.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn danger">Törlés</button></form>
  <?php endif; ?>
</div>
