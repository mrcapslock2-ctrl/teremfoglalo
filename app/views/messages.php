<?php require __DIR__ . '/_tabs.php';
$data = array_map(fn($u) => ['id' => (int)$u['id'], 'role' => $u['role'], 'd' => (int)$u['devices']], $users);
$withPush = count(array_filter($users, fn($u) => $u['devices'] > 0));
?>
<div class="pagehead"><div><h1>Üzenet küldése</h1><p class="muted">Push értesítés a kiválasztott munkatársak telefonjára és gépére. Aki nem kapcsolta be az értesítést, e-mailben is megkaphatja.</p></div></div>

<div class="split">
<form method="post" class="card stack grow" id="msgform">
  <?= csrf_field() ?>
  <h2>Kinek?</h2>
  <div class="seg msg-seg" role="radiogroup" aria-label="Címzettek">
    <label><input type="radio" name="target" value="all" checked><span>Mindenki</span></label>
    <label><input type="radio" name="target" value="roles"><span>Szerepkör szerint</span></label>
    <label><input type="radio" name="target" value="bookers"><span>Egy nap foglalói</span></label>
    <label><input type="radio" name="target" value="people"><span>Kiválasztott emberek</span></label>
  </div>

  <div class="tgt" data-t="roles" hidden>
    <div class="chips">
      <?php foreach (ROLES as $k => $l): ?><label class="chip ok"><input type="checkbox" name="roles[]" value="<?= e($k) ?>"><span><?= e($l) ?></span></label><?php endforeach; ?>
    </div>
  </div>
  <div class="tgt grid2" data-t="bookers" hidden>
    <label>Nap<input type="date" name="bdate" value="<?= e(date('Y-m-d')) ?>"></label>
    <label>Terem<select name="room"><option value="0">Minden terem</option><?php foreach ($rooms as $rm): ?><option value="<?= (int)$rm['id'] ?>"><?= e($rm['name']) ?></option><?php endforeach; ?></select></label>
    <p class="muted small full">Akiknek azon a napon (abban a teremben) foglalása van – pl. ha egy terem váratlanul zárva lesz.</p>
  </div>
  <div class="tgt" data-t="people" hidden>
    <input type="search" id="psearch" placeholder="Keresés névre…" autocomplete="off">
    <div class="peoplelist">
      <?php foreach ($users as $u): ?>
        <label class="person" data-name="<?= e(mb_strtolower($u['contact_name'] . ' ' . $u['email'])) ?>"><input type="checkbox" name="people[]" value="<?= (int)$u['id'] ?>">
          <span><strong><?= e($u['contact_name']) ?></strong> <span class="muted small"><?= e(ROLES[$u['role']] ?? $u['role']) ?></span></span>
          <span class="small <?= $u['devices'] ? 'pushon' : 'muted' ?>"><?= $u['devices'] ? '● push be' : 'csak e-mail' ?></span></label>
      <?php endforeach; ?>
    </div>
  </div>

  <h2 class="mt">Üzenet</h2>
  <label><span>Cím <span class="muted small" id="tcount">0/80</span></span><input name="title" id="mtitle" maxlength="80" required placeholder="pl. A 374-es terem holnap zárva"></label>
  <label><span>Szöveg <span class="muted small" id="bcount">0/300</span></span><textarea name="body" id="mbody" rows="3" maxlength="300" required placeholder="pl. Karbantartás miatt egész nap zárva lesz. A foglalásokat áttettük a Konferenciaterembe."></textarea></label>
  <label class="w-sm">Koppintásra megnyílik<select name="link"><option value="calendar">Naptár</option><option value="my">Foglalásaim</option></select></label>
  <label class="inline"><input type="checkbox" name="email" value="1" id="memail" checked> Aki nem kapcsolta be a push értesítést, e-mailben kapja meg</label>
  <label class="inline" id="mailall" ><input type="checkbox" name="email_all" value="1"> Mindenkinek menjen e-mail is (a push mellé)</label>

  <div class="sendbar">
    <div id="mcount" class="small"></div>
    <button class="btn primary big" id="msend">Küldés</button>
  </div>
</form>

<aside class="side stack">
  <div class="muted small upper">Így jelenik meg</div>
  <div class="pushprev">
    <img src="assets/icon-192.png" alt="" width="40" height="40">
    <div><div class="pp-app">TEREMFOGLALÓ · most</div><div class="pp-t" id="ptitle">Az üzenet címe</div><div class="pp-b" id="pbody">Az üzenet szövege ide kerül.</div></div>
  </div>
  <p class="muted small">Push értesítést most <strong><?= $withPush ?></strong> munkatárs kap (bekapcsolta valamelyik eszközén), összesen <?= count($users) ?> aktív felhasználóból.</p>

  <div class="muted small upper mt">Korábbi üzenetek</div>
  <div class="card nopad">
    <?php if (!$history): ?><p class="empty">Még nem küldtetek üzenetet.</p><?php endif; ?>
    <?php foreach ($history as $h): ?>
      <div class="msgrow">
        <strong><?= e($h['title']) ?></strong>
        <div class="small"><?= e($h['body']) ?></div>
        <div class="small muted"><?= e(hu_dt($h['created_at'])) ?> · <?= e($h['sender_name']) ?> · <?= e($h['target']) ?></div>
        <div class="small muted"><?= (int)$h['users_count'] ?> címzett · <?= (int)$h['delivered'] ?> eszközre kézbesítve<?= $h['emailed'] ? ' · ' . (int)$h['emailed'] . ' e-mail' : '' ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</aside>
</div>
<script>
(function () {
  var U = <?= json_encode($data) ?>, f = document.getElementById('msgform');
  var t = document.getElementById('mtitle'), b = document.getElementById('mbody');
  function sel() { return f.querySelector('input[name=target]:checked').value; }
  function count() {
    var mode = sel(), ids = [];
    if (mode === 'all') ids = U;
    else if (mode === 'roles') { var r = [].map.call(f.querySelectorAll('input[name="roles[]"]:checked'), function (x) { return x.value; }); ids = U.filter(function (u) { return r.indexOf(u.role) > -1; }); }
    else if (mode === 'people') { var p = [].map.call(f.querySelectorAll('input[name="people[]"]:checked'), function (x) { return +x.value; }); ids = U.filter(function (u) { return p.indexOf(u.id) > -1; }); }
    var el = document.getElementById('mcount');
    if (mode === 'bookers') { el.textContent = 'A címzettek száma küldéskor derül ki (az adott nap foglalói).'; return; }
    var push = ids.filter(function (u) { return u.d > 0; }).length;
    el.innerHTML = '<strong>' + ids.length + '</strong> címzett · ' + push + ' push értesítést kap' + (document.getElementById('memail').checked ? ' · ' + (ids.length - push) + ' e-mailt' : '');
    document.getElementById('msend').disabled = ids.length === 0;
  }
  f.querySelectorAll('input[name=target]').forEach(function (r) { r.addEventListener('change', function () {
    f.querySelectorAll('.tgt').forEach(function (x) { x.hidden = x.getAttribute('data-t') !== sel(); }); count(); }); });
  f.addEventListener('change', count);
  document.getElementById('memail').addEventListener('change', function () { document.getElementById('mailall').hidden = !this.checked; });
  function prev() {
    document.getElementById('ptitle').textContent = t.value || 'Az üzenet címe';
    document.getElementById('pbody').textContent = b.value || 'Az üzenet szövege ide kerül.';
    document.getElementById('tcount').textContent = t.value.length + '/80';
    document.getElementById('bcount').textContent = b.value.length + '/300';
  }
  t.addEventListener('input', prev); b.addEventListener('input', prev);
  var s = document.getElementById('psearch');
  if (s) s.addEventListener('input', function () { var q = s.value.toLowerCase(); f.querySelectorAll('.person').forEach(function (p) { p.hidden = q && p.getAttribute('data-name').indexOf(q) < 0; }); });
  f.addEventListener('submit', function (e) { if (!confirm('Biztosan elküldöd az üzenetet?')) e.preventDefault(); });
  count(); prev();
})();
</script>
