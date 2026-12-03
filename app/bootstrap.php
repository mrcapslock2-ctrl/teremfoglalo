<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP_DIR', ROOT . '/app');
define('DATA_DIR', ROOT . '/data');
define('APP_VERSION', trim((string)@file_get_contents(ROOT . '/VERSION')) ?: '1.0.0');

date_default_timezone_set('Europe/Budapest');
mb_internal_encoding('UTF-8');

if (!is_dir(DATA_DIR)) { @mkdir(DATA_DIR, 0775, true); }
if (!is_dir(DATA_DIR . '/pdf')) { @mkdir(DATA_DIR . '/pdf', 0775, true); }

$CONFIG = is_file(ROOT . '/config.php') ? require ROOT . '/config.php' : null;

require APP_DIR . '/db.php';
require APP_DIR . '/helpers.php';
require APP_DIR . '/auth.php';
require APP_DIR . '/bookings.php';
require APP_DIR . '/mailer.php';
require APP_DIR . '/google.php';
require APP_DIR . '/webpush.php';
require APP_DIR . '/templates.php';
require APP_DIR . '/notify.php';
require APP_DIR . '/pdf.php';
require APP_DIR . '/updater.php';
require APP_DIR . '/ics.php';
require APP_DIR . '/tasks.php';
require APP_DIR . '/blackouts.php';
require APP_DIR . '/audit.php';
require APP_DIR . '/duties.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('TFSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}
