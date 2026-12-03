<?php $me = current_user(); ?>
<h1 class="disp h1">Értesítések</h1>
<div class="card">
  <div class="row-between">
    <div><b id="pushState">Push értesítés ezen az eszközön</b><div class="muted small" id="pushSub">Ellenőrzés…</div></div>
    <div class="btns"><button class="btn sm" data-push-test hidden>Próba</button><button class="btn primary sm" data-push-on hidden>Bekapcsolás</button><button class="btn sm" data-push-off hidden>Kikapcsolás</button></div>
  </div>
  <?php if ($devices): ?>
    <div class="devlist">
      <?php foreach ($devices as $d): ?><div class="dev"><?= icon('phone', 15) ?> <?= e($d['ua'] ?: 'Eszköz') ?> <span class="muted small">· <?= e(ago($d['created_at'])) ?></span></div><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <p class="muted small" id="iosHint" hidden>iPhone-on előbb tedd ki az oldalt a kezdőképernyőre (Megosztás → Főképernyőhöz adás), és onnan megnyitva kapcsold be.</p>
</div>

<form method="post" class="stack">
  <?= csrf_field() ?>
  <div class="sec">Miről kérsz értesítést?</div>
  <?php foreach ($apps as $a): ?>
    <label class="card toggle-row" style="--c:<?= e($a['color']) ?>">
      <span class="sq sm" style="background:<?= e($a['color']) ?>"><?= icon($a['icon'], 16, '#fff') ?></span>
      <span class="grow"><b><?= e($a['name']) ?></b><span class="muted small block">Az alkalmazás értesítései és a hozzá küldött üzenetek</span></span>
      <input type="checkbox" class="tgl" name="n[<?= (int)$a['id'] ?>]" value="1" <?= notif_enabled((int)$me['id'], (int)$a['id']) ? 'checked' : '' ?>>
    </label>
  <?php endforeach; ?>
  <label class="card toggle-row" style="--c:#F28C28">
    <span class="sq sm" style="background:#334"><?= icon('bell', 16, '#fff') ?></span>
    <span class="grow"><b>Csendes órák</b><span class="muted small block">22:00 és 7:00 között hang nélkül érkeznek (a sürgős üzenet kivétel)</span></span>
    <input type="checkbox" class="tgl" name="quiet" value="1" <?= (int)$me['quiet'] === 1 ? 'checked' : '' ?>>
  </label>
  <p class="muted small">A Frakció általános üzeneteit (pl. Sajtóosztálytól) mindig megkapod.</p>
  <button class="btn primary">Mentés</button>
</form>
