<?php require __DIR__ . '/_tabs.php'; ?>
<?php
$stBadge = ['active' => ['Aktív', 'st-ok'], 'invited' => ['Meghívva', 'st-info'], 'disabled' => ['Letiltva', 'st-muted']];
$form = $edit ?: ['id' => 0, 'email' => post('email'), 'organizer' => post('organizer'), 'contact_name' => post('contact_name'), 'phone' => post('phone'), 'entry_name' => post('entry_name'), 'role' => post('role', 'user'), 'status' => '', 'token' => null];
$showForm = $edit || get('new') || $errors;
?>
<div class="pagehead"><div><h1>Felhasználók</h1><p class="muted">Felhasználót csak admin hozhat létre. A rendszer meghívó e-mailt küld, a jelszót a felhasználó maga állítja be.</p></div>
  <a class="btn primary" href="<?= e(url('users', ['new' => 1])) ?>">+ Új felhasználó</a></div>
<?php foreach ($errors as $er): ?><div class="alert bad"><?= e($er) ?></div><?php endforeach; ?>
<div class="split">
  <section class="card nopad grow tablewrap">
    <table class="tbl">
      <thead><tr><th>Név</th><th>Szervező</th><th>Szerepkör</th><th>Állapot</th><th>Létrehozta</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td class="nowrap"><strong><?= e($u['contact_name']) ?></strong><div class="muted small"><?= e($u['email']) ?></div></td>
          <td><?= $u['organizer'] !== '' ? e($u['organizer']) : '<span class="muted small">még nem adta meg</span>' ?></td>
          <td class="nowrap"><?= e(ROLES[$u['role']] ?? $u['role']) ?></td>
          <td><span class="badge <?= $stBadge[$u['status']][1] ?>"><?= $stBadge[$u['status']][0] ?></span></td>
          <td class="nowrap muted small"><?= e($u['creator'] ?: '—') ?> · <?= e(hu_short($u['created_at'])) ?></td>
          <td class="right nowrap">
            <?php if ($u['status'] === 'invited'): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn sm" name="action" value="resend">Meghívó újraküldése</button></form><?php endif; ?>
            <a class="btn sm" href="<?= e(url('users', ['edit' => $u['id']])) ?>">Szerkesztés</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php if ($showForm): ?>
  <aside class="card side stack hl">
    <div class="row between"><h2><?= $edit ? 'Felhasználó szerkesztése' : 'Új felhasználó' ?></h2><a class="btn icon sm" href="<?= e(url('users')) ?>" aria-label="Bezárás">×</a></div>
    <form method="post" class="stack">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
      <label>Név *<input name="contact_name" required value="<?= e($form['contact_name']) ?>" placeholder="Vezetéknév Keresztnév"></label>
      <label>E-mail cím (ide megy a meghívó) *<input type="email" name="email" required value="<?= e($form['email']) ?>"></label>
      <?php if ($edit): ?>
        <div class="upper muted small">A rendezvénybejelentőhöz (a felhasználó tölti ki)</div>
        <label>A rendezvény szervezője<input name="organizer" value="<?= e($form['organizer']) ?>"></label>
        <label>Telefon<input type="tel" name="phone" value="<?= e($form['phone']) ?>"></label>
        <label>A beléptetést intéző neve<input name="entry_name" value="<?= e($form['entry_name']) ?>"></label>
      <?php else: ?>
        <p class="muted small">A szervezőt, a telefonszámot és a beléptetést intéző nevét a meghívott tölti ki, amikor aktiválja a fiókját.</p>
      <?php endif; ?>
      <div class="upper muted small">Szerepkör</div>
      <div class="stack-s">
        <?php $desc = ['user' => 'Termet foglal, a saját foglalásait látja', 'admin' => 'Minden foglalást lát, felhasználókat és termeket kezel', 'hv' => 'Jóváhagyja a hozzá rendelt termek kérelmeit', 'sajto' => 'Jóváhagyja a hozzá rendelt termek kérelmeit', 'superadmin' => 'Mindent elér, beállítások és frissítés'];
        foreach (ROLES as $k => $label): if ($k === 'superadmin' && !is_superadmin($me)) continue; ?>
          <label class="choice block"><input type="radio" name="role" value="<?= e($k) ?>" <?= $form['role'] === $k ? 'checked' : '' ?>><span><strong><?= e($label) ?></strong><br><span class="muted small"><?= e($desc[$k]) ?></span></span></label>
        <?php endforeach; ?>
      </div>
      <?php if ($edit): ?>
        <button class="btn primary big" name="action" value="save">Mentés</button>
        <?php if ($edit['status'] === 'invited' && $edit['token']): ?>
          <label>Meghívó link (ha az e-mail nem érkezik meg)<input readonly class="ro" value="<?= e(abs_url('invite', ['t' => $edit['token']])) ?>" onclick="this.select()"></label>
        <?php endif; ?>
        <?php if ((int)$edit['id'] !== (int)$me['id']): ?>
          <?php if ($edit['status'] === 'disabled'): ?>
            <button class="btn" name="action" value="enable">Újra engedélyezés</button>
          <?php else: ?>
            <button class="btn danger" name="action" value="disable" onclick="return confirm('Biztosan letiltod? Korábbi foglalásai megmaradnak.')">Letiltás</button>
          <?php endif; ?>
        <?php endif; ?>
      <?php else: ?>
        <button class="btn primary big" name="action" value="create">Létrehozás és meghívó küldése</button>
        <p class="muted small">A meghívó link 7 napig érvényes. A felhasználó a linken megadja az adatait és beállítja a jelszavát.</p>
      <?php endif; ?>
    </form>
  </aside>
  <?php endif; ?>
</div>
