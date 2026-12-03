<?php
declare(strict_types=1);

/*
 * Minimal Web Push (RFC 8030 / 8291 aes128gcm / RFC 8292 VAPID) using only openssl + curl.
 */

function b64u(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function b64u_dec(string $s): string
{
    return (string)base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4));
}

function ec_new_key(): array
{
    $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$k) throw new RuntimeException('Az OpenSSL nem tud EC kulcsot létrehozni.');
    $d = openssl_pkey_get_details($k);
    $pub = "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    openssl_pkey_export($k, $pem);
    return [$k, $pub, $pem];
}

function ec_public_from_raw(string $raw)
{
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw;
    $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    return openssl_pkey_get_public($pem);
}

function vapid_public_key(): string
{
    $pub = setting('vapid_public', '');
    if ($pub === '') {
        [, $raw, $pem] = ec_new_key();
        set_setting('vapid_public', b64u($raw));
        set_setting('vapid_private_pem', $pem);
        $pub = b64u($raw);
    }
    return $pub;
}

function der_to_raw_sig(string $der): string
{
    $off = 2;
    if (ord($der[1]) & 0x80) $off += ord($der[1]) & 0x7f;
    $rlen = ord($der[$off + 1]);
    $r = substr($der, $off + 2, $rlen);
    $off = $off + 2 + $rlen;
    $slen = ord($der[$off + 1]);
    $s = substr($der, $off + 2, $slen);
    $r = str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT);
    $s = str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    return $r . $s;
}

function vapid_header(string $endpoint): string
{
    $pub = vapid_public_key();
    $priv = openssl_pkey_get_private((string)setting('vapid_private_pem', ''));
    $p = parse_url($endpoint);
    $aud = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    $sub = setting('vapid_subject', '') ?: ('mailto:' . (setting('mail_from', '') ?: 'admin@example.com'));
    $h = b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $c = b64u(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => $sub]));
    openssl_sign("$h.$c", $sig, $priv, OPENSSL_ALGO_SHA256);
    return 'vapid t=' . "$h.$c." . b64u(der_to_raw_sig($sig)) . ', k=' . $pub;
}

function webpush_encrypt(string $payload, string $uaPublicB64, string $authB64): string
{
    $uaPub = b64u_dec($uaPublicB64);
    $auth = b64u_dec($authB64);
    [$asKey, $asPub] = ec_new_key();
    $shared = openssl_pkey_derive(ec_public_from_raw($uaPub), $asKey, 32);
    if ($shared === false) throw new RuntimeException('ECDH hiba');
    $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPub . $asPub, $auth);
    $salt = random_bytes(16);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $ct = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
    return $salt . pack('N', 4096) . chr(strlen($asPub)) . $asPub . $ct . $tag;
}

/** Sends a push to one subscription row. Returns HTTP status (0 on network error). */
function webpush_send(array $sub, array $message): int
{
    try {
        $body = webpush_encrypt(json_encode($message, JSON_UNESCAPED_UNICODE), $sub['p256dh'], $sub['auth']);
        $ch = curl_init($sub['endpoint']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/octet-stream',
                'Content-Encoding: aes128gcm',
                'TTL: 86400',
                'Urgency: high',
                'Authorization: ' . vapid_header($sub['endpoint']),
            ],
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 404 || $code === 410) q('DELETE FROM push_subs WHERE id = ?', [$sub['id']]);
        if ($code >= 400) app_log("PUSH hiba $code → user {$sub['user_id']}");
        return $code;
    } catch (Throwable $e) {
        app_log('PUSH kivétel: ' . $e->getMessage());
        return 0;
    }
}

/** Push to a set of users. $message: title, body, url, tag. */
function push_to_users(array $userIds, array $message): void
{
    $userIds = array_values(array_unique(array_map('intval', $userIds)));
    if (!$userIds) return;
    $in = implode(',', array_fill(0, count($userIds), '?'));
    $subs = q("SELECT * FROM push_subs WHERE user_id IN ($in)", $userIds)->fetchAll();
    foreach ($subs as $s) webpush_send($s, $message);
    app_log('PUSH → ' . count($subs) . ' eszköz | ' . ($message['title'] ?? ''));
}

/** Kézi üzenet: [címzett felhasználók, eszközök, sikeres kézbesítés]. */
function push_broadcast(array $userIds, array $message): array
{
    $userIds = array_values(array_unique(array_map('intval', $userIds)));
    if (!$userIds) return [0, 0, 0];
    $in = implode(',', array_fill(0, count($userIds), '?'));
    $subs = q("SELECT * FROM push_subs WHERE user_id IN ($in)", $userIds)->fetchAll();
    $ok = 0;
    foreach ($subs as $s) { $code = webpush_send($s, $message); if ($code >= 200 && $code < 300) $ok++; }
    app_log('PUSH üzenet → ' . count($subs) . ' eszköz, ' . $ok . ' sikeres | ' . ($message['title'] ?? ''));
    return [count($userIds), count($subs), $ok];
}
