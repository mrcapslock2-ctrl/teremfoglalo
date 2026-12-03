<div class="pagehead"><div><h1>Foglalásaim</h1><p class="muted">Az általad beküldött rendezvénybejelentők.</p></div><a class="btn primary" href="<?= e(url('new')) ?>">Új foglalás</a></div>
<?php if (!$list): ?>
  <div class="card empty">Még nincs foglalásod. <a href="<?= e(url()) ?>">Nézd meg a naptárat</a>, és foglalj termet.</div>
<?php else: ?>
<div class="card nopad tablewrap">
  <table class="tbl">
    <thead><tr><th>Időpont</th><th>Terem</th><th>Rendezvény</th><th>Állapot</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $b): ?>
      <tr>
        <td class="nowrap"><strong><?= e(hu_short($b['bdate'])) ?></strong><div class="muted small"><?= e($b['start_time'] . '–' . $b['end_time']) ?></div></td>
        <td class="nowrap"><i class="dot" style="background: <?= e($b['room_color']) ?>"></i><?= e($b['room_name']) ?></td>
        <td><?= e($b['title']) ?> <span class="muted small">· <?= (int)$b['headcount'] ?> fő</span></td>
        <td><?= status_badge($b['status']) ?></td>
        <td class="right"><a class="btn sm" href="<?= e(url('booking', ['id' => $b['id']])) ?>">Részletek</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
