<h1 class="disp h1">Üzenet küldése</h1>
<form method="post" class="card stack" id="sendForm">
  <?= csrf_field() ?>
  <label>Cím<input name="title" maxlength="120" required placeholder="pl. Rendkívüli frakcióülés"></label>
  <label>Szöveg<textarea name="body" maxlength="400" rows="3" placeholder="pl. Holnap 8:00-kor a Delegációs teremben."></textarea></label>
  <div>
    <div class="lbl">Kiknek?</div>
    <div class="chips">
      <?php foreach (ROLES as $k => $l): ?>
        <label class="chip-check" style="--c:<?= e(ROLE_COLORS[$k]) ?>"><input type="checkbox" name="roles[]" value="<?= e($k) ?>" checked><span><?= e($l) ?> <small><?= (int)($counts[$k] ?? 0) ?></small></span></label>
      <?php endforeach; ?>
    </div>
  </div>
  <label>Melyik alkalmazáshoz tartozik?
    <select name="app_id">
      <option value="">Általános (Frakció)</option>
      <?php foreach ($apps as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label class="check"><input type="checkbox" name="urgent" value="1"> Sürgős – csendes órákban is hanggal érkezzen</label>
  <div class="preview">
    <div class="muted small">Így jelenik meg:</div>
    <div class="pv"><span class="sq sm" id="pvIcon" style="background:#F23D4F"><?= icon('bell', 16, '#fff') ?></span><div><b><span id="pvApp">Frakció</span> · <span id="pvTitle">Cím</span></b><div class="small" id="pvBody"></div></div></div>
  </div>
  <button class="btn primary" onclick="return confirm('Biztosan elküldöd az üzenetet?')"><?= icon('send', 16) ?> Küldés</button>
</form>
<script>window.APPS_PV = <?= json_encode(array_map(fn($a) => ['id' => (int)$a['id'], 'name' => $a['name'], 'color' => $a['color'], 'svg' => icon($a['icon'], 16, '#fff')], $apps), JSON_UNESCAPED_UNICODE) ?>;</script>

<div class="sec" style="margin-top:22px">Korábbi üzenetek</div>
<?php if (!$hist): ?><p class="muted small">Még nem ment ki üzenet.</p><?php endif; ?>
<?php foreach ($hist as $m): $t = json_decode((string)$m['target'], true) ?: []; ?>
  <div class="card hist">
    <div class="row-between"><b><?= e($m['title']) ?></b><span class="muted small"><?= e(ago($m['created_at'])) ?></span></div>
    <?php if ($m['body']): ?><div class="small"><?= e($m['body']) ?></div><?php endif; ?>
    <div class="muted small"><?= e($m['sender_name'] ?: $m['sender_label']) ?> · <?= e($m['app_name'] ?: 'Frakció') ?> · <?= e(implode(', ', array_map(fn($r) => ROLES[$r] ?? $r, $t))) ?> · <?= (int)$m['recipients'] ?> címzett, <?= (int)$m['delivered'] ?>/<?= (int)$m['devices'] ?> eszköz</div>
  </div>
<?php endforeach; ?>
