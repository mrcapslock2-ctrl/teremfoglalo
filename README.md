# Teremfoglaló – telepítés és használat

## Mit tud?

- **Naptár:** heti nézet termenként. A munkatárs mások foglalásából csak annyit lát, hogy „Foglalt”, a sajátjait pedig névvel.
- **Rendezvénybejelentő:** a szervező, a kapcsolattartó és a beléptetést intéző adatait a profilból tölti ki. A rendszer elkészíti a hivatalos PDF nyomtatványt a kért termek és szolgáltatások aláhúzásával.
- **Jóváhagyás termenként:** a Konferenciaterem és a 374-es terem kérelmeit a Hivatalvezetés, a 661-es és a 742-es teremét a Sajtóosztály bírálja el. Ez a Termek oldalon módosítható. Van csoportos engedélyezés, indokolt elutasítás, ütközésjelzés és visszavonás.
- **Értesítések:** e-mail (a PDF-fel) és push értesítés (telefonon és gépen) új kérelemről, valamint döntésről.
- **Admin:** az összes foglalás (ki rögzítette és mikor), CSV export, felhasználók meghívása, termek kezelése.
- **Főadmin:** beállítások (levelezés, címzettek), valamint **oldalfrissítés .zip feltöltésével** automatikus mentéssel és visszaállítással.
- **Beküldés után köszönő ablak és állapotsáv:** csomagkövetés-szerű sáv (Beküldve → Jóváhagyásra vár → Engedélyezve → Rendezvény). A főoldalon a saját foglalások állapota látszik, amíg a rendezvény le nem zárul.
- **Napi feladatlista:** Beállítások › Szolgáltatások alatt feladatkörönként (hangosítás, kivetítő, videó… és egyéb igények) megadható, ki kapja reggel a mai teendőit e-mailben. Napközbeni engedélyezésről / lemondásról külön szól. Webes nézet: Összes foglalás › Napi feladatlista (nyomtatható).
- **Visszajelzés a rendezvény után:** a bejelentő e-mailt, push értesítést és a főoldalon kártyát kap: megtartották-e, értékelés, volt-e gond. A problémát azonnal továbbítjuk; összesítés a Statisztikában.
- **Elmúlt események a főoldalon:** az utolsó 30 nap lezajlott, elutasított vagy lemondott eseményei; balra húzással (gépen az archiválás ikonnal) eltüntethetők, visszavonás lehetséges. A Foglalásaim oldalon továbbra is megvannak.
- **Előfoglalás:** egy időpont 24 órára lefoglalható csak címmel; addig más nem foglalhatja le. 2 órával a lejárat előtt értesítés, lejáratkor magától felszabadul. Véglegesítéskor megy jóváhagyásra. Egyszerre legfeljebb 3.
- **Sötét mód:** a fejlécben a hold/nap ikonnal váltható, a Profilban Automatikus / Világos / Sötét. (Az assets/dark.css az app.css-ből generálódik: tools/gen_dark.py.)
- **Üzenet küldése:** Beállítások › Üzenet küldése (Admin, Főadmin, Hivatalvezetés, Sajtóosztály). Push értesítés mindenkinek, szerepkör szerint, egy nap foglalóinak vagy kiválasztott embereknek; akinek nincs push, e-mailben kapja. Előnézet és előzmények.
- **Telefonos app:** a Teremfoglaló telepíthető a kezdőképernyőre (Android: Telepítés gomb, iPhone: Megosztás › Főképernyőhöz adás). Gyorsmenü: Új foglalás, Naptár, Foglalásaim; offline oldal.
- **Szerkeszthető e-mailek:** Beállítások › E-mail szövegek – a kiküldött levelek tárgya, szövege és gombja mezőkkel ({nev}, {terem}, {datum}…), előnézettel, próba levéllel.
- **Tevékenységnapló:** ki mit csinált és mikor (belépés, foglalás, jóváhagyás, beállítások), szűrés és CSV export; 2 évig őrizzük.
- **Tiltott időszakok és munkaszüneti napok:** termenként vagy minden teremre (ülésnap, karbantartás); a magyar ünnepnapokat a rendszer magától számolja, ezekre nem lehet foglalni.

## Követelmények (Rackforest webtárhelyen alapból megvan)

- PHP 8.1 vagy újabb, a következő bővítményekkel: `pdo_mysql` (vagy `pdo_sqlite`), `zip`, `openssl`, `curl`, `mbstring`
- MySQL/MariaDB adatbázis (vagy SQLite)
- HTTPS (Let's Encrypt). **A push értesítés csak HTTPS-en működik.**

## Telepítés (egyszer kell elvégezni)

1. **cPanel › MySQL adatbázisok:** hozz létre egy adatbázist és egy felhasználót, majd add hozzá a felhasználót az adatbázishoz minden jogosultsággal.
2. **cPanel › Fájlkezelő:** töltsd fel a `teremfoglalo-1.0.0.zip` fájlt a `public_html` mappába (vagy egy aldomain mappájába), majd csomagold ki. A `teremfoglalo` mappát nevezd át tetszés szerint.
3. **Nyisd meg a címet a böngészőben** (pl. `https://terem.pelda.hu`). Elindul a telepítő: add meg az adatbázis adatait és a saját főadmin fiókodat.
4. **Beállítások:**
   - Hová menjen a PDF: a Hivatalvezetés és a Sajtóosztály e-mail címe.
   - SMTP: a cPanelben létrehozott postafiók adatai (általában `mail.domain.hu`, port 465, SSL). Mentés után küldj teszt levelet.
5. **Felhasználók › Új felhasználó:** hozd létre a hivatalvezetőt, a sajtóosztályt és a munkatársakat. Ők meghívó e-mailt kapnak, és maguk állítják be a jelszavukat.

## Frissítés (nem kell belépni a Rackforestbe)

Ha módosítást kérsz, egy `teremfoglalo-X.Y.Z.zip` csomagot kapsz.
**Főadmin › Frissítés › fájl kiválasztása › Frissítés telepítése.**

- Előtte automatikus mentés készül, amely egy kattintással visszaállítható.
- A `config.php`, a `data/` (adatbázis, PDF-ek) és a `backups/` mappát a frissítés soha nem írja felül.
- Ha a feltöltés méretkorlátba ütközik, a csomagban lévő `.user.ini` 32 MB-ra emeli a korlátot. Ha mégsem elég, a cPanel „Select PHP Version › Options” menüjében állítsd át az `upload_max_filesize` értéket.

## Mappák

| Mappa | Tartalom |
|---|---|
| `app/` | programkód (kívülről nem elérhető) |
| `data/` | SQLite adatbázis, PDF-ek, napló (`app.log`) – nem elérhető kívülről |
| `backups/` | frissítés előtti mentések |
| `lib/` | PHPMailer, tFPDF (DejaVu betűkészlet) |
| `resources/` | a rendezvénybejelentő nyomtatvány háttérképe |

Hiba esetén először a `data/app.log` fájlt érdemes megnézni (levélküldés, push, frissítés).
