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

function mail_wrap(string $title, string $body): string
{
    return '<!doctype html><html><body style="margin:0;background:#F3F5F9;font-family:Arial,Helvetica,sans-serif;color:#15171C">'
        . '<div style="max-width:600px;margin:0 auto;padding:24px">'
        . '<div style="background:#0F2342;color:#fff;padding:16px 20px;border-radius:12px 12px 0 0;font-weight:bold;font-size:18px">'
        . '<span style="display:inline-block;background:#F28C28;color:#0F2342;border-radius:6px;padding:2px 8px;margin-right:8px">TF</span>Teremfoglaló</div>'
        . '<div style="background:#fff;padding:24px 20px;border-radius:0 0 12px 12px;font-size:15px;line-height:1.55">' . $body . '</div>'
        . '<div style="font-size:12px;color:#5A6070;padding:12px 4px">Ezt az üzenetet a Teremfoglaló rendszer küldte automatikusan.</div>'
        . '</div></body></html>';
}

function mail_button(string $href, string $label): string
{
    return '<a href="' . e($href) . '" style="display:inline-block;background:#F28C28;color:#0F2342;text-decoration:none;font-weight:bold;padding:12px 18px;border-radius:8px">' . e($label) . '</a>';
}

function mail_booking_box(array $b): string
{
    return '<div style="background:#F3F5F9;border-left:4px solid #F28C28;border-radius:8px;padding:14px 16px;margin:12px 0">'
        . '<div style="font-weight:bold;color:#0F2342">' . e($b['room_name']) . '</div>'
        . '<div>' . e(hu_date($b['bdate'])) . ', ' . e($b['start_time']) . '–' . e($b['end_time']) . '</div>'
        . '<div>' . e($b['title']) . ' · ' . (int)$b['headcount'] . ' fő · ' . e($b['ref']) . '</div>'
        . '<div style="font-size:13px;color:#4A4F5C">Szolgáltatások: ' . e(services_text($b['services'])) . '</div>'
        . '</div>' . ($b['_extra'] ?? '');
}
