<?php require __DIR__ . '/_tabs.php'; $c = duty_contacts(); ?>
<div class="pagehead"><div><h1>Szolgáltatások és visszajelzés</h1><p class="muted">Ki kapja reggel a napi feladatlistát, és hova menjenek a rendezvények utáni problémajelzések.</p></div>
  <a class="btn" href="<?= e(url('daily')) ?>">Mai lista megnyitása</a></div>
<form method="post" class="stack">
  <?= csrf_field() ?>
  <section class="card stack">
    <div class="row between wr"><h2>Napi feladatlista</h2>
      <label class="inline"><input type="checkbox" name="duties_on" value="1" <?= setting('duties_on', '1') === '1' ? 'checked' : '' ?>> Reggelente kiküldjük</label></div>
    <p class="muted small">Minden felelős csak azt kapja meg, ami az ő feladatköre, és csak akkor, ha aznap van feladata. Ha napközben engedélyeznek egy mai rendezvényt, vagy egy mait lemondanak, külön szólunk. Több címet vesszővel válassz el; ugyanaz a cím több helyen is szerepelhet.</p>
    <label class="w-sm">Kiküldés ideje <input type="time" name="duties_time" value="<?= e(setting('duties_time', '07:00')) ?>"></label>
    <div class="dutyform">
      <?php foreach (duty_types() as $k => $label): ?>
        <label><?= e($label) ?><?= $k === 'egyeb' ? ' <span class="muted small">(a „Egyéb igények” mező)</span>' : '' ?>
          <input name="duty_<?= e($k) ?>" value="<?= e(implode(', ', $c[$k])) ?>" placeholder="pl. technika@pelda.hu" autocomplete="off"></label>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="card stack">
    <div class="row between wr"><h2>Visszajelzés a rendezvény után</h2>
      <label class="inline"><input type="checkbox" name="feedback_on" value="1" <?= setting('feedback_on', '1') === '1' ? 'checked' : '' ?>> Megkérdezzük a bejelentőt</label></div>
    <p class="muted small">A rendezvény vége után a bejelentő e-mailt és push értesítést kap: megtartották-e, és volt-e gond. Ismétlődő foglalásnál legfeljebb hetente egyszer kérdezünk. A választ a főoldalon is meg tudja adni.</p>
    <label>Problémajelzések címzettjei <input name="feedback_emails" value="<?= e(setting('feedback_emails', '')) ?>" placeholder="üresen: a terem jóváhagyójának címe(i)"></label>
  </section>
  <div class="row wr">
    <button class="btn primary">Mentés</button>
    <button class="btn" name="action" value="test">Mai lista elküldése nekem (próba)</button>
  </div>
</form>
