<?php
$me = current_user();
$active = get('r');
$nav = [];
if ($me) {
    $nav[] = ['', 'Naptár'];
    $nav[] = ['my', 'Foglalásaim'];
    if (can_approve($me)) {
        $ids = approvable_room_ids($me) ?: [0];
        $cnt = (int)qv("SELECT COUNT(*) FROM bookings WHERE status = 'pending' AND room_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")", $ids);
        $nav[] = ['approvals', 'Jóváhagyás', $cnt];
    }
    if (is_staff($me)) { $nav[] = ['admin', 'Összes foglalás']; $nav[] = ['stats', 'Statisztika']; }
    if (is_admin($me)) $nav[] = ['rooms', 'Termek'];
    if (is_staff($me)) $nav[] = ['settings', 'Beállítások'];
}
$isActive = fn($r) => $active === $r || ($r === '' && $active === 'calendar') || ($r === 'settings' && in_array($active, ['users', 'updates', 'preview', 'display_settings', 'data_backup', 'audit', 'mail_templates'], true));
?><!doctype html>
<html lang="hu">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0F2342">
<title><?= e(($pageTitle ? $pageTitle . ' – ' : '') . 'Teremfoglaló') ?></title>
<link rel="manifest" href="manifest.json">
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Teremfoglaló">
<meta name="application-name" content="Teremfoglaló">
<meta name="format-detection" content="telephone=no">
<link rel="stylesheet" href="assets/app.css?v=<?= e(APP_VERSION) ?>">
</head>
<body data-csrf="<?= e(csrf_token()) ?>">
<header class="topbar">
  <div class="topbar-in">
    <a class="brand" href="<?= e(url()) ?>">
      <span class="logo" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0F2342" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></svg></span>
      Teremfoglaló
      <?php if ($me && $me['role'] !== 'user'): ?><span class="role-badge"><?= e(ROLES[$me['role']]) ?></span><?php endif; ?>
    </a>
    <?php if ($me): ?>
    <nav class="mainnav" aria-label="Fő menü">
      <?php foreach ($nav as $n): ?>
        <a href="<?= e(url($n[0])) ?>" class="<?= $isActive($n[0]) ? 'on' : '' ?>"><?= e($n[1]) ?><?php if (!empty($n[2])): ?> <span class="count"><?= (int)$n[2] ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="usermenu">
      <a href="<?= e(url('profile')) ?>" class="me"><span class="avatar"><?= e(initials($me['contact_name'])) ?></span><span class="me-name"><?= e($me['contact_name']) ?></span></a>
      <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button class="linkbtn">Kilépés</button></form>
    </div>
    <?php endif; ?>
  </div>
</header>
<?php if ($me && in_preview()): ?>
<div class="preview-banner"><div class="wrap push-in">
  <span><strong>Előnézet: így látja az oldalt egy „<?= e(ROLES[$me['role']]) ?>”.</strong> Semmi nem menthető, a gombok nem működnek.</span>
  <form method="post" action="<?= e(url('preview_end')) ?>"><?= csrf_field() ?><button class="btn sm">Vissza a főadmin nézethez</button></form>
</div></div>
<?php endif; ?>
<?php if ($me): ?>
<div id="push-banner" class="push-banner" hidden>
  <div class="wrap push-in">
    <span><strong>Kérsz értesítést?</strong> <?= can_approve($me) || is_admin($me) ? 'Azonnal szólunk, ha új foglalás érkezik.' : 'Szólunk, amint jóváhagyták az igényed.' ?></span>
    <span class="row">
      <button class="btn primary sm" id="push-on">Bekapcsolom</button>
      <button class="btn sm" id="push-later">Most nem</button>
    </span>
  </div>
</div>
<div id="install-banner" class="push-banner install-banner" hidden>
  <div class="wrap push-in">
    <span class="row"><img src="assets/icon-192.png" alt="" width="36" height="36" class="appicon"><span><strong>Teremfoglaló a telefonodon</strong> <span class="ib-text">Tedd ki a kezdőképernyőre, és appként nyílik meg.</span></span></span>
    <span class="row">
      <button class="btn primary sm" id="install-on" type="button">Telepítés</button>
      <button class="btn sm" id="install-later" type="button">Most nem</button>
    </span>
  </div>
</div>
<?php endif; ?>
<div id="ios-sheet" class="ios-sheet" hidden role="dialog" aria-modal="true" aria-labelledby="ios-t">
  <div class="ios-card">
    <h3 id="ios-t">Telepítés iPhone-ra / iPadre</h3>
    <ol>
      <li>Nyisd meg az oldalt <strong>Safariban</strong>.</li>
      <li>Koppints a <strong>Megosztás</strong> gombra <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Megosztás ikon"><path d="M12 3v13M7 8l5-5 5 5M5 12v8h14v-8"/></svg> (alul középen).</li>
      <li>Válaszd a <strong>Főképernyőhöz adás</strong> lehetőséget, majd a <strong>Hozzáadás</strong> gombot.</li>
      <li>Ezután a kezdőképernyőről indítsd – így az értesítések is működnek.</li>
    </ol>
    <button class="btn primary" type="button" id="ios-close">Rendben</button>
  </div>
</div>
<main class="wrap">
  <?php foreach (take_flash() as [$t, $m]): ?><div class="alert <?= e($t) ?>" role="status"><?= e($m) ?></div><?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="foot wrap">Teremfoglaló · v<?= e(APP_VERSION) ?></footer>
<script src="assets/app.js?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
