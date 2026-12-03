<h1 class="disp h1">Beállítások</h1>
<div class="chips filter">
  <?php foreach (['apps' => 'Alkalmazások', 'update' => 'Oldal frissítése', 'log' => 'Napló', 'api' => 'Kapcsolat más oldalakkal'] as $k => $l): ?>
    <a class="fchip <?= $tab === $k ? 'on' : '' ?>" href="<?= e(url('settings', ['tab' => $k])) ?>"><?= e($l) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($tab === 'apps'): ?>
<form method="post" class="stack">
  <?= csrf_field() ?><input type="hidden" name="act" value="apps">
  <?php $list = $apps; $list[] = ['id' => 0, 'name' => '', 'tab_label' => '', 'description' => '', 'url' => '', 'icon' => 'doc', 'color' => '#0EA5E9', 'open_mode' => 'frame', 'sort' => count($apps) + 1, 'active' => 1, 'akey' => ''];
  foreach ($list as $a): $id = (int)$a['id']; $k = $id ?: 'new'; ?>
  <details class="card appedit" <?= $id ? '' : '' ?>>
    <summary><span class="sq sm" style="background:<?= e($a['color']) ?>"><?= icon($a['icon'], 16, '#fff') ?></span><b><?= $id ? e($a['name']) : '+ Új alkalmazás hozzáadása' ?></b><?php if ($id && !$a['active']): ?><span class="pill" style="--c:#888">kikapcsolva</span><?php endif; ?></summary>
    <?php if (!$id): ?><input type="hidden" name="a[0][new]" value="1"><?php endif; ?>
    <div class="grid2">
      <label>Név<input name="a[<?= $id ?>][name]" value="<?= e($a['name']) ?>"></label>
      <label>Fül felirata (rövid)<input name="a[<?= $id ?>][tab_label]" value="<?= e($a['tab_label']) ?>" maxlength="30"></label>
    </div>
    <label>Cím (URL)<input name="a[<?= $id ?>][url]" value="<?= e($a['url']) ?>" placeholder="https://…"></label>
    <label>Leírás<input name="a[<?= $id ?>][description]" value="<?= e($a['description']) ?>"></label>
    <div class="grid3">
      <label>Ikon<select name="a[<?= $id ?>][icon]"><?php foreach (ICON_LABELS as $ik => $il): ?><option value="<?= e($ik) ?>" <?= $a['icon'] === $ik ? 'selected' : '' ?>><?= e($il) ?></option><?php endforeach; ?></select></label>
      <label>Szín<input type="color" name="a[<?= $id ?>][color]" value="<?= e($a['color']) ?>"></label>
      <label>Sorrend<input type="number" name="a[<?= $id ?>][sort]" value="<?= (int)$a['sort'] ?>"></label>
    </div>
    <label>Megnyitás
      <select name="a[<?= $id ?>][open_mode]">
        <option value="frame" <?= $a['open_mode'] === 'frame' ? 'selected' : '' ?>>A Frakció oldalon belül</option>
        <option value="tab" <?= $a['open_mode'] === 'tab' ? 'selected' : '' ?>>Új lapon</option>
      </select>
    </label>
    <div class="lbl">Alapból kik látják?</div>
    <div class="chips">
      <?php foreach (ROLES as $rk => $rl): ?><label class="chip-check" style="--c:<?= e(ROLE_COLORS[$rk]) ?>"><input type="checkbox" name="a[<?= $id ?>][roles][]" value="<?= e($rk) ?>" <?= ($id ? !empty($roleMap[$rk][$id]) : true) ? 'checked' : '' ?>><span><?= e($rl) ?></span></label><?php endforeach; ?>
    </div>
    <label class="check"><input type="checkbox" name="a[<?= $id ?>][active]" value="1" <?= $a['active'] ? 'checked' : '' ?>> Bekapcsolva</label>
  </details>
  <?php endforeach; ?>
  <p class="muted small">Az első négy alkalmazás kerül a fülsorba, a többi a kezdőlapon érhető el. Ha egy oldal a Frakción belül nem tölt be, állítsd „Új lapon” megnyitásra.</p>
  <button class="btn primary">Mentés</button>
</form>
<?php foreach ($apps as $a): ?>
  <form method="post" class="inline-del" onsubmit="return confirm('Biztosan törlöd: <?= e($a['name']) ?>?')"><?= csrf_field() ?><input type="hidden" name="act" value="app_delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="link small">Törlés: <?= e($a['name']) ?></button></form>
<?php endforeach; ?>

<?php elseif ($tab === 'update'): ?>
<div class="card stack">
  <div class="row-between"><b>Jelenlegi verzió</b><span class="pill" style="--c:#14A37F"><?= e(APP_VERSION) ?></span></div>
  <form method="post" enctype="multipart/form-data" class="stack">
    <?= csrf_field() ?><input type="hidden" name="act" value="update">
    <label>Frissítőcsomag (.zip)<input type="file" name="zip" accept=".zip" required></label>
    <label>Megjegyzés (nem kötelező)<input name="notes"></label>
    <p class="muted small">Előtte automatikus mentés készül. A beállítások, a felhasználók és az üzenetek nem változnak.</p>
    <button class="btn primary">Frissítés</button>
  </form>
</div>
<?php if ($hist): ?><div class="sec">Korábbi frissítések</div>
  <?php foreach ($hist as $h): ?><div class="card hist"><b><?= e($h['prev_version']) ?> → <?= e($h['version']) ?></b><div class="muted small"><?= e($h['created_at']) ?> · <?= e($h['name'] ?? '') ?> · <?= e($h['filename']) ?></div></div><?php endforeach; ?>
<?php endif; ?>
<?php if ($backups): ?><div class="sec">Mentések</div>
  <?php foreach ($backups as $b): ?>
    <div class="card hist row-between"><span class="small"><?= e($b['name']) ?> · <?= round($b['size'] / 1024) ?> KB</span>
      <span class="btns">
        <form method="post" onsubmit="return confirm('Visszaállítod ezt a változatot?')"><?= csrf_field() ?><input type="hidden" name="act" value="rollback"><input type="hidden" name="file" value="<?= e($b['name']) ?>"><button class="btn sm">Visszaállítás</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="backup_delete"><input type="hidden" name="file" value="<?= e($b['name']) ?>"><button class="btn sm">Törlés</button></form>
      </span></div>
  <?php endforeach; ?>
<?php endif; ?>

<?php elseif ($tab === 'log'): ?>
<div class="card">
  <?php foreach ($log as $l): ?>
    <div class="logrow"><span class="muted small"><?= e(substr($l['created_at'], 0, 16)) ?></span><b class="small"><?= e(AUDIT_LABELS[$l['action']] ?? $l['action']) ?></b><span class="small"><?= e($l['name'] ?: ($l['email'] ?: '–')) ?><?= $l['detail'] ? ' · ' . e($l['detail']) : '' ?></span></div>
  <?php endforeach; ?>
  <?php if (!$log): ?><p class="muted small">Még üres.</p><?php endif; ?>
</div>

<?php elseif ($tab === 'api'): ?>
<div class="card stack">
  <b>Push küldése más oldalakról</b>
  <p class="small muted">A Teremfoglaló és a többi oldal később ezen keresztül tud értesítést küldeni a Frakció appba. Ehhez az adott oldalon kell majd beállítani ezt a címet és kulcsot – most még semmit nem kell tenned.</p>
  <label>Cím<input readonly value="<?= e(abs_url('api_push')) ?>"></label>
  <label>Kulcs<div class="copyrow"><input readonly value="<?= e($token) ?>" id="tok"><button type="button" class="btn sm" data-copy="#tok">Másolás</button></div></label>
  <details><summary class="small link">Példa kérés</summary><pre class="code">POST <?= e(abs_url('api_push')) ?>

X-Frakcio-Token: <?= e(substr($token, 0, 6)) ?>…
Content-Type: application/json

{"app":"<?= e($apps[0]['akey'] ?? 'termek') ?>","title":"Jóváhagyva","body":"Sajtótájékoztató, dec. 5.","emails":["kovacs.anna@…"]}</pre></details>
  <form method="post" onsubmit="return confirm('Új kulcs után a régi nem működik. Folytatod?')"><?= csrf_field() ?><input type="hidden" name="act" value="token"><button class="btn sm">Új kulcs</button></form>
</div>
<?php endif; ?>
