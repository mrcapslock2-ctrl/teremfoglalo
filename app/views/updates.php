<?php require __DIR__ . '/_tabs.php'; ?>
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
      <div class="row between"><h2>Előzmények</h2>
        <?php if ($history): ?><form method="post" onsubmit="return confirm('Törlöd az előzmények listáját? A mentéseket ez nem érinti.')"><?= csrf_field() ?><input type="hidden" name="action" value="clear_history"><button class="btn sm">Lista törlése</button></form><?php endif; ?>
      </div>
      <?php foreach ($history as $h): ?>
        <div class="tl"><i></i><span><strong>v<?= e($h['prev_version']) ?> → v<?= e($h['version']) ?></strong><br><span class="small"><?= e($h['filename']) ?><?= $h['notes'] ? ' · ' . e($h['notes']) : '' ?></span><br><span class="muted small"><?= e($h['contact_name']) ?>, <?= e(hu_dt($h['created_at'])) ?></span></span></div>
      <?php endforeach; ?>
      <?php if (!$history): ?><p class="muted small">Még nem volt frissítés.</p><?php endif; ?>
    </section>
    <section class="card stack">
      <div class="row between"><h2>Mentések</h2><span class="muted small"><?= count($backups) ?> db · <?= round(array_sum(array_column($backups, 'size')) / 1048576, 1) ?> MB</span></div>
      <?php if (count($backups) > 1): ?>
      <form method="post" onsubmit="return confirm('Törlöd az összes mentést a legutóbbi kivételével? Ezek nem állíthatók vissza.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_old_backups"><button class="btn sm danger">Régiek törlése (a legutóbbi marad)</button></form>
      <?php endif; ?>
      <?php foreach ($backups as $bk): ?>
        <form method="post" class="listrow tight">
          <?= csrf_field() ?><input type="hidden" name="action" value="rollback"><input type="hidden" name="backup" value="<?= e($bk['name']) ?>">
          <span class="small"><?= e(date('Y. m. d. H:i', $bk['time'])) ?><br><span class="muted"><?= e(preg_replace('/^backup-\d+-\d+-/', '', $bk['name'])) ?> · <?= round($bk['size'] / 1048576, 1) ?> MB</span></span>
          <span class="row">
            <button class="btn sm" onclick="return confirm('Visszaállítod ezt a mentést?')">Visszaállítás</button>
            <button class="btn sm danger" formaction="<?= e(url('updates')) ?>" name="action" value="delete_backup" onclick="return confirm('Törlöd ezt a mentést? Nem állítható vissza.')">Törlés</button>
          </span>
        </form>
      <?php endforeach; ?>
      <?php if (!$backups): ?><p class="muted small">Az első frissítéskor jön létre.</p><?php endif; ?>
    </section>
  </aside>
</div>
