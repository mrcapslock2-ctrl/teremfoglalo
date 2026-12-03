<?php
declare(strict_types=1);

/*
 * Editable e-mail texts. Each template has a subject and a plain-text body with {placeholders}.
 * In the body: an empty line starts a new paragraph, **text** is bold,
 * {foglalas} inserts the booking box and {gomb} the action button.
 */

const MAIL_TEMPLATES = [
    'uj_jovahagyonak' => [
        'label' => 'Új bejelentő – a jóváhagyónak',
        'to' => 'A terem jóváhagyójának (Hivatalvezetés / Sajtóosztály címe), PDF melléklettel',
        'subject' => '{tipus} – {terem}, {datum_rovid} {kezdes}',
        'body' => "{tipus} érkezett jóváhagyásra ({jovahagyo}).\n\n{foglalas}\n\nBejelentő: **{nev}**, {telefon}, {email}\n\n{gomb}",
        'button' => 'Megnyitás és jóváhagyás',
    ],
    'visszaigazolas' => [
        'label' => 'Visszaigazolás – a bejelentőnek',
        'to' => 'A bejelentőnek, beküldés után, PDF melléklettel',
        'subject' => 'Rendezvénybejelentő beérkezett – {terem}, {datum_rovid} {kezdes}',
        'body' => "Kedves {nev}!\n\nRendezvénybejelentődet megkaptuk, és továbbítottuk engedélyezésre ({jovahagyo}):\n\n{foglalas}\n\nMellékelve küldjük a kitöltött bejelentőt. Az engedélyezésről külön értesítünk.\n\n{gomb}",
        'button' => 'Foglalás megtekintése',
    ],
    'modositas' => [
        'label' => 'Módosítás fogadva – a bejelentőnek',
        'to' => 'A bejelentőnek, amikor módosítja a foglalását, PDF melléklettel',
        'subject' => 'Módosítási szándékodat fogadtuk – {terem}, {datum_rovid} {kezdes}',
        'body' => "Kedves {nev}!\n\n**Fogadtuk a foglalásod módosítási szándékát.** A módosított adatokat továbbítottuk jóváhagyásra ({jovahagyo}). Amíg el nem bírálják, a foglalás jóváhagyásra vár.\n\nMódosított adatok: {valtozasok}\n\n{foglalas}\n\nMellékelve küldjük a frissített bejelentőt. A döntésről külön értesítünk.\n\n{gomb}",
        'button' => 'Foglalás megtekintése',
    ],
    'elofoglalas' => [
        'label' => 'Előfoglalás rögzítve – a bejelentőnek',
        'to' => 'A felhasználónak, amikor előfoglal egy időpontot',
        'subject' => 'Előfoglaltad – {terem}, {datum_rovid} {kezdes}',
        'body' => "Kedves {nev}!\n\n**Előfoglaltad az időpontot.** {lejar}-ig a tiéd, addig senki más nem foglalhatja le.\n\n{foglalas}\n\nAz előfoglalás még nem megy jóváhagyásra. Add meg a részleteket és küldd be, különben a lejáratkor az időpont felszabadul.\n\n{gomb}",
        'button' => 'Véglegesítés',
    ],
    'elofoglalas_lejar' => [
        'label' => 'Előfoglalás hamarosan lejár',
        'to' => 'A felhasználónak, 2 órával az előfoglalás lejárta előtt',
        'subject' => 'Hamarosan lejár az előfoglalásod – {terem}, {datum_rovid}',
        'body' => "Kedves {nev}!\n\nAz előfoglalásod **{lejar}** lejár. Ha kell a terem, véglegesítsd most a részletekkel.\n\n{foglalas}\n\n{gomb}",
        'button' => 'Véglegesítés most',
    ],
    'elofoglalas_lejart' => [
        'label' => 'Előfoglalás lejárt',
        'to' => 'A felhasználónak, ha nem véglegesítette az előfoglalást',
        'subject' => 'Lejárt az előfoglalásod – {terem}, {datum_rovid}',
        'body' => "Kedves {nev}!\n\nAz előfoglalásod lejárt, mert nem véglegesítetted, ezért az időpont felszabadult.\n\n{foglalas}\n\nHa mégis kell, foglald le újra – ha még szabad.\n\n{gomb}",
        'button' => 'Újra lefoglalom',
    ],
    'engedelyezve' => [
        'label' => 'Engedélyezve – a bejelentőnek',
        'to' => 'A bejelentőnek, amikor a jóváhagyó engedélyezte',
        'subject' => 'Rendezvényed engedélyezték – {terem}, {datum_rovid}',
        'body' => "Kedves {nev}!\n\n**Rendezvényedet engedélyezték.** A terem a tiéd.\n\n{foglalas}\n\n{gomb}",
        'button' => 'Foglalás megtekintése',
    ],
    'elutasitva' => [
        'label' => 'Elutasítva – a bejelentőnek',
        'to' => 'A bejelentőnek, amikor a jóváhagyó elutasította',
        'subject' => 'Rendezvényed elutasították – {terem}, {datum_rovid}',
        'body' => "Kedves {nev}!\n\n**Rendezvényedet sajnos elutasították.**\n\nIndoklás: {indoklas}\n\n{foglalas}\n\n{gomb}",
        'button' => 'Foglalás megtekintése',
    ],
    'sorozat_engedelyezve' => [
        'label' => 'Ismétlődő foglalás engedélyezve',
        'to' => 'A bejelentőnek, amikor a teljes sorozatot engedélyezték',
        'subject' => 'Ismétlődő rendezvényed engedélyezték – {terem}',
        'body' => "Kedves {nev}!\n\n**Az ismétlődő foglalásodat engedélyezték** ({alkalmak_szama} alkalom).\n\n{foglalas}\n\nAlkalmak: {alkalmak}\n\n{gomb}",
        'button' => 'Foglalás megtekintése',
    ],
    'emlekezteto_nap' => [
        'label' => 'Emlékeztető – előző nap',
        'to' => 'A bejelentőnek, a rendezvény előtti nap délután',
        'subject' => 'Holnap: {esemeny} – {terem}',
        'body' => "Kedves {nev}!\n\nEmlékeztető: holnap {kezdes}-kor kezdődik a rendezvényed.\n\n{foglalas}\n\n{gomb}",
        'button' => 'Foglalás megtekintése',
    ],
    'emlekezteto_ora' => [
        'label' => 'Emlékeztető – 1 órával előtte',
        'to' => 'A bejelentőnek, 1 órával a kezdés előtt',
        'subject' => 'Hamarosan: {esemeny} – {terem}',
        'body' => "Kedves {nev}!\n\nEmlékeztető: {kezdes}-kor kezdődik a rendezvényed.\n\n{foglalas}\n\n{gomb}",
        'button' => 'Foglalás megtekintése',
    ],
    'lemondva' => [
        'label' => 'Foglalás lemondva – a jóváhagyónak',
        'to' => 'A terem jóváhagyójának, ha egy foglalást lemondanak',
        'subject' => 'Foglalás lemondva – {terem}, {datum_rovid}',
        'body' => "Az alábbi foglalást lemondták:\n\n{foglalas}",
        'button' => '',
    ],
    'napi_feladat' => [
        'label' => 'Napi feladatlista – a felelősöknek',
        'to' => 'A szolgáltatások felelőseinek, reggel, ha aznap feladatuk van',
        'subject' => 'Mai feladatok – {datum_rovid} ({darab} rendezvény)',
        'body' => "Jó reggelt!\n\nA mai rendezvényekhez az alábbiakra lesz szükség:\n\n{lista}\n\n{gomb}",
        'button' => 'Napi lista megnyitása',
    ],
    'feladat_uj' => [
        'label' => 'Új feladat mára – a felelősöknek',
        'to' => 'A felelősöknek, ha a reggeli lista után engedélyeznek egy mai rendezvényt',
        'subject' => 'Új feladat ma – {terem}, {kezdes}',
        'body' => "Ma engedélyeztek egy rendezvényt, amelyhez rád is szükség lesz:\n\n{lista}",
        'button' => '',
    ],
    'feladat_elmarad' => [
        'label' => 'Mai rendezvény elmarad – a felelősöknek',
        'to' => 'A felelősöknek, ha egy mai, már kiküldött rendezvényt lemondanak',
        'subject' => 'Elmarad – {terem}, {kezdes}',
        'body' => "A mai alábbi rendezvény **elmarad**, a hozzá tartozó feladattal nem kell készülni:\n\n{foglalas}",
        'button' => '',
    ],
    'visszajelzes' => [
        'label' => 'Hogy sikerült? – a bejelentőnek',
        'to' => 'A bejelentőnek, a rendezvény vége után',
        'subject' => 'Hogy sikerült? – {esemeny}',
        'body' => "Kedves {nev}!\n\nVéget ért a rendezvényed ({terem}, {datum_rovid} {kezdes}). Kérjük, pár kattintással jelezd, megtartottátok-e, és volt-e gond a teremmel vagy a technikával. Ezzel segítesz, hogy legközelebb minden rendben legyen.\n\n{gomb}",
        'button' => 'Visszajelzés küldése',
    ],
    'hibajelzes' => [
        'label' => 'Probléma a teremben – az adminoknak',
        'to' => 'A visszajelzések címzettjeinek, ha a bejelentő problémát jelzett',
        'subject' => 'Probléma jelezve – {terem}, {datum_rovid}',
        'body' => "**{nev}** problémát jelzett a(z) „{esemeny}” rendezvény után.\n\nTerem: {terem}, {datum} {kezdes}–{befejezes}\n\nProbléma: **{problemak}**\n\nMegjegyzés: {megjegyzes}\n\n{gomb}",
        'button' => 'Foglalás megnyitása',
    ],
    'uzenet' => [
        'label' => 'Kézi üzenet (push mellé e-mailben)',
        'to' => 'A címzetteknek, ha az üzenetküldésnél az e-mailt is bejelölik',
        'subject' => '{uzenet_cim}',
        'body' => "Kedves {nev}!\n\n{uzenet}\n\n– {kuldo}\n\n{gomb}",
        'button' => 'Megnyitás',
    ],
    'meghivo' => [
        'label' => 'Meghívó új felhasználónak',
        'to' => 'Az új felhasználónak, amikor az admin létrehozza',
        'subject' => 'Meghívó a Teremfoglalóba',
        'body' => "Kedves {nev}!\n\nLétrehoztuk a fiókodat a Teremfoglaló rendszerben. Az alábbi gombra kattintva add meg az adataidat, és állítsd be a jelszavad.\n\n{gomb}\n\nA link 7 napig érvényes.",
        'button' => 'Fiók aktiválása',
    ],
    'jelszo' => [
        'label' => 'Elfelejtett jelszó',
        'to' => 'A felhasználónak, ha új jelszót kér',
        'subject' => 'Új jelszó beállítása',
        'body' => "Kedves {nev}!\n\nÚj jelszót kértél a Teremfoglalóhoz.\n\n{gomb}\n\nA link 2 óráig érvényes. Ha nem te kérted, hagyd figyelmen kívül.",
        'button' => 'Új jelszó beállítása',
    ],
];

const MAIL_PLACEHOLDERS = [
    '{nev}' => 'a bejelentő / felhasználó neve', '{esemeny}' => 'a rendezvény megnevezése', '{terem}' => 'a terem neve',
    '{datum}' => 'dátum napnévvel', '{datum_rovid}' => 'rövid dátum (dec. 14.)', '{kezdes}' => 'kezdés', '{befejezes}' => 'befejezés',
    '{letszam}' => 'létszám', '{azonosito}' => 'foglalási azonosító', '{jovahagyo}' => 'Hivatalvezetés / Sajtóosztály',
    '{telefon}' => 'telefonszám', '{email}' => 'e-mail cím', '{indoklas}' => 'elutasítás indoka', '{tipus}' => 'új / módosított / ismétlődő',
    '{alkalmak}' => 'sorozat dátumai', '{alkalmak_szama}' => 'sorozat alkalmainak száma', '{valtozasok}' => 'módosított adatok (módosításnál)', '{foglalas}' => 'a foglalás adatai dobozban', '{lista}' => 'feladatlista (napi listánál)', '{darab}' => 'rendezvények száma (napi listánál)', '{problemak}' => 'jelzett problémák', '{megjegyzes}' => 'visszajelzés megjegyzése', '{lejar}' => 'előfoglalás lejárata', '{uzenet_cim}' => 'kézi üzenet címe', '{uzenet}' => 'kézi üzenet szövege', '{kuldo}' => 'a küldő neve és szerepköre', '{gomb}' => 'a gomb (link)',
];

function tpl_get(string $key): array
{
    $d = MAIL_TEMPLATES[$key];
    return [
        'subject' => setting('tpl_' . $key . '_subject', '') ?: $d['subject'],
        'body' => setting('tpl_' . $key . '_body', '') ?: $d['body'],
        'button' => setting('tpl_' . $key . '_button', '') ?: $d['button'],
    ];
}

function tpl_is_custom(string $key): bool
{
    return (setting('tpl_' . $key . '_subject', '') . setting('tpl_' . $key . '_body', '') . setting('tpl_' . $key . '_button', '')) !== '';
}

function tpl_vars_from_booking(array $b): array
{
    return [
        '{nev}' => $b['contact_name'], '{esemeny}' => $b['title'], '{terem}' => $b['room_name'],
        '{datum}' => hu_date($b['bdate']), '{datum_rovid}' => hu_short($b['bdate']), '{kezdes}' => $b['start_time'], '{befejezes}' => $b['end_time'],
        '{letszam}' => (string)$b['headcount'], '{azonosito}' => $b['ref'], '{jovahagyo}' => APPROVER_ROLES[$b['approver_role'] ?? ''] ?? 'jóváhagyó',
        '{telefon}' => $b['phone'], '{email}' => $b['email'], '{indoklas}' => $b['reject_reason'] ?: '—',
    ];
}

/** Renders a template to [subject, html body]. $vars: '{name}' => text; $b: booking for {foglalas}; $buttonUrl for {gomb}. */
const TPL_TONES = [
    'uj_jovahagyonak' => ['info', 'Jóváhagyásra vár'], 'visszaigazolas' => ['info', 'Beérkezett'], 'modositas' => ['info', 'Módosítás fogadva'],
    'engedelyezve' => ['ok', 'Engedélyezve'], 'elutasitva' => ['bad', 'Elutasítva'], 'sorozat_engedelyezve' => ['ok', 'Engedélyezve'],
    'emlekezteto_nap' => ['warn', 'Holnap'], 'emlekezteto_ora' => ['warn', 'Hamarosan kezdődik'], 'lemondva' => ['muted', 'Lemondva'],
    'napi_feladat' => ['info', 'Mai feladatok'], 'feladat_uj' => ['warn', 'Új feladat'], 'feladat_elmarad' => ['muted', 'Elmarad'],
    'visszajelzes' => ['info', 'Hogy sikerült?'], 'hibajelzes' => ['bad', 'Probléma'],
    'elofoglalas' => ['hold', 'Előfoglalás'], 'elofoglalas_lejar' => ['warn', 'Hamarosan lejár'], 'elofoglalas_lejart' => ['muted', 'Lejárt'],
    'meghivo' => ['info', 'Meghívó'], 'uzenet' => ['info', 'Üzenet'], 'jelszo' => ['info', 'Új jelszó'],
];

function tpl_render(string $key, array $vars, ?array $b = null, string $buttonUrl = '', ?array $override = null): array
{
    $t = $override ?? tpl_get($key);
    mail_style(...(TPL_TONES[$key] ?? ['info', '']));
    $list = (string)($vars['{lista}'] ?? ''); unset($vars['{lista}']);
    $subject = strtr($t['subject'], array_map('strval', $vars));
    $text = strtr($t['body'], array_map('strval', $vars + ['{foglalas}' => "\x01", '{gomb}' => "\x02", '{lista}' => "\x03"]));
    $html = '';
    foreach (preg_split('/\R{2,}/', trim($text)) as $para) {
        $para = trim($para);
        if ($para === "\x01") { $html .= $b ? mail_booking_box($b) : ''; continue; }
        if ($para === "\x03") { $html .= $list; continue; }
        if ($para === "\x02") { $html .= ($buttonUrl && $t['button'] !== '') ? mail_button($buttonUrl, $t['button']) : ''; continue; }
        $p = nl2br(e($para));
        $p = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $p);
        $p = str_replace("\x03", $list, $p);
        $p = str_replace(["\x01", "\x02"], [$b ? mail_booking_box($b) : '', ($buttonUrl && $t['button'] !== '') ? mail_button($buttonUrl, $t['button']) : ''], $p);
        $html .= $html === ''
            ? '<p style="margin:0 0 14px;font-size:18px;font-weight:700;color:#0F2342">' . $p . '</p>'
            : '<p style="margin:0 0 14px">' . $p . '</p>';
    }
    return [$subject, $html];
}

function tpl_sample_booking(): array
{
    return [
        'id' => 0, 'ref' => 'TF-2026-0412', 'title' => 'Szakpolitikai kerekasztal', 'room_name' => 'Konferenciaterem', 'approver_role' => 'hv',
        'bdate' => date('Y-m-d', strtotime('+7 days')), 'start_time' => '10:00', 'end_time' => '12:00', 'headcount' => 40,
        'contact_name' => 'Kovács Anna', 'status' => 'approved', 'phone' => '+36 1 441 0000', 'email' => 'anna.kovacs@pelda.hu',
        'services' => 'hang,kivetito', 'other_needs' => '', 'series_id' => null, 'reject_reason' => 'A terem erre az időpontra már foglalt.',
    ];
}

function tpl_sample_vars(array $sb): array
{
    $b2 = ['bdate' => date('Y-m-d'), 'start_time' => '14:00', 'end_time' => '15:30', 'room_name' => '661 – Sajtóterem', 'title' => 'Sajtótájékoztató', 'headcount' => 25, 'services' => 'hang,video', 'other_needs' => '2 asztali mikrofon az elnökségi asztalra', 'contact_name' => 'Nagy Péter', 'phone' => '+36 1 441 0001'] + $sb;
    return tpl_vars_from_booking($sb) + [
        '{tipus}' => 'Új rendezvénybejelentő', '{alkalmak}' => hu_short($sb['bdate']) . ', ' . hu_short(date('Y-m-d', strtotime($sb['bdate'] . ' +7 days'))), '{alkalmak_szama}' => '2',
        '{valtozasok}' => 'létszám, kezdés', '{darab}' => '2', '{lista}' => duty_list_html([$sb, $b2]),
        '{problemak}' => 'Kivetítő / prezentáció', '{lejar}' => 'holnap 21:15', '{uzenet_cim}' => 'A 374-es terem holnap zárva', '{uzenet}' => 'Karbantartás miatt a 374-es terem holnap egész nap zárva lesz. A foglalásokat a Konferenciaterembe tettük át.', '{kuldo}' => 'Hivatalvezetés', '{megjegyzes}' => 'A projektor nem kapcsolt be, laptopról kellett vetíteni.',
    ];
}
