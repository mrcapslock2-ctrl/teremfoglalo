<?php $f = $edit ?: ['id' => 0, 'name' => '', 'code' => '', 'color' => '#14305C', 'pdf_option' => '', 'approver_role' => 'hv', 'sort' => count($list), 'active' => 1]; ?>
<div class="pagehead"><div><h1>Termek</h1><p class="muted">Itt állítható, ki hagyja jóvá a terem foglalásait, és melyik terem van aláhúzva a nyomtatványon.</p></div>
  <a class="btn primary" href="<?= e(url('rooms', ['edit' => 0, 'new' => 1])) ?>">+ Új terem</a></div>
<div class="split">
  <section class="card nopad grow tablewrap">
    <table class="tbl">
      <thead><tr><th>Terem</th><th>Jóváhagyó</th><th>A nyomtatványon</th><th>Állapot</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $rm): ?>
        <tr>
          <td class="nowrap"><i class="dot" style="background: <?= e($rm['color']) ?>"></i><strong><?= e($rm['name']) ?></strong> <span class="muted small"><?= e($rm['code']) ?></span></td>
          <td><?= e(APPROVER_ROLES[$rm['approver_role']] ?? '') ?></td>
          <td><?= e($rm['pdf_option'] ? PDF_ROOM_OPTIONS[$rm['pdf_option']] : 'Névvel ráírva') ?></td>
          <td><?= $rm['active'] ? '<span class="badge st-ok">Foglalható</span>' : '<span class="badge st-muted">Rejtett</span>' ?></td>
          <td class="right"><a class="btn sm" href="<?= e(url('rooms', ['edit' => $rm['id']])) ?>">Szerkesztés</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php if ($edit || get('new')): ?>
  <aside class="card side stack hl">
    <div class="row between"><h2><?= $edit ? 'Terem szerkesztése' : 'Új terem' ?></h2><a class="btn icon sm" href="<?= e(url('rooms')) ?>" aria-label="Bezárás">×</a></div>
    <form method="post" class="stack">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
      <label>Név *<input name="name" required value="<?= e($f['name']) ?>"></label>
      <div class="grid3">
        <label>Rövid kód<input name="code" maxlength="6" value="<?= e($f['code']) ?>"></label>
        <label>Szín<input type="color" name="color" value="<?= e($f['color']) ?>"></label>
        <label>Sorrend<input type="number" name="sort" value="<?= (int)$f['sort'] ?>"></label>
      </div>
      <label>Ki hagyja jóvá?<select name="approver_role"><?php foreach (APPROVER_ROLES as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['approver_role'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label>A nyomtatványon aláhúzandó terem<select name="pdf_option"><?php foreach (PDF_ROOM_OPTIONS as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['pdf_option'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label class="inline"><input type="checkbox" name="active" value="1" <?= $f['active'] ? 'checked' : '' ?>> Foglalható</label>
      <button class="btn primary big">Mentés</button>
    </form>
  </aside>
  <?php endif; ?>
</div>

<section class="stack mt">
  <div class="pagehead"><div><h2 style="font-size:22px">Tiltott időszakok</h2><p class="muted">Amikor egy terem (vagy az összes) nem foglalható: ülésnap, karbantartás, rendezvény. Ezekre a napokra a rendszer nem enged foglalni.</p></div></div>
  <div class="split">
    <div class="card nopad grow">
      <?php foreach ($blackouts as $b): ?>
      <div class="listrow">
        <div><strong><?= e($b['reason'] ?: 'Nem foglalható') ?></strong>
          <div class="muted small"><?= e($b['room_name'] ?? 'Minden terem') ?> · <?= e(hu_short($b['date_from'])) ?><?= $b['date_to'] !== $b['date_from'] ? ' – ' . e(hu_short($b['date_to'])) : '' ?><?= $b['time_from'] ? ' · ' . e($b['time_from'] . '–' . $b['time_to']) : ' · egész nap' ?><?= $b['show_on_display'] ? ' · kijelzőn is' : '' ?></div></div>
        <form method="post" onsubmit="return confirm('Törlöd ezt a tiltott időszakot?')"><?= csrf_field() ?><input type="hidden" name="action" value="blackout_delete"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn sm danger">Törlés</button></form>
      </div>
      <?php endforeach; ?>
      <?php if (!$blackouts): ?><div class="empty">Nincs tiltott időszak.</div><?php endif; ?>
    </div>
    <form method="post" class="card side stack">
      <?= csrf_field() ?><input type="hidden" name="action" value="blackout_add">
      <h2>Új tiltott időszak</h2>
      <label>Terem<select name="room_id"><option value="">Minden terem</option><?php foreach ($list as $rm): ?><option value="<?= (int)$rm['id'] ?>"><?= e($rm['name']) ?></option><?php endforeach; ?></select></label>
      <div class="grid2">
        <label>Kezdő nap *<input type="date" name="date_from" required></label>
        <label>Utolsó nap<input type="date" name="date_to"></label>
        <label>Órától (nem kötelező)<input type="time" name="time_from" step="900"></label>
        <label>Óráig<input type="time" name="time_to" step="900"></label>
      </div>
      <label>Ok *<input name="reason" required maxlength="200" placeholder="pl. Ülésnap, karbantartás"></label>
      <label class="inline"><input type="checkbox" name="show_on_display" value="1" checked> Megjelenik a kijelzőn és a hírszalagon</label>
      <button class="btn primary">Felvétel</button>
    </form>
  </div>

  <form method="post" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="holidays">
    <div class="row between"><h2>Munkaszüneti napok</h2>
      <label class="inline"><input type="checkbox" name="block_holidays" value="1" <?= setting('block_holidays', '1') === '1' ? 'checked' : '' ?> onchange="this.form.submit()"> Munkaszüneti napokon nem lehet foglalni</label></div>
    <?php $y = (int)date('Y'); $hd = hu_holidays($y) + hu_holidays($y + 1); $hd = array_filter($hd, fn($d) => $d >= date('Y-m-d'), ARRAY_FILTER_USE_KEY); ?>
    <div class="holi"><?php foreach (array_slice($hd, 0, 14, true) as $d => $n): ?><span><strong><?= e(hu_short($d)) ?></strong> <?= e(date('Y', strtotime($d))) ?> · <?= e($n) ?></span><?php endforeach; ?></div>
    <p class="muted small">A magyar ünnepnapokat (a mozgó ünnepekkel együtt) a rendszer magától számolja. Az áthelyezett munkanapokat és pihenőnapokat tiltott időszakként tudod felvenni.</p>
  </form>
</section>
