<?php require __DIR__ . '/_tabs.php';
$qs = array_filter(['q' => get('q'), 'a' => get('a'), 'from' => get('from'), 'to' => get('to')]);
$pages = max(1, (int)ceil($total / 100));
$icon = fn($a) => str_contains($a, 'failed') || str_contains($a, 'disabled') || str_contains($a, 'rejected') || str_contains($a, 'deleted') || str_contains($a, 'cancel') || $a === 'restore' || $a === 'rollback' ? 'st-bad' : (str_starts_with($a, 'booking_') || $a === 'login' || $a === 'logout' ? 'st-muted' : 'st-info');
?>
<div class="pagehead"><div><h1>Tevékenységnapló</h1><p class="muted">Ki mit csinált a rendszerben, mikor és honnan. Az elmúlt 2 év marad meg.</p></div>
  <a class="btn" href="<?= e(url('audit', $qs + ['export' => 'csv'])) ?>">Exportálás (Excel)</a></div>
<form class="filters" method="get" action="index.php">
  <input type="hidden" name="r" value="audit">
  <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Keresés névre, e-mailre, részletre…" aria-label="Keresés">
  <select name="a" aria-label="Művelet"><option value="">Minden művelet</option><?php foreach (AUDIT_LABELS as $k => $l): ?><option value="<?= e($k) ?>" <?= get('a') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <input type="date" name="from" value="<?= e(get('from')) ?>" aria-label="Ettől" style="width:auto">
  <input type="date" name="to" value="<?= e(get('to')) ?>" aria-label="Eddig" style="width:auto">
  <button class="btn">Szűrés</button>
</form>
<div class="card nopad tablewrap">
  <table class="tbl">
    <thead><tr><th>Időpont</th><th>Felhasználó</th><th>Művelet</th><th>Részletek</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="nowrap small"><?= e(hu_dt($r['created_at'])) ?></td>
        <td class="small"><?= e($r['user_name'] ?: '—') ?></td>
        <td class="nowrap"><span class="badge <?= $icon($r['action']) ?>"><?= e(AUDIT_LABELS[$r['action']] ?? $r['action']) ?></span></td>
        <td class="small"><?= e($r['detail']) ?></td>
        <td class="nowrap muted small mono"><?= e($r['ip']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty">Nincs találat.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php if ($pages > 1): ?>
<div class="row"><?php if ($page > 1): ?><a class="btn sm" href="<?= e(url('audit', $qs + ['p' => $page - 1])) ?>">‹ Újabbak</a><?php endif; ?>
  <span class="muted small"><?= $page ?>. / <?= $pages ?> oldal · <?= $total ?> bejegyzés</span>
  <?php if ($page < $pages): ?><a class="btn sm" href="<?= e(url('audit', $qs + ['p' => $page + 1])) ?>">Régebbiek ›</a><?php endif; ?></div>
<?php endif; ?>
