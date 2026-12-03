<?php
$staff = is_staff($me);
$curRoom = null;
foreach ($rooms as $rm) if ((int)$rm['id'] === $roomId) $curRoom = $rm;
$days = [];
for ($i = 0; $i < 5; $i++) $days[] = date('Y-m-d', strtotime("$monday +$i days"));
$byDay = [];
foreach ($events as $ev) $byDay[$ev['bdate']][] = $ev;
// Side-by-side layout for overlapping bookings
foreach ($byDay as &$list) {
    $colEnd = [];
    foreach ($list as &$ev) {
        $c = 0;
        while (isset($colEnd[$c]) && $colEnd[$c] > $ev['start_time']) $c++;
        $colEnd[$c] = $ev['end_time'];
        $ev['_col'] = $c;
    }
    unset($ev);
    foreach ($list as &$ev) {
        $n = 1;
        foreach ($list as $o) if ($o['start_time'] < $ev['end_time'] && $o['end_time'] > $ev['start_time']) $n = max($n, $o['_col'] + 1);
        $ev['_cols'] = max($n, $ev['_col'] + 1);
    }
    unset($ev);
}
unset($list);
$H0 = 8; $H1 = 20; $PX = 44;
$prev = date('Y-m-d', strtotime("$monday -7 days"));
$next = date('Y-m-d', strtotime("$monday +7 days"));
$minDate = add_workdays(date('Y-m-d'), (int)setting('min_workdays', '5'));
$archIcon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9M10 13h4"/></svg>';
$archBtn = fn($b) => '<form method="post" action="' . e(url('archive')) . '" class="arch-form">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$b['id'] . '"><button class="arch-btn" title="Archiválás" aria-label="Archiválás: ' . e($b['title']) . '">' . $archIcon . '</button></form>';
$toMin = fn($t) => (int)substr($t, 0, 2) * 60 + (int)substr($t, 3, 2);
?>
<div class="pagehead">
  <div>
    <h1>Termek foglalása</h1>
    <p class="muted">Válassz termet, nézd meg a szabad időpontokat, és foglalj.</p>
  </div>
  <div class="row">
    <a class="btn icon" aria-label="Előző hét" href="<?= e(url('', ['room' => $roomId, 'week' => $prev])) ?>">‹</a>
    <span class="pill"><?= e(date('Y.', strtotime($monday)) . ' ' . hu_short($monday) . ' – ' . hu_short($days[4])) ?></span>
    <a class="btn icon" aria-label="Következő hét" href="<?= e(url('', ['room' => $roomId, 'week' => $next])) ?>">›</a>
    <a class="btn" href="<?= e(url('', ['room' => $roomId])) ?>">Ma</a>
    <a class="btn" href="<?= e(url('calendar_feeds')) ?>"><?= google_logo() ?> Saját naptárba</a>
  </div>
</div>
<?php if (!empty($openBookings)): ?>
<section class="tracklist" aria-label="Folyamatban lévő foglalásaid">
  <div class="tracklist-h"><h2>Foglalásaid állapota</h2><a class="small" href="<?= e(url('my')) ?>">Összes foglalásom</a></div>
  <?php foreach ($openBookings as $ob): ?>
  <?php if ($ob['status'] === 'rejected'): ?><div class="swipe" data-id="<?= (int)$ob['id'] ?>"><div class="swipe-bg" aria-hidden="true"><?= $archIcon ?> Archiválás</div><?php endif; ?>
  <a class="trackcard<?= $ob['status'] === 'rejected' ? ' is-bad swipe-card' : '' ?>" href="<?= e(url('booking', ['id' => $ob['id']])) ?>">
    <div class="trackcard-info">
      <div class="trackcard-room"><span class="dot" style="background:<?= e($ob['room_color']) ?>"></span><?= e($ob['room_name']) ?></div>
      <div class="trackcard-when"><?= e(hu_date($ob['bdate'])) ?> · <?= e($ob['start_time'] . '–' . $ob['end_time']) ?></div>
      <div class="trackcard-title muted"><?= e($ob['title']) ?><?= $ob['_more'] ? ' · +' . (int)$ob['_more'] . ' alkalom' : '' ?></div>
    </div>
    <?= booking_tracker($ob) ?>
  </a>
  <?php if ($ob['status'] === 'rejected'): ?><?= $archBtn($ob) ?></div><?php endif; ?>
  <?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (!empty($pastBookings)): ?>
<section class="tracklist pastlist" aria-label="Elmúlt események">
  <div class="tracklist-h"><h2>Elmúlt események</h2><span class="small muted swipe-hint">Húzd balra az archiváláshoz</span></div>
  <?php foreach ($pastBookings as $pb): $needFb = $pb['status'] === 'approved' && !$pb['fb_at'] && $pb['bdate'] >= date('Y-m-d', strtotime('-7 days')); ?>
  <div class="swipe" data-id="<?= (int)$pb['id'] ?>">
    <div class="swipe-bg" aria-hidden="true"><?= $archIcon ?> Archiválás</div>
    <div class="trackcard past swipe-card<?= $pb['status'] !== 'approved' ? ' is-bad' : '' ?>">
      <div class="trackcard-info">
        <a class="trackcard-room" href="<?= e(url('booking', ['id' => $pb['id']])) ?>"><span class="dot" style="background:<?= e($pb['room_color']) ?>"></span><?= e($pb['room_name']) ?></a>
        <div class="trackcard-when"><?= e(hu_date($pb['bdate'])) ?> · <?= e($pb['start_time'] . '–' . $pb['end_time']) ?></div>
        <div class="trackcard-title muted"><?= e($pb['title']) ?></div>
      </div>
      <div class="past-right">
        <?= booking_tracker($pb) ?>
        <?php if ($needFb): ?>
        <div class="fbquick">
          <span class="fbquick-q">Hogy sikerült?</span>
          <form method="post" action="<?= e(url('feedback')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$pb['id'] ?>"><input type="hidden" name="held" value="1"><input type="hidden" name="back" value="home"><button class="btn primary sm">Minden rendben volt</button></form>
          <a class="btn sm" href="<?= e(url('feedback', ['id' => $pb['id']])) ?>">Volt gond</a>
          <a class="btn sm" href="<?= e(url('feedback', ['id' => $pb['id'], 'held' => 0])) ?>">Elmaradt</a>
        </div>
        <?php elseif ($pb['fb_at']): ?><div class="fbdone small"><?= feedback_summary_html($pb) ?></div><?php endif; ?>
      </div>
      <?= $archBtn($pb) ?>
    </div>
  </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<div class="roomcards">
  <?php foreach ($rooms as $rm): [$free, $txt] = room_status_now((int)$rm['id']); $on = (int)$rm['id'] === $roomId; ?>
  <a class="roomcard <?= $on ? 'on' : '' ?>" style="--rc: <?= e($rm['color']) ?>" href="<?= e(url('', ['room' => $rm['id'], 'week' => $monday])) ?>">
    <span class="rc-code"><?= e($rm['code'] ?: mb_substr($rm['name'], 0, 1)) ?></span>
    <span class="rc-body">
      <span class="rc-name"><?= e($rm['name']) ?></span>
      <span class="rc-sub"><?= e($txt) ?></span>
    </span>
    <span class="badge <?= $free ? 'st-ok' : 'st-bad' ?>"><?= $free ? 'Szabad' : 'Foglalt' ?></span>
  </a>
  <?php endforeach; ?>
</div>

<div class="split">
  <section class="card nopad grow">
    <div class="cardhead">
      <h2><?= e($curRoom['name'] ?? '') ?> – heti foglaltság</h2>
      <div class="legend">
        <span><i class="sw sw-busy"></i>Foglalt</span>
        <span><i class="sw" style="background: color-mix(in srgb, <?= e($curRoom['color'] ?? '#14305C') ?> 18%, white); border-color: <?= e($curRoom['color'] ?? '#14305C') ?>"></i>Saját<?= $staff ? ' / részletek' : '' ?></span>
        <span><i class="sw sw-pend"></i>Engedélyezésre vár</span>
      </div>
    </div>
    <div class="cal-scroll">
      <div class="cal" style="--h: <?= ($H1 - $H0) * $PX ?>px">
        <div class="cal-hours">
          <?php for ($h = $H0; $h < $H1; $h++): ?><div style="height: <?= $PX ?>px"><?= $h ?>:00</div><?php endfor; ?>
        </div>
        <?php foreach ($days as $i => $d): $today = $d === date('Y-m-d'); $hol = holiday_name($d); ?>
        <div class="cal-day">
          <div class="cal-dhead <?= $today ? 'today' : '' ?> <?= $hol ? 'holiday' : '' ?>">
            <span><?= e(mb_strtoupper(HU_DAYS[(int)date('w', strtotime($d))])) ?></span>
            <strong><?= e(hu_short($d)) ?></strong>
          </div>
          <?php
            $blocks = [];
            if ($hol) $blocks[] = ['top' => 0, 'h' => ($H1 - $H0) * $PX - 3, 'txt' => 'Munkaszüneti nap: ' . $hol];
            foreach (blackouts_on($d, $roomId) as $bo) {
                if ($bo['time_from']) {
                    $t1 = max(0, ($toMin($bo['time_from']) - $H0 * 60)) * $PX / 60;
                    $t2 = min(($H1 - $H0) * 60, $toMin($bo['time_to']) - $H0 * 60) * $PX / 60;
                    if ($t2 > $t1) $blocks[] = ['top' => $t1, 'h' => $t2 - $t1 - 3, 'txt' => ($bo['reason'] ?: 'Nem foglalható') . ' (' . $bo['time_from'] . '–' . $bo['time_to'] . ')'];
                } else {
                    $blocks[] = ['top' => 0, 'h' => ($H1 - $H0) * $PX - 3, 'txt' => 'Nem foglalható: ' . ($bo['reason'] ?: '')];
                }
            }
          ?>
          <?php foreach ($blocks as $bl): ?><div class="cal-block" style="top: <?= 52 + $bl['top'] ?>px; height: <?= $bl['h'] ?>px"><?= e($bl['txt']) ?></div><?php endforeach; ?>
          <a class="cal-body" href="<?= e(url('new', ['room' => $roomId, 'date' => $d])) ?>" aria-label="Foglalás erre a napra: <?= e(hu_date($d)) ?>" style="background-size: 100% <?= $PX ?>px"></a>
          <?php foreach ($byDay[$d] ?? [] as $ev):
              $own = (int)$ev['user_id'] === (int)$me['id'];
              $show = $own || $staff;
              $top = max(0, ($toMin($ev['start_time']) - $H0 * 60)) * $PX / 60;
              $hgt = max(18, ($toMin($ev['end_time']) - $toMin($ev['start_time'])) * $PX / 60 - 3);
              $cls = $show ? 'ev own' : 'ev busy';
              if ($ev['status'] === 'pending') $cls .= ' pend';
              if ($ev['status'] === 'hold') $cls .= ' hold';
              $tag = $show ? 'a' : 'div';
          ?>
          <<?= $tag ?> class="<?= $cls ?>" style="top: <?= 52 + $top ?>px; height: <?= $hgt ?>px; left: calc(<?= round($ev['_col'] * 100 / $ev['_cols'], 3) ?>% + 3px); width: calc(<?= round(100 / $ev['_cols'], 3) ?>% - 6px); --rc: <?= e($curRoom['color']) ?>" <?= $show ? 'href="' . e(url('booking', ['id' => $ev['id']])) . '"' : '' ?>>
            <span class="ev-time"><?= e($ev['start_time'] . '–' . $ev['end_time']) ?></span>
            <span class="ev-title"><?= $ev['status'] === 'hold' ? '<span class="ev-tag">Előfoglalva</span> ' : '' ?><?= $show ? e(($own && !$staff ? 'Saját: ' : '') . $ev['title']) : ($ev['status'] === 'hold' ? '' : 'Foglalt') ?></span>
            <?php if ($staff && $show): ?><span class="ev-who"><?= e($ev['creator_name']) ?></span><?php endif; ?>
          </<?= $tag ?>>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if (!$staff): ?>
    <div class="cardfoot muted small"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg> Más foglalásainak részleteit csak az adminisztrátorok és a jóváhagyók látják.</div>
    <?php endif; ?>
  </section>

  <aside class="card side stack">
    <h2>Új foglalás</h2>
    <form method="get" action="index.php" class="stack" id="quick">
      <input type="hidden" name="r" value="new">
      <label>Terem
        <select name="room">
          <?php foreach ($rooms as $rm): ?><option value="<?= (int)$rm['id'] ?>" <?= (int)$rm['id'] === $roomId ? 'selected' : '' ?>><?= e($rm['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Dátum<input type="date" name="date" value="<?= e(max($minDate, $monday)) ?>" min="<?= e(date('Y-m-d')) ?>" required></label>
      <div class="grid2">
        <label>Kezdés<input type="time" name="start" value="10:00" step="900" required></label>
        <label>Befejezés<input type="time" name="end" value="12:00" step="900" required></label>
      </div>
      <label>Tervezett létszám (fő)<input type="number" name="headcount" min="1" placeholder="pl. 40" required></label>
      <div class="avail" id="avail" hidden></div>
      <button class="btn primary big">Tovább a rendezvénybejelentőhöz</button>
      <p class="muted small">A következő lépésben a rendezvénybejelentőt töltöd ki, az adataidat előre beírjuk. Lehetőleg <?= (int)setting('min_workdays', '5') ?> munkanappal a rendezvény előtt küldd be.</p>
    </form>
  </aside>
</div>
