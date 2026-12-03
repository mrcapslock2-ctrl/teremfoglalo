<?php
$edit = $edit ?? null;
$val = fn($k) => e((string)($in[$k] ?? ''));
$svc = (array)($in['services'] ?? []);
$minDate = add_workdays(date('Y-m-d'), (int)setting('min_workdays', '5'));
$holdOk = !$edit || $edit['status'] === 'hold';
$isHoldEdit = $edit && $edit['status'] === 'hold';
$mode = ($_POST['mode'] ?? '') === 'hold' ? 'hold' : 'final';
?>
<div class="pagehead">
  <div>
    <?php if ($isHoldEdit): ?>
    <h1>Előfoglalás véglegesítése</h1>
    <p class="muted">Add meg a részleteket és küldd be – ekkor megy jóváhagyásra. Az előfoglalás <?= e(hold_left_text((string)$edit['hold_until'])) ?>-ig érvényes. Azonosító: <?= e($edit['ref']) ?></p>
    <?php elseif ($edit): ?>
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

<form method="post" class="split<?= $mode === 'hold' ? ' is-hold' : '' ?>" id="bform">
  <?= csrf_field() ?>
  <?php if ($holdOk): ?>
  <div class="modebar full">
    <div class="seg mode-seg" role="radiogroup" aria-label="Foglalás módja">
      <label><input type="radio" name="mode" value="final" <?= $mode === 'final' ? 'checked' : '' ?>><span><strong><?= $isHoldEdit ? 'Véglegesítés' : 'Végleges bejelentő' ?></strong><small>minden adattal, megy jóváhagyásra</small></span></label>
      <label><input type="radio" name="mode" value="hold" <?= $mode === 'hold' ? 'checked' : '' ?>><span><strong><?= $isHoldEdit ? 'Maradjon előfoglalás' : 'Előfoglalás ' . HOLD_HOURS . ' órára' ?></strong><small>csak az időpontot tartjuk, a részleteket később adod meg</small></span></label>
    </div>
  </div>
  <?php endif; ?>
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
  <div class="grow stack">
    <section class="card stack">
      <h2>A rendezvény</h2>
      <label>A rendezvény megnevezése *<input name="title" required maxlength="250" value="<?= $val('title') ?>" placeholder="pl. Szakpolitikai kerekasztal"></label>
      <div class="grid4">
        <label>Dátum *<input type="date" name="bdate" required min="<?= e(date('Y-m-d')) ?>" value="<?= $val('bdate') ?>"></label>
        <label>Órától *<input type="time" name="start_time" required step="900" value="<?= $val('start_time') ?>"></label>
        <label>Óráig *<input type="time" name="end_time" required step="900" value="<?= $val('end_time') ?>"></label>
        <label><span>Tervezett létszám (fő)<span class="final-only"> *</span></span><input type="number" name="headcount" min="1" required value="<?= $val('headcount') ?>"></label>
      </div>
      <?php if (!$edit): ?>
      <div class="grid2 repeatrow final-only">
        <label>Ismétlődés<select name="repeat" id="repeat">
          <?php foreach (['none' => 'Nem ismétlődik', 'weekly' => 'Minden héten', 'biweekly' => 'Kéthetente'] as $k => $l): ?><option value="<?= $k ?>" <?= ($in['repeat'] ?? 'none') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
        </select></label>
        <label id="untilwrap" <?= ($in['repeat'] ?? 'none') === 'none' ? 'hidden' : '' ?>>Utolsó alkalom legkésőbb<input type="date" name="repeat_until" value="<?= $val('repeat_until') ?>"></label>
      </div>
      <p class="muted small final-only" id="repeathint" <?= ($in['repeat'] ?? 'none') === 'none' ? 'hidden' : '' ?>>Minden alkalomra külön bejelentő készül, de egy értesítésben megy ki, és a jóváhagyó egyben engedélyezheti. Ahol a terem már foglalt, az az alkalom kimarad.</p>
      <?php endif; ?>
    </section>

    <section class="card stack final-only">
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

    <section class="card stack final-only">
      <h2>Igényelt szolgáltatások</h2>
      <div class="choices">
        <?php foreach (SERVICES as $k => $label): ?>
        <label class="choice check"><input type="checkbox" name="services[]" value="<?= e($k) ?>" <?= in_array($k, $svc, true) ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
      </div>
      <label>Egyéb igények<textarea name="other_needs" rows="3" maxlength="2000" placeholder="pl. ellátás, technikai személyzet"><?= $val('other_needs') ?></textarea></label>
    </section>

    <div class="holdnote card final-hide">
      <strong>Előfoglalás:</strong> az időpontot <?= HOLD_HOURS ?> órára lefoglaljuk, addig más nem foglalhatja le. Még nem megy jóváhagyásra és PDF sem készül. A lejárat előtt 2 órával szólunk; ha addig nem véglegesíted, az időpont felszabadul. Egyszerre legfeljebb <?= HOLD_MAX_PER_USER ?> előfoglalásod lehet.
    </div>
    <div class="row between">
      <label class="inline final-only"><input type="checkbox" required checked data-req> Igénylőként elektronikusan aláírom a bejelentőt</label>
      <span class="final-hide"></span>
      <button class="btn primary big" id="bsubmit" data-final="<?= $isHoldEdit ? 'Bejelentő beküldése' : ($edit ? 'Módosítás mentése' : 'Bejelentő beküldése') ?>" data-hold="<?= $isHoldEdit ? 'Előfoglalás mentése' : 'Előfoglalom' ?>"><?= $mode === 'hold' ? ($isHoldEdit ? 'Előfoglalás mentése' : 'Előfoglalom') : ($edit && !$isHoldEdit ? 'Módosítás mentése' : 'Bejelentő beküldése') ?></button>
    </div>
  </div>

  <aside class="side stack">
    <div class="final-hide stack">
      <div class="muted small upper">Hogyan működik az előfoglalás?</div>
      <div class="card stack small">
        <div class="tl"><b>1</b><span>Az időpont <?= HOLD_HOURS ?> órára a tiéd – a naptárban „Előfoglalva” jelzéssel látszik, más nem foglalhatja le.</span></div>
        <div class="tl"><b>2</b><span>Amikor megvannak a részletek, a foglalásnál vagy a főoldalon kattints a <strong>Véglegesítés</strong> gombra.</span></div>
        <div class="tl"><b>3</b><span>A lejárat előtt 2 órával e-mailben és push értesítésben szólunk. Ha nem véglegesíted, az időpont magától felszabadul.</span></div>
      </div>
    </div>
    <div class="muted small upper final-only">Mi történik beküldés után?</div>
    <div class="card stack small final-only">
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
(function () {
  var f = document.getElementById('bform'), btn = document.getElementById('bsubmit');
  var req = Array.prototype.slice.call(f.querySelectorAll('.final-only [required], input[name=headcount]'));
  req.forEach(function (el) { el.setAttribute('data-req', '1'); });
  function apply() {
    var m = f.querySelector('input[name=mode]:checked'), hold = m && m.value === 'hold';
    f.classList.toggle('is-hold', hold);
    req.forEach(function (el) { if (hold) el.removeAttribute('required'); else el.setAttribute('required', ''); });
    btn.textContent = hold ? btn.getAttribute('data-hold') : btn.getAttribute('data-final');
  }
  f.querySelectorAll('input[name=mode]').forEach(function (r) { r.addEventListener('change', apply); });
  apply();
})();
(function () { var r = document.getElementById('repeat'); if (!r) return;
  r.addEventListener('change', function () { var on = r.value !== 'none'; document.getElementById('untilwrap').hidden = !on; document.getElementById('repeathint').hidden = !on; });
})();
</script>
