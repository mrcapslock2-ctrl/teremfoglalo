<?php
$tabs = [];
if (is_superadmin($me)) $tabs[] = ['settings', 'Általános'];
if (is_admin($me)) { $tabs[] = ['users', 'Felhasználók']; $tabs[] = ['duties', 'Szolgáltatások']; }
if (is_staff($me)) { $tabs[] = ['messages', 'Üzenet küldése']; $tabs[] = ['display_settings', 'Kijelző']; }
if (is_superadmin($me)) { $tabs[] = ['mail_templates', 'E-mail szövegek']; $tabs[] = ['audit', 'Tevékenységnapló']; $tabs[] = ['data_backup', 'Adatmentés']; $tabs[] = ['updates', 'Oldal frissítése']; $tabs[] = ['preview', 'Nézet szerepkörönként']; }
$cur = get('r');
?>
<div class="settings-head">
  <div class="muted small upper">Beállítások</div>
  <nav class="tabs" aria-label="Beállítások">
    <?php foreach ($tabs as [$r, $l]): ?><a href="<?= e(url($r)) ?>" class="<?= $cur === $r ? 'on' : '' ?>"><?= e($l) ?></a><?php endforeach; ?>
  </nav>
</div>
