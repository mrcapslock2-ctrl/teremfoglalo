<?php $f = fn($k) => e(get($k)); ?>
<div class="pagehead"><div><h1>Összes foglalás</h1><p class="muted">Minden foglalásnál látszik, ki rögzítette és mikor.</p></div>
  <div class="row wr">
    <a class="btn" href="<?= e(url('daily')) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4h6v3H9zM6 6H4v15h16V6h-2"/><path d="M8 12l2 2 4-4M8 17h8"/></svg> Napi feladatlista</a>
    <a class="btn primary" href="<?= e(url('display')) ?>" target="_blank" rel="noopener"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg> Kijelző (F11)</a>
    <a class="btn" href="<?= e(url('admin', array_filter(['room' => get('room'), 'status' => get('status'), 'q' => get('q'), 'export' => 'csv']))) ?>">Exportálás (CSV / Excel)</a>
  </div></div>
<form class="filters" method="get" action="index.php">
  <input type="hidden" name="r" value="admin">
  <select name="room" aria-label="Terem"><option value="">Összes terem</option><?php foreach ($rooms as $rm): ?><option value="<?= (int)$rm['id'] ?>" <?= get('room') === (string)$rm['id'] ? 'selected' : '' ?>><?= e($rm['name']) ?></option><?php endforeach; ?></select>
  <select name="status" aria-label="Állapot"><option value="">Minden állapot</option><?php foreach (STATUSES as $k => $s): ?><option value="<?= e($k) ?>" <?= get('status') === $k ? 'selected' : '' ?>><?= e($s[0]) ?></option><?php endforeach; ?></select>
  <input type="search" name="q" value="<?= $f('q') ?>" placeholder="Keresés felhasználóra, eseményre, azonosítóra…" aria-label="Keresés">
  <button class="btn">Szűrés</button>
</form>
<div class="split">
  <section class="card nopad grow tablewrap">
    <table class="tbl click">
      <thead><tr><th>Időpont</th><th>Terem</th><th>Esemény</th><th>Bejelentő (rögzítette)</th><th>Rögzítve</th><th>Állapot</th></tr></thead>
      <tbody>
      <?php foreach ($list as $b): $on = $sel && (int)$sel['id'] === (int)$b['id']; ?>
        <tr class="<?= $on ? 'sel' : '' ?>" onclick="location.href='<?= e(url('admin', ['sel' => $b['id']] + array_filter(['room' => get('room'), 'status' => get('status'), 'q' => get('q')]))) ?>'">
          <td class="nowrap"><strong><?= e(hu_short($b['bdate'])) ?></strong><div class="muted small"><?= e($b['start_time'] . '–' . $b['end_time']) ?></div></td>
          <td class="nowrap"><i class="dot" style="background: <?= e($b['room_color']) ?>"></i><?= e($b['room_name']) ?></td>
          <td><a href="<?= e(url('admin', ['sel' => $b['id']])) ?>"><?= e($b['title']) ?></a></td>
          <td class="nowrap"><span class="who"><span class="avatar sm"><?= e(initials($b['creator_name'])) ?></span><span><strong><?= e($b['creator_name']) ?></strong><br><span class="muted small"><?= e($b['creator_email']) ?></span></span></span></td>
          <td class="nowrap muted small"><?= e(hu_dt($b['created_at'])) ?></td>
          <td><?= status_badge($b['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="6" class="empty">Nincs találat.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </section>
  <?php if ($sel): ?>
  <aside class="card side stack">
    <div class="row between"><h2>Foglalás részletei</h2><span class="mono muted small"><?= e($sel['ref']) ?></span></div>
    <div class="box">
      <strong><?= e($sel['title']) ?></strong>
      <div class="small"><?= e($sel['room_name']) ?> · <?= e(hu_short($sel['bdate'])) ?>, <?= e($sel['start_time'] . '–' . $sel['end_time']) ?> · <?= (int)$sel['headcount'] ?> fő</div>
      <div class="small muted">Szolgáltatások: <?= e(services_text($sel['services'])) ?></div>
      <div class="small muted">Egyéb: <?= e($sel['other_needs'] ?: '—') ?></div>
      <div class="small muted">Szervező: <?= e($sel['organizer']) ?> · Beléptetés: <?= e($sel['entry_name']) ?></div>
    </div>
    <div class="upper muted small">Bejelentő (rögzítette)</div>
    <div class="who"><span class="avatar"><?= e(initials($sel['creator_name'])) ?></span><span><strong><?= e($sel['creator_name']) ?></strong><br><span class="muted small"><?= e($sel['creator_email']) ?> · <?= e($sel['phone']) ?></span></span></div>
    <div class="upper muted small">Előzmények</div>
    <?php foreach ($logs as $l): ?><div class="tl"><i></i><span><strong><?= e($l['detail'] ?: $l['action']) ?></strong><?= $l['contact_name'] ? ': ' . e($l['contact_name']) : '' ?><br><span class="muted small"><?= e(hu_dt($l['created_at'])) ?></span></span></div><?php endforeach; ?>
    <div class="row wr">
      <a class="btn sm" target="_blank" href="<?= e(url('pdf', ['id' => $sel['id']])) ?>">Bejelentő (PDF)</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$sel['id'] ?>"><input type="hidden" name="action" value="resend"><button class="btn sm">Visszaigazolás újraküldése</button></form>
      <?php if (is_admin($me) && in_array($sel['status'], ['pending', 'approved'], true)): ?>
      <form method="post" onsubmit="return confirm('Biztosan lemondod ezt a foglalást?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$sel['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn sm danger">Lemondás</button></form>
      <?php endif; ?>
      <?php if ($sel['status'] === 'pending' && can_approve_room(['approver_role' => $sel['approver_role']], $me)): ?><a class="btn sm ok" href="<?= e(url('approvals')) ?>">Jóváhagyáshoz</a><?php endif; ?>
    </div>
  </aside>
  <?php endif; ?>
</div>
