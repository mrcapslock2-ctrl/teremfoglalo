<?php require __DIR__ . '/_tabs.php';
$by = ['hv' => [], 'sajto' => []];
foreach (rooms() as $rm) $by[$rm['approver_role']][] = $rm['name'];
$rl = fn($k) => $by[$k] ? 'Jóváhagyja: ' . implode(', ', $by[$k]) . '.' : 'Jelenleg nincs hozzá rendelt terem.';
$roles = [
  'user' => ['Munkatárs', 'Termet foglal és bejelentőt küld.', ['Naptár: mások foglalásainál csak „Foglalt”, a sajátjainál minden részlet', 'Foglalásaim, rendezvénybejelentő, visszaigazolás', 'Saját naptárba (Google Naptár) link', 'Profil: saját adatai, push értesítések']],
  'admin' => ['Admin', 'Látja és kezeli az összes foglalást.', ['Naptár: minden foglalás neve és foglalója', 'Összes foglalás: ki és mikor rögzítette, export, kijelző (F11)', 'Beállítások › Felhasználók: meghívás, szerkesztés, letiltás', 'Termek: jóváhagyó és nyomtatvány beállítása']],
  'hv' => ['Hivatalvezetés', $rl('hv'), ['Jóváhagyás: csak a hozzá rendelt termek kérelmei', 'Naptár és összes foglalás: minden részlet', 'Kijelző (F11) és a hírszalag szerkesztése (Beállítások › Kijelző)', 'Push értesítés új kérelemről']],
  'sajto' => ['Sajtóosztály', $rl('sajto'), ['Jóváhagyás: csak a hozzá rendelt termek kérelmei', 'Naptár és összes foglalás: minden részlet', 'Kijelző (F11) és a hírszalag szerkesztése (Beállítások › Kijelző)', 'Push értesítés új kérelemről']],
];
?>
<div class="pagehead"><div><h1>Nézet szerepkörönként</h1><p class="muted">Nézd meg az oldalt úgy, ahogy egy adott szerepkörű felhasználó látja. Előnézetben semmi nem menthető, és egy kattintással visszaléphetsz.</p></div></div>
<div class="rolegrid">
  <?php foreach ($roles as $k => [$name, $desc, $items]): ?>
  <form method="post" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="role" value="<?= e($k) ?>">
    <div><h2><?= e($name) ?></h2><p class="muted small" style="margin:4px 0 0"><?= e($desc) ?></p></div>
    <ul class="small stack-s" style="margin:0;padding-left:18px"><?php foreach ($items as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
    <div style="margin-top:auto"><button class="btn primary">Megnézem így</button></div>
  </form>
  <?php endforeach; ?>
</div>
