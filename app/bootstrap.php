<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP_DIR', ROOT . '/app');
define('DATA_DIR', ROOT . '/data');
define('APP_VERSION', trim((string)@file_get_contents(ROOT . '/VERSION')) ?: '1.0.0');

date_default_timezone_set('Europe/Budapest');
mb_internal_encoding('UTF-8');

if (!is_dir(DATA_DIR)) { @mkdir(DATA_DIR, 0775, true); }
if (!is_file(DATA_DIR . '/.htaccess')) { @file_put_contents(DATA_DIR . '/.htaccess', "Require all denied\nDeny from all\n"); }

$CONFIG = is_file(ROOT . '/config.php') ? require ROOT . '/config.php' : null;

require APP_DIR . '/db.php';
require APP_DIR . '/helpers.php';
require APP_DIR . '/auth.php';
require APP_DIR . '/apps.php';
require APP_DIR . '/webpush.php';
require APP_DIR . '/push.php';
require APP_DIR . '/updater.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('FRSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => is_https(),
    ]);
    session_start();
}
