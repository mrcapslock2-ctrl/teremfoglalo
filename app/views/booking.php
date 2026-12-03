<?php
$own = (int)$b['user_id'] === (int)$me['id'];
$group = APPROVER_ROLES[$b['approver_role']] ?? 'Jóváhagyó';
$canCancel = ($own || is_admin($me)) && in_array($b['status'], ['pending', 'approved'], true) && $b['bdate'] >= date('Y-m-d');
?>
<div class="split">
  <section class="card stack grow">
    <?php if ($isNew): ?>
      <div class="row"><span class="okdot" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#155C3B" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg></span><?= status_badge($b['status']) ?></div>
      <h1>Rendezvénybejelentőd beküldtük</h1>
      <p class="muted">Visszaigazoló e-mailt küldtünk a <strong><?= e($b['email']) ?></strong> címre a kitöltött bejelentővel. A(z) <?= e($group) ?> engedélyezése után értesítést kapsz.</p>
    <?php else: ?>
      <div class="row between"><h1><?= e($b['title']) ?></h1><?= status_badge($b['status']) ?></div>
    <?php endif; ?>

    <div class="trkwrap"><?= booking_tracker($b) ?></div>
    <?php if ($b['status'] === 'hold'): ?>
      <div class="holdbar">
        <div><strong>Előfoglalás</strong> – <?= e(hold_left_text((string)$b['hold_until'])) ?>-ig a tiéd. Még nem ment jóváhagyásra.</div>
        <?php if ($own): ?><div class="row wr">
          <a class="btn primary sm" href="<?= e(url('new', ['edit' => $b['id']])) ?>">Véglegesítés</a>
          <form method="post" action="<?= e(url('booking', ['id' => $b['id']])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn sm">Elengedem</button></form>
        </div><?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($b['status'] === 'approved' && !booking_open($b) && ($own || is_staff($me))): ?>
      <div class="fbbox">
        <div><strong>Visszajelzés</strong> <?= $b['fb_at'] ? feedback_summary_html($b) : '<span class="muted">még nem érkezett</span>' ?></div>
        <?php if ($own || is_admin($me)): ?><a class="btn sm<?= $b['fb_at'] ? '' : ' primary' ?>" href="<?= e(url('feedback', ['id' => $b['id']])) ?>"><?= $b['fb_at'] ? 'Módosítás' : 'Hogy sikerült?' ?></a><?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="dl">
      <div class="dl-head"><span class="muted">Foglalási azonosító</span><strong class="mono"><?= e($b['ref']) ?></strong></div>
      <dl>
        <dt>Terem</dt><dd><?= e($b['room_name']) ?></dd>
        <dt>Időpont</dt><dd><?= e(hu_date($b['bdate'])) ?> · <?= e($b['start_time'] . '–' . $b['end_time']) ?></dd>
        <?php $later = '<span class="muted">' . ($b['status'] === 'hold' ? 'véglegesítéskor adod meg' : '—') . '</span>'; ?>
        <dt>Rendezvény</dt><dd><?= e($b['title']) ?><?= (int)$b['headcount'] ? ' (' . (int)$b['headcount'] . ' fő)' : '' ?></dd>
        <dt>Szervező</dt><dd><?= $b['organizer'] !== '' ? e($b['organizer']) : $later ?></dd>
        <dt>Kapcsolattartó</dt><dd><?= e(implode(', ', array_filter([$b['contact_name'], $b['phone'], $b['email']], fn($x) => trim((string)$x) !== ''))) ?></dd>
        <dt>Beléptetés</dt><dd><?= $b['entry_name'] !== '' ? e($b['entry_name']) : $later ?></dd>
        <dt>Szolgáltatások</dt><dd><?= e(services_text($b['services'])) ?></dd>
        <dt>Egyéb igények</dt><dd><?= nl2br(e($b['other_needs'] ?: '—')) ?></dd>
        <dt>Jóváhagyó</dt><dd><?= e($group) ?><?= $b['decider_name'] ? ' – ' . e($b['decider_name']) . ', ' . e(hu_dt($b['decided_at'])) : '' ?></dd>
        <?php if ($b['status'] === 'rejected' && $b['reject_reason']): ?><dt>Indoklás</dt><dd><?= nl2br(e($b['reject_reason'])) ?></dd><?php endif; ?>
        <?php $ser = series_bookings($b['series_id'] ?? null); if (count($ser) > 1): ?>
        <dt>Ismétlődik</dt><dd><?= count($ser) ?> alkalom: <?php foreach ($ser as $i => $x): ?><?= $i ? ', ' : '' ?><a href="<?= e(url('booking', ['id' => $x['id']])) ?>"><?= e(hu_short($x['bdate'])) ?></a><?php endforeach; ?></dd>
        <?php endif; ?>
        <dt>Rögzítette</dt><dd><?= e($b['creator_name']) ?> · <?= e(hu_dt($b['created_at'])) ?></dd>
      </dl>
    </div>
    <div class="row wr">
      <?php if (!in_array($b['status'], ['hold', 'expired'], true)): ?><a class="btn primary" href="<?= e(url('pdf', ['id' => $b['id']])) ?>" target="_blank">Bejelentő megnyitása (PDF)</a><?php endif; ?>
      <a class="btn" href="<?= e(url('', ['room' => $b['room_id'], 'week' => $b['bdate']])) ?>">Megnézem a naptárban</a>
      <?php if (can_edit_booking($b, $me) && $b['status'] !== 'hold'): ?><a class="btn" href="<?= e(url('new', ['edit' => $b['id']])) ?>">Módosítás</a><?php endif; ?>
      <?php if ($b['status'] === 'expired' && $own): ?><a class="btn primary" href="<?= e(url('new', ['room' => $b['room_id'], 'date' => $b['bdate'], 'start' => $b['start_time'], 'end' => $b['end_time']])) ?>">Újra lefoglalom</a><?php endif; ?>
      <?php if ($canCancel): ?>
      <form method="post" onsubmit="return confirm('Biztosan lemondod a foglalást?')"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn danger">Lemondás</button></form>
      <?php endif; ?>
    </div>
  </section>
  <aside class="card side stack">
    <h2>Előzmények</h2>
    <?php foreach ($logs as $l): ?>
      <div class="tl"><i></i><span><strong><?= e($l['detail'] ?: $l['action']) ?></strong><?= $l['contact_name'] ? ': ' . e($l['contact_name']) : '' ?><br><span class="muted small"><?= e(hu_dt($l['created_at'])) ?></span></span></div>
    <?php endforeach; ?>
  </aside>
</div>
