<?php
declare(strict_types=1);
// Ütemezett feladatok (emlékeztetők, napi adatmentés).
// Szerveren:  */5 * * * * php /var/www/html/cron.php   vagy   wget -qO- "https://…/cron.php?key=KULCS"
require __DIR__ . '/app/bootstrap.php';
if ($CONFIG === null) exit;
migrate();
if (PHP_SAPI !== 'cli') {
    $key = setting('cron_key', '');
    if ($key === '' || !hash_equals($key, (string)($_GET['key'] ?? ''))) { http_response_code(403); exit('Tiltott.'); }
}
run_scheduled_tasks(true);
echo "OK " . now() . "\n";
