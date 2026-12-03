<?php $flashes = take_flash(); ?><!doctype html>
<html lang="hu">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#070E1C">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Frakció">
<title><?= e(($pageTitle ? $pageTitle . ' · ' : '') . 'Frakció') ?></title>
<link rel="manifest" href="manifest.json">
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap">
<link rel="stylesheet" href="assets/app.css?v=<?= e(APP_VERSION) ?>">
</head>
<body class="bare">
<div class="bg"><div class="bg-grid"></div></div>
<main class="auth">
  <div class="auth-head">
    <span class="logo big"><?= icon('grid', 38, '#140C02', 2) ?></span>
    <div class="disp auth-title">Fidesz-frakció</div>
    <div class="muted">Egy belépés minden alkalmazáshoz</div>
  </div>
  <?php foreach ($flashes as [$t, $m]): ?><div class="flash <?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="auth-foot"><?= icon('lock', 13) ?> <?= e(parse_url(base_url(), PHP_URL_HOST) ?: '') ?> · titkosított kapcsolat</footer>
<script src="assets/app.js?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
