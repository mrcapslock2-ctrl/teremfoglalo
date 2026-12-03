<?php $done = !empty($b['fb_at']); $held = $done ? (int)$b['fb_held'] === 1 : (get('held') !== '0'); $iss = array_filter(explode(',', (string)$b['fb_issues'])); ?>
<div class="fbwrap">
<form method="post" class="card stack fbcard" id="fb-form">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
  <input type="hidden" name="back" value="<?= e(get('back')) ?>">
  <div class="fbhead">
    <div class="sent-check fbicon"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0F2342" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3.5-7.1"/><path d="M8 13s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/></svg></div>
    <div><h1>Hogy sikerült?</h1>
      <p class="muted"><?= e($b['title']) ?> · <?= e($b['room_name']) ?> · <?= e(hu_date($b['bdate'])) ?> <?= e($b['start_time'] . '–' . $b['end_time']) ?></p></div>
  </div>
  <?php if ($done): ?><div class="alert ok">Erre már válaszoltál (<?= e(hu_dt($b['fb_at'])) ?>). Ha szükséges, módosíthatod.</div><?php endif; ?>

  <fieldset class="fbq"><legend>Megtartottátok a rendezvényt?</legend>
    <div class="seg">
      <label><input type="radio" name="held" value="1" <?= $held ? 'checked' : '' ?>><span>Igen, megtartottuk</span></label>
      <label><input type="radio" name="held" value="0" <?= !$held ? 'checked' : '' ?>><span>Nem, elmaradt</span></label>
    </div>
  </fieldset>

  <div class="fb-yes stack" <?= !$held ? 'hidden' : '' ?>>
    <fieldset class="fbq"><legend>Mennyire voltál elégedett a teremmel? <span class="muted small">(nem kötelező)</span></legend>
      <div class="starsel" role="radiogroup">
        <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="st<?= $i ?>" name="rating" value="<?= $i ?>" <?= (int)$b['fb_rating'] === $i ? 'checked' : '' ?>><label for="st<?= $i ?>" title="<?= $i ?> / 5">★</label><?php endfor; ?>
      </div>
    </fieldset>
    <fieldset class="fbq"><legend>Volt gond valamivel?</legend>
      <div class="chips">
        <label class="chip ok"><input type="checkbox" id="fb-none" <?= $done && !$iss ? 'checked' : (!$done ? 'checked' : '') ?>><span>Minden rendben volt</span></label>
        <?php foreach (FEEDBACK_ISSUES as $k => $l): ?><label class="chip"><input type="checkbox" name="issues[]" value="<?= e($k) ?>" <?= in_array($k, $iss, true) ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
  </div>

  <label><span class="fb-cl"><?= $held ? 'Megjegyzés' : 'Miért maradt el?' ?></span> <span class="muted small">(nem kötelező)</span>
    <textarea name="comment" rows="3" maxlength="2000" placeholder="pl. a kivetítő nem kapcsolt be"><?= e($b['fb_comment']) ?></textarea></label>
  <p class="muted small fb-info" <?= !$held ? 'hidden' : '' ?>>Ha problémát jelzel, azonnal továbbítjuk a felelősöknek.</p>
  <div class="row wr"><button class="btn primary big">Visszajelzés küldése</button><a class="btn" href="<?= e(url('booking', ['id' => $b['id']])) ?>">Mégse</a></div>
</form>
</div>
<script>
(function () {
  var f = document.getElementById('fb-form'), yes = f.querySelector('.fb-yes'), info = f.querySelector('.fb-info'), cl = f.querySelector('.fb-cl');
  var none = document.getElementById('fb-none'), iss = f.querySelectorAll('input[name="issues[]"]');
  f.querySelectorAll('input[name=held]').forEach(function (r) { r.addEventListener('change', function () {
    var h = f.querySelector('input[name=held]:checked').value === '1';
    yes.hidden = !h; info.hidden = !h; cl.textContent = h ? 'Megjegyzés' : 'Miért maradt el?';
  }); });
  none.addEventListener('change', function () { if (none.checked) iss.forEach(function (c) { c.checked = false; }); });
  iss.forEach(function (c) { c.addEventListener('change', function () { if (c.checked) none.checked = false; }); });
})();
</script>
