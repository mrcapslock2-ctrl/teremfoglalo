<?php
declare(strict_types=1);
// Google OAuth visszatérési cím – a Google Cloud-ban ezt kell megadni engedélyezett átirányítási URI-ként.
require __DIR__ . '/app/bootstrap.php';
if ($CONFIG === null) { header('Location: index.php'); exit; }
migrate();
$u = current_user();
if (!$u || !is_superadmin($u)) { header('Location: index.php?r=login'); exit; }
if (isset($_GET['error'])) {
    flash('A Google összekapcsolás megszakadt: ' . get('error'), 'bad');
} else {
    try {
        $email = google_finish(get('code'), get('state'));
        audit('google_connected', $email);
        flash('Google fiók összekapcsolva' . ($email ? ': ' . $email : '') . '. A levelek mostantól erről a címről mennek.');
    } catch (Throwable $e) {
        flash($e->getMessage(), 'bad');
    }
}
header('Location: index.php?r=settings');
