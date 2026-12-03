<?php
/** Full-screen signage page (F11). Standalone – no site layout. Variables: $now, $next, $roomsState, $today, $later, $laterLabel */
$fmtUntil = function (string $date, string $time) use ($now): string {
    $mins = (int)floor((strtotime("$date $time") - $now) / 60);
    if ($mins <= 0) return 'Most kezdődik';
    if ($mins < 60) return $mins . ' perc múlva kezdődik';
    if ($date === date('Y-m-d', $now)) return intdiv($mins, 60) . ' óra ' . ($mins % 60) . ' perc múlva';
    if ($date === date('Y-m-d', strtotime('+1 day', $now))) return 'Holnap ' . $time;
    return hu_short($date) . ' ' . $time;
};
$light = fn($c) => 'color-mix(in srgb, ' . $c . ' 55%, white)';
?><!doctype html>
<html lang="hu">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="refresh" content="60">
<title>Mai események – Teremfoglaló</title>
<style>
html,body{margin:0;height:100%;background:#0A1A33;overflow:hidden}
body{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#fff}
#stage{width:1920px;height:1080px;box-sizing:border-box;padding:48px 64px;display:flex;flex-direction:column;gap:36px;transform-origin:0 0;position:absolute;top:0;left:0}
.hd{display:flex;align-items:center;justify-content:space-between}
.brand{display:flex;align-items:center;gap:20px;font-size:40px;font-weight:700}
.logo{width:64px;height:64px;border-radius:16px;background:#F28C28;display:flex;align-items:center;justify-content:center}
.clock{font-size:72px;font-weight:700;line-height:1;letter-spacing:-.02em;text-align:right}
.date{font-size:24px;color:#9FB0CC;margin-top:6px;text-align:right}
.main{flex:1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:36px;min-height:0}
.left{grid-column:span 2;display:flex;flex-direction:column;gap:36px;min-height:0}
.hero{background:#14305C;border-radius:28px;padding:40px 48px;display:flex;flex-direction:column;gap:18px;border-left:12px solid #F28C28}
.hero .row{display:flex;align-items:center;justify-content:space-between;gap:24px}
.lbl{font-size:24px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#F28C28}
.until{font-size:26px;font-weight:700;padding:10px 22px;border-radius:999px;background:#F28C28;color:#0F2342;white-space:nowrap}
.title{font-size:72px;font-weight:700;line-height:1.05;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.meta{display:flex;gap:48px;font-size:32px;color:#DCE4F2;flex-wrap:wrap}
.meta b{color:#fff}
.dot{display:inline-block;width:20px;height:20px;border-radius:6px;margin-right:14px;vertical-align:middle}
.sub{font-size:24px;color:#9FB0CC}
.rooms{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:24px}
.room{background:#102544;border-radius:22px;padding:26px 30px;display:flex;flex-direction:column;gap:12px;border-top:8px solid}
.room .row{display:flex;align-items:center;justify-content:space-between;gap:16px}
.rn{font-size:30px;font-weight:700}
.badge{font-size:22px;font-weight:700;padding:8px 18px;border-radius:999px;white-space:nowrap}
.free{background:#1F5C45;color:#BFF0D9}.busy{background:#5C1F1F;color:#FFC9C9}
.l1{font-size:24px;color:#DCE4F2;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.l2{font-size:22px;color:#9FB0CC;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.side{background:#102544;border-radius:28px;padding:36px;display:flex;flex-direction:column;gap:10px;min-height:0;overflow:hidden}
.sh{font-size:24px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#9FB0CC;margin-bottom:8px}
.sh.mt{margin-top:22px}
.ev{display:flex;gap:20px;padding:16px 0;border-bottom:1px solid #1E3A66}
.ev .t{font-size:32px;font-weight:700;width:104px;flex-shrink:0}
.ev .n{font-size:26px;font-weight:600;line-height:1.25}
.ev .r{font-size:21px;color:#9FB0CC;margin-top:4px;display:flex;align-items:center;gap:10px}
.ev .r i{width:14px;height:14px;border-radius:4px;display:inline-block}
.ev.dim .t,.ev.dim .n{color:#DCE4F2}.ev.dim .t{font-size:28px}.ev.dim .n{font-size:24px}
.empty{font-size:24px;color:#6F82A6;padding:12px 0}
.nohero{background:#102544;border-radius:28px;padding:48px;font-size:40px;color:#9FB0CC}
</style>
</head>
<body>
<div id="stage">
  <div class="hd">
    <div class="brand"><span class="logo"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#0F2342" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></svg></span>Mai események</div>
    <div><div class="clock" id="clock"><?= date('H:i', $now) ?></div><div class="date"><?= e(hu_date(date('Y-m-d', $now))) ?></div></div>
  </div>
  <div class="main">
    <div class="left">
      <?php if ($next): ?>
      <section class="hero">
        <div class="row"><span class="lbl">Következő esemény</span><span class="until"><?= e($fmtUntil($next['bdate'], $next['start_time'])) ?></span></div>
        <div class="title"><?= e($next['title']) ?></div>
        <div class="meta">
          <span><i class="dot" style="background:<?= e($light($next['room_color'])) ?>"></i><?= e($next['room_name']) ?></span>
          <b><?= e($next['start_time'] . ' – ' . $next['end_time']) ?></b>
          <span><?= (int)$next['headcount'] ?> fő</span>
        </div>
        <div class="sub">Szervező: <?= e($next['organizer']) ?> · Beléptetés: <?= e($next['entry_name']) ?></div>
      </section>
      <?php else: ?>
      <section class="nohero">A következő napokban nincs engedélyezett esemény.</section>
      <?php endif; ?>
      <section class="rooms">
        <?php foreach ($roomsState as $r): ?>
        <div class="room" style="border-top-color:<?= e($light($r['color'])) ?>">
          <div class="row"><span class="rn"><?= e($r['name']) ?></span><span class="badge <?= $r['free'] ? 'free' : 'busy' ?>"><?= $r['free'] ? 'Szabad' : 'Foglalt' ?></span></div>
          <div class="l1"><?= e($r['line1']) ?></div>
          <div class="l2"><?= e($r['line2']) ?></div>
        </div>
        <?php endforeach; ?>
      </section>
    </div>
    <aside class="side">
      <div class="sh">Ma még</div>
      <?php foreach ($today as $ev): ?>
        <div class="ev"><div class="t"><?= e($ev['start_time']) ?></div><div><div class="n"><?= e($ev['title']) ?></div><div class="r"><i style="background:<?= e($light($ev['room_color'])) ?>"></i><?= e($ev['room_name']) ?></div></div></div>
      <?php endforeach; ?>
      <?php if (!$today): ?><div class="empty">Ma már nincs több esemény.</div><?php endif; ?>
      <?php if ($laterLabel): ?>
        <div class="sh mt"><?= e($laterLabel) ?></div>
        <?php foreach ($later as $ev): ?>
          <div class="ev dim"><div class="t"><?= e($ev['start_time']) ?></div><div><div class="n"><?= e($ev['title']) ?></div><div class="r"><i style="background:<?= e($light($ev['room_color'])) ?>"></i><?= e($ev['room_name']) ?></div></div></div>
        <?php endforeach; ?>
      <?php endif; ?>
    </aside>
  </div>
</div>
<script>
(function () {
  var st = document.getElementById('stage');
  function fit() {
    var s = Math.min(window.innerWidth / 1920, window.innerHeight / 1080);
    st.style.transform = 'scale(' + s + ')';
    st.style.left = ((window.innerWidth - 1920 * s) / 2) + 'px';
    st.style.top = ((window.innerHeight - 1080 * s) / 2) + 'px';
  }
  window.addEventListener('resize', fit); fit();
  var c = document.getElementById('clock');
  setInterval(function () { var d = new Date(); c.textContent = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); }, 5000);
  document.addEventListener('dblclick', function () { if (!document.fullscreenElement) document.documentElement.requestFullscreen().catch(function () {}); });
})();
</script>
</body>
</html>
