<?php
$types = duty_types();
$prev = date('Y-m-d', strtotime($date . ' -1 day')); $next = date('Y-m-d', strtotime($date . ' +1 day'));
$byType = [];
foreach ($bookings as $b) foreach (booking_duties($b) as $k) $byType[$k][] = $b;
?>
<div class="pagehead noprint"><div><h1>Napi feladatlista</h1><p class="muted">Engedélyezett rendezvények, amelyekhez szolgáltatás vagy egyéb igény tartozik. A felelősök reggel e-mailben is megkapják.</p></div>
  <div class="row">
    <a class="btn icon" aria-label="Előző nap" href="<?= e(url('daily', ['d' => $prev])) ?>">‹</a>
    <span class="pill"><?= e(hu_date($date)) ?></span>
    <a class="btn icon" aria-label="Következő nap" href="<?= e(url('daily', ['d' => $next])) ?>">›</a>
    <a class="btn" href="<?= e(url('daily')) ?>">Ma</a>
    <button class="btn" type="button" onclick="window.print()">Nyomtatás</button>
  </div>
</div>
<h1 class="printonly">Feladatlista – <?= e(hu_date($date)) ?></h1>
<?php if (!$bookings): ?>
  <div class="card empty">Erre a napra nincs feladat.</div>
<?php else: ?>
<section class="card nopad tablewrap">
  <div class="cardhead"><h2>Időrendben</h2><span class="muted small"><?= count($bookings) ?> rendezvény</span></div>
  <table class="tbl dutytbl"><thead><tr><th>Idő</th><th>Terem</th><th>Rendezvény</th><th>Kell</th><th>Kapcsolattartó</th></tr></thead><tbody>
  <?php foreach ($bookings as $b): ?>
    <tr>
      <td class="nowrap"><strong><?= e($b['start_time'] . '–' . $b['end_time']) ?></strong></td>
      <td><span class="dot" style="background:<?= e($b['room_color']) ?>"></span> <?= e($b['room_name']) ?></td>
      <td><a href="<?= e(url('booking', ['id' => $b['id']])) ?>"><?= e($b['title']) ?></a><div class="small muted"><?= (int)$b['headcount'] ?> fő</div></td>
      <td><?php foreach (booking_duties($b) as $k): if ($k === 'egyeb') continue; ?><span class="badge st-pending"><?= e($types[$k]) ?></span> <?php endforeach; ?>
        <?php if (trim((string)$b['other_needs']) !== ''): ?><div class="small" style="margin-top:4px"><strong>Egyéb:</strong> <?= nl2br(e($b['other_needs'])) ?></div><?php endif; ?></td>
      <td class="small"><?= e($b['contact_name']) ?><br><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $b['phone'])) ?>"><?= e($b['phone']) ?></a></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table>
</section>
<h2 class="mt">Feladatkörönként</h2>
<div class="dutygrid">
<?php foreach ($types as $k => $label): if (empty($byType[$k])) continue; ?>
  <section class="card stack dutycard">
    <h3><?= e($label) ?> <span class="count"><?= count($byType[$k]) ?></span></h3>
    <?php foreach ($byType[$k] as $b): ?>
      <div class="dutyrow"><strong><?= e($b['start_time']) ?></strong> <?= e($b['room_name']) ?><div class="small muted"><?= e($b['title']) ?><?= $k === 'egyeb' ? ' – ' . e($b['other_needs']) : '' ?></div></div>
    <?php endforeach; ?>
    <?php $c = duty_contacts()[$k] ?? []; ?><p class="small muted">Felelős: <?= $c ? e(implode(', ', $c)) : '<em>nincs megadva</em>' ?></p>
  </section>
<?php endforeach; ?>
</div>
<?php endif; ?>
