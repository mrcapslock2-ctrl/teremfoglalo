<div class="pagehead"><div><h1>Profil</h1><p class="muted"><?= e($me['email']) ?> · <?= e(ROLES[$me['role']]) ?></p></div></div>
<div class="split">
  <form method="post" class="card stack grow">
    <?= csrf_field() ?>
    <h2>Adatok a rendezvénybejelentőhöz</h2>
    <label>A rendezvény szervezője<input name="organizer" value="<?= e($me['organizer']) ?>"></label>
    <div class="grid2">
      <label>Kapcsolattartó neve<input name="contact_name" value="<?= e($me['contact_name']) ?>"></label>
      <label>Telefon<input name="phone" value="<?= e($me['phone']) ?>"></label>
    </div>
    <label>A beléptetést intéző neve<input name="entry_name" value="<?= e($me['entry_name']) ?>"></label>
    <p class="muted small">Az e-mail címet csak az adminisztrátor módosíthatja.</p>
    <button class="btn primary">Mentés</button>
  </form>
  <aside class="side stack">
    <section class="card stack">
      <h2>Saját naptár</h2>
      <p class="small muted">A foglalásokat a Google Naptáradban is láthatod.</p>
      <a class="btn sm" href="<?= e(url('calendar_feeds')) ?>"><?= google_logo() ?> Hozzáadás Google Naptárhoz</a>
    </section>
    <section class="card stack">
      <h2>Push értesítések</h2>
      <p class="small muted" id="push-state">Ezen az eszközön: ellenőrzés…</p>
      <div class="row wr">
        <button class="btn primary sm" id="push-enable" type="button">Bekapcsolás ezen az eszközön</button>
        <button class="btn sm" id="push-disable" type="button" hidden>Kikapcsolás</button>
        <?php if ($pushCount): ?><form method="post" action="<?= e(url('push_test')) ?>"><?= csrf_field() ?><button class="btn sm">Teszt küldése</button></form><?php endif; ?>
      </div>
      <p class="muted small">Bekapcsolt eszközök: <?= (int)$pushCount ?>. iPhone-on előbb add a Teremfoglalót a Főképernyőhöz (Megosztás › Főképernyőhöz adás), és onnan nyisd meg.</p>
    </section>
    <form method="post" class="card stack">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <h2>Jelszó módosítása</h2>
      <label>Jelenlegi jelszó<input type="password" name="old" required autocomplete="current-password"></label>
      <label>Új jelszó (min. 8 karakter)<input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
      <button class="btn">Jelszó módosítása</button>
    </form>
  </aside>
</div>
