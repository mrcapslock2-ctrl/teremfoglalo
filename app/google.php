<?php
declare(strict_types=1);

/*
 * Sending e-mail through a Google account (Gmail API, OAuth 2.0).
 * The Főadmin connects a Google account once; the app keeps a refresh token
 * and sends with the gmail.send scope only (it cannot read the mailbox).
 */

const GOOGLE_SCOPE = 'https://www.googleapis.com/auth/gmail.send openid email';

function google_redirect_uri(): string
{
    return base_url() . '/google-callback.php';
}

function google_configured(): bool
{
    return setting('google_client_id', '') !== '' && setting('google_client_secret', '') !== '';
}

function google_connected(): bool
{
    return setting('google_refresh_token', '') !== '';
}

function google_auth_url(): string
{
    $_SESSION['google_state'] = bin2hex(random_bytes(16));
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => setting('google_client_id', ''),
        'redirect_uri' => google_redirect_uri(),
        'response_type' => 'code',
        'scope' => GOOGLE_SCOPE,
        'access_type' => 'offline',
        'prompt' => 'consent',
        'include_granted_scopes' => 'true',
        'state' => $_SESSION['google_state'],
    ]);
}

function google_post(string $url, array $fields): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    $body = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $j = json_decode($body, true) ?: [];
    if ($code >= 400 || isset($j['error'])) {
        throw new RuntimeException('Google: ' . ($j['error_description'] ?? $j['error']['message'] ?? $j['error'] ?? "HTTP $code"));
    }
    return $j;
}

/** Handles the OAuth callback; stores the refresh token and the account e-mail. */
function google_finish(string $code, string $state): string
{
    if (!isset($_SESSION['google_state']) || !hash_equals($_SESSION['google_state'], $state)) {
        throw new RuntimeException('Lejárt vagy érvénytelen kérés. Próbáld újra.');
    }
    unset($_SESSION['google_state']);
    $t = google_post('https://oauth2.googleapis.com/token', [
        'code' => $code,
        'client_id' => setting('google_client_id', ''),
        'client_secret' => setting('google_client_secret', ''),
        'redirect_uri' => google_redirect_uri(),
        'grant_type' => 'authorization_code',
    ]);
    if (empty($t['refresh_token'])) throw new RuntimeException('A Google nem adott tartós hozzáférést. Próbáld újra az összekapcsolást.');
    $email = '';
    if (!empty($t['id_token'])) {
        $parts = explode('.', $t['id_token']);
        $payload = json_decode((string)b64u_dec($parts[1] ?? ''), true) ?: [];
        $email = (string)($payload['email'] ?? '');
    }
    set_setting('google_refresh_token', $t['refresh_token']);
    set_setting('google_email', $email);
    set_setting('google_access_token', (string)($t['access_token'] ?? ''));
    set_setting('google_access_expires', (string)(time() + (int)($t['expires_in'] ?? 0) - 60));
    set_setting('mail_mode', 'google');
    return $email;
}

function google_disconnect(): void
{
    $rt = setting('google_refresh_token', '');
    if ($rt) {
        try { google_post('https://oauth2.googleapis.com/revoke', ['token' => $rt]); } catch (Throwable $e) { }
    }
    foreach (['google_refresh_token', 'google_email', 'google_access_token', 'google_access_expires'] as $k) set_setting($k, '');
    if (setting('mail_mode') === 'google') set_setting('mail_mode', 'php');
}

function google_access_token(): string
{
    if ((int)setting('google_access_expires', '0') > time() && setting('google_access_token', '')) {
        return (string)setting('google_access_token');
    }
    $t = google_post('https://oauth2.googleapis.com/token', [
        'client_id' => setting('google_client_id', ''),
        'client_secret' => setting('google_client_secret', ''),
        'refresh_token' => setting('google_refresh_token', ''),
        'grant_type' => 'refresh_token',
    ]);
    set_setting('google_access_token', (string)$t['access_token']);
    set_setting('google_access_expires', (string)(time() + (int)$t['expires_in'] - 60));
    return (string)$t['access_token'];
}

/** Sends a fully built MIME message through the Gmail API. */
function google_send_raw(string $mime): void
{
    $ch = curl_init('https://gmail.googleapis.com/gmail/v1/users/me/messages/send');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['raw' => b64u($mime)]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . google_access_token()],
    ]);
    $body = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 400) {
        $j = json_decode($body, true) ?: [];
        throw new RuntimeException('Gmail küldési hiba: ' . ($j['error']['message'] ?? "HTTP $code"));
    }
}

function google_logo(): string
{
    return '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.4-.2-2H12v3.8h5.4a4.6 4.6 0 01-2 3v2.5h3.2c1.9-1.7 3-4.3 3-7.3z"/><path fill="#34A853" d="M12 22c2.7 0 5-.9 6.6-2.4l-3.2-2.5c-.9.6-2 1-3.4 1-2.6 0-4.8-1.8-5.6-4.1H3.1v2.6A10 10 0 0012 22z"/><path fill="#FBBC05" d="M6.4 14c-.2-.6-.3-1.3-.3-2s.1-1.4.3-2V7.4H3.1a10 10 0 000 9.2L6.4 14z"/><path fill="#EA4335" d="M12 5.9c1.5 0 2.8.5 3.8 1.5l2.8-2.8A10 10 0 003.1 7.4L6.4 10c.8-2.3 3-4.1 5.6-4.1z"/></svg>';
}
