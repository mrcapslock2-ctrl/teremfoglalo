<?php require __DIR__ . '/_tabs.php'; $d = MAIL_TEMPLATES[$key]; ?>
<div class="pagehead"><div><h1>E-mail szövegek</h1><p class="muted">A rendszer által küldött levelek tárgya és szövege. A kapcsos zárójeles mezők helyére a foglalás adatai kerülnek.</p></div></div>
<div class="split">
  <nav class="card stack side tplnav">
    <?php foreach (MAIL_TEMPLATES as $k => $x): ?>
      <a class="tplitem<?= $k === $key ? ' on' : '' ?>" href="<?= e(url('mail_templates', ['k' => $k])) ?>">
        <strong><?= e($x['label']) ?></strong><?php if (tpl_is_custom($k)): ?> <span class="badge st-pending">módosítva</span><?php endif; ?>
        <span class="muted small"><?= e($x['to']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="stack">
    <form method="post" class="card stack">
      <?= csrf_field() ?>
      <input type="hidden" name="k" value="<?= e($key) ?>">
      <h2><?= e($d['label']) ?></h2>
      <p class="muted small">Címzett: <?= e($d['to']) ?></p>
      <label>Tárgy <input name="subject" maxlength="300" value="<?= e($t['subject']) ?>"></label>
      <label>Szöveg <textarea name="body" rows="10" class="mono"><?= e($t['body']) ?></textarea></label>
      <label>Gomb felirata <input name="button" maxlength="80" value="<?= e($t['button']) ?>" placeholder="(nincs gomb)"></label>
      <details class="small"><summary>Beillesztható mezők és formázás</summary>
        <p class="muted">Üres sor = új bekezdés. <code>**szöveg**</code> = félkövér. <code>{foglalas}</code> a foglalás adatai egy dobozban, <code>{gomb}</code> a gomb.</p>
        <div class="row wr">
          <?php foreach (MAIL_PLACEHOLDERS as $ph => $desc): ?>
            <button type="button" class="btn sm" data-ins="<?= e($ph) ?>" title="<?= e($desc) ?>"><?= e($ph) ?></button>
          <?php endforeach; ?>
        </div>
      </details>
      <div class="row wr">
        <button class="btn primary" name="action" value="save">Mentés</button>
        <button class="btn" name="action" value="test">Mentés és próba levél nekem</button>
        <?php if (tpl_is_custom($key)): ?><button class="btn danger" name="action" value="reset" formnovalidate>Alapértelmezett visszaállítása</button><?php endif; ?>
      </div>
    </form>
    <div class="card stack">
      <h3>Előnézet <span class="muted small">(mintaadatokkal, a mentett szövegből)</span></h3>
      <div class="mailprev">
        <div class="mailprev-subj"><span class="muted small">Tárgy:</span> <?= e($pSubject) ?></div>
        <iframe class="mailprev-frame" title="Levél előnézete" sandbox="allow-popups" srcdoc="<?php $GLOBALS['__mail_logo_src'] = base_url() . '/assets/mail-logo.png'; echo e(mail_wrap($pSubject, $pHtml)); unset($GLOBALS['__mail_logo_src']); ?>" onload="this.style.height=(this.contentWindow.document.body.scrollHeight+4)+'px'"></iframe>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  var ta = document.querySelector('textarea[name=body]'), last = ta;
  document.querySelectorAll('input[name=subject],textarea[name=body]').forEach(function(el){ el.addEventListener('focus', function(){ last = el; }); });
  document.querySelectorAll('[data-ins]').forEach(function(b){ b.addEventListener('click', function(){
    var t = b.getAttribute('data-ins'), s = last.selectionStart || 0, en = last.selectionEnd || 0;
    last.value = last.value.slice(0, s) + t + last.value.slice(en); last.focus(); last.selectionStart = last.selectionEnd = s + t.length;
  }); });
  var r = document.querySelector('button[value=reset]');
  if (r) r.addEventListener('click', function(e){ if (!confirm('Visszaállítod az alapértelmezett szöveget?')) e.preventDefault(); });
})();
</script>
