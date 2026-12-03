<?php $frame = app_frameable($app); ?>
<div class="appbar" style="--c:<?= e($app['color']) ?>">
  <span class="sq sm" style="background:<?= e($app['color']) ?>"><?= icon($app['icon'], 16, '#fff') ?></span>
  <b><?= e($app['name']) ?></b>
  <span class="muted small hide-sm"><?= e(app_host($app)) ?></span>
  <span class="grow"></span>
  <?php if ($frame): ?><button class="iconbtn" data-reload title="Újratöltés"><?= icon('reload', 17) ?></button><?php endif; ?>
  <a class="btn sm" href="<?= e($app['url']) ?>" target="_blank" rel="noopener"><?= icon('ext', 15) ?> <span class="hide-sm">Új lapon</span></a>
</div>
<?php if ($frame): ?>
  <iframe id="appframe" src="<?= e($app['url']) ?>" title="<?= e($app['name']) ?>" allow="clipboard-write; fullscreen" referrerpolicy="strict-origin-when-cross-origin"></iframe>
  <div class="frame-help" id="frameHelp" hidden>Nem töltődik be? Nyisd meg <a href="<?= e($app['url']) ?>" target="_blank" rel="noopener">új lapon</a>.</div>
<?php else: ?>
  <div class="outside" style="--c:<?= e($app['color']) ?>">
    <span class="ic big"><?= icon($app['icon'], 44, '#fff') ?></span>
    <div class="disp nm"><?= e($app['name']) ?></div>
    <p class="muted"><?= e($app['description']) ?></p>
    <a class="btn primary" href="<?= e($app['url']) ?>" target="_blank" rel="noopener" data-autopen><?= icon('ext', 16) ?> Megnyitás</a>
    <p class="muted small"><?= str_starts_with(strtolower($app['url']), 'http://') ? 'Ez az oldal nem titkosított (http), ezért új lapon nyílik meg.' : 'Ez az alkalmazás új lapon nyílik meg.' ?></p>
  </div>
<?php endif; ?>
