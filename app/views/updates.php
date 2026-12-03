<div class="pagehead"><div><h1>Oldal frissítése</h1><p class="muted">Ha módosítást kérsz, egy frissítő .zip csomagot kapsz. Itt töltsd fel – a Rackforestbe nem kell belépni.</p></div><span class="pill">Jelenlegi verzió: <strong>v<?= e(APP_VERSION) ?></strong></span></div>
<div class="split">
  <form method="post" enctype="multipart/form-data" class="card stack grow">
    <?= csrf_field() ?>
    <h2>Frissítés feltöltése</h2>
    <label class="drop" id="drop">
      <input type="file" name="package" accept=".zip" required>
      <span><strong>Válaszd ki vagy húzd ide a .zip fájlt</strong><br><span class="muted small">Legfeljebb <?= e($maxUpload) ?> (a tárhely korlátja)</span></span>
    </label>
    <label>Megjegyzés (nem kötelező)<input name="notes" placeholder="pl. Új terem hozzáadása"></label>
    <button class="btn primary big" onclick="return confirm('Feltöltöd a frissítést? Előtte automatikus mentés készül.')">Frissítés telepítése</button>
    <div class="box small">
      <strong>Mi történik?</strong>
      <ol>
        <li>Automatikus mentés készül a jelenlegi oldalról.</li>
        <li>A csomag felülírja a program fájljait. A beállítások (config.php), az adatbázis és a feltöltött PDF-ek nem változnak.</li>
        <li>Ha kell, az adatbázis magától frissül.</li>
        <li>Ha valami nem jó, egy kattintással visszaállíthatod az előző verziót.</li>
      </ol>
    </div>
  </form>
  <aside class="side stack">
    <section class="card stack">
      <h2>Előzmények</h2>
      <?php foreach ($history as $h): ?>
        <div class="tl"><i></i><span><strong>v<?= e($h['prev_version']) ?> → v<?= e($h['version']) ?></strong><br><span class="small"><?= e($h['filename']) ?><?= $h['notes'] ? ' · ' . e($h['notes']) : '' ?></span><br><span class="muted small"><?= e($h['contact_name']) ?>, <?= e(hu_dt($h['created_at'])) ?></span></span></div>
      <?php endforeach; ?>
      <?php if (!$history): ?><p class="muted small">Még nem volt frissítés.</p><?php endif; ?>
    </section>
    <section class="card stack">
      <h2>Mentések</h2>
      <?php foreach (array_slice($backups, 0, 10) as $bk): ?>
        <form method="post" class="listrow tight" onsubmit="return confirm('Visszaállítod ezt a mentést?')">
          <?= csrf_field() ?><input type="hidden" name="action" value="rollback"><input type="hidden" name="backup" value="<?= e($bk['name']) ?>">
          <span class="small"><?= e(date('Y. m. d. H:i', $bk['time'])) ?><br><span class="muted"><?= e(preg_replace('/^backup-\d+-\d+-/', '', $bk['name'])) ?> · <?= round($bk['size'] / 1048576, 1) ?> MB</span></span>
          <button class="btn sm">Visszaállítás</button>
        </form>
      <?php endforeach; ?>
      <?php if (!$backups): ?><p class="muted small">Az első frissítéskor jön létre.</p><?php endif; ?>
    </section>
  </aside>
</div>
