<?php require __DIR__ . '/_tabs.php'; $last = $list[0] ?? null; ?>
<div class="pagehead"><div><h1>Adatmentés</h1>
  <p class="muted">Minden nap automatikusan mentés készül az összes adatról (foglalások, felhasználók, beállítások) és a kitöltött PDF-ekről. Az utolsó <?= DATA_BACKUP_KEEP ?> napi mentés marad meg.</p></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><button class="btn primary">Mentés most</button></form></div>
<?php if ($last): ?><div class="alert ok">Legutóbbi mentés: <strong><?= e(date('Y. m. d. H:i', $last['time'])) ?></strong></div><?php else: ?><div class="alert info">Még nincs mentés. Az első automatikus mentés a mai napon elkészül, vagy kattints a „Mentés most” gombra.</div><?php endif; ?>
<div class="card nopad">
  <?php foreach ($list as $b): $kind = str_contains($b['name'], '-auto') ? 'Automatikus' : (str_contains($b['name'], '-elotte') ? 'Visszaállítás előtti' : 'Kézi'); ?>
  <div class="listrow">
    <div><strong><?= e(date('Y. m. d. H:i', $b['time'])) ?></strong> <span class="badge <?= $kind === 'Automatikus' ? 'st-muted' : 'st-info' ?>"><?= $kind ?></span><div class="muted small"><?= round($b['size'] / 1048576, 2) ?> MB</div></div>
    <div class="row wr">
      <a class="btn sm" href="<?= e(url('data_backup', ['download' => $b['name']])) ?>">Letöltés</a>
      <form method="post" onsubmit="return confirm('Visszaállítod az adatokat erre az állapotra? A mostani adatok felülíródnak (előtte erről is mentés készül).')"><?= csrf_field() ?><input type="hidden" name="action" value="restore"><input type="hidden" name="name" value="<?= e($b['name']) ?>"><button class="btn sm">Visszaállítás</button></form>
      <form method="post" onsubmit="return confirm('Törlöd ezt a mentést?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="name" value="<?= e($b['name']) ?>"><button class="btn sm danger">Törlés</button></form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (!$list): ?><div class="empty">Nincs mentés.</div><?php endif; ?>
</div>
<details class="small mt">
  <summary>Időzítés pontosítása (rendszergazdának)</summary>
  <p class="muted">A mentések és az emlékeztetők akkor futnak, amikor valaki megnyitja az oldalt (legfeljebb 5 percenként). Ha éjszaka senki nem használja, a reggeli első látogatás indítja őket. Pontos időzítéshez a szerveren egy ütemezett feladat hívja meg ezt a címet 5 percenként:</p>
  <input class="ro mono" readonly value="<?= e(base_url() . '/cron.php?key=' . setting('cron_key', '')) ?>" onclick="this.select()">
</details>
