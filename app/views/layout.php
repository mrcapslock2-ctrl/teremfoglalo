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
$isActive = fn($r) => $active === $r || ($r === '' && $active === 'calendar') || ($r === 'settings' && in_array($active, ['users', 'updates', 'preview', 'display_settings', 'data_backup', 'audit', 'mail_templates', 'duties', 'messages'], true));
?><!doctype html>
<html lang="hu">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0F2342">
<meta name="color-scheme" content="light dark">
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
<script>(function(){try{var t=localStorage.getItem('theme')||'auto';var d=t==='dark'||(t==='auto'&&matchMedia('(prefers-color-scheme: dark)').matches);if(d)document.documentElement.classList.add('dark');}catch(e){}})();</script>
<link rel="stylesheet" href="assets/app.css?v=<?= e(APP_VERSION) ?>">
<link rel="stylesheet" href="assets/dark.css?v=<?= e(APP_VERSION) ?>">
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
      <button type="button" class="themebtn" id="themebtn" aria-label="Sötét / világos mód" title="Sötét / világos mód">
        <svg class="i-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="i-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>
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
<?php
$sentModal = null;
if ($me && !empty($_SESSION['sent_modal']) && !in_preview()) {
    $sm = $_SESSION['sent_modal']; unset($_SESSION['sent_modal']);
    $sb = booking((int)$sm['id']);
    if ($sb && (int)$sb['user_id'] === (int)$me['id']) $sentModal = $sb + ['_count' => (int)$sm['count'], '_mod' => !empty($sm['mod']), '_changes' => $sm['changes'] ?? [], '_hold' => !empty($sm['hold'])];
}
if ($sentModal): $firstName = preg_split('/\s+/u', trim($sentModal['contact_name']))[1] ?? $sentModal['contact_name']; ?>
<div class="sentmodal" id="sent-modal" role="dialog" aria-modal="true" aria-labelledby="sent-t">
  <div class="sentcard">
    <div class="sent-head">
      <div class="sent-check"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#0F2342" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></div>
      <?php if ($sentModal['_hold']): ?>
      <h2 id="sent-t">Előfoglaltad, <?= e($firstName) ?>!</h2>
      <p>Az időpont <strong><?= e(hold_left_text((string)$sentModal['hold_until'])) ?>-ig</strong> a tiéd, addig senki más nem foglalhatja le. Ha megvannak a részletek, véglegesítsd – akkor megy jóváhagyásra.</p>
      <?php elseif ($sentModal['_mod']): ?>
      <h2 id="sent-t">Módosítási szándékodat fogadtuk</h2>
      <p>Köszönjük, <?= e($firstName) ?>! A módosított foglalást továbbítottuk <?php $ap = APPROVER_ROLES[$sentModal['approver_role']] ?? null; ?><?= $ap ? 'a <strong>' . e($ap . (preg_match('/[eéiíöőüű][^aáoóuú]*$/u', $ap) ? 'nek' : 'nak')) . '</strong>' : '' ?> jóváhagyásra. Amíg el nem bírálják, a foglalás jóváhagyásra vár.</p>
      <?php else: ?>
      <h2 id="sent-t">Köszönjük, <?= e($firstName) ?>!</h2>
      <p><?= $sentModal['_count'] > 1 ? 'Az ismétlődő foglalásod (' . (int)$sentModal['_count'] . ' alkalom) beérkezett' : 'A rendezvénybejelentőd beérkezett' ?>, és továbbítottuk a <?php $ap = APPROVER_ROLES[$sentModal['approver_role']] ?? null; ?><strong><?= e($ap ? $ap . (preg_match('/[eéiíöőüű][^aáoóuú]*$/u', $ap) ? 'nek' : 'nak') : 'jóváhagyónak') ?></strong> jóváhagyásra.</p>
      <?php endif; ?>
      <span class="sent-ref"><?= e($sentModal['ref']) ?></span>
    </div>
    <div class="sent-body">
      <div class="sent-cap">Foglalásod állapota</div>
      <?= booking_tracker($sentModal) ?>
      <div class="sent-box">
        <strong><?= e($sentModal['room_name']) ?></strong>
        <span><?= e(hu_date($sentModal['bdate'])) ?> · <?= e($sentModal['start_time'] . '–' . $sentModal['end_time']) ?></span>
        <span class="muted"><?= e($sentModal['title']) ?><?= (int)$sentModal['headcount'] ? ' · ' . (int)$sentModal['headcount'] . ' fő' : '' ?></span>
        <?php if ($sentModal['_changes']): ?><span class="sent-chg">Módosítva: <?= e(implode(', ', $sentModal['_changes'])) ?></span><?php endif; ?>
      </div>
      <p class="sent-note"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0F2342" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4z"/><path d="M4 6l8 7 8-7"/></svg>
        <span><?= $sentModal['_hold'] ? 'A lejárat előtt 2 órával e-mailben és push értesítésben szólunk. Ha nem véglegesíted, az időpont magától felszabadul.' : ($sentModal['_mod'] ? 'A frissített bejelentőt (PDF) elküldtük e-mailben.' : 'A kitöltött bejelentőt (PDF) elküldtük e-mailben.') ?> <?= $sentModal['_hold'] ? '' : 'A döntésről e-mailben és push értesítésben szólunk. Az állapotot a főoldalon is követheted.' ?></span></p>
    </div>
    <div class="sent-foot">
      <?php if ($sentModal['_hold']): ?><a class="btn primary" href="<?= e(url('new', ['edit' => $sentModal['id']])) ?>">Véglegesítés most</a><button type="button" class="btn" data-close>Később</button><?php else: ?>
      <button type="button" class="btn primary" data-close>Rendben</button><?php endif; ?>
      <?php if (!$sentModal['_mod'] && !$sentModal['_hold']): ?><a class="btn" href="<?= e(url('booking', ['id' => $sentModal['id']])) ?>">Foglalás megtekintése</a><?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>
<script src="assets/app.js?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
