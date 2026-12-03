<?php $me = current_user(); ?>
<section class="hello">
  <div class="kicker"><?= e(greeting()) ?>, <?= e(first_name($me['name'] ?: '')) ?>!</div>
  <h1 class="disp"><?= e(hu_today()) ?></h1>
</section>

<div id="pushPrompt" class="banner" hidden>
  <span class="sq" style="background:#F23D4F"><?= icon('bell', 18, '#fff') ?></span>
  <div><b>Kapcsold be az értesítéseket</b><span>Egy engedély, és minden alkalmazás szólni tud.</span></div>
  <button class="btn primary sm" data-push-on>Bekapcsolás</button>
</div>
<div id="installPrompt" class="banner" hidden>
  <span class="sq" style="background:#F28C28"><?= icon('phone', 18, '#140C02') ?></span>
  <div><b>Tedd ki a telefonod kezdőképernyőjére</b><span id="installHint">Egy ikon, és appként nyílik meg.</span></div>
  <button class="btn sm" data-install>Telepítés</button>
</div>

<?php if (!$apps): ?>
  <div class="card empty">Még nincs olyan alkalmazás, amihez hozzáférésed van. Szólj a Főadminnak.</div>
<?php endif; ?>
<div class="cards">
  <?php foreach ($apps as $a): ?>
    <a class="acard" href="<?= e(url('app', ['k' => $a['akey']])) ?>" style="--c:<?= e($a['color']) ?>">
      <div class="acard-top"><span class="ic"><?= icon($a['icon'], 30) ?></span></div>
      <div class="acard-mid"><div class="nm disp"><?= e($a['name']) ?></div><div class="url"><?= e(app_host($a)) ?></div><div class="ds"><?= e($a['description']) ?></div></div>
      <div class="acard-ft"><span class="go">Megnyitás <i>→</i></span></div>
    </a>
  <?php endforeach; ?>
</div>

<section class="feed">
  <div class="sec">Friss</div>
  <?php if (!$feed): ?><div class="muted small" style="padding:6px 0 12px">Még nincs üzenet. Ide kerülnek a push üzenetek és az alkalmazások értesítései.</div><?php endif; ?>
  <?php foreach ($feed as $m): ?>
    <div class="fi">
      <span class="sq sm" style="background:<?= e($m['app_color'] ?: '#F23D4F') ?>"><?= icon($m['app_icon'] ?: 'bell', 16, '#fff') ?></span>
      <div>
        <div class="tx"><b><?= e($m['title']) ?></b><?= $m['body'] ? ' – ' . e($m['body']) : '' ?></div>
        <div class="mt"><?= e($m['app_name'] ?: 'Frakció') ?> · <?= e($m['sender_label'] ?: 'Rendszer') ?> · <?= e(ago($m['created_at'])) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</section>
