<?php
$items = [['Összes terem', null, '#0F2342']];
foreach ($rooms as $rm) $items[] = [$rm['name'], (int)$rm['id'], $rm['color']];
?>
<div class="pagehead"><div><h1>Foglalások a saját naptáradban</h1>
  <p class="muted">Add hozzá a Google Naptáradhoz az összes termet, vagy csak azokat, amelyek érdekelnek. A naptár magától frissül.</p></div></div>

<div class="card nopad">
  <?php foreach ($items as [$name, $rid, $color]): $u = ics_url($token, $rid); ?>
  <div class="listrow">
    <div class="row"><i class="dot" style="background: <?= e($color) ?>"></i><strong><?= e($name) ?></strong></div>
    <div class="row wr">
      <a class="btn primary sm gcal" href="<?= e(google_calendar_add_url($u)) ?>" target="_blank" rel="noopener"><?= google_logo() ?> Hozzáadás Google Naptárhoz</a>
      <a class="btn sm" href="<?= e(preg_replace('#^https?://#', 'webcal://', $u)) ?>">Outlook / Apple Naptár</a>
      <button class="btn sm" type="button" data-copy="<?= e($u) ?>">Link másolása</button>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="split">
  <section class="card stack grow small">
    <h2>Jó tudni</h2>
    <ul class="stack-s" style="margin:0;padding-left:18px">
      <li>A naptárban az <strong>engedélyezett</strong> foglalások látszanak, és a saját, még jóváhagyásra váró foglalásaid („engedélyezésre vár” jelöléssel).</li>
      <li><?= is_staff($me) ? 'Adminként minden foglalás nevét és részleteit látod.' : 'Mások foglalásainál csak annyi látszik, hogy „Foglalt”, a sajátjaidnál a teljes leírás.' ?></li>
      <li>A Google Naptár néhány óránként frissíti a feliratkozott naptárakat, ezért egy új foglalás nem mindig jelenik meg azonnal.</li>
      <li>A link személyes, ne add tovább. Ha mégis kikerült, kérj újat.</li>
    </ul>
  </section>
  <form method="post" class="card side stack small" onsubmit="return confirm('A régi linkek megszűnnek. Folytatod?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="reset_ics">
    <h2>Új linkek kérése</h2>
    <p class="muted">Ha a linked illetéktelen kézbe került, itt érvénytelenítheted.</p>
    <button class="btn danger">Új linkek készítése</button>
  </form>
</div>
<script>
document.querySelectorAll('[data-copy]').forEach(function (b) {
  b.addEventListener('click', function () {
    var t = b.getAttribute('data-copy');
    (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { b.textContent = 'Kimásolva'; setTimeout(function () { b.textContent = 'Link másolása'; }, 2000); })
      .catch(function () { window.prompt('Másold ki a linket:', t); });
  });
});
</script>
