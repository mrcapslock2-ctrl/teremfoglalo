<?php require __DIR__ . '/_tabs.php'; ?>
<div class="pagehead"><div><h1>Kijelző</h1><p class="muted">A teljes képernyős kijelző (F11) alján futó hírszalag. Fontos közlemények, változások, figyelmeztetések kiírására.</p></div>
  <a class="btn primary" href="<?= e(url('display')) ?>" target="_blank" rel="noopener">Kijelző megnyitása</a></div>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <label class="inline"><input type="checkbox" name="ticker_on" value="1" <?= setting('ticker_on', '0') === '1' ? 'checked' : '' ?>> Hírszalag bekapcsolva</label>
  <label>Szöveg (több közleményt külön sorba írj, a szalagon egymás után futnak)
    <textarea name="ticker_text" rows="4" maxlength="1000" placeholder="pl. A 374-es terem december 10-én karbantartás miatt zárva lesz."><?= e(setting('ticker_text', '')) ?></textarea>
  </label>
  <div class="tickerprev" aria-hidden="true"><span class="tag">FONTOS</span><span class="txt"><?= e(trim(preg_replace('/\s*\R\s*/u', '   •   ', (string)setting('ticker_text', ''))) ?: 'Ide kerül a szöveg…') ?></span></div>
  <div class="row"><button class="btn primary">Mentés</button></div>
  <p class="muted small">A kijelző percenként frissül, a mentett szöveg egy percen belül megjelenik rajta. A foglalt termek kártyája pirosan villog.</p>
</form>
