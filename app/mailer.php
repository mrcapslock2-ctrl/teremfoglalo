<?php
declare(strict_types=1);

require_once ROOT . '/lib/PHPMailer/Exception.php';
require_once ROOT . '/lib/PHPMailer/PHPMailer.php';
require_once ROOT . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Sends an HTML e-mail. $to may be a string or list of addresses.
 * Uses SMTP when configured under Főadmin › Beállítások, otherwise PHP mail().
 */
function send_mail($to, string $subject, string $html, array $attachments = []): bool
{
    $list = array_values(array_filter(array_map('trim', is_array($to) ? $to : preg_split('/[,;\s]+/', (string)$to))));
    $list = array_values(array_filter($list, fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL)));
    if (!$list) return false;

    $m = new PHPMailer(true);
    try {
        $m->CharSet = 'UTF-8';
        $mode = mail_mode();
        $from = setting('mail_from', '') ?: ('noreply@' . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
        if ($mode === 'google') {
            $m->isSMTP(); // only to get full headers (To, Subject) from preSend(); nothing connects to SMTP
            $from = setting('google_email', '') ?: $from;
        } elseif ($mode === 'gmail') {
            $m->isSMTP();
            $m->Host = 'smtp.gmail.com';
            $m->Port = 465;
            $m->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $m->SMTPAuth = true;
            $m->Username = setting('gmail_user', '');
            $m->Password = str_replace(' ', '', (string)setting('gmail_app_password', ''));
            $from = setting('gmail_user', '') ?: $from;
        } elseif ($mode === 'smtp') {
            $m->isSMTP();
            $m->Host = setting('smtp_host', '');
            $m->Port = (int)setting('smtp_port', '587');
            $sec = setting('smtp_secure', 'tls');
            if ($sec === 'ssl') $m->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            elseif ($sec === 'tls') $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            else { $m->SMTPSecure = ''; $m->SMTPAutoTLS = false; }
            if (setting('smtp_user', '')) {
                $m->SMTPAuth = true;
                $m->Username = setting('smtp_user', '');
                $m->Password = setting('smtp_pass', '');
            }
        } else {
            $m->isMail();
        }
        $m->setFrom($from, setting('mail_from_name', 'Teremfoglaló') ?: 'Teremfoglaló');
        $m->addReplyTo($from);
        foreach ($list as $a) $m->addAddress($a);
        $m->Subject = $subject;
        $m->isHTML(true);
        $m->Body = mail_wrap($subject, $html);
        mail_style(null);
        if (is_file(ROOT . '/assets/mail-logo.png')) $m->addEmbeddedImage(ROOT . '/assets/mail-logo.png', 'tf-logo', 'teremfoglalo.png', 'base64', 'image/png');
        $m->AltBody = trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</div>'], "\n", $html)), ENT_QUOTES, 'UTF-8'));
        foreach ($attachments as $path => $name) {
            if (is_file($path)) $m->addAttachment($path, $name);
        }
        if ($mode === 'google') {
            if (!$m->preSend()) throw new RuntimeException($m->ErrorInfo);
            google_send_raw($m->getSentMIMEMessage());
            $ok = true;
        } else {
            $ok = $m->send();
        }
        app_log('MAIL ok → ' . implode(', ', $list) . ' | ' . $subject);
        return $ok;
    } catch (Throwable $e) {
        app_log('MAIL HIBA → ' . implode(', ', $list) . ' | ' . $subject . ' | ' . $m->ErrorInfo . ' ' . $e->getMessage());
        return false;
    }
}

function mail_mode(): string
{
    $mode = setting('mail_mode', '');
    if ($mode === '') $mode = setting('smtp_host', '') ? 'smtp' : 'php';
    if ($mode === 'google' && !google_connected()) $mode = 'php';
    return $mode;
}

/** Levél hangulata: [kiemelő szín, halvány háttér, felirat]. A tpl_render állítja be sablononként. */
const MAIL_TONES = [
    'info' => ['#F28C28', '#FFF1E3'], 'ok' => ['#1E8A5A', '#E6F5EE'], 'bad' => ['#C23A3A', '#FDECEC'],
    'warn' => ['#E0761A', '#FFF1E3'], 'hold' => ['#14305C', '#E8EDF5'], 'muted' => ['#8A90A0', '#F1F2F5'],
];

function mail_style(?string $tone = null, string $kicker = ''): void
{
    $GLOBALS['__mail_style'] = $tone ? [$tone, $kicker] : null;
}

function mail_wrap(string $title, string $body): string
{
    [$tone, $kicker] = $GLOBALS['__mail_style'] ?? ['info', ''];
    [$acc, $tint] = MAIL_TONES[$tone] ?? MAIL_TONES['info'];
    $pre = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('/<p[^>]*>.*?<\/p>/su', '', $body, 1)), ENT_QUOTES, 'UTF-8')));
    $pre = mb_substr($pre, 0, 140);
    $host = parse_url(abs_url(''), PHP_URL_HOST) ?: '';
    $font = "font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    $pill = $kicker !== '' ? '<td align="right" style="' . $font . ';padding-left:12px"><span style="display:inline-block;background:' . $acc . ';color:' . (in_array($tone, ['info', 'warn'], true) ? '#0F2342' : '#ffffff') . ';white-space:nowrap;font-size:11px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;padding:5px 10px;border-radius:999px">' . e($kicker) . '</span></td>' : '';
    return '<!doctype html><html lang="hu"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light"><title>' . e($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#EEF1F6;-webkit-text-size-adjust:100%">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">' . e($pre) . str_repeat('&#8199;&#847; ', 30) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#EEF1F6"><tr><td align="center" style="padding:28px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px">'
        // fejléc
        . '<tr><td style="background:#0F2342;border-radius:16px 16px 0 0;padding:20px 24px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
        . '<td style="' . $font . ';color:#ffffff;font-size:18px;font-weight:700;white-space:nowrap"><img src="' . e($GLOBALS['__mail_logo_src'] ?? 'cid:tf-logo') . '" width="34" height="34" alt="" style="display:inline-block;width:34px;height:34px;border:0;border-radius:9px;margin-right:10px;vertical-align:middle"><span style="vertical-align:middle">Teremfoglaló</span></td>'
        . $pill . '</tr></table></td></tr>'
        . '<tr><td style="background:' . $acc . ';height:4px;line-height:4px;font-size:0">&nbsp;</td></tr>'
        // tartalom
        . '<tr><td style="background:#ffffff;padding:30px 28px 28px;' . $font . ';font-size:15px;line-height:1.6;color:#2A2E37">' . $body . '</td></tr>'
        // lábléc
        . '<tr><td style="background:#F7F8FB;border-top:1px solid #E6E9EF;border-radius:0 0 16px 16px;padding:18px 28px;' . $font . ';font-size:12px;line-height:1.6;color:#6B7180">'
        . 'Ezt a levelet a Teremfoglaló küldte automatikusan. Kérdésed van? Válaszolj erre a levélre.<br>'
        . '<a href="' . e(abs_url('profile')) . '" style="color:#6B7180">Értesítési beállítások</a> · <a href="' . e(abs_url('')) . '" style="color:#6B7180">' . e($host) . '</a>'
        . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

function mail_button(string $href, string $label): string
{
    $font = "font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:22px 0 6px"><tr><td style="background:#F28C28;border-radius:10px">'
        . '<a href="' . e($href) . '" style="display:inline-block;padding:14px 24px;' . $font . ';font-size:15px;font-weight:700;color:#0F2342;text-decoration:none;border-radius:10px">' . e($label) . ' &rarr;</a>'
        . '</td></tr></table>';
}

/** Google Naptár „esemény hozzáadása” link. */
function gcal_link(array $b): string
{
    $tz = new DateTimeZone(date_default_timezone_get());
    $s = (new DateTime($b['bdate'] . ' ' . $b['start_time'], $tz))->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    $e = (new DateTime($b['bdate'] . ' ' . $b['end_time'], $tz))->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    return 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE', 'text' => $b['title'] . ' – ' . $b['room_name'], 'dates' => $s . '/' . $e,
        'details' => 'Azonosító: ' . $b['ref'], 'location' => $b['room_name'],
    ]);
}

/** A foglalás „jegy” formában: bal oldalon a dátum, jobbra a részletek. */
function mail_booking_box(array $b): string
{
    $font = "font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    $t = strtotime($b['bdate']);
    $svc = array_filter(explode(',', (string)($b['services'] ?? '')));
    $chips = '';
    foreach ($svc as $k) if (isset(SERVICES[$k])) $chips .= '<span style="display:inline-block;background:#F1F3F7;color:#3A3F4B;border-radius:999px;padding:3px 10px;margin:6px 6px 0 0;font-size:12px;font-weight:600">' . e(SERVICES[$k]) . '</span>';
    $meta = array_filter([(int)($b['headcount'] ?? 0) ? (int)$b['headcount'] . ' fő' : '', $b['ref'] ?? '']);
    $showCal = !empty($b['id']) && in_array($b['status'] ?? '', ['approved', 'pending'], true);
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;border:1px solid #E3E7EE;border-radius:14px;border-collapse:separate;overflow:hidden">'
        . '<tr>'
        . '<td width="96" valign="middle" align="center" style="background:#0F2342;border-radius:13px 0 0 ' . ($showCal ? '0' : '13px') . ';padding:16px 8px;' . $font . '">'
        . '<div style="color:#F28C28;font-size:12px;font-weight:800;letter-spacing:.12em">' . e(mb_strtoupper(HU_MONTHS_SHORT[(int)date('n', $t)])) . '</div>'
        . '<div style="color:#ffffff;font-size:36px;font-weight:800;line-height:1.1">' . (int)date('j', $t) . '</div>'
        . '<div style="color:#C9D2E3;font-size:12px">' . e(HU_DAYS[(int)date('w', $t)]) . '</div>'
        . '</td>'
        . '<td valign="middle" style="padding:16px 18px;' . $font . '">'
        . '<div style="font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#8A90A0">' . e($b['room_name']) . '</div>'
        . '<div style="font-size:22px;font-weight:800;color:#0F2342;line-height:1.25;margin-top:2px">' . e($b['start_time']) . ' – ' . e($b['end_time']) . '</div>'
        . '<div style="font-size:15px;color:#2A2E37;margin-top:4px;font-weight:600">' . e($b['title']) . '</div>'
        . ($meta ? '<div style="font-size:13px;color:#6B7180;margin-top:2px">' . e(implode(' · ', $meta)) . '</div>' : '')
        . ($chips ? '<div>' . $chips . '</div>' : '')
        . '</td></tr>'
        . ($showCal ? '<tr><td colspan="2" style="background:#F7F8FB;border-top:1px dashed #D5D9E2;padding:10px 18px;' . $font . ';font-size:13px"><a href="' . e(gcal_link($b)) . '" style="color:#14305C;font-weight:600;text-decoration:none">&#43; Hozzáadás a Google Naptárhoz</a></td></tr>' : '')
        . '</table>' . ($b['_extra'] ?? '');
}
