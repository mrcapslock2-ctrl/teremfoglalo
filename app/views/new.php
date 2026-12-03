<?php
$edit = $edit ?? null;
$val = fn($k) => e((string)($in[$k] ?? ''));
$svc = (array)($in['services'] ?? []);
$minDate = add_workdays(date('Y-m-d'), (int)setting('min_workdays', '5'));
?>
<div class="pagehead">
  <div>
    <?php if ($edit): ?>
    <h1>Foglalás módosítása</h1>
    <p class="muted">Mentés után a foglalás újra jóváhagyásra kerül, a jóváhagyó értesítést kap. Azonosító: <?= e($edit['ref']) ?></p>
    <?php else: ?>
    <div class="steps">1. Időpont ✓ · <strong>2. Rendezvénybejelentő</strong> · 3. Visszaigazolás</div>
    <h1>Rendezvénybejelentő</h1>
    <p class="muted">A szervező, a kapcsolattartó és a beléptetést intéző adatait a profilodból töltöttük ki.</p>
    <?php endif; ?>
  </div>
</div>

<div class="alert info">
  <strong>Tájékoztatás:</strong> kérjük, a bejelentőt lehetőleg legalább <?= (int)setting('min_workdays', '5') ?> munkanappal a rendezvény előtt küldd be (ma beküldve: <?= e(hu_date($minDate)) ?>-től). Rövidebb határidővel is beküldheted, de ilyenkor az engedélyezés nem garantált.
</div>
<?php foreach ($errors as $er): ?><div class="alert bad"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" class="split" id="bform">
  <?= csrf_field() ?>
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
  <div class="grow stack">
    <section class="card stack">
      <h2>A rendezvény</h2>
      <label>A rendezvény megnevezése *<input name="title" required maxlength="250" value="<?= $val('title') ?>" placeholder="pl. Szakpolitikai kerekasztal"></label>
      <div class="grid4">
        <label>Dátum *<input type="date" name="bdate" required min="<?= e(date('Y-m-d')) ?>" value="<?= $val('bdate') ?>"></label>
        <label>Órától *<input type="time" name="start_time" required step="900" value="<?= $val('start_time') ?>"></label>
        <label>Óráig *<input type="time" name="end_time" required step="900" value="<?= $val('end_time') ?>"></label>
        <label>Tervezett létszám (fő) *<input type="number" name="headcount" min="1" required value="<?= $val('headcount') ?>"></label>
      </div>
      <?php if (!$edit): ?>
      <div class="grid2 repeatrow">
        <label>Ismétlődés<select name="repeat" id="repeat">
          <?php foreach (['none' => 'Nem ismétlődik', 'weekly' => 'Minden héten', 'biweekly' => 'Kéthetente'] as $k => $l): ?><option value="<?= $k ?>" <?= ($in['repeat'] ?? 'none') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
        </select></label>
        <label id="untilwrap" <?= ($in['repeat'] ?? 'none') === 'none' ? 'hidden' : '' ?>>Utolsó alkalom legkésőbb<input type="date" name="repeat_until" value="<?= $val('repeat_until') ?>"></label>
      </div>
      <p class="muted small" id="repeathint" <?= ($in['repeat'] ?? 'none') === 'none' ? 'hidden' : '' ?>>Minden alkalomra külön bejelentő készül, de egy értesítésben megy ki, és a jóváhagyó egyben engedélyezheti. Ahol a terem már foglalt, az az alkalom kimarad.</p>
      <?php endif; ?>
    </section>

    <section class="card stack">
      <div class="cardhead-in"><h2>Szervező, kapcsolattartó, beléptetés</h2><span class="badge st-info">A profilodból</span></div>
      <label>A rendezvény szervezője *<input name="organizer" required value="<?= $val('organizer') ?>"></label>
      <div class="grid3">
        <label>Kapcsolattartó neve *<input name="contact_name" required value="<?= $val('contact_name') ?>"></label>
        <label>Telefon *<input type="tel" name="phone" required value="<?= $val('phone') ?>"></label>
        <label>E-mail *<input type="email" name="email" required value="<?= $val('email') ?>"></label>
      </div>
      <label>A beléptetést intéző neve *<input name="entry_name" required value="<?= $val('entry_name') ?>"></label>
      <p class="muted small">Ha ennél a rendezvénynél valaki más szervez vagy léptet be, itt átírhatod. A profilod ettől nem változik.</p>
    </section>

    <section class="card stack">
      <h2>Igényelt terem *</h2>
      <div class="choices">
        <?php foreach ($rooms as $rm): ?>
        <label class="choice"><input type="radio" name="room_id" value="<?= (int)$rm['id'] ?>" required <?= (string)$rm['id'] === (string)($in['room_id'] ?? '') ? 'checked' : '' ?>><span><?= e($rm['name']) ?></span></label>
        <?php endforeach; ?>
      </div>
      <div class="avail" id="avail" hidden></div>
    </section>

    <section class="card stack">
      <h2>Igényelt szolgáltatások</h2>
      <div class="choices">
        <?php foreach (SERVICES as $k => $label): ?>
        <label class="choice check"><input type="checkbox" name="services[]" value="<?= e($k) ?>" <?= in_array($k, $svc, true) ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
      </div>
      <label>Egyéb igények<textarea name="other_needs" rows="3" maxlength="2000" placeholder="pl. ellátás, technikai személyzet"><?= $val('other_needs') ?></textarea></label>
    </section>

    <div class="row between">
      <label class="inline"><input type="checkbox" required checked> Igénylőként elektronikusan aláírom a bejelentőt</label>
      <button class="btn primary big"><?= $edit ? 'Módosítás mentése' : 'Bejelentő beküldése' ?></button>
    </div>
  </div>

  <aside class="side stack">
    <div class="muted small upper">Mi történik beküldés után?</div>
    <div class="card stack small">
      <div class="tl"><b>1</b><span>A rendszer kitölti a hivatalos rendezvénybejelentő PDF-et, és elküldi a terem jóváhagyójának.</span></div>
      <div class="tl"><b>2</b><span>Visszaigazoló e-mailt kapsz a PDF-fel.</span></div>
      <div class="tl"><b>3</b><span>A terem jóváhagyója engedélyezi, erről push és e-mail értesítést kapsz.
        <?php $grp = []; foreach ($rooms as $rm) $grp[APPROVER_ROLES[$rm['approver_role']] ?? '?'][] = $rm['name']; ?>
        <?php foreach ($grp as $who => $names): ?><br><span class="muted"><?= e($who) ?>: <?= e(implode(', ', $names)) ?></span><?php endforeach; ?>
      </span></div>
    </div>
  </aside>
</form>
<script>
(function () { var r = document.getElementById('repeat'); if (!r) return;
  r.addEventListener('change', function () { var on = r.value !== 'none'; document.getElementById('untilwrap').hidden = !on; document.getElementById('repeathint').hidden = !on; });
})();
</script>
