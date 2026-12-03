<?php
/** @var string $content */
$me = current_user();
$tabsApps = $me ? array_slice(visible_apps($me), 0, 4) : [];
$cur = $GLOBALS['r'] ?? 'home';
$curApp = $cur === 'app' ? get('k') : '';
$isApp = $cur === 'app';
$flashes = take_flash();
?><!doctype html>
<html lang="hu">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#070E1C">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Frakció">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e(($pageTitle ? $pageTitle . ' · ' : '') . 'Frakció') ?></title>
<link rel="manifest" href="manifest.json">
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap">
<link rel="stylesheet" href="assets/app.css?v=<?= e(APP_VERSION) ?>">
</head>
<body class="<?= $isApp ? 'in-app' : '' ?>">
<div class="bg"><div class="bg-grid"></div></div>
<header class="top">
  <a class="brand" href="<?= e(url('home')) ?>"><span class="logo"><?= icon('grid', 20, '#140C02', 2.2) ?></span><span class="disp">Frakció</span></a>
  <nav class="toptabs">
    <a href="<?= e(url('home')) ?>" class="<?= $cur === 'home' ? 'on' : '' ?>" style="--c:#F28C28"><?= icon('home', 17) ?> Kezdőlap</a>
    <?php foreach ($tabsApps as $a): ?>
      <a href="<?= e(url('app', ['k' => $a['akey']])) ?>" class="<?= $curApp === $a['akey'] ? 'on' : '' ?>" style="--c:<?= e($a['color']) ?>"><?= icon($a['icon'], 17) ?> <?= e(app_tab_label($a)) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="top-r">
    <?php if (can_push($me)): ?><a class="iconbtn" href="<?= e(url('send')) ?>" title="Üzenet küldése"><?= icon('send', 18) ?></a><?php endif; ?>
    <details class="menu">
      <summary class="avatar" title="<?= e($me['name']) ?>"><?= e(initials($me['name'] ?: $me['email'])) ?></summary>
      <div class="menu-pop">
        <div class="menu-who"><b><?= e($me['name'] ?: $me['email']) ?></b><span><?= e(ROLES[$me['role']] ?? '') ?></span></div>
        <a href="<?= e(url('profile')) ?>"><?= icon('user', 17) ?> Profil és jelszó</a>
        <a href="<?= e(url('notifications')) ?>"><?= icon('bell', 17) ?> Értesítések</a>
        <?php if (can_push($me)): ?><a href="<?= e(url('send')) ?>"><?= icon('send', 17) ?> Üzenet küldése</a><?php endif; ?>
        <?php if (is_foadmin($me)): ?>
          <a href="<?= e(url('users')) ?>"><?= icon('users', 17) ?> Felhasználók</a>
          <a href="<?= e(url('settings')) ?>"><?= icon('cog', 17) ?> Beállítások</a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('out', 17) ?> Kilépés</button></form>
      </div>
    </details>
  </div>
</header>
<?php if ($flashes): ?><div class="flashes"><?php foreach ($flashes as [$t, $m]): ?><div class="flash <?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
<main class="<?= $isApp ? 'appmain' : 'page' ?>"><?= $content ?></main>
<nav class="tabs">
  <a href="<?= e(url('home')) ?>" class="tab <?= $cur === 'home' ? 'on' : '' ?>" style="--c:#F28C28"><span class="pip"></span><?= icon('home', 22) ?><span>Kezdőlap</span></a>
  <?php foreach ($tabsApps as $a): ?>
    <a href="<?= e(url('app', ['k' => $a['akey']])) ?>" class="tab <?= $curApp === $a['akey'] ? 'on' : '' ?>" style="--c:<?= e($a['color']) ?>"><span class="pip"></span><?= icon($a['icon'], 22) ?><span><?= e(app_tab_label($a)) ?></span></a>
  <?php endforeach; ?>
</nav>
<script src="assets/app.js?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
