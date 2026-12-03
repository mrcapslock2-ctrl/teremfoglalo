<?php
$prev = date('Y-m', strtotime($month . '-01 -1 month'));
$next = date('Y-m', strtotime($month . '-01 +1 month'));
$t = strtotime($month . '-01');
$label = date('Y', $t) . '. ' . HU_MONTHS[(int)date('n', $t)];
$totMin = array_sum(array_column($rooms, 'min'));
$maxWd = max($wd) ?: 1; $maxSvc = max($svc) ?: 1;
$days = [1 => 'Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek', 'Szombat', 'Vasárnap'];
?>
<div class="pagehead"><div><h1>Statisztika</h1><p class="muted">Engedélyezett foglalások alapján. Kihasználtság: munkanapokon 8:00–18:00 között (<?= (int)$workdays ?> munkanap).</p></div>
  <div class="row wr">
    <a class="btn icon" aria-label="Előző hónap" href="<?= e(url('stats', ['m' => $prev])) ?>">‹</a>
    <span class="pill"><?= e($label) ?></span>
    <a class="btn icon" aria-label="Következő hónap" href="<?= e(url('stats', ['m' => $next])) ?>">›</a>
    <a class="btn" href="<?= e(url('stats', ['m' => $month, 'export' => 'csv'])) ?>">Exportálás (Excel)</a>
  </div></div>

<div class="kpis">
  <div class="card kpi"><span class="muted small">Foglalás</span><strong><?= count($appr) ?></strong></div>
  <div class="card kpi"><span class="muted small">Foglalt óra</span><strong><?= round($totMin / 60, 1) ?></strong></div>
  <div class="card kpi"><span class="muted small">Résztvevő (tervezett)</span><strong><?= (int)$heads ?></strong></div>
  <div class="card kpi"><span class="muted small">Jóváhagyásra vár</span><strong><?= (int)($status['pending'] ?? 0) ?></strong></div>
</div>

<div class="split">
  <section class="card stack grow">
    <h2>Termek kihasználtsága</h2>
    <?php foreach ($rooms as $r): $pct = $capacity ? min(100, round($r['min'] / $capacity * 100)) : 0; ?>
    <div class="bar-row">
      <div class="bar-l"><span><i class="dot" style="background: <?= e($r['color']) ?>"></i><strong><?= e($r['name']) ?></strong></span><span class="muted small"><?= (int)$r['n'] ?> foglalás · <?= round($r['min'] / 60, 1) ?> óra</span></div>
      <div class="bar"><span style="width: <?= $pct ?>%; background: <?= e($r['color']) ?>"></span></div>
      <div class="bar-v"><?= $pct ?>%</div>
    </div>
    <?php endforeach; ?>
  </section>
  <section class="card stack side">
    <h2>Napok szerint</h2>
    <?php foreach ($days as $i => $d): if ($i > 5 && !$wd[$i]) continue; ?>
    <div class="bar-row compact"><div class="bar-l"><?= e($d) ?></div><div class="bar"><span style="width: <?= round($wd[$i] / $maxWd * 100) ?>%"></span></div><div class="bar-v"><?= (int)$wd[$i] ?></div></div>
    <?php endforeach; ?>
  </section>
</div>

<div class="split">
  <section class="card nopad grow tablewrap">
    <div class="cardhead"><h2>Legtöbbet foglalók</h2></div>
    <table class="tbl"><thead><tr><th>Szervező</th><th class="right">Foglalás</th><th class="right">Óra</th></tr></thead><tbody>
    <?php foreach (array_slice($people, 0, 10, true) as $k => $p): ?><tr><td><?= e($k) ?></td><td class="right"><?= (int)$p['n'] ?></td><td class="right"><?= round($p['min'] / 60, 1) ?></td></tr><?php endforeach; ?>
    <?php if (!$people): ?><tr><td colspan="3" class="empty">Ebben a hónapban nincs engedélyezett foglalás.</td></tr><?php endif; ?>
    </tbody></table>
  </section>
  <section class="card stack side">
    <h2>Igényelt szolgáltatások</h2>
    <?php foreach ($svc as $k => $n): ?>
    <div class="bar-row compact"><div class="bar-l"><?= e(SERVICES[$k]) ?></div><div class="bar"><span style="width: <?= round($n / $maxSvc * 100) ?>%"></span></div><div class="bar-v"><?= (int)$n ?></div></div>
    <?php endforeach; ?>
    <h2 class="mt">Állapotok</h2>
    <div class="row wr"><?php foreach ($status as $k => $n): ?><?= status_badge($k) ?> <strong><?= (int)$n ?></strong>&nbsp;&nbsp;<?php endforeach; ?></div>
  </section>
</div>

<?php $fbTotal = $fb['held'] + $fb['missed'] + $fb['none']; $maxIss = max(1, ...array_values($fb['issues'])); ?>
<h2 class="mt">Visszajelzések</h2>
<div class="split">
  <section class="card stack grow">
    <div class="row wr fbkpis">
      <div class="kpi-s"><span class="muted small">Megtartva</span><strong><?= (int)$fb['held'] ?></strong></div>
      <div class="kpi-s"><span class="muted small">Elmaradt</span><strong class="<?= $fb['missed'] ? 'bad' : '' ?>"><?= (int)$fb['missed'] ?></strong></div>
      <div class="kpi-s"><span class="muted small">Nem válaszolt</span><strong><?= (int)$fb['none'] ?></strong></div>
      <div class="kpi-s"><span class="muted small">Átlagos értékelés</span><strong><?= $fb['rn'] ? number_format($fb['rsum'] / $fb['rn'], 1, ',', '') . ' ★' : '—' ?></strong></div>
      <div class="kpi-s"><span class="muted small">Válaszadási arány</span><strong><?= $fbTotal ? round(($fb['held'] + $fb['missed']) / $fbTotal * 100) . '%' : '—' ?></strong></div>
    </div>
    <h3>Legutóbbi megjegyzések és problémák</h3>
    <?php if (!$fb['recent']): ?><p class="muted">Ebben a hónapban nem jeleztek problémát.</p><?php endif; ?>
    <?php foreach ($fb['recent'] as $r): ?>
      <div class="fbrow"><a href="<?= e(url('booking', ['id' => $r['id']])) ?>"><strong><?= e(hu_short($r['bdate'])) ?></strong> · <?= e($r['room_name']) ?> · <?= e($r['title']) ?></a><div><?= feedback_summary_html($r) ?></div></div>
    <?php endforeach; ?>
  </section>
  <section class="card stack side">
    <h2>Jelzett problémák</h2>
    <?php foreach ($fb['issues'] as $k => $n): ?>
    <div class="bar-row compact"><div class="bar-l"><?= e(FEEDBACK_ISSUES[$k]) ?></div><div class="bar"><span style="width: <?= round($n / $maxIss * 100) ?>%; background:#C23A3A"></span></div><div class="bar-v"><?= (int)$n ?></div></div>
    <?php endforeach; ?>
    <?php if ($fb['rooms']): arsort($fb['rooms']); ?><h3 class="mt">Termek szerint</h3>
      <?php foreach ($fb['rooms'] as $rn => $n): ?><div class="row between small"><span><?= e($rn) ?></span><strong><?= (int)$n ?></strong></div><?php endforeach; ?>
    <?php endif; ?>
  </section>
</div>
