<div class="pagehead"><div><h1>Jóváhagyásra váró kérelmek</h1>
  <p class="muted"><?= count($pending) ?> kérelem vár döntésre. Termeid: <?= e(implode(', ', $myRooms)) ?>.</p></div></div>
<form method="post" id="bulkform">
  <?= csrf_field() ?><input type="hidden" name="action" value="bulk">
  <div class="bulkbar">
    <label class="inline"><input type="checkbox" id="checkall"> Mind kijelölése</label>
    <span class="row"><span id="selcount">0 kijelölve</span><button class="btn primary">Kijelöltek engedélyezése</button></span>
  </div>
</form>
<?php if (!$pending): ?><div class="card empty">Minden kérelmet elbíráltál.</div><?php endif; ?>
<div class="stack">
<?php foreach ($pending as $b): $cf = $b['conflicts']; ?>
  <article class="card req <?= $cf ? 'conflict' : '' ?>">
    <div class="req-row">
      <label class="chk"><span class="sr">Kijelölés</span><input type="checkbox" name="ids[]" value="<?= (int)$b['id'] ?>" form="bulkform" class="rowchk"></label>
      <div class="grow stack-s">
        <div class="row wr"><strong class="lg"><?= e($b['title']) ?></strong>
          <?php foreach ($cf as $c): ?><span class="badge st-bad">Ütközik: <?= e($c['title']) ?> (<?= e($c['start_time'] . '–' . $c['end_time']) ?>, <?= e(STATUSES[$c['status']][0]) ?>)</span><?php endforeach; ?>
          <?php $ser = series_bookings($b['series_id'] ?? null); if (count($ser) > 1): ?><span class="badge st-info">Ismétlődő: <?= count($ser) ?> alkalom</span><?php endif; ?>
          <?php if (add_workdays(substr($b['created_at'], 0, 10), (int)setting('min_workdays', '5')) > $b['bdate']): ?><span class="badge st-pending">Rövid határidő</span><?php endif; ?>
        </div>
        <div class="row wr"><span><i class="dot" style="background: <?= e($b['room_color']) ?>"></i><strong><?= e($b['room_name']) ?></strong></span><span><?= e(hu_date($b['bdate'])) ?> · <?= e($b['start_time'] . '–' . $b['end_time']) ?></span><span><?= (int)$b['headcount'] ?> fő</span></div>
        <div class="muted small">Szolgáltatások: <?= e(services_text($b['services'])) ?> · Egyéb: <?= e($b['other_needs'] ?: '—') ?></div>
        <div class="muted small">Bejelentő: <strong class="ink"><?= e($b['contact_name']) ?></strong> (<?= e($b['organizer']) ?>) · beküldve <?= e(hu_dt($b['created_at'])) ?> · <a target="_blank" href="<?= e(url('pdf', ['id' => $b['id']])) ?>">Bejelentő (PDF)</a></div>
      </div>
      <div class="row wr">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn ok">Engedélyezem</button></form>
        <?php if (!empty($b['series_id']) && count(array_filter(series_bookings($b['series_id']), fn($x) => $x['status'] === 'pending')) > 1): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="approve_series"><input type="hidden" name="series" value="<?= e($b['series_id']) ?>"><button class="btn ok">Teljes sorozat engedélyezése</button></form>
        <?php endif; ?>
        <button class="btn danger" type="button" data-toggle="rej<?= (int)$b['id'] ?>">Elutasítás</button>
      </div>
    </div>
    <form method="post" class="rejbox" id="rej<?= (int)$b['id'] ?>" hidden>
      <?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
      <label>Indoklás (a bejelentő e-mailben megkapja)<textarea name="reason" rows="2" placeholder="pl. A terem erre az időpontra már foglalt, kérjük, válassz másik időpontot."></textarea></label>
      <div class="row end"><button type="button" class="btn" data-toggle="rej<?= (int)$b['id'] ?>">Mégse</button><button class="btn danger-solid">Elutasítás küldése</button></div>
    </form>
  </article>
<?php endforeach; ?>
</div>
<section class="stack mt">
  <h2>Elbírált kérelmek</h2>
  <div class="card nopad">
    <?php foreach ($decided as $d): ?>
    <div class="listrow">
      <div><strong><?= e($d['title']) ?></strong> <span class="muted">· <?= e($d['room_name']) ?> · <?= e(hu_short($d['bdate'])) ?> <?= e($d['start_time']) ?></span><div class="muted small"><?= e($d['decider_name']) ?>, <?= e(hu_dt($d['decided_at'])) ?></div></div>
      <div class="row"><?= status_badge($d['status']) ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reopen"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="btn sm">Visszavonás</button></form></div>
    </div>
    <?php endforeach; ?>
    <?php if (!$decided): ?><div class="empty">Még nincs elbírált kérelem.</div><?php endif; ?>
  </div>
  <p class="muted small">Engedélyezéskor a rendszer a PDF „A rendezvényt engedélyezem” sorába beírja a neved és az időpontot, és értesíti a bejelentőt.</p>
</section>
