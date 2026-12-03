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
