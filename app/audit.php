<?php
declare(strict_types=1);

/* Activity log: who did what, when, from where. */

function audit(string $action, string $detail = '', ?array $user = null): void
{
    try {
        $u = $user ?? current_user();
        if ($u && ($u['real_role'] ?? '') === 'superadmin') $detail .= ' [előnézetben]';
        insert('audit_log', [
            'user_id' => $u['id'] ?? null,
            'user_name' => $u ? ($u['contact_name'] . ' <' . $u['email'] . '>') : '',
            'action' => $action,
            'detail' => mb_substr($detail, 0, 2000),
            'ip' => (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'cli'),
            'created_at' => now(),
        ]);
    } catch (Throwable $e) { app_log('Napló hiba: ' . $e->getMessage()); }
}

const AUDIT_LABELS = [
    'push_message' => 'Push üzenet küldése',
    'booking_hold' => 'Előfoglalás',
    'feedback' => 'Visszajelzés', 'duty_settings' => 'Szolgáltatás-felelősök módosítva', 'duty_sent' => 'Napi feladatlista kiküldve',
    'login' => 'Belépés', 'login_failed' => 'Sikertelen belépés', 'logout' => 'Kilépés', 'password' => 'Jelszócsere', 'password_reset' => 'Jelszó-visszaállítás kérése',
    'invite_accepted' => 'Fiók aktiválva', 'profile' => 'Profil módosítva',
    'booking_created' => 'Foglalás létrehozva', 'booking_series' => 'Ismétlődő foglalás', 'booking_modified' => 'Foglalás módosítva', 'booking_cancelled' => 'Foglalás lemondva',
    'booking_approved' => 'Engedélyezve', 'booking_rejected' => 'Elutasítva', 'booking_reopened' => 'Döntés visszavonva',
    'user_created' => 'Felhasználó létrehozva', 'user_updated' => 'Felhasználó módosítva', 'user_disabled' => 'Felhasználó letiltva', 'user_enabled' => 'Felhasználó engedélyezve', 'invite_resent' => 'Meghívó újraküldve',
    'room_saved' => 'Terem mentve', 'blackout_added' => 'Tiltott időszak felvéve', 'blackout_deleted' => 'Tiltott időszak törölve',
    'settings' => 'Beállítások', 'mail_settings' => 'Levelezés beállítva', 'google_connected' => 'Google fiók összekapcsolva', 'google_disconnected' => 'Google fiók leválasztva',
    'template_saved' => 'E-mail szöveg módosítva', 'ticker' => 'Hírszalag módosítva',
    'update' => 'Oldal frissítve', 'rollback' => 'Verzió visszaállítva', 'backup' => 'Adatmentés', 'restore' => 'Adatok visszaállítva', 'backup_deleted' => 'Mentés törölve',
    'preview' => 'Szerepkör-előnézet', 'export' => 'Exportálás',
];
